@extends('layouts.app')

@section('title', 'Join as a freelancer')

@section('main-class', 'container page-content join-page')
@section('content')
<header class="page-heading"><p class="eyebrow">Talent applications</p><h1>Join as a Jordan-based professional</h1><p>Choose the application that matches your experience.</p></header>
@php($kind = old('kind', request('kind')))
@if(!in_array($kind, ['student','graduate'], true))
<div class="signup-grid">
    <a class="panel signup-card" href="{{ route('applications.create', ['kind' => 'student']) }}"><span aria-hidden="true">&#10023;</span><h2>Student application</h2><p>Apply with your CV and portfolio.</p></a>
    <a class="panel signup-card" href="{{ route('applications.create', ['kind' => 'graduate']) }}"><span aria-hidden="true">&#9734;</span><h2>Graduate application</h2><p>Upload your degree and receive a link to set up your account.</p></a>
</div>
@else
<a class="text-link page-back" href="{{ route('applications.create') }}">&larr; Change application type</a>
<div class="application-form">
    @if($kind === 'student')
    <section class="panel"><h2>Student application</h2><p>Submit your CV and a portfolio link. Our review target is 48 hours.</p>
        <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('applications.store') }}">@csrf
            <input type="hidden" name="kind" value="student">
            @include('marketplace.partials.application-fields')
            <label class="join-file">CV <small>Upload a PDF of your CV.</small><input class="form-control" type="file" name="cv" accept=".pdf" required></label>
            <label>Portfolio URL<input class="form-control" name="portfolio_url" type="url" pattern="https?://.+" maxlength="2048" required></label><button class="btn btn-primary">Submit student application</button>
        </form>
    </section>
    @else
    <section class="panel"><h2>Graduate application</h2><p>Submit your degree and any supporting certificates. After submission, check your email for a password setup link.</p>
        <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('applications.store') }}">@csrf
            <input type="hidden" name="kind" value="graduate">
            @include('marketplace.partials.application-fields')
            <label class="join-file">Degree <small>PDF, JPG or PNG</small><input class="form-control" type="file" name="degree" accept=".pdf,.jpg,.jpeg,.png" required></label>
            <label class="join-file">Certificates (optional) <small>You can select multiple files.</small><input class="form-control" type="file" name="certificates[]" accept=".pdf,.jpg,.jpeg,.png" multiple></label>
            <label>Portfolio URL (optional)<input class="form-control" name="portfolio_url" type="url"></label><button class="btn btn-primary">Submit graduate application</button>
        </form>
    </section>
    @endif
</div>
@endif
@endsection
