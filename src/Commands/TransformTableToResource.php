<?php

namespace Aura\Base\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TransformTableToResource extends Command
{
    protected $description = 'Create a resource based on a specific database table';

    protected $signature = 'aura:transform-table-to-resource {table : The name of the existing database table, e.g. articles}';

    public function handle(): int
    {
        $table = $this->argument('table');
        $name = Str::studly(Str::singular($table));

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/D', $table) || ! GeneratedClassName::isValid($name) || $name === 'Resource') {
            $this->error('Choose a table that maps to a valid resource class name.');

            return self::FAILURE;
        }

        $columns = Schema::getColumns($table);

        if (! $columns) {
            $this->error("Table '{$table}' does not exist.");

            return self::FAILURE;
        }

        $paths = config('aura-settings.paths.resources');
        $file = $paths['path']."/{$name}.php";

        if (File::exists($file)) {
            $this->error("Resource file '{$name}.php' already exists.");

            return self::FAILURE;
        }

        $required = ['id', 'user_id', 'created_at', 'updated_at', ...(config('aura.teams') ? ['team_id'] : [])];

        if ($missing = array_diff($required, array_column($columns, 'name'))) {
            $this->warn("Before using {$name}, review missing columns: ".implode(', ', $missing).'.');
        }

        $fields = [];

        foreach ($columns as $column) {
            $slug = $column['name'];

            if (in_array($slug, [...$required, 'team_id', 'deleted_at'], true)) {
                continue;
            }

            $type = match ($column['type_name']) {
                'text', 'longtext' => 'Aura\\Base\\Fields\\Textarea',
                'integer', 'float', 'double' => 'Aura\\Base\\Fields\\Number',
                'date' => 'Aura\\Base\\Fields\\Date',
                default => 'Aura\\Base\\Fields\\Text',
            };

            $fields[] = "            [\n".
                "                'name' => ".var_export(Str::headline($slug), true).",\n".
                "                'slug' => ".var_export($slug, true).",\n".
                "                'type' => ".var_export($type, true).",\n".
                '            ],';
        }

        $stub = File::get(__DIR__.'/Stubs/make-custom-resource.stub');
        $content = strtr($stub, [
            '{{ namespace }}' => trim($paths['namespace'], '\\'),
            '{{ class }}' => $name,
            '{{ slug }}' => Str::kebab($name),
            '{{ singular }}' => Str::headline($name),
            '{{ plural }}' => Str::plural(Str::headline($name)),
            '{{ table }}' => $table,
        ]);

        File::ensureDirectoryExists(dirname($file));
        File::put($file, str_replace('{{ fields }}', implode("\n", $fields), $content));
        $this->info("Resource {$name} generated successfully.");

        return self::SUCCESS;
    }
}
