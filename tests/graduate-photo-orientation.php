<?php
// Synthetic images only. No database access or writes to the application's uploads.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('APP_ROOT', sys_get_temp_dir() . '/sena-graduate-photo-' . bin2hex(random_bytes(6)));
require dirname(__DIR__) . '/app/services/ImageUploader.php';
mkdir(APP_ROOT . '/app/config', 0700, true);
file_put_contents(APP_ROOT . '/app/config/config.php', '<?php return ["max_upload_size" => 10 * 1024 * 1024];');

function makeFixture(int $width, int $height, ?int $orientation): string
{
    $image = imagecreatetruecolor($width, $height);
    $halfWidth = intdiv($width, 2);
    $halfHeight = intdiv($height, 2);
    foreach ([
        [0, 0, [235, 10, 10]],
        [$halfWidth, 0, [10, 235, 10]],
        [0, $halfHeight, [10, 10, 235]],
        [$halfWidth, $halfHeight, [235, 235, 10]],
    ] as [$x, $y, $rgb]) {
        $color = imagecolorallocate($image, ...$rgb);
        imagefilledrectangle($image, $x, $y, $x + $halfWidth - 1, $y + $halfHeight - 1, $color);
    }
    ob_start();
    imagejpeg($image);
    $bytes = ob_get_clean();
    if ($orientation !== null) {
        // A JPEG APP1 segment with a single orientation tag in the TIFF IFD.
        $exif = "Exif\0\0II" . pack('vVv', 42, 8, 1) . pack('vvVvvV', 0x0112, 3, 1, $orientation, 0, 0);
        $bytes = substr($bytes, 0, 2) . "\xff\xe1" . pack('n', strlen($exif) + 2) . $exif . substr($bytes, 2);
    }
    $path = APP_ROOT . '/camera.jpg';
    file_put_contents($path, $bytes);
    return $path;
}

function uploadedImage(string $input): GdImage
{
    $path = ImageUploader::saveOne(['tmp_name' => $input, 'size' => filesize($input), 'error' => UPLOAD_ERR_OK], 'graduates', 'fixture');
    return imagecreatefromjpeg(APP_ROOT . '/' . $path);
}

function corners(GdImage $image): string
{
    $width = imagesx($image);
    $height = imagesy($image);
    $colors = '';
    foreach ([[10, 10], [$width - 11, 10], [10, $height - 11], [$width - 11, $height - 11]] as [$x, $y]) {
        $pixel = imagecolorat($image, $x, $y);
        $colors .= match ($pixel & 0x808080) {
            0x800000 => 'R', 0x008000 => 'G', 0x000080 => 'B', 0x808000 => 'Y',
            default => '?',
        };
    }
    return $colors;
}

try {
    foreach ([null, 1, 2, 3, 4, 5, 6, 7, 8, 9] as $orientation) {
        $expected = [1 => 'RGBY', 'GRYB', 'YBGR', 'BYRG', 'RBGY', 'BRYG', 'YGBR', 'GYRB'];
        $image = uploadedImage(makeFixture(160, 120, $orientation));
        $swapsAxes = $orientation >= 5 && $orientation <= 8;
        if (corners($image) !== ($expected[$orientation ?? 1] ?? 'RGBY')
            || imagesx($image) !== ($swapsAxes ? 120 : 160)
            || imagesy($image) !== ($swapsAxes ? 160 : 120)) {
            throw new RuntimeException('Incorrect saved orientation: ' . ($orientation ?? 'no EXIF'));
        }
    }

    $image = uploadedImage(makeFixture(800, 1200, 6));
    if (imagesx($image) !== 1000 || imagesy($image) !== 667 || corners($image) !== 'BRYG') {
        throw new RuntimeException('Width limit must apply after the orientation swaps the axes');
    }
    $image = uploadedImage(makeFixture(1200, 800, 6));
    if (imagesx($image) !== 800 || imagesy($image) !== 1200 || corners($image) !== 'BRYG') {
        throw new RuntimeException('A rotated portrait within the width limit must keep its size');
    }
    echo "Passed graduate photo orientation and resize checks.\n";
} finally {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isDir()) rmdir($file->getPathname());
        else unlink($file->getPathname());
    }
    rmdir(APP_ROOT);
}
