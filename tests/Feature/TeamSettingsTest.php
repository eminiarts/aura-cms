<?php

namespace Tests\Feature\Livewire;

use Aura\Base\Livewire\Settings;
use Aura\Base\Resources\Option;
use Aura\Base\Resources\Role;
use Aura\Base\Resources\Team;
use Aura\Base\Resources\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->actingAs($this->user = createSuperAdmin()));

test('Team Settings Component can be rendered', function () {
    $role = Role::create(['name' => 'Admin', 'slug' => 'admin2', 'description' => 'Admin has can perform everything.', 'super_admin' => true, 'permissions' => []]);

    // Attach to User
    $user = User::find(1);

    $user->update(['roles' => [$role->id]]);

    $component = Livewire::test(Settings::class);

    $component->assertStatus(200);
});

test('the appearance page gets the saved theme and the catalog for its browser preview', function () {
    Livewire::test(Settings::class)
        ->assertSee('Appearance')
        ->assertSeeHtml('data-appearance')
        ->assertSeeHtml('auraAppearance(')
        ->assertSet('savedAppearance.corner-radius', 'square')
        ->assertSet('savedAppearance.color-palette', 'aura-indigo')
        ->assertDontSeeHtml('name="corner-radius"');
});

test('saved appearance choices persist', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.sidebar-size', 'dense')
        ->set('form.fields.interface-density', 'compact')
        ->set('form.fields.corner-radius', 'subtle')
        ->set('form.fields.border-style', 'none')
        ->set('form.fields.button-color', 'primary')
        ->set('form.fields.font-family', 'inter')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('appearance-saved');

    expect(Option::firstOrFail()->value)->toMatchArray([
        'sidebar-size' => 'dense',
        'interface-density' => 'compact',
        'corner-radius' => 'subtle',
        'border-style' => 'none',
        'button-color' => 'primary',
        'font-family' => 'inter',
    ]);
});

test('a rejected save keeps the saved appearance to compare with', function (string $field, mixed $value) {
    Livewire::test(Settings::class)
        ->set('form.fields.appearance-expert-mode', true)
        ->set("form.fields.{$field}", $value)
        ->call('save')
        ->assertHasErrors("form.fields.{$field}")
        ->assertNotDispatched('appearance-saved')
        ->assertSet('savedAppearance.corner-radius', 'square')
        ->assertSet('savedAppearance.expert-panel-radius', 0);

    expect(Option::firstOrFail()->value)->not->toHaveKey('expert-panel-radius');
})->with([
    'unknown palette' => ['color-palette', 'no-such-palette'],
    'unknown radius' => ['corner-radius', '9px; color: red'],
    'pixel value out of range' => ['expert-panel-radius', 97],
    'malformed color' => ['expert-light-sidebar-background', 'not-a-color'],
]);

test('an app that saved its settings before border-style existed keeps its look', function () {
    $old = ['darkmode-type' => 'auto', 'sidebar-type' => 'dark', 'color-palette' => 'aura', 'gray-color-palette' => 'slate', 'sidebar-size' => 'standard', 'sidebar-darkmode-type' => 'dark'];

    Option::create(['name' => config('aura.teams') ? 'team.'.$this->user->current_team_id.'.settings' : 'settings', 'value' => $old]);

    Livewire::test(Settings::class)
        ->assertSet('savedAppearance.color-palette', 'aura')
        ->assertSet('savedAppearance.corner-radius', 'rounded')
        ->assertSet('savedAppearance.border-style', 'thin')
        ->assertSet('savedAppearance.button-color', 'primary')
        ->assertSet('savedAppearance.font-family', '')
        ->call('save')
        ->assertHasNoErrors();

    expect(Option::firstOrFail()->value)->toMatchArray([...$old, 'corner-radius' => 'rounded', 'button-color' => 'primary']);
});

test('reset goes back to the look of the app config and keeps other settings', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.color-palette', 'red')
        ->set('form.fields.appearance-expert-mode', true)
        ->set('form.fields.expert-panel-radius', 21)
        ->call('save');

    $option = Option::firstOrFail();
    $option->update(['value' => [...$option->value, 'plugin-key' => 'kept']]);

    Livewire::test(Settings::class)->call('resetAppearance')->assertDispatched('appearance-saved');

    expect(Option::firstOrFail()->value)->toMatchArray([
        'color-palette' => 'aura-indigo',
        'corner-radius' => 'square',
        'appearance-expert-mode' => false,
        'expert-panel-radius' => null,
        'plugin-key' => 'kept',
    ]);
});

test('expert values that were never saved match the chosen presets', function () {
    config(['aura.theme.color-palette' => 'red', 'aura.theme.interface-density' => 'compact', 'aura.theme.corner-radius' => 'subtle', 'aura.theme.sidebar-size' => 'dense']);

    Livewire::test(Settings::class)
        ->assertSet('form.fields.expert-light-sidebar-background', '#dc2626')
        ->assertSet('form.fields.expert-light-sidebar-hover', '#ef4444')
        ->assertSet('form.fields.expert-panel-padding', 16)
        ->assertSet('form.fields.expert-section-gap', 12)
        ->assertSet('form.fields.expert-panel-radius', 6)
        ->assertSet('form.fields.expert-control-radius', 4)
        ->assertSet('form.fields.expert-control-height', 36)
        ->assertSet('form.fields.expert-sidebar-item-height', 28)
        ->assertSet('form.fields.expert-sidebar-icon-size', 16);
});

test('unsaved custom palette shades start from the configured theme', function () {
    config([
        'aura.theme.gray-color-palette' => 'custom',
        'aura.theme.gray-900' => '#07080c',
    ]);

    Livewire::test(Settings::class)->assertSet('form.fields.gray-900', '#07080c');
});

test('Default Team Settings are created', function () {
    if (! Schema::hasTable('teams')) {
        $this->markTestSkipped('Team tests require the teams schema.');
    }

    $role = Role::create(['name' => 'Admin', 'slug' => 'admin2', 'description' => 'Admin has can perform everything.', 'super_admin' => true, 'permissions' => []]);

    // Attach to User
    $user = User::find(1);

    $user->update(['roles' => [$role->id]]);

    // Default Team Settings
    Livewire::test(Settings::class)
        ->assertSee('Appearance')
        ->assertSet('form.fields.darkmode-type', 'auto')
        ->assertSet('form.fields.sidebar-type', 'light')
        ->assertSet('form.fields.color-palette', 'aura-indigo')
        ->assertSet('form.fields.gray-color-palette', 'neutral');

    // assert DB has 1 record in options table
    $this->assertDatabaseCount('options', 1);

    // get first option from DB
    $option = Option::first();

    // assert option is team settings
    // $this->assertEquals($option->name, 'settings');
    $this->assertEquals($option->name, 'team.'.auth()->user()->currentTeam->id.'.settings');

    // assert $option->value is an array
    $this->assertIsArray($option->value);

    // assertJSON option value matches expected JSON structure
    $this->assertJsonStringEqualsJsonString(json_encode($option->value), '{"darkmode-type":"auto","sidebar-type":"light","color-palette":"aura-indigo","gray-color-palette":"neutral","sidebar-size":"standard","sidebar-darkmode-type":"dark","interface-density":"comfortable","corner-radius":"square","border-style":"thin","button-color":"neutral","font-family":"instrument","appearance-expert-mode":false}');
});

test('hidden expert fields do not block saving', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.appearance-expert-mode', true)
        ->set('form.fields.expert-panel-padding', '')
        ->set('form.fields.appearance-expert-mode', false)
        ->call('save')
        ->assertHasNoErrors();
});

test('Team Settings can be saved2', function () {
    if (! Schema::hasTable('teams')) {
        $this->markTestSkipped('Team tests require the teams schema.');
    }

    // team factory create team
    $teams = Team::factory(2)->create([
        'user_id' => auth()->user()->id,
    ]);

    $firstTeam = $teams->first();
    $secondTeam = $teams->last();

    // Default Team Settings
    Livewire::test(Settings::class)
        ->set('form.fields.darkmode-type', 'light')
        ->set('form.fields.sidebar-type', 'light')
        ->set('form.fields.color-palette', 'red')
        ->set('form.fields.gray-color-palette', 'zinc')
        ->call('save');

    // assert DB has 1 record in options table
    $this->assertDatabaseCount('options', 1);

    // get first option from DB
    $option = Option::first();

    // assert option is team settings
    $this->assertEquals($option->name, 'team.'.auth()->user()->currentTeam->id.'.settings');
    $this->assertIsArray($option->value);

    $this->assertEquals('light', $option->value['darkmode-type']);
    $this->assertEquals('light', $option->value['sidebar-type']);
    $this->assertEquals('red', $option->value['color-palette']);
    $this->assertEquals('zinc', $option->value['gray-color-palette']);

    // acting as $this->user, get settings page and assertSee color variables
    $this->actingAs($this->user)
        ->get(route('aura.settings'))
        ->assertSee('--primary-400: 248 113 113;');

    // Default Team Settings
    Livewire::test(Settings::class)
        ->set('form.fields.color-palette', 'emerald')
        ->call('save');

    $this->actingAs($this->user)
        ->get(route('aura.settings'))
        ->assertDontSee('--primary-400: 248 113 113;')
        ->assertSee('--primary-400: 52 211 153;');

    // user switchTeam
    $this->user->switchTeam($secondTeam);

    // Options
    $options = Option::get();

    $this->actingAs($this->user)
        ->get(route('aura.settings'))
        ->assertSee('--primary-400: 52 211 153;');

    // assert DB has 1 record in options table
    $this->assertDatabaseCount('options', 1);

    // Switch back to first team
    $this->user->switchTeam($firstTeam);

    // Team is set to first team and it's set to aura palette
    $this->actingAs($this->user)
        ->get(route('aura.settings'))
        ->assertOk()
        ->assertDontSee('--primary-400: 52 211 153;')
        ->assertDontSee('--primary-400: 248 113 113;')
        ->assertDontSee('--primary-400: 82 139 255;');
});
