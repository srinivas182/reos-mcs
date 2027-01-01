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

## S23.4d QA round 2, part 2: candidate, agent, broker and instructor fixes

### As built
- **B011:** a wrong practice answer links to the lesson to rewatch: the lesson the question was written from, else the best match in the course content ("Rewatch: …").
- **B013:** the topic quiz cards say how many questions the quiz really has; math quizzes have the calculator.
- **B014:** Challenge a friend stays on Challenges with the new challenge's link to copy (and Answer for later), instead of opening the quiz at once.
- **B015:** the weekly report counts the streak up to today, and every streak uses Texas days, so the dashboard and the report agree.
- **B017:** Ask answers a question that isn't about real estate or the exam with a short note, free, instead of a paid general answer.
- **B019:** the license journey shows the date the plan uses until one is booked, and a booked date can be cleared.
- **B010, B022:** session times show their time zone; a session not yet open shows "Opens at …" as text beside Details, not as a button. The new-appointment form says which time zone its times are in.
- **B020, B021:** the sidebar folds into the menu button below 1024 px, and the lesson search shows from 640 px. A "Skip to the top bar" link comes first for keyboard users.
- **B026:** contact segments and tags combine; a tag toggles off.
- **B027:** Add contact takes tags (comma-separated). A contact can be deleted, with Undo (kept 30 days).
- **B033, B063:** "Guaranteed best price" (and "best price") is taken out whole by Fix automatically; "young families" asks for a second look.
- **B040:** the preview bar shows on public and get-started pages too.
- **B042:** every Copy button falls back to a hidden text box when the browser blocks the clipboard, and says Copied only when it worked.
- **B044:** CSV import lists the columns RealPod reads and offers a template.
- **B046:** the step link is named for the official site it opens (in a new tab); what to do is the text above it.
- **B047:** when "See my data" is ready, the notification opens the download, not only the email.
- **B049, B075:** the sign-in page says the preview doesn't ask brokers and school admins for two-step, so testers can try every role; the live site always asks.
- **B052:** agents on a team are logged under their brokerage, so send-backs for Grace Kim and others appear in the compliance log, and they're in its agent filter.
- **B053:** reports count closings by Texas month and show Texas dates.
- **B055:** "Quiet for N days" shows the real number of days (or "Not active yet"); brokers aren't listed as agents who may need help; a date already past shows as missed, not as Next.
- **B069:** rejecting a question asks why; the reason shows under Rejected.
- **B071:** Insights matches a topic to the instructor's lesson by content when its questions came from the starter bank. The instructor dashboard counts REOS's courses they review and uses Insights' answers for the most-missed topics.

### Not code
- **B002, B003, B004, B006, B023, B025, B043, B045, B068:** caused by B001 (fixed in S23.4); retest.
- **B041, B067, B070:** the preview runs without an AI key, so lessons, Spanish versions, questions and flashcards are the simulator's placeholders. Adding the Anthropic key in Super admin › Integrations, then generating again, gives real ones.
- **B039:** the state chip switches only when more than one state is live; Louisiana isn't live on the preview.

### Tests
- `CandidateStartTest` (quiz size, rewatch link), `WeeklyReportsTest` (streak), `AskTest` (off-topic), `LicenceJourneyTest` (clear, estimate), `DefaultCrmAndImportTest` (tags, delete), `ComplianceEngineTest` (best price, young families), `ComplianceTest` (download link), `BrokerageRulesTest` (team agents), `ReportsTest` (Texas month), `OversightTest` (brokers left out), `LessonReviewTest` (reject reason), `copy-text.test.ts`.

### Journey screens
No layout changes beyond the items above:
- **Candidate:** Practice, Challenges, Progress, Ask, License journey.
- **Agent:** Contacts and Import, Today's new appointment, Sessions.
- **Broker:** Compliance log, Reports, Agents and deals.
- **Instructor:** Question bank, Insights, Dashboard.
- **Shell:** the sidebar breakpoint, the skip link, and the preview bar on public pages.

## S23.4e QA round 2, part 3: broker, school and shell details

### As built
- **B056:** the sidebar's scrollbar is visible, so a broker sees that Reports, Integrations, QuickBooks and Brokerage settings continue below.
- **B058:** each policy manual conflict with a TREC rule shows suggested wording (English and Spanish), also for manuals uploaded earlier.
- **B059:** the roster line says "N of them invited": invitations to people on TREC's list, which the seats line counts with everyone else.
- **B060:** a campaign ended early keeps its planned end date and budget (`planned_ends_on`, `planned_budget`); its card says "Ended early on …: X of Y points given".
- **B061:** approvals counts use singular and plural; the manual and source lines don't count in words; an agent's license status is in words; "On track · SAE" has its separator.
- **B065:** Brokerage integrations look again every 5 seconds (for up to two minutes) until a just-connected tool's first sync reports.
- **B066:** a tool the broker switched off for agents still shows on the agent's Connections, with Ask my broker.
- **B073:** file sizes read "370 B", not "370 byte".
- **B081:** the TREC reject field is labeled "Why TREC rejected Elena Torres's completion".
- **B082:** the sales export is in dollars, and the payouts column says what it is.
- **B046:** the official-site link's accessible name starts with its visible text.

### Tests
- `VirtualBrokerTest` (suggested wording), `TeamCampaignsAndStatementsTest` (planned values), `CatalogueTest` (Ask my broker), `PayoutsTest` (dollars).
- Updated web tests and stories: `oversight`, `roster`, `practice` (challenge), `licence` stories.

### Journey screens
No layout changes:
- **Broker:** sidebar, Virtual broker, Bring in your agents, Rewards, Approvals, Integrations, CE compliance.
- **Agent:** Connections.
- **School:** CE reporting, the sales export.

## S23.5 QA round 3 (15 December retest: Lakshmi B083–B099, Usha B011/B012/B024)

### As built
- **B095 (RESPA):** a new `referral_pay` rule (12 U.S.C. §2607(a)) blocks provider profiles that offer agents money or rewards for clients ("$200 for every client you send", "referral fee", "kickback", and Spanish equivalents). Every provider save still goes through the wording check; a blocked draft is kept and agents see the last version that passed.
- **B094:** Wrap-ups to send open a wrap-up dialog (summary and action items from the shared notes, editable) that sends to the mentee's to-dos. There is a new web route `bookings.wrap-up`.
- **B093:** the demo's upcoming session between Dana and James is a booking, so the mentor workspace lists it.
- **B097:** the agent's Mentors page lists goals set with a mentor (they're also to-dos). The mentor's private notes stay hidden.
- **B098:** a deal can be shared with any connected provider (lender, title, inspector), not only coordinators, using the same switches.
- **B099:** the deal's dates list shows "Inspection, Dec 13 (2 days ago)". Only the next date to come is labeled "Next".
- **B091:** the demo lesson is authored by the school administrator (Paul), so only he gets Rachel's send-back.
- **B092:** a smart drill that was already started names its own topics on the card.
- **B096:** Plan and billing shows a provider their own category's Listed, Pro and Partner prices, the same as Join. Plan names are readable. The generic provider products are gone. The receipts empty state no longer talks about lessons.
- **B084:** the Contracts for new agents certificate shows 4 hours. James's wallet lists Legal Update I once (from his association; February is now Legal Update II).
- **B086:** ending a campaign asks first. A campaign called off before it starts reads "Called off".
- **B087:** the demo sign-in asks for what the tool holds: contacts and leads for a CRM, events for a calendar.
- **B089:** the school's default share is described as the usual instructor share.
- **B090 / B088 / B010:** until someone picks a time zone, their account follows the browser's zone (`FollowBrowserTimezone`, `notification_settings.timezone_chosen`). Quiet hours, notifications, Today and appointments now use the person's own clock. The open house list, Today, booking slots, listing cards and the virtual broker's question and answer times show the zone's name.
- **B083:** the demo open house at 2418 Willow Bend is at the time the MLS lists.
- **B044:** imports of up to 200 rows run at once and are listed straight away. Larger ones show "Importing…" until done, or "Didn't import" when the job gives up.
- **B065 / B044:** the preview runs a second worker for `connections,content,bulk`. Sync locks lapse after 15 minutes. A demo reset clears queued jobs and restarts the workers.
- **B045:** "Get my review" shows why a recording is too short (at least 10 seconds and 20 words) instead of doing nothing.
- **B040:** server-rendered public pages (the open-house sign-in) show the preview notice. **B085:** visitor checkboxes are labeled by their text.
- **B073:** sizes always have a space ("370 B").
- **B063:** pages waiting for approval show the wording checks, as posts do.
- **B054:** CE compliance offers and assigns live CE, post-license and elective courses from RealPod, the brokerage and schools.
- **B011 / B071:** lesson matches for a missed question use any of its key words, so a wrong answer finds a lesson to rewatch. "Finance" is labeled consistently.
- **B012:** practice results count only answered questions and say how many were left blank.
- **B024:** the study plan schedules only lessons in the learner's language.
- **B002:** lesson 6.3 has its video.
- **B005:** the practice-score moment uses the score the results page shows, so Sofia's 82% simulation can be posted.
- **B047:** the data file shows the request as done, and the demo's sales go to three different students.

### Tests
- `ProviderProfileTest` (RESPA block), `CoordinatorAccessTest` (any connected provider), `DefaultCrmAndImportTest` (at once, queued, failed), `FollowBrowserTimezoneTest`, `CandidateStartTest` (unanswered), `DemoJourneysTest` (15 December round), `PreviewKitTest` (background worker).
- Web: `wrap-up-dialog.test.tsx`, `file-size.test.ts`, updated `coordinators`, `school`, `rewards` tests and the Campaigns story.

### Journey screens
- **Mentor:** Mentor workspace (screen 22), Wrap-ups to send opening the wrap-up (screen 27).
- **Agent:** Your mentors (f04) with goals, the deal's dates and Share with a provider, Contacts › Import, Video practice.
- **Provider:** Profile builder, Plan and billing.
- **Broker:** Approvals (page detail), Rewards campaigns.
- **School:** School settings, instructor shares.
- **Public:** the open-house sign-in page.
These are web screens with the existing shell and page header. The mobile journeys are unchanged.

## S23.6 QA round 4 (16 December retest: Lakshmi B100–B113 and round 3 items still open)

### As built
- **B090 / B088 / B010:** Chrome reports India as `Asia/Calcutta`, an old zone name PHP's list leaves out, so India fell back to Texas time. `PersonTimezone::valid()` now accepts old names and maps common ones to their current names (`Asia/Kolkata`). It is used by the browser-zone follow, the player and the social calendar. The data file now includes the time zone. The Today calendar, association events, the mentor workspace, classes and the teaching card show the zone's name.
- **B071:** Insights link a topic to the instructor's lesson that teaches it most, scored by topic words in the title and text. When no lesson covers the topic, there is no link, rather than a loose match.
- **B100 / B002:** lesson 6.3 has its own demo video and captions (`appointed-agents.mp4`).
- **B040:** the import page's `preview` prop was hiding the shared preview notice. It is renamed `check`.
- **B094:** the people around the personas (such as Omar) sign in with the demo password.
- **B101:** an open-house link before sign-in opens says when it opens, and one that has ended says so. Neither takes sign-ins; unknown codes are still 404.
- **B102:** the provider's file card never labels a past date "Next".
- **B103:** while a provider's draft is blocked, the preview shows the last version that passed, labeled as what agents see.
- **B105:** CE hours from an association's own event read "Recorded by your association" (`association_reported`).
- **B106:** on the preview, single sign-on stays on the preview address (it has no tenant subdomains).
- **B107:** labels for the Urgent and Bulk queues and the App surface.
- **B108:** the overview's cells come from the tenants' real cells. "Switched on in the catalog" counts the catalog's enabled tools.
- **B109:** the States page counts live courses each state's learners can take.
- **B110:** Contracts for new agents has three lessons, including the option period and earnest money.
- **B112:** price history says who set each price.
- **B113:** "Payments today" counts charges paid today, and the demo's past orders are dated when they were paid.
- **B096 low:** the plan a person is on reads "Your plan". **B094 low:** the wrap-up's remove button names the action item.
- **Preview operations:** the demo password is pinned from the GitHub secret `REOS_DEMO_PASSWORD` (PR #222).

### Not changed
- **B065:** Salesforce sync jobs run and finish on the server; we're waiting on two read-only queries to see what they record.
- **B104:** the members import replaces the list by design; guide 08 is to be corrected.
- **B111:** "[ES]" marks the simulated Spanish written without an AI key (as B067).

### Tests
- `DemoJourneysTest` (16 December round), `FollowBrowserTimezoneTest` (Asia/Calcutta), `LeadCaptureTest` (upcoming and ended pages), `ProviderProfileTest` (preview while blocked), `SsoTest` (preview origin), `InstructorInsightsTest`, `QueryBudgetTest`.
- Web: calendar and Today time strings now include the zone.

### Journey screens
- **Instructor:** Insights.
- **Agent:** Today calendar, CE wallet, Contacts › Import.
- **Mentor:** workspace.
- **Provider:** Profile builder, My files, Plan and billing.
- **Association:** events, single sign-on.
- **HQ:** Overview, States, Plans and pricing.
- **Public:** open-house page.
All are existing web screens in the shell; the mobile CE wallet gains the new status.

### S23.6b Goal tips (B037)
- **Decision (Srini, 18 December):** points stay per whole goal. Each goal now says what's left to earn its points ("Finish 2 more today to earn 15 points") or what it earned ("Done: 50 points earned"). A tip above the goals explains the rule.
- **Tests:** the Daily goals story checks both lines.
- **Journey screen:** Goals and rewards (screen 111).

## S23.7 Leftovers before the next QA round (B034, B077 and low notes)

### As built
- **B034:** a draft can be planned for a day from the composer ("Plan for a day (optional)") and goes on that day of the content calendar; no social account is needed. Connect for Instagram, Facebook and other social tools goes to that tool's sign-in (a demo sign-in on the preview), not the Connections page.
- **B077:** Renew asks only for the renewal date and the new expiry, and keeps the rest. The renewal is recorded with the expiry it replaced, and the approvals table shows the last renewal: date, who, and the old expiry.
- **B013 low:** practice test answers are read as their text, not "on".
- **B033 low:** an automatic fix keeps a capital where the phrase had one, and a sentence a removal leaves in lower case starts with a capital.
- **B081 low:** the CE report's reject button reads "Mark rejected for <name>" (no stray ": <name>").
- **B097 low:** the mentee page reloads in full after a goal or note, so a new goal shows at once.

### Explained, no change
- **B082:** the course-sales payouts are the instructor's 13.5% share of each course sale after discount, so payouts appear without sessions sold.
- **B098 low:** a deal's current shares are listed in the deal under Share with a provider, with their switches and End.
- **B104:** the members import replaces the list; QA guide 08 is corrected in the retest notes.

### Tests
- `ContentCalendarTest` (planned draft), `CourseApprovalsTest` (renewal history), compliance tests (capitals).
- Web: the approvals renew test.

### Journey screens
- **School:** Approvals.
- **Agent:** Content studio and calendar, Practice test.
- **School:** CE reporting.
- **Mentor:** mentee page.
All in the existing shell.

## S23.8 QA round 5, part 1: the 17 December mediums and Usha's report

Lakshmi's detailed rerun on 17 December (B114–B230: 15 medium, 102 low) and Usha's report (4 bugs, 1 suggestion). Both ran before round 4 went live on 18 December, so B010, B090, B100, B101 and B105 (still open in the report) were already fixed in S23.6, and B065 is confirmed working. This part covers the mediums and Usha's items; the lows follow in S23.9.

### As built
- **B121:** an English learner isn't shown a course that is only in Spanish (unless started); Spanish learners still see every course. The English exam course is the one waiting for Rachel's review in the demo, so Sofia sees it once it's published.
- **B122:** the study plan's quizzes take turns: each weak topic, then another topic, so one weak topic never fills the week.
- **B127:** Instructors › Your sessions also lists sessions coming up that weren't booked there (a session an instructor set up, a live class), with Open session.
- **B131:** a saved spot at or past the end of the video starts from the top; the demo's 6.3 spot is inside its 3-minute video.
- **B138:** Quiz me's wrong answers come only from other lessons, so a second line from the same lesson is never marked wrong.
- **B146:** the rewatch link is shown only for a lesson that shares a specific word with the question (not "agent" or "property"); otherwise none, rather than the wrong lesson.
- **B152:** Flashcards has a button on Practice and exams, and "Saved to your flashcards" links to it (candidates).
- **B156:** Weekly progress counts flashcard bursts (about 10 seconds a card) and Math Lab problems (up to 10 minutes each) as time studied.
- **B179, B180, B181:** the end time moves with the start and keeps the length; an end more than 12 hours "after midnight" (such as 10:00 to 9:00) is refused with a plain message; a short overnight end says "Ends the next day". The Type select has a name.
- **B189:** delete already had Undo; toasts are now 16 px with a 48 px Undo button and a stronger border, so they're noticed.
- **B190:** commission accepts a rate ("3%"), worked out on the price; the hint says what will be saved ("Saved as $12,750.00.").
- **B193:** My listings shows the agent's own open house for a listing (the one with the sign-in link) in place of the MLS feed's copy, so both pages give the same day. (The simulated MLS feed re-dates its open houses each day.)
- **B200:** "perfect for young families", "young families" and "great for families" are fair-housing flags with a fix (English and Spanish).
- **B203:** Picked for you leaves out courses already in the CE wallet in the last two years and courses with no lessons.
- **B216:** an expired licence shows "License expired: can't practice until renewed" on Agents, and "License expired" first among the reasons on Agents and deals.
- **Usha 1:** the contact form's phone accepts digits only, at most ten, formatted (713) 555-0188 as you type; the server accepts only a 10-digit US number. Contact panels show stored numbers the same way (B183).
- **Usha 2:** the video's caption menu lists "English" (and "Spanish" when there are Spanish captions), not "Track 1"; the tracks are real captions built from the transcript.
- **Usha 3:** the calculator takes typing while open: digits, point, + − * / (or x), Enter or =, %, Backspace and Delete.
- **Usha 4, B150, B151:** Math Lab's Calculator and Choose another kind are one column of equal buttons, and Choose another kind shows once. On tests, the calculator opens beside the question (above the question map) instead of over it.
- **Usha's suggestion:** Search your lessons lists matching lesson names under the box as you type (arrow keys and Enter open one; Enter alone searches inside the lessons as before).

### Tests
- Pest: learn language filter, study-plan rotation, Your sessions, Quiz me options, rewatch words, weekly minutes, B193 listing open house, young-families flag, picks without credited courses, expired-licence signal, contact phone.
- Web: commission amount, appointment end, calculator typing, caption track, phone format, lesson suggestions.

### Journey screens
- **Candidate (web):** Courses, Study plan, Instructors, Lesson player, Practice and exams, Math lab, Practice test, Weekly progress, top bar search.
- **Agent (web):** Dashboard (New appointment), Contacts, Deals, My listings, Content studio, Learn and CE.
- **Broker (web):** Agents, Agents and deals.
- **Public site:** Contact.
All in the existing shells; the test calculator moves into the page's right column.

## S23.9 QA round 5, part 2: lows on the public site and Sofia's pages (B114–B170)

### As built
- **Public site:** pricing buttons say "Choose this plan, <plan>" (B114); providers see every live category with Listed, Pro and Partner prices (B115); Packages lists packages and plans before instructor sessions (B116); straight apostrophes throughout the English text (B117); the home sample card reads "Qualifying courses" (B118); one native "Keep me signed in" checkbox (B119); the note under Google, Apple and phone says it's for those (B120).
- **Practice:** topic quiz cards say "This quiz: 9 questions" (B123); the dashboard ring says which portion it is (B124); weekly bars share one scale with a labelled plan line (B125); only the closest menu item is highlighted (B126); credits show 1,000 (B128); results give last time's score (B147); "Ask why" with no lesson says the explanation above answers it (B148); Similar question picks the closest idea in the topic (B149); flashcard backs drop "Answer:" (B153); your own challenge link reads as yours (B154); the readiness tip follows the portion filter (B155); questions are read once (B145); Enter sends in Ask (B157).
- **Lessons:** opening a lesson again doesn't say "you were away" (B132); demo videos say "RealPod demo video" (B133); course percent counts unopened lessons at their own length, so it doesn't jump (B135); check-ins wait while you type a question (B136); "En español" in the preview explains that Spanish answers need the AI (B137); each answer gets its own Save to flashcards (B139).
- **Study plan:** day menus read "Thu 17" and the week wraps to four columns on laptops (B140); past days show minutes studied (B141); "Saved. Your plan was rebuilt from today." (B142); headings read "Thu, Dec 17, 45 minutes" (B143).
- **Account and journey:** the address is /license-journey (old links redirect) (B129); Profile's name and email come first (B130); instructor booking starts on 30 minutes and shows the rating (B158); times that clash with your own sessions aren't offered (B159); candidates book instructors only, not brokerage mentors (B160); "licensed agent soon" and "future licensed agent" are allowed (B161); license steps are named for screen readers (B162); exam time reads "9:00 AM, test center time" with the center, on the kit and the journey card (B164); the week's pass count includes announced passes, and each pass shows its date (B165); consents show no internal ids and times carry the zone (B166); Sofia's courses show "Bought" from her order (B167); Plan and billing shows packages and plans only, "Your plan" for what was bought and "Included in your plan" for what it already covers (B168); broker offers and Privacy's "Open to recruiting" are one choice (B169); 403, 404, 419 and 429 are plain RealPod pages with a way back (B170).

### Explained, no change
- **B134:** fixed in S23.6 (6.3 has its transcript). **B144:** a rebuild plans from today's state, so a plan rebuilt after changes isn't the first one. **B163:** steps can be marked in any order (people often do them out of order); the top shows the first step still open. **B121's** "6 qualifying courses": the demo has one qualifying course.

### Tests
- Pest: provider pricing, package order, billing plans, seat time (new viewing), study plan, bookings (clashes, instructors only), future licence wording, recruiting sync, error pages, licence-journey redirect.
- Web and mobile tests updated for the new wording; stories pass axe.

### Journey screens
- **Public site:** Pricing, Packages, Home, Sign in, Create account, error pages.
- **Candidate (web):** Dashboard, Courses, Lesson, Study plan, Practice and exams, Practice test, Results, Readiness, Weekly progress, Ask, Flashcards, Challenges, Instructors, License journey, Exam-day kit, Passes, Candidate studio, Account (Profile, Privacy, Plan and billing).
All in the existing shells.

## S23.10 QA round 5, part 3: lows on James's and Linda's pages (B171–B230)

### As built
- **Agent dashboard:** "Need you today" counts every item in its list (B173); "Show N more" opens the rest (B174); the morning brief names an address once and says which Mike Johnson by source (B175); "This week · Phase" spacing (B176); pod calls read "Pod call" (B177) and the pod notification gives the time on the reader's clock with its zone (B178).
- **Calendar and connections:** the demo calendar sign-in says RealPod sees events and adds the appointments you make, and never changes or deletes events it didn't make (B171); after Reconnect, you return to the page you pressed it on (B172).
- **Contacts:** a task can't be due in the past, and a late task says "Overdue since …" (B184); "Add a name, an email or a phone number." (B186); the CRM name isn't doubled (B187); tags show on the contact panel and adding says "Contact added." (B188).
- **Deals and listings:** remove and due-date controls name which one (B191); "Spanish" everywhere (B192); "Sample data These are…" spaced, contract amounts with $ (B195); open house times say their zone (B196); a deal card shows a missed date as well as the next (B207); listing captions say "2 baths" (B202).
- **Referrals:** one native checkbox with its label, and the reason Refer is waiting (B197, B208).
- **Virtual broker:** "Late: expected by …" once past, and dots only between parts (B198, B199); the broker's tab reads "Answered by you" (B222).
- **CE:** "Taken on RealPod" (the source) beside the reporting state (B204); each rule source once (B205).
- **Mentors and sessions:** cancelling asks once more; booking and cancelling confirm (B206).
- **Pods, association, rewards:** "Up to five agents" and "No goal for this week yet" (B209); brokers' programs only for brokers (B210); deal reminders name the day, not "in 3 days" (B211); "on a CE lesson", "1,500 points" (B212).
- **Broker:** "See all 7 on Agents and deals" (B213); the demo brokerage has its payer chosen, and Start opens Seats (B214); overnight approvals say "Waiting since …" (B215); roster counts say who's already on RealPod and who is invited but not joined (B217); the demo's other agents have recent activity (B219); a missed deal date is named (B220); the compliance log CSV uses the words and times on screen (B223); campaign selects are named (B225); a second campaign on the same goal and dates is refused, and calling one off says "called off" (B226); the seats card says the plan's allowance and that the balance is on Recruiting (B227); integrations say "Off for your agents" and confirm each change (B228); no unfinished "Changing permissions comes next." (B230).

### Explained, no change
- **B182:** Last touch counts calls, texts and notes, not CRM syncs. **B185:** the two Mike Johnsons are different records in two sources; merge them from Contacts if they're one person. **B194, B224:** demo data mismatches. **B201:** fixed in S23.7. **B218:** the sample announcement was sent before the other agents were added; new ones count everyone. **B221:** the contracts course has lessons since S23.6. **B229:** the first sync runs on the background queue, usually within a minute; reload Connections to see it.

### Tests
- Pest: overlapping campaigns, CSV headers and wording, expired licences, studio facts, plus the existing suites for each area.
- Web: integrations, bookings cancel, roster counts, CE sources, contract amounts.

### Journey screens
- **Agent (web):** Dashboard (Today, morning brief), Contacts, Deals, My listings, Open houses, Referrals, Virtual broker, Content studio, CE wallet, Instructors, Pod, Rewards, My association, Connections.
- **Broker (web):** Dashboard brief, Setup, Approvals, Agents, Agents and deals, Announcements, Compliance log, Goals and rewards, Recruiting, Integrations, Brokerage settings.
All in the existing shells.

## S23.11 QA round 6, part 1: 18 December mediums, time zones and Usha's report

Lakshmi's detailed rerun of guides 04–06 on 18 December (B231–B270: 3 medium, 37 low), her round 4b retest (6 pass, 3 by design, follow-ups B271–B276), and Usha's report on guides 01 and 02 (22 bugs, 4 suggestions, 2 enhancements). This part covers the mediums, the older items still open, round 4b's renewal gap and Usha's report; the lows follow in S23.12.

### As built
- **B231:** a completion TREC rejected goes into a new report only once its license number has changed. Resending it unchanged is refused with "The only completions in these dates were rejected by TREC…", and the line stays under Rejected.
- **B232:** Publish course says why it can't publish (for example "No approval number for TX…") and confirms when it does.
- **B233:** a class group's link opens for the school admin as the page students see (it was a 404 for staff). Each group has Copy the invite link and Invite students: the school's students (anyone taking its courses) get the invite in their notifications and join with one tap. Joining stays their choice.
- **B067:** the preview's stand-in Spanish ("[ES] …") is never shown to learners. Spanish captions, transcripts and questions use the English line until real Spanish is written, and the review page says "No Spanish yet…" instead of the stand-in.
- **B070:** without the AI service, flashcards blank out each line's key word ("…at the first substantive _____." / "communication"), and questions ask which word completes the sentence, with other key words from the lesson as the wrong answers.
- **B071:** Insights links a topic only to a lesson mostly about that topic. An agency lesson that mentions a contract no longer stands in for Contracts; a topic with no such lesson says "No matching lesson".
- **B088:** the instructor dashboard's Today uses the instructor's own day (the browser's zone), not UTC.
- **B090, B240:** Hours and prices names the zone ("Central Time (America/Chicago)"), says which zone the device is in, and offers Use this time zone for my hours. Old browser zone names are saved under their current names (Asia/Calcutta becomes Asia/Kolkata).
- **B248:** every `->with('success', …)` confirmation now shows as a toast. There are 49 of them across the app, including approvals saved and renewed, nudges and review replies; before, they were flashed but never shown.
- **B271:** Renew fills Renewed on with today, and refuses an expiry that isn't later than the current one. To correct dates, use Edit.
- **Usha 2:** Readiness says it was updated today; it is worked out when the page opens.
- **Usha 3:** Ask doesn't answer from a lesson that only shares a word like "Texas" with the question. "What is the capital of Texas?" gets the polite note that Ask helps with real estate and the exam.
- **Usha 4:** En español uses the lesson's own Spanish text when the lesson has one. Otherwise the preview still explains that Spanish answers need the AI service.
- **Usha 5:** the dashboard says when the exam date is only an estimate ("about March 15, 2027: add your booked date on License journey").
- **Usha 8, 9, 10:** License journey steps fold away, and the current step is open and marked "Your current step". Qualifying education shows "31.5 of 180 hours done on RealPod" with a bar. The official page link sits under the text on every step.
- **Usha 11:** the broker offers city is picked from a list of Texas cities (type-ahead), and the server refuses anything else. The error shows by the field.
- **Usha 12, B276:** both errors happened while a release was going live (19:13 IST). A 5xx now shows "RealPod is updating. Try again in a minute." instead of the proxy's raw page, and a dropped connection says you seem to be offline.
- **Usha 13:** reading an announcement clears its bell notification too.
- **Usha 14:** message times show their zone.
- **Usha 15:** Download a readable copy gives an HTML page that opens in any browser and prints to PDF. The JSON data file is still offered.
- **Usha 16:** on a phone, the menu closes when you follow a link, so the page (Messages) shows.
- **Usha 18, 19:** lesson search shows only the courses the role learns from (no pre-license courses for agents), and /learn has one search box.
- **Usha 21:** a new appointment can't start in the past (days before today are greyed out, and the server refuses it). An existing one can still be changed.
- **Usha's suggestion:** the agent dashboard's two lists are "To do today" and "Appointments today".
- **Usha's enhancement 1:** Candidate studio's Check is Preview, and shows the post as people will see it.

### Explained, no change
- **B010, B261:** live classes, sessions and the mentor workspace show the zone since S23.6. The report was written before that release reached the preview.
- **Usha 1:** fixed in S23.9.
- **Usha 6:** the "What to do" text is each step's description. The guide is corrected in the retest notes.
- **Usha 7, 22, and the mm/dd/yyyy suggestion:** date fields use the browser's own date picker, which follows the computer's regional setting. A US computer shows mm/dd/yyyy; Usha's shows dd-mm-yyyy. Dates RealPod writes out are US style ("Dec 18, 2026").
- **Usha 17:** fixed (her own retest says so).
- **Usha 20:** appointments leave Today when they end. Done is for tasks, deadlines and plan items.
- **Usha's suggestions on full names and US currency:** names and amounts follow those rules already. Usha can send any screen where they don't.
- **Usha's enhancement 2** (photo in candidate designs) is logged for a later sprint.

### Tests
- Pest:
  - CE resend rule.
  - Class group invites and staff preview.
  - Publish toast.
  - Instructor Today by zone.
  - Renewal later only.
  - Ask on-topic check.
  - Texas city.
  - Past appointments.
  - Readable export.
  - Role-filtered search.
  - Announcement clears the bell.
  - Education hours.
  - Estimated exam flag.
  - Readiness date.
  - Zone names on hours.
  - Insights matching.
  - Cloze flashcards.
  - Success flash as toast.
- Web:
  - License journey (current step, hours, city list and error).
  - Wording updates in Today, Your data and Candidate studio.

### Journey screens
- **Candidate (web):** Dashboard, Readiness, Ask, License journey, Messages, Account (Your data), Candidate studio, and the phone-size menu.
- **Agent (web):** Dashboard (To do today, Appointments today, New appointment), Learn and CE (search).
- **Instructor (web):** Dashboard, Insights, Hours and prices, AI lesson review.
- **School admin (web):** Course builder (Publish course), Students (class groups), State approvals (Renew), CE reporting.
- **Public:** the group invite page.

All are in the existing shells. Steps on License journey fold, but the page is unchanged otherwise.

## S23.12 QA round 6, part 2: lows on Rachel's, Paul's and Dana's pages (B234–B275)

### As built
- **Instructor (Rachel):**
  - The dashboard pass rate counts practice tests as well as lesson quizzes, from the same students Insights counts (B234).
  - Answering a question confirms it. The header says "Ask answered N from your course content… You answered N yourself." (B236)
  - Send back says the note is needed and confirms when sent (B237).
  - Upload material says to choose Recorded class or Captions first for MP4 or VTT (B238).
  - Schedule a class names the zone, lists the courses you teach first and confirms (B239).
  - Reviews: an empty reply says "Write a reply first.", a stars-only review says so, and the count reads "1 review" (B241, B268).
  - Students have a Message button that opens New message with them chosen (B242).
  - Nudged topics say "Nudged this week" (B243).
  - Earnings lines carry the sale's date (B244).
- **School admin (Paul):**
  - Attention items name the delivery, so "Principles II (AI avatar)" is the row waiting, not the course (B245).
  - Next session includes the school's live classes (B246).
  - The page is titled Course catalog, as in the menu (B247).
  - Withdrawn approvals fold behind "Show N withdrawn approvals". Confirmations now show (see B248 in S23.11) (B248).
  - The demo provider number is 0187 (B249).
  - CE reporting marks completions waiting over 10 days and expired licenses (B252), and the empty Rejected box explains itself (B253).
  - A shared weekly report names the lowest topic when none is below the pass mark (B254).
  - Sales shows "Products and prices" once, and says payouts go out when there's money once the account is ready (B255).
- **Mentor (Dana):**
  - The dashboard has "Mentees who need you" (B258).
  - "Announce your license" is left out for agents licensed over a year (B259).
  - RealPod now records when people last used it (every 15 minutes at most), so the "Quiet for a week" signal reflects real use, and James has recent activity in the demo (B260).
  - A goal refused for its date keeps its text (B262). Goals show "Due Dec 25, 2026", notes show their date, and adding a note confirms (B263).
  - Expired licenses are flagged on the mentee page (B264).
  - Remove buttons name their task (B265).
  - Session notes are titled once, and the demo agenda no longer says "before Thursday" (B266).
  - Schedule explains why it's waiting, and Linda shows as Broker (B267).
  - Topics show their names ("First deals"), and the languages label suits mentors (B269).
  - Upcoming sessions link to the session (B270).
- **Round 4b follow-ups:**
  - Fix automatically doesn't repeat words already there (B272).
  - Connect and Refresh have no stray colon for screen readers (B273).
  - Don't allow returns to the page Connect was pressed on, and says once that nothing was connected. The demo sign-in for social tools asks to publish (B274).
  - The content calendar counts planned drafts (B275).

### Explained, no change
- **B235:** two of Principles II's four lessons are still in review, so students see the two published ones.
- **B240, B261:** covered in S23.11 (zone names, and Use this time zone for my hours).
- **B250:** consent to an AI avatar is the instructor's own choice in Account › AI avatar. The approval is the state's permission for the course. Use Messages to ask.
- **B251:** "Exam success: Texas" is RealPod's own course, and RealPod assigns its reviewer, so it isn't in the school's list.
- **B256:** the roles listed are the roles people in the school hold, so Mentor appears once a mentor joins.
- **B257:** mentors set their session hours and prices, so the menu has Session hours and prices; the guide is corrected.
- **B276:** the 500 happened while a release went live (see Usha 12 in S23.11).

### Tests
- Pest:
  - Pass rate with tests.
  - Class course order, and the school's next class.
  - Earnings date.
  - Delivery on attention items.
  - CE waiting and expired flags.
  - Weakest topic fallback.
  - Mentor dashboard card, expired license, and recorded activity.
  - Seasoned agents' first day.
  - Senior role in contacts.
  - Wording fix.
  - Don't allow returning to the page.
  - Planned drafts.
- Web:
  - Empty reply and the Message button.
  - Withdrawn approvals toggle.
  - Send back note, mentoring and questions wording.

### Journey screens
- **Instructor (web):** Dashboard, Student questions, AI lesson review, Course builder (Upload material), Live classes (Schedule), Reviews, Students, Insights, Earnings.
- **School admin (web):**
  - Dashboard (approvals, Next session), Course catalog, State approvals, School settings.
  - CE reporting, Students, Sales and payouts.
- **Mentor (web):** Dashboard, Mentor workspace, Mentee, Session, Schedule a session, Reviews, Session hours and prices.
- **Agent (web):** Content studio (Fix automatically, Social accounts, Content calendar), demo sign-in.

All are in the existing shells.

## S23.13 QA round 7, part 1: 19 December mediums, retests and Usha's report

### As built
- **Mediums and retests (Lakshmi):**
  - Demo lessons 6.2 and 6.3 count 5 and 3 minutes, the length of their videos. The course builder warns when a lesson's video is shorter than the minutes it counts, because the lesson could never be completed (B277).
  - Super admin › Integrations says "Shows as Coming soon" when a tool is Enabled but its connector isn't built yet (B278).
  - Practice tests link each question to the best-matching lesson: title words count three times, and common words ("sales", "first", "must") don't count (B146). Ask why uses the same lesson when there's no review item (B148).
  - Insights names a lesson for a weak topic only when the topic clearly dominates and the lesson's title is about it (B071).
  - Agents' Last active is the later of a device sign-in and the last time the person used RealPod. Dana is active today in the demo (B219).
  - A campaign with no goal says so first (B226).
  - Open houses that ended say "Ended" without a placeholder (B286). Adding a contact shows one confirmation (B287).
- **Usha's report:**
  - Only RealPod is kept when one CRM is connected (1).
  - Adding a contact with an email or phone that's already a contact names that contact and adds nothing (2).
  - Imports skip rows whose only email or phone isn't valid, and a row that joins an existing contact never renames them (3, 4). The template link has its own line (5), and a finished import has Back to Contacts (suggestion).
  - Copy caption and "Your card's address" replace the repeated wording (7 and suggestion). The ended open house has no `{{agent}}` (8), and Open contact stays on the visitor's row (9).
  - Phone numbers are checked at open house sign-in, page leads and Add contact, so a number that can't be kept is refused at the field instead of being dropped (10).
  - Farming refuses the same area twice and a city or ZIP the MLS has no listings for (11, 12). The tag field shows a list only when there are tags (13). With no asking price the update says "N homes for sale." with no dash (14). Every field clears after adding (15). The demo's second area is Cross Creek Ranch, Fulshear, which has MLS figures.
  - View the contract: a contract file that's no longer stored returns to the review with a message, not an error page (16).
  - The contract reader allows line breaks inside the price labels, and the price is only added up from figures it read, so an unread line is never shown as $0.00 (17).
  - The carousel has its own "Use the carousel (5 slides)" button. Using a version confirms and scrolls to the post (18).
  - Ask needs both subject words of a short question (most of them for longer ones), ignores everyday words such as "today", and never answers from a greeting line (19).
  - City you want to work in is a list of every Texas city (20).
  - Role-play counts offers of a next step ("Can I show you…?") for The ask, and gives half credit to an answer that ends on a question (21).
  - Video practice choices have a gap between them (22).
  - James's four-day streak in the demo has the points those days earned (23).

### Explained, no change
- **Usha 6:** date fields are the browser's own date picker, which follows the computer's language and region settings.
- **Usha 16:** we couldn't repeat the 404 with an upload: the file opens, with or without a deal. If it happens again, note the time; a demo rebuild removes uploads made before it.

### Tests
- Pest:
  - Contract file opens, missing file message, price labels over lines, no $0.00.
  - Farm twin and unknown place, price sentence without a figure.
  - Only RealPod, existing contact named, import skips and no renaming.
  - Visitor phone checked and kept.
  - Ask off-topic and greeting lines.
  - Role-play The ask.
  - Agents' Last active, admin Shows as.
  - Demo streak points and Fulshear listings.
- Web:
  - Studio carousel and design buttons.
  - Texas city list.

### Journey screens
- **Agent (web):** Contacts (Add contact, Import), New contacts go to, Open houses, Farming, Contract review, Content studio (Pick a version), Role-play, Video practice, Goals and rewards, My page.
- **Candidate (web):** Ask, License journey (Broker offers), Practice tests.
- **Instructor (web):** Course builder, Insights. **Broker (web):** Agents, Rewards. **Super admin (web):** Integrations.

All are in the existing shells.

## S23.14 QA round 7, part 2: lows on Sofia's, James's, instructors', Ana's, Karen's and HQ's pages (B279–B323)

### As built
- **Sofia (candidate):**
  - The candidate studio's streak post names today's streak ("10-day study streak"), the same number as Dashboard (B280).
  - Quiz me asks a different line from the lesson each time, in a different place (B281).
  - "Up 1 point this week" (B282). Save exam date and Clear the date confirm (B283).
- **James (agent):**
  - The morning brief names the zone of its times ("11:00 AM CST") (B284).
  - CE wallet and renewal links are named for screen readers without hidden text on the page (B285; also Website › Pages, posts and requests, B316).
  - Fix automatically takes out a fair housing phrase and never writes in something about the home ("Roomy layout"); the suggestion is still shown as an idea (B288).
  - Booking a mentor: the page is "Book a mentor"; the help field says it's needed to book; Cancel names its session; Join appears 10 minutes before the start; a session isn't "with James Miller" to James (B289).
- **Instructors and school:**
  - Nudge buttons name their topic (B290). A topic's lesson comes from the courses the students take, so pre-license students aren't sent to a CE lesson (B291).
  - Simulated flashcards blank a subject word, never an everyday word or part of a form's name (B292).
  - Course catalog leaves out "0 modules", and the course page's back link says Course catalog for school admins (B293). Making a class group confirms (B294).
  - A mentor's Hours and prices says agents book them (B295). The first-day card counts the steps it shows (B296).
- **Ana (provider, guide 07):**
  - Dashboard shows requests waiting, agents connected and files shared, each a link (B297).
  - Agents in my areas leaves out agents whose license expired, and explains Top producer (12 or more in 12 months) (B298).
  - "Marcus B. has your request." (B299). Write it for me can be undone, and its draft reads like a sentence (B300).
  - Dates read "Dec 19, 2026, 4:40 PM CST", with no seconds (B301). Community sessions and the Starts field name the zone (B302).
  - Community counts members without its leader, as Results does (B303). Reply time says "No agent messages answered yet" (B304).
- **Karen (association, guide 08):**
  - Dashboard shows active members, members behind on CE and events coming up (B306).
  - Last sync and the event Starts field name the zone (B308). An announcement to everyone reaches the active members who sign in (B309).
  - Sponsorships say "Seats not on a code yet" (B310). Test sign-in shows what arrived: email, name, member number and the member record it matches (B311).
  - The test identity provider never offers the RealPod operations account (B312). Nudge everyone behind asks once more, with the count (B313).
- **HQ (guide 09):**
  - Platform health lists the latest failed jobs with the error, and Retry (audited) (B314).
  - The Spanish demo course is its own course, not a live translation of Exam success (B315).
  - No sprint codes in feature descriptions or the refund note; "Uses: 1 · Errors: 0" (B317).
  - Beta fix list dates and role names (B318). "License lookup" and "organization" in integration names (B319).
  - Integrations show what people see when it differs from the setting (B320). Tenants count people on teams and linked association members (B322).
  - The two-step rule says it's relaxed in the preview; audit changes show field names as words (B323).

### Explained, no change
- **B279:** a drill counts only the answers given; 3 wrong of 4 lowers readiness. Unanswered questions don't count.
- **B286, B287:** in S23.13.
- **B305:** the prices in the app are current (Listed $49, Pro $149, Partner $399); guide 07 is out of date. Ana's Pro plan is given by RealPod in the demo.
- **B307:** Enter searches (covered by a test now); we couldn't repeat it.
- **B321:** contacts from James's phone come from the app's own address book import; the "Phone contacts" catalog entry is the always-on sync, still coming.

### Tests
- Pest:
  - Studio streak, Quiz me variety, morning brief zone, fair housing fixes.
  - Bookings host and audience, insights lesson by course, flashcard blanks, class group toast.
  - Provider and association Today, expired agents, bio sentence, community count.
  - Association announcement recipients, test sign-in detail and identity provider list.
  - Failed jobs list and retry (and its audit), integrations shown, tenant counts.
- Web:
  - Bookings Cancel names, nudge labels, Enter search, nudge confirm, dates helper, audit field names, health Retry story, role summary stories.

### Journey screens
- **Candidate (web):** Candidate studio, lesson player (Ask the instructor), Readiness, License journey.
- **Agent (web):** Dashboard (morning brief, first day), CE wallet, Content studio, Book a mentor.
- **Instructor, school admin, mentor (web):** Insights, Course catalog, Students (class groups), Hours and prices.
- **Provider (web):** Dashboard, Agents in my areas, Profile, Joining, Community, Results.
- **Association (web):** Dashboard, Members, Member CE, Events, Announcements, Programs, Single sign-on.
- **Super admin (web):** Platform health, Content and approvals, Features, Beta fix list, Integrations, Tenants, Compliance and audit, Website.

All are in the existing shells.

## S23.15 QA round 8: 21–22 December, Lakshmi (B324–B382 and round 7 retests) and Usha

### As built
- **Still failing and mediums (Lakshmi):**
  - Agents in my areas counts a license only while it's in force: a past end date doesn't count (B298).
  - Integrations: tools built elsewhere in RealPod (Stripe, PayPal, TREC, QuickBooks, Texas REALTORS®, the MLSs) show as enabled, and QuickBooks has "Set up QuickBooks Online" to its own page (B324, B370).
  - Practice tests name the correct answer in the lesson prompt, and Ask why falls back to the best lesson (B146, B330). The simulated instructor skips "next" and "coming up" lines (B281).
  - Campaign form errors show under the field, with a toast; "Every goal" in the goal list (B226, B348).
  - The course builder shows "Counts N min · video about M min" (B277). The broker brief carries last active (B219).
  - Seat time stops asking once a lesson is complete (B325). A study plan doesn't give the same topic twice a day (B326). Sofia's demo has 6.3 in progress (B327, B351). The weekly report counts answers in tests not yet finished (B329).
  - Results buttons name the question; Fix mode explains itself; exam weights say "on the real exam" (B330, B331). Hours done has a hint (B332). Dates in another year show the year (B334). Candidates see Courses as the title (B335).
  - Ask thread titles end on a whole word (B338). The contact panel drops "No stage" when there's a segment (B340).
  - The wording check doesn't list a phrase inside another one; posts show their date and time with zone and named Edit and Remove (B342).
  - Booking rules say free, mentor or candidate as fits (B343). James's demo points come only from his own goals (B344). Pod times name the zone (B345).
  - Brokers can preview an agent's page waiting for approval (noindex); approvals say "Checks: no problems found." when clean, name the agent on Approve and Send back, and the longest wait is first (B346, Usha 6–10). Approval settings fold away (Usha suggestion).
  - Closed deals say "Closed (last 90 days)" (B347). Buttons and filters have names (B349, B355).
  - Insights link the lesson to review, named for the most-missed question ("intermediary" → 6.3) (B352). The lesson writer guesses the topic and skips signpost lines (B353).
  - Earnings say payouts wait until the account is ready (B354). The demo Contracts course has the module "The resale contract" (B356).
- **Lows (Lakshmi, 22 December):**
  - Live class cards count registered students, as Live classes does (B357).
  - Renew isn't offered on an approval still waiting (B358).
  - The instructor share is "of paid sessions and course sales", in settings and on Earnings (B359).
  - Every date with a time names its zone, announcements included (B360).
  - Someone booking as a learner never sees herself as a mentor or the sessions she gives (B361).
  - Mentor workspace says "Not active yet" for someone who never signed in and "Quiet for over a week" after (B362).
  - "New mentee" doesn't suggest a first session when there already is one; the demo notes are written after the sessions (B363).
  - Dana's done 1-on-1s are ended sessions, so they show under Past (B364).
  - Zone labels have one pair of brackets: "Weekly hours · Central Time (America/Chicago)" (B365).
  - The bio draft keeps "FHA and VA" whole, speaks in one voice and names the category in Spanish (B366). "Bring back my earlier bio" stays until the next save (B367).
  - The provider dashboard says "agents you work with"; Results says "Agents who asked to connect with you" (B368). "Specialties"; every connection has a chat (B369).
  - A broker's own CE shows above the agents' (B371). Programs label Starts and Ends, and one not started says "Open for sign-up" (B372). Member search shows how many match and Clear search (B373).
  - Tenant plan "Partner" reads "Provider business", so it isn't confused with the provider plan (B374).
  - The audit log is newest first by time; bare ids aren't shown; Yes/No and dates as words (B375).
  - Platform overview explains cells, not the build (B376). Features show each its own traffic, no raw keys, and "Every role" when all are listed (B377).
  - Integration badges are different for every tool (B378). The beta list says "None reported" (B379). Content and approvals name the school (B380). A page that only takes a form shows RealPod's not-found page (B381). Health says "Demo data" and "Nothing to check" for simulators (B382).
- **Usha:**
  - ← Service providers on a provider's profile (1). Providers near you aren't repeated in the list below, which is headed More providers (2). Expert sessions explain they're topics on request (3).
  - Events show Online or In person, and the address opens a map (suggestions). Join online opens 15 minutes before the start, with "Opens …" until then (4).
  - Your feedback explains how your own ratings show (5).
  - The state chip lists licensed states not live yet with the reason (Louisiana).
  - Roster contacts: a line without a license number says how to write it, and lines not saved stay in the box (11).
  - Invited shows 10 at a time with Show more and "Showing 10 of 11" (enhancement).
  - The chosen carousel or design is highlighted, and the toast says "Carousel selected" (update).
  - Add contact formats US phone numbers as you type (update).

### Explained, no change
- **B322:** 12 people = 11 members plus Karen, the admin.
- **B328:** a few answers move readiness little, by design.
- **B333:** Ask follow-ups appear after asking; the demo uses the simulated AI.
- **B336:** notifications use the account's time zone, named.
- **B337:** Bookings lists booked 1-on-1s; Sessions lists every video session.
- **B339:** two different people are named Mike Johnson.
- **B341:** the native select is labelled.
- **B350:** web addresses keep the code spelling.
- **Usha 9:** the waiting reason is that Dev asked for approval.

### Tests
- Pest:
  - License in force for areas, catalogue built-elsewhere and QuickBooks open.
  - Seat time after completion, study plan topics, weekly report open answers, Ask title.
  - Wording overlap, Insights lesson.
  - Bookings for an agent who mentors, roster unreadable lines, state chip soon list.
  - Provider bio wording, content tenant name, 405 page, audit order.
  - Demo: ended sessions, mentee notes, Not active yet, chats, broker's own CE, feature traffic.
- Web:
  - Audit values, school share label, story names for approvals and FAQ.

### Journey screens
- **Candidate (web):** Learn, Practice results, Study plan, License journey.
- **Agent (web):** Book a mentor, Mentors, Contacts, Content studio, Feedback, Service providers, My association.
- **Broker (web):** Agents (roster, Invited), Approvals, CE compliance, Integrations, Rewards.
- **Instructor, school admin, mentor (web):** Insights, Sessions, Mentor workspace, Approvals, Settings, Hours and prices.
- **Provider (web):** Dashboard, Profile, Results.
- **Association (web):** Members, Programs, Events.
- **Super admin (web):** Platform overview, Features, Integrations, Platform health, Content and approvals, Beta fix list, Compliance and audit, Tenants.

All are in the existing shells.

## S23.16 QA round 9: 24 December (Usha, broker guide 3 and James)

### As built
- **Demo licenses (Usha 1, 3; B-5):**
  - The nightly regulator import used the Simulator's small TREC file. It removed six cast agents' records and replaced Dana's license with another number and date.
  - The Simulator now only adds records. It never removes or changes the demo's own, and Dana's line matches the cast (0677402, Aug 24, 2027).
  - The Agents page and CE compliance now agree, and all 7 agents are sponsored on TREC.
- **CE compliance (Usha 4–6):**
  - Hours by type, as the renewal rules count them.
  - Red is for overdue only, which reads "Overdue by N days". Behind is amber and says why ("8 hours left and 40 days to renewal").
  - SAE is spelled out. The summary reads "2 need attention · 1 done · 4 on track (of 7 agents)", with a note that the broker's own CE isn't counted.
  - The button reads "Remind 2 due agents". Reminding and assigning name the agents they reached; an assignment already made says so.
- **Virtual broker and Policies (Usha 7–15):**
  - Every manual version can be downloaded and made current. A version not in use can be deleted, with a confirm step.
  - A new upload asks before it replaces the manual in use. Few passages show a warning to restore the previous one.
  - The lost TREC conflict comes back when the earlier version is restored.
  - The broker's list says "Asked for a broker" and marks overdue questions. The simulated draft answers "No." first for an unlicensed referral fee, and the AI is told to answer first.
  - Policies links to the version history. Remove looks like a button.
- **Compliance log (16):** Clear filters.
- **Challenges (17):** Remove, with Undo (audited).
- **Recruiting (18):** "Sofia R. · Katy", and the full name once the candidate accepts.
- **Sponsored AI help (19):** says where credits come from, with Add credits to Brokerage settings.
- **Rotation (20):** the switch moves at once for that agent only, says "Dev Patel removed from the rotation", and moves back with the error if saving fails.
- **Split sheets (21–27):**
  - Send is disabled while sending, adds the row at once and says "Sent to … for signature". Errors show.
  - A second request for the same agent, property and closing date is refused while one is waiting.
  - Send uses the saved agreement and says which; it waits until a changed agreement is saved.
  - Each row has the shares with percentages. Cancel request and Resend work on unsigned sheets; a signed sheet stays.
  - The list is a table (Agent, Property, Closing date, Gross, Splits, Status, Sent, Actions), 10 at a time with Show more.
- **James:**
  - My association has a membership card (counts), date tiles, CE and Registered chips, and programs beside events.
  - The Texas chip is plain when there's one live state; a licensed state not live is named in its tooltip.

### Explained
- **Assigned and Reminded:** Remind reaches only agents due, behind or overdue (Omar and Marcus), and "Everyone due" assigns to them too. James, on track, shows "—" and "Not yet" unless he's chosen under "Agents I choose". Toasts now name who was reached.
- **Rotation, all switched off after reload:** the demo is shared, so another tester signed in as Linda may have switched the others. Saving now confirms each change.

### Tests
- Pest:
  - The Simulator import keeps the cast.
  - CE hours by type, on track count and reminded names.
  - Manual restore, delete and download.
  - The direct draft line.
  - Duplicate, cancel and resend split sheets.
  - Challenge remove and restore.
  - Recruiting names.
  - Audit labels and admin routes.
- Web:
  - Rotation switch rollback.
  - Split send, cancel and percentages.
  - CE counts and remind.
  - Virtual broker stories.

### Journey screens
- **Broker (web):** CE compliance, Virtual broker, Policies, Compliance log, Challenges, Recruiting, Team and routing.
- **Agent (web):** My association, top bar state chip.

All are in the existing shells.

## S23.17 Security review: the eight code gaps

The security review of 26 December (code on main at 9513e0e) found the basics in place: bound SQL, escaped output, CSP with a nonce, signed webhooks, two-step on web admin screens, row-level security, ClamAV on deals, messages and certificates. It found eight gaps. This change closes all of them.

### As built
1. **Two-step on the API's admin endpoints.** `EnsureApiAdminTwoStep` (api group) answers 403 with `roles.errors.twoStepRequired` on `/api/v1/organisation`, `/association` and `/school` for anyone who holds an admin role and has no two-step, whichever role the phone has chosen. Personal endpoints (`/api/v1/me`) stay open so the app can send them to set it up. The preview is unchanged (`Preview::on()`).
2. **The visitor's real address on the preview.** Caddy trusts the private Docker network, reads `CF-Connecting-IP` and passes `X-Forwarded-For`. `deploy.sh` restarts Caddy when the Caddyfile changes. Per-address limits, the audit log and the devices list now see each visitor.
3. **Guessing one account from many addresses.** `FailedSignIns` counts wrong passwords per email from anywhere: after 10 in an hour, password sign-in for that email waits out the hour (429) and the owner gets one email. Passkeys, phone codes and reset links still work, so nobody else can lock the owner out. A successful sign-in starts the count again. Registering (10 an hour per address), reset links (5 a minute per address, 5 an hour per email) and resetting (5 a minute, 10 an hour per email) have their own named limiters.
4. **Who has an account.** "Forgot password" always says "If that email has a RealPod account, we've sent it a link…", for unknown emails and when asked too often too.
5. **After a password change or reset.** `PasswordChanges`: every phone token is revoked (audited per device), "remember me" is replaced, other browsers are signed out on their next request (`AuthenticateWebSession`, Laravel's `AuthenticateSession` for session sign-ins only), and the owner is emailed. The browser that made the change stays signed in. Audited as `auth.password_changed` / `auth.password_reset`.
6. **Spreadsheet formulas in exports.** `App\Support\Csv` makes a cell starting with `= + - @`, a tab or a return plain text, and leaves numbers alone. Sales, TREC CE reports, agents, tenants, the audit export and the compliance log all use it.
7. **Virus scanning for every upload kept as sent.** `ScanStoredFile` scans policy manuals, contracts for review, social media, provider ID photos and photos, problem-report screenshots, whiteboard images and avatar samples. Infected files are deleted and audited (`upload.infected`). Images RealPod re-encodes itself (logos, site media, brand kits) aren't scanned.
8. **Secret and code scanning in CI.** A new job on every pull request: Gitleaks over the whole history, and Semgrep with REOS rules (`.semgrep/reos.yml`): SQL built from variables, code and shell execution, `unserialize`, `extract`, TLS checks off, weak randomness, saving `$request->all()`, open redirects, unescaped HTML, `eval`, and `target="_blank"` without `rel`. Each rule has examples it must still catch. The few audited exceptions carry `nosemgrep` with the reason.

- **Dependencies (advisories published today):** Carbon 3.17 and php-saml 4.6. xmlseclibs has no 4.x fix for its RSA key-size DoS, and php-saml still needs 4.x, so `SamlClient::refuseUnsafe` refuses oversized SAML responses and keys over 8192 bits before any parsing. The advisory is listed in composer's audit ignore with that reason, to remove when php-saml allows xmlseclibs 5.

### Explained
- **Why a pause and not a lock:** a lock that needs support to undo lets anyone lock out a broker by guessing. A pause for the hour, with other ways in, protects the account without giving that power away.
- **Demo:** the preview still lets demo admins in without two-step, as before. Real tenants need it on the phone as on the web.

### Tests
- Pest (`tests/Feature/Security`): API admin two-step (refused, refused with a non-admin role chosen, allowed with two-step, `/me` open); the sign-in pause from ten addresses and one email to the owner; the count resetting; the new limiters; the same reset answer for any email; SAML responses with oversized keys refused; a password change revoking phones, replacing "remember me", auditing and emailing; other browsers signed out; a reset doing the same; CSV cells; every export using the helper; scans deleting and auditing infected files; every upload site queuing a scan.
- Updated: brokerage, verification, reports and demo-journey tests give their brokers two-step.
- CI: the Semgrep rules' examples.

### Journey screens
No screens change. The reset-link message on Forgot password (web) is new text in the existing screen.

## S23.19 Texas Sales Agent Exam Prep: curriculum v6 content and Nelle's branded videos

Nelle Tatum, course lead, approved curriculum v5 on 28 December 2026 (12 units as written, N1 and T2 with changes) and asked for a course of about 16–18 hours: one hour a night for two weeks. This change puts curriculum v6 into RealPod and makes her twin present it.

### As built
- **Curriculum v6 outline** (`database/data/tx_exam_prep/outline.json`): 14 units in the order of the Pearson VUE outlines, 42 short lessons (down from 71), and the 2-week plan: 14 nights of about an hour (3 lessons, a 10-minute math drill, mixed review; Texas every night) plus a full exam simulation on day 15, 17.5 hours in all. Math keeps six lessons and a drill every night, as Nelle asked.
- **Written units:** N8 Real Estate Math (6 lessons), T4 Agency and Brokerage in Texas (5) and T5 Texas Contracts and Forms (4), the areas candidates fail most. Each lesson has a script in English and Spanish (formal usted, glossary terms), a check-in, 6 questions with explanations and sources, and 6 flashcards: 90 questions and 90 cards. Sources: TRELA, TREC Rules, TREC's 2026 SB 1968 guidance, the TREC 20-19 resale contract, Property Code §5.008 and Business & Commerce Code §26.01. The generator scripts are in `database/data/tx_exam_prep/source`.
- **Corrections from Nelle's review:** trade fixtures are the tenant's and leave with the tenant (N1.1); CE is Legal Update I (4) + Legal Update II (4) + contracts (3) + electives (7), with the Broker Responsibility Course (6) for brokers and delegated supervisors, per TREC (her separate 1-hour legislative update is waiting on her source).
- **Installer:** `TexasExamPrep::install` (`php artisan reos:content:exam-prep --reviewer=…`) creates RealPod's own course, a module per unit and all 42 lessons; written lessons go through the AI lesson pipeline in review, the rest stay drafts. Exam success and the exam prep share `ScriptedLessons`.
- **Course lead presenter:** RealPod's own courses can be presented by the course lead's twin (`course_lead`), whose look ID is a new HeyGen (and Synthesia) field in Super admin › Integrations.
- **Branded videos:** HeyGen renders a studio video: RealPod's title card (3 s, with "Nelle Tatum · Course Lead"), the lesson, and a closing card, in English or Spanish. A twin keeps its own filmed background. If the workspace can't make studio videos, the plain lesson video is made instead.
- **Render cache:** a finished video is kept by vendor, presenter, language and script and reused when the same lesson is installed again, so the nightly reset never pays twice.
- **Keys survive resets:** `reos:preview:keep save|restore` around `migrate:fresh` in the nightly reset, the deploy's demo rebuild and `bin/reset.sh`.
- **Demo:** Nelle Tatum (`nelle.tatum@realpod.example`, demo password) is an instructor at Texas Realty School and the course's reviewer. The demo publishes the written lessons as she reviewed them, except T4.2 (written agreements, SB 1968), left in her review for the live demo. Her 1-on-1 sessions: $25 for 30 minutes, $45 for 60, weekday evenings (20 hours a week); she changes them under Sessions, within the school's limit.
- **Legal-line check:** "depósito de garantía" (earnest money, a glossary term) is no longer flagged as a guarantee.

### Explained
- **Why three units first:** contracts, agency and math are where Texas candidates score lowest; they carry the demo and get Nelle's review first. The other 11 units follow unit by unit through the same pipeline.
- **Cost of videos:** 15 lessons × 2 languages = 30 videos of 2–4 minutes, rendered once with Nelle's HeyGen credits.

### Tests
- `tests/Feature/Content/TexasExamPrepTest.php`: outline and plan (14 units, 42 lessons, every lesson planned, 16–18 hours); written units complete and clean of the legal-line checks; install once with 90 questions, 90 cards and 15 check-ins; course lead presenter; branded studio request; plain fallback; render cache reuse; keys kept through a reset.
- `DemoSeederTest`: 14 lessons published, T4.2 in review, 84 questions live; Nelle's session prices and 20 hours.
- Updated: Learn counts now include the exam prep.

### Journey screens
No new screens. The course appears in Learn (web and phone) and in Nelle's review queue (screen 44) as any course does.

## S23.20 Go Deeper library for the Texas exam prep

Srini asked for the longer material from curriculum v5 (about 60 hours), kept out of the 16–18 hour plan that Nelle approved, to show Nelle how a learner can use it.

### As built
- **The library course:** "Texas Exam Prep: Go Deeper Library" (`TexasExamPrep::installLibrary`, installed by the same `reos:content:exam-prep` command). It's RealPod's own course, with the same 14 units as the core course and one deep dive for each of the 42 core lessons. Its hours are the sum of its written lessons, so the number grows as units are written.
- **Written deep dives:**
  - The 15 deep dives for N8, T4 and T5 are written in English and Spanish (`database/data/tx_exam_prep/deep/*.json`; generator scripts in `source/deep_*.py`).
  - Each deep dive covers new ground: worked examples the core lesson doesn't have, the exam's usual traps, and Texas situations.
  - Each has 8 harder questions (120 in total) and 6 flashcards (90).
  - The other 27 install as drafts, like the core course.
  - Deep dives go through the same review and course-lead video pipeline as the core lessons.
- **Go deeper card:**
  - On the course player (web journey screen 5), a published core lesson links to its published deep dive ("Go deeper · Open the deep dive").
  - A deep dive links back to its core lesson ("Part of the Go Deeper library · Back to the lesson").
  - The card appears only when both lessons are published and the other course is live.
  - The lessons are matched by lesson number (`TexasExamPrep::companion`).
- **Placeholders:**
  - When a unit's script is written after a course was installed, the next install replaces that lesson's draft placeholder. This applies to both courses.
  - Before this change, a core placeholder would have kept a newly written script out.
- **Demo:** the demo installs the library beside the course, sets it to Live and publishes every written deep dive. Only the core course's T4.2 waits in Nelle's queue. A new demo candidate, Carlos Garcia (`carlos.garcia@realpod.example`, demo password), has test prep unlocked in Texas, so every published lesson of both courses opens for him. Sofia, the candidate persona, keeps her locked lessons for the purchase journey.

### Explained
- **Why a separate course and not longer lessons:** Nelle asked for one hour a night. The library keeps the core course at 17.5 hours, and a learner opens a deep dive only when a topic needs more time.
- **Length:** each deep dive's video is about the same length as its core lesson (about 2 minutes at 130 words a minute). The extra study time comes from its 8 questions and 6 flashcards. Scripts can be lengthened unit by unit as Nelle reviews them.
- **Cost of videos:** 15 deep dives × 2 languages = 30 more course-lead videos, rendered once and then cached.

### Tests
- `tests/Feature/Content/GoDeeperLibraryTest.php`:
  - deep dives match the written core lessons one for one, in both languages and clean of the legal-line checks, with 8 questions and 6 cards each;
  - the library installs once, with 14 units, 42 lessons and 120 questions;
  - a draft placeholder is replaced when its script is written;
  - the companion link works both ways, only when published and live;
  - the learner sees the card on the lesson page;
  - no card for other courses.
- `lesson.test.tsx`: the card's link to the deep dive and the link back.
- `DemoSeederTest`: the library is live with 15 deep dives and 120 questions published.
- Updated: Learn counts now include the library.

### Journey screens
- Web journey screen 5 (course player) gets the Go deeper card, below the player and above Ask the instructor. It follows the screen's existing section style (card, title, one purpose line, one action).
- No new screens. The library appears in Learn as a course.

## S23.21 Smoother sidebar scrolling, and HeyGen easy to find

Srini asked for two things: a smoother vertical scroll in the sidebar, and where to find HeyGen in the integrations catalogue.

### As built
- **Sidebar scrolling:**
  - The sidebar menu now scrolls inside itself, without pulling the page along with it.
  - The wide light browser scrollbar is replaced by a thin one in the sidebar's own colours, which gets stronger on hover or focus.
  - Scrolling is smooth unless the person has asked for reduced motion.
  - Space is kept for the scrollbar, so the menu doesn't shift when it appears.
  - The changes are in `resources/css/app.css`, on `[data-sidebar='content']`.
- **HeyGen keys form:** only the API key is required. The stock avatar, the two voice IDs, the engine and the course lead avatar ID are optional. Before this change, the form wouldn't save without the voice IDs, which are used only by the stock presenter; a twin speaks in its own voice. The same applies to Synthesia's avatars.
- **Integrations search:** searching on the All tab now also finds platform services (HeyGen, Synthesia, Claude on Bedrock and the others), not only the tools people connect. Without a search, All still lists the tools only, as before. Platform services keep their own tab.

### Tests
- `resources/js/pages/admin/integrations/index.test.tsx`: searching "heygen" on All finds HeyGen, and All without a search doesn't list it.
- `TexasExamPrepTest`: HeyGen requires only the API key, and Synthesia's avatars are optional.

### Journey screens
- Shell sidebar (every web screen): scrolling only, nothing new on screen.
- Web journey screen 64 (integrations catalogue): search behaviour only.

## S23.22 One keys form on each integration

Srini found two keys forms on HeyGen's page, Test and Live, confusing, because HeyGen issues a single key. He asked for one form with the mode switch.

### As built
- **One card:** "How it runs" (Off, Demo data, Test account, Live) and the keys are in one card on the Credentials tab (screen 65). Only one keys form shows: the one for the system the service runs on.
- **Choosing a mode that has no keys yet:** clicking Test account or Live before its keys are saved opens that form instead of a greyed-out tile.
  - The form says what happens next ("Add your live keys and save. RealPod then runs live.").
  - Its button says so too: "Save and go live" or "Save and use the test account".
  - Saving switches the mode. For Live, the new keys are tested first, as Live requires.
- **Off and Demo data:** the card says no keys are needed. Two buttons show whether test and live keys are saved, and open either one to edit without changing how it runs, with a Close button.
- **Plain wording:** "An automatic check comes with this connection's build (sprint 7)" now reads "Keys look complete. RealPod can't test this service automatically yet, so the first real use confirms them."
- Saved keys and modes are kept.
- **Sample lessons (HeyGen):** a new optional field, for example `N8.1, T4.1`, so a course lead sees a few real videos before paying for all.
  - With a list, only RealPod's own lessons whose numbers are on it get real renders. That includes a deep dive with the same number. Every other lesson uses the simulator and costs nothing.
  - Emptying the field and resetting makes the rest, and the sample videos come back from the render cache.
  - The field is stored with the keys, so it survives the nightly reset. School courses are never affected.

- **Question bank for the course lead:** an instructor's question bank now includes RealPod's own courses they review (the exam prep and its library). Nelle sees T4.2's 6 questions to review and the approved ones. Other instructors and school admins don't see them.

### Tests
- `TexasExamPrepTest`: Nelle's question bank lists the 90 exam prep questions to review, and another instructor's lists none.
- `TexasExamPrepTest`: with `N8.1, t4.1`, only those two lessons render for real (4 videos) and the other 26 are simulated. Lessons are matched by number and case doesn't matter; N8.10 doesn't match N8.1; an empty list means all.
- `resources/js/pages/admin/integrations/show.test.tsx`:
  - one form for the current system;
  - the Live tile opens the live keys with "Save and go live" and doesn't switch before saving;
  - Demo data shows the keys' status and opens them without switching;
  - a mode whose keys are saved switches at once.

### Journey screens
- Web journey screen 65 (integration detail), Credentials tab: the mode tiles and the keys are merged into one card. The page's title, purpose line and actions are unchanged.

## S23.23 Course studio and the learner's course

Srini asked for course management that HQ and Nelle find easy and visual, with the course in one place. Its tabs are Overview, Outcomes, Curriculum (chapters, lessons, a quiz and flashcards per topic, a recap after each unit) and Materials. Inside a lesson: remarks, a new AI draft, approve, and make the video. Videos are made from the studio, with the cost shown first, never by the nightly reset. The learner side had to match.

### As built
- **Course studio (screen 43):** the course builder page is now one workspace with tabs, and the address remembers the tab and the open lesson (`?tab=`, `?lesson=`).
  - **Overview:** a short summary of the course, with progress, lessons, videos and questions. "What needs you" cards (lines to review, videos to make, questions to approve). Progress by unit with each lesson's video thumbnail.
  - **Outcomes:** an editable list of what a learner will be able to do, saved and audited (`course.outcomes_saved`). It starts with the exam prep's outcomes. The exam blueprint shows beside it: questions per unit, national and state.
  - **Curriculum:** the outline on the left. It has search, filters (all, to review, needs video, published), a checkbox per unit and per lesson, drag-and-drop ordering within a unit, and a recap check after each unit. The open lesson is on the right, with four steps (script, video, quiz and cards, publish) and three tabs:
    - **Script:** lines in both languages. "Only lines to review", approve every clean line in one go, and edit. A remarks box sends the reviewer's notes with a new AI draft, and Claude follows them without adding facts.
    - **Video:** the next action comes first. A placeholder shows as a placeholder, not as the real video. Make or make again, then publish.
    - **Quiz and cards:** questions as learners see them, with approve, edit, reject and approve all. Check-ins and flashcards are reviewed here too.
  - **Materials:** the modules, source material, AI plan and lesson list from before.
  - **Settings:** builder settings, seat time and the video presenter.
  - The page refreshes every 10 seconds while videos are being made.
- **Videos from the studio, cost first:** tick lessons (or a whole unit), then Make videos.
  - A dialog shows how many videos, how long they run and the estimated cost, from the new **Price per minute** field on HeyGen and Synthesia. Only lessons that still need a video are counted.
  - "Make again" on one lesson makes only that lesson's video.
  - A published lesson keeps its current video until the new version is published, then the old video is removed.
  - Installing or resetting the exam prep no longer pays for renders. The render cache is reused, and anything else gets a free placeholder. The HeyGen "Sample lessons" field from S23.22 is gone.
  - RealPod's own courses (no school, no credits) can be drafted again and rendered again.
- **Learner lesson page (screen 5):** the course outline sits beside the player, showing done, current and locked lessons and overall progress. The lesson text folds under the video. The "Go deeper" card's button no longer wraps.
- **Learn page:** each course is a visual card with its cover, progress, a Continue or Start button to the next lesson, the first five lessons with "Show all", and a link to live classes.
- **Candidate sidebar:** the menu is in labelled sections: Study, Get help, You.

### Tests
- `CourseStudioTest` (10 tests):
  - outline and panel props; only the course's instructors;
  - making chosen lessons with the cost, and nothing to make;
  - a published lesson keeps its video until the new one is published;
  - making once, not twice;
  - approve all lines and all questions; drag to reorder;
  - outcomes saved, audited and validated;
  - remarks reach the new AI draft;
  - the learner's outline marks the current lesson.
- `TexasExamPrepTest`: installing pays for nothing (30 placeholder renders). The studio makes the branded videos, and a reinstall reuses the cache.
- `AdminActionsAuditedTest`: all six new studio routes write an audit row that names the person.
- `resources/js/components/course-studio/course-studio.test.tsx`:
  - outline filters and selecting a unit;
  - the cost dialog, and making only what needs a video;
  - approving every clean line, and remarks with a new draft;
  - the placeholder video names the presenter;
  - the quiz as learners see it; saving outcomes; the learner outline.
- Stories (`course-studio.stories.tsx`) for the outline, video states, the lesson tabs, the cost dialog, the selection bar, outcomes, the unit recap and the learner outline, each checked with axe.

### Journey screens
- Web journey screen 43 (course builder) becomes the course studio. It keeps the shell, title, purpose line and actions, with tabs under them.
- Web journey screen 5 (lesson player): outline aside, text under the video.
- Web journey screen 4 (Learn): course cards.
- Shell sidebar for candidates: labelled sections.

## S23.24 Global search, HQ in the course studio, and HeyGen's own words

Srini, signed in as HQ, couldn't find the course builder. It wasn't in HQ's menu, and HQ couldn't open it at all. The first real HeyGen videos from the studio failed with no reason shown, and a failed remake took a published lesson away from learners. HeyGen wasn't on the integrations list's All tab either.

### As built
- **Global search (top bar, Ctrl K / ⌘K):** every role except learners, who keep "Search your lessons". It searches:
  - pages from the person's own menu;
  - the courses and lessons they build, with a lesson opening straight into the studio's Curriculum tab;
  - for HQ, "Find people matching …" and "Find organizations matching …". These open the People and Tenants lists, which keep their identity check, so the search lists no personal details itself.
  - The server part is `GET /search?q=` (`GlobalSearch`, `GlobalSearchRequest`): two-step for admins, 60 a minute, and only courses and lessons the person may edit.
- **HQ in the course studio:** HQ (super admin) opens, reviews and makes videos for RealPod's own courses (no organization: the exam prep and its library).
  - Its menu has **Catalog › Courses**.
  - HQ can't start a course there (`can_create` false) or open a school's course. Schools' courses stay the school's, through support access.
  - `CourseBuilder::builds()` and `editable()` decide which courses; the studio and review controllers accept the super admin only through `canEdit`.
- **Make videos answers at once:** the vendor calls run in `StartLessonRenders` on the content queue.
- **What the vendor said:** a failed render keeps HeyGen's message in `lesson_renders.failure_detail`, either from the error answer or from the failure status. The lesson's Video tab shows "HeyGen said: “…”. Fix that in Integrations, then try again."
- **A failed remake keeps a published lesson published,** on its current video.
- **Course lead voice ID:** a new optional HeyGen field for Nelle's cloned voice, sent with her twin. A school instructor's twin still speaks in its own cloned voice, and stock voices stay on the stock presenter.
- **Integrations, All tab:** lists everything, platform services such as HeyGen included. A search lists names that match before purposes or categories ("gen" no longer shows "agent" tools first).
- **Curriculum:** "Select all N lessons shown" ticks every lesson the filter shows, for example all 15 under Needs video.
- The Redis dump file committed by mistake in S23.23 is removed and ignored.

### Tests
- `CourseStudioTest`:
  - HeyGen's error message is stored and shown, and the published lesson stays published;
  - the course lead's cloned voice is sent;
  - HQ opens RealPod's courses but not a school's, and can't create a course;
  - search finds courses and lessons for HQ and nothing for a candidate;
  - a one-letter search is refused.
- `AiLessonPipelineTest`: a school instructor's twin still gets no stock voice.
- `resources/js/components/global-search.test.tsx`: Ctrl K, HQ's Courses page, a lesson opening in the studio, and the people and organization actions.
- `resources/js/lib/navigation.test.ts`: HQ's menu has Courses.
- `resources/js/pages/admin/integrations/index.test.tsx`: All lists HeyGen, and a search finds it.
- The global search is bound to the page's shell (person, role, menu), like the lesson search, so it has tests rather than a story.

### Journey screens
- Shell top bar (every web screen): the search box in the top bar's search slot.
- HQ shell sidebar: Catalog › Courses.
- Web journey screen 43 (course studio): failure message, and "Select all shown" in the outline.
- Web journey screen 64 (integrations catalogue): All lists platform services.
- Web journey screen 65 (integration detail): the Course lead voice ID field.

## S23.25 "Making" while videos are sent, and the selection bar on phones

Srini tapped Make videos on his phone. For the minute before the background job reached HeyGen, the lesson read "No script yet". The bottom bar also squeezed "1 lesson selected" into one word per line.

### As built
- A version whose videos are still being sent (status rendering, no render rows yet) shows **Making**, not "No script yet".
- The selection bar's summary takes the whole first row on phones. Clear and Make videos go on the second row, with Make videos on the right.
- A vendor's long error message wraps inside its box on a phone instead of running off the screen.
- CI: the Platform tests job may run for 20 minutes instead of 12. On a busy runner, the full Pest suite now takes about 8 minutes before the stories run (see `docs/ci.md`).

### Tests
- `CourseStudioTest`: right after Make videos, with the job still queued, the lesson's video state is `making`.

### Journey screens
- Web journey screen 43 (course studio): the video state label and the floating selection bar. No new screens.
