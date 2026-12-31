<?php

return [
    'preview_encoder' => env('RAMZA_PREVIEW_ENCODER', is_file(storage_path('mary-tools/encode.exe')) ? storage_path('mary-tools/encode.exe') : 'ffmpeg'),
    'contact_email' => env('RAMZA_CONTACT_EMAIL'),
    'clamscan' => env('RAMZA_CLAMSCAN'),
    'delivery_workers' => env('RAMZA_DELIVERY_WORKERS', 2),
    'pdftotext' => env('SANAA_PDFTOTEXT_PATH'),
    'pdf_python' => env('SANAA_PDF_PYTHON_PATH'),
    'tesseract' => env('SANAA_TESSERACT_PATH'),
    'ocr_languages' => env('SANAA_OCR_LANGUAGES', 'eng'),
    'upload_scanner' => env('SANAA_CLAMSCAN_PATH'),
    'client_fee_bps' => 1000,
    'freelancer_fee_bps' => 500,
    'no_use_agreement' => 'I agree to use the delivered work only after full payment. If the platform resolves a dispute, I agree to stop using the work and remove any copies from use.',
];
