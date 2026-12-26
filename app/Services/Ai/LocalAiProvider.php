<?php

namespace App\Services\Ai;

use App\Models\AuditLog;
use App\Models\Service;

class LocalAiProvider implements AiProvider
{
    public function __construct(private CredentialReview $credentials) {}

    public function understand(string $text): array
    {
        $keywords = $this->words($text);
        $services = Service::where('is_active', true)->get()->keyBy('id');
        // On equal keyword counts, prefer a complete service name over incidental overlap.
        $service = $services->mapWithKeys(function (Service $service) use ($keywords, $text) {
            $matches = count(array_intersect($keywords, $this->words($service->name.' '.$service->category)));
            $exact = $matches && preg_match('/(?<![\pL\pN])'.preg_quote(trim($service->name), '/').'(?![\pL\pN])/iu', $text);

            return [$service->id => 2 * $matches + (int) $exact];
        })->filter()->sortDesc()->keys()->first();
        $service = $services->get($service);
        $result = ['service_id' => $service?->id, 'service' => $service?->name, 'keywords' => array_slice($keywords, 0, 12)];
        $result += \App\Services\ScopePricing::quantities($text);
        preg_match('/\b(minimalist|modern|classic|bold|editorial)\b/i', $text, $style);
        $result['style'] = $style[1] ?? null;
        $this->audit('brief', $text, \Illuminate\Support\Arr::except($result, ['keywords']));

        return $result;
    }

    public function embedding(string $text): array
    {
        $vector = array_fill(0, 128, 0);
        foreach ($this->words($text) as $word) {
            $vector[hexdec(substr(hash('sha256', $word), 0, 4)) % 128]++;
        }

        return $vector;
    }

    public function verifyDocuments(array $documents, string $name): array
    {
        $result = $this->credentials->review($documents, $name);
        $this->audit('documents', json_encode(array_column($documents, 'sha256')), $result);

        return $result;
    }

    private function words(string $text): array
    {
        preg_match_all('/[\pL\pN]+/u', mb_strtolower($text), $words);

        return array_values(array_unique($words[0]));
    }

    private function audit(string $operation, string $input, array $result): void
    {
        AuditLog::create(['action' => 'ai.'.$operation, 'entity' => 'ai', 'entity_id' => hash('sha256', $input), 'details' => $result]);
    }
}
