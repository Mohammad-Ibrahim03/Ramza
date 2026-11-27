<label>{{ $label }}
    <select class="form-select" name="{{ $field }}">
        @foreach($options as $option => $text)
            <option value="{{ $option }}" @selected((string) request($field, $default ?? '') === (string) $option)>{{ $text }}</option>
        @endforeach
    </select>
</label>
