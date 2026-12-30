{{-- Titles arrive escaped from title="{{ }}" attributes and raw from :title bindings: escape without double-encoding. --}}
@props([
'href' => null,
'title',
'icon' => 'arrow-right',
'iconClass' => '',
'backTitle' => null,
])

@php
// A quiet trail: 13px medium, links gray-500 (gray-900 on hover), the current page gray-700, so the
// page title below stays the loudest line. Icons are 16px and take the text color; the separator is
// a single leg of the Λ caret, 14px, gray-300. A passed iconClass still sizes an icon.
$isSeparator = $icon === 'arrow-right';

if (! $iconClass) {
    $iconClass = $isSeparator ? 'w-3.5 h-3.5' : 'w-4 h-4';
}

$iconWrapper = 'flex shrink-0 '.($isSeparator ? 'text-gray-300 dark:text-gray-600' : '');

// The home crumb names the workspace: the team, or the app without teams.
$isHome = $icon === 'dashboard' && (string) $title === '';

// The trail's last titled link is the page's parent: the breadcrumbs wrapper (rendered after its
// slot) turns it into the phone back link. The home icon has no title and never becomes the parent.
// backTitle names the link differently on phones (an edit page says "Task", not the record title the H1 repeats).
if ($href && (string) $title !== '') {
    request()->attributes->set('aura.breadcrumbs.parent', ['href' => $href, 'title' => $backTitle ?? $title]);
}
@endphp

<li class="inline-flex items-center gap-x-1.5 min-w-0">
    @if($href)
    <a href="{{ $href }}"
        class="inline-flex items-center gap-x-1.5 min-w-0 whitespace-nowrap text-[13px] font-medium leading-5 text-gray-500 aura-radius-small transition-colors duration-150 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-gray-400 dark:hover:text-white">
        @if ($isHome)
            {{ (config('aura.teams') ? auth()->user()?->currentTeam?->name : null) ?? (app('aura')::options()['app_name'] ?? 'Aura CMS') }}
        @elseif ($isSeparator)
            <span class="{{ $iconWrapper }}" aria-hidden="true">
                <svg class="{{ $iconClass }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="butt"><path d="M5.5 12.3 10.5 3.7" /></svg>
            </span>
        @else
            <x-aura::icon :icon="$icon" size="xs" :iconClass="$iconClass" :class="$iconWrapper" />
        @endif
        <span class="truncate">{!! e($title, false) !!}</span>
    </a>
    @else
    <div class="inline-flex items-center gap-x-1.5 min-w-0" aria-current="page">
        @if ($isSeparator)
            <span class="{{ $iconWrapper }}" aria-hidden="true">
                <svg class="{{ $iconClass }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="butt"><path d="M5.5 12.3 10.5 3.7" /></svg>
            </span>
        @else
            <x-aura::icon :icon="$icon" size="xs" :iconClass="$iconClass" :class="$iconWrapper" />
        @endif
        <span class="text-[13px] font-medium leading-5 text-gray-900 truncate dark:text-white">{!! e($title, false) !!}</span>
    </div>
    @endif
</li>
