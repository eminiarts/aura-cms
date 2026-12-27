# Customizing views

Aura's resource pages are full-page Livewire components. You can customize a resource page's markup by choosing a different Blade view. If you also need new actions or state, you can replace its Livewire component. Aura provides separate resource methods for choosing the view and the component class.

## Choose a customization point

Use the smallest extension point that fits the change:

- Override a resource view method when the page markup needs to change.
- Override a table view method or a table setting when only the listing changes.
- Register an injection point when you need to add content at a location that a core view already exposes.
- Replace a resource page component when you need new Livewire state, actions, lifecycle hooks, or a different layout.
- Publish package views when you need to edit a shared package view. Published files need maintenance when Aura is upgraded.

## View names and package paths

The paths below are relative to the Aura package root. A view name uses Laravel's dot notation.

| Purpose | Package file | Default view name or component hook |
| --- | --- | --- |
| Resource index | `resources/views/livewire/resource/index.blade.php` | `aura::livewire.resource.index`, returned by `indexView()` |
| Resource create page | `resources/views/livewire/resource/create.blade.php` | `aura::livewire.resource.create`, returned by `createView()` |
| Resource edit page | `resources/views/livewire/resource/edit.blade.php` | `aura::livewire.resource.edit`, returned by `editView()` |
| Resource detail page | `resources/views/livewire/resource/view.blade.php` | `aura::livewire.resource.view`, returned by `viewView()` |
| Edit page header | `resources/views/livewire/resource/edit-header.blade.php` | `aura::livewire.resource.edit-header`, returned by `editHeaderView()` |
| Detail page header | `resources/views/livewire/resource/view-header.blade.php` | `aura::livewire.resource.view-header`, returned by `viewHeaderView()` |
| Table Livewire wrapper | `resources/views/livewire/table.blade.php` | `aura::livewire.table`, returned by `tableComponentView()` |
| Standard table wrapper | `resources/views/components/table/index.blade.php` | `aura::components.table.index` |
| Standard list and row views | `resources/views/components/table/list-view.blade.php` and `row.blade.php` | `aura::components.table.list-view` and `aura::components.table.row` |
| Aura application layout | `resources/views/components/layout/app.blade.php` | `aura::layout.app` as a Blade component alias, `aura::components.layout.app` as a Livewire layout view |

The last row contains two different names for the same file. Blade's anonymous component resolver uses `aura::layout.app`. Livewire's `->layout()` method and `#[Layout]` attribute use the view name `aura::components.layout.app`.

## Overriding resource views

To replace a page's markup, override the corresponding view method on your resource. Return the name of an existing application view or a package view in the `aura::` namespace. Keep the resource's existing fields and identity when adding these methods.

```php
namespace App\Aura\Resources;

use Aura\Base\Resource;

class Product extends Resource
{
    public static string $type = 'Product';

    public static ?string $slug = 'product';

    public function indexView(): string
    {
        return 'aura.products.index';
    }

    public function createView(): string
    {
        return 'aura.products.create';
    }

    public function editView(): string
    {
        return 'aura.products.edit';
    }

    public function viewView(): string
    {
        return 'aura.products.view';
    }
}
```

For this example, place your Blade files in `resources/views/aura/products`, with a file named for each page, such as `edit.blade.php`.

Each page exposes the data its view needs:

| Page | Available data |
| --- | --- |
| Index | `$resource` and `$slug` |
| Create | `$model`, `$form`, and `$mode`, with fields available through `$this->createFields` |
| Edit | `$model`, `$form`, and `$mode`, with fields available through the computed `$this->editFields` property |
| Detail | `$model`, `$form`, and `$recordLayout` |

Keep the field loop when you customize a form. It passes each field definition to the field's edit component and keeps the form bound to `form.fields.{slug}`:

```blade
{{-- resources/views/aura/products/edit.blade.php --}}
<div>
    @section('title', __('Edit :resource', ['resource' => __($model->singularName())]))

    <x-aura::validation-errors />

    @foreach ($this->editFields as $key => $field)
        @checkCondition($model, $field, $form)
            <x-dynamic-component
                :component="$field['field']->edit()"
                :field="$field"
                :form="$form"
                :mode="$mode"
                wire:key="resource-field-{{ $key }}" />
        @endcheckCondition
    @endforeach

    <x-aura::button wire:click="save">{{ __('Save') }}</x-aura::button>
</div>
```

A minimal index view can keep Aura's table and widgets while changing the surrounding markup:

```blade
{{-- resources/views/aura/products/index.blade.php --}}
<div>
    @section('title', __($resource->pluralName()))

    {{ app('aura')::injectView('index_before') }}

    <p class="mb-4">{{ __('Review prices before publishing the catalogue.') }}</p>

    <livewire:aura::table
        :model="$resource"
        :settings="array_merge(['widgets' => true], $resource->indexTableSettings())" />
</div>
```

The table renders the page heading and widget strip. To add a short line below the existing heading, override `indexDescription(): ?string` on the resource. Use `indexBreadcrumbParent(): ?array` to supply a parent with `title` and `href` keys.

Override `editHeaderView()` or `viewHeaderView()` to change a record header. If you replace the detail page, preserve the [record layout](/docs/record-layouts) includes so registered panels keep rendering.

The default create, edit, and detail views expose `data-aura-resource` and `data-aura-page`. The field wrapper exposes `data-aura-field`. Keep these attributes in custom views if local development tools depend on them. The attributes are part of Aura core. Design Mode requires a separate integration.

## Customizing table views

You can change the listing's page size, display mode, and views on the resource. The following methods provide its defaults through the InteractsWithTable trait. For other table settings, override `indexTableSettings()`.

| Method | Default | Purpose |
| --- | --- | --- |
| `defaultPerPage()` | `10` | Initial page size |
| `defaultTableSort()` | `id` | Initial sort column |
| `defaultTableSortDirection()` | `desc` | Initial sort direction |
| `defaultTableView()` | `list` | Initial display mode |
| `tableView()` | `aura::components.table.list-view` | List view |
| `tableGridView()` | `false` | Grid view. Return a view name to enable it |
| `tableKanbanView()` | `false` | Legacy Kanban view. Return a view name to enable it |
| `rowView()` | `aura::components.table.row` | One row in list mode |
| `tableComponentView()` | `aura::livewire.table` | Outer table Livewire view |
| `showTableSettings()` | `true` | Column and view settings control |

Kanban can also be enabled through the resource's `kanbanSettings()`. When it is enabled without a custom view, the table uses `aura::components.table.kanban-view`.

This resource opens in grid mode and provides custom grid and row views:

```php
class Product extends Resource
{
    public function defaultTableView()
    {
        return 'grid';
    }

    public function tableGridView()
    {
        return 'aura.products.table.grid';
    }

    public function rowView()
    {
        return 'aura.products.table.row';
    }
}
```

To change several table settings together, return them from `indexTableSettings()`. The table merges your settings into its defaults, so you only need to include the keys you want to change:

```php
public function indexTableSettings()
{
    return [
        'per_page' => 25,
        'default_view' => 'grid',
        'search' => false,
        'views' => [
            'grid' => 'aura.products.table.grid',
            'row' => 'aura.products.table.row',
            'bulk_actions' => 'aura.products.table.bulk-actions',
        ],
    ];
}
```

The `views` setting lets you replace individual parts of the table. It accepts these slots:

```php
'views' => [
    'table' => 'aura::components.table.index',
    'list' => $this->model->tableView(),
    'grid' => $this->model->tableGridView(),
    'kanban' => $this->model->tableKanbanView(),
    'filter' => 'aura::components.table.filter',
    'header' => 'aura::components.table.header',
    'row' => $this->model->rowView(),
    'bulk_actions' => 'aura::components.table.bulk-actions',
    'table_header' => 'aura::components.table.table-header',
    'table_footer' => 'aura::components.table.footer',
    'filter_tabs' => 'aura::components.table.filter-tabs',
],
```

An enabled Kanban configuration can still use the package's default view when the legacy view method returns false. The table checks the Kanban settings when resolving this entry.

Inside list, grid, and row views, `$this` refers to the table component. List and grid views also receive `$rows` and `$model`, while a row view receives `$row`. The outer view selected by `tableComponentView()` receives the table data, including `$rows`, `$rowIds`, `$parent`, and `$kanban`.

### Resource-specific table headers

The standard table header checks for an application view before it renders the package header. For a resource whose type is `Post`, create:

```text
resources/views/aura/post/header.blade.php
```

The lookup lowercases `getType()`. The custom header receives `$model` and the table component as `$this`. The `header_before` and `header_after` injection points still surround the header when the table settings enable them.

## Custom field components

A field can use different Blade components for editing and display. Declare their names in the field class's `$edit` and `$view` properties. For example, the built-in text field uses `aura::fields.text` for its input and `aura::fields.view-value` to display the saved value.

Generate an application field with:

```bash
php artisan aura:field Price
```

The command creates the field class at `app/Aura/Fields/Price.php`. It also creates the edit and display views in `resources/views/components/fields`, named `price.blade.php` and `price-view.blade.php`:

```php
namespace App\Aura\Fields;

use Aura\Base\Fields\Field;

class Price extends Field
{
    public $edit = 'fields.price';

    public $view = 'fields.price-view';
}
```

The edit view should bind to the form field path and normally use the Aura field wrapper:

```blade
{{-- resources/views/components/fields/price.blade.php --}}
<x-aura::fields.wrapper :field="$field">
    <x-aura::input.text
        prefix="$"
        wire:model="form.fields.{{ optional($field)['slug'] }}"
        error="form.fields.{{ optional($field)['slug'] }}"
        id="resource-field-{{ optional($field)['slug'] }}" />
</x-aura::fields.wrapper>
```

The display view can delegate formatting to the resource:

```blade
{{-- resources/views/components/fields/price-view.blade.php --}}
<x-aura::fields.wrapper :field="$field">
    {!! $this->model->display($field['slug']) !!}
</x-aura::fields.wrapper>
```

To convert values within the field itself, use the base field class's `display($field, $value, $model)` or `value($value)` hooks. There is no `displayValue()` hook.

## View injection points

Injection points let you add content to an existing package view without replacing it. Register a callback for a named point in a service provider:

```php
use Aura\Base\Facades\Aura;
use Illuminate\Support\Facades\Blade;

public function boot(): void
{
    Aura::registerInjectView('table_before', fn (): string =>
        Blade::render('<div class="mb-4">Product data is updated hourly.</div>')
    );
}
```

Aura calls the callback through Laravel's container. Return a rendered string or a view. When several callbacks use the same name, Aura combines their output.

The package views expose these injection points.

| Name | Location |
| --- | --- |
| `dashboard_stats`, `dashboard_main`, `dashboard_side` | Dashboard counts, main column, and side column |
| `navigation_footer_actions`, `navigation_mobile_actions` | Top bar actions on desktop and phones |
| `index_before` | Before the resource index content |
| `widgets_before`, `widgets_after` | Around index-page widgets |
| `table_before`, `table_after` | Around the table body |
| `table_before_{Type}`, `table_after_{Type}` | Around one resource type, such as `table_before_Post` |
| `header_before`, `header_after` | Around the table header |
| `breadcrumbs_before`, `breadcrumbs_after` | Around the breadcrumb slot |
| `post_edit_breadcrumbs_before`, `post_edit_breadcrumbs_after` | Around edit-page breadcrumbs |
| `post_edit_title_before`, `post_edit_title_after` | Around the edit-page title |
| `profile_before_header`, `profile_after_header` | Around the profile header |

The `{Type}` part is the value returned by the resource's `getType()` method. The table-specific points render only when the matching `table_before` or `table_after` setting is truthy. Both settings default to `true`.

Custom views can define their own injection names by calling `injectView()` at the desired location. A name has no effect until a view renders it.

## Publishing package views and assets

Aura's package service provider registers these publish tags:

```bash
php artisan vendor:publish --tag=aura-views
php artisan vendor:publish --tag=aura-config
php artisan vendor:publish --tag=aura-assets
```

The views tag copies the package views to `resources/views/vendor/aura`, where they override the matching package views. The config tag publishes both `config/aura.php` and `config/aura-settings.php`. The assets tag copies package assets to `public/vendor/aura`.

The `aura:publish` command updates the compiled Aura assets and its bundled libraries:

```bash
php artisan aura:publish
```

It has no `--force` option. Run it after a package update when the installed public assets need to match the package version. Publishing views is a separate operation.

## Replacing Livewire components

The top-level component settings live in `config/aura.php`:

```php
'components' => [
    'dashboard' => App\Livewire\CustomDashboard::class,
    'profile' => App\Livewire\CustomProfile::class,
    'settings' => App\Livewire\CustomSettings::class,
    'media-manager' => App\Livewire\CustomMediaManager::class,
],
```

The dashboard, profile, and settings entries choose the components for `/admin`, `/admin/profile`, and `/admin/settings`. The media manager entry chooses the component used by the `aura::media-manager` modal.

See the [registered Livewire names](/docs/livewire-components#registered-names) for the complete component map.

To replace a resource page's Livewire component, override its static component method on the resource. Return the class you want the existing route to use:

```php
namespace App\Aura\Resources;

use Aura\Base\Resource;
use App\Livewire\EditProduct;

class Product extends Resource
{
    public static function editComponent(): string
    {
        return EditProduct::class;
    }
}
```

The other hooks are `indexComponent()`, `createComponent()`, and `viewComponent()`. Aura keeps the existing URI and `aura.{slug}.*` route name. No route file changes are required.

### Use `aura:customize`

The command copies the package page view and can generate a component subclass:

```bash
php artisan aura:customize Product edit --mode=full
```

The command accepts `index`, `create`, `edit`, and `view` page types. Its modes are:

- `full` copies the Blade view, creates `app/Livewire/EditProduct.php`, and adds both `editView()` and `editComponent()` to the resource.
- `view` copies only the Blade view and adds `editView()` to the resource.
- `component` creates the Livewire subclass and adds `editComponent()`. The existing view selection stays in place.

Generated subclasses inherit the package's `render()` method. On a detail page, this gives the copied view its resolved `$recordLayout`. If you already have an override, the command keeps that method. Check that it points at the intended file. Use `--force` only to replace an existing generated file.

For a package resource such as User or Team, the command offers to create an application subclass under `app/Aura/Resources` before adding the hook.

## Layouts for full-page components

Resource pages select Aura's application layout in their Livewire render methods. The dashboard, profile, settings, attachment index, and other routed package components select their layouts the same way. Changing the `aura.views.layout` configuration setting does not change these pages' layouts.

To replace the layout for one page, use Livewire's `->layout()` method on the inherited view. Calling `parent::render()` preserves any data supplied by Aura.

```php
namespace App\Livewire;

use Aura\Base\Livewire\Resource\Edit as BaseEdit;

class EditProduct extends BaseEdit
{
    public function render()
    {
        return parent::render()->layout('layouts.admin');
    }
}
```

Here `layouts.admin` is a normal application view at `resources/views/layouts/admin.blade.php`. If the class keeps the inherited view selection, Livewire 4 also supports a class attribute:

```php
use Livewire\Attributes\Layout;

#[Layout('layouts.admin')]
class EditProduct extends BaseEdit
{
}
```

A full-page component that draws its own frame, such as a top bar and side panels, can pass `flush` to Aura's layout. The content area then renders the page without padding and without the version line, as a flex column that fills the remaining height. The page handles its own scrolling:

```php
return view('livewire.project-page')
    ->layout('aura::components.layout.app', ['flush' => true]);
```

Use `aura::components.layout.app` when referring to Aura's package layout from `->layout()` or `#[Layout]`. Use `aura::layout.app` where Blade expects the anonymous component alias.

```blade
<x-dynamic-component :component="config('aura.views.layout')">
    {{ $slot }}
</x-dynamic-component>
```

Set `aura.views.layout` to `aura::layout.app` when using the package layout. The plural spelling `aura::layouts.app` does not resolve to a package component, and the Livewire view name cannot be used as the dynamic component alias.

This distinction also applies to custom dashboard, profile, and settings components selected in `config/aura.php`. Their routed pages choose a layout in their render methods, while Blade wrappers read the layout configuration setting.

### Replace the navigation

Set `aura.views.navigation` to the name of an application Blade view, such as `layouts.sidebar`. The layout includes that view for signed-in users and omits both the standard sidebar and top bar. Provide your own account menu, logout form, team switcher, and controls for enabled features such as search and notifications. A normal page still renders its breadcrumb section above the content. A flush page handles its own navigation.

### Requirements for a replacement layout

The package layout at `resources/views/components/layout/app.blade.php` includes the assets and containers that Aura's admin UI expects. A replacement layout should provide the same integration points:

```blade
<head>
    @livewireStyles
    @auraStyles
</head>
<body>
    {{ $slot }}

    @stack('modals')
    <x-aura::notification />

    @if (config('aura.features.notifications'))
        <livewire:aura::notifications />
    @endif

    @livewire('aura::modals')

    @auraScripts
    @livewireScripts
</body>
```

Keep the global-search component when `aura.features.global_search` is enabled. Keep the navigation and authentication elements that your application needs. The layout's `$slot` receives the full-page resource view. The existing resource views use `@section('title', ...)`; preserve that section if the replacement layout reads the title with `yieldContent('title')`.

## Related guides

- [Creating fields](/docs/creating-fields) explains field classes and their edit and display components.
- [Table](/docs/table) documents columns, filters, sorting, and display modes.
- [Livewire components](/docs/livewire-components) lists the component extension points.
- [Hooks and events](/docs/hooks-events) covers non-view extension hooks.
- [Themes](/docs/themes) covers colors, dark mode, and published assets.
