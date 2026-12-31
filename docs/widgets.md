# Widgets

Resource widgets display values and charts between the list page header and its toolbar. Each widget is a Livewire component, and the widgets share a date range. Define the widgets in the resource's static `getWidgets()` method.

The default dashboard is separate. It calculates its own resource counts and recent activity and does not read resource widget definitions.

## Add widgets to a resource

Use a fully qualified widget class name in each definition:

~~~php
use Aura\Base\Resource;
use Aura\Base\Widgets\SparklineBar;
use Aura\Base\Widgets\ValueWidget;

class Order extends Resource
{
    public static string $type = 'Order';

    public static ?string $slug = 'order';

    public static function getWidgets(): array
    {
        return [
            [
                'name' => 'Orders in :period',
                'slug' => 'total-orders',
                'type' => ValueWidget::class,
                'method' => 'count',
                'style' => ['width' => '33.33'],
            ],
            [
                'name' => 'Orders by day',
                'slug' => 'orders-by-day',
                'type' => SparklineBar::class,
                'style' => ['width' => '66.66'],
            ],
        ];
    }
}
~~~

Resources have no widgets by default. If you do not need any, leave the generated method unchanged:

~~~php
public static function getWidgets(): array
{
    return [];
}
~~~

No separate registration step is needed. The index reads the definitions through `Resource::widgets()` and renders them in the shared widget container. This method returns the definitions unchanged as a collection, or `null` when none are defined.

Use these keys in a definition:

| Key | Used by | Description |
| --- | --- | --- |
| name | All built-in widgets | Header text. In views that use `title()`, `:period` expands to a label such as “last 30 days”. |
| slug | All built-in widgets | Identifier used for the Livewire key and the base cache key. Keep it unique within the resource. |
| type | All widgets | The Livewire component class to mount. |
| column | ValueWidget, Sparkline, Bar, Pie, Donut | A table field or meta field used by the calculation. |
| method | ValueWidget, Sparkline, Bar, Pie, Donut | count, sum, avg, min, or max. The default is count for calculations. |
| style.width | The container | Relative width for compact widgets, percentage width for cards. |
| previous | ValueWidget, Bar | On ValueWidget, false hides the comparison display. On Bar, the presence of the key adds the previous series to the chart. |
| goal | ValueWidget | A positive numeric target. The full card displays progress toward the target. |
| queryScope | Built-in aggregate widgets | The name of a no-argument Eloquent scope declared for reporting on the resource. |
| cache.duration | ValueWidget, Pie, Donut, and custom widgets that use the base properties | The value passed to Laravel's cache remember call. The default is 60. |

Keep widget definitions serializable. Aura removes closures and unsupported objects before Livewire stores the definition. Use a named `queryScope` rather than a `query` closure.

## Built-in widget classes

All built-in widget classes use the `Aura\Base\Widgets` namespace.

| Class | Output | Data |
| --- | --- | --- |
| ValueWidget | One value, a previous-period value, and a percentage change, or a goal progress bar | count, sum, avg, min, or max |
| Sparkline | Compact area chart | Daily values for the current and previous periods |
| SparklineArea | Area sparkline view | The Sparkline calculation |
| SparklineBar | Bar sparkline view | The Sparkline calculation |
| Bar | Bar chart with axes | The Sparkline calculation |
| Pie | Pie chart | Values grouped by a field, or one Total value without a column |
| Donut | Donut chart | Values grouped by a field, or one Total value without a column |

The area sparkline, bar sparkline, and bar chart extend `Sparkline`. They share its calculations and date grouping, but use different views.

### ValueWidget

The value widget compares the selected period with the preceding period of equal length. It shows a percentage change when the previous value is nonzero. Set `previous` to `false` to hide the comparison.

~~~php
[
    'name' => 'Average rating',
    'slug' => 'average-rating',
    'type' => ValueWidget::class,
    'method' => 'avg',
    'column' => 'vote_average',
    'style' => ['width' => '33.33'],
],
~~~

By default, the widget counts records and ignores the selected column. To calculate a sum, average, minimum, or maximum, set `method` to `sum`, `avg`, `min`, or `max` and choose a `column`. This can be a physical table field or a meta field. Use a physical `Number` column for decimal metrics. The fallback for numeric meta values uses a signed-integer SQL cast, which can lose fractional precision and is not portable to every database.

To filter a count or a supported numeric column, set `queryScope` to a no-argument Eloquent scope name such as `published`. Implement [DeclaresReportingQueryScopes](/docs/api-reference#optional-resource-contracts) on the resource and return that name from `reportingQueryScopes()`. The reporting engine checks `viewAny`, keeps the resource scopes, and calls `indexQuery($query)` when defined. Make its second table parameter optional.

Set a positive `goal` to show progress in the full card. The compact list uses the value and comparison layout.

~~~php
[
    'name' => 'Revenue target',
    'slug' => 'revenue-target',
    'type' => ValueWidget::class,
    'method' => 'sum',
    'column' => 'total',
    'goal' => 50000,
    'style' => ['width' => '33.33'],
],
~~~

### Sparkline family

All sparkline widgets and the bar chart group records by day using the resource's `created_at` column. Days without records have a value of zero.

These widgets return data for both the current and previous periods. The bar chart only displays the previous period when its definition contains a `previous` key:

~~~php
[
    'name' => 'Orders by day',
    'slug' => 'orders-by-day',
    'type' => SparklineBar::class,
    'style' => ['width' => '50'],
],
[
    'name' => 'Orders with comparison',
    'slug' => 'orders-with-comparison',
    'type' => Bar::class,
    'previous' => true,
    'style' => ['width' => '50'],
],
~~~

By default, these widgets count records per day. They also support sums, averages, minimums, and maximums for numeric physical fields on registered resources. Meta fields support these calculations through the legacy query path. If the method or column cannot be used, the widgets fall back to counting records. This includes physical fields that are not supported numeric fields.

~~~php
// Counts rows per day.
[
    'name' => 'Signups by day',
    'slug' => 'signups-by-day',
    'type' => SparklineArea::class,
],

// Aggregates the numeric meta field named score.
[
    'name' => 'Score by day',
    'slug' => 'score-by-day',
    'type' => SparklineArea::class,
    'method' => 'sum',
    'column' => 'score',
],
~~~

The grouping date cannot be changed by passing a date column. Built-in sparklines always group by `created_at`.

### Pie and Donut

Pie and donut charts group records by the selected `column` and count the records in each group. Without a column, they return a single count labelled Total. They also support sums, averages, minimums, and maximums of numeric values. You can use physical fields or meta fields, subject to the resource's field and storage configuration.

~~~php
[
    'name' => 'Orders by status',
    'slug' => 'orders-by-status',
    'type' => Donut::class,
    'column' => 'status',
    'style' => ['width' => '50'],
],
~~~

The charts display the current period's grouped values. They also calculate and cache values for the preceding period.

## Date ranges

The widget row shares one date selection. When it mounts, the container reads the resource's public `widgetSettings` property. The default range is the last 30 days, using `30d`. The widget container understands these range keys.

| Key | Range |
| --- | --- |
| 1d, 7d, 30d, 60d, 90d, 180d, 365d | The selected number of days ending today. |
| ytd | Start of the current year through today. |
| qtd | Start of the current quarter through today. |
| mtd | Start of the current month through today. |
| wtd | Start of the current week through today. |
| last-year | The previous full year. |
| last-quarter | The previous full quarter. Add this key to `options` to offer it in the selector. |
| last-month | The previous full month. |
| last-week | The previous full week. |
| custom | Initializes to the last 30 days, then shows date inputs in the container. |
| all | Use as a default for an all-time value, pie, or donut widget. The selector omits this key. |

Configure the default and the labels shown in the select:

~~~php
public array $widgetSettings = [
    'default' => '30d',
    'options' => [
        '7d' => '7 Days',
        '30d' => '30 Days',
        'mtd' => 'Month to date',
        'ytd' => 'Year to date',
        'custom' => 'Custom',
    ],
];
~~~

Changing the preset or editing a valid custom range sends a `dateFilterUpdated` event. Both dates selected in the form are included. The event carries the start of the first day and the midnight immediately after the final day, so queries use `>=` and `<`. Daily charts accept at most 400 days. The last valid values stay visible while a date is missing or the end date precedes the start.

Use a bounded range such as `30d` for a row that includes time-series charts. With no date bounds, `ValueWidget`, `Pie`, and `Donut` aggregate all visible records. Sparklines and `Bar` use the last 30 days. The date selector omits `all` even when the application sets it as the default.

## How widgets render on an index page

The resource index enables widgets when it mounts the table. Set `widgets => false` in `indexTableSettings()` to hide them. A standalone table has widgets disabled by default.

~~~blade
<livewire:aura::table
    :model="$resource"
    :settings="array_merge(['widgets' => true], $resource->indexTableSettings())"
/>
~~~

The table's `widgets_before` and `widgets_after` injection points surround the widget container. The index uses its compact layout. Value widgets and sparklines share one row. On phones, the date picker moves above this row. Bar, pie, and donut charts keep their own cards below it.

To render full cards on a custom page, mount the container without the compact option.

~~~blade
@if ($widgets = $resource->widgets())
    @livewire('aura::widgets', ['widgets' => $widgets, 'model' => $resource])
@endif
~~~

Each child receives the widget definition, resource instance, and selected `start` and `end` dates. To opt into the compact layout, override `public static function supportsCompact(): bool` and return `true`, then handle `$compact` in the view.

A custom definition can use its fully qualified component class directly. If you need a Livewire alias, the built-in container uses `aura::widgets`. Its widget aliases are `aura::widgets.value-widget`, `aura::widgets.sparkline-area`, `aura::widgets.sparkline-bar`, `aura::widgets.bar`, `aura::widgets.pie`, and `aura::widgets.donut`.

## Build a custom widget

To build a custom widget, extend `Aura\Base\Widgets\Widget`. Calculate a value for the supplied dates, return a view, and listen for `dateFilterUpdated` to handle date changes.

The base class provides the following properties and methods:

| Purpose | Members |
| --- | --- |
| Widget definition and resource | `widget`, `model` |
| Date range | `start`, `end` |
| Loading state | `loaded`, `isCached` |
| Cache settings | `cacheKey`, `cacheDuration` |
| Formatting and lifecycle | `format()`, `title()`, `periodLabel()`, `comparisonLabel()`, `loadWidget()`, `mount()` |

~~~php
<?php

namespace App\Aura\Widgets;

use Aura\Base\Widgets\Widget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;

class OpenTicketsWidget extends Widget
{
    public function getValuesProperty(): array
    {
        Gate::authorize('viewAny', $this->model);

        return cache()->remember($this->cacheKey, $this->cacheDuration, function (): array {
            $query = $this->model->newQuery()->where('status', 'open');

            if ($this->start !== null && $this->end !== null) {
                $query->where('created_at', '>=', $this->start)
                    ->where('created_at', '<', $this->end);
            }

            return ['current' => $this->format($query->count())];
        });
    }

    public function render(): View
    {
        return view('widgets.open-tickets');
    }

    #[On('dateFilterUpdated')]
    public function updateDateRange($start, $end): void
    {
        $this->start = $start;
        $this->end = $end;
    }
}
~~~

This example assumes a physical `status` column. Apply any extra visibility rules the host uses in its list query. Save the view in `resources/views/widgets/open-tickets.blade.php` and keep a single root element while the widget loads.

~~~blade
<div class="aura-card" @if (! $isCached) wire:init="loadWidget" @endif>
    @if ($loaded)
        <div class="p-2">
            <span class="text-sm font-semibold">{{ $widget['name'] }}</span>
            <div class="text-4xl font-medium">{{ $this->values['current'] }}</div>
        </div>
    @else
        <div class="p-2" aria-hidden="true">
            <div class="w-16 h-6 bg-gray-200 rounded"></div>
        </div>
    @endif
</div>
~~~

Reference the class in the resource:

~~~php
[
    'name' => 'Open tickets',
    'slug' => 'open-tickets',
    'type' => \App\Aura\Widgets\OpenTicketsWidget::class,
    'style' => ['width' => '25'],
],
~~~

Use `30d` as the default range for this example. The widget reuses the built-in cache properties. If no date bounds are provided, it counts all visible open tickets.

## Discovery and registration

Configure widget discovery in `config/aura-settings.php`:

~~~php
'widgets' => [
    'namespace' => 'App\\Aura\\Widgets',
    'path' => app_path('Aura/Widgets'),
    'register' => [],
],
~~~

When the application boots, Aura scans the configured directory and maps the PHP file paths to class names in the configured namespace. It adds these classes to a global widget registry.

To work with this registry directly, use `Aura::getAppWidgets()` to scan for classes, `Aura::registerWidgets()` to add classes, and `Aura::getWidgets()` to retrieve the registered list.

Resource index pages use the definitions returned by the resource's `getWidgets()` method, independently of this registry. The default dashboard uses neither source.

The current discovery code does not read the configuration's `register` array. To add classes to the registry, register them explicitly in a service provider:

~~~php
use Aura\Base\Facades\Aura;

Aura::registerWidgets([
    \Acme\Tickets\Widgets\OpenTicketsWidget::class,
]);
~~~

Classes referenced directly in a resource's widget definitions do not need global registration.

## Resource widgets and the default dashboard

Resource widgets appear on the resource index, in a shared container above its table.

The default dashboard shows up to four application resources that appear in navigation and that the current user can browse. It calculates totals, 30-day counts, and activity charts, then lists recent records and media. Its empty state offers actions the current user can perform. It does not read `getWidgets()`.

To add your own section to the default dashboard, register a view for the `dashboard_stats`, `dashboard_main`, or `dashboard_side` injection point. See [Hooks and events](/docs/hooks-events) for the example. When `dashboard_main` or `dashboard_side` renders content, the default count cards are not shown, so also supply `dashboard_stats` if you want counts.

To replace the dashboard completely, set the `components.dashboard` setting in `config/aura.php` to your own Livewire component. The default is `Aura\Base\Livewire\Dashboard`.

## Caching

Value, pie, and donut widgets cache their calculated values using Laravel's `cache()->remember()`. Set `cache.duration` to override the default duration of 60. Aura passes this value to Laravel's cache API unchanged.

Aura separates cached results by the signed-in user, current team, resource type, widget class and slug, method, column, query scope, and date range. Two team members can have different record visibility, so they do not share a cached count.

Sparklines and bar charts do not use the base cache for their calculations. Custom widgets can use the `cacheKey` and `cacheDuration` properties to cache their own values.

## Related guides

- [Resources](/docs/resources) covers widget definitions on the resource.
- [Table](/docs/table) explains the table's widget setting and index query.
- [API reference](/docs/api-reference#optional-resource-contracts) shows how to declare an allowed reporting scope.
