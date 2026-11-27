@component('marketplace.profile.edit-section', ['id' => 'edit-profile-overview', 'title' => 'Edit overview', 'action' => route('portfolio.update')])
    <label>Name<input class="form-control" name="full_name" value="{{ old('full_name', $user->full_name) }}" maxlength="150" required></label>
    <label>Headline<input class="form-control" name="headline" value="{{ old('headline', $profile->headline) }}" maxlength="150"></label>
    <label>City<input class="form-control" name="city" value="{{ old('city', $profile->city) }}" maxlength="100"></label>
    <label>Replace profile photo<input class="form-control" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label>
    <label>Replace cover<input class="form-control" type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
    <label>{{ $profile->cv_url ? 'Replace' : 'Upload' }} CV (PDF)<input class="form-control" type="file" name="cv" accept=".pdf,application/pdf"></label>
    <input type="hidden" name="public_cv" value="0">
    <label class="choice"><input type="checkbox" name="public_cv" value="1" @checked((bool) old('public_cv', $profile->public_cv))> Publish my CV</label>
@endcomponent
