<?php

namespace Tests\Feature;

use App\Services\DirectoryLabels;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DirectoryLabelsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_labels_are_memoized_and_reloaded_after_expiry(): void
    {
        config(['cache.directory_labels' => 'array']);
        $expected = DB::table('services')->where('is_active', true)
            ->orderBy('category')->distinct()->pluck('category')->all();
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            foreach (range(1, 3) as $read) {
                $this->assertSame($expected, DirectoryLabels::categories()->all());
            }
            $this->assertCount(1, DB::getQueryLog());
            $this->travel(125)->seconds();
            $this->app->forgetScopedInstances();
            $this->assertSame($expected, DirectoryLabels::categories()->all());
            $this->assertCount(2, DB::getQueryLog());
        } finally {
            $this->travelBack();
            DB::disableQueryLog();
        }
    }
}
