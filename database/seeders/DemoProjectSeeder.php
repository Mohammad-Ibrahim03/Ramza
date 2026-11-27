<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Proposal;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class DemoProjectSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::where('email', 'martin@sanaa.test')->firstOrFail();
        $freelancer = User::where('email', 'mohammed@sanaa.test')->firstOrFail();
        $service = Service::where('name', 'Logo Design')->firstOrFail();

        DB::transaction(function () use ($client, $freelancer, $service) {
            $conversation = Conversation::firstOrCreate(['client_id' => $client->id, 'freelancer_id' => $freelancer->id, 'brief_id' => null]);
            Message::firstOrCreate(['conversation_id' => $conversation->id, 'sender_id' => $client->id,
                'body' => 'I need a minimalist logo for Reyes General Store. Can you create two concepts?']);
            Message::firstOrCreate(['conversation_id' => $conversation->id, 'sender_id' => $freelancer->id,
                'body' => 'Yes. I can deliver two concepts, two revisions and a final logo pack.']);
            $proposal = Proposal::firstOrNew(['id' => '9faedb28-9989-45ed-b5fb-7d3e0faf1042']);
            if (!$proposal->exists) {
                $proposal->forceFill(['id' => '9faedb28-9989-45ed-b5fb-7d3e0faf1042', 'conversation_id' => $conversation->id,
                    'service_id' => $service->id, 'requirements' => [['task' => 'PR-1042 · Create two logo concepts, two revisions, and a final logo pack.']],
                    'price_cents' => 40000, 'ai_min_price_cents' => 21500, 'deadline_at' => now()->addDays(14), 'status' => 'sent'])->save();
            }
        });
    }
}
