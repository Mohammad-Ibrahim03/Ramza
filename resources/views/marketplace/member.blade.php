@extends('layouts.app')
@section('title', $company?->company_name ?? $account->full_name)
@section('content')
@if(auth()->id() === $account->id)
    @component('marketplace.partials.account-cover', ['account' => $account, 'company' => $company])
        @slot('editor')
            @component('marketplace.profile.edit-section', ['id' => 'edit-profile-company', 'title' => 'Edit profile', 'action' => route('account.update')])
                <label>Name<input class="form-control" name="full_name" value="{{ old('full_name', $account->full_name) }}" maxlength="150" required></label>
                @if($company)<label>Company name<input class="form-control" name="company_name" value="{{ old('company_name', $company->company_name) }}" maxlength="150" required></label>@endif
                <label>Replace profile photo<input class="form-control" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label>
                @if($company)<label>Replace cover<input class="form-control" type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>@endif
            @endcomponent
        @endslot
    @endcomponent
@else
    @include('marketplace.partials.account-cover')
@endif
@endsection
