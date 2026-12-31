<div class="" data-media-picker-root x-data="{
    selected: @entangle('selected'),
    _updatingFromEvent: false,

    saveModel() {
        // Save Model when Media Manager is closed
        $wire.$dispatch('saveModel')
    },

    changeSelected(event) {
        // Only update if values are actually different to prevent circular updates
        const newSelected = event.detail.selected || [];
        const currentSelected = this.selected || [];

        // Compare arrays - if they're the same, don't update
        if (JSON.stringify([...newSelected].sort()) === JSON.stringify([...currentSelected].sort())) {
            return;
        }

        this._updatingFromEvent = true;
        this.selected = [...newSelected];
        this.$nextTick(() => {
            this._updatingFromEvent = false;
        });
    },

}" @selection-changed="changeSelected($event)" @media-manager-selected="saveModel()">

    <div class="flex items-stretch" x-data="{ detailsOpen: false }"
        x-on:open-attachment-details.window="detailsOpen = true"
        x-on:attachment-details-closed.window="detailsOpen = false">
        <div class="flex-1 min-w-0">
            {{-- @dump('mediamanager', $this->selected, $field) --}}
            <livewire:aura::media-uploader :field="$field" :selected="$selected" :table="true" :model="app('Aura\Base\Resources\Attachment')" />
        </div>
        <div x-cloak x-show="detailsOpen" class="flex-shrink-0 ml-5 w-80">
            <livewire:aura::attachment-details surface="picker" />
        </div>
    </div>

    @php($maxFiles = (int) (optional($field)['max_files'] ?? 0))
    <div class="z-[2] relative flex items-center justify-end mt-4">
        {{-- The one place the picker counts the selection, beside the buttons that act on it. A
             single-value field shows none: its one active pick is its own feedback. --}}
        @if ($maxFiles !== 1)
            <p x-cloak x-show="selected && selected.length > 0" class="mr-auto text-sm text-gray-600 dark:text-gray-400" data-picker-selection-count>
                <span x-text="selected ? selected.length : 0"></span> {{ __('selected') }}
                @if ($maxFiles > 1)
                    <span class="text-gray-400 dark:text-gray-500">({{ __('Max') }}: {{ $maxFiles }})</span>
                @endif
            </p>
        @endif
        {{-- A variant merges class into its own classes; the base x-aura::button takes class as its whole look. --}}
        <x-aura::button.border class="ml-4" x-on:click="$dialog.close()" data-picker-close>
            {{ __('Close') }}
        </x-aura::button.border>
        <x-aura::button.primary class="ml-4" data-picker-select x-on:click="$wire.select([...selected]).then(() => { setTimeout(() => $dialog.close(), 100) })">
            {{ __('Select') }}
        </x-aura::button.primary>
    </div>
</div>
