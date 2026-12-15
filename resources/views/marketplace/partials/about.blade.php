<section class="landing-section container" id="about" aria-labelledby="about-heading">
    <div class="panel landing-about">
        <div>
            <p class="eyebrow">About us</p>
            @if(request()->routeIs('about'))
                <h1 id="about-heading">Creative talent from Jordan, open to the world.</h1>
            @else
                <h2 id="about-heading">Creative talent from Jordan, open to the world.</h2>
            @endif
            <p>RAMZA brings independent designers, filmmakers, architects, and writers together with clients who need their skills. Browse real work, agree on the brief, and manage the project from proposal to delivery in one place.</p>
            <a class="btn btn-outline-primary" href="{{ route('talent.index') }}">Meet the talent <span aria-hidden="true">&nearr;</span></a>
        </div>
        <div class="landing-about-art" aria-hidden="true"></div>
    </div>
</section>
