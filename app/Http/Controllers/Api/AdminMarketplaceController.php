<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Deliverable, FreelancerProfile, Invoice, Payment, Project, User};
use App\Services\AdminMarketplaceSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminMarketplaceController extends Controller
{
    public function dashboard(AdminMarketplaceSummary $summary)
    {
        return [
            ...$summary->totals(),
            'recent_projects' => $this->projectQuery()->limit(8)->get()->map($this->presentProject(...)),
        ];
    }

    public function freelancers()
    {
        return DB::table('freelancer_profiles')->join('users', 'users.id', '=', 'freelancer_profiles.user_id')
            ->orderBy('users.full_name')->orderBy('users.id')->paginate(15, [
                'freelancer_profiles.user_id', 'users.full_name', 'freelancer_profiles.headline',
                'freelancer_profiles.city', 'freelancer_profiles.is_verified',
            ]);
    }

    public function freelancer(FreelancerProfile $profile)
    {
        return [
            'data' => [...$profile->only(['user_id', 'headline', 'city', 'kind', 'skills', 'is_verified']),
                'full_name' => User::findOrFail($profile->user_id)->full_name],
            'services' => DB::table('freelancer_services')->join('services', 'services.id', '=', 'freelancer_services.service_id')
                ->where('freelancer_id', $profile->user_id)->whereNull('services.deleted_at')
                ->orderBy('services.name')->paginate(15, ['services.name', 'services.category', 'price_from_cents'], 'services_page'),
            'projects' => $this->projectQuery()->where('freelancer_id', $profile->user_id)
                ->paginate(12, pageName: 'projects_page')->through($this->presentProject(...)),
        ];
    }

    public function projects(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(array_keys(Project::STATUS_LABELS))]]);
        return $this->projectQuery()->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->paginate(15)->withQueryString()->through($this->presentProject(...));
    }

    public function project(Project $project)
    {
        $project->load(['proposal.invoice', 'proposal.service', 'client:id,full_name', 'freelancer:id,full_name']);
        $invoice = $project->proposal->invoice;
        return [
            'data' => $this->presentProject($project),
            'invoice' => $invoice?->only(['id', 'number', 'currency', 'subtotal_cents', 'client_total_cents']),
            'requirements' => $invoice?->terms_snapshot['requirements'] ?? $project->proposal->requirements,
            'payments' => Payment::where('project_id', $project->id)->latest('created_at')->orderByDesc('id')
                ->paginate(12, ['kind', 'status', 'amount_cents', 'currency', 'settled_at'], 'payments_page')->withQueryString(),
            'deliverables' => Deliverable::with('project.proposal')->where('project_id', $project->id)->latest('version')
                ->paginate(12, pageName: 'deliverables_page')->withQueryString()
                ->through($this->presentDeliverable(...)),
        ];
    }

    public function invoices()
    {
        return Invoice::with('proposal')->latest('issued_at')->orderByDesc('id')->paginate(15)
            ->through($this->presentInvoice(...));
    }

    public function invoice(Invoice $invoice)
    {
        return ['data' => $this->presentInvoice($invoice->load('proposal.project')),
            'project' => $invoice->proposal->project ? $this->presentProject($invoice->proposal->project
                ->load(['proposal.service', 'client', 'freelancer'])) : null];
    }

    public function deliverables()
    {
        return Deliverable::with('project.proposal')->latest('uploaded_at')->orderByDesc('id')->paginate(15)
            ->through($this->presentDeliverable(...));
    }

    public function deliverable(Deliverable $deliverable)
    {
        return ['data' => $this->presentDeliverable($deliverable->load('project.proposal'))];
    }

    private function presentInvoice(Invoice $invoice): array
    {
        return [...$invoice->only(['id', 'number', 'currency', 'subtotal_cents', 'client_total_cents', 'issued_at']),
            'project_title' => $invoice->proposal->displayTitle()];
    }

    private function presentDeliverable(Deliverable $item): array
    {
        return [...$item->only(['id', 'version', 'uploaded_at', 'released_at']),
            'project_title' => $item->project->proposal->displayTitle(),
            'preview' => $item->preview_url ? route('api.admin.projects.preview', [$item->project_id, $item]) : null];
    }

    private function projectQuery()
    {
        return Project::with(['proposal.service', 'client:id,full_name', 'freelancer:id,full_name'])->newestApproved();
    }

    private function presentProject(Project $project): array
    {
        return ['id' => $project->id, 'title' => $project->proposal->displayTitle(), 'status' => $project->status,
            'deadline_at' => $project->deadline_at, 'client' => $project->client?->full_name,
            'freelancer' => $project->freelancer?->full_name, 'service' => $project->proposal->service?->name];
    }
}
