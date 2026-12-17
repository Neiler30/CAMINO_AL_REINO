<?php
// php -d extension=gd tools/export-pwa-icons.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$dir = __DIR__ . '/../imgs';
$logo = imagecreatefrompng("$dir/mobile/icons/home-logo-original.png");
$w = imagesx($logo);
$h = imagesy($logo);
foreach (['app-192' => 192, 'app-512' => 512, 'maskable-512' => 512, 'apple-touch' => 180] as $name => $size) {
    $icon = imagecreatetruecolor($size, $size);
    for ($y = 0; $y < $size; $y++) {
        $p = $y / $size;
        $color = imagecolorallocate($icon, 7, (int)(157-104*$p), (int)(222-97*$p));
        imageline($icon, 0, $y, $size-1, $y, $color);
    }
    // Center the whole mark within the safe circle for adaptive Android icons.
    $width = (int)round($size * ($name === 'maskable-512' ? .69 : .96));
    $height = (int)round($width * $h / $w);
    imagecopyresampled($icon, $logo, intdiv($size-$width,2), (int)round(($size-$height)/2 - $size*.025), 0,0,$width,$height,$w,$h);
    imagepng($icon, "$dir/$name.png", 9);
}
