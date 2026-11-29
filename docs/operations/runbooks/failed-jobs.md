# Runbook: jobs failing

**Alert:** `failed_jobs` (more than 25 failed in the last hour). **Severity:** SEV2.

## Check

1. `php artisan queue:failed`: which job classes, and the exception of the newest ones.
2. **One class, one cause?** Usually a vendor (a connection sync), a bad deploy or a bad record.
3. **Sentry:** the same exception, with its stack and tenant.

## Fix

- **A vendor is down:** pause the tool ([integration](integration.md)); the jobs stop failing. Retry them after it's back.
- **Our bug:** roll back or fix forward. Then retry: `php artisan queue:retry all`, or by id.
- **Jobs that can't ever succeed** (the record was deleted): `php artisan queue:forget <id>`. Never `queue:flush` without reading what's there.

## Check it worked

New failures stop, and the alert closes when the last hour drops back under 25.
