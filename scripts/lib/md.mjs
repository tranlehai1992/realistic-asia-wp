/**
 * A small Markdown renderer for the subset a design contract uses.
 *
 * The guideline shows the prose from DESIGN.md rather than restating it, so the
 * page and the contract cannot disagree. That needs Markdown rendered, and the
 * repo has no dependency for it - nor does it need a full one. Supported:
 * headings, paragraphs, bullet and ordered lists, tables, blockquotes, rules,
 * fenced code, and inline emphasis, code, and links.
 *
 * Anything outside that subset renders as plain text rather than breaking, so
 * an unsupported construct is visible in review instead of silently swallowed.
 */

const escapeHtml = (value) =>
  String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");

/*
 * Sentinel for parked code spans.
 *
 * NUL cannot occur in prose, so a placeholder built from it can never collide
 * with the text around it. Written as an escape rather than a literal on
 * purpose: a raw NUL in the source is invisible, reads as a space in most
 * editors, and invites someone to "tidy" it into one - at which point a
 * sentence like "44 by 44 pixels" starts being eaten as a placeholder.
 */
const MARK = "\u0000";
const MARKED = new RegExp(`${MARK}(\\d+)${MARK}`, "g");

/** Inline spans. Code is extracted first so its contents are never re-parsed. */
function inline(text) {
  const codeSpans = [];

  let out = text.replace(/`([^`]+)`/g, (_, code) => {
    codeSpans.push(code);
    return `${MARK}${codeSpans.length - 1}${MARK}`;
  });

  out = escapeHtml(out);

  out = out.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, href) => {
    const safe = /^(https?:|#|\.|\/)/.test(href) ? href : "#";
    return `<a href="${escapeHtml(safe)}">${label}</a>`;
  });

  out = out.replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>");
  out = out.replace(/(^|[^*])\*([^*]+)\*/g, "$1<em>$2</em>");

  return out.replace(MARKED, (_, index) => `<code>${escapeHtml(codeSpans[+index])}</code>`);
}

const isTableRow = (line) => /^\|.*\|$/.test(line.trim());
const isDivider = (line) => /^\|[\s:|-]+\|$/.test(line.trim());
const cells = (line) =>
  line
    .trim()
    .replace(/^\||\|$/g, "")
    .split("|")
    .map((cell) => cell.trim());

/**
 * @param {string} markdown
 * @returns {string} HTML
 */
export function renderMarkdown(markdown) {
  const lines = String(markdown ?? "").split(/\r?\n/);
  const html = [];

  let index = 0;

  while (index < lines.length) {
    const line = lines[index];
    const trimmed = line.trim();

    if (!trimmed) {
      index += 1;
      continue;
    }

    // Fenced code.
    if (/^```/.test(trimmed)) {
      const body = [];
      index += 1;
      while (index < lines.length && !/^```/.test(lines[index].trim())) {
        body.push(lines[index]);
        index += 1;
      }
      index += 1;
      html.push(`<pre><code>${escapeHtml(body.join("\n"))}</code></pre>`);
      continue;
    }

    if (/^-{3,}$/.test(trimmed)) {
      html.push("<hr>");
      index += 1;
      continue;
    }

    const heading = trimmed.match(/^(#{1,6})\s+(.*)$/);
    if (heading) {
      const level = Math.min(6, heading[1].length + 1); // h1 in prose becomes h2 on the page.
      html.push(`<h${level}>${inline(heading[2])}</h${level}>`);
      index += 1;
      continue;
    }

    // Table: a header row, a divider, then body rows.
    if (isTableRow(trimmed) && isTableRow(lines[index + 1] ?? "") && isDivider(lines[index + 1])) {
      const header = cells(trimmed);
      index += 2;

      const body = [];
      while (index < lines.length && isTableRow(lines[index])) {
        body.push(cells(lines[index]));
        index += 1;
      }

      html.push(
        `<table class="prose-table"><thead><tr>${header
          .map((cell) => `<th>${inline(cell)}</th>`)
          .join("")}</tr></thead><tbody>${body
          .map((row) => `<tr>${row.map((cell) => `<td>${inline(cell)}</td>`).join("")}</tr>`)
          .join("")}</tbody></table>`
      );
      continue;
    }

    if (/^>\s?/.test(trimmed)) {
      const body = [];
      while (index < lines.length && /^>\s?/.test(lines[index].trim())) {
        body.push(lines[index].trim().replace(/^>\s?/, ""));
        index += 1;
      }
      html.push(`<blockquote>${inline(body.join(" "))}</blockquote>`);
      continue;
    }

    const bullet = trimmed.match(/^[-*]\s+(.*)$/);
    const ordered = trimmed.match(/^\d+\.\s+(.*)$/);

    if (bullet || ordered) {
      const tag = bullet ? "ul" : "ol";
      const pattern = bullet ? /^[-*]\s+(.*)$/ : /^\d+\.\s+(.*)$/;
      const items = [];

      while (index < lines.length) {
        const candidate = lines[index];
        const match = candidate.trim().match(pattern);

        if (match) {
          items.push(match[1]);
          index += 1;
          continue;
        }

        // A wrapped continuation line belongs to the item above it.
        if (candidate.trim() && /^\s{2,}/.test(candidate) && items.length) {
          items[items.length - 1] += " " + candidate.trim();
          index += 1;
          continue;
        }

        break;
      }

      html.push(`<${tag}>${items.map((item) => `<li>${inline(item)}</li>`).join("")}</${tag}>`);
      continue;
    }

    // Paragraph: consume until a blank line or a construct starts.
    const paragraph = [];
    while (index < lines.length) {
      const candidate = lines[index];
      const candidateTrimmed = candidate.trim();

      if (
        !candidateTrimmed ||
        /^(#{1,6}\s|[-*]\s|\d+\.\s|>|```|-{3,}$)/.test(candidateTrimmed) ||
        isTableRow(candidateTrimmed)
      ) {
        break;
      }

      paragraph.push(candidateTrimmed);
      index += 1;
    }

    if (paragraph.length) html.push(`<p>${inline(paragraph.join(" "))}</p>`);
  }

  return html.join("\n");
}

/**
 * Split a Markdown body into its `## ` sections.
 *
 * @returns {Array<{title: string, markdown: string}>}
 */
export function splitSections(markdown) {
  const lines = String(markdown ?? "").split(/\r?\n/);
  const sections = [];
  let current = null;

  for (const line of lines) {
    const heading = line.match(/^##\s+(?!#)(.*)$/);

    if (heading) {
      current = { title: heading[1].trim(), lines: [] };
      sections.push(current);
      continue;
    }

    if (current) current.lines.push(line);
  }

  return sections.map((section) => ({
    title: section.title,
    markdown: section.lines.join("\n").trim(),
  }));
}
