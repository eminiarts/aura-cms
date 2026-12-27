<?php

namespace Aura\Base\Providers;

use Aura\Base\Facades\DynamicFunctions;
use Aura\Base\Livewire\CreateResource;
use Aura\Base\Navigation\Navigation;
use Aura\Base\Settings\SettingsPageAuthorizer;
use Aura\Base\Settings\SettingsRegistry;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        $isSuperAdmin = DynamicFunctions::add(fn () => auth()->user()->isSuperAdmin());

        Navigation::add(array_filter([
            config('aura.features.dashboard') ? [
                'icon' => "<x-aura::icon icon='dashboard' />",
                'name' => 'Dashboard',
                'slug' => 'dashboard',
                'sort' => 0,
                'group' => 'Aura',
                'route' => 'aura.dashboard',
            ] : null,
            config('aura.features.create_resource') ? [
                'icon' => "<x-aura::icon icon='collection' />",
                'name' => 'Create resource',
                'slug' => 'create_resource',
                'group' => 'settings',
                'sort' => 300,
                'onclick' => "Livewire.dispatch('openModal', { component : 'aura::create-resource' })",
                'route' => false,
                'conditional_logic' => DynamicFunctions::add(fn () => CreateResource::availableTo(auth()->user())),
            ] : null,
            config('aura.features.settings') ? [
                'icon' => "<x-aura::icon icon='brush' />",
                'name' => 'Appearance',
                'slug' => 'settings',
                'group' => 'settings',
                'sort' => 300,
                'route' => 'aura.settings',
                'conditional_logic' => $isSuperAdmin,
            ] : null,
        ]));

        // Plugins register their pages after this provider boots, so resolve them when the sidebar renders.
        if (config('aura.features.settings')) {
            app('hook_manager')->addHook('navigation', function ($navigation) {
                foreach (app(SettingsRegistry::class)->pages() as $page) {
                    // Hooks run inside the per-user navigation build, so check access here.
                    // DynamicFunctions keys closures by source line, which would collapse every page onto the first one.
                    if ($page->slug === 'general' || ! app(SettingsPageAuthorizer::class)->canView($page, auth()->user())) {
                        continue;
                    }

                    $navigation->push([
                        'icon' => View::exists('aura::components.icon.'.$page->icon) ? "<x-aura::icon icon='{$page->icon}' />" : '',
                        'name' => $page->title,
                        'slug' => 'settings-'.$page->slug,
                        'group' => 'settings',
                        'sort' => 301 + $page->order,
                        'route' => route('aura.settings.page', $page->slug),
                    ]);
                }

                return $navigation;
            });
        }

        // Validator::extend('json', function ($attribute, $value, $parameters, $validator) {
        //     json_decode($value);
        //     return json_last_error() === JSON_ERROR_NONE;
        // });

    }

    /**
     * Register any application services.
     */
    public function register(): void {}
}
