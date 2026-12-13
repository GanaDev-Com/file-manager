<?php

namespace Ganadev\FileManager\Console\Commands;

use Ganadev\FileManager\Services\TrashService;
use Illuminate\Console\Command;

class PurgeTrashCommand extends Command
{
    protected $signature = 'file-manager:purge-trash {--days= : Override retention days}';

    protected $description = 'Permanently remove expired File Manager trash entries';

    public function handle(TrashService $trashService): int
    {
        $days = (int) ($this->option('days') ?? config('file-manager.trash_retention_days', 30));

        $count = $trashService->purgeExpired($days);

        $this->info("Purged {$count} trash entr".($count === 1 ? 'y' : 'ies').'.');

        return self::SUCCESS;
    }
}
