<p class="admin-description">Review account deletion requests. Updating a request notifies the account owner.</p>
<section class="section panel"><h2>Data deletion requests</h2>
    @forelse($deletionRequests as $entry)
        <article class="moderation-case">
            <div class="section-head"><h3>{{ $entry->actor?->full_name ?? 'Account request' }}</h3><span class="pill">{{ $entry->actor ? ($entry->moderationDecision?->label() ?? 'Pending') : 'Account removed' }}</span></div>
            <p>{{ $entry->actor?->email ?? $entry->entity_id }} · @include('layouts.partials.local-time', ['value' => $entry->created_at])</p>
            @if($entry->actor)
                @include('marketplace.admin.moderation-decision', ['case' => $entry, 'actions' => \App\Models\ModerationDecision::DELETION_ACTIONS, 'privacy' => true])
            @else
                <p>The account has been removed.</p>
            @endif
        </article>
    @empty <p>No account deletion requests.</p> @endforelse
    {{ $deletionRequests->links() }}
</section>
