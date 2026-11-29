# Runbook: a service is failing

**Alert:** `service` (the database, cache, queue or storage failed two health checks in a row), the outside uptime check, or an RDS CloudWatch alarm. **Severity:** SEV1.

## Check

1. **Platform health** (`/admin/health`) › Services: which part, since when, and how slow its last checks were.
2. If REOS itself won't load, read the health check directly: `php artisan reos:health:check` in a running container (ECS Exec) prints each part.
3. **AWS Health Dashboard:** is it AWS? If a whole service in us-east-1 is out, go to [region-failover](region-failover.md).

## Fix, by part

| Part | Likely cause | Do |
| --- | --- | --- |
| **database** | Failover in progress (1–2 minutes), connections exhausted, storage full | **Failover:** wait two minutes. **Connections:** look at RDS connections; restart the web service so pools reopen; check for a runaway job (`queue` runbook). **Storage:** raise allocated storage (RDS can grow it online), then find what grew (`select relname, pg_size_pretty(pg_total_relation_size(oid)) from pg_class order by 2 desc limit 10`) |
| **cache** / **queue** | ElastiCache failover, or memory full | **Failover:** wait. **Memory:** the queue is the usual cause, so see [queue](queue.md). People are signed out if Redis was replaced; that's expected |
| **storage** | S3 permissions changed, or an S3 outage | Check the task role's policy hasn't changed (CloudTrail). Uploads fail and downloads may too; post on the status page |

## Check it worked

- The alert closes itself within two minutes of the part passing again.
- Uptime on Platform health shows the gap; note it in the incident.
