<?php

namespace App\Http\Controllers;

use App\Support\JobBrief;
use App\Models\ClientProfile;
use App\Models\FreelancerProfile;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\Plan;
use App\Services\Ai\ApplicantReview;
use App\Services\UploadScanner;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class JobBoardController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->role === 'client') {
            $this->requireCompanyPlan($request);
        }
        $viewer = $request->user();
        $jobSearch = trim((string) ($request->validate(['job_search' => 'nullable|string|max:140'])['job_search'] ?? ''));
        $companyId = $request->query('company');
        $selectedCompany = null;
        if ($companyId !== null) {
            abort_unless(is_string($companyId) && \Illuminate\Support\Str::isUuid($companyId), 404);
            $selectedCompany = ClientProfile::whereKey($companyId)
                ->whereIn('user_id', JobOpening::select('client_id'))
                ->firstOrFail(['user_id', 'company_name']);
        }
        $jobs = JobOpening::with(['company', 'employer'])->withCount('applications')
            ->when($selectedCompany, fn ($query) => $query->where('client_id', $selectedCompany->user_id))
            ->withExists(['applications as has_applied' => fn ($query) => $query->where('freelancer_id', $viewer->id)])
            ->when($jobSearch !== '', fn ($query) => $query->where(fn ($records) => $records
                ->where('title', 'like', '%'.$jobSearch.'%')
                ->orWhereHas('company', fn ($company) => $company->where('company_name', 'like', '%'.$jobSearch.'%'))))
            ->latest()->orderByDesc('id')->paginate(15)->withQueryString();

        if ($request->header('X-Ramza-Search') === 'results') {
            return response()->view('marketplace.partials.jobs-results', compact('jobs'))
                ->header('Cache-Control', 'private, no-store')->header('X-Ramza-Search', 'results');
        }

        return view('marketplace.jobs', compact('jobs', 'selectedCompany'));
    }

    public function store(Request $request)
    {
        $data = JobBrief::validated($request);
        $job = DB::transaction(function () use ($request, $data) {
            $client = ClientProfile::whereKey($request->user()->id)->lockForUpdate()->first();
            abort_unless($client, 403);
            $plan = $this->requireCompanyPlan($request);
            $limit = $plan->features['job_limit'] ?? null;
            if ($limit !== null && JobOpening::where('client_id', $client->user_id)->count() >= $limit) {
                throw ValidationException::withMessages([
                    'title' => "Your membership allows {$limit} active job listing(s). Remove an existing listing or change your plan.",
                ]);
            }

            return JobOpening::create(['client_id' => $client->user_id, ...$data]);
        });

        return redirect()->route('jobs.show', $job)->with('status', 'Job posted.');
    }

    public function update(Request $request, JobOpening $job)
    {
        $this->requireCompanyPlan($request);
        abort_unless($job->client_id === $request->user()->id, 403);
        $job->update(JobBrief::validated($request));

        return back()->with('status', 'Job updated.');
    }

    public function destroy(Request $request, JobOpening $job)
    {
        $this->requireCompanyPlan($request);
        abort_unless($job->client_id === $request->user()->id, 403);
        $request->validate(['confirmation' => 'accepted']);
        $job->delete();

        return redirect()->route('jobs.index')->with('status', 'Job deleted.');
    }

    public function show(Request $request, JobOpening $job)
    {
        $plan = $request->user()->role === 'client' ? $this->requireCompanyPlan($request) : null;
        $job->load(['company', 'employer']);
        $applications = $job->client_id === $request->user()->id
            ? $job->applications()->with('freelancer')->latest()->orderByDesc('id')->paginate(20) : null;
        $myApplication = $request->user()->role === 'freelancer'
            ? $job->applications()->where('freelancer_id', $request->user()->id)->first() : null;
        $hasApplied = $myApplication !== null;
        $canCompare = $applications !== null && $plan?->enables('compare_applicants');

        return view('marketplace.job', compact('job', 'applications', 'hasApplied', 'myApplication', 'canCompare'));
    }

    public function apply(Request $request, JobOpening $job, UploadScanner $scanner)
    {
        $data = $request->validate([
            'cover_letter' => 'required|string|max:4000',
            'cv' => 'nullable|file|mimes:pdf|max:10240',
        ]);
        $upload = $request->file('cv');
        $profile = FreelancerProfile::findOrFail($request->user()->id);
        if (!$upload && (!$profile->cv_url || !Storage::disk('local')->exists($profile->cv_url))) {
            return back()->withErrors(['cover_letter' => 'Attach a PDF CV or upload one in My Work before applying.'])->withInput();
        }
        $key = ['job_opening_id' => $job->id, 'freelancer_id' => $profile->user_id];
        if (!JobApplication::where($key)->exists()) {
            $disk = Storage::disk('local');
            $path = 'job-cvs/'.\Illuminate\Support\Str::uuid().'.pdf';
            if ($upload) {
                $scanner->check($upload);
                abort_unless($upload->storeAs('job-cvs', basename($path), 'local'), 500);
            } else {
                abort_unless($disk->copy($profile->cv_url, $path), 500);
            }
            try {
                $application = JobApplication::firstOrCreate($key, ['cover_letter' => $data['cover_letter'], 'cv_path' => $path]);
                if (!$application->wasRecentlyCreated) {
                    $disk->delete($path);
                }
            } catch (\Throwable $error) {
                $disk->delete($path);
                throw $error;
            }
        }

        return back()->with('status', 'Application received.');
    }

    public function editApplication(Request $request, JobOpening $job, JobApplication $application, UploadScanner $scanner)
    {
        $this->ensureApplicant($request, $job, $application);
        $data = $request->validate([
            'cover_letter' => 'required|string|max:4000',
            'cv' => 'nullable|file|mimes:pdf|max:10240',
        ]);
        $path = null;
        if ($upload = $request->file('cv')) {
            $scanner->check($upload);
            $path = $upload->storeAs('job-cvs', \Illuminate\Support\Str::uuid().'.pdf', 'local');
            abort_unless($path, 500);
        }
        try {
            $old = DB::transaction(function () use ($job, $application, $data, $path) {
                $current = $job->applications()->lockForUpdate()->findOrFail($application->id);
                $previous = $current->cv_path;
                $current->cover_letter = $data['cover_letter'];
                if ($path) {
                    $current->cv_path = $path;
                }
                $current->save();

                return $previous;
            });
        } catch (\Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
        if ($path) {
            $this->removeSnapshot($old);
        }

        return back()->with('status', 'Application updated.');
    }

    public function withdraw(Request $request, JobOpening $job, JobApplication $application)
    {
        $this->ensureApplicant($request, $job, $application);
        $request->validate(['confirmation' => 'accepted']);
        $old = DB::transaction(function () use ($job, $application) {
            $current = $job->applications()->lockForUpdate()->findOrFail($application->id);
            $current->delete();

            return $current->cv_path;
        });
        $this->removeSnapshot($old);

        return back()->with('status', 'Application withdrawn.');
    }

    private function ensureApplicant(Request $request, JobOpening $job, JobApplication $application): void
    {
        abort_unless($application->job_opening_id === $job->id && $application->freelancer_id === $request->user()->id, 404);
    }

    private function removeSnapshot(?string $path): void
    {
        if ($path && dirname($path) === 'job-cvs' && !JobApplication::where('cv_path', $path)->exists()) {
            Storage::disk('local')->delete($path);
        }
    }

    public function compare(Request $request, JobOpening $job, ApplicantReview $review)
    {
        $plan = $this->requireCompanyPlan($request);
        abort_unless($job->client_id === $request->user()->id && $plan->enables('compare_applicants'), 403);

        return response()->view('marketplace.job-review', ['job' => $job, ...$review->compare($job)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function exportCvs(Request $request, JobOpening $job, \App\Services\JobCvArchive $archive)
    {
        $this->requireCompanyPlan($request);
        abort_unless($job->client_id === $request->user()->id, 403);

        return $archive->download($job);
    }

    public function download(Request $request, JobOpening $job, JobApplication $application)
    {
        $this->requireCompanyPlan($request);
        abort_unless($job->client_id === $request->user()->id && $application->job_opening_id === $job->id, 403);
        abort_unless($application->cv_path, 404);

        return Storage::disk('local')->download($application->cv_path);
    }

    private function requireCompanyPlan(Request $request): Plan
    {
        $plan = $request->user()->companyJobPlan();
        abort_unless($plan, 403);

        return $plan;
    }
}
