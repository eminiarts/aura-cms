<?php

use Aura\Base\Resources\User;
use Aura\Base\Tests\Resources\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

afterEach(function () {
    // Clean up any created migration files
    collect(File::glob(database_path('migrations/*_create_users_table.php')))
        ->merge(File::glob(database_path('migrations/*_create_posts_table.php')))
        ->merge(File::glob(database_path('migrations/*_create_blog_posts_table.php')))
        ->each(fn ($file) => File::delete($file));

    if (File::exists(app_path('Aura/Resources/BlogPost.php'))) {
        File::delete(app_path('Aura/Resources/BlogPost.php'));
    }
});

it('creates a migration file for a resource', function () {
    $this->artisan('aura:create-resource-migration', [
        'resource' => User::class,
    ])
        ->assertExitCode(0);

    // Check if migration file was created
    $migrationFile = collect(File::glob(database_path('migrations/*_create_users_table.php')))
        ->first();

    expect($migrationFile)->not->toBeNull();
    expect(File::exists($migrationFile))->toBeTrue();
});

it('generates migration with Schema::create', function () {
    $this->artisan('aura:create-resource-migration', [
        'resource' => User::class,
    ])
        ->assertExitCode(0);

    $migrationFile = collect(File::glob(database_path('migrations/*_create_users_table.php')))
        ->first();

    $content = File::get($migrationFile);

    expect($content)
        ->toContain('Schema::create')
        ->toContain('users');
});

it('generates migration with basic columns', function () {
    $this->artisan('aura:create-resource-migration', [
        'resource' => User::class,
    ])
        ->assertExitCode(0);

    $migrationFile = collect(File::glob(database_path('migrations/*_create_users_table.php')))
        ->first();

    $content = File::get($migrationFile);

    expect($content)->toContain('user_id')
        ->and(str_contains($content, "'team_id'"))->toBe((bool) config('aura.teams'));
});

it('preserves an existing create migration including application columns', function () {
    $path = database_path('migrations/0001_01_01_000000_create_users_table.php');
    $existing = <<<'PHP'
<?php
return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->string('account_reference');
        });
    }
};
PHP;
    File::put($path, $existing);

    $this->artisan('aura:create-resource-migration', ['resource' => User::class])
        ->assertFailed();

    expect(File::get($path))->toBe($existing);
});

it('shows success message', function () {
    $this->artisan('aura:create-resource-migration', [
        'resource' => User::class,
    ])
        ->expectsOutputToContain("Migration 'create_users_table' created successfully.")
        ->assertExitCode(0);
});

it('fails when resource class does not exist', function () {
    $this->artisan('aura:create-resource-migration', [
        'resource' => 'NonExistentResource',
    ])
        ->expectsOutput("Resource class 'NonExistentResource' not found.")
        ->assertExitCode(1);
});

it('refuses to create the shared posts table again', function () {
    $this->artisan('aura:create-resource-migration', ['resource' => Post::class])
        ->expectsOutputToContain('shared posts table')
        ->assertFailed();

    expect(File::glob(database_path('migrations/*_create_posts_table.php')))->toBeEmpty();
});

it('fails when resource has no getFields method', function () {
    // Create a mock class that exists but has no getFields method
    eval('class InvalidMigrationResource {}');

    $this->artisan('aura:create-resource-migration', [
        'resource' => 'InvalidMigrationResource',
    ])
        ->expectsOutput("Expected an Aura resource, got 'InvalidMigrationResource'.")
        ->assertExitCode(1);
});

it('uses the table the resource actually reads from', function () {
    $this->artisan('aura:resource', ['name' => 'BlogPost', '--custom' => true])
        ->assertExitCode(0);

    require_once app_path('Aura/Resources/BlogPost.php');

    $this->artisan('aura:create-resource-migration', [
        'resource' => 'App\\Aura\\Resources\\BlogPost',
    ])
        ->expectsOutputToContain("Migration 'create_blog_posts_table' created successfully.")
        ->assertExitCode(0);

    $migrationFile = collect(File::glob(database_path('migrations/*_create_blog_posts_table.php')))->first();

    expect($migrationFile)->not->toBeNull();
    expect(File::get($migrationFile))
        ->toContain("Schema::create('blog_posts'")
        ->toContain("Schema::dropIfExists('blog_posts');");
});
