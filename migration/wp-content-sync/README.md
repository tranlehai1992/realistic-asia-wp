# Realistic Asia — Portable WordPress Content & Media Sync Bundle

This directory contains a **sanitized, Git-safe snapshot** of all Realistic Asia public WordPress content and original media attachments (no user accounts, no password hashes, no `wp_options` secrets, and no private `ra_enquiry` leads).

## Contents

- `content-export.json.gz` — All published `page`, `post`, `ra_destination`, `ra_city`, `ra_tour`, `ra_experience`, `ra_project`, `ra_review`, and `ra_job` entries (EN + VI), `ra_*` custom fields, taxonomy terms (`ra_style_image` term meta), and Polylang VI ↔ EN pairings.
- `media-manifest.json` — Metadata index (relative path, MIME type, title, alt text, dimensions) for all original attachments.
- `media/` — Original image files (no redundant WordPress thumbnail sizes; WordPress regenerates sizes automatically on restore).
- `export-wp-data.php` — Re-export current local WordPress database & originals into this bundle.
- `restore-wp-data.php` — Idempotently restore all content, Polylang pairings, custom fields, and media into any local or staging WordPress site.

## Commands

```bash
# Export from local WordPress into this bundle
php migration/wp-content-sync/export-wp-data.php C:/wp-realistic-asia/wordpress/wp-load.php

# Restore into any WordPress installation (local or VPS)
php migration/wp-content-sync/restore-wp-data.php /path/to/wordpress/wp-load.php
```
