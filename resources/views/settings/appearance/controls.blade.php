@php
    $choices = [
        'shape' => [
            'interface-density' => [__('Density'), ['comfortable' => __('Comfortable'), 'compact' => __('Compact')]],
            'corner-radius' => [__('Radius'), ['rounded' => __('Rounded'), 'subtle' => __('Subtle'), 'square' => __('Square')]],
            'border-style' => [__('Border'), ['none' => __('None'), 'thin' => __('Thin'), 'medium' => __('Bold')]],
            'button-color' => [__('Buttons'), ['neutral' => __('Neutral'), 'primary' => __('Primary')]],
        ],
        'sidebar' => [
            'sidebar-size' => [__('Sidebar size'), ['standard' => __('Standard'), 'compact' => __('Compact'), 'dense' => __('Dense')]],
            'sidebar-type' => [__('Sidebar (light mode)'), ['light' => __('Light'), 'dark' => __('Dark'), 'primary' => __('Primary')]],
            'sidebar-darkmode-type' => [__('Sidebar (dark mode)'), ['dark' => __('Dark'), 'primary' => __('Primary'), 'light' => __('Light')]],
        ],
    ];
    $primary = ['aura-indigo', 'aura', 'blue', 'sky', 'cyan', 'teal', 'emerald', 'green', 'forest-green', 'lime', 'amber', 'orange', 'red', 'rose', 'pink', 'fuchsia', 'purple', 'violet', 'ocean-breeze', 'slate', 'neutral'];
    $gray = ['neutral', 'slate', 'gray', 'zinc', 'stone', 'obsidian', 'sandstone', 'rose-quartz', 'olive', 'smaragd'];
@endphp

<div class="aura-control-group">
    <div>
        <span class="block mb-1.5 aura-control-label">{{ __('Color mode') }}</span>
        <x-aura::input.segmented :label="__('Color mode')" :options="['light' => __('Light'), 'auto' => __('Auto'), 'dark' => __('Dark')]"
            model="draft['darkmode-type']" change="set('darkmode-type', $value)" :disabled="! $canUpdate" />
    </div>

    @include('aura::settings.appearance.swatches', ['kind' => 'primary', 'label' => __('Primary color'), 'names' => $primary])
    @include('aura::settings.appearance.swatches', ['kind' => 'gray', 'label' => __('Gray palette'), 'names' => $gray])
</div>

<div class="aura-control-group">
    <div>
        <label for="appearance-font" class="block mb-1.5 aura-control-label">{{ __('Font') }}</label>
        <div class="relative">
            <select id="appearance-font" class="block pr-9 pl-3 w-full text-sm appearance-none bg-none aura-field aura-control-base" @disabled(! $canUpdate) x-model="draft['font-family']">
                @if (blank($this->savedAppearance['font-family'] ?? null))
                    <option value="">{{ __('Font from the app config') }}</option>
                @endif
                @foreach ($catalog['fonts'] as $slug => $font)
                    <option value="{{ $slug }}">{{ $font['label'] }}</option>
                @endforeach
            </select>
            <x-aura::input.indicator />
        </div>
    </div>

    @foreach ($choices['shape'] as $setting => [$label, $options])
        <div>
            <span class="block mb-1.5 aura-control-label">{{ $label }}</span>
            <x-aura::input.segmented :label="$label" :options="$options" model="draft['{{ $setting }}']" change="set('{{ $setting }}', $value)" :disabled="! $canUpdate" />
        </div>
    @endforeach
</div>

<div class="aura-control-group">
    @foreach ($choices['sidebar'] as $setting => [$label, $options])
        <div>
            <span class="block mb-1.5 aura-control-label">{{ $label }}</span>
            <x-aura::input.segmented :label="$label" :options="$options" model="draft['{{ $setting }}']" change="set('{{ $setting }}', $value)" :disabled="! $canUpdate" />
        </div>
    @endforeach
</div>

<div class="aura-control-group">
    <div>
        @include('aura::settings.appearance.expert')
    </div>
</div>

{{-- Logos are media fields and stay in Livewire. They are saved together with the rest. --}}
<div class="aura-control-group" data-appearance-brand>
    @foreach ($this->inputFields()->whereIn('slug', ['logo', 'logo-darkmode']) as $field)
        <div wire:key="appearance-{{ $field['slug'] }}">
            <x-dynamic-component :component="$field['field']->edit()" mode="edit" :field="$field" :form="$form" />
        </div>
    @endforeach
</div>
