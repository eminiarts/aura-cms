@php
    $statusPills = [
        'Draft' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400',
        'In Review' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-400',
        'Scheduled' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-400',
        'Published' => 'bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-400',
        'Archived' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-400',
        'Failed' => 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-400',
    ];

    $navBadgeColors = [
        'primary' => 'bg-primary-100 text-primary-700',
        'gray' => 'bg-gray-100 text-gray-700',
        'red' => 'bg-red-100 text-red-700',
        'yellow' => 'bg-yellow-100 text-yellow-700',
        'green' => 'bg-green-100 text-green-700',
        'blue' => 'bg-blue-100 text-blue-700',
        'indigo' => 'bg-indigo-100 text-indigo-700',
        'purple' => 'bg-purple-100 text-purple-700',
        'pink' => 'bg-pink-100 text-pink-700',
    ];
@endphp

<div class="mt-6 aura-card">
    <span class="text-xs font-medium tracking-wide text-gray-400 uppercase">{{ __('Status pills (fields/status-index)') }}</span>
    <div class="flex flex-wrap gap-2 mt-4">
        @foreach ($statusPills as $label => $classes)
            <span class="inline-flex items-center gap-x-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset ring-gray-950/10 dark:ring-aura-edge {{ $classes }}">
                <svg class="size-1.5 shrink-0 fill-current opacity-70" viewBox="0 0 6 6" aria-hidden="true"><circle cx="3" cy="3" r="3" /></svg>
                {{ $label }}
            </span>
        @endforeach
    </div>
    <p class="mt-4 text-xs text-gray-400 dark:text-gray-500">{{ __('One tint recipe for pills, chips, alerts and avatars: the hue\'s 100 fill with its 700 text; in dark the 900 fill at 50% with the 400 text (neutral gray takes gray-800, since gray-900/50 vanishes on the card). Contrast on the neutral grays, light / dark: gray 9.5 / 6.0, yellow 4.6 / 8.6, blue 5.5 / 5.6, green 4.6 / 7.7, purple 5.9 / 5.6, red 5.3 / 5.2.') }}</p>
</div>

<div class="mt-4 aura-card">
    <span class="text-xs font-medium tracking-wide text-gray-400 uppercase">{{ __('Chips (advanced-select, tags)') }}</span>
    <div class="flex flex-wrap gap-2 items-center mt-4">
        <span class="flex items-center px-1 py-1 rounded-full aura-chip">
            <span class="w-6 h-6 rounded-full aura-chip-avatar"></span>
            <span class="px-2 text-sm font-medium">Mara Voss</span>
        </span>
        <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full aura-chip">Science Fiction</span>
        <span class="inline-flex gap-1 items-center py-0.5 pr-2 pl-2 text-xs font-medium leading-4 rounded-full aura-chip-primary">
            Drama
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4 aura-chip-remove" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 5.293a1 1 0 011.414 0L10 8.586l3.293-3.293a1 1 0 111.414 1.414L11.414 10l3.293 3.293a1 1 0 01-1.414 1.414L10 11.414l-3.293 3.293a1 1 0 01-1.414-1.414L8.586 10 5.293 6.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
        </span>
    </div>
    <p class="mt-4 text-xs text-gray-400 dark:text-gray-500">{{ __('.aura-chip: the selected entries on view and index pages, the neutral status pill colours. .aura-chip-primary: the chips inside the edit field. Both follow the tint recipe: 100 fill and 700 text, in dark 900/50 fill and 400 text (gray-800 for the neutral chip).') }}</p>
</div>

<div class="mt-4 aura-card">
    <span class="text-xs font-medium tracking-wide text-gray-400 uppercase">{{ __('Sidebar badges (navigation/item, light-sidebar color map)') }}</span>
    <div class="flex flex-wrap gap-2 mt-4">
        @foreach ($navBadgeColors as $color => $classes)
            <span class="inline-flex items-center justify-center rounded-full px-1.5 py-0.5 min-w-[1.25rem] text-xs font-medium tabular-nums {{ $classes }}">{{ $color }}</span>
        @endforeach
    </div>
</div>

<div class="mt-4 aura-card">
    <span class="text-xs font-medium tracking-wide text-gray-400 uppercase">{{ __('Trend pills (dashboard/stats)') }}</span>
    <div class="flex flex-wrap gap-2 items-center mt-4">
        <span class="inline-flex items-center gap-0.5 rounded-full bg-green-100 dark:bg-green-900/50 px-2 py-0.5 text-xs font-medium text-green-700 dark:text-green-400">
            <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7" /></svg>
            12%
        </span>
        <span class="inline-flex items-center gap-0.5 rounded-full bg-red-100 dark:bg-red-900/50 px-2 py-0.5 text-xs font-medium text-red-700 dark:text-red-400">
            <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M19 12l-7 7-7-7" /></svg>
            4%
        </span>
        <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-800 px-2 py-0.5 text-xs font-medium text-gray-700 dark:text-gray-400">neutral</span>
    </div>
</div>
