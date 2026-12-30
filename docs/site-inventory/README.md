# Realistic Asia URL Inventory

Generated: 2026-08-26T17:11:12.856Z

Scope: public sitemap, server-rendered internal links, Nuxt route patterns, and public API entities. This is the migration baseline, not permission to remove a URL.

## Snapshot

- Total unique URLs: **803**
- URLs in public sitemap: **39**
- Tour API entities: **234**
- Blog API entities: **208**
- Related city URLs derived from tours: **175**

## URL Groups

| Group | Count |
|---|---:|
| Tour detail | 234 |
| Blog detail | 208 |
| City detail | 175 |
| Blog category archive | 77 |
| Archive/listing | 24 |
| Company/editorial page | 16 |
| Destination detail | 15 |
| Destination tour listing | 15 |
| Travel style archive | 12 |
| Job detail | 8 |
| Account/commerce utility | 6 |
| Campaign flow | 6 |
| Lead/trust page | 3 |
| Legal/content page | 2 |
| Homepage | 1 |
| Conversion confirmation | 1 |

## HTTP Status

| Status | Count |
|---|---:|
| 200 | 796 |
| 302 | 4 |
| 401 | 1 |
| 404 | 1 |
| 500 | 1 |

## Files

- `realisticasia-url-inventory.csv`: working migration inventory.
- `realisticasia-url-inventory.json`: machine-readable inventory and source counts.
- `../../scripts/crawl-realistic-asia.mjs`: repeatable collector.

## Migration Rule

Every URL must end with one explicit decision: preserve the URL, map one-hop 301 to an equivalent page, intentionally return 410, or keep as a utility page with an indexing decision. No URL may disappear because it was absent from the current sitemap.

## Known Gaps Requiring External Data

- Google Search Console landing-page and indexing exports.
- Analytics landing pages and conversion data.
- Backlink target export.
- Server/CDN logs for URLs no longer linked internally.
- Historical XML sitemaps or legacy CMS database export.
