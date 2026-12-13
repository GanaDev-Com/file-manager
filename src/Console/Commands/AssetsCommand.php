<?php

namespace Ganadev\FileManager\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class AssetsCommand extends Command
{
    protected $signature = 'file-manager:assets {--force : Overwrite published assets}';

    protected $description = 'Publish File Manager CSS and JavaScript assets';

    public function handle(): int
    {
        File::deleteDirectory(public_path(config('file-manager.asset_path', 'vendor/file-manager')));

        $this->call('vendor:publish', [
            '--tag' => 'file-manager-assets',
            '--force' => (bool) $this->option('force'),
        ]);

        $this->info('File Manager assets published.');

        return self::SUCCESS;
    }
}
