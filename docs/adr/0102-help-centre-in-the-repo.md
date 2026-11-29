# ADR 0102: The help centre lives in the repo, as blocks

- Status: Accepted (B20.2a)
- Date: 2026-11-30 (Sprint 20; spec in docs/sprints/S20-spec.md)

## Context

Sprint 20.2 sets up the pilot tenants. Its done-when asks for a help centre that covers every role in English and Spanish. Pilot users will ask "how do I…" on the web and on the phone, and the closed beta (ADR 0100) showed most reports are "hard to use", not bugs.

Help has four requirements:

- **It must match the screens.** Hosted help desks drift because writers edit them away from the code.
- **It must be in both languages, with the same wording rules as the app** (US English; the Spanish glossary).
- **It must show on the phone without a web view,** at the person's text size.
- **It must lead somewhere when it doesn't answer.** That's Report a problem.

## Decision

1. **Articles are Markdown files in `apps/platform/resources/help/{en,es}`.**
   - Each file has a `#` title, a one-paragraph summary, then `##` headings, paragraphs and lists, with **bold** for screen and button names.
   - `index.json` lists each slug and the roles it's for (`all` for everyone).
   - A change to a screen and a change to its article go in the same PR.
2. **`App\Help\HelpCentre` turns each article into blocks, never HTML.** A block is a heading, a paragraph of runs, or a list of runs. A run is text, which may be bold.
   - The web draws blocks with its own components, and the phone draws them with `Text`. Neither renders HTML, so there is nothing to escape or sanitise, and text size and dark mode just work.
3. **Search is in-process.** It is accent- and case-insensitive, and every word must match. Title hits score 3, summary hits 2 and body hits 1. With 17 articles this takes microseconds, so Meilisearch isn't needed.
4. **The help list puts the role in use first.** Articles for that role come first, then those for everyone, then the rest.
5. **The same content goes everywhere.** The web uses `/help` (Inertia), linked from the person menu. The phone uses `GET /api/v1/help?q=` and `GET /api/v1/help/{slug}`, linked from Me › Help. Both offer **Report a problem** when the article doesn't help. On the phone, the shared `useProblemReporter` hook opens that sheet in place.
6. **CI checks the articles.**
   - The i18n check fails if an article exists in one language only.
   - The i18n check applies the wording rules to every article.
   - A Pest test checks that every role people sign in as has articles of its own.

## Consequences

- **Help is versioned and reviewed like code,** and it ships with the release that changes the screen.
- **A customer can't edit help without a release.** Pilot tenants share one help centre; if a tenant needs its own pages, a tenant-level overlay directory can come later without changing the block format.
- **No search analytics yet.** Unanswered searches show up as problem reports instead.
- **Super admins have no articles.** They are the REOS team, and `docs/operations` is theirs.

## Alternatives considered

- **A hosted help desk (Zendesk Guide, Intercom Articles).** Rejected: a new vendor and register entry, help that drifts from the screens, a web view on the phone, and Spanish kept separately.
- **Rendering Markdown to HTML.** Rejected: the phone would need a web view or an HTML renderer, and the web would need sanitising.
- **Articles in the database, edited in the back office.** Deferred: the pilot's help is written by the team that builds the screens, and files keep it in step with them.
