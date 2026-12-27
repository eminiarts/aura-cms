# Skeleton

A field plugin for Aura CMS 1.0 on Laravel 13 and PHP 8.4 or newer.

The generator adds a local PSR-4 mapping. If you skipped registration, add `VendorName\Skeleton\SkeletonServiceProvider::class` to the host application's `bootstrap/providers.php`.

Use the field in a resource's `getFields()` definition.

```php
[
    'name' => 'Skeleton',
    'slug' => 'migration_table_name',
    'type' => \VendorName\Skeleton\Skeleton::class,
],
```

Edit the input and detail views in `resources/views/components/fields`. The service provider registers the field and its views.

See the [Aura field guide](https://aura-cms.com/docs/creating-fields) and the [MIT license](LICENSE.md).
