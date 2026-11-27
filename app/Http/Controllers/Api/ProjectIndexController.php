<?php

namespace App\Http\Controllers\Api;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Validation\Rule;

class ProjectIndexController
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'page' => 'nullable|integer|min:1|max:1000',
            'status' => ['nullable', Rule::in(array_keys(Project::STATUS_LABELS))],
        ]);
        $user = $request->user();
        $projects = Project::query()->where($user->role === 'client' ? 'client_id' : 'freelancer_id', $user->id)
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with('proposal:id,requirements')->orderByDesc('deadline_at')->orderBy('id')
            ->paginate(12)->withQueryString()
            ->through(fn (Project $project) => [
                'id' => $project->id,
                'title' => $project->proposal?->displayTitle(),
                'status' => $project->status,
                'deadline_at' => $project->deadline_at?->toISOString(),
            ]);

        return JsonResource::collection($projects);
    }
}
