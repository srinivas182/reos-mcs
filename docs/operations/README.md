# Operations

How REOS is run, kept safe and recovered (Sprint 19.3, ADR 0099).

- [Disaster recovery plan](dr-plan.md): the targets (back within 1 hour, under 5 minutes of data lost), what protects each kind of data, the failover hour and the drills
- [Alerts](alerts.md): every alert, what sets it off, its severity and runbook
- [On-call](on-call.md): the rotation, what to do when paged, who to tell, postmortems
- [Launch and hypercare](launch.md): the run-up, the go or no-go meeting with `reos:launch:check`, launch day, two weeks of hypercare and the first feedback round (C20.3)
- [Pilot tenants](../pilot/README.md): provisioning each tenant from its file, and [admin training](../pilot/admin-training.md) (B20.2b)
- **Runbooks:**
  - [service](runbooks/service.md)
  - [queue](runbooks/queue.md)
  - [errors](runbooks/errors.md)
  - [integration](runbooks/integration.md)
  - [backup](runbooks/backup.md)
  - [failed-jobs](runbooks/failed-jobs.md)
  - [scheduler](runbooks/scheduler.md)
  - [restore](runbooks/restore.md)
  - [region-failover](runbooks/region-failover.md)
  - [deploy-rollback](runbooks/deploy-rollback.md)
- **Security:**
  - [secrets rotation](../security/secrets-rotation.md)
  - [ASVS L2 checklist](../security/asvs-l2.md)
- **Restore drill:** `scripts/dr-drill.sh` runs in CI on every full run, and records each drill in `backup_runs`
