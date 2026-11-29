# Runbook: an integration is paused

**Alert:** `integration` (a tool is paused by the kill switch or by its health checks). **Severity:** SEV3; SEV2 for DocuSign, Stripe or an MLS feed.

People see the tool as paused in the web and phone apps within a minute (ADR 0094). REOS keeps their work and catches up when it's back.

## Check

1. **Admin › Integrations › the tool:** who paused it (the kill switch, or health checks after repeated failures) and the last failed check's error.
2. **The vendor's status page** (link in `docs/integrations/register.yaml`).
3. **Our side:** an expired key (the check says 401) or a changed webhook secret.

## Fix

- **Vendor outage:** leave it paused. Post on the status page if it's a SEV2 tool. Health checks run every 15 minutes, and you resume it when they pass.
- **Expired or rotated key:** paste the new key in Admin › Integrations, press **Test**, then resume. See [secrets rotation](../../security/secrets-rotation.md#4-vendor-keys).
- **Our bug:** keep it paused, and fix it in a PR.

## Check it worked

After resuming, the paused list clears (`GET /api/v1/integrations/live`), and `reos:connections:sync` catches up within 15 minutes. The alert closes itself.
