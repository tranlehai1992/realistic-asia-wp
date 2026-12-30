# Local Development

Verified working on 2026-09-02. Toolchain re-provisioned on a second machine on 2026-09-10.

## Toolchain

Everything below installs **without administrator rights**, which matters: the original session lost Docker and WSL2 to exactly that constraint, and the machine set up on 2026-09-10 had no admin either.

| Tool | Version | Location |
|---|---|---|
| Node.js | 24.19.0 LTS | winget portable, under `%LOCALAPPDATA%\Microsoft\WinGet\Packages\` |
| npm | 11.17.0 | ships with Node |
| PHP | 8.3.33 | `C:\php83` |
| Git | 2.55.0 | PortableGit in `%LOCALAPPDATA%\Programs\Git` |

```powershell
# Node - winget's package is a zip, so --scope user needs no elevation
winget install --id OpenJS.NodeJS.LTS --scope user --silent `
  --accept-source-agreements --accept-package-agreements

# PHP - see the step below; winget's PHP.PHP.8.3 pins a patch version that
# php.net has already removed from its CDN, so it 404s. Fetch the zip instead.

# Git - Git.Git runs an installer that demands elevation. PortableGit is the
# same build as a self-extracting archive, and it carries bash, which the
# WordPress setup steps further down assume.
```

Two gotchas cost real time on 2026-09-10, both worth knowing before repeating this:

- **PHP's `php.ini` extension lines are not uniformly formatted.** Most read `;extension=curl`, but `exif` reads `;extension=exif      ; Must be after mbstring as it depends on it`. A regex anchored to end-of-line silently skips it, and WordPress then loses image orientation handling. Verify with `php -m`, do not trust the edit.
- **npm runs scripts through `cmd.exe` on Windows, where single quotes do not quote.** A `bash -c '...'` npm script therefore has its pipes eaten by cmd and fails before doing any work. Project scripts are Node, not shell, for this reason.

## What runs where

| Piece | Location | Notes |
|---|---|---|
| WordPress | `C:\wp-local\wordpress` | Outside the repo; disposable |
| Theme | `theme/realistic-asia` in this repo | Junctioned into WordPress |
| Database | SQLite file in `wp-content/database/` | No MySQL server needed |
| PHP | `C:\php83` | 8.3.33 NTS, on the user PATH |
| WP-CLI | `C:\wp-local\wp-cli.phar` | 2.12.0 |

The theme directory is a **junction**, not a copy. Editing a file in this repo changes the running site immediately.

## Why SQLite instead of Docker

Docker Desktop and WSL2 both need administrator rights, which the working session did not have. WordPress ships an official SQLite integration plugin, so the stack runs with PHP alone.

Trade-off: SQLite is not what production runs. Anything touching SQL directly must be checked against MySQL before launch. Ordinary theme work is unaffected because it goes through the WordPress data API.

## First-time setup

```bash
# 1. PHP 8.3 (no admin rights needed)
#    https://windows.php.net/downloads/releases/ lists only the current patch
#    of each branch; older ones move to /downloads/releases/archives/.
#    Extract to C:\php83, copy php.ini-development to php.ini, set
#    extension_dir = "C:\php83\ext", then enable:
#    mbstring, curl, openssl, mysqli, pdo_mysql, pdo_sqlite, sqlite3,
#    zip, gd, intl, fileinfo, exif
#    Confirm with `php -m` rather than assuming the edit took.
#    Either build works for CLI and `php -S`; 2026-09-10 used the thread-safe
#    php-8.3.33-Win32-vs16-x64.zip.

# 2. WordPress plus the SQLite drop-in
mkdir -p /c/wp-local && cd /c/wp-local
curl -sSL -o wp.zip https://wordpress.org/latest.zip && unzip -q wp.zip
curl -sSL -o sqlite.zip https://downloads.wordpress.org/plugin/sqlite-database-integration.zip
unzip -q sqlite.zip -d wordpress/wp-content/plugins/
cp wordpress/wp-content/plugins/sqlite-database-integration/db.copy wordpress/wp-content/db.php
sed -i "s|{SQLITE_IMPLEMENTATION_FOLDER_PATH}||; s|{SQLITE_PLUGIN}|sqlite-database-integration/load.php|" wordpress/wp-content/db.php

# 3. WP-CLI
curl -sSL -o wp-cli.phar https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar

# 4. Install
cd wordpress
php ../wp-cli.phar core install --url=http://localhost:8080 \
  --title="Realistic Asia (Local)" --admin_user=admin --admin_password=admin \
  --admin_email=you@example.com --skip-email

# 5. Link the theme (junction works across drives without admin rights)
#    Substitute the repo path on this machine; it has already moved once.
cmd //c mklink /J "C:\wp-local\wordpress\wp-content\themes\realistic-asia" \
  "<repo>\theme\realistic-asia"
php ../wp-cli.phar theme activate realistic-asia
```

## Daily use

```bash
# Start the site
cd /c/wp-local/wordpress && php -S localhost:8080 -t .
# http://localhost:8080  ·  admin / admin

# Lint every PHP file before committing (all themes, or one with --theme=<slug>)
npm run lint:php

# Rebuild CSS tokens after editing DESIGN.md
node scripts/build-tokens.mjs
```

`php -S` is single-threaded. A page that loads its own URL will hang; use two terminals if that comes up.

## Token build

`scripts/build-tokens.mjs` generates `_tokens.scss` from a design file's front matter and **fails the build if any of the declared contrast pairs regress**. This is what stops the WCAG failures found on 2026-09-02 from coming back silently.

The repo carries more than one brand, so the script takes the design source and the output directory from `themes.json` rather than assuming Realistic Asia:

```
$ node scripts/build-tokens.mjs                  # themes.json "default"
$ node scripts/build-tokens.mjs --theme=<slug>   # any registered theme

Tokens written to theme/realistic-asia/assets/src/scss/_tokens.scss
  theme: realistic-asia, source: DESIGN.md
  27 colors, 8 spacing, 4 rounded, 18 typography
  12 contrast pairs verified
```

Each design file declares its own `contrast:` pairs in front matter, because the pairs name brand tokens and no two brands share a palette. A design file with no `contrast:` block is a build error, not a build that skips the check.

Never edit `_tokens.scss` by hand; change the design file and re-run.

## Reset

The WordPress install is disposable. Nothing in `C:\wp-local` is tracked by git.

```bash
cd /c/wp-local/wordpress
php ../wp-cli.phar db reset --yes
php ../wp-cli.phar core install --url=http://localhost:8080 --title="Realistic Asia (Local)" \
  --admin_user=admin --admin_password=admin --admin_email=you@example.com --skip-email
php ../wp-cli.phar theme activate realistic-asia
```

## Before launch

SQLite is a development convenience. Staging and production run MySQL, and the Track G4 import must be rehearsed there before launch.
