<?php

namespace Ganadev\FileManager\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'file-manager:install {--force : Overwrite published config and assets} {--migrate : Run migrations after publishing}';

    protected $description = 'Publish File Manager config, assets, and prepare private storage';

    public function handle(): int
    {
        File::deleteDirectory(public_path(config('file-manager.asset_path', 'vendor/file-manager')));

        $this->call('vendor:publish', [
            '--tag' => 'file-manager-config',
            '--force' => (bool) $this->option('force'),
        ]);

        $this->call('vendor:publish', [
            '--tag' => 'file-manager-assets',
            '--force' => true,
        ]);

        $privatePath = storage_path('app/file-manager-private');

        File::ensureDirectoryExists($privatePath);

        $this->line('Private storage: '.$privatePath);

        if ($this->option('migrate')) {
            $this->call('migrate', ['--force' => true]);
        }

        $this->newLine();
        $this->info('File Manager installed.');
        $this->line('1. Set the file-manager middleware in config/file-manager.php.');
        $this->line('2. Run: php artisan migrate');
        $this->line('3. Open: '.url(config('file-manager.route_prefix', 'admin/file-manager')));
        $this->line('4. Use the picker in a form: <x-file-manager::picker name="image" />');

        return self::SUCCESS;
    }
}
