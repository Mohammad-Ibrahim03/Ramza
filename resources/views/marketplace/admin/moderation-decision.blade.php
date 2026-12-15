@if($decision = $case->moderationDecision)
    <p>Decision recorded @include('layouts.partials.local-time', ['value' => $decision->decided_at])</p>
    @if($decision->note)<p class="message">{{ $decision->note }}</p>@endif
@endif
@if($privacy || auth()->user()->role === 'support')
<button class="btn btn-outline-primary" type="button" data-open-dialog="moderation-case-{{ $case->id }}">Record decision</button>
<dialog class="operation-dialog" id="moderation-case-{{ $case->id }}" aria-labelledby="moderation-title-{{ $case->id }}">
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    <h3 id="moderation-title-{{ $case->id }}">{{ $privacy ? 'Update deletion request' : 'Resolve review report' }}</h3>
    @if($privacy)<p>Status updates notify the account owner. Permanent deletion removes the account and sends a confirmation email. Accounts linked to retained records require review.</p>@endif
    <form class="form-grid" method="POST" action="{{ route('admin.moderation.decide', $case) }}"
        @if($privacy) data-confirm-action="Permanently delete this account?" data-confirm-decision="deleted" @endif>@csrf
        <label>Decision<select class="form-select" name="decision" required>
            <option value="">Choose a decision</option>
            @foreach($actions as $value => $label)<option value="{{ $value }}">{{ $value === 'deleted' ? 'Permanently delete account' : $label }}</option>@endforeach
        </select></label>
        <label>{{ $privacy ? 'Note visible to the requester' : 'Moderator note (optional)' }}
            <textarea class="form-control" name="note" maxlength="1000" rows="3" @required($privacy)></textarea>
        </label>
        @if($privacy)
            <label class="choice"><input type="checkbox" name="confirmation" value="1"> I confirm permanent deletion if I selected that decision.</label>
        @endif
        <button class="btn btn-primary">Save decision</button>
    </form>
</dialog>

@endif
