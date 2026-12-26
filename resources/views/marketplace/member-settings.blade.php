@extends('layouts.app')
@section('title','Profile settings')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/member.css') }}">
@endpush
@section('content')
<div class="buyer-page">
<header class="panel workspace-banner"><p class="eyebrow">{{ $company?'Company':'Client' }}</p><h1>Profile settings</h1>
<p>Only share details you want others to see. Keep contact and payment information out of your bio.</p></header>
<form class="buyer-column" method="post" action="{{ route('members.update') }}" enctype="multipart/form-data">
@csrf @method('PATCH')
@if($errors->any())<div class="panel" role="alert">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
<div class="buyer-layout">
<section class="panel form-grid">
    <h2>Profile details</h2>
    @if($company)
        <label>Company name<input class="form-control" name="company_name" value="{{ old('company_name',$company->company_name) }}" maxlength="150" required></label>
        <label>Industry<input class="form-control" name="industry" maxlength="100" value="{{ old('industry',$company->industry) }}"></label>
        <label>Year founded<input class="form-control" type="number" min="1000" max="{{ date('Y') }}" name="founded" value="{{ old('founded',$details['founded'] ?? '') }}"></label>
        <label>Team size<select class="form-select" name="size"><option value="">Not shown</option>
            @foreach(['1','2–10','11–50','51–200','201–500','501+'] as $size)<option @selected(old('size',$details['size'] ?? '')==$size)>{{ $size }}</option>@endforeach
        </select></label>
        <label>Website<input type="url" name="website" class="form-control" pattern="https://.+" placeholder="https://" maxlength="255" value="{{ old('website',$company->website) }}"></label>
        <label>LinkedIn<input type="url" name="linkedin" class="form-control" pattern="https://(www\.)?linkedin\.com/(company|in)/.+" maxlength="255" value="{{ old('linkedin',$details['linkedin'] ?? '') }}"></label>
    @else
        <label>Display name<input class="form-control" name="full_name" maxlength="150" required value="{{ old('full_name',$account->full_name) }}"></label>
    @endif
    @if($company)
    <label>Showroom address<input name="address" class="form-control" maxlength="180" value="{{ old('address',$details['address'] ?? '') }}"></label>
    <label>Instagram<input type="url" name="instagram" class="form-control" maxlength="255" value="{{ old('instagram',$details['instagram'] ?? '') }}"></label>
    @endif
    <label>City<input name="city" class="form-control" maxlength="80" value="{{ old('city',$details['city'] ?? '') }}"></label>
    <label>About<textarea name="about" class="form-control" rows="5" maxlength="1200" dir="auto">{{ old('about',$details['about'] ?? '') }}</textarea></label>
</section>
<div class="buyer-column">
<section class="panel form-grid">
    <h2>{{ $company?'Company branding':'Profile photo' }}</h2>
    @include('marketplace.partials.profile-images',['allowCover'=>$paid])
    @if($paid)
        <label>Cover style<select name="brand" class="form-select">
            @foreach(['classic','dusk','forest'] as $brand)<option value="{{ $brand }}" @selected(old('brand',$details['brand'] ?? 'classic')===$brand)>{{ ucfirst($brand) }}</option>@endforeach
        </select></label><small>Shown when you have no cover photo. Visits count signed-in members once per session.</small>
    @elseif($company)
        <small>Company plans include a custom cover, cover styles and private visit counts.</small>
        @if($account->companyCoverUrl())<label><input type="checkbox" name="remove_cover" value="1"> Remove existing cover</label>@endif
    @endif
</section>
<section class="panel form-grid">
    <h2>Link and visibility</h2>
    <label>Profile link · /members/@<input class="form-control" name="member_slug" minlength="3" maxlength="64" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="{{ Str::slug($company?->company_name ?? $account->full_name) }}" value="{{ old('member_slug',$account->member_slug) }}"></label>
    <small>Use lowercase letters, numbers and single hyphens. A link is required for public access.</small>
    @foreach(['public'=>'Allow visitors without an account to see my profile, photos and feedback','contact'=>'Let freelancers start a conversation','show_work'=>'Show completed collaborations published by freelancers'] + ($company ? ['spending'=>'Show total value of completed projects before fees'] : []) as $field=>$label)
        <label class="buyer-option"><input type="checkbox" value="1" name="{{ $field }}" @checked(session()->hasOldInput() ? old($field) : ($details[$field] ?? false))>{{ $label }}</label>
    @endforeach
    <small>Turning off public access keeps the profile available to signed-in members. Existing chats stay open.</small>
</section>
</div>
</div>
<div class="actions"><button class="btn btn-primary">Save profile</button><a class="btn btn-outline-primary" href="{{ route('account.member',$account) }}">Cancel</a></div>
</form>
</div>
@endsection
