<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectCalendarController
{
    public function index(Request $request)
    {
        abort_if(\App\Support\RequestedPage::number($request) > 1000, 404);
        if ($request->filled('project')) {
            abort_unless(\Illuminate\Support\Str::isUuid($request->query('project')), 404);
        }
        $filters = $request->validate([
            'month' => 'nullable|date_format:Y-m', 'day' => 'nullable|date_format:Y-m-d',
            'project' => 'nullable|uuid', 'page' => 'nullable|integer|min:1|max:1000',
        ]);
        $zone = \App\Support\LocalTime::zone($request);
        $today = CarbonImmutable::today($zone);
        $month = isset($filters['month']) ? CarbonImmutable::parse($filters['month'].'-01', $zone) : $today->startOfMonth();
        $day = $filters['day'] ?? null;
        if ($day && !str_starts_with($day, $month->format('Y-m').'-')) {
            throw ValidationException::withMessages(['day' => 'Choose a day in the displayed month.']);
        }
        $projects = Project::where('freelancer_id', $request->user()->id);
        $monthProjects = (clone $projects)->where('deadline_at', '>=', $month->utc())->where('deadline_at', '<', $month->addMonth()->utc());
        $counts = $monthProjects->select('deadline_at')->toBase()->cursor()->countBy(fn ($project) =>
            CarbonImmutable::parse($project->deadline_at, 'UTC')->setTimezone($zone)->toDateString())->collect();
        $selected = isset($filters['project'])
            ? (clone $projects)->with('proposal.invoice')->findOrFail($filters['project']) : null;
        $anchor = $day ? CarbonImmutable::parse($day, $zone) : $selected?->deadline_at?->toImmutable()->setTimezone($zone);
        $anchor ??= $month->isSameMonth($today) ? $today : $month;
        $week = $anchor->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        $agenda = (clone $projects)->where('deadline_at', '>=', $week->utc())
            ->where('deadline_at', '<', $week->addWeek()->utc())
            ->with('proposal:id,requirements')->orderBy('deadline_at')->orderBy('id')->paginate(5)->withQueryString();
        $requirements = $selected?->checklistRequirements() ?? [];
        $finished = array_intersect(array_keys($requirements), $selected?->completed_requirements ?? []);
        $overdue = $projects->whereIn('status', ['awaiting_deposit', 'in_progress'])->where('deadline_at', '<', now('UTC'))->count();

        return view('marketplace.calendar', compact('month', 'today', 'day', 'week', 'counts', 'agenda', 'selected', 'requirements', 'finished', 'overdue'));
    }

    public function update(Request $request, string $project, int $item)
    {
        $data = $request->validate(['completed' => 'required|boolean']);
        DB::transaction(function () use ($request, $project, $item, $data) {
            $project = Project::where('freelancer_id', $request->user()->id)->lockForUpdate()->findOrFail($project);
            abort_if($project->status === 'cancelled', 409);
            abort_unless(array_key_exists($item, $project->checklistRequirements()), 404);
            $done = array_fill_keys($project->completed_requirements ?? [], true);
            if ($data['completed']) {
                $done[$item] = true;
            } else {
                unset($done[$item]);
            }
            $project->update(['completed_requirements' => array_keys($done)]);
        });

        return back()->withFragment('project-checklist')->with('status', 'Checklist updated.');
    }
}
