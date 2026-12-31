<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->actingAs($this->user = createSuperAdmin());
});

function activeNavigationLinks(string $html): array
{
    preg_match_all('/<a\b[^>]*\bhref="([^"]*)"[^>]*\bclass="[^"]*\bis-active\b[^"]*"/', $html, $matches);

    return array_values(array_unique($matches[1]));
}

test('the users item is active on the user index, view, edit and create pages', function (string $page) {
    $url = match ($page) {
        'index' => route('aura.user.index'),
        'create' => route('aura.user.create'),
        default => route("aura.user.{$page}", ['id' => $this->user->id]),
    };

    $html = $this->get($url)->assertOk()->getContent();

    expect(activeNavigationLinks($html))->toBe([route('aura.user.index')]);
})->with(['index', 'view', 'edit', 'create']);

test('a plugin page renders when its index route needs a parameter', function () {
    // Like Aura Forms: the entries of a form live under the form, so the index route needs {form}.
    Route::middleware(['web', 'auth'])->group(function () {
        Route::get('/admin/test-forms/{form}/entries', fn () => 'index')->name('aura.test-forms.entries.index');
        Route::get('/admin/test-forms/{form}/entries/{entry}', fn () => Blade::render('<x-aura::layout.app>Plugin entry</x-aura::layout.app>'))
            ->name('aura.test-forms.entries.view');
    });
    app('router')->getRoutes()->refreshNameLookups();

    $html = $this->get('/admin/test-forms/1/entries/2')
        ->assertOk()
        ->assertSee('Plugin entry')
        ->getContent();

    expect(activeNavigationLinks($html))->toBe([]);
});

test('a plugin nav item is active on a page below its index route that needs a parameter', function () {
    Route::middleware(['web', 'auth'])->group(function () {
        Route::get('/admin/test-forms/{form}/entries', fn () => 'index')->name('aura.test-forms.entries.index');
        Route::get('/admin/test-forms/{form}/entries/{entry}/edit', fn () => Blade::render(
            '<x-aura::navigation.item route="aura.test-forms.entries.index" href="/admin/test-forms">Entries</x-aura::navigation.item>'
        ))->name('aura.test-forms.entries.edit');
    });
    app('router')->getRoutes()->refreshNameLookups();

    $html = $this->get('/admin/test-forms/1/entries/2/edit')->assertOk()->getContent();

    expect(activeNavigationLinks($html))->toBe(['/admin/test-forms']);
});
