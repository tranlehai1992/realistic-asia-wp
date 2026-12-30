# Realistic Asia Website

## Project Context

This repository is for rebuilding the Realistic Asia website as a maintainable WordPress project.

The site should use WordPress as the CMS and a custom coded theme for the frontend. Do not use Elementor or other page builders for core layouts.

## Core Decisions

- WordPress is the content management system.
- The frontend is a custom coded WordPress theme.
- Structured fields use custom-coded meta boxes. ACF Pro is not used; see the 2026-09-02 decision in `docs/decisions.md`.
- Multilingual content uses Polylang free. WPML is not used.
- Vietnamese is the first build language and the primary language for the initial website implementation.
- English remains a required multilingual target and should be planned from the start.
- The initial Vietnamese site should live at the root URL.
- English should live under `/en/` unless a later SEO decision changes this.
- Content must be driven by custom post types, taxonomies, ACF fields, menus, widgets, or WordPress options.
- Do not hard-code tour, destination, experience, review, or blog content in templates.

## Expected Content Types

- Destination
- Tour
- Experience
- Travel Style
- Review
- Blog Post
- Responsible Travel Project
- FAQ
- Enquiry

## Design Direction

Use a premium editorial travel style: warm, local, trustworthy, image-led, and conversion-focused. The initial copy, labels, CTA text, and component previews should be written in Vietnamese first.

Reference the visual preview in `docs/design-guideline.html` before building UI.

Use `PRODUCT.md` for durable product truth and `DESIGN.md` for machine-readable visual rules. The HTML guideline remains the human-reviewable visual surface; check `docs/decisions.md` for its current approval status.

Preferred design system:

- Primary color: deep forest green.
- Accent color: warm clay / terracotta.
- Background: ivory / warm white.
- Text: charcoal.
- Heading font direction: Vietnamese-safe editorial serif, currently Noto Serif.
- Body font direction: Vietnamese-safe clean sans-serif, currently Be Vietnam Pro.
- Radius: 6-8px.
- Avoid nested cards, generic page-builder layouts, and decorative clutter.

## Coding Rules

- Keep templates reusable and data-driven.
- Prefer `get_template_part()` or the chosen theme component pattern for repeated UI.
- Escape dynamic output with `esc_html()`, `esc_url()`, `esc_attr()`, or `wp_kses_post()` as appropriate.
- Use `wp_get_attachment_image()` for WordPress-managed images.
- Use translation functions for all theme strings: `__()`, `_e()`, `esc_html__()`, `esc_attr__()`.
- Keep all custom post type and taxonomy registrations centralized.
- Keep custom meta box and field definitions centralized and documented. Registration lives in `inc/fields.php`, not scattered across templates.
- Keep CSS and JS organized through the theme build pipeline.

## Impeccable Workflow

- Impeccable is installed project-locally in `.agents/skills/impeccable` with Codex hooks in `.codex/hooks.json`.
- The stored workflow is code-first in `.impeccable/config.json`.
- Use Impeccable for design audit and refinement after understanding the task and the incumbent design system.
- Prefer scoped commands such as audit, critique, harden, typeset, layout, adapt, and polish.
- Treat colorize, bolder, and overdrive as deliberate creative changes that require alignment with the approved design direction.
- Impeccable must not override these engineering rules, `PRODUCT.md`, WordPress content ownership, multilingual requirements, URL migration evidence, or approved design decisions.

## Quality Bar

Before considering work complete:

- Check responsive behavior.
- Check that dynamic content can be edited from WordPress.
- Check multilingual readiness.
- Check accessibility basics: labels, focus states, contrast, alt text.
- Check SEO basics: one H1, title/meta support, breadcrumb, schema where relevant.
- Run available lint/build/test commands if the project has them.
