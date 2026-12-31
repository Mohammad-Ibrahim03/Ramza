<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ReleaseCheck extends Command
{
    protected $signature = 'ramza:release-check';
    protected $description = 'Check production configuration without printing secrets or contacting providers';

    public function handle(): int
    {
        $url = (string) config('app.url');
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $checks = [
            'Database delivery queue enabled' => config('queue.default') === 'database'
                && config('queue.connections.database.driver') === 'database',
            'Queue reservation exceeds scan timeout' => (int) config('queue.connections.database.retry_after') > \App\Jobs\ScanDelivery::TIMEOUT_SECONDS,
            'ClamAV executable available' => is_executable((string) config('marketplace.clamscan')) && is_file((string) config('marketplace.clamscan')),
            'Production environment' => config('app.env') === 'production',
            'Debug disabled' => config('app.debug') === false,
            'Application key configured' => filled(config('app.key')),
            'Role signing key format' => preg_match('/^[a-f0-9]{64}$/D', (string) config('roles.key')) === 1,
            'HTTPS application URL' => parse_url($url, PHP_URL_SCHEME) === 'https'
                && ! in_array($host, ['', 'localhost', '127.0.0.1', '[::1]'], true),
            'Secure session cookie' => config('session.secure') === true,
            'HttpOnly session cookie' => config('session.http_only') === true,
            'SameSite Lax or Strict' => in_array(config('session.same_site'), ['lax', 'strict'], true),
            'Persistent session driver' => in_array(config('session.driver'), ['database', 'file', 'redis', 'dynamodb', 'memcached'], true),
            'Outbound mail transport' => in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['smtp', 'ses', 'ses-v2', 'postmark', 'resend', 'mailgun', 'sendmail'], true),
            'Stripe gateway supports live checkout' => \App\Services\Payments\StripeGateway::SECRET_PREFIX === 'sk_live_',
            'Stripe live key pair' => str_starts_with((string) config('services.stripe.secret'), 'sk_live_')
                && str_starts_with((string) config('services.stripe.publishable_key'), 'pk_live_'),
            'Stripe webhook secret configured' => filled(config('services.stripe.webhook_secret')),
        ];
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? 'OK ' : 'REVIEW ').$label);
        }
        $this->comment('Configuration only. Verify mail delivery, payment callbacks, workers, scheduling and backup recovery separately.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
