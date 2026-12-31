<x-aura::fields.wrapper :field="$field" wire:ignore>
    <div
        @if($field['disabled'] ?? false)
            class="bg-gray-50 text-gray-500 aura-radius-control cursor-not-allowed dark:bg-white/5 dark:text-gray-400"
        @endif
    >
    <div
        @if($field['disabled'] ?? false)
            class="pointer-events-none"
        @endif
    >

        <div x-data="{
            init() {
                let quill = new window.Quill(this.$refs.quill, {
                    theme: 'snow',
                    readOnly: @json($field['disabled'] ?? false)
                });

                quill.on('text-change', function() {
                    $wire.$set('form.fields.{{ optional($field)['slug'] }}', quill.root.innerHTML);
                });

                // Fix: Use a proper JavaScript expression for $watch
                $watch('disabled', value => {
                    quill.enable(!value);
                });
            },
            disabled: @json($field['disabled'] ?? false)
        }" x-ref="quill">
            {!! \Aura\Base\Fields\Wysiwyg::sanitize($this->form['fields'][$field['slug']] ?? '') !!}
        </div>
    </div>
    </div>
</x-aura::fields.wrapper>

@assets
    {{ app('aura')::viteLib('resources/js/quill.js') }}
@endassets
