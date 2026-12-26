<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

final class ProofMedia
{
    public const TYPES = [
        'image'=>'Image, logo or screenshot', 'model'=>'3D model', 'panorama'=>'360° panorama',
        'video'=>'Video or screen recording', 'audio'=>'Audio', 'pdf'=>'PDF document',
        'text'=>'Writing sample', 'zip'=>'ZIP contents',
    ];

    public function __construct(private UploadScanner $scanner) {}

    public function create(Project $project, string $kind, array $data): array
    {
        $files = [];
        $disk = Storage::disk('local');
        $prefix = 'project-proofs/'.$project->id.'/'.Str::uuid();
        try {
            if ($kind === 'text') {
                $text = trim($data['sample']);
                $limit = min(320, intdiv(mb_strlen($text), 2));
                $contents = mb_substr($text, 0, $limit).'…';
                $ext = 'txt';
            } elseif ($kind === 'pdf') {
                foreach ($data['pages'] as $i=>$page) {
                    $this->scanner->check($page);
                    $path = $prefix.'-'.$i.'.jpg';
                    $files[] = $path;
                    abort_unless($disk->put($path, $this->picture($page, $kind)), 500);
                }
                return $files;
            } else {
                $file = $data[$kind === 'model' ? 'frames' : 'media'];
                $this->scanner->check($file);
                [$contents, $ext] = match ($kind) {
                    'zip'=>[$this->inventory($file), 'txt'],
                    'audio'=>[$this->clip($file, false), 'mp3'],
                    'video'=>[$this->clip($file, true), 'mp4'],
                    default=>[$this->picture($file, $kind), 'jpg'],
                };
            }
            $files[] = $path = $prefix.'.'.$ext;
            abort_unless($contents !== '' && $disk->put($path, $contents), 500);
            return $files;
        } catch (\Throwable $error) {
            $disk->delete($files);
            throw $error;
        }
    }

    private function picture(UploadedFile $file, string $kind): string
    {
        $info = @getimagesize($file->getRealPath());
        if (!extension_loaded('gd') || !$info || $info[0]*$info[1] > 18000000) {
            throw ValidationException::withMessages(['proof'=>'Choose a smaller image (up to 18 megapixels).']);
        }
        $image = @imagecreatefromstring($file->getContent());
        if (!$image) {
            throw ValidationException::withMessages(['proof'=>'Unable to process this image.']);
        }
        if ($kind === 'model') {
            for ($i=0; $i<36; $i++) {
                DeliveryPreview::stamp($image, ($i%6)*384, intdiv($i,6)*384, 384, 384);
            }
        } else {
            [$maxW, $maxH] = match ($kind) {
                'panorama'=>[1536,768], 'pdf'=>[640,840], default=>[640,480],
            };
            [$w,$h] = $info;
            $scale = min(1, $maxW/$w, $maxH/$h);
            $width = max(1, (int) round($w*$scale));
            $height = max(1, (int) round($h*$scale));
            $copy = imagecreatetruecolor($width, $height);
            imagefill($copy, 0, 0, imagecolorallocate($copy, 246, 241, 235));
            imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, $w, $h);
            $image = $copy;
            $tiles = $kind === 'panorama' ? 4 : 1;
            for ($i=0; $i<$tiles; $i++) {
                DeliveryPreview::stamp($image, intdiv($i*$width,$tiles), 0, intdiv($width,$tiles), $height);
            }
        }
        ob_start();
        try {
            abort_unless(imagejpeg($image, null, 68), 500);
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function inventory(UploadedFile $file): string
    {
        $zip = new \ZipArchive();
        if ($zip->open($file->getRealPath(), \ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['proof'=>'Choose a readable ZIP.']);
        }
        try {
            $lines = [];
            for ($i=0; $i<min(40,$zip->numFiles); $i++) {
                $entry = $zip->statIndex($i);
                if (!$entry || str_ends_with($entry['name'], '/')) continue;
                $name = basename(str_replace('\\','/', $entry['name']));
                $name = preg_replace('/[\p{C}]+/u','',mb_scrub($name));
                $lines[] = mb_substr($name, 0, 96).' · '.number_format($entry['size']/1024,1).' KB';
            }
            if (!$lines) throw ValidationException::withMessages(['proof'=>'No files found in the ZIP preview.']);
            if ($zip->numFiles > 40) $lines[] = '…';
            return implode("\n", $lines);
        } finally {
            $zip->close();
        }
    }

    private function clip(UploadedFile $file, bool $video): string
    {
        $format = match ($file->getMimeType()) {
            'video/mp4','audio/mp4','audio/x-m4a'=>'mov', 'video/webm'=>'matroska',
            'audio/mpeg'=>'mp3','audio/wav','audio/x-wav'=>'wav','audio/ogg'=>'ogg',
            default=>null,
        };
        $invalid = ValidationException::withMessages(['proof'=>'Could not create a protected clip. Try a different file or share a screenshot.']);
        if (!$format) throw $invalid;
        $temp = tempnam(storage_path('app'), 'ramza-preview-');
        if (!$temp) throw $invalid;
        try {
            $args = [config('marketplace.preview_encoder'), '-nostdin','-loglevel','error','-y',
                '-max_alloc','134217728','-threads','2','-protocol_whitelist','file','-f',$format,'-i',$file->getRealPath(),
                '-map_metadata','-1','-map_chapters','-1','-sn','-dn','-t','12','-threads','2'];
            $beep = 'sin(2*PI*880*t)*0.09*lt(mod(t,3),0.17)';
            if ($video) {
                $args = array_merge($args, ['-map','0:V:0','-map','0:a:0?',
                    '-vf',"fps=20,scale=640:480:force_original_aspect_ratio=decrease:force_divisible_by=2,setsar=1,drawtext=text='RAMZA PREVIEW':fontsize=20:fontcolor=white@0.8:box=1:boxcolor=black@0.4:x=(w-tw)/2:y=(h-th)/2",
                    '-c:v','libx264','-preset','veryfast','-crf','29','-pix_fmt','yuv420p','-movflags','+faststart','-c:a','aac']);
            } else {
                $args = array_merge($args, ['-map','0:a:0','-vn','-c:a','libmp3lame']);
            }
            $args = array_merge($args, ['-af',"aformat=channel_layouts=mono,aeval='val(0)*0.78+$beep'",
                '-ac','1','-ar','22050','-b:a','48k','-fs','4194304','-f',$video?'mp4':'mp3',$temp]);
            $process = new Process($args);
            $process->setTimeout(24);
            $process->run();
            if (!$process->isSuccessful() || filesize($temp)<512) throw $invalid;
            return file_get_contents($temp);
        } catch (\Symfony\Component\Process\Exception\ExceptionInterface $e) {
            throw $invalid;
        } finally {
            if (is_file($temp)) unlink($temp);
        }
    }
}
