# Sprint 18 spec: Association and schools · back office and certification

- **Dates:** plan Aug 2 – Aug 13, 2027; built from 29 November 2026.
- **Phase:** 4, broker, providers and association (sprints 15–18). This is the last sprint of Phase 4.
- **Sources:**
  - REOS Sprint Plan v1.0 (Sprint 18: A18.1–A18.3, B18.1–B18.3).
  - REOS Project Requirements Document v1.0 (4.6 Association and super admin; ASN-01, SCH-01, ADM-01).
  - The Association Journey, the School Admin Journey, the Instructor and Mentor Journey, and the Web App Journey (back office).
  - The S15, S16 and S17 wrap-ups (carried forward).
- **Gate (end of Phase 4):** a brokerage runs a full week on REOS; usability check 4.
- **Coverage check:** the sprint ends with a screen-by-screen check against all six journey PDFs (section 7).

## 0. What earlier sprints already delivered (scope adjusted)

| Sub-sprint | Already built | Sprint 18 builds |
| --- | --- | --- |
| A18.1 Association | Association tenants, branding and custom domains (B4); generic SAML and OIDC single sign-on with a test identity provider (B4); announcements (B6.1b); sponsor pools and codes (B5.3); the CE wallet and certificates (A11.3) | **Member sync** from the membership system (NRDS), nightly, with a simulator. **SSO linked to the member record**, so members sign in with association credentials and land as verified members. **Members** and **Member CE** screens. **Events with CE**: attending a CE event puts the completion in the member's CE wallet. **Programs and sponsorships.** **Reports** |
| A18.2 School admin | CE reporting to TREC: Ready, Rejected, Reports, TREC's file or REOS submits (A11.3); state approvals (A7.1); instructors and avatar consent (A7.1b); sales and payouts (B5.2b) | **TREC status per batch**, read back from TREC (accepted and rejected lines). **Fix and resubmit** rejected completions. **School settings** (TREC provider number, authority to submit, contacts, default instructor split). **Instructor management** (invite, courses, split, deactivate) |
| A18.3 Instructor and mentor | Student questions (A10.1b); question bank (A8.1); live classes and session ratings (A10.2); the mentor workspace and payouts (A13.1b, A17.1); earnings (B5.2b) | **Students** (progress, last active, at risk). **Insights**: most-missed topics and questions across the instructor's courses. **Nudges** to a group, with the lesson to review. **Reviews** with replies. **Earnings on the phone** for instructors |
| B18.1 Back office | Tenants, people, states, content and approvals, integrations, gateways, plans, provider categories, AI and credits, points, features and releases, compliance and audit, privacy requests (B3–B17) | **Every back-office web screen live**: a gap check against the Web App Journey. **Moderation** of provider reviews and agent feedback (carried from S16). **TDPSA requests** with deadlines. **Commission splits per closing** on the brokerage closings report (carried from S16) |
| B18.2 Health dashboards | Platform overview (B6); health checks; integration checks per environment; integration pause and mode; feature kill switches with automatic rollback (B6); notify-me demand (B3) | **Platform health**: services, queues, errors and every integration's health in one place. **Pausing a tool reaches the apps in under a minute.** **Alerts** to the super admins |
| B18.3 Integration certification | Integration checks and testers (B3); simulators for every connector | **A certification suite per integration** (connect, read, write back, webhooks, disconnect), run against the simulator and partner sandboxes, with the evidence kept. **Partner reviews tracked** to approval |

## 1. Dependencies

| Needs | For | Owner | If late |
| --- | --- | --- | --- |
| Texas REALTORS® membership data agreement and the membership system's API (NRDS, or the association's AMS) | A18.1 | Client | The membership simulator, and CSV import as a fallback |
| Texas REALTORS® SSO metadata (SAML or OIDC) | A18.1 | Client | The test identity provider |
| TREC CE Posting System access for the school | A18.2 | Nelle | The TREC simulator; TREC's file stays available |
| Partner sandboxes and pilot accounts (CRMs, transaction tools, MLSs, social) | B18.3 | Client + Mayura | Certified against the simulator; marked "Sandbox pending" |

## 2. Market leaders: what they do, where they fall short, what we do

| Area | Leaders | Where they fall short | REOS |
| --- | --- | --- | --- |
| Association management | RAMCO (the AE-built AMS that syncs with NRDS), Rapattoni Magic Cloud, GrowthZone: member records, dues, events, a member portal | The portal is a separate login from learning, CE and career tools. CE is tracked from uploaded certificates. Event attendance doesn't become a CE record on its own | One sign-in with association credentials into the app members already use. CE from REOS courses and association events lands in the member's CE wallet. The association sees CE compliance across all its members, and nudges the ones behind |
| CE reporting (schools) | The CE Shop, Aceable, Kaplan run their own systems; small schools upload TREC's file by hand | Rejections come back by email or a portal, and are fixed one by one, outside the system | TREC's status per batch shows on the report. A rejected line names the reason, the school fixes it (or asks the student to) and it goes in the next batch |
| Instructor insights | Canvas quiz statistics and item analysis | Per quiz, not per exam topic. No nudge from the insight | Most-missed topics across all of an instructor's courses, mapped to the state's exam outline, with a nudge to the students who missed them and the lesson to review |
| Health and kill switches | Statuspage, Better Stack, LaunchDarkly | Separate tools; integration health isn't joined to product data | One Platform health page: services, queues, errors and each integration's checks, syncs and demand. Pausing a tool reaches every app within a minute |
| Integration certification | Partner programs (each vendor's own review) | Nobody keeps one evidence trail across 40+ integrations | A suite per integration, run in CI against simulators and in sandboxes, with evidence and the partner review status in one place |

## 3. Sub-sprints

### A18.1 Association (Team A)

- Member sync from the membership system (NRDS), association single sign-on (SAML or OIDC), member CE dashboards, events with CE, programs and sponsorships, branding.
- **Done when:** members sign in with association credentials.
- Built in two parts:
  - **A18.1a:** member sync, SSO linked to the member record, Members, Member CE.
  - **A18.1b:** events with CE, programs and sponsorships, reports.
- **As built, A18.1a** (ADR 0088):
  - **Data:** `association_members` (NRDS number, name, email, type, status, local association, office, licence number, dates, linked account) and `association_member_syncs`. Both have RLS.
  - **Services:**
    - `App\Associations\AssociationMembers`:
      - sync from a `MembershipFeed` (the simulator, or a full CSV); anyone missing is dropped;
      - links by NRDS number, then verified email;
      - sign-in checks (suspended and dropped members are turned away) and links;
      - Members board, Member CE (done, on track, behind, overdue, no licence, not signed in), and nudges once a week;
      - nightly `reos:association:sync`.
    - `SsoClaims` carries the member number from SAML attributes or OIDC claims. The test identity provider sends the simulator's NRDS numbers.
    - `SingleSignOn::signIn` checks the record before making an account, lets the record vouch for a matching verified email (never a super admin), and links.
    - The CE wallet's member record step shows Connected.
  - **API:** `GET /api/v1/association/members`, `POST …/members/sync`, `POST …/members/import`, `GET /api/v1/association/member-ce`, `POST …/member-ce/nudge`.
  - **Web:** Members (`/association/members`): counts, the last sync with Sync now and Import a CSV, search and status. Member CE (`/association/member-ce`): counts by state as filters, most urgent first, Nudge everyone behind or one member. Association nav items Members and Member CE (were planned).
  - **Done when:** a Pest test signs in through Texas REALTORS® with the test identity provider (OIDC):
    - Karen Webb syncs 19 members from the simulator;
    - Ava Nguyen signs in with association credentials; her account is made and linked to her record by the NRDS number the sign-in sent;
    - James Miller, already on REOS at Lone Star Realty, signs in the same way and is linked, because his record vouches for his verified email.
    Other tests:
    - Noah Fisher (suspended) is turned away, and no account is made;
    - a CSV with two members drops the other 18, who can then no longer sign in;
    - a bad row is named;
    - James (behind on CE) is nudged once, not twice in a week;
    - another association's admin sees only its own members, and agents get 404.

- **As built, A18.1b** (ADR 0089):
  - **Data:** `association_events`, `association_event_registrations`, `association_programs` and `association_program_enrolments`, all with RLS.
  - **Service:** `App\Associations\AssociationActivities`:
    - events, with the CE number and hours given together;
    - registration for active linked members only, with seats held under a lock;
    - attendance creates the `association_event` CE completion, and unticking removes it;
    - programs with joining, closing and completions;
    - sponsorships (pools and codes) and reports;
    - the member's view.
  - **API:** `/api/v1/association/events` (list, schedule, cancel, roster, attendance), `/api/v1/association/programs` (list with sponsorships, create, status, enrolments, completion), `/api/v1/association/reports`, `/api/v1/me/associations` (and event registration, program enrolment).
  - **Web:** Events, Programs (with sponsorships) and Reports for the association (nav items, were planned), and My association for members (agent nav).
  - **Phone:** My association (events with the CE note, tap to register or join online, programs), a Me row for agents.
  - **Tests:**
    - Karen schedules "Legal Update I at Winter Conference" (4 CE hours, TREC 40123). Ava and Marcus register. After the event Karen ticks Ava: her CE wallet gets the 4-hour Legal Update I completion and Marcus gets none. Unticking removes it, and saving twice issues it once;
    - reports show 1 event, 1 attended, 4 CE hours;
    - CE number and hours must come together; seats are respected;
    - dropped members and outsiders get 404;
    - a closed program takes no one new;
    - another association can't see these events or programs.

### A18.2 School admin (Team A)

- CE reporting screens, rejected completions, sales and payouts, instructor management.
- **Done when:** a school submits a batch and sees TREC status.
- **As built, A18.2** (ADR 0090):
  - **Data:** `ce_reports.trec_status` and `trec_checked_at`; `ce_completions.licence_fix` and `fix_requested_at`; `organisations.school_settings`.
  - **Service:**
    - `App\Licences\Ce\TrecCePosting` with `SimulatedTrecCePosting`;
    - `CeReporting` gains `checkStatus`, `checkAll`, `fixLicence` and `askStudent`, and REOS submissions check status at once;
    - `App\Schools\SchoolSettings` (provider number, contacts, authority with who and when, instructors' share), used by `SessionBookings`;
    - `reos:ce:trec-status` runs hourly; `CeLicenceCheck` notification.
  - **API:** `/api/v1/school/ce-reports` (list, submit, check), `/api/v1/school/ce-completions/{completion}/licence` and `/ask`, `/api/v1/school/settings` (show, save).
  - **Web:** CE reports shows TREC's status per batch with **Check**. Rejected shows TREC's reason, a corrected licence number and **Ask the student**. A new **School settings** page (nav item, school admin).
  - **Tests:**
    - Paul submits James's and Dana's completions through REOS. TREC accepts James's line and rejects Dana's (not a TREC license number); the batch shows partly rejected with TREC's reason;
    - Paul asks Dana to check (once a day), corrects her number, and the next batch is accepted;
    - another school can't see or fix these, and students can't open the school's reports;
    - settings save with an audit (share must be 50–100%), and the instructors' share is what paid sessions use.

### A18.3 Instructor and mentor completion (Team A)

- Student insights, nudges, reviews, earnings on web and app.
- **Done when:** an instructor sees most-missed topics.
- **As built, A18.3** (ADR 0091):
  - **Data:** `session_bookings.reply` and `replied_at`.
  - **Service:**
    - `App\Teaching\InstructorInsights`: students (progress, last active, practice over 30 days, at risk for 7 days without activity or practice under 70%); insights (most-missed exam topics and questions across the instructor's courses, scored answers only, with the lesson to review); nudges (once per topic a week, audited);
    - `App\Teaching\SessionReviews`: published ratings, the average, and replies; the student is told once;
    - the instructor dashboard's rating now comes from these reviews;
    - notifications `InstructorNudge` and `ReviewReplied`.
  - **API:** `/api/v1/teaching/students`, `/insights`, `/nudges`, `/reviews`, `/reviews/{booking}/reply`.
  - **Web:** Students, Insights and Reviews for instructors (these were planned nav items); Reviews for mentors.
  - **Phone:** Insights from Today for instructors (topics, a nudge sheet with the lesson, students at risk); Reviews from Me for instructors and mentors. Earnings were already on the phone (B5.2b).
  - **Tests:**
    - Dr. Rachel Hughes teaches Principles of Real Estate II. Dana misses two math questions in a practice test (the pretest item doesn't count) and James misses one in a quiz. Insights show math first, 3 of 3 wrong across 2 students, with the most-missed question. Marcus, who teaches neither, sees nothing; students are refused;
    - Dana is at risk (12 days inactive, practice 0%) and listed first;
    - the nudge with "Proration at closing" reaches both students, is audited on the school, and is refused a second time that week, for a topic nobody missed, or with another course's lesson;
    - reviews show only ratings that count (4.5 from two); replying tells the student once, edits are audited, another instructor gets 404, and the dashboard shows 4.5.

### B18.1 Back office completion (Team B)

- Content approvals, AI and credit settings, provider categories, plans and pricing, releases, TDPSA requests.
- Carried in: moderation of provider reviews and agent feedback; commission splits per closing on the closings report.
- **Done when:** every back-office web screen is live.
- **Split:** B18.1a (moderation; TDPSA appeals, opt-out and deadlines) and B18.1b (commission splits per closing; the back-office gap check).
- **As built, B18.1a** (ADR 0092):
  - **Data:** `provider_reviews` gains report and moderation columns; `agent_feedback` gains moderation columns; `privacy_requests` gains the appeal columns.
  - **Service:**
    - `App\Moderation\Moderation`: the queue, and keep or remove with a note, telling the reporter;
    - `App\ProviderNetwork\ProviderReviews`: a provider's reviews, and report or take back;
    - removed reviews leave the directory and its averages, and kept feedback counts again;
    - `PrivacyRequests` gains `appeal`, `decideAppeal` and `dueSoon`, the `opt_out` kind, and a refusal of late extensions;
    - `reos:privacy:deadlines` runs daily; `PrivacyDeadlinesDue` notification.
  - **API:** `/api/v1/provider/reviews` and `/provider/reviews/{review}/report` (POST, DELETE).
  - **Web:**
    - back office **Moderation** (new nav item);
    - Compliance shows appeals with their deadline, and Uphold or Reverse;
    - Settings › Your data gains Opt out and Appeal;
    - providers get **Reviews** (new nav item).
  - **Phone:** Reviews for providers, from Me.
  - **Tests:**
    - Ravi Patel reports Ava's one-star review of Patel Inspections. It stays up until Ops removes it with a note; then it leaves the directory, the average becomes 5, Ravi is told, and the decision is audited and final;
    - other providers and agents are kept out;
    - a kept agent rating counts again and can't be re-reported;
    - Rosa appeals a declined correction and gets a 60-day deadline. Ops must write a reason to uphold, and the mail links to the Attorney General. Reversing reopens the request. A late appeal is refused;
    - an opt-out request opens normally; a late extension is refused; the daily reminder counts the late request.
- **As built, B18.1b** (ADR 0093):
  - **Service:** `Reports::closings` gains `splits`: split sheets for closings in the period, in the viewer's scope, with the shares, the agent's status and whether QuickBooks has booked them; totals; and closings with no sheet.
  - **API:** `/api/v1/organisation/reports/closings` returns `splits`. `packages/api-client` is regenerated.
  - **Web:** Reports › Closings gains **Commission splits per closing**.
  - **Gap check:** every back-office item in the Web App Journey is live (table in ADR 0093), except Platform health, which B18.2 builds.
  - **Tests:**
    - Maria's 1420 Pecan St closing has a signed sheet booked as JE-1042, and James's 88 Oak Ridge Dr has none. Linda sees the row, the totals and 1 missing;
    - Ada, leading Okoye Team, sees only her team's sheet and nothing missing;
    - another brokerage sees no sheets;
    - the component test shows the table and the booked mark.

### B18.2 Health dashboards (Team B)

- Platform and per-integration health, notify-me demand, kill switches, alerts.
- **Done when:** pausing a tool shows in the app in under a minute.
- **As built, B18.2** (ADR 0094):
  - **Data:** `platform_alerts`.
  - **Service:**
    - `App\Monitoring\PlatformHealth` (the board);
    - `LiveIntegrationStatus`: paused tools, a 30-second cache, dropped on every settings change; the catalogue now fires `IntegrationSettingsChanged` when a status changes;
    - `BroadcastIntegrationStatus`: a silent push to every phone;
    - `PlatformAlerts` (service, queue, errors, integration), run each minute after the health check, with the `PlatformAlertRaised` notification.
  - **API:** `/api/v1/integrations/live`.
  - **Web:** back office **Platform health** (was planned), reloading every 30 seconds.
  - **Phone:** `useLivePaused` (a 30-second poll in the foreground, plus silent pushes); the catalogue marks a paused tool at once; silent updates never show.
  - **Tests:**
    - Ops pauses Google Calendar and James's next read of the live list has it, with one silent push queued. Resuming clears it and pushes again;
    - the push has no title and `_contentAvailable`;
    - the board shows services, queues, errors and integrations, to super admins only;
    - a database failing twice opens one alert, notifies once, and closes when it recovers;
    - 15% errors and a paused tool each open an alert.

### B18.3 Integration certification (Team B)

- End-to-end tests for every connector against partner sandboxes and real pilot accounts; partner app reviews completed.
- **Done when:** every integration passes certification.
- **As built, B18.3** (ADR 0095):
  - **Data:** `certification_runs` and `integration_reviews`.
  - **Service:**
    - `App\Certification\CertificationSuite` runs connect, read, write back, webhooks and disconnect per connector, through its driver. The simulator run is rolled back; sandbox and live runs use a pilot account;
    - `App\Certification\Certification` builds the board, records partner reviews, and decides what's certified for the pilot (decision 5);
    - `reos:integrations:certify {integration?} --all --level= --connection=`.
  - **Web:** back office **Integrations › Certification**, with a link from Integrations.
  - **CI:** the simulator suite for every connector runs inside the Pest suite.
  - **Done-when status:**
    - all 15 connectors pass on the simulator;
    - sandbox and live certification wait for partner sandboxes and pilot accounts (most register entries are `not_started`; AWS comes at the end), tracked on the board.
  - **Tests:**
    - every connector passes on its simulator and leaves no connection or simulator data behind;
    - Follow Up Boss passes all five steps with evidence; Lofty says it polls;
    - sandbox needs a pilot account;
    - Ops runs a suite from the back office, saves Follow Up Boss's approval (dates checked), and it shows as certified for the pilot after a sandbox pass;
    - both actions are audited, and non-admins are refused.

## 7. Sprint 18 wrap-up

- **Built:**
  - association member sync, sign-in with association credentials, and member CE (A18.1a, #172);
  - association events with CE, programs, sponsorships and reports (A18.1b, #173);
  - school admin: TREC's status per batch, fixing rejected lines, and school settings (A18.2, #174);
  - instructor insights, nudges, students at risk, and session reviews with replies (A18.3, #175);
  - moderation of provider reviews and agent feedback, plus TDPSA appeals, opt-out and deadlines (B18.1a, #176);
  - commission splits per closing, and the back-office gap check (B18.1b, #177);
  - Platform health, paused tools reaching the apps in under a minute, and alerts (B18.2, #178);
  - integration certification suites, evidence and partner reviews (B18.3).
- **Done-whens:**
  - an association member signs in with association credentials and lands linked to their record (A18.1a);
  - attending a CE event puts the completion in the member's CE wallet (A18.1b);
  - a school submits a batch and sees TREC's status (A18.2);
  - an instructor sees the most-missed topics (A18.3);
  - every back-office web screen is live (B18.1b, ADR 0093);
  - pausing a tool shows in the app in under a minute: at once through the live list and a silent push, and within 30 seconds by poll (B18.2);
  - every connector passes certification on its simulator, in CI. Sandbox and live are tracked on the board, waiting for partner sandboxes and pilot accounts (B18.3).
- **Definition of done:**
  - every endpoint is in `/api/v1` with Pest feature tests, and the api-client is regenerated;
  - English and Spanish are complete;
  - every new shared component has stories passing axe;
  - ADRs 0088–0095 and every As built are written.
- **Security tests:**
  - associations see only their own members, events and programs, and matching is by NRDS number, then verified email, never by name. A dropped or suspended member loses member access (A18.1a, A18.1b);
  - a school sees and fixes only its own reports and completions (A18.2);
  - an instructor sees students and insights only for courses they teach, and nudges only students who missed the topic. Another instructor gets 404 on a review reply (A18.3);
  - moderation and appeals are super admin only, behind two-step, and every decision is audited. A provider can't report another provider's review (B18.1a);
  - split sheets are scoped to the viewer's brokerage or team (B18.1b);
  - a paused tool's run mode is Off at once, so syncs and writes stop (B18.2);
  - a forged webhook is refused for every connector with webhooks (B18.3).
- **Screen-by-screen coverage check** (each screen against its journey page, with the test that opens it):

  | Journey screen | Surface | Where | Test |
  | --- | --- | --- | --- |
  | Association › Members | Web | `/association/members` | `Associations/AssociationMembersTest` |
  | Association › Member CE | Web | `/association/member-ce` | `Associations/AssociationMembersTest` |
  | Association › Events | Web | `/association/events` | `Associations/AssociationEventsTest` |
  | Association › Programs (with sponsorships) | Web | `/association/programs` | `Associations/AssociationEventsTest` |
  | Association › Reports | Web | `/association/reports` | `Associations/AssociationEventsTest` |
  | Agent › My association | Web, phone | `/my-association`, `association` | `Associations/AssociationEventsTest`, `association.test.ts` |
  | School admin › CE reporting (screen 51) | Web | `/school/ce-reports` | `Ce/CeReportingTest`, `Ce/SchoolAdminTest` |
  | School admin › Settings | Web | `/school/settings` | `Ce/SchoolAdminTest` |
  | Instructor › Students | Web | `/teaching/students` | `Teaching/InstructorInsightsTest` |
  | Instructor › Insights | Web, phone (Today) | `/teaching/insights`, `teaching` | `Teaching/InstructorInsightsTest`, `teaching.test.ts` |
  | Instructor and mentor › Reviews | Web, phone (Me) | `/teaching/reviews`, `teaching/reviews` | `Teaching/InstructorInsightsTest`, `teaching.test.ts` |
  | Provider › Reviews | Web, phone (Me) | `/provider/reviews`, `provider/reviews` | `Moderation/ModerationAndAppealsTest`, `provider-reviews.test.ts` |
  | Settings › Your data (opt-out, appeal) | Web | `/settings/profile` | `Moderation/ModerationAndAppealsTest` |
  | Back office › Moderation | Web | `/admin/moderation` | `Moderation/ModerationAndAppealsTest` |
  | Back office › Compliance and audit (screen 71, appeals) | Web | `/admin/compliance` | `Moderation/ModerationAndAppealsTest`, `Audit/ComplianceTest` |
  | Broker › Reports › Closings (splits) | Web | `/organisation/reports` | `Brokerage/ReportsTest` |
  | Back office › Platform health | Web | `/admin/health` | `Monitoring/PlatformHealthTest` |
  | Back office › Integrations › Certification | Web | `/admin/integrations/certification` | `Certification/IntegrationCertificationTest` |
  | Connections catalogue (paused state) | Phone | `connections` | `live-integrations.test.ts` |

  The check found two gaps, both fixed in B18.3: Provider › Reviews had no web page test, and the kill switch had no direct test that it stops syncs.
- **Carried forward:**
  - the membership API drivers (RAMCO, Rapattoni, GrowthZone); CSV import and the simulator work today;
  - paid association events (free to members for now);
  - TREC's live CE Posting driver, once TREC grants access (simulated now);
  - a per-instructor revenue split (one school default today);
  - sandbox and live certification for the 15 connectors, as partner sandboxes, pilot accounts and partner reviews arrive (most register entries are `not_started`);
  - the certification suite for non-connector integrations (payments, lookups, messaging, AI), which keep their health checks;
  - an automatic opt-out switch, if REOS ever sells data or runs targeted ads;
  - from Sprint 17: team-scoped bonus campaigns, billing brokerages for redeemed points, email-only coordinators, sharing with a coordinator from the phone, community points, universal links for invite QR codes, and Intuit's production assessment;
  - from Sprint 16: provider "results", other states confirming sponsorship changes, and opening `provider_network` per state after the RESPA counsel review;
  - AWS, TestFlight and Play stay at the end of the plan.

## 4. Definition of done (whole sprint)

- Every endpoint is in `/api/v1` with Pest feature tests, and the api-client is regenerated.
- Every string is in English and Spanish.
- Every new shared component has a story passing axe.
- **Security tests:**
  - a member synced from one association never sees another association's members;
  - SSO links only to the member record its claims match (NRDS number, then email); a dropped member loses member access;
  - a school sees only its own reports and completions;
  - an instructor sees insights only for the courses they teach, and nudges only their own students;
  - moderation is super admin only, and every action is audited;
  - pausing an integration stops its syncs and writes at once.
- ADRs and the "As built" sections are written.

## 5. Risks

| Risk | Mitigation |
| --- | --- |
| The membership system's data doesn't match REOS accounts | Match by NRDS number, then verified email; unmatched members are listed for the association, never merged by name |
| A dropped member keeps access | The nightly sync ends member access; the next sign-in checks the record |
| Event CE is claimed without attendance | Only the host's attendance creates the completion; an event counts for CE only with an approved course number |
| Certification looks complete while partners haven't approved | Each integration shows simulator, sandbox and live certification separately, plus the partner review status |

## 6. Decisions (recommended)

1. **Matching members:** NRDS number first, then a verified email. Never by name.
2. **Membership source:** a membership feed interface, with the simulator and a CSV import now. The association's API driver is added when its access is confirmed.
3. **Event CE:** counts only with an approved course number for the event's state. The completion is created when the host saves attendance, and it's reported by the school or association that holds the approval.
4. **Pause propagation:** apps read integration status with a 30-second cache. A pause is pushed to connected clients as a silent update.
5. **Certification levels:** simulator (in CI), sandbox (with partner test accounts), live (pilot accounts). An integration is "certified" for the pilot at sandbox or live.

## Sources

- [RAMCO four years later (REALTOR® AE magazine)](https://www.nar.realtor/realtor-ae-magazine/ramco-four-years-later)
- [Rapattoni Magic Cloud AMS](https://www.rapattoni.com/rapattoni-magic-cloud-ams)
- [GrowthZone for real estate associations](https://growthzone.com/who-we-serve/real-estate-association-software)
- [Which quiz questions did my students struggle with the most (learning analytics)](https://pressbooks.umn.edu/learninganalytics/chapter/which-quiz-questions-did-my-students-struggle-with-the-most)
