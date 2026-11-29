# Sprint 19 spec: Hardening

- **Dates:** plan Aug 16 – Aug 27, 2027; built from 29 November 2026.
- **Phase:** 5, hardening and pilot launch (sprints 19–20).
- **Sources:**
  - REOS Sprint Plan v1.0 (Sprint 19: 19.1–19.4);
  - REOS Project Requirements Document v1.0 (non-functional requirements);
  - the Sprint 18 wrap-up (carried forward).
- **Gate (end of Phase 5):** the Texas pilot is live (Sprint 20).

## 0. Scope adjusted: what can be done before AWS

Every Sprint 19 done-when needs production on AWS (decided Nov 2026: AWS staging, TestFlight and Play come at the end), plus an outside penetration-test firm and 40 real pilot users. Sprint 19 therefore builds everything that lives in the code, so the AWS phase only has to run it. Each sub-sprint says what's done now and what runs on AWS.

| Plan item | Built now (in the repo) | Runs in the AWS phase |
| --- | --- | --- |
| 19.1 Load and performance | k6 journeys per role, with a smoke run in CI. A query budget on every API read. Foreign-key indexes, with a CI check. Request-scoped caches. Queue lanes and fair shares per tenant | The 2× run (100,000 users, 20,000 requests a second), the second cell, a read replica, tuning from traces |
| 19.2 Security and accessibility | Security headers and a content security policy. An ASVS level 2 checklist with evidence. Dependency scans in CI. Secrets rotation. A WCAG 2.2 AA sweep of every page. The Spanish glossary check | The external penetration test, and fixing its findings |
| 19.3 Resilience | Backup and restore scripts, with a timed local restore drill. Runbooks, the alert list and the disaster recovery plan | The drill in us-west-2 (recovery within 1 hour, data loss under 5 minutes) and on-call |
| 19.4 Closed beta | "Report a problem" on web and phone, with context. The daily fix-list board. Beta invitations. Demo accounts for each role | 40 pilot users on production for two weeks |

## 1. Dependencies

- AWS accounts and the staging environment, for every "runs in the AWS phase" item.
- A penetration-test vendor (CREST- or OSCP-certified testers), booked about four weeks ahead.
- Pilot users from Texas REALTORS®, the pilot brokerages and the school (Nelle).

## 2. Market leaders: what they do, where they fall short, what we do

| Area | Common practice | Where it falls short | REOS |
| --- | --- | --- | --- |
| Load testing | A one-off load test before launch | Regressions creep back in after launch | k6 journeys per role run in CI on every change, and the 2× script is ready for staging. A query budget fails the build on N+1 queries |
| Security | An annual pen-test PDF | Findings sit outside the delivery process | ASVS level 2 is tracked as a checklist with evidence in the repo, with dependency scans and security headers checked in CI |
| Accessibility | Component checks, or manual audits | Whole pages and journeys go unchecked | Every story is already checked with axe. Sprint 19 adds a sweep of every page |
| Beta feedback | Screenshot-and-text tools (TestFlight feedback, Instabug) | Reports arrive without the role, tenant or screen | Each report carries the role, tenant, journey screen, app version and recent errors, and lands on a daily fix list |

## 3. Sub-sprints

### A19.1 Load and performance (Team A + DevOps)

- k6 tests at 2× target (100,000 concurrent, 20,000 requests a second); tuning; a second cell; fair queues per tenant.
- **Done when:** p95 is under 300 ms at 2× load (AWS phase). In the repo: the CI smoke passes, and every API read stays within its query budget.
- **As built, A19.1** (ADR 0096):
  - **Probe:** each of the nine personas called every parameter-free GET endpoint. The worst was the social accounts list: 519 queries, with the same credential query 320 times. The catalogue made 64 credential queries; integration settings were read once per tool, up to 160 times. After the fixes the worst endpoint makes 114 queries, the social accounts list 44.
  - **Fixes:**
    - the credential vault and the integration settings are request-scoped (`IntegrationSettingsCache`), read once and dropped on any write;
    - a study plan looks up the calendar once for its 14 days.
  - **Indexes:** one migration indexes all 269 unindexed foreign keys across 171 tables. `reos:db:index-check` runs in CI.
  - **Query budget:** `QueryBudgetTest` fails if any API read errors, runs more than 150 queries, or repeats a SELECT more than 10 times.
  - **Queues:**
    - lanes `urgent, default, billing, connections, content, bulk`, with notifications routed by kind (`NotificationKind::lane`);
    - `FairPerTenant` job middleware on contact imports and contract reviews (120 a minute per tenant by default);
    - the preview worker and Platform health list the new lanes.
  - **k6:** `load/k6` has `smoke.js` (in CI, on the seeded demo) and `load.js` (2×, thresholds per journey, for staging); `reos:load:tokens` mints the tokens. Local smoke: no failed requests, p95 138 ms.
  - **Tests:** `Performance/QueryBudgetTest`, `Performance/FairQueuesTest`, `Performance/LoadTestTokensTest`.

### A19.2 Security and accessibility (Team A)

- External penetration test, OWASP ASVS level 2, secrets rotation; WCAG 2.2 AA audit; Spanish review.
- **Done when:** no high or critical findings are open.
- **As built, A19.2a: security** (ADR 0097):
  - **Headers:** `SecurityHeaders` on every response.
    - A content security policy with a fresh script nonce per request (no `unsafe-inline` or `unsafe-eval` for scripts), `frame-ancestors 'self'` and `object-src 'none'`.
    - HSTS and `upgrade-insecure-requests` over HTTPS only.
    - nosniff, a Permissions-Policy and COOP; `X-Powered-By` removed.
    - `/api/*` answers are `no-store` unless an endpoint chose a private max-age.
    - A Playwright check of sign-in and signed-in pages showed no policy violations.
  - **Dependencies:** `composer audit` and `pnpm audit --prod --audit-level high` run in CI quick checks. Both now pass, after a Symfony update and overrides for nanoid, lodash-es and KaTeX. Four moderate build-time advisories remain (glob and minimatch, from Sentry's React Native plugin).
  - **Rotation:** `reos:secrets:reencrypt` re-encrypts every encrypted column with the current app key, so `APP_PREVIOUS_KEYS` can be emptied. The runbook is `docs/security/secrets-rotation.md` (app key, credentials key, database, Redis, vendor keys).
  - **ASVS L2:** `docs/security/asvs-l2.md` covers chapters V1–V14, with the evidence for each row. The pen-test findings section is filled in during the AWS phase.
  - **Tests:** `Security/SecurityHeadersTest`, `Security/SecretsRotationTest`.
- **As built, A19.2b: accessibility and language** (ADR 0098):
  - **Page sweep:** `apps/platform/scripts/a11y-sweep.ts` runs axe-core (WCAG 2.0, 2.1 and 2.2, A and AA) and a 320 px reflow check on every page, as a visitor and as each of the nine personas.
    - It covers every parameter-free route plus one linked page per route with parameters: 445 pages in about 6 minutes.
    - Two passes: English at standard text size, and Spanish at the largest text size.
    - The new CI job "Page accessibility" runs both, and fails on any violation.
  - **Found and fixed:**
    - the account menu's name didn't contain its visible text (every signed-in page);
    - the public header scrolled sideways at 320 px, and so did the demo sign-in buttons;
    - lesson review cards sat straight inside a list;
    - the offers switch had no on/off state on a new licence journey.
    - at the largest text in Spanish, button labels couldn't wrap, so pages scrolled sideways. Buttons now have a minimum height and wrapping labels;
    - three labels didn't start with their visible text ("Mark as read", "See who's read it", "Create post").
  - **Result:** from 407 violations (English) and 426 (Spanish, largest text) to none, across 445 pages each.
  - **Wording:** the i18n check now fails on British spellings in English and on the glossary's banned words in Spanish (*tú*, "móvil" for a phone, "prospecto", "pendiente" as a noun and others).
    - 62 English strings moved to US spelling (license, canceled, color, catalog, center, practice).
    - 31 Spanish strings moved to the glossary's terms (número de celular, cliente potencial, tarea).
  - **Not covered by axe,** left for the beta and the external audit: reading and focus order inside sheets, captions, and plain language.
  - **Carried forward:** demo content (course and product names such as "Texas Pre-licence Complete", in seeders and fixtures) still uses British spelling. It is data rather than interface text, so it moves with the demo data refresh in Sprint 20.

### B19.3 Resilience (DevOps)

- Disaster recovery drill in us-west-2, backups and restores, runbooks, alerts and on-call.
- **Done when:** recovery takes within 1 hour, with under 5 minutes of data lost.
- **As built, B19.3** (ADR 0099):
  - **Restore drill:** `scripts/dr-drill.sh` dumps the database, restores it into a new one, proves it complete and times it.
    - "Complete" means every table and row by fingerprint, the same migrations, and RLS on every tenant table.
    - It runs in CI (Platform tests) on the seeded demo.
    - First local run: 248 tables, every row matched, recovered in 5 s.
  - **Found by the drill:**
    - a dump by the app's role silently leaves out rows hidden by row-level security;
    - a restore by it fails (92 foreign-key errors).

    Backups now need a role with `BYPASSRLS`, and restores run as the admin before ownership moves to the app's role.
  - **Commands:** `reos:dr:fingerprint`, `reos:dr:verify` and `reos:backup:record` (a `backup_runs` table).
  - **Alerts:**
    - `backup`: no good database backup in 26 hours, where backups are expected;
    - `failed_jobs`: more than 25 in an hour;
    - `GET /api/v1/health/scheduler`: 503 when scheduled work stopped, for an uptime monitor outside AWS.
  - **Docs:** `docs/operations/` holds the DR plan (targets, protection per data store, the failover hour, the drill schedule), every alert with its severity and runbook, ten runbooks, and the on-call guide.
  - **New rule:** migrations expand, then contract, so a rollback never needs a destructive `down()`.
  - **AWS phase:** the us-west-2 drill (the done-when), AWS Backup with copies to us-west-2, S3 replication, the outside uptime monitor and paging, and the `BYPASSRLS` backup role.
  - **Tests:** `Resilience/ResilienceTest` (9).

### B19.4 Closed beta (Team B + QA)

- 40 pilot users across all roles use REOS on production for two weeks with real integrations; a daily fix list.
- **Done when:** no blocker is open and the top 10 ease-of-use issues are fixed.

## 4. Definition of done (whole sprint)

- Every endpoint is in `/api/v1` with Pest feature tests, and the api-client is regenerated.
- Every string is in English and Spanish.
- Every new shared component has a story passing axe.
- Every repeatable check (load smoke, query budget, index check, dependency scan, security headers, page accessibility sweep) runs in CI.
- ADRs and the "As built" sections are written, along with what's left for the AWS phase.

## 5. Risks

| Risk | Mitigation |
| --- | --- |
| The 2× run on AWS finds limits the code checks can't see (database connections, Redis, network) | The step profile finds the knee. PgBouncer and a read replica are planned for the second cell |
| The pen test lands late and leaves no time to fix findings | Book the vendor ahead. ASVS level 2 self-checks close the common findings first |
| Request-scoped caches serve stale settings | Every write drops the copy. The full test suite runs with them on |
| Fair shares slow a legitimate big import | Shares are per minute and configurable, and jobs wait rather than fail |

## 6. Decisions (recommended)

1. **Load-test from k6 Cloud** (or generators in the same region) against staging, never production.
2. **Index every foreign key** by default, with the CI check.
3. **Pen test:** a CREST-accredited vendor, grey-box, with one tenant of each type.
4. **Beta:** 40 users, five per role, chosen by Nelle, on production with real integrations, and a daily fix list reviewed at 9 am Central.

## Sources

- [Grafana k6 documentation](https://grafana.com/docs/k6/latest/)
- [OWASP Application Security Verification Standard](https://owasp.org/www-project-application-security-verification-standard/)
- [WCAG 2.2](https://www.w3.org/TR/WCAG22/)
