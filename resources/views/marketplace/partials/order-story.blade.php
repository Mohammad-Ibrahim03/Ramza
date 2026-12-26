<div id="how-it-works" class="order-story">
    <div class="flight" aria-hidden="true">
        <div class="parcel">
            <svg class="plane" viewBox="0 0 120 120" aria-hidden="true">
                <defs>
                    <linearGradient id="wing" x2="0.8" y2="1"><stop stop-color="#f1dcff"/><stop offset="1" stop-color="#9965ef"/></linearGradient>
                    <linearGradient id="keel" x2="0.2" y2="1"><stop stop-color="#c590ff"/><stop offset="1" stop-color="#6932be"/></linearGradient>
                </defs>
                <polygon fill="url(#wing)" points="6,10 116,60 34,54"/>
                <polygon fill="#8555d2" points="34,54 116,60 42,72"/>
                <polygon fill="#49238a" points="42,72 116,60 34,95"/>
                <polygon fill="url(#keel)" points="34,95 116,60 6,110"/>
            </svg>
            <div class="contract"><img src="/images/ramza-icon-light.png" alt=""><b>Project proposal</b><i></i><i></i><i></i><i></i><em>Approved ✓</em></div>
            <div class="cash"><span>$</span><b>$200</b></div>
            <div class="delivery"><img src="/demo-media/craft-design.webp" alt=""><b>Logo files.zip</b><span>✓ Project delivered</span></div>
        </div>
    </div>
    <ol class="project-scrollline" data-project-timeline>
    @foreach([
        ['Describe your idea.', 'Ask for a logo, set a deadline and start a conversation with a designer.', 'Could you design a logo for my coffee shop in 14 days?', 'Yes, I’ll send a proposal.'],
        ['Agree on the details.', 'Review the scope, price and deadline before accepting the proposal.', 'Logo design · 14 days', 'Two concepts · One revision · $400'],
        ['Pay 50% to start.', 'The designer starts work after the deposit. Follow progress and review a preview before paying the balance.', '$200 deposit paid', 'Design in progress → Preview ready'],
        ['Review and receive.', 'Pay the remaining 50% to unlock the original files. Download and check them. You have 24 hours after release to raise an issue.', 'Preview approved · Final $200 paid', 'Download originals · 24h review window']
    ] as $step)
        <li class="order-step">
            <div><p class="eyebrow">How projects work　0{{ $loop->iteration }} / 04</p>
                <h2>{{ $step[0] }}</h2><p>{{ $step[1] }}</p>
                <div class="order-sample"><small>Example order</small><strong>{{ $step[2] }}</strong><span>{{ $step[3] }}</span></div>
            </div>
        </li>
    @endforeach
    </ol>
</div>
