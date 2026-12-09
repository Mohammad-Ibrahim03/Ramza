<section class="panel profile-bio" aria-labelledby="profile-about">
    <div class="section-head"><h2 id="profile-about">About</h2>
        @if($isOwner)
            @component('marketplace.profile.edit-section', ['id' => 'edit-profile-about', 'title' => 'Edit about', 'action' => route('portfolio.update')])
                <label>Bio<textarea class="form-control" name="bio" rows="5" maxlength="4000">{{ old('bio', $profile->bio) }}</textarea></label>
                <label>Skills<input class="form-control" name="skills" maxlength="1000" value="{{ old('skills', implode(', ', $profile->skills ?? [])) }}" aria-describedby="profile-skills-help"></label>
                <small id="profile-skills-help">Enter skills in the order you want them displayed, separated by commas.</small>
                <label>Education<input class="form-control" name="university" maxlength="191" value="{{ old('university', $profile->university) }}"></label>
            @endcomponent
        @endif
    </div>
    <p>{{ $profile->bio ?: 'This freelancer has not added a bio yet.' }}</p>
    @if($profile->skills)
        <h3>Skills</h3><div class="actions">@foreach($profile->skills as $skill)<span class="pill">{{ $skill }}</span>@endforeach</div>
    @endif
    @if($profile->university)<p>Education: {{ $profile->university }}</p>@endif
</section>
