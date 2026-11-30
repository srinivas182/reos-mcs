# ADR 0105: Coordinator requests in the approvals queue

- Status: Accepted (A21.1)
- Date: 2026-11-30 (Sprint 21; spec in docs/sprints/S21-spec.md)

## Context

An agent shares a deal with a transaction coordinator by part: dates, documents, parties and messages (B17.1, ADR 0085). The coordinator usually works outside the brokerage, so the share gives an outside business part of the brokerage's file. Some brokerages want to decide that first. ADR 0072 planned for this: coordinator requests would join the one approvals queue as its fourth kind once coordinators arrived.

## Decision

1. **A brokerage setting, off by default:** `approval_settings.coordinator_approval`.
   - Only the designated broker changes it, and the change is audited (`approvals.settings`).
   - While it's off, nothing changes: a share is live at once, as before.
2. **While it's on, a new share is `pending`.**
   - The coordinator gets nothing: no notification, no file on their board, and a 404 on the file.
   - Whoever can decide hears of it (`CoordinatorShareRequested`, in the Approvals notification kind). The agent sees **Waiting for your broker's approval**.
3. **A fourth kind in the queue: `coordinator`.** It shows the agent, the coordinator and their business, the deal, and exactly which parts the coordinator would see.
   - **Approve:** the share goes live, and the coordinator is told as if it had just been shared.
   - **Send back:** it needs a note. The share ends as `declined` with that note, which the agent sees on the deal and in a notification (`CoordinatorShareDecided`, in "Your broker's decisions").
4. **Who decides:** a new staff duty, **Approve coordinator shares** (`approve_coordinators`).
   - The designated broker always holds it.
   - Office admins and team leaders hold it once the designated broker gives it to them.
   - A team leader sees only their team's requests.
   - Overdue requests go to the office admins who hold the duty, through the existing fallback.
5. **A waiting share ends with the deal.** Closing or canceling the deal ends it, and so do the daily sweep and any attempt to approve it afterwards.
6. **Audit:** `coordinator.requested`, `coordinator.approved` and `coordinator.declined` are recorded at the deal's brokerage, as the other share events are.
7. **Expand only:** the migration adds `decided_by`, `decided_at` and `decision_note` to `deal_shares`, and widens `approval_fallbacks.kind` to 16 characters, because "coordinator" is longer than the existing kinds. Two notification kinds were renamed on screen to fit what they now cover: "Post approvals" is now "Approvals", and "Your broker's decisions on posts" is now "Your broker's decisions".

## Consequences

- **Brokerages that don't opt in see no change,** apart from the new duty in the staff list.
- **A share that was live before the setting is turned on stays live.** The setting applies to new shares only.
- **Coordinators outside REOS** (A21.2) go through the same approval.

## Alternatives considered

- **A separate coordinator inbox.** Rejected: ADR 0072 keeps one queue, so nothing waits unseen.
- **Approval always on.** Rejected: most brokerages trust their agents' coordinators, and the plan adds no friction by default.
- **Reusing the "approve posts" duty.** Rejected: who approves marketing and who approves sharing files are different decisions in many brokerages.
