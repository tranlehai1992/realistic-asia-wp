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

### 2026-09-10 - The Repository Carries More Than One Brand

Decision: The repo hosts a second, unrelated website alongside Realistic Asia — TripADeal, stated by the project owner to be a client engagement. Each brand owns a directory under `theme/`, its own design contract, and its own content model. Nothing about Realistic Asia's content, palette, or copy is inherited by another brand.

The two brands sell in opposite ways, and the content models diverge accordingly: Realistic Asia is enquiry-led with no published price, TripADeal is fixed-price packages booked online. Draft model in `docs/tripadeal/content-model.md`.

What is shared is tooling, not brand: the token build, the SCSS pipeline, the repeatable-group meta box pattern, the escaping and translation rules in `AGENTS.md`, and the QA scripts.

Consequence for the token build: `scripts/build-tokens.mjs` no longer hard-codes `DESIGN.md` or `theme/realistic-asia/`. Both come from `themes.json`, and the script takes `--theme=<slug>`.

Consequence for the contrast contract: the 12 pairs previously hard-coded in the script named Realistic Asia tokens (`forest`, `clay`, `ivory`), which no other brand has. Each design file now declares its own `contrast:` block in front matter. A design file with no contrast block fails the build rather than skipping the check, and a pair with a non-numeric `min` or a non-hex color is rejected instead of silently passing — both would have compared against `NaN` and waved the pair through.

Reason: adding a second brand by copying the first is how two codebases start drifting under one repo. Making the brand-specific parts declarative keeps one pipeline honest for both.

### 2026-09-10 - We Rebuild The Whole Platform; The Salesforce Portal Is A Requirements Reference

Scope was clarified in steps over the day. The settled understanding, confirmed by the project owner:

**We build all of it** — the public website, the website admin, the commerce data layer (deals, departures, price, inventory, orders, customers), and a merchant/supplier reporting capability equivalent to the existing one. The existing Salesforce merchant portal (`tripadeal.my.site.com/TADMerchantPortal`) is a **reference for requirements**, not a system we keep and integrate with. It is a supplier-facing reporting surface; see `docs/tripadeal/portal-findings.md`.

Ownership within our own build:

- **Our commerce data layer is the source of truth** for price, inventory, departures, orders and customers. It is where row-locking, transactions and PCI handling live — not WordPress, which has none of that discipline.
- **WordPress owns the website and its admin**: editorial content, presentation, SEO, URLs and merchandising, plus a read copy of the deal data it renders and filters.
- **The merchant reporting portal is ours too**, reading from the commerce data layer.

Bookings and payment write to the commerce layer, never to WordPress.

(An intermediate draft of this entry had Salesforce staying as the source of truth with WordPress integrating into it. That was based on a since-retracted description of the portal as live order management; it does not reflect the decision.)

Consequence: the first blocking dependency is the **data contract between our commerce layer and WordPress** — what WordPress reads, in what shape, how fresh, and how it degrades when the sync is down. Because both sides are ours, it is defined rather than discovered, and it lets the website and the commerce layer be built in parallel. `admin-recon` on the Salesforce portal informs the requirements — the entities, fields and merchant workflow to reproduce — not an integration API. Draft model in `docs/tripadeal/content-model.md`.

### 2026-09-10 - The Commerce-to-WordPress Data Contract Is Agreed

Decision: all six open questions in `docs/tripadeal/data-contract.md` are settled as recommended.

1. **Price arrives resolved.** The commerce layer computes the component roll-up and sends one number; WordPress never does the arithmetic. Two systems doing the same sum eventually disagree, and the day they do, the page advertises a price the checkout refuses.
2. **Departures carry a stable id.** The date is a label, not the key. Under a composite key, moving a departure two days reads as delete-and-recreate and loses the post, its URL and anything merchandised onto it.
3. **Two staleness thresholds.** Price fails closed at two hours; availability fails open at thirty minutes. A wrong price is a broken promise; a wrong band is an annoyance the booking step corrects anyway.
4. **Checkout is hosted by the commerce layer**, reached by redirect. This keeps card data, and therefore PCI scope, out of the CMS and its plugin update cycle.
5. **Reviews sync, gated three ways** — tied to a real completed order, moderated, and consented — and the aggregate is computed by the commerce layer over the full verified set. WordPress averaging its publishable subset would produce a rating describing nothing real.
6. **English at the root, Vietnamese under a prefix, prices in USD** (settled earlier the same day).

Reason for approving 1, 3 and 5 together: they are one principle in three costumes — show only what a source stands behind, and when in doubt show nothing. Deciding them separately invites an inconsistent set.

Consequence: this was the project's critical path, and it is no longer on it. Phase 1 (templates) and Phase 3 (sync) now run in parallel; see `docs/tripadeal/build-plan.md`. What remains from the commerce team is an implementation fact — endpoint, auth, field names — not a decision.

### 2026-09-10 - Adopt The Source Brand's Token Architecture, Not Just Its Colours

Decision: `theme/tripadeal/DESIGN.md` adopts the architecture the brand already publishes — a `neutral` ramp, a `brand` ramp, and a semantic role layer (`text-*`, `surface-*`, `border-*`, `icon-*`, `cta-*`, `action-*`) — rather than the ad-hoc names a first pass invented. Motion durations and easings are theirs too. Contrast pairs are declared on **role** names and resolved through their aliases by the build.

Reason: the first pass took the colours and left the structure behind, which is the half that actually prevents drift. Without `text-secondary`, every template author picks a raw ramp step, and by the third template the system has two greys doing the same job. Verifying contrast on the role rather than the ramp value means the check covers what templates actually name.

Deliberate deviations, all for legibility, recorded in the file's Provenance table: primary CTA and links use `brand-600` rather than the `brand-400` the source uses, because `brand-400` scores 2.23 on white; and link hover **darkens** to `brand-700` where the source lightens to `brand-500`, which would drop a link to 3.26 and out of AA.

Consequence: 71 colour tokens and 20 contrast pairs, all verified on each build. The theme stylesheet was remapped to the role names in the same change.

### 2026-09-10 - Iconography Is Lucide

Decision: **Lucide**, MIT-licensed. The source site uses Font Awesome Pro, a paid licence in the same category as its FuturaBT display face; Lucide costs nothing, and Realistic Asia already uses it here, so both brands share one icon vocabulary.

The named set — 47 icons in six functional groups — is in `theme/tripadeal/DESIGN.md`, and every name in it was verified against Lucide's published index rather than written from memory. That check earned its place immediately: Lucide has renamed its noun-second icons, so `check-circle`, `alert-triangle`, `alert-circle` and `x-circle` no longer exist, and `filter` never did. Four of those five would have shipped into the contract unverified.

Adding an icon means adding it to that table first. An icon used in a template but absent from the table is undocumented vocabulary, which is how one set quietly becomes two.

### 2026-09-10 - The TripADeal Guideline Is Generated, Not Written

Decision: `docs/tripadeal/design-guideline.html` is produced by `scripts/build-guideline.mjs` from `theme/tripadeal/DESIGN.md`, and its component previews are rendered by the theme's own compiled stylesheet. Contrast ratios are computed at generation time rather than transcribed. It is not edited by hand.

Reason: the Realistic Asia guideline was authored by hand, kept its own copy of the tokens in an inline `<style>`, and never loaded the theme's CSS. It drifted — the same 22 colours ended up described under two sets of names, and reconciling them became its own task on 2026-09-02. Generating the page removes the possibility rather than the symptom: there is no second copy of a value to disagree, and the previews cannot show something the theme does not produce.

Consequence: reviewing the guideline is reviewing the contract. Approving what the page shows approves what the build emits, because they are the same source. The front-matter parser is now shared through `scripts/lib/design.mjs` so the token build and the guideline build cannot read the contract differently.

Realistic Asia keeps its hand-written guideline for now; converting it is a separate task and is not urgent while the token build is already the enforcing layer.

### 2026-09-10 - Read The Client's Admin For Schema, Not For Data

Decision: `scripts/admin-recon.mjs` captures the existing back office's structure — table column headers, form field names, types, required flags, select options — and does not capture table rows. Output is gitignored. The login step opens a browser for a human to sign in and stores only session cookies, outside the repository; the tool never receives a password.

Reason: what a rebuild needs from an admin system is which entities exist and what fields they carry. The rows are other people's names, bookings and payment details, and copying them into this repo would add risk without adding design information. Verified against a fixture on 2026-09-10: column headers and field definitions were captured, row values and hidden CSRF fields were not.

Not handling the password is the same principle applied to credentials: two-factor prompts, SSO and bot challenges are a person's job, and a session cookie is a smaller thing to hold than a password.

### 2026-09-10 - Do Not Circumvent The Client Site's Bot Protection

Decision: `tripadeal.com.au` sits behind a Cloudflare managed challenge. Reading it was attempted twice with a real browser, headless and headed; both stopped at the interstitial. The route is abandoned. Traffic-obfuscation tooling was proposed and declined.

Reason: the challenge is an access control the site owner put in place. On a client engagement the vendor path is authorisation — an IP allowlist, staging credentials, or a content export — not evasion of the client's own WAF. Needing to sneak past it is a sign the access request has not been made yet.

Consequence: the TripADeal content model is derived from the public business model and is explicitly marked unverified. This costs less than it appears. The 2026-08-27 decision above already established that a crawled SPA's generated markup is not a valid reference for theme implementation, and TripADeal is also an SPA. What is actually needed from the client is the reservation-system integration contract and the brand assets, neither of which a crawl would have produced.

## Pending

Stack items now have written recommendations in `docs/stack-proposal.md` awaiting approval:

- Final starter stack: plain custom theme, Sage, or Timber. Recommended: plain custom theme.
- SEO plugin: Rank Math or Yoast. Recommended: Rank Math.
- Form plugin: Fluent Forms or Gravity Forms. Recommended: Fluent Forms.
- CSS approach: SCSS with custom properties, or Tailwind. Recommended: SCSS.
- Build pipeline. Recommended: Vite.
- Local development environment. Team-dependent.
- Hosting and deployment workflow. Deferred, needs a dated checkpoint.

Still open and not covered by the stack proposal:

- Whether booking, account, and checkout remain in phase one. Blocks Track F5 sizing.
- Whether the `/free-trip-for-two/*` campaign remains active.
- Whether enquiries must reach a CRM. May override the form plugin choice.
- Translation approach and ownership for Track G6.
- Fate of the numeric ID prefix in `/cities/:id-:slug` and `/travel-blogs/:id-:slug`.
- Formal approval of `DESIGN.md` and `docs/design-guideline.html` as design system v1.0.
- Initialise git. The repository is not currently under version control.

### 2026-09-11 - TripADeal international: sixteen decisions taken in one pass

Decided by the client contact, who confirmed they hold the authority to decide.
Recorded here because several of them are cheap now and expensive later.

**Brand**

1. **Use the Qantas Frequent Flyer co-branded lockup**, not the standalone
   wordmark. Taken against the recommendation, deliberately: this is a
   feasibility build for a new strategy, and the point of building it is to see
   whether the proposition works before a contract exists. The constraint that
   follows is written into `HANDOVER.md`: the lockup carries a third party's
   trademark, so this build must not be put on a public host until the
   partnership is confirmed to extend to the international edition.
2. **`loyalty_earn` is 0.** The value of 3 was invented for the demo. A points
   rate is a promise, and there is no programme behind it yet.

**Commerce**

3. **The order desk gets its own page on the commerce service**, not a screen in
   wp-admin. Pulling customer data into WordPress would undo the separation that
   keeps the CMS out of PCI scope.
5. **The commerce service runs from local for now**, and later on a server under
   a **different domain** from the website. Confirmed as settled.
7. **Payment, when it arrives, is hosted by the provider.** Phase one ships with
   no gateway at all: customers still submit an order, the desk still receives
   it, and the mechanism is proven before money is involved.
8. **`order_ref` is authoritative for reconciliation**, with the provider's
   reference stored beside it, so changing provider does not orphan history.
9. **Held orders expire after 30 minutes.** Confirmed orders hold their seats
   until someone acts; after seven days unpaid they are flagged for the desk
   rather than cancelled automatically.
10. **`release-stale` runs from system cron on the commerce host**, every five
    minutes. WP-Cron fires on traffic, so it stops overnight - exactly when
    abandoned holds need collecting.

**Migration and content**

4. **Money is formatted with comma grouping in both languages.** The amounts are
   USD; a Vietnamese thousands separator beside a dollar sign can read as a
   decimal, and a misread price is a legal problem rather than a cosmetic one.
6. **The legacy URL inventory comes from a crawl using the real browser**, after
   trying the sitemap the same way. Search Console export was recommended and
   not chosen.
16. **Imagery comes from the existing website**, not from generated
    placeholders. The generator stays in the repository for the case where a
    deal has no photograph yet.
14. No `.ico` favicon; the SVG pair covers current browsers.
15. Demo content stays for review and is purged before any public host.

**Not yet answered** - proceeding on the recommendation, reversible on request:
11 (translate "Deal" as "Ưu đãi"), 12 (address the reader as "quý khách"),
13 (translate the interface only, not demo deal content).

### 2026-09-11 - Own domain, and cruise is in scope

**The international edition gets its own domain**, chosen after the review. It
does not take over `www.tripadeal.com.au`.

Two consequences, one good and one that needs work:

- **The redirect map is moot.** It only matters when a new site takes over a
  domain. All 9,397 legacy deal URLs keep working where they are, so
  `migration/tripadeal-redirects.csv` stops being a blocker and the client's
  URL inventory stops being something we are waiting on. The machinery stays;
  it costs nothing and a later domain move would need it.
- **The new domain has no search history**, so the SEO question changes shape.
  It is no longer "preserve what exists" but "two sites selling overlapping
  trips in different currencies and languages". That is an hreflang and
  canonical problem, and it is not yet designed.

**The product range matches the existing site**: the same things are sold, with
price and language changed. That brings cruise into scope, which is 97% of the
legacy URL inventory and is not modelled at all. See `docs/tripadeal/cruise.md`.

### 2026-09-11 - Cruise content comes from our own system and publishes itself

Cruise itineraries are fed from the commerce layer we own, and they publish
automatically rather than waiting for an editor.

That inverts the rule the tour model is built on - the sync creates drafts
because a deal must not appear merely because a feed mentioned it - so the rule
gains a split rather than an exception:

**Content the system authors publishes itself. Content a person authors waits
for that person.**

A tour still arrives as a draft, because its pitch, itinerary and fine print are
written by hand and the page is not ready until they exist. A cruise arrives
complete, so waiting for a human adds nothing except three thousand items in a
queue nobody will work through.

Two consequences that have to be designed rather than discovered:

1. **Auto-publish is gated on completeness, not unconditional.** A cruise with
   no fare, no sailing or no ports would otherwise publish as a broken page. The
   gate is what replaces the editor's judgement, so it has to be explicit and it
   has to say why when it holds something back.
2. **The sync owns cruise editorial fields, and the admin must say so.** Today
   `tad_syncable_fields()` keeps the sync out of editorial fields precisely so a
   feed cannot overwrite someone's work. For cruise the feed *is* the author, so
   those fields become read-only in wp-admin the way the commerce box already
   is. Anything else invites an editor to spend an afternoon on text the next
   sync discards.

**Still open, and not blocking:** where our system gets the cruise data. This
answers where WordPress gets it from, which is what the website side needed.

### 2026-09-11 - The order desk has accounts, not a shared password

Building the desk brought a choice the earlier decision did not cover: how
staff prove who they are. A shared password would have been a tenth of the
code.

It would also have made `order_events.actor` a decoration. The audit trail
exists to answer "who changed this and when", and "the office" is not an
answer - so the desk has per-person accounts, scrypt-hashed passwords, and
sessions stored as hashes of their tokens.

Two roles: `agent` works the queue, `admin` can also release stale holds. That
is as much role machinery as a desk this size justifies; anything finer should
wait until somebody asks for it.

**This is not an identity provider and should not grow into one.** If the desk
outlives the pilot, accounts belong in whatever the company already uses to
sign people in and out, because that is where leavers get removed.
