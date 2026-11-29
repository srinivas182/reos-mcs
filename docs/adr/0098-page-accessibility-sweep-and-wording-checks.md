# ADR 0098: Page accessibility sweep and wording checks

- Status: Accepted (A19.2b)
- Date: 2026-11-29 (Sprint 19; spec in docs/sprints/S19-spec.md)

## Context

Sprint 19.2 asks for a WCAG 2.2 AA audit and a Spanish review. It is done when no high or critical finding is open.

- **Pages had no automated check.** Storybook runs axe on every component story (CLAUDE.md: "stories are tests"). Stories show components alone, with sample data. Pages put them in the shell, next to each other, with real data, in two languages and three text sizes. Problems at that level were caught by nothing.
- **Language rules had no automated check.**
  - CLAUDE.md says on-screen English is US English. GLOSSARY.md sets the Spanish words and the formal *usted*.
  - The i18n check only compared keys and placeholders.
  - A survey found 60+ British spellings on screen ("licence", "cancelled", "colour", "catalogue", "centre", "practise").
  - It found "número móvil" where the glossary says "número de celular", "prospecto" where it says "cliente potencial", and "pendiente" used as a noun for a to-do.

## Decision

1. **`apps/platform/scripts/a11y-sweep.ts` sweeps pages with axe-core and Playwright, as a visitor and as each of the nine demo personas:**
   - **Pages:**
     - every GET route without parameters, from `route:list`, minus files, callbacks, exports and test identity providers;
     - plus the first linked page of each route with parameters (a deal, a course, a lesson review).
   - **A plain request is made first.** Routes for other roles answer 403 or a redirect without rendering, which keeps the sweep to about 6 minutes for 445 pages.
   - **Rules:**
     - axe with the `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa` and `wcag22aa` tags;
     - a reflow check: nothing scrolls sideways at 320 CSS pixels (WCAG 1.4.10), except tables, code and marked scroll regions.
   - **Two passes:**
     - English at standard text size;
     - Spanish at the largest text size, set through the person's own Settings › Appearance. Longer words at bigger sizes are where layouts break.
   - **It fails on any violation, whatever its impact.** WCAG AA has no "minor".
2. **A CI job, "Page accessibility",** runs both passes on the seeded demo data, in parallel with Platform tests. It keeps the JSON reports when it fails. "CI result" needs it.
3. **Wording rules in the i18n check (`packages/i18n/scripts/lib.ts`, `WORDING`):**
   - **English:**
     - US spellings: license, color, center, catalog, canceled, labeled, practice (verb);
     - the -ize forms;
     - the -or forms.
   - **Spanish:**
     - no informal *tú* or *vosotros*;
     - "celular", not "móvil" (except "aplicación móvil" and "datos móviles");
     - no Spain-only words (ordenador, añadir, coger);
     - the glossary's own "not" terms: inquilino, exhibición, asiento for a seat, lead or prospecto, pendiente as a noun, and 2FA.
   - **Exceptions are by key,** such as accounting's "asientos contables" (journal entries) and vendor menu names in key hints.
   - **`check.ts` fails CI on any match,** like a missing translation.
   - **Code names keep their spelling** (`licence.*` keys, `Organisation`). Only what people read changes.

## Fixed in this change

- **Account menu (every signed-in page).** The `aria-label` "Account menu for {name}" didn't start with the visible name and organisation (WCAG 2.5.3, label in name). The button is now named by its own text, which is screen-reader-only below `lg`, plus a hidden "Account menu".
- **Public header.** It scrolled sideways at 320 px. Its gaps are now smaller on phones, and the product name is screen-reader-only below 360 px.
- **Demo sign-in.** Persona buttons kept the button's `whitespace-nowrap` and pushed the page wide; they now wrap.
- **Lesson review.** Line cards sat straight inside an `<ol>`; each is now in an `<li>`.
- **Offers switch.** A new licence journey sent `opted_in: null`, so the switch had no `aria-checked`. The server now sends a boolean, and `Switch` always states on or off.
- **Buttons (Spanish, largest text).**
  - The shared `Button` was a fixed height with `whitespace-nowrap`, so a long label at the largest text pushed sign-in, checkout and headers wider than a 320 px screen.
  - Buttons now have a minimum height (48 px by default, so touch targets are unchanged) and let the label wrap. Nothing changes when a label fits.
- **Labels that hid their visible text** (WCAG 2.5.3) in both languages: "Mark as read: {title}", "See who's read it: {title}", "Create post for {address}".
- **Wording:** 62 English strings moved to US spelling, and 31 Spanish strings moved to the glossary's terms.

The sweep went from 407 violations (English) and 426 (Spanish at the largest text) to none.

**Also fixed (found while running the suite under load):** booking readiness picked "the last two simulations" by time alone. Two submitted in the same second came back in any order. They're now ordered by id as well (`Readiness::booking`).

## Consequences

- A page that breaks WCAG 2.2 AA in either language, or at the largest text, now fails CI. So does a string with British spelling or a banned Spanish word.
- New routes are swept automatically. A route that isn't a page (a file, a callback) belongs in `SKIP`.
- **axe can't judge everything.** Meaningful order, focus order in sheets, captions and plain language still need a person. The beta (B19.4) and the external audit cover those, and their findings go in `docs/usability/`.

## Alternatives considered

- **Lighthouse CI.** It covers fewer axe rules, needs a URL list kept by hand, and is slower per page.
- **Pa11y.** It uses axe too, but adds its own runner and config; Playwright is already in CI for stories.
- **Only checking serious and critical findings.** WCAG AA is pass or fail. Starting from zero is cheapest now, before the pilot.
