@php
    $seo = \App\Support\PageMetadata::build($__env->yieldContent('title', 'Creative marketplace'), [
        'profile' => $profile ?? null, 'user' => $user ?? null, 'section' => $section ?? null,
        'item' => $item ?? null, 'avatar' => $avatar ?? null, 'isOwner' => $isOwner ?? false,
        'talent' => $talent ?? null, 'items' => $items ?? null,
    ]);
@endphp
<title>{{ $seo['title'] }} | RAMZA</title>
@if($seo['indexable'])
    <meta name="description" content="{{ $seo['summary'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta property="og:site_name" content="RAMZA">
    <meta property="og:title" content="{{ $seo['title'] }} | RAMZA">
    <meta property="og:type" content="{{ $seo['type'] === 'ProfilePage' ? 'profile' : 'website' }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:description" content="{{ $seo['summary'] }}">
    <meta property="og:image" content="{{ $seo['image'] }}">
    <meta property="og:image:alt" content="{{ $seo['imageAlt'] }}">
    <meta name="twitter:card" content="{{ $seo['card'] }}">
    <meta name="twitter:title" content="{{ $seo['title'] }} | RAMZA">
    <meta name="twitter:description" content="{{ $seo['summary'] }}">
    <meta name="twitter:image" content="{{ $seo['image'] }}">
    <meta name="twitter:image:alt" content="{{ $seo['imageAlt'] }}">
    <script type="application/ld+json">{!! json_encode($seo['schema'], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@else
    <meta name="robots" content="noindex,follow">
@endif
