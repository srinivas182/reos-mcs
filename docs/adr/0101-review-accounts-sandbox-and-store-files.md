# ADR 0101: Review accounts in a sandbox, and the store files

- Status: Accepted (A20.1)
- Date: 2026-11-29 (Sprint 20; spec in docs/sprints/S20-spec.md)

## Context

Sprint 20.1 releases the phone app through App Store review and a Google Play staged rollout. It's done when both apps are approved.

- **Apple wants a demo account.** Guideline 2.1 asks apps with a login to "include demo account info (and turn on your back-end service!)".
- **Google wants sign-in details too,** under App access.
- **REOS needs sign-in and a role.** Reviewers need an account per role on production, with something to look at.

Two risks come with that:

1. **A reviewer's actions could reach real people.** REOS connects people across tenants by design: referrals between brokerages, provider requests, recruiting, messages, invitations.
2. **The store's privacy answers and permission texts must match what the app does.** Guideline 2.3 asks for accurate metadata, including privacy information. A check found that the contacts permission text said contacts "stay on your phone", while Phone contacts › Add copies them to REOS.

## Decision

1. **Review accounts are sandboxed.**
   - `users.sandbox` and `organisations.sandbox` mark them.
   - `reos:review:accounts` creates one per phone role in three review organisations, with sample content, and sets the password once.
2. **The sandbox holds at three points, chosen so no feature can forget it:**
   - **Messages:** `CentreNotification::via` passes its channels through `Sandbox::channels`. A sandboxed sender reaches only sandboxed recipients, never an address that isn't an account. Every notification picks its channels there, inside the sender's request, so 74 notifications are covered by one check. The three notifications outside the centre that go to other people (farm updates, referral email, client portal link) do the same; the digest goes only to its own person.
   - **Contact:** `Sandbox::guard` in the six services that start contact with another person (conversations, referrals, provider requests, provider connections, recruiting invites, invitations).
   - **Directories:** `Sandbox::sameSide` in the directories that list people from other tenants. The public provider directory never shows review accounts.
3. **The store files live in the repository** (`apps/mobile/store`):
   - listings in English (en-US) and Spanish (App Store es-MX, Play es-US);
   - iOS permission texts in both languages through Expo's `locales`;
   - `privacy.json`, the one source for App Privacy and Data safety. Each entry names its source in the code.

   `pnpm store:check` checks them in CI: store limits, both languages, the app's wording rules, permission texts matching `app.json`, and valid privacy categories.
4. **One text per permission.** iOS keeps one usage description per key. Three plugins set the microphone (and two the camera) with different words, so whichever ran last won. All plugins now share one text that covers every use. The contacts text now says when contacts are copied to REOS.

## Consequences

- **Reviewers can try everything,** including messages and referrals, among themselves. Nothing reaches a real person, and real people never see them.
- **A new cross-tenant feature needs the guard,** and a new directory needs `sameSide`. CLAUDE.md now says so, beside the security rules.
- **The files change with the app.** A new permission, new data collected or a headline feature changes `apps/mobile/store` in the same PR, and CI catches drift in permission texts.
- **Scheduled work isn't guarded by the actor check.** It has no signed-in person, so jobs that later act for a review account (a farm update) are guarded by their own sender. That's the reason `FarmUpdateMail` and `ReferralEmail` pass their sender explicitly.

## Alternatives considered

- **A built-in demo mode.** It needs Apple's prior approval, and it shows a different app from the one people use.
- **Review accounts on staging.** The store build talks to production, and a separate build for review is what Guideline 2.1 warns against.
- **Guarding each of the 74 notifications.** It's easy to miss one, and every new notification would need remembering.
