{{-- Empty invitations page: rendered inside list-view's centred empty block (icon tile, title, one line, the
     action). The page header leaves Invite out while the list is empty, so this is the one Invite button. --}}
<h3 class="aura-section-title">{{ __('No invitations yet') }}</h3>
@if ($this->settings['create'] && \Aura\Base\Livewire\InviteUser::canInvite())
    <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">{{ __('Invite a user by email.') }}</p>
    <div class="mt-5">
        <x-aura::button wire:click.prevent="$dispatch('openModal', { component: 'aura::invite-user'})">
            <x-slot:icon>
                <x-aura::icon icon="plus" />
            </x-slot>
            <span>{{ __('Invite user') }}</span>
        </x-aura::button>
    </div>
@else
    <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">{{ __('Pending team invitations will appear here.') }}</p>
@endif
