<?php

use Aura\Base\Fields\Text;
use Aura\Base\Resource;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TransferBook extends Resource
{
    public static $customTable = true;

    public static ?string $slug = 'transfer-book';

    public static string $type = 'TransferBook';

    public static bool $usesMeta = false;

    protected $table = 'transfer_books';

    public static function getFields(): array
    {
        return [
            ['name' => 'Title', 'slug' => 'title', 'type' => Text::class],
            ['name' => 'Author', 'slug' => 'author', 'type' => Text::class],
        ];
    }
}

beforeEach(function () {
    Schema::create('transfer_books', function (Blueprint $table): void {
        $table->id();
        $table->string('title');
        $table->string('author');
        $table->string('status');
        $table->foreignId('user_id')->nullable();
        if (config('aura.teams')) {
            $table->foreignId('team_id')->nullable();
        }
        $table->timestamps();
    });

    DB::table('posts')->insert([
        'id' => 17,
        'type' => 'TransferBook',
        'title' => 'A title',
        'status' => 'draft',
        'user_id' => 12,
        ...(config('aura.teams') ? ['team_id' => 5] : []),
        'created_at' => '2025-01-01 10:00:00',
        'updated_at' => '2025-03-01 15:00:00',
    ]);

    DB::table('meta')->insert([
        'metable_type' => TransferBook::class,
        'metable_id' => 17,
        'key' => 'author',
        'value' => 'A writer',
    ]);
});

afterEach(function () {
    Schema::dropIfExists('transfer_books');
});

it('copies matching posts and meta once, preserving identity, ownership and timestamps', function () {
    DB::table('posts')->insert(['type' => 'Other']);
    DB::table('meta')->insert(['metable_type' => 'Other', 'metable_id' => 17, 'key' => 'author', 'value' => 'Other writer']);

    $this->artisan('aura:transfer-from-posts-to-custom-table', ['resource' => TransferBook::class])->assertSuccessful();
    $this->artisan('aura:transfer-from-posts-to-custom-table', ['resource' => TransferBook::class])->assertFailed();

    $this->assertDatabaseCount('transfer_books', 1);
    $this->assertDatabaseHas('transfer_books', [
        'id' => 17,
        'user_id' => 12,
        ...(config('aura.teams') ? ['team_id' => 5] : []),
        'title' => 'A title',
        'author' => 'A writer',
        'status' => 'draft',
        'created_at' => '2025-01-01 10:00:00',
        'updated_at' => '2025-03-01 15:00:00',
    ]);
    $this->assertDatabaseCount('posts', 2);
    $this->assertDatabaseCount('meta', 2);
});

it('refuses to leave out stored values or ambiguous meta', function (string $case) {
    if ($case === 'post') {
        DB::table('posts')->where('id', 17)->update(['content' => 'A synopsis']);
    } elseif ($case === 'relation') {
        DB::table('post_relations')->insert([
            'resource_type' => TransferBook::class, 'resource_id' => 17,
            'related_type' => 'Category', 'related_id' => 3, 'slug' => 'category',
        ]);
    } else {
        DB::table('meta')->insert([
            'metable_type' => TransferBook::class, 'metable_id' => 17,
            'key' => $case === 'duplicate' ? 'author' : 'old_field', 'value' => 'Extra',
        ]);
    }

    $this->artisan('aura:transfer-from-posts-to-custom-table', ['resource' => TransferBook::class])->assertFailed();

    $this->assertDatabaseCount('transfer_books', 0);
    $this->assertDatabaseCount('posts', 1);
})->with(['post', 'meta', 'duplicate', 'relation']);

it('rolls the entire transfer back when a later row violates a destination constraint', function () {
    DB::table('posts')->insert(['type' => 'TransferBook', 'title' => 'Missing required author']);

    $this->artisan('aura:transfer-from-posts-to-custom-table', ['resource' => TransferBook::class])->assertFailed();

    $this->assertDatabaseCount('transfer_books', 0);
    $this->assertDatabaseCount('posts', 2);
    $this->assertDatabaseCount('meta', 1);
});
