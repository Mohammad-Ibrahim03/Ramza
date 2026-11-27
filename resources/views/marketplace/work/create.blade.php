@extends('layouts.app')
@section('title', 'Add portfolio work')
@section('content')
<div class="work-create">
    <a class="text-link page-back" href="{{ route('portfolio.edit') }}#portfolio">&larr; Portfolio library</a>
    @include('marketplace.work.upload')
</div>
@endsection
