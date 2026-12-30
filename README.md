# Realistic Asia — Custom WordPress Theme

Custom-coded, data-driven WordPress theme for [realisticasia.com](https://realisticasia.com/) (Vietnamese primary at `/`, English via Polylang Free at `/en/`). No page builders (Elementor) and no ACF Pro.

## Repository Structure

- `theme/realistic-asia/` — Custom WordPress theme (17 root templates, 15 template-parts, 14 `inc/` modules, SCSS/JS sources, Polylang `en_US.po/.mo`).
- `PRODUCT.md` & `DESIGN.md` — Product truth and machine-readable design system tokens.
- `AGENTS.md` & `HANDOVER.md` — Engineering rules, AI continuity guide, and local development handover.
- `docs/` — Visual design guideline (`docs/design-guideline.html`), architectural decisions, content model, roadmap, and URL inventory (`docs/site-inventory/`).
- `migration/` — URL migration decisions, translation tables, glossary, and extracted legacy mirror text.
- `scripts/` — Build pipeline (`build-tokens.mjs`, `build-js.mjs`, `build-mo.mjs`), PHP lint (`lint-php.mjs`), packaging (`package-theme.mjs`), and migration helpers.

## Quick Commands

```bash
npm install
npm run build        # Build design tokens, compressed CSS, and minified JS
npm run lint:php     # Lint all PHP templates and modules
npm run lang:check   # Verify .po / .mo translation parity
npm run package      # Build installable theme zip in dist/
```
