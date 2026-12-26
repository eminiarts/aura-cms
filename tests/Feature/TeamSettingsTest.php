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

test('appearance sections have consistent spacing', function () {
    // Panels are spaced by --aura-layout-gap (.aura-layout-row / -cell / -panel) like on every
    // other page, not by a Settings-only margin.
    Livewire::test(Settings::class)
        ->assertSeeHtml('class="aura-layout-cell aura-layout-panel"')
        ->assertSeeHtml('flex flex-wrap items-start aura-layout-row')
        ->assertDontSeeHtml('> .aura-card {');
});

test('appearance choices preview on the full page and can be discarded', function () {
    Livewire::test(Settings::class)
        ->assertDontSee('Live appearance preview')
        ->assertSeeHtml('data-preview-sidebar-size="standard"')
        ->set('form.fields.color-palette', 'red')
        ->set('form.fields.sidebar-size', 'dense')
        ->set('form.fields.interface-density', 'compact')
        ->set('form.fields.corner-radius', 'square')
        ->assertSeeHtml('data-preview-sidebar-size="dense"')
        ->assertSeeHtml('data-preview-interface-density="compact"')
        ->assertSeeHtml('data-preview-corner-radius="square"')
        ->assertSee('--primary-600: 220 38 38;')
        ->assertSee('Unsaved changes')
        ->call('discardAppearanceChanges')
        ->assertSet('form.fields.color-palette', 'aura')
        ->assertSet('form.fields.sidebar-size', 'standard')
        ->assertSet('form.fields.interface-density', 'comfortable')
        ->assertSet('form.fields.corner-radius', 'rounded')
        ->assertDontSee('Unsaved changes');
});

test('sidebar darkmode choices stay available for every page color scheme', function () {
    Livewire::test(Settings::class)
        ->assertSee('Sidebar color (dark mode)')
        ->set('form.fields.darkmode-type', 'dark')
        ->assertSee('Sidebar color (dark mode)')
        ->set('form.fields.sidebar-darkmode-type', 'primary')
        ->assertSeeHtml('data-preview-sidebar-darkmode-type="primary"')
        ->set('form.fields.darkmode-type', 'light')
        ->assertSee('Sidebar color (dark mode)');
});

test('saved appearance choices persist', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.sidebar-size', 'dense')
        ->set('form.fields.interface-density', 'compact')
        ->set('form.fields.corner-radius', 'square')
        ->call('save')
        ->assertHasNoErrors();

    $settings = Option::firstOrFail()->value;

    expect($settings['sidebar-size'])->toBe('dense')
        ->and($settings['interface-density'])->toBe('compact')
        ->and($settings['corner-radius'])->toBe('square');
});

test('unsaved custom palette shades start from the configured theme', function () {
    config([
        'aura.theme.gray-color-palette' => 'custom',
        'aura.theme.gray-900' => '#07080c',
    ]);

    Livewire::test(Settings::class)
        ->assertSet('form.fields.gray-900', '#07080c')
        ->assertSee('--gray-900: 7 8 12;');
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
        ->assertSee('Settings')
        ->assertSee('primary')
        ->assertSet('form.fields.darkmode-type', 'auto')
        ->assertSet('form.fields.sidebar-type', 'dark')
        ->assertSet('form.fields.color-palette', 'aura')
        ->assertSet('form.fields.gray-color-palette', 'slate');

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
    $this->assertJsonStringEqualsJsonString(json_encode($option->value), '{"darkmode-type":"auto","sidebar-type":"dark","color-palette":"aura","gray-color-palette":"slate","sidebar-size":"standard","sidebar-darkmode-type":"dark","interface-density":"comfortable","corner-radius":"rounded","appearance-expert-mode":false}');
});

test('custom palettes and expert appearance changes can be discarded or persisted', function () {
    $component = Livewire::test(Settings::class)
        ->set('form.fields.color-palette', 'custom')
        ->set('form.fields.primary-50', '#fefefe')
        ->set('form.fields.gray-color-palette', 'custom')
        ->set('form.fields.gray-50', '#ededed')
        ->assertSee('Unsaved changes')
        ->call('discardAppearanceChanges')
        ->assertSet('form.fields.color-palette', 'aura')
        ->assertSet('form.fields.primary-50', '')
        ->assertSet('form.fields.gray-color-palette', 'slate')
        ->assertSet('form.fields.gray-50', '')
        ->assertDontSee('Unsaved changes')
        ->set('form.fields.appearance-expert-mode', true)
        ->set('form.fields.expert-panel-radius', 0)
        ->set('form.fields.expert-section-gap', 7)
        ->set('form.fields.expert-light-sidebar-hover', '#fefdfc')
        ->set('form.fields.expert-dark-sidebar-icon-hover', '#abcdef')
        ->assertSee('Unsaved changes')
        ->assertSee('--aura-panel-radius: 0px;')
        ->assertSee('--aura-section-gap: 7px;')
        ->assertSee('--sidebar-bg-hover: 254 253 252;')
        ->assertSee('--sidebar-icon-hover: 171 205 239;')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDontSee('Unsaved changes');

    $settings = Option::firstOrFail()->value;

    expect($settings['appearance-expert-mode'])->toBeTrue()
        ->and($settings['expert-panel-radius'])->toBe(0)
        ->and($settings['expert-section-gap'])->toBe(7)
        ->and($settings['expert-light-sidebar-hover'])->toBe('#fefdfc')
        ->and($settings['expert-dark-sidebar-icon-hover'])->toBe('#abcdef');

    Livewire::test(Settings::class)
        ->assertSet('form.fields.appearance-expert-mode', true)
        ->assertSet('form.fields.expert-panel-radius', 0)
        ->assertSet('form.fields.expert-section-gap', 7)
        ->assertSet('form.fields.expert-light-sidebar-hover', '#fefdfc')
        ->assertSet('form.fields.expert-dark-sidebar-icon-hover', '#abcdef')
        ->set('form.fields.expert-section-gap', 13)
        ->call('discardAppearanceChanges')
        ->assertSet('form.fields.expert-section-gap', 7)
        ->assertDontSee('Unsaved changes');
});

test('expert appearance validates colors and restores defaults', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.appearance-expert-mode', true)
        ->set('form.fields.expert-light-sidebar-background', 'not-a-color')
        ->call('save')
        ->assertHasErrors(['form.fields.expert-light-sidebar-background' => 'regex'])
        ->set('form.fields.expert-light-sidebar-background', '#112233')
        ->set('form.fields.expert-panel-radius', 0)
        ->call('restoreExpertDefaults')
        ->assertSet('form.fields.expert-light-sidebar-background', '#1643d7')
        ->assertSet('form.fields.expert-panel-radius', 8);
});

test('expert mode can change the base control height', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.appearance-expert-mode', true)
        ->assertSet('form.fields.expert-control-height', 36)
        ->assertSee('Control height')
        ->set('form.fields.expert-control-height', 97)
        ->call('save')
        ->assertHasErrors(['form.fields.expert-control-height' => 'max'])
        ->set('form.fields.expert-control-height', 40)
        ->assertSee('--aura-control-height: 40px;')
        ->call('save')
        ->assertHasNoErrors()
        ->call('restoreExpertDefaults')
        ->assertSet('form.fields.expert-control-height', 36);

    expect(Option::firstOrFail()->value['expert-control-height'])->toBe(40);
});

test('expert appearance inherits the selected presets when it is enabled', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.color-palette', 'red')
        ->set('form.fields.interface-density', 'compact')
        ->set('form.fields.corner-radius', 'square')
        ->set('form.fields.sidebar-size', 'dense')
        ->set('form.fields.appearance-expert-mode', true)
        ->assertSet('form.fields.expert-light-sidebar-background', '#dc2626')
        ->assertSet('form.fields.expert-light-sidebar-hover', '#ef4444')
        ->assertSet('form.fields.expert-light-sidebar-dropdown', '#b91c1c')
        ->assertSet('form.fields.expert-panel-padding', 16)
        ->assertSet('form.fields.expert-section-gap', 12)
        ->assertSet('form.fields.expert-panel-radius', 0)
        ->assertSet('form.fields.expert-control-radius', 0)
        ->assertSet('form.fields.expert-sidebar-item-height', 28)
        ->assertSet('form.fields.expert-sidebar-icon-size', 16);
});

test('changing a preset in expert mode only refreshes its related expert controls', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.appearance-expert-mode', true)
        ->set('form.fields.expert-panel-radius', 3)
        ->set('form.fields.color-palette', 'emerald')
        ->assertSet('form.fields.expert-light-sidebar-background', '#059669')
        ->assertSet('form.fields.expert-dark-sidebar-background', '#059669')
        ->assertSet('form.fields.expert-panel-radius', 3);
});

test('custom primary colors are promoted into expert mode', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.color-palette', 'custom')
        ->set('form.fields.primary-200', '#fecaca')
        ->set('form.fields.primary-300', '#fca5a5')
        ->set('form.fields.primary-400', '#f87171')
        ->set('form.fields.primary-500', '#ef4444')
        ->set('form.fields.primary-600', '#dc2626')
        ->set('form.fields.primary-700', '#b91c1c')
        ->set('form.fields.appearance-expert-mode', true)
        ->assertSet('form.fields.expert-light-sidebar-background', '#dc2626')
        ->assertSet('form.fields.expert-light-sidebar-icon-hover', '#fecaca');
});

test('turning expert mode off and on keeps saved expert values', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.appearance-expert-mode', true)
        ->set('form.fields.expert-panel-radius', 3)
        ->call('save')
        ->set('form.fields.appearance-expert-mode', false)
        ->call('save')
        ->set('form.fields.appearance-expert-mode', true)
        ->assertSet('form.fields.expert-panel-radius', 3);
});

test('expert values that were never saved start from the active presets', function () {
    config([
        'aura.theme.color-palette' => 'red',
        'aura.theme.appearance-expert-mode' => true,
    ]);

    Livewire::test(Settings::class)
        ->assertSet('form.fields.expert-light-sidebar-background', '#dc2626');
});

test('a palette change keeps custom sidebar dimensions', function () {
    Livewire::test(Settings::class)
        ->set('form.fields.appearance-expert-mode', true)
        ->set('form.fields.expert-sidebar-item-height', 45)
        ->set('form.fields.color-palette', 'red')
        ->assertSet('form.fields.expert-sidebar-item-height', 45)
        ->assertSet('form.fields.expert-light-sidebar-background', '#dc2626');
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
