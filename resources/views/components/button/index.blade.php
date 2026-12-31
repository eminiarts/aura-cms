@props([
  'permission' => false,
  'id' => null,
  'route'=> null,
  'href' => null,
  'compact' => false,
  'block' => false,
  'size' => 'base',
  'class' => 'aura-btn-primary aura-button-solid shadow-button focus-visible:ring-primary-500',
  'type' => 'button',
  'navigate' => true,
  'disabled' => false,
])

@php

if ($block) {
  $class = 'flex w-full' . ' ' . $class;
} else {
  $class = 'inline-flex' . ' ' . $class;
}

// The height comes from .aura-control-* (--aura-control-height-*), shared with inputs and selects;
// a size sets horizontal padding, gap and text. icon-xs and icon are square, icon-only.
$sizes = [
  'icon-xs' => 'aura-control-xs aura-control-square text-xs font-medium',
  'icon' => 'aura-control-base aura-control-square text-sm font-medium',
  'xs' => 'aura-control-xs gap-1.5 px-2.5 text-xs font-medium',
  'sm' => 'aura-control-sm gap-1.5 px-3 text-sm font-medium',
  'base' => 'aura-control-base gap-2 px-3.5 text-sm font-medium',
  'lg' => 'aura-control-lg gap-2 px-4 text-sm font-medium',
  'xl' => 'aura-control-xl gap-2.5 px-5 text-base font-medium',
];
$iconSizes = [
  'icon-xs' => 'size-3.5',
  'icon' => 'size-4',
  'xs' => 'size-3.5',
  'sm' => 'size-4',
  'base' => 'size-4',
  'lg' => 'size-4',
  'xl' => 'size-5',
];

if (!isset($sizes[$size])) {
  $size = 'base';
}

// The disabled look comes from .aura-button:disabled / [aria-disabled] in app.css.
$disabledClass = $disabled ? 'cursor-not-allowed pointer-events-none' : '';
$class .= ' ' . $disabledClass;

$sharedClass = ' aura-button relative items-center justify-center whitespace-nowrap select-none transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 ';

@endphp


@if(isset($href))
<a
  @if(isset($id)) id="{{ $id }}" @endif
  tabindex="{{ $disabled ? '-1' : ($attributes->has('tabindex') ? $attributes->get('tabindex') : '0') }}"
  href="{{ $disabled ? '#' : $href }}"
  @if($navigate && !$disabled) wire:navigate @endif
  {{$attributes->except('tabindex')->merge([
    'class' => $class . $sharedClass . $sizes[$size],
  ])}}
  @if($disabled) aria-disabled="true" @endif
>
  @if ($icon ?? false)
    <span class="inline-flex items-center justify-center shrink-0 -ml-0.5 [&_svg]:size-full {{ $iconSizes[$size] }}">
      {{ $icon }}
    </span>
  @endif
  {{ $slot }}
</a>
@else
<button
  @if(isset($id)) id="{{ $id }}" @endif
  tabindex="{{ $disabled ? '-1' : ($attributes->has('tabindex') ? $attributes->get('tabindex') : '0') }}"
  type="{{ $type }}"
  {{$attributes->except('tabindex')->merge([
    'class' => $class . $sharedClass . $sizes[$size],
  ])}}
  @if($disabled) disabled aria-disabled="true" @endif
>
  @if ($icon ?? false)
    <span class="inline-flex items-center justify-center shrink-0 -ml-0.5 [&_svg]:size-full {{ $iconSizes[$size] }}">
      {{ $icon }}
    </span>
  @endif
  {{ $slot }}
</button>
@endif
