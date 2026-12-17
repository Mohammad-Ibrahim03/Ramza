<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function enrollStaff(\App\Models\User $user): string
    {
        $invite = \App\Services\StaffMfa::issue($user);
        $this->assertTrue(\App\Services\StaffMfa::redeem($user, $invite));
        $secret = \App\Services\StaffMfa::secret();
        $this->assertCount(8, \App\Services\StaffMfa::enroll($user, $secret,
            \App\Services\StaffMfa::code($secret, intdiv(now()->timestamp, 30))));
        return $secret;
    }

    protected function staffToken(\App\Models\User $user, string $ability): string
    {
        if (!\App\Services\StaffMfa::active($user)) {
            $this->enrollStaff($user);
        }
        return $user->createToken('test', [$ability, 'mfa:'.\App\Services\StaffMfa::proof($user)])->plainTextToken;
    }

    protected function signupCode(string $email): string
    {
        config(['mail.default' => 'array']);
        $this->startSession();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->post(route('signup.code'), ['email' => $email], ['Accept' => 'application/json'])->assertNoContent();
        $mail = app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
        $this->assertSame($email, $mail->getTo()[0]->getAddress());
        preg_match('/\b\d{6}\b/', $mail->getTextBody(), $matches);
        return $matches[0];
    }

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('RAMZA_PROFILE_TESTS') !== '1') {
            return;
        }
        $start = 0;
        $count = 0;
        $ms = 0;
        $events = app('events');
        $events->listen(\Illuminate\Routing\Events\RouteMatched::class, function () use (&$start, &$count, &$ms) {
            $start = hrtime(true);
            $count = $ms = 0;
        });
        $events->listen(\Illuminate\Database\Events\QueryExecuted::class, function ($event) use (&$count, &$ms) {
            $count++;
            $ms += $event->time;
        });
        $events->listen(\Illuminate\Foundation\Http\Events\RequestHandled::class, function ($event) use (&$start, &$count, &$ms) {
            if ($start && $event->request->isMethod('GET') && $event->response->isSuccessful()) {
                $row = [$event->request->route()?->getName(), $count, $ms, (hrtime(true)-$start)/1e6];
                file_put_contents(storage_path('logs/test-routes.jsonl'), json_encode($row).PHP_EOL, FILE_APPEND | LOCK_EX);
            }
            $start = 0;
        });
    }
}
