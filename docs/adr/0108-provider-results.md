# ADR 0108: Provider results count requests and connections, never referrals

- Status: Accepted (B21.4)
- Date: 2026-11-30 (Sprint 21; spec in docs/sprints/S21-spec.md)

## Context

Providers (lenders, inspectors, title, coordinators and the rest) pay a flat monthly fee for a verified profile (B15, ADR 0074). Sprint 16 carried forward "provider results (responses and connections over time)". A provider wants to know whether the profile is worth it.

The obvious measure, business closed through referrals, is the one REOS must not use. RESPA §8 forbids paying for settlement-service referrals, and the network's rules (B15.1) keep REOS's fees flat for that reason. A results page that counted closings or referral value would suggest the fee buys referrals.

## Decision

1. **`App\ProviderNetwork\ProviderResults`** reports the last six months from REOS's own records:
   - **Requests the provider sent,** and how agents answered: yes, no, no answer in 14 days, or still waiting. The yes rate counts only answered requests.
   - **Agents who connected first,** from the directory.
   - **Connections:** the agents the provider works with now.
   - **Reply time:** the median minutes from an agent's first message to the provider's first answer, in two-person conversations over the last 90 days.
   - **Files shared with them,** for coordinators, and their **rating** (reviews REOS removed don't count).
   - **Month by month:** requests sent, yeses, and agents who connected.
2. **Never referral fees, closings or deal values.** The page says so in plain words.
3. **Where it shows:**
   - **Web:** **Results** in the provider sidebar now opens `/provider/results`. Their community's results (B17.2) follow on the same page.
   - **Phone:** Me › Results.
   - **API:** `GET /api/v1/provider/results`.
4. **Only the provider's own.** Someone without a provider profile gets a 404.

## Consequences

- **Providers can judge their profile and their own responsiveness** without REOS measuring anything RESPA forbids.
- **The `/community/results` page stays** for links already shared. The sidebar points to the combined page.
- **Profile views aren't counted.** REOS doesn't record them, and adding view tracking is a privacy decision for a later sprint.

## Alternatives considered

- **Closings or revenue attributed to the network.** Rejected on RESPA grounds.
- **A chart library.** Deferred: a table is accessible, prints, and reads the same at the largest text size.
