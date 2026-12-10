# ADR 0115: The server writes the website's meta tags, structured data and words; there is no server rendering of the app

- Status: Accepted
- Date: 2026-12-10

## Context

realpod.app is an Inertia app. A page's `<title>` and `<meta>` tags were set by React after the page loaded, and the HTML body was an empty `<div id="app">`. Crawlers that don't run JavaScript therefore saw only "RealPod" and no description, image or words. That includes WhatsApp, LinkedIn and Slack link previews, and most AI answer engines (GPTBot, ClaudeBot, PerplexityBot). A link shared on WhatsApp showed exactly that.

The full fix would be Inertia server-side rendering, which needs a Node process running beside PHP in every deployment, plus code changes to make every page safe to render on the server. That's a lot of machinery for a handful of public pages.

## Decision

1. **The server writes the head for public website pages** (`App\Site\SiteMeta`, `resources/views/partials/site-meta.blade.php`):
   - the title (`<title inertia>`, so Inertia takes it over after load) and the description;
   - the canonical address and the robots rule (`noindex` everywhere except the live site, ADR 0113);
   - Open Graph and Twitter card tags with a 1200×630 share image: one drawn for each page in `public/og/`, or the cover for a blog post;
   - JSON-LD: Organization, WebSite, WebPage, BreadcrumbList, FAQPage (from the page's Questions sections) and, for posts, Blog or BlogPosting.

   Every other page gets RealPod's description and share image.
2. **The page's own words are written as plain HTML inside `<noscript>`.** That means headings, lines, plan prices and links, built from the same sections the page shows, so it isn't extra text that only crawlers see. People with JavaScript never see it.
3. **`/llms.txt`** lists the pages and published guides for AI assistants.
4. **React no longer writes its own description or Open Graph tags,** so there are no duplicates. It still sets the title while people move between pages.

## Consequences

- **Link previews and search work today,** without a Node process.
- **The share image belongs to the page,** not to what's written on it. When the builder changes a page's headline, its share image keeps the original headline. Photo share images per page can come later from the media library.
- **Spanish has no separate addresses yet.** The server writes the visitor's language; there's no `hreflang`.
- **SSR stays an option.** If other public pages need it later, Inertia SSR can be added without changing this.
