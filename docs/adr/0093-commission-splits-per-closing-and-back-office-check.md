# ADR 0093: Commission splits per closing on the closings report, and the back-office gap check

- Status: Accepted (B18.1b)
- Date: 2026-11-29 (Sprint 18; spec in docs/sprints/S18-spec.md)

## Context

The closings report (A16.3, ADR 0078) shows closings and volume by agent, team and month, matched to the transaction tool. Split sheets (B14) record each closing's commission split, and QuickBooks Online (B17.3, ADR 0087) books signed sheets as journal entries. A broker still couldn't see, for one period, the split behind each closing, whether the agent signed, whether it was booked, and which closings had no sheet. Sprint 16 carried this to Sprint 18. The Sprint 18 done-when for the back office is that every back-office web screen is live.

## Decision

1. **Splits on the closings report** (`Reports::closings` gains `splits`):
   - every split sheet whose closing date falls in the period, for agents in the viewer's scope: the whole brokerage and its teams for a broker, one team for a team leader;
   - each row shows the gross, brokerage, team and agent shares in cents, the agent's status (sent, signed or questioned), and **booked** when the QuickBooks export of that sheet is posted;
   - totals for the period;
   - **missing:** closed deals in scope with no split sheet.
2. Sheets are read at platform level (they're RLS-scoped to the team), filtered to the viewer's organisations and agents, so another brokerage never sees them.
3. **Gap check:** each back-office item in the Web App Journey has a live page and a feature test. The list is below, and the navigation test pins the menu.

| Back-office screen | Route |
| --- | --- |
| Overview | `/dashboard` |
| Tenants | `/admin/tenants` |
| People | `/admin/people` |
| States | `/admin/states` |
| Content and approvals | `/admin/content` |
| Integrations | `/admin/integrations` |
| Payment gateways | `/admin/gateways` |
| Plans and pricing | `/admin/plans` |
| Provider categories | `/admin/provider-categories` |
| AI and credits | `/admin/ai` |
| Points | `/admin/points` |
| Features and releases | `/admin/features` |
| Compliance and audit (privacy requests and appeals) | `/admin/compliance` |
| Moderation | `/admin/moderation` |
| Platform health | — (B18.2, next) |

## Alternatives considered

- **A separate payouts report.** The broker's question is per closing ("what did this deal pay, to whom, and is it booked"), so it sits on the closings report beside the volume it explains.

## Consequences

- Amounts are cents, as split sheets store them. Volume stays in dollars, as deals store it.
