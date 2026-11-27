<dl class="support-references">
    <div><dt>Project reference</dt><dd><code>{{ $project->id }}</code></dd></div>
    @if($ticket)<div><dt>Ticket reference</dt><dd><code>{{ $ticket->id }}</code></dd></div>
    <div><dt>Opened on</dt><dd>@include('layouts.partials.local-time', ['value' => $ticket->opened_at])</dd></div>@endif
</dl>
