<?php

use Aura\Base\Facades\Aura;
use Aura\Base\Resources\Option;
use Aura\Base\Resources\Team;

/**
 * Aura::getOption() caches for an hour under `{team}.aura.{name}` (teams) or
 * `aura.{name}` (no teams). Aura::updateOption() writes the option row but used
 * to leave those entries in place, so a write stayed invisible for the rest of
 * the TTL — including within the same request.
 */
beforeEach(function () {
    $this->actingAs($this->user = createSuperAdmin());
});

test('updateOption is visible to the very next getOption', function () {
    // Warm the cache with the empty default first — that is the case that used
    // to stick.
    expect(Aura::getOption('cache-invalidation'))->toBe([]);

    Aura::updateOption('cache-invalidation', ['flag' => true]);

    expect(Aura::getOption('cache-invalidation'))->toBe(['flag' => true]);
});

test('a second updateOption overwrites the previously cached value', function () {
    Aura::updateOption('cache-invalidation', ['flag' => true]);
    expect(Aura::getOption('cache-invalidation'))->toBe(['flag' => true]);

    Aura::updateOption('cache-invalidation', ['flag' => false]);

    expect(Aura::getOption('cache-invalidation'))->toBe(['flag' => false]);
});

test('cached user preferences follow the current team in both directions', function () {
    $first = $this->user->currentTeam;
    $second = Team::factory()->create();
    $this->user->refresh();

    $this->user->updateOption('bookmarks', ['Movie 1']);
    $this->user->updateOption('columns.Movie', ['title' => true]);
    $this->user->updateOption('sidebar', ['Catalog']);
    $this->user->updateOption('sidebarToggled', false);
    expect($this->user->getOptionBookmarks())->toBe(['Movie 1'])
        ->and($this->user->getOptionColumns('Movie'))->toBe(['title' => true])
        ->and($this->user->getOption('columns.*')->all())->toBe(['Movie' => ['title' => true]])
        ->and($this->user->getOptionSidebar())->toBe(['Catalog'])
        ->and($this->user->getOptionSidebarToggled())->toBeFalse();

    expect($this->user->switchTeam($first))->toBeTrue();
    expect($this->user->getOptionBookmarks())->toBe([])
        ->and($this->user->getOptionColumns('Movie'))->toBe([])
        ->and($this->user->getOption('columns.*'))->toBeEmpty()
        ->and($this->user->getOptionSidebar())->toBe([])
        ->and($this->user->getOptionSidebarToggled())->toBeTrue();

    $this->user->updateOption('bookmarks', ['Movie 2']);
    expect($this->user->getOptionBookmarks())->toBe(['Movie 2']);
    expect($this->user->switchTeam($second))->toBeTrue();
    expect($this->user->getOption('bookmarks'))->toBe(['Movie 1']);
})->skip(fn () => ! config('aura.teams'), 'Switching requires teams.');

test('renaming and deleting user options invalidates direct and wildcard reads', function () {
    $this->user->updateOption('columns.Movie', ['title' => true]);
    expect($this->user->getOption('columns.Movie'))->toBe(['title' => true])
        ->and($this->user->getOption('columns.*')->all())->toHaveKey('Movie')
        ->and($this->user->getOptionColumns('Actor'))->toBe([]);

    $option = Option::where('name', 'user.'.$this->user->id.'.columns.Movie')->sole();
    $option->update(['name' => 'user.'.$this->user->id.'.columns.Actor']);

    expect($this->user->getOption('columns.Movie'))->toBeNull()
        ->and($this->user->getOptionColumns('Actor'))->toBe(['title' => true])
        ->and($this->user->getOption('columns.*')->all())->toBe(['Actor' => ['title' => true]]);

    $this->user->deleteOption('columns.Actor');
    expect($this->user->getOptionColumns('Actor'))->toBe([])
        ->and($this->user->getOption('columns.*'))->toBeEmpty();
});
