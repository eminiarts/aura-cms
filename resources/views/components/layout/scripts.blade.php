@stack('scripts')
{{-- @vite(['resources/js/app.js'], 'vendor/aura') --}}

{{ app('aura')::viteScripts() }}
{{ app('aura')::viteLib('resources/js/apexcharts.js') }}
