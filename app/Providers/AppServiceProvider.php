<?php

namespace OGame\Providers;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use OGame\Exceptions\Handler;
use OGame\Factories\PlanetServiceFactory;
use OGame\Factories\PlayerServiceFactory;
use OGame\Http\ViewComposers\InterfaceComposer;
use OGame\Models\User;
use OGame\Observers\UserObserver;
use OGame\Services\BoosterService;
use OGame\Services\DarkMatterService;
use OGame\Services\InstallationService;
use OGame\Services\OfficerService;
use OGame\Services\SettingsService;
use OGame\Services\StoryService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    final public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Legacy JS bundles are plain concatenated scripts that rely on jQuery globals
        // and must not be treated as ES modules.
        Vite::useScriptTagAttributes(['type' => false]);

        // Prepares the frame that surrounds every ingame page.
        view()->composer('ingame.layouts.frame', InterfaceComposer::class);

        // Register model observers
        User::observe(UserObserver::class);
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    final public function register(): void
    {
        $this->app->singleton(function ($app): SettingsService {
            return new SettingsService();
        });

        $this->app->singleton(function ($app): PlayerServiceFactory {
            return new PlayerServiceFactory();
        });

        $this->app->singleton(function ($app): PlanetServiceFactory {
            return new PlanetServiceFactory(
                $app->make(SettingsService::class),
                $app->make(PlayerServiceFactory::class)
            );
        });

        // Everyone has to see the same contracts, as they are asked for in every calculation.
        $this->app->scoped(function ($app): OfficerService {
            return new OfficerService($app->make(DarkMatterService::class));
        });

        $this->app->scoped(function ($app): BoosterService {
            return new BoosterService($app->make(OfficerService::class));
        });

        // What a base produces depends on the installation of its region.
        $this->app->scoped(InstallationService::class);

        // Many things that happen in the game ask what is already done in the campaign.
        $this->app->scoped(StoryService::class);

        $this->app->singleton(ExceptionHandler::class, Handler::class);
    }
}
