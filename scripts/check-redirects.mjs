/**
 * Check every legacy URL against the running local site.
 *
 * Track G7 verification: how many of the 803 inventory URLs now resolve, and
 * which still need an explicit decision.
 *
 * Run: node scripts/check-redirects.mjs [baseUrl]
 */

import { readFile, writeFile, mkdir } from "node:fs/promises";

const BASE = process.argv[2] ?? "http://localhost:8080";
const INVENTORY = "docs/site-inventory/realisticasia-url-inventory.csv";
const CONCURRENCY = 8;

const csv = await readFile(INVENTORY, "utf8");
const lines = csv.split(/\r?\n/).slice(1).filter(Boolean);

const paths = [...new Set(
  lines.map((line) => {
    // path is the second column; values may be quoted.
    const cells = line.match(/("([^"]|"")*"|[^,]*)/g) ?? [];
    return (cells[2] ?? "").replace(/^"|"$/g, "");
  }).filter((p) => p.startsWith("/"))
)].sort();

console.log(`Checking ${paths.length} inventory paths against ${BASE}\n`);

async function check(path) {
  try {
    const response = await fetch(BASE + path, {
      method: "HEAD",
      redirect: "manual",
      signal: AbortSignal.timeout(20000),
    });
    return { path, status: response.status, location: response.headers.get("location") ?? "" };
  } catch (error) {
    return { path, status: 0, location: error.message.slice(0, 40) };
  }
}

const results = [];
let cursor = 0;

await Promise.all(
  Array.from({ length: CONCURRENCY }, async () => {
    while (cursor < paths.length) {
      const index = cursor++;
      results.push(await check(paths[index]));
      if (results.length % 100 === 0) console.log(`  ${results.length}/${paths.length}`);
    }
  })
);

const counts = {};
for (const { status } of results) counts[status] = (counts[status] ?? 0) + 1;

const labels = { 200: "OK", 301: "redirect", 302: "redirect", 404: "not found", 0: "error" };

console.log("\n--- Status distribution ---");
for (const status of Object.keys(counts).sort((a, b) => a - b)) {
  console.log(`  ${status} ${(labels[status] ?? "").padEnd(12)} ${counts[status]}`);
}

const resolved = (counts[200] ?? 0) + (counts[301] ?? 0) + (counts[302] ?? 0);
console.log(`\nResolved: ${resolved}/${paths.length} (${Math.floor((resolved * 100) / paths.length)}%)`);

const unresolved = results.filter((r) => ![200, 301, 302].includes(r.status));

if (unresolved.length) {
  console.log(`\n--- ${unresolved.length} unresolved, grouped by prefix ---`);
  const groups = {};
  for (const { path } of unresolved) {
    const prefix = "/" + path.replace(/^\/|\/$/g, "").split("/")[0];
    groups[prefix] = (groups[prefix] ?? 0) + 1;
  }
  for (const [prefix, count] of Object.entries(groups).sort((a, b) => b[1] - a[1]).slice(0, 15)) {
    console.log(`  ${String(count).padStart(4)}  ${prefix}`);
  }

  await mkdir("migration", { recursive: true });
  await writeFile(
    "migration/unresolved-urls.txt",
    unresolved.sort((a, b) => a.path.localeCompare(b.path)).map((r) => `${r.status}\t${r.path}`).join("\n"),
    "utf8"
  );
  console.log("\nFull list written to migration/unresolved-urls.txt");
  console.log("Each needs an explicit decision: 301, intentional 410, or noindex.");
}
