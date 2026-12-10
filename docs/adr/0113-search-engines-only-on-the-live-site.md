# ADR 0113: Search engines index only the live site, decided by the environment, not an admin switch

- Status: Accepted
- Date: 2026-12-10

## Context

The first RealPod deployment runs the preview kit (demo data, simulators and the preview banner) on the real domain, realpod.app, open to everyone. Until now robots.txt allowed everything. Search engines would index a demo with test data under the product's own name before launch, and those pages linger in search after launch.

## Decision

1. **Only the live site is indexed.** The live site is `APP_ENV=production` with the preview off (`App\Support\SearchIndexing`).
2. **Everything else is told not to index:**
   - robots.txt answers `Disallow: /`;
   - every response, web and API, carries `X-Robots-Tag: noindex, nofollow`.

   The header matters more: it also removes pages already indexed, and search engines that ignore robots.txt still honour it.
3. **Going live needs no extra step.** Switching the server to production with the preview off opens it to search engines. The launch check shows **Search engines** ✔ or a warning.
4. **The one override only switches indexing off:** `REOS_SEARCH_INDEXING=false`, for a private production copy. A preview or staging copy can't be switched on.
5. **No admin switch.** One mistaken click in the back office could remove the live site from Google, and getting it back takes weeks. Who can be indexed follows from what the server is, and changing that is a deploy, with review.

## Consequences

- **The preview on realpod.app** can be open to everyone without appearing in search.
- **On launch day,** after the switch to production, we check robots.txt and submit the sitemap in Google Search Console (`docs/operations/launch.md`).
- **Pages that are always private** (client portals, shared files) keep their own `noindex`, whatever this says.
