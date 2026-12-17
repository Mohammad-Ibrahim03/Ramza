<?php
use Illuminate\Support\Facades\DB;
use App\Services\StaffMfa;
use App\Models\User;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('testing') || DB::connection()->getDatabaseName() !== 'sanaa_test') {
    throw new RuntimeException('Use isolated test database.');
}

DB::beginTransaction();
try {
    $provider = auth()->createUserProvider('users');
    foreach (['admin', 'support'] as $role) {
        $user = User::factory()->create(['role' => $role, 'password' => 'benchmark']);
        $credentials = ['email' => $user->email, 'role' => $role, 'password' => 'benchmark', 'is_active' => true];
        $samples = $password = $factor = [];
        if (class_exists(StaffMfa::class)) {
            $secret = StaffMfa::secret();
            StaffMfa::redeem($user, StaffMfa::issue($user));
            StaffMfa::enroll($user, $secret, StaffMfa::code($secret, intdiv(time(),30)));
        }
        for ($i = 0; $i < 23; $i++) {
            $step = intdiv(time(),30) + $i + 1;
            Illuminate\Support\Carbon::setTestNow(Illuminate\Support\Carbon::createFromTimestamp($step*30));
            $otp = isset($secret) ? StaffMfa::code($secret, $step) : '';
            $start = hrtime(true);
            $account = $provider->retrieveByCredentials($credentials);
            if (!$provider->validateCredentials($account, $credentials)) throw new RuntimeException;
            $afterPassword = hrtime(true);
            if ($otp && !StaffMfa::verify($account, $otp)) throw new RuntimeException;
            $end = hrtime(true);
            if ($i >= 3) {
                $samples[] = ($end-$start)/1e6;
                $password[] = ($afterPassword-$start)/1e6;
                $factor[] = ($end-$afterPassword)/1e6;
            }
        }
        sort($samples);
        sort($password);
        sort($factor);
        printf("%s password only %.3f ms, verification alone %.3f ms\n", $role, ($password[9]+$password[10])/2, ($factor[9]+$factor[10])/2);
        printf("%s median %.3f p95 %.3f ms, bcrypt %d\n", $role, ($samples[9]+$samples[10])/2, $samples[18], config('hashing.bcrypt.rounds'));
        Illuminate\Support\Carbon::setTestNow();
    }
} finally {
    DB::rollBack();
}
