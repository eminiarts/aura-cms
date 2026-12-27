# Plugins

An Aura plugin is a Laravel package that adds resources, fields, routes, views, migrations, Livewire components, or other application code. Use a plugin when the feature should be developed and installed as a package. Put a resource or field that belongs to one application under `app/Aura` instead. See [Creating Resources](/docs/creating-resources) and [Creating Fields](/docs/creating-fields).

Aura Base provides the registration points and the admin integration. It does not scan arbitrary directories for plugins, generate a REST API, or turn resource widgets into global dashboard widgets. A plugin owns its routes, policies, controllers, Livewire components, and other application code.

## Generate a plugin

Run the generator from the Laravel application that contains Aura:

~~~bash
php artisan aura:plugin acme/blog
~~~

Use a lowercase `vendor/name`. Each part starts with a letter and can include digits, hyphens, and underscores. The command rejects an invalid PHP class name, an existing plugin directory, or an existing autoload namespace. If you omit the name, Aura asks for it.

Choose a template.

| Option | Value | Files added |
| --- | --- | --- |
| Complete plugin | `plugin` | Service provider, configuration, migration stub, command, facade, factory, and package class |
| Resource plugin | `plugin-resource` | Service provider and a registered resource with a required Title field |
| Field plugin | `plugin-field` | Service provider, registered field, and edit and display views |

For `acme/blog`, Aura creates `plugins/acme/blog`, adds a PSR-4 mapping for `Acme\Blog\` to the application's `composer.json`, and runs `composer dump-autoload`. Accept the provider prompt to register `Acme\Blog\BlogServiceProvider` in `bootstrap/providers.php`. If you decline, add that class to the providers array when you want to enable the plugin.

## Generated files

All templates include package metadata, a README, a changelog, and a license. The resource template creates the following PHP files.

~~~text
plugins/acme/blog/
├── composer.json
└── src/
    ├── Blog.php
    └── BlogServiceProvider.php
~~~

With the field template, `Blog.php` is a field and the two anonymous components live at `resources/views/components/fields/blog.blade.php` and `blog-view.blade.php` inside the package. Both templates register the class in their service provider.

The complete template also includes these files.

~~~text
config/blog.php
database/factories/ModelFactory.php
database/migrations/create_blog_table.php.stub
src/Commands/BlogCommand.php
src/Facades/Blog.php
~~~

Each package declares PHP `^8.4`, Aura CMS `^1.0`, Illuminate Contracts `^13.0`, and Laravel Package Tools `^1.16`. See [Package a plugin](#package-a-plugin) for distribution.

## Configure the service provider

Plugin providers extend Spatie's `PackageServiceProvider`. This example assumes the complete template with an additional `routes/web.php` file. Omit `hasRoutes('web')` if your package has no routes.

~~~php
<?php

namespace Acme\Blog;

use Acme\Blog\Commands\BlogCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class BlogServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('blog')
            ->hasConfigFile()
            ->hasViews('acme-blog')
            ->hasRoutes('web')
            ->hasMigration('create_blog_table')
            ->hasCommand(BlogCommand::class);
    }
}
~~~

This provider loads the package's configuration, views, and routes, makes its migration available for publication, and registers its Artisan command. The methods configure each feature as follows:

| Method | Behavior |
| --- | --- |
| `hasConfigFile()` | Loads `config/blog.php` under the package name. |
| `hasViews('acme-blog')` | Registers `acme-blog::` as the namespace for views and anonymous components. |
| `hasRoutes('web')` | Loads `routes/web.php` from the package. |
| `hasMigration()` | Registers the migration for publication. The host publishes it and runs the migration. |
| `hasCommand()` | Registers the command with Artisan. |

The package-tools lifecycle is:

1. `configurePackage()` runs during service-provider registration.
2. `packageRegistered()` runs later in the same registration phase, after package configuration has been merged.
3. `packageBooted()` runs during the framework boot phase after package tools have loaded routes, views, migrations, and commands.

Aura builds resource routes during boot. Register resources during provider registration, using `callAfterResolving()` in `configurePackage()` as in the generated providers. Registering a resource for the first time in `packageBooted()` can leave it in the registry without its routes.

Settings pages and record layout panels can be registered in `packageBooted()`. Aura finalizes the record layout registry in an application booted callback, so register panels before then.

## A small resource plugin

To replace the generated Blog resource with a Post resource and a count widget, use these two files inside `plugins/acme/blog`. The provider imports the concrete `Aura\Base\Aura` service for `callAfterResolving()`. Examples using static calls elsewhere on this page import the facade.

`src/BlogServiceProvider.php`:

~~~php
<?php

namespace Acme\Blog;

use Acme\Blog\Resources\Post;
use Aura\Base\Aura;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class BlogServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('blog')
            ->hasViews('acme-blog');

        $this->callAfterResolving(Aura::class, function (Aura $aura): void {
            $aura->registerResources([Post::class]);
        });
    }
}
~~~

`src/Resources/Post.php`:

~~~php
<?php

namespace Acme\Blog\Resources;

use Aura\Base\Fields\Text;
use Aura\Base\Fields\Textarea;
use Aura\Base\Resource;
use Aura\Base\Widgets\ValueWidget;

class Post extends Resource
{
    public static string $type = 'BlogPost';

    public static ?string $slug = 'blog-post';

    protected static ?string $group = 'Acme';

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Title',
                'type' => Text::class,
                'slug' => 'title',
                'validation' => 'required|max:255',
                'on_index' => true,
            ],
            [
                'name' => 'Summary',
                'type' => Textarea::class,
                'slug' => 'summary',
            ],
        ];
    }

    public static function getWidgets(): array
    {
        return [
            [
                'name' => 'Posts',
                'slug' => 'post-count',
                'type' => ValueWidget::class,
                'method' => 'count',
                'style' => ['width' => '100'],
            ],
        ];
    }
}
~~~

Visit `/admin/blog-post` after enabling the provider. To check the four routes, run `php artisan route:list --name=aura.blog-post`. Each field definition names its field class and uses a slug to identify the value in forms, storage, and tables. Plugin resources have the same default storage and custom-table options as application resources. See [Resources](/docs/resources), [Meta Fields](/docs/meta-fields), and [Custom Tables](/docs/custom-tables).

When a resource redeclares an inherited static property, keep the type declared by `Aura\Base\Resource`. For example, `$group` and `$name` are nullable strings. Some inherited properties are intentionally untyped. Adding a conflicting type causes a PHP fatal error.

## Register resources, fields, widgets, and settings

The Aura facade exposes registration methods for common plugin extension points:

| Method | Use |
| --- | --- |
| `Aura::registerResources([...])` | Add resource classes before Aura registers the admin routes. |
| `Aura::registerFields([...])` | Add field classes and their option groups. |
| `Aura::registerWidgets([...])` | Add widget classes to Aura's widget registry. A resource still needs a definition in `getWidgets()` for the index renderer to mount it. |
| `Aura::registerSettingsPages($source, [...])` | Add plugin settings pages at `/admin/settings/{slug}` with a sidebar entry. |

If a plugin includes all three kinds of classes, register them together in the provider's `configurePackage()` method.

~~~php
$this->callAfterResolving(\Aura\Base\Aura::class, function (\Aura\Base\Aura $aura): void {
    $aura->registerResources([\Acme\Blog\Resources\Post::class]);
    $aura->registerFields([\Acme\Blog\Fields\ColorPicker::class]);
    $aura->registerWidgets([\Acme\Blog\Widgets\ReadingTime::class]);
});
~~~

Registering a widget does not add it to the global dashboard. To display it above a resource's index table, include its definition in that resource's `getWidgets()` method. See [Widgets](/docs/widgets).

### Register a settings page

Plugins can add a settings page without defining a resource, route, or storage model. Each page gets a sidebar entry in the settings group and the URL `/admin/settings/{slug}` (`route('aura.settings.page', $slug)`). Register immutable page definitions from the plugin service provider:

~~~php
use Aura\Base\Facades\Aura;
use Aura\Base\Settings\SettingsPage;

public function packageBooted(): void
{
    Aura::registerSettingsPages('acme/seo', [
        new SettingsPage(
            slug: 'seo',
            title: 'SEO',
            icon: 'search',
            order: 25,
            fields: [[
                'name' => 'Title pattern',
                'type' => 'Aura\\Base\\Fields\\Text',
                'slug' => 'seo-title-pattern',
                'validation' => 'required|string|max:255',
            ]],
            defaults: [
                'seo-title-pattern' => '[Post Title] [Separator] [Site Name]',
            ],
        ),
    ]);
}
~~~

To allow delegated access, register [custom permissions](/docs/roles-permissions#custom-permissions) and pass those keys as `viewAbility` and `updateAbility`. Apply the following changes to the existing SEO page registration.

~~~php
Aura::registerPermissions([
    'aura-seo.view' => ['name' => 'View SEO settings', 'group' => 'SEO'],
    'aura-seo.manage' => ['name' => 'Manage SEO settings', 'group' => 'SEO'],
]);
~~~

Add `viewAbility: 'aura-seo.view'` and `updateAbility: 'aura-seo.manage'` to the `SettingsPage` constructor. The generated gates also allow Super Admins and Global Admins. An update grant includes view access. Users with only the view ability see read-only fields and no Save button. The server rejects their saves.

Use the plugin's lowercase Composer package name as the source. Page slugs use kebab-case, and field slugs must be unique across every registered settings page. Registration fails immediately on a page or field collision.

Read a value through Aura so current-team context is handled consistently:

~~~php
$pattern = Aura::setting(
    'seo-title-pattern',
    '[Post Title] [Separator] [Site Name]',
);
~~~

`Aura::setting()` reads the current team's settings. For a public route or job without an authenticated team, pass a trusted team ID explicitly, for example `Aura::setting('seo-title-pattern', teamId: $teamId)`. The application must determine which team the caller may read.

Settings pages are for non-sensitive application preferences. Keep credentials in environment-backed configuration and show only redacted, read-only status in the admin area.

## Resource plugins

The `plugin-resource` stub generates a resource class and registers it in the generated provider. For `acme/blog`, the generated class is `Acme\Blog\Blog`, with slug `blog` and type `Blog`. The stub does not create a `Resources\Post` class.

The generated resource is equivalent to this shape:

~~~php
namespace Acme\Blog;

use Aura\Base\Resource;

class Blog extends Resource
{
    public static ?string $slug = 'blog';

    public static string $type = 'Blog';

    protected static ?string $group = 'Acme';

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Title',
                'type' => 'Aura\\Base\\Fields\\Text',
                'slug' => 'title',
                'validation' => 'required',
                'on_index' => true,
                'style' => ['width' => '100'],
            ],
        ];
    }

    public static function getWidgets(): array
    {
        return [];
    }
}
~~~

The generated provider registers this resource during package configuration. Add views, routes, migrations, and other package code only when the resource needs them.

<a id="field-plugins"></a>

## Field plugins

A custom field extends Aura's base field class and provides separate components for editing and displaying its value. Set `$edit` and `$view` to the package's anonymous component names. Aura resolves them through the field's `edit()` and `view()` methods:

~~~php
namespace Acme\Blog\Fields;

use Aura\Base\Fields\Field;

class ColorPicker extends Field
{
    public $edit = 'acme-blog::fields.colorpicker';

    public $view = 'acme-blog::fields.colorpicker-view';

    public function getFields()
    {
        return array_merge(parent::getFields(), [
            [
                'name' => 'Default color',
                'type' => 'Aura\\Base\\Fields\\Text',
                'slug' => 'default',
                'instructions' => 'Hex value, for example #FF0000',
            ],
        ]);
    }
}
~~~

The field template already registers its generated class. If you add the `ColorPicker` class above to an existing plugin, register it alongside any other fields in `configurePackage()`.

~~~php
use Acme\Blog\Fields\ColorPicker;
use Aura\Base\Aura;
use Spatie\LaravelPackageTools\Package;

public function configurePackage(Package $package): void
{
    $package->name('blog')->hasViews('acme-blog');

    $this->callAfterResolving(Aura::class, function (Aura $aura): void {
        $aura->registerFields([ColorPicker::class]);
    });
}
~~~

Place the two ColorPicker views under `resources/views/components/fields`. With the `acme-blog` view namespace, `acme-blog::fields.colorpicker` resolves to the anonymous component at `components/fields/colorpicker.blade.php`.

The edit view receives the field definition in `$field` and must bind to the form field slug:

~~~blade
{{-- resources/views/components/fields/colorpicker.blade.php --}}
<x-aura::fields.wrapper :field="$field">
    <x-aura::input.text
        wire:model="form.fields.{{ $field['slug'] }}"
        :disabled="optional($field)['disabled']"
        :placeholder="$field['placeholder'] ?? $field['name']"
        id="resource-field-{{ $field['slug'] }}"
    />
</x-aura::fields.wrapper>
~~~

The display view can delegate to the resource's display method:

~~~blade
{{-- resources/views/components/fields/colorpicker-view.blade.php --}}
<x-aura::fields.wrapper :field="$field">
    {!! $this->model->display($field['slug']) !!}
</x-aura::fields.wrapper>
~~~

The field class's `getFields()` method describes its configuration. The resource's `getFields()` method declares where to use the field. See [Creating fields](/docs/creating-fields) for both sides of that contract.

Implement `set($post, $field, $value)` only when the field transforms a value before saving. Aura calls it when the concrete field class defines it. The base `Field` class does not define `set()`, so do not call `parent::set()`.

## Resource actions

A plugin can add an action to a record without editing the resource class. Register an action during boot with the `ResourceActionRegistry` contract. This example uses the Post class from the resource plugin above.

~~~php
use Acme\Blog\Resources\Post;
use Aura\Base\Contracts\ResourceActionRegistry;
use Aura\Base\Resource;
use Aura\Base\Resources\User;

$canArchive = static fn (Post $post, User|null $actor): bool =>
    $actor?->can('update', $post) ?? false;

app(ResourceActionRegistry::class)->register('acme-blog.archive', [
    'label' => 'Archive',
    'supports' => static fn (Resource $record): bool => $record instanceof Post,
    'visible' => $canArchive,
    'authorize' => $canArchive,
    'handler' => static function (Post $post): void {
        $post->update(['status' => 'archived']);
    },
]);
~~~

Use a unique namespaced key. `label`, `authorize`, and `handler` are required. `supports` limits the resources where the action applies. `visible` controls whether the action appears in the UI. Execution checks `supports` and `authorize` again before calling the handler. Actions defined directly on the resource take precedence when names collide.

## Resource layout panels

Plugins can add validated Livewire panels to record pages. Register them before the application finishes booting:

~~~php
use Aura\Base\Facades\Aura;
use Aura\Base\RecordLayout\RecordLayoutPanel;
use Aura\Base\RecordLayout\RecordLayoutRegion;
use Acme\Blog\Livewire\ReadingStatsPanel;

public function packageBooted(): void
{
    Aura::registerRecordLayoutPanels('acme/blog', [
        new RecordLayoutPanel(
            key: 'reading-stats',
            region: RecordLayoutRegion::RightSidebar,
            component: ReadingStatsPanel::class,
            order: 20,
            resources: ['blog-post'],
            ability: 'view',
        ),
    ]);
}
~~~

Identify the plugin with its lowercase Composer package name and give each panel a key unique to that package. Use a concrete Livewire component that accepts the record through a `model` property or mount parameter. It must also accept the modal state through an `inModal` property or parameter.

Aura checks the declared ability before rendering, loads declared relationships together, and skips hidden or unauthorized panels. Panel actions must still authorize their own state-changing requests.

A resource can provide panels without a plugin registry by implementing `DefinesRecordLayoutPanels` and returning `RecordLayoutPanel` objects. See [Record Layouts](/docs/record-layouts) for the complete contract, preferences, ordering, and resource scoping.

## Navigation and hooks

Use the hook manager to modify values at supported points in Aura. For example, the navigation hook lets you change the collection used to build the sidebar:

~~~php
app('hook_manager')->addHook('navigation', function ($navigation) {
    $navigation->push([
        'name' => 'Reports',
        'slug' => 'reports',
        'route' => 'aura.dashboard',
        'group' => 'Acme',
    ]);

    return $navigation;
});
~~~

Each callback receives one argument and must return the modified value. The navigation callback receives the resource collection. Aura does not call hooks named `resource.fields`, `dashboard.widgets`, `navigation.after`, or `aura.hooks`.

Use `Navigation::add()` for menu items:

~~~php
use Aura\Base\Navigation\Navigation;

public function packageBooted(): void
{
    Navigation::add([
        [
            'name' => 'Reports',
            'slug' => 'reports',
            'icon' => "<x-aura::icon icon='dashboard' />",
            'route' => 'aura.dashboard',
            'group' => 'Acme',
        ],
    ]);
}
~~~

You can pass a callback as the second argument to conditionally add menu items. It must return a boolean and runs immediately when you add the items. It does not check authorization on each request. Protect the destination route or action with Laravel authorization.

To remove all navigation items, call `Navigation::clear()`. This registers a hook that returns an empty collection.

## Inject view fragments

You can insert a rendered view at one of Aura's named slots. Register a callback for the slot, and Aura appends its output wherever that slot appears:

~~~php
use Aura\Base\Facades\Aura;

Aura::registerInjectView('widgets_before', function () {
    return view('acme-blog::partials.banner');
});
~~~

The callback is called through Laravel's container and its result is cast to a string. The slots currently rendered by Aura are:

| Location | Slots |
| --- | --- |
| Dashboard | `dashboard_stats`, `dashboard_main`, `dashboard_side` |
| Top bar | `navigation_footer_actions`, `navigation_mobile_actions` |
| Resource index | `index_before`, `widgets_before`, `widgets_after` |
| Table | `table_before`, `table_after`, `table_before_{Type}`, `table_after_{Type}` |
| Table header | `header_before`, `header_after` |
| Breadcrumbs | `breadcrumbs_before`, `breadcrumbs_after` |
| Resource edit | `post_edit_title_before`, `post_edit_title_after`, `post_edit_breadcrumbs_before`, `post_edit_breadcrumbs_after` |
| Profile | `profile_before_header`, `profile_after_header` |

See [Hooks and events](/docs/hooks-events#view-injection-hooks) for dashboard behavior and the mobile and desktop action slots. For styles and scripts, use the [layout stacks](/docs/themes#view-overrides-and-extension-points).

## Config, routes, and migrations

Package tools loads your routes without adding Aura's middleware or URL prefix. Apply them in the route file when a route belongs in the admin area:

~~~php
// routes/web.php
use Illuminate\Support\Facades\Route;

Route::domain(config('aura.domain'))
    ->middleware(config('aura-settings.middleware.aura-admin'))
    ->prefix(config('aura.path'))
    ->name('aura.')
    ->group(function () {
        Route::get('/blog-feed', \Acme\Blog\Livewire\Feed::class)
            ->name('blog.feed');
    });
~~~

The admin middleware defaults to `web` and `auth` in `config/aura-settings.php`. The URL prefix comes from `config('aura.path')`, which defaults to `admin`. There is no `aura.middleware.*` configuration key.

For a package migration, call `hasMigration('create_blog_table')` or `hasMigrations([...])` with the files the package ships. For the `blog` package, run `php artisan vendor:publish --tag=blog-migrations` in the host application. Review the published files in `database/migrations` before running `php artisan migrate`. Do not assume that installing a plugin changes the database without a migration step.

Use `hasConfigFile()` for package-owned settings. Use Aura's `config/aura.php` and `config/aura-settings.php` only for host-level Aura configuration. A plugin's config file is not an Aura feature flag unless the plugin reads that config key itself.

## Plugin discovery and the admin page

Aura does not scan `plugins/` and does not discover a provider from a directory name. The local generator updates the host Composer autoload map and can add a provider to `bootstrap/providers.php`. A separately installed Composer package can use Laravel package discovery through its own `extra.laravel.providers` metadata.

Super admins can view installed package information on the Plugins page. Its URL is `/admin/plugins` by default, or `/{aura-path}/plugins` if you changed the admin prefix. The route name is `aura.plugins`.

The page lists direct dependencies from `require` and `require-dev` when their package files are installed. It shows the core version separately, groups Aura plugins apart from other packages, and identifies development dependencies. A plugin loaded only through the host's PSR-4 mapping can be active without appearing here. The page does not install or update packages.

The `aura.features.plugins` setting defaults to `true` and controls the Plugins quick action on the dashboard. The `/plugins` route is registered regardless of that setting, so disabling the flag does not disable the route or its authorization check.

## Test a plugin

Start with a [Laravel feature test](/docs/testing) using the plugin provider and the application's Aura migrations. Authenticate a user with the required permissions. Keep the real resource registry so the test catches a provider registered too late. If you reuse the testing guide's setup, omit `Aura::fake()` and `Aura::setModel()`.

~~~php
use Acme\Blog\Resources\Post;
use Aura\Base\Livewire\Resource\Create;
use Livewire\Livewire;

test('creates a blog post', function (): void {
    $this->get(route('aura.blog-post.index'))->assertOk();

    Livewire::test(Create::class, ['slug' => 'blog-post'])
        ->set('form.fields.title', 'Hello')
        ->call('save')
        ->assertHasNoErrors();

    expect(Post::query()->sole()->title)->toBe('Hello');
});
~~~

For an isolated plugin test suite, Orchestra Testbench can boot the package providers. Load Aura's published migrations and any plugin migrations before creating records. For a custom field, test both its editor binding and the value read from a freshly loaded record.

For more examples, see Aura's focused tests:

| Feature | Test file |
| --- | --- |
| Plugin generator | `tests/Feature/Aura/CreatePluginTest.php` |
| Plugins page | `tests/Feature/Livewire/PluginsPageTest.php` |
| Navigation | `tests/Feature/NavigationTest.php` |
| View slots | `tests/Feature/Table/SettingsTableTest.php` |
| Record layout panels | `tests/Feature/Resource/RecordLayoutTest.php` |

<a id="package-a-plugin"></a>

## Package a plugin

For a Composer-installed plugin, ship a package `composer.json` with a PSR-4 mapping and the provider under `extra.laravel.providers`:

~~~json
{
    "name": "acme/blog",
    "require": {
        "php": "^8.4",
        "eminiarts/aura-cms": "^1.0",
        "illuminate/contracts": "^13.0",
        "spatie/laravel-package-tools": "^1.16"
    },
    "autoload": {
        "psr-4": {
            "Acme\\Blog\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "Acme\\Blog\\BlogServiceProvider"
            ]
        }
    }
}
~~~

Declare the Aura package version and framework constraints that the plugin supports. Include setup instructions for config publication, migrations, routes, permissions, and any required host configuration. The generator's root Composer mapping is for the current application and should not be treated as the distribution package's release metadata.

## Related documentation

- [Creating Resources](/docs/creating-resources)
- [Creating Fields](/docs/creating-fields)
- [Widgets](/docs/widgets)
- [Record Layouts](/docs/record-layouts)
- [Testing](/docs/testing)
- [Configuration](/docs/configuration)
