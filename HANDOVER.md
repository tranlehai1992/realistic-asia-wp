# Handover: Realistic Asia WordPress Theme

Last updated: 2027-01-02
Repository: `https://github.com/tranlehai1992/realistic-asia-wp`
Status: **1-to-1 Live Parity Rebuild + Pre-VPS Technical SEO, CWV Caching, WP Admin Speed & PHP 7.4.29 Hardening synced.** Theme (`theme/realistic-asia/` — `67` PHP files + `2` migration PHP scripts passing `lint:php` with `0` PHP 7.4.29 violations, `1,378/1,378` EN strings in `en_US.mo`) and **Schema v2 portable sanitized WP bundle** (`migration/wp-content-sync/` — `1,346` posts, `673` Polylang pairs, `66` terms / `24` Polylang term pairs, `664` media files, `content-export.json.gz` `3.30 MB`) are synced and verified.

## Completed 1-to-1 UI & Data Milestones (`2027-01-02`)

- **Core Architecture & Pre-VPS Hardening (`inc/seo.php`, `inc/admin-perf.php`, `inc/helpers.php`, `inc/enquiry.php`):**
  - 100% PHP 7.4.29 compatible (`69/69` PHP files, zero PHP 8+ syntax/functions).
  - Technical SEO: unified `wp_robots`, subdirectory-safe `robots.txt` + `Sitemap:`, XML sitemap `lastmod`, rich JSON-LD `@graph`, localized EN homepage `<title>`, Hotels sub-view title/canonical, `og:image` fallbacks, prefill `noindex`.
  - Frontend CWV & WP Admin speed: cached SQL/transient queries (`ra_query_tours_for_destination`, `ra_query_cities_for_destination`, `ra_news_topic_groups`, `ra_specialist_avatar_id`, `ra_flush_all_theme_transients`), hero/font preloads (CLS `0.0008–0.0162`), `inc/admin-perf.php` (conditional loading, Classic Editor on structured CPTs, Heartbeat control, 5-revision cap, 1-click Admin Bar Flush Cache).
- **1-to-1 Live Parity Templates Completed (EN + VI):**
  - Homepage (`front-page.php`, `header.php`, `footer.php`), Destinations Archive (`archive-ra_destination.php`), Destination Detail (`single-ra_destination.php`), Multi-Country & Tour Archives (`page-templates/multi-country.php`, `archive-ra_tour.php`), Travel Styles (`taxonomy-ra_travel_style.php`), Tour Detail (`single-ra_tour.php` — including Vietnam 14d & Classic Thailand 13d), Partner Services — FIT, Private Groups, Educational, Concierge (`page-templates/tailor-made.php`).
  - Travel Updates (`page-templates/travel-news.php`, 71/71 posts + 24 Polylang term pairs), Single Article & Best Time to Visit Vietnam (`single.php`), About Us (`page-templates/about.php`), Meet the Team (`page-templates/team.php`, 51/51 members), How We Work (`page-templates/how-we-work.php`), Contact Us (`page-templates/enquiry.php` + conditional B2B/B2C form + full GET prefill), Hotel Collection (`page-templates/hotels.php`, 96/96 live hotels + drawer), Brochures (`page-templates/brochures.php`, 3D hardcover books), Privacy Policy & Terms & Conditions (`singular.php`, `.lg-*` legal layout with sticky TOC).
- **Schema v2 Portable Bilingual Data Bundle (`migration/wp-content-sync/`):**
  - Sanitized export (zero users, secrets, or `ra_enquiry` leads) with `--wp-load=` & `--dry-run` CLI options in `export-wp-data.php` and `restore-wp-data.php`.

## Quick Resume on Any Machine

```bash
# 1. Install build tools and compile CSS/JS/MO
npm install
npx sass --style=compressed --no-source-map theme/realistic-asia/assets/src/scss/main.scss theme/realistic-asia/assets/dist/main.css
node scripts/build-js.mjs
node scripts/build-mo.mjs theme/realistic-asia/languages/en_US.po
node scripts/lint-php.mjs --theme=realistic-asia

# 2. Restore full bilingual content, Polylang pairings, custom fields & media into WordPress
php migration/wp-content-sync/restore-wp-data.php --wp-load=/path/to/wordpress/wp-load.php
```

## Remaining UI Parity Groups (Next Up)

Check `docs/design-guideline.html#compare` & `docs/roadmap.md` for remaining Tab 13 `#compare` pairs (Experiences, Responsible Travel, Insights/Blog Archive, final VPS MySQL staging sweep).
