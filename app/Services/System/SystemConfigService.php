<?php

namespace App\Services\System;

use Illuminate\Support\Facades\File;
use ZipArchive;

class SystemConfigService
{
    /**
     * Summarize the current installation mode, database target, and LAN access URLs.
     *
     * @return array<string, mixed>
     */
    public function connectionSummary(): array
    {
        $installConfig = $this->readJsonFile(storage_path('app/install-config.json'));
        $serverState = $this->readJsonFile(storage_path('app/server.json'));

        $driver = (string) config('database.default');
        $connConfig = config("database.connections.{$driver}", []);

        $bindHost = (string) ($serverState['bind_host'] ?? $installConfig['bind_host'] ?? '127.0.0.1');
        $port = (int) ($serverState['port'] ?? $installConfig['port'] ?? 8000);
        $installMode = (string) ($installConfig['install_mode'] ?? ($bindHost === '0.0.0.0' ? 'server' : 'standalone'));

        $lanUrls = [];
        if (isset($serverState['lan_urls']) && is_array($serverState['lan_urls'])) {
            $lanUrls = $serverState['lan_urls'];
        } elseif ($bindHost === '0.0.0.0') {
            $lanUrls = $this->detectLanUrls($port);
        }

        return [
            'install_mode' => $installMode,
            'db_connection' => $driver,
            'db_host' => (string) ($connConfig['host'] ?? 'local'),
            'db_port' => (string) ($connConfig['port'] ?? ''),
            'db_database' => (string) ($connConfig['database'] ?? ''),
            'bind_host' => $bindHost,
            'port' => $port,
            'lan_urls' => $lanUrls,
            'zip_enabled' => class_exists(ZipArchive::class),
            'pdo_mysql_enabled' => extension_loaded('pdo_mysql'),
            'pdo_sqlite_enabled' => extension_loaded('pdo_sqlite'),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function detectLanUrls(int $port): array
    {
        $urls = [];
        $hostName = gethostname();
        if ($hostName !== false) {
            $ips = gethostbynamel($hostName);
            if (is_array($ips)) {
                foreach ($ips as $ip) {
                    if ($ip !== '127.0.0.1' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                        $urls[] = "http://{$ip}:{$port}";
                    }
                }
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonFile(string $path): array
    {
        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
