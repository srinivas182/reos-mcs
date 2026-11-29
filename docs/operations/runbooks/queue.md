# Runbook: a queue backlog

**Alert:** `queue` (more than 500 jobs waiting on one queue). **Severity:** SEV2.

Lanes, in priority order (ADR 0096): `urgent, default, billing, connections, content, bulk`.

## Check

1. **Platform health** › Queues: which lane, how many are waiting, and whether failed jobs are rising too.
2. **Are workers running?** Look at the worker service's running tasks in ECS. If none are running, the deploy or the cluster is the problem.
3. **Is one tenant flooding it?** Contact imports and contract reviews are fair-queued per tenant (`FairPerTenant`, 120 a minute each). A backlog made of their released jobs is working as designed; it drains at the fair rate.

## Fix

- **Workers stopped:** restart the worker service. After a deploy, `php artisan queue:restart` makes running workers pick up new code.
- **Not enough workers:** scale the worker service out (it scales on queue depth in the AWS phase; raise the maximum if it's at it).
- **A job that fails and retries forever:** see [failed-jobs](failed-jobs.md). Pause the lane while you fix it: `php artisan queue:pause redis:<lane>`, then `queue:resume` afterwards.
- **`bulk` only** (announcements, weekly reports): it can wait. Say so in the incident and let it drain.
- **Never** `queue:clear` a lane without the incident lead: it deletes the jobs.

## Check it worked

The waiting count falls on Platform health, and the alert closes once the lane is under 500.
