# ADR 0094: Platform health, paused tools reaching the apps, and alerts

- Status: Accepted (B18.2)
- Date: 2026-11-29 (Sprint 18; spec in docs/sprints/S18-spec.md, decision 4)

## Context

Several health signals already existed:

- the health check every minute (database, cache, queue, storage) and request metrics (A6.1);
- the platform overview (B6);
- integration checks per environment (B3), with an automatic pause after repeated failures;
- the super admin's kill switch on each tool (B3.2);
- notify-me demand (B3).

They were spread across screens, and nothing warned the team unless an integration paused itself. A kill switch also took effect only when an app next loaded the catalogue. The Sprint 18 done-when is that a pause shows in the app in under a minute.

## Decision

1. **One Platform health page** (`App\Monitoring\PlatformHealth`, back office, `can:integrations.manage`). It shows:
   - open alerts first, then the last 24 hours of alerts;
   - services, with the latest check and uptime over 24 hours and 30 days;
   - queues, with jobs waiting per queue and failed jobs;
   - errors over 24 hours;
   - what the apps see right now;
   - every integration: mode, paused (kill switch or health), last check, failures in a row, connections and demand. Paused tools come first, then failing ones.

   The page reloads its data every 30 seconds.
2. **Live paused list** (`App\Monitoring\LiveIntegrationStatus`):
   - a tool is paused when its catalogue status is Paused (kill switch) or health checks paused it;
   - apps read `GET /api/v1/integrations/live`, cached for 30 seconds;
   - every `IntegrationSettingsChanged` drops the cache, and the catalogue now fires that event when a status changes;
   - when the list changes, `BroadcastIntegrationStatus` sends a **silent push** (`_contentAvailable`, no title or sound) to every registered phone: `{kind: 'integrations', paused: [...]}`.
3. **Phone:**
   - `useLivePaused` polls every 30 seconds while the app is in the foreground, and takes silent pushes at once;
   - the catalogue shows a tool paused as soon as the list says so;
   - silent updates never show as a banner.

   So a pause reaches an open app in seconds (push) and at most 30 seconds (poll).
4. **Alerts** (`App\Monitoring\PlatformAlerts`, run after each minute's health check), each opened once and notifying super admins (`PlatformAlertRaised`, collapsed per subject):
   - a service failing two checks in a row;
   - more than 500 jobs waiting on a queue;
   - over 5% errors across at least 100 requests in 15 minutes;
   - a paused tool.

   An alert closes itself when the problem clears. Alerts are kept in `platform_alerts`, platform data with no tenant.

## Alternatives considered

- **WebSockets (Reverb) to every client.** That's another always-on service for a signal that changes rarely. A 30-second poll plus a silent push meets the minute, and works when the app is in the background.
- **A third-party status tool** (Statuspage, Better Stack). Those don't know REOS's integrations, checks or demand, which is the point of joining them.

## Consequences

- iOS may delay or drop silent pushes when the phone is in low-power mode. The 30-second poll covers an open app either way.
- Gateway pauses (payments) already show on Payment gateways and in the overview. They aren't part of the tool list.
