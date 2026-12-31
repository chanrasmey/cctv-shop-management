param(
    [string]$InstallDir = (Split-Path -Parent $PSScriptRoot),
    [string]$InstallMode = "server",
    [string]$DbConnection = "sqlite",
    [string]$DbHost = "127.0.0.1",
    [string]$DbPort = "3306",
    [string]$DbDatabase = "cctv_shop_erp",
    [string]$DbUsername = "root",
    [string]$DbPassword = "",
    [string]$BindHost = "0.0.0.0",
    [int]$Port = 8000,
    [string]$ServerHost = "127.0.0.1",
    [string]$ConfigureFirewall = "1",
    [string]$AdminName = "Administrator",
    [string]$AdminEmail = "admin@cctvshop.local",
    [string]$AdminPassword = ""
)

$ErrorActionPreference = "Stop"

$InstallMode = $InstallMode.ToLowerInvariant().Trim()
$DbConnection = $DbConnection.ToLowerInvariant().Trim()

if ($InstallMode -eq "client-url") {
    $clientConfigFile = Join-Path $PSScriptRoot "client-config.json"
    $cleanHost = $ServerHost.Trim()
    if ($cleanHost -eq "") {
        $cleanHost = "127.0.0.1"
    }
    $cleanHost = $cleanHost -replace '^https?://', '' -replace '/.*$', ''

    @{
        install_mode = "client-url"
        server_host  = $cleanHost
        port         = $Port
        server_url   = "http://${cleanHost}:${Port}"
        updated_at   = (Get-Date).ToString("o")
    } | ConvertTo-Json | Set-Content -Path $clientConfigFile -Encoding utf8

    exit 0
}

Remove-Item (Join-Path $PSScriptRoot "client-config.json") -Force -ErrorAction SilentlyContinue

$phpExe = Join-Path $InstallDir "php\php.exe"
$phpIni = Join-Path $InstallDir "php\php.ini"
$appDir = Join-Path $InstallDir "app"
$envFile = Join-Path $appDir ".env"
$envTemplate = Join-Path $appDir ".env.desktop"

$requiredDirs = @(
    (Join-Path $appDir "bootstrap\cache"),
    (Join-Path $appDir "database"),
    (Join-Path $appDir "storage\app\public"),
    (Join-Path $appDir "storage\app\backups"),
    (Join-Path $appDir "storage\framework\cache\data"),
    (Join-Path $appDir "storage\framework\sessions"),
    (Join-Path $appDir "storage\framework\views"),
    (Join-Path $appDir "storage\logs")
)

foreach ($dir in $requiredDirs) {
    if (-not (Test-Path $dir)) {
        New-Item -ItemType Directory -Path $dir -Force | Out-Null
    }
}

$logFile = Join-Path $appDir "storage\logs\installer.log"

function Write-InstallLog {
    param([string]$Message)
    $stamp = (Get-Date).ToString("yyyy-MM-dd HH:mm:ss")
    "[$stamp] $Message" | Out-File -FilePath $logFile -Append -Encoding utf8
}

function Set-EnvValue {
    param(
        [string]$FilePath,
        [string]$Key,
        [string]$Value
    )
    $lines = @(Get-Content $FilePath -Encoding utf8)
    $escapedValue = $Value
    if ($escapedValue -match '\s|#|"' -and $escapedValue -notmatch '^".*"$') {
        $escapedValue = '"' + ($escapedValue -replace '"', '\"') + '"'
    }
    $pattern = "^#?\s*" + [Regex]::Escape($Key) + "="
    $found = $false
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match $pattern) {
            $lines[$i] = "$Key=$escapedValue"
            $found = $true
            break
        }
    }
    if (-not $found) {
        $lines += "$Key=$escapedValue"
    }
    Set-Content -Path $FilePath -Value $lines -Encoding utf8
}

function Invoke-Artisan {
    param([string[]]$Arguments)
    $allArgs = @("-c", $phpIni, (Join-Path $appDir "artisan")) + $Arguments
    $prevPref = $ErrorActionPreference
    $ErrorActionPreference = "Continue"
    $output = & $phpExe @allArgs 2>&1
    $exitCode = $LASTEXITCODE
    $ErrorActionPreference = $prevPref
    $output | Out-File -FilePath $logFile -Append -Encoding utf8
    if ($exitCode -ne 0) {
        throw "Artisan command failed ($($Arguments -join ' ')):`n$($output -join "`n")"
    }
}

function Test-And-PrepareMysql {
    param(
        [string]$HostName,
        [string]$PortNum,
        [string]$DatabaseName,
        [string]$User,
        [string]$Password,
        [bool]$CreateIfMissing
    )
    $env:CCTV_DB_HOST = $HostName
    $env:CCTV_DB_PORT = $PortNum
    $env:CCTV_DB_NAME = $DatabaseName
    $env:CCTV_DB_USER = $User
    $env:CCTV_DB_PASS = $Password
    $env:CCTV_DB_CREATE = $(if ($CreateIfMissing) { "1" } else { "0" })

    $phpCode = @'
$host = getenv("CCTV_DB_HOST");
$port = getenv("CCTV_DB_PORT") ?: "3306";
$db   = getenv("CCTV_DB_NAME");
$user = getenv("CCTV_DB_USER");
$pass = getenv("CCTV_DB_PASS");
$create = getenv("CCTV_DB_CREATE") === "1";

try {
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    if ($create) {
        $safeDb = str_replace("`", "", $db);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    $pdo->exec("USE `" . str_replace("`", "", $db) . "`");
    echo "OK";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage());
    exit(1);
}
'@

    $prevPref = $ErrorActionPreference
    $ErrorActionPreference = "Continue"
    $output = & $phpExe -c $phpIni -r $phpCode 2>&1
    $exitCode = $LASTEXITCODE
    $ErrorActionPreference = $prevPref

    Remove-Item Env:CCTV_DB_HOST, Env:CCTV_DB_PORT, Env:CCTV_DB_NAME, Env:CCTV_DB_USER, Env:CCTV_DB_PASS, Env:CCTV_DB_CREATE -ErrorAction SilentlyContinue

    if ($exitCode -ne 0) {
        throw "Could not connect to MySQL/MariaDB at ${HostName}:${PortNum} (database '${DatabaseName}'):`n$($output -join "`n")"
    }
}

Push-Location $appDir
try {
    if (-not (Test-Path $envFile)) {
        if (Test-Path $envTemplate) {
            Copy-Item $envTemplate $envFile -Force
        } else {
            Copy-Item (Join-Path $appDir ".env.example") $envFile -Force
        }
    }

    Set-EnvValue -FilePath $envFile -Key "DB_CONNECTION" -Value $DbConnection

    if ($DbConnection -eq "mysql" -or $DbConnection -eq "mariadb") {
        Test-And-PrepareMysql `
            -HostName $DbHost `
            -PortNum $DbPort `
            -DatabaseName $DbDatabase `
            -User $DbUsername `
            -Password $DbPassword `
            -CreateIfMissing ($InstallMode -eq "server")

        Set-EnvValue -FilePath $envFile -Key "DB_HOST" -Value $DbHost
        Set-EnvValue -FilePath $envFile -Key "DB_PORT" -Value $DbPort
        Set-EnvValue -FilePath $envFile -Key "DB_DATABASE" -Value $DbDatabase
        Set-EnvValue -FilePath $envFile -Key "DB_USERNAME" -Value $DbUsername
        Set-EnvValue -FilePath $envFile -Key "DB_PASSWORD" -Value $DbPassword
    } else {
        Set-EnvValue -FilePath $envFile -Key "DB_BUSY_TIMEOUT" -Value "5000"
        Set-EnvValue -FilePath $envFile -Key "DB_JOURNAL_MODE" -Value "WAL"
        Set-EnvValue -FilePath $envFile -Key "DB_SYNCHRONOUS" -Value "NORMAL"
    }

    $envContent = Get-Content $envFile -Raw
    if ($envContent -notmatch "APP_KEY=base64:") {
        Invoke-Artisan @("key:generate", "--force", "--no-interaction")
    }

    $installConfigFile = Join-Path $appDir "storage\app\install-config.json"
    @{
        install_mode  = $InstallMode
        db_connection = $DbConnection
        bind_host     = $BindHost
        port          = $Port
        updated_at    = (Get-Date).ToString("o")
    } | ConvertTo-Json | Set-Content -Path $installConfigFile -Encoding utf8

    $installArgs = @("app:install", "--no-interaction", "--only-if-empty")
    if ($InstallMode -eq "server") {
        if ($AdminEmail.Trim() -ne "") {
            $installArgs += @("--admin-name=$AdminName", "--admin-email=$AdminEmail")
            if ($AdminPassword -ne "") {
                $installArgs += "--admin-password=$AdminPassword"
            }
        } else {
            $installArgs += "--create-default-admin"
        }
    }

    Invoke-Artisan $installArgs
    Invoke-Artisan @("optimize:clear")
    Invoke-Artisan @("view:cache")

    if ($InstallMode -eq "server" -and $BindHost -eq "0.0.0.0" -and $ConfigureFirewall -eq "1") {
        try {
            $ruleName = "CCTV Shop ERP (TCP $Port)"
            & netsh advfirewall firewall delete rule name="$ruleName" 2>$null | Out-Null
            & netsh advfirewall firewall add rule name="$ruleName" dir=in action=allow protocol=TCP localport=$Port 2>$null | Out-Null
            Write-InstallLog "Configured firewall rule '$ruleName' (exit $LASTEXITCODE)."
        } catch {
            Write-InstallLog "Firewall configuration skipped (requires administrator rights): $($_.Exception.Message)"
        }
    }
}
finally {
    Pop-Location
}
