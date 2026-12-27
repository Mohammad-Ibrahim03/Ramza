<footer class="site-footer">
    <div class="container sanaa-footer">
        <div class="footer-brand-block">
            <a href="{{ route('landing') }}" class="brand" aria-label="RAMZA home">@include('layouts.partials.brand-logo')</a>
            <p>Find and work with independent creatives from Jordan.</p>
        </div>
        <div><h2>Explore</h2><a href="{{ route('talent.index') }}">Find talent</a>@unless(request()->routeIs('landing'))<a href="{{ route('landing') }}#craft">Disciplines</a><a href="{{ route('landing') }}#plans">Membership</a>@endunless<a href="{{ route('about') }}">About us</a></div>
        <div><h2>Resources</h2><a href="{{ route('landing') }}#faq">Frequently asked questions</a><a href="{{ route('terms') }}">Terms and policies</a>
            @if(config('marketplace.contact_email'))<a href="mailto:{{ config('marketplace.contact_email') }}">Contact us</a>@endif
            @guest @unless(config('marketplace.contact_email'))<a href="{{ route('login') }}">Sign in to contact support</a>@endunless @else <a href="{{ route(in_array(auth()->user()->role, ['admin','support'], true) ? 'admin.support.index' : 'support.index') }}">Contact support</a><a href="{{ route('account-data.show') }}">Account data</a>@endguest
        </div>
    </div>
    <div class="container footer-bottom"><span>&copy; {{ now()->year }} RAMZA</span></div>
</footer>
