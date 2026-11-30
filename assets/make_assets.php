<?php
// Generates demo digital products for Rasmati. ASCII only, no BOM.
$dir = __DIR__ . '/products';
if (!is_dir($dir)) { mkdir($dir, 0777, true); }

// ---- 1. Illustration PNG via GD ----
$im = imagecreatetruecolor(800, 600);
$bg = imagecolorallocate($im, 13, 40, 48);
$gold = imagecolorallocate($im, 214, 169, 87);
$white = imagecolorallocate($im, 240, 240, 232);
imagefill($im, 0, 0, $bg);
for ($i = 0; $i < 12; $i++) {
    imagefilledellipse($im, 120 + $i * 55, 180 + (($i % 4) * 60), 90, 60, $gold);
}
imagefilledrectangle($im, 80, 430, 720, 436, $gold);
imagestring($im, 5, 80, 460, 'RASMATI - DIGITAL ILLUSTRATION - DEMO', $white);
imagestring($im, 3, 80, 490, 'Full screen screenshot + date/time required in Moodle report', $white);
imagepng($im, $dir . '/illustration-demo.png');
imagedestroy($im);

// ---- 2. Minimal valid PDF writer ----
function pdf($path, $lines) {
    $content = "BT\n/F1 20 Tf\n60 760 Td\n22 TL\n";
    foreach ($lines as $line) {
        $line = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
        $content .= "($line) Tj\nT*\n";
    }
    $content .= "ET\n";
    $objs = [];
    $objs[] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objs[] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
    $objs[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>";
    $objs[] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
    $objs[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objs as $i => $obj) {
        $offsets[$i + 1] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $obj . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $off) { $pdf .= sprintf("%010d 00000 n \n", $off); }
    $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    file_put_contents($path, $pdf);
}

pdf($dir . '/story-demo.pdf', [
    'RASMATI - DIGITAL STORY - DEMO',
    '',
    'Title: The Little Lamp',
    'A short digital story sample for the SVU e-commerce project.',
    '',
    'This is a demonstration file only.',
    'The live store sells instant downloads after successful payment.'
]);

pdf($dir . '/ebook-demo.pdf', [
    'RASMATI - E-BOOK - DEMO',
    '',
    'Title: Introduction to Digital Illustration',
    'Chapter 1: Lines and Colour',
    '',
    'This is a demonstration file only.',
    'Download access is granted only when the order status is Paid - Download Ready.'
]);

foreach (glob($dir . '/*') as $f) { echo basename($f) . ' ' . round(filesize($f) / 1024, 1) . " KB\n"; }
