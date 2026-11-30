# ADR 0106: Coordinators outside REOS get a one-time link to one file

- Status: Accepted (A21.2)
- Date: 2026-11-30 (Sprint 21; spec in docs/sprints/S21-spec.md)

## Context

Agents share deals with transaction coordinators by part, until closing (B17.1, ADR 0085). Until now, the coordinator had to be on REOS as a verified provider the agent is connected with. Many Texas coordinators work by email, file by file, and won't join a platform for one agent. Sprint 17 carried forward "coordinators who aren't on REOS (email-only access)". The client portal (B14.2, ADR 0065) already gives a person without an account a link, but that link is the key for 180 days. A coordinator's view holds more of the file, so this needs to be stricter.

## Decision

1. **A share can go to an email address.** On `deal_shares`, `coordinator_id` becomes optional, alongside `guest_name`, `guest_email` and `guest_locale`. The agent shares from the deal on the web or the phone.
   - **The same parts** (dates, documents, parties) are switched the same way.
   - **Messages stay off:** they need an account to reply in.
   - **The brokerage's approval** (A21.1) applies, so no email goes out while a share waits.
   - **Someone already on REOS** as a coordinator the agent is connected with is refused here, and shared with as an account instead.
2. **The link works once and expires.**
   - **The token:** 48 random characters. Only its SHA-256 is stored, as with the portal, but the plaintext is never stored. It lasts 14 days unused.
   - **Opening it** spends it, records `guest_opened_at`, audits `coordinator.guest_opened`, and starts a 12-hour session for that file only. The browser is then redirected off the link, so the token isn't left in history or sent as a referrer.
   - **A forwarded copy that has been used** shows "Open your shared file" and nothing else.
3. **A new link, only to the address the agent gave.** The page asks for the coordinator's email.
   - If it matches an open share, a new link is emailed.
   - The page says the same thing either way, so addresses can't be probed.
   - It's limited to 3 requests per 10 minutes.
4. **Read-only and server-rendered** (`resources/views/shared-files`), like the portal: no app shell, no account, noindex. The page shows the deal and its stage, the parts that are on, and the agent with an email button.
5. **Access ends as for coordinators on REOS:** at closing or cancellation, when the agent removes it, and in the daily sweep. Ending also clears any unused link.
6. **Review accounts can't share by email:** `Sandbox::guard` refuses it (A20.1, CLAUDE.md), and the email's channels go through `Sandbox::channels` with the agent as sender.

## Consequences

- **A coordinator outside REOS can't tick a checklist or message in the app.** The page points them to joining REOS as a coordinator for that.
- **Anyone who can read the coordinator's inbox can open the file,** as with any emailed link. One-time use, 14-day expiry, a 12-hour session, the end at closing and an audit entry for every open limit the exposure.
- **No new vendor.** Email goes through the existing mail setup.

## Alternatives considered

- **A light account (password or passkey) for the coordinator.** Rejected for the pilot: it adds a sign-up for a one-file job, and coordinators who want more can join as providers.
- **The portal's long-lived link.** Rejected: a forwarded link would keep working for months.
- **A code by email at each visit.** Deferred: a one-time link with a session gives the same protection in fewer steps. A code can be added if pilots ask for it.
