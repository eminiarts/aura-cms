# Themes

Use **Appearance** to choose colors and fonts, adjust the sidebar, and upload
logos. Configure semantic colors and custom fonts in your application's
`config/aura.php`. Aura combines these settings with the package defaults when
it renders the theme.

## Configuration defaults

These are the main defaults in the published `config/aura.php`. Edit individual keys in the existing `theme` array to keep the other defaults.

```php
'theme' => [
    'color-palette' => 'aura-indigo',
    'gray-color-palette' => 'neutral',
    'darkmode-type' => 'auto',       // auto, light, or dark
    'font-family' => 'instrument',
    'sidebar-size' => 'standard',    // standard, compact, or dense
    'sidebar-type' => 'light',       // primary, light, or dark
    'sidebar-darkmode-type' => 'dark',
    'interface-density' => 'comfortable', // comfortable or compact
    'corner-radius' => 'square',     // rounded, subtle, or square
    'border-style' => 'thin',        // none, thin, or medium
    'button-color' => 'neutral',     // neutral or primary
    'appearance-expert-mode' => false,

    'login-bg' => false,
    'login-bg-darkmode' => false,
    'login-line' => null,
    'login-subline' => null,
    'login-image' => null,
    'app-favicon' => false,
    'app-favicon-darkmode' => false,
],
```

The Settings page is enabled by default. Disable it with:

```php
'features' => [
    'settings' => false,
],
```

Open `/admin/settings` to change the theme. If you changed the admin path in
`aura.path`, the Settings page uses that path instead. Only super admins can
access the page. Other users receive a 403 response, and disabling the feature
makes the page return a 404.

## The Appearance page

The controls preview changes in the admin before you save. **Overview** shows a sample page, **Fields** shows sample inputs, and **Presets** offers 15 themes (`Aura\Base\ThemePresets`). Choose **Aura Classic** for a dark sidebar, rounded corners, and Inter.

| Setting | Slug | Options |
| --- | --- | --- |
| Color mode | `darkmode-type` | `light`, `auto`, `dark` |
| Primary color | `color-palette` | 40 palettes or `custom`. The picker shows 21 of them and the saved one |
| Gray palette | `gray-color-palette` | 14 palettes or `custom` |
| Font | `font-family` | `instrument`, `inter`, `system`, `mono` |
| Density | `interface-density` | `comfortable`, `compact` |
| Radius | `corner-radius` | `rounded`, `subtle`, `square` |
| Border | `border-style` | `none`, `thin`, `medium` |
| Buttons | `button-color` | `neutral`, `primary` |
| Sidebar size | `sidebar-size` | `standard`, `compact`, `dense` |
| Sidebar (light mode) | `sidebar-type` | `light`, `dark`, `primary` |
| Sidebar (dark mode) | `sidebar-darkmode-type` | `dark`, `primary`, `light` |
| Logos | `logo`, `logo-darkmode` | Uploaded images |

Choosing a custom palette starts from the shades on screen and opens a field for each of the 12 shades: 25, 50, 100,
200, 300, 400, 500, 600, 700, 800, 900, and 950.

An app whose saved settings or theme config are older than `border-style` keeps its look: `ThemeTokens::resolve()`
fills the gaps with the defaults of that time.

On the first visit, Aura creates a settings record from the configured
appearance presets. **Save appearance** stores the form values, including logo attachment
IDs and custom colors, and clears the affected settings cache entries.
**Discard** restores the last saved theme. **Reset to defaults** saves the
application's configured appearance while preserving logos and plugin settings.

The record name depends on the teams setting:

- With teams enabled, it is `team.{teamId}.settings`.
- With teams disabled, it is `settings`.

Read the saved values with the `settings` option name:

```php
use Aura\Base\Facades\Aura;

$settings = Aura::getOption('settings');
$palette = $settings['color-palette'] ?? config('aura.theme.color-palette');
$darkMode = $settings['darkmode-type'] ?? config('aura.theme.darkmode-type');
```

When teams are enabled, this reads the current team's settings. It returns an
empty array if no record exists, without falling back to global settings.
Aura caches these reads for one hour. The layout uses the theme configuration
as a fallback when it generates CSS.

Guest pages (login, register, forgot and reset password) have no current team.
With teams enabled and exactly one team, they use that team's saved appearance.
With several teams they show no team's settings and use the theme
configuration.

## Color palettes

The primary palette offers 40 presets. Use these slugs when configuring a
palette in code:

```text
aura-indigo, aura, red, orange, amber, yellow, lime, forest-green, green, emerald,
mountain-meadow, teal, ocean-breeze, cyan, sky, blue, indigo, violet,
purple, fuchsia, pink, rose, sandal, desert-sand, salmon, autumn-rust,
slate, dark-slate, blackout, obsidian, amethyst, opal, gray, zinc, neutral,
stone, sandstone, rose-quartz, olive, smaragd
```

The gray palette offers these 14 presets:

```text
slate, dark-slate, blackout, obsidian, amethyst, opal, gray, zinc, neutral,
stone, sandstone, rose-quartz, olive, smaragd
```

Each preset provides all 12 shades through the `--primary-*` and `--gray-*`
CSS variables. For custom palettes, supply hex colors. Aura converts them to
space-separated RGB values:

```php
'theme' => [
    'color-palette' => 'custom',
    'primary-500' => '#3c73f2',
    'primary-600' => '#1f55e9',

    'gray-color-palette' => 'custom',
    'gray-500' => '#64748b',
],
```

Provide all 12 shades to control the whole palette. Missing custom shades
fall back to the corresponding shade of `aura` for primary or `slate` for gray.
The conversion helper returns channel strings without `rgb(...)`.

```php
use Aura\Base\TransformColor;

TransformColor::hexToRgb('#3c73f2'); // "60 115 242"
```

## Semantic colors and fonts

Semantic colors let you style elements by their purpose, such as a panel
background or warning message. Define them under `theme.colors` to share the
same colors between Aura's CSS and your application's stylesheet.

Use space-separated RGB channels, six-digit hex colors, or a single CSS
variable reference such as `var(--primary-600)`. The following example
shows every supported color name for light and dark mode.

```php
'theme' => [
    'font-family' => null,
    'font' => [
        'family' => [
            'ui-sans-serif',
            'system-ui',
            'sans-serif',
        ],
        'stylesheet' => false,
    ],

    'colors' => [
        'light' => [
            'primary' => 'var(--primary-600)',
            'background' => '255 255 255',
            'canvas' => 'var(--gray-100)',
            'panel' => '250 250 250',
            'border' => '228 228 231',
            'text' => '24 24 27',
            'muted' => '82 82 91',
            'success' => '22 163 74',
            'warning' => '217 119 6',
            'danger' => '220 38 38',
            'white' => '255 255 255',
            'black' => '0 0 0',
        ],
        'dark' => [
            'primary' => 'var(--primary-600)',
            'background' => '9 9 11',
            'canvas' => 'var(--gray-950)',
            'panel' => '24 24 27',
            'border' => '63 63 70',
            'text' => '244 244 245',
            'muted' => '161 161 170',
            'success' => '22 163 74',
            'warning' => '217 119 6',
            'danger' => '220 38 38',
            'white' => '255 255 255',
            'black' => '0 0 0',
        ],
    ],
],
```

The layout exposes the font and semantic colors as CSS variables:

```css
--aura-font-sans
--aura-color-primary
--aura-color-background
--aura-color-canvas
--aura-color-panel
--aura-color-border
--aura-color-text
--aura-color-muted
--aura-color-success
--aura-color-warning
--aura-color-danger
--aura-color-white
--aura-color-black
```

Light values are declared on `:root`. Dark values replace the semantic
variables under `.dark`. The package Tailwind configuration maps colors
such as panel, text, and border to `aura.*` utilities.

```html
<div class="bg-aura-panel text-aura-text border border-aura-border">
    Themed content
</div>
```

Aura ships Instrument Sans and Inter in its published assets. The system and
monospace options use local fonts. To use a custom font, set `font-family`
to `null` and place the stylesheet under the application's public directory.
A font saved in Appearance takes precedence over the configured stack.

```php
'font-family' => null,
'font' => [
    'family' => ['Acme Sans', 'sans-serif'],
    'stylesheet' => 'fonts/acme-sans.css',
],
```

The font stylesheet path cannot contain remote or data URLs, backslashes,
control characters, or parent-directory segments. Aura ignores invalid font
families and uses its default font stack if none remain. Each invalid semantic
color falls back to its default independently.

## Component color rules

Aura's own components follow a few fixed rules. Use the same ones in host
views that sit inside the admin.

- **Tints.** Pills, chips, alerts and avatars share one recipe: the hue's
  `100` fill with its `700` text in light mode, and the `900` fill at 50% with
  the `400` text in dark mode (`bg-green-100 text-green-700
  dark:bg-green-900/50 dark:text-green-400`). Neutral gray takes `gray-800` in
  dark mode, because `gray-900/50` disappears on the `gray-900` card. Gray,
  yellow, blue, green, purple and red all reach at least 4.5:1 in both modes.
- **Buttons.** `button` (or `button.primary`) and `button.danger` are solid.
  `button.danger-light` is the red tint for a quiet destructive action, such as
  Remove in a table row; keep the solid `button.danger` for the confirm button
  of a delete dialog. `button.error` is an alias of `button.danger` until
  after 1.0.
- **Disabled.** Fields and solid buttons become a gray fill with gray text.
  Buttons without a solid fill (`light`, `border`, `transparent`,
  `danger-light`) fade to 50%.
- **Edges.** `--aura-edge` outlines a surface (cards, menus, dialogs, tiles),
  `--aura-hairline` draws a line inside one (row dividers, section rules) and
  `--aura-field-ring` bounds a control (fields, the border button, segmented
  items). The Tailwind colors `aura-edge`, `aura-hairline` and
  `aura-field-ring` expose them, for example `dark:ring-aura-edge` or
  `divide-aura-hairline`. In dark mode they are white at 12%, white at 8% and
  `gray-600`.
- **Placeholders** are `gray-500` in light mode and `gray-400` in dark mode
  (4.7:1 on white and 7.7:1 on the dark field with the neutral grays).
- **Toggles.** The off track is `gray-400` in light mode and `gray-500` in
  dark mode.

## Dark mode

Set `darkmode-type` to one of three values:

- `dark` always uses dark mode.
- `light` always uses light mode.
- `auto` follows the operating system's color preference when the page loads.

Aura applies dark mode by adding the `dark` class to the document root and
removes it for light mode. Its Tailwind 3 configuration uses
`darkMode: 'selector'`, so dark mode utilities respond to that class.

The layout applies the setting on page load and after a Livewire navigation.
Appearance previews it immediately. Saving triggers `appearance-saved` and
reloads the page to apply the saved theme.

The favicon follows the browser's preferred color scheme independently of
the admin color mode.

## Sidebar

The sidebar uses these generated variables when its type is `primary`:

```css
--sidebar-bg
--sidebar-bg-hover
--sidebar-bg-dropdown
--sidebar-text
--sidebar-icon
--sidebar-icon-hover
```

The fallback values are:

```css
--sidebar-bg: var(--primary-600);
--sidebar-bg-hover: var(--primary-500);
--sidebar-bg-dropdown: var(--primary-700);
--sidebar-text: var(--primary-400);
--sidebar-icon: var(--primary-300);
--sidebar-icon-hover: var(--primary-200);
```

Palettes can override these defaults. The aura palette uses primary shades
700, 600, 800, 400, 300, and 200 for the six variables, in the order shown above.
Other palettes use the fallback values unless they provide their own overrides.

`sidebar-type` selects the light-mode CSS:

- `primary` uses the sidebar variables.
- `light` lies on the page canvas (`--aura-color-canvas`) with dark text.
- `dark` uses the darkest steps of the gray palette with light text.

The sidebar's dark mode appearance, configured with `sidebar-darkmode-type`,
applies whenever the admin renders in dark mode, including when dark mode is
forced.

The size setting controls the sidebar width (`--aura-sidebar-width`: 15rem, 14rem or 13.5rem) and the size of its
items. Closed, the sidebar is a rail of icons. On phones it is a drawer.

## Advanced appearance

Four settings control spacing, radius, borders and sidebar size. Each preset
writes a set of CSS variables on `:root`, together with the fixed control
heights; `Aura\Base\ThemeTokens::design()` resolves them and
`layout/colors.blade.php` prints them. Components read the
variables, so one setting restyles the whole admin.

### Interface density (`interface-density`)

| Variable | `comfortable` (default) | `compact` | Expert setting | Read by |
| --- | --- | --- | --- | --- |
| `--aura-panel-padding` | `1.25rem` (20px) | `1rem` (16px) | `expert-panel-padding` | `.aura-card` (panels, dashboard panels and stat cards, widgets), the Settings sub-panels (`.aura-group-section`), the login card (`.aura-login-card`: 1.5× on phones, 2× from `sm`), `.aura-card-bleed` (sparklines) |
| `--aura-panel-small-padding` | `0.5rem` (8px) | `0.375rem` (6px) | `expert-panel-small-padding` | `.aura-card-small` |
| `--aura-layout-gap` | `1.5rem` (24px) | `1rem` (16px) | `expert-layout-gap` | Space between panels and columns: `.aura-layout-grid`, `.aura-widget-grid`, settings panels |
| `--aura-section-gap` | `1rem` (16px) | `0.75rem` (12px) | `expert-section-gap` | Space below a group inside a panel: Settings sub-panels (`.aura-group-section`) and top-level Settings groups |
| `--aura-table-cell-padding-y` | `0.625rem` (10px) | `0.375rem` (6px) | – | Vertical padding of table cells: `.aura-table-cell` (resource and relation table rows, the Plugins and user Teams tables) and `.aura-table-heading-cell` (column headings, 2px less) |

### Corner radius (`corner-radius`)

| Variable | `rounded` | `subtle` | `square` (default) | Expert setting | Read by |
| --- | --- | --- | --- | --- | --- |
| `--aura-panel-radius` | `0.5rem` (8px) | `0.375rem` (6px) | `0rem` | `expert-panel-radius` | `.aura-card`, `.aura-radius-panel` (kanban column, bulk-action bar, dropdown, modal, toast, global search), the user menu popover (tippy theme `aura-small`), `.aura-group-section`, `.aura-login-card` |
| `--aura-control-radius` | `0.375rem` (6px) | `0.25rem` (4px) | `0rem` | `expert-control-radius` | `.aura-button`, `.aura-field` (inputs, selects, textareas, addons, tags, date picker, code editor), `.aura-card-small`, pagination, `.aura-radius-control` (list rows and icon tiles inside panels, kanban cards, close and dismiss buttons, search results), segmented controls (`.aura-segmented`, items 2px smaller), sidebar items, collapsed sidebar icons, dropdown child items and container, team switcher, search and toggle |

### Border (`border-style`)

| Variable | `none` | `thin` (default) | `medium` | Expert setting | Read by |
| --- | --- | --- | --- | --- | --- |
| `--aura-border-width` | `0px` | `1px` | `2px` | `expert-border-width` | `.aura-card`, `.aura-outline`, `.aura-table-frame`, the page panel. Fields and the search button keep at least 1px |

### Sidebar size (`sidebar-size`)

| Variable | `standard` (default) | `compact` | `dense` | Expert setting |
| --- | --- | --- | --- | --- |
| `--aura-sidebar-width` | `15rem` | `14rem` | `13.5rem` | – |
| `--aura-sidebar-item-height` | `2.125rem` (34px) | `2rem` (32px) | `1.75rem` (28px) | `expert-sidebar-item-height` |
| `--aura-sidebar-item-padding-x` | `0.625rem` (10px) | `0.625rem` (10px) | `0.5rem` (8px) | `expert-sidebar-item-padding-x` |
| `--aura-sidebar-icon-size` | `1.125rem` (18px) | `1.0625rem` (17px) | `1rem` (16px) | `expert-sidebar-icon-size` |
| `--aura-sidebar-group-gap` | `0.125rem` (2px) | `0.125rem` (2px) | `0.0625rem` (1px) | `expert-sidebar-group-gap` |
| `--aura-sidebar-heading-gap` | `1.25rem` (20px) | `1rem` (16px) | `0.75rem` (12px) | `expert-sidebar-heading-gap` |

The sidebar variables apply inside `.aura-sidebar`. The width follows
`sidebar-size` even when Expert mode overrides the item dimensions.

### Control height

Buttons, inputs and selects share one height per size. No preset changes it:
density changes padding and gaps, not the size of a control.

| Variable | Value | Size | Expert setting | Read by |
| --- | --- | --- | --- | --- |
| `--aura-control-height-xs` | `1.75rem` (28px) | `xs`, `icon-xs` | — | `.aura-control-xs`, `.aura-control-min-xs` |
| `--aura-control-height-sm` | `2rem` (32px) | `sm` | — | `.aura-control-sm` |
| `--aura-control-height` | `2.25rem` (36px) | `base` | `expert-control-height` | `.aura-control-base`, `.aura-control-min-base`, the color field swatch |
| `--aura-control-height-lg` | `2.75rem` (44px) | `lg` | — | `.aura-control-lg` |
| `--aura-control-height-xl` | `3.25rem` (52px) | `xl` (buttons only) | — | `.aura-control-xl` |

`<x-aura::button>`, `<x-aura::input>` (and `input.text`, `input.email`, …) and
`<x-aura::input.select>` take the same `size` prop: `xs`, `sm`, `base` (the
default) or `lg`; buttons also have `xl` and `icon-xs`. The size adds an
`.aura-control-{size}` class, which sets the height and no vertical padding.
Buttons centre their content with flexbox and inputs and selects centre their
text, so the text size (12px at `xs`, 14px at `sm` and `base`, 16px at `lg`)
does not change the height. Icon-only buttons are square at the control height.
Fields that grow with their content (tags, multi-selects) use the height as a
minimum (`.aura-control-min-*`).

Use the classes in your own views to line up with Aura's controls:

```html
<select class="aura-field aura-control-sm …">…</select>
<button class="aura-button aura-control-base px-4 …">Export</button>
```

### Expert mode

With `appearance-expert-mode` on, each expert setting above replaces its
variable with a whole pixel value from 0 to 96 (other values are ignored).
`expert-control-height` changes the base control height only; the xs, sm, lg
and xl heights stay fixed. Expert mode also exposes six light and six dark sidebar colors
(`expert-light-sidebar-background`, `-hover`, `-dropdown`, `-text`, `-icon`,
`-icon-hover`, and the same with `expert-dark-`) as hex values. They write
`--sidebar-bg`, `--sidebar-bg-hover`, `--sidebar-bg-dropdown`,
`--sidebar-text`, `--sidebar-icon` and `--sidebar-icon-hover` for light mode
and under `.dark`.

The expert values start from the selected presets, and changing a preset
updates the values it governs. **Restore defaults** in Expert mode resets them to the
presets. Turning expert mode off renders the presets unchanged and keeps the
expert values for later.

```php
'theme' => [
    'corner-radius' => 'subtle',
    'appearance-expert-mode' => true,
    'expert-panel-radius' => 10,   // --aura-panel-radius: 10px
],
```

### Layout gaps and alignment

Panels, tabs, tables and fields sit in rows whose items set their own
percentage width (the field `style.width`). Each item (`.aura-layout-cell`) is
padded by half of `--aura-layout-gap` and the row (`.aura-layout-row`) pulls
itself out by the same amount, so two 50% panels still fit and sit one layout
gap apart. The outer edges of the first and last item line up with the page
title at every density. Rows nest: the fields inside a panel use the same
gutter, so they start exactly at the panel padding, and a nested has-many table
lines up with the fields above it.

Use the classes in your own views to follow the settings:

```html
<div class="flex flex-wrap aura-layout-row">
    <div class="w-1/2 aura-layout-cell"><div class="aura-card">…</div></div>
    <div class="w-1/2 aura-layout-cell"><div class="aura-card">…</div></div>
</div>
<div class="grid grid-cols-3 aura-layout-grid">…</div>
<div class="p-4 ring-1 aura-radius-panel">A floating surface</div>
<span class="p-2 aura-radius-control">An icon tile inside a panel</span>
```

Panels and the surfaces that float above the page take the panel radius.
Small things inside a panel take the control radius. Pills and avatars stay
round.

### What the tokens do not cover

Plugin views (media library, notifications, blocks) and a host's own views
use their own classes, as does a grid view that a resource defines itself.
They follow the settings only if they use the classes above.

### Style guide

`/admin/styleguide` shows component examples with the live tokens. Its Design
tokens section lists the table above from `ThemeTokens::design()` together with
the value this page actually uses. URL parameters make a render repeatable:

| Parameter | Values | Effect |
| --- | --- | --- |
| `mode` | `light`, `dark` | Render the style guide content in that mode. `light` removes the admin's `dark` class while the page is open. |
| `section` | a section id, such as `buttons` or `table` | Render only that section, without the page header. |
| `density` | `comfortable`, `compact` | Preview a density preset on the style guide only. |
| `radius` | `rounded`, `subtle`, `square` | Preview a radius preset. |
| `sidebar` | `standard`, `compact`, `dense` | Preview a sidebar size preset. |

Previews are never saved.

## Logos, login backgrounds, and favicons

The Appearance form stores uploaded attachment IDs under `logo` and
`logo-darkmode`. One available logo works in both modes. With two, the
sidebar uses the appropriate variant for its background. A signed-in user
must be allowed to view the attachment. With a current team and no available
logo, the sidebar shows the team identity.

The default login logo can use publicly visible images from the `public` disk
when teams are off or there is exactly one team. With multiple teams,
guests see the application branding. Set `aura.views.logo` to a custom Blade
component to replace `aura::application-logo` on the login page and provide
the fallback logo for navigation without teams.

By default, large screens show a brand panel beside the login form.
Set `login-line` to a string to replace its heading or `false` to hide it.
Use `login-subline` for a second line and `login-image` for a product image.
An image can be a single path or separate paths for light and dark mode.

```php
// In config/aura.php, inside 'theme'
'login-line' => 'Movie catalogue',
'login-subline' => 'Manage films, actors, and reviews.',
'login-image' => [
    'light' => 'images/movies-light.png',
    'dark' => 'images/movies-dark.png',
],
```

To show a centered login card over a full-page background, set either
background path in `config/aura.php`. Use root-relative public URLs.

```php
'theme' => [
    'login-bg' => '/images/login-light.jpg',
    'login-bg-darkmode' => '/images/login-dark.jpg',
],
```

With both paths set, the login page selects the background using the
document's `dark` class. A single image works in both modes. Remove both
backgrounds to restore the brand panel.

The favicon values are inserted into the `<link rel="icon">` tag. Use explicit
root-relative paths when customizing them:

```php
'theme' => [
    'app-favicon' => '/vendor/aura/public/favicon-32x32.png',
    'app-favicon-darkmode' => '/vendor/aura/public/favicon-darkmode-32x32.png',
],
```

With neither path configured, Aura uses its bundled favicons. A single
custom icon serves both schemes. With two icons, the browser selects the
dark one through `media="(prefers-color-scheme: dark)"`.

## View overrides and extension points

The current `views` configuration contains these keys:

```php
'views' => [
    'layout' => 'aura::layout.app',
    'login-layout' => 'aura::layout.login',
    'logo' => 'aura::application-logo',
    'navigation' => null,
],
```

`login-layout` wraps the guest authentication pages. `logo` controls the
application logo component on those pages. The main Livewire pages use
`aura::components.layout.app` directly. Setting `navigation` to a Blade view
replaces the sidebar and removes the default top bar. Your view then owns
the user menu and controls for search, team switching, and notifications.

For smaller additions, Aura's layout includes these extension points:

- `@stack('styles')` is rendered in the document head.
- `@stack('scripts')` is rendered before the closing body tag.
- `components.layouts.aura-head`, when present in the host app, is included
  in the document head.
- `resources/views/navigation/before.blade.php` and
  `resources/views/navigation/after.blade.php` are included around the
  navigation menu.

Publish package views before replacing a whole Aura Blade file:

```bash
php artisan vendor:publish --tag=aura-views
```

Published files go under `resources/views/vendor/aura` and override the
package views.

## Compiled assets and host frontend builds

Aura's package CSS and JavaScript are compiled in the Aura package checkout.
The package `vite.config.js` writes the normal build to `resources/dist` and
the library build to `resources/libs`:

```bash
npm run build
npm run build:lib
```

Those files are separate from a host application's `resources/css/app.css`,
`resources/js/app.js`, and `public/build` output. The host Vite build does not
recompile Aura's package source.

The `@auraStyles` and `@auraScripts` directives resolve the package entries
from the `vendor/aura` Vite build directory. In a consuming Laravel
application, publish the compiled package tree after installing or updating
Aura:

```bash
php artisan aura:publish
```

The command copies the package `dist`, `libs`, and public files into
`public/vendor/aura` and verifies the Vite manifest. The alternative publish
tag is:

```bash
php artisan vendor:publish --tag=aura-assets --force
```

If a host view needs a Tailwind utility that Aura's package config does not
generate, add that utility to the host's own Tailwind configuration. The
shipped config maps `aura.*`, `sidebar.*`, and primary and gray shades
`25` through `950`.

### Host stylesheets on Aura pages

Aura's stylesheet is a complete Tailwind build. When a host also loads its own
Tailwind build on Aura pages, two builds share one page, and for two selectors
with the same specificity the stylesheet that loads later wins. A published
`layout/app.blade.php` that calls `@vite(...)` after `@auraStyles` loads the
host CSS last.

Aura protects the theme tokens against this:

- The rules for `.aura-card`, `.aura-card-small`, `.aura-button`,
  `.aura-field`, the `.aura-control-*` heights, the layout gutters
  (`.aura-layout-*`), `.aura-radius-panel`, `.aura-radius-control`, the
  sidebar items, dropdown triggers, search and collapse toggles, and
  `.aura-sidebar-groups` use a
  doubled class (`.aura-button.aura-button`). A host `.rounded-lg`, `.p-4` or
  `.h-10` cannot override the radius, padding, gap or height of the Advanced
  appearance presets.
- These elements carry no `rounded-*`, height or vertical padding utility that
  competes with the token rule.

Aura cannot protect its responsive and dark variants. A host base utility
beats an Aura `md:` or `dark:` variant of the same property: host `.flex-col`
beats Aura's `md:flex-row`, `.grid-cols-1` beats `sm:grid-cols-2`, and
`.bg-white` beats `dark:bg-gray-800`. Media queries add no specificity, and
Aura's `dark:` variant compiles to `:where(.dark, .dark *)`, which adds none
either. The problem shows up when the host build has the base class but not
the variant, for example after an Aura update when the host CSS was not
rebuilt. The table toolbar is one flex row on every width (no `flex-col` /
`md:flex-row` pair to lose), and the Settings sub-panels (`.aura-group-section`)
use a component class instead of a utility pair, so a host stylesheet cannot keep
a light border in dark mode.
The same goes for the light and dark colours of fields (`.aura-field`: surface,
ring, placeholder, hover, focus, disabled, and the error ring from
`.aura-field-invalid` or `aria-invalid="true"`), the validation message
(`.aura-field-error`), chips (`.aura-chip`, `.aura-chip-primary`), toggles
(`.aura-toggle`, state from `aria-checked`), underline tabs (`.aura-tab`,
`.aura-tab-active`, `.aura-tab-error`), inline alerts (`.aura-alert`,
`-success`, `-warning`, `-danger`) and the dark style of `button.light`.

Recommended host setup:

1. Do not load the host's front-end build on Aura pages. Put admin-only CSS in
   `resources/views/components/layouts/aura-head.blade.php`. Aura includes
   that view in the head before its own stylesheet, so Aura wins every tie.
2. If you publish the layout, keep the host `@vite(...)` call before
   `@auraStyles`. Use `@push('styles')` only for CSS that must override Aura.
3. If the host CSS has to load after Aura's, scope it so it cannot match
   Aura's markup: a Tailwind `prefix` (for example `tw-`) or the `important`
   selector strategy with a root element of your own pages. If its `content`
   scans Aura's views instead, rebuild it after every Aura update.

A host on Tailwind 4 is not affected by load order: Tailwind 4 puts its
utilities in a cascade layer, and Aura's unlayered rules win over layered ones.

## Focused source references

For implementation details, start with the files relevant to your change:

| Area | Files |
| --- | --- |
| Defaults and validation | `config/aura.php`, `src/ThemeTokens.php` |
| Settings and navigation | `src/Livewire/Settings.php`, `src/Livewire/Navigation.php` |
| Theme styles | `resources/views/components/layout/colors.blade.php`, `resources/views/components/layout/styles.blade.php` |
| Login and icons | `resources/views/components/layout/login.blade.php`, `resources/views/components/layout/favicon.blade.php`, `resources/views/navigation/logo.blade.php` |
| Asset builds | `tailwind.config.js`, `vite.config.js` |
| Style guide | `src/Livewire/Styleguide.php`, `resources/views/livewire/styleguide.blade.php`, `resources/views/styleguide/sections/` |

Related guides:

- [Settings](/docs/settings)
- [Configuration](/docs/configuration)
- [Customizing views](/docs/customizing-views)
- [Teams](/docs/teams)
