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
    <p>Sign in with your {{ $portal }} account.</p>
    @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route($portal.'.authenticate') }}">
        @csrf
        <label>Email<input name="email" type="email" autocomplete="username" value="{{ old('email') }}" required></label>
        <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
        <button>Sign in</button>
    </form>
</main>
</body>
</html>
