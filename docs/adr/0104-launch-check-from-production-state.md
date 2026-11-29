# ADR 0104: The launch check reads production's own state

- Status: Accepted (C20.3)
- Date: 2026-11-30 (Sprint 20; spec in docs/sprints/S20-spec.md)

## Context

Sprint 20.3 is the go or no-go review, the launch on September 14, 2027, two weeks of hypercare and the first feedback round. Its done-when in the repo is that `reos:launch:check` reports go or no-go from production's own state, and that the launch and hypercare runbook is written.

Launch checklists usually live in a document. Someone ticks each line from memory or a screenshot, and nobody can tell whether a tick is still true on launch morning. REOS already measures most of what a launch depends on:

- **Monitoring and backups:** health checks and the scheduler heartbeat, platform alerts, and backup and drill records (B18.2, B19.3).
- **Checks that run in CI:** tenant isolation and foreign-key indexes (A1, A19.1).
- **The beta fix list's done-when** (B19.4).
- **Integration modes:** what the register enables at launch, and the mode each integration is in (B3).
- **The review accounts and pilot tenant files** (A20.1, B20.2b).

## Decision

1. **`App\Monitoring\LaunchReadiness` reads those sources and returns checks.** Each check has an area, a name, a result (pass, warn or fail), what was found, and the runbook that fixes it. There are seven areas:
   - **Configuration:**
     - production mode with debug off;
     - an HTTPS address on the tenancy domain;
     - secure cookies;
     - real email;
     - Redis for queues and cache.
   - **Platform:**
     - no pending migrations;
     - tenant isolation forced;
     - every foreign key indexed;
     - the scheduler running;
     - services answering;
     - no open alert.
   - **Backups:**
     - backups expected and recent;
     - a weekly restore drill;
     - a region failover drill that met RTO 1 hour and RPO 5 minutes.
   - **People:**
     - at least two super admins with two-step for on-call;
     - the six store review accounts, all sandboxed.
   - **Closed beta:** no open blocker, and the top ease-of-use issues fixed. Open reports are a warning.
   - **Integrations:**
     - every integration the register enables at launch is live;
     - beta ones are at least on their test system.
   - **Pilot:** each tenant file in `docs/pilot/tenants` (not templates) is a tenant that is active or on trial, has an admin who has accepted, and has its domain live if the file names one.
2. **It only reads.** It doesn't send, queue, call a vendor or write. A test checks the tables before and after, and that no notification went out.
3. **`reos:launch:check [--pilot=] [--json]`** prints the table and GO or NO-GO, and exits 1 on a no-go, so a deploy step can gate on it. The JSON goes into the launch log at the meeting.
4. **Any fail is a no-go; a warning needs a named acceptance.** The runbook (`docs/operations/launch.md`) says so, and the meeting doesn't vote a fail away.
5. **No nested Artisan calls.** The tenancy and index checks now expose their logic (`CheckTenancy::inspect`, `IndexCheck::problems`), which both their commands and the launch check use. Calling a command from inside a command replaced the outer command's output.

## Consequences

- **Go or no-go comes from evidence.** The same command answers in the meeting, on launch morning and after every hypercare deploy.
- **Some things stay outside the check:**
  - **App Store approval and the Play rollout:** the stores have no API REOS uses; they are read from the consoles.
  - **The outside status page and paging:** set up in the AWS phase.
- **New launch criteria are added as checks,** with a test. A list in a document isn't enough.

## Alternatives considered

- **A checklist document only.** Rejected: it can't say whether a line is still true.
- **A page in the back office.** Deferred: the meeting needs a record (the JSON) and a deploy step needs an exit code. A page can be added on top of `LaunchReadiness` later.
- **Calling the existing commands from the check.** Rejected: nested calls hide their output and only give an exit code, without the reason.
