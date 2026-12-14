<?php
/**
 * Generate crisp multi-resolution Windows ICO (assets/icon.ico) and 256x256 PNG (assets/icon.png)
 * from the official orange Mobi-Nardo logo (storage/uploads/logo/favicon.png).
 */
$srcPath = dirname(__DIR__, 2) . '/storage/uploads/logo/favicon.png';
if (!is_file($srcPath)) {
    fwrite(STDERR, "Logo not found at: {$srcPath}\n");
    exit(1);
}

$assetsDir = dirname(__DIR__) . '/assets';
if (!is_dir($assetsDir)) {
    mkdir($assetsDir, 0777, true);
}

$srcImg = imagecreatefrompng($srcPath);
if (!$srcImg) {
    fwrite(STDERR, "Failed to read PNG logo.\n");
    exit(1);
}

$srcW = imagesx($srcImg);
$srcH = imagesy($srcImg);

function renderIconPng($srcImg, int $srcW, int $srcH, int $size): string
{
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefill($dst, 0, 0, $transparent);

    // Subtle rounded orange-white badge backing so the logo pops sharply on dark & light Windows taskbars
    $pad = (int) round($size * 0.04);
    $inner = $size - ($pad * 2);

    // Keep aspect ratio centered
    $scale = min($inner / $srcW, $inner / $srcH);
    $newW = max(1, (int) round($srcW * $scale));
    $newH = max(1, (int) round($srcH * $scale));
    $dstX = (int) round(($size - $newW) / 2);
    $dstY = (int) round(($size - $newH) / 2);

    imagealphablending($dst, true);
    imagecopyresampled($dst, $srcImg, $dstX, $dstY, 0, 0, $newW, $newH, $srcW, $srcH);

    ob_start();
    imagepng($dst, null, 9);
    $pngData = ob_get_clean();
    imagedestroy($dst);
    return $pngData;
}

// Save 256x256 PNG for Electron window / setup wizard
$png256 = renderIconPng($srcImg, $srcW, $srcH, 256);
file_put_contents($assetsDir . '/icon.png', $png256);

// Build multi-resolution Windows ICO (PNG-compressed entries: 16, 32, 48, 64, 128, 256)
$sizes = [16, 32, 48, 64, 128, 256];
$images = [];
foreach ($sizes as $sz) {
    $images[$sz] = ($sz === 256) ? $png256 : renderIconPng($srcImg, $srcW, $srcH, $sz);
}

$count = count($sizes);
$header = pack('vvv', 0, 1, $count); // Reserved=0, Type=1 (ICO), Count
$dirEntries = '';
$offset = 6 + ($count * 16);
$blob = '';

foreach ($sizes as $sz) {
    $data = $images[$sz];
    $len  = strlen($data);
    $wByte = ($sz >= 256) ? 0 : $sz;
    $hByte = ($sz >= 256) ? 0 : $sz;
    $dirEntries .= pack('CCCCvvVV', $wByte, $hByte, 0, 0, 1, 32, $len, $offset);
    $blob .= $data;
    $offset += $len;
}

file_put_contents($assetsDir . '/icon.ico', $header . $dirEntries . $blob);
imagedestroy($srcImg);

echo "ICON_GENERATED=OK | icon.png=" . filesize($assetsDir . '/icon.png') . " | icon.ico=" . filesize($assetsDir . '/icon.ico') . PHP_EOL;
