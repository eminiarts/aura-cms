<?php

namespace Aura\Base;

final class ThemeTokens
{
    /** Border setting => width of card, panel and field outlines. */
    private const BORDER = [
        'none' => ['--aura-border-width' => '0px'],
        'thin' => ['--aura-border-width' => '1px'],
        'medium' => ['--aura-border-width' => '2px'],
    ];

    /**
     * Button color setting => the solid button per color scheme. "primary" takes the primary palette,
     * "neutral" is near-black (white in dark mode) and leaves the primary color to links, focus and active states.
     */
    private const BUTTON = [
        'primary' => [
            'light' => ['bg' => 'var(--primary-600)', 'bg-hover' => 'var(--primary-500)', 'bg-active' => 'var(--primary-700)', 'text' => '255 255 255'],
            'dark' => ['bg' => 'var(--primary-600)', 'bg-hover' => 'var(--primary-500)', 'bg-active' => 'var(--primary-700)', 'text' => '255 255 255'],
        ],
        'neutral' => [
            'light' => ['bg' => 'var(--gray-900)', 'bg-hover' => 'var(--gray-800)', 'bg-active' => 'var(--gray-950)', 'text' => '255 255 255'],
            'dark' => ['bg' => '255 255 255', 'bg-hover' => 'var(--gray-200)', 'bg-active' => 'var(--gray-300)', 'text' => 'var(--gray-950)'],
        ],
    ];

    /** @var list<string> */
    private const COLOR_NAMES = [
        'primary',
        'background',
        'canvas',
        'panel',
        'border',
        'text',
        'muted',
        'success',
        'warning',
        'danger',
        'white',
        'black',
    ];

    /** One height per control size, shared by buttons, inputs and selects. Density does not change them. */
    private const CONTROLS = [
        '--aura-control-height-xs' => '1.75rem',
        '--aura-control-height-sm' => '2rem',
        '--aura-control-height' => '2.25rem',
        '--aura-control-height-lg' => '2.75rem',
        '--aura-control-height-xl' => '3.25rem',
    ];

    /** Interface density setting => padding and gaps. */
    private const DENSITY = [
        'comfortable' => [
            '--aura-panel-padding' => '1.25rem',
            '--aura-panel-small-padding' => '0.5rem',
            '--aura-layout-gap' => '1.5rem',
            '--aura-section-gap' => '1rem',
            '--aura-table-cell-padding-y' => '0.625rem',
        ],
        'compact' => [
            '--aura-panel-padding' => '1rem',
            '--aura-panel-small-padding' => '0.375rem',
            '--aura-layout-gap' => '1rem',
            '--aura-section-gap' => '0.75rem',
            '--aura-table-cell-padding-y' => '0.375rem',
        ],
    ];

    /** @var array<string, string> */
    private const DESIGN_OVERRIDES = [
        'expert-panel-radius' => '--aura-panel-radius',
        'expert-control-radius' => '--aura-control-radius',
        'expert-control-height' => '--aura-control-height',
        'expert-panel-padding' => '--aura-panel-padding',
        'expert-panel-small-padding' => '--aura-panel-small-padding',
        'expert-layout-gap' => '--aura-layout-gap',
        'expert-section-gap' => '--aura-section-gap',
        'expert-border-width' => '--aura-border-width',
        'expert-sidebar-item-height' => '--aura-sidebar-item-height',
        'expert-sidebar-item-padding-x' => '--aura-sidebar-item-padding-x',
        'expert-sidebar-group-gap' => '--aura-sidebar-group-gap',
        'expert-sidebar-heading-gap' => '--aura-sidebar-heading-gap',
        'expert-sidebar-icon-size' => '--aura-sidebar-icon-size',
    ];

    /** Fonts of the Settings page. Each one ships with the package or is on every system: no network request. */
    private const FONTS = [
        'instrument' => ['Instrument Sans', '"Instrument Sans", ui-sans-serif, system-ui, sans-serif', 'vendor/aura/public/instrument-sans.css'],
        'inter' => ['Inter', '"Inter", ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji"', 'vendor/aura/public/inter.css'],
        'system' => ['System', 'ui-sans-serif, system-ui, sans-serif', null],
        'mono' => ['Monospace', 'ui-monospace, "SFMono-Regular", "Menlo", monospace', null],
    ];

    /** @var list<string> */
    private const GENERIC_FONT_FAMILIES = [
        'serif',
        'sans-serif',
        'monospace',
        'cursive',
        'fantasy',
        'system-ui',
        'ui-serif',
        'ui-sans-serif',
        'ui-monospace',
        'ui-rounded',
        'math',
        'emoji',
        'fangsong',
    ];

    /**
     * The look of an app whose settings or config are older than the border-style key. It fills their gaps, so a
     * new package default never mixes into a theme somebody already chose.
     */
    private const LEGACY = [
        'color-palette' => 'aura',
        'gray-color-palette' => 'slate',
        'darkmode-type' => 'auto',
        'sidebar-size' => 'standard',
        'sidebar-type' => 'dark',
        'sidebar-darkmode-type' => 'dark',
        'interface-density' => 'comfortable',
        'corner-radius' => 'rounded',
        'border-style' => 'thin',
        'button-color' => 'primary',
        'font-family' => null,
    ];

    /** Corner radius setting => panels and controls (chips take three quarters of the control radius). */
    private const RADIUS = [
        'rounded' => ['--aura-panel-radius' => '0.5rem', '--aura-control-radius' => '0.375rem'],
        'subtle' => ['--aura-panel-radius' => '0.375rem', '--aura-control-radius' => '0.25rem'],
        'square' => ['--aura-panel-radius' => '0rem', '--aura-control-radius' => '0rem'],
    ];

    /** Sidebar size setting => width, item geometry and gaps. */
    private const SIDEBAR = [
        'standard' => [
            '--aura-sidebar-width' => '15rem',
            '--aura-sidebar-item-height' => '2.125rem',
            '--aura-sidebar-item-padding-x' => '0.625rem',
            '--aura-sidebar-icon-size' => '1.125rem',
            '--aura-sidebar-group-gap' => '0.125rem',
            '--aura-sidebar-heading-gap' => '1.25rem',
        ],
        'compact' => [
            '--aura-sidebar-width' => '14rem',
            '--aura-sidebar-item-height' => '2rem',
            '--aura-sidebar-item-padding-x' => '0.625rem',
            '--aura-sidebar-icon-size' => '1.0625rem',
            '--aura-sidebar-group-gap' => '0.125rem',
            '--aura-sidebar-heading-gap' => '1rem',
        ],
        'dense' => [
            '--aura-sidebar-width' => '13.5rem',
            '--aura-sidebar-item-height' => '1.75rem',
            '--aura-sidebar-item-padding-x' => '0.5rem',
            '--aura-sidebar-icon-size' => '1rem',
            '--aura-sidebar-group-gap' => '0.0625rem',
            '--aura-sidebar-heading-gap' => '0.75rem',
        ],
    ];

    /** @var array<string, string> */
    private const SIDEBAR_COLOR_NAMES = [
        'background' => '--sidebar-bg',
        'hover' => '--sidebar-bg-hover',
        'dropdown' => '--sidebar-bg-dropdown',
        'text' => '--sidebar-text',
        'icon' => '--sidebar-icon',
        'icon-hover' => '--sidebar-icon-hover',
    ];

    /** @var array<string, mixed>|null */
    private static ?array $packageTheme = null;

    /**
     * The solid button's colors, as RGB channels.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    public static function buttonColors(array $theme, string $mode): array
    {
        $colors = self::preset(self::BUTTON, $theme['button-color'] ?? null, 'primary')[$mode === 'dark' ? 'dark' : 'light'];

        return array_combine(array_map(fn (string $name): string => "--aura-button-{$name}", array_keys($colors)), $colors);
    }

    /**
     * Every value the Appearance page needs to preview a theme in the browser. The page only merges these
     * tables, so the values exist once, here.
     *
     * @return array<string, mixed>
     */
    public static function catalog(): array
    {
        $palettes = fn (array $names, string $kind): array => collect($names)
            ->map(fn (array $shades, string $name): array => [
                'label' => ThemePalettes::label($name),
                'shades' => array_combine(ThemePalettes::SHADES, $shades),
                ...($kind === 'primary' ? ['sidebar' => ThemePalettes::sidebarShades($name)] : []),
            ])
            ->all();

        return [
            'presets' => [
                'interface-density' => self::DENSITY,
                'corner-radius' => self::RADIUS,
                'border-style' => self::BORDER,
                'sidebar-size' => self::SIDEBAR,
            ],
            'buttons' => self::BUTTON,
            'fonts' => array_map(fn (array $font): array => ['label' => $font[0], 'family' => $font[1], 'stylesheet' => $font[2] ? asset($font[2]) : null], self::FONTS),
            'overrides' => self::DESIGN_OVERRIDES,
            'sidebarColors' => self::SIDEBAR_COLOR_NAMES,
            'palettes' => [
                'primary' => $palettes(ThemePalettes::PRIMARY, 'primary'),
                'gray' => $palettes(ThemePalettes::GRAY, 'gray'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    public static function colors(array $theme, string $mode): array
    {
        $mode = $mode === 'dark' ? 'dark' : 'light';
        $packageColors = self::packageTheme()['colors'][$mode];
        $configuredColors = $theme['colors'][$mode] ?? [];

        if (! is_array($configuredColors)) {
            $configuredColors = [];
        }

        $colors = [];

        foreach (self::COLOR_NAMES as $name) {
            $colors[$name] = self::normalizeColor($configuredColors[$name] ?? null)
                ?? $packageColors[$name];
        }

        return $colors;
    }

    /**
     * Shared spacing and radius variables used by the admin interface.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    public static function design(array $theme): array
    {
        $tokens = [
            ...self::preset(self::DENSITY, $theme['interface-density'] ?? null, 'comfortable'),
            ...self::preset(self::RADIUS, $theme['corner-radius'] ?? null, 'rounded'),
            ...self::preset(self::BORDER, $theme['border-style'] ?? null, 'thin'),
            ...self::preset(self::SIDEBAR, $theme['sidebar-size'] ?? null, 'standard'),
            ...self::CONTROLS,
        ];

        if (! self::expertEnabled($theme)) {
            return $tokens;
        }

        foreach (self::DESIGN_OVERRIDES as $setting => $variable) {
            if ($value = self::pixelValue($theme[$setting] ?? null)) {
                $tokens[$variable] = $value;
            }
        }

        return $tokens;
    }

    /**
     * Expert mode setting => the CSS variable it overrides (in pixels).
     *
     * @return array<string, string>
     */
    public static function designOverrides(): array
    {
        return self::DESIGN_OVERRIDES;
    }

    /**
     * Return the active primary and sidebar palette as editable hex values.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    public static function expertPaletteColors(array $theme): array
    {
        $shades = self::shades($theme, 'primary');

        return array_map(
            fn (int $shade): string => $shades[$shade],
            ['primary' => 600, ...ThemePalettes::sidebarShades(self::palette($theme, 'primary'))],
        );
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    public static function fontFamily(array $theme): string
    {
        if ($font = self::FONTS[$theme['font-family'] ?? ''] ?? null) {
            return $font[1];
        }

        $families = $theme['font']['family'] ?? [];

        if (is_string($families)) {
            $families = preg_split('/\s*,\s*/', $families) ?: [];
        }

        if (! is_array($families)) {
            $families = [];
        }

        $families = array_values(array_filter(array_map(
            self::formatFontFamily(...),
            $families,
        )));

        if ($families === []) {
            return self::fontFamily(self::packageTheme());
        }

        return implode(', ', $families);
    }

    /**
     * Return a host-local public asset path, rejecting external and executable URLs.
     *
     * @param  array<string, mixed>  $theme
     */
    public static function fontStylesheet(array $theme): ?string
    {
        if ($font = self::FONTS[$theme['font-family'] ?? ''] ?? null) {
            return $font[2];
        }

        $stylesheet = $theme['font']['stylesheet'] ?? null;

        if (! is_string($stylesheet)) {
            return null;
        }

        $stylesheet = trim($stylesheet);

        if (
            $stylesheet === ''
            || str_starts_with($stylesheet, '//')
            || str_contains($stylesheet, '\\')
            || preg_match('/^[a-z][a-z0-9+.-]*:/i', $stylesheet) === 1
            || preg_match('/(?:^|\/)\.\.(?:\/|$)/', $stylesheet) === 1
            || preg_match('/[\x00-\x1F\x7F]/', $stylesheet) === 1
        ) {
            return null;
        }

        return ltrim($stylesheet, '/');
    }

    /** @return list<string> */
    public static function paletteNames(): array
    {
        return array_keys(ThemePalettes::PRIMARY);
    }

    /**
     * The --primary-*, --gray-* and --sidebar-* variables of a theme, as RGB channels.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    public static function paletteVariables(array $theme): array
    {
        $variables = [];

        foreach (['primary', 'gray'] as $kind) {
            foreach (self::shades($theme, $kind) as $shade => $hex) {
                $variables["--{$kind}-{$shade}"] = TransformColor::hexToRgb($hex);
            }
        }

        foreach (ThemePalettes::sidebarShades(self::palette($theme, 'primary')) as $name => $shade) {
            $variables[self::SIDEBAR_COLOR_NAMES[$name]] = "var(--primary-{$shade})";
        }

        return $variables;
    }

    /**
     * Resolve package defaults, host config, and persisted settings in that order.
     *
     * @param  array<string, mixed>  $storedSettings
     * @return array<string, mixed>
     */
    public static function resolve(array $storedSettings = []): array
    {
        $configuredTheme = config('aura.theme', []);

        if (! is_array($configuredTheme)) {
            $configuredTheme = [];
        }

        $theme = self::packageTheme();

        // A record holding theme keys but no border-style was saved before that key existed. An app config
        // without it is as old, unless the app never published one (then it is the package's own).
        $oldRecord = isset($storedSettings['color-palette']) && ! array_key_exists('border-style', $storedSettings);
        $oldConfig = $configuredTheme !== [] && ! array_key_exists('border-style', $configuredTheme);

        if ($oldRecord || $oldConfig) {
            $theme = self::merge($theme, self::LEGACY);

            if (! $oldConfig) {
                $configuredTheme = array_diff_key($configuredTheme, self::LEGACY);
            }
        }

        return self::merge(self::merge($theme, $configuredTheme), $storedSettings);
    }

    /**
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    public static function sidebarColors(array $theme, string $mode): array
    {
        if (! self::expertEnabled($theme)) {
            return [];
        }

        $mode = $mode === 'dark' ? 'dark' : 'light';
        $colors = [];

        foreach (self::SIDEBAR_COLOR_NAMES as $name => $variable) {
            $value = self::normalizeColor($theme["expert-{$mode}-sidebar-{$name}"] ?? null);

            if ($value !== null) {
                $colors[$variable] = $value;
            }
        }

        return $colors;
    }

    /** @param array<string, mixed> $theme */
    private static function expertEnabled(array $theme): bool
    {
        return filter_var($theme['appearance-expert-mode'] ?? false, FILTER_VALIDATE_BOOL);
    }

    private static function formatFontFamily(mixed $family): ?string
    {
        if (! is_string($family)) {
            return null;
        }

        $family = trim($family);
        $openingQuote = $family[0] ?? '';

        if (
            strlen($family) >= 2
            && in_array($openingQuote, ['"', "'"], true)
            && str_ends_with($family, $openingQuote)
        ) {
            $family = substr($family, 1, -1);
        }

        if (
            $family === ''
            || preg_match('/[\x00-\x1F\x7F<>]/', $family) === 1
        ) {
            return null;
        }

        if (in_array(strtolower($family), self::GENERIC_FONT_FAMILIES, true)) {
            return strtolower($family);
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $family).'"';
    }

    private static function isColorValue(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $value = trim($value);

        if (preg_match('/^var\(--[a-zA-Z0-9_-]+\)$/', $value) === 1) {
            return true;
        }

        if (preg_match('/^(\d{1,3})\s+(\d{1,3})\s+(\d{1,3})$/', $value, $matches) !== 1) {
            return false;
        }

        foreach (array_slice($matches, 1) as $channel) {
            if ((int) $channel > 255) {
                return false;
            }
        }

        return true;
    }

    /**
     * Recursively merge associative maps while replacing ordered lists.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private static function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            if (
                isset($base[$key])
                && is_array($base[$key])
                && is_array($value)
                && ! array_is_list($base[$key])
                && ! array_is_list($value)
            ) {
                $base[$key] = self::merge($base[$key], $value);

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    private static function normalizeColor(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^#[0-9a-f]{6}$/i', $value) === 1) {
            return TransformColor::hexToRgb($value);
        }

        return self::isColorValue($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function packageTheme(): array
    {
        if (self::$packageTheme !== null) {
            return self::$packageTheme;
        }

        /** @var array<string, mixed> $configuration */
        $configuration = require dirname(__DIR__).'/config/aura.php';

        /** @var array<string, mixed> $theme */
        $theme = $configuration['theme'];

        return self::$packageTheme = $theme;
    }

    /** @param array<string, mixed> $theme */
    private static function palette(array $theme, string $kind): string
    {
        [$setting, $palettes, $default] = $kind === 'gray'
            ? ['gray-color-palette', ThemePalettes::GRAY, 'slate']
            : ['color-palette', ThemePalettes::PRIMARY, 'aura'];
        $name = $theme[$setting] ?? null;

        return is_string($name) && isset($palettes[$name]) ? $name : $default;
    }

    private static function pixelValue(mixed $value): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }

        $value = (int) $value;

        return $value >= 0 && $value <= 96 ? $value.'px' : null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $presets
     * @return array<string, mixed>
     */
    private static function preset(array $presets, mixed $name, string $default): array
    {
        return $presets[is_string($name) ? $name : $default] ?? $presets[$default];
    }

    /**
     * The 12 shades of the theme's primary or gray palette, as hex. A custom palette takes its missing shades
     * from the default one.
     *
     * @param  array<string, mixed>  $theme
     * @return array<int, string>
     */
    private static function shades(array $theme, string $kind): array
    {
        $palettes = $kind === 'gray' ? ThemePalettes::GRAY : ThemePalettes::PRIMARY;
        $shades = array_combine(ThemePalettes::SHADES, $palettes[self::palette($theme, $kind)]);

        if (($theme[$kind === 'gray' ? 'gray-color-palette' : 'color-palette'] ?? null) !== 'custom') {
            return $shades;
        }

        foreach ($shades as $shade => $hex) {
            $custom = $theme["{$kind}-{$shade}"] ?? null;

            if (is_string($custom) && preg_match('/^#[0-9a-f]{6}$/i', trim($custom)) === 1) {
                $shades[$shade] = strtolower(trim($custom));
            }
        }

        return $shades;
    }
}
