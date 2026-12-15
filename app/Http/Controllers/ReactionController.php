<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReactionController extends Controller
{
    public function portfolio(Request $request, PortfolioItem $item): JsonResponse
    {
        abort_unless($item->is_public && User::whereKey($item->freelancer_id)
            ->where('role', 'freelancer')->where('is_active', true)->exists(), 404);

        return $this->save($request, $item->reactions());
    }

    public function review(Request $request, Review $review): JsonResponse
    {
        abort_unless(filled($review->comment) && !$review->comment_hidden_at && User::whereKey($review->reviewee_id)
            ->where('role', 'freelancer')->where('is_active', true)->exists(), 404);

        return $this->save($request, $review->reactions());
    }

    private function save(Request $request, HasMany $reactions): JsonResponse
    {
        abort_unless($request->user()->is_active, 403);
        $request->validate(['active' => 'required|boolean']);
        $active = $request->boolean('active');
        $user = $request->user()->id;

        if ($active) {
            $reactions->getRelated()->newQuery()->insertOrIgnore([
                $reactions->getForeignKeyName() => $reactions->getParentKey(),
                'user_id' => $user,
                'created_at' => now('UTC'),
            ]);
        } else {
            (clone $reactions)->where('user_id', $user)->delete();
        }

        $state = $reactions->getQuery()->toBase()
            ->selectRaw('COUNT(*) AS total, MAX(user_id = ?) AS mine', [$user])->first();

        return response()->json(['active' => (bool) $state->mine, 'count' => (int) $state->total]);
    }
}
