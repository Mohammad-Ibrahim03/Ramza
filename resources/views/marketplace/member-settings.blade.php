@extends('layouts.app')
@section('title','Profile settings')
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/member.css', '?v=gallery12') }}">
@endpush
@section('content')
<div class="buyer-page">
<header class="panel workspace-banner"><p class="eyebrow">{{ $company?'Company':'Client' }}</p><h1>Profile settings</h1>
<p>Only share details you want others to see. Keep contact and payment information out of your bio.</p></header>
@php
    $displayName = $company?->company_name ?? $account->full_name;
    $portrait = $account->portraitUrl();
    $cover = $company ? $account->companyCoverUrl() : null;
@endphp
<form id="member-editor" class="buyer-column" method="post" action="{{ route('members.update') }}" enctype="multipart/form-data">
@csrf @method('PATCH')
@if($errors->any())<div class="panel" role="alert">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
<ul class="edit-menu" aria-label="Choose a section to edit" hidden>
    @foreach(['photos'=>'Photos','details'=>'Profile details'] + ($company ? ['links'=>'Address & links'] : []) + ['visibility'=>'Link & visibility'] as $key=>$title)
        <li><button type="button" aria-controls="edit-{{ $key }}">{{ $title }}</button></li>
    @endforeach
</ul>
<div class="editor-layout">
<div class="editor-fields">
<section id="edit-photos" class="panel form-grid">
    <header><h2>Photos</h2><p>Choose how people recognise you on RAMZA.</p></header>
    <div class="editor-images">
    @foreach(['cover'=>'Cover photo','avatar'=>$company?'Logo':'Profile photo'] as $field=>$label)
        @continue($field==='cover' && !$paid)
        <div>
            <strong>{{ $label }}</strong>
            <p>{{ $field==='cover'?'Use a wide photo up to 5 MB.':'Use a square image up to 3 MB.' }}</p>
            @include('marketplace.partials.member-picture')
            <div class="photo-tools">
                <label class="btn btn-primary">@include('layouts.partials.icon',['icon'=>'camera']) Change {{ $field==='cover'?'cover':($company?'logo':'photo') }}<input type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp"></label>
                @if(Storage::disk('local')->exists('account-'.$field.'s/'.$account->id))
                    <label class="btn btn-outline-danger"><input class="visually-hidden" type="checkbox" name="remove_{{ $field }}" value="1" autocomplete="off">
                        @include('layouts.partials.icon',['icon'=>'delete']) <span>Remove</span></label>
                @endif
            </div>
        </div>
    @endforeach
    </div>
    @if($paid)
        <fieldset class="cover-styles" @if($cover) hidden @endif>
            <legend>Cover style</legend>
            <div>
                @foreach(['classic','dusk','forest'] as $brand)
                    <label>
                        <input type="radio" name="brand" value="{{ $brand }}" @checked(old('brand',$details['brand'] ?? 'classic')===$brand)>
                        <span data-brand="{{ $brand }}"></span>{{ ucfirst($brand) }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <small>Visits count signed-in members once per session.</small>
    @elseif($company)
        <small>Company plans include a custom cover, cover styles and private visit counts.</small>
        @if($account->companyCoverUrl())<label><input type="checkbox" name="remove_cover" value="1"> Remove existing cover</label>@endif
    @endif
</section>
<section id="edit-details" class="panel form-grid">
    <header><h2>{{ $company ? 'About your business' : 'About you' }}</h2><p>The basics people look for first.</p></header>
    @if($company)
        <label>Your store or company name<input class="form-control" name="company_name" value="{{ old('company_name',$company->company_name) }}" maxlength="150" required></label>
        <label>Industry<input class="form-control" name="industry" maxlength="100" value="{{ old('industry',$company->industry) }}"></label>
        <label>Year founded<input class="form-control" type="number" min="1000" max="{{ date('Y') }}" name="founded" value="{{ old('founded',$details['founded'] ?? '') }}"></label>
        <label>Team size<select class="form-select" name="size"><option value="">Not shown</option>
            @foreach(['1','2–10','11–50','51–200','201–500','501+'] as $size)<option @selected(old('size',$details['size'] ?? '')==$size)>{{ $size }}</option>@endforeach
        </select></label>
    @else
        <label>Display name<input class="form-control" name="full_name" maxlength="150" required value="{{ old('full_name',$account->full_name) }}"></label>
    @endif

    <label>City<input name="city" class="form-control" maxlength="80" value="{{ old('city',$details['city'] ?? '') }}"></label>
    <label>Tell freelancers about {{ $company ? "your business" : "yourself" }}<textarea name="about" class="form-control" rows="5" maxlength="1200" dir="auto">{{ old('about',$details['about'] ?? '') }}</textarea><small id="bio-count"></small></label>
</section>

@if($company)
<section id="edit-links" class="panel form-grid">
    <header><h2>Where to find you</h2><p>Only add the address and links you want to share.</p></header>
    <label>Showroom address<input name="address" class="form-control" maxlength="180" value="{{ old('address',$details['address'] ?? '') }}"></label>
    <label>Website<input type="url" name="website" class="form-control" pattern="https://.+" placeholder="https://" maxlength="255" value="{{ old('website',$company->website) }}"></label>
    <label>LinkedIn<input type="url" name="linkedin" class="form-control" pattern="https://(www\.)?linkedin\.com/(company|in)/.+" maxlength="255" value="{{ old('linkedin',$details['linkedin'] ?? '') }}"></label>
    <label>Instagram<input type="url" name="instagram" class="form-control" maxlength="255" value="{{ old('instagram',$details['instagram'] ?? '') }}"></label>
</section>
@endif
<section id="edit-visibility" class="panel form-grid">
    <header><h2>Link and visibility</h2><p>Choose who can see your page and what appears on it.</p></header>
    <label>Profile link · /members/@<input class="form-control" name="member_slug" minlength="3" maxlength="64" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="{{ Str::slug($company?->company_name ?? $account->full_name) }}" value="{{ old('member_slug',$account->member_slug) }}"></label>
    <small>Use lowercase letters, numbers and single hyphens. A link is required for public access.</small>
    @foreach(['public'=>'Allow visitors without an account to see my profile, photos and feedback','contact'=>'Let freelancers start a conversation','show_work'=>'Show completed collaborations published by freelancers'] + ($company ? ['spending'=>'Show total value of completed projects before fees'] : []) as $field=>$label)
        <label class="buyer-option"><input type="checkbox" value="1" name="{{ $field }}" @checked(session()->hasOldInput() ? old($field) : ($details[$field] ?? false))>{{ $label }}</label>
    @endforeach
    <small>Turning off public access keeps the profile available to signed-in members. Existing chats stay open.</small>
</section>
</div>
<aside class="editor-side">
    <div class="panel">
        <p class="eyebrow">How it looks</p>
        <div class="editor-preview">
            @if($company) @include('marketplace.partials.member-picture',['field'=>'cover']) @endif
            @include('marketplace.partials.member-picture',['field'=>'avatar'])
            <h3 data-preview-name>{{ $displayName }}</h3>
            <small data-preview-meta></small>
            <p data-preview-about></p>
        </div>
    </div>
    <div class="panel"><strong>Need a hand?</strong><p>Our team can help you set up your page.</p><a class="text-link" href="{{ route('support.index') }}">Contact support ↗</a></div>
</aside>
</div>
<div class="editor-save"><span role="status">Save changes to update your page.</span><a class="btn btn-outline-primary" href="{{ route('account.member',$account) }}">Cancel</a><button class="btn btn-primary">Save changes</button></div>
</form>
<script src="{{ asset('js/member-editor.js?v=4') }}" defer data-errors="{{ json_encode($errors->keys()) }}"></script>
</div>
@endsection
