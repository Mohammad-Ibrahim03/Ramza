@extends('layouts.app')
@section('title', $company->reviewer)
@push('styles')
    <link rel="stylesheet" href="/css/ramza-preview.css?v=studio11">
@endpush
@section('content')
<section class="container py-5">
    <a class="text-link" href="{{ route('landing') }}#client-notes">← What clients say</a>
    <div class="panel p-4 mt-4">
        <div class="client-identity">
            @if($company->picture)
                <img src="{{ $company->picture }}" alt="">
            @else
                <span class="client-monogram" style="--hue:{{ crc32($company->reviewer) % 360 }}" aria-hidden="true">{{ str($company->reviewer)->explode(' ')->filter()->take(2)->map(fn($word)=>mb_substr($word,0,1))->implode('') }}</span>
            @endif
            <small>RAMZA client</small>
            <h1 class="h3 m-0">{{ $company->reviewer }}</h1>
        </div>
        <h2 class="h5 mt-5">Featured feedback from {{ $company->reviewer }}</h2>
        @foreach($published as $review)
            <blockquote class="border-top py-3 mb-0"><span class="client-stars" aria-label="5 stars">★★★★★</span><p dir="auto">{{ $review->comment }}</p></blockquote>
        @endforeach
        <a class="btn btn-primary" href="{{ route('login') }}">Log in to see the full profile</a>
    </div>
</section>
@endsection
