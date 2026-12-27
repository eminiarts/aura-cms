<?php

use Aura\Base\Facades\Aura;
use Aura\Base\Resource;

class BrowserSearchProduct extends Resource
{
    public static ?string $slug = 'product';

    public static string $type = 'Product';

    public static function getFields(): array
    {
        return [
            ['name' => 'Title', 'type' => 'Aura\\Base\\Fields\\Text', 'slug' => 'title', 'validation' => 'required', 'searchable' => true, 'on_index' => true],
            ['name' => 'SKU', 'type' => 'Aura\\Base\\Fields\\Text', 'slug' => 'sku', 'searchable' => true, 'on_index' => true],
        ];
    }

    public function title(): string
    {
        return (string) $this->title;
    }
}

beforeEach(function () {
    $this->actingAs(createSuperAdmin());
    Aura::registerResources([BrowserSearchProduct::class]);
    Aura::registerRoutes('product', BrowserSearchProduct::class);
    Aura::captureBaselineState();
});

test('an editor can create a product, change its SKU and find it by the new code', function () {
    $page = visit('/admin/product/create');

    $page->fill('#resource-field-title', 'Cotton tote')
        ->fill('#resource-field-sku', 'TOTE-17')
        ->press('Save')
        ->assertVisible('[data-aura-resource="product"][data-aura-page="edit"]')
        ->assertValue('#resource-field-sku', 'TOTE-17')
        ->fill('#resource-field-sku', 'TOTE-18')
        ->press('Save')
        ->assertSee('Successfully updated');

    $product = BrowserSearchProduct::sole();
    expect($product->sku)->toBe('TOTE-18');
    BrowserSearchProduct::create(['title' => 'Wool socks', 'sku' => 'SOCK-2']);

    $page->navigate('/admin/product')
        ->assertSee('Cotton tote')
        ->assertSee('Wool socks')
        ->type('table-search', 'TOTE-18')
        ->assertDontSee('Wool socks')
        ->assertSee('Cotton tote')
        ->click('.aura-topbar-search')
        ->type('#docsearch-input', 'TOTE-18')
        ->assertSeeIn('.aura-search-panel', 'Cotton tote')
        ->keys('#docsearch-input', 'Enter')
        ->assertPathIs('/admin/product/'.$product->id)
        ->assertSee('Cotton tote');
});

test('pressing enter on an empty search does not error', function () {
    $page = visit('/admin');

    $page->click('.aura-topbar-search')
        ->type('#docsearch-input', 'UnavailableProduct')
        ->assertSeeIn('.aura-search-panel', 'No results')
        ->keys('#docsearch-input', 'Enter')
        ->keys('#docsearch-input', 'Escape')
        ->assertSeeIn('.aura-search-panel', 'Last visited pages')
        ->assertNoJavaScriptErrors();
});

test('keyboard search keeps long lists and the selected result visible', function () {
    foreach (range(1, 15) as $number) {
        BrowserSearchProduct::create(['title' => 'Tote bag '.$number]);
    }

    $page = visit('/admin');
    $page->resize(1200, 568)
        ->click('.aura-topbar-search')
        ->type('#docsearch-input', 'Tote')
        ->assertSeeIn('.aura-search-panel', 'Tote bag 15')
        ->assertScript('document.querySelector(".aura-search-panel").getBoundingClientRect().top >= 0')
        ->keys('#docsearch-input', 'ArrowUp')
        ->assertScript('document.querySelector(".aura-search-panel .select-item:last-child").getBoundingClientRect().bottom <= innerHeight');
});

test('typing a slash in a title keeps focus and the search shortcut works from the page', function () {
    visit('/admin/product/create')
        ->type('#resource-field-title', 'Light')
        ->keys('#resource-field-title', '/')
        ->assertValue('#resource-field-title', 'Light/')
        ->assertMissing('.aura-search-panel')
        ->keys('.aura-topbar-search', 'Control+k')
        ->assertVisible('#docsearch-input')
        ->keys('#docsearch-input', 'Escape')
        ->assertMissing('.aura-search-panel')
        ->keys('.aura-topbar-search', '/')
        ->assertVisible('#docsearch-input')
        ->assertNoJavaScriptErrors();
});
