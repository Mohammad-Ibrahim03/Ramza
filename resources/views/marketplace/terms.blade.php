@extends('layouts.app')
@section('title', 'Terms and policies')
@push('styles')
<link rel="stylesheet" href="{{ \App\Support\PageAsset::url('css/policies.css', '?v=cards4') }}">
@endpush

@section('content')
@php
    $fees = app(\App\Services\MarketplaceSettings::class)->fees();
    $clientFee = $fees['client_fee_bps'] / 100;
    $sellerFee = $fees['freelancer_fee_bps'] / 100;
    $total = 10000 + $fees['client_fee_bps'];
    $deposit = intdiv($total + 1, 2);
    $plans = \App\Models\Plan::available()->orderBy('audience')->orderBy('price_cents')->get();
    $staff = in_array(auth()->user()?->role, ['admin','support'], true);
    $sections = [
        'scope' => ['Using RAMZA', [
            'Who does what' => 'RAMZA connects clients and companies with independent creatives. Clients define the brief and pay the invoice. Freelancers set out the scope, price and deadline and deliver the work. RAMZA provides discovery, records, file access and support. A job application is separate from a freelance project.',
            'Which terms apply' => 'Read the proposal, invoice snapshot and accepted use agreement together. The accepted snapshot records the deal for that project. A later price change or profile edit does not rewrite it. Ask for corrections before accepting. If records conflict, keep both and contact support.',
            'Demo environment' => 'This edition includes sample accounts, reviews, sponsored placements and simulated transactions. Use test payment details only. A balance, payout or refund shown here is not proof of a bank transfer. Do not rely on this demo to hold real money.',
        ]],
        'accounts' => ['Accounts and verification', [
            'Registration' => 'Use your own working email, accurate identity and country. You must have authority to act for any company you represent. Company registration requires a company name of up to 150 characters. Never impersonate a client, freelancer or staff member.',
            'Student and graduate applications' => 'Students must provide a PDF CV and a portfolio link. Graduates must provide degree evidence. Degree files and up to five optional certificates may be PDF, JPG or PNG. Each document is limited to 10 MB. Submit only evidence you have permission to share. Approval is a review of the application, not a guarantee of future work.',
            'Security and access' => 'Use a unique password of at least eight characters. Keep verification codes and recovery links private. A six-digit signup code lasts 10 minutes. Request one per email per minute and make up to five verification attempts per 10 minutes. Password reset links expire after 60 minutes.',
            'Lost device or suspicious activity' => 'Change your password, then use Other devices in account settings to keep this browser signed in and sign out elsewhere. This also revokes API tokens. Contact support if you cannot regain access. Never send a password, payment card number or one-time code in a message.',
        ]],
        'conduct' => ['Conduct and prohibited use', [
            'Respect other people' => 'No harassment, threats, discrimination, sexual exploitation, coercion, doxxing, spam or retaliation over a review. Do not publish private conversations, personal documents or recordings without permission.',
            'Keep transactions honest' => 'Do not fabricate qualifications, invoices, work history, reviews, clicks or payment confirmations. Do not buy ratings, demand a positive review as a condition of delivery or use another account to evade restrictions.',
            'Protect the service' => 'Do not access another person’s records, share access credentials, scrape private data, bypass file or payment controls, automate abusive traffic or upload malicious, disguised or unauthorized material. Report suspected problems privately with the minimum evidence needed.',
            'Reports and restrictions' => 'A report is a request for review. Staff may review the relevant records, hide reported content or restrict an account. If you believe an action was mistaken, send support the reference, date and supporting information. Do not open duplicate cases to bypass a decision.',
        ]],
        'projects' => ['Requests, proposals and deadlines', [
            'Before you send a request' => 'Describe the service, audience, formats, dimensions, languages, budget and deadline. Search descriptions accept up to 3,000 characters and a timeline of 1–365 days. A search result, chat or suggested price does not start paid work.',
            'One conversation, separate agreements' => 'Messages with the same person share a timeline. Mark the start of the new brief and identify the project when discussing parallel work. Chat messages allow 5,000 characters and a JPG, PNG or WebP up to 2 MB and 4,096 pixels per side.',
            'Make the scope measurable' => 'Use Latin-script proposal text. The optional title allows 150 characters and requirements allow 10,000. List each deliverable on its own line with a distinct filename, formats, source files, number of concepts, revisions, permitted uses and acceptance criteria. Pick a future deadline and confirm the displayed time zone.',
            'Approval and changes' => 'Check the service price floor and the invoice total. Approval records the agreement and creates the invoice. Wait for a confirmed deposit before starting. For additional work, document the change and agree on price, rights and schedule in a separate proposal. A chat promise alone does not change the saved invoice.',
            'Deadline risk' => 'Allow time for transfer, scanning and confirmation. Delivery time is recorded when the project accepts the files after checks. Starting an upload before the deadline does not guarantee an on-time record. If a check stalls, keep the project reference and contact support promptly.',
        ]],
        'fees' => ['Fees, payments and tips', [
            'Current project fees' => "The client fee is {$clientFee}% of the agreed subtotal. The freelancer fee is {$sellerFee}% of that subtotal. The invoice keeps its original fee rates. Use the invoice currency and check amounts before authorizing payment.",
            'Two payments' => 'The deposit is half the client total, rounded up to the next cent when needed. The final payment is the exact remainder. A confirmed deposit starts the project. Final settlement of the client balance releases original files and starts the review window.',
            'Payment confirmation' => 'Use the checkout linked to your invoice. A screenshot or browser redirect alone does not establish payment. If checkout appears stuck, check Payment activity before retrying. For a suspected duplicate, provide the invoice number, date and payment reference to support. Never send full card details.',
            'Settlement and taxes' => 'After an undisputed review window the ledger records the freelancer amount after the freelancer fee, with the balance recorded as commission. A dispute can change this allocation. Platform fees do not establish your personal tax position. Keep your invoices and check applicable reporting, currency conversion and provider charges.',
            'Optional tips' => 'After final payment and client confirmation or completion, eligible clients may offer a separate tip. The amount field accepts 0.50 to 999,999.99 with up to two decimal places. Processor limits may be lower. Tips are voluntary and do not replace the balance or purchase a review.',
        ]],
        'memberships' => ['Plans, renewals and jobs', [
            'Choose by account type' => 'Membership charges are separate from project invoices. Review the audience, currency, billing period and included tools at checkout. A visibility boost can affect ordering. It does not guarantee selection, earnings or a particular match percentage.',
            'Changing a plan' => 'Review the quoted upgrade amount and billing dates before confirming. Upgrade quotes expire after 10 minutes. If a plan change is unavailable, cancel renewal and wait for the paid period to end. Canceling renewal keeps existing benefits through that period and does not itself issue a refund.',
            'Recruitment and CVs' => 'Post genuine openings with accurate terms. Respect your active listing allowance. The employer can download available submitted PDFs together in a ZIP for its hiring system. Use applicants’ CVs only for the stated recruitment purpose. Do not resell them or reuse contact details for marketing. A cover letter allows 4,000 characters and the optional CV is a PDF up to 10 MB. Check exported CVs before sharing.',
        ]],
        'previews' => ['Previews and portfolio work', [
            'Before final delivery' => 'Share up to 16 project previews. You can edit or remove them while the project permits editing. Use a title of up to 90 characters. Previews are for review only. Assume anything visible on a device could be captured. Keep confidential details and reusable originals out of previews.',
            'Images and panoramas' => 'Use JPG, PNG or WebP. Images allow 8 MB and up to 4,096 pixels per side. A project preview image must be at least 120 × 60 pixels. Panoramas allow 10 MB, a 2 to 1 aspect ratio and up to 6,000 pixels wide. Preview panoramas must be at least 480 pixels wide.',
            'Motion, sound and 3D' => 'Video accepts MP4 or WebM up to 30 MB. Audio allows 15 MB in supported formats such as MP3, WAV, OGG and M4A. For a protected 3D preview use a 2,304 × 2,304 JPEG sheet up to 2 MB with 36 views. Keep the editable model for final delivery.',
            'Document and archive previews' => 'A text sample allows 20–30,000 characters. For a PDF preview, use one to three JPEG pages, each up to 2 MB, between 120 × 60 and 1,400 × 1,400 pixels. A ZIP preview accepts up to 20 MB for a contents listing.',
            'Public portfolios' => 'A portfolio project supports up to 24 sections with captions up to 180 characters. PDF and GLB portfolio uploads allow 10 MB each. Text sections allow 30,000 characters. Use public visibility only with the necessary publication rights. Linking a completed project does not grant permission to publish client material.',
        ]],
        'delivery' => ['File checks and final delivery', [
            'What to upload' => 'Submit one ZIP, PDF, JPG or PNG up to 20 MB. Put multiple files and other agreed formats inside the ZIP. An optional separate preview must be JPG or PNG, up to 2 MB and 640 × 480 pixels. Do not reuse the original as the preview.',
            'Archive safety' => 'Use a readable, unencrypted ZIP with 1–500 entries and up to 100 MB of declared expanded content. Avoid duplicate paths, symbolic links, absolute paths, parent-directory references, executables and nested archives. Only supported file types are accepted. Renaming a file does not convert it.',
            'Progress and access' => 'Keep the tab open until Hide becomes available. After the server accepts the upload, the private background check can continue while you browse. Return to the project and select View progress. Percentages are estimates. Only a confirmed delivery counts. A security scan cannot guarantee creative quality or that every risk was detected.',
            'Failure and recovery' => 'If a check fails, the file is not released. Check the project status before resubmitting. Keep a backup of originals and use a separate preview. The client can access original delivery files only after the required payment and access checks. Download and back up the final files promptly.',
        ]],
        'disputes' => ['Cancellations, disputes and refunds', [
            'Cancel before delivery' => 'Either participant can request cancellation while awaiting the deposit or during active work. Self-service cancellation is blocked with an open checkout or a Stripe payment. Contact support in those cases. Eligible cancellation records the return of the held amount in the platform ledger.',
            'When to object' => 'Either participant can dispute active work or a delivered project awaiting payment. After release, open a dispute before the displayed 24-hour deadline. Marking the work complete does not extend that deadline. Finish or expire an open final checkout first. A general support message alone does not open a dispute.',
            'Unpaid final balance' => 'The freelancer can select nonpayment once 72 hours have elapsed since delivery and the balance remains due. Use the project dispute action and explain the missing payment. Record the invoice number and delivery time.',
            'Evidence and privacy' => 'Use the open ticket. State the agreed item, observed problem and requested outcome in up to 5,000 characters. New private replies go to support separately for each party. Shared case details and earlier shared history may still be visible. Redact unrelated personal information.',
            'What support can decide' => 'A dispute pauses payout. The ticket displays a 48-hour resolution target, not an automatic decision. Support may resume the previous stage with remaining review time, or close the case and allocate the held balance among the freelancer, client refund and platform. These amounts must reconcile exactly.',
            'Refunds and external payments' => 'Stripe refunds require separate handling by support. A platform record alone does not confirm funds reached a bank account. Ask for the provider reference if a credit is missing. Do not assume a fixed refund date. Applicable consumer remedies remain available.',
        ]],
        'rights' => ['Ownership, licenses and confidentiality', [
            'Accepted project agreement' => config('marketplace.no_use_agreement'),
            'Define rights in writing' => 'Specify ownership or license, exclusivity, territory, duration, media, attribution, source files, modification and portfolio rights. Payment unlocks access. Do not assume it transfers every copyright, font, stock license, trademark or editable asset. Identify third-party restrictions before approval.',
            'Permission to upload' => 'Upload only material you own or are authorized to provide. Obtain required permissions for people, music, locations, client assets and confidential work. Allow RAMZA to store, scan, process and display submitted material to the audiences needed for the features you choose.',
            'Sensitive work and claims' => 'Do not include passwords or unnecessary personal data. Agree on confidentiality before exchanging sensitive assets. To report infringement, provide the work, relevant URLs, proof of authority, contact details and requested action. Support can review the platform record. A report alone does not determine ownership.',
        ]],
        'ratings' => ['Reviews, points and ranking', [
            'Review the project' => 'After final payment, participants can rate eligible released or completed projects. Rate the specific work or collaboration honestly. Editing updates that project’s review. The comment is optional and limited to 2,000 characters. Public feedback may identify and link to its author. Keep confidential facts out of it.',
            'Points at normal settlement' => 'An on-time delivery earns 50 points. For an eligible on-time project, a client rating of one through five stars adds 0, 5, 10, 15 or 20 points respectively. Editing adjusts the difference. Late delivery deducts 60 points. Freelancer cancellation deducts 100 points.',
            'Dispute outcomes' => 'Closing a dispute deducts 100 freelancer points for freelancer responsibility, 60 for shared responsibility and zero for client responsibility or no fault. Resuming work does not itself settle the case financially. Points are not money.',
            'Why search order differs' => 'The default ranking uses verification, plan boost, points and a weighted rating. Ten units of platform-average weight soften the impact of a small review history. These are not posted reviews. A brief adds text similarity to this score. The displayed match percentage measures similarity alone. It is not a probability of success.',
        ]],
        'ai' => ['AI tools and human decisions', [
            'What the tools do' => 'Search can match brief and profile representations. Optional tools can help clarify a request, summarize a conversation, review a delivery, answer project questions or compare applicants. Availability depends on role, plan, quotas and provider status.',
            'What may be processed' => 'Depending on the feature, RAMZA may process text, extracted work terms, project information, filenames and candidate criteria. Selected inputs may be sent to Google Gemini when configured. Avoid unnecessary personal, financial and confidential data. A fallback or cached result may be used when available.',
            'Limits of automated review' => 'Use a distinct filename at the start of each requirement followed by a spaced hyphen. Delivery matching checks up to 25 requirements and inspects up to 60 ZIP entries. A filename match cannot prove that dimensions, design quality, licensing or completeness are correct. Inspect the original work before accepting.',
            'Human responsibility' => 'Check generated text, pricing suggestions and applicant comparisons. Correct mistakes and assess candidates on relevant evidence. Never use an automated score as the sole basis for a hiring, payment or dispute decision.',
        ]],
        'privacy' => ['Personal data and account controls', [
            'Data and purposes' => 'RAMZA processes identity and contact details, profiles, applications, briefs, messages, files, project records, ratings, payment references, security logs and optional analytics. These support account access, service delivery, discovery, fraud prevention, dispute handling and reporting.',
            'Who can see what' => 'Public profiles, published work and public reviews can be viewed and shared. Project participants see the records needed to collaborate. Authorized staff may access relevant records for review and support. Employers receive submitted applications. Check visibility settings before publishing. Removing content cannot recall copies already taken by others.',
            'External services' => 'Payment providers, email services, AI providers and linked media hosts may process information needed for their features. Opening an external link may disclose device or network information to that provider. Check its terms before sharing data.',
            'Access, correction and deletion' => 'Use account settings to update details. Account data provides an export and a deletion request. A request goes to an administrator for review. Repeat requests within 24 hours do not create a second case. It is not immediate erasure. Identify the data and correction needed if you contact support.',
            'Retention and requests' => 'Project, payment, audit and dispute records may need to be preserved for outstanding obligations or legal claims. This demo does not publish a fixed deletion schedule. For access, objection, withdrawal, correction or other applicable rights, contact support. Identity checks may be needed before disclosing private information.',
        ]],
        'cookies' => ['Cookies and device storage', [
            'Essential functions' => 'Sessions and security tokens support sign-in and form protection. Device storage may hold theme, time zone, menu order, dismissed tips and drafts. On shared devices sign out and clear local site data. Clearing browser data may also remove unsent drafts.',
            'Optional analytics' => 'With permission, activity such as page visits, time spent, profile impressions and selected actions can inform engagement reports. Declining does not disable search or matching. An approval is remembered on this browser until changed or cleared. A refusal is remembered for the current browser session and you may be asked again.',
        ]],
        'limits' => ['Usage and request limits', [
            'Sign-in protection' => 'Five failed password attempts for the same login and network address can trigger a temporary lock of about one minute. Other network limits can also apply. Registration and password reset email requests are limited to four per minute per network address.',
            'Request frequency' => 'The site applies network limits of 75 requests per five seconds and 240 per minute. Signed-in web traffic also has a 120-per-minute limit. Shared networks and multiple tabs can reach limits together. Pause on a rate-limit warning and respect the retry time.',
            'Common actions per minute' => 'Talent directory 30, request clarification 8, conversation messages 30, conversation brief 12, final delivery 10, delivery AI review 3, applicant comparison 3 and account export 4. Separate plan quotas still apply. API token requests allow five per two minutes per address and authenticated API reads allow 45 per minute per account.',
            'Overall upload ceilings' => 'Up to 12 files, 30 MB per file and 72 MB for an entire multipart request including overhead. Ordinary request bodies are capped at 256 KB. Individual forms may impose smaller limits. Images above 50 million pixels are rejected. A service interruption or provider limit may delay processing.',
        ]],
        'support' => ['Help, responsibility and legal notices', [
            'Get help' => 'For payment, file, account, privacy or conduct issues, provide your account email, relevant project or invoice reference, date and a concise description. Do not send credentials. For a project objection use Open dispute before the deadline, even if you already contacted general support.',
            'Responsibility and service availability' => 'Clients are responsible for accurate instructions and rights to supplied assets. Freelancers are responsible for agreed work and permissions. RAMZA is responsible for operating its own services and addressing reports within its role. Availability, AI accuracy, sales and earnings are not guaranteed. Keep copies of your agreements and work.',
            'Limits of these terms' => 'Nothing here waives mandatory rights or excludes responsibility that cannot lawfully be excluded. A platform decision concerns the project record and held balance. It does not replace a court or public authority. Check the rules applicable to your location and transaction.',
            'Changes and scope' => 'This is a working policy for the RAMZA demonstration. Revisit it before new transactions and keep your accepted invoice. Live operator details, applicable jurisdiction, retention periods and payment arrangements require confirmation before commercial launch.',
        ]],
    ];
@endphp
<div class="policy" id="policy-top">
    <div class="policy-cover">
        <small>RAMZA &nbsp; / &nbsp; Demo edition</small>
        <h1>Terms and policies</h1>
        <p>Find out what you agree to, how money moves and when to ask for help.</p>
        <div class="policy-facts">
            <a href="#fees"><strong>50%</strong> Initial payment ↘</a>
            <a href="#disputes"><strong>24 hours</strong> Review after release ↘</a>
            <a href="#delivery"><strong>20 MB</strong> Final file limit ↘</a>
        </div>
    </div>
    <div class="policy-grid">
        <div class="policy-tools">
            <label for="policy-query">Search policies</label>
            <input id="policy-query" type="search" placeholder="Try refunds, ZIP or points">
            <div role="status" id="policy-count"></div>
            <nav id="policy-index" aria-label="Policy contents">
                @foreach($sections as $id => [$title])
                    <a href="#{{ $id }}"><b>{{ sprintf('%02d', $loop->iteration) }}</b>{{ $title }}</a>
                @endforeach
            </nav>
            <button type="button" id="policy-more" aria-label="Show more topics" aria-controls="policy-index" hidden>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </button>
            <button type="button" id="policy-print">Print or save as PDF</button>
        </div>
        <div>
            <div id="policy-empty" hidden>No matching sections. <button type="button">Show all policies</button></div>
            @foreach($sections as $id => [$title, $topics])
                <article id="{{ $id }}">
                    <h2><span>{{ sprintf('%02d', $loop->iteration) }}</span>{{ $title }}</h2>
                    <div class="policy-topics">
                        @foreach($topics as $heading => $copy)
                            <div>
                                <h3>{{ $heading }}</h3>
                                <p>{{ $copy }}</p>
                            </div>
                        @endforeach
                    </div>
                    @if($id === 'fees')
                        <div class="policy-example">
                            <h3>Example · USD 100.00 project</h3>
                            <dl>
                                <dt>Client total including {{ $clientFee }}% fee</dt><dd>${{ number_format($total/100,2) }}</dd>
                                <dt>Initial payment</dt><dd>${{ number_format($deposit/100,2) }}</dd>
                                <dt>Final payment</dt><dd>${{ number_format(($total-$deposit)/100,2) }}</dd>
                                <dt>Freelancer after {{ $sellerFee }}% fee</dt><dd>${{ number_format(100-$sellerFee,2) }}</dd>
                            </dl>
                        </div>
                    @elseif($id === 'memberships')
                        <div class="policy-example"><h3>Monthly plans</h3>
                        <dl>
                            @foreach($plans as $plan)
                                <dt>{{ ucfirst($plan->audience) }} · {{ $plan->name }}</dt>
                                <dd>{{ $plan->currency }} {{ number_format($plan->price_cents/100,2) }} / month</dd>
                            @endforeach
                        </dl></div>
                    @elseif($id === 'cookies' && !$staff)
                        @auth
                            <a class="text-link" href="{{ route('account.show') }}#analytics-settings">Manage analytics in account settings</a>
                        @else
                            <button type="button" aria-controls="analytics-consent" data-cookie-settings>Cookie preferences</button>
                        @endauth
                    @elseif($id === 'privacy' && auth()->check())
                        <a href="{{ route('account-data.show') }}">Manage my account data</a>
                    @elseif($id === 'support')
                        <a href="{{ route($staff ? 'admin.support.index' : (auth()->check() ? 'support.index' : 'login')) }}">{{ auth()->check() ? 'Open support' : 'Sign in for support' }}</a>
                        @if(config('marketplace.contact_email'))
                            <a href="mailto:{{ config('marketplace.contact_email') }}">{{ config('marketplace.contact_email') }}</a>
                        @endif
                        <h3>Official resources in Jordan</h3>
                        <a href="https://www.modee.gov.jo/EBV4.0/Root_Storage/EN/1/PDP_Law_-_English_Version-_officail_translation.pdf">Personal Data Protection Law No. 24 of 2023 (PDF)</a>
                        <a href="https://www.mit.gov.jo/AR/ListDetails/المديريات/26/16">Consumer Protection Directorate</a>
                    @endif
                    <a class="policy-back" href="#policy-top">Back to contents ↑</a>
                </article>
            @endforeach
        </div>
    </div>
</div>
<script defer src="{{ \App\Support\PageAsset::url('js/policies.js', '?v=current2') }}"></script>
@endsection
