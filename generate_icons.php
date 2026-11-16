<?php
// generate_icons.php - Membuat icon PNG PWA untuk Kopor
$iconsDir = __DIR__ . '/icons';
if (!is_dir($iconsDir)) {
    mkdir($iconsDir, 0777, true);
}

function createKoporIcon($size, $outputPath) {
    $img = imagecreatetruecolor($size, $size);
    imagealphablending($img, false);
    imagesavealpha($img, true);

    // Warna
    $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
    imagefill($img, 0, 0, $transparent);
    imagealphablending($img, true);

    // Background squircle / rounded rect cokelat kopi (#a6562f)
    $bg = imagecolorallocate($img, 166, 86, 47);
    $bgDark = imagecolorallocate($img, 70, 35, 22);
    $accent = imagecolorallocate($img, 245, 158, 11); // Amber
    $white = imagecolorallocate($img, 255, 255, 255);

    // Gambar rounded box
    $radius = (int)($size * 0.22);
    imagefilledellipse($img, $radius, $radius, $radius * 2, $radius * 2, $bg);
    imagefilledellipse($img, $size - $radius, $radius, $radius * 2, $radius * 2, $bg);
    imagefilledellipse($img, $radius, $size - $radius, $radius * 2, $radius * 2, $bg);
    imagefilledellipse($img, $size - $radius, $size - $radius, $radius * 2, $radius * 2, $bg);
    imagefilledrectangle($img, $radius, 0, $size - $radius, $size, $bg);
    imagefilledrectangle($img, 0, $radius, $size, $size - $radius, $bg);

    // Lingkaran tengah beraksen
    $center = (int)($size / 2);
    $innerRadius = (int)($size * 0.32);
    imagefilledellipse($img, $center, $center, $innerRadius * 2, $innerRadius * 2, $bgDark);

    // Gambar cangkir kopi sederhana & piring
    $cupWidth = (int)($size * 0.36);
    $cupHeight = (int)($size * 0.26);
    $cupTop = (int)($size * 0.42);
    $cupLeft = $center - (int)($cupWidth / 2);

    // Cangkir
    imagefilledrectangle($img, $cupLeft, $cupTop, $cupLeft + $cupWidth, $cupTop + $cupHeight, $white);
    imagefilledellipse($img, $center, $cupTop + $cupHeight, $cupWidth, (int)($cupHeight * 0.4), $white);

    // Gagang cangkir
    imagesetthickness($img, (int)max(3, $size * 0.035));
    $handleRight = $cupLeft + $cupWidth + (int)($cupWidth * 0.18);
    imagearc($img, $cupLeft + $cupWidth, $cupTop + (int)($cupHeight * 0.4), (int)($cupWidth * 0.4), (int)($cupHeight * 0.7), 270, 90, $white);

    // Piring alas cangkir
    $saucerWidth = (int)($size * 0.48);
    $saucerHeight = (int)($size * 0.08);
    $saucerY = $cupTop + $cupHeight + (int)($saucerHeight * 0.8);
    imagefilledellipse($img, $center, $saucerY, $saucerWidth, $saucerHeight, $accent);

    // Uap kopi (steam)
    $steamColor = imagecolorallocatealpha($img, 255, 255, 255, 40);
    imagesetthickness($img, (int)max(2, $size * 0.025));
    imagearc($img, $center - (int)($cupWidth * 0.22), $cupTop - (int)($cupHeight * 0.35), (int)($size * 0.08), (int)($size * 0.2), 200, 340, $accent);
    imagearc($img, $center, $cupTop - (int)($cupHeight * 0.45), (int)($size * 0.08), (int)($size * 0.24), 20, 160, $accent);
    imagearc($img, $center + (int)($cupWidth * 0.22), $cupTop - (int)($cupHeight * 0.35), (int)($size * 0.08), (int)($size * 0.2), 200, 340, $accent);

    imagepng($img, $outputPath);
    imagedestroy($img);
    echo "Generated: $outputPath ($size x $size)\n";
}

createKoporIcon(192, $iconsDir . '/icon-192.png');
createKoporIcon(512, $iconsDir . '/icon-512.png');
createKoporIcon(512, $iconsDir . '/icon-512-maskable.png');
echo "Done generating PWA icons!\n";
