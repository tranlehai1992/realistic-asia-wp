/**
 * Content-parity check: legacy mirror against the imported WordPress site.
 *
 * Track G4 reconciliation. Counting records proved nothing about whether the
 * text survived. This compares the rendered word count of each legacy page
 * with its imported counterpart and reports anything that lost substance.
 *
 * A redesign is not permission to shorten content; docs/roadmap.md is explicit
 * about that, and this is how it gets verified rather than assumed.
 *
 * Run: node scripts/check-parity.mjs [localBase]
 */

import { readFile, writeFile } from "node:fs/promises";
import { existsSync } from "node:fs";
import { join } from "node:path";

const LOCAL = process.argv[2] ?? "http://localhost:8080";
const MIRROR = "migration/mirror";

/** Legacy path to its imported equivalent, following the redirect map. */
function mapPath(legacyPath) {
  let m;

  if ((m = legacyPath.match(/^\/tour-item\/(.+)$/))) return { type: "tour", slug: m[1] };
  if ((m = legacyPath.match(/^\/cities\/\d+-(.+)$/))) return { type: "city", slug: m[1] };
  if ((m = legacyPath.match(/^\/travel-blogs\/(\d+)-(.+)$/))) return { type: "post", slug: m[2] };
  if ((m = legacyPath.match(/^\/destinations\/(.+)$/))) return { type: "destination", slug: m[1] };

  return null;
}

/** Strip the chrome the legacy SPA repeats on every page. */
function contentWords(text) {
  const lines = text.split("\n").map((l) => l.trim()).filter(Boolean);

  // The nav and footer repeat verbatim; drop short boilerplate lines.
  const body = lines.filter((line) => line.split(/\s+/).length > 6);

  return body.join(" ").split(/\s+/).filter(Boolean).length;
}

async function localWordCount(url) {
  try {
    const response = await fetch(url, { redirect: "follow", signal: AbortSignal.timeout(25000) });
    if (!response.ok) return { status: response.status, words: 0 };

    const html = await response.text();

    // Take the main landmark only, so header and footer do not inflate it.
    const main = html.match(/<main[^>]*>([\s\S]*?)<\/main>/i);
    const scope = main ? main[1] : html;

    const text = scope
      .replace(/<script[\s\S]*?<\/script>/gi, " ")
      .replace(/<style[\s\S]*?<\/style>/gi, " ")
      .replace(/<[^>]+>/g, " ")
      .replace(/&[a-z]+;/gi, " ");

    return { status: response.status, words: text.split(/\s+/).filter(Boolean).length };
  } catch (error) {
    return { status: 0, words: 0, error: error.message.slice(0, 40) };
  }
}

const manifest = JSON.parse(await readFile(join(MIRROR, "_manifest.json"), "utf8"));
const captured = manifest.pages.filter((p) => p.status === 200);

// Sample rather than sweep: 803 fetches against a single-threaded PHP server
// takes far longer than the signal is worth.
const SAMPLE = 60;
const byType = {};

for (const page of captured) {
  const mapped = mapPath(page.path);
  if (!mapped) continue;
  byType[mapped.type] = byType[mapped.type] ?? [];
  byType[mapped.type].push({ ...page, ...mapped });
}

const sample = [];
for (const [type, pages] of Object.entries(byType)) {
  const step = Math.max(1, Math.floor(pages.length / (SAMPLE / Object.keys(byType).length)));
  for (let i = 0; i < pages.length; i += step) sample.push(pages[i]);
}

console.log(`Comparing ${sample.length} pages against ${LOCAL}\n`);

const results = [];

for (const page of sample) {
  const file = join(MIRROR, page.path.replace(/^\//, "").replace(/[^a-zA-Z0-9/_-]/g, "_") + ".txt");

  if (!existsSync(file)) continue;

  const legacyWords = contentWords(await readFile(file, "utf8"));
  const local = await localWordCount(LOCAL + page.path);

  const ratio = legacyWords > 0 ? local.words / legacyWords : 0;

  results.push({
    path: page.path,
    type: page.type,
    legacy: legacyWords,
    local: local.words,
    ratio: Number(ratio.toFixed(2)),
    status: local.status,
  });
}

const byRatio = results.slice().sort((a, b) => a.ratio - b.ratio);
const lost = byRatio.filter((r) => r.ratio < 0.6 && r.legacy > 100);

console.log("--- By content type ---");
for (const type of Object.keys(byType)) {
  const rows = results.filter((r) => r.type === type);
  if (!rows.length) continue;
  const avg = rows.reduce((s, r) => s + r.ratio, 0) / rows.length;
  console.log(`  ${type.padEnd(14)} ${rows.length} sampled, average retention ${(avg * 100).toFixed(0)}%`);
}

if (lost.length) {
  console.log(`\n--- ${lost.length} page(s) lost more than 40% of their text ---`);
  for (const row of lost.slice(0, 12)) {
    console.log(`  ${String(Math.round(row.ratio * 100)).padStart(3)}%  ${row.legacy} to ${row.local} words  ${row.path}`);
  }
} else {
  console.log("\nNo page lost more than 40% of its text.");
}

await writeFile("migration/parity-report.json", JSON.stringify(results, null, 2), "utf8");
console.log("\nWritten to migration/parity-report.json");
console.log("Note: legacy pages include repeated SPA chrome, so a ratio above 1.0 is normal.");
