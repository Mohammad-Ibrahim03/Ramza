<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MembershipPlanSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $free = ['Public profile and portfolio', 'Apply to jobs and message clients', 'Create proposals and invoices'];
            $studio = ['Everything in Free', 'Brief Assistant in conversations', 'Profile visibility and visit trends'];
            $hire = ['One active job listing', 'Manage applications', 'Review proposals and invoices'];

            foreach ([
                ['freelancer-free', 'Free', 'freelancer', 0, 0, $free, []],
                ['freelancer-studio', 'Studio', 'freelancer', 1500, 2, $studio, []],
                ['freelancer-pro', 'Pro', 'freelancer', 2900, 3, ['Everything in Studio', 'Priority visibility in talent discovery'], []],
                ['company-team', 'Hire', 'company', 2900, 0, $hire, ['job_limit' => 1]],
                ['company-agency', 'Agency', 'company', 5900, 0, ['Everything in Hire', 'Up to five active job listings', 'Compare applicants side by side'], ['job_limit' => 5, 'compare_applicants' => true]],
            ] as [$code, $name, $audience, $price, $boost, $benefits, $limits]) {
                Plan::updateOrCreate(['code' => $code], [
                    'name' => $name,
                    'audience' => $audience,
                    'price_cents' => $price,
                    'currency' => 'USD',
                    'boost_weight' => $boost,
                    'gives_badge' => $boost > 0,
                    'features' => ['benefits' => $benefits, ...$limits],
                ]);
            }
        });
    }
}
