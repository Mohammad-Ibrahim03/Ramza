<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('marketplace:maintain')->everyMinute()->withoutOverlapping();

// Keep signature downloads off the request, delivery and settlement workers.
Schedule::command('ramza:clam-update')->environments(['local'])->everyFiveMinutes()
    ->when(fn () => config('marketplace.clamscan') && !Illuminate\Support\Facades\Cache::has('clam:update:backoff'))
    ->withoutOverlapping(30)->runInBackground();

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::call(fn () => app(\App\Services\LandingHighlights::class)->warm())
    ->name('landing-highlights')->everyMinute()->withoutOverlapping(10);

Illuminate\Support\Facades\Artisan::command('ramza:mfa {account : Staff email or unique role} {--reset}', function () {
    $account = $this->argument('account');
    $users = App\Models\User::whereIn('role', ['admin', 'support'])->where('is_active', true)
        ->where(in_array($account, ['admin', 'support'], true) ? 'role' : 'email', $account)->limit(2)->get();
    if ($users->count() !== 1) {
        $this->error('Use the exact email of one active staff member.');
        return 1;
    }
    $user = $users->first();
    $reset = $this->option('reset');
    if ($reset && !$this->confirm('Identity verified offline? This disconnects the current authenticator and signs out all devices.')) {
        return 1;
    }
    if (!$reset && App\Services\StaffMfa::active($user)) {
        $this->error('Already enrolled. Use a recovery code.');
        return 1;
    }
    $this->line('Private setup code, expires in 15 minutes');
    $this->line(App\Services\StaffMfa::issue($user, $reset));
})->purpose('Issue a private staff MFA enrollment code after identity verification');
