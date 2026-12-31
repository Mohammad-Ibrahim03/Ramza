# RAMZA

RAMZA connects international clients with creative professionals in Jordan. A client can find a specialist, agree on scope, review a delivery and raise a dispute within the same project history. Freelancers can present work, manage deadlines and apply for roles. Staff use separate portals for operations and oversight.

**Project lead** — Mohammad Ibrahim
**Stack** — PHP, Laravel 12, Blade, Bootstrap, JavaScript and MySQL-compatible MariaDB.

## Review path


1. Try a project brief in **Find talent**. Compare work samples and open a profile.
2. Inspect a proposal, its payment milestones and the private delivery flow using the demo accounts below.
3. Compare the support queue with the administrator’s oversight tools. On phones and tablets up to 1024 px wide, open the staff menu from the header. Use the arrow, the backdrop or Escape to close it.
4. Review [database benchmarks](docs/query-benchmark.md), [responsive coverage](docs/responsive-review.md) and the [schema reference](docs/RAMZA-schema.md).

## Deployment boundary

Before the first migration on a new installation, run `php -r "echo bin2hex(random_bytes(32));"` and set `ROLE_SIGNING_KEY` in the local `.env` to the resulting 64 lowercase hex characters. Back up this key separately. When restoring an existing database, use its original key so stored role signatures remain valid.

This repository contains a demonstration. Stripe sandbox transactions, simulated payouts and seeded profiles do not establish live payment readiness. Run `php artisan ramza:release-check` for configuration checks. Validate mail, backups, settlement reconciliation, worker health and provider approval separately. Set `RAMZA_CLAMSCAN` to the absolute path of a maintained ClamAV executable. The upload gate fails closed outside local and testing environments if scanning is unavailable. Keep the signature database and scanner binaries outside version control.

The [membership catalogue](MEMBERSHIPS.md) describes the default plans. The live catalogue and permissions are managed in **Admin → Billing**.

### Company and individual client profiles

Clients can open **Profile → Edit profile** or visit `/account/member-profile`. A row in `client_profiles` identifies a company. Individual accounts do not need a company row. Existing member links continue to work. A custom link uses `/members/@{slug}` and has a separate namespace from freelancer links.

Profiles start with signed-in visibility. Public access requires a unique link and explicit opt-in. Incoming conversations, published collaborations and the total value of completed company projects are separate choices. The total uses invoice subtotals before fees. Collaboration links require a completed project and a public portfolio item from the assigned freelancer. Private files and project terms are excluded. Email verification indicates mailbox verification only.

Paid company plans enable cover customization and an owner-only visit count. Visits count signed-in viewers once per session and exclude the owner. Existing conversations remain available when a member turns off new inquiries.

Run the profile migration with `php artisan migrate`. If the web database account uses column-scoped grants, allow updates to `users.member_slug`, `users.member_details` and `users.member_views`. Keep the existing restrictions on account IDs, roles and role signatures. No additional tables are required.

The [RAMZA assessment and Postman guide](POSTMAN-COMMERCE-GUIDE.md) explains how the assignment maps to our existing accounts, freelancers, services, projects, invoices and deliverables. The web dashboard is at `/admin` and the Sanctum API is under `/api/admin`.

## Run locally on Windows

### Daily startup after setup

Start MySQL in XAMPP, then double-click [Start-RAMZA.cmd](Start-RAMZA.cmd) in the project root. Open [RAMZA](http://127.0.0.1:8136/) and keep the launcher open. Ctrl+C stops the processes it started. A server already running on 8136 is reused. Stop any manually started scheduler or queue worker before using the launcher.

| Process | Responsibility |
| --- | --- |
With MySQL running, use `php artisan serve` on this configured Windows machine. Keep the terminal open. The local Octane bundle in `storage/app/private/octane-local` requires Node, PowerShell 7, the compatible PHP Redis extension, Redis, RoadRunner, candidate Composer dependencies and configured ClamAV. These local binaries are separate from a fresh checkout. Check the startup log for Octane and scanner readiness. The fallback pool is available with `RAMZA_LEGACY_POOL=1`.

The Octane launcher runs eight browsing workers, two upload workers, a static file worker, three delivery workers, a default database queue worker and local Redis. It starts the scheduler unless it detects an existing artisan schedule:work process on the machine. Stop unrelated schedulers first. Restart serve if a reused scheduler exits. Stripe CLI webhook forwarding is separate for local payment tests.

An open, visible conversation checks for new messages about every four seconds. This does not require a separate WebSocket service. Email delivery uses the configured mail transport. The launcher does not install dependencies, migrate, seed or change configuration. To check prerequisites without starting workers, run `node scripts/start-local.mjs --check`.

### First installation

1. Start MySQL in XAMPP. In phpMyAdmin, create `graduated_project` with collation `utf8mb4_unicode_ci` if it does not exist.
2. On a new checkout, install dependencies and copy the environment example.

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env`. The workspace already has an environment file. Preserve its configured credentials and existing app key.
4. From the project root, apply the migrations, seed the demo and start Laravel.

   ```powershell
   php artisan migrate --seed
   php artisan serve
   ```

   Open the URL printed by Artisan. Set `APP_URL` to the same address so password setup and reset links point to the running app. If the default port is in use, choose another with `php artisan serve --port=49232`.

   On Windows with `APP_ENV=local`, plain `php artisan serve` runs 4–12 browsing workers and two dedicated multipart workers with OPcache at `http://127.0.0.1:8136/`. The main URL opens the 3D landing page. The launcher starts Node internally, so keep PHP and Node on PATH. It uses shared database sessions and cache locks. Use uncached configuration and restart after environment changes. Stop with Ctrl+C. Explicit host, port or retry options use Laravel's standard server instead. Run `node scripts/check-local.mjs` for an optional smoke check. This launcher is for local development only.

   On Windows, if Artisan serves another checkout, start PHP with an explicit document root.

   ```powershell
   Set-Location public
   php -S 127.0.0.1:49232 -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
   ```

5. From the project root in a second terminal, start the scheduler for deadline reminders, subscription expiry and payout after the objection window.

   ```powershell
   php artisan schedule:work
   ```

   Run `php artisan marketplace:maintain` to process currently due work on demand. The log mailer writes messages to local logs. Set up SMTP to deliver email.

The Blade layout includes a local Bootstrap fallback. Rebuild the landing and 3D bundles with `npm ci` and `npm run build` inside their respective directories under `resources/studio` and `resources/viewer`. For media proofs, put FFmpeg on PATH or set `RAMZA_PREVIEW_ENCODER` to its executable. Database content, private uploads and local tools are separate from the Git checkout.

## Marketplace walkthrough

- **New accounts and freelancer applications** require a six-digit email code in the same browser session before account or application eligibility is checked. Configure a working mail transport and persistent cache. Codes expire after ten minutes. For a local demo, use a test inbox you control.
- **Private links** return the same 404 page or JSON message as an unknown URL when access is denied. Sign in through the correct portal first. Error diagnostics belong in the server logs.

After pulling an update, run `php artisan migrate` against the intended local database before starting the server. The Windows demo opens at `http://127.0.0.1:8136/`. The local serve command checks PHP file timestamps so edits are picked up during development.

The homepage links public video work to the corresponding freelancer portfolios. See [interactive floors](docs/interactive-floors.md) and [local verification results](docs/QA-TRACKER.md). Members can manage display preferences and profile visibility. Project workspaces keep review previews separate from the final delivery.

- **Sign-in**. Clients and freelancers use `/login`, administrators use `/admin/login`, and support agents use `/support/login`. Staff pages have separate routes and role checks.
- **Jobs**. Companies can enter deliverables, requirements, schedule, budget and application steps separately. Existing plain descriptions remain readable. Applicants can update or withdraw their own application. Removing a profile CV leaves previously submitted copies intact.
- **Plans**. Access settings control CV Lab, daily AI briefs, Project Pulse, visibility insights, hiring limits, applicant comparison and delivery review. Changes are checked on subsequent requests. Extra marketing text does not grant access. Codes and audiences are fixed after creation. Pricing changes and deletion are blocked for plans with current subscribers.
- **Notifications**. The inbox and live alerts link to the relevant resource. A message ID opens the matching page of the conversation and highlights the message. Older alerts without a message ID open the conversation.
- **Performance**. See the [review](docs/performance-review.md) and [query benchmarks](docs/query-benchmark.md) for local measurements.

### Starting a separate project in an existing conversation

1. Open the same conversation in two separate browser sessions, one for Martin and one for Mohammed. Keep an existing project active.
2. Send a new request from Martin. On Mohammed's side, open **••• → Start project from here** on that incoming message. The menu should appear live and after reload. Martin does not see this freelancer control.
3. Verify the selected message and include only relevant follow-ups for the new brief. The assistant requires a plan with a positive daily allowance. A change to existing work uses a linked proposal.
4. Sending a new standalone proposal closes that message range. Earlier messages remain readable and cannot start another brief. Project completion is not required to start a separate request.

Run `php artisan test --filter=test_chat_context_isolated_for_parallel_projects_and_extra_scope` on the isolated test database to check these boundaries.

## Demo accounts

The local database seeder includes a fictional marketplace history. To add it to an existing demo database, use:

```powershell
php artisan db:seed --class=DemoHistorySeeder
```

The same command can be run again without duplicating the seeded records. Open Find talent for portfolios and vertical reels, sign in as Martin for projects and messages, or sign in as the administrator and select **90 days** for the seeded activity. The images and playable reels are original demo assets. Payments, credentials, reviews, and user accounts are synthetic. Private delivery and application sample files are copied into Laravel private storage.

| Role | Email |
| --- | --- |
| Administrator | `admin@sanaa.test` |
| Support | `support@sanaa.test` |
| Client company, Martin Reyes | `martin@sanaa.test` |
| Freelancer, Mohammed Al-Khatib | `mohammed@sanaa.test` |

All demo accounts use `SanaaDemo2026!`. Demo accounts are seeded only in the local and testing environments.

Log in as Martin and open **Messages** to find Mohammed's seeded **PR-1042** proposal. Approve it with the written agreement and pay the $220 deposit in demo mode. Sign in as Mohammed to upload the deliverable. Sign in again as Martin to pay the $220 balance and download the original. A dispute can be opened within 24 hours. After that window, the scheduler processes the $380 payout and $60 commission if there is no dispute.

## Schema and implementation

- Use the Laravel migrations as the authoritative schema. The legacy SQL snapshot predates later features. MySQL constraints enforce minimum prices, proposal approval terms and pending application uniqueness. Triggers maintain points and ranks and protect settled payments and issued invoices.
- Application logic is organized by resource in controllers and models. Services own the escrow state machine, ledger, pricing, ranking, audit notifications, document screening and file processing. Role middleware is registered in `bootstrap/app.php`. The existing Laravel UI auth routes handle sign-in, registration and password recovery.
- MySQL adaptations use JSON embeddings and application-side cosine similarity with `v_find_talent`. Analytics use indexed event rows and live dashboard queries. PostgreSQL pgvector/HNSW, monthly partitions and the materialized view are not used by this version.
- Uploads are private by default. Project downloads have signed, expiring links plus ownership and payment checks. Enable the PHP GD extension for automatic watermarked previews. The delivery form also accepts a separate low-resolution preview.
- AI-assisted applicant review uses Gemini for criteria from the job description and reads CV text locally. Install `pdftotext` or configure `SANAA_PDF_PYTHON_PATH` with an absolute path to Python with `pypdf` installed. Image-only CVs are listed for manual review.
- Optional `SANAA_PDFTOTEXT_PATH` and `SANAA_TESSERACT_PATH` enable local text extraction and credential checks. `SANAA_OCR_LANGUAGES` configures the installed languages. Support handles applications that need manual review. Without those tools, the document queue uses manual review. The local brief provider uses keywords and hashed vectors.
- Set `RAMZA_CLAMSCAN` to the absolute path of `clamscan.exe` for final delivery. Keep `clamd.exe`, `clamdscan.exe` and the updated `database` directory beside it. Plain `php artisan serve` starts a local scanner on an ephemeral loopback port. Wait for `RAMZA | local ClamAV ready` before a demo. The daemon is for a trusted local machine only. Never expose its port to the network.
- On the local Windows pool, two dedicated Laravel database queue workers process the `deliveries` queue automatically. Set `RAMZA_DELIVERY_WORKERS=3` in the local environment and restart the pool after pending jobs finish to try three delivery workers and three ClamAV threads with the local daemon. Other values use two. This leaves 4–12 browsing workers (based on available logical CPUs) and two upload workers. See [the load comparison](docs/performance-24.md). Files stay on the private disk in quarantine until scanning succeeds. The original is still subject to the final payment gate. Keep the normal queue worker for other jobs. On a separate installation using the database queue, run `php artisan queue:work database --queue=deliveries --sleep=1 --timeout=420 --tries=1` under supervision with `DB_QUEUE_RETRY_AFTER=480`, a shared private disk, shared cache and a configured scanner. Restart workers after code changes. The progress indicator is an estimate until the project transaction commits.
- When the daemon is absent, standalone scans reload signatures per invocation. Local background deliveries allow 300 seconds for the scan itself plus up to 45 seconds for scanner startup. The worker timeout is 420 seconds and the reservation expires after 480 seconds. Other local synchronous PHP uploads retain a budget of 150 seconds, including up to 45 seconds for startup and 90 seconds for scanning. A failed scan blocks delivery. Requests sharing the uploading session can wait until the upload finishes. Other sessions retain a separate browsing pool. The proxy preserves the loopback TCP source address without trusting forwarding headers.
- `SANAA_CLAMSCAN_PATH` is a separate legacy delivery check. Setting both paths can scan a delivery twice.
- Stripe, real payout rails, automatic subscription billing and OCR binaries are deployment integrations. The local demo uses simulated payments and subscriptions and local private storage.

### Product defaults

- The badge requires verification and an active badge-eligible plan.
- An ordinary on-time delivery earns 50 points plus a rating adjustment of 0–20. Late delivery costs 60 points. Freelancer cancellation costs 100. A dispute costs 100 for freelancer responsibility, 60 for shared responsibility and zero for client or no fault. Rank thresholds are 500, 1,500 and 3,000.
- Cancellation before delivery refunds the held deposit. Overdue delivery sends a reminder and leaves the project open for the parties to act.
- The approval agreement is configured in `config/marketplace.php` and copied into the frozen invoice.
- The current interface is in English. Full Arabic localization and production load targets remain open. Users can export their data and place deletion requests in the administrator queue. Deletion requests require manual processing.

## Tests

Create a separate database named `sanaa_test` in phpMyAdmin, then run from the project root.

```powershell
$env:DB_DATABASE = 'sanaa_test'
php artisan migrate --env=testing
php artisan test
Remove-Item Env:DB_DATABASE
```

The feature suite uses transactions and fake file storage. It covers Bootstrap Auth, role boundaries, the student reapplication window, database and API price floors, written proposal approval, the complete demo payout, locked downloads and dispute holds and settlement.

## JSON API

Laravel Sanctum issues read-only Bearer tokens that expire after seven days. Run `php artisan migrate` to create the UUID-compatible token table. Use your own account credentials and keep the returned token private.

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/tokens` | Exchange `email`, `password`, and `device_name` for a token |
| GET | `/api/me` | Read the authenticated account |
| GET | `/api/projects` | List the authenticated client's or freelancer's projects, 12 per page |
| DELETE | `/api/tokens/current` | Revoke the token used for the request |

PowerShell example. Replace the base URL with the address of your running server.

```powershell
$base = 'http://127.0.0.1:49232/api'
$credential = Get-Credential -Message 'Enter your RAMZA email and password'
$body = @{
  email = $credential.UserName
  password = $credential.GetNetworkCredential().Password
  device_name = 'Local PowerShell'
} | ConvertTo-Json
$result = Invoke-RestMethod "$base/tokens" -Method Post -ContentType 'application/json' -Body $body
$headers = @{ Authorization = "Bearer $($result.token)" }
Invoke-RestMethod "$base/me" -Headers $headers
Invoke-RestMethod "$base/projects?page=1" -Headers $headers | ConvertTo-Json -Depth 6
Invoke-RestMethod "$base/tokens/current" -Method Delete -Headers $headers
Remove-Variable result, headers, body, credential
```

API errors use JSON. A `429` response includes the number of seconds to wait in `Retry-After`.
`php artisan test --filter='test_sanctum_tokens|RequestProtectionTest'` runs the API and rate-limit checks.

## Stripe Sandbox

Run `php artisan migrate`. Set `STRIPE_SECRET` and `STRIPE_PUBLISHABLE_KEY` in `.env` using keys from the same Stripe Sandbox. The publishable key starts with `pk_test_` and enables the RAMZA checkout with Stripe Payment Element for deposits, balances and monthly memberships. Previously opened Stripe-hosted sessions can finish in their original UI. Without a publishable key, new sessions use Stripe-hosted Checkout. The return handler retrieves the session directly from Stripe. Signed webhooks also reconcile payments and subscription renewals.

Start the [Stripe CLI listener](https://docs.stripe.com/cli/listen) while testing locally.

```powershell
stripe listen --events checkout.session.completed,checkout.session.async_payment_succeeded,checkout.session.expired,invoice.paid,invoice.payment_failed,customer.subscription.updated,customer.subscription.deleted --forward-to http://127.0.0.1:49232/api/stripe/webhook
```

Put the listener signing secret in `STRIPE_WEBHOOK_SECRET` and run `php artisan config:clear`. Use the Stripe test card `4242 4242 4242 4242`, a future expiry, and any three-digit CVC. A subscription's cancellation button stops the next renewal and retains the paid period. Project disbursements remain internal ledger entries. Stripe refunds require support and connected-account payouts require a separate Connect integration.

An active paid membership can upgrade on the same Stripe subscription. RAMZA previews the prorated difference before confirmation and enables the new plan after Stripe confirms payment. If payment needs attention, the buyer is sent to Stripe's invoice. Cancellation stops the next charge and retains access through the paid period. Lower plans become available after the previous paid period ends.

RAMZA sends a branded invoice email to the account address after a verified Stripe membership payment. The webhook uses the existing audit log to deduplicate deliveries and associate upgrade invoices with the previous and new plans. Configure the Laravel mail transport and keep the Stripe webhook listener running when testing locally.

`php artisan test --filter=test_stripe` checks verified checkout fulfillment, duplicate delivery, subscription renewal, and cancellation.

## Deferred database decisions

- Jobs, portfolio items, services, and plans already use a nullable `deleted_at` timestamp. Projects already store client confirmation separately in `client_completed_at`. Existing messages and conversations remain intact.
- Permanent account deletion is available when the existing foreign keys permit it. Account deletion requests with linked records need a retention and anonymization policy for conversations, contracts, payments, reviews, and audit history.
- Review reports and account deletion requests originate in audit logs. Admin decisions are recorded in `moderation_decisions` and in the audit trail. Hidden review comments retain their star ratings. Account request decisions notify the requester and do not delete the account.
- Existing support tickets are for eligible project disputes. A general helpdesk ticket flow would need a separate decision about ticket categories and ownership.
- Chat currently shows a sent check. Decide how to persist per-participant read progress before adding a read check. Notification read state is tracked independently.
- Chat image sending uses the existing `messages.attachments` JSON field. Images are stored privately and served only to conversation participants.

### Inbox loading and search

- MariaDB keeps the conversation and message history. Laravel scopes inbox search to the signed-in participant. The browser searches via a small HTML response and replaces only the thread results, keeping the open conversation and draft in place.
- The inbox initially loads 20 threads. An intersection observer loads the next results page near the bottom, with a link as a fallback. A 350 ms debounce and an aborted request on new input keep obsolete results from replacing the current search.
- Opening a conversation loads its latest 30 messages. Scrolling up asks for messages with IDs below the oldest displayed ID. The exclusive boundary avoids repeating the same message, and the browser keeps the currently visible message in place when it prepends results. Live polling uses the opposite boundary to retrieve new messages.

## Capstone documentation

- [Editable report](docs/capstone/RAMZA-Capstone-Report.docx) and [print edition](docs/capstone/RAMZA-Capstone-Report.pdf)
- [Performance experiments and test boundaries](docs/performance-24.md)
