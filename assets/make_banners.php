<?php
// Generate Rasmati storefront banners. ASCII source, no BOM.
$out = dirname(__DIR__) . '/store/image/catalog';
if (!is_dir($out)) { mkdir($out, 0777, true); }
$font = 'C:/Windows/Fonts/NotoNaskhArabic-Bold.ttf';

function banner($path, $font, $title, $subtitle, $accent) {
    $w = 1140; $h = 380;
    $im = imagecreatetruecolor($w, $h);
    $bg = imagecolorallocate($im, 13, 40, 48);
    $gold = imagecolorallocate($im, 214, 169, 87);
    $white = imagecolorallocate($im, 240, 240, 232);
    $mint = imagecolorallocate($im, 90, 160, 150);
    imagefill($im, 0, 0, $bg);

    // Decorative palette motif on the right
    imagefilledellipse($im, 930, 190, 260, 260, $accent);
    imagefilledellipse($im, 930, 190, 190, 190, $bg);
    for ($i = 0; $i < 6; $i++) {
        imagefilledellipse($im, 855 + $i * 30, 120 + ($i % 3) * 55, 26, 26, $gold);
    }
    imagettftext($im, 22, 0, 60, 70, $gold, $font, 'RASMATI');

    // Arabic: imagettftext renders RTL glyph shapes; order is visual right-to-left
    imagettftext($im, 58, 0, 850, 190, $white, $font, $title);
    imagettftext($im, 28, 0, 850, 255, $gold, $font, $subtitle);
    imagefilledrectangle($im, 60, 310, 420, 316, $gold);
    imagettftext($im, 20, 0, 60, 355, $mint, $font, 'رسوماتي - تنزيل فوري بعد الدفع');

    imagepng($im, $path);
    imagedestroy($im);
}

banner($out . '/rasmati-banner-1.png', $font, 'رسومات رقمية', 'رسوماتي | فن رقمي جاهز للتنزيل', $mint);
banner($out . '/rasmati-banner-2.png', $font, 'قصص رقمية', 'قصص رقمية للأطفال والكبار', $gold);
banner($out . '/rasmati-banner-3.png', $font, 'كتب رقمية', 'كتب رقمية بصيغة PDF', $mint);

foreach (glob($out . '/rasmati-banner-*.png') as $f) {
    echo basename($f) . ' ' . round(filesize($f) / 1024, 1) . " KB\n";
}
