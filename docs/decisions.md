# Project Decisions

This file records approved decisions so future AI sessions and developers do not need to infer them again.

## Approved

### 2026-08-26 - Use WordPress

Decision: Use WordPress as the CMS.

Reason: The content team needs a familiar admin interface for long-term updates.

### 2026-08-26 - Do Not Use Elementor

Decision: Do not use Elementor or page builders for core layouts.

Reason: The website should be easier to maintain, debug, optimize, and keep consistent over time.

### 2026-08-26 - Custom Coded Theme

Decision: Build the frontend as a custom coded WordPress theme.

Reason: The site needs reusable templates, clean code, structured content, and strong control over SEO and performance.

### 2026-08-26 - Multilingual From The Start

Decision: Support at least English and Vietnamese.

Reason: Multilingual architecture affects URLs, content model, SEO metadata, theme strings, menus, and workflows.

### 2026-08-26 - Vietnamese First, English Under `/en/`

Decision: Build the first website experience in Vietnamese. The Vietnamese site should use the root URL. English should be planned from the start and live under `/en/`, unless a later SEO decision changes this.

Reason: The first build and design approval process will happen in Vietnamese, so templates, labels, CTA copy, and content workflows should be validated in Vietnamese first while keeping multilingual architecture ready.

### 2026-08-26 - Create A Visual Design Guideline

Decision: Use `docs/design-guideline.html` as the first design guideline preview.

Reason: A real HTML preview is easier to review than abstract notes and can later guide component implementation.

### 2026-08-26 - Use Sidebar Tabs For Design Guideline

Decision: Present `docs/design-guideline.html` as a design system workspace with left-side tabs and a main content panel, instead of a homepage-style scrolling presentation.

Reason: A tabbed structure makes it easier to review foundations, components, templates, copy rules, and QA rules independently before implementation.

### 2026-08-26 - Use Vietnamese-Safe Fonts

Decision: Use Noto Serif for headings and Be Vietnam Pro for body/UI copy in the design guideline.

Reason: The previous heading font did not render Vietnamese diacritics consistently, causing broken-looking words in headings and cards.

### 2026-08-26 - Expand Design Guideline Detail

Decision: Expand `docs/design-guideline.html` from a lightweight visual preview into a more practical design system draft with tokens, states, component data sources, template requirements, copy rules, responsive rules, and QA criteria.

Reason: The guideline should be detailed enough to guide WordPress theme implementation, not just communicate visual mood.

### 2026-08-27 - Install Impeccable At Project Scope

Decision: Install Impeccable in `.agents/skills/impeccable` and keep its hooks project-local in `.codex/hooks.json`.

Reason: Design review capabilities should travel with this repository and remain available across Codex conversations without changing unrelated projects or relying on a machine-global setup.

### 2026-08-27 - Use Impeccable As A Design QA Layer

Decision: Use Impeccable to audit, critique, harden, typeset, refine layout, adapt responsively, and polish coded interfaces. It does not replace the approved product, technical, or design authorities.

Authority order: `AGENTS.md` for engineering rules, `PRODUCT.md` for durable product truth, `DESIGN.md` for machine-readable visual rules, and `docs/design-guideline.html` for human visual review.

Reason: This keeps automated design advice useful without allowing a generic command to override Realistic Asia's WordPress architecture, content model, migration obligations, or approved visual direction.

### 2026-08-27 - Use Code-First Design Workflow

Decision: Store `"buildPath": "code"` in `.impeccable/config.json`.

Reason: The project will implement real coded WordPress templates and reusable components directly, then use structured visual audits and browser review to raise quality.

### 2026-08-27 - Separate Product, Design, And Visual Review Records

Decision: Maintain `PRODUCT.md`, `DESIGN.md`, and `docs/design-guideline.html` as complementary records rather than competing specifications.

Reason: Future AI sessions need a concise product contract, a portable design-token contract, and a real HTML surface for visual approval.

### 2026-08-27 - Preserve Existing URL Value During Language Migration

Decision: Keep Vietnamese-at-root and English-under-`/en/` as the working direction, but do not lock the final migration architecture until Search Console, analytics, and backlink evidence has been reviewed.

Reason: The discovered 803-URL footprint is primarily English at the root. Moving it without one-to-one evidence and redirects could cause avoidable SEO loss.

### 2026-09-02 - Confirm Vietnamese At Root, English Under `/en/`

Decision: Proceed with Vietnamese at the root URL and English under `/en/`. This supersedes the 2026-08-27 decision to hold the architecture open pending SEO evidence.

Reason: Approved by the project owner. The migration risk is accepted and mitigated by a batched cutover plus a complete content import.

Conditions attached to this approval:

- A legacy English URL is redirected only after its replacement page exists with real, equivalent content.
- Until then the legacy URL stays live and unredirected.
- No legacy URL is redirected to the homepage as a fallback.
- Track B SEO evidence still governs the order in which redirects are activated.

### 2026-09-02 - Full Scripted Content Import

Decision: Import all 617 content records from the public content API at `https://api.realisticasia.com/web` rather than migrating a manual traffic-prioritised subset.

Reason: The API was verified on 2026-09-02 as publicly accessible without authentication and returning full content, not just listings. `/tour/{id}` returns introduction HTML, per-day itineraries with descriptions and images, cities with coordinates, accommodations, gallery, and travel style. This is the same API the current Nuxt site calls to render pages for visitors.

A full import removes the largest risk of the Vietnamese-at-root decision, because every legacy URL can be given a genuine destination page instead of a thin or missing one.

Requirement: snapshot every raw API response to disk before transformation. The source API is an external dependency this project does not control.

### 2026-09-02 - No SEO Metadata Exists To Migrate

Finding, not a decision. Recorded so it is not rediscovered later.

The `seo` object returned by the source API is empty on every field: title, description, ogTitle, ogDescription, twitter_title, twitter_description, robots, and image are all blank strings.

Consequence: SEO metadata is authored scope, not migration scope. It is planned as Track G5. This confirms the template SEO gaps already recorded in `docs/site-inventory/implementation-scope.md`.

### 2026-09-02 - No Review Data Exists

Finding, not a decision.

Checked on 2026-09-02: 0 of 20 sampled tours carry a non-zero `review_count`, and `/review`, `/reviews`, `/tour/reviews`, `/testimonial`, and `/testimonials` all return 404.

Consequence: the Review CPT launches empty. Templates need genuine empty states that do not imply reviews exist, and tour pages must not emit `AggregateRating` schema. `PRODUCT.md` prohibits fabricating testimonials and ratings.

### 2026-09-02 - Restructure The Roadmap Into Parallel Tracks

Decision: Replace the linear seven-phase roadmap with nine dependency-based tracks in `docs/roadmap.md`.

Reason: Three problems with the phase structure:

1. The language URL decision was scheduled in Phase 5 but blocks Phase 1 and Phase 3.
2. Phase 4 listed 11 templates while `implementation-scope.md` requires 16 families. City detail, 175 URLs, was absent entirely.
3. Content migration was a single bullet despite being a technical workstream with extraction, media, transformation, load, SEO authoring, translation, and cutover stages.


### 2026-09-02 - No Paid Plugins: Custom Meta Boxes Instead Of ACF Pro

Decision: Build without ACF Pro and without WPML. Field management uses custom-coded meta boxes. Multilingual uses Polylang free.

Reason: Approved by the project owner to avoid licence cost.

Accepted trade-offs, recorded so they are not rediscovered as surprises:

- ACF free has no Repeater field. Day-by-day itineraries (234 tours, typically 6+ days each, with per-day title, HTML description, images, meals, and accommodations) require custom meta boxes with a custom admin UI. Estimated 3-5 days of build, plus ongoing maintenance the project owns rather than a maintained plugin.
- ACF free has no Flexible Content. Homepage and landing-page content blocks need a custom solution or a fixed structure.
- ACF free has no Gallery field. Tour galleries need custom handling.
- The content team gets a bespoke admin interface rather than a widely documented one. Onboarding and handover cost rises.
- Polylang free cannot translate theme strings through the admin. Theme strings go through `.po` files.
- Polylang free has no bulk translation interface. Translating 617 records is manual work without tooling support.

This decision supersedes the ACF Pro and WPML references in `AGENTS.md`, `PRODUCT.md`, `docs/project-brief.md`, and `docs/theme-architecture.md`. Those documents must be updated to match.

Revisit trigger: if custom meta box work exceeds the estimate, or if the content team rejects the admin UI, reprice ACF Pro against the remaining effort.

### 2026-09-02 - Booking Is A Separate Version, Deposit Model

Decision: Split delivery into three versions. Online booking ships as v2.0 using a **deposit-to-reserve** model, not full-price checkout.

Reason: Approved by the project owner.

Verified source-data position as of 2026-09-02:

- 0 of 30 sampled tours carry a price. `base_price` is 0 and `custom_price` is null throughout.
- `/book-now`, `/booking`, `/cart`, `/checkout`, `/order`, and `/orders` all return 404 on the public API.
- The live site returns 401 on `/checkout` and 302 to login on `/account/*`.

The current site has no working public booking function and no price data. v2.0 is a greenfield build.

**Why deposit rather than full checkout:** `PRODUCT.md` positions the business around tailor-made journeys where price depends on the customised itinerary. A fixed-price cart contradicts that model and would require authoring prices for 234 tours that do not have them. The deposit model keeps the consultation step, which is where the business actually adds value, and adds payment only after a quote exists.

Flow: traveller selects a tour, submits an enquiry, a consultant returns a quote, the traveller pays a deposit online to reserve.

## Version Plan

### v1.0 - Theme and content

A complete, launchable site. Conversion is the enquiry form. 16 template families, 617 imported records, redirects activated. Does not depend on booking in any way.

### v1.5 - Commercial groundwork

Mostly business decisions rather than engineering, and the real blocker for v2.0:

- Deposit policy: fixed amount, percentage, or per-tour.
- Refund and cancellation policy.
- Payment gateway selection, including which currencies and which methods Vietnamese and international travellers need.
- Quote-to-payment workflow, and who operates it.
- Whether quotes are issued in the site or by email.

Runs in parallel with v1.0. Nothing here needs the theme to be finished.

### v2.0 - Booking

Quote records, deposit payment, user accounts, order management. Built on the groundwork settled in v1.5.

## Preparation Carried In v1.0

Four items are cheap now and expensive later. They are the extent of v1.0's commercial preparation.

1. **Price and quote meta registered but hidden.** `price`, `sale_price`, `currency`, `price_type`, and `deposit_amount` are registered on the Tour CPT from the start, with no UI and no output. Adding meta later to 234 records that already carry content means a data migration.

2. **Tour stays a Tour.** Do not model Tour as a WooCommerce product, and do not build v1.0 templates on the assumption that it will become one. If v2.0 needs a purchasable entity, it creates a separate product record that references the Tour. Tour is editorial content with itineraries, cities, and accommodations; that is not a commerce product shape.

3. **CTA is a parameterised component, not a hard-coded button.** v1.0 renders an enquiry CTA. v2.0 may add a reserve action alongside it. Building the CTA region as a component that accepts its actions costs a few lines now and avoids editing every template later.

4. **Legacy commerce URLs are noindex, not 410.** `/book-now/*`, `/account/*`, and `/checkout` stay available for v2.0 to reuse. A 410 is a permanent removal and would work against the project.

Explicitly **not** done in v1.0: WooCommerce is not installed, no product structure is scaffolded, and no commerce plugin is added. Adding weight to a site that does not yet need it would work against the Core Web Vitals targets in Track H.

### 2026-09-02 - Approve Design System Before Coding Templates

Decision: `DESIGN.md` and `docs/design-guideline.html` must be approved as v1.0 before template implementation begins. Templates are then built in one continuous pass.

Reason: Approved by the project owner. Design changes discovered after implementation propagate across all 16 template families rather than staying in one token file.

### 2026-09-02 - Mirror The Legacy Site For Archival And Comparison

Decision: Capture a rendered static mirror of the current site alongside the raw JSON snapshots in Track G1.

Purpose, in priority order:

1. Insurance against the source API becoming unavailable mid-project. It is the one dependency this project does not control.
2. A stable reference for verifying content parity after import.
3. The only available source for static page content such as about-us, responsible, and meet-the-team, which have no API endpoint.

Explicit non-purpose: the mirror is **not** a reference for theme implementation. The legacy site is a Nuxt SPA whose rendered markup is non-semantic with generated class names. `docs/decisions.md` already records the equivalent judgement about the HospiCore sample. The new theme follows `DESIGN.md` and the approved design guideline, not legacy markup.

Method: the site is client-rendered, so `wget` mirroring is unreliable. Use the existing Playwright setup to render and save each page. At roughly 3 seconds per page across 803 URLs, expect around 40 minutes for a single run.


### 2026-09-02 - Design Guideline v0.9: WCAG Audit And Plan Alignment

Decision: Upgrade the guideline from v0.8 before locking v1.0, rather than approving v0.8 as-is.

Reason: A contrast audit computed against WCAG 2.1 AA found three real failures, and the guideline had drifted from `DESIGN.md` and from the decisions taken on 2026-09-02.

#### Contrast failures found and fixed

Ratios computed from the `DESIGN.md` token values:

| Pair | Ratio | Required | Resolution |
|---|---:|---|---|
| `heritage-gold` on `ivory` | 2.74 | 4.5 | Gold is never a text color. Added `heritage-gold-ink` #7a5c1f at 5.86 |
| `paper` on `heritage-gold` | 2.86 | 4.5 | Gold as a fill pairs only with `charcoal` at 5.40 |
| `border` on `ivory` | 1.45 | 3.0 | Added `border-strong` #8e8678 at 3.40, mandatory for all form controls |

The border finding mattered most: an almost invisible input outline on a site whose primary conversion is a form.

Two pairs pass only for large text and are now documented as such: `stone-muted` on `surface-muted` at 3.96, and `clay` on `clay-soft` at 3.92.

The guideline previously said gold was for "rating, award" usage. Both reasons are now void: gold fails as a text color, and the source has no review data.

#### Token drift between DESIGN.md and the guideline

The two files described the same 22 colors under different names. `DESIGN.md` used semantic names (`forest-deep`, `border`, `paper`) while the guideline used a numeric scale (`--forest-950`, `--stone-300`, `--white`). No values disagreed, but `ai-continuity.md` requires the files stay in step, and coding the theme from one would have left the other wrong.

Resolution: semantic names are canonical, because the numeric scale was actively misleading. `--stone-300` is the border color, and `--white` is a warm ivory rather than white. The guideline now defines semantic aliases over the numeric scale so its existing CSS keeps working.

#### Sections added

Aligning the guideline with decisions taken the same day:

- CTA as a parameterised component, so v2.0 can add a reserve action without editing every template.
- Review empty states: no placeholder stars, no zero-rating badge, and no `AggregateRating` schema without real reviews.
- Repeatable-group admin component: one shared implementation for itineraries, highlights, inclusions, and gallery, since the project has no ACF Pro.
- Skip-to-content link, previously absent. WCAG 2.4.1.
- Print stylesheet for tour pages. Travellers print itineraries; without it the printed page carries the mega menu and sticky CTA.
- Bilingual string-length table, since English travel copy runs 15-20 percent longer than Vietnamese.
- Dark mode recorded as a deliberate exclusion, with `color-scheme: light` required so browsers do not invert form controls.

Stale references to ACF and WPML were corrected throughout.

Verification: HTML parses with zero unclosed tags and zero nesting errors. All 12 tabs and panels intact. New content confirmed in the correct panels. File grew from 2390 to 2561 lines.

Status: Superseded by the v1.0 approval below.


### 2026-09-02 - Design System Locked As v1.0

Decision: `DESIGN.md` and `docs/design-guideline.html` are approved as design system v1.0.

Approved by the project owner on 2026-09-02, on the v0.9 content described above.

This unblocks Track F. Templates are now built in one continuous pass.

Scope of the approval:

- The 26-token color contract, including `heritage-gold-ink` and `border-strong` added during the WCAG audit.
- Semantic token names as canonical, with the guideline's numeric scale retained only as aliases.
- The typography scale, spacing scale, and radius scale as published in `DESIGN.md`.
- Component specifications across all 12 guideline tabs, including the parameterised CTA, review empty states, and the repeatable-group admin component.
- The QA rules: skip link, print stylesheet for tour pages, bilingual string lengths, and light-only color scheme.

What a v1.0 lock means in practice:

- Token values are now a contract. `scripts/build-tokens.mjs` generates the theme's CSS custom properties directly from `DESIGN.md` and fails the build if any of the 11 contract contrast pairs regress.
- Changing a token after this point means re-running the token build and re-checking every template that uses it.
- Component anatomy, variants, and states are the implementation target. Deviating in a template is a bug, not a judgement call.

Amendment path: a v1.1 is a normal, expected outcome of seeing real content in real templates. Record any change as a dated decision here, update `DESIGN.md`, re-run the token build, and note which templates were revisited. Do not amend the guideline silently.


### 2026-09-02 - Static Page Content Comes From The Mirror, Not From Invention

Finding and correction.

The first batch of Vietnamese page translations was written before the legacy
site had been mirrored. With no source to translate, the copy was composed from
the brand positioning in `PRODUCT.md`. It read plausibly and was wrong.

The mirror captured the real pages and they contain facts the invented copy had
no way to know:

- Founded in 2011 under the name **S Viet Travel**, later rebranded.
- Realistic Asia is a **destination management company**, not only a tour
  operator, which changes how the About page should describe the business.
- Offices in four countries, with street addresses.
- Named service categories including MICE and school trips.
- A 2025 sustainability commitment.

The translations were rewritten against the captured source. Every fact in the
Vietnamese now appears in the English original.

Rule going forward: **no page copy is authored from positioning alone.** If a
page exists on the legacy site, its Vietnamese version is a translation of what
is actually there. `PRODUCT.md` already forbids fabricating testimonials,
ratings, and figures; this extends the same rule to company history and
service descriptions.

This is also the concrete justification for the mirror. Its stated third
purpose was static page content with no API endpoint, and that turned out to
matter more than expected: 20 of 20 static pages captured, all carrying real
text that exists nowhere in `migration/snapshots/`.

### 2026-09-02 - Partial Itinerary Translation Is Expected

Decision: A tour may be translated one day at a time. Days without a Vietnamese
version keep the English text rather than disappearing.

Reason: The 40 highest-value tours alone come to roughly 122,000 words across
10 to 20 itinerary days each. Requiring a complete tour before any of it can go
live would stall the whole backlog.

`scripts/apply-translations.php` merges translated days onto the English rows by
day number, so a half-translated tour still renders completely.


## Working Baseline

### 2026-08-27 - Design Guideline v0.8 Awaiting Approval

Status: Superseded by v0.9 on 2026-09-02. Retained for history.

Coverage: 12 review tabs covering brand foundations, semantic color, Vietnamese-safe typography, layout, implementation-ready UI components, template matrix, Vietnamese copy, interaction, SEO/QA, media/icon rules, and WordPress field handoff. The Components tab now includes a five-part specification method, button variant/state matrix, control sizes, full form states, enquiry input inventory, mega menu/search/drawer behavior, feedback/loading/empty states, and a component-to-WordPress delivery contract. The iconography baseline contains 42 named Lucide icons across six functional groups. Typography includes Display, H1-H6, lead, body, small, caption, label, eyebrow, responsive sizing, semantic hierarchy, and content-length rules.

Verification: Checked v0.8 in a real browser at 390px and 1440px widths. All 12 tabs map to the correct panel, mobile and desktop have no page-level horizontal overflow, the mobile tab strip reveals the active item, Vietnamese encoding is clean, and the console reports no errors or warnings. `html-validate` passes. Impeccable reports only the intentional editorial heading line-height and approved ivory brand background choices.

### 2026-08-27 - Adopt Component Specification Depth, Not HospiCore Markup

Decision: Use the HospiCore sample as a completeness reference for anatomy, variants, sizes, and states, while retaining Realistic Asia's sidebar review workspace, semantic HTML, responsive implementation, accessibility, and WordPress data contracts.

Reason: The sample is useful as a visual inventory but its inline-style, non-semantic markup is not a maintainable implementation model. Realistic Asia needs component detail that can move directly into custom WordPress template parts, ACF fields, WPML content, CSS tokens, and QA acceptance criteria.

### 2026-12-30 - Standalone Realistic Asia Repository (ealistic-asia-wp)

Decision: Extract 	heme/realistic-asia/ along with its design system, docs, URL inventory, migration mirror text, and build/lint scripts into the standalone repository https://github.com/tranlehai1992/realistic-asia-wp for dedicated Phase 2 execution.

Verified baseline at handoff:
- 60 theme files (48 PHP files passing pm run lint:php, 17 root templates, 15 	emplate-parts/, 14 inc/ modules).
- Theme string translations compiled and verified (languages/en_US.po + en_US.mo via scripts/build-mo.mjs).
- Built-in enquiry form spam protection (nonce, honeypot a_website, IP-hashed transient rate limiting in inc/enquiry.php).
- Build pipeline verified (scripts/build-tokens.mjs WCAG contrast check, Sass CSS, scripts/build-js.mjs, scripts/package-theme.mjs).

## Pending

Stack items with written recommendations in docs/stack-proposal.md awaiting final confirmation before production launch:

- SEO plugin: Rank Math or Yoast (theme ships native SEO/JSON-LD in inc/seo.php in the meantime).
- Form plugin: Fluent Forms or Gravity Forms (theme ships native enquiry form + spam protection in inc/enquiry.php in the meantime).
- Hosting, MySQL staging import rehearsal, and deployment workflow.

Still open for business/product confirmation:

- Whether the /free-trip-for-two/* campaign remains active (migration/URL-DECISIONS.md).
- Whether enquiries must integrate with an external CRM.
- Translation workflow and native review ownership for Track G6 (remaining tours and blog posts).
- Fate of the numeric ID prefix in /cities/:id-:slug and /travel-blogs/:id-:slug.
- Google Search Console & GA4 access for Track B priority ranking before production cutover.
