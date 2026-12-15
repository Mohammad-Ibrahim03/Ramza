@if($topics->isNotEmpty())
<label class="d-flex align-items-center gap-2 px-2 py-1">
    <span class="small text-nowrap">{{ $label }}</span>
    <select name="scope" class="form-select form-select-sm" required>
        <option value="new">New request</option>
        @foreach($topics as $topic)
            <option value="{{ $topic->id }}">{{ $topic->displayTitle() }} · {{ substr($topic->id, -6) }}</option>
        @endforeach
    </select>
</label>
@endif
