<x-aura::fields.wrapper :field="$field">
    {{-- Same type size, padding, ring, radius and focus ring as the text input (components/input). --}}
    <textarea wire:model="form.fields.{{ optional($field)['slug'] }}" @if ($errors->has('form.fields.'.$field['slug'])) aria-invalid="true" @endif rows="{{ $field['rows'] ?? '4' }}" name="post_fields_{{ optional($field)['slug'] }}" id="post_fields_{{ optional($field)['slug'] }}" class="aura-field block px-3 py-2 w-full text-base appearance-none sm:text-sm" autocomplete="{{ optional($field)['autocomplete'] ?? '' }}" @disabled($field['field']->isDisabled($form, $field))></textarea>
</x-aura::fields.wrapper>
