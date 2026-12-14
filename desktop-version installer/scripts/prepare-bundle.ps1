$ErrorActionPreference = "Stop"

$DesktopDir = Split-Path -Parent $PSScriptRoot
$ProjectRoot = Split-Path -Parent $DesktopDir
$BundleDir = Join-Path $DesktopDir "bundle"
$PhpTarget = Join-Path $BundleDir "php"
$LaravelTarget = Join-Path $BundleDir "laravel"
$PhpSource = "C:\MAMP\bin\php\php8.3.1"

Write-Host "[1/5] Cleaning bundle directory..."
if (Test-Path $BundleDir) {
    Remove-Item -Recurse -Force $BundleDir
}
New-Item -ItemType Directory -Path $PhpTarget -Force | Out-Null
New-Item -ItemType Directory -Path $LaravelTarget -Force | Out-Null

Write-Host "[2/5] Bundling portable PHP 8.3.1 runtime..."
if (-not (Test-Path $PhpSource)) {
    throw "PHP 8.3.1 source not found at $PhpSource"
}

Get-ChildItem -Path $PhpSource -File | Where-Object {
    ($_.Name -in @("php.exe", "cacert.pem")) -or ($_.Extension -eq ".dll")
} | ForEach-Object {
    Copy-Item $_.FullName -Destination $PhpTarget -Force
}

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
    "php_sqlite3.dll"
)
foreach ($ext in $NeededExts) {
    $srcExt = Join-Path (Join-Path $PhpSource "ext") $ext
    if (Test-Path $srcExt) {
        Copy-Item $srcExt -Destination $ExtTarget -Force
    }
}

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

Write-Host "[3/5] Copying slimmed Laravel application (excluding unused storefront themes & duplicate files)..."
$DirsToCopy = @("app", "bootstrap", "config", "database", "Modules", "public", "resources", "routes", "storage", "vendor")
$ExcludedDirs = @(
    "logs", "tests", "test", "Tests", "Test", "docs", "doc", "examples", "example", ".git",
    "framework\cache\data", "framework\sessions", "framework\views",
    "theme1", "theme2", "theme3", "theme4", "theme5", "theme6", "theme7", "theme8", "theme9", "theme10",
    "landing_page_image", "public\storage", "public\installer", "public\images", "public\media"
)
foreach ($d in $DirsToCopy) {
    $src = Join-Path $ProjectRoot $d
    if (Test-Path $src) {
        $dst = Join-Path $LaravelTarget $d
        & robocopy $src $dst /E /NFL /NDL /NJH /NJS /NC /NS /NP /XD $ExcludedDirs /XF "*.zip" "*.sql" "*.log" "*.mp4" "*.map" "README*" "CHANGELOG*" | Out-Null
        if ($LASTEXITCODE -ge 8) {
            throw "Robocopy failed for $d with code $LASTEXITCODE"
        }
    }
}

Write-Host "[4/5] Trimming bulky unused desktop assets & non-runtime vendor data..."
$PrunePaths = @(
    "public\storage",
    "public\installer",
    "public\images",
    "public\media",
    "public\assets\storefront\hero-cinema.mp4",
    "public\assets\storefront\background-1.png",
    "storage\app\public",
    "Modules\LandingPage\Resources\assets",
    "vendor\aws\aws-sdk-php\src\data",
    "vendor\twilio\sdk\src\Twilio\Rest"
)
foreach ($rel in $PrunePaths) {
    $full = Join-Path $LaravelTarget $rel
    if (Test-Path $full) {
        Remove-Item -Recurse -Force $full -ErrorAction SilentlyContinue
    }
}

# Keep composer autoload & module statuses clean for root files
foreach ($f in @("artisan", "composer.json", "composer.lock", "server.php", "modules_statuses.json")) {
    $src = Join-Path $ProjectRoot $f
    if (Test-Path $src) {
        Copy-Item $src -Destination $LaravelTarget -Force
    }
}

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
# Clear only config & route caches so desktop .env overrides always take effect (keep packages.php & services.php for fast boot)
Get-ChildItem -Path (Join-Path $LaravelTarget "bootstrap\cache") -Filter "config*.php" -ErrorAction SilentlyContinue | Remove-Item -Force
Get-ChildItem -Path (Join-Path $LaravelTarget "bootstrap\cache") -Filter "routes*.php" -ErrorAction SilentlyContinue | Remove-Item -Force
Set-Content -Path (Join-Path $LaravelTarget "storage\installed") -Value "desktop-installed" -Encoding ASCII

$RouterPhp = @'
<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicDir = __DIR__ . '/public';
$bundledStorage = __DIR__ . '/storage';
$userStorage = getenv('MOTONARDO_STORAGE_PATH') ?: $bundledStorage;

if ($uri !== '/' && is_file($publicDir . $uri)) {
    return false;
}
if (str_starts_with($uri, '/storage/')) {
    $rel = ltrim(substr($uri, strlen('/storage/')), '/');
    $cand = is_file($userStorage . '/' . $rel) ? ($userStorage . '/' . $rel) : ($bundledStorage . '/' . $rel);
    if (is_file($cand)) {
        $ext = strtolower(pathinfo($cand, PATHINFO_EXTENSION));
        $mimeMap = [
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon', 'pdf' => 'application/pdf', 'css' => 'text/css',
            'js' => 'application/javascript', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf',
        ];
        header('Content-Type: ' . ($mimeMap[$ext] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($cand));
        header('Cache-Control: public, max-age=86400');
        readfile($cand);
        return true;
    }
}
require_once $publicDir . '/index.php';
'@
# IMPORTANT: Write WITHOUT UTF-8 BOM so binary images served via readfile() are never corrupted!
[System.IO.File]::WriteAllText((Join-Path $LaravelTarget "desktop-router.php"), $RouterPhp, [System.Text.UTF8Encoding]::new($false))

$allFiles = Get-ChildItem -Path $BundleDir -Recurse -File -ErrorAction SilentlyContinue
$totalMB = [math]::Round((($allFiles | Measure-Object Length -Sum).Sum) / 1MB, 2)
Write-Host "[5/5] Slim bundle ready: $($allFiles.Count) files, $totalMB MB"
