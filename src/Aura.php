<?php

namespace Aura\Base;

use Aura\Base\Contracts\ResourceActionRegistry;
use Aura\Base\Livewire\Resource\Create;
use Aura\Base\Livewire\Resource\Edit;
use Aura\Base\Livewire\Resource\Index;
use Aura\Base\Livewire\Resource\View;
use Aura\Base\Models\Scopes\ScopedScope;
use Aura\Base\Models\Scopes\TeamScope;
use Aura\Base\Permissions\PermissionRegistry;
use Aura\Base\RecordLayout\RecordLayoutPanel;
use Aura\Base\RecordLayout\RecordLayoutRegistry;
use Aura\Base\Resources\Attachment;
use Aura\Base\Resources\Option;
use Aura\Base\Resources\User;
use Aura\Base\Settings\SettingsPage;
use Aura\Base\Settings\SettingsRegistry;
use Aura\Base\Settings\SettingsStore;
use Aura\Base\Traits\DefaultFields;
use Closure;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use Symfony\Component\Finder\SplFileInfo;

class Aura
{
    use DefaultFields;

    /**
     * The user model that should be used by Jetstream.
     *
     * @var string
     */
    public static $userModel = User::class;

    protected array $baselineFields = [];

    protected array $baselineInjectViews = [];

    protected array $baselineResources = [];

    protected array $baselineWidgets = [];

    protected array $config = [];

    protected array $fields = [];

    protected array $injectViews = [];

    protected array $resources = [];

    protected array $widgets = [];

    /** @return array{logo?: string, logo-darkmode?: string} */
    public function appearanceLogos(): array
    {
        $guest = auth()->guest();
        if ($guest && (config('aura.media.disk', 'public') !== 'public' || config('filesystems.disks.public.visibility', 'public') !== 'public')) {
            return [];
        }

        $settings = $this->appearanceSettings();
        $ids = [];

        foreach (['logo', 'logo-darkmode'] as $key) {
            $id = data_get($settings, $key.'.0');
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                $ids[$key] = (int) $id;
            }
        }

        if (! $ids) {
            return [];
        }

        $query = app(config('aura.resources.attachment'))->newQuery()->whereKey(array_values($ids));

        if ($guest && config('aura.teams')) {
            // Guest queries have no TeamScope. Match only the single team whose
            // saved appearance is eligible for the login screen.
            $query->whereIn('team_id', app(config('aura.resources.team'))->newQuery()->select('id'));
        }

        $images = $query->get()->keyBy('id');
        $logos = [];
        foreach ($ids as $key => $id) {
            $image = $images->get($id);
            if ($image && $image->isImage() && filled($image->url) && ($guest || Gate::allows('view', $image))) {
                $logos[$key] = $image->path();
            }
        }

        return $logos;
    }

    /**
     * Saved settings for the shared layouts (theme tokens, palette, dark mode).
     *
     * Guests (login, register, password reset) have no current team. A single-team
     * install has one unambiguous owner of the appearance, so its settings apply;
     * with several teams no team's settings are shown and the config theme applies.
     */
    public function appearanceSettings(): array
    {
        if (! config('aura.teams') || auth()->check()) {
            return $this->getOption('settings') ?? [];
        }

        $teamIds = app(config('aura.resources.team'))->newQuery()->withoutGlobalScopes()->limit(2)->pluck('id');

        return $teamIds->count() === 1
            ? app(SettingsStore::class)->values(teamId: (int) $teamIds->first())
            : [];
    }

    /**
     * Determine if Aura's published assets are up-to-date.
     *
     * Matching manifests alone are not enough — every Vite-referenced file
     * under public/vendor/aura must also exist.
     *
     * @throws RuntimeException
     */
    public static function assetsAreCurrent(): bool
    {
        if (app()->environment('testing')) {
            return true;
        }

        return Support\PublishedAssets::areCurrent();
    }

    /**
     * Capture registrations made while the application boots.
     */
    public function captureBaselineState(): void
    {
        $this->baselineFields = $this->fields;
        $this->baselineInjectViews = $this->injectViews;
        $this->baselineResources = $this->resources;
        $this->baselineWidgets = $this->widgets;

        if (app()->bound(RecordLayoutRegistry::class)) {
            app(RecordLayoutRegistry::class)->captureBaselineState($this->getResources());
        }

        if (app()->bound(SettingsRegistry::class)) {
            app(SettingsRegistry::class)->captureBaselineState();
        }
    }

    public static function checkCondition($model, $field, $post = null)
    {
        return ConditionalLogic::shouldDisplayField($model, $field, $post);
    }

    public function clear()
    {
        $this->clearRoutes();

        // Deliberately a full flush: Aura's cache keys are not enumerable. The
        // navigation key is per user x team x resource-set hash
        // (navigationCacheKey()) and option keys are `aura.{arbitrary name}` /
        // `{team}.aura.{arbitrary name}`, so there is no finite list to forget
        // and the default file/database stores support neither tags nor prefix
        // scans. Scoped invalidation lives on the individual writers
        // (updateOption(), Team/User::updateOption()).
        Cache::clear();
    }

    public function clearConditionsCache()
    {
        return ConditionalLogic::clearConditionsCache();
    }

    public function clearRoutes()
    {
        Route::getRoutes()->refreshNameLookups();
        Route::getRoutes()->refreshActionLookups();
    }

    public function findResourceBySlug($slug)
    {
        // First check direct class match
        if (in_array($slug, $this->getResources())) {
            return app($slug);
        }

        foreach ($this->getResources() as $resourceClass) {
            $resource = app($resourceClass);

            // Check for static $slug property
            if (isset($resource::$slug) && $resource::$slug === $slug) {

                return $resource;
            }

            // Fallback to class name based slug
            $className = Str::afterLast($resourceClass, '\\');
            if (Str::slug($className) === Str::slug($slug)) {
                return $resource;
            }
        }

    }

    /**
     * Reset process state that may otherwise leak between requests or jobs.
     */
    public function flushState(): void
    {
        $this->fields = $this->baselineFields;
        $this->injectViews = $this->baselineInjectViews;
        $this->resources = $this->baselineResources;
        $this->widgets = $this->baselineWidgets;

        if (app()->bound(RecordLayoutRegistry::class)) {
            app(RecordLayoutRegistry::class)->flushState();
        }

        if (app()->bound(SettingsRegistry::class)) {
            app(SettingsRegistry::class)->flushState();
        }

        ConditionalLogic::clearConditionsCache();
        Resource::flushFieldCache();
        ScopedScope::flushState();
        TeamScope::flushState();
        static::$userModel = User::class;

        if (app()->bound(ResourceActionRegistry::class)) {
            app(ResourceActionRegistry::class)->flushState();
        }
    }

    /**
     * Discover the app's own field classes, the counterpart to
     * getAppResources(). Both read the canonical `aura-settings.paths.*` keys.
     *
     * @return array<int,class-string>
     */
    public function getAppFields()
    {
        $path = config('aura-settings.paths.fields.path');

        if (! $path || ! file_exists($path)) {
            return [];
        }

        return $this->getAppFiles($path, 'Field', config('aura-settings.paths.fields.namespace'));
    }

    public function getAppFiles($path, $filter, $namespace)
    {

        return collect(app(Filesystem::class)->allFiles($path))
            ->map(function (SplFileInfo $file): string {
                return (string) Str::of($file->getRelativePathname())
                    ->replace(['/', '.php'], ['\\', '']);
            })
            ->filter(fn (string $class): bool => $class != $filter)
            ->map(fn ($item) => $namespace.'\\'.$item)
            ->unique()->toArray();
    }

    /**
     * Register the App resources
     *
     * @return array<class-string<\Aura\Base\Resource>>
     */
    public function getAppResources()
    {
        $path = config('aura-settings.paths.resources.path');

        if (! file_exists($path)) {
            return [];
        }

        $resources = $this->getAppFiles($path, $filter = 'Resource', $namespace = config('aura-settings.paths.resources.namespace'));

        // Filter resources to only include classes that extend Aura\Base\Resource
        return collect($resources)
            ->filter(function ($resourceClass) {
                if (! class_exists($resourceClass)) {
                    return false;
                }

                $reflection = new \ReflectionClass($resourceClass);

                return $reflection->isSubclassOf('Aura\\Base\\Resource');
            })
            ->values()
            ->toArray();
    }

    public function getAppWidgets()
    {
        $path = config('aura-settings.widgets.path');

        if (! file_exists($path)) {
            return [];
        }

        return $this->getAppFiles($path, $filter = 'Widget', $namespace = config('aura-settings.widgets.namespace'));
    }

    public function getFields(): array
    {
        return array_unique($this->fields);
    }

    public function getFieldsWithGroups(): array
    {
        return collect($this->fields)
            ->groupBy(function ($field) {
                $fieldClass = app($field);

                return property_exists($fieldClass, 'optionGroup') && ! empty($fieldClass->optionGroup) ? $fieldClass->optionGroup : 'Fields';
            })
            ->mapWithKeys(function ($fields, $groupName) {
                return [$groupName => collect($fields)->mapWithKeys(function ($field) {
                    return [$field => class_basename($field)];
                })->sortKeys()->toArray()];
            })
            ->sortKeys()
            ->toArray();
    }

    public function getInjectViews(): array
    {
        return $this->injectViews;
    }

    public function getOption($name)
    {
        if (config('aura.teams') && optional(optional(auth()->user())->resource)->currentTeam) {
            return Cache::remember(auth()->user()->current_team_id.'.aura.'.$name, now()->addHour(), function () use ($name) {
                $option = auth()->user()->currentTeam->getOption($name);

                if ($option) {
                    if (is_string($option)) {
                        $settings = json_decode($option, true);
                    } else {
                        $settings = $option;
                    }
                } else {
                    $settings = [];
                }

                return $settings;

            });
        }

        return Cache::remember('aura.'.$name, now()->addHour(), function () use ($name) {

            $option = Option::where('name', $name)->first();

            if ($option) {
                if (is_string($option->value)) {
                    $settings = json_decode($option->value, true);
                } else {
                    $settings = $option->value;
                }
            } else {
                $settings = [];
            }

            return $settings;
        });

    }

    public static function getPath($id)
    {
        $attachment = app(config('aura.resources.attachment', Attachment::class))::find($id);

        return $attachment ? $attachment->url : null;
    }

    public function getResources(): array
    {
        return array_unique(array_filter($this->resources, function ($resource) {
            return ! is_null($resource);
        }));
    }

    public function getWidgets(): array
    {
        return array_unique($this->widgets);
    }

    public function injectView(string $name): Htmlable
    {
        $hooks = array_map(
            fn (callable $hook): string => (string) app()->call($hook),
            $this->injectViews[$name] ?? [],
        );

        return new HtmlString(implode('', $hooks));
    }

    public function navigation()
    {
        // Necessary to add TeamIds?

        // Cache plain arrays only. With cache.serializable_classes=false (common
        // hardening default), Collection payloads become __PHP_Incomplete_Class
        // and the sidebar foreach treats property values as group lists — strings
        // then blow up with "foreach() argument must be of type array|object".
        $cacheKey = $this->navigationCacheKey();

        $payload = Cache::remember($cacheKey, 3600, function () {

            $resources = collect($this->getResources());

            // filter resources by permission and check if user has viewAny permission
            $resources = $resources->filter(function ($resource) {
                if (class_exists($resource)) {
                    $resource = app($resource);
                } else {
                    return false;
                }

                return auth()->user()->can('viewAny', $resource);
            });

            // If a Resource is overriden, we want to remove the original from the navigation
            $keys = $resources->map(function ($resource) {
                return Str::afterLast($resource, '\\');
            })->reverse()->unique()->reverse()->keys();

            $resources = $resources->filter(function ($value, $key) use ($keys) {
                return $keys->contains($key);
            })
                ->map(fn ($r) => app($r)->navigation())
                ->filter(fn ($r) => $r['showInNavigation'] ?? true)
                ->sortBy('sort');

            $resources = app('hook_manager')->applyHooks('navigation', $resources->values());

            $resources = $this->applyNavigationConfig($resources);

            $resources = $resources->sortBy('sort')->filter(function ($value, $key) {
                if (isset($value['conditional_logic'])) {
                    return app('dynamicFunctions')::call($value['conditional_logic']);
                }

                return true;
            });

            $grouped = array_reduce(collect($resources)->toArray(), function ($carry, $item) {
                if (isset($item['dropdown']) && $item['dropdown'] !== false) {
                    if (! isset($carry[$item['dropdown']])) {
                        $carry[$item['dropdown']] = [];
                    }
                    // Check if 'group' key exists before using it
                    if (isset($item['group'])) {
                        $carry[$item['dropdown']]['group'] = $item['group'];
                    } else {
                        $carry[$item['dropdown']]['group'] = ''; // Default empty group if not set
                    }
                    $carry[$item['dropdown']]['dropdown'] = $item['dropdown'];
                    $carry[$item['dropdown']]['items'][] = $item;
                } else {
                    $carry[] = $item;
                }

                return $carry;
            }, []);

            return $this->orderNavigationGroups(collect($grouped)
                ->groupBy('group')
                ->map(fn ($group) => $group->values()->all())
                ->all());
        });

        // Revive incomplete/legacy Collection payloads written before this fix.
        if (! is_array($payload)) {
            Cache::forget($cacheKey);

            return $this->navigation();
        }

        return collect($payload);
    }

    /**
     * The registered resource list is part of the key so that registering a
     * resource (e.g. a freshly generated one) invalidates the cached sidebar
     * instead of staying invisible until the TTL expires.
     *
     * The cached entries hold absolute route URLs, so the request root is part
     * of the key too: a sidebar built from the console (http://localhost) or
     * another domain must not leak those hosts into later page renders.
     */
    public function navigationCacheKey(): string
    {
        return 'user-'.auth()->id()
            .'-'.auth()->user()->current_team_id
            .'-navigation-'.md5(implode(',', $this->getResources()).'|'.implode(',', $this->settingsPageSlugs()).'|'.url('/').'|'.json_encode(config('aura.navigation')));
    }

    public function option($key)
    {
        return $this->options()[$key] ?? null;
    }

    public function options()
    {
        return config('aura');
    }

    /** @return array<string, array{name: string, group: string, description: string|null}> */
    public function permissions(): array
    {
        return app(PermissionRegistry::class)->all();
    }

    public function registerFields(array $fields): void
    {
        $this->fields = array_merge($this->fields, $fields);
    }

    public function registerInjectView(string $name, Closure $callback): void
    {
        $this->injectViews[$name][] = $callback;
    }

    /** @param array<string, array{name: string, group: string, description?: string|null}> $permissions */
    public function registerPermissions(array $permissions): void
    {
        app(PermissionRegistry::class)->register($permissions);
    }

    /**
     * @param  list<RecordLayoutPanel>  $panels
     */
    public function registerRecordLayoutPanels(string $source, array $panels): void
    {
        if (! app()->bound(RecordLayoutRegistry::class)) {
            throw new LogicException('Record layout panels require Aura to be resolved through the application container.');
        }

        app(RecordLayoutRegistry::class)->register($source, $panels);
    }

    public function registerResources(array $resources): void
    {
        $this->resources = array_merge($this->resources, $resources);
    }

    public function registerRoutes($slug, $resource = null)
    {
        $resource = $resource ? (is_object($resource) ? get_class($resource) : $resource) : null;

        Route::domain(config('aura.domain'))
            ->middleware(config('aura-settings.middleware.aura-admin'))
            ->prefix(config('aura.path')) // This is likely 'admin' from your config
            ->name('aura.')
            ->group(function () use ($slug, $resource) {
                Route::get("/{$slug}", $resource ? $resource::indexComponent() : Index::class)->name("{$slug}.index");
                Route::get("/{$slug}/create", $resource ? $resource::createComponent() : Create::class)->name("{$slug}.create");
                Route::get("/{$slug}/{id}/edit", $resource ? $resource::editComponent() : Edit::class)->name("{$slug}.edit");
                Route::get("/{$slug}/{id}", $resource ? $resource::viewComponent() : View::class)->name("{$slug}.view");
            });
    }

    /** @param  list<SettingsPage>  $pages */
    public function registerSettingsPages(string $source, array $pages): void
    {
        if (! app()->bound(SettingsRegistry::class)) {
            throw new LogicException('Settings pages require Aura to be resolved through the application container.');
        }

        app(SettingsRegistry::class)->register($source, $pages);
    }

    public function registerWidgets(array $widgets): void
    {
        $this->widgets = array_merge($this->widgets, $widgets);
    }

    public function scripts()
    {
        return view('aura::components.layout.scripts');
    }

    public function setting(string $key, mixed $default = null, ?int $teamId = null): mixed
    {
        return app(SettingsStore::class)->get($key, $default, $teamId);
    }

    public function styles()
    {
        return view('aura::components.layout.styles');
    }

    public function updateOption($key, $value)
    {
        if (config('aura.teams')) {
            auth()->user()->currentTeam->updateOption($key, $value);
        } else {
            Option::withoutGlobalScopes([app(TeamScope::class)])->updateOrCreate(['name' => $key], ['value' => $value]);
        }

        // Invalidate the exact keys getOption() reads. Team::updateOption()
        // forgets its own `team.{id}.{key}` cache entry, which is a different
        // key from the one getOption() writes — without this a write stays
        // invisible for the rest of the hour-long TTL.
        Cache::forget('aura.'.$key);

        if ($teamId = optional(auth()->user())->current_team_id) {
            Cache::forget($teamId.'.aura.'.$key);
        }
    }

    /**
     * Get the name of the user model used by the application.
     *
     * @return string
     */
    public static function userModel()
    {
        return static::$userModel;
    }

    public static function useUserModel(string $model)
    {
        static::$userModel = $model;

        return new static;
    }

    /**
     * A script from Aura's published libs (date picker, color picker, editors). It uses a copy of the
     * app's Vite: the app's dev server writes public/hot, and Aura's files are not there.
     */
    public function viteLib(string $entry)
    {
        return (clone Vite::getFacadeRoot())
            ->useHotFile(public_path('vendor/aura/libs/hot'))
            ->useBuildDirectory('vendor/aura/libs')
            ->withEntryPoints([$entry]);
    }

    public function viteScripts()
    {
        return Vite::getFacadeRoot()
            ->useHotFile('vendor/aura/hot')
            ->useBuildDirectory('vendor/aura')->withEntryPoints([
                'resources/js/app.js',
            ]);
    }

    public function viteStyles()
    {
        return Vite::getFacadeRoot()
            ->useHotFile('vendor/aura/hot')
            ->useBuildDirectory('vendor/aura')->withEntryPoints([
                'resources/css/app.css',
            ]);
    }

    /**
     * Optional `aura.navigation.items` config, keyed by item slug: `group`, `sort`, `dropdown`
     * and `name` replace the item's values, `icon` takes an `x-aura::icon` name or raw SVG,
     * `hidden` drops the item. Runs after the navigation hooks, so plugin items can be moved too.
     */
    protected function applyNavigationConfig($items)
    {
        $overrides = config('aura.navigation.items') ?: [];

        if ($overrides === []) {
            return $items;
        }

        return $items
            ->reject(fn ($item) => (bool) ($overrides[$item['slug'] ?? '']['hidden'] ?? false))
            ->map(function ($item) use ($overrides) {
                $override = $overrides[$item['slug'] ?? ''] ?? [];

                $item = array_merge($item, array_intersect_key($override, array_flip(['group', 'sort', 'dropdown', 'name'])));

                if (isset($override['icon'])) {
                    $item['icon'] = view()->exists('aura::components.icon.'.$override['icon'])
                        ? view('aura::components.icon.'.$override['icon'])->render()
                        : $override['icon'];
                }

                return $item;
            })
            ->values();
    }

    /**
     * Optional `aura.navigation.groups` config: the listed groups come first, in that order;
     * groups it does not list keep their place after them.
     */
    protected function orderNavigationGroups(array $groups): array
    {
        $ordered = [];

        foreach (config('aura.navigation.groups') ?: [] as $group) {
            if (array_key_exists($group, $groups)) {
                $ordered[$group] = $groups[$group];
            }
        }

        return $ordered + $groups;
    }

    /** @return list<string> */
    private function settingsPageSlugs(): array
    {
        if (! app()->bound(SettingsRegistry::class)) {
            return [];
        }

        return array_map(fn (SettingsPage $page): string => $page->slug, app(SettingsRegistry::class)->pages());
    }
}
