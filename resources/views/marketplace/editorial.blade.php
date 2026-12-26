<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>RAMZA — Independent creatives in Jordan</title>
    <link rel="stylesheet" href="/studio/design.css">
    <link rel="preload" href="/demo-media/ibrahim-amman.webp" as="image">
    <script type="module" src="/studio/index.js"></script>
</head>
<body>
    <div id="studio" data-entry="{{ auth()->check() ? route('home') : route('login') }}"
        data-label="{{ auth()->check() ? 'Workspace' : 'Log in' }}"
        data-contact="{{ config('marketplace.contact_email') }}"></div>
    <noscript><h1>Hire creative talent in Jordan</h1><a href="{{ route('talent.index') }}">Find talent</a></noscript>
</body>
</html>
