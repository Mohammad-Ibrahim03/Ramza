<label>Full name<input class="form-control" name="applicant_name" maxlength="255" autocomplete="name" value="{{ old('applicant_name') }}" required></label>
<label>Email<input class="form-control" name="applicant_email" type="email" maxlength="255" autocomplete="email" value="{{ old('applicant_email') }}" required></label>
@include('auth.signup-code')
