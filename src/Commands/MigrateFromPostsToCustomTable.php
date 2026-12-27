<?php

namespace Aura\Base\Commands;

use Aura\Base\Facades\Aura;
use Aura\Base\Resource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;
use RuntimeException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\select;

class MigrateFromPostsToCustomTable extends Command
{
    protected $description = 'Switch a posts resource to its own table, generate its migration and optionally copy records';

    protected $signature = 'aura:migrate-from-posts-to-custom-table {resource? : The fully qualified resource class, e.g. "App\\Aura\\Resources\\Article"}';

    public function handle(): int
    {
        $class = $this->argument('resource');

        if (! $class && $this->input->isInteractive()) {
            $resources = collect(Aura::getAppResources())
                ->reject(fn (string $class): bool => $class::usesCustomTable())
                ->values()->all();

            if ($resources) {
                $class = select('Which resource do you want to migrate?', $resources);
            }
        }

        if (! $class || ! is_subclass_of($class, Resource::class) || $class::usesCustomTable()) {
            $this->error('Choose an application resource stored in posts.');

            return self::FAILURE;
        }

        $reflection = new ReflectionClass($class);
        $file = $reflection->getFileName();
        $root = realpath(app_path());

        if (! $file || ! $root || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR)) {
            $this->error('Only resource classes inside the application directory can be edited.');

            return self::FAILURE;
        }

        $name = $reflection->getShortName();
        $table = Str::snake(Str::pluralStudly($name));
        $resource = app($class);

        if ($resource->getTable() !== 'posts' || Schema::hasTable($table)) {
            $this->error("Conversion requires the posts table as source and a new target table, {$table}.");

            return self::FAILURE;
        }

        $contents = File::get($file);
        $updated = $this->withCustomTable($reflection, $contents, $table);

        if ($updated === null) {
            $this->error('This resource has custom storage declarations or a nonstandard class definition. Update it manually.');

            return self::FAILURE;
        }

        $transfer = new ResourceTableTransfer($resource, $table);

        try {
            $transfer->checkSource();

            if ($this->call('aura:create-resource-migration', ['resource' => $class, '--table' => $table]) !== self::SUCCESS) {
                return self::FAILURE;
            }

            $migration = File::glob(database_path("migrations/*_create_{$table}_table.php"))[0];
            $this->info("Generated {$migration}.");

            if (confirm('Do you want to run the migration now?', false)) {
                if ($this->call('migrate', ['--path' => [$migration], '--realpath' => true]) !== self::SUCCESS) {
                    return self::FAILURE;
                }

                if (confirm('Do you want to transfer data from posts and meta tables?', false)) {
                    $count = $transfer->copy();
                    $this->info("Copied {$count} records to {$table}. Original posts and meta were kept.");
                }
            }
        } catch (RuntimeException $exception) {
            $this->error('Conversion stopped. '.$exception->getMessage());

            return self::FAILURE;
        }

        if (File::get($file) !== $contents) {
            $this->error("{$file} changed while the command was running. Update the storage declarations manually.");

            return self::FAILURE;
        }

        File::replace($file, $updated);
        $this->info("Updated {$file} to use {$table}.");

        return self::SUCCESS;
    }

    private function withCustomTable(ReflectionClass $reflection, string $contents, string $table): ?string
    {
        foreach (['table', 'customTable', 'usesMeta'] as $property) {
            if ($reflection->getProperty($property)->getDeclaringClass()->getName() !== Resource::class) {
                return null;
            }
        }

        // Anchor the edit at the actual declaration, not a comment or another class in the file.
        $lines = explode("\n", $contents);
        $offset = strlen(implode("\n", array_slice($lines, 0, $reflection->getStartLine() - 1))) + 1;
        $pattern = '/\G\s*(?:final\s+)?class\s+'.$reflection->getShortName().'\s+extends\s+\S+\s*\{/';

        if (! preg_match($pattern, $contents, $match, 0, $offset)) {
            return null;
        }

        $declarations = "\n    public static \$customTable = true;\n\n    public static bool \$usesMeta = false;\n\n    protected \$table = '{$table}';\n";

        return substr_replace($contents, $declarations, $offset + strlen($match[0]), 0);
    }
}
