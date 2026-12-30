@if ($model->tableGridView() || ($this->resolvedKanbanConfiguration()['enabled'] ?? false) || $model->tableKanbanView())
    <div>
        <div class="inline-flex aura-segmented aura-segmented-toolbar" role="group" aria-label="{{ __('View') }}" data-view-switch>
            <button wire:click="switchView('list')" type="button" title="{{ __('List') }}"
                class="aura-segmented-item" aria-pressed="{{ ($currentView ?? 'list') === 'list' ? 'true' : 'false' }}">
                <x-aura::icon icon="list" size="xs" />
                <span class="max-sm:sr-only">{{ __('Table') }}</span>
            </button>

            @if ($model->tableGridView())
                <button wire:click="switchView('grid')" type="button"
                    class="aura-segmented-item" aria-pressed="{{ ($currentView ?? null) === 'grid' ? 'true' : 'false' }}">
                    <x-aura::icon icon="grid" size="xs" />
                    <span class="max-sm:sr-only">{{ __('Grid') }}</span>
                </button>
            @endif

            @if (($this->resolvedKanbanConfiguration()['enabled'] ?? false) || $model->tableKanbanView())
                <button wire:click="switchView('kanban')" type="button" title="{{ __('Board') }}"
                    class="aura-segmented-item" aria-pressed="{{ ($currentView ?? null) === 'kanban' ? 'true' : 'false' }}">
                    <x-aura::icon icon="kanban" size="xs" />
                    <span class="max-sm:sr-only">{{ __('Board') }}</span>
                </button>
            @endif
        </div>
    </div>
@endif
