<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Service;
use Illuminate\Database\Seeder;

class DemoCatalogueCleanupSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }

        $disciplines = [
            'design' => ['Packaging', 'Typography', 'Poster Art', 'Wayfinding', 'Book Covers', 'Illustration'],
            'video' => ['Motion Graphics', 'Color Grading', 'Documentary', 'Product Film', 'Social Video', 'Interview Editing'],
            'architecture' => ['Site Planning', 'Retail Interiors', 'Lighting Design', 'Facade Studies', 'Space Planning', 'Landscape'],
            'writing' => ['UX Writing', 'Travel Essays', 'Product Copy', 'Brand Voice', 'Case Studies', 'Editorial Research'],
        ];
        foreach ($disciplines as $category => $topics) {
            foreach ($topics as $index => $topic) {
                foreach (['Consultation', 'Production'] as $level => $tier) {
                    Service::where('name', $topic.' '.$tier)->where('category', $category)
                        ->where('min_price_cents', 10000 + $index * 2250 + $level * 14000)
                        ->whereNull('deleted_at')->update(['is_active' => false, 'deleted_at' => now()]);
                }
            }
        }

        $demoPlanCodes = [];
        foreach (['company', 'freelancer'] as $audience) {
            foreach (range(0, 4) as $index) {
                foreach (range(0, 4) as $level) {
                    $demoPlanCodes[] = "demo-{$audience}-{$index}-{$level}";
                }
            }
        }
        Plan::available()->whereIn('code', $demoPlanCodes)->update(['deleted_at' => now()]);
    }
}
