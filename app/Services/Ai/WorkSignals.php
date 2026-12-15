<?php

namespace App\Services\Ai;

/** Only fixed vocabulary and server-defined keys may cross the provider boundary. */
final class WorkSignals
{
    private const TERMS = 'project projects status active pending completed overdue today tomorrow next this last week month all payment payments earnings income deadlines deadline deliveries delivery balance payout payouts deposit final paid unpaid budget revision revisions days weeks hours monday tuesday wednesday thursday friday saturday sunday
    creative brand branding assets identity logo logos design designer typography palette packaging illustration illustrator graphic vector raster transparent background print poster flyer brochure banner icon product social media campaign marketing website app mobile digital ux ui figma interface prototype photoshop indesign adobe editing editor premiere effects animation motion video reel footage photo photography retouching architecture interior modelling rendering 3d audio voice sound music podcast content writing copywriting translation article script english arabic
    simple minimalist modern clean bold classic luxury vintage dark light red yellow white black green blue purple orange pink brown grey gold silver bakery restaurant coffee shop fashion food education
    format formats files source editable draft references style color colors size quantity duration timeline experience skills years degree required optional without no not only
    pdf png jpg jpeg svg webp eps psd ai zip mp4 mov wav mp3 docx pptx glb
    مشروع مشاريع مشاريعي بروجكت دفعات دفعاتي مستحقاتي دفعة الدفع مستحق ارباح أرباح دخل مواعيد تسليم التسليم أسبوع اسبوع اليوم غدا غداً بكرة شهر متأخر ميزانية يوم أيام ايام تعديلات تعديل
    تصميم شعار لوجو هوية فيديو مونتاج تصوير صورة صور موقع تطبيق كتابة محتوى ترجمة صوت إعلان اعلان ألوان الوان ملف ملفات بسيط حديث أحمر احمر أصفر اصفر أبيض ابيض أسود اسود أزرق ازرق';

    private static function tags(string $text): string
    {
        static $terms;
        $terms ??= array_combine($words = preg_split('/\s+/u', self::TERMS), $words);
        $text = preg_replace('~(?:https?://|www\.|@)\S+|\S+@\S+~iu', ' ', $text);
        $found = [];
        foreach (preg_split('/[^\pL\pN\pM]+/u', mb_strtolower($text)) as $word) {
            if (isset($terms[$word])) {
                $found[$word] = $terms[$word];
            }
        }

        return implode(' ', $found);
    }

    public static function payload(array $data): array
    {
        $tags = self::tags(...);
        $list = static fn (array $items) => array_map($tags, array_values($items));
        $result = match (array_keys($data)) {
            ['question'] => ['question' => $tags($data['question'])],
            ['messages'] => ['messages' => array_values(array_filter($list($data['messages'])))],
            ['title', 'description'] => ['title' => $tags($data['title']), 'description' => $tags($data['description'])],
            ['requirements', 'files'] => ['requirements' => $list($data['requirements']), 'files' => $list($data['files'])],
            ['description', 'clarifications'] => [
                'description' => $tags($data['description']),
                'clarifications' => $data['clarifications'] === null ? null : array_map(static fn ($pair) => [
                    'question' => $tags($pair['question']), 'answer' => $tags($pair['answer']),
                ], array_values($data['clarifications'])),
            ],
            default => [],
        };
        if (isset($result['files']) && (!array_filter($result['files']) || !array_filter($result['requirements']))) {
            return [];
        }

        return array_filter(\Illuminate\Support\Arr::flatten($result)) ? $result : [];
    }
}
