<p class="mb-4 text-sm text-gray-500 dark:text-gray-400">{{ __('Click a preset to preview it. Nothing is saved until you save the appearance.') }}</p>

<div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
    @foreach ($presets as $slug => $preset)
        <button type="button" class="aura-preset group" @disabled(! $canUpdate)
            x-bind:aria-pressed="isPreset(presets['{{ $slug }}']) ? 'true' : 'false'"
            x-on:click="applyPreset(presets['{{ $slug }}'])">
            <span class="block overflow-hidden relative w-full border-b aspect-[16/10] border-aura-hairline bg-gray-100 dark:bg-gray-950">
                <img src="{{ asset('vendor/aura/public/img/presets/'.$slug.'.webp') }}" alt="" loading="lazy" class="object-cover object-top w-full h-full">
                <span class="aura-preset-active">{{ __('Active') }}</span>
            </span>
            <span class="flex w-full h-1" aria-hidden="true">
                <span class="w-2/3" style="background-color: {{ $catalog['palettes']['primary'][$preset['settings']['color-palette']]['shades'][600] }}"></span>
                <span class="w-1/3" style="background-color: {{ $catalog['palettes']['gray'][$preset['settings']['gray-color-palette']]['shades'][600] }}"></span>
            </span>
            <span class="flex flex-col flex-1 gap-2.5 justify-between p-3.5 text-left">
                <span>
                    <span class="block text-sm font-semibold text-gray-900 dark:text-white">{{ $preset['name'] }}</span>
                    <span class="block mt-1 text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $preset['description'] }}</span>
                </span>
                <span class="flex flex-wrap gap-1.5">
                    @foreach ($preset['tags'] as $tag)
                        <span class="aura-tag">{{ $tag }}</span>
                    @endforeach
                </span>
            </span>
        </button>
    @endforeach
</div>
