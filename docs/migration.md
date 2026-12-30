# Migration

Aura has separate commands for upgrading the package schema, moving data between storage models, and generating or synchronizing custom-table migrations.

This page covers the 1.0 baseline. Check the version installed in your application before applying the examples.

Make a complete database backup and back up resource files before using a command that edits PHP or drops columns. Review the generated migration and the target schema on a staging copy before changing an application with data.

## Upgrade from a 1.0 beta

Update the package, publish new migrations, migrate and republish the assets:

```bash
composer require 'eminiarts/aura-cms:^1.0' --with-all-dependencies
php artisan vendor:publish --tag=aura-migrations
php artisan migrate
php artisan aura:publish
php artisan view:clear
```

Your existing `config/aura.php` stays in place, so the admin keeps its colors, sidebar and font. Compare it with `vendor/eminiarts/aura-cms/config/aura.php` to see the new defaults, or choose the preset "Aura Default" on the Appearance page. Read "Moving from 1.0 beta 5 to 1.0" in `UPGRADING.md` for overridden views and other changes.

## Upgrade from 0.x

Aura 1.0 is a fresh baseline. It has no automated upgrade path for 0.x schemas or data. There is no command that converts a 0.2 installation into a 1.0 installation.

For an existing 0.x application:

1. Keep the application on `eminiarts/aura-cms:^0.2` while preparing the migration.
2. Create a fresh 1.0 installation and compare its published configuration and database schema with the application.
3. Write and test application-specific migrations for the data that must be retained.
4. Update custom Livewire components for Livewire 4 and test the teams mode used by the application.
5. Run the upgrade on a staging copy, verify rollback from your own backup, and deploy only after that review.

The current 1.0 support baseline requires PHP 8.4, Laravel 13, and Livewire 4. Read `UPGRADING.md` in the package for the complete list of breaking changes.

## Apply package migrations

After updating the package, publish any new migrations, inspect them, then migrate and republish the compiled assets. Do not use `--force` when publishing over existing migration files.

```bash
php artisan vendor:publish --tag=aura-migrations
php artisan migrate
php artisan aura:publish
php artisan view:clear
php artisan config:clear
```

The publish command replaces `public/vendor/aura` with the package's verified compiled assets, libraries, and public files. It does not publish configuration or views, and it does not run migrations.

The published Aura install migration records which tables it created and which Aura columns it added to an existing `users` table. On rollback it removes only those recorded tables and columns. It preserves host-owned tables such as an existing `users` or `sessions` table and their data. If an Aura-owned table already exists, the install migration stops before changing the host schema. Resolve that conflict deliberately instead of resetting the database.

Set `aura.teams` before the first migration. Teams-enabled and teams-disabled installations have different tables and columns. With teams disabled, the install schema omits team-specific tables and columns, and custom-table migration generation omits `team_id`. Changing this setting after the schema exists requires a planned schema and data migration.

## Storage models

By default, resources store their base columns in the shared posts table and other input fields in the shared meta table. A resource with a custom table stores fields in the table named by its `$table` property, according to its storage settings. Using a custom table and using meta storage are separate choices. See [Custom tables](/docs/custom-tables) for how `$customTable` and `$usesMeta` work together.

## Consolidate legacy meta tables

To import rows from the legacy post, team, and user meta tables into the shared meta table, run:

```bash
php artisan aura:migrate-post-meta-to-meta
```

For each row in `post_meta`, the command finds the referenced post and looks up its registered resource from the post's type using `Aura::findResourceBySlug()`. Rows from `team_meta` and `user_meta` use the built-in team and user resource classes. The command skips rows whose referenced record no longer exists, or whose post type does not resolve to a registered resource. If none of the three legacy tables exists, it exits successfully without creating the shared meta table.

The command creates the shared meta table when needed and inserts each migrated row individually. It does not remove the legacy tables or rows, deduplicate existing records, or provide an all-or-nothing transaction. Run it once after a backup, then compare row counts and sample values before planning cleanup.

## Generate a custom-table migration

For a new resource generated with `php artisan aura:resource Product --custom`, define its fields, then generate a migration.

```bash
php artisan aura:create-resource-migration 'App\Aura\Resources\Product'
```

The generator reads the table name from the resource. To target a different table, use `--table=inventory_items` and ensure the resource points to it. The command refuses the shared `posts` table and an existing create migration with the same name. It does not apply the migration. Review column types, nullability, indexes, defaults and constraints before running `php artisan migrate`.

The generated schema includes an ID, ownership, timestamps and a column for each input field. With teams enabled it also includes `team_id`. Layout fields do not create columns. When converting from shared storage the migration includes the original post columns, including status, slug and deletion timestamp.

## Convert a posts-backed resource

For a simple application resource that still uses the shared tables, start with a backup and try the conversion on a disposable copy.

```bash
php artisan aura:migrate-from-posts-to-custom-table 'App\Aura\Resources\Product'
```

The command checks the source, generates a migration for a new table named `products`, then offers to apply that migration. If you accept, it also offers to copy the matching records. Both prompts default to **No**. Only the generated migration runs when you accept the first prompt.

On success the command edits the resource class to set `$customTable = true`, `$usesMeta = false` and `$table = 'products'`. **Declining the migration or copy still changes the class.** Before using the resource again, apply the migration and copy any records you still need. The original posts and meta rows stay in place.

Use an application-specific migration for resources with custom storage declarations, relationships or pivot links. The automatic conversion is limited to classes in the application directory with standard declarations and inherited storage settings. It rejects duplicate or unmapped meta keys and an existing target table.

## Transfer data to a custom table

Use this step when the resource already points to an empty, migrated custom table and has meta storage disabled. Skip it if you accepted the transfer during conversion.

```bash
php artisan aura:transfer-from-posts-to-custom-table 'App\Aura\Resources\Product'
```

The source and destination must use the default connection and match the configured teams mode. Aura checks that the destination is empty and has the expected input, ownership and timestamp columns. The copy runs in a transaction, keeps IDs and timestamps, and writes the matching post attributes and mapped meta values directly without Eloquent save hooks. It stops on an unmapped non-null post value. A populated destination prevents a second copy.

Compare counts and representative records in every team before switching traffic. Verify identifiers, ownership and uploaded files. No command here deletes the original data.

## Synchronize a table from a migration file

To compare a table with a simple create-table migration and add missing columns, run:

```bash
php artisan aura:schema-update database/migrations/2026_01_01_000000_create_products_table.php
php artisan aura:schema-update database/migrations/2026_01_01_000000_create_products_table.php --drop
php artisan aura:schema-update database/migrations/2026_01_01_000000_create_products_table.php --drop --force
```

If you omit the path, the command prompts for a file from `database/migrations`. It reads the table name from `Schema::create()` and accepts simple column declarations with one quoted column name. Single and double quotes both work, as do hyphenated field names generated by the Resource Editor:

```php
$table->string('title')->nullable();
$table->foreignId("user_id")->nullable();
```

The command adds missing columns as nullable. It keeps extra live columns unless `--drop` is supplied. With `--drop`, it asks before dropping columns unless `--force` is also supplied. It always keeps `id`, `created_at`, `updated_at`, and `deleted_at` out of the drop list.

The command does not alter the type of an existing column. It does not parse `Schema::table()` migrations or general PHP. A declaration with extra arguments such as `string('title', 255)`, or any other `$table` call the parser cannot classify, makes the command exit before schema mutation. An empty or partial parse also exits before mutation. Use a normal, hand-written Laravel migration for type changes, renames, data conversion, indexes, constraints, or other complex schema work.

If the target table does not exist, the command runs `php artisan migrate`. That runs the application's pending migrations, so review them before invoking the command.

The updater accepts single- and double-quoted column declarations. It stops before changing the table if a declaration is ambiguous. If synchronization fails, Aura raises an error and restores the resource and migration files. If the migration file was newly created, Aura removes it.

## Generate resources from existing tables

To generate a resource from an existing table, run:

```bash
php artisan aura:transform-table-to-resource articles
```

This creates an Article resource in the configured resources directory, normally `app/Aura/Resources`. The command rejects missing tables and existing resource files. It warns about missing identity, ownership and timestamp columns. It excludes `id`, `user_id`, `team_id`, `created_at`, `updated_at` and `deleted_at` from editable fields. Other columns use these mappings.

| Database column type | Generated field |
| --- | --- |
| `text`, `longtext` | Textarea |
| `integer`, `float`, `double` | Number |
| `date` | Date |
| Other types | Text |

Review the class, storage settings, field definitions, and validation before registering it.

To generate resources for every database table, excluding the built-in list of Laravel and Aura system tables, run:

```bash
php artisan aura:database-to-resources
```

The bulk generator skips system tables, including Aura’s activity log. If a generation fails, it names the affected tables and returns a nonzero exit code. Treat the generated files as starting points. Check each table name, field mapping, storage mode, and relationship before using the resource.

## Related

- [Custom tables](/docs/custom-tables) explains storage flags and generated schemas.
- [Meta fields](/docs/meta-fields) explains the shared key/value table and field queries.
- [Resources](/docs/resources) covers resource classes and storage configuration.
- [Teams](/docs/teams) documents the teams-enabled and teams-disabled schema.
