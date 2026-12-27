<?php

namespace Aura\Base\Widgets;

use Illuminate\Support\Carbon;
use Livewire\Component;

class Widgets extends Component
{
    /**
     * Index pages render value and sparkline widgets as one slim strip.
     */
    public $compact = false;

    public $end;

    public $model;

    public $selected = '30d';

    public $start;

    public $widgets;

    public function mount($widgets, $model, $compact = false)
    {
        $this->widgets = Widget::livewireSafe($widgets);
        $this->model = $model;
        $this->compact = (bool) $compact;

        $this->selected = $this->model->widgetSettings['default'] ?? 'all';
        $this->updatedSelected();
    }

    public function render()
    {
        return view('aura::components.widgets.index');
    }

    public function updated(string $property): void
    {
        if ($this->selected === 'custom' && in_array($property, ['start', 'end'], true)) {
            $this->dispatchCustomRange();
        }
    }

    public function updatedSelected(): void
    {
        $this->resetValidation();

        if ($this->selected === 'custom') {
            $this->start = today()->subDays(29)->toDateString();
            $this->end = today()->toDateString();
            $this->dispatchCustomRange();

            return;
        }

        $today = today()->toImmutable();
        $tomorrow = $today->addDay();

        // Reporting ranges include the first midnight and exclude the next one.
        [$this->start, $this->end] = match ($this->selected) {
            'all' => [null, null],
            'ytd' => [$today->startOfYear(), $tomorrow],
            'qtd' => [$today->startOfQuarter(), $tomorrow],
            'mtd' => [$today->startOfMonth(), $tomorrow],
            'wtd' => [$today->startOfWeek(), $tomorrow],
            'last-month' => [$today->startOfMonth()->subMonth(), $today->startOfMonth()],
            'last-week' => [$today->startOfWeek()->subWeek(), $today->startOfWeek()],
            'last-quarter' => [$today->startOfQuarter()->subQuarter(), $today->startOfQuarter()],
            'last-year' => [$today->startOfYear()->subYear(), $today->startOfYear()],
            default => [$tomorrow->subDays(max(1, (int) $this->selected)), $tomorrow],
        };

        $this->dispatch('dateFilterUpdated', $this->start, $this->end);
    }

    private function dispatchCustomRange(): void
    {
        $this->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start'],
        ]);

        $start = Carbon::parse($this->start);
        $end = Carbon::parse($this->end)->addDay();

        if ($start->diffInDays($end) > 400 && collect($this->widgets)->contains(
            fn (array $widget): bool => is_a($widget['type'], Sparkline::class, true),
        )) {
            $this->addError('end', __('Choose at most 400 days for a daily chart.'));

            return;
        }

        $this->dispatch('dateFilterUpdated', $start, $end);
    }
}
