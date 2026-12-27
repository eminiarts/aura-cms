<?php

use Aura\Base\Facades\Aura;
use Aura\Base\Livewire\CreateResource;
use Aura\Base\Livewire\Dashboard;
use Aura\Base\Providers\AppServiceProvider;
use Aura\Base\Resources\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

use function Pest\Livewire\livewire;

beforeEach(function () {
    $this->actingAs($this->user = createSuperAdmin());
    app()['env'] = 'local';
    app()->register(AppServiceProvider::class);
});

afterEach(function () {
    File::delete(app_path('Aura/Resources/TravelGuide.php'));
});

test('regular user cannot access create resource component', function () {
    $this->actingAs(User::factory()->create());

    livewire(CreateResource::class)->assertForbidden();
});

test('local super admin can open create resource from the dashboard', function () {
    expect(Aura::navigation()->flatten(1)->pluck('slug'))->toContain('create_resource');
    livewire(Dashboard::class)->assertSee('aura::create-resource');

    livewire(CreateResource::class)->assertOk();
});

test('resource creation is hidden and unavailable outside local development or when disabled', function (string $environment, bool $enabled) {
    app()['env'] = $environment;
    config(['aura.features.create_resource' => $enabled]);

    expect(Aura::navigation()->flatten(1)->pluck('slug'))->not->toContain('create_resource');
    livewire(Dashboard::class)->assertDontSee('aura::create-resource');

    livewire(CreateResource::class)->assertForbidden();
})->with([
    ['production', true],
    ['staging', true],
    ['local', false],
]);

test('save rechecks availability before writing a resource', function () {
    $modal = livewire(CreateResource::class)->set('form.fields.name', 'TravelGuide');

    config(['aura.features.create_resource' => false]);

    $modal->call('save')->assertForbidden();
    expect(app_path('Aura/Resources/TravelGuide.php'))->not->toBeFile();
});

test('save fails without name', function () {
    livewire(CreateResource::class)
        ->call('save')
        ->assertHasErrors(['form.fields.name' => 'required']);
});

test('the new resource opens at its generated slug without clearing the application cache', function () {
    Cache::put('host-app-setting', 'keep');

    livewire(CreateResource::class)
        ->set('form.fields.name', 'TravelGuide')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('aura.dashboard').'/travel-guide');

    expect(app_path('Aura/Resources/TravelGuide.php'))->toBeFile()
        ->and(Cache::get('host-app-setting'))->toBe('keep');
});

test('a failed generation leaves the modal open and the existing file unchanged', function () {
    $path = app_path('Aura/Resources/TravelGuide.php');
    File::put($path, '<?php // Existing application resource');

    livewire(CreateResource::class)
        ->set('form.fields.name', 'TravelGuide')
        ->call('save')
        ->assertHasErrors('form.fields.name')
        ->assertNotDispatched('closeModal')
        ->assertNoRedirect();

    expect(File::get($path))->toBe('<?php // Existing application resource');
});
