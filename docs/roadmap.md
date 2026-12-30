# Roadmap

Last updated: 2026-12-30

> **Status Snapshot (`2026-12-30` — Standalone Handoff `realistic-asia-wp`):**
> - **Completed:** Design System v1.0 locked (`DESIGN.md` + `docs/design-guideline.html`); WordPress theme foundation (`theme/realistic-asia/`, 60 files, 48 PHP files linted OK); 17 root templates including dedicated `single-ra_city.php`, `single-ra_destination.php`, `single-ra_experience.php`, `single-ra_project.php`, `single-ra_job.php`, `single-ra_tour.php`; custom meta boxes & reusable repeatable-group editor (`inc/fields.php`); native enquiry form with honeypot + IP rate-limit spam protection (`inc/enquiry.php`); compiled theme i18n (`languages/en_US.po/.mo`); SCSS/JS/token build pipeline (`npm run build`); SEO/JSON-LD (`inc/seo.php`); legacy redirect layer (`781/803` URLs resolved in `inc/redirects.php`); legacy mirror text + batch-1 Vietnamese translations (`migration/`).
> - **Next Up (Phase 2 Execution):** Live visual parity audit against `realisticasia.com`, responsive/diacritic/a11y QA (Track H), MySQL staging rehearsal of `scripts/import-content.php`, remaining Vietnamese translation batches (Track G6), and resolving the 22 open URLs in `migration/URL-DECISIONS.md` + Track B GSC/GA4 evidence before production cutover.

This roadmap replaces the original linear seven-phase plan. Three changes drove the revision:

1. The language URL decision is a P0 blocker that affects Phase 1 and Phase 3, so it moved to the front.
2. `docs/site-inventory/implementation-scope.md` requires 16 template families, not the 11 previously listed. City detail (175 URLs) was missing entirely.
3. Content migration is a technical workstream with its own risk profile, not a single roadmap bullet.

## Confirmed Direction

| Decision | Choice | Recorded |
|---|---|---|
| Language URL architecture | Vietnamese at root, English moves to `/en/` | 2026-09-02 |
| Content migration method | Scripted full import via the public content API, verified 2026-09-02 | 2026-09-02 |
| Legacy URL handling | Batched cutover, not a single switch | 2026-09-02 |
| Field layer | Custom meta boxes, no ACF Pro | 2026-09-02 |
| Multilingual | Polylang free, no WPML | 2026-09-02 |
| Online booking | v2.0, deposit-to-reserve model, separate from this build | 2026-09-02 |
| Design approval | Required before template work begins | 2026-09-02 |

### Version Scope

This roadmap covers **v1.0 only**. Booking is v2.0 and has its own plan.

| Version | Contents | Depends on |
|---|---|---|
| v1.0 | Theme, 16 template families, 617 imported records, redirects, SEO | This roadmap |
| v1.5 | Commercial groundwork: deposit policy, refund policy, payment gateway, quote workflow | Business decisions; runs parallel to v1.0 |
| v2.0 | Deposit-to-reserve booking, accounts, order management | v1.5 settled, v1.0 shipped |

v1.5 is deliberately separated because it is mostly business decision-making, not engineering. It is the real blocker for v2.0, and it can be worked on while v1.0 is being built.

### Booking Preparation Inside v1.0

Four cheap-now, expensive-later items. This is the full extent of commercial preparation in this build.

- [ ] Register `price`, `sale_price`, `currency`, `price_type`, `deposit_amount` on the Tour CPT. No UI, no output. Adding meta later to 234 populated records is a data migration.
- [ ] Keep Tour as editorial content. Do not model it as a commerce product and do not build templates that assume it will become one. v2.0 creates a separate purchasable record referencing the Tour.
- [ ] Build the CTA region as a parameterised component. v1.0 passes an enquiry action; v2.0 can pass a reserve action without editing every template.
- [ ] Keep `/book-now/*`, `/account/*`, `/checkout` noindex rather than 410, so v2.0 can reuse them.

Explicitly out of scope for v1.0: WooCommerce is not installed, no product structure is scaffolded, no commerce plugin is added. Extra weight now works against the Core Web Vitals targets in Track H.

### Migration Risk Note

Vietnamese-at-root moves every one of the 803 existing English URLs. The mitigating factor is that a **complete** content import is available, so every legacy URL can be given a real destination page rather than a thin or missing one.

The agreed mitigation is a **batched cutover**:

- A legacy English URL is redirected only after its replacement page exists with real, equivalent content.
- Until then the legacy URL stays live and unredirected.
- No legacy URL is ever redirected to the homepage as a fallback.

### Source Data Availability - verified 2026-09-02

`https://api.realisticasia.com/web` is the public content API the current Nuxt site already calls to render pages for visitors. It requires no authentication and returns full content, not just listings.

| Endpoint | Status | Returns |
|---|---|---|
| `/tour/{id}` | 200 | `introduction` HTML, `itineraries` (per-day title, HTML description, images, meals, accommodations), `cities` with lat/lng, `accommodations`, `travelStyle`, `gallery`, `seo` |
| `/tour/search` | 200 | 234 tours, paginated at `per_page=100` |
| `/blog/posts` | 200 | 208 posts |
| `/destinations` | 200 | 15 destinations |
| `/travel-styles` | 200 | 12 travel styles |
| `/blog/categories` | 200 | Blog taxonomy |

Media is served from `cdn.realisticasia.com` with original and conversion URLs (thumb, preview, responsive).

Consequences for the plan:

1. A full import of all 617 content records is achievable without database access or third-party permission.
2. Every legacy URL can therefore receive a genuine destination page, which removes the largest SEO risk of the Vietnamese-at-root decision.
3. **The `seo` object is empty on every field checked** - title, description, ogTitle, ogDescription, twitter, robots, image are all blank strings. This confirms the template SEO gaps recorded in the implementation scope. There is no SEO metadata to migrate; it must be authored new for every page. Treat this as additional scope and as an opportunity, since the current site has almost no on-page optimisation to preserve.
4. Imported content is English. It provides a clean source for translation rather than removing the translation work.
5. Blog slugs carry a numeric ID prefix (`234-beyond-angkor-...`), matching the `/travel-blogs/:id-:slug` route. The ID-retention question in Track C applies to real data.

---

## Track A - Blocking Decisions

Status: In progress
Blocks: Track C, Track E, Track F

- [x] Language URL architecture: Vietnamese at root, English under `/en/`.
- [x] Content migration method: scripted full import via the public content API.
- [x] Field layer: custom meta boxes, no ACF Pro.
- [x] Multilingual: Polylang free, no WPML.
- [x] Booking: v2.0, deposit-to-reserve. v1.0 carries minimal preparation only.
- [x] **Approve `DESIGN.md` and `docs/design-guideline.html` as v1.0.** Locked on 2026-09-02 (Track D complete).
- [ ] Approve the remaining items in `docs/stack-proposal.md`: optional SEO plugin, optional form plugin (native `inc/seo.php` and spam-protected `inc/enquiry.php` already cover v1.0).
- [x] Initialise git (standalone repo `https://github.com/tranlehai1992/realistic-asia-wp`).
- [ ] Confirm whether the `/free-trip-for-two/*` campaign remains active.
- [ ] Confirm whether enquiries must reach a CRM. May decide the form plugin.

## Track B - SEO Evidence

Status: Pending
Runs parallel to Track A and Track C. Required before any redirect goes live.

The Vietnamese-at-root decision is made, but the *order* of migration still depends on knowing which pages carry value.

Access status as of 2026-09-02: Search Console and GA4 access has not yet been granted. Request it now; it runs in parallel and blocks nothing until Track G7.

- [ ] Obtain Search Console and GA4 access for realisticasia.com.
- [ ] Export Google Search Console Pages and Search Results, 16 months.
- [ ] Export GA4 organic landing pages and conversion pages.
- [ ] Export backlink target URLs (Ahrefs, Semrush, or Majestic).
- [ ] Request CDN/server logs for the last 90-180 days.
- [ ] Request the current CMS/database export including drafts and historical slugs.
- [ ] Request existing redirect rules and historical sitemap files.
- [ ] Append any URL found in the above to the inventory CSV, even if it now returns 404.
- [ ] Add traffic, backlink, and conversion columns to the inventory.
- [ ] Rank all 803 URLs by business value. This ranking defines redirect-activation order and translation priority.

Because a full import is available, Track B no longer gates *what* gets migrated. It gates two narrower things: the order in which redirects are switched on, and which pages are translated into Vietnamese first.

Fallback if access cannot be obtained: rank by inbound internal link count, which is already captured in the inventory CSV `sources` column, plus menu position and content length. Less accurate, but workable.

## Track C - Information Architecture

Status: Pending
Depends on: Track A language decision (done)

- [ ] Add City to `docs/content-model.md` as a CPT or Destination child. 175 URLs are currently unmodelled.
- [ ] Add a Job CPT to the content model.
- [ ] Reconcile the content model against all nine URL families in the implementation scope.
- [ ] Define the Vietnamese URL slug scheme for every content type.
- [ ] Define the `/en/` mirror scheme and hreflang pairing rules.
- [ ] Decide the fate of numeric IDs in `/cities/:id-:slug` and `/travel-blogs/:id-:slug`.
- [ ] Assign KEEP, 301, 410, or UTILITY_NOINDEX to every one of the 803 URLs.
- [ ] Produce the old-to-new redirect map, sequenced by migration batch.
- [ ] Define canonical and indexation rules for the six query-parameter URL families.
- [ ] Finalise the sitemap index structure, generated per content type.

## Track D - Design System Sign-off

Status: **Complete. Locked as v1.0 on 2026-09-02.**
Track F is unblocked.

- [x] WCAG contrast audit. Three failures found and fixed; `heritage-gold-ink` and `border-strong` added.
- [x] Reconcile token names between `DESIGN.md` and the guideline. Semantic names are canonical.
- [x] Add CTA-as-component, review empty states, and the repeatable-group admin spec.
- [x] Add skip link, print stylesheet, bilingual string lengths, and the dark-mode exclusion.
- [x] Approved as v1.0 by the project owner.
- [x] Lock `DESIGN.md` as v1.0 and record the approval in `docs/decisions.md`.
- [x] Convert approved tokens into theme CSS custom properties via `scripts/build-tokens.mjs`.
- [ ] Verify every component tolerates Vietnamese and English string lengths.

## Track E - WordPress Foundation

Status: **Complete** as of 2026-09-02, except the plugin choices still open in Track A.

- [x] Initialise the repository structure for a WordPress project.
- [x] Local environment: WordPress on SQLite with PHP 8.3. Docker needed admin rights this session did not have; see `docs/local-development.md`.
- [x] Scaffold the custom theme per `docs/theme-architecture.md`.
- [x] Asset build via Sass; `npm run build` regenerates tokens and CSS.
- [x] Polylang installed and configured. SEO and form plugins still awaiting the Track A decision; the theme ships its own SEO output and enquiry form in the meantime.
- [x] 7 CPTs and 5 taxonomies registered, centralised.
- [x] Custom meta box layer built.
- [x] One repeatable-group meta box serves itineraries, highlights, inclusions, gallery, and FAQ.
- [x] Scalar meta registered with schemas.
- [x] Field groups documented in `inc/fields.php`.
- [x] Polylang configured: Vietnamese default at root, English under `/en/`.
- [x] Set up theme string translation through `.po` files (`languages/realistic-asia.pot`, `languages/en_US.po`, `languages/en_US.mo` via `scripts/build-mo.mjs`).
- [x] Redirect layer in `inc/redirects.php`; 781/803 legacy URLs resolve.

## Track F - Templates

Status: **F1-F4 complete** 2026-09-02, including navigation and filters. F5 pending scope decisions.
Depends on: Track C, Track E

Built in one continuous pass against design system v1.0.

Sixteen template families from `docs/site-inventory/implementation-scope.md`, grouped by dependency and traffic weight.

### F1 - Global shell
- [x] Header, footer, skip link, mega menu, mobile drawer, search overlay, language switcher.
- [x] Breadcrumb, parameterised CTA, enquiry form.

### F2 - Highest URL volume
- [x] Tour detail (234 URLs) via `single-ra_tour.php`.
- [x] Blog detail (208 URLs) via `single.php`.
- [x] City detail (175 URLs) via dedicated `single-ra_city.php`.

### F3 - Archives and listings
- [x] Tour archive with pagination and filters on destination, duration, and travel style.
- [x] Blog archive with category and pagination.
- [x] Destination pages; the legacy destination-scoped tour listing redirects to them.
- [x] Travel-style taxonomy archive.

### F4 - Core pages
- [x] Homepage.
- [x] Destination detail (15 URLs).
- [x] About and responsible-travel pages.
- [x] Contact page with enquiry form; enquiries stored and emailed.

### F5 - Conditional and utility
- [x] Job detail (`single-ra_job.php`), Experience detail (`single-ra_experience.php`), and Responsible Travel Project detail (`single-ra_project.php`) scaffolded; jobs archive & application form pending confirmation that recruitment stays in scope.
- [ ] Campaign flow for `/free-trip-for-two/*`, only if the campaign is still active.
- [ ] Account and booking templates are **out of scope**. They belong to v2.0. Keep `/book-now/*`, `/account/*`, and `/checkout` noindex so v2.0 can reuse the URLs.
- [x] Legal pages, search results, 404.

## Track G - Content Migration

Status: **G1-G5 complete, G6 batch 1 done, G7 at 97%** as of 2026-09-02.
Depends on: Track C field mapping, Track E field groups, Track F templates

Scripted full import from `api.realisticasia.com/web`. All 617 content records, not a subset.

### G1 - Extraction
- [x] `scripts/extract-content.mjs` fetches full detail records.
- [x] 234 tours extracted.
- [x] 208 posts extracted. Note: the detail endpoint omits the id and slug; the script carries them from the listing.
- [x] 175 cities, 15 destinations, 12 travel styles, 29 categories, 8 jobs.
- [x] Raw JSON snapshots in `migration/snapshots/`.
- [x] Recorded in `migration/snapshots/_report.json`.
- [ ] Capture a rendered static mirror of the legacy site using the existing Playwright setup. Roughly 40 minutes for 803 URLs at 3 seconds each.
- [ ] Extract static page content (about-us, responsible, meet-the-team) from the mirror. These have no API endpoint.

The mirror is for archival and content-parity comparison only. It is not a reference for theme implementation; the legacy site is a Nuxt SPA with non-semantic generated markup.

### G2 - Media
- [x] 4,988 unique assets inventoried.
- [x] Originals sideloaded; import still in progress.
- [x] De-duplicated by CDN asset id.
- [ ] Plan the media library import and the attachment-ID mapping table.
- [ ] Rewrite in-body image URLs to the new media library during transformation.

### G3 - Transformation
- [x] Field mapping implemented in `scripts/import-content.php`.
- [x] Inline style, class, align, width, and height attributes stripped on import.
- [x] Relationships resolved by source id.
- [x] `ra_source_id` on every record; the import is idempotent.
- [ ] Decide slug handling, including the numeric ID prefix on blog slugs.

### G4 - Load
- [x] Imported via WP-CLI.
- [x] Verified idempotent across repeated runs.
- [ ] Import into a staging environment first.
- [x] Counts reconciled exactly against the inventory.

### G5 - SEO authoring
The source `seo` object is empty on every field. This is authored work, not migration.

- [x] Generated from content in `inc/seo.php`.
- [ ] Generate first-pass metadata from the content, then human-review the high-value pages identified in Track B.
- [x] Open Graph and Twitter cards output.
- [x] JSON-LD: TravelAgency, TouristTrip, Article, BreadcrumbList, FAQPage. No aggregateRating and no offers, since the source has neither reviews nor prices.

### G6 - Translation
Imported content is English. Vietnamese is the root language.

- [ ] Decide the translation approach and who does it.
- [x] Batch 1 translated: 15 destinations, 6 core pages. Order from `migration/content-ranking.json`, which uses proxy signals until Track B data arrives.
- [ ] Define the interim state for pages not yet translated into Vietnamese.
- [x] Polylang links each translation pair.

### G7 - Cutover
- [ ] For each batch: publish Vietnamese, publish the `/en/` counterpart, set hreflang, then activate the 301 from the legacy URL.
- [ ] Never activate a redirect before its destination has real content.
- [ ] Never redirect an unmigrated URL to the homepage.
- [ ] Record an explicit decision for every URL not migrated: intentional 410, or retained legacy page.
- [ ] Maintain a live count of URLs migrated versus outstanding.

## Track H - Pre-launch QA

Status: Pending
Depends on: Track F, Track G batch 1

- [ ] Responsive QA at 390px, 768px, and 1440px.
- [ ] Performance and Core Web Vitals.
- [ ] Accessibility: headings, keyboard, focus, contrast, labels, alt text.
- [ ] Form submission and delivery testing.
- [ ] Polylang testing: language switching, hreflang, translated menus, and theme strings from .po files.
- [ ] Schema and structured data validation.
- [ ] Vietnamese diacritic rendering across every template and font weight.
- [ ] Fix the current-site failures listed in the implementation scope: the 500 on `/tour-item/5-days-4-night-kuching-program`, the 404 on `/cities/214-gyeongju`.
- [ ] Verify no redirect chains and no redirect loops.
- [ ] Confirm account, checkout, and booking routes are excluded from the sitemap.

## Track I - Launch and Aftercare

Status: Pending

- [ ] Freeze the final URL inventory immediately before launch.
- [ ] Staging approval.
- [ ] Production launch.
- [ ] Compare staging against production at T-7, T+1, T+7, and T+30.
- [ ] Monitor Search Console coverage, 404s, and ranking movement weekly for the first quarter.
- [ ] Continue Track G batches after launch until the migration backlog is cleared.

---

## Critical Path

Track D design approval is complete as of 2026-09-02.

Remaining: Track A stack approval, then Track E including the custom meta box layer, then Track F, then Track G.

G1 extraction can begin immediately and in parallel with everything else. It depends only on the source API staying available, which is the one dependency this project does not control. Snapshot early.

Track B and Track D run in parallel. Track B gates redirect ordering and translation priority in G6 and G7, not the import itself.

## Open Risks

| Risk | Source | Mitigation |
|---|---|---|
| Vietnamese-at-root moves all 803 English URLs | Track A decision | Batched cutover; redirect only after the replacement page exists |
| Source API changes or is withdrawn mid-project | External dependency | Snapshot all raw JSON to disk in G1 before transforming |
| No SEO metadata exists to migrate | Verified 2026-09-02 | G5 treats metadata as authored scope, not migration |
| All imported content is English while root is Vietnamese | Track A decision | G6 translation, ordered by Track B value ranking |
| City family has no content model | Content model gap | Track C first item |
| Migration order unknown without traffic data | Track B pending | Track B must complete before Track G batch 1 |
| Booking and account scope undecided | Track A open | Blocks Track F5 sizing |
| No review data exists anywhere in the source | Verified 2026-09-02 | Review CPT launches empty; templates need real empty states; no `AggregateRating` schema |
| Custom meta box layer is project-owned code, not a maintained plugin | 2026-09-02 no-ACF decision | One reusable repeatable-group component; centralised registration; documented field groups |
| Custom admin UI may be rejected by the content team | 2026-09-02 no-ACF decision | Review the admin UI with a content editor before building all field groups |
| Polylang free has no bulk translation UI for 617 records | 2026-09-02 no-WPML decision | Track B value ranking decides translation order; budget the manual effort |
| Booking has no source price data for 234 tours | Verified 2026-09-02 | Deposit model avoids needing 234 prices; quoting stays a consultant step |
| v2.0 forces rework of v1.0 templates | Version split | Four preparation items above; Tour never modelled as a commerce product |
| Source API withdrawal loses all content | External dependency | G1 raw JSON snapshot plus rendered static mirror |
