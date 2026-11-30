# ADR 0109: Team campaigns, a monthly points statement, and community points that are never money

- Status: Accepted (B21.5)
- Date: 2026-11-30 (Sprint 21; spec in docs/sprints/S21-spec.md)

## Context

Bonus campaigns (A13.3a) let a brokerage give its agents extra points on a goal, funded from the brokerage's points account. That account also funds the points agents spend with the brokerage's own mentors (A17.1, decision 1). It goes negative by what the brokerage owes. Sprint 17 carried three gaps forward:

- **Teams can't run campaigns.** A team leader who wants a follow-up week for their team has to ask the broker to run one for everyone.
- **Nobody is billed.** The owed balance sits in the ledger, but no statement or invoice shows it.
- **Communities have no reason to come back.** Provider-led communities (B17.2) have posts and expert sessions, but nothing that rewards taking part.

The constraints:

- **The brokerage is the legal entity REOS bills,** and the designated broker controls what its staff may do (A15.2).
- **Community points can't become a thing of value.** A provider-led community that gave agents redeemable points would be a settlement-service provider giving agents something of value: the RESPA §8 problem B15.1 avoids.

## Decision

1. **Team campaigns.** `points_campaigns.team_id` (null: the whole brokerage).
   - A team campaign counts only for agents on that team. `DailyGoals` picks the brokerage-wide campaigns plus the agent's own teams' campaigns.
   - **Brokers** can aim a campaign at any of the brokerage's teams. A team that isn't theirs is refused.
   - **Team leaders** run campaigns for their own team once the designated broker gives them the new **Run bonus campaigns** duty (`BrokerageStaff::DUTIES`). Whatever they send, the campaign is for their team, and they see and end only their team's campaigns. Without the duty they see the list read-only.
   - **The brokerage funds every campaign.** Campaign rows stay the brokerage's, so a team leader signed in to the team works on them in the brokerage's tenant (`Tenancy::run`). Agents signed in to a team read them the same way.
2. **The points statement** (`App\Rewards\PointsStatements`, `points_statements`). It's built from the brokerage's points account in the ledger, so it always matches.
   - **Lines:** one per campaign (with the team), counting agents and points, and one per mentor for sessions, less refunds. 1 point = 1 cent.
   - **Closing:** on the 1st (`reos:points:statements`, 02:40 Central) last month closes once per brokerage, and only if something is on it. The lines are kept as they were.
   - **What the broker sees:** brokers (not team leaders) see this month so far, what's due, and closed months on Goals and rewards, on the web and from `GET /api/v1/organisation/rewards`.
   - **Paying:** REOS marks a statement paid on the tenant's Plan tab with a note (the invoice number). This posts `points_settled`, which brings the brokerage's account back up by that amount. It's audited and can't be paid twice.
3. **Community points** (`App\Communities\CommunityPoints`, `community_points`):
   - **Earning:** 2 points for a post that passes the check (three a day count) and 10 for coming to a session. A post taken down, or attendance unmarked, takes its points back.
   - **The leaderboard:** this month and all time, the top 10, and the member's own place. The owner doesn't earn, and a member can leave the board and still earn.
   - **Never money:** these points are a score only. They're kept apart from REOS points (the ledger), can't be redeemed, moved or paid out, and the page says so.

## Consequences

- **A team leader can run their team's incentives** without the broker giving up control of what the brokerage pays for.
- **REOS can invoice brokerages for points.** Statements are marked paid by hand for now, as sponsor pools are (B5.3). Card payment of a statement comes with production billing.
- **Communities reward taking part** without any RESPA exposure.
- **Statements aren't emailed yet.** The broker sees them on Goals and rewards. A monthly email can follow once production mail is live.

## Alternatives considered

- **Teams fund their own campaigns from a team account.** Rejected: teams aren't who REOS bills, and a separate account would split the brokerage's statement.
- **Community points as REOS points.** Rejected on RESPA grounds, and because a provider would be funding agents' rewards.
- **Charging the statement to the brokerage's subscription automatically.** Deferred: the gateways (B5.1–B5.2) charge orders for prices, not open amounts. Doing it properly needs invoice items at the gateway, which belongs with production billing.
