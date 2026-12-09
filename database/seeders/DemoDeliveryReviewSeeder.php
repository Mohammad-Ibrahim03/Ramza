<?php

namespace Database\Seeders;

use App\Http\Controllers\JobBoardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProposalController;
use App\Models\Conversation;
use App\Models\JobOpening;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Service;
use App\Models\User;
use App\Services\ProjectWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class DemoDeliveryReviewSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::where('email', 'martin@sanaa.test')->firstOrFail();
        $freelancer = User::where('email', 'mohammed@sanaa.test')->firstOrFail();
        $conversation = Conversation::firstOrCreate(['client_id' => $client->id, 'freelancer_id' => $freelancer->id, 'brief_id' => null]);
        $proposal = Proposal::firstOrNew(['id' => 'f30080a3-1b4a-4591-ba78-464d243b24a4']);
        if (!$proposal->exists) {
            $proposal->forceFill([
                'conversation_id' => $conversation->id, 'service_id' => Service::where('name', 'Logo Design')->firstOrFail()->id,
                'requirements' => [
                    ['title' => 'Qahwa House delivery review', 'task' => 'Primary logo in SVG'],
                    ['task' => 'Transparent logo in PNG'],
                    ['task' => 'Brand color palette in PDF'],
                ],
                'price_cents' => 40000, 'ai_min_price_cents' => 21500, 'deadline_at' => now()->addDays(14), 'status' => 'sent',
            ])->save();
        }
        $project = Project::where('proposal_id', $proposal->id)->first();
        if (!$project) {
            $approval = Request::create('/', 'POST', ['agreement' => '1', 'agreement_text' => 'I agree']);
            $approval->setUserResolver(fn () => $client);
            app()->call([app(ProposalController::class), 'approve'], ['request' => $approval, 'proposal' => $proposal]);
            $project = Project::where('proposal_id', $proposal->id)->firstOrFail();
        }
        if ($project->status === 'awaiting_deposit') {
            app(ProjectWorkflow::class)->pay($project->id, $client->id, 'deposit');
            $project->refresh();
        }
        if ($project->status === 'in_progress') {
            $upload = Request::create('/', 'POST', [], [], [
                'deliverable' => $this->fixture('qahwa-house-delivery.zip'),
                'preview' => $this->fixture('qahwa-house-preview.jpg'),
            ]);
            $upload->setUserResolver(fn () => $freelancer);
            app()->call([app(ProjectController::class), 'deliver'], ['request' => $upload, 'project' => $project]);
        }

        $job = JobOpening::firstOrCreate(['client_id' => $client->id, 'title' => 'Brand Identity Designer — RAMZA demo'], [
            'description' => 'Create a visual identity for an independent coffee roaster. Required skills: logo design, brand identity, typography, packaging design, and Adobe After Effects.',
        ]);
        $application = Request::create('/', 'POST', ['cover_letter' => 'My Qahwa House project demonstrates logo design, typography, and packaging for an independent coffee roaster.'], [], [
            'cv' => $this->fixture('mohammed-al-khatib-ats.pdf'),
        ]);
        $application->setUserResolver(fn () => $freelancer);
        app()->call([app(JobBoardController::class), 'apply'], ['request' => $application, 'job' => $job]);

        $this->command->info(route('projects.show', $project));
        $this->command->info(route('jobs.show', $job).'#job-applicants');
    }

    private function fixture(string $name): UploadedFile
    {
        return new UploadedFile(__DIR__.'/fixtures/'.$name, $name, test: true);
    }
}
