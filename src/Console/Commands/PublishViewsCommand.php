<?php

namespace Ganadev\FileManager\Console\Commands;

use Illuminate\Console\Command;

class PublishViewsCommand extends Command
{
    protected $signature = 'file-manager:views {--force : Overwrite published views}';

    protected $description = 'Publish File Manager Blade views for customization';

    public function handle(): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'file-manager-views',
            '--force' => (bool) $this->option('force'),
        ]);

        $this->info('File Manager views published.');

        return self::SUCCESS;
    }
}
