# AI Continuity Plan — Realistic Asia (`realistic-asia-wp`)

This document explains how project knowledge is organized so any AI assistant can resume development immediately across new chats, machines, or sessions without losing context.

## Source Of Truth Order

When starting a new session on this repository, read these files first in order:

1. `AGENTS.md` — non-negotiable engineering, WordPress, i18n, and design rules.
2. `HANDOVER.md` — current repository state, implemented modules, local setup, known gaps, and immediate next tasks.
3. `docs/roadmap.md` — current status snapshot and track-by-track remaining checklist.
4. `PRODUCT.md` — durable product truth (positioning, users, non-fabrication rules).
5. `DESIGN.md` — locked v1.0 machine-readable visual tokens and WCAG contrast contract.
6. `docs/decisions.md` — approved architectural, multilingual, and migration decisions.
7. `docs/theme-architecture.md`, `docs/content-model.md`, `docs/design-guideline.html`, and `docs/site-inventory/implementation-scope.md` — detailed architecture, fields, visual guideline, and legacy URL footprint (`803` URLs).

## What Goes Where

- `AGENTS.md` — instructions every AI session must follow.
- `HANDOVER.md` — living operational status, environment setup, commands, and handover notes.
- `PRODUCT.md` — durable product contract.
- `DESIGN.md` — canonical visual tokens + contrast pairs validated by `scripts/build-tokens.mjs`.
- `docs/project-brief.md` — business goal, audience, positioning, and website scope.
- `docs/decisions.md` — dated, approved decisions (with reasons and trade-offs).
- `docs/content-model.md` — CPTs, taxonomies, custom meta box fields, and relationships.
- `docs/theme-architecture.md` — theme folder structure, template rules, and build pipeline.
- `docs/design-guideline.html` — human-reviewable visual design guideline.
- `docs/roadmap.md` — tracks A–I status and remaining backlog.
- `migration/` — URL decisions (`URL-DECISIONS.md`), proxy ranking (`content-ranking.json`), terminology glossary (`glossary.md`), translation JSON batches (`translations/`), and legacy mirror text (`mirror/`).
- `.impeccable/config.json` — code-first design audit configuration.

## Update Rules

- When a decision is approved, record it in `docs/decisions.md`.
- When a content type or field changes, update `docs/content-model.md` and `theme/realistic-asia/inc/fields.php`.
- When templates or scripts change, update `HANDOVER.md` and `docs/roadmap.md`.
- When visual tokens or component rules change, update `DESIGN.md` and `docs/design-guideline.html` together, then run `npm run build` (which fails on any contrast regression).
- After editing any PHP or `.po` file, run `npm run lint:php` and `npm run lang:check`.

## New Chat Starter Prompt (Copy-Paste for Next AI)

### Tiếng Việt
```text
Hãy đọc kỹ AGENTS.md, HANDOVER.md, docs/roadmap.md, PRODUCT.md, DESIGN.md và docs/decisions.md trước khi làm bất kỳ việc gì.
Đây là repo độc lập cho giao diện WordPress custom-coded của Realistic Asia (https://realisticasia.com/) — không dùng Elementor, không dùng ACF Pro, không dùng WPML (dùng custom meta boxes + Polylang Free, tiếng Việt ở `/` và tiếng Anh ở `/en/`).
Dựa trên trạng thái thực tế trong HANDOVER.md và docs/roadmap.md, hãy rà soát nhanh bộ code hiện tại trong theme/realistic-asia/, chạy `npm run build` và `npm run lint:php` để xác nhận nền tảng, rồi đề xuất kế hoạch triển khai bước tiếp theo (đối chiếu UI với realisticasia.com, hoàn thiện template/responsive/QA, và dịch thuật/di trú nội dung theo thứ tự ưu tiên).
```

### English
```text
Read AGENTS.md, HANDOVER.md, docs/roadmap.md, PRODUCT.md, DESIGN.md, and docs/decisions.md first.
Continue developing the Realistic Asia custom-coded WordPress theme (theme/realistic-asia/) without Elementor, ACF Pro, or WPML (custom meta boxes + Polylang Free; Vietnamese at root `/`, English at `/en/`).
Verify the baseline with `npm run build`, `npm run lint:php`, and `npm run lang:check`, then propose and execute the next milestone based on HANDOVER.md and docs/roadmap.md.
```
