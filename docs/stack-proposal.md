# Stack Proposal

Date: 2026-09-02
Status: Awaiting approval
Resolves: the Pending list in `docs/decisions.md`

Each item below is a recommendation with its reasoning and the main argument against it. Approve, amend, or reject per line. Approved items move to `docs/decisions.md`.

---

## 1. Theme starter: plain custom theme

**Recommend:** a plain custom theme, no framework starter.

Reasoning:

- `AGENTS.md` already specifies the folder structure, template-part pattern, and escaping rules. That is effectively a starter definition already.
- Sage adds Blade, Acorn, and a Composer dependency chain. It is a real productivity gain for a team that already knows it, and a real onboarding cost for one that does not.
- Timber adds Twig. Same trade-off.
- The site has roughly 16 template families. That is a moderate template count, not the scale where a templating framework starts paying for itself.
- A plain theme keeps the WordPress debugging surface conventional, which matters during a 617-record import.

**Argument against:** if the team already works in Sage daily, choose Sage. Familiarity outweighs this reasoning.

**Decide:** plain custom theme / Sage / Timber

---

## 2. SEO plugin: Rank Math

**Recommend:** Rank Math.

Reasoning:

- The `seo` object on the source API is empty on every field, so all metadata is authored new. Rank Math's bulk editing is a direct advantage at 617 records.
- Built-in redirect manager, which Track G7 needs. Yoast puts this behind Premium.
- Schema support is broader in the free tier, and Track G5 requires JSON-LD across every template.
- WPML compatibility is documented for both.

**Argument against:** Yoast has a longer track record and a larger support corpus. If the content team already knows Yoast, that familiarity has value for a team that maintains this long-term.

Note: whichever is chosen, the redirect manager must be in place before Track G7, and it must handle several hundred rules without a performance penalty. Verify this during Track E rather than assuming it.

**Decide:** Rank Math / Yoast / Yoast Premium

---

## 3. Form plugin: Fluent Forms

**Recommend:** Fluent Forms.

Reasoning:

- The enquiry form is a primary conversion, not an afterthought. Both plugins handle it.
- Fluent Forms is lighter and faster on the front end, which matters for Core Web Vitals in Track H.
- Lower licence cost.
- Conditional logic and multi-step are in the standard tier, which covers the tailor-made enquiry flow and the job application form.

**Argument against:** Gravity Forms has a deeper add-on ecosystem. If a specific CRM or booking integration is planned, check its Gravity support first, since that can decide this on its own.

**Open question:** does the enquiry need to reach a CRM, or is email plus a WordPress entry record sufficient? The answer may override this recommendation.

**Decide:** Fluent Forms / Gravity Forms

---

## 4. CSS: SCSS with CSS custom properties

**Recommend:** SCSS compiled to CSS, with `DESIGN.md` tokens emitted as CSS custom properties.

Reasoning:

- `DESIGN.md` is already a token contract with named semantic colours, a typography scale, and spacing. Custom properties map onto it directly and keep one source of truth.
- Tailwind's utility approach fights the component contract in the design guideline, which specifies anatomy, variants, sizes, and states per component. Those map more naturally to component classes.
- Server-rendered PHP templates with utility classes make template parts noisier to read and review.
- Theme CSS is easier to hand to a WordPress maintainer later.

**Argument against:** Tailwind is faster for a developer fluent in it, and its purge step produces small CSS. If the person building this works primarily in Tailwind, that speed is real.

**Decide:** SCSS + custom properties / Tailwind / plain CSS + custom properties

---

## 5. Build pipeline: Vite

**Recommend:** Vite.

Reasoning:

- Fast, well-supported, minimal configuration for the SCSS and JS this theme needs.
- Straightforward to wire into `wp_enqueue_scripts` with a manifest.
- The team already runs Node, since `scripts/crawl-realistic-asia.mjs` is an ES module.

**Decide:** Vite / Laravel Mix / esbuild / none

---

## 6. Local development: Docker or LocalWP

**Recommend:** decide by team composition rather than by technical merit.

- Docker Compose if developers are comfortable with it and the environment should match production closely.
- LocalWP if non-developers need to run the site locally to review content.

The migration import in Track G4 runs against staging, so whichever is chosen must support WP-CLI.

**Decide:** Docker / LocalWP / other

---

## 7. Hosting and deployment

**Recommend:** defer, but not for long.

This does not block Track E and it does not block template work. It does block Track G4 staging import and all of Track I.

Requirements to check against any candidate:

- WP-CLI access, required by the import.
- A staging environment.
- Adequate PHP memory and execution time for a 617-record import with media.
- Server-level redirect handling or a plugin that scales to several hundred rules.
- Vietnamese and English CDN performance, since the audience is international.

**Decide:** name candidates, or defer to a dated checkpoint

---

## 8. Not in the original pending list, but needed

### 8a. Version control

The repository is not currently a git repository. Before any code is written, initialise it. A 617-record import with a transformation script is not work to do without version history.

### 8b. Booking, account, and checkout scope

`docs/site-inventory/implementation-scope.md` flags `/book-now/:id`, `/account/*`, and `/checkout` as conditional. Track F5 cannot be sized until this is settled. If online booking stays, it is a substantial addition and likely needs its own plan.

### 8c. Campaign flow

`/free-trip-for-two/*` is either live scope or an intentional 410. It cannot be left undecided.

### 8d. Review and rating data - verified empty

`content-model.md` defines a Review CPT. Checked against the source API on 2026-09-02:

- 0 of 20 sampled tours have a non-zero `review_count`.
- `/review`, `/reviews`, `/tour/reviews`, `/testimonial`, and `/testimonials` all return 404.

There is no review data to migrate. `PRODUCT.md` is explicit that testimonials, ratings, and impact figures must not be fabricated.

Consequences:

- Build the Review CPT, but expect it to launch empty.
- Every template that shows reviews, ratings, or star counts needs a real empty state that does not imply reviews exist. No placeholder stars, no "0 reviews" badge presented as a rating.
- Do not emit `AggregateRating` schema on tour pages. Emitting it with no underlying reviews is a structured-data violation and a manual-action risk.
- If reviews exist on a third-party platform such as TripAdvisor or Google, sourcing them is a separate decision with its own attribution and schema rules.
- Confirm with the business whether review collection is planned, since that changes how much the templates should invest in this.

---

## Summary Table

| Item | Recommendation | Blocks |
|---|---|---|
| Theme starter | Plain custom theme | Track E |
| SEO plugin | Rank Math | Track E, G5, G7 |
| Form plugin | Fluent Forms | Track E, F4 |
| CSS | SCSS + custom properties | Track D, E |
| Build | Vite | Track E |
| Local dev | Team-dependent | Track E |
| Hosting | Defer with a dated checkpoint | Track G4, I |
| Git init | Do it now | Everything |
| Booking scope | Needs a decision | Track F5 |
| Campaign scope | Needs a decision | Track F5 |
| Review data | Needs verification | Content model |
