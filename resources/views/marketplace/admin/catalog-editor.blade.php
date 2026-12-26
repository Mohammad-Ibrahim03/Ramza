<section id="{{ $editorId }}" data-editor @if($errors->any() && (old('plan_editor') === $editorId || old('service_editor') === $editorId)) data-errors @endif>
    <h2 tabindex="-1">{{ $entry ? 'Edit' : 'Add' }} {{ $kind }}</h2>
    @if($isPlan)
        @include('marketplace.partials.plan-form', ['plan' => $entry])
    @else
        @include('marketplace.partials.service-form', ['service' => $entry])
    @endif
</section>
