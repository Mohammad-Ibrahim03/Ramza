<?php

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!$app->environment('testing') || DB::connection()->getDatabaseName() !== 'sanaa_test') {
    throw new RuntimeException('Requires APP_ENV=testing and DB_DATABASE=sanaa_test.');
}

DB::beginTransaction();
try {
    $id = User::factory()->create()->id;
    $providers = [new EloquentUserProvider(app('hash'), User::class), auth()->createUserProvider('users')];
    DB::enableQueryLog();
    foreach ($providers as $provider) {
        DB::flushQueryLog();
        $provider->retrieveById($id);
        printf("%s: %d queries\n", $provider::class, count(DB::getQueryLog()));
    }
    DB::disableQueryLog();

    for ($i = 0; $i < 5100; $i++) {
        foreach ($i % 2 ? [1, 0] : [0, 1] as $j) {
            $start = hrtime(true);
            $user = $providers[$j]->retrieveById($id);
            $us = (hrtime(true) - $start) / 1000;
            if ($user?->id !== $id) {
                throw new RuntimeException('Identity check failed.');
            }
            if ($i >= 100) {
                $samples[$j][] = $us;
            }
        }
    }
    foreach ($samples as $j => $row) {
        sort($row);
        printf("%s: median %.1f us, p95 %.1f us\n", $providers[$j]::class, $row[2499], $row[4749]);
    }
} finally {
    DB::rollBack();
}
