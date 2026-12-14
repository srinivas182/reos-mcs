# Sprint 23: ready to demo, every role

Goal: QA and the Nelle demo find real, linked data on every screen of every role, and nothing in any role's menu fails.

The run on 10 December 2026 opened every menu item for all nine personas (192 pages). It found:

- empty screens for the association, the provider and most of the broker's and agent's menus;
- menu items that failed: the broker's Team and routing, the instructor's Live classes, and connecting Follow Up Boss;
- a "Your dashboard is on its way" placeholder on six dashboards.

The QA and demo guides (one PDF per role) are built on this sprint.

## S23.1 Demo data for every role, and the broken items

### As built

**Demo data (`database/seeders/Demo/Journeys`).** Runs after the persona seeders, in story order. Each part checks for its own data first, so `db:seed` is safe to run again.

- **DemoCast.** The people around the personas. They have random passwords, so only the personas can sign in.
  - Five more Lone Star Realty agents, three of them on Okoye Team.
  - Three agents at Bayou Realty.
  - Three of Sofia's classmates.
  - Agents use the Texas REALTORS® membership simulator's addresses, so the member sync links them.
  - Their licenses and CE give each Member CE state: done, on track, behind, overdue, and a first renewal.
  - Linda's agents are on TREC's roster under Lone Star Realty.
- **DemoAssociationActivity.** Texas REALTORS®:
  - members synced from the simulator;
  - three events: a Legal Update I held last month with attendance (its 4 hours are in five members' CE wallets), a free webinar, and a paid CE class;
  - two programs with members enrolled;
  - a funded sponsor pool and a 25-seat code for pre-license candidates.
- **DemoAgentMonth.** James Miller's month:
  - deals: under contract with the option period ending in two days; an inspection date missed; a listing stuck for six weeks; a new buyer;
  - six months of closings across the brokerage;
  - a past open house with five visitors, and the next one booked;
  - a referral each way;
  - two farm areas;
  - a pod with two other agents;
  - feedback from two agents he closed with.
- **DemoBrokerageActivity.** Lone Star Realty, the broker's side:
  - two posts and an agent page waiting for approval;
  - two agent questions sent on by the virtual broker;
  - four FAQ entries and three brokerage rules;
  - a month of the compliance log;
  - a challenge;
  - three candidates asking for offers, one of whom has an offer;
  - two Bayou agents open to a move;
  - Omar as Dana's second mentee.
- **DemoCandidateProgress.** Sofia, three weeks into her study:
  - the diagnostic, a drill most evenings, a national practice test and a full simulation. Answers are chosen, not random, so the history is the same every time. Readiness is about 77%, with a nine-day streak;
  - the full pre-license package, with no locked lessons;
  - part-way through the English agency lessons;
  - last week's report shared with her school;
  - a streak post in the candidate studio.
  
  Her classmates practiced too. Tyler passed and shared it.
- **DemoTeaching.** Texas Realty School and its instructor:
  - three student questions waiting for Dr. Hughes;
  - a live class next week with three students registered;
  - rated 1-on-1s;
  - CE reporting: one report confirmed with TREC, one line rejected, and two completions ready;
  - a school announcement;
  - Dana's past sessions, with one wrap-up still to send.
- **DemoProviderNetwork.** Ana Ruiz:
  - joined as a loan officer, NMLS license checked, live on the Pro plan, profile published;
  - connected with James and Elena, each of whom reviewed her;
  - a request waiting from Grace;
  - her community, with members, a post, a resource and a Q&A next week.
- **DemoConversations.**
  - Messages for Sofia, Ana, Paul and Rachel.
  - An announcement from Texas REALTORS®.
  - Two beta reports for RealPod HQ, one of them triaged.
- **DemoReleases.**
  - Messages, video rooms, the provider network, recruiting and the notification centre are on for every demo organization.
  - Before, messages were on for the two pilot tenants only, which hid Messages from Ana and Karen.

**Fixes.**

- **Team and routing for the designated broker.** It opens the brokerage's first team (`LeadRouting::team`) instead of a 404. A brokerage without teams still gets a 404.
- **Live classes for the instructor.** The page left out a live-class session with no class record instead of failing. The old seeder made such a session; it no longer does.
- **Follow Up Boss on the web.** Tools that connect with an API key show a key form on Connections (`ToolCard`), which posts to `/api/v1/connections`. The old sign-in link now goes back to Connections instead of failing.
- **The `content` storage disk is defined.** Social posts, studio designs and brand kits write to it. It wasn't configured, so making a post image would have failed on the server. Tests used a fake disk, so they passed.
- **Stripe.js is allowed** by the content security policy (`script-src https://js.stripe.com`), so the web checkout can load it.
- **Dashboard placeholder.** "Your dashboard is on its way" is replaced by "Your work" (`RoleShortcuts`): the role's own areas as large tiles, for roles without dashboard cards of their own.
- **Small fixes:**
  - Mentor topics show as words ("First deals"), not codes.
  - A past open house no longer shows a QR code that stopped working.
  - The content studio no longer checks an empty post when it opens.

**Speed (found by the query budget test with real data).** Each screen below now loads its data in one query per kind, not one per person:

- the oversight board, CE compliance, closings report and morning brief load each agent's team, goal, license, CE completions, deals and activity once for the whole list;
- Member CE (and the association's reports) does the same for members' licenses and completions;
- the study plan loads its calendar blocks in one query.

State rules are read once per request (`StateRulesMemo`, scoped, and cleared when a rule is saved or removed).

**Tests.**

- `Seeders/DemoJourneysTest`: each role's data is there and linked, and the cast can't sign in.
- `Teams/TeamForBrokerTest`.
- `Connections/KeyToolConnectTest`: the redirect, and that the content disk is defined.
- Web tests for `RoleShortcuts`, the key form and the closed open house.
- The security headers test pins Stripe as the only outside script.
- Existing tests were updated where they counted every user or calendar event.

### Not in this sprint

- **The phone app.** Bottom tabs per role and an installable test build on realpod.app are S23.2.
- **Ana's "My files" stays empty.** Deal files are shared with transaction coordinators, and Ana is a loan officer.
- **James's "Team leads" stays empty.** He isn't on a team.

## S23.2a Claude from Anthropic or Bedrock, and HeyGen twins in their own voice

### Why

For the Nelle demo, real AI is needed before AWS is set up, and her avatar lessons must sound like her.

### As built

**Claude from either provider (ADR 0116).**
- `App\Services\Ai\Claude` replaces `Bedrock`. It uses Bedrock when that has keys, otherwise the new **Claude (Anthropic API)** integration, otherwise the built-in fallbacks.
- `AnthropicClaude` translates the Converse shape that every writer uses to and from Anthropic's Messages API. The writers now take a `ClaudeClient`.
- Test connection for the Anthropic key lists models.
- Privacy notice and AI consent wording updated, versions 2026-12-12.

**HeyGen v3.**
- Renders with `POST /v3/videos`, checks `GET /v3/videos/{id}` and deletes with `DELETE /v3/videos/{id}`, at 1080p, 16:9.
- An instructor's digital twin is sent **without a voice id**, so HeyGen uses the voice it cloned from the twin's footage. The per-language voice ids are now only for the stock presenter.
- New optional **Avatar engine** field (for example `avatar_v`). Empty lets HeyGen choose.

**Setting up an instructor's twin (HQ).**
1. Make the Digital Twin in HeyGen's studio from the instructor's footage and their own consent recording. Add a look if the outfit needs to change.
2. Copy the look's id.
3. The instructor gives AI avatar consent in RealPod.
4. The school admin pastes the look id on Instructors › Avatar ids.

### Tests
- `tests/Feature/Ai/ClaudeProvidersTest.php`:
  - which provider answers;
  - voice to-dos through Anthropic, including the request shape and fallback on error;
  - translation both ways;
  - Bedrock unchanged.
- `IntegrationChecksTest`: the Anthropic key check.
- `AiLessonPipelineTest`: v3 requests, a twin without a voice id, engine, the v3 status and delete calls, and failure messages.

### Journey screens
No screen layouts change. The Settings › Integrations list gains one entry, and HeyGen gains one field.

## S23.4 QA round 1 fixes, part 1: https behind the proxy

### Why

On 11 December, QA's first full pass on realpod.app (48 bugs) found that the app built `http://` addresses behind Cloudflare and Caddy. Browsers block those on an https page, so these all failed with no message:
- sign-in and sign-out;
- buttons that redirect (Start drill, Build my plan, Save);
- lesson videos;
- calendar Allow;
- the open-house visitor sign-in;
- every shared link and QR code.

That covers bugs B001–B004 and B006, and the silent-save symptoms in B023, B025 and B043.

### As built

- **`App\Http\Proxy\Https`:**
  - It trusts the proxies listed in `TRUSTED_PROXIES`: `*`, or IPs and CIDR ranges.
  - When `APP_URL` is https, every generated address is https as well.
  - The preview's `compose.yaml` sets `TRUSTED_PROXIES=*` for every app container. Only Caddy can reach them, because nothing is published.
- **Contract review (B007):**
  - The job finds its review in platform scope and runs it in the review's own tenant.
  - A job that gives up marks the review failed.
  - A review still "reviewing" after 15 minutes is shown as failed, so the agent can try again.
- **Candidate posts (B005):** a licence claim ("a licensed agent", "licensed in Texas", "#Realtor", "REALTOR®", "agente con licencia") is flagged as advertising before licensure. "Studying for my license" and "I passed the exam" still pass.

### Tests

- `tests/Feature/Proxy/HttpsBehindProxyTest.php`
- `ComplianceEngineTest`: licence claims.
- `ContractReviewTest`: a failed job, and a stale review.

### Journey screens

No screen changes.

## S23.4b QA round 1 fixes, part 2: demo data

### As built
- **B008:** Sofia Reyes is seeded as onboarded (become-an-agent path, 7 pm reminder), so she lands on her dashboard and not the three quick questions. Her classmates are onboarded too.
- **B009:** the plan page's "days to exam" uses `Readiness::examOn()` (the booked date, else the 15th of the exam month), the same date the dashboard uses.
- **B028:** deal commissions are dollar amounts ($12,750 and so on, 3% of the price), not the rate "3".
- **B018:** Dr. Rachel Hughes has a 1-on-1 offer: weekday hours 9–12 and 1–5 Texas time, $35 for 30 minutes and $60 for 60, in English and Spanish.
- **B036:** Dana Brooks's mentoring is included for Lone Star agents (the brokerage sets $0), and she has the same weekday hours, so the mentor card and booking page agree and show free times.
- **Booking slots, faster:** with real weekday hours seeded, the instructor and mentor lists ran one query per free time (264 per page). `VideoSessions::busyTimes()` now loads the host's live sessions once and `SessionBookings::slots()` checks against that list.
- **Tunnel:** the preview's `cloudflared` image moves from 2025.11.1 (marked unsupported by Cloudflare) to 2026.12.0; the deploy pulls it and restarts the tunnel.
- **Plan page at 320 px:** with Sofia onboarded, the page sweep reached `/get-started/plan` in Spanish at the largest text size, and the countdown card scrolled sideways. The card now wraps its text under the countdown circle.
- After this deploys, the preview needs a reseed (see `docs/preview.md`).

### Tests
- `DemoJourneysTest`: Sofia onboarded, Rachel's and Dana's hours and prices, commission in dollars.
- `QueryBudgetTest` covers the booking lists with the new hours.

### Journey screens
No screen layouts change; the data shown on candidate Today/Plan, Instructors (Book a session), My mentor and agent Deals now matches.

## S23.4c QA round 2 (14 December), part 1: demo data and the first fixes

Lakshmi's second report (81 issues, B001–B082). This part fixes the demo data and the bugs behind it.

### As built
- **B024:** the study plan only schedules lessons in the language the candidate learns in (a course with none in that language keeps all of its lessons).
- **B030:** James's MLS listings match his deals: 2418 Willow Bend Dr is Active Under Contract at $425,000, 1107 Cypress Glen Ct is Active at $389,000, 5520 Heron Lake Ln is Pending at $512,000. Listing captions name the city once. Content studio posts about a home under contract say "Under contract", not "Just listed" (new `studio.captions.pending` in English and Spanish).
- **B004, B031:** open houses show "Sign-in opens …" before they open and "Ended" after. The agent can end sign-in early with **End sign-in** (`POST /api/v1/open-houses/{id}/end`, new `ended_at` column). Pressing Sign in twice no longer adds the same visitor twice. Open house times are stored in UTC; before, a time sent with an offset kept its clock time and lost the offset (part of B010).
- **B032, B051, B057:** the demo policy manual has sections on listings (no posts before the seller signs) and option periods. A draft with no sources (the "couldn't find this" note) starts empty for the broker, isn't added to the FAQ by default, and can't be sent unchanged as Confirmed. Overdue questions say Overdue; the due time shows its time zone; the average reply time reads in hours or days.
- **B038:** James's Follow Up Boss connection is seeded as connected, matching his contacts. On the preview, the API key form says any key of 4 or more characters connects the demo account.
- **B016, B048:** a week asked for by date (`?week=2026-12-07`) is read in Texas time. Before, it was read as UTC midnight and became the week before, so sharing and the study-buddy link used last week. The demo also shares Sofia's current week with her school.
- **B050, B064:** Brokerage settings' admin table is titled "Admins and two-step", and a mentor's scope reads "Mentoring: their mentees", not "Everything".
- **B062:** the mentor program lists agents only (not the mentors or brokers), and a broker can't release themselves.
- **B054:** CE compliance can assign live CE courses from Texas schools; the demo's Contracts for new agents (TREC CE 30117) is live.
- **B076:** a school admin's course catalog includes REOS's courses that the school's instructors review (Exam success: Texas).
- **B035:** Learn lists exam courses for candidates and CE courses for licensed agents (a lesson someone was sent to still opens). James's contracts CE links to the course, so its certificate shows TREC CE 30117; Print is always offered.
- **B074:** CE reporting uses the approval in force when the student finished, with that approval's hours; a newer approval no longer rewrites earlier completions. The TREC file uses the approval each line was reported under.
- **B078:** the demo school has its TREC provider number, contacts and CE authority. "Let RealPod submit" is offered only when the school has given that authority in Settings.
- **B072, B079:** the school's Instructors page shows each instructor's published rating and 30-minute price. Instructors and mentors get **Session hours and prices** in their menu.
- **B012:** in practice (topic quizzes, drills, retests, challenges), unanswered questions aren't scored or counted toward readiness. Exams and simulations still count them, as the real exam does.
- After this deploys, the preview needs a full reset (`deploy/preview/bin/reset.sh`): the demo seeders skip data that's already there.

### Tests
- `CandidateStartTest`: plan language, unanswered practice questions.
- `LeadCaptureTest`: upcoming state, End sign-in, double sign-in.
- `VirtualBrokerTest`: the non-answer can't go out as Confirmed.
- `WeeklyReportsTest`: a Monday by date.
- `CeReportingTest`: the approval in force; RealPod submits only with authority.
- `ApprovalsAndLearnTest`: Learn by role.
- `DemoJourneysTest`: Follow Up Boss, listing prices, live CE course, school settings, virtual broker answer.
- Updated: `MlsFeedsTest`, `ListingServicesTest`, `StudioTest`, `SchoolAdminTest`, `open-houses-view.test.tsx`.

### Journey screens
No layout changes. Agent: Open houses (End sign-in), Connections (key hint), Learn. Broker: Virtual broker, Brokerage settings, Mentor program, CE compliance. School: Course catalog, Instructors, CE reporting. Instructor and mentor: the sidebar gains Session hours and prices (the existing Hours page). Phone: open house list and detail show the same states.
