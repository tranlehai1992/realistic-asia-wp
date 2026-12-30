# Outstanding URL Decisions

Generated 2026-09-02 after the first full import.

**782 of 803 legacy URLs (97%) now resolve** to a real destination: a live page
or a one-hop 301 that lands on genuine content.

The 21 below cannot be decided from the code. Each needs a business answer, and
until one is given they return an honest 404 rather than being redirected to the
homepage, which the migration rules forbid.

## Group 1 - Commerce and account routes (6)

```
/account
/account/orders
/account/update
/checkout
/register
/review
```

These belong to the **v2.0 booking project**. The legacy site already returned
401 or a login redirect for all of them, so they were never publicly indexable.

**Recommended:** serve `noindex` and leave them 404 until v2.0 ships, then reuse
the paths. Already covered by `ra_noindex_utility_routes()` in `inc/seo.php`.

**Needs:** confirmation that no external site links to these.

## Group 2 - Campaign flow (6)

```
/free-trip-for-two
/free-trip-for-two/almost-done
/free-trip-for-two/select-a-tour
/free-trip-for-two/thank-you
/free-trip-for-two/treasure-hunt
/free-trip-for-two/treasure-hunt-successfully
```

**Needs a decision:** is the campaign still running?

- Still active: build the flow as a page template in Track F5.
- Finished: intentional 410, which tells search engines the page is gone
  deliberately rather than broken.

Do not leave these as plain 404s indefinitely; 410 is the honest signal.

## Group 3 - Empty blog categories (6)

```
/travel-blogs/category/18-bhutan
/travel-blogs/category/21-family
/travel-blogs/category/27-romantic
/travel-blogs/category/28-wellness
/travel-blogs/category/29-luxury
/travel-blogs/category/30-mice
```

These categories exist in the source taxonomy but contain no posts, so no
WordPress term was created and the redirect has nothing to point at.

**Recommended:** intentional 410. An empty category archive is a thin page and
the implementation scope already calls for noindexing thin categories.

**Alternative:** if these represent planned content, create the terms and
redirect once posts exist.

## Group 4 - Miscellaneous (3)

```
/enquiry-successfully     Form success state; rebuild in Track F4 as a real page
/job/apply                Application form; part of the Track F5 jobs template
/the-luxury-tour-of-cambodia   A single tour slug with no match in the source data
```

The Cambodia tour is worth a manual check: it may have been unpublished in the
legacy CMS, in which case the decision is 410 or a redirect to the nearest
equivalent Cambodia itinerary.

## How to re-check

```bash
node scripts/check-redirects.mjs
```

Writes the current unresolved list to `migration/unresolved-urls.txt`.

## Before launch

Track B (Search Console, GA4, backlinks) must confirm that none of these 21 URLs
carries meaningful traffic or inbound links. A URL with backlinks scheduled for
410 should be reconsidered.
