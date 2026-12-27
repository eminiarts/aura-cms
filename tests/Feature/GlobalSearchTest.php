<?php

use Aura\Base\Facades\Aura;
use Aura\Base\Livewire\GlobalSearch;
use Aura\Base\Resource;
use Aura\Base\Resources\Attachment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

afterEach(function () {
    Schema::dropIfExists('global_search_projects');
});

beforeEach(function () {
    Aura::fake();
    Aura::registerResources([
        GlobalSearchModel::class,
    ]);
    Aura::setModel(new GlobalSearchModel);

    $this->actingAs($this->user = createSuperAdmin());
});

class GlobalSearchModel extends Resource
{
    public static $singularName = 'SearchPost';

    public static ?string $slug = 'searchpost';

    public static string $type = 'SearchPost';

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Title',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => 'required',
                'searchable' => true,
                'slug' => 'title',
            ],
            [
                'name' => 'Content2',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => 'required',
                'searchable' => true,
                'slug' => 'content2',
            ],
            [
                'name' => 'Description',
                'type' => 'Aura\\Base\\Fields\\Text',
                'searchable' => false,
                'slug' => 'description',
            ],
        ];
    }

    public function title()
    {
        return $this->title;
    }
}

class GlobalSearchProduct extends GlobalSearchModel
{
    public static ?string $slug = 'product';

    public static string $type = 'Product';
}

class GlobalSearchCustomTableModel extends Resource
{
    public static $customTable = true;

    public static $singularName = 'Global Search Project';

    public static ?string $slug = 'global-search-project';

    public static string $type = 'GlobalSearchProject';

    protected $fillable = [
        'name',
        'user_id',
        'team_id',
        'created_at',
        'updated_at',
    ];

    protected $table = 'global_search_projects';

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Name',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => '',
                'searchable' => true,
                'slug' => 'name',
            ],
            [
                'name' => 'Meta 1',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => '',
                'searchable' => true,
                'slug' => 'meta_1',
            ],
        ];
    }

    public function title()
    {
        return $this->name;
    }
}

test('can find models by title', function () {
    $posts = collect([
        GlobalSearchModel::create([
            'title' => 'First Test Post',
            'content2' => 'Some content here',
            'description' => 'Not searchable field',
        ]),
        GlobalSearchModel::create([
            'title' => 'Second Test Post',
            'content2' => 'Different content',
            'description' => 'Also not searchable',
        ]),
        GlobalSearchModel::create([
            'title' => 'Third Special Post',
            'content2' => 'More test content',
            'description' => 'Hidden description',
        ]),
        GlobalSearchModel::create([
            'title' => 'Fourth Regular Post',
            'content2' => 'Regular content',
            'description' => 'Regular description',
        ]),
        GlobalSearchModel::create([
            'title' => 'Fifth Unique Post',
            'content2' => 'Unique content',
            'description' => 'Unique description',
        ]),
    ]);

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Special')
        ->assertSee('Third Special Post')
        ->assertDontSee('First Test Post')
        ->assertDontSee('Second Test Post');

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Unique content')
        ->assertSee('Fifth Unique Post');

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Test')
        ->assertSee('First Test Post')
        ->assertSee('Second Test Post');
});

test('finds products by title and links to the matching record', function () {
    Aura::registerResources([GlobalSearchProduct::class]);
    Aura::setModel(new GlobalSearchProduct);
    $product = GlobalSearchProduct::create(['title' => 'Folding travel mug']);

    Livewire::test(GlobalSearch::class)
        ->set('search', 'travel')
        ->assertSee('Folding travel mug')
        ->assertSeeHtml('href="'.route('aura.product.view', $product).'"');
});

test('zero is a search term', function () {
    GlobalSearchModel::create(['title' => 'Room 10']);
    GlobalSearchModel::create(['title' => 'Room 11']);

    Livewire::test(GlobalSearch::class)
        ->set('search', '0')
        ->assertSee('Room 10')
        ->assertDontSee('Room 11');
});

test('only loads the first fifteen matching records across resources', function () {
    Aura::registerResources([GlobalSearchProduct::class]);
    Aura::setModel(new GlobalSearchProduct);
    GlobalSearchModel::create(['title' => 'Canvas guide']);
    foreach (range(1, 20) as $number) {
        GlobalSearchProduct::create(['title' => 'Canvas bag '.$number]);
    }

    $loaded = 0;
    GlobalSearchProduct::retrieved(function () use (&$loaded) {
        $loaded++;
    });

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Canvas')
        ->assertSee('Canvas guide')
        ->assertSee('Canvas bag');

    expect($loaded)->toBe(14);
});

test('respects searchable field configuration', function () {
    $post = GlobalSearchModel::create([
        'title' => 'Searchable Title',
        'content2' => 'Searchable Content',
        'description' => 'Unsearchable Description',
    ]);

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Searchable Title')
        ->assertSee('Searchable Title');

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Searchable Content')
        ->assertSee('Searchable Title');

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Unsearchable Description')
        ->assertDontSee('Searchable Title');
});

test('can be disabled via config', function () {
    $post = GlobalSearchModel::create([
        'title' => 'Test Post',
        'content2' => 'Test Content',
        'description' => 'Test Description',
    ]);

    config(['aura.features.global_search' => true]);

    $this->get(route('aura.dashboard'))
        ->assertOk()
        ->assertSee('global-search');

    config(['aura.features.global_search' => false]);

    $this->get(route('aura.dashboard'))
        ->assertOk()
        ->assertDontSee('global-search');

    Livewire::test(GlobalSearch::class)
        ->assertStatus(403);
});

test('returns empty when no matches found', function () {
    $posts = collect([
        GlobalSearchModel::create([
            'title' => 'First Post',
            'content2' => 'Some content',
            'description' => 'Description',
        ]),
        GlobalSearchModel::create([
            'title' => 'Second Post',
            'content2' => 'Other content',
            'description' => 'Other description',
        ]),
    ]);

    Livewire::test(GlobalSearch::class)
        ->set('search', 'NonExistentTerm')
        ->assertSee('No results')
        ->assertDontSee('First Post')
        ->assertDontSee('Second Post');
});

test('can find custom table resource records by table and meta fields', function () {
    Schema::create('global_search_projects', function (Blueprint $table) {
        $table->id();
        $table->string('name')->nullable();
        $table->foreignId('user_id');
        $table->foreignId('team_id')->nullable();
        $table->timestamps();
    });

    Aura::registerResources([
        GlobalSearchCustomTableModel::class,
    ]);
    Aura::setModel(new GlobalSearchCustomTableModel);

    GlobalSearchCustomTableModel::create([
        'name' => 'Custom Search Alpha',
        'meta_1' => 'Hidden Needle',
        'user_id' => $this->user->id,
        ...config('aura.teams') ? ['team_id' => $this->user->current_team_id] : [],
    ]);

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Custom Search Alpha')
        ->assertSee('Custom Search Alpha');

    Livewire::test(GlobalSearch::class)
        ->set('search', 'Hidden Needle')
        ->assertSee('Custom Search Alpha');
});

test('links files to the media index, because they have no view page', function () {
    Aura::registerResources([Attachment::class]);

    Attachment::create([
        'name' => 'North Plan',
        'url' => 'media/north-plan.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024,
        'user_id' => $this->user->id,
    ]);

    Livewire::test(GlobalSearch::class)
        ->set('search', 'North Plan')
        ->assertSee('North Plan')
        ->assertSeeHtml('href="'.route('aura.attachment.index').'"');
});
