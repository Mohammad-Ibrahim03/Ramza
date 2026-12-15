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
                ['freelancer-studio', 'Studio', 'freelancer', 1500, 2, ['brief_daily' => 10]],
                ['freelancer-pro', 'Pro', 'freelancer', 2900, 3, ['brief_daily' => 30, 'pulse_ai' => true]],
                ['company-team', 'Hire', 'company', 2900, 0, ['delivery_ai' => true, 'job_limit' => 1]],
                ['company-agency', 'Agency', 'company', 5900, 0, ['delivery_ai' => true, 'job_limit' => 5, 'compare_applicants' => true]],
            ] as [$code, $name, $audience, $price, $boost, $limits]) {
                if (Plan::where('code', $code)->where('features->managed', true)->exists()) {
                    continue;
                }
                Plan::updateOrCreate(['code' => $code], [
                    'name' => $name,
                    'audience' => $audience,
                    'price_cents' => $price,
                    'currency' => 'USD',
                    'boost_weight' => $boost,
                    'gives_badge' => $boost > 0,
                    'features' => ['headline' => match ($code) {
                        'freelancer-free' => 'Get your work in front of clients.',
                        'freelancer-studio' => 'Go from first message to proposal faster.',
                        'freelancer-pro' => 'Keep more projects on track.',
                        'company-team' => 'Hire for one role at a time.',
                        'company-agency' => 'Shortlist candidates across five roles.',
                    }, 'benefits' => self::benefits()[$code], ...$limits],
                ]);
            }
        });
    }

    public static function benefits(): array
    {
        return [
            'freelancer-free' => [
                'Showcase your work and services',
                'Apply, message and send proposals',
                'Deliver projects and track profile views',
            ],
            'freelancer-studio' => [
                'Everything in Free',
                'Build an ATS-friendly CV in CV Lab (Word or PDF)',
                'Turn chats into proposals with 10 AI briefs a day',
                'Boost discovery and track profile reach',
            ],
            'freelancer-pro' => [
                'Everything in Studio, including CV Lab',
                '30 AI briefs a day instead of 10',
                'Ask Project Pulse AI about deadlines and payments',
                'Get a stronger discovery boost',
            ],
            'company-team' => [
                'Run one active job listing',
                'Review applications and download CVs',
                'Match delivered files to requirements with AI',
            ],
            'company-agency' => [
                'Everything in Hire, including AI delivery review',
                'Run five active jobs instead of one',
                'Compare applicants against job criteria with AI',
            ],
        ];
    }
}
