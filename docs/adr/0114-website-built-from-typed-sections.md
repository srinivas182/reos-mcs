# ADR 0114: The website is built from typed sections with English and Spanish words, not free HTML

- Status: Accepted
- Date: 2026-12-10

## Context

realpod.app launched with a one-screen home page and six short audience pages, all written in code. People who saw it thought it looked like a student project. The owners want:

- a professional website with ready-made content;
- the ability to change it themselves, without a developer.

Two common approaches each have a cost:

- **A page builder with free HTML or drag-and-drop layout (WordPress-style).** Anyone with access can break the design standard (16pt text, 48pt targets, contrast) and accessibility. They can also paste in scripts, which is an XSS risk on the domain that holds sign-in. And the English and Spanish versions drift apart.
- **Everything in code.** Every wording change needs a release.

## Decision

1. **A page is a list of sections.** Each section has a type: hero, path, features, showcase, stats, packages, FAQ, CTA, app, text or contact.
   - Each type declares its words, with a length limit per field, and its settings: links, icons, product pictures, the buyer for packages, the background tone and which side the picture is on (`App\Site\BlockType`).
   - `App\Site\SiteBlocks::clean` keeps only what the type declares.
   - Words are plain text with tags stripped.
   - Links are site paths or `https://` addresses only.
   - There is no free HTML, CSS or script anywhere.
2. **Every word is stored in English and Spanish.** The page shows the visitor's language and falls back to English for a field left empty. `{state}` becomes the live state ("Texas", or "Texas and Florida" once several states are live).
3. **The defaults are translations.** The page structure lives in `App\Site\DefaultSite`. The words live in `siteDefaults.*` in `packages/i18n`, so the Spanish check covers them like every other screen.
   - `reos:site:defaults` runs on every deploy. It adds missing pages and never overwrites an edited page.
   - Until a page is saved, visitors see its default. Reading a page never writes to the database.
4. **Pictures of the product are drawn in code from the design tokens** (`ProductVisual`), so they follow the theme and contrast mode. There is no stock photography. Uploaded photos arrive with the media library (A22.3).
5. **Prices are never typed into the website.** Packages sections show live prices from Plans and pricing (screen 67).
6. **A published version and a draft.** Visitors see `blocks`; the builder (A22.2) edits `draft_blocks` until the page is published.
7. **The look:** blueprint paper with a faint grid, plat-map lines, an ink band, a brass accent and a display typeface (Bricolage Grotesque) for website headings only.
   - New semantic tokens (`site-paper`, `site-line`, `site-ink`, `on-site-ink`, `site-ink-muted`, `site-brass`, `site-brass-on-ink`) are defined in all three themes, with contrast checks.
   - The signed-in app is unchanged.

## Consequences

- The super admin can rewrite, reorder and hide everything without a release, and can't break accessibility or the layout.
- **Adding a section type is a code change.** That's deliberate: a new type needs a design, both languages and an accessibility check.
- **The website is web journey screen 1 and the pages around it.** The phone app keeps its own journeys.
