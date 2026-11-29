# ADR 0097: Security headers, dependency audits and secret rotation

- Status: Accepted (A19.2a)
- Date: 2026-11-29 (Sprint 19; spec in docs/sprints/S19-spec.md)

## Context

Sprint 19.2 asks for an external pen test, OWASP ASVS level 2, secrets rotation, a WCAG 2.2 AA audit and a Spanish review. It is done when no high or critical finding is open. The pen test needs staging on AWS, so it runs at the end of the plan. Before it runs, REOS should fix what a pen tester finds first:

- **No security headers.** Responses had no content security policy, no `X-Frame-Options`, no HSTS, and they sent `X-Powered-By`.
- **Known-vulnerable dependencies.** `composer audit` flagged Symfony 7.4.22/23. `pnpm audit` flagged high-severity advisories in nanoid, lodash-es and KaTeX (through the whiteboard and Markdown packages).
- **No way to rotate the app key.** Laravel reads old data with `APP_PREVIOUS_KEYS`, but data stays encrypted with the old key until it's written again, so the old key could never be retired. The credentials vault already had `reos:credentials:rekey`.
- **API answers had no cache rule.** Laravel's default (`no-cache, private`) still lets a browser keep personal data on disk.

## Decision

1. **`SecurityHeaders` middleware on every response:**
   - **A content security policy with a fresh nonce per request.** Scripts run only from REOS with the nonce. `Vite::useCspNonce` puts it on every Vite tag, and the two inline scripts in `app.blade.php` carry it. There is no `unsafe-inline` or `unsafe-eval` for scripts.
   - **Styles allow inline attributes.** React sets `style` attributes, and a nonce can't cover those. The risk is low: CSS can't run script.
   - **Images, media, frames and connections allow any HTTPS origin.** Mux, S3, LiveKit, Sentry, PostHog and tenant-chosen video hosts can't be listed up front. Scripts are the part that matters, and they stay locked.
   - **Reverb's socket origin** comes from `reos.realtime_origin`, so a local `ws://` socket works.
   - **Only REOS can frame REOS** (`frame-ancestors 'self'`). `object-src 'none'`, `base-uri 'self'`, and forms post only to REOS or HTTPS.
   - **`upgrade-insecure-requests` and HSTS are sent only over HTTPS.** On plain HTTP (a developer's machine) the upgrade would break every request.
   - **Other headers:** `nosniff`, `X-Frame-Options: SAMEORIGIN`, `strict-origin-when-cross-origin`, a Permissions-Policy (camera, microphone and location for REOS only; no payment or USB), COOP `same-origin-allow-popups` (OAuth pop-ups still work), and `X-Powered-By` removed.
   - **`/api/*` answers get `Cache-Control: no-store, private`** unless the endpoint chose a private `max-age`.
2. **Dependency audits in CI quick checks:** `composer audit`, and `pnpm audit --prod --audit-level high`, before Pint. Fixed now by:
   - updating Symfony;
   - pnpm `overrides` for nanoid 3 and 5, lodash-es and KaTeX, which stay within each package's major version.

   Four moderate advisories remain, in glob and minimatch. They come from Sentry's React Native build plugin and only run at build time.
3. **`reos:secrets:reencrypt`:**
   - Reads each encrypted column's raw ciphertext and decrypts it with any known key, then writes it back encrypted with the current key. It writes straight to the database, because Eloquent compares decrypted values and would see no change.
   - Covers invitation secrets, offline keys, portal tokens, SSO secrets, contract text, and two-step secrets and recovery codes.
   - Runs as the platform tenant and fails if any value can't be read.
   - With `reos:credentials:rekey`, every key REOS holds can now be rotated: `docs/security/secrets-rotation.md`.
4. **`docs/security/asvs-l2.md`** is the ASVS level 2 checklist. Every row names the code or test that proves it. Pen-test findings get recorded at its end.

## Consequences

- **A new inline script needs the nonce** (`nonce="{{ Vite::cspNonce() }}"`), or the browser blocks it. `SecurityHeadersTest` checks that the page's scripts carry it.
- **A new third-party script origin must be added to `script-src` on purpose.** Widgets that inject scripts (chat bubbles, tag managers) are therefore blocked by default.
- **A high-severity advisory in any production dependency now fails CI.** Fix it with an update or an override, never by lowering the level.
- **Rotation is now a routine task,** done once a year and whenever someone with access leaves.

## Alternatives considered

- **`spatie/laravel-csp`.** It's another dependency for one policy we can state in 30 lines.
- **Strict-dynamic with hashes.** Vite's tags change on every build, so nonces are simpler.
- **Leaving rotation to "re-save everything".** It can't be proven, and the old key could never be retired safely.
