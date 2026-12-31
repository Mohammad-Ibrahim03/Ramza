<?php

// Compile trusted application templates only, before the local pool accepts traffic.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$count = (int) ($argv[1] ?? 0);
if (!$app->environment('local') || $count < 1 || $count > 14) {
    exit(1);
}

$compiler = $app->make('blade.compiler');
$root = config('view.compiled');
$dirs = [];
foreach (range(1, $count) as $index) {
    $dir = $root.'/pool-8136-'.$index;
    $app['files']->ensureDirectoryExists($dir);
    $dirs[] = $dir;
}

$templates = 0;
foreach ($app['files']->allFiles(resource_path('views')) as $view) {
    if (!str_ends_with($view->getFilename(), '.blade.php')) {
        continue;
    }
    $source = $view->getRealPath();
    if ($compiler->isExpired($source)) {
        $compiler->compile($source);
    }
    $compiled = $compiler->getCompiledPath($source);
    $name = basename($compiled);
    foreach ($dirs as $dir) {
        $destination = $dir.'/'.$name;
        if (!is_file($destination) || filemtime($destination) < filemtime($compiled)) {
            $app['files']->replace($destination, file_get_contents($compiled));
        }
    }
    $templates++;
}
echo "RAMZA | warmed $templates Blade templates for $count workers\n";
