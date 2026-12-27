<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use App\Services\Ai\GeminiMarketplace;
use App\Services\DeliveryReview;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeliveryReviewTest extends TestCase
{
    public function test_explicit_names_require_a_unique_zip_entry_without_external_requests(): void
    {
        Http::fake();
        $disk = Storage::fake('local');
        $zip = new \ZipArchive;
        $zip->open($disk->path('demo.zip'), \ZipArchive::CREATE);
        foreach (['a/front.jpg', 'b/front.jpg', 'back.jpg'] as $name) {
            $zip->addFromString($name, 'sample');
        }
        $zip->close();
        $scope = [['task' => 'front.jpg - Front'], ['task' => 'back.jpg - Back'], ['task' => 'missing.jpg - Detail']];
        $delivery = new Deliverable(['file_url' => 'demo.zip', 'version' => 1]);
        $result = app(DeliveryReview::class)->review($delivery, $scope, app(GeminiMarketplace::class));
        $this->assertSame([null, 'back.jpg', null], $result['rows']->pluck('file')->all());
        $this->assertSame(1, $result['exactCount']);
        $this->assertFalse($result['aiResponded']);
        Http::assertNothingSent();
    }

    public function test_provider_throttling_pauses_subsequent_ai_requests(): void
    {
        config(['services.gemini.key' => 'test-placeholder', 'services.gemini.model' => 'gemini-3.1-flash-lite',
            'services.gemini.fallback_model' => null]);
        Http::fakeSequence()->push([], 429, ['Retry-After' => '45']);
        $gemini = app(GeminiMarketplace::class);

        $this->assertNull($gemini->matchDelivery(['SVG logo'], ['logo.svg']));
        $this->assertNull($gemini->matchDelivery(['PNG logo'], ['logo.png']));
        Http::assertSentCount(1);
    }

    public function test_delivery_review_checks_png_and_reuses_only_successful_matches(): void
    {
        config(['services.gemini.key' => 'test-placeholder', 'services.gemini.model' => 'gemini-3.1-flash-lite',
            'services.gemini.fallback_model' => null]);
        Http::fakeSequence()
            ->push([])
            ->push(['candidates' => [[
                'finishReason' => 'STOP',
                'content' => ['parts' => [['text' => '{"matches":[{"requirement":0,"file":1},{"requirement":1,"file":99}]}']]],
            ]]]);
        $disk = Storage::fake('local');
        $disk->put('deliverables/review.zip', file_get_contents(database_path('seeders/fixtures/qahwa-house-delivery.zip')));
        $delivery = new Deliverable(['file_url' => 'deliverables/review.zip', 'version' => 1]);
        $scope = [['task' => 'Transparent PNG logo'], ['task' => 'Brand palette PDF']];
        $review = app(DeliveryReview::class);
        $gemini = app(GeminiMarketplace::class);

        $manual = $review->review($delivery, $scope, null);
        $this->assertSame(['qahwa-house-transparent-logo.png'], $manual['transparentFiles']);
        $this->assertFalse($review->review($delivery, $scope, $gemini)['aiResponded']);
        $result = $review->review($delivery, $scope, $gemini);
        $this->assertTrue($result['aiResponded']);
        $this->assertSame(1, $result['suggestedCount']);
        $this->assertSame('qahwa-house-transparent-logo.png', $result['rows'][0]['file']);
        $this->assertNull($result['rows'][1]['file']);
        $this->assertSame($result['rows']->all(), $review->review($delivery, $scope, $gemini)['rows']->all());
        Http::assertSentCount(2);
    }
}
