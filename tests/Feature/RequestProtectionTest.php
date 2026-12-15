<?php

namespace Tests\Feature;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RequestProtectionTest extends TestCase
{
    public function test_html_pages_send_baseline_browser_security_headers(): void
    {
        $this->get('/about')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'")
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_guest_auth_pages_disallow_storage_and_referrer_sharing(): void
    {
        foreach (['/login', '/admin/login', '/support/login', '/register', '/password/reset'] as $url) {
            $this->get($url)->assertOk()
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertHeader('Referrer-Policy', 'no-referrer');
        }
    }

    public function test_ip_limit_rejects_requests_and_sets_retry_after(): void
    {
        RateLimiter::for('site-ip', fn (Request $request) => Limit::perMinute(2)->by($request->ip()));

        $this->get('/about')->assertOk();
        $this->get('/terms')->assertOk();
        $this->get('/about')->assertStatus(429)->assertHeader('Retry-After')->assertSee('Too many requests');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2'])->get('/about')->assertOk();
    }

    public function test_registration_has_its_own_limit_without_blocking_login_or_page_reads(): void
    {
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/register')->assertUnprocessable();
        }

        $this->postJson('/register')->assertStatus(429)->assertHeader('Retry-After');
        $this->get('/register')->assertOk();
        $this->postJson('/login')->assertUnprocessable();
    }

    public function test_large_non_multipart_requests_are_rejected_before_validation(): void
    {
        $this->withServerVariables(['CONTENT_LENGTH' => 262145])
            ->postJson('/analytics')->assertStatus(413);
    }

    public function test_token_endpoint_returns_json_and_a_two_minute_retry_window(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/api/tokens')->assertUnprocessable()->assertJsonStructure(['errors']);
        }

        $response = $this->post('/api/tokens')->assertStatus(429)
            ->assertHeader('Content-Type', 'application/json')->assertHeader('Retry-After');
        $this->assertGreaterThanOrEqual(119, (int) $response->headers->get('Retry-After'));
        $this->travel(2)->minutes();
        $this->post('/api/tokens')->assertUnprocessable();
    }
}
