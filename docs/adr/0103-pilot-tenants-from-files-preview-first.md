# ADR 0103: Pilot tenants from files, previewed first

- Status: Accepted (B20.2b)
- Date: 2026-11-30 (Sprint 20; spec in docs/sprints/S20-spec.md)

## Context

Sprint 20.2 sets up the Texas pilot: Texas REALTORS®, Texas Realty School and the pilot brokerages. Each needs its tenant, plan, seats, brand, own domain, first admins and, for the association, its members. The done-when in the repo is that a tenant is provisioned from its file in one command, and that its imports are previewed first.

Three risks shaped the design:

- **Hand setup drifts.** Clicking through the back office for each tenant is slow, unreviewed and hard to repeat if something goes wrong.
- **A member export is a full list.** The association import (A18.1a) drops everyone missing from the file. A partial export would drop thousands of members, and the admin would only find out afterwards.
- **A dry run can still reach people.** Invitations go out by email and, for phone numbers, straight through the text provider, and adding a domain calls the domain provider. Rolling back a real run would undo the database but not the messages or the provider call.

## Decision

1. **One JSON file per tenant** (`docs/pilot/tenants`).
   - It sets the tenant, its settings, brand and domain, the people to invite and, for associations, the members' export.
   - The file holds no personal data. People and member CSVs sit next to it on the operator's machine, and a `.gitignore` keeps them out of git.
   - It's JSON because the platform's YAML parser is a development dependency only.
2. **`reos:tenants:provision {file} --as=<super admin> [--dry-run]`** is a thin command over `TenantProvisioning`.
   - It composes the back office's own services (`Tenants`, `Brands`, `TenantDomains`, `Invitations`, `AssociationMembers`), so every check, seat limit, sandbox rule and audit entry applies as it does on screen, recorded against the named super admin.
   - The file is checked with the back office's own request rules (`StoreTenantRequest`, `UpdateTenantRequest`, `UpdateBrandRequest`), plus rules for invites and members. Unknown settings and missing CSVs are refused, all at once.
   - Running it again changes only what differs. The tenant is matched by name and type, and people already invited are skipped.
3. **Previews never act.** A dry run runs every step inside a transaction that is always rolled back, and asks each service only for its preview:
   - `Invitations::preview` runs the same checks as `invite` (role, team, duplicates, members, pending invitations, seats), and sends and saves nothing;
   - `AssociationMembers::preview` runs the real import inside a rolled-back transaction, so its counts are exactly what the import would do;
   - `TenantDomains::problem` makes `add`'s checks without calling the provider.

   Notifications and the queue are also faked during a dry run, as a second safeguard.
4. **A real run previews first.** It stops before changing anything if any step would fail. Steps run in order: tenant, settings, brand, domain, members, invitations. Invitations go last, so nobody is invited to a tenant that didn't finish.
5. **Tenant admins get the same preview.** The association's own **Import a CSV** shows what the file would add, update, drop and link. Nothing changes until **Import this file**, and a warning names the drops. The preview is also an API endpoint (`POST /api/v1/association/members/import/preview`). The brokerage roster (A15.1) and contact imports (B8) already preview before they act.

## Consequences

- **Provisioning is repeatable and reviewable:** the file is the record of what a tenant should be.
- **A failed step after the preview** (a provider outage, say) leaves the earlier steps done. Fixing the cause and running the file again finishes the job, because runs are idempotent.
- **Real pilot brokerages are added by copying `brokerage.template.json`.** Their domains go in the files once each tenant agrees them.
- **No new vendor, data store or register entry.**

## Alternatives considered

- **A seeder per tenant.** Rejected: seeders bypass the services' checks and audit, and aren't meant for production data.
- **Rolling back a real run as the dry run.** Rejected: it can't take back an email, a text or a domain created at the provider.
- **Provisioning from the back office alone.** Kept for one-off changes, but a pilot of several tenants needs a reviewed, repeatable record.
