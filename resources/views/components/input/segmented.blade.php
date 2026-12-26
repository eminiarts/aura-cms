@props([
    // value => label
    'options' => [],
    'label' => '',
    // Alpine expression of the current value, and the statement that sets it ($value is the clicked option).
    'model',
    'change' => null,
    'disabled' => false,
])

{{-- A choice of two to four short options (Alpine). The pressed look comes from .aura-segmented-item in app.css. --}}
<div role="group" aria-label="{{ $label }}" {{ $attributes->class('aura-segmented flex w-full') }}>
    @foreach ($options as $value => $text)
        <button type="button" class="aura-segmented-item grow" @disabled($disabled)
            x-bind:aria-pressed="({{ $model }}) === @js((string) $value) ? 'true' : 'false'"
            x-on:click="{{ $change ? str_replace('$value', "'".e($value)."'", $change) : $model.' = '."'".e($value)."'" }}">{{ $text }}</button>
    @endforeach
</div>
