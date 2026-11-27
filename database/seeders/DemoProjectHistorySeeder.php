<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\User;
use App\Services\Ai\AiProvider;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoProjectHistorySeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('email', 'like', '%@sanaa.test')->get()->keyBy('email');
        $services = Service::all()->keyBy('name');
        $admin = $users['admin@sanaa.test']->id;
        $today = CarbonImmutable::now()->startOfDay();
        $clients = DemoFixture::clients();
        $freelancers = DemoFixture::talent();

        for ($index = 0; $index < DemoFixture::PROJECT_COUNT; $index++) {
            $job = match (true) {
                $index < 36 => 'completed',
                $index < 42 => ['awaiting_deposit', 'in_progress', 'awaiting_final_payment', 'released', 'disputed', 'cancelled'][$index - 36],
                $index < 92 => 'completed',
                default => 'disputed',
            };
            $start = $job === 'completed' ? $today->subDays(10 + (78 - $index * 2 % 79))->setHour(9 + $index % 5)
                : CarbonImmutable::now()->subDays($index === 40 ? 5 : 7)->subHours(2);
            [$clientIndex, $talentIndex] = match (true) {
                $index < 42 => [$index % count(DemoFixture::CLIENTS), ($index + intdiv($index, count(DemoFixture::TALENT))) % count(DemoFixture::TALENT)],
                $index < 92 => [$index - 42, 0],
                default => [0, $index - 92],
            };
            [$clientSlug, , $company] = $clients[$clientIndex];
            [$talentSlug, , , $serviceName, $work, $image, $description] = $freelancers[$talentIndex];
            $this->project($index, $job, $start, $users[$clientSlug.'@sanaa.test']->id,
                $users[$talentSlug.'@sanaa.test']->id, $services[$serviceName], $company, $work, $image, $description, $admin);
        }

    }

    private function project(int $index, string $status, CarbonImmutable $start, string $client, string $talent, Service $service,
        string $company, string $work, string $image, string $description, string $admin): void
    {
        $id = fn (string $key) => DemoFixture::id("project:{$index}:".$key);
        $project = $id('project');
        if (DB::table('projects')->where('id', $project)->exists()) {
            return;
        }

        $brief = $id('brief');
        $conversation = $id('conversation');
        $proposal = $id('proposal');
        $approved = $start->addHours(5);
        $deadline = $start->addDays(12 + $index % 5);
        $price = (int) $service->min_price_cents + 42000 + ($index % 12) * 9500;
        $total = $price + (int) round($price * .10);
        $deposit = intdiv($total + 1, 2);
        $payout = $price - (int) round($price * .05);
        $requirements = [['task' => "PR-H".(1100 + $index)." | {$company}: {$work}"], ['task' => $description], ['task' => 'Deliver two concepts, one revision and production-ready files.']];
        $agreement = config('marketplace.no_use_agreement');
        $paid = $status === 'awaiting_deposit' ? null : $approved->addHours(3);
        $delivered = in_array($status, ['awaiting_final_payment', 'released', 'disputed', 'completed'], true) ? $start->addDays(4) : null;
        $released = match ($status) {
            'released', 'disputed' => CarbonImmutable::now()->subHours($status === 'released' ? 6 : 19),
            'completed' => $delivered->addHours(7),
            default => null,
        };
        $objection = $released?->addDay();
        $completed = $status === 'completed' ? $objection->addHours(2) : null;
        $briefText = "{$company} is commissioning {$service->name}. {$description}";

        DB::table('briefs')->insert([
            'id' => $brief, 'client_id' => $client, 'description' => $briefText, 'deadline_days' => 12 + $index % 5,
            'ai_extracted' => json_encode(['service' => $service->name, 'service_id' => $service->id, 'style' => 'editorial']),
            'embedding' => json_encode(app(AiProvider::class)->embedding($briefText)),
            'matches' => json_encode([['freelancer_id' => $talent, 'score' => 81 + $index % 14, 'position' => 1]]),
            'created_at' => $start,
        ]);
        DB::table('conversations')->insert([
            'id' => $conversation, 'client_id' => $client, 'freelancer_id' => $talent, 'brief_id' => $brief,
            'created_at' => $start->addHours(1), 'last_message_at' => $approved,
        ]);
        $messages = [[$client, $briefText], [$talent, "Thanks for the brief. I can deliver {$work} in two milestones."], [$client, 'That works for us. Please send the itemized proposal.']];
        if ($index === 42) {
            foreach (['audience', 'color palette', 'source assets', 'file formats', 'mobile crop', 'typography', 'licensing', 'revision scope', 'handoff', 'delivery date'] as $topic) {
                $messages[] = [$client, "Could we confirm the {$topic} before the first draft?"];
                $messages[] = [$talent, "Yes. I will document the {$topic} in the working brief today."];
                $messages[] = [$client, "Please include the {$topic} in the version we share with our team."];
                $messages[] = [$talent, "The {$topic} is on the review checklist."];
                $messages[] = [$client, "Thanks, the {$topic} is confirmed."];
            }
            DB::table('conversations')->where('id', $conversation)->update(['last_message_at' => $start->addHours(2)->addMinutes(count($messages) - 1)]);
        }
        foreach ($messages as $offset => [$sender, $body]) {
            DB::table('messages')->insert(['conversation_id' => $conversation, 'sender_id' => $sender, 'body' => $body, 'created_at' => $start->addHours(2)->addMinutes($offset)]);
        }
        DB::table('proposals')->insert([
            'id' => $proposal, 'conversation_id' => $conversation, 'service_id' => $service->id,
            'requirements' => json_encode($requirements), 'price_cents' => $price,
            'ai_min_price_cents' => $service->min_price_cents, 'deadline_at' => $deadline, 'status' => 'approved',
            'approved_at' => $approved, 'no_use_agreement_at' => $approved, 'created_at' => $start->addHours(4),
        ]);
        DB::table('invoices')->insert([
            'id' => $id('invoice'), 'proposal_id' => $proposal, 'number' => 'INV-H'.(1100 + $index), 'subtotal_cents' => $price,
            'client_total_cents' => $total, 'terms_snapshot' => json_encode([
                'requirements' => $requirements, 'agreement' => $agreement, 'agreed_at' => $approved->toISOString(),
                'deadline_at' => $deadline->toISOString(), 'client_confirmation' => 'I agree',
            ]), 'issued_at' => $approved,
        ]);
        DB::table('projects')->insert([
            'id' => $project, 'proposal_id' => $proposal, 'client_id' => $client, 'freelancer_id' => $talent, 'status' => $status,
            'deadline_at' => $deadline, 'deposit_paid_at' => $paid, 'delivered_at' => $delivered, 'final_paid_at' => $released,
            'released_at' => $released, 'objection_ends_at' => $objection, 'completed_at' => $completed,
        ]);

        if ($delivered) {
            $original = DemoFixture::installPrivateFile('sample-delivery.pdf', 'demo-history/deliverables/'.$project.'.pdf');
            $preview = DemoFixture::installPrivateFile($image.'-preview.webp', 'demo-history/previews/'.$project.'.webp');
            DB::table('deliverables')->insert([
                'id' => $id('delivery'), 'project_id' => $project, 'file_url' => $original,
                'preview_url' => $preview, 'sha256' => hash('sha256', Storage::disk('local')->get($original)),
                'uploaded_at' => $delivered, 'released_at' => $released,
            ]);
        }

        if ($paid) {
            $this->payment($id('deposit'), $project, 'deposit', $deposit, $paid);
        }
        if ($released) {
            $this->payment($id('final'), $project, 'final', $total - $deposit, $released);
        }
        if ($status === 'cancelled') {
            $this->payment($id('refund'), $project, 'refund', $deposit, $paid->addDay());
        }

        if ($status === 'disputed' || ($completed && $index % 9 === 3)) {
            $opened = $released->addHours(2);
            $refund = $completed ? intdiv($total, 10) : null;
            $ticket = $id('ticket');
            DB::table('tickets')->insert([
                'id' => $ticket, 'project_id' => $project, 'opened_by' => $client,
                'reason' => 'The final export needs a correction to one of the agreed formats.',
                'status' => $completed ? 'resolved' : 'in_review', 'opened_at' => $opened, 'resolve_by' => $objection->addHours(48),
                'freelancer_share_cents' => $completed ? $payout - $refund : null,
                'client_refund_cents' => $refund, 'platform_cut_cents' => $completed ? $total - $payout : null,
                'resolved_by' => $completed ? $admin : null, 'resolved_at' => $completed,
            ]);
            DB::table('messages')->insert([
                'ticket_id' => $ticket, 'sender_id' => $client,
                'body' => 'Please compare the agreed production format with the delivered export.', 'created_at' => $opened,
            ]);
            if ($refund !== null) {
                $this->payment($id('refund'), $project, 'refund', $refund, $completed);
            }
            $payout -= $refund ?? 0;
        }

        if ($completed) {
            $commission = $total - $payout - ($refund ?? 0);
            $this->payment($id('payout'), $project, 'payout', $payout, $completed);
            $this->payment($id('commission'), $project, 'commission', $commission, $completed);
            DB::table('points_ledger')->insert([
                'freelancer_id' => $talent, 'project_id' => $project, 'delta' => ($refund ?? 0) ? -25 : 100,
                'reason' => ($refund ?? 0) ? 'dispute_refund' : 'on_time_completion', 'created_at' => $completed,
            ]);
        }

        $recorded = $completed ?? $released ?? $delivered ?? $paid ?? $approved;
        DB::table('audit_logs')->insert([
            'actor_id' => $client, 'action' => 'project.'.$status, 'entity' => 'project', 'entity_id' => $project,
            'details' => json_encode(['demo' => true, 'state' => $status]), 'created_at' => $recorded,
        ]);
        foreach ([$client, $talent] as $recipient) {
            DB::table('notifications')->insert([
                'user_id' => $recipient, 'type' => 'project.'.$status,
                'payload' => json_encode(['project_id' => $project, 'title' => $work]), 'created_at' => $recorded,
            ]);
        }
    }

    private function payment(string $id, string $project, string $kind, int $amount, CarbonImmutable $time): void
    {
        DB::table('payments')->insert([
            'id' => $id, 'project_id' => $project, 'kind' => $kind, 'amount_cents' => $amount,
            'status' => 'settled', 'provider' => 'mock', 'provider_ref' => 'demo-history:'.$id,
            'created_at' => $time, 'settled_at' => $time,
        ]);
    }
}
