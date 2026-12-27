@extends('layouts.app')
@section('title', 'Review delivery')
@section('content')
    <header class="panel workspace-banner">
        <a class="text-link page-back" href="{{ route('projects.show', $project) }}">&larr; Back to project</a>
        <h1>Review delivery</h1>
        <p>{{ $proposal->displayTitle() }} · Version {{ $delivery->version }}</p>
    </header>
    <div class="workspace-grid">
        <section class="panel">
            <h2>Agreed requirements</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th scope="col">Requirement</th><th scope="col">Suggested file</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr><td>{{ $row['task'] }}</td><td>{{ $row['file'] ?? '—' }}</td>
                                <td><span class="pill">{{ $row['exact'] ? 'Exact filename' : ($row['file'] ? 'Suggested match' : 'Needs review') }}</span></td></tr>
                        @empty
                            <tr><td colspan="3">No agreed requirements were recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <aside class="panel">
            <h2>AI review</h2>
            @if($aiResponded || $exactCount)
                <p><strong>{{ $suggestedCount }} of {{ $rows->count() }}</strong> requirements have a match. @if($exactCount){{ $exactCount }} matched by filename locally. @endif</p>
                <p>Review the files yourself before accepting the delivery.</p>
            @elseif($analysisRequested)
                <p>AI suggestions are unavailable for this review. Compare the available files with the agreed requirements.</p>
            @endif
            @if(!$canAnalyze)
                <a class="text-link" href="{{ route('subscriptions.index') }}">Unlock AI file matching with Hire or Agency</a>
            @elseif($files && $rows->isNotEmpty() && !$aiResponded && $exactCount < $rows->count())
                <form method="POST" action="{{ route('projects.delivery-review.analyze', $project) }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-primary">Suggest file matches</button>
                    <small class="d-block text-muted mt-2">Gemini receives only selected work keywords and format labels. File names and contents stay on RAMZA.</small>
                </form>
            @endif
            @if($limited)<p class="text-muted">The file inventory or automatic review may be incomplete.</p>@endif
            <h3>Available file names</h3>
            <ul>
                @forelse($files as $file)
                    <li class="text-break">{{ $file }}
                        @if(in_array($file, $transparentFiles, true))<span class="pill badge-verified">Transparent pixels verified</span>@endif
                    </li>
                @empty<li>No readable file inventory.</li>@endforelse
            </ul>
        </aside>
    </div>
    <div class="panel section actions">
        <a class="btn btn-outline-primary" href="{{ route('conversations.show', $proposal->conversation_id) }}">Discuss changes</a>
        @if($project->status === 'awaiting_final_payment')
            <a class="btn btn-primary" href="{{ route('projects.show', $project) }}#project-invoice">Continue to final payment</a>
        @endif
    </div>
@endsection
