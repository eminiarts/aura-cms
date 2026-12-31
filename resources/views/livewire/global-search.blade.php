<div>
    @if (config('aura.features.global_search'))
        <style>
            .search-list-icon svg {
                width: 1.5rem;
                height: 1.5rem;
            }
        </style>
        <div x-show="show" x-data="{
            loading: false,
            show: false,

            search: @entangle('search').live,

            selectedIndex: -1,

            visitedPages: [],

            init() {
                this.$refs.searchContainer.style.display = 'block';
                this.loadVisitedPages();

                this.$watch(() => this.search, () => {
                    this.selectedIndex = 0;
                    this.$refs.results.scrollTop = 0;
                });
            },

            loadVisitedPages() {
                const key = 'visitedPages';
                this.visitedPages = JSON.parse(localStorage.getItem(key)) || [];
            },

            openSearch($event) {
                if ($event.target?.closest?.('input, textarea, select, [contenteditable]')) return

                $event.preventDefault();
                this.show = !this.show;
                if (this.show) {
                    this.$nextTick(() => this.$refs.searchField.focus());
                }
            },
            closeSearch() {
                this.show = false;
            },

            escapeSearch() {
                if (this.search !== '') {
                    this.search = '';
                    this.selectedIndex = -1;
                } else {
                    this.selectedIndex = -1;
                    this.show = false;
                }
            },

            items() {
                const list = this.search ? this.$refs.searchList : this.$refs.commandList;
                return list?.querySelectorAll('.select-item') ?? [];
            },

            moveSelection(step) {
                const items = this.items();
                if (!items.length) return;

                if (this.selectedIndex < 0) {
                    this.selectedIndex = step > 0 ? 0 : items.length - 1;
                } else {
                    this.selectedIndex = (this.selectedIndex + step + items.length) % items.length;
                }
                items[this.selectedIndex].scrollIntoView({ block: 'nearest' });
            },

            openSelectedResult() {
                this.items()[this.selectedIndex]?.querySelector('a')?.click();
            },

            openBookmark(index) {
                this.$refs.commandList?.querySelectorAll('.bookmark-item')[index - 1]?.querySelector('a')?.click();
            },

        }" x-ref="searchContainer" style="display: none;" @search.window="openSearch($event)"
            @keydown.window.slash="openSearch($event)"
            @keydown.window.cmd.k="openSearch($event)"
            @keydown.window.ctrl.k="openSearch($event)"
            @keydown.escape.window="escapeSearch()"
            @keydown.cmd.1.prevent="openBookmark(1)" @keydown.cmd.2.prevent="openBookmark(2)" @keydown.cmd.3.prevent="openBookmark(3)" @keydown.cmd.4.prevent="openBookmark(4)" @keydown.cmd.5.prevent="openBookmark(5)" @keydown.cmd.6.prevent="openBookmark(6)" @keydown.cmd.7.prevent="openBookmark(7)" @keydown.cmd.8.prevent="openBookmark(8)" @keydown.cmd.9.prevent="openBookmark(9)">
            <div class="fixed inset-0 z-30">
                <div class="absolute inset-0 backdrop-blur-sm bg-black/10 dark:bg-black/20"></div>
                <div class="flex absolute inset-0 justify-center items-center">
                    <div class="aura-search-panel aura-radius-panel flex flex-col overflow-hidden p-0 mx-5 w-full max-w-2xl bg-white ring-1 shadow-xl ring-gray-950/10 dark:bg-gray-800 dark:ring-aura-edge" style="max-height: calc(100dvh - 2rem)" @click.away="closeSearch()">
                        <div class="flex items-center shrink-0">
                            <div class="px-3">
                                <x-aura::icon.search width="24" height="24" aria-hidden="true" />
                            </div>

                            <input x-model.debounce.300ms="search" x-ref="searchField" class="py-4 px-2 focus:outline-none relative block w-full rounded-none bg-transparent focus:z-10 focus:border-0 focus:!border-none sm:text-sm [&::-webkit-search-cancel-button]:hidden" style="border: none; box-shadow: none;" aria-autocomplete="list" aria-label="{{ __('Search') }}" id="docsearch-input" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" placeholder="{{ __('Search') }}" maxlength="64" type="search"

                                   @keydown.arrow-up.prevent="moveSelection(-1)"
                                   @keydown.arrow-down.prevent="moveSelection(1)"
                                   @keydown.enter.prevent="openSelectedResult()">

                            <div class="relative mx-3 w-6 h-6">

                                <span wire:loading.remove @click="closeSearch()" class="cursor-pointer text-[10px] text-gray-400 lowercase bg-white shadow-lg aura-radius-control border border-gray-100 dark:text-gray-400 dark:bg-white/5 dark:border-aura-edge w-6 h-6 flex items-center justify-center">esc</span>

                                <div wire:loading class="absolute top-0 right-0 w-6">
                                    <div role="status" class="mx-auto w-full">
                                        <svg aria-hidden="true" class="w-6 h-6 text-gray-200 animate-spin dark:text-gray-600 fill-primary-500" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor" />
                                            <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentFill" />
                                        </svg>
                                        <span class="sr-only">Loading…</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div x-ref="results" class="min-h-0 overflow-y-auto p-2 border-t border-gray-950/10 dark:border-aura-hairline">
                            <div>

                                {{-- Alpine template if $refs.searchField input length is 0 --}}

                                <template x-if="!search || search == ''">
                                    <div>
                                        <div class="px-2 py-1 text-xs font-semibold text-gray-700 dark:text-gray-200 heading-item">
                                            {{ __('Last visited pages') }}
                                        </div>

                                        <ul x-ref="commandList">

                                            <template x-for="(page, index) in visitedPages" :key="'search-item-' + index">
                                                <li class="flex px-2 py-2 aura-radius-control cursor-pointer select-item"
                                                    :class="{'bg-gray-100 dark:bg-white/10': index === selectedIndex, 'hover:bg-gray-50 dark:hover:bg-white/5': index != selectedIndex }">
                                                    <div class="flex justify-center items-center mr-3 rounded-full search-list-icon text-gray-500 dark:text-gray-400 shrink-0">
                                                        {{-- SVG Icon Circle --}}
                                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path>
                                                        </svg>
                                                    </div>

                                                    <div class="overflow-hidden flex-1 whitespace-nowrap text-ellipsis">
                                                        <a class="block overflow-hidden text-ellipsis" :href="page.url" x-text="page.title"></a>
                                                    </div>
                                                </li>
                                            </template>

                                            @if(count($this->bookmarks) > 0)
                                                <div class="px-2 py-1 text-xs font-semibold text-gray-700 dark:text-gray-200 heading-item">
                                                    {{ __('Bookmarks') }}
                                                </div>
                                            @endif

                                            @foreach ($this->bookmarks as $key => $bookmark)
                                                <li class="flex px-2 py-2 aura-radius-control cursor-pointer bookmark-item select-item focus:bg-gray-100 dark:focus:bg-white/10"
                                                    :class="{'bg-gray-100 dark:bg-white/10': visitedPages.length + {{ $key }} === selectedIndex, 'hover:bg-gray-50 dark:hover:bg-white/5': visitedPages.length + {{ $key }} != selectedIndex }">
                                                    <div class="flex justify-center items-center mr-3 rounded-full search-list-icon text-gray-500 dark:text-gray-400 shrink-0">
                                                        {{-- SVG Icon Circle --}}
                                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path>
                                                        </svg>
                                                    </div>

                                                    <div class="overflow-hidden flex-1 whitespace-nowrap text-ellipsis">
                                                        <a class="block overflow-hidden text-ellipsis" href="{{ $bookmark['url'] }}">{{ $bookmark['title'] }}</a>
                                                    </div>

                                                    @if ($key < 10)
                                                        <div>
                                                            <span class="flex-none ml-3 text-xs font-semibold opacity-50 select-none"><kbd class="font-sans">⌘</kbd><kbd class="font-sans">{{ $key + 1 }}</kbd></span>
                                                        </div>
                                                    @endif
                                                </li>
                                            @endforeach



                                        </ul>

                                    </div>
                                </template>


                                <ul class="mt-0" x-ref="searchList" wire:key="searchList">

                                    @php
                                        $i = 0;
                                    @endphp
                                    @forelse($this->searchResults as $key => $group)
                                        <div class="px-2 py-1 text-xs font-semibold text-gray-700 dark:text-gray-200 heading-item">{{ $key ?? 'Other' }}</div>

                                        @foreach ($group as $key => $result)
                                            <li
                                                class="flex px-2 py-2 aura-radius-control cursor-default select-none focus:bg-gray-100 dark:focus:bg-white/10 select-item" role="option" :aria-selected="{{ $i }} === selectedIndex" tabindex="-1"
                                                wire:key="search-result-{{ $i }}"
                                                :class="{'bg-gray-100 dark:bg-white/10': {{ $i }} === selectedIndex, 'hover:bg-gray-50 dark:hover:bg-white/5': {{ $i }} != selectedIndex }">

                                                <div class="flex justify-center items-center mr-3 rounded-full search-list-icon text-gray-500 dark:text-gray-400 shrink-0">
                                                    {{-- SVG Icon Circle --}}
                                                    {!! $result->getIcon() !!}
                                                </div>

                                                <div class="overflow-hidden flex-1 whitespace-nowrap text-ellipsis">
                                                    <a class="block overflow-hidden text-ellipsis" href="{{ $result['view_url'] }}">
                                                        #{{ $result->id }} {{ $result->title() }}
                                                    </a>
                                                </div>

                                                <div>
                                                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $result->getType()  }}</span>
                                                </div>

                                            </li>
                                            @php
                                                $i++;
                                            @endphp
                                        @endforeach

                                    @empty
                                        @if (filled($search))
                                            <li class="flex px-2 py-2 text-center text-gray-600 cursor-default select-none">
                                                No results
                                            </li>
                                        @endif
                                    @endforelse


                                </ul>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
