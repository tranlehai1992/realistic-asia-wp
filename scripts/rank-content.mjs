/**
 * Rank content by business value, to decide translation order.
 *
 * Track B normally supplies this from Search Console and GA4. Access has not
 * been granted, so this uses the proxy signals available locally:
 *
 *   - inbound internal links, already captured in the inventory CSV `sources`
 *   - presence in the public sitemap
 *   - content depth (itinerary length, body length)
 *   - menu and archive prominence
 *
 * Less accurate than real traffic data. Re-run with the real exports when
 * Track B access arrives.
 *
 * Run: node scripts/rank-content.mjs
 */

import { readFile, writeFile } from "node:fs/promises";

const INVENTORY = "docs/site-inventory/realisticasia-url-inventory.csv";

/** Split a CSV line, respecting quoted cells. */
function parseCsvLine(line) {
  const cells = [];
  let current = "";
  let inQuotes = false;

  for (let i = 0; i < line.length; i += 1) {
    const char = line[i];
    if (char === '"') {
      if (inQuotes && line[i + 1] === '"') {
        current += '"';
        i += 1;
      } else {
        inQuotes = !inQuotes;
      }
    } else if (char === "," && !inQuotes) {
      cells.push(current);
      current = "";
    } else {
      current += char;
    }
  }
  cells.push(current);
  return cells;
}

const csv = await readFile(INVENTORY, "utf8");
const [headerLine, ...rows] = csv.split(/\r?\n/).filter(Boolean);
const header = parseCsvLine(headerLine);

const col = (cells, name) => cells[header.indexOf(name)] ?? "";

const inventory = rows.map(parseCsvLine).map((cells) => ({
  path: col(cells, "path"),
  type: col(cells, "type"),
  status: col(cells, "status"),
  inSitemap: col(cells, "in_sitemap") === "true",
  entityId: col(cells, "entity_id"),
  sources: col(cells, "sources"),
}));

const tours = JSON.parse(await readFile("migration/snapshots/tours-detail.json", "utf8"));
const posts = JSON.parse(await readFile("migration/snapshots/posts-detail.json", "utf8"));
const destinations = JSON.parse(await readFile("migration/snapshots/destinations.json", "utf8"));

/** Count how many pages link to this path. */
function inboundLinks(sources) {
  return (sources.match(/linked from/g) ?? []).length;
}

function scoreFor(path) {
  const record = inventory.find((r) => r.path === path);
  if (!record) return { score: 0, links: 0, sitemap: false };

  const links = inboundLinks(record.sources);
  let score = links * 10;
  if (record.inSitemap) score += 50;
  if (record.status === "200") score += 5;

  return { score, links, sitemap: record.inSitemap };
}

const ranked = [];

// Static and company pages carry the most weight: they are linked sitewide.
for (const record of inventory) {
  if (["Company/editorial page", "Homepage", "Lead/trust page"].includes(record.type)) {
    const { score, links, sitemap } = scoreFor(record.path);
    ranked.push({
      kind: "page",
      path: record.path,
      title: record.path,
      score: score + 200,
      links,
      sitemap,
      words: 0,
    });
  }
}

for (const tour of tours) {
  const path = `/tour-item/${tour.slug}`;
  const { score, links, sitemap } = scoreFor(path);
  const itineraryWords = (tour.itineraries ?? []).reduce(
    (sum, day) => sum + (day.description ?? "").split(/\s+/).length,
    0
  );
  const introWords = (tour.introduction ?? "").split(/\s+/).length;

  ranked.push({
    kind: "tour",
    id: tour.id,
    path,
    title: tour.name,
    // Depth matters: a fully written itinerary is worth more than a stub.
    score: score + Math.min(Math.floor(itineraryWords / 50), 40),
    links,
    sitemap,
    words: itineraryWords + introWords,
  });
}

for (const post of posts) {
  const path = `/travel-blogs/${post.slug}`;
  const { score, links, sitemap } = scoreFor(path);
  const words = (post.content ?? "").replace(/<[^>]*>/g, " ").split(/\s+/).length;

  ranked.push({
    kind: "post",
    id: post.id,
    path,
    title: post.title,
    score: score + Math.min(Math.floor(words / 100), 25),
    links,
    sitemap,
    words,
  });
}

for (const destination of destinations) {
  const path = `/destinations/${destination.slug}`;
  const { score, links, sitemap } = scoreFor(path);

  ranked.push({
    kind: "destination",
    id: destination.id,
    path,
    title: destination.title ?? destination.name,
    // Destinations anchor the information architecture; weight them up.
    score: score + 120,
    links,
    sitemap,
    words: 0,
  });
}

ranked.sort((a, b) => b.score - a.score);

const batchOne = ranked.slice(0, 60);

await writeFile("migration/content-ranking.json", JSON.stringify(ranked, null, 2), "utf8");
await writeFile("migration/translation-batch-1.json", JSON.stringify(batchOne, null, 2), "utf8");

console.log(`Ranked ${ranked.length} records\n`);

const byKind = {};
for (const item of batchOne) byKind[item.kind] = (byKind[item.kind] ?? 0) + 1;

console.log("--- Batch 1 (top 60) ---");
for (const [kind, count] of Object.entries(byKind)) {
  console.log(`  ${kind.padEnd(14)} ${count}`);
}

const words = batchOne.reduce((sum, item) => sum + item.words, 0);
console.log(`\n  approx words to translate: ${words.toLocaleString()}`);

console.log("\n--- Top 15 ---");
for (const item of ranked.slice(0, 15)) {
  console.log(`  ${String(item.score).padStart(4)}  ${item.kind.padEnd(12)} ${String(item.title).slice(0, 52)}`);
}

console.log("\nWritten: migration/content-ranking.json, migration/translation-batch-1.json");
console.log("Re-run with Search Console and GA4 data when Track B access is granted.");
