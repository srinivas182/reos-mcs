# ADR 0096: Load tests, query budgets, foreign-key indexes and fair queues

- Status: Accepted (A19.1)
- Date: 2026-11-29 (Sprint 19; spec in docs/sprints/S19-spec.md)

## Context

Sprint 19.1 asks for load tests at 2× the launch target (100,000 concurrent users, 20,000 requests a second), tuning, a second cell, and fair queues per tenant, done when p95 is under 300 ms at 2× load. The AWS environment comes at the end of the plan, so the 2× run waits for staging. What can be done in the code now is to remove what would break p95 at load, and to keep it from coming back.

A probe of every parameter-free GET endpoint, called as each of the nine demo personas, found three problems:

- **Credential lookups ran once per integration.** One screen ran the same query 320 times (519 queries for the social accounts list), and the catalogue ran 64.
- **Integration settings were read once per tool**, up to 160 times a request.
- **269 foreign keys had no index**, including 43 on `user_id` and 30 on `organisation_id`. PostgreSQL doesn't index foreign keys on its own, and row-level security filters on `organisation_id` on every query.

Queues had no lanes: an association's announcement to every member sat in the same line as another tenant's sign-in code.

## Decision

1. **Read once per request.** The credential vault and the integration settings are scoped bindings, reset by Octane between requests and by the worker between jobs. Each loads every row once. Any write drops the copy (model events, the vault's own writes, and `MonitoringRuntime::forget`). A study plan looks up the calendar once for its 14 days instead of once a day.
2. **Index every foreign key** in one migration (171 tables, 269 columns). `reos:db:index-check` runs in CI and fails on any new foreign key without an index. On a large production table, build the index `CONCURRENTLY` first (database runbook).
3. **A query budget for every API read** (`tests/Feature/Performance/QueryBudgetTest`). Every persona calls every parameter-free GET endpoint on the demo data. Each call must not return a server error, must run 150 queries or fewer, and must repeat no single SELECT more than 10 times. That last limit is the signature of an N+1 that grows with the data.
4. **Queue lanes:** workers take `urgent, default, billing, connections, content, bulk` in that order. Each notification takes its kind's lane:
   - urgent: sign-in, payment, a session starting;
   - bulk: announcements, weekly reports, the morning brief, a state going live, CE renewal nudges;
   - everything else: default.
5. **Fair shares per tenant:** `FairPerTenant` job middleware lets each tenant start a set number of heavy jobs a minute (`REOS_TENANT_JOBS_PER_MINUTE`, 120 by default). Over that, a job goes back on the queue for a few seconds. It's on contact imports and contract reviews. Waiting doesn't count as a failed attempt (`retryUntil` with `maxExceptions`). Connection syncs already had per-owner and per-vendor limits (`SyncConnection`).
6. **k6** (`load/k6`): weighted journeys per role. `smoke.js` runs in CI on the seeded demo data. `load.js` holds the 2× target, with thresholds per journey, and runs against staging. `reos:load:tokens` mints tokens for the demo personas (refused in production) and removes them afterwards.

## Alternatives considered

- **`Model::preventLazyLoading()` everywhere.** It would flag every lazy relation, including harmless ones, across 1,500 tests. The query budget catches what matters (repeats that grow with the data) at the endpoint level.
- **Laravel Horizon's per-queue balancing alone.** It balances queues, not tenants. A big tenant still fills a queue, so the fair share works per tenant inside each queue.
- **Indexing foreign keys only where a slow query showed up.** Deletes (account deletion, tenant removal) scan every referencing table, and those scans are invisible until data is large. Indexing all of them is the PostgreSQL default advice; the write cost is small at REOS's write rates.

## Consequences

- Local smoke on the seeded demo, 5 users for 30 seconds on the development server: no failed requests, p95 138 ms.
- The 2× target, the second cell (a second app cluster, plus a read replica for reports) and tuning from real traces wait for the AWS environment. The scripts, thresholds and tokens are ready for it.
