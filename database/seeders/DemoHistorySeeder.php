<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoHistorySeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }

        $this->call([CatalogueSeeder::class, DemoAccountSeeder::class]);

        DB::transaction(function () {
            $this->call([
                DemoCatalogueCleanupSeeder::class,
                DemoMarketplaceProfilesSeeder::class,
                CreativeServicesSeeder::class,
                DemoPortfolioSeeder::class,
                DemoProjectHistorySeeder::class,
                DemoReviewSeeder::class,
                DemoMarketplaceActivitySeeder::class,
                DemoModerationSeeder::class,
            ]);
        });
    }
}
