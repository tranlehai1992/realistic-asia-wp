# Handover: Realistic Asia WordPress Theme

Last updated: 2026-12-31
Repository: `https://github.com/tranlehai1992/realistic-asia-wp`
Status: **1-to-1 UI parity rebuild + complete bilingual (VI + EN) content & media sync in active progress.** Local dev theme (`theme/realistic-asia/` — `66` PHP files passing `lint:php`, `1,099/1,099` EN strings in `en_US.mo`) and portable sanitized WordPress data bundle (`migration/wp-content-sync/` — `1,345` published posts, `64` terms, `672` Polylang pairs, `337` original images) are synced and verified.

## Completed 1-to-1 UI & Data Milestones (`2026-12-31`)

- **Homepage (`front-page.php`, `header.php`, `footer.php`):** Full-scale typography/spacing matching `realisticasia.com`, hover mega-menus with `VI / EN` switcher beside `Agent Hub`, video modal for *Our philosophy*, *What we arrange for our partners*, sharp local imagery, and 3-tier footer.
- **Destinations Archive (`archive-ra_destination.php`):** 4 core destinations + 11 "More of Asia" destinations (2-row carousel pagination), flush layout.
- **Destination Detail (`single-ra_destination.php`):** Enriched bilingual content across all 15 destinations, interactive 5-column relational tour filter (`Search · Length · Style · Includes` powered by `ra_city_ids`), Travel Book tabs, centered "See More Places" CTA, and clean `+`/`−` FAQ accordion.
- **Multi-Country & Tour Archives (`page-templates/multi-country.php`, `archive-ra_tour.php`):** Full 6-column `.filter-strip--5` (`Search · Country · Length · Style · Includes · Count`) backed by cached relational index (`ra_tour_catalogue_index`), exact 50 multi-country tours on VI & EN, and AJAX **SHOW MORE ITINERARIES** (`Showing 9 of N`).
- **Travel Styles (`taxonomy-ra_travel_style.php`):** 12/12 official `w1600.webp` style photos (`ra_style_image`), 2-column asymmetric about split (`01/02/03`), relational filter bar + Show More, Deep Forest CTA with phone, and 5-column 3:4 "Other travel styles" carousel.
- **Tour Detail (`single-ra_tour.php`):** Full 1-to-1 rebuild — Hero, 5-col Quick Glance, Sticky Anchor Bar, Highlights + Facts Ledger + "Why partners love it", 5-tile Bento Photo Mosaic + Lightbox, Collapsible Timeline Itinerary + *Show all N days*, SVG GPS Route Map, full 7-row *What's included* (3★/4★/5★ hotel tabs, flight legs + luggage badges, guide, `[B][L][D]` legend, transport, also included, shaded `NOT INCLUDED`), 2×2 *Tailor it* cards linking to pre-filled Contact/Enquiry (`?tour=...&diem-den=...&ghi-chu=...`), 8-item FAQ, sticky 3-tier Sidebar, *How it works*, borderless 4-col *You may also like*, and Deep Forest *Ready to start planning?* with vertical arches (`footerGap: 0`, zero inline form).
- **Partner Services — FIT, Private Groups, Educational, Concierge (`page-templates/tailor-made.php`):** 4/4 official high-res hero photos, service-specific 4-col Glance Strip, 2-col asymmetric *WHAT WE HANDLE* (+ *WELL SUITED TO* chips & numbered `01`–`06` ledger), *HOW IT WORKS* with arches motif & circular `1`–`4` badges, 2-col *Good to know* FAQ, Deep Forest CTA (`Send a brief` + email + phone + rule), and 5-col *Other services* photo strip flush to Footer.
- **Portable Bilingual Data Bundle (`migration/wp-content-sync/`):** Sanitized export (zero users, secrets, or `ra_enquiry` leads) containing `content-export.json.gz` (`1,345` published posts, `64` terms, `672` Polylang VI↔EN pairs), `media-manifest.json`, `337` original media files (`36.66 MB`), and idempotent `export-wp-data.php` / `restore-wp-data.php`.

## Quick Resume on Any Machine

```bash
# 1. Install build tools and compile CSS/JS/MO
npm install
npx sass --style=compressed --no-source-map theme/realistic-asia/assets/src/scss/main.scss theme/realistic-asia/assets/dist/main.css
node scripts/build-js.mjs
node scripts/build-mo.mjs theme/realistic-asia/languages/en_US.po
node scripts/lint-php.mjs --theme=realistic-asia

# 2. Restore full bilingual content, Polylang pairings, custom fields & 337 media files into WordPress
php migration/wp-content-sync/restore-wp-data.php /path/to/wordpress/wp-load.php
```

## Remaining UI Parity Groups (Next Up)

Check `docs/design-guideline.html#compare` for the paired live vs local checklist:
1. **Trải nghiệm độc bản** (`archive-ra_experience.php`, `single-ra_experience.php`)
2. **Du lịch có trách nhiệm** (`page-templates/responsible.php`, `archive-ra_project.php`, `single-ra_project.php`)
3. **Về chúng tôi & Đội ngũ** (`page-templates/about.php`, `page-templates/team.php`, `page-templates/how-we-work.php`)
4. **Blog / Travel News / Resources** (`home.php`, `single.php`, `page-templates/travel-news.php`, `page-templates/brochures.php`, `page-templates/hotels.php`)
5. **Trang Liên hệ & Form tư vấn** (`page-templates/enquiry.php`) + final responsive/CWV/VPS deployment sweep.
