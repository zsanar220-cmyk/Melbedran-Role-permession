<?php

namespace Melbedran\RolePermession;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Melbedran\RolePermession\Console\InstallCommand;
use Melbedran\RolePermession\Console\UninstallCommand;
use Melbedran\RolePermession\Support\AbilityManager;

class RolePermessionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/role-permession.php', 'role-permession');

        $this->app->singleton(AbilityManager::class, fn () => new AbilityManager);
    }

    public function boot(): void
    {
        $this->syncLegacyAbilitiesConfig();

        $this->publishes([
            __DIR__.'/../config/role-permession.php' => config_path('role-permession.php'),
        ], 'role-permession-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'role-permession-migrations');

        $this->publishes([
            __DIR__.'/../stubs/routes/role-permession.php' => base_path('routes/role-permession.php'),
        ], 'role-permession-routes');

        $this->publishes([
            __DIR__.'/../stubs/controllers' => app_path('Http/Controllers/RolePermession'),
        ], 'role-permession-controllers');

        $this->publishes([
            __DIR__.'/../resources/js' => resource_path('js/vendor/melbedran-role-permession'),
        ], 'role-permession-js');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/role-permession'),
        ], 'role-permession-views');

        if (config('role-permession.load_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'role-permession');

        if (config('role-permession.ui.enabled', true)) {
            $publishedRoutes = base_path('routes/role-permession.php');

            $this->loadRoutesFrom(
                file_exists($publishedRoutes)
                    ? $publishedRoutes
                    : __DIR__.'/../routes/web.php'
            );
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                UninstallCommand::class,
            ]);
        }

        if (config('role-permession.register_gates', true)) {
            $this->app->make(AbilityManager::class)->registerGates();
        }

        $this->registerBladeDirectives();
    }

    /**
     * Optional: if host app has config/abilities.php, use it as the catalog.
     */
    protected function syncLegacyAbilitiesConfig(): void
    {
        $legacy = config('abilities');

        if (! is_array($legacy) || $legacy === []) {
            return;
        }

        config(['role-permession.abilities' => $legacy]);
    }

    protected function registerBladeDirectives(): void
    {
        if (! config('role-permession.blade.enabled', true)) {
            return;
        }

        $can = config('role-permession.blade.can', 'canAbility');
        $cannot = config('role-permession.blade.cannot', 'cannotAbility');
        $canAny = config('role-permession.blade.canAny', 'canAnyAbility');
        $canAll = config('role-permession.blade.canAll', 'canAllAbility');

        Blade::if($can, function (string $ability) {
            return app(AbilityManager::class)->userAllows(auth()->user(), $ability);
        });

        Blade::if($cannot, function (string $ability) {
            return ! app(AbilityManager::class)->userAllows(auth()->user(), $ability);
        });

        Blade::if($canAny, function (...$abilities) {
            $manager = app(AbilityManager::class);
            $user = auth()->user();

            foreach ($abilities as $ability) {
                if ($manager->userAllows($user, $ability)) {
                    return true;
                }
            }

            return false;
        });

        Blade::if($canAll, function (...$abilities) {
            $manager = app(AbilityManager::class);
            $user = auth()->user();

            foreach ($abilities as $ability) {
                if (! $manager->userAllows($user, $ability)) {
                    return false;
                }
            }

            return true;
        });
    }
}
