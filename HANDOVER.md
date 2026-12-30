# Handover: Local Site

Date: 2026-09-02
Status: v1.0 running locally with the full legacy content set imported.

## Start it

```bash
cd /c/wp-local/wordpress
php -S localhost:8080 -t . router.php
```

Then open http://localhost:8080 — admin at `/wp-admin`, `admin` / `admin`.

Full environment setup, including a fresh install from scratch, is in
[docs/local-development.md](docs/local-development.md).

## What is running

| | |
|---|---|
| WordPress 7.1 on SQLite | No MySQL server needed |
| PHP 8.3.33 | `C:\php83`, on the user PATH |
| WP-CLI 2.12.0 | `C:\wp-local\wp-cli.phar` |
| Theme | `theme/realistic-asia` in this repo, junctioned into WordPress |
| Polylang | Vietnamese at root, English under `/en/` |

Editing a theme file in this repo changes the running site immediately; the
themes directory is a junction, not a copy.

Docker was the original choice but needs administrator rights, which this
session did not have. WSL2 was blocked for the same reason. SQLite is the
substitute, and the trade-off is recorded in `docs/local-development.md`:
anything touching SQL directly must be re-checked against MySQL before launch.

## Content

Imported from the legacy public API, which turned out to serve full content
without authentication.

| Type | Count | Matches inventory |
|---|---:|---|
| Tours | 234 | yes |
| Blog posts | 208 | yes |
| Cities | 175 | yes |
| Destinations | 15 | yes |
| Jobs | 8 | yes |
| Media | 2,925 attachments | 99% of tours and cities, 98% of posts |

Raw JSON snapshots live in `migration/snapshots/`. The project no longer
depends on the source API staying available.

The import is idempotent: every record stores its legacy id, so re-running
`scripts/import-content.php` updates rather than duplicates.

## Legacy URLs

**781 of 803 (97%)** resolve to real content — a live page or a one-hop 301
that lands on a genuine destination.

A redirect fires only when its target exists. An unmigrated URL returns an
honest 404 rather than being sent to the homepage, which the migration rules
forbid.

The remaining 22 need business decisions, not code. They are listed with
recommendations in [migration/URL-DECISIONS.md](migration/URL-DECISIONS.md):
commerce routes belonging to v2.0, the `/free-trip-for-two` campaign, six empty
blog categories, and three one-offs.

```bash
node scripts/check-redirects.mjs   # re-run the sweep any time
```

## Theme

14 templates, no page builder, all content-driven.

- Tour detail carries the day-by-day itinerary, highlights, inclusions,
  gallery, and FAQ. It is the highest-volume template at 234 URLs.
- The CTA is a parameterised component, so v2.0 can add a reserve action
  without editing a single template.
- Review blocks are hidden entirely, and tour schema omits `aggregateRating`
  and `offers`. The source has no reviews and no prices; emitting either would
  be fabrication.
- The field layer is custom, since the project ships without ACF Pro. One
  repeatable-group meta box serves itineraries, highlights, inclusions,
  gallery, and FAQ.
- Navigation covers a mega menu, a mobile drawer, and a search overlay, each
  with aria-expanded, Esc, focus management, and a no-JavaScript baseline.
- Tour filters work on destination, duration, and travel style through a plain
  GET form, so every filtered view has a shareable URL.

Design tokens are generated from `DESIGN.md`:

```bash
npm run build    # tokens + CSS
```

The token build **fails** if any of 12 contract contrast pairs regresses. This
is what stops the WCAG failures found during the v0.9 audit from returning
silently.

## Multilingual

Vietnamese is the default language at the root; English lives under `/en/`.
All 651 imported records are tagged English, since that is what the source was.

Translation batch 1 is done: 15 destinations and 6 core pages, written to the
terminology and voice rules in [migration/glossary.md](migration/glossary.md).

### Untranslated content is still shown

Only 22 of 617 records are translated. Rather than serving a Vietnamese visitor
empty archives, the site shows the untranslated English record with a language
badge on the card, and hides the English duplicate wherever a published
Vietnamese translation exists.

This lives in `theme/realistic-asia/inc/multilingual.php` and should be removed
once the backlog is cleared.

**Content translations are drafts.** They need a native speaker to approve them
before publishing:

```bash
cd /c/wp-local/wordpress
RA_PROJECT="H:/github/toolsd-vscode/web-sumi" RA_PUBLISH=1 \
  php ../wp-cli.phar eval-file "H:/github/toolsd-vscode/web-sumi/scripts/apply-translations.php"
```

The six navigation pages are already published, because the site cannot route
without them.

Remaining to translate: 234 tours and 208 posts, roughly 600,000 words. Batch
order comes from `migration/content-ranking.json`.

## What needs you

1. **Review the Vietnamese drafts.** 15 destinations and the company pages.
   They are my translations and no native speaker has read them.
2. **Decide the 22 URLs** in `migration/URL-DECISIONS.md`.
3. **Approve the stack proposal** in `docs/stack-proposal.md` — SEO plugin,
   form plugin, build pipeline are still open.
4. **Request Search Console and GA4 access.** Translation order currently uses
   proxy signals (internal links, sitemap presence, content depth) because the
   real traffic data is not available.
5. **Confirm the `/free-trip-for-two` campaign** is live or finished.

## Known gaps

- **Media is complete.** 2,925 attachments. The four records still without an
  image have none in the source either, so this is full coverage of what exists.
  A first pass silently lost 82 blog images because the CDN serves many assets
  from extensionless URLs, which `media_sideload_image` rejects; the importer
  now derives the extension from Content-Type.

- **Two templates run their own query.** `home.php` and `search.php` do not use
  the main query, because Polylang narrows it for a static posts page and for
  search before any theme hook can reach it. Both are commented to explain why.
  This is a workaround, not a preference; revisit it if the multilingual setup
  changes.
- **SQLite is not production.** Rehearse the import on MySQL before launch.
- **No English translations of the Vietnamese-authored pages.** The six core
  pages exist in both languages, but the English versions still hold the
  original English copy rather than a translation of the new Vietnamese text.
- **Experience and Responsible Travel Project types are empty.** They have no
  corresponding URL family in the legacy inventory; they are forward-looking.
- **The enquiry form emails and stores, but has no spam protection.** Add it
  with the form plugin decision.

- **Sorting is not implemented.** Filters are; sorting by duration or price was
  not in the design system's three-criteria specification and price does not
  exist yet.

- **Polylang creates duplicate taxonomy terms per language.** `ra_find_term`
  picks whichever duplicate has posts. Worth tidying once the translation
  backlog is cleared.

## Commands

```bash
# Start the site
cd /c/wp-local/wordpress && php -S localhost:8080 -t . router.php

# Rebuild CSS after a DESIGN.md change
npm run build

# Lint every PHP file
npm run lint:php

# Re-extract from the legacy API
node scripts/extract-content.mjs

# Re-import (idempotent)
cd /c/wp-local/wordpress
RA_PROJECT="H:/github/toolsd-vscode/web-sumi" \
  php ../wp-cli.phar eval-file "H:/github/toolsd-vscode/web-sumi/scripts/import-content.php"

# Continue the media import
RA_MEDIA=1 RA_PROJECT="..." php ../wp-cli.phar eval-file ".../scripts/import-content.php"

# Check redirect coverage
node scripts/check-redirects.mjs

# Re-rank content for translation order
node scripts/rank-content.mjs
```
