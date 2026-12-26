@aware(['model', 'form', 'mode'])



@php
    // Create md5 hash of the field array
    $fieldHash = md5(json_encode($field));

@endphp

{{-- @dump($field['fields']) --}}

<div
    x-data="{
        selectedId: 'tab-1',
        currentIndex: 0,
        totalTabs: {{ count($field['fields'] ?? []) }},
        init() {
            // Set the first available tab on the page on page load.
            this.$nextTick(() => this.select(this.$id('tab', 0)))
        },
        select(id, index) {
            this.selectedId = id;
            window.dispatchEvent(new Event('resize'));

            if (index !== undefined){
                this.currentIndex = index;
            }
        },
        isSelected(id) {
            return this.selectedId === id
        },
    }"
    x-id="['tab']"
    class="px-2 mx-0 mt-0 w-full"
>

    <ul
        x-ref="tablist"
        @keydown.right.prevent.stop="$focus.wrap().next()"
        @keydown.home.prevent.stop="$focus.first()"
        @keydown.page-up.prevent.stop="$focus.first()"
        @keydown.left.prevent.stop="$focus.wrap().prev()"
        @keydown.end.prevent.stop="$focus.last()"
        @keydown.page-down.prevent.stop="$focus.last()"
        role="tablist"
        class="flex gap-x-6 items-stretch px-0 pt-3 mx-0 -mb-px"
    >
        {{-- One bar for view and edit: the hairline spans the content width, the first label starts at the
             content edge (title, cards) and the active underline sits under the label only. --}}
        @foreach(collect($field['fields'] ?? []) as $key => $tab)
        {{-- if there are no fields, continue --}}
        @if(!optional($tab)['fields'] || !count($tab['fields']))
            @continue
        @endif

        @php
            $tabHasErrors = false;

            foreach($tab['fields'] as $tabField) {
                if($errors->has('form.fields.' . $tabField['slug'])) {
                    $tabHasErrors = true;
                }
            }
        @endphp

        @checkCondition($this->model ?? $model, $tab, $this->form)
            <li >
                <button
                    :id="$id('tab', {{ $key }})"
                    @click="select($el.id, {{ $key }})"
                    @mousedown.prevent
                    @focus="select($el.id, {{ $key }})"
                    type="button"
                    :tabindex="isSelected($el.id) ? 0 : -1"
                    :aria-selected="isSelected($el.id)"
                    :class="isSelected($el.id) && 'aura-tab-active'"
                    class="inline-flex pb-2.5 text-sm font-medium whitespace-nowrap border-b-2 aura-tab {{ $tabHasErrors ? 'aura-tab-error' : '' }} {{ optional($tab)['tone'] === 'danger' ? '!text-red-600 dark:!text-red-400 aria-selected:!border-red-600 dark:aria-selected:!border-red-400' : '' }}"
                    role="tab"
                >
                    <span class="tab">{{ __($tab['name']) }}</span>
                    @if($tabHasErrors)
                        <x-aura::icon icon="exclamation" size="sm" class="ml-2" />
                    @endif

                </button>
            </li>
        @endcheckCondition
        @endforeach
    </ul>
    <div role="tabpanels" class="border-t border-aura-hairline">
        @foreach($field['fields'] ?? [] as $key => $field)
        <x-aura::fields.conditions :field="$field" :model="$model">
            <section
                x-show="isSelected($id('tab', {{ $key }}))"
                :aria-labelledby="$id('tab', {{ $key }})"
                role="tabpanel"
                class="py-4 w-full"
            >
                <x-dynamic-component :component="$field['field']->edit()" :field="$field" :form="$form" />
            </section>
        </x-aura::fields.conditions>
        @endforeach
    </div>
</div>
