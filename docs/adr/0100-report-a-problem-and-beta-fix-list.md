# ADR 0100: "Report a problem" and the beta fix list

- Status: Accepted (B19.4)
- Date: 2026-11-29 (Sprint 19; spec in docs/sprints/S19-spec.md)

## Context

Sprint 19.4 is the closed beta: 40 pilot users across every role use REOS on production for two weeks, with a daily fix list. It's done when no blocker is open and the top 10 ease-of-use issues are fixed.

What REOS needed for that:
- a way for pilot users to say what went wrong from wherever they are, on the web and the phone;
- context, so nobody has to write back and ask "which page, which role, which phone?";
- one list the team triages each morning, which shows the done-when directly.

Beta invitations and demo accounts already exist:
- **Invitations:** a pilot tenant's admin invites people from People, with their role and language; `reos:preview:pilots` creates moderated pilot accounts in the preview.
- **Demo accounts:** the nine journey personas have one account per role.

## Decision

1. **"Report a problem" on every signed-in screen.**
   - **Web:** an item in the person menu in the top bar opens a sheet.
   - **Phone:** a row on Me opens a sheet, like Me's other sheets.
   - The person picks what it is (something's broken, hard to use, an idea), says what happened, and can add a screenshot (PNG, JPEG or WebP, up to 5 MB).
   - The sheet says plainly what else is sent.
2. **Context is collected for them, and limited:**
   - **From the web:** the page, its title, the app version, the browser, the window size, the language, text size and time zone, and the last five error messages the page saw. These are messages only, with no stack and no data, from `lib/recent-errors.ts`.
   - **From the phone:** the screen before Me, the app version and build, the phone model and system, the language, text size and time zone.
   - **Kept only if known:** each field has a maximum length.
   - **From the server:** the person's role and organization come from REOS, so a device can't claim another role.
3. **Problem reports are REOS's own support data** (`problem_reports`):
   - There's no `organisation_id` and no RLS. Staff triage across tenants, and the organization is part of the context.
   - Screenshots are kept privately and only staff can open them (`can:audit.view`), with `no-store`.
   - They're images only, checked by type and content. They're not virus-scanned like deal files, because only staff open them, in a browser, as images.
4. **The beta fix list** (`/admin/beta`, back office) has the done-when on top:
   - open blockers;
   - the top ease-of-use issues fixed, out of 10. They're ranked by how many reports each has, counting reports marked as its duplicates.
   - It also shows open and new-today counts.

   Below, reports are listed worst first. The board shows all open ones, or one day's.

   Triage sets:
   - severity (blocker, major, minor);
   - status (triaged, fixing, fixed, won't fix, duplicate of another report);
   - "ease-of-use issue";
   - an assignee among REOS's staff;
   - an issue link (https) and a note.
5. **The page sweep now covers the back office.** It turns on two-step sign-in for the admin persona through Fortify (computing the authenticator code), and turns it off afterwards. 37 back-office pages that two-step had kept out of the sweep are now checked in both passes. Three issues found there are fixed:
   - two feature-switch labels;
   - a people-list link label;
   - two wide tables that a keyboard couldn't scroll.

## Consequences

- **Pilot users report in under a minute,** and the team doesn't have to ask follow-up questions about where.
- **The daily stand-up runs from one page,** and the beta's done-when is a number on it, not a judgment.
- **The feature stays after the beta.** "Report a problem" is useful in production; the fix list is the support queue's first version.
- **Not yet:** the person isn't told when their report is fixed. That needs a notification kind and settings, and comes with Sprint 20's support work.

## Alternatives considered

- **A vendor widget (Jira Service Management, Zendesk, Sentry user feedback).** Each needs a script origin in the content security policy and a data agreement. It wouldn't know the role in use, and it would send pilot users' words outside REOS. It could be connected later through the integrations register.
- **Email to a support address.** No context, no triage state and no done-when.
- **Automatic screenshots (html2canvas).** Too heavy for every page, unreliable with our styles, and it would capture whatever is on screen without the person choosing it.
