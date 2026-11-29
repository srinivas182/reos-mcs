# Runbook: restore data (point in time)

**When:** data was deleted or corrupted (a bad migration, a bug, a mistaken bulk action), and the database itself is fine. **Severity:** SEV1 if many people are affected; otherwise SEV2.

**Never restore over production.** Restore a copy beside it, check it, then copy rows back or switch over.

## Steps

1. **Find the moment.** When did it happen? Use the audit log (Admin › Compliance), the deploy time, or Sentry. Pick a time a minute before it, in UTC.
2. **Stop the damage:** roll back the deploy, turn off the flag, or pause the tool.
3. **Restore a copy:** RDS › Restore to point in time, to a new instance, `reos-restore-YYYYMMDD`, in the same VPC (AWS phase: infrastructure code has a ready target).
4. **Check the copy:** run `php artisan reos:dr:verify <last nightly fingerprint>`, `migrate:status` and `reos:tenancy:check` against it (set `DB_HOST` to the copy).
5. **Choose:**
   - **A few tenants or tables lost rows:** copy them back with SQL, as a role that bypasses RLS, in a transaction. Have a second engineer review the statements first.
   - **Everything is wrong:** switch the app to the copy (change the database secret, then restart the web, worker and scheduler services). Writes since the chosen time are lost; that's the incident's data loss.
6. **Record it:** `php artisan reos:backup:record drill --detail='{"rto_seconds": …, "rpo_seconds": …, "reason": "restore"}'` and write the postmortem.

## Practise it

`scripts/dr-drill.sh` does steps 3–4 against a dump in CI on every full run. The monthly staging drill does them with RDS ([DR plan](../dr-plan.md#5-drills)).
