<?php

namespace Aura\Base\Commands;

use Illuminate\Support\Str;

class MakeResource extends MakeAuraClass
{
    protected $description = 'Create a new Aura Resource';

    protected $signature = 'aura:resource {name : The name of the resource class, e.g. Article} {--custom : Store the resource in its own database table instead of the shared posts table}';

    protected $type = 'Resource';

    protected function discoveryPath(): array
    {
        return config('aura-settings.paths.resources');
    }

    protected function getStub(): string
    {
        return $this->option('custom')
            ? __DIR__.'/Stubs/make-custom-resource.stub'
            : __DIR__.'/Stubs/make-resource.stub';
    }

    protected function replaceClass($stub, $name): string
    {
        $class = class_basename($name);
        $headline = Str::headline($class);

        return strtr(parent::replaceClass($stub, $name), [
            '{{ singular }}' => $headline,
            '{{ plural }}' => Str::plural($headline),
            '{{ slug }}' => Str::kebab($class),
            '{{ table }}' => Str::plural(Str::snake($class)),
            '{{ fields }}' => '            // Define one field for each custom table column.',
        ]);
    }
}
