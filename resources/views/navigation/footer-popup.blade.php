{{-- The user menu in the top bar (it used to sit in the sidebar footer, hence the name an app may override). --}}
<div>
    @if (config('aura.features.profile'))
        <x-aura::dropdown-link href="{{ route('aura.profile') }}">{{ __('View profile') }}</x-aura::dropdown-link>
    @endif

    <form method="POST" action="{{ route('aura.logout') }}">
        @csrf
        <button type="submit" class="block w-full px-3 py-2 text-left text-sm leading-5 aura-dropdown-item text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-white focus:outline-none focus:bg-gray-50 dark:focus:bg-white/5 transition duration-150 ease-out">
            {{ __('Logout') }}
        </button>
    </form>
</div>
