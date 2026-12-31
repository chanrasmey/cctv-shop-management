param(
    [string]$InstallDir = (Split-Path -Parent $PSScriptRoot)
)

$ErrorActionPreference = "Stop"

# Client URL Mode: open the central Server URL directly without launching local PHP.
$clientConfigFile = Join-Path $PSScriptRoot "client-config.json"
if (Test-Path $clientConfigFile) {
    $clientConfig = Get-Content $clientConfigFile -Raw | ConvertFrom-Json
    $serverUrl = [string]$clientConfig.server_url
    if ($serverUrl -ne "") {
        try {
            $resp = Invoke-WebRequest -Uri "$serverUrl/up" -UseBasicParsing -TimeoutSec 3
            if ($resp.StatusCode -eq 200) {
                Start-Process $serverUrl
                exit 0
            }
        } catch {
            Add-Type -AssemblyName PresentationFramework
            $choice = [System.Windows.MessageBox]::Show(
                "Could not reach CCTV Shop ERP Server at:`n$serverUrl`n`nMake sure the Server PC is turned on and CCTV Shop ERP Server is running.`n`nOpen browser anyway?",
                "CCTV Shop ERP Client",
                [System.Windows.MessageBoxButton]::YesNo,
                [System.Windows.MessageBoxImage]::Warning
            )
            if ($choice -eq [System.Windows.MessageBoxResult]::Yes) {
                Start-Process $serverUrl
            }
            exit 0
        }
    }
}

$phpExe = Join-Path $InstallDir "php\php.exe"
$phpIni = Join-Path $InstallDir "php\php.ini"
$appDir = Join-Path $InstallDir "app"
$publicDir = Join-Path $appDir "public"
$routerPhp = Join-Path $InstallDir "scripts\router.php"
$installConfigFile = Join-Path $appDir "storage\app\install-config.json"
$stateFile = Join-Path $appDir "storage\app\server.json"
$stdoutLog = Join-Path $appDir "storage\logs\server.log"
$stderrLog = Join-Path $appDir "storage\logs\server-error.log"

if (-not (Test-Path (Join-Path $appDir ".env"))) {
    & (Join-Path $PSScriptRoot "init-app.ps1") -InstallDir $InstallDir
}

$installMode = "standalone"
$bindHost = "127.0.0.1"
$preferredPort = 8000

if (Test-Path $installConfigFile) {
    try {
        $cfg = Get-Content $installConfigFile -Raw | ConvertFrom-Json
        if ($cfg.install_mode) { $installMode = [string]$cfg.install_mode }
        if ($cfg.bind_host) { $bindHost = [string]$cfg.bind_host }
        if ($cfg.port) { $preferredPort = [int]$cfg.port }
    } catch {}
}

function Test-ServerUp {
    param([int]$Port)
    try {
        $resp = Invoke-WebRequest -Uri "http://127.0.0.1:$Port/up" -UseBasicParsing -TimeoutSec 2
        return ($resp.StatusCode -eq 200)
    } catch {
        return $false
    }
}

function Find-FreePort {
    param(
        [string]$BindAddr = "127.0.0.1",
        [int]$StartPort = 8000,
        [int]$EndPort = 8099
    )
    $ipAddr = if ($BindAddr -eq "0.0.0.0") { [System.Net.IPAddress]::Any } else { [System.Net.IPAddress]::Loopback }
    for ($p = $StartPort; $p -le $EndPort; $p++) {
        $listener = $null
        try {
            $listener = [System.Net.Sockets.TcpListener]::new($ipAddr, $p)
            $listener.Start()
            $listener.Stop()
            return $p
        } catch {
            if ($listener -ne $null) {
                try { $listener.Stop() } catch {}
            }
        }
    }
    throw "No available port found between $StartPort and $EndPort."
}

function Get-LanUrls {
    param([int]$Port)
    $urls = @()
    try {
        $ips = Get-NetIPAddress -AddressFamily IPv4 -ErrorAction SilentlyContinue |
            Where-Object { $_.IPAddress -ne "127.0.0.1" -and $_.IPAddress -notlike "169.254.*" } |
            Select-Object -ExpandProperty IPAddress -Unique
        foreach ($ip in $ips) {
            $urls += "http://${ip}:${Port}"
        }
    } catch {}
    return $urls
}

# Reuse existing running server if healthy
if (Test-Path $stateFile) {
    try {
        $state = Get-Content $stateFile -Raw | ConvertFrom-Json
        if ($state.pid -and (Get-Process -Id ([int]$state.pid) -ErrorAction SilentlyContinue)) {
            if ($state.port -and (Test-ServerUp -Port ([int]$state.port))) {
                Start-Process "http://127.0.0.1:$($state.port)"
                exit 0
            }
        }
    } catch {}
    Remove-Item $stateFile -Force -ErrorAction SilentlyContinue
}

$port = Find-FreePort -BindAddr $bindHost -StartPort $preferredPort -EndPort ($preferredPort + 99)

$argList = @(
    "-c", "`"$phpIni`"",
    "-S", "${bindHost}:${port}",
    "-t", "`"$publicDir`"",
    "`"$routerPhp`""
)

$proc = Start-Process -FilePath $phpExe `
    -ArgumentList $argList `
    -WorkingDirectory $publicDir `
    -WindowStyle Hidden `
    -RedirectStandardOutput $stdoutLog `
    -RedirectStandardError $stderrLog `
    -PassThru

$lanUrls = if ($bindHost -eq "0.0.0.0") { @(Get-LanUrls -Port $port) } else { @() }

@{
    pid          = $proc.Id
    install_mode = $installMode
    bind_host    = $bindHost
    port         = $port
    lan_urls     = $lanUrls
    started_at   = (Get-Date).ToString("o")
} | ConvertTo-Json | Set-Content -Path $stateFile -Encoding utf8

$ready = $false
for ($i = 0; $i -lt 30; $i++) {
    Start-Sleep -Milliseconds 300
    if ($proc.HasExited) {
        break
    }
    if (Test-ServerUp -Port $port) {
        $ready = $true
        break
    }
}

if (-not $ready) {
    Add-Type -AssemblyName PresentationFramework
    [System.Windows.MessageBox]::Show(
        "CCTV Shop ERP failed to start on ${bindHost}:${port}.`nPlease check logs at:`n$stderrLog",
        "CCTV Shop ERP",
        [System.Windows.MessageBoxButton]::OK,
        [System.Windows.MessageBoxImage]::Error
    ) | Out-Null
    exit 1
}

Start-Process "http://127.0.0.1:$port"
