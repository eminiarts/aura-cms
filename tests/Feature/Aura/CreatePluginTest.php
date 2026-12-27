<?php

use Aura\Base\Facades\Aura;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->originalBasePath = base_path();
    $this->originalBootstrap = app()->bootstrapPath();
    $this->directory = storage_path('framework/testing/aura-plugin-'.Str::uuid());
    File::ensureDirectoryExists($this->directory.'/bootstrap');
    app()->setBasePath($this->directory);
    File::put(base_path('composer.json'), '{"autoload":{"psr-4":{"App\\\\":"app/"}},"extra":{}}');
    File::put(base_path('bootstrap/providers.php'), '<?php return [App\Providers\AppServiceProvider::class];');
    Process::fake();
});

afterEach(function () {
    app()->setBasePath($this->originalBasePath);
    app()->useBootstrapPath($this->originalBootstrap);
    File::deleteDirectory($this->directory);
});

it('registers an autoloadable Laravel 13 plugin in the host application', function (string $template, string $slug, string $class) {
    $directory = base_path("plugins/my-vendor/{$slug}");
    $namespace = "MyVendor\\{$class}\\";
    $provider = $namespace.$class.'ServiceProvider';

    $this->artisan('aura:plugin', ['name' => 'my-vendor/'.$slug])
        ->expectsQuestion('What type of plugin do you want to create?', $template)
        ->expectsConfirmation("Register {$class}ServiceProvider in bootstrap/providers.php?", 'yes')
        ->assertSuccessful();

    $host = File::json(base_path('composer.json'));
    $package = File::json("{$directory}/composer.json");
    $providers = require base_path('bootstrap/providers.php');

    expect($host['autoload']['psr-4']['App\\'])->toBe('app/')
        ->and($host['autoload']['psr-4'][$namespace])->toBe("plugins/my-vendor/{$slug}/src")
        ->and($providers)->toContain('App\Providers\AppServiceProvider', $provider)
        ->and($package['autoload']['psr-4'][$namespace])->toBe('src')
        ->and($package['extra']['laravel']['providers'])->toBe([$provider])
        ->and($package['require'])->toMatchArray([
            'php' => '^8.4',
            'eminiarts/aura-cms' => '^1.0',
            'illuminate/contracts' => '^13.0',
        ]);

    Process::assertRan(fn ($process) => $process->path === base_path()
        && $process->command === ['composer', 'dump-autoload']);

    require_once "{$directory}/src/{$class}.php";
    require_once "{$directory}/src/{$class}ServiceProvider.php";

    if ($template === 'plugin') {
        require_once "{$directory}/src/Commands/{$class}Command.php";
    }

    $provider = new $provider(app());
    $provider->register();
    $plugin = $namespace.$class;

    if ($template === 'plugin-resource') {
        // Aura builds the resource routes during boot, before app providers boot.
        expect(Aura::getResources())->toContain($plugin)
            ->and((new $plugin)->getSlug())->toBe($slug);
    } elseif ($template === 'plugin-field') {
        $provider->boot();
        $field = new $plugin;
        expect(Aura::getFields())->toContain($plugin)
            ->and($field->edit())->toBe("my-vendor-{$slug}::fields.{$slug}")
            ->and($field->view())->toBe("my-vendor-{$slug}::fields.{$slug}-view")
            ->and(view()->exists("my-vendor-{$slug}::components.fields.{$slug}"))->toBeTrue()
            ->and(view()->exists("my-vendor-{$slug}::components.fields.{$slug}-view"))->toBeTrue();
    } else {
        expect("{$directory}/config/{$slug}.php")->toBeFile()
            ->and("{$directory}/database/migrations/create_film_club_table.php.stub")->toBeFile();
    }
})->with([
    ['plugin', 'film-club', 'FilmClub'],
    ['plugin-field', 'review-score', 'ReviewScore'],
    ['plugin-field', 'field', 'Field'],
    ['plugin-resource', 'resource', 'Resource'],
]);

it('asks for the package name and leaves provider registration optional', function () {
    $this->artisan('aura:plugin')
        ->expectsQuestion('What is the name of your plugin?', 'acme/blog')
        ->expectsQuestion('What type of plugin do you want to create?', 'plugin')
        ->expectsConfirmation('Register BlogServiceProvider in bootstrap/providers.php?', 'no')
        ->assertSuccessful();

    expect(base_path('plugins/acme/blog/src/Blog.php'))->toBeFile()
        ->and(require base_path('bootstrap/providers.php'))->toBe(['App\Providers\AppServiceProvider']);
});

it('rejects malformed plugin names before writing files', function (string $name) {
    $this->artisan('aura:plugin', ['name' => $name])->assertFailed();
    expect(base_path('plugins'))->not->toBeDirectory();
    Process::assertNothingRan();
})->with(['no-vendor', '../blog', 'acme/blog/other', 'acme/1blog', 'acme/class', 'acme/bad name']);

it('preserves existing plugins and autoload mappings', function () {
    File::ensureDirectoryExists(base_path('plugins/acme/blog/src'));
    File::put(base_path('plugins/acme/blog/src/Blog.php'), '<?php // Existing');

    $this->artisan('aura:plugin', ['name' => 'acme/blog'])->assertFailed();

    expect(File::get(base_path('plugins/acme/blog/src/Blog.php')))->toBe('<?php // Existing');
    Process::assertNothingRan();
});

it('reports composer failure without activating an unavailable provider', function () {
    Process::fake(['*' => Process::result(errorOutput: 'Autoload failed.', exitCode: 1)]);
    $this->artisan('aura:plugin', ['name' => 'acme/blog'])
        ->expectsQuestion('What type of plugin do you want to create?', 'plugin')
        ->expectsConfirmation('Register BlogServiceProvider in bootstrap/providers.php?', 'yes')
        ->expectsOutputToContain('Autoload failed.')
        ->assertFailed();

    expect(require base_path('bootstrap/providers.php'))->toBe(['App\Providers\AppServiceProvider']);
});
