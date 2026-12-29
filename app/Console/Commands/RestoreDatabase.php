<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('clinic:restore {file : Path to a .dcmsbak file} {--check : Only verify the file} {--force : Skip the confirmation}')]
#[Description('Verify a backup file and replace all clinic data with it')]
class RestoreDatabase extends Command
{
    public function handle(BackupService $backups): int
    {
        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error('File not found.');

            return self::FAILURE;
        }

        try {
            $rows = $backups->verify($file);
            $this->info("The file is complete and holds {$rows} records.");
            if ($this->option('check')) {
                return self::SUCCESS;
            }
            if (! $this->option('force') && ! $this->confirm('Replace ALL current clinic data with this backup?')) {
                return self::FAILURE;
            }
            $this->info('Restored '.$backups->restore($file).' records. Everyone must sign in again.');

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
