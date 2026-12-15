<section id="support-inbox" class="panel section"><h2>Support conversations</h2>
    <form class="record-filters" method="GET" action="{{ route($supportRoute ?? 'support.index') }}">
        @if($project)<input type="hidden" name="project" value="{{ $project->id }}">@endif
        @include('marketplace.partials.filter-select', ['label' => 'Status', 'field' => 'ticket_status', 'options' => ['' => 'All statuses', 'open' => 'Open', 'in_review' => 'In review', 'resolved' => 'Resolved']])
        <noscript><button class="btn btn-primary">Apply filter</button></noscript>
    </form>
    <ul class="workspace-list support-conversations-grid">
        @forelse($tickets as $entry)
            <li><a class="text-link" href="{{ route($ticketRoute ?? 'tickets.show', $entry) }}">{{ $entry->project->proposal->displayTitle() }} &nearr;</a>
                <small>Ticket {{ strtoupper(substr($entry->id, 0, 8)) }} &middot; {{ Str::headline($entry->status) }} &middot; @include('layouts.partials.local-time', ['value' => $entry->opened_at])</small>
                @if(auth()->user()->role === 'support' && $entry->status !== 'resolved' && $entry->resolve_by)
                    <small>Resolution due @include('layouts.partials.local-time', ['value'=>$entry->resolve_by])</small>
                @endif
                <small>Client {{ $entry->project->client->full_name }} &middot; Freelancer {{ $entry->project->freelancer->full_name }}</small>
            </li>
        @empty <li class="support-conversations-empty">No support tickets yet.</li> @endforelse
    </ul>
    {{ $tickets->links() }}
    <div class="actions">@if(auth()->user()->role !== 'support')<a class="text-link" href="{{ auth()->user()->role === 'admin' ? route('admin.section', 'projects') : route('home') }}">Go to projects</a>@endif<a class="text-link" href="{{ route('terms') }}" data-terms-open>Read project terms</a></div>
</section>
