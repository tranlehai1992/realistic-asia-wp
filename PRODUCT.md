# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

- WordPress is the CMS.
- The frontend is a custom coded WordPress theme; Elementor and other page builders are not used for core layouts.
- Custom-coded meta boxes provide structured content fields. ACF Pro is not used.
- Polylang provides Vietnamese and English content management. WPML is not used.
- The SEO plugin, form plugin, theme starter, hosting, and deployment workflow remain open decisions.

## Users

- Prospective travelers researching private, tailor-made journeys in Asia, including couples, families, luxury travelers, culture and food travelers, and slow-travel guests.
- Vietnamese-speaking stakeholders and travelers reviewing the first implementation.
- International travelers who will use the English version.
- Travel partners who need to understand destinations, tours, and experiences.
- Internal content and marketing teams who maintain destinations, tours, experiences, reviews, projects, and editorial content in WordPress.

## Product Purpose

Rebuild Realistic Asia as a maintainable, multilingual, SEO-ready travel website. The product should help travelers understand the brand and its destinations, find suitable journeys, and submit a tailor-made trip enquiry through a clear conversion path. Success also means the internal team can update structured content without editing templates or depending on a page builder.

The rebuild is an evolution of the current public website, not a scope-reduction exercise. Existing useful content and URL equity must be preserved, improved, or explicitly migrated.

## Positioning

Realistic Asia presents itself as a local Asia travel expert creating personal, authentic, responsible, and memorable journeys. The experience should distinguish tailored advice and local knowledge from generic mass-market tour catalogues.

## Operating Context

- Vietnamese is the first language used to build, review, and approve templates, labels, calls to action, and content workflows.
- English is required from the start as the next public language.
- WordPress editors manage structured entries and relationships; the custom theme controls layout and presentation.
- Primary conversions are tailor-made journey requests, consultation enquiries, WhatsApp clicks, phone calls, email contacts, and newsletter signups. Online booking is planned as v2.0 using a deposit-to-reserve model, where a consultant quotes before any payment. See the 2026-09-02 version plan in `docs/decisions.md`.
- The current URL inventory and migration notes are working inputs for information architecture and SEO migration.

## Capabilities and Constraints

- Required content domains include destinations, tours, experiences, travel styles, reviews, blog posts, responsible travel projects, FAQs, and enquiries.
- Content must be driven by WordPress post types, taxonomies, registered custom fields, menus, widgets, or options. Tour, destination, experience, review, and blog content must not be hard-coded into templates.
- Templates and components must be reusable, responsive, multilingual-ready, accessible, and SEO-aware.
- The working language URL direction is Vietnamese at the root and English under `/en/`. This is not SEO-final: the current 803-URL public footprint is primarily English at the root, so the language URL architecture must be validated with Search Console, analytics, and backlink evidence before migration is locked.
- Every discovered legacy URL must receive an explicit outcome: preserve, one-hop 301, intentional 410, or utility/noindex. Do not silently drop URLs or redirect unrelated content to the homepage.

## Brand Commitments

- Brand name: Realistic Asia.
- Voice and experience: premium, calm, human, warm, local, trustworthy, image-led, and conversion-focused.
- Vietnamese must render naturally and correctly, including full diacritics.
- The first implementation and design review use Vietnamese copy. English must be anticipated in component sizing and content structure.
- Real destination and journey imagery should carry the experience; avoid generic page-builder composition and decorative clutter.

## Evidence on Hand

- Product and technical context: `AGENTS.md` and `docs/project-brief.md`.
- Structured content plan: `docs/content-model.md`.
- Theme direction: `docs/theme-architecture.md`.
- Human-reviewable visual system draft: `docs/design-guideline.html`.
- Public-web inventory: `docs/site-inventory/realisticasia-url-inventory.csv` and `docs/site-inventory/realisticasia-url-inventory.json`.
- Migration scope and SEO risks: `docs/site-inventory/implementation-scope.md`.
- Current baseline contains 803 discovered concrete URLs, but complete coverage still requires Search Console, analytics, backlink, server-log, CMS, and historical redirect data.
- Do not fabricate testimonials, ratings, impact figures, awards, partner claims, or business metrics that are not present in approved source content.

## Product Principles

1. Preserve value before redesigning structure.
2. Make content editable without making layouts arbitrary.
3. Build and validate in Vietnamese while designing every contract for multilingual expansion.
4. Turn local expertise into clear evidence and useful travel decisions.
5. Keep enquiry paths visible, relevant, and respectful of the research journey.

## Accessibility & Inclusion

- Provide semantic heading structure, keyboard access, visible focus states, form labels, sufficient contrast, meaningful alternative text, and responsive layouts.
- Components must tolerate longer Vietnamese and English content without clipping or overlap.
- A formal WCAG conformance target remains to be approved; accessibility basics are required regardless.
