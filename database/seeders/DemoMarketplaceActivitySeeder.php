<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\AnalyticsEventFactory;
use Database\Factories\ApplicationFactory;
use Database\Factories\JobOpeningFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoMarketplaceActivitySeeder extends Seeder
{
    public function run(): void
    {
        $accounts = User::where('email', 'like', '%@sanaa.test')->get()->keyBy('email');
        $clients = collect(DemoFixture::clients())->map(fn ($entry) => $accounts[$entry[0].'@sanaa.test']->id);
        $freelancers = collect(DemoFixture::talent())->map(fn ($entry) => $accounts[$entry[0].'@sanaa.test']->id);
        $this->applications($accounts);
        $this->jobs($clients, $freelancers);
        $this->analytics($clients->concat($freelancers)->all());
    }

    private function applications($accounts): void
    {
        $admin = $accounts['admin@sanaa.test']->id;
        $documents = DemoFixture::installPrivateFile('sample-degree.pdf', 'demo-history/documents/sample-degree.pdf');
        $cv = DemoFixture::installPrivateFile('sample-cv.pdf', DemoFixture::cv('applicant'));
        $now = CarbonImmutable::now();

        $applicants = [
            ['lina', 'Lina Haddad', 'graduate', 'approved', 88], ['mohammed', 'Mohammed Al-Khatib', 'graduate', 'approved', 85],
            ['yasmeen', 'Yasmeen Saleh', 'graduate', 'approved', 83], ['omar', 'Omar Darwish', 'student', 'approved', 80],
            ['raneem', 'Raneem Nassar', 'graduate', 'approved', 78], ['laith', 'Laith Haddad', 'graduate', 'approved', 76],
            ['samira', 'Samira Odeh', 'student', 'rejected', 67], ['bilal', 'Bilal Suleiman', 'graduate', 'rejected', 43],
            ['dana', 'Dana Abu Rumman', 'graduate', 'approved', 70], ['yousef', 'Yousef Khoury', 'graduate', 'approved', 65],
            ['salma', 'Salma Qasem', 'graduate', 'approved', 59], ['karim', 'Karim Zaid', 'student', 'approved', 55],
            ['noor', 'Noor Masri', 'graduate', 'pending', 1], ['majd', 'Majd Nasser', 'student', 'pending', 0],
            ['malak', 'Malak Abbasi', 'graduate', 'pending', 0], ['tariq', 'Tariq Saad', 'student', 'pending', 2],
        ];
        foreach (range(1, 50) as $index) {
            $name = ['Taylor', 'Dana', 'Ari', 'Mariam', 'Jad'][$index % 5].' '.['Azar', 'Darwish', 'Nouri', 'Khalil', 'Mansour', 'Sayegh', 'Samara', 'Habib', 'Salem', 'Younes'][intdiv($index - 1, 5)];
            $applicants[] = ['demo-applicant-'.$index, $name, $index % 3 === 0 ? 'student' : 'graduate', 'pending', $index % 12];
        }

        foreach ($applicants as [$slug, $name, $kind, $status, $age]) {
            $id = DemoFixture::id('application:'.$slug);
            if (DB::table('applications')->where('id', $id)->exists()) {
                continue;
            }
            $submitted = $now->subDays($age)->subHours(3);
            $decided = $status === 'pending' ? null : $submitted->addHours($age % 4 === 0 ? 51 : 22);
            $factory = ApplicationFactory::new();
            $factory = $kind === 'graduate' ? $factory->graduate($documents) : $factory->state(['cv_url' => $cv, 'portfolio_url' => '/demo-media/editorial.webp']);
            $record = $factory->raw([
                'id' => $id, 'applicant_name' => $name, 'applicant_email' => $slug.'@sanaa.test',
                'user_id' => $status === 'approved' ? $accounts[$slug.'@sanaa.test']->id : null,
                'status' => $status, 'submitted_at' => $submitted, 'due_at' => $submitted->addHours(48),
                'decided_at' => $decided, 'decided_by' => $decided ? $admin : null,
                'reject_reason' => $status === 'rejected' ? 'Please provide a complete portfolio and an updated supporting document.' : null,
                'barred_until' => $status === 'rejected' ? $decided->addDays(60) : null,
                'ai_result' => $kind === 'graduate' ? json_encode([
                    'status' => $status === 'approved' ? 'signals_found' : 'manual_review',
                    'findings' => ['Synthetic fixture: document available for manual review.'],
                ]) : null,
            ]);
            $record['documents'] = json_encode($record['documents']);
            DB::table('applications')->insert($record);
        }
    }

    private function jobs($clients, $freelancers): void
    {
        $openings = [
            ['Packaging designer for a specialty coffee launch', 'Create a 250g bag system and retail stickers for three seasonal blends.'],
            ['Interior visualizer for a compact cafe', 'Deliver three atmospheric interior renders and an annotated material board.'],
            ['Editor for a 30-second travel campaign', 'Cut a vertical reel and a 16:9 teaser from supplied footage.'],
            ['Bilingual editorial contributor', 'Write three place-based stories for a small independent travel publication.'],
            ['Visual identity designer for an olive oil brand', 'Develop a wordmark, flexible label system and practical production files.'],
            ['Architectural renderer for a courtyard house', 'Produce exterior daylight and evening renders from supplied plans.'],
            ['Motion designer for a product reveal', 'Assemble a 15-second reveal and three short social cutdowns.'],
            ['Content strategist for an independent retailer', 'Outline a three-month editorial calendar and write the launch stories.'],
        ];
        $talent = DemoFixture::talent();
        $companies = DemoFixture::clients();
        $templates = $openings;
        for ($index = count($openings); $index < 50; $index++) {
            [$title, $description] = $templates[$index % count($templates)];
            $openings[] = [$title.' - '.$companies[$index][2], $description.' Share one relevant sample and a proposed delivery schedule.'];
        }

        foreach ($openings as $index => [$title, $description]) {
            $id = DemoFixture::id('job:'.$index);
            if (DB::table('job_openings')->where('id', $id)->exists()) {
                continue;
            }
            $date = CarbonImmutable::now()->subDays($index < 8 ? 78 - 10 * $index : 3 + (($index * 7) % 78));
            DB::table('job_openings')->insert(JobOpeningFactory::new()->raw([
                'id' => $id, 'client_id' => $clients[$index], 'title' => $title, 'description' => $description, 'created_at' => $date,
            ]));
            for ($slot = 0; $slot < 3; $slot++) {
                $talentIndex = ($index + $slot * 2) % count($talent);
                $slug = $talent[$talentIndex][0];
                $cv = DemoFixture::installPrivateFile('sample-cv.pdf', 'demo-history/job-cvs/'.$id.'-'.$slug.'.pdf');
                DB::table('job_applications')->insert([
                    'id' => DemoFixture::id("job:{$index}:{$slot}"), 'job_opening_id' => $id, 'freelancer_id' => $freelancers[$talentIndex],
                    'cover_letter' => 'I can share a relevant sample and a clear delivery plan. My portfolio includes '.$talent[$talentIndex][4].'.',
                    'cv_path' => $cv, 'created_at' => $date->addDays($slot + 1),
                ]);
            }
        }
    }

    private function analytics(array $accounts): void
    {
        $today = CarbonImmutable::now()->startOfDay();
        $paths = ['/talent', '/', '/jobs', '/home', '/my-work'];
        for ($day = 89; $day >= 0; $day--) {
            $date = $today->subDays($day);
            $sessionCount = 5 + (89 - $day) % 6 + intdiv(89 - $day, 14);
            $rows = [];
            $firstSession = DemoFixture::id('analytics:'.$date->toDateString().':0');
            if (DB::table('analytics_events')->where('session_id', $firstSession)->exists()) {
                continue;
            }
            for ($index = 0; $index < $sessionCount; $index++) {
                $time = $day === 0 ? CarbonImmutable::now()->subMinutes(20 + $index)
                    : $date->setHour(9 + ($index * 3 + $day) % 13)->addMinutes($index * 3);
                $visitor = $index % 5 === 0 ? null : $accounts[($day * 11 + $index * 5) % count($accounts)];
                $session = DemoFixture::id('analytics:'.$date->toDateString().':'.$index);
                $duration = 12000 + (($day * 3179 + $index * 8771) % 152000);
                $factory = AnalyticsEventFactory::new()->state([
                    'user_id' => $visitor, 'session_id' => $session, 'path' => $paths[$index % count($paths)],
                    'props' => json_encode(['demo' => true, 'source' => ['organic', 'referral', 'direct'][$index % 3]]), 'created_at' => $time,
                ]);
                $rows[] = $factory->raw();
                $rows[] = $factory->pageLeave($duration)->raw(['created_at' => $time->addMilliseconds($duration)]);
                if ($index % 3 === 0) {
                    $rows[] = $factory->raw(['event' => $day % 6 === 0 ? 'payment_started' : 'search', 'created_at' => $time->addSeconds(5)]);
                }
            }
            DB::table('analytics_events')->insert($rows);
        }
    }
}
