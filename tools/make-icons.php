<?php
// Membuat ikon PWA sederhana (192 & 512) memakai GD.
foreach ([192, 512] as $s) {
    $im = imagecreatetruecolor($s, $s);
    $bg = imagecolorallocate($im, 15, 23, 42);   // slate-900
    $fg = imagecolorallocate($im, 251, 191, 36); // amber-400
    imagefilledrectangle($im, 0, 0, $s, $s, $bg);

    $font = 5;
    $tw = imagefontwidth($font);
    $th = imagefontheight($font);
    $w = $tw * strlen('C');

    // Perbesar huruf dengan beberapa kali gambar bertumpuk.
    for ($dx = -6; $dx <= 6; $dx++) {
        for ($dy = -6; $dy <= 6; $dy++) {
            imagestring($im, $font, (int) (($s - $w) / 2) + $dx, (int) (($s - $th) / 2) + $dy, 'C', $fg);
        }
    }

    imagepng($im, dirname(__DIR__) . '/public/icons/icon-' . $s . '.png');
    imagedestroy($im);
}
echo "icons ok\n";
