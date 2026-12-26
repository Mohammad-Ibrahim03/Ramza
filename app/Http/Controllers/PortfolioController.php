<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\FreelancerProfile;
use App\Models\Proposal;
use App\Models\Ticket;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Service;
use App\Services\Ai\AiProvider;
use App\Services\UploadScanner;
use App\Services\ProfileImages;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PortfolioController extends Controller
{
    public function edit(Request $request)
    {
        if ($request->query('panel') === 'upload') {
            return redirect()->route('portfolio.create');
        }
        $profile = FreelancerProfile::findOrFail($request->user()->id);
        $items = PortfolioItem::where('freelancer_id', $profile->user_id)->orderBy('position')->orderBy('id')->paginate(10)->fragment('portfolio');
        $offerRecords = DB::table('freelancer_services')->where('freelancer_services.freelancer_id', $profile->user_id);
        $services = Service::where('is_active', true)->whereNotIn('id', (clone $offerRecords)->select('service_id'))->orderBy('name')->get();
        $offers = $offerRecords->join('services', 'services.id', '=', 'freelancer_services.service_id')
            ->orderBy('freelancer_services.display_order')->orderBy('services.name')->orderBy('services.id')->paginate(10,
                ['services.id', 'services.name', 'services.is_active', 'freelancer_services.price_from_cents'], 'offers')
            ->withQueryString()->fragment('my-services');

        $published = PortfolioItem::where('freelancer_id', $profile->user_id)->where('is_public', true)
            ->orderBy('position')->orderBy('id')->get(['id','title']);

        return view('marketplace.portfolio-edit', compact('published', 'profile', 'items', 'services', 'offers'));
    }

    public function selectWork(Request $request)
    {
        $ids = $request->validate([
            'selected' => 'required|array|min:1|max:3',
            'selected.*' => 'required|uuid|distinct',
        ])['selected'];
        DB::transaction(function () use ($ids, $request) {
            $userId = $request->user()->id;
            FreelancerProfile::lockForUpdate()->findOrFail($userId);
            $items = PortfolioItem::where('freelancer_id', $userId);
            $selected = (clone $items)->where('is_public', true)->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            abort_unless($selected->count() === count($ids), 403);
            $items->where('position', '<', 0)->whereNotIn('id', $ids)->update(['position'=>0]);
            foreach (array_values($ids) as $index => $id) {
                $selected[$id]->update(['position'=>$index - 3]);
            }
        });

        return back()->with('status', 'Selected work updated.');
    }

    public function create(Request $request)
    {
        $profile = FreelancerProfile::findOrFail($request->user()->id);
        $projects = Project::with('proposal')->where('freelancer_id', $profile->user_id)->where('status', 'completed')->get();

        $services = Service::where('is_active',true)->whereNull('deleted_at')->orderBy('name')->get(['id','name']);
        return view('marketplace.work.create', compact('projects','services'));
    }

    public function update(Request $request, AiProvider $ai, UploadScanner $scanner, ProfileImages $images)
    {
        $data = $request->validate(['headline' => 'nullable|string|max:150', 'bio' => 'nullable|string|max:4000', 'city' => 'nullable|string|max:100',
            'university' => 'nullable|string|max:191', 'full_name' => 'sometimes|required|string|max:150',
            ...ProfileImages::RULES, ...ProfileImages::REMOVAL_RULES,
            'skills' => 'nullable|string|max:1000', 'portfolio_layout' => 'sometimes|required|in:mosaic,grid',
            'cv' => 'nullable|file|mimes:pdf|max:10240', 'public_cv' => 'nullable|boolean']);
        $user = $request->user();
        $profile = FreelancerProfile::findOrFail($user->id);
        $oldCv = $profile->cv_url;
        if (isset($data['cv'])) {
            $scanner->check($data['cv']);
        }
        $images->save($user, $data);
        $name = $data['full_name'] ?? null;
        unset($data['full_name'], $data['avatar'], $data['cover'], $data['remove_avatar'], $data['remove_cover']);
        if (isset($data['cv'])) {
            $data['cv_url'] = $data['cv']->store('profile-cvs', 'local');
            abort_unless($data['cv_url'], 500);
            unset($data['cv']);
        }
        if (array_key_exists('skills', $data)) {
            $data['skills'] = array_values(array_filter(array_map('trim', explode(',', $data['skills'] ?? ''))));
        }
        DB::transaction(function () use ($profile, $user, $name, $data) {
            if ($name !== null) {
                $user->update(['full_name' => $name]);
            }
            $profile->update($data);
        });
        if (isset($data['cv_url']) && str_starts_with($oldCv ?? '', 'profile-cvs/')) {
            Storage::disk('local')->delete($oldCv);
        }
        $this->embed($profile, $ai);

        return back()->with('status', 'Profile settings saved.');
    }

    public function removeCv(Request $request)
    {
        $request->validate(['confirmation' => 'accepted']);
        $path = DB::transaction(function () use ($request) {
            $profile = FreelancerProfile::lockForUpdate()->findOrFail($request->user()->id);
            $previous = $profile->cv_url;
            $profile->update(['cv_url' => null, 'public_cv' => false]);

            return $previous;
        });
        // Keep onboarding documents and submitted job snapshots separate.
        if ($path && dirname($path) === 'profile-cvs') {
            Storage::disk('local')->delete($path);
        }

        return back()->with('status', 'CV removed from profile. Earlier applications keep their copies.');
    }

    public function cv(FreelancerProfile $profile)
    {
        abort_unless($profile->public_cv && $profile->cv_url &&
            \App\Models\User::whereKey($profile->user_id)->where('is_active', true)->exists(), 404);

        return Storage::disk('local')->download($profile->cv_url);
    }

    public function store(Request $request, AiProvider $ai)
    {
        $data = $request->validate(['title' => 'required|string|max:150', 'description' => 'nullable|string|max:2500',
            'media_kind' => 'required|in:image,video_embed,link,video', 'media_url' => 'nullable|required_without_all:image,reel|prohibited_if:media_kind,video|url:https|max:2048',
            'reel' => 'nullable|required_if:media_kind,video|prohibited_unless:media_kind,video|file|'.\App\Services\PortfolioMedia::RULES['video'],
            'thumbnail' => 'nullable|required_if:media_kind,video|prohibited_if:media_kind,image|file|'.\App\Services\PortfolioMedia::RULES['image'],
            'image' => 'nullable|file|'.\App\Services\PortfolioMedia::RULES['image'],
            'service_id' => 'nullable|integer|exists:services,id,is_active,1,deleted_at,NULL',
            'project_id' => 'nullable|uuid', 'is_public' => 'nullable|boolean']);
        $profile = FreelancerProfile::findOrFail($request->user()->id);
        if (isset($data['project_id'])) {
            Project::where('freelancer_id', $profile->user_id)->where('status', 'completed')->findOrFail($data['project_id']);
        }
        $image = $data['image'] ?? null;
        if ($image && $data['media_kind'] !== 'image') {
            throw ValidationException::withMessages(['image' => 'Select the image media type for image uploads.']);
        }
        if ($data['media_kind'] === 'video_embed') {
            $parts = parse_url($data['media_url']);
            $path = $parts['path'] ?? '';
            $allowed = ($parts['host'] === 'www.youtube-nocookie.com' && preg_match('~^/embed/[a-zA-Z0-9_-]{11}$~', $path))
                || ($parts['host'] === 'player.vimeo.com' && preg_match('~^/video/[0-9]+$~', $path));
            if (!$allowed || isset($parts['user']) || isset($parts['port'])) {
                throw ValidationException::withMessages(['media_url' => 'Use a YouTube no-cookie or Vimeo player embed URL.']);
            }
        }
        $media = app(\App\Services\PortfolioMedia::class);
        unset($data['image'], $data['reel'], $data['thumbnail']);
        $paths = [];
        try {
            if ($image || $request->hasFile('reel')) {
                $paths[] = $data['storage_path'] = $image ? $media->save($image, 'image') : $media->save($request->file('reel'), 'video');
                $data['media_url'] = '';
                $data['media_kind'] = $image ? 'image' : 'video_embed';
            }
            if ($request->hasFile('thumbnail')) {
                $paths[] = $data['cover_url'] = $media->save($request->file('thumbnail'), 'image');
            }
            $item = PortfolioItem::create([...$data, 'freelancer_id' => $profile->user_id, 'is_public' => $request->boolean('is_public')]);
        } catch (\Throwable $error) {
            if ($paths) Storage::disk('local')->delete($paths);
            throw $error;
        }
        $this->embed($profile, $ai);

        if ($request->boolean('builder')) return redirect()->route('blocks.edit',$item);
        return redirect()->to(route('portfolio.edit').'#portfolio')->with('status', 'Work added.');
    }

    public function addCompleted(Request $request, Project $project, AiProvider $ai)
    {
        abort_unless($project->freelancer_id === $request->user()->id, 403);
        $profile = FreelancerProfile::findOrFail($request->user()->id);
        $proposal = Proposal::findOrFail($project->proposal_id);
        DB::transaction(function () use ($profile, $project, $proposal) {
            $project = Project::lockForUpdate()->findOrFail($project->id);
            $ticket = Ticket::where('project_id', $project->id)->first();
            if (!$project->canReview() || ($ticket && !$ticket->wasResumed())) {
                throw ValidationException::withMessages(['project' => 'Only paid projects without a dispute can be added to My Work.']);
            }
            $preview = Deliverable::where('project_id', $project->id)->whereNotNull('preview_url')->latest('version')->value('preview_url');
            if (!$preview || !Storage::disk('local')->exists($preview)) {
                throw ValidationException::withMessages(['project' => 'This project needs a preview image before it can be added.']);
            }
            PortfolioItem::firstOrCreate(['freelancer_id' => $profile->user_id, 'project_id' => $project->id], [
                'service_id' => $proposal->service_id, 'title' => $proposal->displayTitle(),
                'media_kind' => 'image', 'media_url' => '', 'storage_path' => $preview, 'is_public' => false,
            ]);
        });
        $this->embed($profile, $ai);

        return redirect()->to(route('portfolio.edit').'#portfolio')->with('status', 'Project preview saved to My Work.');
    }

    public function visibility(Request $request, PortfolioItem $item, AiProvider $ai)
    {
        abort_unless($item->freelancer_id === $request->user()->id, 403);
        $this->ensurePublishable($item, !$item->is_public);
        $item->update(['is_public' => !$item->is_public]);
        $this->embed(FreelancerProfile::findOrFail($item->freelancer_id), $ai);

        return back()->with('status', 'Visibility updated.');
    }

    public function updateItem(Request $request, PortfolioItem $item, AiProvider $ai)
    {
        abort_unless($item->freelancer_id === $request->user()->id, 403);
        $data = $request->validate(['title' => 'required|string|max:150', 'description' => 'nullable|string|max:2500',
            'is_public' => 'sometimes|boolean']);
        $this->ensurePublishable($item, (bool) ($data['is_public'] ?? false));
        $item->update($data);
        $this->embed(FreelancerProfile::findOrFail($item->freelancer_id), $ai);

        return back()->with('status', 'Work updated.');
    }

    private function ensurePublishable(PortfolioItem $item, bool $publish): void
    {
        if ($publish && !$item->is_public && $item->project_id
            && !Project::whereKey($item->project_id)->where('status', 'completed')->exists()) {
            throw ValidationException::withMessages(['is_public' => 'You can publish this preview once the project is complete.']);
        }
    }

    public function destroyItem(Request $request, PortfolioItem $item, AiProvider $ai)
    {
        abort_unless($item->freelancer_id === $request->user()->id, 403);
        $request->validate(['confirmation' => 'accepted']);
        $item->delete();
        $this->embed(FreelancerProfile::findOrFail($item->freelancer_id), $ai);

        if ($request->boolean('profile_view')) {
            return redirect(\App\Support\ProfileUrl::to([$item->freelancer_id, 'section' => 'portfolio',
                'layout' => $request->input('layout') === 'mosaic' ? 'mosaic' : 'grid']))
                ->with('status', 'Work deleted.');
        }

        return back()->with('status', 'Work deleted.');
    }

    public function removeService(Request $request, int $service)
    {
        $request->validate(['confirmation' => 'accepted']);
        $removed = DB::table('freelancer_services')
            ->where('freelancer_id', $request->user()->id)
            ->where('service_id', $service)
            ->delete();

        abort_unless($removed, 404);

        return back()->with('status', 'Service removed from your offers.');
    }

    public function orderServices(Request $request)
    {
        $data = $request->validate(['order' => 'required|array|list|max:500', 'order.*' => 'required|integer|min:1|distinct']);
        $ids = array_map('intval', $data['order']);
        DB::transaction(function () use ($request, $ids) {
            $offers = DB::table('freelancer_services')->where('freelancer_id', $request->user()->id);
            $current = (clone $offers)->join('services', 'services.id', '=', 'freelancer_services.service_id')
                ->where('services.is_active', true)->orderBy('service_id')->lockForUpdate()->pluck('service_id')->all();
            $sorted = $ids;
            sort($sorted, SORT_NUMERIC);
            if ($sorted !== array_map('intval', $current)) {
                throw ValidationException::withMessages(['order' => 'Services changed. Refresh and try again.']);
            }
            $cases = array_map(fn ($id, $position) => 'WHEN '.$id.' THEN '.($position + 1), $ids, array_keys($ids));
            $offers->whereIn('service_id', $ids)->update(['display_order' => DB::raw('CASE service_id '.implode(' ', $cases).' END')]);
        });

        return back()->with('status', 'Service order saved.');
    }

    public function price(Request $request)
    {
        $batch = $request->input('profile_section') === 'edit-profile-services';
        $priceRule = 'integer|min:1|max:100000000';
        $data = $request->validate([
            'service_id' => [$batch ? 'nullable' : 'required', 'integer', 'exists:services,id'],
            'price_from_cents' => ($batch ? 'nullable|required_with:service_id' : 'required').'|'.$priceRule,
            'prices' => 'sometimes|array',
            'prices.*' => 'required|'.$priceRule,
            'display_orders' => 'sometimes|array',
            'display_orders.*' => 'nullable|integer|min:1|max:100000',
        ]);
        $prices = $batch ? ($data['prices'] ?? []) : [];
        if (isset($data['service_id'])) {
            $prices[$data['service_id']] = $data['price_from_cents'];
        }
        ksort($prices);
        DB::transaction(function () use ($request, $prices, $data, $batch) {
            $userId = $request->user()->id;
            $existing = DB::table('freelancer_services')->where('freelancer_id', $userId)
                ->whereIn('service_id', array_keys($prices))->pluck('service_id')->flip();
            foreach ($prices as $id => $price) {
                if (!ctype_digit((string) $id) || ((string) $id !== (string) ($data['service_id'] ?? '') && !$existing->has($id))) {
                    throw ValidationException::withMessages(['prices' => 'This service is unavailable.']);
                }
            }
            $services = Service::where('is_active', true)->whereKey(array_keys($prices))
                ->orderBy('id')->lockForUpdate()->get(['id', 'name', 'min_price_cents'])->keyBy('id');
            $ordered = $plain = [];
            foreach ($prices as $id => $price) {
                $field = (string) $id === (string) ($data['service_id'] ?? '') ? 'price_from_cents' : 'prices.'.$id;
                $service = $services->get($id);
                if (!$service) {
                    throw ValidationException::withMessages([$field => 'This service is unavailable.']);
                }
                if ($price < $service->min_price_cents) {
                    throw ValidationException::withMessages([$field => 'Price for '.$service->name.' must be at least '.$service->min_price_cents.' cents.']);
                }
                $offer = ['freelancer_id' => $userId, 'service_id' => $id, 'price_from_cents' => $price];
                if ($batch && array_key_exists($id, $data['display_orders'] ?? [])) {
                    $ordered[] = $offer + ['display_order' => $data['display_orders'][$id] ?? 100001];
                } else {
                    $plain[] = $offer;
                }
            }
            // Keep the current order for price-only edits.
            $key = ['freelancer_id', 'service_id'];
            if ($ordered) DB::table('freelancer_services')->upsert($ordered, $key, ['price_from_cents', 'display_order']);
            if ($plain) DB::table('freelancer_services')->upsert($plain, $key, ['price_from_cents']);
        });

        return back()->with('status', $batch ? 'Services saved.' : 'Service price saved.');
    }

    private function embed(FreelancerProfile $profile, AiProvider $ai): void
    {
        $titles = PortfolioItem::where('freelancer_id', $profile->user_id)->where('is_public', true)->pluck('title')->all();
        $profile->update(['search_embedding' => $ai->embedding(implode(' ', [$profile->headline, $profile->bio, ...$profile->skills, ...$titles]))]);
    }
}
