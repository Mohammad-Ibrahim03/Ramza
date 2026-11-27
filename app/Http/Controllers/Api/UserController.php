<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Services\AccountDeletion;
use App\Services\AdminAccounts;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private AdminAccounts $accounts) {}

    public function index()
    {
        return User::latest('created_at')->orderByDesc('id')->paginate(15)->through($this->accounts->present(...));
    }

    public function store(Request $request)
    {
        return response()->json(['data' => $this->accounts->present($this->accounts->save($request, new User))], 201);
    }

    public function show(User $user)
    {
        return ['data' => $this->accounts->present($user),
            'freelancer_profile' => $user->freelancerProfile?->only(['headline', 'city', 'kind', 'is_verified']),
            'projects' => Project::forParticipant($user->id)->with('proposal:id,requirements')
                ->newestApproved()->paginate(12)->through(fn (Project $project) => [
                    'id' => $project->id, 'title' => $project->proposal->displayTitle(), 'status' => $project->status,
                ])];
    }

    public function update(Request $request, User $user)
    {
        return ['data' => $this->accounts->present($this->accounts->save($request, $user))];
    }

    public function destroy(Request $request, User $user, AccountDeletion $deletion)
    {
        $request->validate(['confirmation' => 'accepted']);
        $deletion->removeFiles($deletion->delete($user));
        return response()->noContent();
    }
}
