# Sprint 20 spec: Pilot launch

- **Dates:** plan Aug 30 – Sep 10, 2027; built from 29 November 2026.
- **Phase:** 5, hardening and pilot launch (sprints 19–20).
- **Sources:**
  - REOS Sprint Plan v1.0 (Sprint 20: 20.1–20.3);
  - REOS Project Requirements Document v1.0;
  - the Sprint 19 wrap-up (carried forward).
- **Gate (end of Phase 5):** the Texas pilot is live, launching Sep 14, 2027.

## 0. Scope adjusted: what can be done before AWS

Every Sprint 20 done-when happens outside the repository: Apple's and Google's review, production on AWS, the pilot tenants' own domains and the launch itself. As in Sprint 19, Sprint 20 builds everything the launch needs from the code, so the AWS phase only has to run it.

| Plan item | Built now (in the repo) | Runs in the AWS phase |
| --- | --- | --- |
| 20.1 Store release | Store-review accounts for each role (isolated, no real messages), store listings in English and Spanish with length checks, privacy labels and data safety answers derived from what REOS actually collects, review notes, EAS build and submit profiles | Submitting to App Store review and the Google Play staged rollout |
| 20.2 Pilot tenants | A help centre on web and phone (articles per role, English and Spanish, searchable), pilot tenant provisioning from a file, imports checked before they run, admin training guide | The pilot tenants on production, on their own domains, and the training sessions |
| 20.3 Go-live | A go-live readiness check (`reos:launch:check`) for the go or no-go review, the launch-day and hypercare runbook, and the first feedback round | The go or no-go meeting, the launch on Sep 14, 2027, and two weeks of hypercare |

## 1. Dependencies

- Apple Developer and Google Play Console accounts in REOS's name (the integrations register lists them), and AWS production.
- The pilot tenants' agreements and domains: Texas REALTORS®, the pilot brokerages and Texas Realty School.
- Sprint 19's closed beta done-when met: no blocker open and the top 10 ease-of-use issues fixed.

## 2. Market leaders: what they do, where they fall short, what we do

| Area | What leaders do | Where it falls short | REOS |
| --- | --- | --- | --- |
| Switching in | Follow Up Boss pairs each team with a success coach who imports contacts free and sets up lead routing, stages and integrations. Lofty's Setup & Success Program migrates contacts, history and pipeline, with a separate implementation for large brokerages | Imports run by hand, by the vendor's staff, and nobody sees what will come across until it has | Provisioning runs from one file per tenant. Imports show what will be created, matched or skipped before anything is written, and the same tools are open to a tenant's admin |
| Help | Help centres outside the app (Zendesk-style); Lofty added an AI assistant for support and 50+ live training sessions a week | Articles aren't by role or in Spanish, and leave the app | A help centre inside REOS, by role, in English and Spanish, searchable, with "Report a problem" at the end of every article |
| Store review | Each app's own demo account, kept by hand | Demo accounts break, expire or message real people | Store-review accounts for each role are created by a command, live in their own tenant, and can't reach real people |
| Launch | Launch checklists in a document | Nobody can tell at a glance whether production is ready | `reos:launch:check` reads production itself (configuration, backups, the last drill, alerts, the beta's done-when) and says go or no-go |

## 3. Sub-sprints

### A20.1 Store release (Team B + DevOps)

- App Store review with demo accounts for each role and privacy labels; Google Play staged rollout.
- **Done when:** both apps are approved for release (AWS phase). In the repo: review accounts are created and isolated by a tested command; store listings, privacy labels and data safety answers are in the repo, checked in CI.
- **As built, A20.1** (ADR 0101):
  - **Review accounts:** `php artisan reos:review:accounts` creates or refreshes one account per phone role (candidate, agent, broker, mentor, instructor, provider) at `review.<role>@reos.com`, in three review organisations (a brokerage, a school and a provider business). It adds sample contacts and a conversation, sets the password once and prints it once. `--keep-password` refreshes without changing it.
  - **Sandbox:** review accounts and organisations are flagged `sandbox`.
    - **Messages:** no email, text or push from a sandboxed person reaches anyone outside the sandbox. This is checked where every notification picks its channels, and in the three outside notifications that go to other people.
    - **Contact:** conversations, referrals, provider requests, provider connections, recruiting invites and invitations refuse contact across the line.
    - **Directories:** providers near an agent, agents in a provider's area and open agents for a broker show only the viewer's side. The public provider directory never shows review accounts.
  - **Store files** (`apps/mobile/store`):
    - listings in English and Spanish, within each store's limits;
    - permission texts in both languages, wired through `locales`;
    - privacy answers (App Privacy and Data safety), each tied to its source in the code;
    - review notes.

    `pnpm store:check` runs in CI and applies the same wording rules as the app.
  - **Found and fixed:**
    - the contacts permission text said contacts "stay on your phone", but Add phone contacts copies them to REOS;
    - three different camera and microphone texts competed for one iOS key. Each is now one text that covers every use.
  - **EAS:** a `production` build profile (`https://reos.com`), and submit profiles for `pilot` (Play internal, TestFlight) and `production` (Play staged rollout at 10%). App Store Connect keys come from the environment.
  - **Register:** the stores' release review is an approval entry (`store-release-review`).
  - **Tests:** `Sandbox/ReviewAccountsTest` (6), `store-check.test.mjs` (5).

### B20.2 Pilot tenants (Team A + Customer success)

- Texas REALTORS®, the pilot brokerages and the school set up; data imported; admin training; a help centre.
- **Done when:** pilot users can sign in on their own domains (AWS phase). In the repo: a tenant is provisioned from its file in one command, its imports preview first, and the help centre covers every role in both languages.
- **As built, B20.2a: help centre** (ADR 0102):
  - **Articles:** 17 short articles in `apps/platform/resources/help`, in English and Spanish.
    - Six are for everyone: getting started, switching role, two-step sign-in, language and text size, your data, and reporting a problem.
    - The rest cover candidates, agents, brokers, mentors, instructors, school admins, association admins and providers.
    - Each is Markdown with a title, a summary and the steps, using the names on the screens. Writing them caught two that didn't match the app (invites and sessions), and those were corrected to the UI.
  - **Web:** **Help** in the person menu opens `/help`. It has search, **For you** (the role in use first) and **Everything else**. An article page shows its steps and up to three related articles. **Didn't find the answer?** opens Report a problem.
  - **Phone:** **Me › Help** has the same list, search and articles, drawn natively at the person's text size. **Report a problem** opens the same sheet as Me, without leaving Help, through the shared `useProblemReporter` hook.
  - **API:** `GET /api/v1/help` (with `q`, up to 100 characters) and `GET /api/v1/help/{slug}`. Both are in the person's language. Article text comes as blocks (headings, paragraphs, lists, bold runs) and never as HTML. The block types are in `@reos/api-client`.
  - **CI:**
    - the i18n check fails when an article is missing in either language;
    - the same check applies the US English and glossary rules to the articles;
    - a test fails when a role people sign in as has no article of its own.
  - **Tests:**
    - `Help/HelpCentreTest` (7);
    - `components/help/help.test.tsx` (3), plus four stories with axe;
    - phone `help.test.tsx` (5).

- **As built, B20.2b: pilot tenants** (ADR 0103; runbook `docs/pilot/README.md`):
  - **Provisioning:** `php artisan reos:tenants:provision <file> --as=<super admin> [--dry-run]` reads one JSON file per tenant.
    - **The file sets:** name, type, plan, states, seats and trial; features and limits; brand; its own domain; the people to invite by role; and, for an association, the member export.
    - **It runs through the back office's own services and checks,** audited as the super admin.
    - **A dry run shows each step and keeps nothing:** no tenant, no invitations, no members, and no call to the domain provider.
    - **A real run previews first** and stops before changing anything if a step would fail. Running it again changes only what differs.
  - **Pilot files** (`docs/pilot/tenants`): Texas REALTORS®, Texas Realty School, and a brokerage template to copy per pilot brokerage. People and member CSVs stay next to them and out of git.
  - **Imports preview first:**
    - **Association admins:** **Import a CSV** now shows what the file would add, update, drop and link, with a warning when members would be dropped. Nothing changes until **Import this file**. The same preview is at `POST /api/v1/association/members/import/preview`, and the help article explains it.
    - **Underneath:** `Invitations::preview` and `AssociationMembers::preview` give exactly what the real call would do. The brokerage roster and contact imports already previewed.
  - **Admin training** (`docs/pilot/admin-training.md`): the first 60-minute session, with steps for everyone, then for association admins, school admins and brokers. Each step uses the names on the screens.
  - **Tests:**
    - `Tenancy/ProvisionTenantTest` (7), which covers preview, provisioning, re-runs, refusing on failure, seats and lines, file errors and the shipped files;
    - an import-preview case in `AssociationMembersTest`;
    - the members panel test now previews before importing.

### C20.3 Go-live (all teams)

- Go or no-go review, launch on Sep 14, 2027, two weeks of hypercare, first feedback round.
- **Done when:** the Texas pilot is live (gate). In the repo: `reos:launch:check` reports go or no-go from production's own state, and the launch and hypercare runbook is written.
- **As built, C20.3** (ADR 0104; runbook `docs/operations/launch.md`):
  - **`php artisan reos:launch:check [--pilot=] [--json]`** reads production and prints each check with what it found and its runbook, then GO or NO-GO. It exits 1 on a no-go.
    - **Configuration:** production mode, HTTPS on the tenancy domain, secure cookies, real email, Redis.
    - **Platform:** migrations, tenant isolation, foreign-key indexes, the scheduler, services and open alerts.
    - **Backups:** recent backups, the weekly restore drill, and a region failover that met RTO 1 hour and RPO 5 minutes.
    - **People:** two on-call super admins with two-step, and the six sandboxed review accounts.
    - **Closed beta:** no open blocker, and the top ease-of-use issues fixed.
    - **Integrations:** everything the register enables at launch is live.
    - **Pilot:** each pilot tenant is provisioned, with an admin who accepted and its domain live.

    It only reads, and a test proves it.
  - **The tenancy and index checks** now expose their logic (`CheckTenancy::inspect`, `IndexCheck::problems`) for their commands and the launch check alike.
  - **Runbook** (`docs/operations/launch.md`):
    - the run-up;
    - the go or no-go meeting on September 10 (any fail is a no-go; each warning is accepted by name);
    - launch day hour by hour;
    - two weeks of hypercare, with exit criteria;
    - the first feedback round;
    - the launch log.
  - **Tests:** `Monitoring/LaunchCheckTest` (4): GO, NO-GO with the runbook for each failure, the people checks, and that it changes nothing.

## 4. Definition of done (whole sprint)

- Every endpoint is in `/api/v1` with Pest feature tests, and the api-client is regenerated.
- Every string is in English and Spanish, and passes the wording check.
- Every new shared component has a story passing axe, and every new page passes the page sweep.
- ADRs and the "As built" sections are written, along with what's left for the AWS phase.

## 5. Risks

| Risk | Mitigation |
| --- | --- |
| App Review rejects for a broken demo account or missing account deletion | Review accounts come from a command and are checked before submitting; account deletion is already in the app (B6) |
| A reviewer's actions reach a real person (a text, an invite) | Review accounts live in their own tenant, and everything they send goes to the simulators |
| Imports bring bad data into a pilot tenant | Every import previews first, and nothing is written until an admin confirms |
| Launch-day surprises in production configuration | `reos:launch:check` runs in the go or no-go meeting and again on launch morning |

## 6. Decisions (recommended)

1. **Store review:** one review account per role the phone app serves, in a "REOS App Review" tenant, with passwords in Secrets Manager.
2. **Help centre content:** articles live in the repository as Markdown, reviewed like code, so they ship with the feature they describe.
3. **Go or no-go:** the engineering lead, product and Customer success decide together on Sep 10, with `reos:launch:check` on screen.

## 7. Sprint 20 wrap-up

- **Built:**
  - store-review accounts in a sandbox, plus store listings, permission texts and privacy answers checked in CI (A20.1, #185);
  - the help centre on web and phone (B20.2a, #186);
  - pilot tenants from files, with imports previewed first, and admin training (B20.2b, #187);
  - the launch check, and the launch and hypercare runbook (C20.3).
- **Done-whens:** each needs the stores or production on AWS (§0). In the repo:
  - **20.1:** review accounts come from a tested command and reach nobody outside the sandbox. `pnpm store:check` holds the store files to the stores' limits and the wording rules in both languages.
  - **20.2:**
    - a tenant is provisioned from its file in one command, previewed first;
    - the association import previews before it acts;
    - every role people sign in as has help articles in both languages.
  - **20.3:** `reos:launch:check` says GO or NO-GO from production's state, and the runbook is written.
- **Definition of done:**
  - every endpoint is in `/api/v1` with Pest feature tests, and the api-client is regenerated: help (2) and the import preview (1);
  - English and Spanish are complete and pass the wording check, now help articles included;
  - every new shared component has stories with axe;
  - ADRs 0101–0104 and each As built are written.
- **Security tests:**
  - sandboxed accounts can't reach real people by message, invitation, referral, request or directory;
  - provisioning previews keep and send nothing;
  - a real run stops before any change when a step would fail;
  - only super admins provision;
  - the help API is validated, and help is rendered as blocks, never HTML;
  - the launch check only reads.
- **Screen-by-screen coverage check:**

  | Journey screen | Surface | Where | Test |
  | --- | --- | --- | --- |
  | Top bar › person menu › Help (follows the web page pattern: title, purpose, sections) | Web | `/help`, `/help/{slug}` | `Help/HelpCentreTest`, `help.test.tsx` |
  | Me › Help (follows Me's pushed screens and sheets) | Phone | `help`, `help/[slug]` | `help.test.tsx` (phone) |
  | Members › Import a CSV, with the preview (association journey) | Web | `/association/members` | `AssociationMembersTest`, `associations.test.tsx` |

  Help has no journey page. It uses the journeys' existing patterns, and is noted for the next journey review.
- **Carried forward (AWS phase):**
  - submitting to App Store review and the Google Play staged rollout;
  - provisioning the pilot tenants on production, on their own domains, with their people files;
  - the training sessions;
  - the go or no-go meeting, the launch on September 14, 2027, and hypercare;
  - the outside status page and paging.

- **Follow-ups after the wrap-up:**
  - **US English in PHP text and demo data** (carried from Sprint 19, s20.5):
    - **Fixed:** the Texas licensing steps and exam-day rules candidates read ("licence", "centre"), refund reasons ("Cancelled"), the role-play prompt ("practise"), command and error messages, and the demo products ("Texas Pre-license Complete", with keys `texas-pre-license-*`; "Course catalog" on the school plan).
    - **Guard:** the i18n check now also reads PHP strings in `app/`, `database/seeders/` and `resources/views/`, and the content of web fixtures and stories. It applies the US English rules to them, and skips keys, statuses, `table.column` and snake_case names, comments, and Storybook titles. Code names such as `Organisation` and `DemoLicences` keep their spelling.
  - **Telling people their report is fixed** (carried from Sprint 19, s20.6): when the fix list first marks a report fixed, its reporter, and everyone whose report was marked the same problem, get `ProblemFixed`. Its kind is `problem_fixed`, in the account group, sent to the inbox and push by default. It quotes their own words, never the team's note, and links to the web page they reported from. Saving it as fixed again sends nothing, and the help article says so.

## Sources

- [App Store Review Guidelines](https://developer.apple.com/app-store/review/guidelines/)
- [Google Play: prepare your app for review](https://support.google.com/googleplay/android-developer/answer/9815348)
- [Google Play: Data safety section](https://support.google.com/googleplay/android-developer/answer/10787469)
- [Follow Up Boss: Switch with confidence](https://www.followupboss.com/how-it-works/migration)
- [Lofty: Set up & Success Program](https://lofty.com/setup-success-program)
- [RISMedia: Lofty's investment in customer service (Jul 2025)](https://www.rismedia.com/2025/07/23/tech-firm-lofty-announces-significant-investment-customer-service-offerings/)
