<?php

namespace Aura\Base\Commands;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;

abstract class MakeAuraClass extends GeneratorCommand
{
    public function handle(): null
    {
        $name = $this->getNameInput();
        $class = class_basename($name);

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/D', $name)
            || ! GeneratedClassName::isValid($class)
            || strcasecmp($class, $this->type) === 0) {
            $this->fail("Choose a valid {$this->type} class name.");
        }

        // GeneratorCommand returns false on failure. Artisan treats false as exit code 0.
        if (parent::handle() === false) {
            $this->fail("Could not generate {$class}.");
        }

        return null;
    }

    abstract protected function discoveryPath(): array;

    protected function getNameInput(): string
    {
        $name = ltrim(str_replace('/', '\\', parent::getNameInput()), '\\');
        $class = class_basename($name);

        return Str::replaceLast($class, ucfirst($class), $name);
    }

    protected function getPath($name): string
    {
        $paths = $this->discoveryPath();
        $relative = Str::after($name, trim($paths['namespace'], '\\').'\\');

        return rtrim($paths['path'], '/\\').'/'.str_replace('\\', '/', $relative).'.php';
    }

    protected function qualifyClass($name): string
    {
        return Str::start($name, trim($this->discoveryPath()['namespace'], '\\').'\\');
    }
}
