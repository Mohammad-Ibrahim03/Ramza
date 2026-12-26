<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectProofs;
use App\Services\ProofMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class ProjectProofController extends Controller
{
    private function editor(Request $request, Project $project): void
    {
        abort_unless($project->freelancer_id === $request->user()->id
            && $project->status === 'in_progress' && !$project->delivered_at, 404);
    }

    public function store(Request $request, Project $project, ProjectProofs $proofs, ProofMedia $media)
    {
        $this->editor($request, $project);
        $data = $request->validate([
            'proof'=>'nullable|string|max:36', 'revision'=>'nullable|required_with:proof|string|max:36',
            'title'=>'nullable|string|max:90',
            'kind'=>['sometimes', Rule::in(array_keys(ProofMedia::TYPES))],
            'rename'=>'sometimes|accepted',
        ]);
        $id = $data['proof'] ?? null;
        if ($id !== null) abort_unless(isset($proofs->all($project)[$id]), 404);
        $kind = $data['kind'] ?? 'model';
        if (isset($data['rename'])) {
            abort_unless($id, 404);
            $request->validate(['title'=>'required|string|max:90']);
            $files = [];
        } else {
            $rules = match ($kind) {
                'model'=>['frames'=>'required|file|mimes:jpg,jpeg|mimetypes:image/jpeg|max:2048|dimensions:width=2304,height=2304'],
                'image'=>['media'=>'required|image|mimes:jpg,jpeg,png,webp|max:8192|dimensions:min_width=120,min_height=60,max_width=4096,max_height=4096'],
                'panorama'=>['media'=>'required|image|mimes:jpg,jpeg,png,webp|max:10240|dimensions:ratio=2/1,min_width=480,max_width=6000'],
                'video'=>['media'=>'required|file|mimetypes:video/mp4,video/webm|max:30720'],
                'audio'=>['media'=>'required|file|mimetypes:audio/mpeg,audio/wav,audio/x-wav,audio/ogg,audio/mp4,audio/x-m4a|max:15360'],
                'text'=>['sample'=>'required|string|min:20|max:30000'],
                'pdf'=>['pages'=>'required|array|list|min:1|max:3','pages.*'=>'required|file|mimetypes:image/jpeg|max:2048|dimensions:min_width=120,min_height=60,max_width=1400,max_height=1400'],
                'zip'=>['media'=>'required|file|mimetypes:application/zip,application/x-zip-compressed|max:20480'],
            };
            $files = $media->create($project, $kind, $request->validate($rules));
        }
        $proofs->change($project, $request->user()->id, $id, $data['revision'] ?? null, [
            'kind'=>$kind, 'title'=>$data['title'] ?? ProofMedia::TYPES[$kind].' preview', 'files'=>$files,
        ]);
        return redirect()->route('projects.show', $project)->withFragment('project-proof')
            ->with('status', 'Preview saved. Final delivery and payment are unchanged.');
    }

    public function destroy(Request $request, Project $project, string $proof, ProjectProofs $proofs)
    {
        $this->editor($request, $project);
        $data = $request->validate(['revision'=>'required|string|max:36']);
        $proofs->change($project, $request->user()->id, $proof, $data['revision'], null);
        return redirect()->route('projects.show', $project)->withFragment('project-proof')->with('status','Preview removed.');
    }

    public function show(Request $request, Project $project, ProjectProofs $proofs)
    {
        abort_unless(in_array($request->user()->id, [$project->client_id, $project->freelancer_id], true)
            && in_array($project->status, ProjectProofs::VISIBLE, true), 404);
        $items = $proofs->all($project);
        $id = $request->query('proof', 'legacy');
        $entry = $items[$id] ?? null;
        abort_unless($entry && $entry['revision'] === $request->query('revision', 'legacy'), 404);
        $path = $entry['files'][$request->integer('page')] ?? null;
        $disk = Storage::disk('local');
        abort_unless($path && str_starts_with($path, 'project-proofs/') && $disk->exists($path), 404);
        $mime = match ($entry['kind']) {
            'video'=>'video/mp4', 'audio'=>'audio/mpeg', 'text','zip'=>'text/plain; charset=utf-8',
            default=>'image/jpeg',
        };
        return response()->file($disk->path($path), [
            'Cache-Control'=>'private, no-store', 'Content-Type'=>$mime,
            'Content-Security-Policy'=>"default-src 'none'; frame-ancestors 'none'",
            'X-Content-Type-Options'=>'nosniff',
        ])->setPrivate();
    }
}
