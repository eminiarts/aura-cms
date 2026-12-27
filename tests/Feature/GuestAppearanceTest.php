<?php

use Aura\Base\Livewire\Navigation;
use Aura\Base\Resources\Attachment;
use Aura\Base\Resources\Option;
use Aura\Base\Resources\Team;
use Aura\Base\Settings\SettingsStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

beforeEach(function () {
    config(['aura.auth.2fa' => false]);

    $this->admin = createSuperAdmin();

    Option::withoutGlobalScopes()->create([
        'name' => config('aura.teams') ? 'team.'.$this->admin->current_team_id.'.settings' : 'settings',
        'value' => ['color-palette' => 'orange', 'interface-density' => 'compact', 'corner-radius' => 'square'],
        ...config('aura.teams') ? ['team_id' => $this->admin->current_team_id] : [],
    ]);

    Cache::flush();
    auth()->logout();
});

test('guest pages use the saved appearance of a single-team install', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('--primary-500: 234 88 12;', false)
        ->assertSee('--aura-panel-padding: 1rem;', false)
        ->assertSee('--aura-control-radius: 0rem;', false);
});

test('guest pages do not show any team appearance when several teams exist', function () {
    if (! config('aura.teams')) {
        $this->markTestSkipped('Only applies with teams.');
    }

    Team::withoutGlobalScopes()->insert(['name' => 'Other team', 'user_id' => $this->admin->id, 'created_at' => now(), 'updated_at' => now()]);

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('--primary-500: 234 88 12;', false)
        ->assertSee('--aura-panel-padding: 1.25rem;', false)
        ->assertSee('--aura-control-radius: 0rem;', false)
        ->assertSee('--primary-600: 79 70 229;', false);
});

test('guest pages use bundled favicons unless the host provides custom icons', function () {
    $this->get(route('login'))->assertOk()
        ->assertSee('/vendor/aura/public/favicon-32x32.png')
        ->assertSee('/vendor/aura/public/favicon-darkmode-32x32.png')
        ->assertSee('media="(prefers-color-scheme: dark)"', false);

    config(['aura.theme.app-favicon' => '/images/brand.svg']);
    $this->get(route('login'))->assertOk()
        ->assertSee('href="/images/brand.svg"', false)
        ->assertDontSee('favicon-darkmode-32x32.png');
});

test('the login layout uses the configured light and dark backgrounds', function () {
    config(['aura.theme.login-bg' => '/images/light.jpg', 'aura.theme.login-bg-darkmode' => '/images/dark.jpg']);

    $this->get(route('login'))->assertOk()
        ->assertSee('/images/light.jpg')
        ->assertSee('/images/dark.jpg')
        ->assertDontSee('data-login-line', false);
});

test('login and navigation use the selected dark-only logo, never the first attachment', function () {
    $this->actingAs($this->admin);
    Attachment::create(['url' => 'media/other.png', 'mime_type' => 'image/png']);
    $logo = Attachment::create(['url' => 'media/brand.png', 'mime_type' => 'image/png']);
    app(SettingsStore::class)->put('logo-darkmode', [$logo->id]);

    Livewire::test(Navigation::class)->assertSee('media/brand.png')->assertDontSee('media/other.png');

    Gate::before(fn ($user, string $ability, array $arguments) => $ability === 'view' && ($arguments[0] ?? null) instanceof Attachment ? false : null);
    Livewire::test(Navigation::class)->assertDontSee('media/brand.png');
    auth()->logout();

    $this->get(route('login'))->assertOk()->assertSee('media/brand.png')->assertDontSee('media/other.png');

    config(['aura.media.disk' => 'local']);
    $this->get(route('login'))->assertOk()->assertDontSee('media/brand.png');
});

test('a configured logo component is used on login and in navigation without teams', function () {
    config(['aura.views.logo' => 'aura::icon.apex-outline']);

    $this->get(route('login'))->assertOk()->assertSee('viewBox="95 0 28 24"', false)->assertDontSee('viewBox="0 0 123 24"', false);

    if (! config('aura.teams')) {
        $this->actingAs($this->admin);
        Livewire::test(Navigation::class)->assertSeeHtml('viewBox="95 0 28 24"');
    }
});

test('a guest sees neither a foreign attachment nor a team logo on a shared login', function () {
    if (! config('aura.teams')) {
        $this->markTestSkipped('Only applies with teams.');
    }

    $this->actingAs($this->admin);
    $own = Attachment::create(['url' => 'media/brand.png', 'mime_type' => 'image/png']);
    $foreign = Attachment::create(['url' => 'media/other.png', 'mime_type' => 'image/png', 'team_id' => 99999]);
    app(SettingsStore::class)->put('logo', [$foreign->id]);

    Livewire::test(Navigation::class)->assertDontSee('media/other.png');
    auth()->logout();
    $this->get(route('login'))->assertOk()->assertDontSee('media/other.png');

    $this->actingAs($this->admin);
    app(SettingsStore::class)->put('logo', [$own->id]);
    Team::factory()->createQuietly();
    auth()->logout();

    $this->get(route('login'))->assertOk()->assertDontSee('media/brand.png');
});
