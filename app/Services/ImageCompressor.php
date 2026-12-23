<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class ImageCompressor
{
    private const MAX_WIDTH = 1400;
    private const MAX_HEIGHT = 2000;
    private const TARGET_MAX_BYTES = 250_000; // ~250 KB

    /**
     * Compress and resize an uploaded image to keep database storage tiny (in KB).
     *
     * @return array{base64: string, mime: string, size: int}
     */
    public function compress(UploadedFile $file): array
    {
        $raw = file_get_contents($file->getRealPath());
        $fallbackMime = $file->getMimeType() ?: 'image/jpeg';

        if (! function_exists('imagecreatefromstring') || $raw === false || $raw === '') {
            return [
                'base64' => base64_encode($raw ?: ''),
                'mime' => $fallbackMime,
                'size' => strlen($raw ?: ''),
            ];
        }

        $source = @imagecreatefromstring($raw);
        if (! $source) {
            return [
                'base64' => base64_encode($raw),
                'mime' => $fallbackMime,
                'size' => strlen($raw),
            ];
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);

        $scale = min(
            1.0,
            self::MAX_WIDTH / max(1, $srcW),
            self::MAX_HEIGHT / max(1, $srcH)
        );

        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));

        $canvas = imagecreatetruecolor($dstW, $dstH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        imagedestroy($source);

        $useWebp = function_exists('imagewebp');
        $mime = $useWebp ? 'image/webp' : 'image/jpeg';
        $qualities = [74, 62, 50];
        $encoded = '';

        foreach ($qualities as $quality) {
            ob_start();
            if ($useWebp) {
                imagewebp($canvas, null, $quality);
            } else {
                imagejpeg($canvas, null, $quality);
            }
            $encoded = ob_get_clean() ?: '';

            if (strlen($encoded) <= self::TARGET_MAX_BYTES) {
                break;
            }
        }

        imagedestroy($canvas);

        if ($encoded === '') {
            return [
                'base64' => base64_encode($raw),
                'mime' => $fallbackMime,
                'size' => strlen($raw),
            ];
        }

        return [
            'base64' => base64_encode($encoded),
            'mime' => $mime,
            'size' => strlen($encoded),
        ];
    }
}
