<dialog class="operation-dialog admin-catalog-dialog" id="{{ $editorId }}" aria-label="{{ $entry ? 'Edit' : 'Add' }} {{ $kind }}">
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    @if($isPlan)
        @include('marketplace.partials.plan-form', ['plan' => $entry])
    @else
        @include('marketplace.partials.service-form', ['service' => $entry])
    @endif
</dialog>
