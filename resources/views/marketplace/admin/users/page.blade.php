@extends('layouts.app')
@section('title', 'Users')
@section('admin-glass', '1')
@section('content')
<div class="admin-console">
    @include('marketplace.admin.navigation')
    <div class="admin-section-body">
        @include('marketplace.admin.topbar')
        @include('layouts.partials.feedback')
        @include('marketplace.admin.users.'.$screen)
    </div>
</div>
@endsection
