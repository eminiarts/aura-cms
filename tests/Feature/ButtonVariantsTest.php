<?php

use Illuminate\Support\Facades\Blade;

// Button names (IVA-1524): danger is the solid red button, danger-light the red tint, and error an alias
// of danger until after 1.0. Disabled solid buttons turn gray; the others fade to 50% (app.css).

function buttonClass(string $blade): string
{
    preg_match('/<(?:button|a)\b[^>]*class="([^"]*)"/', Blade::render($blade), $match);

    return $match[1] ?? '';
}

test('button.danger is the solid red button', function () {
    expect(buttonClass('<x-aura::button.danger>Delete</x-aura::button.danger>'))
        ->toContain('aura-button-solid')
        ->toContain('text-white bg-red-600')
        ->not->toContain('bg-red-500/10');
});

test('button.danger-light is the red tint', function () {
    expect(buttonClass('<x-aura::button.danger-light>Remove</x-aura::button.danger-light>'))
        ->toContain('text-red-700 bg-red-500/10')
        ->not->toContain('aura-button-solid')
        ->not->toContain('bg-red-600');
});

test('button.error renders exactly like button.danger', function () {
    $error = Blade::render('<x-aura::button.error size="sm" wire:click="delete">Delete</x-aura::button.error>');
    $danger = Blade::render('<x-aura::button.danger size="sm" wire:click="delete">Delete</x-aura::button.danger>');

    expect($error)->toBe($danger);
});

test('primary buttons are solid and the others are not', function () {
    expect(buttonClass('<x-aura::button>Save</x-aura::button>'))->toContain('aura-button-solid')
        ->and(buttonClass('<x-aura::button.primary>Save</x-aura::button.primary>'))->toContain('aura-button-solid');

    foreach (['light', 'border', 'transparent', 'danger-light'] as $variant) {
        expect(buttonClass("<x-aura::button.{$variant}>Save</x-aura::button.{$variant}>"))->not->toContain('aura-button-solid');
    }
});

test('a disabled button leaves its look to the stylesheet', function () {
    $html = Blade::render('<x-aura::button.danger disabled>Delete</x-aura::button.danger>');

    expect($html)->toContain('disabled aria-disabled="true"')
        ->and(buttonClass('<x-aura::button.danger disabled>Delete</x-aura::button.danger>'))
        ->toContain('cursor-not-allowed')
        ->not->toContain('opacity-50');

    $dist = dirname(__DIR__, 2).'/resources/dist';
    $manifest = json_decode(file_get_contents($dist.'/manifest.json'), true);
    $css = file_get_contents($dist.'/'.$manifest['resources/css/app.css']['file']);

    expect($css)->toContain('.aura-button.aura-button:disabled,.aura-button.aura-button[aria-disabled=true]{opacity:.5}')
        ->toContain('.aura-button.aura-button-solid:disabled,.aura-button.aura-button-solid[aria-disabled=true]{opacity:1;');
});
