# AI Continuity Plan

This document explains how project knowledge should be stored so Codex or another AI assistant can continue work across new chats, context resets, or different coding sessions.

## Source Of Truth Order

When starting a new task (on any computer or with any AI assistant), read these files first:

1. `docs/AI-HANDOFF.md` (Master portable context for both Phase 1 TripADeal & Phase 2 Realistic Asia)
2. `docs/ROADMAP-2-PHASES.md` (Approved 2-phase plan & current milestone status)
3. `AGENTS.md` (Global engineering & design rules)
4. **For Phase 1 (TripADeal):** `docs/tripadeal/UI-SITEMAP.md`, `docs/tripadeal/USER-GUIDE-VI.md`, `docs/tripadeal/design-guideline.html`, `theme/tripadeal/DESIGN.md`
5. **For Phase 2 (Realistic Asia):** `PRODUCT.md`, `docs/decisions.md`, `DESIGN.md`, `docs/project-brief.md`, `docs/theme-architecture.md`, `docs/content-model.md`, `docs/design-guideline.html`, `docs/site-inventory/implementation-scope.md`, `docs/roadmap.md`

## What Goes Where

Use `AGENTS.md` for instructions Codex should always follow.

Use `PRODUCT.md` for durable product truth: users, purpose, positioning, capabilities, constraints, evidence, and product principles.

Use `DESIGN.md` for the portable, machine-readable visual system. Its current status follows the approval status recorded in `docs/decisions.md`.

Use `docs/project-brief.md` for the business goal, audience, positioning, and website scope.

Use `docs/decisions.md` for decisions that are already approved. Each decision should include date, status, and reason.

Use `docs/content-model.md` for custom post types, taxonomies, fields, and relationships.

Use `docs/theme-architecture.md` for theme folder structure, template rules, component rules, and build tooling.

Use `docs/design-guideline.html` for the visual direction and component preview.

Use `.impeccable/config.json` for Impeccable workflow settings. Use `.impeccable/design.json` as the generated design-system sidecar; do not treat it as a second product specification.

Use `docs/roadmap.md` for phases, tasks, and implementation status.

## Update Rules

- When a decision is approved, add it to `docs/decisions.md`.
- When a content type or field changes, update `docs/content-model.md`.
- When the theme structure changes, update `docs/theme-architecture.md`.
- When a phase starts or ends, update `docs/roadmap.md`.
- When visual direction changes, update both `docs/design-guideline.html` and a written note in `docs/decisions.md`.
- When approved visual tokens or component rules change, update `DESIGN.md` and `.impeccable/design.json` in the same task.
- Keep Impeccable installed at project scope. Do not add a global installation for this project.
- Use Impeccable as a design QA layer. It must not override `AGENTS.md`, `PRODUCT.md`, URL migration evidence, or approved design decisions.

## New Chat Starter Prompt

Use this prompt when opening a new chat:

```text
Read AGENTS.md, PRODUCT.md, DESIGN.md, and the docs folder first. Continue the Realistic Asia WordPress custom theme project based on the stored decisions, content model, URL inventory, roadmap, and design guideline. Do not use Elementor or page builders.
Build and review the first website experience in Vietnamese. Keep English planned as the next multilingual version under /en/.
Impeccable is installed project-locally for design QA; its advice must follow the project's established product, technical, migration, and visual authorities.
```
