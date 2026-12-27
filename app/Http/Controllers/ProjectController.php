<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Payment;
use App\Models\FreelancerProfile;
use App\Services\DeliveryPreview;
use App\Services\ProjectWorkflow;
use App\Services\UploadScanner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function show(Request $request, Project $project)
    {
        $this->participant($request, $project);
        $invoice = Invoice::where('proposal_id', $project->proposal_id)->first();
        abort_if(!$invoice && $project->status !== 'completed', 404);
        $proposal = Proposal::findOrFail($project->proposal_id);
        $files = Deliverable::where('project_id', $project->id)->get();
        $ticket = Ticket::where('project_id', $project->id)->first();
        $canDownload = $this->canDownload($request, $project);
        $participants = User::whereIn('id', [$project->client_id, $project->freelancer_id])->get()->keyBy('id');
        $payments = Payment::where('project_id', $project->id)->whereIn('kind', ['deposit', 'final', 'refund', 'tip'])
            ->latest('created_at')->paginate(10)->withQueryString();
        $tip = Payment::where('project_id', $project->id)->where('kind', 'tip')->where('status', 'settled')->first();
        $actor = $request->user()->id;
        $revieweeId = $actor === $project->client_id ? $project->freelancer_id : $project->client_id;
        $reviews = Review::where('project_id', $project->id)->get();
        $myReview = $reviews->where('reviewer_id', $actor)->firstWhere('reviewee_id', $revieweeId);
        $receivedReview = $reviews->where('reviewer_id', $revieweeId)->firstWhere('reviewee_id', $actor);

        return view('marketplace.project', compact('project', 'invoice', 'proposal', 'files', 'ticket', 'canDownload', 'participants',
            'payments', 'myReview', 'revieweeId', 'receivedReview', 'tip'));
    }

    public function pay(Request $request, Project $project, ProjectWorkflow $workflow, \App\Services\Payments\StripeCheckoutService $checkout)
    {
        $data = $request->validate(['kind' => 'required|in:deposit,final']);
        if (!app()->environment('testing') || config('services.stripe.secret')) {
            $session = $checkout->project($project->id, $request->user(), $data['kind']);

            return redirect()->to($checkout->destination($session));
        }
        $workflow->pay($project->id, $request->user()->id, $data['kind']);

        return back()->with('status', 'Payment recorded.');
    }

    public function deliver(Request $request, Project $project, ProjectWorkflow $workflow, DeliveryPreview $previews, UploadScanner $scanner)
    {
        abort_unless($project->freelancer_id === $request->user()->id, 403);
        $data = $request->validate(['deliverable' => 'required|file|mimes:pdf,png,jpg,jpeg,zip|max:20480',
            'preview' => 'nullable|image|mimes:jpg,jpeg,png|max:2048|dimensions:max_width=640,max_height=480']);
        if (!$request->attributes->get('deferDeliveryScan')) $scanner->check($data['deliverable']);
        $checksum = hash_file('sha256', $data['deliverable']->getRealPath());
        if (isset($data['preview'])) {
            if (!$request->attributes->get('deferDeliveryScan')) $scanner->check($data['preview']);
            if (hash_file('sha256', $data['preview']->getRealPath()) === $checksum) {
                throw ValidationException::withMessages(['preview' => 'Upload a separate, low-resolution preview.']);
            }
        }
        $upload = $data['deliverable'];
        $ext = strtolower($upload->getClientOriginalExtension());
        $expected = ['pdf'=>'application/pdf','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','zip'=>'application/zip'];
        if (!isset($expected[$ext]) || $upload->getMimeType() !== $expected[$ext]) {
            throw ValidationException::withMessages(['deliverable'=>'File extension must match the original format.']);
        }
        if ($ext === 'zip') {
            $archive = new \ZipArchive;
            if ($archive->open($upload->getRealPath(), \ZipArchive::RDONLY)!==true || !$archive->numFiles) {
                throw ValidationException::withMessages(['deliverable'=>'Provide a readable ZIP with your original files.']);
            }
            $archive->close();
        }
        if ($request->attributes->get('deferDeliveryScan')) {
            abort_unless($project->status === 'in_progress', 409);
            \App\Jobs\ScanDelivery::stage($project, $data);
            return $request->expectsJson()
                ? response()->json(['queued' => true], 202)
                : back()->with('status', 'Delivery queued. We will notify you after checking your files.');
        }
        \App\Jobs\ScanDelivery::publish($project->id, $request->user()->id, $data, $workflow, $previews);

        if ($request->expectsJson()) {
            $request->session()->flash('status', 'Delivery uploaded.');

            return response()->json(['delivered' => true]);
        }

        return back()->with('status', 'Delivery uploaded.');
    }

    public function deliveryStatus(Request $request, Project $project)
    {
        abort_unless($project->freelancer_id === $request->user()->id, 404);
        $state = \Illuminate\Support\Facades\Cache::get('delivery:state:'.$project->id);
        if ($project->status === 'awaiting_final_payment') {
            $state = ['stage' => 'done'];
        }
        return response()->json($state ?: ['stage' => 'idle'])->header('Cache-Control', 'private, no-store');
    }

    public function download(Request $request, Project $project, Deliverable $deliverable)
    {
        abort_unless($deliverable->project_id === $project->id && $deliverable->released_at &&
            $this->canDownload($request, $project), 403);

        return app(\App\Services\DeliveryArchive::class)->download($deliverable);
    }

    public function reviewDelivery(Request $request, Project $project, \App\Services\DeliveryReview $review, \App\Services\Ai\GeminiMarketplace $gemini)
    {
        abort_unless($project->client_id === $request->user()->id, 403);
        $plan = \App\Models\Subscription::paidPlan($request->user()->id, 'company');
        $canAnalyze = $plan?->enables('delivery_ai') ?? false;
        abort_if($request->isMethod('POST') && !$canAnalyze, 403);
        $delivery = Deliverable::where('project_id', $project->id)->latest('version')->firstOrFail();
        $proposal = Proposal::findOrFail($project->proposal_id);
        $invoice = Invoice::where('proposal_id', $proposal->id)->firstOrFail();
        $scope = $invoice->terms_snapshot['requirements'] ?? $proposal->requirements;

        return response()->view('marketplace.delivery-review', [
            'project' => $project, 'proposal' => $proposal, 'delivery' => $delivery,
            'canAnalyze' => $canAnalyze, 'analysisRequested' => $request->isMethod('POST'),
            ...$review->review($delivery, $scope, $request->isMethod('POST') ? $gemini : null),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, Project $project, Deliverable $deliverable)
    {
        $this->participant($request, $project);
        abort_unless($deliverable->project_id === $project->id && $deliverable->preview_url, 404);

        return Storage::disk('local')->response($deliverable->preview_url, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function cancel(Request $request, Project $project, ProjectWorkflow $workflow)
    {
        $workflow->cancel($project->id, $request->user()->id);

        return back()->with('status', 'Project cancelled.');
    }

    public function complete(Request $request, Project $project, ProjectWorkflow $workflow)
    {
        $firstCompletion = $workflow->acknowledgeCompletion($project->id, $request->user()->id);

        return back()->with('status', 'Project marked complete. Your original support deadline still applies.')
            ->with('offer_project_tip', $firstCompletion ? $project->id : null);
    }

    public function tip(Request $request, Project $project, \App\Services\Payments\StripeCheckoutService $checkout)
    {
        abort_unless($request->user()->id === $project->client_id, 403);
        $amount = $request->validate([
            'tip_amount' => ['required', 'numeric', 'between:0.50,999999.99', 'regex:/^\d{1,6}(?:\.\d{1,2})?$/'],
        ])['tip_amount'];
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');
        $session = $checkout->tip($project, $request->user(), (int) $whole * 100 + (int) str_pad($fraction, 2, '0'));

        return redirect()->to($checkout->destination($session));
    }

    public function review(Request $request, Project $project)
    {
        $this->participant($request, $project);
        $actor = $request->user()->id;
        $rules = ['comment' => 'nullable|string|max:2000'];
        if ($actor === $project->client_id) {
            $rules += array_fill_keys(array_keys(Review::CRITERIA), 'required|integer|between:1,5');
            $rules['feedback_handling_rating'] = 'present|nullable|integer|between:1,5';
        } else {
            $rules['rating'] = 'required|integer|between:1,5';
        }
        $data = $request->validate($rules);
        if ($actor === $project->client_id) {
            $data['rating'] = Review::overall($data);
        }
        $reviewee = $actor === $project->client_id ? $project->freelancer_id : $project->client_id;
        DB::transaction(function () use ($project, $actor, $reviewee, $data) {
            $locked = Project::lockForUpdate()->findOrFail($project->id);
            abort_unless($locked->canReview(), 403);
            User::whereIn('id', [$actor, $reviewee])->orderBy('id')->lockForUpdate()->get();
            $profile = FreelancerProfile::lockForUpdate()->find($reviewee);
            Review::updateOrCreate([
                'project_id' => $locked->id,
                'reviewer_id' => $actor,
                'reviewee_id' => $reviewee,
            ], $data);
            if ($profile) {
                if ($actor === $project->client_id) {
                    app(ProjectWorkflow::class)->syncRating($locked);
                }
                $ratings = Review::where('reviewee_id', $reviewee)
                    ->selectRaw('AVG(rating) AS mean_rating, COUNT(*) AS total')->first();
                $profile->update(['rating_avg' => $ratings->mean_rating, 'rating_count' => $ratings->total]);
            }
        });

        return back()->with('status', 'Review recorded.');
    }

    private function canDownload(Request $request, Project $project): bool
    {
        if ($request->user()->id !== $project->client_id || !$project->canReview()) {
            return false;
        }

        $ticket = Ticket::where('project_id', $project->id)->first();
        return !$ticket || $ticket->wasResumed();
    }

    private function participant(Request $request, Project $project): void
    {
        abort_unless(in_array($request->user()->id, [$project->client_id, $project->freelancer_id], true), 403);
    }
}
