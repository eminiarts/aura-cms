@if (!empty($this->userFilters))
    <div class="flex flex-wrap my-4 max-w-full aura-segmented w-fit aura-table-tabs" role="group" aria-label="{{ __('Saved filters') }}">

        <button type="button" wire:click="$set('selectedFilter', null)"
            class="aura-segmented-item" aria-pressed="{{ $this->selectedFilter == null ? 'true' : 'false' }}">
            {{ __('All') }}
        </button>

        @foreach ($this->userFilters as $name => $userFilter)
            <button type="button" wire:click="$set('selectedFilter', '{{ $name }}')"
                class="aura-segmented-item" aria-pressed="{{ $this->selectedFilter == $name ? 'true' : 'false' }}">

                @if(optional($userFilter)['icon'])
                    <span>{{ $userFilter['icon'] }}</span>
                @endif

                <span>{{ $userFilter['name'] }}</span>
            </button>
        @endforeach
    </div>
@else
    <div class="w-full mb-4 aura-table-gap"></div>
@endif
