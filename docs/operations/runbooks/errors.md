# Runbook: error rate

**Alert:** `errors` (over 5% of at least 100 requests failed in 15 minutes), or the load balancer's 5xx alarm. **Severity:** SEV1.

## Check

1. **Did something just change?**
   - A deploy in the last hour: go to [deploy-rollback](deploy-rollback.md).
   - A feature flag turned on: `reos:flags:watch` rolls back flags that keep failing by itself. Check Admin › Features for one rolled back, or turn the suspect off.
2. **Sentry:** the top new issue since the rise, and which route and tenant it's on.
3. **Is it one tool?** Errors from one integration's calls: pause it (Admin › Integrations › Pause), which stops its syncs and writes at once.
4. **Is it the database?** Timeouts and connection errors point to [service](service.md).

## Fix

The fastest thing that stops the errors: roll back, turn the flag off, or pause the tool. Then fix it properly in a normal PR.

## Check it worked

The error rate on Platform health falls under 5%, and the alert closes after the next 15-minute window.
