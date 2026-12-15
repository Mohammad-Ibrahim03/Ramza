<?php

namespace App\Services;

use App\Models\Deliverable;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class DeliveryArchive
{
    public function download(Deliverable $delivery)
    {
        $disk = Storage::disk('local');
        $path = $disk->path($delivery->file_url);
        abort_unless(is_file($path),404);
        if ($delivery->sha256 && !hash_equals($delivery->sha256,hash_file('sha256',$path))) {
            abort(409,'File integrity check failed.');
        }
        $name = 'RAMZA-delivery-v'.$delivery->version.'.zip';
        $headers = ['Cache-Control'=>'private, no-store','Content-Type'=>'application/zip'];
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === 'zip') {
            return $disk->download($delivery->file_url,$name,$headers);
        }
        $temp = tempnam(storage_path('app'), 'delivery-');
        abort_unless($temp,500);
        try {
            $zip = new ZipArchive;
            if ($zip->open($temp, ZipArchive::OVERWRITE)!==true
                || !$zip->addFile($path,'original.'.(preg_match('/^[a-z0-9]{1,12}$/D',$ext) ? $ext : 'bin'))
                || !$zip->close()) {
                throw new \RuntimeException('Could not prepare download.');
            }
            return response()->download($temp,$name,$headers)->deleteFileAfterSend();
        } catch (\Throwable $e) {
            if (is_file($temp)) unlink($temp);
            throw $e;
        }
    }
}
