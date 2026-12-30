@php
    use Aura\Base\ThemeTokens;

    $settings = ThemeTokens::resolve(
        isset($settings) && is_array($settings) ? $settings : [],
    );
    $colorScope = $colorScope ?? ':root';
    $darkColorScope = $darkColorScope ?? '.dark';
    $includeColorHelpers = $includeColorHelpers ?? true;

    // Expert sidebar colors come last, they replace the palette's.
    $lightVariables = [
        '--aura-font-sans' => ThemeTokens::fontFamily($settings),
        ...ThemeTokens::design($settings),
        ...collect(ThemeTokens::colors($settings, 'light'))->mapWithKeys(fn ($value, $name) => ["--aura-color-{$name}" => $value]),
        ...ThemeTokens::paletteVariables($settings),
        ...ThemeTokens::buttonColors($settings, 'light'),
        ...ThemeTokens::sidebarColors($settings, 'light'),
    ];
    $darkVariables = [
        ...collect(ThemeTokens::colors($settings, 'dark'))->mapWithKeys(fn ($value, $name) => ["--aura-color-{$name}" => $value]),
        ...ThemeTokens::buttonColors($settings, 'dark'),
        ...ThemeTokens::sidebarColors($settings, 'dark'),
    ];
@endphp

<style>
    {!! $colorScope !!} {
        @foreach ($lightVariables as $name => $value)
            {{ $name }}: {!! str_replace('<', '', $value) !!};
        @endforeach
    }

    {!! $darkColorScope !!} {
        @foreach ($darkVariables as $name => $value)
            {{ $name }}: {{ $value }};
        @endforeach
    }
</style>

@if($includeColorHelpers)
<script>
    function getCssVariableValue(variableName) {
        var rgb = getComputedStyle(document.documentElement).getPropertyValue(variableName);
        rgb = rgb.trim().split(" ");
        return rgbToHex(parseInt(rgb[0]), parseInt(rgb[1]), parseInt(rgb[2]));
    }

    function rgbToHex(r, g, b) {
        return "#" + ((1 << 24) + (r << 16) + (g << 8) + (+b)).toString(16).slice(1);
    }

    @if(optional($settings)['darkmode-type'] == 'dark')
    document.documentElement.classList.add('dark')
    @elseif (optional($settings)['darkmode-type'] == 'light')
    document.documentElement.classList.remove('dark')
    document.documentElement.classList.add('light')
    @else
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        document.documentElement.classList.add('dark')
    }
    @endif
</script>
@endif
