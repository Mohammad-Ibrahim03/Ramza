<?php

namespace App\Http\Controllers;

use App\Models\AnalyticsEvent;
use App\Models\User;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function store(Request $request)
    {
        abort_if(in_array($request->user()?->role, ['admin','support'], true), 403);
        $data = $request->validate(['session_id' => 'required|uuid', 'event' => 'required|in:page_view,page_leave,search,signup,message,proposal_sent,payment_started,profile_impression',
            'profiles' => 'required_if:event,profile_impression|array|max:12', 'profiles.*' => 'uuid|distinct',
            'path' => 'nullable|string|max:250', 'duration_ms' => 'nullable|integer|min:0|max:86400000', 'consent' => 'accepted']);
        $profiles = $data['profiles'] ?? [];
        unset($data['consent'], $data['profiles']);
        if ($data['event'] === 'profile_impression') {
            $viewer = $request->user()?->id;
            $recordedAt = now();
            $rows = User::whereIn('id', $profiles)->where('role', 'freelancer')->where('is_active', true)->pluck('id')
                ->reject(fn ($id) => $id === $viewer)->map(fn ($id) => [
                    'user_id' => $viewer, 'session_id' => $data['session_id'], 'event' => 'profile_impression',
                    'path' => route('talent.show', $id, false),
                    'created_at' => $recordedAt,
                ])->all();
            AnalyticsEvent::insert($rows);

            return response()->noContent();
        }
        if (preg_match('~^/@([a-z0-9-]+)$~D', $data['path'] ?? '', $matches)) {
            $profileId = \Illuminate\Support\Facades\DB::table('profile_links')->where('slug', $matches[1])->value('user_id');
            if ($profileId) {
                $data['path'] = route('talent.show', $profileId, false);
            }
        }
        if ($data['event'] === 'page_view' && $request->filled('work_id')) {
            $id = $request->validate(['work_id' => 'uuid'])['work_id'];
            $owner = \App\Models\PortfolioItem::whereKey($id)->where('is_public', true)->value('freelancer_id');
            if ($owner && $owner !== $request->user()?->id && ($data['path'] ?? '') === route('talent.show', $owner, false)) {
                $data['props'] = ['work_id' => $id];
            }
        }
        AnalyticsEvent::create([...$data, 'user_id' => $request->user()?->id]);

        return response()->noContent();
    }
}
