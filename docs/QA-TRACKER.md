# RAMZA | Local verification on port 8136

Local development only. No deployment, migrations, live purchases or business record edits. Public GETs may generate normal sessions and logs. Application test data used sanaa_test. [Per-screen results](QA-SCREENS.csv).

| # | Workstream | Evidence | Still open |
|---|---|---|---|
| 1 | Performance | Measured OPcache in the serving process, browser transfer, simulated slow connection, eight concurrent GETs and temporary database workloads. Added asset revalidation and deferred offscreen demo photos. | Repeat on production-equivalent workers and devices with p95 timings for authenticated journeys. |
| 2 | Access and privacy | Regression tests include private work, chat images, project ownership, plan access, upload policy and disputed refunds. Local asset rules do not cache application HTML or authenticated downloads. | Production staff MFA, HTTPS, cookie and payment configuration. Scanner executable detection alone does not prove signature freshness. |
| 3 | User journeys | Added WorkspacePagesTest for member and staff paths. Exercised sidebar and draft restoration. | Full interactive checkout, upload and dispute walkthrough on staging. |
| 4 | Responsive UI | Fixed Studio CTA overflow at 320px. Two stable layout alerts before, zero after. | Manual contrast, animated hero scroll reversal, keyboard and real iOS device review. |
| 5 | Maintainability | One local asset policy in server.php, one shared demo component, one data-driven role regression test. | Review controller duplication separately before broader refactoring. |
| 6 | Reliability | Replayed a disconnected fetch in a synthetic Chrome form using the real draft script. Reload restored text, excluded OTP, and a new session did not recover the draft. | No actual mid-upload loss, repeated gateway callback or interrupted payment recovery exercise. |
| 7 | Operations | Ran php artisan ramza:release-check. Local review items include production mode, debug, HTTPS, secure cookies and live Stripe keys. | Alert routing and independent restore drill require an isolated destination. No external services changed. |

## Performance evidence

GET /preview/logo, milliseconds. Three sequential requests after starting each server. OPcache already enabled in both runs.

| Server | First | Second | Third | Cumulative cache hits |
|---|---:|---:|---:|---|
| Before | 590 | 153 | 145 | 31 / 793 / 1555 |
| After | 444 | 141 | 202 | 32 / 796 / 1560 |

After restart 733 scripts cached, cache not full, zero out-of-memory restarts. Local probe removed. No demonstrated steady-state PHP speedup. PHP reuses compiled code, while requests still execute SQL and render views. [PHP manual](https://www.php.net/book.opcache).

Chrome at 1440 × 900, fresh browser context per run, three navigations in the same tab. Resource transfer excludes the main document and is sampled 700 ms after load. One run per version, no statistical significance implied.

| Visit | Load event ms before / after | Resource bytes before / after |
|---|---|---|
| First | 1086 / 836 | 1,814,774 / 1,439,390 |
| Second | 595 / 496 | 1,813,769 / 95,888 |
| Third | 619 / 579 | 1,813,769 / 95,888 |

Deferred images may transfer later on scroll. Public static assets validate by content hash, with immutable caching only for fingerprinted studio chunks. Same-size CSS edit test returned 200 then 304 then 200 with changed content. Range requests use the standard router. These server.php rules apply to artisan serve only.

After only, Chrome 150 ms latency, 1.6 Mbps down, 0.8 Mbps up, first load 5868 ms and repeat 2227 ms. Eight concurrent /login GETs all returned 200 in 70–545 ms. Local requests queued. This does not predict production capacity.

## Database comparison

scripts/benchmark-lists.php, eight connection-local temporary tables of 100,000 rows each. Median ms, nine measured repetitions after warmup. Existing baseline versus optimized query/index configuration, not changes to the live database.

| Scenario | Baseline | Comparison |
|---|---:|---:|
| Jobs | 289.048 | 2.062 |
| Admin jobs | 354.127 | 1.369 |
| Candidates | 515.601 | 1.542 |
| Support | 297.121 | 1.487 |
| Applications | 228.340 | 1.328 |
| Pending | 373.703 | 1.076 |
| Talent plans | 1424.199 | 130.876 |
| Dwell | 306.478 | 1.858 |
| Visibility | 238.000 | 2.768 |
| Chat | 1.042 | 2.057 |
| Project counts | 27.271 | 33.662 |
| Analytics writes, 1000 | 32.817 | 57.116 |

Recheck slower cases without other test traffic, compare execution plans and write overhead before changing indexes. Do not extrapolate database timings to page load.

## Screen coverage and resumption

138 rendered test fixtures including role and section variants. Admin 34, support 20, freelancer 27, company 23, client 16, guest 18. Chrome offline replay with local assets and reduced motion, both theme settings at 320×568, 390×844, 768×1024, 820×1180, 1024×768, 1180×820, 1440×900 and 1920×1080. Geometry checks after resize, not a pixel or content audit. 208 sidebar touch checks at widths 390 and 820. Zero touch count means not exercised. An early pass before layout settled was discarded. No claim of exhaustive route, state or device coverage.

Local evidence under storage/logs/qa8136-* includes before, optimized, slow, bench, stable, verified, touch and suite. Local Chrome scripts in storage/browser-check use temporary fixture HTML and are not portable test fixtures. Never publish test snapshots. Re-run WorkspacePagesTest on sanaa_test and regenerate fixtures after route or template changes.

## Operations handoff

1. On staging configure HTTPS, secure sessions, staff enrollment and sandbox callback monitoring. Review release-check again before switching payment keys.
2. Watch 5xx rate, request p95, failed jobs, scanner health and payment reconciliation. Route test alerts to the designated operator and require acknowledgement.
3. Restore an encrypted backup of database and private media into a separate empty environment with outbound mail and payments disabled. Verify row counts, sampled file hashes, private access controls and invoice totals. Record backup age and elapsed restore time. Keep production untouched.
4. Repeat an interrupted upload and duplicate sandbox payment notification. Require one settlement, no orphaned delivery and a recoverable user message.

## Regression suite

Before 129 tests and 2,645 assertions passed. Final isolated run 130 tests and 2,720 assertions passed in 118.314 s. See storage/logs/qa8136-final.txt. Timing is for the suite only.

## Round 2 | First load, concurrency and recovery

These results supersede the initial measurements for the changed landing pages. Port 8136, Chrome, fresh contexts, 1440 × 900. Both baseline and final removed the clay reel. No real user login, purchase, migration or live project edit.

| Workstream | Verification and next decision |
|---|---|
| 1 Performance | Gzip only for public JS/CSS 1 KiB to 4 MiB, separate validators and Vary, atomic compressed cache under storage/framework/cache keyed by content. Recheck on production-equivalent workers. Six simultaneous loads regressed locally. |
| 2 Access | Removed both public clay assets and the reel entry. Direct WebM and reel route returned 404. Retained originals outside public. No change to private media or account caches. Six isolated buyers checked for name leakage. |
| 3 UX | Only city and espresso remain. Loaded workshop images near the slider with a no-script fallback. Verified zero preliminary ad requests and successful image decoding after scroll at 390 and 1440. |
| 4 UI | Adjusted two-film panel proportions. 32 checks on / and /preview/logo across both themes and eight widths. Tested film selection by touch on the preview. No horizontal overflow or browser exceptions detected. Not a repeat of the entire 138-fixture matrix. |
| 5 Code | Added regression checks for listed and retired reels and partial upload retry. Shared presentation logic and existing endpoint policy. No broad controller rewrite. |
| 6 Reliability | UPLOAD_ERR_PARTIAL rejected with zero delivery rows. Valid retry succeeded. Existing sandbox mock verified duplicate settlement handling. Suite 130/130 with 2723 assertions, then new reel test and affected group 12/12 with 468 assertions, overlapping tests. No live gateway used. |
| 7 Operations | Synthetic roundtrip using session-only temporary tables, 30 records and 30 synthetic files. Verified all hashes and exact restored records, 26.7 ms local restore. Not an actual site backup or disaster recovery time. External monitoring, cloud recovery, staff production settings and live payment verification still open. |

### Browser comparison

| Measurement | Before | Final |
|---|---:|---:|
| Median isolated load, 3 visits | 960.8 ms | 941.8 ms |
| Median with six Chrome contexts, 3 batches of 6 | 1855.9 ms | 2105 ms |
| Slow network first load | 5746.6 ms | 3194.9 ms |
| Slow network first contentful paint | 4188 ms | 1492 ms |
| Slow network repeat | 2241.8 ms | 1476.3 ms |
| Resource bytes at initial sample, single reduced-motion visit | 1339251 | 521898 |

Browser endpoint /preview/logo. Slow network was one pair at 150 ms, 1.6 Mbps down, 0.8 Mbps up. Network sampling excludes HTML and deferred media. Public multi runs used reduced motion. Every navigation returned 200 with two cards. A preliminary gzip-only six-context median was 2020 ms. A cache trial overlapping DB activity reached 2439 ms. The final isolated median was still 13.4% worse than baseline. Do not treat this as a throughput improvement. Repeat with dedicated static file serving and a production worker pool before release. Cached file edits were revalidated (200, 304, 200). Retire obsolete asset-*.gz files during local cache maintenance.

Separate authenticated test on sanaa_test, six PHP processes with independent transactional buyer accounts, five timed requests each after warmup. 30/30 account and notification loads passed. Median 19 ms, nearest-rank p95 29.4 ms. These exclude HTTP, browser rendering and login. No users remained in the test database. This is a functional concurrency check, not a production capacity estimate.

### Repeat on 800,000 synthetic records

| Median ms | Baseline | Comparison |
|---|---:|---:|
| Chat, same query and index | 1.362 | 0.947 |
| Project counts, same query and index | 25.008 | 19.990 |
| Analytics dwell | 376.116 | 0.818 |
| Visibility | 270.284 | 0.843 |
| 1000 analytics inserts | 21.297 | 31.930 |

The first two are controls. Neither improved nor deteriorated conclusively. Same rows examined (30 and 10000). The database run overlapped some browser activity. Two extra indexes cost 10.633 ms per 1000 synthetic writes while substantially reducing read time. Kept existing schema, no claim of improved write speed. Rerun on a dedicated idle host before changing indexes.

Local evidence in storage/logs/qa8136-* with suffixes multi-before, multi-deferred, slowbase, deferredslow, buyer-1 through buyer-6, db2 and round2. Local scripts under storage/browser-check include multi.cjs, slow8136.cjs, buyers.cjs, ParallelPageTest.php, reels.cjs, ads.cjs and restore.php. Keep temporary evidence and snapshots out of source control.

## Round 3 | Four PHP workers and Mielle

[Request-level measurements](QA-CONCURRENCY.csv). Local only, PHP 8.2.12, OPcache enabled for CLI with timestamp checks. No package, schema, production or main branch changes. The earlier 6-session comparison remains historical. Do not mix its timings with this 12-session run.

### Setup and findings

8136 served the existing Laravel demo. Temporary 8137 distributed guest GET requests across four PHP processes on loopback 18141–18144, using the same router and public assets. The test dispatcher strips Cookie and Authorization and does not serve transactional or authenticated journeys. It is not a deployment configuration. The temporary pool was stopped and 8136 rechecked.

Four public warmup requests per port. Then 14 concurrent HTTP GETs per port, followed by two batches of 12 fresh Chrome contexts per port in order 8136, 8137, 8137, 8136. Identical /preview/logo including the three reels. 1440 by 900, reduced motion, analytics disabled. Chrome and servers shared one machine. Results are small local samples, not a capacity guarantee.

| Metric in ms | 8136 | 8137 |
|---|---:|---:|
| 14 concurrent HTML responses, median | 991 | 387 |
| 14 concurrent HTML responses, slowest | 1945 | 608 |
| Chrome navigation TTFB, median | 1320 | 455 |
| Chrome navigation TTFB, p95 | 3065 | 685 |
| Chrome load event, median | 4523 | 2094 |
| Chrome load event, p95 | 6409 | 3145 |
| Slowest Chrome load | 6484 | 3276 |

48/48 browser navigations returned 200 with three cards, no observed page exceptions or 4xx/5xx responses in the sampled load window. Median initial transfer about 556 kB on both servers. Median load fell 53.7%. This measures concurrent response and load, not video playback completion. Keep the development port unchanged. Use a real production worker pool and repeat with representative sessions before deployment.

### Seven workstreams

1. Performance. A four-worker trial relieved the observed queue. Larger authenticated staging workloads and sustained resource monitoring are still outstanding.
2. Access. Twelve transactional buyer identities in sanaa_test opened account and notifications concurrently in separate PHP processes. 60/60 timed requests succeeded. Each tested page excluded other buyers' test names, and each account page showed its owner. 780 assertions across 12 processes. No users remained afterward. Not an exhaustive privacy review or an HTTP login benchmark.
3. UX. Replaced retired reel with an original six-second silent 3D macaron spot. The product and brand are fictional. No outbound attribution link for the in-house concept. Verified actual Chrome playback past one second at 960 × 600.
4. UI. Three-card selection worked on both landing pages, 8 widths and 2 themes (32 checks). No detected overflow. No claim of physical device testing.
5. Maintainability. Reused the existing reel config and partial. Added poster and media endpoint coverage for all three scenes. Affected test group passed 12 tests and 472 assertions. This was not a full rerun of every test.
6. Reliability. The same affected group covers partial file rejection and retry, access and the demo workflow. The independent twelve-user run gave 34.65 ms median and 60.9 ms p95 inside Laravel while rendering ran separately on the machine. Excludes network and should not be compared with browser load. No live settlement or gateway outage tests.
7. Operations. Run node scripts/check-local.mjs 8136 for a one-shot health, reel selection and HTTP 206 playback check. Passed after pool shutdown. No external alerting or production backup restore. Prior synthetic drill remains the only recovery evidence.

Local scripts under storage/browser-check include pool.cjs, compare.cjs, extract.cjs, twelve.cjs, ParallelPageTest.php, three.cjs and play.cjs. The pool is temporary and loopback-only. The comparison must use guest requests only. Raw evidence under storage/logs/qa8137-*. No production infrastructure, cloud credentials or live payment operations were used.

## Round 4 | Authenticated local worker pool and portfolio credits

Run node scripts/serve-pool.cjs 8136 instead of artisan serve for the concurrent demo. The old public-only probe is retired. The launcher preserves cookie and authorization headers, streams bodies without retrying, binds to loopback and uses the local PHP binary with OPcache. Laravel session blocking is opt-in for this launcher using the shared cache lock store. Concurrent requests for one session can wait behind a long upload. This is not a production gateway.

Comparison used an isolated temporary MariaDB schema and HTTP clients on 8138 (single worker) and 8137 (four workers) rather than sending test payments to the main site. Two runs, five authenticated identities per batch, account and notifications, 60 timed calls per configuration. Client, company, freelancer, admin and support logged in via the correct portals. Staff completed test MFA. Session continuity was checked across both servers, all four workers and after logout. Login and password hashing are excluded from timings.

| Authenticated HTTP | Single | Four |
|---|---:|---:|
| Median ms | 217 | 96.5 |
| p95 ms | 349 | 176 |
| Max ms | 403 | 213 |

Two simultaneous deposit submissions produced one settled deposit. An isolated multipart JPEG delivery produced one deliverable. Two simultaneous final submissions produced one settled balance. Each simulated payment was 22000 cents. Testing used the local workflow, not a live Stripe charge. The disposable schema and restricted database account were removed. Raw timings are in storage/logs/qa-roles-first.json and qa-roles.json.

After switching the actual 8136 listener, four parallel requests preserved the pre-switch guest CSRF token. Smoke probes and browser playback succeeded for all three deep links. No existing business transaction was modified. Three new public, independent demo portfolio items were appended via LandingReelSeeder. No fake client order, review or payment was added. The two external clips retain footage attribution in their project descriptions. The landing page resolves the owners in one query and skips hidden, changed or inactive linked entries.
Full regression run on sanaa_test passed 132 tests and 2734 assertions in 160.589 seconds (storage/logs/qa-pool-suite.txt). The HTTP worker tests above are separate from PHPUnit.

## Round 5 | Default Windows launch

Supersedes the manual Node startup instructions above. On local Windows run php artisan serve with no options. The root URL http://127.0.0.1:8136/ now serves the approved logo landing page. Explicit host, port or retries retain standard Artisan behavior. Verified cold startup and four distinct PHP process IDs reporting OPcache enabled. The temporary diagnostic file was removed. Chrome followed all three work links from / and verified playback. The root and preview passed 32 reel layout checks. Full suite passed 132 tests and 2734 assertions. After skipping unused popular-work queries, the two related tests passed 53 assertions and the root health check passed again.
