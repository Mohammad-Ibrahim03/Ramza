<div class="d-grid gap-2" data-signup-code="{{ route('signup.code') }}">
    <div class="d-flex flex-wrap gap-2 align-items-end">
        <label class="flex-grow-1">Email verification code
            <input class="form-control" name="signup_otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="6 digits" data-no-draft required>
        </label>
        <button class="btn btn-outline-primary" type="button">Send code</button>
    </div>
    <small role="status">Request a code before submitting. It expires in 10 minutes.</small>
</div>
@once
    <script defer src="{{ asset('js/signup-code.js') }}"></script>
@endonce
