# Skeleton

An Aura CMS plugin for Laravel 13 and PHP 8.4 or newer.

## Local development

The generator adds the plugin's PSR-4 mapping to the host application's Composer file. Register `VendorName\Skeleton\SkeletonServiceProvider::class` in `bootstrap/providers.php` if you skipped registration.

Run the example command from the host application.

```sh
php artisan skeleton
```

Edit the configuration and migration stubs before publishing them.

```sh
php artisan vendor:publish --tag=:short_name-config
php artisan vendor:publish --tag=:short_name-migrations
php artisan migrate
```

## Distribution

The package declares its provider for Laravel discovery. Remove the local PSR-4 mapping and manual registration when you switch to installing `:vendor_slug/skeleton` with Composer.

See the [Aura plugin guide](https://aura-cms.com/docs/plugins) and the [MIT license](LICENSE.md).
