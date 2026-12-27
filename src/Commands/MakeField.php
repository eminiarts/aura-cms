<?php

namespace Aura\Base\Commands;

use Illuminate\Support\Str;

class MakeField extends MakeAuraClass
{
    protected $description = 'Create a new Aura Field';

    protected $signature = 'aura:field {name : The name of the field class, e.g. ColorPicker}';

    protected $type = 'Field';

    public function handle(): null
    {
        parent::handle();

        $directory = resource_path('views/components/fields');
        $this->files->ensureDirectoryExists($directory);
        $slug = Str::slug(class_basename($this->getNameInput()));

        foreach (['edit' => '', 'view' => '-view'] as $view => $suffix) {
            $path = "{$directory}/{$slug}{$suffix}.blade.php";

            if (! $this->files->exists($path)) {
                $this->files->copy(__DIR__."/Stubs/make-field-{$view}.stub", $path);
            }
        }

        return null;
    }

    protected function discoveryPath(): array
    {
        return config('aura-settings.paths.fields');
    }

    protected function getStub(): string
    {
        return __DIR__.'/Stubs/make-field.stub';
    }

    protected function replaceClass($stub, $name): string
    {
        return str_replace('{{ slug }}', Str::slug(class_basename($name)), parent::replaceClass($stub, $name));
    }
}
