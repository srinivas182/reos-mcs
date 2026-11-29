# Store release (A20.1, ADR 0101)

Everything the App Store and Google Play need from the repository. `pnpm store:check` (in CI) validates it.

| File | What it is | Where it goes |
| --- | --- | --- |
| `listing/en.json`, `listing/es.json` | Name, subtitle, keywords, descriptions and what's new, in English (en-US) and Spanish (App Store es-MX, Play es-US) | App Store Connect › App Information and version; Play Console › Main store listing |
| `permissions/en.json`, `permissions/es.json` | The permission texts iOS shows, in both languages (wired through `locales` in `app.json`) | Built into the app |
| `privacy.json` | What the app collects, linked to whom and why, with its source in the code | App Store Connect › App Privacy; Play Console › Data safety |
| `review-notes.md` | Review accounts and what to look at | App Review Information; Play › App access |

**When you change the app,** update these in the same PR:
- **a new permission:** both `permissions` files, and `app.json`'s plugin text;
- **new data collected:** `privacy.json`;
- **a new headline feature:** the listings.

**Screenshots** are taken from the review accounts on a development build (6.9" and 6.5" iPhone, and a Pixel), in both languages. Guideline 2.3.3 says they must show the app in use, not the sign-in screen.
