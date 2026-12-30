<div class="aura-sidebar aura-sidebar-size-{{ $this->sidebarSize }} aura-sidebar-type-{{ $this->sidebarType }} aura-darkmode-type-{{ $this->darkmodeType }}
        aura-sidebar-darkmode-type-{{ $this->sidebarDarkmodeType }}
        @if($this->sidebarType == 'light')
            light
        @endif
        ">
    <style>
        @media screen and (max-width: 767.98px) {
            .mobile-load-hidden {
                display: none !important;
            }
        }
    </style>

    {{-- wire:ignore.self: a navigation re-render must not reset the Alpine state from the server attribute. --}}
    <div
            wire:ignore.self
            x-on:aura-toggle-sidebar.window="toggleSidebar()"
            x-data="{
        sidebarToggled: {{ $this->sidebarToggled ? 'true' : 'false' }},
        {{-- The drawer below md is a separate, client-only state: it starts closed on every load and navigation.
             matchMedia follows the CSS breakpoint; innerWidth grows when a page overflows on a phone. --}}
        isMobile() {
            return window.matchMedia('(max-width: 767.98px)').matches;
        },
        init() {
            if (this.isMobile()) {
                this.sidebarToggled = false;
            }

            this.$nextTick(() => {
                document.querySelectorAll('.mobile-load-hidden').forEach((el) => {
                    el.classList.remove('mobile-load-hidden');
                });
            });
        },
        toggleSidebar: async function() {
            if (this.isMobile()) {
                this.sidebarToggled = !this.sidebarToggled;
            } else {
                const next = !this.sidebarToggled;
                await $wire.toggleSidebar();
                this.sidebarToggled = next;
            }
        }
    }">

        {{-- Phones: the page behind the open drawer, a tap closes it. --}}
        <div x-show="sidebarToggled && isMobile()" x-cloak x-transition.opacity x-on:click="sidebarToggled = false" class="fixed inset-0 z-30 bg-gray-950/40 md:hidden"></div>

        <div
            wire:ignore.self
            class="relative mobile-load-hidden overflow-x-visible flex-shrink-0 aura-navigation {{ $this->sidebarToggled ? 'open-sidebar' : 'closed-sidebar' }}"

            x-bind:class="{
                'open-sidebar': sidebarToggled,
                'closed-sidebar': !sidebarToggled,
            }"
        >
            <div
                wire:ignore.self
                class="aura-sidebar-bg"
            >

                <div class="flex overflow-y-auto overflow-x-visible flex-col flex-1 px-0 pt-0 pb-5 space-y-1 aura-sidebar-scrollbar">

                    {{-- The workspace: the team with its menu, or the app's logo without teams. A logo from the
                         Appearance page stands for either. --}}
                    <div class="flex sticky top-0 z-[1] items-center px-3 h-12 shrink-0 aura-sidebar-header">
                        @php
                            $hasLogo = isset($this->settings['logo'][0]) || isset($this->settings['logo-darkmode'][0]);
                            $team = config('aura.teams') ? Auth::user()->currentTeam : null;
                        @endphp

                        @if ($team)
                            <x-aura::navigation.team-switcher placement="bottom-start">
                                <x-slot:title>
                                    <span class="flex gap-2 items-center min-w-0">
                                        <span @class(['shrink-0', 'show-collapsed' => $hasLogo])>
                                            <x-aura::avatar :record="$team" size="sm" class="flex" />
                                        </span>
                                        @if ($hasLogo)
                                            <span class="hide-collapsed">@include('aura::navigation.logo')</span>
                                            <span class="sr-only">{{ $team->name }}</span>
                                        @else
                                            <span class="text-[13px] truncate hide-collapsed aura-sidebar-user-name">{{ $team->name }}</span>
                                        @endif
                                    </span>
                                </x-slot:title>

                                @include('aura::navigation.team-popup')
                            </x-aura::navigation.team-switcher>
                        @else
                            <a href="{{ route('aura.dashboard') }}" wire:navigate class="hide-collapsed">@include('aura::navigation.logo')</a>
                        @endif
                    </div>

                    <div class="flex flex-col px-3 space-y-1">

                        @includeIf('navigation.before')

                        @include('aura::navigation.index')

                        @includeIf('navigation.after')

                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
