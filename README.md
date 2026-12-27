# Aura CMS

Define your content in PHP. Aura adds a Livewire admin panel to a Laravel application, with forms, tables, search, media, teams and permissions. You control how the content reaches your website or API.

[Documentation](https://aura-cms.com/docs/introduction) · [Movies demo](https://demo.aura-cms.com) · [Packagist](https://packagist.org/packages/eminiarts/aura-cms) · [MIT license](LICENSE)

[![Movies, directors, release dates and ratings in the Aura CMS admin panel](art/movies.webp)](https://demo.aura-cms.com)

## Install

Aura CMS 1.0 requires PHP 8.4 or later, Laravel 13, Composer 2 and GD for image thumbnails. Composer installs Livewire 4.

In a fresh Laravel application with a configured database, run these commands.

```bash
composer require 'eminiarts/aura-cms:^1.0'
php artisan aura:install
```

The installer publishes the configuration, migrations and compiled assets. It can extend the standard user model, run migrations and create your first Global Admin. Choose whether to enable teams before migrating. Sign in at `/login` and open `/admin`.

See the [installation guide](https://aura-cms.com/docs/installation) for unattended setup. Aura 1.0 starts with a new schema. Read [UPGRADING.md](UPGRADING.md) before changing a 0.x or beta installation.

## Build a resource

A resource is an Eloquent model that declares the fields editors work with. Generate a Movie resource.

```bash
php artisan aura:resource Movie
```

Replace `getFields()` in `app/Aura/Resources/Movie.php` with this method.

```php
public static function getFields(): array
{
    return [
        [
            'name' => 'Title',
            'slug' => 'title',
            'type' => 'Aura\\Base\\Fields\\Text',
            'validation' => 'required|string|max:255',
            'searchable' => true,
        ],
        [
            'name' => 'Release date',
            'slug' => 'release_date',
            'type' => 'Aura\\Base\\Fields\\Date',
            'validation' => 'nullable|date',
            'format' => 'Y-m-d',
        ],
    ];
}
```

Open `/admin/movie` and select **New movie**. Aura uses the same fields for the form and table. The title participates in global search. The default resource uses the shared `posts` and `meta` tables, so this example needs no additional migration.

## Explore

- [Quick start](https://aura-cms.com/docs/quick-start) adds posters, tags, validation and roles to the Movie example.
- [Fields](https://aura-cms.com/docs/fields) covers input types, relationships, repeaters and layout.
- [Tables](https://aura-cms.com/docs/table) covers search, saved filters, columns and Kanban boards.
- [Custom tables](https://aura-cms.com/docs/custom-tables) shows how to store fields in dedicated columns.
- [Teams](https://aura-cms.com/docs/teams) and [permissions](https://aura-cms.com/docs/roles-permissions) explain access to records and administration.
- [Custom views](https://aura-cms.com/docs/customizing-views) and [plugins](https://aura-cms.com/docs/plugins) cover extensions in your application or package.

For coding assistants, use the [guide index](https://aura-cms.com/llms.txt), the [complete Markdown documentation](https://aura-cms.com/llms-full.txt) or append `.md` to an individual guide URL.

## Contributing

Install dependencies with `composer install` and run a focused test with `vendor/bin/pest path/to/Test.php`. Use `composer test` for the non-browser suite and `vendor/bin/pest -c phpunit-without-teams.xml` for teams-off behavior. For browser tests, run `npm ci`, `npx playwright install chromium` and `composer test-browser`.

When changing frontend sources, rebuild the distributed assets with `npm run build`. Use `npm run build:lib` for the on-demand editor, chart and picker libraries. Run `php artisan aura:publish` in a consuming application to refresh its copy.

Report a reproducible bug in [GitHub Issues](https://github.com/eminiarts/aura-cms/issues). For suspected vulnerabilities, use the private reporting process in [SECURITY.md](SECURITY.md).

Built by [Emini Arts](https://eminiarts.ch) and [contributors](https://github.com/eminiarts/aura-cms/graphs/contributors). Released under the [MIT license](LICENSE).
