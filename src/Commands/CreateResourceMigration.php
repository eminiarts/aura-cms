<?php

namespace Aura\Base\Commands;

use Aura\Base\Resource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CreateResourceMigration extends Command
{
    protected $description = 'Create a migration based on the fields of a resource';

    protected $signature = 'aura:create-resource-migration
        {resource : The fully qualified resource class, e.g. "App\\Aura\\Resources\\Article"}
        {--table= : Table name to migrate, when it differs from the resource\'s currently loaded $table}';

    public function handle(): int
    {
        $resourceClass = $this->argument('resource');

        if (! class_exists($resourceClass)) {
            $this->error("Resource class '{$resourceClass}' not found.");

            return self::FAILURE;
        }

        if (! is_subclass_of($resourceClass, Resource::class)) {
            $this->error("Expected an Aura resource, got '{$resourceClass}'.");

            return self::FAILURE;
        }

        $resource = app($resourceClass);
        $table = $this->option('table') ?: $resource->getTable();

        if ($table === 'posts') {
            $this->error('Aura already owns the shared posts table. Use a custom table or specify --table.');

            return self::FAILURE;
        }

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/D', $table)) {
            $this->error("Invalid table name '{$table}'.");

            return self::FAILURE;
        }

        $name = "create_{$table}_table";

        if (File::glob(database_path("migrations/*_{$name}.php"))) {
            $this->error("Migration '{$name}' already exists. Create a new migration to change its schema.");

            return self::FAILURE;
        }

        $path = database_path('migrations/'.now()->format('Y_m_d_His')."_{$name}.php");
        $stub = File::get(__DIR__.'/Stubs/create-resource-migration.stub');
        $columns = $this->columns($resource, $resource->getTable() === 'posts' && $table !== 'posts');

        File::ensureDirectoryExists(dirname($path));
        File::put($path, strtr($stub, [
            '{{ table }}' => $table,
            '{{ columns }}' => '            '.implode("\n            ", $columns),
        ]));

        $this->info("Migration '{$name}' created successfully.");

        return self::SUCCESS;
    }

    private function columns(Resource $resource, bool $fromPosts): array
    {
        $columns = ['id' => "\$table->bigIncrements('id');"];

        // Existing posts also carry values that were never declared as input fields.
        if ($fromPosts) {
            $columns += [
                'title' => "\$table->text('title')->nullable();",
                'content' => "\$table->longText('content')->nullable();",
                'type' => "\$table->string('type')->nullable();",
                'status' => "\$table->string('status')->nullable();",
                'slug' => "\$table->string('slug')->nullable();",
                'parent_id' => "\$table->unsignedBigInteger('parent_id')->nullable();",
                'order' => "\$table->integer('order')->nullable();",
                'deleted_at' => "\$table->timestamp('deleted_at')->nullable();",
            ];
        }

        foreach ($resource->inputFields() as $field) {
            $slug = $field['slug'];
            $type = $field['field']->tableColumnType;
            $nullable = $field['field']->tableNullable ? '->nullable()' : '';
            $columns[$slug] ??= "\$table->{$type}(".var_export($slug, true)."){$nullable};";
        }

        $columns['user_id'] = "\$table->bigInteger('user_id')->nullable();";

        if (config('aura.teams')) {
            $columns['team_id'] = "\$table->bigInteger('team_id')->nullable();";
        }

        $columns['created_at'] = "\$table->timestamp('created_at')->nullable();";
        $columns['updated_at'] = "\$table->timestamp('updated_at')->nullable();";

        return $columns;
    }
}
