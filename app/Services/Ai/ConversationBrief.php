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
        foreach ($topics as [$title, $pattern, $question]) {
            $evidence = $messages->filter(fn ($body) => preg_match($pattern, $body))
                ->map(fn ($body) => Str::limit(Str::squish($body), 320))->unique()->take(2)->values();
            if ($evidence->isEmpty()) {
                $questions[] = $question;
            } else {
                $sections[] = ['title' => $title, 'evidence' => $evidence];
            }
        }

        return [
            'sections' => $sections,
            'questions' => $questions,
            'recent' => $sections === [] ? $messages->take(3)->map(fn ($body) => Str::limit(Str::squish($body), 320))->values() : [],
        ];
    }
}
