<div class="flex flex-col aura-layout-grid">
    @foreach ($specimens as $group => $fields)
        <section class="aura-card">
            <h2 class="mb-2 aura-section-title">{{ $group }}</h2>
            <div class="flex flex-wrap items-start -mx-4">
                @foreach ($fields as $field)
                    <x-dynamic-component :component="$field['field']->edit()" :field="$field" :form="$form" />
                @endforeach
            </div>
        </section>
    @endforeach
</div>
