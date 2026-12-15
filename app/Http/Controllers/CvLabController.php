<?php

namespace App\Http\Controllers;

use App\Models\FreelancerProfile;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Services\Ai\AiProvider;
use App\Services\CvDocument;
use App\Services\CvReader;
use App\Services\UploadScanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CvLabController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $profile = FreelancerProfile::findOrFail($user->id);
        $work = PortfolioItem::where('freelancer_id', $user->id)->where('is_public', true)
            ->orderBy('position')->latest()->limit(60)->get(['title', 'description']);
        $completed = Project::where('freelancer_id', $user->id)->where('status', 'completed')
            ->with('proposal')->orderByDesc('id')->limit(60)->get(['id', 'proposal_id'])
            ->map(fn ($project) => $project->proposal?->displayTitle())->filter()->unique();
        $values = [
            'name' => $user->full_name, 'headline' => $profile->headline, 'email' => $user->email,
            'city' => $profile->city, 'website' => $profile->profile_slug ? route('talent.short', $profile->profile_slug) : route('talent.show', $user),
            'skills' => implode(', ', $profile->skills ?? []), 'summary' => $profile->bio,
            'education' => $profile->university,
            'projects' => $work->take(3)->map(fn ($item) => $item->title.($item->description ? "\n".Str::limit(Str::squish($item->description), 220) : ''))->implode("\n\n"),
        ];

        return response()->view('marketplace.cv-lab', compact('profile', 'values', 'work', 'completed') + ['fields' => CvDocument::FIELDS])
            ->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, CvReader $reader, UploadScanner $scanner)
    {
        $request->validate(['cv' => 'nullable|file|mimes:pdf|max:10240']);
        $profile = FreelancerProfile::findOrFail($request->user()->id);
        if ($file = $request->file('cv')) {
            $scanner->check($file);
            $path = $file->getRealPath();
        } else {
            $disk = Storage::disk('local');
            abort_unless($profile->cv_url && $disk->exists($profile->cv_url), 404);
            $path = $disk->path($profile->cv_url);
        }
        $suggestions = $reader->suggestions($reader->text($path));
        if (! $suggestions) {
            throw ValidationException::withMessages(['cv' => 'No readable sections found. Use a text PDF or fill in your details manually.']);
        }

        return response()->json(['fields' => $suggestions])->header('Cache-Control', 'private, no-store');
    }

    private function fields(Request $request): array
    {
        $rules = [];
        foreach (CvDocument::FIELDS as $key => [, $limit]) {
            $rules[$key] = [in_array($key, ['name', 'email']) ? 'required' : 'nullable', 'string', 'max:'.$limit, 'not_regex:/[\x00-\x08\x0B\x0C\x0E-\x1F]/'];
        }
        $rules['email'][] = 'email';
        $rules['website'][] = 'url:http,https';
        $data = $request->validate($rules);
        if (substr_count(implode("\n", $data), "\n") > 300) {
            throw ValidationException::withMessages(['summary' => 'Please use fewer than 290 lines in your CV.']);
        }

        return $data;
    }

    public function download(Request $request, CvDocument $document, string $format)
    {
        $fields = $this->fields($request);
        $word = $format === 'docx';

        return response($word ? $document->word($fields) : $document->pdf($fields), 200, [
            'Content-Type' => $word ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/pdf',
            'Content-Disposition' => 'attachment; filename="RAMZA-CV.'.$format.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function adopt(Request $request, CvDocument $document, AiProvider $ai)
    {
        $request->validate(['confirmation' => 'required|accepted', 'sync_skills' => 'sometimes|boolean']);
        $fields = $this->fields($request);
        $id = $request->user()->id;
        $disk = Storage::disk('local');
        $path = 'profile-cvs/'.Str::uuid().'.pdf';
        abort_unless($disk->put($path, $document->pdf($fields)), 500);
        try {
            $old = DB::transaction(function () use ($request, $fields, $id, $ai, $path) {
                $profile = FreelancerProfile::lockForUpdate()->findOrFail($id);
                $old = $profile->cv_url;
                $profile->cv_url = $path;
                if ($request->boolean('sync_skills') && filled($fields['skills'] ?? null)) {
                    $profile->skills = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,،;\n]+/u', $fields['skills'])))));
                    $titles = PortfolioItem::where('freelancer_id', $id)->where('is_public', true)->pluck('title');
                    $profile->search_embedding = $ai->embedding(implode(' ', [$profile->headline, $profile->bio, ...$profile->skills, ...$titles]));
                }
                $profile->save();

                return $old;
            });
        } catch (\Throwable $error) {
            $disk->delete($path);
            throw $error;
        }
        if (str_starts_with($old ?? '', 'profile-cvs/')) {
            $disk->delete($old);
        }

        return response()->json(['message' => 'Profile CV updated. Earlier job applications keep their original copies.']);
    }
}
