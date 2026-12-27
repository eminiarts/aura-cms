<?php

namespace Aura\Base\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use stdClass;

use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateAuraPlugin extends Command
{
    protected $description = 'Create a new Aura plugin';

    protected $signature = 'aura:plugin {name? : The vendor and name of the plugin, e.g. acme/blog}';

    public function handle(): int
    {
        $package = $this->argument('name') ?? text(
            label: 'What is the name of your plugin?',
            placeholder: 'E.g. acme/blog (vendor/name)',
        );

        $segment = '[a-z][a-z0-9]*(?:[-_][a-z0-9]+)*';

        if (! preg_match("~^{$segment}/{$segment}$~D", $package)) {
            $this->error('Use a lowercase vendor/name such as acme/blog.');

            return self::FAILURE;
        }

        [$vendor, $name] = explode('/', $package);
        $class = Str::studly($name);
        $namespace = Str::studly($vendor)."\\{$class}\\";
        $directory = base_path("plugins/{$package}");
        $composerFile = base_path('composer.json');
        $composer = json_decode(File::get($composerFile), flags: JSON_THROW_ON_ERROR);
        $composer->autoload ??= new stdClass;
        $composer->autoload->{'psr-4'} ??= new stdClass;
        $autoload = $composer->autoload->{'psr-4'};

        if (! GeneratedClassName::isValid($class)) {
            $this->error("The plugin name would generate an invalid PHP class: {$class}.");

            return self::FAILURE;
        }

        if (File::exists($directory) || isset($autoload->{$namespace})) {
            $this->error("The plugin directory or namespace {$namespace} already exists.");

            return self::FAILURE;
        }

        $template = select(
            label: 'What type of plugin do you want to create?',
            options: [
                'plugin' => 'Complete plugin',
                'plugin-resource' => 'Resource plugin',
                'plugin-field' => 'Field plugin',
            ],
            default: 'plugin',
        );
        $register = $this->confirm("Register {$class}ServiceProvider in bootstrap/providers.php?");

        $table = str_replace('-', '_', $name);
        $replacements = [
            'VendorName' => Str::studly($vendor),
            'Skeleton' => $class,
            'skeleton' => $name,
            ':vendor_slug' => $vendor,
            ':package_name' => $name,
            ':short_name' => Str::after($name, 'laravel-'),
            'create_skeleton_table' => "create_{$table}_table",
            'migration_table_name' => $table,
        ];

        foreach (File::allFiles(dirname(__DIR__, 2).'/stubs/'.$template, true) as $file) {
            $path = $directory.'/'.strtr($file->getRelativePathname(), $replacements);
            File::ensureDirectoryExists(dirname($path));
            File::put($path, strtr($file->getContents(), $replacements));
        }

        $this->info("{$template} created at {$directory}");
        $autoload->{$namespace} = "plugins/{$package}/src";
        File::put($composerFile, json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL);

        $this->line('Running composer dump-autoload...');
        $result = Process::path(base_path())->run(['composer', 'dump-autoload']);

        if ($result->failed()) {
            $this->error('Unable to refresh the Composer autoloader. '.trim($result->errorOutput() ?: $result->output()));

            return self::FAILURE;
        }

        $provider = $namespace.$class.'ServiceProvider';

        if ($register && ! ServiceProvider::addProviderToBootstrapFile($provider)) {
            $this->error("Could not update bootstrap/providers.php. Register {$provider} manually.");

            return self::FAILURE;
        }

        $this->info('Plugin created successfully!');

        return self::SUCCESS;
    }
}
