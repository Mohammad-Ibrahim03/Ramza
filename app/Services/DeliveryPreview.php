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
}
