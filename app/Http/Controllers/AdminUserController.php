<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\AccountDeletion;
use App\Services\AdminAccounts;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index()
    {
        return $this->page('list', ['users' => User::when(request('role') === 'support', fn ($query) => $query->where('role', 'support'))->latest('created_at')->orderByDesc('id')->paginate(15)->withQueryString()]);
    }

    public function show(User $user)
    {
        $user->load('freelancerProfile');
        $projects = Project::forParticipant($user->id)->with('proposal:id,requirements')->newestApproved()->paginate(12);
        return $this->page('detail', compact('user', 'projects'));
    }

    public function create()
    {
        return $this->page('form', ['user' => new User]);
    }

    public function edit(Request $request, User $user)
    {
        abort_if($user->role === 'admin' && !$user->is($request->user()), 403);
        return $this->page('form', compact('user'));
    }

    public function store(Request $request, AdminAccounts $accounts)
    {
        return $this->update($request, new User, $accounts);
    }

    public function update(Request $request, User $user, AdminAccounts $accounts)
    {
        $accounts->save($request, $user);
        return redirect()->route('admin.users.show', $user)->with('status', 'Account saved.');
    }

    public function destroy(Request $request, User $user, AccountDeletion $deletion)
    {
        $request->validate(['confirmation' => 'accepted']);
        $deletion->removeFiles($deletion->delete($user));
        return redirect()->route('admin.users.index')->with('status', 'Account deleted.');
    }

    private function page(string $screen, array $data)
    {
        return view('marketplace.admin.users.page', ['section' => 'users', 'days' => 30, 'screen' => $screen, ...$data]);
    }
}
