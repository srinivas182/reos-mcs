# ADR 0088: Association member sync, sign-in and member CE

- Status: Accepted (A18.1a)
- Date: 2026-11-29 (Sprint 18; spec in docs/sprints/S18-spec.md)

## Context

Texas REALTORS® keeps its members in a membership system: NRDS numbers, member types, local associations and dues. REOS already had generic association single sign-on (A4.2c, SAML 2.0 or OpenID Connect), but it didn't know who the association's members are:
- an SSO sign-in created or linked an account by email only;
- the CE wallet's "Texas REALTORS® member record" step always said "Not connected".

Associations run RAMCO, Rapattoni or their own system. Which one, and which fields, is still an open question for the client (PRD).

## Decision

1. **Member records** (`association_members`, RLS on the association) carry:
   - the NRDS number, name, email, member type and status (active, suspended or dropped);
   - the local association, office, licence number, joined and paid-through dates.
   Each sync is recorded in `association_member_syncs` (source, counts, error).
2. **A membership feed interface** with three sources:
   - the **simulator** (Texas members including the demo personas, with NRDS numbers that the test identity provider also sends);
   - a **CSV export**, as a full file. The association's API driver comes once its access is confirmed.
   Records missing from a full feed are **dropped**. The nightly `reos:association:sync` runs every association; Sync now and Import run it on demand.
3. **Matching** is by NRDS number first, then verified email, never by name. The sync links a record to an existing account with that verified email. Sign-in links by the NRDS number the association's identity provider sends:
   - SAML attributes `nrdsId`, `NRDS`, `memberId` and others;
   - OIDC claims `nrds_id`, `member_id`.
   The number is carried in `SsoClaims::memberId`.
4. **Sign-in with association credentials:**
   - a suspended or dropped record can't sign in through the association (`sso.errors.notMember`), checked before any account is made;
   - a matched record is linked to the account;
   - the association vouches for a member whose record carries the account's verified email, so an agent who already uses REOS at a brokerage outside the association can link. It never vouches for a super admin.
5. **Member CE:** linked active members' CE against their Texas licence (`CeRequirements`). Each member is one of:
   - done or on track;
   - behind: under 60 days left, or under six months with less than half done;
   - overdue;
   - no Texas licence;
   - not signed in yet.
   The association **nudges** everyone behind, or one member, at most once a week each (`CeNudge`, kind CE renewal).
6. **The CE wallet** shows the member record as connected once the member is linked.
7. Every sync, link and nudge is audited on the association.

## Alternatives considered

- **Matching by name and office.** Wrong merges across 140,000 Texas agents; never.
- **Creating REOS accounts for every synced member.** Accounts without consent or sign-in. Records stay records until the member signs in or already has a verified account.
- **Treating any association sign-in as membership.** The membership system, not the identity provider, says who's in good standing.

## Consequences

- Until the membership API is connected, associations use CSV exports. The register entry `texas-realtors-membership` stays "Not started" for access.
- Member access ends with the next sync after a member is dropped, and at once for new sign-ins.
