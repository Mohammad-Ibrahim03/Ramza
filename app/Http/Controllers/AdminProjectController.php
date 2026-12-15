<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Deliverable;
use App\Models\Project;
use App\Models\Ticket;
use Illuminate\Support\Facades\Storage;

class AdminProjectController extends Controller
{
    public function show(Project $project)
    {
        abort_if(auth()->user()->role === 'support' && !Ticket::where('project_id', $project->id)->exists(), 403);
        $project->load(['proposal.invoice', 'client', 'freelancer']);
        $payments = Payment::where('project_id', $project->id)->latest()->orderBy('id')->paginate(12, pageName: 'payments_page')->withQueryString();
        $ticket = Ticket::where('project_id', $project->id)->first();
        $deliverables = Deliverable::where('project_id', $project->id)->latest('version')->paginate(8, pageName: 'deliverables_page')->withQueryString();

        return view('marketplace.admin', [
            'section' => 'project-detail', 'days' => 30, 'project' => $project,
            'payments' => $payments, 'ticket' => $ticket, 'deliverables' => $deliverables,
        ]);
    }

    public function preview(Project $project, Deliverable $deliverable)
    {
        abort_if(auth()->user()->role === 'support' && !Ticket::where('project_id', $project->id)->exists(), 403);
        $disk = Storage::disk('local');
        abort_unless($deliverable->project_id === $project->id && $deliverable->preview_url
            && $disk->exists($deliverable->preview_url), 404);
        return $disk->response($deliverable->preview_url, headers: [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
