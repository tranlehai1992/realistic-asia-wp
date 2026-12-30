# Realistic Asia Website

## AI Handoff — Read First

Before starting any task in a new session or environment, read these files in order:

1. `HANDOVER.md` — current build status, local setup, exact commands, and remaining priorities.
2. `docs/ai-continuity.md` — source-of-truth authority order and update rules.
3. `docs/roadmap.md` — track-by-track status snapshot and remaining work.
4. `PRODUCT.md` — durable product truth (positioning, constraints, non-fabrication rules).
5. `DESIGN.md` & `docs/design-guideline.html` — approved v1.0 design tokens and visual review surface.
6. `docs/decisions.md` — approved architectural, multilingual, and migration decisions.

## Project Context

This repository is for rebuilding the Realistic Asia website (`https://realisticasia.com/`) as a maintainable WordPress project.

The site uses WordPress as the CMS and a custom-coded theme (`theme/realistic-asia/`) for the frontend. Do not use Elementor or other page builders for core layouts.

## Core Decisions

- WordPress is the content management system.
- The frontend is a custom-coded WordPress theme (`theme/realistic-asia/`).
- Structured fields use custom-coded meta boxes registered centrally in `theme/realistic-asia/inc/fields.php`. ACF Pro is not used; see the 2026-09-02 decision in `docs/decisions.md`.
- Multilingual content uses Polylang Free. WPML is not used.
- Vietnamese is the primary language and lives at the root URL (`/`).
- English lives under `/en/`.
- Content must be driven by custom post types, taxonomies, custom meta box fields, menus, widgets, or WordPress options.
- Do not hard-code tour, destination, experience, review, or blog content in templates.
- Never fabricate reviews, ratings, prices, or company claims (`PRODUCT.md`).

## Expected Content Types

- Destination (`ra_destination`)
- City (`ra_city`)
- Tour (`ra_tour`)
- Experience (`ra_experience`)
- Responsible Travel Project (`ra_project`)
- Job (`ra_job`)
- Review (`ra_review`)
- Enquiry (`ra_enquiry`, private)
- Blog Post (`post`)
- Taxonomies: Travel Style, Destination/Region links, Duration, Blog Categories, FAQ support

## Design Direction

Use a premium editorial travel style: warm, local, trustworthy, image-led, and conversion-focused. The primary copy, labels, CTA text, and component previews are written in Vietnamese first, with English translated via `theme/realistic-asia/languages/en_US.po`.

Reference `DESIGN.md` (locked v1.0 tokens) and `docs/design-guideline.html` before building or modifying UI.

Approved design system:

- Primary color: deep forest green (`#1c4234`).
- Accent color: warm clay / terracotta (`#b55d3d`).
- Background: ivory / warm white (`#faf7f2`).
- Text: charcoal.
- Heading font: Vietnamese-safe editorial serif (`Noto Serif`).
- Body font: Vietnamese-safe clean sans-serif (`Be Vietnam Pro`).
- Radius: 6–8px.
- Avoid nested cards, generic page-builder layouts, and decorative clutter.

## Coding Rules

- Keep templates reusable and data-driven.
- Prefer `get_template_part()` for repeated UI.
- Escape dynamic output with `esc_html()`, `esc_url()`, `esc_attr()`, or `wp_kses_post()` as appropriate.
- Use `wp_get_attachment_image()` for WordPress-managed images.
- Use translation functions for all theme strings: `__()`, `_e()`, `esc_html__()`, `esc_attr__()`, with text domain `'realistic-asia'`.
- Keep all custom post type and taxonomy registrations centralized (`inc/post-types/register.php`, `inc/taxonomies.php`).
- Keep custom meta box and field definitions centralized and documented in `inc/fields.php`, not scattered across templates.
- Keep CSS and JS organized through the build pipeline (`npm run build`).

## Impeccable Workflow

- Workflow configuration is stored code-first in `.impeccable/config.json`.
- Use Impeccable (if available in the session) for design audit and refinement (`audit`, `critique`, `harden`, `typeset`, `layout`, `adapt`, `polish`) after understanding the incumbent design system.
- Treat `colorize`, `bolder`, and `overdrive` as deliberate creative changes requiring alignment with the approved design direction.
- Impeccable must not override these engineering rules, `PRODUCT.md`, WordPress content ownership, multilingual requirements, URL migration evidence, or approved design decisions.

## Quality Bar

Before considering work complete:

- Check responsive behavior (`390px`, `768px`, `1440px`).
- Check that dynamic content can be edited from WordPress.
- Check multilingual readiness (`/` Vietnamese and `/en/` English; run `npm run lang:check`).
- Check accessibility basics: labels, focus states, WCAG contrast (enforced by `npm run tokens`), alt text.
- Check SEO basics: one H1, title/meta support, breadcrumb, JSON-LD schema where relevant.
- Run `npm run build` and `npm run lint:php`.
