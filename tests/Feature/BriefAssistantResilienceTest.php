<?php

namespace Tests\Feature;

use App\Services\Ai\GeminiMarketplace;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BriefAssistantResilienceTest extends TestCase
{
    public function test_greetings_do_not_spend_tokens(): void
    {
        Http::fake();
        $gemini = app(GeminiMarketplace::class);
        $this->assertSame(['status' => 'needs_context'], $gemini->reviewSearchBrief('Hi! hi', null));
        $this->assertSame(['status' => 'needs_context'], $gemini->reviewSearchBrief('مرحبا 👋', null));
        Http::assertNothingSent();
    }

    public function test_primary_throttle_switches_models_and_skips_primary_during_cooldown(): void
    {
        config(['services.gemini.key' => 'primary-test', 'services.gemini.model' => 'gemini-3.1-flash-lite',
            'services.gemini.fallback_key' => 'fallback-test', 'services.gemini.fallback_model' => 'gemini-3-flash-preview']);
        Http::fake([
            '*gemini-3.1-flash-lite:*' => Http::response([], 429, ['Retry-After' => '60']),
            '*gemini-3-flash-preview:*' => Http::response(['candidates' => [[
                'finishReason' => 'STOP',
                'content' => ['parts' => [['text' => '{"status":"ready","brief":"Create a bakery logo."}']]],
            ]]]),
        ]);
        $gemini = app(GeminiMarketplace::class);
        $this->assertSame('gemini', $gemini->reviewSearchBrief('Create a bakery logo.', null)['source']);
        $this->assertSame('gemini', $gemini->reviewSearchBrief('Create a bakery logo.', [])['source']);
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'gemini-3-flash-preview')
            && $request->hasHeader('x-goog-api-key', 'fallback-test'));
    }
}
