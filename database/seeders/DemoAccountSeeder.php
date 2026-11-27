<?php

namespace Database\Seeders;

use App\Models\ClientProfile;
use App\Models\FreelancerProfile;
use App\Models\Plan;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Ai\AiProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Seeder;

class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        $this->account('admin', 'RAMZA Administrator', 'JO', 'admin');
        $martin = $this->account('martin', 'Martin Reyes', 'US', 'client');
        ClientProfile::firstOrCreate(['user_id' => $martin->id], ['company_name' => 'Reyes General Store', 'country' => 'US', 'industry' => 'Retail']);
        $pro = Plan::where('code', 'freelancer-studio')->firstOrFail();
        $this->subscribe($martin, Plan::where('code', 'company-team')->firstOrFail());

        foreach ([
            ['mohammed', 'Mohammed Al-Khatib', 'Logo and brand identity designer', 'Amman', 'Logo Design', ['Logo Design', 'Branding', 'Typography']],
            ['lina', 'Lina Haddad', 'Interior designer and architectural visualizer', 'Irbid', 'Interior Design', ['Interiors', 'Rendering']],
            ['yasmeen', 'Yasmeen Saleh', 'Video editor and motion designer', 'Amman', 'Video Editing', ['Film', 'Editing', 'Motion']],
            ['omar', 'Omar Darwish', 'Content writer and editorial strategist', 'Zarqa', 'Content Writing', ['Writing', 'Editorial']],
        ] as [$local, $name, $headline, $city, $serviceName, $skills]) {
            $user = $this->account($local, $name, 'JO', 'freelancer');
            FreelancerProfile::firstOrCreate(['user_id' => $user->id], [
                'kind' => $local === 'omar' ? 'student' : 'graduate', 'headline' => $headline,
                'bio' => 'Independent creative professional based in '.$city.', Jordan.',
                'city' => $city, 'skills' => $skills, 'is_verified' => $local !== 'omar',
                'verified_at' => $local !== 'omar' ? now() : null, 'search_embedding' => app(AiProvider::class)->embedding($headline.' '.implode(' ', $skills)),
            ]);
            $service = Service::where('name', $serviceName)->firstOrFail();
            DB::table('freelancer_services')->insertOrIgnore([
                'freelancer_id' => $user->id, 'service_id' => $service->id, 'price_from_cents' => max(18000, $service->min_price_cents),
            ]);
            PortfolioItem::firstOrCreate(['freelancer_id' => $user->id, 'title' => $serviceName.' portfolio'],
                ['service_id' => $service->id, 'description' => 'Selected examples from the demo profile.',
                    'media_kind' => 'link', 'media_url' => 'https://example.com/', 'is_public' => true]);
            if ($local === 'mohammed') {
                $this->subscribe($user, $pro);
            }
        }
    }

    private function account(string $local, string $name, string $country, string $role): User
    {
        $password = 'SanaaDemo2026!';
        $user = User::firstOrNew(['email' => $local.'@sanaa.test'], ['full_name' => $name, 'country' => $country]);
        if (!$user->exists) {
            $user->forceFill(['role' => $role, 'password' => $password])->save();
        } elseif (password_verify($password, $user->password_hash) && Hash::needsRehash($user->password_hash)) {
            $user->update(['password' => $password]);
        }

        return $user;
    }

    private function subscribe(User $user, Plan $plan): void
    {
        Subscription::firstOrCreate(['user_id' => $user->id, 'status' => 'active'],
            ['plan_id' => $plan->id, 'current_period_end' => now()->addMonthNoOverflow(), 'provider_ref' => 'mock:seed:'.$user->id]);
    }
}
