# ADR 0090: School CE status from TREC, fixes and settings

- Status: Accepted (A18.2)
- Date: 2026-11-29 (Sprint 18; spec in docs/sprints/S18-spec.md)

## Context

A11.3 lets a school report CE to TREC: REOS either builds TREC's file or submits for the school. After submission the school saw only "submitted". TREC accepts or rejects each line, usually over a wrong or inactive licence number, and schools find out weeks later from an angry student. School-wide facts (TREC provider number, the authority for REOS to submit, contacts, the instructors' share of paid sessions) were scattered or hard-coded.

## Decision

1. **TREC's CE Posting System sits behind an interface** (`App\Licences\Ce\TrecCePosting`: `submit`, `status`), bound in `AppServiceProvider`.
   - The simulator gives a `SIM-` reference at once. It rejects a line whose licence number isn't six or seven digits, or whose TREC licence record isn't active; everything else is accepted.
   - The live driver replaces the binding when TREC grants access (register entry `trec-ce-reporting`).
2. **Status per batch and per line.**
   - `ce_reports` gains `trec_status` (pending, accepted, partly rejected, rejected) and `trec_checked_at`.
   - REOS submissions check TREC right after submitting. `reos:ce:trec-status` re-checks open batches hourly, and the school can press **Check** on any batch.
   - Rejected lines carry TREC's reason into Rejected (A11.3).
3. **Fix and resubmit.**
   - The school corrects the licence number on a rejected completion (`ce_completions.licence_fix`, audited). The completion goes back to Ready with the fixed number for the next batch.
   - **Ask the student** sends `CeLicenceCheck` (mail and in-app), at most once a day per completion (`fix_requested_at`).
4. **School settings** (`organisations.school_settings`, JSON): TREC provider number, contacts, the standing authority for REOS to submit (who gave it and when, kept until withdrawn), and the instructors' default share of paid sessions (50–100%, 70% unless set). `SessionBookings` uses the share for instructor sessions. Every save is audited with before and after.
5. **Instructor management** stays on the A7.1b screen (invite, courses, avatar consent, deactivate and restore); the split comes from settings.

## Alternatives considered

- **Polling TREC only on demand.** Schools forget; an hourly job finds rejections while the student is still reachable.
- **Editing the licence number on the student's profile.** The licence belongs to the student and is verified (A4); the fix applies only to this completion's report line, and the student is asked to correct their profile.
- **A per-instructor split now.** One school default covers the pilot schools; a per-instructor override can come later without a migration of the share logic.

## Consequences

- The simulator answers at once. A real TREC driver may take a day, so `pending` is a normal state on screen.
- REOS still reports only courses the school holds approval for; association events (ADR 0089) are reported by the association.
