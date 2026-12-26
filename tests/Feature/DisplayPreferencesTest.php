<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DisplayPreferences;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisplayPreferencesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_the_owner_can_change_their_own_display_settings(): void
    {
        Storage::fake('local');
        $client = User::factory()->create(['role' => 'client']);
        $creator = User::factory()->freelancer()->create();
        $url = route('account.display');
        $custom = ['preset' => 'custom', 'first' => '#112233', 'second' => '#334455', 'start' => 'portfolio'];
        $this->actingAs($client)->patchJson($url, $custom)->assertUnprocessable();
        $this->patch($url, ['preset' => '3', 'user_id' => $creator->id])->assertRedirect();
        Storage::disk('local')->assertMissing(DisplayPreferences::path($creator));
        $this->assertSame(['preset' => '3'], Storage::disk('local')->json(DisplayPreferences::path($client)));
        $this->actingAs($creator)->patchJson($url, ['first' => 'invalid'] + $custom)->assertUnprocessable();
        $this->patch($url, $custom)->assertRedirect();
        $this->assertEquals($custom, Storage::disk('local')->json(DisplayPreferences::path($creator)));
    }
}
