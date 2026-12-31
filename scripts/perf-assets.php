<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$totals = [0 => 0, 360 => 0, 720 => 0];
foreach (glob(database_path('seeders/fixtures/ads/*.webp')) as $path) {
    $original = hash_file('sha256', $path);
    $totals[0] += filesize($path);
    foreach ([360, 720] as $width) {
        $preview = App\Support\ResponsiveImage::file($path, $width) ?? $path;
        if (getimagesize($preview)[0] > $width || hash_file('sha256', $path) !== $original) {
            throw new RuntimeException('Unexpected thumbnail or changed source');
        }
        $totals[$width] += filesize($preview);
    }
}
echo json_encode($totals), PHP_EOL;
