{{ app('aura')::injectView('breadcrumbs_before') }}

{{-- The trail shows in the top bar (layout/topbar), so it leaves the page as a layout section. The slot has to
     render first: its links name the parent for the phone back link below. --}}
@section('aura-breadcrumbs')
    <nav class="min-w-0" aria-label="Breadcrumb">
        <ol class="flex gap-x-1.5 items-center min-w-0">
            {{ $slot }}
        </ol>
    </nav>
@endsection

@php
    // Set by breadcrumbs.li while the slot rendered; cleared so a later trail starts fresh.
    $parent = request()->attributes->get('aura.breadcrumbs.parent');
    request()->attributes->remove('aura.breadcrumbs.parent');
@endphp

{{-- Phones show a single back link to the trail's parent (14px, above the title) instead of the full trail. --}}
@if ($parent)
<a href="{{ $parent['href'] }}" wire:navigate
    class="inline-flex gap-1 items-center mb-2 -ml-1 max-w-full h-5 text-sm font-medium text-gray-500 aura-radius-small transition-colors duration-150 sm:hidden hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-gray-400 dark:hover:text-white"
    data-breadcrumb-back>
    <x-aura::icon.caret direction="left" class="size-4 shrink-0" />
    <span class="truncate">{!! e($parent['title'], false) !!}</span>
</a>
@endif

{{ app('aura')::injectView('breadcrumbs_after') }}
