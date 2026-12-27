<?php

namespace Aura\Base\Livewire;

use Aura\Base\Traits\FieldsOnComponent;
use Aura\Base\Traits\InputFields;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Livewire\Component;

class CreateResource extends Component
{
    use FieldsOnComponent;
    use InputFields;

    public $form = [
        'fields' => [
            'name' => '',
        ],
    ];

    public static function availableTo(?Authenticatable $user): bool
    {
        return app()->environment('local')
            && config('aura.features.create_resource')
            && $user !== null
            && method_exists($user, 'isSuperAdmin')
            && $user->isSuperAdmin();
    }

    public function closemodal()
    {
        $this->dispatch('closeModal');
    }

    public static function getFields()
    {
        return [
            [
                'name' => 'Name (Singular, e.g. Post)',
                'slug' => 'name',
                'instructions' => 'The name of the post type, shown in the admin panel.',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => 'required|alpha:ascii',
            ],
        ];
    }

    public static function modalClasses(): string
    {
        return 'max-w-xl';
    }

    public function mount(): void
    {
        abort_unless(self::availableTo(auth()->user()), 403);
    }

    public function render()
    {
        return view('aura::livewire.create-resource');
    }

    public function rules()
    {
        return Arr::dot([
            'form.fields' => $this->validationRules(),
        ]);
    }

    public function save(): void
    {
        abort_unless(self::availableTo(auth()->user()), 403);

        $this->validate();

        $name = $this->form['fields']['name'];
        if (Artisan::call('aura:resource', ['name' => $name]) !== 0) {
            $this->addError('form.fields.name', __('Could not create the resource. Choose a valid, unused class name.'));

            return;
        }

        $this->notify('Successfully created.');

        $this->dispatch('closeModal');

        // The route of the new resource exists from the next request on.
        $this->redirect(route('aura.dashboard').'/'.Str::kebab($name));
    }
}
