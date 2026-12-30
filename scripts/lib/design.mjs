/**
 * Shared reader for a theme's design contract.
 *
 * Both the token build and the guideline build read the same front matter. They
 * must read it with the same parser, or the guideline can describe a system the
 * build does not produce - which is exactly how DESIGN.md and
 * docs/design-guideline.html drifted apart before 2026-09-02.
 */

import { readFile } from "node:fs/promises";
import { resolve } from "node:path";

/** Minimal reader for the flat, two-space-indented YAML front matter. */
export function readFrontMatter(text, sourceName = "design file") {
  const match = text.match(/^---\r?\n([\s\S]*?)\r?\n---/);
  if (!match) throw new Error(`${sourceName} has no YAML front matter`);

  const root = {};
  let section = null;
  let subsection = null;

  for (const rawLine of match[1].split(/\r?\n/)) {
    if (!rawLine.trim() || rawLine.trimStart().startsWith("#")) continue;

    const indent = rawLine.length - rawLine.trimStart().length;
    const line = rawLine.trim();
    const kv = line.match(/^([A-Za-z0-9_-]+):\s*(.*)$/);
    if (!kv) continue;

    const [, key, rawValue] = kv;
    const value = rawValue.replace(/^["']|["']$/g, "");

    if (indent === 0) {
      section = value === "" ? {} : value;
      root[key] = section;
      subsection = null;
    } else if (indent === 2 && typeof section === "object") {
      if (value === "") {
        subsection = {};
        section[key] = subsection;
      } else {
        section[key] = value;
        subsection = null;
      }
    } else if (indent === 4 && subsection) {
      subsection[key] = value;
    }
  }

  return root;
}

/** The prose after the front matter. */
export function readBody(text) {
  const match = text.match(/^---\r?\n[\s\S]*?\r?\n---\r?\n?([\s\S]*)$/);
  return match ? match[1].trim() : "";
}

export const isHex = (value) => typeof value === "string" && /^#[0-9a-f]{6}$/i.test(value);

/**
 * Resolve a colour token through any `var(--other)` aliases it points at.
 *
 * A design system worth having names colours twice: once as a ramp, and once as
 * a role. `text-secondary` is what a template should reach for, and `#262626`
 * is what it happens to be today. Contrast has to be checked on the role, or the
 * check verifies something nobody uses.
 *
 * @param {string} name Token name, without the leading dashes.
 * @param {Record<string,string>} colors All declared colours.
 * @returns {string|null} A literal value, or null if it cannot be resolved.
 */
export function resolveColor(name, colors, seen = new Set()) {
  if (seen.has(name)) return null; // Alias cycle; the caller reports it.
  seen.add(name);

  const value = colors[name];
  if (value === undefined) return null;

  const alias = String(value).trim().match(/^var\(\s*--([A-Za-z0-9_-]+)\s*\)$/);
  if (alias) return resolveColor(alias[1], colors, seen);

  return value;
}

export const relativeLuminance = (hex) => {
  const [r, g, b] = [0, 2, 4].map((i) => parseInt(hex.slice(1 + i, 3 + i), 16) / 255);
  const channel = (c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
  return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
};

export const contrastRatio = (a, b) => {
  const [high, low] = [relativeLuminance(a), relativeLuminance(b)].sort((x, y) => y - x);
  return (high + 0.05) / (low + 0.05);
};

/**
 * Resolve a theme from themes.json and load its design contract.
 *
 * @param {string} [slug] Theme to load; defaults to the registry's default.
 */
export async function loadTheme(slug) {
  const registry = JSON.parse(await readFile(resolve("themes.json"), "utf8"));
  const themes = registry.themes ?? {};
  const name = slug ?? registry.default;
  const theme = themes[name];

  if (!theme) {
    console.error(`Unknown theme "${name}".`);
    console.error(`themes.json declares: ${Object.keys(themes).join(", ") || "(none)"}`);
    process.exit(1);
  }

  const source = await readFile(resolve(theme.design), "utf8");

  return {
    slug: name,
    dir: theme.dir,
    designPath: theme.design,
    design: readFrontMatter(source, theme.design),
    body: readBody(source),
  };
}

/** Read the `--theme=<slug>` flag from argv, if present. */
export function themeFlag(argv = process.argv.slice(2)) {
  const flag = argv.find((arg) => arg.startsWith("--theme="));
  return flag ? flag.slice("--theme=".length) : undefined;
}
