@php
    $catalog = \Aura\Base\ThemeTokens::catalog();
    $presets = \Aura\Base\ThemePresets::all();
@endphp

{{-- Controls on the left, preview on the right. The draft and the preview live in resources/js/appearance.js,
     the server validates and saves. --}}
<div
    x-data="auraAppearance({
        saved: @js($savedAppearance),
        catalog: @js($catalog),
        presets: @js($presets),
        palettes: { custom: @js(__('Custom')) },
        savedMessage: @js(__('Appearance saved')),
    })"
    x-on:appearance-saved.window="reload()"
    data-appearance
>
    @section('title', __('Appearance'))

    <div class="flex flex-wrap gap-x-4 gap-y-3 justify-between items-start mb-6">
        <div>
            <h1 class="aura-page-title">{{ __('Appearance') }}</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ __('Colors, type, shape and sidebar, with a live preview.') }}</p>
        </div>

        @if ($canUpdate)
            <div class="flex gap-2 items-center max-sm:w-full">
                <span x-show="changed" x-cloak class="aura-tag max-sm:mr-auto">{{ __('Unsaved changes') }}</span>
                <x-aura::button.border x-show="changed" x-cloak x-on:click="discard()">{{ __('Discard') }}</x-aura::button.border>
                <x-aura::button x-on:click="save()" x-bind:disabled="saving">{{ __('Save appearance') }}</x-aura::button>

                <x-aura::dialog>
                    <x-aura::dialog.open>
                        <x-aura::button.border size="icon" :title="__('Reset to defaults')">
                            <span class="sr-only">{{ __('Reset to defaults') }}</span>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8" /><path d="M3 3v5h5" /></svg>
                        </x-aura::button.border>
                    </x-aura::dialog.open>
                    <x-aura::dialog.panel>
                        <x-aura::dialog.title>{{ __('Reset the appearance?') }}</x-aura::dialog.title>
                        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('Colors, type, shape, sidebar and expert values go back to the defaults of this app. The logos stay.') }}</p>
                        <x-slot:footer>
                            <x-aura::dialog.close>
                                <x-aura::button.border>{{ __('Cancel') }}</x-aura::button.border>
                            </x-aura::dialog.close>
                            <x-aura::button.danger wire:click="resetAppearance">{{ __('Reset') }}</x-aura::button.danger>
                        </x-slot:footer>
                    </x-aura::dialog.panel>
                </x-aura::dialog>
            </div>
        @endif
    </div>

    @if ($errors->any())
        <div class="mb-6 aura-alert aura-alert-danger aura-radius-control" role="alert">
            @foreach ($errors->all() as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif

    <div class="flex flex-col aura-layout-grid xl:flex-row xl:items-start">
        <aside class="aura-control-rail" x-bind:data-open="controlsOpen">
            <button type="button" class="aura-control-rail-toggle" x-on:click="controlsOpen = ! controlsOpen" x-bind:aria-expanded="controlsOpen.toString()">
                <span>
                    <span class="block aura-section-title">{{ __('Theme controls') }}</span>
                    <span class="block mt-0.5 aura-meta"><span x-text="paletteLabel('primary')"></span> · <span x-text="paletteLabel('gray')"></span></span>
                </span>
                <x-aura::icon.caret direction="down" class="size-4" />
            </button>

            <div class="aura-control-rail-body">
                @include('aura::settings.appearance.controls')
            </div>
        </aside>

        <div class="flex-1 min-w-0">
            <div role="tablist" aria-label="{{ __('Preview') }}" class="flex gap-6 mb-4 aura-tabs">
                @foreach (['overview' => __('Overview'), 'fields' => __('Fields'), 'presets' => __('Presets')] as $id => $label)
                    <button type="button" role="tab" id="appearance-tab-{{ $id }}" aria-controls="appearance-panel-{{ $id }}"
                        class="inline-flex gap-2 items-center pb-2.5 text-sm font-medium whitespace-nowrap border-b-2 aura-tab focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        x-bind:aria-selected="tab === '{{ $id }}' ? 'true' : 'false'"
                        x-bind:class="tab === '{{ $id }}' && 'aura-tab-active'"
                        x-on:click="showTab('{{ $id }}')">
                        {{ $label }}
                        @if ($id === 'presets')
                            <span class="aura-tag">{{ count($presets) }}</span>
                        @endif
                    </button>
                @endforeach
            </div>

            <div role="tabpanel" id="appearance-panel-overview" aria-labelledby="appearance-tab-overview" x-show="tab === 'overview'">
                @include('aura::settings.appearance.overview')
            </div>
            <div role="tabpanel" id="appearance-panel-fields" aria-labelledby="appearance-tab-fields" x-show="tab === 'fields'" x-cloak>
                {{-- A component of its own: these fields bind to sample data, never to the settings form. --}}
                <livewire:aura::appearance-fields />
            </div>
            <div role="tabpanel" id="appearance-panel-presets" aria-labelledby="appearance-tab-presets" x-show="tab === 'presets'" x-cloak>
                @include('aura::settings.appearance.presets')
            </div>
        </div>
    </div>
</div>
