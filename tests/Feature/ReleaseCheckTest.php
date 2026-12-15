<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReleaseCheckTest extends TestCase
{
    public function test_release_check_flags_debug_without_printing_credentials(): void
    {
        config([
            'marketplace.clamscan' => PHP_BINARY,
            'app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://example.org',
            'session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax',
            'session.driver' => 'database', 'mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp',
            'services.stripe.secret' => 'sk_live_fixture', 'services.stripe.publishable_key' => 'pk_live_fixture',
            'services.stripe.webhook_secret' => 'whsec_fixture',
        ]);
        $this->artisan('ramza:release-check')->doesntExpectOutputToContain('fixture')->assertSuccessful();
        config(['app.debug' => true, 'session.secure' => false]);
        $this->artisan('ramza:release-check')->expectsOutput('REVIEW Debug disabled')
            ->expectsOutput('REVIEW Secure session cookie')->assertFailed();
    }
}
