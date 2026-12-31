<?php

namespace App\Console\Commands;

use App\Services\System\BackupService;
use Illuminate\Console\Command;
use Throwable;

class RestoreCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:restore
        {file : Path to the backup ZIP archive}
        {--no-safety-backup : Skip creating a pre-restore safety backup}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore database data and uploaded public files from a portable ZIP backup.';

    public function handle(BackupService $backupService): int
    {
        $file = (string) $this->argument('file');
        $createSafety = ! (bool) $this->option('no-safety-backup');

        try {
            $result = $backupService->restoreFromZip($file, $createSafety);
            $this->info("Restored {$result['restored_rows']} rows and {$result['restored_files']} files.");
            if (! empty($result['safety_backup'])) {
                $this->info("Pre-restore safety backup: {$result['safety_backup']}");
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Restore failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
