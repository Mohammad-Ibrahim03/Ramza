<a class="text-link page-back" href="{{ route('admin.users.index') }}">&larr; All users</a>
<section class="panel">
    <h2>{{ $user->exists ? 'Edit account' : 'Create client account' }}</h2>
    <form class="form-grid" method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if($user->exists) @method('PATCH') @endif
        <label>Name<input class="form-control" name="full_name" value="{{ old('full_name', $user->full_name) }}" required maxlength="150"></label>
        <label>Email<input class="form-control" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="191"></label>
        <label>Country code<input class="form-control" name="country" value="{{ old('country', $user->country) }}" required maxlength="2"></label>
        @if($user->role !== 'admin')
            <label>Password<input class="form-control" type="password" name="password" autocomplete="new-password" minlength="8" @required(!$user->exists)></label>
            @if($user->exists)<small>Leave blank to keep the current password.</small>@endif
        @endif
        <button class="btn btn-primary">Save account</button>
    </form>
</section>
