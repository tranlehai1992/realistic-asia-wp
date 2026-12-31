---
name: Realistic Asia
description: A premium editorial travel system rooted in local warmth and practical trust.
colors:
  forest-deep: "#1f2723"
  forest: "#26302a"
  forest-soft: "#eceae2"
  clay: "#74663f"
  clay-deep: "#5e5232"
  clay-soft: "#eceae2"
  heritage-gold: "#9b8961"
  heritage-gold-ink: "#74663f"
  ivory: "#f7f6f2"
  ivory-deep: "#eceae2"
  charcoal: "#171d19"
  stone-strong: "#26302a"
  stone: "#363d37"
  stone-muted: "#596158"
  border: "#d9d6ca"
  border-strong: "#7c7a70"
  surface-muted: "#eceae2"
  paper: "#fffdf8"
  success: "#256b4d"
  success-soft: "#e3f1e9"
  warning: "#7b5518"
  warning-soft: "#f8edd5"
  danger: "#9d2f22"
  danger-soft: "#f9e4de"
  info: "#245f78"
  info-soft: "#e3eff3"
  media-overlay: "rgba(23, 29, 25, .74)"
contrast:
  body-copy:
    fg: charcoal
    bg: ivory
    min: 4.5
    note: body copy
  secondary-copy:
    fg: stone
    bg: ivory
    min: 4.5
    note: secondary copy
  muted-copy:
    fg: stone-muted
    bg: ivory
    min: 4.5
    note: muted copy
  brand-text:
    fg: forest
    bg: ivory
    min: 4.5
    note: brand text
  accent-text:
    fg: clay
    bg: ivory
    min: 4.5
    note: accent text
  gold-text:
    fg: heritage-gold-ink
    bg: ivory
    min: 4.5
    note: gold text substitute
  text-on-forest:
    fg: paper
    bg: forest
    min: 4.5
    note: text on forest fill
  button-primary:
    fg: paper
    bg: clay
    min: 4.5
    note: primary button
  button-primary-hover:
    fg: paper
    bg: clay-deep
    min: 4.5
    note: primary button hover
  gold-fill:
    fg: charcoal
    bg: heritage-gold
    min: 4.5
    note: gold fill pairs only with charcoal
  control-outline-ivory:
    fg: border-strong
    bg: ivory
    min: 3.0
    note: form control outline, WCAG 1.4.11
  control-outline-paper:
    fg: border-strong
    bg: paper
    min: 3.0
    note: form control outline on paper
typography:
  display:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "80px"
    fontWeight: 500
    lineHeight: 1.38
    letterSpacing: "0"
  headline:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "54px"
    fontWeight: 500
    lineHeight: 1.38
    letterSpacing: "0"
  title:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "27px"
    fontWeight: 500
    lineHeight: 1.38
    letterSpacing: "0"
  body:
    fontFamily: "Be Vietnam Pro, system-ui, Segoe UI, sans-serif"
    fontSize: "17px"
    fontWeight: 400
    lineHeight: 1.65
    letterSpacing: "0"
  label:
    fontFamily: "Be Vietnam Pro, system-ui, Segoe UI, sans-serif"
    fontSize: "14px"
    fontWeight: 800
    lineHeight: 1.4
    letterSpacing: "0"
  h2:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "44px"
    fontWeight: 500
    lineHeight: 1.38
    letterSpacing: "0"
  h4:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "20px"
    fontWeight: 700
    lineHeight: 1.38
    letterSpacing: "0"
  lead:
    fontFamily: "Be Vietnam Pro, system-ui, Segoe UI, sans-serif"
    fontSize: "18px"
    fontWeight: 400
    lineHeight: 1.7
    letterSpacing: "0"
  utility-title:
    fontFamily: "Be Vietnam Pro, system-ui, Segoe UI, sans-serif"
    fontSize: "17px"
    fontWeight: 800
    lineHeight: 1.4
    letterSpacing: "0"
  field-label:
    fontFamily: "Be Vietnam Pro, system-ui, Segoe UI, sans-serif"
    fontSize: "13px"
    fontWeight: 800
    lineHeight: 1.4
    letterSpacing: "0"
  caption:
    fontFamily: "Be Vietnam Pro, system-ui, Segoe UI, sans-serif"
    fontSize: "12px"
    fontWeight: 400
    lineHeight: 1.5
    letterSpacing: "0"
  meta:
    fontFamily: "Be Vietnam Pro, system-ui, Segoe UI, sans-serif"
    fontSize: "11px"
    fontWeight: 800
    lineHeight: 1.4
    letterSpacing: "0"
  micro:
    fontFamily: "Be Vietnam Pro, system-ui, Segoe UI, sans-serif"
    fontSize: "10px"
    fontWeight: 700
    lineHeight: 1.35
    letterSpacing: "0"
  mobile-display:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "44px"
    fontWeight: 700
    lineHeight: 1.38
    letterSpacing: "0"
  mobile-headline:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "38px"
    fontWeight: 700
    lineHeight: 1.38
    letterSpacing: "0"
  mobile-h2:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "28px"
    fontWeight: 700
    lineHeight: 1.38
    letterSpacing: "0"
  mobile-h3:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "23px"
    fontWeight: 700
    lineHeight: 1.38
    letterSpacing: "0"
  mobile-h4:
    fontFamily: "Cormorant Garamond, Georgia, Times New Roman, serif"
    fontSize: "19px"
    fontWeight: 700
    lineHeight: 1.38
    letterSpacing: "0"
rounded:
  xs: "4px"
  sm: "6px"
  md: "8px"
  pill: "999px"
spacing:
  xxs: "4px"
  xs: "8px"
  sm: "12px"
  md: "16px"
  lg: "24px"
  xl: "32px"
  2xl: "48px"
  3xl: "64px"
components:
  button-primary:
    backgroundColor: "{colors.clay}"
    textColor: "{colors.paper}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "12px 18px"
    height: "46px"
  button-secondary:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.forest-deep}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "12px 18px"
    height: "46px"
  button-danger:
    backgroundColor: "{colors.danger}"
    textColor: "{colors.paper}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "12px 18px"
    height: "46px"
  input-default:
    backgroundColor: "{colors.ivory}"
    textColor: "{colors.charcoal}"
    typography: "{typography.body}"
    rounded: "{rounded.sm}"
    padding: "11px 12px"
    height: "46px"
  notice-success:
    backgroundColor: "{colors.success-soft}"
    textColor: "{colors.success}"
    rounded: "{rounded.sm}"
    padding: "16px"
  notice-danger:
    backgroundColor: "{colors.danger-soft}"
    textColor: "{colors.danger}"
    rounded: "{rounded.sm}"
    padding: "16px"
---

# Design System: Realistic Asia

## Overview

**Creative North Star: "Tạp chí hành trình bản địa"**

This is the machine-readable companion to the review workspace in `docs/design-guideline.html`. It captures the current v0.8 visual direction rather than declaring it final; approval of the HTML guideline promotes these rules toward v1.0.

The system combines an editorial serif voice with restrained travel-product utility. Large, real imagery creates desire; typography, spacing, and structured content create trust. Interfaces should feel premium and calm without becoming sparse, ornamental, or difficult to scan.

**Key Characteristics:**

- Vietnamese-first typography with complete diacritic support.
- Deep forest surfaces, warm clay actions, ivory paper, and charcoal text.
- Image-led hierarchy with concise, evidence-based content.
- Compact 6-8px geometry and visible interaction states.
- Reusable components designed for structured WordPress content.

## Colors

Forest establishes trust and local depth, clay marks intentional action, and warm neutrals keep long editorial pages readable. Heritage gold is a limited supporting accent, not a competing call-to-action color.

**The Reserved Accent Rule.** Clay identifies primary actions and selected emphasis; do not spread it across large backgrounds or routine body copy.

**The Warm Paper Rule.** Use ivory and paper surfaces as the default reading environment. Pure white and cool gray should not become the dominant page palette.

### Line Height And Vietnamese

Measured 2026-09-02 in Chromium: at 100px, Noto Serif renders a Vietnamese
stack such as `Ệ` or `ỡ` — a circumflex with a tone mark above and a dot below
— into 136px of content box. A line height under roughly 1.16 clips the marks
off display and headline sizes.

The first implementation used the published 1.04 and 1.08 and clipped 454
elements on a single page. Diacritics are not decoration in Vietnamese; a
clipped tone mark changes the word.

The threshold was measured by bisection, not estimated. At 56px in Noto Serif,
the string `Ệ ộ ỡ ữ Bản dịch tiếng Việt` clips at 1.16, 1.20, 1.22, 1.26 and
1.30, and renders fully at 1.36.

| Role | Line height | Why |
|---|---|---|
| display, headline, title | 1.38 | Just above the measured 1.36 floor |
| h2, h3 | 1.38 to 1.4 | Two-line headings need the same headroom |
| body and below | 1.4 or more | Already safe |

Never set a heading line height below 1.38 in this system. A first attempt at
1.22 looked like enough and still clipped; the only reliable check is rendering
`Ệ`, `ộ`, `ỡ`, `ữ` and measuring.

This is a real constraint on the design, not a detail. Editorial serif display
type usually wants tight leading, and Vietnamese will not allow it.

### Contrast Rules

Measured against WCAG 2.1 AA on 2026-09-02. These are constraints, not preferences.

**Interaction states use declared tokens.** `clay-deep` (#96482d) is the hover and active state for `clay` surfaces, verified at 6.33 against `paper`. `forest-deep` serves the same role for `forest`. Do not darken a brand color inline.

**Heritage gold is never a text color.** `heritage-gold` scores 2.74 on ivory and 2.86 behind paper text, both below the 4.5 threshold. Use it for rules, dividers, and large decorative marks only.

- For gold-toned text, use `heritage-gold-ink` (#7a5c1f), which scores 5.86 on ivory.
- Gold may be a solid fill only with `charcoal` text (5.40). Never `paper` on gold.

**Input borders use `border-strong`, not `border`.** `border` scores 1.45 on ivory, far below the 3.0 that WCAG 1.4.11 requires for user interface components. An invisible input border is a real problem on a site whose primary conversion is a form.

- `border` (#d6d0c4): decorative dividers and section rules only.
- `border-strong` (#8e8678, 3.40 on ivory): required for every input, select, textarea, checkbox, and radio outline.

**Large-text-only pairs.** Two combinations pass at 18px and above but fail for body copy:

- `stone-muted` on `surface-muted` (3.96)
- `clay` on `clay-soft` (3.92)

**Verified passing.** `charcoal` on ivory 14.83, `forest` on ivory 8.25, `clay` on ivory 4.79, `paper` on forest 8.60, `paper` on clay 5.00, and all four status colors on their soft tints between 5.48 and 6.00.

Re-run the contrast check whenever a color token changes.

## Typography

**Display Font:** Noto Serif with Georgia and Times New Roman fallbacks  
**Body Font:** Be Vietnam Pro with system UI fallbacks

**Character:** Noto Serif gives destinations and journeys an editorial, human voice. Be Vietnam Pro keeps navigation, forms, metadata, and Vietnamese body copy crisp and practical.

### Hierarchy

- **Display:** 68px/1.04 desktop and 44px mobile; only for genuine hero statements.
- **H1:** 56px/1.08 desktop and 38px mobile; one semantic H1 per page.
- **H2:** 36px/1.14 desktop and 28px mobile; major page sections.
- **H3:** 24px/1.2 desktop and 23px mobile; subsection and prominent component headings.
- **H4:** 20px/1.3 desktop and 19px mobile; compact group headings.
- **H5:** 17px/1.4 in Be Vietnam Pro at weight 800; dense interface group headings.
- **H6:** 14px/1.45 in Be Vietnam Pro at weight 800; minor structured headings.
- **Lead:** 18px/1.7 with a practical maximum width around 680px.
- **Body:** 16px/1.62 with readable line lengths around 620px for continuous copy.
- **Label:** 14px/1.4 at weight 800; controls and concise metadata.
- **Eyebrow:** 12px at weight 800 with 0.1em tracking and uppercase treatment; use sparingly.

**The Vietnamese First Rule.** Never approve a font, weight, line-height, or heading sample without checking real Vietnamese words with dense diacritics.

## Layout

Use a maximum usable content width of 1280px (1440px outer shell with 80px desktop gutters) with full-bleed media bands (such as the 4x2 destinations mosaic), a 1380px wide band for dense 6-column portrait rows, and constrained 68ch reading columns for long-form copy. The spacing rhythm uses the fixed 4, 8, 12, 16, 24, 32, 48, and 64px scale. Stable grids should collapse deliberately: multi-column content reduces at the 1050px workspace breakpoint and becomes a single content column at 680px unless the element has a compact fixed-format need, such as the two-column mobile icon grid.

Sections are unframed page regions. Cards are reserved for repeated content records, modals, or genuine tools; never place cards inside cards. Headings need visible separation from the bordered content that follows, with spacing belonging to the parent section rather than ad hoc line breaks.

## Elevation & Depth

The system is flat by default. Borders, warm tonal changes, image overlays, and spatial separation establish hierarchy. Use `0 12px 32px rgba(0, 0, 0, .12)` for menus and `0 24px 64px rgba(0, 0, 0, .16)` for modal or drawer overlays. Do not combine a visible outline border with a wide shadow on the same raised surface.

**The Flat-by-Default Rule.** Repeated content cards rest on borders or tonal contrast. Elevation signals temporary layering or a meaningful interactive state.

## Shapes

Use 6px corners for controls and 8px corners for cards, media frames, and substantial containers. Pill geometry is limited to tags, badges, and compact status markers. Circular geometry belongs to avatars, numbered steps, or icon-only controls. Avoid oversized rounded panels and decorative blobs.

## Components

### Buttons

- **Shape:** 6px radius, 46px minimum height, 12px by 18px padding.
- **Primary:** clay background with paper text for the principal conversion on a surface.
- **Forest:** deep forest background with paper text for a strong alternative action.
- **Secondary:** paper background, forest text, and a visible stone border.
- **Ghost:** transparent background with forest text for low-emphasis commands.
- **Destructive:** semantic danger background with paper text; only for irreversible commands and always paired with confirmation where risk is high.
- **Sizes:** small 36px, default 46px, large 54px, and a square 46px icon-only control with an accessible name.
- **Hover / Focus:** a restrained 1px lift and clearly visible focus treatment; interaction must not shift surrounding layout.

### Chips

Use a 1px stone border, pill radius, forest text, 12px bold type, and compact 6px by 10px padding. Chips classify or filter content; they do not replace command buttons.

### Cards / Containers

Use 8px corners, paper backgrounds, and stone borders. Image-led cards may use a dark gradient over the image to protect text contrast. Internal padding follows the 16px or 24px steps. Avoid decorative shadows at rest and never nest cards.

### Inputs / Fields

Inputs use an ivory background, 1px stone border, 6px radius, and a 46px minimum height. Every input has a visible label. Focus changes the border to clay and adds a 3px translucent clay outline. Error, success, disabled, loading, and empty states must be implemented before a form component is considered complete.

### Feedback & System States

Success, warning, danger, and information each use a paired foreground and soft background token. Never communicate status by color alone: include a Lucide icon, concise message, and `role="status"` or `role="alert"` where appropriate. Loading states preserve layout dimensions; empty and missing-media states provide a next action or an explicit fallback.

### Navigation

Navigation uses Be Vietnam Pro and compact, predictable controls. Default, hover, focus-visible, active, expanded, and current-page states must remain distinct. The mobile treatment changes layout rather than shrinking desktop navigation into an unreadable row.

Mega menus, search overlays, and mobile drawers must define open/closed state, keyboard focus order, Escape behavior, outside-click behavior, background scroll locking, and focus restoration. Navigation labels and menu relationships come from WordPress menus or options, not hard-coded production content.

### Component Delivery Contract

A component is implementation-ready only when its purpose, anatomy, variants and sizes, interactive/system states, responsive behavior, WordPress data source, multilingual behavior, accessibility requirements, and QA acceptance criteria are documented. The canonical review matrix lives in the Components tab of `docs/design-guideline.html`.

### Media Heroes

Heroes use real destination or journey imagery, a controlled dark overlay, and text anchored with a stable content width. Hero content is not placed in a decorative card. The subject of the image must remain inspectable across desktop and mobile crops.

## Do's and Don'ts

### Do:

- **Do** use real Vietnamese copy when testing every component and template.
- **Do** use Lucide icons consistently and keep icon names documented in the HTML guideline.
- **Do** reserve the serif face for editorial hierarchy and the sans-serif face for utility.
- **Do** preserve visible focus, hover, active, disabled, loading, success, error, and empty states where relevant.
- **Do** connect component content to WordPress fields, relationships, menus, or options.

### Don't:

- **Don't** use Elementor-style generic section stacks or arbitrary per-page styling.
- **Don't** use nested cards, oversized rounded containers, decorative orbs, or ornamental clutter.
- **Don't** use clay as a general-purpose background color or make the interface a one-hue palette.
- **Don't** hard-code production tours, destinations, experiences, reviews, or blog entries into templates.
- **Don't** trade Vietnamese legibility, responsive stability, or content editability for a visual effect.
