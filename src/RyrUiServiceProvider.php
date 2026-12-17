<?php

namespace Ryr\Ui;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Ryr\Ui\Http\Controllers\AssetController;

class RyrUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ryr-ui.php', 'ryr-ui');

        $this->app->singleton(AssetManager::class, fn ($app) => new AssetManager(
            dirname(__DIR__).DIRECTORY_SEPARATOR.'dist',
            (array) $app['config']->get('ryr-ui', []),
        ));
    }

    public function boot(): void
    {
        // <x-ryr::button>, <x-ryr::panel>… Apps never publish or copy these views.
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'ryr');

        Blade::directive('ryrStyles', fn (string $expression) => '<?php echo app(\\Ryr\\Ui\\AssetManager::class)->styles('.($expression ?: '[]').'); ?>');
        Blade::directive('ryrScripts', fn (string $expression) => '<?php echo app(\\Ryr\\Ui\\AssetManager::class)->scripts('.($expression ?: '[]').'); ?>');
        Blade::directive('ryrFavicons', fn (string $expression) => '<?php echo app(\\Ryr\\Ui\\AssetManager::class)->favicons('.$expression.'); ?>');
        Blade::directive('ryrHtmlAttributes', fn (string $expression) => '<?php echo app(\\Ryr\\Ui\\AssetManager::class)->htmlAttributes('.$expression.'); ?>');

        $this->registerRoute();

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/ryr-ui.php' => config_path('ryr-ui.php')], 'ryr-ui-config');
        }
    }

    private function registerRoute(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $config = (array) $this->app['config']->get('ryr-ui.route', []);
        $prefix = trim((string) ($config['prefix'] ?? 'ryr-ui'), '/');

        Route::get($prefix.'/{file}', AssetController::class)
            ->where('file', '[A-Za-z0-9][A-Za-z0-9_-]*\.(css|js|json|svg|png)')
            ->middleware((array) ($config['middleware'] ?? []))
            ->name('ryr-ui.asset');
    }
}
