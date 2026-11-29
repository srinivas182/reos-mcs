# Pilot tenants (B20.2b)

The Texas pilot starts with three kinds of tenant: Texas REALTORS®, Texas Realty School and the pilot brokerages. Each is provisioned from one file in `tenants/`, with the same services as the back office, and every change is audited as the super admin who ran it. ADR 0103 explains the design.

| File | Tenant | What it sets up |
| --- | --- | --- |
| `tenants/texas-realtors.json` | Texas REALTORS® (association) | Brand, the member export, the association admins |
| `tenants/texas-realty-school.json` | Texas Realty School (school) | Brand, the school admins and instructors |
| `tenants/brokerage.template.json` | One pilot brokerage | Copy it once per brokerage: its seats, a 30-day trial, brand, brokers and mentors |

## What a tenant file holds

| Setting | Required | What it is |
| --- | --- | --- |
| `name`, `type`, `plan`, `states` | Yes | As on the back office's New tenant screen. The type can be `association`, `brokerage`, `school` or `provider_business`. |
| `seats`, `trial_days` | No | The seat limit, and a trial of up to 90 days. |
| `features`, `limits` | No | The same switches and limits as the tenant's page in the back office. |
| `brand` | No | `primary` (a color white text can be read on), `app_label`, `email_from_name`, `reply_to`. |
| `domain` | No | The tenant's own domain, for example `learn.texasrealtors.com`. Add it once the tenant has agreed it. |
| `locale` | No | `en` or `es`: the language of the invitations (default `en`). |
| `invite` | No | Groups of people to invite, each with a `role` and either a `file` (a CSV next to the tenant file: name, email or phone) or `people` (lines such as `"Karen Wells, karen@texasrealtors.com"`). |
| `members` | Associations only | The full export from the membership system (`nrds_id`, `first_name`, `last_name`, then `email`, `member_type`, `status` and the rest when present). |

Any other setting is refused, so a typo can't be silently ignored.

**People files are personal data.** The CSVs stay on the operator's machine next to the tenant file, and `tenants/.gitignore` keeps them out of git. Collect them from each tenant over the shared drive the agreement names, never by email.

## Provisioning a tenant

1. **Put the CSVs next to the tenant file:** the file names in `invite` and `members`.
2. **Preview it.** This shows each step and keeps nothing: no tenant, no invitations, no members, and no request to the domain provider.

   ```sh
   php artisan reos:tenants:provision docs/pilot/tenants/texas-realtors.json --as=<your super admin email> --dry-run
   ```

   | Mark | Means |
   | --- | --- |
   | `+` | Will change |
   | `·` | Already as the file says |
   | `!` | Check it (members would be dropped, or a different domain is already set) |
   | `✘` | Can't be done; nothing will run until it's fixed |

3. **Read the member step closely.** A member export is a full list, so anyone missing from it is dropped. If the drop count isn't what the association expects, ask for the full export before going on.
4. **Run it.** Leave out `--dry-run`. The preview runs again first, and the tenant is provisioned only if every step can be done.
5. **DNS records.** If the file has a domain, the command prints its status, and the tenant's admin sees the two DNS records on **Branding and domain** once they sign in. Their IT contact adds them. REOS checks DNS every 10 minutes and switches the domain on when it's verified; the tenant's page in the back office shows its status.
6. **Running the file again is safe.** It changes only what differs: new people get invitations, and people already invited are skipped.

## After provisioning

- **Invitations:** the admins have 14 days to accept, with a reminder after 7. Once one accepts, the tenant's page in the back office shows them as its owner, with its member count.
- **Training:** `admin-training.md` is the agenda for each admin's first session.
- **Sign-in:** pilot users sign in at `<slug>.reos.com` (shown in the preview), or at the tenant's own domain once it's verified. Admin roles need two-step sign-in, and REOS asks for it on first sign-in.
