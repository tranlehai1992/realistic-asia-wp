# Handover: Realistic Asia WordPress Theme

Last updated: 2026-12-30
Repository: `https://github.com/tranlehai1992/realistic-asia-wp`
Status: Standalone repository extracted for dedicated Phase 2 execution. Core WordPress theme foundation (`theme/realistic-asia/`), custom field layer, multilingual `.po/.mo` pipeline, enquiry spam protection, SEO/JSON-LD, and legacy redirect layer are built and verified.

## What Is Already Built & Verified (`2026-12-30`)

- **Theme location:** `theme/realistic-asia/` (`60` files, `48` PHP files — all passing `npm run lint:php`).
- **Root templates (`17`):**
  - `front-page.php`, `home.php`, `index.php`, `archive.php`, `singular.php`, `single.php`, `search.php`, `404.php`, `header.php`, `footer.php`
  - `archive-ra_tour.php`, `single-ra_tour.php`, `single-ra_destination.php`, `single-ra_city.php`, `single-ra_experience.php`, `single-ra_project.php`, `single-ra_job.php`
  - Page template: `page-templates/enquiry.php`
- **Reusable components (`15` template-parts):**
  - `cards/`: `tour.php`, `post.php`, `generic.php`
  - `forms/`: `enquiry.php`, `enquiry-status.php`
  - `global/`: `branding.php`, `breadcrumb.php`, `cta.php`, `faq.php`
  - `navigation/`: `primary.php`, `drawer.php`, `search-overlay.php`, `language-switcher.php`
  - `sections/`: `tour-filters.php`, `reviews.php`
- **Centralized modules (`14` files in `inc/`):**
  - `setup.php`, `enqueue.php`, `post-types/register.php`, `taxonomies.php`, `fields.php`, `meta-boxes/repeatable-group.php`, `helpers.php`, `multilingual.php`, `enquiry.php`, `seo.php`, `redirects.php`, `staging.php`, `translation-review.php`, `demo-content.php`.
- **Custom field layer (no ACF Pro):**
  - One reusable repeatable-group meta box (`inc/meta-boxes/repeatable-group.php` + `assets/src/js/repeatable-group.js`) powers day-by-day itineraries, highlights, inclusions, galleries, and FAQs.
  - Scalar post meta registered centrally in `inc/fields.php`.
- **Enquiry handling + built-in spam protection (`inc/enquiry.php`):**
  - Stores submissions privately as `ra_enquiry` CPT and sends admin email notification.
  - Protected with nonce verification, hidden honeypot field (`ra_website`), and IP-hashed transient rate limiting (max 5 submissions per 10 minutes).
- **Multilingual (`Polylang Free`, no WPML):**
  - Vietnamese primary at `/`, English under `/en/`.
  - Theme string translations compiled and verified: `languages/realistic-asia.pot`, `languages/en_US.po`, `languages/en_US.mo` (built/checked via `scripts/build-mo.mjs`).
  - Untranslated English records remain visible in Vietnamese archives with a language badge via `inc/multilingual.php` until the translation backlog is cleared.
- **Design system & asset build:**
  - Locked v1.0 tokens in `DESIGN.md` → `scripts/build-tokens.mjs` generates `theme/realistic-asia/assets/src/scss/_tokens.scss` and **fails the build** if any of the 12 WCAG contrast pairs regress.
  - Sass compiles compressed `assets/dist/main.css`; `scripts/build-js.mjs` builds minified `assets/dist/theme.min.js`.
- **SEO & Legacy Redirects:**
  - `inc/seo.php` emits titles/descriptions, Open Graph, Twitter cards, and JSON-LD (`TravelAgency`, `TouristTrip`, `Article`, `BreadcrumbList`, `FAQPage`) without fabricating `aggregateRating` or `offers`.
  - `inc/redirects.php` resolves `781/803` (`97%`) legacy URLs from `docs/site-inventory/realisticasia-url-inventory.csv` to real destinations (never redirecting unrelated 404s to the homepage). The remaining `22` URLs await business decisions in `migration/URL-DECISIONS.md`.

## Local Environment Setup

Full instructions live in [docs/local-development.md](docs/local-development.md).

Recommended quick local stack (no Docker/admin privileges required):
- WordPress + SQLite Database Integration plugin (or MySQL/MariaDB for staging/production parity)
- PHP 8.3+ and WP-CLI
- Node.js 20+ (for `npm install` + `npm run build` + Playwright visual QA)
- Polylang Free configured with Vietnamese (`vi`) at root `/` and English (`en`) under `/en/`
- Link or copy `theme/realistic-asia/` into `wp-content/themes/realistic-asia` and run `npm run build` first so `assets/dist/main.css` and `assets/dist/theme.min.js` exist.

## Commands

```bash
# Install Node build/QA dependencies (sass, playwright-core)
npm install

# Build design tokens (with WCAG contrast gate), compressed CSS, and minified JS
npm run build

# Lint all PHP files in theme/realistic-asia
npm run lint:php

# Compile & verify English .mo translation binary
npm run lang:ra
npm run lang:check

# Package installable WordPress theme zip into dist/
npm run package

# Visual QA & parity checks (requires local WP running)
npm run qa
npm run parity
npm run redirects

# Legacy API extraction & idempotent WP-CLI content import (run from WP root)
node scripts/extract-content.mjs
RA_PROJECT="<path-to-this-repo>" php wp-cli.phar eval-file "<path-to-this-repo>/scripts/import-content.php"
RA_MEDIA=1 RA_PROJECT="<path-to-this-repo>" php wp-cli.phar eval-file "<path-to-this-repo>/scripts/import-content.php"

# Apply Vietnamese translation batches (add RA_PUBLISH=1 after human review)
RA_PROJECT="<path-to-this-repo>" php wp-cli.phar eval-file "<path-to-this-repo>/scripts/apply-translations.php"
```

## Immediate Next Priorities (For Incoming AI)

1. **Spin up local WordPress with `theme/realistic-asia` active** and run `npm run build` + `npm run lint:php` + `npm run lang:check`.
2. **Visual & UX parity audit against `https://realisticasia.com/` and `docs/design-guideline.html`:**
   - Review all 17 templates at `390px`, `768px`, and `1440px` (`npm run qa` / Playwright).
   - Polish Homepage, Tour detail (234 URLs), City detail (175 URLs), Destination detail (15 URLs), Tour archive filters, Blog archive/detail, and Enquiry page for Vietnamese & English string lengths.
   - Verify Vietnamese diacritic rendering (`Noto Serif` + `Be Vietnam Pro`) across headings, buttons, and cards.
3. **Complete remaining functional & template scope (Track F5 / Track C / Track H):**
   - Audit `single-ra_job.php` + Jobs archive (8 URLs) and confirm `/free-trip-for-two/*` status with the project owner.
   - Verify tour commercial preparation meta (`price`, `sale_price`, `currency`, `price_type`, `deposit_amount`) registration in `inc/fields.php` (hidden in v1.0, ready for v2.0).
   - Ensure `home.php` and `search.php` Polylang query behavior works cleanly on both SQLite and MySQL.
   - Verify accessibility (keyboard focus, mega menu, mobile drawer, search overlay, form labels/errors, WCAG contrast) and Core Web Vitals.
4. **Content import & Vietnamese translation rollout (Track G):**
   - Rehearse full `scripts/import-content.php` import (234 tours, 208 posts, 175 cities, 15 destinations, 8 jobs, media) on MySQL staging.
   - Continue Vietnamese translation batches ordered by `migration/content-ranking.json` using `migration/glossary.md` and `scripts/apply-translations.php`.
   - Resolve the 22 pending URL decisions in `migration/URL-DECISIONS.md` and request Google Search Console / GA4 data before production cutover.

## Known Technical Notes

- **`home.php` and `search.php` custom queries:** Both templates run explicit queries because Polylang narrows the main query for static posts pages and search before theme hooks run. Keep comments in sync if Polylang behavior changes.
- **SQLite vs MySQL:** Local development may use SQLite, but always rehearse content imports and redirect sweeps on MySQL/MariaDB before production launch.
- **Empty review & price states:** Never fabricate reviews, ratings, or tour prices (`PRODUCT.md`). Review sections and `AggregateRating` / `Offer` JSON-LD stay hidden until real data exists.
- **Polylang duplicate taxonomy terms:** `ra_find_term()` picks whichever language term holds posts; tidy duplicates once translation batches complete.
