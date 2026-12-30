/**
 * Generate a theme's CSS custom properties from its design contract.
 *
 * The design file is the canonical token contract. This script is the only
 * thing allowed to write _tokens.scss, so the two can never drift apart the
 * way DESIGN.md and docs/design-guideline.html did before 2026-09-02.
 *
 * The repo carries more than one brand, so both the design source and the
 * output path come from themes.json rather than being hard-coded here.
 *
 * Run: node scripts/build-tokens.mjs [--theme=<slug>]
 */

import { writeFile, mkdir } from "node:fs/promises";
import { dirname, resolve } from "node:path";

import { contrastRatio, isHex, loadTheme, resolveColor, themeFlag } from "./lib/design.mjs";

const loaded = await loadTheme(themeFlag());
const slug = loaded.slug;
const theme = { dir: loaded.dir, design: loaded.designPath };

const TARGET = resolve(theme.dir, "assets/src/scss/_tokens.scss");

/**
 * Read the contrast pairs the design depends on.
 *
 * Each theme declares its own, because the pairs name brand tokens and no two
 * brands share a palette. A theme with no declared pairs is a build error, not
 * a theme that skips the check: an unguarded token build is how the WCAG
 * failures found in the v0.9 audit reached the templates in the first place.
 */
function readContract(design) {
  const declared = design.contrast;

  if (!declared || typeof declared !== "object" || !Object.keys(declared).length) {
    console.error(`${theme.design} declares no "contrast:" pairs.`);
    console.error("Add a contrast block naming the foreground/background pairs the");
    console.error("design depends on, each with fg, bg, and a minimum ratio.");
    process.exit(1);
  }

  const contract = [];
  const malformed = [];

  for (const [name, pair] of Object.entries(declared)) {
    const min = Number(pair?.min);

    // A non-numeric min would make every `ratio < min` comparison false and
    // wave the pair through, so reject it here rather than pass it silently.
    if (!pair?.fg || !pair?.bg || !Number.isFinite(min) || min <= 0) {
      malformed.push(`${name}: needs fg, bg, and a positive numeric min`);
      continue;
    }

    contract.push({ name, fg: pair.fg, bg: pair.bg, min, note: pair.note ?? name });
  }

  if (malformed.length) {
    console.error(`Malformed contrast pairs in ${theme.design}:\n`);
    for (const entry of malformed) console.error(`  - ${entry}`);
    process.exit(1);
  }

  return contract;
}

function verifyContrast(colors, contract) {
  const failures = [];

  for (const { fg, bg, min, note } of contract) {
    /*
     * Pairs are declared on role names - text-secondary, surface-primary - and
     * resolved through their aliases here. Checking the ramp value instead
     * would verify a colour no template ever names.
     */
    const fgValue = resolveColor(fg, colors);
    const bgValue = resolveColor(bg, colors);

    if (fgValue === null || bgValue === null) {
      failures.push(`${fg} on ${bg}: unresolved token or alias cycle`);
      continue;
    }

    // Ratios are only defined for opaque colours; rgba() and named colours
    // would parse to NaN and pass the comparison below.
    if (!isHex(fgValue) || !isHex(bgValue)) {
      failures.push(`${fg} on ${bg}: resolves to ${fgValue} on ${bgValue}, needs #rrggbb`);
      continue;
    }

    const ratio = contrastRatio(fgValue, bgValue);
    if (ratio < min) {
      failures.push(`${fg} on ${bg} = ${ratio.toFixed(2)}, needs ${min} (${note})`);
    }
  }

  return failures;
}

const kebab = (value) => value.replace(/([a-z0-9])([A-Z])/g, "$1-$2").toLowerCase();

function buildStylesheet(design) {
  const { colors = {}, typography = {}, spacing = {}, rounded = {}, motion = {} } = design;

  const lines = [
    `// Generated from ${theme.design} by scripts/build-tokens.mjs.`,
    "// Do not edit by hand. Change the design file and re-run the script.",
    "",
    ":root {",
    "  color-scheme: light; // v1.0 ships light only; stops browsers inverting form controls.",
    "",
    "  // Colors",
  ];

  for (const [name, value] of Object.entries(colors)) {
    lines.push(`  --${name}: ${value};`);
  }

  lines.push("", "  // Spacing");
  for (const [name, value] of Object.entries(spacing)) {
    lines.push(`  --space-${name}: ${value};`);
  }

  lines.push("", "  // Radius");
  for (const [name, value] of Object.entries(rounded)) {
    lines.push(`  --radius-${name}: ${value};`);
  }

  if (Object.keys(motion).length) {
    lines.push("", "  // Motion");
    for (const [name, value] of Object.entries(motion)) {
      lines.push(`  --motion-${name}: ${value};`);
    }
  }

  /*
   * Prefer an explicit declaration:
   *
   *   fonts:
   *     heading: "..."
   *     body: "..."
   *
   * Inferring the split from the stack only works for a serif/sans pairing.
   * A brand whose display and body faces are both sans - which is most of
   * them - collapses into one family and the build has no way to tell which
   * is which.
   */
  const fontFamilies = new Map();

  if (design.fonts?.heading && design.fonts?.body) {
    fontFamilies.set("heading", design.fonts.heading);
    fontFamilies.set("body", design.fonts.body);
  } else {
    /*
     * Fallback for a design file that predates the fonts block. Split by stack,
     * not by the word "serif": that matched "sans-serif" too, so every family
     * classified as heading and --font-body was never emitted. Body text then
     * fell back to Times New Roman on any machine without the font installed.
     */
    for (const style of Object.values(typography)) {
      if (typeof style !== "object" || !style.fontFamily) continue;
      const isSerif = /serif/i.test(style.fontFamily) && !/sans-serif/i.test(style.fontFamily);
      const key = isSerif ? "heading" : "body";
      if (!fontFamilies.has(key)) fontFamilies.set(key, style.fontFamily);
    }
  }

  if (fontFamilies.size < 2) {
    console.error("Expected both a heading and a body family; got:", [...fontFamilies.keys()]);
    console.error("Declare them explicitly in the design front matter:");
    console.error("  fonts:");
    console.error('    heading: "..."');
    console.error('    body: "..."');
    process.exit(1);
  }

  lines.push("", "  // Font families");
  for (const [key, family] of fontFamilies) {
    lines.push(`  --font-${key}: ${family};`);
  }

  lines.push("", "  // Typography scale");
  for (const [name, style] of Object.entries(typography)) {
    if (typeof style !== "object") continue;
    const slug = kebab(name);
    if (style.fontSize) lines.push(`  --type-${slug}-size: ${style.fontSize};`);
    if (style.fontWeight) lines.push(`  --type-${slug}-weight: ${style.fontWeight};`);
    if (style.lineHeight) lines.push(`  --type-${slug}-leading: ${style.lineHeight};`);
  }

  lines.push("}", "");
  return lines.join("\n");
}

const design = loaded.design;
const contract = readContract(design);

const failures = verifyContrast(design.colors ?? {}, contract);
if (failures.length) {
  console.error("Contrast contract violated. Tokens not written:\n");
  for (const failure of failures) console.error(`  - ${failure}`);
  console.error(`\nFix the values in ${theme.design}, or update its contrast block if`);
  console.error("the design intent genuinely changed and the decision is recorded.");
  process.exit(1);
}

await mkdir(dirname(TARGET), { recursive: true });
await writeFile(TARGET, buildStylesheet(design), "utf8");

const counts = ["colors", "spacing", "rounded", "typography"]
  .map((key) => `${Object.keys(design[key] ?? {}).length} ${key}`)
  .join(", ");

console.log(`Tokens written to ${theme.dir}/assets/src/scss/_tokens.scss`);
console.log(`  theme: ${slug}, source: ${theme.design}`);
console.log(`  ${counts}`);
console.log(`  ${contract.length} contrast pairs verified`);
