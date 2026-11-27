<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;

class AgreementPdf
{
    public function render(array $data): string
    {
        $tempDir = storage_path('app/private/pdf-runtime');
        File::ensureDirectoryExists($tempDir);
        $pdf = new Mpdf([
            'format' => 'A4', 'tempDir' => $tempDir, 'default_font' => 'dejavusans',
            'margin_left' => 17, 'margin_right' => 17, 'margin_top' => 16, 'margin_bottom' => 19,
        ]);
        $pdf->SetTitle('RAMZA | '.$data['heading']);
        $pdf->SetAuthor('RAMZA');
        $pdf->SetHTMLFooter('<table width="100%" style="border-top: 1px solid #d9d2e4; border-collapse: collapse; color: #5e5570; font-size: 8pt;"><tr>'
            .'<td style="padding-top: 8px;">RAMZA | '.$data['heading'].'</td><td align="right" style="padding-top: 8px;">{PAGENO} / {nbpg}</td></tr></table>');
        $data['logo'] = 'data:image/png;base64,'.base64_encode(File::get(public_path('images/ramza-logo.png')));
        $pdf->WriteHTML(view('documents.agreement', $data)->render());

        return $pdf->OutputBinaryData();
    }
}
