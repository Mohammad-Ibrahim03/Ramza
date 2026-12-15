<section class="panel" id="profile-details">
    <h2>Profile and CV</h2>
    @php
        $fields = [
            'headline' => ['Headline', $profile->headline, 150],
            'city' => ['City', $profile->city, 100],
            'bio' => ['Bio', $profile->bio, 4000],
            'skills' => ['Skills', implode(', ', $profile->skills ?? []), 1000],
            'portfolio_layout' => ['Portfolio layout', $profile->portfolio_layout === 'mosaic' ? 'mosaic' : 'grid', null],
            'cv' => ['CV', $profile->cv_url ? ($profile->public_cv ? 'Uploaded · Public' : 'Uploaded · Private') : 'No CV uploaded', null],
        ];
    @endphp
    <dl class="profile-edit-fields">
        @foreach($fields as $field => [$label, $value, $limit])
            <div>
                <dt>{{ $label }}</dt><dd>{{ filled($value) ? $value : 'Not set' }}</dd>
                <div class="actions">
                    <button type="button" class="btn btn-outline-primary" data-open-dialog="field-{{ $field }}" aria-label="Edit {{ $label }}">@include('layouts.partials.icon', ['icon' => 'edit']) Edit</button>
                    @if($field === 'cv' && $profile->cv_url)
                        @include('marketplace.partials.delete-entry', ['dialogId'=>'remove-cv', 'entryLabel'=>'profile CV', 'deleteUrl'=>route('portfolio.cv.remove'), 'withIcon'=>true, 'deleteHint'=>'Earlier job applications keep their own copies.'])
                    @endif
                </div>
                <dialog class="operation-dialog" id="field-{{ $field }}" aria-labelledby="heading-{{ $field }}" @if($errors->has($field)) data-auto-dialog @endif>
                    <form method="dialog" class="dialog-close"><button class="btn btn-outline-primary" aria-label="Close">&times;</button></form>
                    <h3 id="heading-{{ $field }}">Edit {{ $label }}</h3>
                    <form class="form-grid" method="POST" enctype="multipart/form-data" action="{{ route('portfolio.update') }}">@csrf @method('PATCH')
                        @if($field === 'cv')
                            <label>Replace CV (PDF)<input class="form-control" type="file" name="cv" accept=".pdf"></label>
                            <input type="hidden" name="public_cv" value="0">
                            <label class="choice"><input type="checkbox" name="public_cv" value="1" @checked($profile->public_cv)> Publish my CV</label>
                        @elseif($field === 'portfolio_layout')
                            <label>{{ $label }}<select class="form-select" name="{{ $field }}">
                                @foreach(['mosaic', 'grid'] as $layout)<option value="{{ $layout }}" @selected($value === $layout)>{{ ucfirst($layout) }}</option>@endforeach
                            </select></label>
                        @elseif($field === 'bio')
                            <label>{{ $label }}<textarea class="form-control" name="{{ $field }}" maxlength="{{ $limit }}" rows="5">{{ old($field, $value) }}</textarea></label>
                        @else
                            <label>{{ $label }}<input class="form-control" name="{{ $field }}" maxlength="{{ $limit }}" value="{{ old($field, $value) }}"></label>
                        @endif
                        <button class="btn btn-primary">Save {{ $label }}</button>
                    </form>
                </dialog>
            </div>
        @endforeach
    </dl>
</section>
