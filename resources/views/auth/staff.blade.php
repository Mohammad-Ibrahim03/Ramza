<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RAMZA | {{ ucfirst($portal) }} sign in</title>
    <link rel="stylesheet" href="{{ asset('css/staff-login.css') }}">
</head>
<body class="{{ $portal }}">
<main>
    <strong>RAMZA</strong>
    <h1>{{ $portal === 'admin' ? 'Administration' : 'Support desk' }}</h1>
    @if(isset($codes))
        <h2>Save your recovery codes</h2>
        <p>Store these offline, away from your phone. Each works once. A new set replaces the old one. You won’t see these again.</p>
        <div class="codes">@foreach($codes as $code)<code>{{ $code }}</code>@endforeach</div>
        <a class="continue" href="{{ $destination }}">I saved my codes. Continue</a>
    @elseif($pending ?? false)
        @if(isset($pending['secret']))
            <h2>Connect your authenticator</h2>
            <p>Scan this QR code in your authenticator or enter the setup key manually. Choose a time-based account.</p>
            <canvas hidden data-qr="otpauth://totp/RAMZA:{{ $portal }}-{{ substr($pending['id'], -6) }}?secret={{ $pending['secret'] }}&amp;issuer=RAMZA&amp;digits=6&amp;period=30" aria-label="Authenticator setup QR code"></canvas>
            <code>{{ $pending['secret'] }}</code>
            <script defer src="{{ asset('js/staff-qr.js') }}"></script>
        @else
            <h2>Two-step verification</h2>
            <p>{{ $pending['active'] ? 'Enter the six digits from your authenticator.' : 'Enter the private setup code from your system operator.' }} Lost your phone? Enter a recovery code to disconnect it and set up a new device.</p>
        @endif
        @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route($portal.'.authenticate') }}">
            @csrf
            <label>Verification code<input name="otp" type="text" autocomplete="one-time-code" maxlength="64" required autofocus @if(isset($pending['secret'])) inputmode="numeric" pattern="[0-9]{6}" @endif></label>
            <button>Verify</button>
            <button class="restart" name="restart" value="1" formnovalidate>Start over</button>
        </form>
    @else
    <p>Sign in with your {{ $portal }} account.</p>
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route($portal.'.authenticate') }}">
        @csrf
        <label>Email<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" required></label>
        <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
        <button>Sign in</button>
    </form>
    @endif
</main>
</body>
</html>
