@props([
    'header' => null,
    'sidebar' => null,
    // A page that draws its own frame (toolbar, side panels) passes flush: true, e.g.
    // ->layout('aura::components.layout.app', ['flush' => true]). Its slot then fills the area
    // under the top bar edge to edge, without the panel, its padding and the version line.
    'flush' => false,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $settings = app('aura')::getOption('settings');
        $appSettings = app('aura')::options();
    @endphp

    @php($pageTitle = trim(strip_tags($__env->yieldContent('title'))))

    {{-- Section content is escaped when it is filled (@section('title', $x), {{ }}), so keep its entities as they are. --}}
    <title>@if ($pageTitle !== ''){!! e($pageTitle, false) !!} • @endif{{ $appSettings['app_name'] ?? 'Aura CMS' }}</title>

    @include('aura::components.layout.favicon')

    @livewireStyles

    @auraStyles
</head>
<body class="overflow-hidden antialiased text-gray-900 aura-canvas dark:text-gray-100">

<div
    x-data="aura"
    @keydown.window.slash="$dispatch('search')"
    @keydown.window.prevent.cmd.k="$dispatch('search')"
    @keydown.window.escape="closeSearch()"
    @inset-sidebar.window="insetSidebar(event)"
    class="flex overflow-hidden flex-col items-stretch h-screen md:flex-row"
>


    @if(auth()->check())
        {{-- config aura.views.navigation: an application view that replaces Aura's sidebar. --}}
        @if (config('aura.views.navigation'))
            @include(config('aura.views.navigation'))
        @else
            <livewire:aura::navigation/>
        @endif
    @else
        <x-aura::navigation.guest/>
    @endif


    {{-- A view that replaces the sidebar brings its own search and user menu, so it gets no top bar. --}}
    @php($hasTopbar = auth()->check() && ! config('aura.views.navigation'))

    <div @class(['flex flex-col flex-1 min-w-0 min-h-0 aura-content', 'aura-content-inset' => ! $flush])>

        @if ($hasTopbar)
            @include('aura::components.layout.topbar')
        @endif

        @if (app()->environment('local') && ! app('aura')::assetsAreCurrent())
            <div class="p-4 text-xs text-red-800 bg-red-100" role="alert">
                <p>{{ __('The published assets are not up-to-date with the installed version. To update, run:') }}</p>
                <div class="flex flex-wrap gap-3 items-center mt-2">
                    <code class="font-bold">php artisan aura:publish</code>
                    @auth
                        <form method="POST" action="{{ route('aura.assets.publish') }}">
                            @csrf
                            <x-aura::button.border type="submit" size="xs">
                                {{ __('Publish assets') }}
                            </x-aura::button.border>
                        </form>
                    @endauth
                </div>
                @if (session('aura.assets-publish-error'))
                    <p class="mt-2">{{ session('aura.assets-publish-error') }}</p>
                @endif
            </div>
        @endif


        @if ($flush)
            <div class="flex flex-col flex-1 bg-white border-t border-aura-hairline dark:bg-gray-900" style="min-height: 0">
                {{ $slot }}
            </div>
        @else
            <main class="aura-shell-panel">
                <div class="p-5 md:p-8">
                    @if (! $hasTopbar && $__env->hasSection('aura-breadcrumbs'))
                        <div class="hidden mb-6 sm:block">@yield('aura-breadcrumbs')</div>
                    @endif
                    {{ $slot }}
                </div>
                <div class="flex justify-end px-8 pb-8">
                    @include('aura::components.layout.aura-version')
                </div>
            </main>
        @endif
    </div>

    @if($sidebar)
        <x-aura::sidebar>
            {{ $sidebar  }}
        </x-aura::sidebar>
    @endif

    @yield('sidebar')

    @if(config('aura.features.global_search'))
        <livewire:aura::global-search/>
    @endif
</div>

@stack('modals')



<x-aura::notification/>

@if(config('aura.features.notifications'))
<livewire:aura::notifications/>
@endif

@livewire('aura::modals')


@auraScripts
@livewireScripts

</body>
</html>
