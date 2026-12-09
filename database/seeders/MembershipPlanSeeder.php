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
            foreach ([
                ['freelancer-free', 'Free', 'freelancer', 0, 0, []],
                ['freelancer-studio', 'Studio', 'freelancer', 1500, 2, []],
                ['freelancer-pro', 'Pro', 'freelancer', 2900, 3, []],
                ['company-team', 'Hire', 'company', 2900, 0, ['job_limit' => 1]],
                ['company-agency', 'Agency', 'company', 5900, 0, ['job_limit' => 5, 'compare_applicants' => true]],
            ] as [$code, $name, $audience, $price, $boost, $limits]) {
                Plan::updateOrCreate(['code' => $code], [
                    'name' => $name,
                    'audience' => $audience,
                    'price_cents' => $price,
                    'currency' => 'USD',
                    'boost_weight' => $boost,
                    'gives_badge' => $boost > 0,
                    'features' => ['benefits' => self::benefits()[$code], ...$limits],
                ]);
            }
        });
    }

    public static function benefits(): array
    {
        return [
            'freelancer-free' => [
                'Publish your profile, portfolio and services',
                'Apply to jobs and message clients',
                'Send proposals and manage project deliveries',
                'See basic profile views',
            ],
            'freelancer-studio' => [
                'Everything in Free',
                'Turn client messages into proposal requirements with Brief Assistant',
                'Track profile impressions, reach and visit trends',
                'Get a boost in talent discovery',
            ],
            'freelancer-pro' => [
                'Everything in Studio, including Brief Assistant and visibility insights',
                'Get a stronger talent discovery boost than Studio',
            ],
            'company-team' => [
                'Keep one job listing active at a time',
                'Manage applications and review applicant profiles and CVs',
            ],
            'company-agency' => [
                'Keep up to five job listings active at a time',
                'Manage applications and review applicant profiles and CVs',
                'Compare applicants side by side',
            ],
        ];
    }
}
