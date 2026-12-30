# Realistic Asia Rebuild Scope

Inventory date: 2026-08-27  
Current site: `https://realisticasia.com/`  
Status: migration baseline, not a deletion list.

## Executive Summary

The current public sitemap contains only 39 static URLs, while the combined sitemap, rendered links, Nuxt route registry, and public content APIs expose 803 concrete page URLs. The rebuild must therefore be planned from the full inventory rather than `sitemap.xml` alone.

The 803 URLs do not require 803 unique layouts. They collapse into a manageable set of reusable WordPress templates and structured content types.

| URL family | Concrete URLs | Proposed WordPress implementation |
|---|---:|---|
| Tour detail | 234 | `Tour` CPT + one single template |
| Blog detail | 208 | Core Posts + one article template |
| City detail | 175 | `City` CPT or Destination child entity + one single template |
| Blog category and pagination | 77 | Taxonomy archive + pagination |
| Destination detail | 15 | `Destination` CPT + one single template |
| Destination tour listing | 15 | Destination archive/query view; preserve or exact-redirect `/tours/:slug` |
| Travel style | 12 | `Travel Style` taxonomy archive |
| Job detail | 8 | `Job` CPT + one single template |
| Static, company, lead, legal, utility and campaign | 59 | Purpose-specific page templates and controlled system routes |

## Required Frontend Templates

1. Global header, mega menu, language switcher, search overlay and footer.
2. Homepage.
3. Tour search/archive with filters, sorting, pagination or load-more state.
4. Tour detail with itinerary, cities, inclusions, gallery, reviews and enquiry CTA.
5. Destination detail.
6. Destination-specific tour archive.
7. City detail.
8. Travel-style archive.
9. Blog/news archive with category and pagination variants.
10. Blog/news detail.
11. About/company content template, including team and responsible-travel variants.
12. Contact/enquiry form and success state.
13. Jobs archive, job detail and application form.
14. Account/booking utility templates if these functions remain in phase one.
15. Campaign flow template for `/free-trip-for-two/*` if the campaign remains active.
16. Legal page, search results and 404 templates.

## Current Nuxt Route Registry

These patterns exist in the deployed application even when no concrete instance appears in the current XML sitemap.

| Route pattern | Purpose | Rebuild decision |
|---|---|---|
| `/tour-item/:slug` | Tour detail | Preserve URL |
| `/destinations/:slug` | Destination detail | Preserve URL |
| `/tours/:slug` | Tours by destination | Preserve or exact 301 after parity review |
| `/cities/:id-:slug` | City detail | Preserve URL; retain numeric ID unless every URL is mapped |
| `/travel-style/:slug` | Travel-style archive | Preserve URL |
| `/travel-blogs/:id-:slug` | Blog/news detail | Preserve URL |
| `/travel-blogs/category/:id-:slug` | Blog category archive | Preserve or exact 301 after taxonomy redesign |
| `/job/:id-:slug` | Job detail | Preserve while active; archive expired roles intentionally |
| `/pages/:slug` | Legal/content page | Preserve or exact 301 |
| `/tour-page/:slug` | Curated tour collection | No concrete URL found; verify with CMS/database/GSC |
| `/book-now/:id` | Booking flow | Rebuild only if booking remains; keep out of index |
| `/account/order-:id` | Authenticated order detail | Rebuild only if account/order remains; noindex |

Static application routes are preserved in `realisticasia-url-inventory.csv`, including account, checkout, campaign, enquiry, company, sustainability and recruitment paths.

## Query URL Patterns

The following families cannot be exhaustively listed because filter combinations are open-ended. They require explicit canonical and indexation rules.

| Base route | Current parameters observed in application code | Recommended rule |
|---|---|---|
| `/tour-search` | `sort`, `travelStyles`, `duration`, `destination`, `departure`, `page`, `per_page` | Canonical to a clean indexable landing page unless a curated filter page is intentionally created |
| `/destinations/:slug` | `travelStyle`, `duration`, `keyword`, `page` | Index destination root; review paginated canonicals; noindex arbitrary filter combinations |
| `/tours/:slug` | `destination_ids[]`, `duration`, `keyword`, `page` | Same rule as destination tour archive |
| `/travel-blogs` | `page`, `per_page` | Keep crawlable pagination; self-canonical each valid page or follow the final SEO specification |
| `/travel-news` | `page`, `per_page` | Keep crawlable pagination; self-canonical each valid page or follow the final SEO specification |
| `/travel-blogs/category/:id-:slug` | `page`, `per_page` | Index useful categories; noindex empty/thin categories |

## Critical Migration Findings

### P0 - English root versus Vietnamese root

The current 803-URL footprint is English at the root domain. The working project decision places Vietnamese at root and English under `/en/`. This changes the language of every existing root URL and moves the current English content to new URLs.

Do not finalize this structure until Search Console, analytics and backlink exports show the value of current English URLs. The options are:

- Keep English at root and launch Vietnamese under `/vi/` for the lowest migration risk.
- Put Vietnamese at root and move English to `/en/`, with a complete one-to-one migration plan, hreflang, canonicals, updated internal links and submitted sitemaps. This is strategically possible but higher risk.

### P0 - Incomplete sitemap

The public sitemap lists 39 URLs but omits all 234 tour details, 208 blog details, 175 city details, destination details, travel styles and category archives. It also includes account and checkout utility pages that should be reviewed for indexation.

The new sitemap index must be generated by content type and include only canonical, indexable, `200` URLs.

### P0/P1 - Current response failures

| Current URL | Status | Required action |
|---|---:|---|
| `/tour-item/5-days-4-night-kuching-program` | 500 | Repair current data/template or map to the closest valid tour before migration |
| `/cities/214-gyeongju` | 404 | Restore the city page or define an exact destination replacement |
| `/checkout` | 401 | Remove from public sitemap; define authenticated/noindex behavior |
| `/account`, `/account/orders`, `/account/update`, `/review` | 302 to login | Remove from public sitemap unless a specific indexing reason exists |

### P1 - Template SEO gaps from representative sampling

Representative checks found inconsistent canonical tags, no hreflang, no JSON-LD, and missing server-rendered H1 on the sampled homepage and tour detail. These findings must be validated template-wide during the content audit, then fixed in the new theme rather than copied forward.

## Migration Rules

- Every concrete URL receives exactly one decision: keep, one-hop 301, intentional 410, or utility/noindex.
- No redirect chains and no mass redirect of unrelated URLs to the homepage.
- Preserve titles, headings, body content, media, metadata and internal relationships until a page-level optimization decision is approved.
- A redesign is not permission to shorten content or remove a page family.
- Build new templates with improved information architecture, schema, accessibility, performance and conversion paths while retaining search intent and topical coverage.
- Freeze the final inventory immediately before launch and compare it against staging at T-7, T+1, T+7 and T+30.

## Data Still Needed Before the Inventory Is Final

The current 803 URLs are the strongest public-web baseline available, but “no URL omitted” can only be confirmed after merging:

1. Google Search Console Pages and Search Results exports for at least 16 months.
2. GA4 organic landing pages and conversion pages.
3. Backlink target URLs from Ahrefs, Semrush, Majestic or equivalent.
4. CDN/server logs for the last 90-180 days.
5. Current database/CMS export, including drafts, disabled tours and historical slugs.
6. Existing redirect rules and historical sitemap files.

Any URL found in those sources must be appended to the CSV even if it currently returns 404.

## Next Deliverables

1. Add business value, traffic, backlink and conversion columns to the inventory.
2. Decide the language URL architecture.
3. Assign `KEEP`, `301`, `410`, or `UTILITY_NOINDEX` to every URL.
4. Produce the old-to-new redirect map.
5. Convert URL families into the final WordPress CPT, taxonomy and ACF field specification.
