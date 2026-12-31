<?php

namespace App\Services\System;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use ZipArchive;

class BackupService
{
    /**
     * Tables excluded from portable JSON snapshots because they hold
     * framework runtime state rather than business data.
     *
     * @var array<int, string>
     */
    private const EXCLUDED_TABLES = [
        'migrations',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'sqlite_sequence',
    ];

    public function backupDirectory(): string
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    /**
     * List stored backup archives newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listBackups(): array
    {
        $dir = $this->backupDirectory();
        $files = glob($dir.DIRECTORY_SEPARATOR.'*.zip') ?: [];
        $backups = [];

        foreach ($files as $filePath) {
            $filename = basename($filePath);
            $manifest = $this->readManifest($filePath);

            $backups[] = [
                'filename' => $filename,
                'size_bytes' => filesize($filePath) ?: 0,
                'modified_at' => date('Y-m-d H:i:s', filemtime($filePath) ?: time()),
                'created_at' => $manifest['created_at'] ?? date('c', filemtime($filePath) ?: time()),
                'db_driver' => $manifest['db_driver'] ?? 'unknown',
                'files_count' => (int) ($manifest['files_count'] ?? 0),
                'table_count' => is_array($manifest['tables'] ?? null) ? count($manifest['tables']) : 0,
                'row_count' => is_array($manifest['tables'] ?? null) ? (int) array_sum($manifest['tables']) : 0,
            ];
        }

        usort($backups, fn (array $a, array $b): int => strcmp((string) $b['modified_at'], (string) $a['modified_at']));

        return $backups;
    }

    /**
     * Resolve a safe stored backup path.
     */
    public function getBackupPath(string $filename): string
    {
        $safeName = basename($filename);

        if ($safeName === '' || ! str_ends_with(strtolower($safeName), '.zip') || str_contains($safeName, '..')) {
            throw new RuntimeException('Invalid backup filename.');
        }

        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.$safeName;

        if (! File::exists($path)) {
            throw new RuntimeException("Backup file '{$safeName}' was not found.");
        }

        return $path;
    }

    /**
     * Create a full ZIP backup containing portable database data and uploaded public files.
     *
     * @return array<string, mixed>
     */
    public function createBackup(string $prefix = 'cctv-erp-backup', ?string $destinationPath = null): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required for backups.');
        }

        $timestamp = now()->format('Y-m-d_H-i-s');
        $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '-', $prefix) ?: 'cctv-erp-backup';
        $filename = "{$safePrefix}-{$timestamp}.zip";
        $zipPath = $destinationPath ?: ($this->backupDirectory().DIRECTORY_SEPARATOR.$filename);

        File::ensureDirectoryExists(dirname($zipPath));

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $tablesData = [];
        $tableCounts = [];

        foreach ($this->applicationTables() as $table) {
            $rows = $connection->table($table)
                ->get()
                ->map(fn (object $row): array => (array) $row)
                ->all();

            $tablesData[$table] = $rows;
            $tableCounts[$table] = count($rows);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Could not create backup archive at {$zipPath}.");
        }

        $dataJson = json_encode($tablesData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $zip->addFromString('database/data.json', $dataJson);

        $hasSqliteFile = false;
        $tempSqlitePath = null;

        if ($driver === 'sqlite') {
            $dbPath = (string) config('database.connections.sqlite.database');
            if ($dbPath !== '' && $dbPath !== ':memory:' && File::exists($dbPath)) {
                $tempSqlitePath = storage_path('app/backups/.tmp-sqlite-'.uniqid('', true).'.sqlite');
                if (@copy($dbPath, $tempSqlitePath)) {
                    $zip->addFile($tempSqlitePath, 'database/database.sqlite');
                    $hasSqliteFile = true;
                }
            }
        }

        $publicDisk = Storage::disk('public');
        $publicFiles = $publicDisk->allFiles();
        $filesCount = 0;

        foreach ($publicFiles as $relativePath) {
            if (basename($relativePath) === '.gitignore' || str_contains($relativePath, '..')) {
                continue;
            }

            $content = $publicDisk->get($relativePath);
            if ($content !== null) {
                $zip->addFromString('storage/public/'.ltrim(str_replace('\\', '/', $relativePath), '/'), $content);
                $filesCount++;
            }
        }

        $manifest = [
            'app_name' => config('app.name', 'CCTV Shop ERP'),
            'format' => 'portable-json-v1',
            'created_at' => now()->toIso8601String(),
            'db_driver' => $driver,
            'has_sqlite_file' => $hasSqliteFile,
            'tables' => $tableCounts,
            'files_count' => $filesCount,
        ];

        $zip->addFromString(
            'manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );

        $zip->close();

        if ($tempSqlitePath !== null && File::exists($tempSqlitePath)) {
            @unlink($tempSqlitePath);
        }

        return [
            'filename' => basename($zipPath),
            'path' => $zipPath,
            'size_bytes' => filesize($zipPath) ?: 0,
            'manifest' => $manifest,
        ];
    }

    /**
     * Restore database and public storage files from a backup ZIP archive.
     *
     * @return array<string, mixed>
     */
    public function restoreFromZip(string $zipPath, bool $createSafetyBackup = true): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required for restoring backups.');
        }

        if (! File::exists($zipPath)) {
            throw new RuntimeException('Backup file does not exist.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Unable to open the backup ZIP file.');
        }

        try {
            $manifestRaw = $zip->getFromName('manifest.json');
            $dataRaw = $zip->getFromName('database/data.json');

            if ($manifestRaw === false || $dataRaw === false) {
                throw new RuntimeException('Invalid backup archive: missing manifest.json or database/data.json.');
            }

            $manifest = json_decode($manifestRaw, true, 512, JSON_THROW_ON_ERROR);
            $tablesData = json_decode($dataRaw, true, 512, JSON_THROW_ON_ERROR);

            if (! is_array($manifest) || ! is_array($tablesData)) {
                throw new RuntimeException('Invalid database snapshot payload.');
            }

            $safetyBackup = null;
            if ($createSafetyBackup) {
                $safetyBackup = $this->createBackup('pre-restore-safety');
            }

            $restoredRows = $this->restoreDatabaseTables($tablesData);
            $restoredFiles = $this->restorePublicStorage($zip);
        } finally {
            $zip->close();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        try {
            Artisan::call('cache:clear');
        } catch (\Throwable) {
            // Cache clear is best-effort during restore.
        }

        return [
            'manifest' => $manifest,
            'restored_rows' => $restoredRows,
            'restored_files' => $restoredFiles,
            'safety_backup' => $safetyBackup['filename'] ?? null,
        ];
    }

    public function deleteBackup(string $filename): void
    {
        $path = $this->getBackupPath($filename);
        File::delete($path);
    }

    /**
     * @return array<int, string>
     */
    private function applicationTables(): array
    {
        $tables = Schema::getTables();
        $names = [];

        foreach ($tables as $table) {
            $name = is_array($table) ? ($table['name'] ?? '') : (string) $table;
            if ($name === '' || in_array($name, self::EXCLUDED_TABLES, true)) {
                continue;
            }
            $names[] = $name;
        }

        sort($names);

        return $names;
    }

    /**
     * @param  array<mixed, mixed>  $tablesData
     */
    private function restoreDatabaseTables(array $tablesData): int
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $totalRows = 0;
        $tableKeys = array_values(array_filter(array_keys($tablesData), fn (mixed $k): bool => is_string($k)));

        $this->setForeignKeyChecks($driver, false);

        try {
            $connection->transaction(function () use ($connection, $tablesData, $tableKeys, &$totalRows): void {
                $orderedTables = $this->topologicallySortedTables($this->applicationTables());

                // Delete children before parents so foreign keys stay satisfied even inside an active transaction.
                foreach (array_reverse($orderedTables) as $table) {
                    $connection->table($table)->delete();
                }

                // Insert parents before children; also handle any extra backup tables not in current list.
                $insertOrder = array_values(array_unique(array_merge($orderedTables, $tableKeys)));

                foreach ($insertOrder as $table) {
                    if (in_array($table, self::EXCLUDED_TABLES, true) || ! Schema::hasTable($table)) {
                        continue;
                    }

                    $rows = $tablesData[$table] ?? null;
                    if (! is_array($rows) || count($rows) === 0) {
                        continue;
                    }

                    $columns = array_flip(Schema::getColumnListing($table));
                    $filteredRows = [];

                    foreach ($rows as $row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        $filtered = array_intersect_key($row, $columns);
                        if ($filtered !== []) {
                            $filteredRows[] = $filtered;
                        }
                    }

                    foreach (array_chunk($filteredRows, 200) as $chunk) {
                        $connection->table($table)->insert($chunk);
                        $totalRows += count($chunk);
                    }
                }
            });

            $this->resetAutoIncrements($driver, $tableKeys);
        } finally {
            $this->setForeignKeyChecks($driver, true);
        }

        return $totalRows;
    }

    /**
     * Sort tables so referenced parent tables come before referencing child tables.
     *
     * @param  array<int, string>  $tables
     * @return array<int, string>
     */
    private function topologicallySortedTables(array $tables): array
    {
        $tableSet = array_flip($tables);
        $deps = [];

        foreach ($tables as $table) {
            $deps[$table] = [];
            foreach (Schema::getForeignKeys($table) as $fk) {
                $foreignTable = $fk['foreign_table'] ?? '';
                if ($foreignTable !== '' && $foreignTable !== $table && isset($tableSet[$foreignTable])) {
                    $deps[$table][$foreignTable] = true;
                }
            }
        }

        $sorted = [];
        $visited = [];

        $visit = function (string $table) use (&$visit, &$sorted, &$visited, $deps): void {
            if (($visited[$table] ?? '') === 'done' || ($visited[$table] ?? '') === 'visiting') {
                return;
            }

            $visited[$table] = 'visiting';
            foreach (array_keys($deps[$table] ?? []) as $parent) {
                $visit($parent);
            }
            $visited[$table] = 'done';
            $sorted[] = $table;
        };

        foreach ($tables as $table) {
            $visit($table);
        }

        return $sorted;
    }

    private function setForeignKeyChecks(string $driver, bool $enabled): void
    {
        $connection = DB::connection();

        if ($driver === 'sqlite') {
            $connection->statement('PRAGMA foreign_keys = '.($enabled ? 'ON' : 'OFF'));
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $connection->statement('SET FOREIGN_KEY_CHECKS = '.($enabled ? '1' : '0'));
        }
    }

    /**
     * @param  array<int, string>  $tables
     */
    private function resetAutoIncrements(string $driver, array $tables): void
    {
        $connection = DB::connection();

        if ($driver === 'sqlite') {
            $hasSequence = Schema::hasTable('sqlite_sequence');
            if (! $hasSequence) {
                return;
            }

            foreach ($tables as $table) {
                if (in_array($table, self::EXCLUDED_TABLES, true) || ! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id')) {
                    continue;
                }

                $maxId = (int) ($connection->table($table)->max('id') ?? 0);
                $connection->table('sqlite_sequence')->where('name', $table)->delete();
                if ($maxId > 0) {
                    $connection->table('sqlite_sequence')->insert([
                        'name' => $table,
                        'seq' => $maxId,
                    ]);
                }
            }

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            foreach ($tables as $table) {
                if (in_array($table, self::EXCLUDED_TABLES, true) || ! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id')) {
                    continue;
                }

                $nextId = ((int) ($connection->table($table)->max('id') ?? 0)) + 1;
                $safeTable = str_replace('`', '', $table);
                $connection->statement("ALTER TABLE `{$safeTable}` AUTO_INCREMENT = {$nextId}");
            }
        }
    }

    private function restorePublicStorage(ZipArchive $zip): int
    {
        $publicDisk = Storage::disk('public');

        foreach ($publicDisk->allFiles() as $existingFile) {
            if (basename($existingFile) === '.gitignore') {
                continue;
            }
            $publicDisk->delete($existingFile);
        }

        $restoredFiles = 0;
        $prefix = 'storage/public/';

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if ($entryName === false || ! str_starts_with($entryName, $prefix) || str_ends_with($entryName, '/')) {
                continue;
            }

            $relativePath = substr($entryName, strlen($prefix));
            $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');

            if ($relativePath === '' || str_contains($relativePath, '..')) {
                continue;
            }

            $contents = $zip->getFromIndex($i);
            if ($contents !== false) {
                $publicDisk->put($relativePath, $contents);
                $restoredFiles++;
            }
        }

        return $restoredFiles;
    }

    /**
     * @return array<string, mixed>
     */
    private function readManifest(string $zipPath): array
    {
        if (! class_exists(ZipArchive::class)) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return [];
        }

        try {
            $raw = $zip->getFromName('manifest.json');
            if ($raw === false) {
                return [];
            }

            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        } finally {
            $zip->close();
        }
    }
}
