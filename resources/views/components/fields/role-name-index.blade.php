<div class="flex items-center gap-x-2">
    <span>{{ $value }}</span>

    @if (config('aura.teams') && is_null($row->team_id))
        <span
            class="aura-tag aura-tag-status bg-primary-100 text-primary-700 dark:bg-primary-900/50 dark:text-primary-400"
            title="{{ __('Global Role — part of the shared catalog. Read-only in this team.') }}">
            {{ __('Global') }}
        </span>
    @endif
</div>
