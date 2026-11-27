<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Logo Design', 'design', 15000], ['Brand Identity', 'design', 28000], ['Interior Design', 'architecture', 35000],
            ['Architectural Rendering', 'architecture', 30000], ['Video Editing', 'video', 18000], ['Content Writing', 'writing', 10000],
        ] as [$name, $category, $price]) {
            Service::firstOrCreate(['name' => $name], [
                'category' => $category, 'min_price_cents' => $price,
                'pricing_rules' => ['concepts' => 4000, 'revisions' => 2500, 'deliverables' => 3000, 'days' => 0],
            ]);
        }
        $this->call(MembershipPlanSeeder::class);
    }
}
