@extends('layouts.app')
@section('title', 'Add portfolio work')
@section('content')
<div class="work-create">
    <header class="panel workspace-banner">
        <h1>Add portfolio work</h1>
        <a class="text-link page-back" href="{{ route('portfolio.edit') }}#portfolio">&larr; Portfolio library</a>
    </header>
    @include('marketplace.partials.freelancer-page-stats')
    @include('marketplace.work.upload')
</div>
@endsection
