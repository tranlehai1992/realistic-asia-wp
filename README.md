# Realistic Asia — Custom WordPress Theme

Custom-coded, data-driven WordPress theme for [realisticasia.com](https://realisticasia.com/) — Vietnamese primary at `/`, English under `/en/` via Polylang Free. Built without Elementor/page builders and without ACF Pro or WPML.

## AI Handoff — Start Here

If you are an AI assistant taking over this repository in a new session, read these files first:

1. [`AGENTS.md`](AGENTS.md) — engineering, WordPress, i18n, and design rules
2. [`HANDOVER.md`](HANDOVER.md) — current implementation state, setup, commands, and next priorities
3. [`docs/ai-continuity.md`](docs/ai-continuity.md) — source-of-truth order and starter prompt
4. [`docs/roadmap.md`](docs/roadmap.md) — track-by-track status (A–I)
5. [`PRODUCT.md`](PRODUCT.md), [`DESIGN.md`](DESIGN.md), and [`docs/decisions.md`](docs/decisions.md)

## Current Baseline (`2026-12-30`)

- **Theme (`theme/realistic-asia/`):** 60 files (`48` PHP files — `17` root templates, `15` `template-parts/`, `14` `inc/` modules, `1` page template).
- **Design system:** Locked v1.0 in `DESIGN.md` & `docs/design-guideline.html` (`Noto Serif` + `Be Vietnam Pro`, forest green `#1c4234`, warm clay `#b55d3d`, ivory `#faf7f2`, 12 WCAG contrast pairs enforced at build time).
- **Custom fields & forms:** Centralized custom meta boxes (`inc/fields.php` + reusable repeatable-group editor) and native enquiry form with nonce, honeypot, and IP rate-limit spam protection (`inc/enquiry.php`).
- **Multilingual & SEO:** Polylang Free (`/` VI, `/en/` EN), compiled `en_US.po/.mo` (`100%` synced), JSON-LD + Open Graph (`inc/seo.php`), and `781/803` (`97%`) legacy URL redirect coverage (`inc/redirects.php`).

## Repository Structure

```text
realistic-asia-wp/
├─ theme/realistic-asia/     # Custom-coded WordPress theme (60 files)
├─ docs/                     # Design guideline, architecture, content model, roadmap, URL inventory
├─ migration/                # URL decisions, glossary, content ranking, VI translation batches, mirror text
├─ scripts/                  # Build pipeline (tokens, CSS, JS, .mo), PHP lint, packager, import & QA tools
├─ AGENTS.md                 # Mandatory AI & engineering rules
├─ HANDOVER.md               # Current status, local setup & next-step priorities
├─ PRODUCT.md                # Product contract & non-fabrication rules
├─ DESIGN.md                 # Machine-readable v1.0 design tokens & contrast checks
├─ themes.json               # Theme registry used by build/lint/package scripts
└─ package.json              # Node scripts (sass, playwright-core)
```

## Quick Commands

```bash
npm install          # Install sass & playwright-core
npm run build        # Build tokens (with WCAG contrast check), compressed CSS, and minified JS
npm run lint:php     # PHP syntax lint across all theme PHP files
npm run lang:ra      # Recompile theme/realistic-asia/languages/en_US.mo from .po
npm run lang:check   # Verify .po and .mo stay in sync
npm run package      # Create installable theme zip under dist/
```
