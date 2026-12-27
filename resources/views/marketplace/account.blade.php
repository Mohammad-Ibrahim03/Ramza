@extends('layouts.app')

@section('title', 'My profile')

@section('content')
@include('marketplace.partials.account-cover', ['editable' => true])
@include('marketplace.partials.edit-image', ['field' => 'avatar', 'heading' => 'Edit profile photo'])
@if($account->role === 'client')
    <div class="actions mb-4"><a class="btn btn-primary" href="{{ route('members.edit') }}">Edit {{ $company?'company':'client' }} profile</a>
    <a class="btn btn-outline-primary" href="{{ route('account.member',$account) }}">View profile ↗</a></div>
@endif
<div class="tile-grid">
    <section class="panel">
        <h2>Profile settings</h2>
        <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('account.update') }}">@csrf @method('PATCH')
            <label>Name<input class="form-control" name="full_name" value="{{ old('full_name', $account->full_name) }}" maxlength="150" required autocomplete="name"></label>
            @if($company)<label>Company name<input class="form-control" name="company_name" value="{{ old('company_name', $company->company_name) }}" maxlength="150" required></label>@endif
            <button class="btn btn-primary">Save profile</button>
        </form>
        @if($account->role === 'freelancer' && $account->freelancerProfile)
            @php($slug = $account->freelancerProfile->profile_slug)
            <form id="profile-link" class="form-grid" method="POST" action="{{ route('account.profile-link') }}">
                @csrf @method('PATCH')
                <label>Public profile link
                    <small>{{ url('/') }}/@</small>
                    <input class="form-control" name="profile_slug" value="{{ old('profile_slug', $slug) }}" maxlength="80" required autocomplete="off" autocapitalize="none" spellcheck="false">
                </label>
                @error('profile_slug')<strong role="alert">{{ $message }}</strong>@enderror
                <small>Use letters A-Z, numbers and hyphens. Previous links still work.</small>
                <button class="btn btn-outline-primary">Save profile link</button>
            </form>
            <div class="actions"><a class="text-link" href="{{ $slug ? route('talent.short', $slug) : route('talent.show', $account->id) }}">Public profile &nearr;</a><a class="text-link" href="{{ route('portfolio.edit') }}">Edit services and portfolio &nearr;</a></div>
        @endif
    </section>
    <section class="panel" id="password-settings">
        <h2>Change password</h2>
        <form class="form-grid" method="POST" action="{{ route('account.password') }}">@csrf @method('PATCH')
            <label>Current password<input class="form-control" type="password" name="current_password" required autocomplete="current-password"></label>
            <label>New password<input class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password"></label>
            <label>Confirm new password<input class="form-control" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label>
            <button class="btn btn-primary">Change password</button>
        </form>
    </section>
</div>
@include('marketplace.partials.display-settings')
@if(!in_array($account->role, ['admin', 'support'], true))
    <section class="section panel" id="analytics-settings">
        <h2>Analytics</h2>
        <p>Allow RAMZA to count visits and profile views on this browser. Search and matching work either way.</p>
        <p role="status" data-analytics-status></p>
        <div class="actions">
            <button type="button" class="btn btn-outline-primary" aria-controls="analytics-consent" data-cookie-settings>Change analytics preferences</button>
            <a class="text-link" href="{{ route('terms') }}#cookies">How cookies work</a>
        </div>
    </section>
@endif
<section class="section panel" id="device-settings">
    <h2>Other devices</h2>
    <p>You’ll stay signed in here and be signed out everywhere else.</p>
    <form class="form-grid" method="POST" action="{{ route('account.logout-others') }}">
        @csrf
        <label>Current password<input class="form-control" type="password" name="current_password" autocomplete="current-password" required></label>
        <button class="btn btn-outline-primary" type="submit">Sign out of other devices</button>
    </form>
</section>
<section class="section panel" id="time-settings">
    <h2>Date and time</h2>
    <form class="form-grid" method="POST" action="{{ route('account.timezone') }}">
        @csrf @method('PATCH')
        <label>Time zone
            <select class="form-select" name="timezone">
                <option value="">Automatic (device location settings)</option>
                @foreach(array_unique(array_filter([$account->timezone, ...DateTimeZone::listIdentifiers()])) as $zone)
                    <option value="{{ $zone }}" @selected(old('timezone', $account->timezone) === $zone)>{{ str_replace('_', ' ', $zone) }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-primary">Save time zone</button>
    </form>
</section>
<section class="section panel">
    <h2>Account data</h2>
    <div class="actions"><a class="text-link" href="{{ route('account-data.show') }}">Export data or request deletion &nearr;</a>
    @if($account->role !== 'admin')<button class="btn btn-outline-danger" type="button" data-open-dialog="delete-account">Delete account</button>@endif</div>
</section>
@if($account->role !== 'admin')
<dialog id="delete-account" class="terms-dialog" aria-labelledby="delete-account-heading">
    <div class="terms-dialog-header"><h2 id="delete-account-heading">Permanently delete account?</h2><form method="dialog"><button class="round-arrow" aria-label="Close account deletion">&times;</button></form></div>
    <div class="terms-dialog-body">
        <p>This action is permanent. Accounts linked to marketplace history need a deletion request.</p>
        <form class="form-grid" method="POST" action="{{ route('account.destroy') }}">@csrf @method('DELETE')
            <label>Current password<input class="form-control" type="password" name="current_password" required autocomplete="current-password"></label>
            <label class="choice"><input type="checkbox" name="confirmation" value="yes" required> I want to delete my account permanently.</label>
            <button class="btn btn-outline-danger">Confirm account deletion</button>
        </form>
    </div>
</dialog>
@endif
@endsection
