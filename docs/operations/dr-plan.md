# Disaster recovery plan

Sprint 19.3 (B19.3, ADR 0099). **Targets:**
- **RTO (recovery time objective):** REOS serves people again within **1 hour** of a disaster.
- **RPO (recovery point objective):** under **5 minutes** of data is lost.

Production runs in **us-east-1**, and recovery runs in **us-west-2**. Items marked **AWS phase** are set up and proven when the AWS environment is built, at the end of the plan. Everything else is in the repository and runs in CI.

## 1. What holds data, and how each is protected

| What | Holds | Protection | Loss in a region outage |
| --- | --- | --- | --- |
| **PostgreSQL** (RDS, Multi-AZ) | Everything people enter | Automated backups with point-in-time restore, copied to us-west-2 (AWS phase). A logical dump each night, recorded with `reos:backup:record database` | Writes since the last transaction log reached us-west-2; within the 5-minute target (to be measured in the drill) |
| **Uploads** (S3) | Deal files, lesson media, recordings, avatars | Versioning, with replication to a us-west-2 bucket (AWS phase) | Objects not yet replicated (usually seconds) |
| **Redis** (ElastiCache, Multi-AZ) | Sessions, cache, queued jobs | Multi-AZ failover inside the region. Not backed up: the cache rebuilds itself. | People sign in again. Queued jobs are lost; see §4 |
| **Secrets** | App and credentials keys, vendor keys | Secrets Manager, replicated to us-west-2 (AWS phase). The vault's vendor keys live in PostgreSQL, encrypted | None |
| **Code and images** | The app | Git; container images in ECR, replicated to us-west-2 (AWS phase) | None |

**Not in scope:**
- **Meilisearch:** runs in the dev environment only. REOS's search runs on PostgreSQL (full text and pgvector).
- **Reverb:** holds nothing.

**Backups must bypass row-level security.**
- Every tenant table forces RLS (ADR 0015), so a `pg_dump` by the app's role (`reos_app`) would leave rows out without an error.
- Logical dumps use a role with `BYPASSRLS`. `scripts/dr-drill.sh` refuses any other role.
- A restore runs as the admin role too: as `reos_app`, RLS even hides rows from the foreign-key checks. Ownership then moves to `reos_app`.
- RDS snapshots and point-in-time restore copy storage, so RLS doesn't affect them.

## 2. Scenarios

| Scenario | What happens | Runbook | Expected time |
| --- | --- | --- | --- |
| A bad deploy | Roll back to the previous image. A migration's `down()` runs only if the release notes say it's safe | [deploy-rollback](runbooks/deploy-rollback.md) | 10 minutes |
| Data deleted or corrupted by mistake | Point-in-time restore to a new instance, just before the mistake; check it; copy the rows back or switch over | [restore](runbooks/restore.md) | 30–60 minutes |
| One availability zone lost | RDS and ElastiCache fail over by themselves; containers restart in the other zones | [service](runbooks/service.md) | 1–2 minutes (automatic) |
| The whole region lost | Restore in us-west-2 and move DNS | [region-failover](runbooks/region-failover.md) | Within 1 hour |
| A secret leaked | Rotate it | [secrets rotation](../security/secrets-rotation.md) | 30 minutes |

## 3. Region failover: the hour, step by step

| Minute | Step | Who |
| --- | --- | --- |
| 0 | The outside uptime monitor pages on-call (in-app alerts are down with the region). Confirm on the AWS Health Dashboard that it's the region | On-call |
| 5 | **Decide to fail over** (incident lead). Post on the outside status page; REOS's own `/status` is down with the region | Incident lead |
| 5–35 | Restore PostgreSQL in us-west-2 from the replicated backups, to the latest restorable time. Note that time: it is the RPO | On-call |
| 5–25 | **At the same time:** bring up the us-west-2 stack from infrastructure code, with the replicated images and secrets, pointed at the replica bucket | On-call (second) |
| 35–45 | Check the restored database: `php artisan reos:dr:verify` against the last nightly fingerprint, `migrate:status`, then `reos:tenancy:check` | On-call |
| 45–50 | Move DNS (realpod.app and tenant domains) to us-west-2. Records carry a 60-second TTL so the move takes effect quickly (AWS phase) | On-call |
| 50–60 | Smoke test as each role (sign in, open a deal, take a lesson). Start the scheduler and workers. Watch `/api/v1/health/scheduler` | On-call |
| 60 | Post "restored" on the status page. Record the drill or incident with `reos:backup:record drill --detail='{"rto_seconds": …, "rpo_seconds": …}'` | Incident lead |

## 4. After a recovery

- **Queued jobs lost with Redis are made up by scheduled work:**
  - **Billing:** `reos:billing:reconcile`, every 10 minutes.
  - **Ledger:** `reos:ledger:reconcile`, daily.
  - **Connections:** `reos:connections:sync` and `reos:calendar:catch-up`, every 15 minutes.
  - **Messages and notifications:** messages and held alerts (quiet hours) are in the database and still go out. Pushes, emails and texts that were queued are lost; send an announcement if it matters.
- **Uploads:** files uploaded in the last minutes may be missing. List deal files whose object is missing, and tell their owners.
- **Postmortem within five working days** ([on-call](on-call.md#after-an-incident)).

## 5. Drills

| Drill | Where | How often | Proves |
| --- | --- | --- | --- |
| **Restore drill** (`scripts/dr-drill.sh`) | CI, on every full run; staging, each week | Every change; weekly | A backup restores into a new database with every row, the same migrations and tenant isolation, and how long that takes |
| **Point-in-time restore** | Staging | Monthly | The restore runbook works, and the restored time is within 5 minutes of the target |
| **Region failover** | us-west-2, from staging | Before go-live, then every quarter | The whole hour: RTO under 1 hour, RPO under 5 minutes (**the Sprint 19.3 done-when, AWS phase**) |

Each drill is recorded with `reos:backup:record drill`. The last one's times are in `backup_runs`.

**First local result** (seeded demo, 248 tables): backup 1 s, restore and checks 5 s, every row matched. Production's size will make this longer; the staging drill sets the real number.
