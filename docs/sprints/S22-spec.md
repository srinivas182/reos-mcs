# Sprint 22 spec: The website and its builder

- **Dates:** built from 10 December 2026.
- **Phase:** 6, before go-live on realpod.app.
- **Source:** first look at the live preview on realpod.app. The owners said the site looked dated and boxed, with only one section per page, so people would take it for a student project. The browser tab also showed the Laravel icon.
- **Gate:** none. Each item is done when its done-when below passes in CI.

## 1. Dependencies

- Plans and pricing (B5.1, screen 67) for live prices.
- Notifications centre (A19.1) for contact requests.
- The super admin back office (screens 58–71) for the builder.

## 2. Market leaders: what they do, where they fall short, what we do

| Area | What leaders do | Where it falls short | RealPod |
| --- | --- | --- | --- |
| Marketing site | Real estate education brands (Colibri, Aceable, The CE Shop) use separate CMS sites (WordPress, Webflow) from the product | Prices and claims drift from the product; Spanish is partial or missing | **The site lives in the product:** prices come from Plans and pricing, and every word is in English and Spanish |
| Page builders | Free-form drag and drop, custom HTML blocks | Anyone with access can break accessibility, the brand or security | **Typed sections:** rearrange and rewrite freely, but layout, contrast and safety are fixed (ADR 0114) |
| Imagery | Stock photos of handshakes and houses | Generic, heavy, and not the product | **Pictures of RealPod itself,** drawn from the design tokens (a lesson, an ad passing its checks, the approvals queue) |

## 3. Sub-sprints

### A22.0 Favicon and top bar

- **Favicon:** the RealPod mark replaces Laravel's icon.
- **Top bar:** one Solutions menu replaces the six "For …" links, so the bar never wraps.
- **As built:** merged as #202.

### A22.1 New website built from sections

- **Pages:** home, the six audience pages, About, Pricing and Contact. Each is built from typed sections with English and Spanish words, and ships with professional default content.
- **Design:** a distinctive look in the design tokens.
- **Contact:** a contact and demo request form that reaches the super admins.
- **Done when:** every page renders from its defaults before anyone edits it; Pricing shows live prices; a contact request is saved and every super admin is told; nothing a section holds can run a script or point to a `javascript:` link.
- **As built, A22.1** (ADR 0114):
  - **Data:**
    - `site_pages` (slug, kind, title and description per language, `blocks`, `draft_blocks`, `published_at`).
    - `site_leads` (topic, name, email, phone, organization, audience, message, locale, status, note).
  - **Sections:** `App\Site\BlockType` has 11 types, and `SiteBlocks::clean` checks and tidies them.
  - **Defaults:**
    - `DefaultSite` holds the page structure, and the words are in `siteDefaults.*` (334 strings per language).
    - `reos:site:defaults` runs in `deploy.sh` and `DatabaseSeeder`.
    - A page never saved shows its default.
  - **Routes:** `/`, `/for/{audience}`, `/about`, `/pricing` and `/contact` render `site/page`. `POST /contact` is limited to 5 requests per 10 minutes and has a hidden trap field.
  - **Sitemap:** lists every website page.
  - **Pricing:** live packages and plans per buyer (candidate, agent, provider) from Plans and pricing. Sessions, courses and credit packs are left out, and the fullest plan is highlighted.
  - **Contact:** requests are saved as `site_leads`. Every super admin gets the new **Website requests** notification (`site_lead`, tools group, email and inbox).
  - **Look:** blueprint paper, plat-map lines, an ink band and a brass accent, with the Bricolage Grotesque display face.
    - New site tokens in all three themes, with contrast checks.
    - Ten product pictures drawn in code: plat, lesson, readiness, compliance, today, approvals, recruiting, classes, events and directory.
    - A sticky top bar with Solutions, Pricing and About.
    - An ink footer with every page and the language switch.
  - **Removed:** the old `welcome` and `public/audience` pages and the role picker. The career-path section replaces the role picker.
  - **Tests:**
    - `tests/Feature/Site/WebsiteTest.php`: pages, defaults in both languages, defaults never overwrite, live prices, sitemap, section rules (HTML, links, types, length) and the contact form (save, notify, trap, rate limit).
    - Storybook stories, each checked with axe, for the sections, product pictures, section bands and the contact form.

### A22.2 Website builder (super admin)

- `/admin/website` lists the pages. Editing a page lets the admin add, reorder, hide and remove sections (with undo).
- Words in EN and ES side by side, the settings per section, page title and search description, a preview of the draft, Publish, and "Reset to default".
- Changes are audited.
- A permission, `site.manage`, for super admins.
- **Done when:** a super admin rewrites the home headline in both languages, previews it, publishes it and sees it on `/`, and a visitor never sees the draft.
- **As built, A22.2:**
  - **Permission:** `site.manage`, held by super admins, with two-step required. **Website** sits in the super admin menu after Plans and pricing.
  - **Pages list:** `/admin/website` lists every page with its address, status (Published or Draft waiting), section count and last change. Pages new in a release are added when this list opens.
  - **Editor:** `/admin/website/pages/{id}`.
    - **Top:** the browser tab title and search description in EN and ES.
    - **Sections:** each opens to its words in EN and ES side by side (length-limited) and its settings (picture, background, picture side, plans for, button links with help, icons).
    - **Section and item controls:** move up and down, hide, and remove with Undo. Items have their own words, settings and order.
    - **Adding sections:** any of the 11 kinds, up to 30 sections.
    - **Errors:** shown on the field they belong to, for example `blocks.0.settings.primary_href`.
  - **Draft flow** (`App\Site\SiteEditor`):
    - **Save draft** stores `draft_blocks`.
    - **Publish** puts the draft live, saving first if needed.
    - **Discard draft** and **Reset to RealPod's default** both offer Undo, which saves back what was there.
    - **Preview draft** opens the page in the website layout with a preview banner.
    - Each action is audited: `site.draft_saved`, `site.page_published`, `site.draft_discarded`, `site.page_reset`.
  - **Tests:** `tests/Feature/Site/WebsiteBuilderTest.php` covers the list and editor, a draft hidden until it's published (the done-when), unsafe links refused on the field, discard and reset, and super admins only.

### A22.3 Requests inbox, media library and blog

- **Requests inbox:** status (new, replied, closed) and notes.
- **Media library:** uploaded images with alt text in EN and ES, checked and resized. Hero and showcase sections can show an uploaded photo instead of a product picture.
- **Blog:** posts with a cover, summary and body in both languages, drafts, and the publish date. `/blog` and `/blog/{slug}` are in the sitemap, and starter guides ship as drafts for review.
- **Done when:** a request moves from new to closed with a note; an uploaded photo with alt text shows in a hero; a published post appears on `/blog` and in the sitemap, and a draft doesn't.
- **As built, A22.3:**
  - **Admin tabs:** the website area has four tabs: Pages, Requests (with the number of new ones), Images and Blog.
  - **Requests** (`/admin/website/requests`):
    - Filter by New, Replied or Closed, with counts.
    - Each request shows its topic, name, organization, audience, language and message, plus a "Reply by email" button.
    - The admin sets the status and a note, and the handler is recorded (audited as `site.lead_updated`, before and after).
  - **Images** (`/admin/website/media`):
    - **Upload:** JPEG, PNG or WebP up to 8 MB, at least 600 px wide. Each image is decoded and re-drawn as WebP no wider than 2400 px, so no metadata or scripts survive. Alt text is required in English and optional in Spanish.
    - **Changing and removing:** alt text can be edited. An image in use (by a page, a draft or a post cover) can't be removed. Removing is a soft delete with Undo.
    - **Serving:** images are served from `/site/media/{id}` as `image/webp`, cached for a year.
  - **Photos in sections:** Opening and Showcase sections take an uploaded photo setting, which shows instead of the product picture with its alt text. The validator only accepts images that exist in the library.
  - **Blog:**
    - **Admin** (`/admin/website/posts`): a list with drafts first and Published or Scheduled status. The form has the web address, cover, status, publish date (a future date schedules the post), and title, summary and body in EN and ES side by side. Removing a post is a soft delete with Undo.
    - **Public:** `/blog` lists posts 12 per page with covers or a blueprint placeholder. `/blog/{slug}` shows the post with its summary, date, cover, body and a closing "Get started".
    - **Post body:** plain text, where a blank line starts a paragraph, `## ` starts a heading and `- ` starts a list item. Tags are stripped and no HTML is read.
    - **Sitemap:** includes `/blog` and every live post.
  - **Starter guides:** three, shipped as drafts and added once, not again after removal: getting a Texas sales agent license, what to track for Texas CE, and a fair-housing checklist for ads. Their facts were checked against TREC's pages on 10 December 2026, and each ends by pointing readers to TREC for the current rules.
  - **Public pages:** Blog is in the top bar and the footer.
  - **Audit:** uploads, alt text changes, removals and restores, post create, edit, publish, remove and restore, and request updates. Each is in the admin audit test.
  - **Tests:**
    - `tests/Feature/Site/WebsiteContentTest.php` covers each done-when, WebP re-drawing and serving, refused uploads, removal and restore, unknown photos refused, starters added once, scheduled and draft posts kept off, web address checks, and super admins only.
    - Storybook covers the admin tabs and the post body.

### A22.4 Preview fixes (as built, #206)

- **Draft banner:** the "Preview of your draft" banner showed on every page, because the draft-preview prop clashed with the preview server's shared `preview` prop. It's now `draftPreview`.
- **Favicon:** the links carry `?v=2`, so browsers drop the cached Laravel icon.
- **Demo password:** `reos:demo:password` sets a new password on every demo account without a wipe. It asks twice and keeps the password hidden; `--from-env` reads `REOS_DEMO_PASSWORD` instead.
- **Sign-in panel** (journey screen 2): it stays in view while the form scrolls, leads with the headline in the display face, and lists three things waiting in the account over plat-map lines.

### A22.5 Super admin menu and preview two-step (as built, #207)

- **Menu groups:** the super admin menu has four collapsible groups: Customers, Catalog and website, Platform, and Trust and safety. The group with the current page opens, and each group remembers being opened or closed.
- **Sidebar:** a thin themed scrollbar, and the width is 17.5rem.
- **Two-step on a preview server:** admin roles don't need two-step there. Production always requires it.

### A22.6 Search, link previews and answer engines (ADR 0115)

- **Done when:** a link to any website page shows its own title, description and image in WhatsApp; the HTML holds the page's words and its FAQ as JSON-LD without running JavaScript; `/llms.txt` lists the pages and guides.
- **As built:**
  - **Head:** the server writes the title, description, canonical address, robots rule, Open Graph and Twitter tags, and JSON-LD (Organization, WebSite, WebPage, BreadcrumbList, FAQPage, Blog and BlogPosting).
  - **Share images:** eleven designed 1200×630 images in `public/og/`. Posts use their cover.
  - **Words without JavaScript:** each page's words are written inside `<noscript>`.
  - **`/llms.txt`.**
  - **Tests:** `tests/Feature/Site/SeoTest.php`.
