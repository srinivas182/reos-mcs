# Runbook: no recent backup

**Alert:** `backup` (no good database backup recorded in 26 hours), or AWS Backup's job-failed event. **Severity:** SEV2: nothing is broken yet, but the safety net is.

## Check

1. **AWS Backup › Jobs** (us-east-1): did tonight's job run, fail or expire? Its message gives the reason.
2. **RDS › Automated backups:** is point-in-time restore still current (latest restorable time within minutes)? If yes, the RPO target still holds; only the nightly copy is missing.
3. **Did the job run but not record itself?** The job's completion hook calls `php artisan reos:backup:record database --location=<snapshot id>`. If the snapshot exists, record it by hand with the same command.

## Fix

- **Job failed:** start an on-demand backup in AWS Backup now; fix the cause (permissions, a KMS key, the copy to us-west-2) in the infrastructure code.
- **Logical dump failed:** check that its role still has `BYPASSRLS` (`select rolbypassrls from pg_roles where rolname = '<role>'`). Without it the dump is refused by `scripts/dr-drill.sh`, and would be incomplete anyway.

## Check it worked

`backup_runs` has a new good `database` row, and the alert closes on the next minute's check.
