{{-- Settings are a form: one readable, left-aligned column (max-w-3xl) as on the resource forms, breadcrumb
     and header included, so Save ends at the form's right edge and short controls do not stretch into
     half-empty cards. --}}
<div class="max-w-3xl" data-form-body>
    @section('title', 'Edit Settings')

        <x-aura::breadcrumbs>
            <x-aura::breadcrumbs.li :href="route('aura.dashboard')" title="" icon="dashboard" />
            <x-aura::breadcrumbs.li :href="route('aura.settings')" :title="__('Appearance')" />
            <x-aura::breadcrumbs.li :title="__($this->settingsPage()->title)" />
        </x-aura::breadcrumbs>

    @php
        $settingsDescription = $this->settingsPage()->description;
    @endphp
    <div @class(['flex gap-4 justify-between items-center min-h-9', 'mb-6' => blank($settingsDescription)])>
        <div class="flex gap-1 items-center min-w-0">
            <h1 class="aura-page-title">{{ __($this->settingsPage()->title) }}</h1>
        </div>

        @if($canUpdate)
            <div class="flex gap-2 items-center shrink-0">
                {{-- Phones save from the bar on the bottom edge, as on resource forms. --}}
                <div class="max-sm:hidden">
                    <x-aura::button wire:click="save">
                        <div wire:loading wire:target="save">
                            <x-aura::icon.loading  />
                        </div>
                        {{ __('Save') }}
                    </x-aura::button>
                </div>
            </div>
        @endif
    </div>

    @if(filled($settingsDescription))
        <p class="mt-1 mb-6 text-sm text-gray-500 sm:mb-8 dark:text-gray-400" data-page-description>{{ __($settingsDescription) }}</p>
    @endif

    {{-- Each field view renders its own #resource-field-…-wrapper with its width; a second wrapper here would halve a 50% panel again.
         Panels bring px-2, so with -mx-2 their cards line up with the title. --}}
    <div class="flex flex-wrap items-start -mx-2">
        @foreach($this->fieldsForView as $key => $field)
            {{-- Flex items do not collapse margins, so the gap replaces the card's own mb-8 instead of adding to it. --}}
            @if(optional($field)['type'] === 'Aura\\Base\\Fields\\Panel')
                <style>
                    #resource-field-{{ optional($field)['slug'] }}-wrapper > .aura-card {
                        margin-bottom: var(--aura-layout-gap, 1rem);
                    }
                </style>
            @elseif(optional($field)['type'] === 'Aura\\Base\\Fields\\Group')
                <style>
                    #resource-field-{{ Str::slug(optional($field)['slug']) }}-wrapper {
                        margin-bottom: var(--aura-section-gap, 1rem);
                    }
                </style>
            @endif

            @checkCondition($model, $field, $form)
                @if(optional($field)['type'] === 'Aura\\Base\\Fields\\View')
                    {{-- A View field (a settings page's own block) renders no wrapper, so it gets a full row and the panels' px-2. --}}
                    <div class="w-full px-2" wire:key="resource-field-{{ $key }}">
                        <x-dynamic-component :component="$field['field']->edit()" mode="edit" :field="$field" :form="$form" />
                    </div>
                @else
                    <x-dynamic-component :component="$field['field']->edit()" mode="edit" :field="$field" :form="$form"
                        wire:key="resource-field-{{ $key }}" />
                @endif
            @endcheckCondition
        @endforeach
    </div>

    @if($canUpdate)
        @include('aura::livewire.resource.form-bar', ['cancelUrl' => null])
    @endif

</div>
