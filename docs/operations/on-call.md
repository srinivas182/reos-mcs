# On-call

How REOS is looked after out of hours (B19.3, ADR 0099). It starts with the pilot (Sprint 20).

## The rotation

- **One week each,** Monday 09:00 Central to Monday 09:00 Central. There's a primary and a secondary; the secondary is the next week's primary.
- **The primary** answers pages, works the runbooks and opens incidents.
- **The secondary** is paged if the primary hasn't acknowledged within 15 minutes, and helps with a SEV1.
- **The incident lead** for any SEV1 is the engineering lead, or the CTO if the lead is on call. The lead makes the calls, such as failing over or telling customers, so on-call can fix things.
- **Swaps:** arrange them yourselves and update the schedule. The person in the schedule is on call.

## What you need

- **A laptop with:** the repository, AWS access through SSO with the on-call role, the paging app on your phone, and the REOS super admin account with two-step sign-in.
- **Bookmarks:** Platform health (`/admin/health`), the outside status page, the AWS consoles for us-east-1 and us-west-2, and the runbooks (`docs/operations/runbooks/`).
- **Read before your first week:** the [DR plan](dr-plan.md), [alerts](alerts.md) and every runbook.

## When you're paged

1. **Acknowledge** in the paging app, so the secondary isn't paged.
2. **Open the runbook** named in the alert ([alerts](alerts.md) lists them). Follow it; don't improvise unless it doesn't fit.
3. **For SEV1:**
   - open an incident channel (`#inc-YYYYMMDD-short-name`) and page the incident lead;
   - post on the status page within 15 minutes: what's affected, and when the next update comes;
   - update it at least every 30 minutes.
4. **Write as you go** in the incident channel: what you saw, what you did, at what time. It becomes the postmortem's timeline.
5. **When it's fixed,** check that the alert closed itself, post "resolved", and hand over anything unfinished.

## Who to tell

| Who | When | How |
| --- | --- | --- |
| Everyone using REOS | SEV1, or SEV2 lasting over an hour | The outside status page; an announcement in REOS once it's back |
| Pilot tenants' admins | Any SEV1, or anything that lost their data | Email from the incident lead, the same day |
| A vendor | Their tool is the cause | Their support channel (contacts in `docs/integrations/register.yaml`) |

Never send customer data, secrets or screenshots containing them to a vendor or a chat outside REOS.

## After an incident

**A postmortem for every SEV1, and for any SEV2 that lost data,** within five working days. It's blameless: it's about how the system let it happen, not who.

```markdown
# Postmortem: <title> (<date>)

- Severity, duration, who was affected
- Timeline (UTC), from the incident channel
- What happened, and why (the causes, not just the trigger)
- What went well; what made it worse or slower
- Actions, each with an owner and a date (bugs go in the sprint; runbook fixes go in this folder)
```

Store it in `docs/operations/postmortems/`, and review it at the next sprint review.

## Handover (Monday 09:00)

- **Open alerts and incidents,** and what's been tried.
- **Anything noisy this week** that should be tuned (a threshold, a flapping check). File it.
- **The last restore drill** (`backup_runs`): did it pass, and how long did it take?
