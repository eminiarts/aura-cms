<?php

use Aura\Base\Tests\Resources\Post;
use Aura\Base\Widgets\Donut;
use Aura\Base\Widgets\Pie;
use Aura\Base\Widgets\Sparkline;
use Aura\Base\Widgets\ValueWidget;
use Aura\Base\Widgets\Widgets;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(createSuperAdmin());
    $this->freezeTime();
});

it('updates the dates of a mounted widget when the editor changes a custom range', function (bool $compact): void {
    $widgets = Livewire::test(Widgets::class, [
        'widgets' => [['slug' => 'records', 'name' => 'Records', 'type' => ValueWidget::class]],
        'model' => new Post,
        'compact' => $compact,
    ]);

    $widgets->set('selected', 'custom')
        ->assertDispatched('dateFilterUpdated')
        ->set('start', '2025-01-10')
        ->assertDispatched('dateFilterUpdated')
        ->set('end', '2025-01-10')
        ->assertDispatched('dateFilterUpdated', function (string $event, array $dates): bool {
            return Carbon::parse($dates[0])->toDateTimeString() === '2025-01-10 00:00:00'
                && Carbon::parse($dates[1])->toDateTimeString() === '2025-01-11 00:00:00';
        })
        ->set('end', '2025-01-09')
        ->assertNotDispatched('dateFilterUpdated')
        ->set('start', '')
        ->assertNotDispatched('dateFilterUpdated');
})->with([true, false]);

it('includes older records without a comparison when the widget has no date bounds', function (string $type): void {
    Post::create(['title' => 'Catalogue', 'created_at' => now()->subYear()]);

    $widget = Livewire::test($type, [
        'widget' => ['slug' => 'records', 'name' => 'Records', 'type' => $type],
        'model' => new Post,
    ])->call('loadWidget')->assertOk();

    $values = $widget->instance()->getValuesProperty();
    expect($values['current'])->toBe($type === ValueWidget::class ? '1' : ['Total' => 1])
        ->and($values['previous'])->toBeEmpty();
})->with([ValueWidget::class, Pie::class, Donut::class]);

it('counts a single calendar day consistently in charts and totals', function (): void {
    foreach (['2025-01-09 23:59:59', '2025-01-10 00:00:00', '2025-01-10 23:59:59', '2025-01-11 00:00:00'] as $time) {
        Post::create(['title' => $time, 'created_at' => $time]);
    }

    foreach ([Sparkline::class, ValueWidget::class] as $widget) {
        $values = Livewire::test($widget, [
            'widget' => ['slug' => 'daily', 'name' => 'Daily records', 'type' => $widget],
            'model' => new Post,
        ])->dispatch('dateFilterUpdated', '2025-01-10', '2025-01-11')->instance()->getValuesProperty();

        expect($values['current'])->toBe($widget === Sparkline::class ? ['2025-01-10' => 2] : '2')
            ->and($values['previous'])->toBe($widget === Sparkline::class ? ['2025-01-09' => 1] : '1');
    }
});
