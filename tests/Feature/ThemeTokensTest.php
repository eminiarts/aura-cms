<?php

use Aura\Base\ThemePresets;
use Aura\Base\ThemeTokens;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;

test('theme token defaults expose the stable light and dark contract', function () {
    expect(config('aura.theme.font'))->toBe([
        'family' => [
            'Inter',
            'ui-sans-serif',
            'system-ui',
            'sans-serif',
            'Apple Color Emoji',
            'Segoe UI Emoji',
            'Segoe UI Symbol',
            'Noto Color Emoji',
        ],
        'stylesheet' => 'vendor/aura/public/inter.css',
    ])->and(config('aura.theme.colors.light'))->toBe([
        'primary' => 'var(--primary-600)',
        'background' => '255 255 255',
        'canvas' => 'var(--gray-100)',
        'panel' => '250 250 250',
        'border' => '228 228 231',
        'text' => '24 24 27',
        'muted' => '82 82 91',
        'success' => '22 163 74',
        'warning' => '217 119 6',
        'danger' => '220 38 38',
        'white' => '255 255 255',
        'black' => '0 0 0',
    ])->and(config('aura.theme.colors.dark'))->toBe([
        'primary' => 'var(--primary-600)',
        'background' => '9 9 11',
        'canvas' => 'var(--gray-950)',
        'panel' => '24 24 27',
        'border' => '63 63 70',
        'text' => '244 244 245',
        'muted' => '161 161 170',
        'success' => '22 163 74',
        'warning' => '217 119 6',
        'danger' => '220 38 38',
        'white' => '255 255 255',
        'black' => '0 0 0',
    ]);
});

test('expert tokens override presets only while expert mode is enabled', function () {
    $settings = [
        'appearance-expert-mode' => true,
        'interface-density' => 'comfortable',
        'corner-radius' => 'rounded',
        'sidebar-size' => 'standard',
        'expert-panel-radius' => 0,
        'expert-section-gap' => 7,
        // Saved before semantic colors left expert mode; they must not apply.
        'expert-light-color-background' => '#fefdfc',
        'expert-light-sidebar-background' => '#112233',
        'expert-dark-sidebar-icon-hover' => '#445566',
    ];

    expect(ThemeTokens::design($settings))
        ->toMatchArray([
            '--aura-panel-radius' => '0px',
            '--aura-section-gap' => '7px',
        ])
        ->and(ThemeTokens::colors($settings, 'light')['background'])->toBe('255 255 255')
        ->and(ThemeTokens::sidebarColors($settings, 'light')['--sidebar-bg'])->toBe('17 34 51')
        ->and(ThemeTokens::sidebarColors($settings, 'dark')['--sidebar-icon-hover'])->toBe('68 85 102');

    $settings['appearance-expert-mode'] = false;

    expect(ThemeTokens::design($settings)['--aura-panel-radius'])->toBe('0.5rem')
        ->and(ThemeTokens::colors($settings, 'light')['background'])->toBe('255 255 255')
        ->and(ThemeTokens::sidebarColors($settings, 'light'))->toBe([]);
});

test('renderer emits the semantic variables for both color schemes', function () {
    $html = view('aura::components.layout.colors', [
        'settings' => ThemeTokens::resolve(),
    ])->render();

    expect($html)
        ->toContain('--aura-font-sans: "Instrument Sans", ui-sans-serif, system-ui, sans-serif;')
        ->toContain('--aura-color-canvas: var(--gray-100);')
        ->toContain('--primary-600: 79 70 229;')
        ->toContain('--aura-button-bg: var(--gray-900);')
        ->toContain('--aura-color-primary: var(--primary-600);')
        ->toContain('--aura-color-background: 255 255 255;')
        ->toContain('--aura-color-panel: 250 250 250;')
        ->toContain('--aura-color-border: 228 228 231;')
        ->toContain('--aura-color-text: 24 24 27;')
        ->toContain('--aura-color-muted: 82 82 91;')
        ->toContain('--aura-color-success: 22 163 74;')
        ->toContain('--aura-color-warning: 217 119 6;')
        ->toContain('--aura-color-danger: 220 38 38;')
        ->toContain('.dark {')
        ->toContain('--aura-color-background: 9 9 11;')
        ->toContain('--aura-color-panel: 24 24 27;')
        ->toContain('--aura-color-border: 63 63 70;')
        ->toContain('--aura-color-text: 244 244 245;')
        ->toContain('--aura-color-muted: 161 161 170;');
});

test('design presets emit stable density radius and sidebar variables', function () {
    expect(ThemeTokens::design([
        'interface-density' => 'compact',
        'corner-radius' => 'square',
        'sidebar-size' => 'dense',
    ]))->toMatchArray([
        '--aura-panel-padding' => '1rem',
        '--aura-layout-gap' => '1rem',
        '--aura-table-cell-padding-y' => '0.375rem',
        '--aura-panel-radius' => '0rem',
        '--aura-control-radius' => '0rem',
        '--aura-sidebar-item-height' => '1.75rem',
        '--aura-sidebar-icon-size' => '1rem',
    ]);
});

test('table cell padding follows the interface density', function () {
    expect(ThemeTokens::design([])['--aura-table-cell-padding-y'])->toBe('0.625rem')
        ->and(ThemeTokens::design(['interface-density' => 'compact'])['--aura-table-cell-padding-y'])->toBe('0.375rem');
});

test('design emits one fixed control height per size in every preset', function () {
    $heights = [
        '--aura-control-height-xs' => '1.75rem',
        '--aura-control-height-sm' => '2rem',
        '--aura-control-height' => '2.25rem',
        '--aura-control-height-lg' => '2.75rem',
        '--aura-control-height-xl' => '3.25rem',
    ];

    expect(ThemeTokens::design([]))->toMatchArray($heights)
        ->and(ThemeTokens::design([
            'interface-density' => 'compact',
            'corner-radius' => 'square',
            'sidebar-size' => 'dense',
        ]))->toMatchArray($heights);
});

test('expert mode overrides the base control height only', function () {
    $settings = [
        'appearance-expert-mode' => true,
        'expert-control-height' => 40,
    ];

    expect(ThemeTokens::designOverrides())->toHaveKey('expert-control-height', '--aura-control-height')
        ->and(ThemeTokens::design($settings))->toMatchArray([
            '--aura-control-height' => '40px',
            '--aura-control-height-xs' => '1.75rem',
            '--aura-control-height-sm' => '2rem',
            '--aura-control-height-lg' => '2.75rem',
        ])
        ->and(ThemeTokens::design([...$settings, 'appearance-expert-mode' => false])['--aura-control-height'])->toBe('2.25rem')
        ->and(ThemeTokens::design([...$settings, 'expert-control-height' => 200])['--aura-control-height'])->toBe('2.25rem');
});

test('the layout prints the control height variables', function () {
    $html = view('aura::components.layout.colors', [
        'settings' => ThemeTokens::resolve(),
    ])->render();

    expect($html)
        ->toContain('--aura-control-height: 2.25rem;')
        ->toContain('--aura-control-height-xs: 1.75rem;')
        ->toContain('--aura-control-height-lg: 2.75rem;');
});

test('settings or a config from before border-style keep their look, a new install gets the new one', function () {
    $new = ThemeTokens::resolve();
    $record = ThemeTokens::resolve(['color-palette' => 'aura', 'sidebar-type' => 'dark']);
    $withoutThemeKeys = ThemeTokens::resolve(['logo' => [1]]);

    config(['aura.theme' => ['color-palette' => 'emerald', 'sidebar-type' => 'primary']]);
    $config = ThemeTokens::resolve();

    expect($new)->toMatchArray(['color-palette' => 'aura-indigo', 'corner-radius' => 'square', 'button-color' => 'neutral', 'font-family' => 'instrument'])
        ->and($withoutThemeKeys['corner-radius'])->toBe('square')
        ->and($record)->toMatchArray(['color-palette' => 'aura', 'gray-color-palette' => 'slate', 'corner-radius' => 'rounded', 'button-color' => 'primary', 'font-family' => null])
        ->and(ThemeTokens::fontFamily($record))->toStartWith('"Inter"')
        ->and($config)->toMatchArray(['color-palette' => 'emerald', 'sidebar-type' => 'primary', 'corner-radius' => 'rounded', 'button-color' => 'primary']);
});

test('border and button settings set their variables', function () {
    expect(ThemeTokens::design(['border-style' => 'none'])['--aura-border-width'])->toBe('0px')
        ->and(ThemeTokens::design(['border-style' => 'medium'])['--aura-border-width'])->toBe('2px')
        ->and(ThemeTokens::design(['border-style' => 'nonsense'])['--aura-border-width'])->toBe('1px')
        ->and(ThemeTokens::buttonColors(['button-color' => 'primary'], 'light')['--aura-button-bg'])->toBe('var(--primary-600)')
        ->and(ThemeTokens::buttonColors(['button-color' => 'neutral'], 'dark')['--aura-button-text'])->toBe('var(--gray-950)');
});

test('every preset names existing options, palettes and a thumbnail', function () {
    $catalog = ThemeTokens::catalog();

    foreach (ThemePresets::all() as $slug => $preset) {
        $settings = $preset['settings'];

        expect($catalog['palettes']['primary'])->toHaveKey($settings['color-palette'])
            ->and($catalog['palettes']['gray'])->toHaveKey($settings['gray-color-palette'])
            ->and($catalog['fonts'])->toHaveKey($settings['font-family'])
            ->and($catalog['buttons'])->toHaveKey($settings['button-color'])
            ->and(file_exists(dirname(__DIR__, 2)."/resources/public/img/presets/{$slug}.webp"))->toBeTrue();

        foreach ($catalog['presets'] as $setting => $options) {
            expect($options)->toHaveKey($settings[$setting]);
        }
    }
});

test('scoped renderer isolates temporary preview variables and scripts', function () {
    $html = view('aura::components.layout.colors', [
        'settings' => [
            'color-palette' => 'red',
            'interface-density' => 'compact',
            'corner-radius' => 'subtle',
        ],
        'colorScope' => '#settings-preview',
        'darkColorScope' => '#settings-preview.dark',
        'includeColorHelpers' => false,
    ])->render();

    expect($html)
        ->toContain('#settings-preview {')
        ->toContain('#settings-preview.dark {')
        ->toContain('--primary-600: 220 38 38;')
        ->toContain('--aura-panel-padding: 1rem;')
        ->toContain('--aura-control-radius: 0.25rem;')
        ->not->toContain('document.documentElement.classList');
});

test('font family serializer removes only matching outer quote pairs', function (array|string $families, string $expected) {
    expect(ThemeTokens::fontFamily([
        'font' => ['family' => $families],
    ]))->toBe($expected);
})->with([
    'matching double quote pair and surrounding whitespace' => [
        ['  "Acme Sans"  ', ' system-ui '],
        '"Acme Sans", system-ui',
    ],
    'matching single quote pair' => [
        ["'Source Serif 4'", 'serif'],
        '"Source Serif 4", serif',
    ],
    'embedded quotes' => [
        ['Brand "Quoted"', 'sans-serif'],
        '"Brand \"Quoted\"", sans-serif',
    ],
    'backslashes' => [
        ['C:\\Fonts\\Acme', 'monospace'],
        '"C:\\\\Fonts\\\\Acme", monospace',
    ],
    'unmatched opening quote' => [
        ['"Brand Quoted', 'sans-serif'],
        '"\"Brand Quoted", sans-serif',
    ],
    'unmatched closing quote' => [
        ['Brand Quoted"', 'sans-serif'],
        '"Brand Quoted\"", sans-serif',
    ],
    'mixed outer quotes' => [
        ['"Brand Quoted\'', 'sans-serif'],
        '"\"Brand Quoted\'", sans-serif',
    ],
    'exactly one matching outer pair' => [
        ['""Acme Sans""', 'sans-serif'],
        '"\"Acme Sans\"", sans-serif',
    ],
    'comma separated fallback list' => [
        '  "Acme Sans"  ,  system-ui , sans-serif  ',
        '"Acme Sans", system-ui, sans-serif',
    ],
]);

test('renderer preserves quoted custom font names in the font CSS variable', function () {
    $html = view('aura::components.layout.colors', [
        'settings' => [
            'font-family' => null,
            'font' => [
                'family' => ['Brand "Quoted"', 'C:\\Fonts\\Acme', 'sans-serif'],
            ],
        ],
    ])->render();

    expect($html)->toContain(
        '--aura-font-sans: "Brand \"Quoted\"", "C:\\\\Fonts\\\\Acme", sans-serif;',
    );
});

test('host and stored settings override tokens without losing package defaults', function () {
    config()->set('aura.theme', [
        'color-palette' => 'emerald',
        'font' => [
            'family' => ['Atkinson Hyperlegible', 'sans-serif'],
        ],
        'colors' => [
            'light' => [
                'primary' => '1 2 3',
            ],
        ],
    ]);

    $theme = ThemeTokens::resolve([
        'colors' => [
            'dark' => [
                'panel' => '4 5 6',
            ],
        ],
    ]);

    expect($theme['color-palette'])->toBe('emerald')
        ->and(ThemeTokens::fontFamily($theme))->toBe('"Atkinson Hyperlegible", sans-serif')
        ->and(ThemeTokens::colors($theme, 'light')['primary'])->toBe('1 2 3')
        ->and(ThemeTokens::colors($theme, 'light')['background'])->toBe('255 255 255')
        ->and(ThemeTokens::colors($theme, 'dark')['panel'])->toBe('4 5 6')
        ->and(ThemeTokens::colors($theme, 'dark')['danger'])->toBe('220 38 38');
});

test('font stylesheet defaults to the bundled font and accepts only a local asset path', function () {
    $defaultHtml = view('aura::components.layout.styles', ['settings' => []])->render();
    $localHtml = view('aura::components.layout.styles', [
        'settings' => [
            'font-family' => null,
            'font' => [
                'family' => ['Acme Sans', 'sans-serif'],
                'stylesheet' => 'fonts/acme-sans.css',
            ],
        ],
    ])->render();

    expect($defaultHtml)
        ->toContain('href="http://localhost/vendor/aura/public/instrument-sans.css"')
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('fonts.gstatic.com')
        ->and($localHtml)
        ->not->toContain('inter.css')
        ->toContain('href="http://localhost/fonts/acme-sans.css"')
        ->toContain('--aura-font-sans: "Acme Sans", sans-serif;');

    // A host that wants a system font switches the stylesheet off.
    expect(view('aura::components.layout.styles', [
        'settings' => ['font-family' => null, 'font' => ['family' => ['system-ui', 'sans-serif'], 'stylesheet' => false]],
    ])->render())->not->toContain('inter.css');

    foreach (['https://fonts.example.com/theme.css', '//fonts.example.com/theme.css', 'data:text/css,body{}'] as $remoteStylesheet) {
        $html = view('aura::components.layout.styles', [
            'settings' => [
                'font-family' => null,
                'font' => [
                    'stylesheet' => $remoteStylesheet,
                ],
            ],
        ])->render();

        expect($html)->not->toContain($remoteStylesheet);
    }
});

test('active views and host scaffold have no fixed Inter dependency', function () {
    $packagePath = dirname(__DIR__, 2);
    $files = [
        $packagePath.'/resources/views/components/layout/styles.blade.php',
        $packagePath.'/resources/views/components/widgets/bar.blade.php',
        $packagePath.'/resources/views/livewire/styleguide.blade.php',
        $packagePath.'/stubs/scaffold/views/components/layout/app.blade.php',
    ];

    foreach ($files as $file) {
        expect(file_get_contents($file))
            ->not->toContain("'Inter'")
            ->not->toContain('/inter.css')
            ->not->toContain('Font family: Inter');
    }
});

test('renderer rejects malformed token values', function () {
    $theme = ThemeTokens::resolve([
        'font-family' => null,
        'font' => [
            'family' => ['</style><script>alert(1)</script>'],
        ],
        'colors' => [
            'light' => [
                'text' => '999 0 0',
                'danger' => 'red; background: url(https://example.com)',
            ],
        ],
    ]);

    // The malformed family is dropped and the package's font takes its place.
    expect(ThemeTokens::fontFamily($theme))->toBe('"Instrument Sans", ui-sans-serif, system-ui, sans-serif')->and(ThemeTokens::colors($theme, 'light')['text'])->toBe('24 24 27')
        ->and(ThemeTokens::colors($theme, 'light')['danger'])->toBe('220 38 38');
});

test('theme token configuration can be cached', function () {
    $filesystem = new Filesystem;
    $basePath = sys_get_temp_dir().'/aura-theme-config-cache-'.bin2hex(random_bytes(8));
    $filesystem->makeDirectory($basePath.'/bootstrap/cache', 0755, true);
    $filesystem->makeDirectory($basePath.'/storage/framework/cache/data', 0755, true);
    $filesystem->makeDirectory($basePath.'/storage/framework/sessions', 0755, true);
    $filesystem->makeDirectory($basePath.'/storage/framework/views', 0755, true);
    $filesystem->makeDirectory($basePath.'/storage/logs', 0755, true);
    $filesystem->put($basePath.'/bootstrap/app.php', <<<'PHP'
<?php

use Aura\Base\AuraServiceProvider;
use Illuminate\Foundation\Application;
use Livewire\LivewireServiceProvider;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        LivewireServiceProvider::class,
        AuraServiceProvider::class,
    ])
    ->create();
PHP);

    try {
        $application = require $basePath.'/bootstrap/app.php';
        $exitCode = $application->make(Kernel::class)->call('config:cache', [
            '--no-interaction' => true,
        ]);
        $cachedConfiguration = require $application->getCachedConfigPath();

        expect($exitCode)->toBe(0)
            ->and($cachedConfiguration['aura']['theme']['colors']['light']['primary'])
            ->toBe('var(--primary-600)')
            ->and($cachedConfiguration['aura']['theme']['font']['stylesheet'])
            ->toBe('vendor/aura/public/inter.css');
    } finally {
        $filesystem->deleteDirectory($basePath);
    }
});
