<?php

namespace App\Console\Commands;

use App\Services\System\BackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:backup {--path= : Optional destination ZIP file path}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a portable ZIP backup of the database and uploaded public files.';

    public function handle(BackupService $backupService): int
    {
        try {
            $path = $this->option('path');
            $destination = is_string($path) && trim($path) !== '' ? trim($path) : null;

            $result = $backupService->createBackup('cctv-erp-backup', $destination);
            $this->info("Backup created: {$result['path']} ({$result['size_bytes']} bytes)");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
