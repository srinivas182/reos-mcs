# Alerts

Every alert REOS raises, what sets it off, who is told and what to do (B19.3, ADR 0099). An alert without a runbook isn't finished.

## Inside REOS

`PlatformAlerts` checks every minute, after the health check (`reos:health:check`).
- An alert opens once and stays open until the problem clears; then it closes itself.
- Opening one notifies the super admins through the notification centre, on the urgent queue lane and on the channels each admin chose. It also shows on **Platform health** (`/admin/health`).

| Alert | Opens when | Severity | Runbook |
| --- | --- | --- | --- |
| `service` | The database, cache, queue or storage failed the last two health checks | SEV1 | [service](runbooks/service.md) |
| `queue` | More than 500 jobs are waiting on one queue | SEV2 | [queue](runbooks/queue.md) |
| `errors` | Over 5% of at least 100 requests failed in the last 15 minutes | SEV1 | [errors](runbooks/errors.md) |
| `integration` | A tool is paused, by the kill switch or by its health checks | SEV3 (SEV2 for DocuSign, Stripe or an MLS) | [integration](runbooks/integration.md) |
| `backup` | Where backups run (`REOS_BACKUPS_EXPECTED`), no good database backup was recorded in 26 hours | SEV2 | [backup](runbooks/backup.md) |
| `failed_jobs` | More than 25 jobs failed in the last hour | SEV2 | [failed-jobs](runbooks/failed-jobs.md) |

## Outside REOS

These page on-call directly. They keep working when REOS, or the whole region, is down. They're set up in the AWS phase.

| Check | Pages when | Severity | Runbook |
| --- | --- | --- | --- |
| Uptime: `GET /api/v1/health` from three regions, every minute | Two regions fail twice in a row | SEV1 | [service](runbooks/service.md) |
| Scheduler: `GET /api/v1/health/scheduler` every minute | 503 twice in a row: scheduled work, and so every alert above, has stopped | SEV1 | [scheduler](runbooks/scheduler.md) |
| RDS: CPU, free storage, replica lag, connections (CloudWatch) | CPU > 80% for 10 minutes; storage < 15%; lag > 60 s; connections > 80% of the limit | SEV2 | [service](runbooks/service.md) |
| Load balancer: 5xx (CloudWatch) | Over 2% for 5 minutes | SEV1 | [errors](runbooks/errors.md) |
| AWS Backup job failed (EventBridge) | Any failed or expired backup job | SEV2 | [backup](runbooks/backup.md) |
| AWS Health: an event in us-east-1 affecting RDS, ECS, ElastiCache or S3 | Any open issue | SEV1 | [region-failover](runbooks/region-failover.md) |

## Severity

| Severity | Means | Respond within | Who |
| --- | --- | --- | --- |
| **SEV1** | People can't use REOS, or data is at risk | 15 minutes, day or night | On-call. The incident lead joins within 30 minutes |
| **SEV2** | Part of REOS is degraded, or a safety net (backups, jobs) is failing | 1 hour in working hours; 4 hours otherwise | On-call |
| **SEV3** | One tool or a small group is affected; there's a workaround | Next working day | On-call, as a ticket |

## Adding an alert

1. Add the check to `PlatformAlerts` (inside) or to the monitoring stack (outside).
2. Add its text in `health.alerts.<kind>`, in English and Spanish.
3. Write its runbook in `docs/operations/runbooks/`, and add its row here.
4. Test that it opens and that it closes.
