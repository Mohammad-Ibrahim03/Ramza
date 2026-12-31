@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-proof.css', '?v=6') }}">
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/project-final.css') }}">
@endpush
@php
    $proposal = $project->proposal;
    $invoice = $proposal->invoice;
    $participants = collect([$project->client, $project->freelancer])->keyBy('id');
    $files = $deliverables->getCollection();
    $versionCount = $deliverables->total();
    $canDownload = false;
@endphp
<div class="project-desk">
    <a class="text-link page-back" href="{{ auth()->user()->role === 'support' ? route('admin.support.index') : route('admin.section', 'projects') }}">&larr; Back</a>
    @include('marketplace.partials.project-heading')
    @include('marketplace.partials.project-record', ['staffView' => true])
</div>
