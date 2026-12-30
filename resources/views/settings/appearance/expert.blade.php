{{-- Exact pixel values and sidebar colors. They follow the presets above until they are changed here. --}}
@php
    $pixels = [
        __('Geometry') => [
            'expert-panel-radius' => __('Panel radius'),
            'expert-control-radius' => __('Control radius'),
            'expert-border-width' => __('Border width'),
            'expert-control-height' => __('Control height'),
            'expert-panel-padding' => __('Panel padding'),
            'expert-panel-small-padding' => __('Small padding'),
            'expert-layout-gap' => __('Layout gap'),
            'expert-section-gap' => __('Section gap'),
        ],
        __('Sidebar') => [
            'expert-sidebar-item-height' => __('Item height'),
            'expert-sidebar-item-padding-x' => __('Item padding'),
            'expert-sidebar-group-gap' => __('Group gap'),
            'expert-sidebar-heading-gap' => __('Heading gap'),
            'expert-sidebar-icon-size' => __('Icon size'),
        ],
    ];
    $colors = [
        'background' => __('Background'),
        'hover' => __('Item hover'),
        'dropdown' => __('Dropdown'),
        'text' => __('Text'),
        'icon' => __('Icon'),
        'icon-hover' => __('Icon hover'),
    ];
@endphp

<div class="flex gap-3 justify-between items-center">
    <div id="appearance-expert">
        <p class="aura-control-label">{{ __('Expert mode') }}</p>
        <p class="aura-meta">{{ __('Exact px values and sidebar colors') }}</p>
    </div>
    <button type="button" role="switch" class="aura-switch aura-toggle" aria-labelledby="appearance-expert" @disabled(! $canUpdate)
        x-bind:aria-checked="expert ? 'true' : 'false'"
        x-on:click="draft['appearance-expert-mode'] = ! expert"><span aria-hidden="true"></span></button>
</div>

<div x-show="expert" x-cloak class="flex flex-col gap-4 pt-4 mt-4 border-t border-aura-hairline">
    @foreach ($pixels as $group => $fields)
        <div>
            <div class="flex justify-between items-center mb-2">
                <span class="aura-meta">{{ $group }} (px)</span>
                @if ($loop->first)
                    <button type="button" class="text-xs font-medium text-primary-600 hover:underline dark:text-primary-400" x-on:click="restoreExpertDefaults()">{{ __('Restore defaults') }}</button>
                @endif
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                @foreach ($fields as $slug => $name)
                    <label>
                        <span class="block mb-1 text-xs text-gray-700 dark:text-gray-300">{{ $name }}</span>
                        <input type="number" min="0" max="96" class="px-2 w-full text-xs aura-field aura-control-xs" x-model.number="draft['{{ $slug }}']">
                    </label>
                @endforeach
            </div>
        </div>
    @endforeach

    @foreach (['light' => __('Primary sidebar, light mode'), 'dark' => __('Primary sidebar, dark mode')] as $mode => $group)
        <div>
            <span class="block mb-2 aura-meta">{{ $group }}</span>
            <div class="flex flex-col gap-2">
                @foreach ($colors as $color => $name)
                    <label class="flex gap-2 items-center">
                        <span class="w-20 text-xs text-gray-700 truncate shrink-0 dark:text-gray-300">{{ $name }}</span>
                        <input type="color" class="aura-color-input" x-model="draft['expert-{{ $mode }}-sidebar-{{ $color }}']">
                        <input type="text" maxlength="7" class="flex-1 px-2 min-w-0 font-mono text-xs aura-field aura-control-xs" x-model.lazy="draft['expert-{{ $mode }}-sidebar-{{ $color }}']">
                    </label>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
