param(
    [string]$InstallDir = (Split-Path -Parent $PSScriptRoot)
)

$appDir = Join-Path $InstallDir "app"
$stateFile = Join-Path $appDir "storage\app\server.json"

if (Test-Path $stateFile) {
    try {
        $state = Get-Content $stateFile -Raw | ConvertFrom-Json
        if ($state.pid) {
            $proc = Get-Process -Id ([int]$state.pid) -ErrorAction SilentlyContinue
            if ($proc -and $proc.ProcessName -like "php*") {
                Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
            }
        }
    } catch {}
    Remove-Item $stateFile -Force -ErrorAction SilentlyContinue
}

# Fallback: stop any php.exe running specifically from this InstallDir
$phpPathPrefix = (Join-Path $InstallDir "php\").ToLowerInvariant()
Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" -ErrorAction SilentlyContinue | ForEach-Object {
    if ($_.ExecutablePath -and $_.ExecutablePath.ToLowerInvariant().StartsWith($phpPathPrefix)) {
        Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue
    }
}
