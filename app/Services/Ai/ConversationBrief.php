<?php

namespace App\Services\Ai;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ConversationBrief
{
    public function explain(Collection $messages): array
    {
        $topics = [
            ['What to make', '/\b(need|want|looking for|design|logo|video|website|deliver|create|edit|animation|campaign|assets?)\b|بدي|بدنا|مطلوب|تصميم|فيديو|شعار|موقع|تسليم/iu', 'What should I create, and what files should I deliver?'],
            ['Style and references', '/\b(style|color|example|reference|mood|tone|minimal|bold|modern|palette)\b|لون|ألوان|الوان|ستايل|مثال|مرجع|مودرن/iu', 'Do you have an example, preferred colors, or a style in mind?'],
            ['Timing', '/\b(deadline|by (?:monday|tuesday|wednesday|thursday|friday|saturday|sunday|tomorrow)|due|timeline|days|week|asap)\b|موعد|مهلة|أسبوع|اسبوع|بكرا|أيام|ايام/iu', 'When do you need the first draft and final delivery?'],
            ['Budget', '/\b(budget|quote|pricing|cost|usd|jod|dollars)\b|\$\s*\d|ميزانية|تكلفة|السعر|دولار|دينار/iu', 'What budget should I work within?'],
        ];
        $sections = [];
        $questions = [];
        $shown = [];
        $lines = $messages->flatMap(fn ($body) => preg_split('/\R+|(?<=[.!?])\s+/u', $body, flags: PREG_SPLIT_NO_EMPTY))
            ->reject(fn ($line) => preg_match('/^\s*(?:no thank|thanks|thank you|i(?: am|[’\x27]m) happy|i love (?:it|the)|شكرا|شكرًا)/iu', $line));
        foreach ($topics as [$title, $pattern, $question]) {
            $matches = $lines->filter(fn ($body) => preg_match($pattern, $body))
                ->filter(fn ($body) => $title !== 'What to make'
                    || preg_match('/\b(?:need|want|looking for|please|could you|can you|must)\b|^\s*(?:create|design|deliver)\b|بدي|بدنا|مطلوب/iu', $body))
                ->map(fn ($body) => Str::limit(Str::squish($body), 320))->unique();
            $evidence = $matches->reject(fn ($line) => in_array($line, $shown, true))->take(2)->values();
            if ($evidence->isEmpty()) {
                if ($matches->isEmpty()) {
                    $questions[] = $question;
                }
            } else {
                $sections[] = ['title' => $title, 'evidence' => $evidence];
                $shown = [...$shown, ...$evidence];
            }
        }

        return [
            'sections' => $sections,
            'questions' => $questions,
            'recent' => $sections === [] ? $messages->take(3)->map(fn ($body) => Str::limit(Str::squish($body), 320))->values() : [],
        ];
    }
}
