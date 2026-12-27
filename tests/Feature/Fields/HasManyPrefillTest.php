<?php

use Aura\Base\Facades\Aura;
use Aura\Base\Livewire\Resource\Create;
use Aura\Base\Livewire\Resource\View;
use Aura\Base\Resource;
use Livewire\Livewire;

class RelatedCompany extends Resource
{
    public static ?string $slug = 'company';

    public static string $type = 'Company';

    public static function getFields(): array
    {
        return [
            ['name' => 'Contacts', 'slug' => 'contacts', 'type' => 'Aura\\Base\\Fields\\HasMany', 'resource' => RelatedContact::class, 'column' => 'parent_id', 'foreign_key' => 'parent_id'],
            ['name' => 'Partners', 'slug' => 'partners', 'type' => 'Aura\\Base\\Fields\\HasMany', 'resource' => RelatedContact::class, 'reverse' => true, 'reverse_slug' => 'companies', 'foreign_key' => 'companies'],
        ];
    }
}

class RelatedContact extends Resource
{
    public static ?string $slug = 'contact';

    public static string $type = 'Contact';

    public static function getFields(): array
    {
        return [
            ['name' => 'Company', 'slug' => 'parent_id', 'type' => 'Aura\\Base\\Fields\\BelongsTo', 'resource' => RelatedCompany::class, 'validation' => 'required|integer'],
            ['name' => 'Partners', 'slug' => 'companies', 'type' => 'Aura\\Base\\Fields\\AdvancedSelect', 'resource' => RelatedCompany::class],
        ];
    }
}

beforeEach(function () {
    $this->actingAs(createSuperAdmin());
    Aura::registerResources([RelatedCompany::class, RelatedContact::class]);
    Aura::registerRoutes('company', RelatedCompany::class);
    Aura::registerRoutes('contact', RelatedContact::class);
    Aura::clearRoutes();
    $this->company = RelatedCompany::create(['title' => 'Northwind']);
});

test('related create links distinguish single and multiple selections', function () {
    $id = $this->company->id;

    Livewire::test(View::class, ['slug' => 'company', 'id' => $id])
        ->assertSeeHtml('href="'.route('aura.contact.create', ['parent_id' => $id]).'"')
        ->assertSeeHtml('href="'.route('aura.contact.create', ['companies' => [$id]]).'"');
});

test('the related form saves a single company id and preserves multi-select arrays', function () {
    $id = $this->company->id;

    Livewire::withQueryParams(['parent_id' => [(string) $id], 'companies' => [(string) $id]])
        ->test(Create::class, ['slug' => 'contact'])
        ->assertSet('form.fields.parent_id', $id)
        ->assertSet('form.fields.companies', [$id])
        ->call('save')
        ->assertHasNoErrors();

    expect(RelatedContact::sole()->parent_id)->toBe($id);
});
