<?php

namespace App\Services\Ai;

use App\Models\Brief;
use App\Models\Conversation;
use App\Models\Service;
use App\Services\ScopePricing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProposalDraft
{
    public function __construct(private AiProvider $ai, private ScopePricing $pricing) {}

    public function build(Conversation $conversation, Collection $messages, array $brief): ?array
    {
        $saved = Brief::where('client_id', $conversation->client_id)->find($conversation->brief_id);
        if (!$saved && $messages->isEmpty()) {
            return null;
        }

        $scopeEvidence = collect($brief['sections'])->firstWhere('title', 'What to make')['evidence'] ?? [];
        $scope = collect([$saved?->description, ...$scopeEvidence])->filter()->unique()->values();
        $analysis = $this->ai->understand(Str::limit($scope->implode(' '), 4000, ''));
        $service = Service::where('is_active', true)->find($analysis['service_id']);
        $questions = $brief['questions'];
        $questions[] = 'Confirm quantities, file formats and revision limits before sending the proposal.';
        $requirements = $scope->map(fn ($line) => '• '.Str::limit(Str::squish($line), 450))->implode("\n");
        if ($requirements === '') {
            $questions[] = 'Agree on the exact deliverables before drafting a scope.';
        }
        $offer = $service ? DB::table('freelancer_services')->where('freelancer_id', $conversation->freelancer_id)
            ->where('service_id', $service->id)->value('price_from_cents') : null;
        $minimum = $service ? max((int) $offer, $this->pricing->minimum($service, $analysis)) : null;

        return [
            'title' => $service?->name,
            'service_id' => $service?->id,
            'requirements' => $requirements,
            'questions' => array_values(array_unique($questions)),
            'estimated_min_cents' => $minimum,
            'currency' => $service?->currency,
            'requested_days' => $saved?->deadline_days,
        ];
    }
}
