<div id="how-it-works" class="order-story">
    <div class="flight" aria-hidden="true">
        <div class="parcel">
            <svg class="plane" viewBox="0 0 120 120" aria-hidden="true">
                <defs>
                    <linearGradient id="wing" x2=".35" y2="1"><stop stop-color="#fffaff"/><stop offset="1" stop-color="#cba2ff"/></linearGradient>
                    <linearGradient id="keel" x2=".7" y2="1"><stop stop-color="#f3e6ff"/><stop offset="1" stop-color="#9454ea"/></linearGradient>
                    <linearGradient id="seal" x2=".6" y2="1"><stop stop-color="#a86af6"/><stop offset="1" stop-color="#552298"/></linearGradient>
                </defs>
                <g stroke="#ad7ee0" stroke-width=".45" stroke-linejoin="round">
                    <polygon fill="url(#wing)" points="5,19 117,60 35,54"/>
                    <polygon fill="#8651c6" points="35,54 117,60 34,84"/>
                    <polygon fill="#512187" points="34,84 117,60 53,71"/>
                    <polygon fill="url(#keel)" points="53,71 117,60 7,103"/>
                </g>
                <g class="letter-face">
                    <rect x="3" y="22" width="114" height="76" rx="7" fill="url(#wing)" stroke="#b891dc"/>
                    <path d="M5 95 60 49 115 95Q114 98 110 98H10Q6 98 5 95" fill="url(#keel)"/>
                    <path d="M4 29 54 69Q60 74 66 69L116 29" fill="#7243ae" opacity=".3"/>
                    <path d="M4 27Q5 22 11 22H109Q115 22 116 27L66 65Q60 70 54 65Z" fill="url(#wing)" stroke="#fff" stroke-width=".7"/>
                    <circle cx="60" cy="62" r="11" fill="url(#seal)" stroke="#eddaff" stroke-width="1.4"/>
                    <path d="M54 62l4 4 8-9" stroke="white" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
            </svg>
            <div class="contract"><img src="/images/ramza-icon-light.png" alt=""><b>Project proposal</b><i></i><i></i><i></i><i></i><em>Approved ✓</em></div>
            <svg class="cash" viewBox="0 0 320 200" aria-hidden="true">
                <defs>
                    <linearGradient id="bill" x2="1" y2=".85"><stop stop-color="#dcffea"/><stop offset="1" stop-color="#73dbb1"/></linearGradient>
                    <linearGradient id="coin" x2=".4" y2="1"><stop stop-color="#fff1a9"/><stop offset="1" stop-color="#ffad35"/></linearGradient>
                </defs>
                <rect x="19" y="32" width="282" height="148" rx="16" fill="#145344" transform="rotate(-7 160 100)"/>
                <rect x="14" y="29" width="292" height="148" rx="16" fill="#46b58b" stroke="#186853" stroke-width="3" transform="rotate(4 160 100)"/>
                <rect x="10" y="19" width="300" height="152" rx="16" fill="url(#bill)" stroke="#166450" stroke-width="4"/>
                <path d="M44 32H276Q276 52 296 52V138Q276 138 276 158H44Q44 138 24 138V52Q44 52 44 32Z" fill="none" stroke="#27876a" stroke-width="2"/>
                <g fill="#105e4b" font-family="Arial,sans-serif" font-size="22" font-weight="bold"><text x="43" y="66">$200</text><text x="225" y="139">$200</text></g>
                <circle cx="160" cy="95" r="54" fill="#166450"/>
                <circle cx="160" cy="95" r="47" fill="url(#coin)" stroke="#fff1ba" stroke-width="3"/>
                <circle cx="160" cy="95" r="39" fill="none" stroke="#cc8129" stroke-width="1.5"/>
                <text x="160" y="116" text-anchor="middle" font-family="Arial,sans-serif" font-weight="bold" font-size="61" fill="#73420c">$</text>
            </svg>
            <div class="delivery">
                <div class="identity-proof"><img src="/demo-media/sora-identity.webp" alt=""><small>Before</small><small>After</small></div>
                <b>SORA Coffee · Logo files.zip</b><span>✓ Project delivered</span>
            </div>
        </div>
    </div>
    <ol class="project-scrollline" data-project-timeline>
    @foreach([
        ['Describe your idea.', 'Ask for a logo, set a deadline and start a conversation with a designer.', 'Could you design a logo for SORA Coffee in 14 days?', 'Yes, I’ll send a proposal.'],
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
