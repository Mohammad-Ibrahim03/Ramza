<header class="panel work-studio-hero"><div><a class="text-link page-back" href="{{ route(auth()->user()->role === 'support' ? 'admin.operations' : 'admin.section', ['section' => 'applications', 'application_status' => $application->status]) }}">&larr; Application queue</a><h1>{{ $application->applicant_name }}</h1><p>{{ ucfirst($application->kind) }} application</p></div><span class="pill">{{ ucfirst($application->status) }}</span></header>
<section class="panel section"><h2>Application details</h2>
    <p>{{ $application->applicant_email }} · {{ ucfirst($application->kind) }} · {{ ucfirst($application->status) }}</p>
    <dl class="contract-details">
        <div><dt>Application reference</dt><dd><code>{{ $application->id }}</code></dd></div>
        <div><dt>Submitted</dt><dd>@include('layouts.partials.local-time', ['value' => $application->submitted_at])</dd></div>
        <div><dt>Review deadline</dt><dd>@include('layouts.partials.local-time', ['value' => $application->due_at])</dd></div>
        @if($application->decided_at)<div><dt>Decision recorded</dt><dd>@include('layouts.partials.local-time', ['value' => $application->decided_at])</dd></div>@endif
        @if($application->user_id)<div><dt>Linked account reference</dt><dd><code>{{ $application->user_id }}</code></dd></div>@endif
    </dl>
    @if($application->reject_reason && $application->status === 'rejected')<p>{{ $application->reject_reason }}</p>@endif
    @if($application->status === 'approved' && !$application->decided_by && $application->kind === 'graduate')
        <p>Account approved automatically. Uploaded credentials remain available for inspection.</p>
    @endif
    <div class="actions">
        @if($application->portfolio_url)<a href="{{ $application->portfolio_url }}" rel="noreferrer">View portfolio</a>@endif
        @if($application->cv_url)<a href="{{ URL::temporarySignedRoute('admin.applications.document', now()->addMinutes(10), [$application, 'cv']) }}">Download CV</a>@endif
        @foreach($application->documents as $index => $document)<a href="{{ URL::temporarySignedRoute('admin.applications.document', now()->addMinutes(10), [$application, $index]) }}">Download {{ $document['type'] }}</a>@endforeach
    </div>
    @foreach($application->ai_result['findings'] ?? [] as $finding)<p>{{ $finding }}</p>@endforeach
    @if(auth()->user()->role === 'support' && $application->status === 'pending')
    <form method="POST" class="form-grid" action="{{ route('admin.applications.decide', $application) }}">@csrf
        <label>Decision<select class="form-select" name="decision"><option value="approved">Approve</option><option value="rejected">Reject</option></select></label>
        <label>Reason for rejection<textarea class="form-control" name="reason"></textarea></label><button class="btn btn-primary">Record decision</button>
    </form>@endif
    @if(auth()->user()->role === 'support' && $application->status === 'approved' && $application->user_id)
        <h3>Password setup</h3>
        <p>The applicant sets their own password using a time-limited link sent to their application email.</p>
        <form method="POST" action="{{ route('admin.applications.password-setup', $application) }}">@csrf
            <button class="btn btn-outline-primary">Resend password setup link</button>
        </form>
    @endif
</section>
