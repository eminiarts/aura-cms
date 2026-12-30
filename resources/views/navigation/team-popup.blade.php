{{-- The menu of the team switcher at the top of the sidebar. --}}
@php
    $teams = Auth::user()->getTeams();
@endphp
<div class="w-60">
    @if ($teams->count() > 1)
        <div class="px-3 pt-1 pb-1 select-none aura-meta">{{ __('Switch teams') }}</div>
        @foreach ($teams as $team)
            <x-aura::switchable-team :team="$team" />
        @endforeach
    @endif

    @can('update', Auth::user()->currentTeam)
        @if ($teams->count() > 1)
            <div class="my-1 border-t border-aura-hairline"></div>
        @endif
        <x-aura::dropdown-link href="{{ route('aura.team.edit', ['id' => Auth::user()->current_team_id]) }}">{{ __('Team settings') }}</x-aura::dropdown-link>
        @can('create', app(config('aura.resources.team')))
            <x-aura::dropdown-link href="{{ route('aura.team.create') }}">{{ __('Create new team') }}</x-aura::dropdown-link>
        @endcan
    @endcan
</div>
