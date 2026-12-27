# Skeleton

A resource plugin for Aura CMS 1.0 on Laravel 13 and PHP 8.4 or newer.

The generator adds a local PSR-4 mapping. If you skipped registration, add `VendorName\Skeleton\SkeletonServiceProvider::class` to the host application's `bootstrap/providers.php`.

The service provider registers `VendorName\Skeleton\Skeleton` with Aura. Sign in as an administrator and open `/admin/skeleton` under the default admin prefix. Edit `src/Skeleton.php` to change the fields.

See the [Aura resource guide](https://aura-cms.com/docs/creating-resources) and the [MIT license](LICENSE.md).
