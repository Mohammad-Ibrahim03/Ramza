<section class="panel">
    <div class="section-head"><h2>{{ request("role") === "support" ? "Support staff" : "RAMZA accounts" }}</h2>@unless(request("role") === "support")<a class="btn btn-primary" href="{{ route('admin.users.create') }}">Create client account</a>@endunless</div>
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Country</th></tr></thead>
        <tbody>@foreach($users as $user)
            <tr><td><a href="{{ route('admin.users.show', $user) }}">{{ $user->full_name }}</a></td><td>{{ $user->email }}</td>
                <td>{{ ucfirst($user->role) }}</td><td>{{ $user->country }}</td></tr>
        @endforeach</tbody>
    </table></div>
    {{ $users->links() }}
</section>
