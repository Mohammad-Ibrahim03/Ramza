@php
    $routeName = request()->route()?->getName();
    $descriptions = [
        'landing' => 'Find independent designers, filmmakers, architects and writers in Jordan. Explore portfolios, compare services and hire creative talent on RAMZA.',
        'talent.index' => 'Browse creative professionals by discipline, explore their work and compare client reviews to find the right freelancer for your brief.',
        'about' => 'Learn how RAMZA connects creative talent in Jordan with clients worldwide, from the first proposal to final delivery.',
        'terms' => 'Read how RAMZA handles project agreements, payments, delivery, reviews and disputes.',
        'applications.create' => 'Apply to join RAMZA as a creative professional and showcase your services and portfolio to clients.',
    ];
    $title = trim($__env->yieldContent('title', 'Creative marketplace'));
    $description = $descriptions[$routeName] ?? null;
    $canonical = url()->current();
    $type = 'WebPage';
    $image = asset('images/ramza-icon.png');
    $page = max(1, request()->integer('page', 1));
    if ($routeName === 'landing') {
        $title = 'Hire creative talent from Jordan';
        $type = 'WebSite';
    } elseif ($routeName === 'talent.index') {
        $type = 'CollectionPage';
        if (request()->except('page')) {
            $description = null;
        } elseif ($page > 1) {
            $canonical = route('talent.index', ['page' => $page]);
            $title .= ' · Page '.$page;
        }
    } elseif (in_array($routeName, ['talent.show', 'talent.short'], true) && isset($profile, $user, $section)) {
        $canonical = \App\Support\ProfileUrl::to($user->id);
        $title = $user->full_name;
        $image = $avatar ? url($avatar) : $image;
        if (isset($item)) {
            $title = $item->title.' · '.$title;
            $description = $item->is_public ? ($item->description ?: 'Explore '.$title.' on RAMZA.') : null;
            $canonical = \App\Support\ProfileUrl::to([$user->id, 'section' => 'portfolio', 'work' => $item->id]);
            $type = 'CreativeWork';
            if ($item->media_kind === 'image' && $item->storage_path) {
                $image = route('portfolio.media', $item);
            }
        } elseif ($section === 'portfolio') {
            $type = 'CollectionPage';
            $title .= ' · Portfolio'.($page > 1 ? ' · Page '.$page : '');
            $description = 'Explore projects and selected work by '.$user->full_name.' on RAMZA.';
            $canonical = \App\Support\ProfileUrl::to([$user->id, 'section' => 'portfolio'] + ($page > 1 ? ['page' => $page] : []));
        } else {
            $type = 'ProfilePage';
            $title .= ' · '.($profile->headline ?: 'Creative freelancer');
            $description = $profile->bio ?: 'Explore services, portfolio and client reviews for '.$user->full_name.' on RAMZA.';
        }
    }
@endphp
<title>{{ $title }} | RAMZA</title>
@if($description)
    @php
        $summary = Str::limit(Str::squish(strip_tags($description)), 160);
        $schema = ['@context' => 'https://schema.org', '@type' => $type, 'url' => $canonical,
            'name' => $type === 'WebSite' ? 'RAMZA' : $title, 'description' => $summary, 'image' => $image];
        if ($type === 'ProfilePage') {
            $schema['mainEntity'] = ['@type' => 'Person', 'name' => $user->full_name, 'url' => $canonical];
        } elseif ($type === 'CreativeWork') {
            $schema['creator'] = ['@type' => 'Person', 'name' => $user->full_name, 'url' => \App\Support\ProfileUrl::to($user->id)];
        }
    @endphp
    <meta name="description" content="{{ $summary }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:title" content="{{ $title }} | RAMZA">
    <meta property="og:type" content="{{ $type === 'ProfilePage' ? 'profile' : 'website' }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:description" content="{{ $summary }}">
    <meta property="og:image" content="{{ $image }}">
    <meta name="twitter:card" content="summary">
    <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@else
    <meta name="robots" content="noindex,follow">
@endif
