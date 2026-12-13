$ErrorActionPreference = "Stop"

$DesktopDir = Split-Path -Parent $PSScriptRoot
$ProjectRoot = Split-Path -Parent $DesktopDir
$BundleDir = Join-Path $DesktopDir "bundle"
$PhpTarget = Join-Path $BundleDir "php"
$LaravelTarget = Join-Path $BundleDir "laravel"
$PhpSource = "C:\MAMP\bin\php\php8.3.1"

Write-Host "[1/4] Cleaning bundle directory..."
if (Test-Path $BundleDir) {
    Remove-Item -Recurse -Force $BundleDir
}
New-Item -ItemType Directory -Path $PhpTarget -Force | Out-Null
New-Item -ItemType Directory -Path $LaravelTarget -Force | Out-Null

Write-Host "[2/4] Bundling portable PHP 8.3.1 runtime..."
if (-not (Test-Path $PhpSource)) {
    throw "PHP 8.3.1 source not found at $PhpSource"
}

# Copy core PHP executables & DLLs (excluding huge debug/unused extras)
Get-ChildItem -Path $PhpSource -File | Where-Object {
    $_.Extension -in @(".exe", ".dll") -or $_.Name -in @("cacert.pem")
} | ForEach-Object {
    Copy-Item $_.FullName -Destination $PhpTarget -Force
}

# Copy required PHP extensions only
$ExtTarget = Join-Path $PhpTarget "ext"
New-Item -ItemType Directory -Path $ExtTarget -Force | Out-Null
$NeededExts = @(
    "php_curl.dll",
    "php_exif.dll",
    "php_fileinfo.dll",
    "php_gd.dll",
    "php_intl.dll",
    "php_mbstring.dll",
    "php_openssl.dll",
    "php_pdo_sqlite.dll",
    "php_sqlite3.dll",
    "php_zip.dll"
)
foreach ($ext in $NeededExts) {
    $srcExt = Join-Path (Join-Path $PhpSource "ext") $ext
    if (Test-Path $srcExt) {
        Copy-Item $srcExt -Destination $ExtTarget -Force
    }
}

# Write clean portable php.ini for the embedded desktop server
$PhpIni = @"
[PHP]
engine = On
short_open_tag = Off
precision = 14
output_buffering = 4096
zlib.output_compression = Off
implicit_flush = Off
expose_php = Off
max_execution_time = 120
max_input_time = 120
memory_limit = 512M
error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT
display_errors = Off
log_errors = On
post_max_size = 64M
upload_max_filesize = 64M
default_charset = "UTF-8"
extension_dir = "ext"
date.timezone = "Africa/Casablanca"

extension=curl
extension=exif
extension=fileinfo
extension=gd
extension=mbstring
extension=openssl
extension=pdo_sqlite
extension=sqlite3
"@
Set-Content -Path (Join-Path $PhpTarget "php.ini") -Value $PhpIni -Encoding ASCII

Write-Host "[3/4] Copying Laravel application into bundle..."
$DirsToCopy = @("app", "bootstrap", "config", "database", "Modules", "public", "resources", "routes", "storage", "vendor")
foreach ($d in $DirsToCopy) {
    $src = Join-Path $ProjectRoot $d
    if (Test-Path $src) {
        $dst = Join-Path $LaravelTarget $d
        # Use robocopy for fast, clean mirroring while excluding logs, caches, zip/sql dumps, and huge media
        & robocopy $src $dst /E /NFL /NDL /NJH /NJS /NC /NS /NP /XD "logs" "framework\cache\data" "framework\sessions" "framework\views" "tests" ".git" /XF "*.zip" "*.sql" "*.log" "hero-cinema.mp4" | Out-Null
        if ($LASTEXITCODE -ge 8) {
            throw "Robocopy failed for $d with code $LASTEXITCODE"
        }
    }
}

# Copy root Laravel files
foreach ($f in @("artisan", "composer.json", "composer.lock", "server.php")) {
    $src = Join-Path $ProjectRoot $f
    if (Test-Path $src) {
        Copy-Item $src -Destination $LaravelTarget -Force
    }
}

# Ensure fresh writable storage directories exist + installed marker
foreach ($sd in @(
    "storage\app\public",
    "storage\framework\cache\data",
    "storage\framework\sessions",
    "storage\framework\testing",
    "storage\framework\views",
    "storage\logs",
    "bootstrap\cache"
)) {
    New-Item -ItemType Directory -Path (Join-Path $LaravelTarget $sd) -Force | Out-Null
}
# Clear bootstrap cached config/routes so desktop .env overrides always take effect
Get-ChildItem -Path (Join-Path $LaravelTarget "bootstrap\cache") -Filter "*.php" -ErrorAction SilentlyContinue | Remove-Item -Force
Set-Content -Path (Join-Path $LaravelTarget "storage\installed") -Value "desktop-installed" -Encoding ASCII

# Create a dedicated PHP built-in server router that serves public/ files + /storage/uploads cleanly
$RouterPhp = @'
<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicDir = __DIR__ . '/public';
$storageDir = __DIR__ . '/storage';

if ($uri !== '/' && is_file($publicDir . $uri)) {
    return false;
}
if (str_starts_with($uri, '/storage/')) {
    $rel = substr($uri, strlen('/storage/'));
    $cand = $storageDir . '/' . $rel;
    if (is_file($cand)) {
        $ext = strtolower(pathinfo($cand, PATHINFO_EXTENSION));
        $mimeMap = [
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon', 'pdf' => 'application/pdf', 'css' => 'text/css',
            'js' => 'application/javascript', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf',
        ];
        header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
        header('Cache-Control: public, max-age=86400');
        readfile($cand);
        return true;
    }
}
require_once $publicDir . '/index.php';
'@
Set-Content -Path (Join-Path $LaravelTarget "desktop-router.php") -Value $RouterPhp -Encoding UTF8

Write-Host "[4/4] Bundle prepared successfully at $BundleDir"
