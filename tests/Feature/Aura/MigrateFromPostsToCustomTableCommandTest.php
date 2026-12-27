<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(createSuperAdmin());
    $this->resourceFile = app_path('Aura/Resources/MigratableThing.php');
});

afterEach(function () {
    Schema::dropIfExists('converted_movies');
    File::delete(app_path('Aura/Resources/ConvertedMovie.php'));
    foreach (File::glob(database_path('migrations/*_create_converted_movies_table.php')) as $file) {
        File::delete($file);
    }

    if (File::exists($this->resourceFile)) {
        File::delete($this->resourceFile);
    }

    foreach (File::glob(database_path('migrations/*create_migratable_things_table*.php')) as $file) {
        File::delete($file);
    }
});

it('fails on an unknown resource class instead of prompting', function () {
    $this->artisan('aura:migrate-from-posts-to-custom-table', ['resource' => 'App\Aura\Resources\DoesNotExist'])
        ->assertExitCode(1);
});

it('migrates the resource passed as an argument', function () {
    $this->artisan('aura:resource', ['name' => 'MigratableThing'])->assertExitCode(0);

    require_once $this->resourceFile;

    $this->artisan('aura:migrate-from-posts-to-custom-table', [
        'resource' => 'App\Aura\Resources\MigratableThing',
    ])
        ->expectsConfirmation('Do you want to run the migration now?', 'no')
        ->assertExitCode(0);

    expect(File::get($this->resourceFile))
        ->toContain('public static $customTable = true;')
        ->toContain("protected \$table = 'migratable_things';");
});

it('transfers into the generated table in the same process without duplicating posts', function () {
    $this->artisan('aura:resource', ['name' => 'ConvertedMovie'])->assertSuccessful();
    $path = app_path('Aura/Resources/ConvertedMovie.php');
    File::put($path, str_replace(
        '// Fields are plain arrays. Uncomment to get started:',
        "['name' => 'Director', 'slug' => 'director', 'type' => \\Aura\\Base\\Fields\\Text::class],",
        File::get($path)
    ));
    require_once $path;
    $class = 'App\Aura\Resources\ConvertedMovie';
    $movie = $class::create(['title' => 'A film', 'director' => 'A director', 'status' => 'draft']);

    $this->artisan('aura:migrate-from-posts-to-custom-table', ['resource' => $class])
        ->expectsConfirmation('Do you want to run the migration now?', 'yes')
        ->expectsConfirmation('Do you want to transfer data from posts and meta tables?', 'yes')
        ->assertSuccessful();

    expect(DB::table('posts')->where('type', 'ConvertedMovie')->count())->toBe(1)
        ->and(DB::table('meta')->where('metable_type', $class)->count())->toBe(1);
    $this->assertDatabaseHas('converted_movies', [
        'id' => $movie->id,
        'title' => 'A film',
        'slug' => 'a-film',
        'status' => 'draft',
        'director' => 'A director',
        'user_id' => $movie->user_id,
        ...(config('aura.teams') ? ['team_id' => $movie->team_id] : []),
    ]);
});
