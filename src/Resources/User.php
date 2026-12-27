<?php

namespace Aura\Base\Resources;

use Aura\Base\Database\Factories\UserFactory;
use Aura\Base\Fields\Image;
use Aura\Base\Models\Scopes\TeamScope;
use Aura\Base\Resource;
use Aura\Base\Rules\CaseInsensitiveUniqueEmail;
use Aura\Base\Traits\ProfileFields;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Lab404\Impersonate\Models\Impersonate;
use Lab404\Impersonate\Services\ImpersonateManager;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Resource implements AuthenticatableContract, AuthorizableContract, CanResetPasswordContract
{
    use Authenticatable;
    use Authorizable;
    use CanResetPassword;
    use HasApiTokens;
    use HasFactory;
    use Impersonate;
    use MustVerifyEmail;
    use Notifiable;
    use ProfileFields;
    use TwoFactorAuthenticatable;

    /**
     * The gate that decides Global Admin status. Host apps may redefine it.
     */
    public const GLOBAL_ADMIN_GATE = 'AuraGlobalAdmin';

    /**
     * Shared cache key for the Global Admin team switcher list (identical for
     * every Global Admin; invalidated on team create/rename/delete).
     */
    public const GLOBAL_ADMIN_TEAMS_CACHE_KEY = 'aura.global_admin.teams';

    public static $customTable = true;

    public static bool $indexViewEnabled = true;

    public $preventPasswordUpdate = false;

    public static ?string $slug = 'user';

    public static ?int $sort = 1;

    public static string $type = 'User';

    public static bool $usesMeta = true;

    protected $appends = ['fields'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'global_admin' => 'boolean',
        // 'password' => 'hashed',
    ];

    protected static $dropdown = 'Users';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'name', 'email', 'password', 'fields', 'current_team_id', 'email_verified_at', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'remember_token',
    ];

    protected static ?string $group = 'Admin';

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * Per-instance memo of resolved (shadow-applied) roles, keyed by
     * "{teamId|global}:{Role::catalogVersion()}".
     *
     * @var array<string, Collection>
     */
    protected array $resolvedRolesCache = [];

    protected static array $searchable = ['name', 'email'];

    protected $table = 'users';

    // public static $showActionsAsButtons = true;

    public function actions()
    {
        return [
            'delete' => [
                'label' => 'Delete',
                'icon-view' => 'aura::components.actions.trash',
                'class' => 'hover:text-red-700 text-red-500 font-bold',
            ],
            'impersonateAction' => [
                'label' => 'Impersonate',
                'icon-view' => 'aura::components.actions.impersonate',
                'conditional_logic' => function () {
                    return auth()->user()?->isAuraGlobalAdmin();
                },
            ],
        ];
    }

    public function avatarShape(): ?string
    {
        return 'circle';
    }

    /**
     * Determine if the user belongs to the given team.
     *
     * @param  mixed  $team
     * @return bool
     */
    public function belongsToTeam($team)
    {
        if (is_null($team)) {
            return false;
        }

        return $this->teams->contains(function ($t) use ($team) {
            return $t->id === $team->id;
        });
    }

    /**
     * The user's effective (shadow-resolved) roles in the current team context.
     *
     * This is the User-side entry to the Role Catalog resolution seam. Each of
     * the user's Memberships is resolved by slug through Role::resolveForTeam:
     * a Team Role (Shadow) wins over the Global Role of the same slug. Pivot
     * rows are never rewritten.
     *
     * The result is memoized per instance and keyed by team context + catalog
     * version, so repeated permission checks in a request (policies fire this
     * per row/action) stay query-free, while creating/deleting a Shadow bumps
     * the version and forces a recompute — instant shadow effect, no per-call
     * queries.
     */
    public function cachedRoles(): mixed
    {
        if (! $this->id) {
            return collect();
        }

        $teamId = config('aura.teams') ? $this->current_team_id : null;
        $cacheKey = ($teamId ?? 'global').':'.Role::catalogVersion();

        if (array_key_exists($cacheKey, $this->resolvedRolesCache)) {
            return $this->resolvedRolesCache[$cacheKey];
        }

        // Read the raw Membership rows for the relevant team context. The team
        // filter is strict: in Teams-on mode a non-null current team reads only
        // that team's Memberships, and a null current team reads only Memberships
        // with a null pivot team_id — never an unfiltered read across all teams
        // (which would leak roles from teams the user is not currently in). In
        // Teams-off mode the pivot has no team_id column, so it is a flat read.
        $roleIds = DB::table('user_role')
            ->where('user_id', $this->id)
            ->when(
                config('aura.teams'),
                fn ($query) => $teamId
                    ? $query->where('team_id', $teamId)
                    : $query->whereNull('team_id')
            )
            ->pluck('role_id');

        if ($roleIds->isEmpty()) {
            return $this->resolvedRolesCache[$cacheKey] = collect();
        }

        // The Membership's identity is its role slug; resolve each slug through
        // the catalog seam. Bypass scopes to read slugs of global rows too.
        $slugs = Role::withoutGlobalScopes()
            ->whereIn('id', $roleIds)
            ->pluck('slug')
            ->unique();

        return $this->resolvedRolesCache[$cacheKey] = $slugs
            ->map(fn ($slug) => Role::resolveForTeam($slug, $teamId))
            ->filter()
            ->unique('id')
            ->values();
    }

    public function canBeImpersonated()
    {
        return ! $this->isAuraGlobalAdmin();
    }

    public function canImpersonate()
    {
        return $this->isAuraGlobalAdmin();
    }

    public function clearCachedOption($option)
    {
        Cache::forget($this->optionCacheKey('user.'.$this->id.'.'.$option));
    }

    public static function clearCurrentTeamCache(string|int|null $userId): void
    {
        if (! $userId) {
            return;
        }

        Cache::forget(static::currentTeamCacheKey($userId));
    }

    /**
     * Get the current team of the user's context.
     *
     * @return BelongsTo
     */
    public function currentTeam()
    {
        if (! config('aura.teams')) {
            return;
        }

        if (is_null($this->current_team_id) && $this->id) {
            // Fall back to the user's first Membership. A Global Admin with no
            // Membership has no team here — current team stays null and they
            // operate by visiting a team explicitly via switchTeam().
            $team = $this->teams()->first();

            if ($team) {
                $this->switchTeam($team);
            }
        }

        return $this->belongsTo(config('aura.resources.team'), 'current_team_id');
    }

    public static function currentTeamCacheKey(string|int $userId): string
    {
        return "user_{$userId}_current_team_id";
    }

    public function deleteOption($option)
    {
        $option = 'user.'.$this->id.'.'.$option;

        // The deleted hook also invalidates cached wildcard lookups.
        Option::whereName($option)->get()->each->delete();
    }

    public function displayAvatar($value): mixed
    {
        if (! empty($value)) {
            return (new Image)->display($this->fieldBySlug('avatar'), $value, $this);
        }

        return view('aura::components.user-avatar-fallback', [
            'initials' => $this->getInitials(),
            'name' => $this->getAttribute('name'),
            // The record's own tint, so the avatar field matches the header and row avatars.
            'tone' => $this->avatarTone(),
        ])->render();
    }

    // Field definitions cross into Livewire component state, so `display`
    // must stay serializable — a [class, method] callable instead of a
    // closure, which Livewire cannot dehydrate.
    public static function displayAvatarField($value, self $model): mixed
    {
        return $model->displayAvatar($value);
    }

    /**
     * The current team's name (escaped: views print display values raw), or the stored id when the team
     * cannot be read. A lookup by key, not currentTeam(), which switches a user without a team.
     */
    public static function displayCurrentTeamField($value, self $model): mixed
    {
        if (blank($value)) {
            return $value;
        }

        $team = config('aura.resources.team', Team::class)::query()->find($value);

        return $team ? e($team->name) : $value;
    }

    /** The user's teams as one line ("CRM Demo, Empty Team"), from the relation the list page eager loads. */
    public static function displayTeamListField($value, $model): ?string
    {
        if (! config('aura.teams') || ! $model->exists || ! Gate::allows(self::GLOBAL_ADMIN_GATE)) {
            return null;
        }

        $teams = $model->relationLoaded('teams') ? $model->getRelation('teams') : $model->teams()->get();

        return $teams->unique('id')->sortBy('name')->pluck('name')->map(fn ($name) => e($name))->implode(', ');
    }

    public function getAvatarUrlAttribute()
    {
        return 'https://ui-avatars.com/api/?name='.$this->getInitials().'';
    }

    public static function getFields(): array
    {
        return [
            [
                'type' => 'Aura\\Base\\Fields\\Tab',
                'name' => 'Details',
                'slug' => 'tab-user',
                'global' => true,
            ],
            [
                'name' => 'Personal information',
                'type' => 'Aura\\Base\\Fields\\Panel',
                'validation' => 'required',
                'slug' => 'user-details',
                'style' => [
                    'width' => '100',
                ],
            ],
            [
                'name' => 'Avatar',
                'type' => 'Aura\\Base\\Fields\\Image',
                'validation' => '',
                'conditional_logic' => [],
                'slug' => 'avatar',
                'on_create' => false,
                // The table's leading avatar already shows the image (or the initials), so no second column.
                'on_index' => false,
                'max_files' => 1,
                'display' => [self::class, 'displayAvatarField'],
                'style' => [
                    'width' => '100',
                ],
            ],
            [
                'name' => 'Name',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => 'required',
                'on_index' => true,
                'searchable' => true,
                'slug' => 'name',
                'style' => [
                    'width' => '50',
                ],
            ],
            [
                'name' => 'Email',
                'type' => 'Aura\\Base\\Fields\\Email',
                // Case-insensitive uniqueness: reject an email that already
                // belongs to another user (any casing), instead of surfacing a
                // raw DB unique-constraint 500. The Edit form ignores the current
                // record automatically (see Edit::ignoreCurrentModelInRule).
                'validation' => ['required', 'email', new CaseInsensitiveUniqueEmail],
                'on_index' => true,
                'searchable' => true,
                'slug' => 'email',
                'style' => [
                    'width' => '50',
                ],
            ],
            [
                'name' => 'Current team',
                'type' => 'Aura\\Base\\Fields\\Text',
                'validation' => '',
                'on_index' => false,
                'on_forms' => false,
                'searchable' => false,
                'slug' => 'current_team_id',
                // The record view names the team instead of printing its id.
                'display' => [self::class, 'displayCurrentTeamField'],
            ],
            [
                'name' => 'Role',
                'slug' => 'roles',
                'resource' => 'Aura\\Base\\Resources\\Role',
                'type' => 'Aura\\Base\\Fields\\Roles',
                'multiple' => false,
                'polymorphic_relation' => true,
                'validation' => '',
                'conditional_logic' => [],
                'wrapper' => '',
                'on_index' => true,
                'on_forms' => true,
                'on_view' => true,
                'searchable' => false,
                'style' => [
                    'width' => '50',
                ],
            ],
            [
                // List only, for global admins with teams on (getTableHeaders()): the teams a user belongs to,
                // eager loaded with the page (indexQuery()). Everyone else lists the members of one team.
                'name' => 'Teams',
                'slug' => 'team_list',
                'computed' => true,
                'type' => 'Aura\\Base\\Fields\\Text',
                'on_index' => true,
                'on_forms' => false,
                'on_view' => false,
                'searchable' => false,
                'display' => [self::class, 'displayTeamListField'],
            ],
            [
                'name' => 'Password',
                'type' => 'Aura\\Base\\Fields\\Password',
                'validation' => ['nullable', Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised()],
                'conditional_logic' => [],
                'slug' => 'password',
                'on_forms' => true,
                'on_edit' => true,
                'on_create' => true,
                'on_index' => false,
                'on_view' => false,
                'style' => [
                    'width' => '50',
                ],
            ],
            [
                'name' => 'Global admin',
                'slug' => 'global_admin',
                'type' => 'Aura\\Base\\Fields\\GlobalAdmin',
                'instructions' => 'Instance-level operator with access across all teams. Only a global admin can grant or revoke this.',
                'validation' => '',
                'default' => false,
                'on_index' => false,
                'on_forms' => true,
                'on_view' => true,
                // Client-advisory only: the field is shown to Global Admins so
                // they can toggle it. The authoritative guard lives server-side
                // in the GlobalAdmin field's saved() escalation check.
                'conditional_logic' => function ($model, $post) {
                    return auth()->check() && Gate::allows('AuraGlobalAdmin');
                },
                'style' => [
                    'width' => '50',
                ],
            ],
            [
                'type' => 'Aura\\Base\\Fields\\Tab',
                'name' => 'Teams',
                'slug' => 'tab-Teams',
                'global' => true,
                'conditional_logic' => function ($model, $post) {
                    return config('aura.teams');
                },
            ],
            [
                'name' => 'Teams',
                'slug' => 'teams',
                'type' => 'Aura\\Base\\Fields\\UserTeams',
                'resource' => 'Aura\\Base\\Resources\\Team',
                'validation' => '',
                'wrapper' => '',
                'on_index' => false,
                'on_forms' => false,
                'conditional_logic' => function ($model, $post) {
                    return config('aura.teams');
                },
                'on_view' => true,
                'style' => [
                    'width' => '100',
                ],
            ],
            [
                'type' => 'Aura\\Base\\Fields\\Tab',
                'name' => 'Two-factor',
                'label' => 'Tab',
                'slug' => '2fa-tab',
                'global' => true,
                'on_create' => false,
                'on_view' => false,
            ],
            [
                'name' => 'Two-factor',
                'type' => 'Aura\\Base\\Fields\\LivewireComponent',
                'component' => 'aura::two-factor-authentication-form',
                'on_create' => false,
                'validation' => '',
                'conditional_logic' => [],
                'slug' => '2fa',
            ],
        ];
    }

    public function getIcon()
    {
        return view('aura::components.icon.user')->render();
    }

    public function getInitials(): string
    {
        $words = preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return '?';
        }

        $firstInitial = Str::substr($words[0], 0, 1);
        $lastInitial = count($words) > 1
            ? Str::substr($words[array_key_last($words)], 0, 1)
            : '';

        return Str::upper($firstInitial.$lastInitial);
    }

    public function getOption($option)
    {
        if (! str_ends_with($option, '*')) {
            return $this->cachedOptionValue($option);
        }

        $name = 'user.'.$this->id.'.'.$option;
        $cacheKey = $this->optionCacheKey($name);

        // Cache plain arrays for serializable_classes=false.
        $options = Cache::remember($cacheKey, now()->addHour(), function () use ($name) {
            return Option::where('name', 'like', substr($name, 0, -1).'%')->get()
                ->mapWithKeys(fn (Option $item) => [Str::afterLast($item->name, '.') => $item->value])
                ->all();
        });

        return collect(is_array($options) ? $options : []);
    }

    public function getOptionBookmarks()
    {
        return $this->cachedOptionValue('bookmarks', []);
    }

    public function getOptionColumns($slug)
    {
        return $this->cachedOptionValue('columns.'.$slug, []);
    }

    public function getOptionSidebar()
    {
        return $this->cachedOptionValue('sidebar', []);
    }

    public function getOptionSidebarToggled()
    {
        return $this->cachedOptionValue('sidebarToggled') ?? true;
    }

    // public function getRolesField()
    // {
    //     return $this->roles->pluck('id')->toArray();
    // }

    public function getSearchableFields()
    {
        // get input fields and remove the ones that are not searchable
        $fields = $this->inputFields()->filter(function ($field) {
            // if $field is array or undefined, then we don't want to use it
            if (! is_array($field) || ! isset($field['searchable'])) {
                return false;
            }

            return $field['searchable'];
        });

        return $fields;
    }

    /** The Teams column only where a list holds users of several teams: teams on, a global admin looking. */
    public function getTableHeaders()
    {
        $headers = parent::getTableHeaders();

        if (! config('aura.teams') || ! Auth::check() || ! Gate::allows(self::GLOBAL_ADMIN_GATE)) {
            $headers->forget('team_list');
        }

        return $headers;
    }

    public function getTeams()
    {
        if (! config('aura.teams')) {
            return collect();
        }

        $teamClass = config('aura.resources.team');

        // Cache IDs only — never Eloquent Collections. With
        // cache.serializable_classes=false, model/collection payloads become
        // __PHP_Incomplete_Class and the team switcher fatals on ->count().
        if ($this->isAuraGlobalAdmin()) {
            $ids = Cache::remember(self::GLOBAL_ADMIN_TEAMS_CACHE_KEY, now()->addHour(), function () use ($teamClass) {
                return $teamClass::withoutGlobalScopes()->orderBy('id')->pluck('id')->all();
            });

            if (! is_array($ids) || $ids === []) {
                if (! is_array($ids)) {
                    Cache::forget(self::GLOBAL_ADMIN_TEAMS_CACHE_KEY);
                }

                return $teamClass::withoutGlobalScopes()->newCollection();
            }

            return $teamClass::withoutGlobalScopes()
                ->with('meta')
                ->whereIn((new $teamClass)->getKeyName(), $ids)
                ->orderBy('id')
                ->get();
        }

        $ids = Cache::remember('user.'.$this->id.'.teams', now()->addHour(), function () {
            return $this->teams()->pluck('teams.id')->all();
        });

        if (! is_array($ids) || $ids === []) {
            if (! is_array($ids)) {
                Cache::forget('user.'.$this->id.'.teams');
            }

            return $this->teams()->getModel()->newCollection();
        }

        return $this->teams()->with('meta')->whereIn('teams.id', $ids)->get();
    }

    public static function getWidgets(): array
    {
        return [];
    }

    public function hasAnyRole(array $roles): bool
    {
        $cachedRoles = $this->cachedRoles()->pluck('slug');

        if (! $cachedRoles) {
            return false;
        }

        foreach ($cachedRoles as $role) {
            if (in_array($role, $roles)) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission($permission)
    {
        $roles = $this->cachedRoles();

        if (! $roles) {
            return false;
        }

        foreach ($roles as $role) {
            if ($role->super_admin) {
                return true;
            }

            $permissions = $this->normalizePermissions($role);

            if (empty($permissions)) {
                continue;
            }

            foreach ($permissions as $p => $value) {
                if ($p == $permission && $value == true) {
                    return true;
                }
            }
        }

        return false;
    }

    public function hasPermissionTo($ability, $post): bool
    {
        $roles = $this->cachedRoles();

        if (! $roles) {
            return false;
        }

        foreach ($roles as $role) {
            if ($role->super_admin) {
                return true;
            }

            $permissions = $this->normalizePermissions($role);

            if (empty($permissions)) {
                continue;
            }

            foreach ($permissions as $permission => $value) {
                if ($permission == $ability.'-'.$post::$slug && $value == true) {
                    return true;
                }
            }
        }

        return false;
    }

    public function hasRole(string $role): bool
    {
        $roles = $this->cachedRoles();

        if (! $roles) {
            return false;
        }

        foreach ($roles as $r) {
            if ($r->slug == $role) {
                return true;
            }
        }

        return false;
    }

    public function impersonateAction()
    {
        // The row action is invoked on the TARGET user ($this); the acting user
        // is the impersonator. Authorize the pair explicitly — Lab404's take()
        // does not — so only a Global Admin may impersonate (canImpersonate), and
        // a Global Admin can never be impersonated (canBeImpersonated). The actor
        // side goes through the gate because auth()->user() is loosely typed.
        $impersonator = auth()->user();

        abort_unless(
            $impersonator
                && Gate::forUser($impersonator)->allows(self::GLOBAL_ADMIN_GATE)
                && $this->canBeImpersonated(),
            403
        );

        app(ImpersonateManager::class)->take($impersonator, $this);
    }

    public function indexQuery($query)
    {
        if (config('aura.teams')) {
            // The Teams column (global admins only) reads the eager-loaded relation: no query per row.
            if (Auth::check() && Gate::allows(self::GLOBAL_ADMIN_GATE)) {
                $query->with('teams:id,name');
            }

            // A Global Admin transcends the tenant boundary: the Users index
            // lists every user — including users with no Membership at all
            // (e.g. orphaned by a team deletion), who must stay reachable for
            // an instance operator. (TeamScope's users branch grants the
            // matching cross-team bypass; both seams must relax together or
            // the index would re-restrict.) The gate is consulted directly since
            // the authenticated user is loosely typed here.
            if (Auth::check() && Gate::allows(self::GLOBAL_ADMIN_GATE)) {
                return $query;
            }

            // A user belongs to the current team when they hold a Membership for
            // it — filter on the pivot's team_id, not the role row's team_id. A
            // Global Role carries team_id = null, so keying off the role row would
            // wrongly exclude members who hold a Global Role (e.g. global admin).
            return $query->whereHas('roles', function ($query) {
                $query->where('user_role.team_id', Auth::user()->current_team_id);
            });
        }

        return $query->whereHas('roles');
    }

    /**
     * Global Admin of Aura.
     */
    public function isAuraGlobalAdmin(): bool
    {
        // Evaluate the gate for THIS user instance, not the authenticated user —
        // policies, switchTeam, and impersonation call this on a specific model
        // that is not always the current actor.
        return Gate::forUser($this)->allows(self::GLOBAL_ADMIN_GATE);
    }

    /**
     * Determine if the given team is the current team.
     *
     * @param  mixed  $team
     * @return bool
     */
    public function isCurrentTeam($team)
    {
        // A Global Admin may have no current team (no Membership, not yet
        // visiting) while the switcher still lists teams to enter — guard the
        // null so the switcher renders instead of dereferencing a null team.
        return $this->currentTeam && $team->id === $this->currentTeam->id;
    }

    /**
     * Returns true if the user has at least one role that is a super admin.
     */
    public function isSuperAdmin(): bool
    {
        $roles = $this->cachedRoles();

        if (! $roles) {
            return false;
        }

        foreach ($roles as $role) {
            if ($role->super_admin) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if the user owns the given team.
     *
     * @param  mixed  $team
     * @return bool
     */
    public function ownsTeam($team)
    {
        if (is_null($team)) {
            return false;
        }

        return $this->id == $team->{$this->getForeignKey()};
    }

    /**
     * Clear the resolved-roles memo when the model is refreshed, so a pivot
     * attached/detached directly followed by refresh() reflects fresh roles
     * (the staleness semantics existing tests rely on).
     */
    public function refresh()
    {
        $this->resolvedRolesCache = [];

        return parent::refresh();
    }

    public static function resolveAuthEmail(string $email): string
    {
        $users = static::withoutGlobalScope(TeamScope::class);

        // Use the email index first, including on case-insensitive collations.
        $stored = (clone $users)->where('email', $email)->value('email');
        if ($stored !== null) {
            return $stored;
        }

        $matches = $users->whereEmailMatches($email)->limit(2)->pluck('email');

        // Legacy accounts can differ only in casing. In that case the provider
        // must match the submitted address exactly, never an arbitrary first row.
        return $matches->count() === 1 ? $matches->first() : $email;
    }

    public function resource()
    {
        // Return \Aura\Base\Resources\User for this user
        if (config('aura.resources.user')) {
            return $this->hasOne(config('aura.resources.user'), 'id', 'id');
        } else {
            return $this->hasOne(User::class, 'id', 'id');
        }

        // Cache the resource so we don't have to query the database every time
        return Cache::remember('user.resource.'.$this->id, now()->addHour(), function () {
            return User::find($this->id);
        });
    }

    /**
     * Get the roles for the user.
     */
    public function roles(): BelongsToMany
    {
        if (config('aura.teams')) {
            return $this->belongsToMany(Role::class, 'user_role')
                ->withPivot('team_id')
                ->withTimestamps();
        }

        return $this->belongsToMany(Role::class, 'user_role')
            // ->using(TeamUser::class)
            // ->withPivot('team_id')
            ->withTimestamps();
    }

    public function scopeWhereEmailMatches(Builder $query, string $email): Builder
    {
        return $query->whereRaw('lower(email) = ?', [Str::lower($email)]);
    }

    /**
     * Switch the user's context to the given team.
     *
     * @param  mixed  $team
     * @return bool
     */
    public function switchTeam($team)
    {
        // Switching the current team is a teams-only operation — a no-op in
        // Teams-off mode (there is no teams table to switch between).
        if (! config('aura.teams')) {
            return false;
        }

        // Visitation: a Global Admin may enter any team without holding a
        // Membership (no user_role row is created — switchTeam only moves the
        // current-team pointer). Their in-team power comes from the policy gate
        // bypasses, not from resolved roles. Everyone else must be a member.
        if (! $this->belongsToTeam($team) && ! $this->isAuraGlobalAdmin()) {
            return false;
        }

        $this->forceFill([
            'current_team_id' => $team->id,
        ])->save();

        $this->setRelation('currentTeam', $team);

        return true;
    }

    /**
     * Get all of the teams the user belongs to.
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'user_role')
            ->withPivot('role_id')
            ->withTimestamps();
    }

    public function title()
    {
        return $this->name;
    }

    public function updateOption($option, $value)
    {
        $option = 'user.'.$this->id.'.'.$option;

        if (config('aura.teams')) {
            Option::updateOrCreate([
                'name' => $option,
                'team_id' => $this->current_team_id,
            ], ['value' => $value]);
        } else {
            Option::updateOrCreate([
                'name' => $option,
            ], ['value' => $value]);
        }
    }

    public function widgets()
    {
        return collect($this->getWidgets())->map(function ($item) {
            return $item;
        });
    }

    protected static function booted()
    {
        parent::booted();

        static::saved(function ($user) {
            if ($user->wasChanged('current_team_id')) {
                static::clearCurrentTeamCache($user->id);
            }
        });

        // static::saving(function ($user) {
        //     // If we marked to prevent password update, remove it from attributes
        //     if ($user->preventPasswordUpdate) {
        //         unset($user->attributes['password']);
        //         unset($user->preventPasswordUpdate);
        //         // $user->preventPasswordUpdate = false;
        //     }
        // });
    }

    protected function getCacheKeyForRoles(): string
    {
        return $this->current_team_id.'.user.'.$this->id.'.roles';
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return UserFactory::new();
    }

    /**
     * Normalize a role's permission set into an array.
     *
     * The single place that reconciles permission sets stored as a cast array
     * or as a JSON string (meta/field values can deliver either), so permission
     * checks behave identically regardless of how the set was persisted.
     */
    protected function normalizePermissions($role): array
    {
        $permissions = $role->permissions;

        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true);
        }

        return is_array($permissions) ? $permissions : [];
    }

    private function cachedOptionValue(string $option, ?array $default = null): array|bool|float|int|string|null
    {
        $name = 'user.'.$this->id.'.'.$option;
        $cacheKey = $this->optionCacheKey($name);

        return Cache::remember($cacheKey, now()->addHour(), fn () => Option::whereName($name)->value('value') ?? $default);
    }

    private function optionCacheKey(string $name): string
    {
        return Option::userCacheKey($name, $this->getAttributes()['current_team_id'] ?? null);
    }
}
