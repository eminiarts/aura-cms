@props(['media', 'cols' => 'full'])

{{-- Unboxed strip: hairline title with the link to the library, then one row of square thumbnails with their filenames. --}}
<div {{ $attributes->merge(['class' => 'col-span-12 min-w-0']) }} data-dashboard-media>
    <div class="flex gap-4 justify-between items-baseline pb-2 border-b border-gray-200 dark:border-aura-hairline">
        <h2 class="aura-section-title">{{ __('Recent uploads') }}</h2>
        <a href="{{ route('aura.attachment.index') }}" wire:navigate
            class="inline-flex shrink-0 gap-1 items-center text-sm font-medium whitespace-nowrap aura-radius-control transition-colors duration-150 text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
            {{-- The attachments page: "Files" beside a media library plugin's own page, else the media library. --}}
            {{ Route::has('aura.media-library.index') ? __('All files') : __('Media library') }}
            <x-aura::icon.caret direction="right" class="size-4" />
        </a>
    </div>

    {{-- From sm the tiles keep about 88px whatever column they sit in (the dashboard's wide column or full width).
         One row: tiles that would wrap get a zero-height row and are clipped (the 2px padding keeps focus rings).
         Thumbnails are 3:2, the shape of a photo or a screenshot. --}}
    <div class="grid grid-cols-4 grid-rows-[auto] auto-rows-[0] gap-x-3 gap-y-0 overflow-hidden p-0.5 -m-0.5 mt-3.5 sm:grid-cols-[repeat(auto-fill,minmax(5.5rem,1fr))]">
        @foreach ($media as $file)
            {{-- The tile, then its filename on one line (truncated, the full name in the tooltip), so two PDFs read apart. --}}
            <a href="{{ $file->viewUrl() ?? route('aura.attachment.index') }}" wire:navigate title="{{ $file->name }}"
                class="block overflow-hidden min-w-0 min-h-0 aura-radius-control group focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" data-dashboard-media-tile>
                <span class="block overflow-hidden relative aura-radius-control" style="aspect-ratio: 3 / 2">
                    @if ($file->isImage())
                        <img src="{{ $file->path('thumbnail') }}" alt="" loading="lazy" class="object-cover w-full h-full" />
                    @else
                        <span class="flex flex-col gap-1 justify-center items-center w-full h-full bg-gray-100 dark:bg-gray-800">
                            <svg class="w-5 h-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path d="M14 2.5V7C14 7.55228 14.4477 8 15 8H19.5" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M19.5 8.5V17C19.5 19.2091 19.2091 21.5 16 21.5H8C4.79086 21.5 4.5 19.2091 4.5 17V7C4.5 4.79086 4.79086 2.5 8 2.5H13.5L19.5 8.5Z" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span class="px-1 text-[10px] font-medium text-gray-500 dark:text-gray-400 truncate max-w-full">{{ $file->readable_mime_type }}</span>
                        </span>
                    @endif
                    {{-- The media library's tile edge (.aura-tile-ring, --aura-edge), drawn inside above the thumbnail,
                         so a file tile keeps a visible 1px edge on the dark canvas too. --}}
                    <span class="aura-tile-ring" aria-hidden="true"></span>
                </span>
                <span class="block mt-1.5 text-xs leading-4 text-gray-600 truncate transition-colors duration-150 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-white" data-dashboard-media-name>{{ $file->name }}</span>
            </a>
        @endforeach
    </div>
</div>
