{{--
    The bar above the page panel: sidebar button, trail and bookmark on the left; search, plugin actions,
    notifications and the user menu on the right. Phones show the team instead of the trail.
    Pages fill the trail with <x-aura::breadcrumbs>; a page without one shows "Team > Page title".
--}}
@php
    $user = auth()->user();
    $team = config('aura.teams') ? $user->currentTeam : null;
    $workspace = $team?->name ?? (app('aura')::options()['app_name'] ?? 'Aura CMS');
    $footerActions = trim((string) app('aura')::injectView('navigation_footer_actions'));
    $iconButton = 'inline-flex justify-center items-center size-9 text-gray-600 aura-radius-control transition-colors duration-150 hover:bg-gray-950/5 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-gray-300 dark:hover:bg-white/[0.06] dark:hover:text-white';
@endphp

<header class="aura-topbar" data-aura-topbar>
    <div class="flex gap-1 items-center min-w-0">
        <button type="button" class="{{ $iconButton }} -ml-1 shrink-0" x-data x-on:click="$dispatch('aura-toggle-sidebar')">
            <svg class="size-[1.125rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3.75" y="4.75" width="16.5" height="14.5" rx="2" /><path d="M9.25 4.75v14.5" /></svg>
            <span class="sr-only">{{ __('Toggle sidebar') }}</span>
        </button>

        <a href="{{ route('aura.dashboard') }}" wire:navigate class="flex gap-2 items-center min-w-0 sm:hidden">
            @if ($team)
                <x-aura::avatar :record="$team" size="xs" class="shrink-0" />
            @endif
            <span class="text-[13px] font-medium text-gray-900 truncate dark:text-white">{{ $workspace }}</span>
        </a>

        <div class="hidden gap-1 items-center min-w-0 sm:flex">
            @hasSection('aura-breadcrumbs')
                @yield('aura-breadcrumbs')
            @else
                <nav aria-label="Breadcrumb" class="min-w-0">
                    <ol class="flex gap-x-1.5 items-center min-w-0">
                        <x-aura::breadcrumbs.li :href="route('aura.dashboard')" title="" icon="dashboard" />
                        <x-aura::breadcrumbs.li :title="trim(strip_tags($__env->yieldContent('title'))) ?: __('Dashboard')" />
                    </ol>
                </nav>
            @endif
            <x-aura::page-bookmark />
        </div>
    </div>

    <div class="flex gap-1 items-center shrink-0 sm:gap-2">
        @impersonating($guard = null)
            <x-aura::button.primary :href="route('impersonate.leave')" :navigate="false" size="sm">{{ __('Leave impersonation') }}</x-aura::button.primary>
        @endImpersonating

        @if (config('aura.features.global_search'))
            <button type="button" class="aura-topbar-search" aria-keyshortcuts="Meta+K Control+K /" x-data x-on:click="$dispatch('search')">
                <x-aura::icon.search class="size-4 shrink-0" aria-hidden="true" />
                <span class="flex-1 text-left">{{ __('Jump to…') }}</span>
                <kbd aria-hidden="true" x-text="/Mac|iPhone|iPad/.test(navigator.platform) ? '⌘K' : 'Ctrl K'">⌘K</kbd>
            </button>
            <button type="button" class="{{ $iconButton }} lg:hidden" x-data x-on:click="$dispatch('search')">
                <x-aura::icon.search class="size-[1.125rem]" aria-hidden="true" />
                <span class="sr-only">{{ __('Search') }}</span>
            </button>
        @endif

        {{-- Plugins: navigation_mobile_actions on phones, navigation_footer_actions from md (a notifications bell). --}}
        <div class="flex items-center md:hidden">{{ app('aura')::injectView('navigation_mobile_actions') }}</div>
        @if ($footerActions !== '')
            <div class="hidden items-center md:flex">{!! $footerActions !!}</div>
        @elseif (config('aura.features.notifications'))
            <button type="button" class="{{ $iconButton }}" x-data x-on:click="Livewire.dispatch('openSlideOver', { target: 'notifications', parameters: {} })">
                <x-aura::icon.notifications class="size-[1.125rem]" aria-hidden="true" />
                <span class="sr-only">{{ __('Notifications') }}</span>
            </button>
        @endif

        <x-aura::dropdown width="w-64" contentClasses="p-1 bg-white dark:bg-gray-900 dark:text-gray-200">
            <x-slot:trigger>
                <button type="button" class="flex p-1 aura-radius-control transition-colors duration-150 hover:bg-gray-950/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:hover:bg-white/[0.06]" data-user-menu>
                    <x-aura::avatar :record="$user" size="md" class="flex" />
                    <span class="sr-only">{{ __('Account') }}</span>
                </button>
            </x-slot:trigger>
            <x-slot:content>
                <div class="px-3 pt-2 pb-2.5 mb-1 border-b border-aura-hairline">
                    <p class="text-sm font-medium text-gray-900 truncate dark:text-white">{{ $user->name }}</p>
                    <p class="truncate aura-meta">{{ $user->email }}</p>
                </div>
                @include('aura::navigation.footer-popup')
            </x-slot:content>
        </x-aura::dropdown>
    </div>
</header>
