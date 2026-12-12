<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores an uploaded photo as a fresh copy re-encoded by GD. Re-encoding drops
 * everything that isn't the picture itself: EXIF data such as the GPS location and
 * camera serial number, comments, and anything hidden after the image data. Phone
 * photos are turned the right way up first, because the "which way is up" flag lives
 * in the EXIF data that is being removed. Very large photos are scaled down.
 *
 * If GD is missing or can't read the file, the original is stored unchanged (it has
 * already passed the image, type and size validation).
 */
class PhotoUploads
{
    /** Longest side kept, in pixels. */
    public const MAX_SIDE = 2400;

    /** Above this many pixels, don't try to decode (memory); validation caps uploads well below it. */
    private const MAX_DECODE_PIXELS = 40_000_000;

    public function store(UploadedFile $file, string $directory, string $disk): string
    {
        $clean = $this->reencode($file);
        if ($clean === null) {
            return $file->store($directory, $disk);
        }

        [$bytes, $extension] = $clean;
        $path = trim($directory, '/').'/'.Str::random(40).'.'.$extension;
        Storage::disk($disk)->put($path, $bytes);

        return $path;
    }

    /** @return array{0: string, 1: string}|null the new image bytes and extension */
    public function reencode(UploadedFile $file): ?array
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $info = @getimagesize($file->getRealPath());
        $type = $info[2] ?? null;
        if (! $info || $info[0] * $info[1] > self::MAX_DECODE_PIXELS || ! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }

        $data = (string) file_get_contents($file->getRealPath());
        $image = @imagecreatefromstring($data);
        if (! $image instanceof GdImage) {
            return null;
        }

        if ($type === IMAGETYPE_JPEG) {
            $image = $this->upright($image, self::jpegOrientation($data));
        }
        $image = $this->shrink($image);

        ob_start();
        $ok = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($image, null, 85),
            IMAGETYPE_PNG => imagesavealpha($image, true) && imagepng($image, null, 6),
            IMAGETYPE_WEBP => function_exists('imagewebp') && imagewebp($image, null, 85),
        };
        $bytes = (string) ob_get_clean();

        if (! $ok || $bytes === '') {
            return null;
        }

        return [$bytes, match ($type) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
        }];
    }

    /**
     * The EXIF Orientation tag (1–8) of a JPEG, read directly so the exif extension
     * isn't needed. 1 (already upright) when there is none.
     */
    public static function jpegOrientation(string $jpeg): int
    {
        $offset = 2; // after the SOI marker
        $length = strlen($jpeg);

        while ($offset + 4 <= $length && $jpeg[$offset] === "\xFF") {
            $marker = ord($jpeg[$offset + 1]);
            $size = unpack('n', substr($jpeg, $offset + 2, 2))[1];

            if ($marker === 0xE1 && substr($jpeg, $offset + 4, 6) === "Exif\0\0") {
                $tiff = substr($jpeg, $offset + 10, $size - 8);
                $little = substr($tiff, 0, 2) === 'II';
                $short = fn (string $b) => unpack($little ? 'v' : 'n', $b)[1];
                $long = fn (string $b) => unpack($little ? 'V' : 'N', $b)[1];

                if (strlen($tiff) < 8) {
                    return 1;
                }
                $ifd = $long(substr($tiff, 4, 4));
                if ($ifd + 2 > strlen($tiff)) {
                    return 1;
                }
                $entries = $short(substr($tiff, $ifd, 2));
                for ($i = 0; $i < $entries; $i++) {
                    $entry = $ifd + 2 + $i * 12;
                    if ($entry + 12 > strlen($tiff)) {
                        break;
                    }
                    if ($short(substr($tiff, $entry, 2)) === 0x0112) {
                        $value = $short(substr($tiff, $entry + 8, 2));

                        return $value >= 1 && $value <= 8 ? $value : 1;
                    }
                }

                return 1;
            }

            if ($marker === 0xDA) { // start of image data: no EXIF before it
                break;
            }
            $offset += 2 + $size;
        }

        return 1;
    }

    private function upright(GdImage $image, int $orientation): GdImage
    {
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        // GD rotates anticlockwise: 270 = a quarter turn clockwise.
        // 5 (transpose) = mirror, then a quarter turn anticlockwise;
        // 7 (transverse) = mirror, then a quarter turn clockwise.
        $angle = match ($orientation) {
            3, 4 => 180,
            6, 7 => 270,
            5, 8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    private function shrink(GdImage $image): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $longest = max($w, $h);
        if ($longest <= self::MAX_SIDE) {
            return $image;
        }

        $scale = self::MAX_SIDE / $longest;

        return imagescale($image, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))) ?: $image;
    }
}
