<?php

namespace App\Support;

use GdImage;

/**
 * Profile pictures are re-drawn before they are stored: only the pixels are kept, so anything
 * hidden in the uploaded file (appended data, comments, scripts) and its camera data (EXIF,
 * including GPS location) is dropped. The result is a WebP no larger than the given side.
 */
class AvatarImage
{
    /**
     * WebP bytes of the picture at $path, upright and at most $maxSide pixels on its longer
     * side; null when GD cannot read it as a picture.
     */
    public static function redraw(string $path, int $maxSide): ?string
    {
        $bytes = (string) file_get_contents($path);
        $source = @imagecreatefromstring($bytes);

        if (! $source instanceof GdImage) {
            return null;
        }

        $source = self::upright($source, self::jpegOrientation($bytes));

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSide / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        $written = imagewebp($canvas, null, 85);
        $out = (string) ob_get_clean();

        return $written && $out !== '' ? $out : null;
    }

    /**
     * Phones store a photo sideways and record how to turn it (EXIF orientation 1-8). The
     * browser used to apply that; the re-drawn picture has no EXIF, so it is turned here.
     */
    private static function upright(GdImage $image, int $orientation): GdImage
    {
        $rotate = [3 => 180, 5 => -90, 6 => -90, 7 => 90, 8 => 90][$orientation] ?? 0;
        if ($rotate !== 0) {
            $image = imagerotate($image, $rotate, 0) ?: $image;
        }

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        return $image;
    }

    /**
     * The EXIF orientation of a JPEG (1 = as stored), read without the exif extension:
     * walk the segments to APP1 "Exif", then look for tag 0x0112 in the first IFD.
     */
    private static function jpegOrientation(string $b): int
    {
        $length = strlen($b);
        if ($length < 4 || substr($b, 0, 2) !== "\xFF\xD8") {
            return 1;
        }

        $read = function (int $offset, int $size, bool $littleEndian) use ($b, $length): ?int {
            if ($offset < 0 || $offset + $size > $length) {
                return null;
            }
            $format = $size === 2 ? ($littleEndian ? 'v' : 'n') : ($littleEndian ? 'V' : 'N');

            return unpack($format, substr($b, $offset, $size))[1];
        };

        $pos = 2;
        while ($pos + 4 <= $length && ord($b[$pos]) === 0xFF) {
            $marker = ord($b[$pos + 1]);
            if ($marker === 0xDA || $marker === 0xD9) {
                break; // image data starts: no EXIF before it
            }

            $segment = $read($pos + 2, 2, false);
            if ($segment === null || $segment < 2) {
                break;
            }

            if ($marker === 0xE1 && substr($b, $pos + 4, 6) === "Exif\0\0") {
                $tiff = $pos + 10;
                $little = substr($b, $tiff, 2) === 'II';
                $ifdOffset = $read($tiff + 4, 4, $little);
                $ifd = $ifdOffset === null ? null : $tiff + $ifdOffset;
                $entries = $ifd === null ? null : $read($ifd, 2, $little);

                for ($i = 0; $i < (int) $entries; $i++) {
                    $entry = $ifd + 2 + $i * 12;
                    if ($read($entry, 2, $little) === 0x0112) {
                        $value = $read($entry + 8, 2, $little);

                        return $value >= 1 && $value <= 8 ? $value : 1;
                    }
                }

                return 1;
            }

            $pos += 2 + $segment;
        }

        return 1;
    }
}
