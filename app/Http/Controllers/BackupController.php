<?php

namespace App\Http\Controllers;

use App\Services\System\BackupService;
use App\Services\System\SystemConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function __construct(
        protected BackupService $backupService,
        protected SystemConfigService $systemConfigService
    ) {}

    public function index(): View
    {
        return view('settings.backups', [
            'backups' => $this->backupService->listBackups(),
            'systemInfo' => $this->systemConfigService->connectionSummary(),
        ]);
    }

    public function store(): RedirectResponse
    {
        try {
            $result = $this->backupService->createBackup();

            return redirect()
                ->route('settings.backups.index')
                ->with('success', "Backup '{$result['filename']}' created successfully.");
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Failed to create backup: '.$e->getMessage());
        }
    }

    public function download(string $filename): BinaryFileResponse|RedirectResponse
    {
        try {
            $path = $this->backupService->getBackupPath($filename);

            return response()->download($path, basename($path));
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', $e->getMessage());
        }
    }

    public function restore(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_restore' => ['required', 'accepted'],
            'stored_filename' => ['nullable', 'string', 'required_without:backup_file'],
            'backup_file' => ['nullable', 'file', 'mimes:zip', 'max:102400', 'required_without:stored_filename'],
        ], [
            'confirm_restore.accepted' => 'Please confirm that you want to replace the current database and uploaded files.',
            'stored_filename.required_without' => 'Please select a stored backup or upload a backup ZIP file.',
            'backup_file.required_without' => 'Please select a stored backup or upload a backup ZIP file.',
        ]);

        try {
            $zipPath = $request->hasFile('backup_file')
                ? $request->file('backup_file')->getRealPath()
                : $this->backupService->getBackupPath((string) $request->input('stored_filename'));

            if (! is_string($zipPath) || $zipPath === '') {
                throw new \RuntimeException('Invalid backup source.');
            }

            $result = $this->backupService->restoreFromZip($zipPath, true);

            return redirect()
                ->route('settings.backups.index')
                ->with(
                    'success',
                    sprintf(
                        'Backup restored (%d rows, %d files). Safety backup saved as %s.',
                        $result['restored_rows'],
                        $result['restored_files'],
                        $result['safety_backup'] ?? 'none'
                    )
                );
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Restore failed: '.$e->getMessage());
        }
    }

    public function destroy(string $filename): RedirectResponse
    {
        try {
            $this->backupService->deleteBackup($filename);

            return redirect()
                ->route('settings.backups.index')
                ->with('success', "Backup '{$filename}' deleted.");
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', $e->getMessage());
        }
    }
}
