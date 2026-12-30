<?php

namespace Aura\Base\Livewire;

use Aura\Base\Resources\Option;
use Aura\Base\Settings\SettingsPage;
use Aura\Base\Settings\SettingsPageAuthorizer;
use Aura\Base\Settings\SettingsRegistry;
use Aura\Base\Settings\SettingsStore;
use Aura\Base\ThemePalettes;
use Aura\Base\ThemeTokens;
use Aura\Base\Traits\InputFields;
use Aura\Base\Traits\MediaFields;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Settings extends Component
{
    use InputFields;
    use MediaFields;

    /** @var list<string> */
    private const APPEARANCE_PRESET_FIELDS = [
        'color-palette',
        'gray-color-palette',
        'sidebar-size',
        'sidebar-type',
        'darkmode-type',
        'sidebar-darkmode-type',
        'interface-density',
        'corner-radius',
        'border-style',
        'button-color',
        'font-family',
        'appearance-expert-mode',
    ];

    #[Locked]
    public bool $canUpdate = false;

    public $form = [
        'fields' => [],
    ];

    public $model;

    #[Locked]
    public string $page = 'general';

    /** The appearance as it is stored. The page compares its draft with it, also after a rejected save. */
    #[Locked]
    public array $savedAppearance = [];

    /** @return list<string> */
    public static function appearanceFieldSlugs(): array
    {
        $expertSlugs = array_column(self::expertAppearanceFields(), 'slug');
        $paletteSlugs = collect(self::generalFields())
            ->pluck('slug')
            ->filter(fn (string $slug): bool => preg_match('/^(primary|gray)-\d+$/', $slug) === 1)
            ->values()
            ->all();

        return array_values(array_unique([
            ...self::APPEARANCE_PRESET_FIELDS,
            ...$paletteSlugs,
            ...$expertSlugs,
        ]));
    }

    public function boot(): void
    {
        // The field caches are keyed by class, but this component renders a different page per URL.
        static::flushFieldCache();
        app()->offsetUnset(static::class.'-getFieldsBeforeTree');
    }

    public function fieldsCollection()
    {
        return collect($this->settingsPage()->fields)
            ->map(fn (array $field): array => $this->canUpdate
                ? $field
                : [...$field, 'disabled' => true]);
    }

    /**
     * The appearance settings. livewire/appearance.blade.php draws the controls, so a field here only names a
     * setting, its allowed values and its validation.
     */
    public static function generalFields()
    {
        $choice = static fn (string $name, string $slug, array $values): array => [
            'name' => $name,
            'type' => 'Aura\\Base\\Fields\\Radio',
            'slug' => $slug,
            'options' => array_combine($values, $values),
            'validation' => 'required|in:'.implode(',', $values),
        ];

        $fields = [
            ['type' => 'Aura\\Base\\Fields\\Panel', 'name' => 'Brand', 'slug' => 'panel-brand'],
            ['name' => 'Logo', 'type' => 'Aura\\Base\\Fields\\Image', 'slug' => 'logo', 'max' => 1],
            ['name' => 'Logo (dark mode)', 'type' => 'Aura\\Base\\Fields\\Image', 'slug' => 'logo-darkmode', 'max' => 1],

            ['type' => 'Aura\\Base\\Fields\\Panel', 'name' => 'Theme', 'slug' => 'panel-theme'],
            $choice('Color mode', 'darkmode-type', ['light', 'auto', 'dark']),
            $choice('Primary color', 'color-palette', [...ThemeTokens::paletteNames(), 'custom']),
            $choice('Gray palette', 'gray-color-palette', [...array_keys(ThemePalettes::GRAY), 'custom']),
            [...$choice('Font', 'font-family', ['instrument', 'inter', 'system', 'mono']), 'validation' => 'nullable|in:instrument,inter,system,mono'],
            $choice('Density', 'interface-density', ['comfortable', 'compact']),
            $choice('Radius', 'corner-radius', ['rounded', 'subtle', 'square']),
            $choice('Border', 'border-style', ['none', 'thin', 'medium']),
            $choice('Buttons', 'button-color', ['neutral', 'primary']),
            $choice('Sidebar size', 'sidebar-size', ['standard', 'compact', 'dense']),
            $choice('Sidebar (light mode)', 'sidebar-type', ['light', 'dark', 'primary']),
            $choice('Sidebar (dark mode)', 'sidebar-darkmode-type', ['dark', 'primary', 'light']),
        ];

        foreach (['primary' => 'Primary', 'gray' => 'Gray'] as $kind => $label) {
            foreach (ThemePalettes::SHADES as $shade) {
                $fields[] = [
                    'name' => "{$label} {$shade}",
                    'type' => 'Aura\\Base\\Fields\\Color',
                    'slug' => "{$kind}-{$shade}",
                    'validation' => 'nullable|regex:/^#[0-9a-fA-F]{6}$/',
                ];
            }
        }

        return [...$fields, ...self::expertAppearanceFields()];
    }

    public static function getFields()
    {
        return static::generalFields();
    }

    public function getFieldsForViewProperty()
    {
        $fields = collect($this->mappedFields());

        return $this->fieldsForView($fields);
    }

    public function getFieldsProperty()
    {
        return $this->inputFields()->mapWithKeys(function ($field) {
            return [$field['slug'] => $this->form['fields'][$field['slug']] ?? null];
        });
    }

    public function mount(
        SettingsPageAuthorizer $authorizer,
        SettingsRegistry $registry,
        SettingsStore $store,
        string $page = 'general',
    ) {
        abort_unless(config('aura.features.settings') && $registry->has($page), 404);

        $this->page = $page;

        abort_unless($authorizer->canView($this->settingsPage(), auth()->user()), 403);

        // Set before the fields are read: they carry `disabled` from it and are cached for the request.
        $this->canUpdate = $authorizer->canUpdate($this->settingsPage(), auth()->user());
        $this->canUpdate = $this->canUpdate && $this->inputFields()->isNotEmpty();

        // Read-only status pages store nothing. Global Admins may open them without a current team.
        if ($this->inputFields()->isEmpty()) {
            $this->model = new Option;

            return;
        }

        // An existing record keeps the look it was saved with, also for settings that are newer than it.
        $theme = Arr::only(ThemeTokens::resolve($store->values()), self::APPEARANCE_PRESET_FIELDS);

        $this->model = $store->findOrCreate($theme);

        $stored = $store->values($this->model);
        $defaults = $registry->defaults();
        $this->form['fields'] = $this->inputFields()->mapWithKeys(function ($field) use ($defaults, $stored, $theme) {
            $slug = $field['slug'];

            // Unsaved palette shades start from config('aura.theme'): the page previews the form's
            // values, and an empty shade renders as black.
            $configured = preg_match('/^(primary|gray)-\d+$/', $slug) === 1 ? config("aura.theme.{$slug}") : null;

            return [$slug => $stored[$slug] ?? $theme[$slug] ?? $configured ?? $defaults[$slug] ?? ''];
        })->toArray();

        if ($this->page === 'general') {
            // Expert values that were never saved follow the active presets, not the package defaults.
            foreach ($this->expertPresetValues() as $slug => $value) {
                if (! isset($stored[$slug])) {
                    $this->form['fields'][$slug] = $value;
                }
            }
        }

        $this->savedAppearance = Arr::only($this->form['fields'], self::appearanceFieldSlugs());

        $this->model->setAttribute('value', $stored);
    }

    public function render()
    {
        $view = $this->page === 'general' ? 'aura::livewire.appearance' : 'aura::livewire.settings';

        return view($view)->layout('aura::components.layout.app');
    }

    /** Back to the look in the app's config, keeping the logos and the settings of other pages. */
    public function resetAppearance(SettingsPageAuthorizer $authorizer, SettingsStore $store): void
    {
        abort_unless($this->page === 'general' && $authorizer->canUpdate($this->settingsPage(), auth()->user()), 403);

        $store->store($this->model, [
            ...array_fill_keys(self::appearanceFieldSlugs(), null),
            ...Arr::only(ThemeTokens::resolve(), self::APPEARANCE_PRESET_FIELDS),
        ]);

        $this->dispatch('appearance-saved');
    }

    public function rules()
    {
        $rules = Arr::dot([
            'form.fields' => $this->validationRules(),
        ]);

        // General's expert fields are hidden while expert mode is off, so their errors could not be seen or fixed.
        if ($this->page === 'general' && ! filter_var($this->form['fields']['appearance-expert-mode'] ?? false, FILTER_VALIDATE_BOOL)) {
            $rules = array_filter($rules, fn (string $key): bool => ! str_starts_with($key, 'form.fields.expert-'), ARRAY_FILTER_USE_KEY);
        }

        return $rules;
    }

    public function save(
        SettingsPageAuthorizer $authorizer,
        SettingsStore $store,
    ): void {
        abort_unless(
            $authorizer->canUpdate($this->settingsPage(), auth()->user())
                && $this->inputFields()->isNotEmpty(),
            403,
        );

        $this->validate();

        // Only this page's fields: a plugin editor must not write other pages' settings through the shared row.
        $values = Arr::only($this->form['fields'], $this->inputFields()->pluck('slug')->all());

        $this->model = $store->store($this->model, $values);
        $stored = $store->values($this->model);

        $this->model->setAttribute('value', $stored);

        if ($this->page === 'general') {
            // The page reloads with the saved theme and reports the success then (resources/js/appearance.js).
            $this->dispatch('appearance-saved');

            return;
        }

        $this->dispatch('notify', message: __('Successfully updated'), type: 'success');
    }

    public function settingsPage(): SettingsPage
    {
        return app(SettingsRegistry::class)->page($this->page) ?? abort(404);
    }

    /** @return list<array<string, mixed>> */
    private static function expertAppearanceFields(): array
    {
        $fields = [
            ['name' => 'Expert mode', 'type' => 'Aura\\Base\\Fields\\Boolean', 'slug' => 'appearance-expert-mode'],
        ];

        foreach (array_keys(ThemeTokens::designOverrides()) as $slug) {
            $fields[] = [
                'name' => str($slug)->after('expert-')->replace('-', ' ')->ucfirst()->toString(),
                'type' => 'Aura\\Base\\Fields\\Number',
                'slug' => $slug,
                'suffix' => 'px',
                'validation' => 'required|integer|min:0|max:96',
            ];
        }

        foreach (['light', 'dark'] as $mode) {
            foreach (array_keys(ThemePalettes::sidebarShades('aura')) as $name) {
                $fields[] = [
                    'name' => str("{$mode} sidebar {$name}")->replace('-', ' ')->ucfirst()->toString(),
                    'type' => 'Aura\\Base\\Fields\\Color',
                    'slug' => "expert-{$mode}-sidebar-{$name}",
                    'validation' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
                ];
            }
        }

        return $fields;
    }

    /**
     * The expert values that match the chosen presets, so turning expert mode on changes nothing.
     *
     * @return array<string, string|int>
     */
    private function expertPresetValues(): array
    {
        $theme = [...$this->form['fields'], 'appearance-expert-mode' => false];
        $tokens = ThemeTokens::design($theme);
        $palette = ThemeTokens::expertPaletteColors($theme);
        $values = [];

        foreach (ThemeTokens::designOverrides() as $slug => $variable) {
            $values[$slug] = (int) round((float) $tokens[$variable] * (str_ends_with($tokens[$variable], 'rem') ? 16 : 1));
        }

        foreach (['light', 'dark'] as $mode) {
            foreach (array_diff_key($palette, ['primary' => true]) as $name => $hex) {
                $values["expert-{$mode}-sidebar-{$name}"] = $hex;
            }
        }

        return $values;
    }
}
