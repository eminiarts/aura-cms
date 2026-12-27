# Global search

Global search lets users find records across registered resources and users. When the search box is empty, it shows recent pages and bookmarks. Aura includes it in the default layout when `aura.features.global_search` is enabled.

Search runs directly against your database using the searchable fields on each resource. It uses SQL `LIKE` queries and needs no separate search index or external search engine. Aura does not provide an Artisan command to build a search index.

![Global search modal](/images/docs/global-search/global-search-modal.png)

## Enable and mount global search

Global search is enabled by default:

```php
// config/aura.php
return [
    'features' => [
        'global_search' => true,
    ],
];
```

The default app layout mounts the component when the flag is true:

```blade
@if (config('aura.features.global_search'))
    <livewire:aura::global-search />
@endif
```

Set the flag to `false` to remove search and its top bar button. A separately mounted instance also returns HTTP 403 while the feature is disabled.

## Open search

Open **Search** in the top bar, or press `/` or Command+K. On smaller screens, use the magnifying glass. The controls dispatch a `search` event from the default layout.

The current layout registers the Command+K binding. It does not register a separate Ctrl+K binding.

The event toggles the modal and focuses the search input. Search updates after a 300 millisecond debounce and accepts at most 64 characters. Use the arrow keys to move through the list and Enter to open the selected link. Long result lists scroll to keep the current selection visible.

## Exclude a resource

Resources participate in global search by default. Set their `$globalSearch` property to `false` to exclude them:

```php
use Aura\Base\Resource;

class InternalNote extends Resource
{
    public static $globalSearch = false;
}
```

Read the effective value with `InternalNote::getGlobalSearch()`.

The component also excludes these slugs before it searches, even if the resource property is true:

```text
resource, flow, flowlog, operation, flowoperation,
operationlog, option, team, user
```

The built-in permission and role resources disable global search through their resource property. Options and teams are excluded by both the property and the slug list. Aura searches users separately, so the user slug is also excluded from the resource queries.

## Mark fields as searchable

Set `searchable` to `true` on each input field you want to search. Define the option alongside the field's name, slug, and type:

```php
use Aura\Base\Resource;

class Post extends Resource
{
    public static string $type = 'Post';

    public static ?string $slug = 'post';

    public function title(): string
    {
        return (string) $this->title;
    }

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Title',
                'slug' => 'title',
                'type' => 'Aura\\Base\\Fields\\Text',
                'searchable' => true,
            ],
            [
                'name' => 'Summary',
                'slug' => 'summary',
                'type' => 'Aura\\Base\\Fields\\Textarea',
                'searchable' => true,
            ],
            [
                'name' => 'Internal note',
                'slug' => 'internal_note',
                'type' => 'Aura\\Base\\Fields\\Textarea',
                'searchable' => false,
            ],
        ];
    }
}
```

To retrieve the searchable input fields, call `getSearchableFields()`. It includes fields with any truthy value for the option:

```php
$slugs = (new Post)->getSearchableFields()->pluck('slug')->all();
```

If a resource has no searchable input fields, the global-search component skips it. The `on_index` option controls table columns. It does not make a field searchable.

## How matching works

Search starts with each resource's normal Eloquent query and matches the search term anywhere in a searchable field's stored value, using `LIKE '%term%'`.

Table fields are searched on the resource table. For meta fields, Aura uses an `EXISTS` subquery against the meta table. That subquery checks the resource key, morph type, and meta key so it matches values belonging to the correct record and field.

The resource's storage settings determine where Aura searches. Default resources can search both fillable columns on the posts table and meta fields. Custom-table resources can also search both table columns and meta fields when `$usesMeta` is true. When it is false, every searchable input field must be a column on the resource table.

The query reads stored values. It does not resolve a related record's title, a computed field value, or a field's display output before matching. Use a searchable field whose stored table or meta value contains the text users need to find.

Search visits resources in registration order. It stops after 15 matches across the entire list. If space remains, it includes matching users after the resource results. There is no separate quota per resource and no relevance ranking.

## Permissions and team scoping

Aura searches only resource types that the current user is allowed to browse. It checks each resource's `viewAny` ability through Laravel's gate before running the query. The same check applies to user searches, which match names and email addresses.

Each query also keeps the resource's normal global scopes. With teams enabled, ordinary resource results are limited to the current team. The resource's `scope` permission can further limit results to the current user's records. Disabling teams removes the team scope. Global admins follow the normal user and team-scope rules.

The search permission check applies to the resource type. When a user opens a result, the resource view component separately checks the `view` ability for that record.

## Result display and limits

An empty query shows recent pages and bookmarks. The string `0` is a valid search term.

Each result shows the resource icon, record ID, `title()`, and type. Override `title()` on your resource to show a meaningful label. The default is the resource type and record ID.

The result link uses `viewUrl()` when available and falls back to `indexUrl()`. For example, a matching attachment opens the Media Library because attachments have no individual view route.

Aura groups matches by `getType()`, including user matches. Users are matched by name and email.

## Keyboard controls

| Shortcut | Action |
| --- | --- |
| Command+K or Ctrl+K | Open global search from the page. |
| `/` | Open search when the focus is outside an input or editor. |
| Escape | Clear the query when it is non-empty. Press it again to close the modal. |
| Up and Down | Move through search results, recent pages, or bookmarks. |
| Enter | Open the selected link. |
| Command+1 through Command+9 | Open bookmark 1 through bookmark 9 when that bookmark exists. |

The shortcuts leave text inputs, selects and rich text editors alone. For example, typing a slash in a title keeps the form in focus.

## Recent pages and bookmarks

Recent pages are stored in the browser. On each `DOMContentLoaded` event, Aura saves the page title and URL at the start of the history, removes any older entry for that URL, and keeps the five most recent pages. Search reads this history when it initializes. The entries live in `localStorage` under `visitedPages`, so clearing browser storage removes them.

Bookmarks belong to the current user and, with teams enabled, the current team. Aura stores their URLs and titles in the `user.{id}.bookmarks` option. The `User::getOptionBookmarks()` method reads them and caches the value for one hour.

The bookmark button appears only when both `aura.features.bookmarks` and `aura.features.global_search` are enabled. Toggling it updates the saved URLs and titles. The search modal displays saved bookmarks whenever the query is empty, even if the bookmarks feature is disabled. Disabling that feature hides the button but leaves existing bookmarks visible in search.

The first nine saved bookmarks have Command+number handlers. The stored bookmark order controls their numbers.

## Customize the component

A replacement can reuse the permission and team checks in `Aura\Base\Livewire\GlobalSearch`. For example, to alphabetize matches within each group, save this class in `app/Livewire/CustomGlobalSearch.php`.

```php
<?php

namespace App\Livewire;

use Aura\Base\Livewire\GlobalSearch;
use Illuminate\Support\Collection;

class CustomGlobalSearch extends GlobalSearch
{
    public function getSearchResultsProperty(): Collection
    {
        return collect(parent::getSearchResultsProperty())
            ->map(fn (Collection $group) => $group
                ->sortBy(fn ($record) => $record->title())
                ->values());
    }
}
```

In your application service provider's `boot()` method, register it under the same Livewire name after Aura has registered its components.

```php
\Livewire\Livewire::component('aura::global-search', \App\Livewire\CustomGlobalSearch::class);
```

This changes the order of the returned matches, keeping the 15-result limit. The default view expects groups keyed by type. Each result must expose `id`, `view_url`, `getIcon()`, `getType()`, and `title()`.

## Source files and focused tests

The implementation is in:

- `src/Livewire/GlobalSearch.php`
- `resources/views/livewire/global-search.blade.php`
- `resources/views/components/layout/app.blade.php`
- `resources/views/components/layout/topbar.blade.php`
- `resources/js/app.js`
- `src/Resource.php` and `src/Traits/Concerns/AuraResourceMeta.php`

Focused coverage is in:

- `tests/Feature/GlobalSearchTest.php`
- `tests/Feature/Security/GlobalSearchAuthorizationTest.php`
- `tests/Feature/Security/RemainingSecurityGapsTest.php`
- `tests/Feature/Aura/FeaturesSettingsConfigTest.php`
