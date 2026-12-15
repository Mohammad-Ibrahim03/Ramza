<?php

namespace App\Http\Controllers;

use App\Models\JobOpening;
use Illuminate\Http\Request;

class AdminJobController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'job_search' => 'nullable|string|max:150',
            'visibility' => 'nullable|in:open,removed,all',
            'applicants' => 'nullable|in:with,without',
        ]);
        $search = trim($filters['job_search'] ?? '');
        $query = JobOpening::with(['company', 'employer'])->withCount('applications');
        match ($filters['visibility'] ?? 'open') {
            'removed' => $query->onlyTrashed(),
            'all' => $query->withTrashed(),
            default => $query,
        };
        if ($search !== '') {
            $word = '%'.strtr($search, ['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $query->where(fn ($q) => $q->whereRaw("title LIKE ? ESCAPE '!'", [$word])
                ->orWhereHas('company', fn ($c) => $c->whereRaw("company_name LIKE ? ESCAPE '!'", [$word]))
                ->orWhereHas('employer', fn ($e) => $e->whereRaw("full_name LIKE ? ESCAPE '!'", [$word])));
        }
        if (isset($filters['applicants'])) {
            $query->has('applications', $filters['applicants'] === 'with' ? '>' : '=', 0);
        }

        $jobs = $query->latest()->orderByDesc('id')->paginate(12)->withQueryString();
        if ($request->header('X-Ramza-Search') === 'results') {
            return response()->view('marketplace.admin.job-results', compact('jobs'))
                ->header('Cache-Control', 'private, no-store')->header('X-Ramza-Search', 'results');
        }

        return view('marketplace.admin', [
            'section' => 'jobs', 'days' => 30, 'search' => $search,
            'jobs' => $jobs,
        ]);
    }

    public function show(JobOpening $job)
    {
        return view('marketplace.admin', [
            'section' => 'job-detail', 'days' => 30,
            'job' => $job->load(['company','employer']),
            'applicants' => $job->applications()->with('freelancer')->latest()->orderByDesc('id')
                ->paginate(10, pageName: 'candidates')->withQueryString(),
        ]);
    }
}
