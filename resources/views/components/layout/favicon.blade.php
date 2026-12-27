@php
    $light = config('aura.theme.app-favicon');
    $dark = config('aura.theme.app-favicon-darkmode');
    $favicon = $light ?: $dark ?: asset('vendor/aura/public/favicon-32x32.png');
    $darkFavicon = $dark ?: $light ?: asset('vendor/aura/public/favicon-darkmode-32x32.png');
@endphp

<link rel="icon" href="{{ $favicon }}" id="favicon">
@if ($darkFavicon !== $favicon)
    <link rel="icon" href="{{ $darkFavicon }}" media="(prefers-color-scheme: dark)">
@endif
