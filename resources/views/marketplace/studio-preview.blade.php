<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>RAMZA — Hire creative talent from Jordan</title>
    <link rel="stylesheet" href="/css/studio-preview.css">
    <script defer src="/js/studio-preview.js"></script>
</head>
<body>
<header>
    <a class="brand" href="{{ route('landing') }}"><img src="/images/ramza-icon.png" width="34" height="34" alt="">RAMZA</a>
    <nav><a href="#process">How it works</a><a href="#work">Explore work</a><a href="{{ route('applications.create') }}">Join as a creative</a></nav>
    <div class="tools"><button id="mode" aria-label="Switch theme">☼</button>
    @guest<a class="outline" href="{{ route('login') }}">Log in</a>
    @else<a class="outline" href="{{ route('home') }}">Workspace</a>@endguest</div>
</header>
<main>
<section class="intro">
    <div class="pitch">
        <small>Independent creatives · Jordan</small>
        <h1>Hire Jordan’s<br>creative <em>talent.</em></h1>
        <p>Describe your project. Match with freelancers for free, compare their work and agree on a price.</p>
        <form action="{{ route('talent.index') }}">
            <input name="description" aria-label="Describe your project" placeholder="I need a launch video for…" maxlength="3000">
            <button class="cta">Find talent ↗</button>
        </form>
        <a class="down" href="#process">↓ &nbsp; See how projects work</a>
    </div>
    <figure>
        <div class="frame">
            <video controls preload="none" playsinline poster="/demo-media/ibrahim-amman.webp" aria-label="Amman after hours video editing sample" src="/demo-media/ibrahim-amman-reel.webm"></video>
            <button id="play" aria-label="Play Amman after hours">▶</button>
        </div>
        <figcaption><span><small>Video editing</small>Amman after hours</span><a href="{{ route('talent.index',['description'=>'Video editing']) }}">Find an editor ↗</a></figcaption>
    </figure>
</section>
<section id="process">
    <small>How it works</small><h2>From first brief to <em>final file.</em></h2>
    <ol>
    @foreach([
        ['Find a match','Describe your idea and timeline. Compare relevant work and reviews.'],
        ['Agree on the scope','Confirm the files, price, revisions and delivery date in one proposal.'],
        ['Pay 50% to start','Follow progress and preview the work before paying the balance.'],
        ['Collect your files','Download the final delivery. Report any issues within 24 hours.']
    ] as [$title,$copy])
        <li><small>0{{ $loop->iteration }}</small><h3>{{ $title }}</h3><p>{{ $copy }}</p></li>
    @endforeach
    </ol>
</section>
<section id="work">
    <small>Explore creative services</small><h2>What are you <em>making?</em></h2>
    <div class="gallery">
        @foreach([['architecture','3D visualization','An architectural walkthrough'],['coffee','Brand identity','A coffee brand launch'],['cinema','Video production','A short campaign film']] as [$image,$skill,$brief])
            <a href="{{ route('talent.index',['description'=>$skill]) }}"><img alt="" loading="lazy" src="/demo-media/{{ $image }}.webp"><small>{{ $skill }}</small>{{ $brief }} ↗</a>
        @endforeach
    </div>
</section>
<section class="join"><h2>Looking for <em>creative work?</em></h2><a class="cta" href="{{ route('applications.create') }}">Apply as a freelancer ↗</a></section>
</main>
<footer><b>RAMZA</b><a href="{{ route('about') }}">About us</a><a href="{{ route('terms') }}">Terms and policies</a><a href="mailto:{{ config('marketplace.contact_email') }}" @if(!config('marketplace.contact_email')) hidden @endif>Contact us</a></footer>
</body></html>
