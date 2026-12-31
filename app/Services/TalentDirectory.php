<?php

namespace App\Services;

use App\Models\Brief;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\User;
use App\Services\Ai\AiProvider;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class TalentDirectory
{
    public const RESULTS_PER_PAGE = 12;

    public function __construct(
        private readonly AiProvider $ai,
        private readonly ScopePricing $pricing,
        private readonly TalentRanking $ranking,
    ) {}

    private function filteredQuery(array $data): Builder
    {
        $query = DB::table('v_find_talent')->select('user_id', 'full_name', 'headline', 'city', 'rank', 'rating_avg', 'boost', 'has_badge', 'rank_score');
        if (filled($data['name'] ?? null)) {
            // Treat wildcard characters as literal parts of a name.
            $name = strtr(preg_replace('/\s+/u', ' ', trim($data['name'])), ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("LOWER(full_name) LIKE LOWER(?) ESCAPE '!'", ['%'.$name.'%']);
        }
        if (filled($data['city'] ?? null)) {
            $query->where('city', trim($data['city']));
        }
        if (! empty($data['category'])) {
            $query->whereExists(function ($query) use ($data) {
                $query->selectRaw('1')->from('freelancer_services')->join('services', 'services.id', '=', 'freelancer_services.service_id')
                    ->whereColumn('freelancer_services.freelancer_id', 'v_find_talent.user_id')
                    ->where('services.is_active', true)
                    ->where('services.category', $data['category']);
            });
        }
        if (! empty($data['verified'])) {
            $query->where('has_badge', true);
        }

        return $query;
    }

    public function search(array $data, int $page, string $path, ?User $viewer): array
    {
        $query = $this->filteredQuery($data);
        $brief = null;
        $recommendations = collect();
        if (! empty($data['description'])) {
            $brief = $this->ai->understand($data['description']);
            $brief['timeline_days'] = $data['deadline_days'] ?? $brief['days'];
            $service = Service::find($brief['service_id']);
            $brief['estimated_min_price'] = $service ? $this->pricing->minimum($service, $brief) : null;
            if ($service && empty($data['category'])) {
                $query->whereExists(function ($query) use ($service) {
                    $query->selectRaw('1')->from('freelancer_services')
                        ->whereColumn('freelancer_services.freelancer_id', 'v_find_talent.user_id')
                        ->where('service_id', $service->id);
                });
            }
            $embedding = $this->ai->embedding($data['description']);
            $byRating = ($data['sort'] ?? 'rank') === 'rating';
            $candidates = $query->addSelect('search_embedding')->orderByDesc('rank_score')->orderBy('user_id')->limit(300);
            if ($byRating) {
                // Preserve the same shortlist, but only decode vectors for the 24 returned candidates.
                $candidates = DB::query()->fromSub($candidates, 'candidates')->orderByDesc('rating_avg')
                    ->orderByDesc('rank_score')->orderBy('user_id')->limit(24);
            }
            $score = $this->ranking->forBrief($embedding);
            $matches = $candidates->get()->map(function ($profile) use ($score) {
                $vector = json_decode($profile->search_embedding ?? '[]', true) ?: [];
                $similarity = $score(0.0, $vector);
                $profile->matchPercent = (int) round(max(0, min(100, $similarity)));
                $profile->score = (float) $profile->rank_score + $similarity;
                unset($profile->search_embedding);

                return $profile;
            });
            if (! $byRating) {
                $matches = $matches->sortByDesc('score')->take(24)->values();
            }
            $talent = new LengthAwarePaginator($matches->forPage($page, self::RESULTS_PER_PAGE)->values(), $matches->count(), self::RESULTS_PER_PAGE, $page, ['path' => $path]);
            $talent->withQueryString();
            if ($page === 1 && $service && ($data['sort'] ?? 'rank') === 'rank') {
                $shortlist = $matches->take(3);
                $evidence = PortfolioItem::where('is_public', true)->where('service_id', $service->id)
                    ->whereIn('freelancer_id', $shortlist->pluck('user_id'))
                    ->selectRaw('freelancer_id, MIN(id) AS sample_id, COUNT(*) AS total')
                    ->groupBy('freelancer_id')->get()->keyBy('freelancer_id');
                $sample = PortfolioItem::whereIn('id', $evidence->pluck('sample_id'))->get(['id', 'title'])->keyBy('id');
                $offers = DB::table('freelancer_services')->where('service_id', $service->id)
                    ->whereIn('freelancer_id', $shortlist->pluck('user_id'))->pluck('price_from_cents', 'freelancer_id');
                $recommendations = $shortlist->filter(fn ($person) => $offers->has($person->user_id))
                    ->map(fn ($person) => ['person' => $person, 'service' => $service->name,
                        'count' => (int) ($evidence->get($person->user_id)?->total ?? 0),
                        'work' => $sample->get($evidence->get($person->user_id)?->sample_id)])
                    ->keyBy(fn ($match) => $match['person']->user_id);
            }
            if ($page === 1 && $viewer?->role === 'client' && $viewer->is_active) {
                Brief::create(['client_id' => $viewer->id, 'description' => $data['description'],
                    'deadline_days' => $data['deadline_days'] ?? null, 'ai_extracted' => $brief, 'embedding' => $embedding,
                    'matches' => $matches->map(fn ($person, $index) => ['freelancer_id' => $person->user_id, 'score' => $person->score, 'position' => $index + 1])->all()]);
            }
        } else {
            $query->orderByDesc(($data['sort'] ?? 'rank') === 'rating' ? 'rating_avg' : 'rank_score')
                ->orderBy('user_id');
            if ($page === 1) {
                // One look-ahead row tells us when the first page is the entire result.
                $rows = (clone $query)->limit(self::RESULTS_PER_PAGE + 1)->get();
                $total = $rows->count() > self::RESULTS_PER_PAGE
                    ? $query->getCountForPagination()
                    : $rows->count();
                $talent = new LengthAwarePaginator($rows->take(self::RESULTS_PER_PAGE), $total,
                    self::RESULTS_PER_PAGE, $page, ['path' => $path]);
            } else {
                $talent = $query->paginate(self::RESULTS_PER_PAGE, ['*'], 'page', $page);
            }
            $talent->withQueryString();
        }

        abort_if($page > $talent->lastPage(), 404);

        return compact('talent', 'brief', 'recommendations');
    }
}
