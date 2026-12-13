<?php

namespace Ganadev\FileManager;

use Ganadev\FileManager\Console\Commands\AssetsCommand;
use Ganadev\FileManager\Console\Commands\InstallCommand;
use Ganadev\FileManager\Console\Commands\PublishViewsCommand;
use Ganadev\FileManager\Console\Commands\PurgeTrashCommand;
use Ganadev\FileManager\Contracts\MediaUsageResolver;
use Ganadev\FileManager\Http\Interfaces\FileManagerInterface;
use Ganadev\FileManager\Http\UseCases\FileManagerUseCase;
use Ganadev\FileManager\Services\ImageProcessor;
use Ganadev\FileManager\Services\NullMediaUsageResolver;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class FileManagerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/file-manager.php', 'file-manager');

        $this->app->singleton(ImageProcessor::class);
        $this->app->bind(FileManagerInterface::class, FileManagerUseCase::class);

        $this->app->bind(MediaUsageResolver::class, function ($app) {
            $resolver = config('file-manager.usage_resolver');

            if (is_string($resolver) && class_exists($resolver)) {
                return $app->make($resolver);
            }

            return new NullMediaUsageResolver;
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'file-manager');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if (config('file-manager.routes', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        config()->set('filesystems.disks.'.config('file-manager.private_disk', 'file-manager-private'), [
            'driver' => 'local',
            'root' => storage_path('app/file-manager-private'),
            'serve' => false,
            'throw' => false,
        ]);

        View::share('fmRouteName', config('file-manager.route_name', 'admin.file-manager'));

        Blade::componentNamespace('Ganadev\\FileManager\\View\\Components', 'file-manager');

        Blade::directive('fileManagerStyles', fn (): string => '<?php echo \\Ganadev\\FileManager\\Support\\Asset::styles(); ?>');
        Blade::directive('fileManagerVendorStyles', fn (): string => '<?php echo \\Ganadev\\FileManager\\Support\\Asset::vendorStyles(); ?>');
        Blade::directive('fileManagerScripts', fn (): string => '<?php echo \\Ganadev\\FileManager\\Support\\Asset::scripts(); ?>');
        Blade::directive('fileManagerVendorScripts', fn (): string => '<?php echo \\Ganadev\\FileManager\\Support\\Asset::vendorScripts(); ?>');
        Blade::directive('fileManagerPickerScripts', fn (): string => '<?php echo \\Ganadev\\FileManager\\Support\\Asset::pickerScripts(); ?>');

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                AssetsCommand::class,
                PublishViewsCommand::class,
                PurgeTrashCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../config/file-manager.php' => config_path('file-manager.php'),
            ], 'file-manager-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/file-manager'),
            ], 'file-manager-views');

            $this->publishes([
                __DIR__.'/../dist' => public_path('vendor/file-manager'),
            ], 'file-manager-assets');
        }
    }
}
