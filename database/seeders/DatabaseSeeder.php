<?php

namespace Database\Seeders;


use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local')) {
            $this->call([DemoHistorySeeder::class, DemoProjectSeeder::class, DemoLandingAdSeeder::class, DemoReactionSeeder::class, SupportAccountSeeder::class, PortfolioShowcaseSeeder::class]);
        } else {
            $this->call(CatalogueSeeder::class);
            if (!app()->environment('testing')) $this->call(CreativeServicesSeeder::class);
            if (app()->environment('testing')) {
                $this->call([DemoAccountSeeder::class, DemoProjectSeeder::class, SupportAccountSeeder::class]);
            }
        }
    }
}
