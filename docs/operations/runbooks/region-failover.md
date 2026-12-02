# Runbook: region failover (us-east-1 → us-west-2)

**When:** us-east-1 can't run REOS (AWS Health shows an outage in RDS, ECS, ElastiCache or S3) and it won't be back soon. **Severity:** SEV1. **Decided by:** the incident lead. **Target:** serving again within 1 hour, with under 5 minutes of data lost.

The minute-by-minute plan is in the [DR plan](../dr-plan.md#3-region-failover-the-hour-step-by-step). These are the commands and checks for each step. Details marked **AWS phase** are filled in when the environment is built.

## 1. Decide (minutes 0–5)

- Is it the region, or just us? Check AWS Health and the outside uptime checks from three regions.
- **Fail over** if the outage is expected to last more than 30 minutes, or there's no estimate. Failing back later takes a planned window.
- Post on the outside status page.

## 2. Database (minutes 5–35)

- RDS › Automated backups › Replicated (us-west-2) › Restore to point in time › **Latest restorable time**. Write that time down: it sets the data loss.
- Use the instance class and parameter group from the infrastructure code (AWS phase).

## 3. Stack (minutes 5–25, at the same time)

- Apply the us-west-2 stack from the infrastructure code, with the database endpoint from step 2 (AWS phase).
- **Images:** the replicated ECR repository, the same tag as production.
- **Secrets:** the replicas in us-west-2.
- **Uploads:** the replica bucket (`FILESYSTEM_DISK` and bucket settings).

## 4. Check (minutes 35–45)

From a task in us-west-2:

```bash
php artisan migrate:status            # nothing pending
php artisan reos:tenancy:check        # RLS on every tenant table
php artisan reos:dr:verify /path/to/last-nightly-fingerprint.json   # nothing missing
```

## 5. DNS (minutes 45–50)

Point realpod.app, the apex and `*.realpod.app`, and tenant custom domains at the us-west-2 load balancer (AWS phase: Route 53 failover records).

## 6. Smoke test (minutes 50–60)

- Sign in as each demo role; open a deal, a lesson and messages.
- `/api/v1/health` and `/api/v1/health/scheduler` answer 200.
- Start the workers and the scheduler.

## 7. Afterwards

- Make up for lost queued work ([DR plan §4](../dr-plan.md#4-after-a-recovery)).
- Record it with `reos:backup:record drill`, with the real RTO and RPO.
- Write the postmortem.
- **Failing back** to us-east-1 is a planned change: replicate back, choose a quiet window, and repeat steps 4–6.
