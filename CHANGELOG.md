# Changelog

All notable changes to `aura-cms` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- The admin now includes a top bar, a compact resource summary, updated tables and record pages, and 15 appearance presets. New installations use Instrument Sans and the Aura Indigo palette. See [UPGRADING.md](UPGRADING.md) for layout overrides.
- The browser Resource Editor and its source rewriting hooks have been removed. Use PHP resource classes and the Artisan generators. Browser-based resource generation is limited to local Super Admins.
- Plugin and resource generators support Laravel 13 paths and provider registration. Conversion from shared storage now checks the source and destination, preserves IDs and ownership, and refuses relationships or ambiguous data that need a manual migration.

### Fixed

- Installation on an empty database no longer requires an existing cache table. Generated detail pages retain the record layout.
- Account lookup handles case differences and ambiguous legacy addresses. Invitation controls follow permissions, and stored user preferences and aggregate widget results are isolated by team and user.
- Table and global search match the intended resource and metadata, including zero values. Relationship links prefill singular fields correctly and read-only records display repeater content without edit controls.
- Custom widget dates refresh the displayed values. Unbounded counts and grouped charts include older records.
- The notifications button, saved logos, favicons and the installed package version appear correctly in the new admin. Editor fonts and language workers load from the published assets. Publishing verifies the main and on-demand library manifests before replacing a previous build.

### Added

- Appearance page with controls on the left and an instant preview on the right: a sample page, every field type and 15 presets. Nothing is saved before Save.
- Theme settings for border, button color, font, and expert values for border width and control height. Instrument Sans ships with the package.
- A top bar above an inset page panel, with the trail, bookmark, search, notifications and user menu. The team switcher heads the sidebar.
- `data-aura-resource`, `data-aura-page` and `data-aura-field` attributes name the resource, page and field an element belongs to.
- Status and Select options can use every hue in the common shades: the compiled CSS ships them.

### Changed

- New installs get a new default look. Settings and configs from before `border-style` keep theirs, see UPGRADING.
- Buttons, inputs and selects of one size share one height, and every corner follows the radius setting. List tables and their toolbar share one frame.
- Expert mode starts from the sidebar colors on screen. It used to switch to slightly different ones.
- Design Mode is part of `eminiarts/aura-ai`. Install only Aura AI to press `D` in the admin, click an element and send the change to Claude Code, Codex or T3 Code, with the Aura resource and field it belongs to. Apps that used `eminiarts/t3-design-mode` remove that package, or every page shows two panels; the steps are in the Aura AI README. Design Mode runs only locally and only for Global Admins (ADR 0018).

### Fixed

- Date, color, tag, code and editor fields load their scripts while the app's Vite dev server runs.
- The tooltips of the Edit and Actions buttons on record pages.
- The color field works after the browser's Back button.
- Global search failed when a file matched. Files now appear with their name and lead to the media index.

### Removed

- The Resource Editor with its `SaveFields` event, migration listeners, templates, `Aura::templates()`, `Aura::findTemplateBySlug()`, `Aura::varexport()` and the config keys `features.resource_editor` and `features.custom_tables_for_resources`.

## [1.0.0-beta.5](https://github.com/eminiarts/aura-cms/compare/v1.0.0-beta.4...v1.0.0-beta.5) - 2026-12-12

### Added

- Per-resource page component hooks (`indexComponent()`, `createComponent()`, `editComponent()`, `viewComponent()`): a resource can swap in a custom Livewire component for any of its admin pages while keeping the default URI and `aura.{slug}.*` route name, so all generated links keep working.
- `aura:customize` command: customize a resource page by copying its Blade view into `resources/views/aura/{slug}/`, generating a custom Livewire component in `app/Livewire/`, or both (`--mode=view|component|full`). Wires the resource to the generated files automatically and scaffolds an app-level subclass for package resources (User, Team, …).

- `aura:user --team-name`, `aura:create-resource-permissions --team=`, `aura:create-resource-migration --table=`, `aura:schema-update --drop|--force`.
- `features.dashboard` config flag (the Dashboard navigation entry never rendered because the flag was missing).
- `media.max_file_size` (KB) is honoured by the media uploader.
- Live appearance settings: interface density, corner radius, a `dense` sidebar size, and an opt-in expert mode for spacing, radius, sidebar size and sidebar colors. Changes preview on the Settings page and can be discarded until saved.

### Changed

- The `standard` sidebar size renders at its intended width (18rem, 36px items). Every size used to render compact, so default installs get a wider sidebar. Set `sidebar-size` to `compact` to keep the previous look.
- `sidebar-darkmode-type` applies whenever the admin renders dark, including forced dark mode. Installs that force dark mode with a light or primary sidebar now get the configured sidebar dark style.

- Support matrix narrowed to Laravel 13 only (Laravel 12 dropped). PHP 8.4+, Livewire 4 unchanged.
- `DefinesFields::getFields()` declares `: array`; every resource must too. Malformed field definitions (missing `type`/`slug`, unknown field class) throw an exception naming the resource and field index.
- `aura:install` is visible in `php artisan list`, validates all options before any side effect, runs `storage:link` and prints next steps. `aura:install-config` edits the published config in place: env-backed keys go to `.env`, comments and `env()` calls survive.
- `aura:resource BlogPost` generates slug `blog-post`, explicit `Blog Post`/`Blog Posts` names and, with `--custom`, table `blog_posts` with `$usesMeta = false` so fields are stored in columns. `getSlug()` falls back to the class basename; `$icon` is honoured by `getIcon()`.
- `aura:user` validates name, email (unique) and password length. `aura:create-resource-permissions` delegates to the team-aware job (it silently created no permissions with teams disabled).
- `aura:schema-update` prints a plan, aborts on an empty parse, never alters existing columns and drops columns only with `--drop`.
- Bulk actions follow one convention: `bulkActions()` method wins, `$bulkActions` property is the fallback.
- `/admin` redirects straight to `/login`; the GET login route is named `login` (`aura.login` is gone). `auth.redirect` follows `AURA_PATH`.
- The navigation cache key includes the registered resource set, so new resources appear without `cache:clear`. `updateOption()` invalidates `getOption()`.
- App-level custom fields are discovered from `aura-settings.paths.fields` (discovery read a missing key and found nothing).
- Every `aura:*` command documents its arguments and options.

### Removed

- The broken `aura:customize-component` command (superseded by `aura:customize`; it never copied views and generated routes outside the admin middleware group).
- Unread config keys: `features.last_visited_pages`, `features.resource_view`, `features.resource_edit`, `views.dashboard|index|view|create|edit|navigation`, `reporting.projection.enabled`, `aura-settings.paths.*.register`.
- `Attachment::import()`, the `HasFields` trait, `Resource::attachment()`/`revision()`, `MetaPolicy`/`TaxonomyPolicy`, the `SyncDatabase` listener, the `password_resets` table and the `ApplyLayoutFields` pipeline step.

### Security

- Login throttling now uses Fortify’s counter for both failed attempts and lockouts, including versions that key attempts by user ID.
- Resource forms only persist declared input fields and never ownership columns (`team_id`, `user_id`, `current_team_id`); a custom-table update could move a user into another team.
- Invitations validate the role against the team's catalog and refuse `super_admin` unless the inviter is a super or global admin.
- Tags, BelongsTo, Roles and Json display output and breadcrumb titles are escaped.
- The membership editor locks its target user and authorizes it on mount; the image component resolves attachments through the team scope and the view policy.
- Only declared resource actions can be invoked; the Livewire `callMethod` overrides that allowed arbitrary method dispatch are gone.
- Tags only create records when the field allows it and the actor may create the target resource; submitted ids are checked against the current scope.
- Password logins of users with confirmed two-factor authentication complete only after the challenge. Confirming or turning off two-factor authentication rotates the remember token, and the migration `forget_remember_tokens_of_two_factor_users` ends "remember me" cookies that enrolled users got without the challenge.

## [1.0.0-beta.4](https://github.com/eminiarts/aura-cms/compare/v0.2.0...v1.0.0-beta.4) - 2026-08-20

The 1.0 beta series started with `v1.0.0-beta.1` on 2026-07-17 (`v1.0.0-beta.2`, `v1.0.0-beta.3`, then this tag).

### Changed

- Raised the support matrix to PHP 8.4+, Laravel 12/13, and Livewire 4.
- Made package migrations ownership-aware so rollback preserves host-owned tables and columns.
- Added a central `Aura::flushState()` reset point for tests and long-running queue workers.
- Made the Resource Editor a local-development-only, super-admin-only tool.
- Restored and enforced the teams-disabled test suite.
- Decomposed the `AuraModelConfig` god-trait into focused concern traits behind a stable aggregator; added the `DefinesFields` contract (no behavior change).
- Documented the dynamic attribute resolution order (`Resource::__get`) in a single place.

### Added

- Laravel Octane support: Aura is a container singleton and flushes its request-scoped state on Octane's request/task/tick events (`laravel/octane` stays optional).
- Batched table rendering: `BelongsTo` and `Image` columns resolve in one query per page instead of one per row; `Tags`/`AdvancedSelect` columns eager-load once (`PreloadsTableDisplay` / `ProvidesTableEagerLoad` contracts).
- A fast path for table cell display that avoids building the full fields collection for plain columns.
- `aura.features.legacy_fields_append` config flag: set to `false` to stop appending the computed `fields` attribute to every model serialization (recommended for new apps).
- Dedicated test coverage for every field type, plus a guard test that fails when a new field ships untested.

### Fixed

- `whereMetaContains` now uses portable JSON containment (previously MySQL-only raw SQL that failed on SQLite/Postgres).
- Resource URL helpers (`createUrl`/`editUrl`/`indexUrl`/`viewUrl`) return `null` for unregistered routes instead of throwing; table row actions only render existing links.
- The Attachment media grid is no longer shadowed by generically registered attachment routes.

### Security

- Hardened role assignment, stored rich content, saved-filter rendering, logout, and media access authorization.
- The Resource Editor now also requires a super admin (middleware and component).

### Upgrade notes

The 1.0 line (still in beta) is a fresh baseline and does not provide an automated 0.x data migration. See [UPGRADING.md](UPGRADING.md).

## [0.2.0](https://github.com/eminiarts/aura-cms/compare/v0.1.0...v0.2.0) - 2026-06-03

### What changed

- Added plugin extension points for custom field payload handling, including support for translatable field indicators in field wrappers.
- Improved Livewire compatibility and modal/component registration behavior.
- Hardened media uploads and added coverage for media uploader security.
- Fixed authentication edge cases around case-insensitive email login and password reset.
- Added configurable team creation via `AURA_CREATE_TEAMS` / `create_teams` config.
- Improved resource field saving, edit validation, Roles field behavior, and handling for missing or unknown field slugs.
- Refined user create form layout and updated UI styling/build assets.
- Expanded and refreshed documentation plus broader feature/test coverage.

### Upgrade notes

This release is tagged as `v0.2.0` and can be required with Composer using `eminiarts/aura-cms:^0.2.0`. It is also the baseline required by `eminiarts/aura-translations:^0.1.0`.

## [0.1.0](https://github.com/eminiarts/aura-cms/releases/tag/v0.1.0) - 2025-11-11

### Initial Release

This is the first official tagged release of Aura CMS, marking a stable checkpoint for projects already using the package. Version 0.1.0 represents the current stable state before planned upgrades to Laravel and Livewire in version 1.0.0.

#### Core Features

##### Resource System

- Powerful resource system extending Laravel Eloquent models
- Support for both shared posts table and custom database tables
- Automatic CRUD generation with permission handling
- Built-in soft deletes and searchable functionality
- Meta fields for flexible data storage without schema changes

##### Field Types (43 Available)

- **Basic Fields**: Text, Textarea, Number, Email, URL, Password, Date, DateTime, Time
- **Rich Content**: Wysiwyg, Markdown, Code
- **Selection**: Select, Radio, Checkbox, Boolean, Toggle
- **Advanced Selection**: AdvancedSelect with search and API support
- **Media**: Image, File, Gallery
- **Relationships**: BelongsTo, HasMany, BelongsToMany, MorphMany, MorphToMany, Tags
- **Structural**: Panel, Tab, Repeater
- **Specialized**: Slug, Color, Icon, Custom, ID
- **Data Display**: Computed, View

##### Multi-Tenancy

- Optional team-based multi-tenancy
- Team scoping with automatic filtering
- Team-specific roles and permissions
- User impersonation support (via lab404/laravel-impersonate)

##### User Management & Authentication

- Built-in authentication with Laravel Fortify
- Role-based access control (RBAC)
- Fine-grained permissions per resource (view, create, edit, delete, restore, forceDelete)
- Super admin role with unrestricted access
- Two-factor authentication support

##### Media Management

- Built-in media library
- Image optimization with Intervention Image
- File upload handling
- Gallery support

##### Admin Interface

- Modern TALL stack (Tailwind CSS, Alpine.js, Laravel, Livewire)
- Responsive design with mobile support
- Dark mode support
- Global search with keyboard shortcuts (⇧⌘K)
- Bookmarks for frequently accessed pages
- Recent pages tracking
- Customizable table views with sorting, filtering, and saved views
- Modal and slide-over components

##### Developer Tools

- Visual Resource Editor for building resources and fields
- Artisan commands for scaffolding:
  - `aura:install-config` - Interactive installation wizard
  - `aura:resource` - Generate new resources
  - `aura:field` - Create custom field types
  - `aura:plugin` - Scaffold new plugins
  - `aura:user` - Create admin users
  - `aura:create-resource-permissions` - Generate resource permissions
  - `aura:database-to-resources` - Generate resources from existing database tables
  - `aura:customize-component` - Customize components
  - `aura:publish` - Publish assets and views
  
- Custom field API for extending functionality
- Plugin system for modular features
- Comprehensive test suite with PestPHP (512 tests, 2657 assertions)

##### Additional Features

- Conditional field logic (show/hide based on other fields)
- Field validation with Laravel's validation rules
- Custom table filters and saved views
- Resource actions (bulk and individual)
- Customizable views and components
- Navigation management
- Event system integration
- Resource editor in development mode

#### Technical Specifications

- **PHP**: ^8.1
- **Laravel**: ^10.0 | ^11.0
- **Livewire**: ^3.0
- **Database**: MySQL, PostgreSQL, SQLite supported
- **Testing**: PestPHP with parallel test support
- **Code Quality**: PHPStan (level 5), Laravel Pint
- **Dependencies**:
  - Laravel Fortify ^1.20
  - Laravel Sanctum ^4.0
  - Intervention Image ^3.0
  - Spatie Laravel Package Tools ^1.16
  

#### Test Suite

- **512 passing tests** with 2657 assertions
- Parallel test execution support (10 processes)
- Test coverage includes:
  - Resource CRUD operations
  - All 43 field types
  - Team scoping and multi-tenancy
  - Permissions and policies
  - Livewire components
  - Database migrations
  - Conditional logic
  - Table filters and sorting
  

#### Fixed (November 2025)

##### Test Infrastructure Improvements

- Fixed race conditions in parallel test execution
- Fixed `createAdmin()` helper to properly attach roles using relationships instead of mass assignment
- Added Aura facade cleanup in test teardown to prevent state pollution between tests
- Removed debug code (`ray()` calls) from production files

##### Component Fixes

- **Edit Component**: Added optional `$slug` parameter to `mount()` method for test compatibility
- **View Component**: Added optional `$slug` parameter to `mount()` method for test compatibility
- **Create Component**: Fixed Tags field initialization to return empty array instead of null

##### Test Fixes

- **TeamPolicyTest**: Fixed unique constraint violations during parallel execution by:
  - Adding TeamScope cache clearing after user updates
  - Using `withoutGlobalScope()` to bypass TeamScope when querying roles
  - Adding exception handling for race conditions
  
- **TableTaxonomyFilterTest**: Updated expected SQL to include `team_id` clause from TeamScope
- **TagsRelationFieldTest**: Fixed user relationship by associating created users with current team
- **ResourceTest**: Fixed resource loading by manually requiring newly created resource files before class detection
- **AdvancedSelectFieldOptionsTest**: Fixed model detection by properly registering multiple resources in AuraFake
- **TagsFieldTest**: Fixed default value initialization for Tags field

#### Known Limitations

- This is a pre-1.0 release - **breaking changes may occur** in future versions
- Documentation is in progress (comprehensive docs planned for 1.0.0)
- Laravel and Livewire upgrades planned for 1.0.0

#### Migration to 1.0.0

Version 1.0.0 will include:

- Laravel framework upgrade (to latest stable)
- Livewire framework upgrade (to latest stable)
- Comprehensive documentation
- API stability guarantees
- Potential breaking changes from framework upgrades

**Recommendation**: Use version constraint `^0.2.0` in your `composer.json` to receive 0.x bug fixes while avoiding the 1.0 support-matrix change.


---

## Versioning Strategy

- **0.1.x**: Current stable state, bug fixes and minor improvements only
- **1.0.0**: PHP 8.4+, Laravel 13, Livewire 4, and the supported V1 baseline
- **Breaking changes**: Expected between 0.x and 1.0, plan accordingly

## Support

- **Issues**: [GitHub Issues](https://github.com/eminiarts/aura-cms/issues)
- **Security**: [SECURITY.md](SECURITY.md)
- **Documentation**: [docs/](docs/)
