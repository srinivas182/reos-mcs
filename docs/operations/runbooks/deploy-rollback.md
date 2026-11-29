# Runbook: roll back a deploy

**When:** errors or a broken journey right after a deploy. **Severity:** as the symptoms are.

## Steps

1. **Roll back the services** (web, workers, scheduler) to the previous image tag (AWS phase: the deploy workflow's "Roll back" action redeploys the last good task definitions).
2. **Migrations:**
   - Migrations add before they remove (expand, then contract in a later release; ADR 0099), so the previous release works with the new schema. Leave the schema as it is.
   - Run a migration's `down()` only when its release notes say it's needed and safe. Never when it drops a column or table that has data.
3. `php artisan queue:restart`, so workers drop the new code.
4. **Check:** the error rate falls, and the journey that broke works.

## Then

- Revert the PR on main (never rewrite main). Fix it in a new PR.
- If data was changed by the bad release, see [restore](restore.md).
