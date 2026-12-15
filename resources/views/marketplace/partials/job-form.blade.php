@push('styles')
<link rel="stylesheet" href="{{ asset('css/job-editor.css') }}?v=2">
@endpush
@php
    $dialog = $openingJob ? 'edit-opening' : 'post-job';
    $values = $openingJob ? $fields : [];
    $blocks = [
        'Job opening' => [
            'title' => ['Job title', 150, 'Product photographer', true],
            'location' => ['Location', 150, 'Amman'],
            'arrangement' => ['Work setup', 100, 'On site, half-day shoot'],
        ],
        'Overview' => ['overview' => ['Project overview', 6000, 'Describe the project and its goal.']],
        'Deliverables' => ['deliverables' => ['One deliverable per line', 6000, '18 retouched product photos']],
        'Requirements' => [
            'requirements' => ['You bring', 6000, 'Skills and availability'],
            'provided' => ['We provide', 6000, 'Products, props and location'],
        ],
        'Schedule and budget' => [
            'milestone' => ['First milestone', 250, 'First selects within 3 days'],
            'delivery' => ['Final delivery', 250, 'Within 10 days'],
            'revisions' => ['Revision rounds', 0, '1'],
            'budget' => ['Fixed budget (USD)', 0, '850.00'],
            'budget_note' => ['Budget details', 250, 'Editing included', true],
            'schedule' => ['Additional schedule details', 6000, 'Other dates or constraints'],
        ],
        'How to apply' => [
            'steps' => ['One step per line', 6000, 'Share two relevant projects'],
            'note' => ['Application note', 6000, 'No unpaid sample required.'],
        ],
    ];
@endphp
<dialog class="terms-dialog glass-surface job-editor" id="{{ $dialog }}" aria-labelledby="{{ $dialog }}-heading" @if($errors->any()) data-auto-dialog @endif>
    <div class="terms-dialog-header">
        <h2 id="{{ $dialog }}-heading">{{ $openingJob ? 'Edit opening' : 'Post an opening' }}</h2>
        <form method="dialog"><button class="round-arrow" aria-label="Close job form">&times;</button></form>
    </div>
    <form class="terms-dialog-body form-grid" method="POST" action="{{ $openingJob ? route('jobs.update', $openingJob) : route('jobs.store') }}">
        @csrf
        @if($openingJob) @method('PATCH') @endif
        <small>Only the job title and overview are required. Empty sections stay hidden.</small>
        @foreach($blocks as $heading => $inputs)
            <fieldset>
                <legend>{{ $heading }}</legend>
                @foreach($inputs as $name => $spec)
                    @php
                        [$label, $limit, $hint] = $spec;
                        $required = in_array($name, ['title','overview']);
                        $value = old($name, $values[$name] ?? '');
                    @endphp
                    <label @class(['wide' => count($inputs) === 1 || ($spec[3] ?? false)])>
                        {{ $label }}{{ $required ? ' *' : '' }}
                        @if($limit === 6000)
                            <textarea class="form-control" rows="3" name="{{ $name }}" maxlength="{{ $limit }}" placeholder="{{ $hint }}" @required($required)>{{ $value }}</textarea>
                        @elseif($limit)
                            <input class="form-control" name="{{ $name }}" maxlength="{{ $limit }}" value="{{ $value }}" placeholder="{{ $hint }}" @required($required)>
                        @else
                            <input class="form-control" type="number" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $hint }}"
                                @if($name === 'budget') min="0.01" max="99999999.99" step="0.01" @else min="0" max="999" step="1" @endif>
                        @endif
                        @error($name)<small role="alert">{{ $message }}</small>@enderror
                    </label>
                @endforeach
            </fieldset>
        @endforeach
        <button class="btn btn-primary">{{ $openingJob ? 'Save changes' : 'Post job' }}</button>
    </form>
</dialog>
