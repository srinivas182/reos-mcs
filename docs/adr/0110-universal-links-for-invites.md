# ADR 0110: Invite links open the app through universal links and App Links, on REOS addresses only

- Status: Accepted (C21.6)
- Date: 2026-11-30 (Sprint 21; spec in docs/sprints/S21-spec.md)

## Context

Invites reach people as links and QR codes:

- a brokerage, team, school or association invitation (`/invite/{token}`, A15.1);
- a community's link or QR code (`/join/community/{code}`, B17.2);
- an invite-and-earn link (`/join/{code}`, B14.3b).

Each one opens a web page. Someone who has the app, or installs it, starts again there: they type the code, or they never find the invite. Sprint 17 carried this forward as "universal links for invite QR codes".

Invite links are on the tenant's own address, `<slug>.reos.com` (A4.1), or on its own domain once that's verified (A4.2). The app's associated domains are fixed when it's built. The Apple team id and the Android signing fingerprints come from the store accounts, which aren't set up yet (apple-developer and google-play in the register).

## Decision

1. **The association files** are served on every REOS address by `AppLinksController`:
   - `/.well-known/apple-app-site-association`, and the root `/apple-app-site-association` that Apple also tries;
   - `/.well-known/assetlinks.json`.

   Both are JSON with no redirect, cached for an hour. They're built by `App\Mobile\AppLinks` from `REOS_APPLE_TEAM_ID`, `REOS_MOBILE_BUNDLE_ID`, `REOS_ANDROID_PACKAGE` and `REOS_ANDROID_SHA256`. These are public values, not secrets.
2. **Only invite paths are claimed:** `/invite/*`, `/join/community/*` and `/join/*`. Every other link keeps opening on the web.
3. **Not served until set up:** until the team id and fingerprints are set, both files answer 404, and invite links open on the web as today. Values that look wrong are refused.
4. **Checked:**
   - `reos:mobile:app-links` fetches both files on reos.com and a tenant address through the app, and checks the status, JSON type and contents.
   - The launch check has an **App links** line: a warning until the values are set, and a failure if a file is wrong.
5. **The app:**
   - `app.json` declares `applinks:reos.com` and `applinks:*.reos.com` (iOS), and verified intent filters for `/invite/` and `/join/` on the same hosts (Android).
   - `+native-intent` and `lib/appLinks.ts` route a link to its screen. Links on other hosts are ignored, so a look-alike domain can't open an invite screen.
6. **Kept through sign-in:** an invite opened while signed out waits through sign-in and the 60-second setup, then opens. A new-phone check or the Face ID offer comes first.
7. **The screens:**
   - **`/invite/{token}`** opens the join screen that Me › Join another brokerage uses, checked at once, with no code to type. The move API takes `token` beside `code`, and a used link says it's closed rather than mistyped.
   - **`/join/community/{code}`** was already the app's community invite screen. A QR code keeps `via=qr`.
   - **`/join/{code}`** opens Referrals with the code filled in.

## Consequences

- **One tap from the invite to the right screen in the app,** and the web page when the app isn't installed.
- **A tenant's own domain** (such as learn.texasrealtors.com) isn't in the app's build, so its invite links still open on the web. Adding domains needs an app release, so it's done per tenant on request.
- **Before TestFlight and Play,** the values go in the production environment and `reos:mobile:app-links` must pass. That step is in the store accounts' notes in the register.

## Alternatives considered

- **Claiming every path.** Rejected: links people expect on the web (client portals, coordinators' shared files, public pages) would open the app, or the App Store.
- **A redirect service or deferred deep links** (Branch, Firebase Dynamic Links). Rejected: a new vendor and tracking for something the platforms do natively. Firebase Dynamic Links has also been shut down.
- **Per-tenant domains in the app build.** Deferred, as above.
