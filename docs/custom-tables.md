# Custom tables

A resource can store its records in a dedicated database table instead of the shared posts table. To use a custom table, set `$customTable` to `true` and set the protected `$table` property to your table name.

You must create the table with a migration and transfer any existing records separately. Changing these settings or editing field definitions in PHP does not change the database schema.

## Storage modes

Two settings control where Aura stores field values. The storage trait, `AuraResourceMeta`, defines these defaults:

~~~php
public static $customTable = false;
public static bool $usesMeta = true;
~~~

You can read these settings with `usesCustomTable()` and `usesMeta()`. The package has no `$usesCustomMeta` setting and ignores a `$customMeta` property declared on your resource.

The settings work together as follows:

| `$customTable` | `$usesMeta` | Field storage |
|---|---|---|
| `false` | `true` | Base fillable fields use the shared `posts` columns. Other input fields use `meta`. This is the default. |
| `false` | `false` | Base fillable fields use `posts` columns. Other input fields have no meta destination. |
| `true` | `true` | The resource's `$table` stores its base fillable fields. Other input fields use `meta`. |
| `true` | `false` | Every input field is treated as a column on `$table`. Aura does not write field values to `meta`. |

To check where a particular input field will be stored, pass its slug to `isMetaField($slug)` or `isTableField($slug)`. The package tests these combinations in `tests/Feature/Resource/StorageMatrixTest.php`.

When a custom table also uses meta storage, only the fields in the resource's original `$fillable` list are stored as table columns. Aura saves that list as `baseFillable` before adding input field slugs to Eloquent's runtime fillable list. Those later additions allow mass assignment, but do not make a field a table column or create a column in the database.

When meta storage is disabled for a custom table, every input field you save needs a matching database column. Generated custom resources use this mode and do not declare a fillable list.

## Define a custom-table resource

This resource stores its name, description, and status in the `products` table.

~~~php
<?php

namespace App\Aura\Resources;

use Aura\Base\Resource;

class Product extends Resource
{
    public static string $type = 'Product';

    public static ?string $slug = 'product';

    public static $customTable = true;

    public static bool $usesMeta = false;

    protected $table = 'products';

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Name',
                'slug' => 'name',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => 'required|max:255',
            ],
            [
                'name' => 'Description',
                'slug' => 'description',
                'type' => 'Aura\\Base\\Fields\\Textarea',
            ],
            [
                'name' => 'Status',
                'slug' => 'status',
                'type' => 'Aura\\Base\\Fields\\Select',
                'default' => 'draft',
                'validation' => 'required|in:draft,active',
                'options' => [
                    ['key' => 'draft', 'value' => 'Draft'],
                    ['key' => 'active', 'value' => 'Active'],
                ],
            ],
        ];
    }
}
~~~

Create a column for each ordinary input field. With `$usesMeta = false`, Aura writes values directly through Eloquent, bypassing field save hooks. Add casts or mutators for values such as booleans, arrays, and decimals. For JSON, use a JSON or text column with an `array` cast.

To keep optional fields in the shared meta table, leave `$usesMeta` set to `true`. Declare the fields that belong in your custom table in `$fillable`:

~~~php
class Product extends Resource
{
    public static string $type = 'Product';

    public static ?string $slug = 'product';

    public static $customTable = true;

    public static bool $usesMeta = true;

    protected $table = 'products';

    protected $fillable = [
        'name',
        'status',
        'user_id',
        'team_id',
    ];

    public static function getFields(): array
    {
        return [
            [
                'name' => 'Name',
                'slug' => 'name',
                'type' => 'Aura\\Base\\Fields\\Text',
            ],
            [
                'name' => 'Status',
                'slug' => 'status',
                'type' => 'Aura\\Base\\Fields\\Text',
            ],
            [
                'name' => 'SEO description',
                'slug' => 'seo_description',
                'type' => 'Aura\\Base\\Fields\\Textarea',
            ],
        ];
    }
}
~~~

In this example, the name and status are table columns. Aura stores the SEO description in the meta table.

## Generate a resource stub

Generate a resource for a custom table with the `--custom` option:

~~~bash
php artisan aura:resource Product --custom
~~~

The generated resource enables custom table storage and disables meta storage:

~~~php
public static $customTable = true;
public static bool $usesMeta = false;
protected $table = 'products';
~~~

The resource starts with no field definitions. The command does not create a migration or database table. Add your fields, review the table name, and generate a migration.

## Generate the table migration

Generate a migration from your resource's field definitions:

~~~bash
php artisan aura:create-resource-migration "App\Aura\Resources\Product"
~~~

The command reads the table name from the loaded resource through `getTable()`. You can supply a different name with `--table=`:

~~~bash
php artisan aura:create-resource-migration "App\Aura\Resources\Product" --table=inventory_items
~~~

The command creates a `create_{table}_table` migration using the resource's `inputFields()` list. An existing create migration stays intact. The generator skips grouping fields such as panels and tabs. Headings still count as input fields and produce columns. Check computed and presentation-only fields when reviewing the generated schema. It includes the following columns.

- A primary key named `id`.
- One column for each input field.
- A user reference named `user_id`.
- A team reference named `team_id` when `config('aura.teams')` is enabled.
- Nullable timestamps named `created_at` and `updated_at`.

Each field class defines the generated column type and whether it accepts null through `tableColumnType` and `tableNullable`:

| Field | Generated column | Nullable |
|---|---|---|
| `ID` | `bigIncrements` | no |
| `Number` | `integer` | yes |
| `Text`, `Select`, `Slug`, and fields without an override | `string` | yes |
| `Textarea`, `Wysiwyg` | `text` | yes |
| `Date` | `date` | yes |
| `Datetime` | `timestamp` | yes |
| `BelongsTo` | `bigInteger` | yes |

The field class name is `Aura\Base\Fields\Datetime`. The package does not define a `DateTime` field class.

For the first example, the generated schema is equivalent to:

~~~php
Schema::create('products', function (Blueprint $table) {
    $table->bigIncrements('id');
    $table->string('name')->nullable();
    $table->text('description')->nullable();
    $table->string('status')->nullable();
    $table->bigInteger('user_id')->nullable();
    $table->bigInteger('team_id')->nullable();
    $table->timestamp('created_at')->nullable();
    $table->timestamp('updated_at')->nullable();
});
~~~

The team column appears only with teams enabled. The generator creates the primary key. Add secondary indexes, defaults, foreign key constraints, cascade rules, or soft deletes as required. It writes the timestamp columns separately instead of using `$table->timestamps()`. Review the migration and add anything your schema needs before running it:

~~~bash
php artisan migrate
~~~

Generating the migration does not apply it to the database. For an existing table, write a new versioned migration instead of rewriting one that has already run.

## Convert an existing posts resource

Use this command for a resource defined in your application that still uses the shared `posts` table. For a new resource, start with `aura:resource Product --custom` instead.

Back up your data, commit the resource class, and test on a copy. The conversion edits PHP source and creates a Laravel migration. Review both before changing a shared database.

~~~bash
php artisan aura:migrate-from-posts-to-custom-table 'App\Aura\Resources\Product'
~~~

The command requires an application class under `app/` that inherits the default `$table`, `$customTable`, and `$usesMeta` declarations. The target must be a new table on the default connection. Resources with relationship fields, pivot links, or unmapped or duplicate meta entries need an application-specific migration.

It derives the table name from the class and creates a migration. Unlike a fresh `--custom` table, the conversion schema retains shared post columns such as `title`, `content`, `status`, and `slug`. The command offers to run only this migration. If you accept, it then offers to copy the records. Both prompts default to no.

On success, the command sets `$customTable = true`, `$usesMeta = false`, and the new `$table` name in the resource file. This happens even if you defer the migration. Finish creating the table before using the updated resource.

Review every input field's destination column and type, especially JSON, dates, nullable fields, and IDs referenced by other records. Add any shared columns your application needs beyond the generated fields. After reviewing the migration, run `php artisan migrate` and transfer the data separately if you skipped the interactive copy.

## Transfer existing data

If the resource already uses a column-only custom table and the migration has run, use the standalone transfer.

~~~bash
php artisan aura:transfer-from-posts-to-custom-table 'App\Aura\Resources\Product'
~~~

The destination must be empty and include columns for the resource's input fields, primary key, owner, timestamps, and other non-null post values except the `type` discriminator. Both tables must match the configured teams mode. With teams enabled both need `team_id`. The command refuses to append a second copy to a nonempty destination.

Aura copies matching posts and their meta values in a database transaction. It preserves record IDs, ownership, team assignment, and timestamps. The copy does not invoke Eloquent save hooks. Original posts and meta rows remain in place. The transaction covers the data copy only. The generated migration and source changes are separate steps.

Check counts, field values, and the next insert before switching application traffic. If the data needs transformations or a custom key mapping, use an application-specific migration. Changing `$customTable` alone does not copy any records.

## Built-in resources

Aura's built-in resources show both storage modes:

| Resource | Table | `$customTable` | `$usesMeta` |
|---|---|---:|---:|
| `User` | `users` | `true` | `true` |
| `Team` | `teams` | `true` | `true` |
| `Role` | `roles` | `true` | `false` |
| `Permission` | `permissions` | `true` | `false` |
| `Option` | `options` | `true` | inherited `true` |

## Limitations

- Aura does not infer a database schema from a changed field definition at runtime.
- When meta storage is disabled, every input field you save needs a matching database column.
- When a custom table also uses meta storage, only fields in the original fillable list use table columns. Other input fields go to the meta table.
- Generated migrations contain basic nullable columns. Add the constraints, indexes, defaults, casts, and data transformations your application needs.
- Review the destination schema and test your data transfer plan before running the conversion commands. They leave the original posts and meta rows in place.

## Related

- [Meta fields](/docs/meta-fields) explains the shared key/value table.
- [Resources](/docs/resources) covers resource and field definitions.
- [Fields](/docs/fields) lists field classes and their behaviour.
