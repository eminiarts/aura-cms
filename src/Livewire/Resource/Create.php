<?php

namespace Aura\Base\Livewire\Resource;

use Aura\Base\Facades\Aura;
use Aura\Base\Fields\BelongsTo;
use Aura\Base\Models\Post;
use Aura\Base\Traits\InteractsWithFields;
use Aura\Base\Traits\MediaFields;
use Aura\Base\Traits\RepeaterFields;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use AuthorizesRequests;
    use InteractsWithFields;
    use MediaFields;
    use RepeaterFields;
    use WithFileUploads;

    public $form;

    public $inModal = false;

    public $mode = 'edit';

    public $model;

    public $params;

    public $showSaveButton = true;

    public $slug;

    public $tax;

    public function mount($slug = null)
    {
        $this->slug = $slug;

        if (! $this->slug) {
            $routeName = request()->route()->getName();
            $this->slug = explode('.', $routeName)[1] ?? null;
        }

        $this->model = Aura::findResourceBySlug($this->slug);

        // Authorize - only if we have a model
        if ($this->model) {
            $this->authorize('create', $this->model);
        } else {
            // If no model found, we can't proceed
            return;
        }

        // Initialize form structure based on resource type
        if ($this->model->usesCustomTable()) {
            // For custom table resources, only fields are needed
            $this->form = [
                'fields' => [],
            ];
        } else {
            // For posts table resources, initialize with full post structure
            $this->form = [
                'title' => null,
                'content' => null,
                'status' => null,
                'slug' => null,
                'user_id' => auth()->id(),
                'parent_id' => null,
                'order' => null,
                'team_id' => config('aura.teams') ? data_get(auth()->user(), 'current_team_id') : null,
                'type' => $this->model::$type ?? null,
                'fields' => [],
            ];
        }

        // Initialize the post fields with defaults
        $this->initializeFieldsWithDefaults();

        $prefill = (is_array($this->params) ? $this->params : []) + request()->query();
        foreach (array_intersect_key($prefill, $this->form['fields']) as $key => $value) {
            // Older related-list URLs used a one-element array even for a single BelongsTo.
            if (is_array($value) && array_is_list($value) && count($value) === 1
                && $this->model->fieldClassBySlug($key) instanceof BelongsTo) {
                $value = $value[0];
            }

            $this->form['fields'][$key] = is_array($value)
                ? array_map(fn ($item) => is_numeric($item) ? (int) $item : $item, $value)
                : (is_numeric($value) ? (int) $value : $value);
        }
    }

    public function render()
    {

        return view($this->model->createView())->layout('aura::components.layout.app');
    }

    public function rules()
    {
        $rules = collect($this->model->validationRules())->mapWithKeys(function ($rule, $key) {
            return ["form.fields.$key" => $rule];
        })->toArray();

        // Modify rules if the model implements it
        if (method_exists($this->model, 'modifyValidationRules')) {
            $rules = $this->model->modifyValidationRules($rules, $this->form, $this);
        }

        return $rules;
    }

    public function save()
    {
        $this->validate();

        // `form` is client-mutable, so the payload is rebuilt from the
        // resource's declared input fields instead of trusting whatever the
        // browser sent back.
        $attributes = $this->sanitizedFormFields();

        $userClass = config('aura.resources.user');
        if (config('aura.teams') && $this->model instanceof $userClass) {
            $attributes['current_team_id'] = data_get(auth()->user(), 'current_team_id');
        }

        if ($this->model->usesCustomTable()) {

            $model = $this->model->create($attributes);

        } else {

            // Never trust client-supplied ownership/tenancy columns. team_id,
            // user_id and type are assigned server-side (see InitialPostFields).
            $model = $this->model->create(['fields' => $attributes]);

        }

        $this->notify('Successfully created.');

        if ($this->inModal) {
            $this->dispatch('closeModal');
            $this->dispatch('refreshTable');

            if (optional($this->params)['for']) {
                $this->dispatch('resourceCreated', ['for' => $this->params['for'], 'resource' => $model, 'title' => $model->title()]);
            }
        } else {
            return redirect()->route('aura.'.$this->slug.'.edit', $model->id);
        }
    }

    public function setModel($model)
    {
        $this->model = $model;
    }

    protected function initializeFieldsWithDefaults()
    {
        $fields = $this->model->getFields(); // Assume this returns the fields configurations

        foreach ($fields as $field) {
            $slug = $field['slug'] ?? null;

            // A computed list value (a count or sum) has nothing to enter or save.
            if (! $slug || ! empty($field['computed'])) {
                continue;
            }

            // First, ensure all fields are initialized (even if to null)
            // This allows params/query parameters to be applied to any field
            if (! isset($this->form['fields'][$slug])) {
                $this->form['fields'][$slug] = null;
            }

            if ($field['type'] == "Aura\Base\Fields\Boolean" && ! isset($field['default'])) {
                $this->form['fields'][$slug] = false;

                continue;
            }

            // Initialize Tags field with empty array if no default is set
            if ($field['type'] == "Aura\Base\Fields\Tags" && ! isset($field['default'])) {
                $this->form['fields'][$slug] = [];

                continue;
            }

            if (isset($field['default'])) {

                if ($field['type'] == "Aura\Base\Fields\Checkbox" && isset($field['options']) && is_array($field['options']) && ! is_array($field['default'])) {
                    $field['default'] = [$field['default']];
                }

                $this->form['fields'][$slug] = $field['default'];
            }
        }
    }

    /**
     * The persistable payload for a save.
     *
     * `form` round-trips through the browser, so anything in it is attacker
     * controlled. Only slugs the resource declares as input fields (plus the
     * custom `set{Slug}Field` payloads a resource explicitly opts into) are
     * kept, and ownership/tenancy columns are dropped unconditionally — they
     * are assigned server-side (see InitialPostFields).
     */
    protected function sanitizedFormFields(): array
    {
        $fields = collect($this->form['fields'] ?? []);

        $allowed = collect($this->model->inputFieldsSlugs())
            ->merge($fields->keys()->filter(
                fn ($key) => method_exists($this->model, 'set'.Str::studly((string) $key).'Field')
            ));

        $attributes = $fields
            ->only($allowed->all())
            ->except(['id', 'type', 'team_id', 'user_id', 'current_team_id', ...$this->model->computedFieldSlugs()])
            ->all();

        return $this->dehydrateCustomTableFormFields($attributes);
    }
}
