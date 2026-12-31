param(
    [string]$PhpSourceDir = "",
    [string]$IsccPath = ""
)

$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $PSScriptRoot
$stagingDir = Join-Path $PSScriptRoot "staging"
$distDir = Join-Path $projectRoot "dist"

if ($PhpSourceDir -eq "") {
    $phpCmd = Get-Command php.exe -ErrorAction SilentlyContinue
    if ($phpCmd) {
        $PhpSourceDir = Split-Path -Parent $phpCmd.Source
    }
}

if (-not (Test-Path (Join-Path $PhpSourceDir "php.exe"))) {
    throw "Could not locate php.exe. Pass -PhpSourceDir."
}

if ($IsccPath -eq "") {
    $candidates = @(
        "$env:LOCALAPPDATA\Programs\Inno Setup 6\ISCC.exe",
        "C:\Program Files (x86)\Inno Setup 6\ISCC.exe",
        "C:\Program Files\Inno Setup 6\ISCC.exe"
    )
    foreach ($c in $candidates) {
        if (Test-Path $c) {
            $IsccPath = $c
            break
        }
    }
}

if (-not (Test-Path $IsccPath)) {
    throw "Could not locate Inno Setup 6 ISCC.exe. Pass -IsccPath."
}

Write-Host "==> Building Vite production frontend assets..."
Push-Location $projectRoot
try {
    & npm run build
    if ($LASTEXITCODE -ne 0) {
        throw "npm run build failed."
    }
}
finally {
    Pop-Location
}

Write-Host "==> Preparing clean staging directory..."
if (Test-Path $stagingDir) {
    Remove-Item $stagingDir -Recurse -Force
}
New-Item -ItemType Directory -Path $stagingDir -Force | Out-Null
New-Item -ItemType Directory -Path $distDir -Force | Out-Null

$stagedPhp = Join-Path $stagingDir "php"
$stagedExt = Join-Path $stagedPhp "ext"
$stagedApp = Join-Path $stagingDir "app"
$stagedScripts = Join-Path $stagingDir "scripts"

New-Item -ItemType Directory -Path $stagedPhp -Force | Out-Null
New-Item -ItemType Directory -Path $stagedExt -Force | Out-Null
New-Item -ItemType Directory -Path $stagedApp -Force | Out-Null
New-Item -ItemType Directory -Path $stagedScripts -Force | Out-Null

Write-Host "==> Staging portable PHP runtime..."
$phpFiles = @(
    "php.exe",
    "php-win.exe",
    "php8.dll",
    "brotlicommon.dll",
    "brotlidec.dll",
    "glib-2.dll",
    "gmodule-2.dll",
    "gobject-2.dll",
    "libcrypto-3-x64.dll",
    "libpq.dll",
    "libsasl.dll",
    "libsodium.dll",
    "libsqlite3.dll",
    "libssh2.dll",
    "libssl-3-x64.dll",
    "libzstd.dll",
    "nghttp2.dll",
    "license.txt"
)

foreach ($file in $phpFiles) {
    $src = Join-Path $PhpSourceDir $file
    if (Test-Path $src) {
        Copy-Item $src (Join-Path $stagedPhp $file) -Force
    }
}

# Copy ICU DLLs (versioned filenames like icudt77.dll)
Get-ChildItem $PhpSourceDir -Filter "icu*.dll" | ForEach-Object {
    Copy-Item $_.FullName (Join-Path $stagedPhp $_.Name) -Force
}

# Bundle VC++ runtime DLLs so target Windows machines don't fail if redistributable is absent
foreach ($vcDll in @("vcruntime140.dll", "vcruntime140_1.dll", "msvcp140.dll")) {
    $sysDll = Join-Path $env:WINDIR "System32\$vcDll"
    if (Test-Path $sysDll) {
        Copy-Item $sysDll (Join-Path $stagedPhp $vcDll) -Force
    }
}

$phpExtensions = @(
    "php_curl.dll",
    "php_fileinfo.dll",
    "php_gd.dll",
    "php_intl.dll",
    "php_mbstring.dll",
    "php_openssl.dll",
    "php_pdo_mysql.dll",
    "php_pdo_sqlite.dll",
    "php_sodium.dll",
    "php_sqlite3.dll",
    "php_zip.dll"
)

foreach ($ext in $phpExtensions) {
    $srcExt = Join-Path $PhpSourceDir "ext\$ext"
    if (Test-Path $srcExt) {
        Copy-Item $srcExt (Join-Path $stagedExt $ext) -Force
    }
}

Copy-Item (Join-Path $PSScriptRoot "php.ini") (Join-Path $stagedPhp "php.ini") -Force

Write-Host "==> Staging application files..."
$appFolders = @("app", "bootstrap", "config", "database", "lang", "public", "resources", "routes")
foreach ($folder in $appFolders) {
    Copy-Item (Join-Path $projectRoot $folder) (Join-Path $stagedApp $folder) -Recurse -Force
}

foreach ($rootFile in @("artisan", "composer.json", "composer.lock", ".env.example")) {
    Copy-Item (Join-Path $projectRoot $rootFile) (Join-Path $stagedApp $rootFile) -Force
}
Copy-Item (Join-Path $PSScriptRoot "env.desktop") (Join-Path $stagedApp ".env.desktop") -Force

# Remove any dev/local artifacts from staged app
Remove-Item (Join-Path $stagedApp "database\database.sqlite") -Force -ErrorAction SilentlyContinue
Remove-Item (Join-Path $stagedApp "public\hot") -Force -ErrorAction SilentlyContinue
Remove-Item (Join-Path $stagedApp "public\storage") -Force -ErrorAction SilentlyContinue
Get-ChildItem (Join-Path $stagedApp "bootstrap\cache") -Filter "*.php" -ErrorAction SilentlyContinue | Remove-Item -Force

# Create clean storage skeleton
$storageDirs = @(
    "storage\app\public",
    "storage\framework\cache\data",
    "storage\framework\sessions",
    "storage\framework\testing",
    "storage\framework\views",
    "storage\logs"
)
foreach ($sd in $storageDirs) {
    New-Item -ItemType Directory -Path (Join-Path $stagedApp $sd) -Force | Out-Null
}

Write-Host "==> Installing production-only Composer dependencies in staging..."
Copy-Item (Join-Path $PSScriptRoot "env.desktop") (Join-Path $stagedApp ".env") -Force
Push-Location $stagedApp
try {
    & composer install --no-dev --no-interaction --no-progress
    if ($LASTEXITCODE -ne 0) {
        throw "composer install --no-dev failed."
    }
}
finally {
    Pop-Location
}
Remove-Item (Join-Path $stagedApp ".env") -Force -ErrorAction SilentlyContinue

Write-Host "==> Staging launcher scripts..."
Copy-Item (Join-Path $PSScriptRoot "scripts\*") $stagedScripts -Force
Copy-Item (Join-Path $projectRoot "public\favicon.ico") (Join-Path $stagedScripts "favicon.ico") -Force

Write-Host "==> Compiling Windows Setup executable with Inno Setup 6..."
$issFile = Join-Path $PSScriptRoot "cctv-shop-erp.iss"
& $IsccPath $issFile
if ($LASTEXITCODE -ne 0) {
    throw "ISCC.exe failed."
}

$setupExe = Join-Path $distDir "CCTV-Shop-ERP-Setup.exe"
if (-not (Test-Path $setupExe)) {
    throw "Expected output setup file not found at $setupExe"
}

$sizeMb = [Math]::Round((Get-Item $setupExe).Length / 1MB, 2)
Write-Host "==> Build complete: $setupExe ($sizeMb MB)"
