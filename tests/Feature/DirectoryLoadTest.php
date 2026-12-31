<?php

namespace Tests\Feature;

use App\Models\FreelancerProfile;
use App\Models\MarketplaceNotification;
use App\Models\User;
use App\Services\TalentDirectory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DirectoryLoadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_direct_search_keeps_totals_order_and_page_boundaries(): void
    {
        $directory = app(TalentDirectory::class);
        $prefix = 'TestDirectory'.bin2hex(random_bytes(4));
        $search = fn (int $page) => $directory->search(['name' => $prefix], $page, '/talent', null)['talent'];
        $this->assertSame(0, $search(1)->total());
        $ids = [];
        for ($i = 0; $i <= TalentDirectory::RESULTS_PER_PAGE; $i++) {
            $user = User::factory()->freelancer()->create(['full_name' => $prefix.' '.$i]);
            FreelancerProfile::factory()->create(['user_id' => $user->id]);
            $ids[] = $user->id;
            if ($i === TalentDirectory::RESULTS_PER_PAGE - 1) {
                $this->assertFalse($search(1)->hasMorePages());
            }
        }
        $first = $search(1);
        $last = $search(2);
        $this->assertSame(count($ids), $first->total());
        $this->assertSame(2, $first->lastPage());
        $this->assertCount(1, $last);
        $this->assertEqualsCanonicalizing($ids, [...$first->pluck('user_id'), ...$last->pluck('user_id')]);
        $this->assertSame($first->pluck('user_id')->all(), $search(1)->pluck('user_id')->all());
    }

    public function test_small_directory_and_empty_inbox_avoid_redundant_counts(): void
    {
        $user = User::factory()->create();
        DB::enableQueryLog();
        $this->actingAs($user)->get('/talent?name=NoMatchingPerson103')->assertOk();
        $counts = collect(DB::getQueryLog())->pluck('query')->filter(fn ($sql) =>
            preg_match('/select count\(.*?from .(v_find_talent|notifications)./i', $sql));
        DB::disableQueryLog();
        $this->assertEmpty($counts->all());
    }

    public function test_menu_counts_notifications_beyond_the_preview_for_the_current_user_only(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account')->assertOk()->assertSee('Notifications, 0 unread');
        foreach (range(1, 7) as $i) {
            MarketplaceNotification::create(['user_id' => $user->id, 'type' => 'project.completed',
                'payload' => ['title' => 'Inbox entry '.$i], 'read_at' => $i === 4 ? now() : null]);
            if ($i === 2) {
                $this->get('/account')->assertOk()->assertSee('Notifications, 2 unread');
            }
        }
        $this->get('/account')->assertOk()->assertSee('Notifications, 6 unread');
        $this->actingAs(User::factory()->create())->get('/account')->assertOk()->assertSee('Notifications, 0 unread');
    }
}
