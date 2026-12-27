<!doctype html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="{{ asset('js/theme.js') }}?v=site-wave-1"></script>
    <title>@yield('heading') | RAMZA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/ramza-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/sanaa.css') }}?v=content-motion">
    <link rel="stylesheet" href="{{ asset('css/marketplace.css') }}?v=transparent-wordmark">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v=site-wave-1">
    <link rel="stylesheet" href="{{ asset('css/error-pages.css') }}?v=aligned2">
</head>
<body class="ramza-error">
    <main class="panel error-card" id="main" aria-labelledby="error-heading">
        <a href="{{ route('landing') }}" class="brand" aria-label="RAMZA home">@include('layouts.partials.brand-logo')</a>
        <p class="error-code">@yield('code')</p>
        <h1 id="error-heading">@yield('heading')</h1>
        <p>@yield('explanation')</p>
        <div class="error-links">
            <a href="{{ route('landing') }}">Back to home</a>
            <a href="{{ route('talent.index') }}">Find talent &nearr;</a>
        </div>
    </main>
</body>
</html>
