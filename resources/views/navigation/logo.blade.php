@php
    $logos = app('aura')::appearanceLogos();
    $compact = $this->compact;
    $alt = $team->name ?? config('app.name', 'Aura CMS');
@endphp

@if ($logos)
    <div class="pr-3 {{ $compact ? 'w-40' : 'w-48' }}">
        @if (isset($logos['logo'], $logos['logo-darkmode']))
            <img src="{{ $logos['logo'] }}" alt="{{ $alt }}" class="object-contain object-left w-full h-10 aura-sidebar-logo">
            <img src="{{ $logos['logo-darkmode'] }}" alt="{{ $alt }}" class="object-contain object-left w-full h-10 aura-sidebar-logo-dark">
        @else
            <img src="{{ $logos['logo'] ?? $logos['logo-darkmode'] }}" alt="{{ $alt }}" class="object-contain object-left w-full h-10">
        @endif
    </div>
@elseif ($team ?? null)
    <span class="text-[13px] truncate aura-sidebar-user-name">{{ $team->name }}</span>
@else
    <div class="{{ $compact ? 'px-2 w-28' : 'pl-3 w-[8.25rem]' }}">
        <x-dynamic-component :component="config('aura.views.logo')" class="w-full {{ $compact ? 'h-8' : 'h-auto' }} {{ $this->sidebarType === 'light' ? 'text-gray-700' : 'text-white' }} {{ $this->sidebarDarkmodeType === 'light' ? 'dark:text-gray-700' : 'dark:text-white' }} fill-current" />
    </div>
@endif
