{{-- Palette picker: $kind is primary or gray, $names the palettes to offer. A saved palette outside the list stays selectable. --}}
@php
    $setting = $kind === 'gray' ? 'gray-color-palette' : 'color-palette';
    $saved = $this->savedAppearance[$setting] ?? null;
    $palettes = $catalog['palettes'][$kind];

    if (isset($palettes[$saved]) && ! in_array($saved, $names, true)) {
        $names[] = $saved;
    }
@endphp

<div>
    <div class="flex gap-2 justify-between items-baseline mb-1.5">
        <span id="appearance-{{ $kind }}" class="aura-control-label">{{ $label }}</span>
        <span class="aura-meta" x-text="paletteLabel('{{ $kind }}')"></span>
    </div>

    <div role="radiogroup" aria-labelledby="appearance-{{ $kind }}" class="flex flex-wrap gap-1.5">
        @foreach ($names as $name)
            <button type="button" role="radio" class="aura-swatch" title="{{ $palettes[$name]['label'] }}" aria-label="{{ $palettes[$name]['label'] }}"
                @disabled(! $canUpdate)
                x-bind:aria-checked="draft['{{ $setting }}'] === '{{ $name }}' ? 'true' : 'false'"
                x-on:click="set('{{ $setting }}', '{{ $name }}')">
                <span style="background-color: {{ $palettes[$name]['shades'][600] }}">
                    <x-aura::icon.check class="size-3.5" />
                </span>
            </button>
        @endforeach

        <button type="button" role="radio" class="aura-swatch aura-swatch-custom" title="{{ __('Custom') }}" aria-label="{{ __('Custom palette') }}"
            @disabled(! $canUpdate)
            x-bind:aria-checked="draft['{{ $setting }}'] === 'custom' ? 'true' : 'false'"
            x-on:click="useCustomPalette('{{ $kind }}')">
            <x-aura::icon.adjustments class="size-3.5" />
        </button>
    </div>

    <template x-if="draft['{{ $setting }}'] === 'custom'">
        <div class="grid grid-cols-2 gap-2 pt-3 mt-3 border-t border-aura-hairline">
            @foreach (\Aura\Base\ThemePalettes::SHADES as $shade)
                <label class="flex gap-1.5 items-center">
                    <span class="w-6 tabular-nums shrink-0 text-2xs aura-meta">{{ $shade }}</span>
                    <input type="color" class="aura-color-input" x-bind:value="shades('{{ $kind }}')[{{ $shade }}]" x-on:input="set('{{ $kind }}-{{ $shade }}', $event.target.value)">
                    <input type="text" maxlength="7" class="flex-1 px-1.5 min-w-0 font-mono text-2xs aura-field aura-control-xs" x-bind:value="draft['{{ $kind }}-{{ $shade }}']" x-on:change="set('{{ $kind }}-{{ $shade }}', $event.target.value.trim())">
                </label>
            @endforeach
        </div>
    </template>
</div>
