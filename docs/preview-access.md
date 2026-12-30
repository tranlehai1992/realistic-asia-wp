# Preview Access

A public preview of the local build, served through a Cloudflare quick tunnel.

Originally ngrok. Changed because its free plan shows an `ERR_NGROK_6024`
interstitial to every visitor whose browser does not send a custom header. On a
phone that warning page loads instead of the site, which is what an unstyled
screenshot during review turned out to be.

## URL and credentials

```
https://needed-contracting-cleaner-nominations.trycloudflare.com
user: tranhai
pass: xemthu2026
```

The URL changes every time the tunnel restarts. Re-run the command below and
share the new one.

## What a reviewer sees

An orange banner across the top of every page: **BẢN XEM THỬ — Nội dung đang
được rà soát, gồm N bản ghi mẫu. Không phải website chính thức.**

That is deliberate. The build contains unreviewed Vietnamese translations and
labelled demo content, and no one should mistake it for the live site.

## Protections

All of these live in `theme/realistic-asia/inc/staging.php` and switch on
automatically for any host that is not localhost and not realisticasia.com.

| Protection | Effect |
|---|---|
| Basic Auth in the theme | Nothing is reachable without the password |
| `robots.txt` | `Disallow: /` for every crawler |
| `noindex,nofollow,noarchive,nosnippet` | On every page |
| Preview banner | Always visible, cannot be dismissed |
| Demo records | Carry their own DEMO badge and are individually noindexed |

The indexing protections matter beyond tidiness: the preview holds Realistic
Asia's own English content, and letting a search engine index it on another
host would put the preview in competition with the live site.

Cloudflare quick tunnels provide no authentication of their own, so the
password gate lives in the application and reads `RA_PREVIEW_USER` and
`RA_PREVIEW_PASS` from `wp-config.php`.

## Starting it

Two processes, in this order.

```bash
# 1. WordPress, bound to all interfaces so the tunnel can reach it.
cd /c/wp-local/wordpress
php -S 0.0.0.0:8080 -t . router.php

# 2. The tunnel, in a second terminal.
/c/cloudflared/cloudflared.exe tunnel --url http://localhost:8080
```

The public URL appears in cloudflared's output.

`router.php` exists because `php -S` serves only files that are on disk, so
`robots.txt` and `favicon.ico` would 404 instead of reaching WordPress, which
generates them.

## Host handling

`wp-config.php` derives `WP_HOME` and `WP_SITEURL` from the incoming request
rather than hard-coding localhost, so links and assets follow whichever
hostname the visitor arrived on. It also honours `X-Forwarded-Proto`, since the
tunnel terminates TLS before the request reaches PHP.

Production must set both constants to the real domain instead. Trusting a
forwarded host is fine for a password-protected preview and not fine for a
public site.

## Reading the translations

```
/duyet-ban-dich/
```

Every Vietnamese translation beside its English original, ordered tours first,
then destinations, then pages. Tours show how much of their itinerary is
translated. The page is staging-only and noindexed; remove
`inc/translation-review.php` once the copy is approved.

## Limits

- Only alive while both processes are running on this machine.
- SQLite and the single-threaded PHP server: fine for a handful of reviewers,
  not for load testing.
- The quick tunnel URL changes on every restart.

## Before this becomes production

1. Remove the demo content: `RA_PURGE_DEMO=1 wp eval-file scripts/seed-demo.php`
2. Get the 33 Vietnamese translations reviewed by a native speaker.
3. Move to MySQL and rehearse the import there.
4. Set `WP_HOME` and `WP_SITEURL` to the real domain.
5. Delete `inc/staging.php` and `inc/translation-review.php`, or define
   `RA_FORCE_PRODUCTION`.
