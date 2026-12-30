# Theme Architecture

This document describes the planned custom WordPress theme architecture.

## Theme Direction

The theme should be coded, reusable, and content-driven. WordPress manages data. The theme manages presentation.

Do not use Elementor or page builders for core layouts.

## Candidate Stack

Preferred direction:

- Custom WordPress theme
- Custom-coded meta boxes for structured fields, no ACF
- Polylang free for multilingual
- Rank Math or Yoast SEO
- Fluent Forms or Gravity Forms
- SCSS or Tailwind
- Vite or another lightweight build pipeline

The no-ACF decision is recorded on 2026-09-02 in `docs/decisions.md`, together with its accepted trade-offs.

Optional starter:

- Bedrock + Sage if the team wants a modern Composer-based WordPress workflow.
- Plain custom theme if the team wants fewer dependencies.

## Suggested Theme Structure

```text
realistic-asia/
├─ assets/
│  ├─ src/
│  │  ├─ scss/
│  │  ├─ js/
│  │  └─ images/
│  └─ dist/
├─ inc/
│  ├─ setup.php
│  ├─ enqueue.php
│  ├─ cpt.php
│  ├─ taxonomies.php
│  ├─ fields.php
│  ├─ meta-boxes/
│  ├─ helpers.php
│  └─ schema.php
├─ template-parts/
│  ├─ navigation/
│  ├─ sections/
│  ├─ cards/
│  ├─ forms/
│  └─ global/
├─ page-templates/
├─ front-page.php
├─ archive-tour.php
├─ single-tour.php
├─ archive-destination.php
├─ single-destination.php
├─ archive-experience.php
├─ single-experience.php
├─ header.php
├─ footer.php
├─ functions.php
└─ style.css
```

## Template Principles

- Keep business content out of template files.
- Keep repeated UI in reusable template parts.
- Use registered custom fields for structured content blocks.
- Use WordPress image functions for responsive images.
- Use translation functions for all theme strings.
- Keep query logic simple and reset post data after custom queries.

## Custom Field Layer

Without ACF, the theme owns its field layer. Keep it disciplined or it becomes the least maintainable part of the project.

- Register every field definition in one place. Templates read fields, they never define them.
- Build one reusable repeatable-group meta box rather than a bespoke UI per content type. Itineraries, highlights, inclusions, and gallery items all share the same shape: an ordered list of records.
- Sanitise on save and escape on output. There is no plugin doing this for you.
- Namespace every meta key so a future migration to a field plugin stays possible.
- Use `register_post_meta()` with a schema so fields work with the REST API, which the import in Track G4 depends on.
- Document each field group. This replaces what an ACF export would have provided.

## Component Principles

Planned reusable components:

- Header
- Footer
- Mega menu
- Language switcher
- Breadcrumb
- Hero
- CTA band
- Destination card
- Tour card
- Experience card
- Blog card
- Review card
- FAQ accordion
- Enquiry form placement

