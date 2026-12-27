# Settings

Use **Appearance** to change the admin theme and logos. Plugins can register their own pages under Settings. Editable pages share one database option per team, or one for the application when teams are off. The **AI** page reads provider configuration from Laravel and does not store credentials.

![Settings page](/images/docs/settings/settings-general.png)

## Settings page

The Appearance page is available at `/admin/settings` by default. If you change the admin path through `aura.path`, the settings URL becomes `/{path}/settings`. You can link to it using the named route `aura.settings`.

Aura uses its built-in Livewire settings component by default. You can replace it through `aura.components.settings`:

~~~php
// config/aura.php
'components' => [
    'settings' => Aura\Base\Livewire\Settings::class,
],
~~~

The route uses the middleware configured as `aura-settings.middleware.aura-admin`, which includes the `web` and `auth` middleware.

## Access and authorization

When the page opens, the component checks that the settings feature is enabled and that the user may view the page:

| Check | Result when it fails |
| --- | --- |
| `config('aura.features.settings')` | 404 |
| The page's view access (below) | 403 |

Set the feature flag to `false` to remove the page:

~~~php
// config/aura.php
'features' => [
    'settings' => false,
],
~~~

Appearance requires a Super Admin role in the current team, or in the role catalog with teams off. Registered pages may declare their own `viewAbility` and `updateAbility` gates.

- A page without declared abilities is available only to super admins.
- When a page declares an ability, that gate alone decides. Super admins are not let in automatically, so define the gate so that it allows them, for example by checking a role permission that super admins hold.
- On a page with only `viewAbility`, updates require a Super Admin role. The user must also pass the view gate to open the page.
- Users who pass the update gate may also view the page.
- Saving stores only the fields of the page being saved.

The read-only [AI status page](/docs/ai-connector) requires Global Admin status. A Global Admin can open it without a current team. A team Super Admin role alone grants no access.

The separate Option resource follows its resource policy. Be careful when granting `update-option`. It allows editing the underlying settings record directly, independently of a settings page's gates.

## Fields on the page

Every registered settings page has its own sidebar entry and URL:

1. **Appearance** (`/admin/settings`, route `aura.settings`) sets colors, type, shape, sidebar and logos.
2. **AI** (`/admin/settings/ai`) shows configured Laravel AI SDK providers and connection tests to Global Admins. It contains no editable credentials.
3. Installed plugins add their own pages with `Aura::registerSettingsPages()`. A page with the slug `seo` is served at `/admin/settings/seo`. Link to it with `route('aura.settings.page', 'seo')`.

Editable pages save into the same settings record. Saving one page leaves the values of the other pages untouched.

See [Plugins](/docs/plugins#register-a-settings-page) for the plugin registration interface.

The Appearance page and its settings are described in [Themes](/docs/themes#the-appearance-page).

The built-in page includes a choice of bundled and system fonts. Configure custom fonts, login images, favicons, and semantic colors in `aura.theme`. See [Themes](/docs/themes) for the supported values and palette names.

## Storage and team context

Aura stores settings as JSON in the `value` column of the `options` table. `Aura\Base\Settings\SettingsStore` resolves the current team, merges changes, and clears the affected cache entries. Settings values are available to the application in plain text. Keep credentials in environment-backed Laravel configuration.

| Installation | Option name | Team column |
| --- | --- | --- |
| Teams enabled | `team.{currentTeamId}.settings` | `options.team_id` identifies the current team |
| Teams off | `settings` | The table has no `team_id` column |

Opening a page with inputs loads or creates the settings row. Switching teams loads the newly selected team's settings. A read-only status page with no inputs does not create a row.

## Defaults and precedence

On first use, Aura initializes the row from the configured appearance presets, including palettes, color mode, sidebar, density, corners, borders, button color, and font. Other pages contribute form defaults through their field definitions or the page's `defaults` array. A page default takes precedence over the corresponding field default.

For each input on the selected page, a saved value takes precedence over the configured theme or registered default. Saving writes only that page's input fields. A registered default alone does not write a value to the database. Pass a fallback to `Aura::setting()` when reading a setting before the page has been saved.

Runtime theme resolution uses three sources in this order:

1. Aura's package theme defaults.
2. The host application's `config('aura.theme')`.
3. The saved settings for the current team, or the shared settings when teams are disabled.

Later sources override earlier ones. Theme token resolution uses this order for fonts and semantic colors. Navigation uses saved sidebar settings, falling back to the theme configuration when a key is missing. The color renderer uses the saved palette names and custom shade values.

Take care when choosing a helper to read settings. Both `Aura::option('theme')` and `Aura::options()` read application configuration, not saved database values. Use `Aura::setting()` for values managed by the Settings page.

## Reading and updating settings

Read a current setting through the Aura facade:

~~~php
use Aura\Base\Facades\Aura;

$palette = Aura::setting(
    'color-palette',
    config('aura.theme.color-palette'),
);
~~~

With teams enabled, the helper reads from the current team. In a job or public route, pass a trusted team ID explicitly, for example `Aura::setting('support-email', null, $teamId)`. This lookup does not authorize the caller. Without a current team or an explicit ID, the helper returns the fallback value.

Use `SettingsStore` to update the current context programmatically:

~~~php
use Aura\Base\Settings\SettingsStore;

app(SettingsStore::class)->put('color-palette', 'emerald');
~~~

The store writes to the current team's settings row when teams are enabled, or the shared settings row when they are disabled. It does not check permissions, so authorize the caller before invoking it.

Aura does not generate a REST endpoint for settings or options. If your application needs an HTTP API, define a route and controller and apply your own authorization.

## The Option Resource

The option resource provides a separate interface for managing option records at `/admin/option` by default. It is registered under `aura.resources.option`.

The list shows the following fields.

| Field | Slug | Type | Rules |
| --- | --- | --- | --- |
| Name | `name` | `Text` | Required, shown on the index |
| Value | `value` | `Json` | Required, valid JSON. The list shows a summary. |
| Updated | `updated_at` | `Datetime` | List only |

Enter valid JSON in the form. When writing through PHP, pass a native value such as an array, boolean, or string. The model encodes that value, so a pre-encoded JSON string would be stored as a string. To find an option by name under the current query scope, use `Option::byName($name)`.

Use this resource to create, read, update, and delete generic option records. For theme settings, prefer the Aura facade helpers shown above. They handle the settings name, team context, and cache together.

## User preferences

User preferences are separate from the Settings page. Use the user model's option methods to read, update, or delete them. These methods prefix each name with `user.{userId}.`.

~~~php
$user = auth()->user();

$user->updateOption('sidebarToggled', false);
$user->updateOption('table_view.Post', 'kanban');

$view = $user->getOption('table_view.Post');

$user->deleteOption('table_view.Post');
~~~

With teams enabled, Aura saves and reads preferences for both the user and their current team. A user can therefore have different preferences in each team. With teams disabled, preference rows have no team ID.

Aura's navigation uses user preferences for sidebar collapse and expanded groups. Tables use preferences for views, columns, column order, saved filters, and Kanban statuses. The bookmark component also uses user options. These rows do not override the theme settings row.

The team model has the same methods for team-specific application options. Its option methods prefix names with `team.{teamId}.`.

## Extending Settings

To add a setting, register a page in your application service provider's `boot()` method. Give each field a slug unique across all settings pages.

~~~php
use Aura\Base\Facades\Aura;
use Aura\Base\Fields\Email;
use Aura\Base\Settings\SettingsPage;

Aura::registerSettingsPages('acme/support', [
    new SettingsPage(
        slug: 'support',
        title: 'Support',
        fields: [
            [
                'type' => Email::class,
                'name' => 'Support email',
                'slug' => 'support-email',
                'validation' => 'required|email',
            ],
        ],
    ),
]);
~~~

A Super Admin can now edit **Support** at `/admin/settings/support`. Read the value with `Aura::setting('support-email')`. See [Register a settings page](/docs/plugins#register-a-settings-page) for custom access rules.

The built-in component reads the active page's fields from `SettingsRegistry`. Overriding `Settings::getFields()` alone does not register a page or add controls to Appearance. To replace the whole screen, set `aura.components.settings` to a compatible Livewire component. It must handle both the default route and the optional page slug.

## Cache invalidation

Saving a settings page or using `SettingsStore::put()` clears the settings cache for the affected context. Saving or deleting an Option model also invalidates cached reads of its name, the old name on rename, and matching wildcard prefixes. Direct SQL updates skip these model events.

## Supported APIs

These are the supported PHP entry points for this data:

| API | Reads or writes | Context |
| --- | --- | --- |
| `Aura::setting($key, $default, $teamId)` | Reads a saved setting | Current team when teams are enabled. Pass `$teamId` when there is no authenticated user, for example on public routes |
| `SettingsStore::put($key, $value)` | Writes one setting | Current team when teams are enabled |
| `SettingsStore::store($option, $values)` | Writes a form payload | The supplied settings option |
| `Aura::getOption($name)` | Reads a cached option value | Current team when teams are enabled |
| `Aura::updateOption($name, $value)` | Writes an option value and clears facade cache | Current team when teams are enabled |
| `Aura::option($key)` | Reads a top-level value from `config('aura')` | Application configuration |
| `Aura::options()` | Reads the full `config('aura')` array | Application configuration |
| `Option::byName($name)` | Reads an option model | Current query scope |
| `Team::getOption()` / `updateOption()` / `deleteOption()` | Reads or writes team-prefixed options | One team |
| `User::getOption()` / `updateOption()` / `deleteOption()` | Reads or writes user-prefixed options | One user and current team |
| `Aura::registerSettingsPages($source, $pages)` | Registers settings pages, fields, and defaults | Application boot process |
| `SettingsRegistry::page($slug)` | Returns the registered page definition, or `null` | Application registry |

Authorize programmatic writes in your application. The Settings page and the resource interface check access, but the model and facade helpers do not.

## Related guides

- [Themes](/docs/themes) for palette rendering and theme tokens
- [Configuration](/docs/configuration) for `aura.php` and component configuration
- [Teams](/docs/teams) for team context and teams-off mode
- [Fields](/docs/fields) for field definitions
- [Scoped preferences](/docs/preferences) for typed preference declarations
