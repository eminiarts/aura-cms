<div class="w-64">
    @if(config('aura.teams'))
        @can('update', Auth::user()->currentTeam)
            <!-- Team Management -->
            <div class="block px-4 pt-2 pb-1 text-2xs font-medium tracking-wider uppercase text-gray-400 dark:text-gray-400 select-none">
                {{ __('Manage team') }}
            </div>

            <!-- Team Settings -->
            <x-aura::dropdown-link href="{{ route('aura.team.edit', ['id' => Auth::user()->current_team_id]) }}">
                {{ __('Team settings') }}
            </x-aura::dropdown-link>

             @can('create', app(config('aura.resources.team')))
            <x-aura::dropdown-link href="{{ route('aura.team.create') }}">
                {{ __('Create new team') }}
            </x-aura::dropdown-link>
        @endcan

            <div class="my-2 border-t border-gray-100 dark:border-white/10"></div>
        @endcan

        @if(Auth::user()->getTeams()->count() > 1)
            <!-- Team Switcher -->
            <div class="block px-4 pt-2 pb-1 text-2xs font-medium tracking-wider uppercase text-gray-400 dark:text-gray-400 select-none">
                {{ __('Switch teams') }}
            </div>
            @foreach (Auth::user()->getTeams() as $team)
                <x-aura::switchable-team :team="$team" />
            @endforeach

            <div class="my-2 border-t border-gray-100 dark:border-white/10"></div>
        @endif
    @endif

  @if(config('aura.features.profile'))
  <div class="block px-4 pt-2 pb-1 text-2xs font-medium tracking-wider uppercase text-gray-400 dark:text-gray-400 select-none">
      {{ __('Manage profile') }}
  </div>

  <x-aura::dropdown-link href="{{ route('aura.profile') }}">
      {{ __('View profile') }}
  </x-aura::dropdown-link>
  @endif

  <form method="POST" action="{{ route('aura.logout') }}">
      @csrf
      <button type="submit" class="block w-full px-3 py-2 text-left text-sm leading-5 aura-dropdown-item text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-white focus:outline-none focus:bg-gray-50 dark:focus:bg-white/5 transition duration-150 ease-out">
          {{ __('Logout') }}
      </button>
  </form>
</div>
