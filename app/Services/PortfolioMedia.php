<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortfolioMedia
{
    public const RULES = [
        'image'=>'image|mimes:jpeg,png,webp|max:8192|dimensions:max_width=4096,max_height=4096',
        'panorama'=>'image|mimes:jpeg,png,webp|max:10240|dimensions:ratio=2/1,max_width=6000',
        'video'=>'mimetypes:video/mp4,video/webm|max:30720',
        'audio'=>'mimetypes:audio/mpeg,audio/wav,audio/x-wav,audio/ogg,audio/mp4|max:15360',
        'pdf'=>'mimes:pdf|max:10240',
        'model'=>'extensions:glb|max:10240',
    ];

    public function save(UploadedFile $file, string $type): string
    {
        app(UploadScanner::class)->check($file);
        if ($type === 'model') {
            $this->validateModel($file->getContent());
        }
        if (in_array($type, ['image','panorama'], true) && function_exists('imagewebp')) {
            $image = @imagecreatefromstring($file->getContent());
            if (!$image) {
                throw ValidationException::withMessages(['file'=>'Cannot decode this image.']);
            }
            imagepalettetotruecolor($image);
            imagesavealpha($image, true);
            ob_start();
            imagewebp($image, null, 86);
            $encoded = ob_get_clean();
            if ($encoded && strlen($encoded) < $file->getSize()) {
                $path = 'portfolio/blocks/'.Str::uuid().'.webp';
                abort_unless(Storage::disk('local')->put($path, $encoded), 500);
                return $path;
            }
        }
        $path = $file->storeAs('portfolio/blocks', Str::uuid().'.'.($type === 'model' ? 'glb' : $file->extension()), 'local');
        abort_unless($path, 500);
        return $path;
    }

    // Static, self-contained GLB only. No remote buffers, textures or codecs.
    private function validateModel(string $bytes): void
    {
        $error = ValidationException::withMessages(['file'=>'Use a self-contained static GLB 2.0 with simple materials and no textures or extensions.']);
        if (strlen($bytes)<28 || substr($bytes,0,4)!=='glTF' || substr($bytes,16,4)!=='JSON') throw $error;
        $h = unpack('Vversion/Vsize/Vjson', substr($bytes,4,12));
        if ($h['version']!==2 || $h['size']!==strlen($bytes) || $h['json']>1048576) throw $error;
        $doc = json_decode(substr($bytes,20,$h['json']), true, 48);
        if (($doc['asset']['version'] ?? '')!=='2.0' || empty($doc['meshes']) || !empty($doc['images'])
            || !empty($doc['extensionsUsed']) || !empty($doc['animations']) || isset($doc['buffers'][0]['uri'])
            || count((array)($doc['buffers'] ?? []))!==1 || count((array)($doc['nodes'] ?? []))>500
            || array_sum(array_column((array)($doc['accessors'] ?? []),'count'))>2000000) throw $error;
    }
}
