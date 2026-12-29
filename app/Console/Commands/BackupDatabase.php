<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('clinic:backup {--trigger=scheduled}')]
#[Description('Create an encrypted backup and remove expired ones')]
class BackupDatabase extends Command
{
    public function handle(BackupService $backups): int
    {
        $backup = $backups->create((string) $this->option('trigger'));
        $removed = $backups->prune();
        $this->info("Created {$backup->filename} ({$backup->row_count} records). Removed {$removed} expired.");

        return self::SUCCESS;
    }
}
