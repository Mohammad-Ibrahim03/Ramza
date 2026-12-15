# RAMZA performance review

## Reproducing the measurements

Run the local PHP development server from PowerShell with `./scripts/serve-fast.ps1` (Windows XAMPP, port 8011). It enables OPcache for that process with timestamp validation. The existing server on port 8000 is independent. Do not expose a PHP development server to the Internet.

Chrome load timings below use localhost GET resources only, five measured reloads after a warmup, browser cache disabled by routing. The median navigation load event does not include later lazy images or interaction with a 3D model. The after measurements include both PHP runtime and application changes. The SQL counts came from separate Laravel kernel runs with array cache and sessions.

| Surface | Median load before / after (ms) | Median TTFB before / after (ms) | SQL queries before / after |
|---|---:|---:|---:|
| Find talent | 1393 / 266 | 921 / 129 | 5 / 4 |
| Maryam overview | 2626 / 401 | 1346 / 119 | 11 / 7 |
| Portfolio gallery | 4829 / 828 | 2806 / 457 | 7 / 4 |
| 3D project | 2135 / 384 | 818 / 223 | 8 / 5 |

The name search fell from five SQL queries to four and the logo brief from twelve to ten. The controller comparison used eighteen descriptions with rank and rating sorts. All 188 first-page result tuples (user, unrounded score, match percentage) matched the previous controller and provider. This tests parity on the current dataset. It does not measure relevance against human labels or guarantee global recall beyond the existing 300-candidate shortlist.

Three batches of eight simultaneous HTML GETs (24 per server) succeeded. Median and p95 went from 2054 / 3751 ms to 266 / 531 ms. An additional 100-request burst from one IP on the fast server produced 82 successes on the first pass. A second pass recorded 85 HTTP 200 and 15 HTTP 429. Keep rate limits enabled. This is a development-server result, not multi-host production sizing.

## Measurements by route

Use an isolated, migrated `sanaa_test` database and set `RAMZA_PROFILE_TESTS=1` in the testing environment before running the suite. The opt-in test listener appends route names and timings to `storage/logs/test-routes.jsonl`. The accompanying CSV aggregates successful named GET requests in the final run. Columns show sample counts and separate maxima for query count, SQL time and request handling time after route matching. Multiple scenarios can share the same route. Binary downloads, redirects, external providers and unvisited pages are not fully covered. The support ticket high-water query count fell from 34 to 30 by reusing loaded messages and combining archive counts. Prioritize the ticket history and conversation list for the next production trace.

## Runtime choices

* The scheduler checks for missing public highlights and weekly ranking snapshots. Run the standard Laravel scheduler to keep this warm. Requests still populate missing entries and enforce current visibility. Do not cache private rendered HTML or personalized ranking results.
* Web queries lasting 150 ms or more log a route name, query hash and duration without SQL bindings. Use staging traces to choose a threshold for deployment.
* Chat already fetches incremental messages using IDs. Page-number navigation stays available for ranked lists. Computed scores, substring filters and stable page links make a blanket cursor or full-text replacement unsuitable without further parity tests.
* The configured cache remains database-backed. Redis needs a server and a PHP client in the deployment environment. Benchmark network cost before migrating.
* New chat scope fields are additive. Legacy ambiguous messages after proposal history are excluded from summaries. Additional paid scope uses a separate linked proposal, approval and invoice. Existing contractual revisions remain within the existing project.
* Drafts use sessionStorage bound to the Laravel session and account. Do not use the mechanism for passwords, financial credentials, files or acceptance of terms. Storage quota, private browsing and disabled JavaScript may prevent recovery. File selection must be repeated after a reload.
