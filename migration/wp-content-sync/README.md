# Realistic Asia — Portable WordPress Content & Media Sync Bundle

This directory contains a **sanitized, Git-safe snapshot** of all Realistic Asia public WordPress content and original media attachments (no user accounts, no password hashes, no `wp_options` secrets, and no private `ra_enquiry` leads).

## Contents (Schema v2)

- `content-export.json.gz` — All published `page`, `post`, `ra_destination`, `ra_city`, `ra_tour`, `ra_experience`, `ra_project`, `ra_review`, and `ra_job` entries (EN + VI), `ra_*` custom fields with portable `__media:<rel>` and `__post:<type:lang:slug>` references, all 7 taxonomies with `ra_style_image` term meta, Polylang **post pairings** AND **term translation pairings (`term_translations`)**, plus portable editorial options (`ra_team_roster`, `ra_team_gallery`, `ra_credentials`, `ra_brochure_covers`, `ra_hotel_collages`).
- `media-manifest.json` — Metadata index (normalized relative `_wp_attached_file` path, MIME type, title, alt text, dimensions) for all original attachments.
- `media/` — Original image files (no redundant WordPress thumbnail sizes; WordPress regenerates sizes automatically on restore).
- `export-wp-data.php` — Re-export current local WordPress database & originals into this bundle (automatically normalizes Windows upload paths and strips `localhost:8095` prefixes).
- `restore-wp-data.php` — Idempotently restore all media, taxonomy languages & Polylang term pairs, posts, `__post:`/`__media:` relationships, editorial options, and rewrite rules into any local or VPS WordPress site while preserving `wp-config.php`, `wp_users`, `wp_usermeta`, and private `ra_enquiry` leads.

## Commands

```bash
# Export from local WordPress into this bundle
php migration/wp-content-sync/export-wp-data.php --wp-load=C:/wp-realistic-asia/wordpress/wp-load.php

# Dry-run verification before restoring on VPS (WP-CLI 2.6.0 / PHP 7.4.29 standalone-safe)
php migration/wp-content-sync/restore-wp-data.php --wp-load=/home/tranlehai.tech/public_html/sumideal/wp-load.php --dry-run

# Restore into any WordPress installation (local or VPS)
php migration/wp-content-sync/restore-wp-data.php --wp-load=/home/tranlehai.tech/public_html/sumideal/wp-load.php
```
