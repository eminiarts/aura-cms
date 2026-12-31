@props([
  'size' => 'base',
  'navigate' => true,
  'disabled' => false
])
{{-- Deprecated alias of button.danger, kept until after 1.0. --}}
<x-aura::button.danger
  :navigate="$navigate"
  size="{{ $size }}"
  :disabled="$disabled"
  {{ $attributes }}
>
  @if ($icon ?? false)
    <x-slot:icon>
      {{ $icon }}
    </x-slot>
  @endif
  {{ $slot }}
</x-aura::button.danger>
