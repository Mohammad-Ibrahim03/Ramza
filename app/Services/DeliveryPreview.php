<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DeliveryPreview
{
    public function create(UploadedFile $file): ?string
    {
        if (!extension_loaded('gd') || !in_array($file->getMimeType(), ['image/png', 'image/jpeg'], true)) {
            return null;
        }
        [$width, $height] = getimagesize($file->getRealPath());
        if ($width * $height > 20_000_000) {
            return null;
        }
        $source = $file->getMimeType() === 'image/png'
            ? imagecreatefrompng($file->getRealPath())
            : imagecreatefromjpeg($file->getRealPath());
        if (!$source) {
            return null;
        }

        $scale = min(1, 640 / $width, 480 / $height);
        $preview = imagescale($source, max(1, (int) ($width * $scale)), max(1, (int) ($height * $scale)));
        if (!$preview) {
            return null;
        }

        self::stamp($preview);
        $black = imagecolorallocate($preview, 18, 27, 61);
        $white = imagecolorallocate($preview, 255, 255, 255);
        $height = imagesy($preview);
        imagefilledrectangle($preview, 0, max(0, $height - 28), imagesx($preview), $height, $black);
        imagestring($preview, 4, 8, max(0, $height - 22), 'RAMZA PREVIEW', $white);

        ob_start();
        try {
            if (!imagejpeg($preview, null, 70)) {
                throw new RuntimeException('Unable to encode delivery preview.');
            }
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $path = 'previews/'.Str::uuid().'.jpg';
        if (!Storage::disk('local')->put($path, $contents)) {
            throw new RuntimeException('Unable to store delivery preview.');
        }

        return $path;
    }

    public static function stamp(\GdImage $image, int $x = 0, int $y = 0, ?int $width = null, ?int $height = null): void
    {
        $width ??= imagesx($image);
        $height ??= imagesy($image);
        $shadow = imagecolorallocatealpha($image, 20, 12, 30, 58);
        $light = imagecolorallocatealpha($image, 255, 255, 255, 40);
        foreach ([0.25, 0.50, 0.75] as $fraction) {
            $left = $x + max(0, (int) (($width - 117) * $fraction));
            $top = $y + max(0, (int) (($height - 16) * $fraction));
            imagestring($image, 5, $left+1, $top+1, 'RAMZA PREVIEW', $shadow);
            imagestring($image, 5, $left, $top, 'RAMZA PREVIEW', $light);
        }
    }
}
