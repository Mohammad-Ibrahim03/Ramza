# RAMZA | Software Engineering Handoff

## 1. Executive summary

RAMZA is a creative talent marketplace. A client can turn an initial idea into a searchable brief, discover freelancers with relevant public work, agree to a proposal, pay and accept delivery. Freelancers manage their profile, services, portfolio, inbox, work calendar and project requirements. Admins manage onboarding, catalogue and membership plans, ads, marketplace records, disputes and moderation.

**Primary users:** clients and company accounts, freelancers, and administrators. An applicant is a pre-account actor while onboarding. A company uses a client account and a client profile. The system uses one users table with role-specific data in linked tables.

**Scope:** local graduation demonstration and a Stripe test environment. AI is advisory. Reviewers approve proposals, payments and project decisions through ordinary server-authorized actions. Production availability, email deliverability and capacity depend on deployment.

## 2. System architecture

```mermaid
flowchart LR
    U[Client / Freelancer / Admin] --> W[Laravel web routes]
    P[Postman] --> A[Sanctum API routes]
    W --> M[Authentication, role, ownership and validation]
    A --> M
    M --> C[Controllers and domain services]
    C --> D[(MySQL)]
    C --> S[Private file storage]
    C --> R[Laravel cache and rate limiter]
    C --> G[Gemini Developer API]
    C --> T[Stripe Sandbox]
    T --> H[Signed Stripe webhook]
    H --> C
    C --> E[Configured mail transport]
    J[Laravel Scheduler] --> C
    C --> B[Blade HTML or JSON]
    B --> U
```

This is a modular Laravel monolith. Controllers handle HTTP and authorize access, domain services handle business logic, Eloquent and the query builder access MySQL, Blade renders pages, and Vanilla JS handles asynchronous chat, notifications and interface behavior. Session login is for browser users. Sanctum tokens with abilities are for API clients. HTML and JSON share business rules where the application uses the same service, such as the service catalogue.

## 3. Main data flows

### Discovery

1. The client can enter an idea in Find talent or open Review my request. The chat keeps its working conversation in page memory. A greeting by itself asks for project context without a Gemini request.
2. For a creative request, Gemini returns questions or a compact draft. The user can edit it and submit the ordinary talent search. The search URL contains the submitted search text, so it should not contain private contact or payment details.
3. LocalAiProvider extracts candidate service, style and scope. MySQL narrows active profiles and services; TalentRanking orders the bounded candidate set.
4. The first page displays up to three results with the relevant service evidence separately. An active client submitting a brief creates a matching history row in briefs. Opening or closing the chat alone does not create that row.

### Contract and delivery

1. The freelancer sends a proposal from an authorized conversation. Pricing is expressed in integer cents. The client accepts the written terms before the deadline.
2. Approval creates a project and invoice in a transaction. The invoice preserves the accepted terms and parties in its snapshot. Later profile edits do not change the agreement.
3. Stripe test checkout collects payment. A signed webhook and internal checkout record link a successful Stripe event to the correct project or plan. Repeated fulfillment is guarded against duplicate effects.
4. The freelancer uploads an allowed final file and an optional separate preview. Files live on the private disk and MySQL holds references and hashes.
5. The owning client can open Review delivery. Laravel lists bounded ZIP entries without unpacking the archive to disk and can detect transparent pixels in small PNG entries. On request, Gemini suggests mappings based on requirements and file names. The client reads the files and makes the decision.
6. Final payment releases originals and opens the objection window. Client acknowledgment and scheduled settlement are represented separately. Support dispute resolution records explicit payout, refund and platform portions.

### Hiring and membership

- Company plans gate the number of active listings and access to applicant comparison. Job applications keep a PDF snapshot on private storage. Profile CV changes do not overwrite those applications.
- Applicant comparison asks Gemini to extract job criteria and locally matches explicit keywords against PDF text. A score is evidence coverage for that posting, not a decision about hiring.
- Subscription state comes from the period and provider reference. Cancelling renewal lets an active membership run through its current period. An upgrade is a separate checkout flow.

## 4. Data model and ownership

```mermaid
erDiagram
    USERS ||--o| FREELANCER_PROFILES : has
    USERS ||--o| CLIENT_PROFILES : has
    USERS ||--o{ BRIEFS : submits
    USERS ||--o{ SUBSCRIPTIONS : holds
    PLANS ||--o{ SUBSCRIPTIONS : defines
    FREELANCER_PROFILES ||--o{ FREELANCER_SERVICES : offers
    SERVICES ||--o{ FREELANCER_SERVICES : catalogues
    BRIEFS |o--o{ CONVERSATIONS : contextualizes
    CONVERSATIONS ||--o{ MESSAGES : contains
    CONVERSATIONS ||--o{ PROPOSALS : contains
    PROPOSALS ||--o| PROJECTS : establishes
    PROPOSALS ||--o| INVOICES : snapshots
    PROJECTS ||--o{ DELIVERABLES : versions
    PROJECTS ||--o{ PAYMENTS : settles
    PROJECTS ||--o{ REVIEWS : supports
    PROJECTS ||--o{ TICKETS : may_open
    TICKETS ||--o{ MESSAGES : contains
    JOB_OPENINGS ||--o{ JOB_APPLICATIONS : receives
```

The ER diagram shows principal domain links. The schema reference lists the exact MySQL columns and foreign keys, including relations omitted from this diagram. IDs join records; each role and object-level check still applies even when a record ID is known. Files are not stored as MySQL blobs.

Useful distinctions:

- **applications** handles platform onboarding. **job_applications** handles responses to job listings.
- **jobs** is Laravel's queued work table. **job_openings** is the marketplace job board.
- **stripe_checkouts** describes the intended payment. **payments** records financial events. **invoices** records the agreed amounts and terms.
- **notifications** informs the user. **audit_logs** records actions. **analytics_events** measures activity.
- **proposals.requirements** starts as proposed scope. **invoices.terms_snapshot** freezes agreement. **projects.completed_requirements** tracks progress.

[Complete schema reference](RAMZA-schema.md)

## 5. Runtime, safety and operational trade-offs

- **Access:** browser authentication, CSRF, active-user and role middleware, and per-record ownership checks. Sanctum API additionally validates token abilities. A signed file URL expires and does not bypass ownership or release checks.
- **Payment integrity:** money is stored in minor units, not floating-point currency. Provider webhooks are signature-checked. Ledger and checkout transitions use transactions, row locks and guards.
- **Upload boundaries:** files are size/type validated and private. Upload scanning runs when a scanner is configured. Archive review opens the central directory, limits entries, never extracts arbitrary paths, and bounds PNG processing by count, size and dimensions.
- **AI privacy:** contact masking is pattern-based. Delivery analysis sends scope and file names, not file contents. ATS PDF extraction and scoring occur locally. No AI action can approve a contract, settle a payment or resolve a dispute.
- **External AI failure:** primary model, then one configured fallback on eligible failures. A bounded timeout, shared request ceiling and per-model/credential cooldown prevent unbounded retries. An independent fallback Google project can help with project quotas; a second key in the same project alone does not create independent quota.
- **Browser protection:** clickjacking and MIME sniffing protections, strict cross-origin referrer policy and no-store on authenticated HTML/JSON. Production requires HTTPS and secure cookies; coordinate any CSP with Stripe and allowed media origins.
- **Performance:** cap candidate sets, paginate lists, load noncritical media lazily, suspend hidden-tab polling, omit unchanged notification HTML, and cache only numeric delivery matches for repeat requests. Local measurements are not production SLOs.
- **Scale path:** observe p95 latency and query count first. Review MySQL EXPLAIN for unread counts and project listings. Move shared cache and queue workers to dedicated infrastructure when traffic warrants it. Establish a restore-tested backup and monitor scheduler, webhook failure rates and AI 429 responses.

## 6. Reproduction and acceptance

```powershell
composer install
php artisan migrate
php artisan route:list
php artisan test
php artisan view:cache
composer audit --locked
```

Run tests against the separate test database. Development credentials and API keys stay in the local environment. Use the commands below on a demonstration database with the base demo users already seeded.

```powershell
php artisan db:seed --class=DemoLandingAdSeeder
php artisan db:seed --class=DemoDeliveryReviewSeeder
php artisan schedule:run
```

Demo walkthrough:

1. Client opens Find talent, reviews a logo brief and compares the top matches.
2. Freelancer sends a scoped proposal. Client accepts and opens the invoice. Explain the Stripe sandbox, signed webhook and ledger.
3. Client opens the Qahwa House delivery review. Show linked SVG/PNG suggestions, missing palette, and the separately verified PNG transparency.
4. Company compares Mohammed Al-Khatib's ATS CV against the demo job. Show documented matches and missing criteria.
5. Admin opens marketplace records and filters the available API-backed data. Use a separate scoped token for Postman.

**Release checklist:** run the full suite, verify user/role isolation, validate a fresh public demo on desktop and mobile, verify Stripe callbacks and actual mail delivery from the target environment, and test latency with realistic concurrency. Never publish an application .env, cloud credentials, or seed passwords that are reused in production.

## 7. Source map

- Web and API: routes/web.php, routes/marketplace.php, routes/admin.php, routes/api.php, bootstrap/app.php.
- Domain: app/Services/ProjectWorkflow.php, PaymentLedger.php, ServiceCatalogue.php, ScopePricing.php, AccountDeletion.php.
- AI: app/Services/Ai/LocalAiProvider.php, GeminiMarketplace.php, ApplicantReview.php, CredentialReview.php, ProposalDraft.php.
- UI: resources/views/marketplace, public/css, public/js.
- Data, fixtures and tests: database/migrations, database/factories, database/seeders, tests/Feature, tests/Unit.
- Delivery and hiring demo fixtures: database/seeders/fixtures. Membership details: MEMBERSHIPS.md. API practice: POSTMAN-COMMERCE-GUIDE.md.
