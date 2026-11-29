# Runbook: the scheduler stopped

**Page:** the outside check of `GET /api/v1/health/scheduler` answered 503 twice: the minute health check hasn't run in 3 minutes. **Severity:** SEV1.

Every alert inside REOS runs on the scheduler, as do syncs, billing reconciliation, reminders and digests. While it's stopped, nothing else will tell you what's wrong.

## Check

1. **ECS › the scheduler service:** is exactly one task running? (Each task runs `php artisan schedule:work`; jobs use `onOneServer`, so two are safe but zero is not.)
2. **Its logs:** a crash loop on start (a bad environment variable or secret), or a job hanging the loop.
3. **The database:** the health check writes to it. If the database is down, follow [service](service.md) instead.

## Fix

- **No task:** start one (set the desired count to 1). If it won't start, roll back the last deploy ([deploy-rollback](deploy-rollback.md)).
- **A hung job:** `withoutOverlapping` locks expire, but a stuck process holds the loop. Restart the task.

## Check it worked

`/api/v1/health/scheduler` answers 200 within two minutes. Then open Platform health: any alerts that should have opened while it was stopped open now.
