# Launch and hypercare (C20.3)

The Texas pilot launches on **Tuesday, September 14, 2027**. Two weeks of hypercare follow, ending on Monday, September 27. This runbook covers the run-up, the go or no-go meeting, launch day, hypercare and the first feedback round. ADR 0104 explains the launch check.

Times are US Central.

## 1. The run-up

| When | What | Who |
| --- | --- | --- |
| From T−14 days | Run `php artisan reos:launch:check` on production each morning, and fix anything marked ✘ | Engineering lead |
| T−14 to T−7 | Provision each pilot tenant with `reos:tenants:provision`: preview, then run (`docs/pilot/README.md`) | Customer success |
| T−14 to T−3 | Train each tenant's admins (`docs/pilot/admin-training.md`) | Customer success |
| T−7 | The region failover drill, recorded with its RTO and RPO (`docs/operations/dr-plan.md` §5) | On-call and engineering lead |
| Fri Sep 10, 14:00 | Go or no-go meeting (§2) | Everyone below |
| From the GO | Deploy freeze: only fixes for launch-check failures, each with "CI result" green | Engineering lead |

## 2. Go or no-go

**Who:** the engineering lead, product and customer success decide together (S20 spec, decision 3). The on-call primary and secondary for launch week and the client's representative attend.

1. **Run the check** on production at the start of the meeting, and save its output in the launch log (§6):

   ```sh
   php artisan reos:launch:check --json > launch-check-2027-09-10.json
   php artisan reos:launch:check
   ```

2. **Read it together, area by area.** It reads production's own state and changes nothing:
   - configuration;
   - platform: migrations, tenant isolation, indexes, scheduler, services and open alerts;
   - backups and both drills;
   - people: on-call super admins with two-step, and the store review accounts;
   - the closed beta's done-when;
   - integrations the register enables at launch;
   - each pilot tenant: provisioned, an admin who has accepted, and its own domain live.
3. **The rules:**
   - **Any ✘ is a no-go.** Each failed check names its runbook. Fix it and run the check again; the meeting doesn't vote a ✘ away.
   - **Each warning (!) is accepted by name or fixed.** For example, "a beta integration stays on its simulator for the first week". Write each one down in the launch log, with who accepted it.
   - **The stores:** App Store approval and the Google Play rollout status are outside the check. Read them from App Store Connect and the Play Console.
4. **Decide:**
   - **GO:** all three say so, and the time goes in the launch log. The check runs again on launch morning (§3).
   - **NO-GO:** the meeting sets the next check, on Monday, September 13 at the latest. If that is also a no-go, the client is told the launch moves.

## 3. Launch day

| Time | What | Who |
| --- | --- | --- |
| 07:00 | `reos:launch:check` once more. Anything ✘ stops the launch until it's fixed | On-call primary |
| 07:15 | Search engines: with `APP_ENV=production` and the preview off, the launch check shows **Search engines ✔**. `https://realpod.app/robots.txt` says `Disallow:` (empty), and pages no longer send `X-Robots-Tag: noindex`. Then submit the sitemap in Google Search Console (ADR 0113) | Engineering lead |
| 07:30 | Open `#launch-2027-09-14` and pin this runbook. Platform health (`/admin/health`) on a screen | Engineering lead |
| 08:00 | The phone apps go live: release the approved App Store build, and set the Play rollout to the agreed percentage | Engineering lead |
| 08:30 | Each tenant's admin posts the welcome announcement to their people (prepared in training) | Customer success, with each admin |
| 09:00 – 18:00 | Watch: open alerts, the error rate, the queue, sign-ins and new reports on the beta fix list (`/admin/beta`) | On-call primary and secondary |
| 12:00 and 17:00 | Triage every new report. Blockers are fixed or have a workaround that day | Engineering lead |
| 18:00 | Day summary in the launch log: sign-ins per tenant, reports by kind, incidents | Engineering lead |

**If launch goes wrong:** follow the runbook for the alert (`docs/operations/alerts.md`). A SEV1 follows `on-call.md`. Rolling back a deploy follows `runbooks/deploy-rollback.md`. For a phone app problem, stop the Play rollout, and if the App Store version is the cause, ask Apple to remove it from sale.

## 4. Hypercare (September 14–27)

- **Daily stand-up at 09:30:**
  - open reports (worst first);
  - incidents;
  - each tenant's sign-ins against the day before;
  - anything a tenant's admin raised.
- **Triage** at 12:00 and 17:00 on the beta fix list, with its three severities. A blocker means someone can't finish a job REOS is for (`docs/usability/closed-beta.md`).

  | Severity | Fixed or worked around within |
  | --- | --- |
  | Blocker | The same day |
  | Major | 2 working days |
  | Minor | The next planned release |
- **On-call is doubled:** the primary and the secondary are both engineers who built REOS, and both are reachable during working hours as well as out of hours.
- **Deploys:** fixes only, one at a time, each with "CI result" green. Run `reos:launch:check` after each one. No feature work ships in hypercare.
- **Tenant admins** get a short email each evening in the first week: what was fixed, and what is known and being worked on. In the second week it's weekly.
- **Exit:** hypercare ends on September 27 when:
  - there has been no SEV1 in the last 7 days;
  - no blocker is open;
  - `reos:launch:check` is still GO;
  - the first feedback round is done (§5).

  If any isn't met, hypercare runs another week.

## 5. The first feedback round (week 2)

1. **Ask everyone:**
   - On Monday of week 2, each tenant's admin posts an announcement asking their people to send one thing that's hard, broken or missing with **Report a problem**. Ideas are welcome.
   - Reports arrive with the screen, role and language, so nothing else is needed.
2. **Talk to people:** a 30-minute call with each tenant's admins, and with five people per role. The roles are agents, brokers, mentors, candidates, instructors and association admins. Use the session format and the tasks by role in `docs/usability/check-1.md` (§4 and §5), in the person's language.
3. **Triage it with everything else.** Each finding becomes a report on the beta fix list, marked ease of use where it is, so the most-hit issues rise to the top.
4. **Write it up** by Friday of week 2, in the launch log:
   - the top 10 issues;
   - what is fixed;
   - what goes into the next sprint;
   - what was out of scope.

   Send each tenant's admin their part.

## 6. The launch log

Keep one log, in the launch channel's pinned document, with:

- each launch check's output (the JSON file) and every warning accepted, with who accepted it;
- the go or no-go decision and its time;
- each admin training session: the date, who attended, and anything they couldn't finish (`docs/pilot/admin-training.md`);
- each day's summary, and each incident with its postmortem link;
- the feedback round's write-up;
- the hypercare exit, and who agreed it.
