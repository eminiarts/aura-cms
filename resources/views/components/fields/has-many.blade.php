@checkCondition($this->model, $field, $this->form)
    {{-- px-2, the section gutter (panels, tabs): the list's own cell padding insets its rows, so the
         list lines up with the tab bar and section titles instead of sitting 8px further in. --}}
    <div data-aura-field="{{ $field['slug'] }}" class="w-full px-2 {{ $field['style']['class'] ?? '' }}">
        @php
            unset($field['relation']);
            unset($field['conditional_logic']);
            $defaultSettings = [
                'filters' => false,
                'global_filters' => false,
                'header_before' => false,
                'header_after' => false,
                'settings' => false,
                'search' => false,
                'selectable' => false,
                // A related list is a list, also for resources whose index opens on a board; table_settings may say otherwise.
                'default_view' => 'list',
            ];

            $related = app($field['resource']);
            if ($foreignKey = $field['foreign_key'] ?? null) {
                if ($createUrl = $related->createUrl()) {
                    $id = $this->model->getKey();
                    $selection = $related->fieldClassBySlug($foreignKey) instanceof \Aura\Base\Fields\BelongsTo ? $id : [$id];
                    $defaultSettings['create_url'] = url()->query($createUrl, [$foreignKey => $selection]);
                }
            }

            $mergedSettings = array_merge($defaultSettings, $field['table_settings'] ?? []);
        @endphp

        <livewire:aura::table
            :model="$related"
            :field="$field"
            :settings="$mergedSettings"
            :parent="$this->model"
            :disabled="true"
            />
    </div>
@endcheckCondition
