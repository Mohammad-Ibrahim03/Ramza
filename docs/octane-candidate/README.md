# Isolated Octane candidate

These two Composer files replace their counterparts together in a **fresh copy** of the current project. Never install them in a running release. Keep the original lock for rollback. No vendor tree, test credentials, debug middleware or Windows binaries are included. The regular project retains its existing dependency set.

Use a PHP runtime with sockets enabled. Install the locked packages, audit the lock and check platform requirements. Supply a trusted compatible RoadRunner binary separately. Build views in a fresh release-specific directory. Do not share the lab view cache. The lab used PHP OPcache for CLI, recycled workers after 500 jobs and ran the HTTP listener on loopback. Reload all workers on every release, especially if timestamp validation is disabled.

The local comparison used a proxy with separate upload workers, a private scratch volume, database sessions, the database queue, three delivery workers and a local ClamAV daemon. A plain Octane listener alone does not reproduce this topology. Configure RAMZA_SESSION_BLOCK=true on every web process. Keep DB_QUEUE_RETRY_AFTER=480. For the Redis lock variant use CACHE_LIMITER_STORE=redis and SESSION_BLOCK_STORE=redis on all web entry points with a private, authenticated Redis service and consistent cache prefix. Keep session data in the database. Drain traffic before switching lock stores. Do not mix lock backends during a rolling deployment. Test unavailable Redis, worker termination and restart, restore and signed payment events in staging before moving any traffic.

The performance tests used temporary local databases and test identities. No live payment mode is enabled. The PHP integration suite uses a different test database and is not a browser load test. See ../performance-24.md for results.

## Failure and recovery checks

Build from the source revision with the Redis error handler, per-request SQL counters and Windows worker view paths. Retire compiled views with their inactive release after all workers stop. On the local test network, REDIS_FAST_FAIL=true configured PhpRedis default and cache connections for a 300 ms connect timeout, a 600 ms read timeout and zero retries. Keep this disabled on connections used for blocking jobs. Reassess the deadlines on the actual private network.

In isolated staging, record the authenticated account and unpaid invoice state, then stop only the disposable Redis service. Verify that account reads and the attempted payment receive a private 503 with Retry-After. Keep the same cookie when restoring the service. Confirm account identity, payment count and invoice state again. Never retry a payment from the error handler. See ../redis-faultRecovery.json.

Repeat the encrypted restore in a separate schema and private file root. Check the source inventory before copying, database objects, stable-table checksums, foreign keys and every available file digest. Keep a recovery key outside the backup location for an actual backup. The temporary QA snapshot in ../qa-restore.json was discarded.

Use a separate test-mode webhook destination for staging. Block the browser return, observe the ledger after a signed checkout event, then replay it and verify the same payment rows. A changed body must fail signature verification. The local HTTPS relay in ../stripe-verified.json does not test public DNS, certificate trust or inbound routing.
