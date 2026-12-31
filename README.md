# RAMZA

RAMZA is a marketplace for creative services in Jordan. Clients find freelancers, agree on a scope and review work before receiving the original files. Companies can also publish jobs and manage applications.

**Project status** · Local development and evaluation. Stripe runs in test mode. Settlement entries record allocations in the application ledger. They do not transfer money to a freelancer’s bank account.

[Project report (PDF)](docs/capstone/RAMZA-Capstone-Report.pdf) · [Editable report (Word)](docs/capstone/RAMZA-Capstone-Report.docx) · [Database model](docs/RAMZA.dbml) · [API examples](POSTMAN-COMMERCE-GUIDE.md)

## System overview

Laravel 12 serves Blade pages and a JSON API. MySQL stores accounts, agreements, payment records and delivery state. Browser requests use sessions. API clients use Laravel Sanctum tokens.

| Workflow | Implementation | Key constraint |
| --- | --- | --- |
| Talent discovery | [TalentDirectory](app/Services/TalentDirectory.php) and [TalentRanking](app/Services/TalentRanking.php) | A match percentage expresses similarity. Ranking also considers the profile’s base score. |
| Agreements | [ProposalController](app/Http/Controllers/ProposalController.php) | The invoice preserves the approved terms and fee rates. Multiple projects can share a conversation. |
| Delivery | [ProjectController](app/Http/Controllers/ProjectController.php) and [ScanDelivery](app/Jobs/ScanDelivery.php) | A queued upload returns HTTP 202. The worker must verify the file before the project advances. |
| Payments | [StripeCheckoutService](app/Services/Payments/StripeCheckoutService.php) | Checkout completion reconciles provider state under a database lock to prevent duplicate processing. |
| Disputes | [TicketController](app/Http/Controllers/TicketController.php) | Support communicates separately with each participant. |
| Hiring | [JobBoardController](app/Http/Controllers/JobBoardController.php) | CV export requires an eligible company account and ownership of the opening. |

## Run locally

Use PHP 8.2 or later, Composer, MySQL and Node.js. Enable the PHP extensions required by Composer, plus PDO MySQL and ZIP. The Windows launcher requires Node.js on the system path. Use PowerShell for the commands below.

### First installation

1. Start MySQL and create an empty database named `graduated_project` using `utf8mb4`.
2. In a fresh checkout, install dependencies and create the local environment file.

   ```powershell
   composer install
   if (!(Test-Path .env)) { Copy-Item .env.example .env }
   ```

3. Set the database connection in `.env`. For the Windows launcher, set `APP_URL=http://127.0.0.1:8136`. Generate an application key with `php artisan key:generate` **only when creating a new environment with an empty key**. Keep the original key when restoring existing data.
4. Confirm the database target, then initialize the new development database.

   ```powershell
   php artisan migrate --seed
   node scripts/start-local.mjs --check
   ```

5. Run `node scripts/start-local.mjs` or open [Start-RAMZA.cmd](Start-RAMZA.cmd). Visit [localhost on port 8136](http://127.0.0.1:8136/). Keep the launcher open and use Ctrl+C to stop the processes it owns.

The repository contains application code and seed fixtures. A restored environment also needs its database, private uploads and external tools. Never seed an existing installation as part of routine startup.

### Runtime profiles

| Profile | How to start | Worker ownership |
| --- | --- | --- |
| Windows development | `node scripts/start-local.mjs` | Coordinates the local web pool, scheduler and database queue. |
| Windows with the optional Octane bundle | `php artisan serve` | Starts RoadRunner, local Redis, upload and delivery workers, a default queue worker and a scheduler if none is detected. |
| Standard Laravel server | `php artisan serve --host=127.0.0.1 --port=8000` | Runs the HTTP server only. Start the scheduler and queue workers separately. |

The [Windows command](app/Console/Commands/ServeCommand.php) selects Octane when the private runtime is installed under `storage/app/private/octane-local`. A fresh checkout uses the classic pool. The optional bundle requires compatible Octane dependencies, RoadRunner, Redis, PhpRedis and PowerShell 7. See the [runtime launcher](scripts/local-octane.cjs) for the expected paths. Set `RAMZA_LEGACY_POOL=1` to select the classic pool explicitly.

The Octane profile uses eight browsing workers and two upload workers. `RAMZA_DELIVERY_WORKERS` controls delivery concurrency. The example environment defaults to two. The recorded load test used three. Check that a detected scheduler belongs to this checkout before relying on it. Avoid starting duplicate workers.

For a standard server with database queues, run each command in a separate terminal. Match `APP_URL` to the server address. Keep the queue retry interval longer than the delivery worker timeout.

```powershell
php artisan schedule:work
php artisan queue:work database --queue=default --sleep=1 --tries=1 --timeout=60
php artisan queue:work database --queue=deliveries --sleep=1 --tries=1 --timeout=420
```

### Optional integrations

- **Mail** — Configure a test inbox for verification and password setup. The log mailer writes messages to local logs.
- **Uploads** — Configure `RAMZA_CLAMSCAN` and maintain current ClamAV signatures. Check scanner readiness before testing uploads. Set `RAMZA_PREVIEW_ENCODER` or put FFmpeg on the system path for media processing.
- **Frontend** — Run `npm ci` followed by `npm run build` inside [resources/studio](resources/studio) and [resources/viewer](resources/viewer) when changing their bundles.

## Stripe test payments

Set `STRIPE_SECRET` and `STRIPE_PUBLISHABLE_KEY` from the same Stripe test environment. For local webhook testing, run the listener separately.

```powershell
stripe listen --forward-to http://127.0.0.1:8136/api/stripe/webhook
```

Store the listener’s signing secret in `STRIPE_WEBHOOK_SECRET`. Clear cached configuration and restart long-running workers after changes. Use the port of the running application. Verify the local payment record after checkout and verify that a repeated event leaves its amount unchanged. Never commit credentials, signed URLs or payment payloads.

## Verification

Use a dedicated MySQL database named `sanaa_test`. In a separate terminal, check that no connection URL or cached configuration points at another database. Run migrations only after verifying the target.

```powershell
$env:APP_ENV = 'testing'
$env:DB_DATABASE = 'sanaa_test'
php artisan config:clear
php artisan migrate --env=testing
php vendor/bin/phpunit --display-skipped
```

The Redis outage test requires the PhpRedis extension. The last recorded run with that extension passed 151 tests and 3,042 assertions. The [load test](docs/rollTest.json) is separate from PHPUnit. It recorded 300 successful requests across 100 authenticated sessions during three concurrent uploads. The 95th percentile was **620 ms**, above the 333 ms target. These figures describe a local workload.

## Operational safeguards

- Keep the local launcher on loopback. Use a supervised deployment with HTTPS, private file storage, protected secrets and monitored workers for any shared environment.
- Staff MFA is enforced outside the local environment. Local web access can use development overrides. The administrator token endpoint still requires MFA.
- Keep migration and runtime database credentials separate. Back up both the database and private files before deployment, and verify restoration in isolation.
- Run `php artisan ramza:release-check` before promoting a build. Resolve failed checks and validate payment reconciliation and recovery independently.

Additional references include the [membership catalogue](MEMBERSHIPS.md), [web routes](routes/web.php), [marketplace routes](routes/marketplace.php) and [API routes](routes/api.php).
