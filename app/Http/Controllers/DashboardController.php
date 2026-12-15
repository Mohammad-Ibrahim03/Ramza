<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\FreelancerOverview;
use App\Support\WorkspaceFragment;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, FreelancerOverview $overview)
    {
        $user = $request->user();
        if ($user->role === 'support') {
            return redirect()->route('support.desk.admin.support.index');
        }
        if ($user->role === 'admin') {
            return redirect()->route('admin.index');
        }
        if ($user->role === 'freelancer') {
            $days = $request->query('range') === '30' ? 30 : 7;
            return view('marketplace.freelancer-dashboard', ['summary' => $overview->for($user->id, $days), 'days' => $days]);
        }

        if (WorkspaceFragment::defer($request)) {
            return view('marketplace.dashboard', ['deferWorkspace' => true]);
        }
        $data = $this->projectList($request, 'client_id');
        if (WorkspaceFragment::requested($request)) {
            return response()->view('marketplace.partials.client-workspace-data', $data)
                ->header('Cache-Control', 'private, no-store')->header('X-Ramza-Workspace', 'fragment');
        }

        return view('marketplace.dashboard', $data);
    }

    public function projects(Request $request)
    {
        if (WorkspaceFragment::defer($request)) {
            return view('marketplace.freelancer-projects', ['deferWorkspace' => true]);
        }
        $data = $this->projectList($request, 'freelancer_id');
        if (WorkspaceFragment::requested($request)) {
            return response()->view('marketplace.partials.freelancer-project-data', $data)
                ->header('Cache-Control', 'private, no-store')->header('X-Ramza-Workspace', 'fragment');
        }

        return view('marketplace.freelancer-projects', $data);
    }

    private function projectList(Request $request, string $participant): array
    {
        $projectQuery = Project::where($participant, $request->user()->id);
        $counts = (clone $projectQuery)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $filter = $request->query('status');
        if (!is_string($filter) || !$counts->has($filter)) {
            $filter = null;
        }
        $projects = $projectQuery->with('proposal:id,requirements,conversation_id')
            ->when($participant === 'freelancer_id', fn ($query) => $query->with('client:id,full_name'))
            ->when($filter, fn ($query) => $query->where('status', $filter))
            ->newestApproved()->paginate(12, total: (int) ($filter ? $counts->get($filter) : $counts->sum()))
            ->withQueryString();
        return compact('projects', 'counts', 'filter');
    }
}
