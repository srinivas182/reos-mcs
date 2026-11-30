# Sprint 21 spec: The carried-forward backlog

- **Dates:** plan Sep 13 – Sep 24, 2027; built from 30 November 2026.
- **Phase:** 6, after the pilot launch.
- **Sources:** the items carried forward from Sprints 15 to 18 (each spec's wrap-up), which need no AWS, vendor or regulator.
- **Gate:** none. Each item is done when its done-when below passes in CI.

## 0. When this ships

Sprint 21 falls in the pilot's hypercare (Sep 14–27, `docs/operations/launch.md` §4), when only fixes reach production. Each item is built now and merged with "CI result" green, then released after hypercare ends, one at a time, with `reos:launch:check` after each.

Items that wait on someone outside REOS stay in the AWS phase or with their owner, not in this sprint:

| Item | Waiting on |
| --- | --- |
| Membership API drivers (RAMCO, Rapattoni, GrowthZone) | Partner sandboxes |
| TREC's live CE Posting | TREC granting access |
| Connector certification | Partner sandboxes and reviews |
| Intuit's production assessment | Intuit |
| `provider_network` by state | The RESPA counsel review |
| Sponsorship changes outside Texas | Those states' regulator files |

## 1. Dependencies

- None outside the repo.
- Coordinators (B17.1) and the approvals queue (A15.3) for A21.1–A21.2.
- The compliance engine (B12.1) for A21.3.
- The provider network (B15–B16) for B21.4.
- Rewards and communities (A17.1, B17.2) and billing (B18) for B21.5.
- Invites (A15.1, B17) for C21.6.
- Association events (A18.1) and payouts (A10) for C21.7.

## 2. Market leaders: what they do, where they fall short, what we do

| Area | What leaders do | Where it falls short | REOS |
| --- | --- | --- | --- |
| Coordinators | dotloop gives transaction coordinators their own login and an admin account to act on behalf of agents. A coordinator submits files to the brokerage for approval on Business+ plans | The coordinator needs an account, and once they're in, the brokerage doesn't decide which deal data a coordinator outside it may see | **The broker approves a share** with an outside coordinator in the one approvals queue, with what will be shared beside it. **Coordinators not on REOS** get an email link to that one file, only the parts the agent switched on, ending at closing. Agents share from the phone too |
| Advertising compliance | Fair-housing checkers (BrokerHalo, RealComply and MLS listing checkers) screen English listing text, often after it's live | Texas has many Spanish-speaking buyers and agents, but Spanish ads aren't checked | **Spanish posts are checked with the same Texas rules,** with Spanish phrase lists, before they're published, and agents get the fix in Spanish. Working hours follow each agent's time zone |
| Provider results | Lenders and trades get leads or clicks from portals, reported as spend | Providers can't see what their profile and responses actually bring them | **Results**: requests, response times, connections and agents over time, from REOS's own data, with no referral fees counted (RESPA) |
| Rewards | Brokerage-wide contests and leaderboards in CRMs | Teams can't run their own; mentors' redeemed points aren't billed to anyone | **Team bonus campaigns,** **redeemed points on the brokerage's invoice,** and **community points and leaderboards** |
| Invites | QR codes open a web page, and the person installs the app and starts again | The link is lost between the web and the app | **Universal links** (iOS) and App Links (Android) open an invite in the app when it's installed, and the web page when it isn't |
| Association events | Associations sell event tickets through Eventbrite, Square or Picatic, or their membership system's registration module, which AEs call hard to use. Data is typed back in by hand | Two systems, fees per ticket, and no CE credit or member price | **Paid events in REOS:** a member price and a public price, checkout through REOS billing, CE credit on attendance, and no re-typing |
| School payouts | Schools split revenue with instructors by spreadsheet | One split for every instructor | **A split per instructor,** shown on their earnings and used in payouts |

## 3. Sub-sprints

### A21.1 Coordinator requests in the approvals queue

- A brokerage chooses whether sharing a deal with a coordinator needs the broker's approval (off by default; designated broker only, audited).
- While on, a new share is a request in the one approvals queue (A15.3): who, which deal, and which parts. The broker approves it or sends it back with a note. The coordinator sees nothing until it's approved.
- **Done when:** with approval on, James's share of 1302 Live Oak St with Tina Brooks waits in Linda's queue, and Tina sees it only after Linda approves.
- **As built, A21.1** (ADR 0105):
  - **Setting:** **Coordinator shares** in Approvals' settings: "Ask before an agent shares a deal with a transaction coordinator". Off by default, designated broker only, audited.
  - **Flow:** while the setting is on, a new share is `pending`. Brokers with the new **Approve coordinator shares** duty are told. The agent sees **Waiting for your broker's approval**, and the coordinator sees nothing.
    - **Approving** makes it live and tells the coordinator.
    - **Sending back** needs a note, which the agent sees on the deal and in a notification.
    - **A deal that closes** ends a waiting share.
  - **Queue:** a fourth kind, `coordinator`, on the web and the broker's phone. It shows the agent, the coordinator and business, the deal, and the parts they would see. It has a filter and a count. Team leaders see only their team's requests, and overdue ones go to the office admins with the duty.
  - **API:**
    - `PUT /api/v1/organisation/approvals/settings` takes `coordinator_approval`;
    - `POST /api/v1/organisation/approvals/coordinator/{id}` approves or sends back;
    - the queue has `coordinator_approval`, `can.coordinators` and `counts.coordinators`;
    - a deal's coordinators have `approval` and each share's `note`;
    - sharing returns `status`.
  - **Data:** `deal_shares` gains `decided_by`, `decided_at` and `decision_note`, with statuses `pending` and `declined`. `approval_fallbacks.kind` is now 16 characters.
  - **Other changes:** the notification kinds "Post approvals" and "Your broker's decisions on posts" are renamed "Approvals" and "Your broker's decisions". The duties request now accepts all five duties (it capped them at four). The deals help article explains it in both languages.
  - **Tests:**
    - Pest: `Coordinators/CoordinatorApprovalTest` (6);
    - web: the approvals queue and the share panel, plus a story;
    - phone: `approvals.test.tsx`.

### A21.2 Coordinators outside REOS, and sharing from the phone

- An agent can share with a coordinator who isn't on REOS, by email. The coordinator gets a link to that one file, read-only, with only the parts that are switched on. Access ends at closing, as for coordinators on REOS. The link is a one-time sign-in that expires.
- Agents share, change and remove coordinators from the phone.
- **Done when:** a coordinator with only an email opens the file from their link, and loses it when the deal closes.
- **As built, A21.2** (ADR 0106):
  - **Share by email:** a "Not on REOS?" form on the deal (web and phone) takes the coordinator's name, email, the language of their email, and the parts (dates, documents, parties).
    - Messages stay off, since they need an account.
    - The brokerage's approval (A21.1) applies.
    - Someone already connected on REOS is refused, with a pointer to the list instead.
    - Review accounts are refused (`Sandbox::guard`).
  - **The link:** one-time, 48 random characters, kept only as a hash, unused for at most 14 days.
    - **Opening it** spends it, is audited, and starts a 12-hour session for that file only. The browser is then sent off the link.
    - **A spent or expired link** shows "Open your shared file" with "Send me a new link". The new link goes only to the address the agent gave, and the page says the same either way.
  - **The page** (`/shared-files/{id}`): read-only and server-rendered, like the client portal, in the coordinator's language. It shows the deal, its stage, the parts that are on, and the agent with an email button. Access ends at closing, cancellation or removal, and ending clears any unused link.
  - **The phone:** the agent's deal screen gains the Transaction coordinator section: who has access and what they see, the switches, removal, sharing with a connected coordinator (A21.1's approval included), and sharing by email.
  - **API:** `POST /api/v1/deals/{deal}/coordinators/email`. A deal's shares carry `guest` and `email`.
  - **Data:** `deal_shares.coordinator_id` becomes optional, and the table gains `guest_name`, `guest_email`, `guest_locale`, `guest_token_hash`, `guest_token_expires_at`, `guest_link_sent_at` and `guest_opened_at`.
  - **Tests:**
    - Pest: `Coordinators/GuestCoordinatorTest` (6);
    - web: the share panel, plus a `ByEmail` story;
    - phone: `coordinators.test.tsx` (4).

### A21.3 Spanish advertising compliance, and time zones beyond Texas

- The compliance engine detects Spanish posts and checks them against the Texas rules with Spanish phrase lists, with each fix in Spanish.
- Working hours, quiet hours and routing use each person's time zone, not Central for everyone.
- **Done when:** a Spanish post with a steering phrase is held with a Spanish fix, and an El Paso brokerage (Mountain time) counts its working hours and gets its morning brief on Mountain time, not Central.
- **As built, A21.3** (ADR 0107):
  - **Spanish advertising:** every phrase list has its Spanish entries (fair housing, claims, unclear wording, room and street names, team-name words, candidates' service wording), and every post is checked against both languages.
    - Fixes read naturally: "Casa perfecta para familias en un vecindario seguro" becomes "Casa con distribución amplia en un vecindario tranquilo".
    - Team names in Spanish order are found ("Grupo Inmobiliario Miller" is held; "Equipo Miller" with the broker's name is fine).
    - A sales agent writing "como su bróker" is held.
    - The AI second opinion answers in the sentence's language.
  - **Time zones:** each brokerage picks its zone from seven US zones in Approvals' settings (designated broker, audited). Empty means Central, and a team follows its brokerage. Working hours, the queue's waiting hours and fallback, lead routing's off hours, and the broker's 7:30 morning brief all use it. The brief's job now runs every five minutes and sends once per broker per local day.
  - **API:** `PUT /api/v1/organisation/approvals/settings` takes `timezone`, and the queue returns it.
  - **Data:** `organisations.timezone`.
  - **Tests:**
    - Pest: Spanish cases in `Compliance/ComplianceEngineTest` (3) and `Brokerage/TimezonesTest` (3);
    - web: the time-zone setting in the approvals queue.

### B21.4 Provider results

- Providers see results over time: requests received, response time, connections and the agents they work with. Referral fees are never counted (RESPA).
- **Done when:** a provider's results match their requests and connections.
- **As built, B21.4** (ADR 0108):
  - **Results** for the last six months:
    - requests the provider sent, and how agents answered (yes, no, no answer in 14 days, still waiting), with the yes rate of answered requests;
    - agents who connected first from the directory;
    - the agents they work with now;
    - their median reply time to an agent's first message (last 90 days);
    - files shared with them, and their rating;
    - month by month: sent, yes, and connected.

    The page says that referral payments aren't allowed (RESPA), so REOS never records them.
  - **Where:**
    - **Web:** the sidebar's **Results** now opens `/provider/results`, with their community's results below.
    - **Phone:** Me › Results.
    - **API:** `GET /api/v1/provider/results`. Someone without a provider profile gets a 404.
  - **Tests:**
    - Pest: `Providers/ProviderResultsTest` (3);
    - web: `results.test.tsx` (2), plus two stories;
    - phone: `providerResults.test.tsx` (2).

### B21.5 Rewards: team campaigns, billing redeemed points, community points

- Team leaders run bonus campaigns for their team.
- Points redeemed with mentors go on the brokerage's monthly invoice.
- Communities earn points and have leaderboards.
- **Done when:** a team campaign counts only its team, and a brokerage's invoice shows the points its agents redeemed.
- **As built, B21.5** (ADR 0109):
  - **Team campaigns:** a campaign can be for one team, and then counts only that team's agents. Brokers choose **Who it's for** (everyone, or one of the brokerage's teams). Team leaders run campaigns for their own team once the designated broker gives them the new **Run bonus campaigns** duty. Without it they see their team's campaigns read-only. The brokerage funds them all.
  - **The points statement:** brokers see it on Goals and rewards.
    - **What it shows:** this month so far, what's due, and closed months. There's one line per campaign (with its team) and one per mentor for agents' sessions, less refunds, at 1,000 points = $10.
    - **Closing:** on the 1st, `reos:points:statements` closes last month once for each brokerage with something on it.
    - **Paying:** REOS marks a statement paid on the tenant's Plan tab with a note. This brings the brokerage's points account back up, it's audited, and a statement can't be paid twice.
  - **Community points:** 2 for a post that passes the check (three a day) and 10 for coming to a session. A post taken down or attendance unmarked takes them back.
    - **The leaderboard:** this month and all time, the top 10, and the member's own place, on the web and the phone. The owner doesn't earn, and a member can leave the board and still earn.
    - **Never money:** the points are a score only. They can't be redeemed or paid out, and they're separate from REOS points (RESPA).
  - **API:**
    - `GET /api/v1/organisation/rewards`, `POST …/rewards/campaigns` (with `team`) and `POST …/rewards/campaigns/{campaign}/end`;
    - `PUT /api/v1/communities/{community}/leaderboard`;
    - a community's view returns `leaderboard`.
  - **Data (expand only):**
    - `points_campaigns.team_id`;
    - the `points_statements` and `community_points` tables;
    - `community_members.on_leaderboard`.
  - **Also fixed:** the "Campaign created" message showed its key instead of the text.
  - **Tests:**
    - Pest: `Rewards/TeamCampaignsAndStatementsTest` (4), community points in `Communities/CommunitiesTest`, and the admin audit case;
    - web: rewards page and community tests, plus five stories;
    - phone: `communityLeaderboard.test.tsx` (2).

### C21.6 Universal links for invite QR codes

- Invite links and QR codes open the phone app when it's installed (iOS universal links, Android App Links), and the web page when it isn't.
- **Done when:** the association files are served and checked, and the app routes an invite link to the invite screen.
- **As built, C21.6** (ADR 0110):
  - **The files:**
    - **Served:** `/.well-known/apple-app-site-association` (and the root copy Apple tries) and `/.well-known/assetlinks.json`, on reos.com and every `<slug>.reos.com`. Both are JSON with no redirect, cached for an hour.
    - **What they claim:** only `/invite/*`, `/join/community/*` and `/join/*`.
    - **Where the values come from:** `REOS_APPLE_TEAM_ID` and `REOS_ANDROID_SHA256`, public values from the store accounts. Until they're set the files answer 404 and invite links open on the web.
  - **Checked:** `reos:mobile:app-links` fetches both files on reos.com and a tenant address and checks the status, type and contents. The launch check's **App links** line warns until the values are set and fails if a file is wrong.
  - **The app:**
    - **Declared:** `applinks:reos.com` and `applinks:*.reos.com`, plus verified Android intent filters for `/invite/` and `/join/`.
    - **Routing:** `+native-intent` routes a link to its screen and ignores other hosts.
    - **Signed out:** an invite opened while signed out waits through sign-in and the setup, then opens.
  - **The screens:**
    - `/invite/{token}` opens the join screen, checked at once with no code to type. `POST /api/v1/me/moves(/preview)` takes `token` beside `code`.
    - `/join/community/{code}` opens the community invite and keeps `via=qr`.
    - `/join/{code}` opens Referrals with the code filled in.
  - **Not covered:** a tenant's own domain isn't in the app's build, so its links stay on the web.
  - **Tests:**
    - Pest: `Mobile/AppLinksTest` (3), the token case in `Agents/BrokerageMoveTest`, and the launch check;
    - phone: `appLinks.test.ts` (3) and `inviteLink.test.tsx` (2).

### C21.7 Paid association events, and a split per instructor

- Associations sell events with a member price and a public price, through REOS billing. CE credit comes on attendance, as for free events.
- Schools set a split per instructor, which their earnings and payouts use.
- **Done when:** a non-member pays the public price and a member the member price, and an instructor's payout uses their own split.
- **As built, C21.7** (ADR 0111):
  - **Prices:** an association event can have a member price (empty: free for members) and a public price (empty: members only). A member price above the public price is refused.
  - **Payment:** through REOS billing, with one product per price, sold by the association. Its payouts get each sale less REOS's fee.
    - **Members only at the member price:** that price is refused at checkout for anyone who isn't an active member.
    - **Held seats:** a seat is held while the person pays, counts against capacity, and is theirs once paid.
    - **Refunds:** cancelling more than 24 hours before refunds in full. The association cancelling refunds everyone.
    - **CE:** comes on attendance, as before.
  - **Anyone can register** for an event with a public price, from its page `/association-events/{event}`. The association copies the link from its events list.
    - Signed out, the page shows the prices and **Sign in to register**.
    - Signed in, it shows the person's price and **Register**.
  - **Phone:** My association shows the prices, and a paid seat opens checkout in the browser.
  - **Fixed:** checkout refused any session without a booking, so a community's paid expert session couldn't be bought. Event seats (`Product::isEventSeat()`) now check out.
  - **A share per instructor:** on Settings, the school agrees a share from 50% to 100% with one instructor, or puts them back on the default.
    - It's audited with before and after.
    - Their session products pay it from the next sale.
    - Their earnings (web and phone) say their share at each school.
  - **API:**
    - `GET /api/v1/school/instructors` and `PUT /api/v1/school/instructors/{instructor}/share`;
    - registering returns `status` and `checkout_url`;
    - events carry `price`, `my_price`, `checkout_url` and `share_url`;
    - earnings carry `shares`.
  - **Data (expand only):**
    - `association_events.member_price_cents`, `public_price_cents`, `product_id` and `member_product_id`;
    - `association_event_registrations.price` and `order_id`.
  - **Tests:**
    - Pest: `Associations/PaidEventsTest` (3) and `Schools/InstructorSharesTest` (2), plus the audit case;
    - web: association and school tests, plus four stories;
    - phone: `association.test.ts` and `earnings.test.tsx`.

## 4. Definition of done (whole sprint)

- Every endpoint is in `/api/v1` with Pest feature tests, and the api-client is regenerated.
- Every string is in English and Spanish, and passes the wording check.
- Every new shared component has a story passing axe, and every new page passes the page sweep.
- ADRs and the "As built" sections are written.

## 5. Risks

| Risk | Mitigation |
| --- | --- |
| A link for a coordinator outside REOS is forwarded | One-time, expiring sign-in to one file; read-only; ends at closing; every open audited |
| Spanish phrase lists miss regional wording | Lists are data, reviewed like the English ones, and the AI second opinion still runs |
| Time-zone changes move people's reminders | Each person's time zone is set from their state and shown in Settings; Texas stays Central |
| Points billing surprises a brokerage | The statement lists each campaign and each mentor's sessions, and brokers see the month so far on Goals and rewards before it closes |

## 6. Decisions (recommended)

1. **Coordinator approval** is a brokerage setting, off by default, so nothing changes for brokerages that don't want it.
2. **Coordinators outside REOS** get a link to one file, not an account; a coordinator who needs more joins as a provider.
3. **Releases after hypercare,** one item at a time.

## 7. Sprint 21 wrap-up

- **Built:**
  - coordinator shares in the approvals queue (A21.1, #191);
  - coordinators outside REOS by email, and sharing from the phone (A21.2, #192);
  - Spanish advertising checks and brokerage time zones (A21.3, #193);
  - provider results (B21.4, #194);
  - team campaigns, the points statement and community points (B21.5, #195);
  - invite links that open the app (C21.6, #196);
  - paid association events and a share per instructor (C21.7).
- **Done-whens:**
  - **21.1:** with approval on, a share waits in the broker's queue, and the coordinator sees it only once it's approved.
  - **21.2:** a coordinator outside REOS opens one file from an emailed link, only the parts the agent switched on, until closing.
  - **21.3:** a Spanish post with fair-housing wording is held, with the fix in Spanish. Working hours and the brief follow the brokerage's zone.
  - **21.4:** a provider's results match their requests and connections.
  - **21.5:** a team campaign counts only its team, and the brokerage's statement shows the points its agents redeemed.
  - **21.6:** the association files are served and checked, and the app routes an invite link to its screen. Opening one on a real phone needs the store accounts (§0).
  - **21.7:** a non-member pays the public price and a member the member price, and an instructor's payout uses their own share.
- **Definition of done:**
  - every new endpoint is in `/api/v1` with Pest feature tests, and the api-client is regenerated;
  - English and Spanish are complete and pass the wording check;
  - every new shared component has stories with axe;
  - ADRs 0105–0111 and each As built are written.
- **Security tests:**
  - a guest coordinator's link works once, for one file, and ends at closing;
  - review accounts can't share by email (`Sandbox::guard`);
  - campaign rows stay in the brokerage's tenant (row-level security), and team leaders reach only their team's campaigns, with the duty;
  - only REOS marks a statement paid, once;
  - the member price is refused at checkout for anyone who isn't a member;
  - members-only events stay hidden;
  - app links ignore other hosts, and claim only invite paths;
  - every new admin action is audited, with before and after where a value changes.
- **Screen-by-screen coverage check:**

  | Journey screen | Surface | Where | Test |
  | --- | --- | --- | --- |
  | Broker web screen 41, the approvals queue (coordinator requests, time zone) | Web | `/organisation/approvals` | `CoordinatorApprovalTest`, `TimezonesTest` |
  | Agent web screen 14, deal panel › Transaction coordinator (email form) | Web | `/deals/{deal}` | `GuestCoordinatorTest`, share panel tests |
  | Agent phone screen 10, the deal › Transaction coordinator | Phone | `deals/[id]` | `coordinators.test.tsx` |
  | Provider web screen 18, Results | Web | `/provider/results` | `ProviderResultsTest`, `results.test.tsx` |
  | Provider phone, Me › Results | Phone | `provider/results` | `providerResults.test.tsx` |
  | Broker web, Goals and rewards (team campaigns, points statement) | Web | `/organisation/rewards` | `TeamCampaignsAndStatementsTest`, `rewards.test.tsx` |
  | Back office web screen 60, tenant › Plan (points statements) | Web | `/admin/tenants/{id}/plan` | `TeamCampaignsAndStatementsTest` |
  | Web screen 17, community (leaderboard) | Web | `/communities/{id}` | `CommunitiesTest`, `communities.test.tsx` |
  | Phone, community (leaderboard) | Phone | `communities/[uuid]` | `communityLeaderboard.test.tsx` |
  | Phone, Me › Join another brokerage (from an invite link) | Phone | `invite/[token]` | `inviteLink.test.tsx`, `appLinks.test.ts` |
  | Association web: Events (prices, share link) and My association | Web | `/association/events`, `/my-association` | `PaidEventsTest`, `activities.test.tsx` |
  | An association event's page | Web | `/association-events/{event}` | `PaidEventsTest` |
  | Phone, My association (prices, checkout) | Phone | `association` | `association.test.ts` |
  | School admin web: Settings (each instructor's share) | Web | `/school/settings` | `InstructorSharesTest`, `school.test.tsx` |
  | Instructor earnings (web screen 20, phone) | Both | `/earnings`, `earnings` | `InstructorSharesTest`, `earnings.test.tsx` |

  The coordinator's shared file and the association event's public page have no journey page. They follow the client portal's and the public pages' patterns, and are noted for the next journey review.
- **Carried forward:**
  - **AWS and store phase:**
    - setting `REOS_APPLE_TEAM_ID` and `REOS_ANDROID_SHA256` and passing `reos:mobile:app-links`;
    - testing invite links on real phones.
  - **Production billing:**
    - charging points statements by card at the gateway (they're marked paid by hand for now);
    - emailing the monthly statement.
  - **Later:**
    - associations' own refund policies for paid events (one 24-hour rule for now);
    - app links on tenants' own domains (each needs an app release).

## Sources

- [dotloop: empower transaction coordinators](https://www.dotloop.com/blog/2021/05/empower-transaction-coordinators/)
- [Lone Wolf: BrokerHalo fair housing compliance](https://lwolf.com/resources/aaron-kardell-brokerhalo-fair-housing-compliance)
- [NAR REALTOR® AE: class and event registration software](https://www.nar.realtor/realtor-ae-magazine/class-event-registration-software)
