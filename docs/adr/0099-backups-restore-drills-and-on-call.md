# ADR 0099: Backups, restore drills, alerts and on-call

- Status: Accepted (B19.3)
- Date: 2026-11-29 (Sprint 19; spec in docs/sprints/S19-spec.md)

## Context

Sprint 19.3 asks for a disaster recovery drill in us-west-2, backups and restores, runbooks, alerts and on-call. It's done when recovery takes under 1 hour and under 5 minutes of data is lost. The drill in us-west-2 needs AWS, which comes at the end of the plan.

What existed:
- a nightly `pg_dump` on the preview server;
- platform alerts for services, queues, errors and paused tools (ADR 0094);
- no runbooks;
- no way to show that a backup restores completely, or to notice that backups had stopped.

The first local drill found two problems that would have hit a real recovery:

1. **A backup by the app's role leaves rows out without saying so.** Every tenant table forces row-level security (ADR 0015), and a `pg_dump` by `reos_app` sees only what RLS lets it see.
2. **A restore by the app's role fails.** With RLS forced, even the foreign-key checks run while adding constraints can't see the rows they check: 92 errors on the demo data.

## Decision

1. **Fingerprints prove a restore.**
   - `reos:dr:fingerprint` records each table's rows, highest numbered id and latest change, plus the migration count. It leaves out tables the running app always writes: cache, sessions, jobs and metrics.
   - `reos:dr:verify` checks a copy against a fingerprint. Nothing may be missing; with `--exact`, everything must match.
   - Both run from Artisan, so they see every tenant (platform scope).
2. **The restore drill, `scripts/dr-drill.sh`:**
   - fingerprint the database;
   - dump it as a role that bypasses RLS (it refuses one that doesn't);
   - start the clock;
   - restore into a new database as the admin, then hand ownership of everything to the app's role;
   - verify the rows, `migrate:status` and `reos:tenancy:check` (RLS survived);
   - stop the clock.

   It records the recovery time and data loss with `reos:backup:record drill`, and fails outside the plan's limits.
   - **In CI:** it runs in Platform tests on the seeded demo, with `--exact`, using the PostgreSQL 17 tools from the service image.
   - **Weekly on staging:** it runs against staging (AWS phase).
3. **Backups record themselves.**
   - Each backup calls `reos:backup:record database|files` when it finishes (AWS Backup's completion hook in production) and writes a `backup_runs` row.
   - Where backups are expected (`REOS_BACKUPS_EXPECTED`), the new **`backup` alert** opens when no good database backup was recorded in 26 hours.
4. **More alerts:**
   - **`failed_jobs`:** more than 25 jobs failed in an hour.
   - **Scheduler heartbeat:** every alert runs on the scheduler, so a stopped scheduler silences them all. `GET /api/v1/health/scheduler` answers 503 when the minute health check hasn't run in 3 minutes, for an uptime monitor outside AWS. It is public, rate-limited and shows no data.
5. **Operations docs** in `docs/operations/`:
   - the DR plan: targets, what protects each kind of data, the failover hour and the drill schedule;
   - every alert, with its threshold, severity and runbook;
   - ten runbooks;
   - on-call: rotation, paging, communication and blameless postmortems.
6. **Migrations expand, then contract.** A release adds columns and tables; removing them waits for a later release. A rollback then never needs a `down()` that loses data. This applies from Sprint 19 on.

## Consequences

- **Every full CI run proves a backup restores completely,** with tenant isolation intact, and times it.
- **A backup that stops running pages on-call within a day,** not when it's needed.
- **A stopped scheduler pages on-call within three minutes,** from outside REOS.
- **Logical backups and restores need a role with `BYPASSRLS`.** It's created in the AWS phase, kept to backup duty and stored in Secrets Manager.
- **The us-west-2 drill (the done-when) is still to be run,** and is listed in S19-spec §0 for the AWS phase. The plan's numbers are targets until then.

## Alternatives considered

- **Comparing checksums of every row.** That's exact, but slow on production sizes; counts, highest ids and latest changes catch lost data, which is the risk.
- **Turning off `FORCE ROW LEVEL SECURITY` during restores.** That weakens the protection exactly when the system is least watched. Restoring as the admin and handing over ownership keeps the policies intact.
- **Relying only on RDS snapshots.** They're the main protection, but don't catch a restore that's missing tenant rows or a schema mismatch, or prove the time it takes. The drill does.
