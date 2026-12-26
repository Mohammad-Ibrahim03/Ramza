@php
    $profileLink = match ($viewer->role) {
        'freelancer' => \App\Support\ProfileUrl::to($viewer->id),
        'client' => route('account.member', $viewer),
        default => route('account.show'),
    };
@endphp
<a href="{{ $profileLink }}">@include('layouts.partials.icon', ['icon' => 'profile']) Profile</a>
