# ADR 0112: The product is RealPod, at realpod.app; the code keeps the REOS name

- Status: Accepted
- Date: 2026-12-02

## Context

The platform was built as REOS, with reos.com as the reference domain. The client now owns **realpod.app** and the product's name is **RealPod**. Nothing is in production yet, and neither the store accounts nor the app's bundle id exist, so this is the cheapest moment to change the name.

## Decision

1. **Everything people see says RealPod:**
   - every string in English and Spanish;
   - the web shell's name and its "RP" mark (the phone's too);
   - emails and texts (`APP_NAME`);
   - the terms and privacy notice;
   - the store listings, permission texts and privacy answers;
   - payment pages (Authorize.Net, PayPal);
   - what RealPod writes into other tools: CRM notes, calendar events, Dotloop's signed folder and the systems' names it sends.
2. **The domain is realpod.app:**
   - tenants at `<slug>.realpod.app` (`REOS_TENANT_BASE_DOMAIN`, default `realpod.app`), and review accounts' addresses;
   - the app links' files and the app's linked domains, `applinks:realpod.app` and `applinks:*.realpod.app` (ADR 0110);
   - the app's API addresses in `eas.json`;
   - every example and test.

   `.app` domains are HTTPS-only (HSTS preloaded), which RealPod already requires.
3. **The phone app:**
   - name RealPod;
   - slug and scheme `realpod` (`realpod://auth`, `realpod://connections` and the shortcuts);
   - bundle id and Android package `app.realpod`.

   The app isn't in the stores yet, so nobody has to update.
4. **The code keeps REOS as its working name:**
   - class names, the `reos:` commands, the `@reos/` packages, `config/reos.php` and the `REOS_` settings;
   - comments and design records;
   - data values such as `source = 'reos'`.

   Renaming these would touch every file, the database and the history, for nothing people see.
5. **Data:** the platform's own organisation, made as "REOS platform", is renamed by a migration, so existing databases match.
6. **The record stays as it was:** ADRs and sprint specs up to 0111 and Sprint 21 keep the REOS name and reos.com.

## Consequences

- **The app needs its new bundle id** when the Apple Developer and Google Play accounts are set up: register `app.realpod`. Check that "RealPod" is free as an App Store name.
- **Dev data:** demo sign-ins stay on `@reos.test`, which is a local test domain and never sends mail.
- **The journey pages** still show REOS and "RE". They're compared for layout, not for the name.
