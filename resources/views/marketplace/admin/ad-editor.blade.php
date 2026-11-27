<dialog class="operation-dialog admin-catalog-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title"
    @if($errors->any() && old('editor') === $dialogId) data-auto-dialog @endif>
    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
    <h3 id="{{ $dialogId }}-title">{{ $ad ? 'Edit ad' : 'Add ad' }}</h3>
    <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('admin.ads.save', $ad) }}">@csrf
        @php($reopened = old('editor') === $dialogId)
        <input type="hidden" name="editor" value="{{ $dialogId }}">
        @if($reopened && $errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        <label>Title<input class="form-control" name="title" value="{{ $reopened ? old('title') : $ad?->title }}" maxlength="140" required></label>
        <label>Sponsor<input class="form-control" name="sponsor_name" value="{{ $reopened ? old('sponsor_name') : $ad?->sponsor_name }}" maxlength="120" required></label>
        <label>Category<input class="form-control" name="category" value="{{ $reopened ? old('category') : $ad?->category }}" maxlength="70" required></label>
        <label>Destination (HTTPS)<input class="form-control" type="url" name="target_url" value="{{ $reopened ? old('target_url') : $ad?->target_url }}" required></label>
        <label>Image (optional)<input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <label>Display position<input class="form-control" type="number" name="sort_order" min="0" max="65535" value="{{ $reopened ? old('sort_order') : ($ad?->sort_order ?? 0) }}" required></label>
        @php($zone = \App\Support\LocalTime::zone(request()))
        <label>Start (local time, optional)<input class="form-control" type="datetime-local" name="starts_at" value="{{ $reopened ? old('starts_at') : $ad?->starts_at?->copy()->setTimezone($zone)->format('Y-m-d\TH:i') }}"></label>
        <label>End (local time, optional)<input class="form-control" type="datetime-local" name="ends_at" value="{{ $reopened ? old('ends_at') : $ad?->ends_at?->copy()->setTimezone($zone)->format('Y-m-d\TH:i') }}"></label>
        <button class="btn btn-primary">Save ad</button>
    </form>
</dialog>
