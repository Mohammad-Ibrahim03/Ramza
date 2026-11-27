<?php

namespace Database\Seeders;

use App\Models\ClientProfile;
use App\Models\FreelancerProfile;
use App\Models\Plan;
use App\Models\Service;
use App\Models\User;
use App\Services\Ai\AiProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoMarketplaceProfilesSeeder extends Seeder
{
    public function run(): void
    {
        $plans = Plan::whereIn('code', ['freelancer-studio', 'company-team'])->get()->keyBy('code');
        foreach (DemoFixture::clients() as [$slug, $name, $company, $country, $industry]) {
            $user = $this->account($slug, $name, $country, 'client');
            ClientProfile::firstOrCreate(['user_id' => $user->id], ['company_name' => $company, 'country' => $country, 'industry' => $industry]);
            $this->subscription($user, $plans['company-team']);
        }

        foreach (DemoFixture::talent() as $index => [$slug, $name, $city, $service, $work, $image, $description]) {
            $user = $this->account($slug, $name, 'JO', 'freelancer');
            if (str_starts_with($slug, 'demo-talent-')) {
                $disk = Storage::disk('local');
                $avatar = 'account-avatars/'.$user->id;
                $portrait = DemoFixture::TALENT[$index % count(DemoFixture::TALENT)][0];
                if (!$disk->exists($avatar) && !$disk->put($avatar, file_get_contents(public_path("demo-media/portraits/{$portrait}.webp")))) {
                    throw new \RuntimeException('Could not store demo avatar.');
                }
            }
            $listing = Service::where('name', $service)->firstOrFail();
            $profile = FreelancerProfile::firstOrCreate(['user_id' => $user->id], [
                'kind' => $slug === 'karim' ? 'student' : 'graduate',
                'headline' => match ($listing->category) {
                    'design' => 'Brand identity and packaging designer',
                    'architecture' => 'Architecture and visualization specialist',
                    'video' => 'Filmmaker and motion editor',
                    default => 'Editorial writer and content strategist',
                },
                'city' => $city, 'skills' => [$service, 'Creative direction', 'Client collaboration'],
                'is_verified' => $slug !== 'karim', 'verified_at' => now()->subDays(84),
            ]);

            if (!$profile->cv_url) {
                $profile->update([
                    'cv_url' => DemoFixture::installPrivateFile('sample-cv.pdf', DemoFixture::cv($slug)),
                    'public_cv' => true,
                ]);
            }
            if (!$profile->bio || str_starts_with($profile->bio, 'Independent creative professional based in ')) {
                $profile->update([
                    'bio' => "Based in {$city}, I work with small teams on {$service}. Selected work includes {$work}. {$description} I offer clear milestones, documented revisions and a practical handoff.",
                    'search_embedding' => app(AiProvider::class)->embedding($profile->headline.' '.$service.' '.$description),
                ]);
            }
            DB::table('freelancer_services')->insertOrIgnore([
                'freelancer_id' => $user->id, 'service_id' => $listing->id,
                'price_from_cents' => $listing->min_price_cents + 5500,
            ]);
            if ($profile->is_verified) {
                $this->subscription($user, $plans['freelancer-studio']);
            }
        }
    }

    private function account(string $slug, string $name, string $country, string $role): User
    {
        $email = $slug.'@sanaa.test';
        $id = DemoFixture::id('account:'.$slug);
        $created = now()->subDays(89);
        $user = User::firstOrNew(['email' => $email]);
        if (!$user->exists) {
            $user->forceFill([
                'id' => $id, 'full_name' => $name, 'country' => $country, 'role' => $role,
                'password' => 'SanaaDemo2026!', 'created_at' => $created, 'email_verified_at' => $created,
            ])->save();
        } elseif ($user->created_at->gt($created)) {
            $user->forceFill(['created_at' => $created])->save();
        }

        return $user;
    }

    private function subscription(User $user, Plan $plan): void
    {
        foreach ([84, 54, 24] as $daysAgo) {
            $created = now()->subDays($daysAgo);
            $end = $created->copy()->addDays(30);
            $id = DemoFixture::id("subscription:{$user->id}:{$daysAgo}");
            if (DB::table('subscriptions')->where('id', $id)->exists()) {
                continue;
            }
            $active = $end->isFuture() && !DB::table('subscriptions')->where('user_id', $user->id)->where('status', 'active')->exists();
            DB::table('subscriptions')->insert([
                'id' => $id, 'user_id' => $user->id, 'plan_id' => $plan->id,
                'status' => $active ? 'active' : ($end->isPast() ? 'expired' : 'canceled'),
                'current_period_end' => $active || $end->isPast() ? $end : $created->copy()->addDay(),
                'provider_ref' => 'demo-history:'.$id, 'created_at' => $created,
            ]);
        }
    }
}
