/**
 * Extract the full legacy content set from the public API.
 *
 * Track G1. Writes raw JSON snapshots to disk BEFORE any transformation, so
 * the project stops depending on api.realisticasia.com staying available.
 *
 * Run: node scripts/extract-content.mjs
 *      node scripts/extract-content.mjs --limit 5   (smoke test)
 */

import { mkdir, writeFile, readFile } from "node:fs/promises";
import { existsSync } from "node:fs";
import { resolve } from "node:path";

const API = "https://api.realisticasia.com/web";
const OUT = resolve("migration/snapshots");
const CONCURRENCY = 4;
const RETRIES = 3;

const args = process.argv.slice(2);
const limitIndex = args.indexOf("--limit");
const LIMIT = limitIndex !== -1 ? Number(args[limitIndex + 1]) : Infinity;
const RESUME = args.includes("--resume");

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function fetchJson(url, attempt = 1) {
  try {
    const response = await fetch(url, {
      headers: {
        "user-agent": "RealisticAsia-ContentMigration/1.0",
        accept: "application/json",
      },
      signal: AbortSignal.timeout(45000),
    });

    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return await response.json();
  } catch (error) {
    if (attempt >= RETRIES) throw new Error(`${url}: ${error.message}`);
    await sleep(1000 * attempt);
    return fetchJson(url, attempt + 1);
  }
}

async function fetchPaginated(path, params = {}) {
  const build = (page) => {
    const url = new URL(`${API}/${path}`);
    for (const [k, v] of Object.entries({ ...params, per_page: 100, page })) {
      url.searchParams.set(k, String(v));
    }
    return url.toString();
  };

  const first = await fetchJson(build(1));
  const rows = [...(first.data ?? [])];
  const lastPage = Number(first.meta?.last_page ?? 1);

  for (let page = 2; page <= lastPage; page += 1) {
    const next = await fetchJson(build(page));
    rows.push(...(next.data ?? []));
  }

  return rows;
}

/** Run tasks with bounded concurrency so the source API is not hammered. */
async function mapLimit(items, limit, worker) {
  const results = new Array(items.length);
  let cursor = 0;
  let done = 0;

  async function run() {
    while (cursor < items.length) {
      const index = cursor++;
      try {
        results[index] = await worker(items[index], index);
      } catch (error) {
        results[index] = { __error: error.message, __item: items[index] };
      }
      done += 1;
      if (done % 25 === 0 || done === items.length) {
        process.stdout.write(`\r    ${done}/${items.length}`);
      }
    }
  }

  await Promise.all(Array.from({ length: Math.min(limit, items.length) }, run));
  process.stdout.write("\n");
  return results;
}

async function save(name, payload) {
  await writeFile(resolve(OUT, `${name}.json`), JSON.stringify(payload, null, 2), "utf8");
}

async function loadIfPresent(name) {
  const path = resolve(OUT, `${name}.json`);
  if (!RESUME || !existsSync(path)) return null;
  try {
    return JSON.parse(await readFile(path, "utf8"));
  } catch {
    return null;
  }
}

async function main() {
  await mkdir(OUT, { recursive: true });

  const started = new Date().toISOString();
  const report = { extracted_at: started, api: API, counts: {}, errors: [] };

  console.log("Extracting from", API);
  if (LIMIT !== Infinity) console.log(`Limit: ${LIMIT} detail records per type`);

  // --- Listings -----------------------------------------------------------
  console.log("\n[1/6] Listings");

  let tourList = await loadIfPresent("tours-list");
  if (!tourList) {
    tourList = await fetchPaginated("tour/search");
    await save("tours-list", tourList);
  }
  console.log(`    tours: ${tourList.length}`);

  let postList = await loadIfPresent("posts-list");
  if (!postList) {
    postList = await fetchPaginated("blog/posts");
    await save("posts-list", postList);
  }
  console.log(`    posts: ${postList.length}`);

  // --- Reference data -----------------------------------------------------
  console.log("\n[2/6] Reference data");
  const reference = {};
  for (const [name, path] of [
    ["destinations", "destinations"],
    ["travel-styles", "travel-styles"],
    ["blog-categories", "blog/categories"],
    ["jobs", "job"],
  ]) {
    try {
      const payload = await fetchJson(`${API}/${path}`);
      reference[name] = payload.data ?? payload;
      await save(name, reference[name]);
      console.log(`    ${name}: ${Array.isArray(reference[name]) ? reference[name].length : "object"}`);
    } catch (error) {
      report.errors.push({ stage: "reference", name, message: error.message });
      console.log(`    ${name}: FAILED (${error.message})`);
    }
  }

  // --- Cities, derived from the tour listing relations ---------------------
  console.log("\n[3/6] Cities");

  /*
   * The tour listing relation carries only name, slug, and coordinates. The
   * /city/{id} detail route adds description, travel_guides, and
   * places_of_interest — roughly 10,000 characters per city.
   *
   * A parity check against the mirror caught this: imported city pages held
   * 14% of the text their legacy counterparts render.
   */
  const cityMap = new Map();
  for (const tour of tourList) {
    for (const city of [...(tour.cities ?? []), tour.startCity, tour.endCity].filter(Boolean)) {
      if (city.id) cityMap.set(city.id, city);
    }
  }

  const cityIds = [...cityMap.keys()];
  const cityDetails = await mapLimit(cityIds, CONCURRENCY, async (id) => {
    const payload = await fetchJson(`${API}/city/${id}`);
    return payload.data ?? payload;
  });

  const cityOk = cityDetails.filter((c) => c && !c.__error);
  const cityFailed = cityDetails.filter((c) => c && c.__error);

  // Fall back to the listing record where a detail call failed.
  const cities = cityIds.map((id) => {
    const detail = cityOk.find((c) => Number(c.id) === Number(id));
    return detail ?? cityMap.get(id);
  });

  await save("cities", cities);
  cityFailed.forEach((f) => report.errors.push({ stage: "city-detail", ...f }));
  console.log(`    cities: ${cities.length}  (detail ok: ${cityOk.length}, failed: ${cityFailed.length})`);

  // --- Tour details -------------------------------------------------------
  console.log("\n[4/6] Tour details");
  const tourIds = tourList.map((t) => t.id).filter(Boolean).slice(0, LIMIT);
  const tourDetails = await mapLimit(tourIds, CONCURRENCY, async (id) => {
    const payload = await fetchJson(`${API}/tour/${id}`);
    return payload.data ?? payload;
  });

  const tourOk = tourDetails.filter((t) => t && !t.__error);
  const tourFailed = tourDetails.filter((t) => t && t.__error);
  await save("tours-detail", tourOk);
  tourFailed.forEach((f) => report.errors.push({ stage: "tour-detail", ...f }));
  console.log(`    ok: ${tourOk.length}  failed: ${tourFailed.length}`);

  // --- Blog details -------------------------------------------------------
  console.log("\n[5/6] Blog details");
  const postCandidates = postList.slice(0, LIMIT);
  const postDetails = await mapLimit(postCandidates, CONCURRENCY, async (post) => {
    // The listing slug carries an id prefix; the detail route accepts the id.
    const payload = await fetchJson(`${API}/blog/post/${post.id}`);
    const detail = payload.data ?? payload;

    // The detail response omits `id` and `slug`; carry them over from the
    // listing so the importer can key records idempotently.
    return { ...detail, id: post.id, slug: detail.slug ?? post.slug };
  });

  const postOk = postDetails.filter((p) => p && !p.__error);
  const postFailed = postDetails.filter((p) => p && p.__error);

  // If the detail route does not exist, the listing may already carry bodies.
  if (postOk.length === 0 && postCandidates.length > 0) {
    console.log("    detail route unavailable; falling back to listing payloads");
    await save("posts-detail", postCandidates);
    report.notes = ["blog detail route unavailable; used listing payloads"];
  } else {
    await save("posts-detail", postOk);
    postFailed.forEach((f) => report.errors.push({ stage: "post-detail", ...f }));
  }
  console.log(`    ok: ${postOk.length}  failed: ${postFailed.length}`);

  // --- Media inventory ----------------------------------------------------
  console.log("\n[6/6] Media inventory");
  const media = new Map();

  const collectMedia = (node) => {
    if (!node || typeof node !== "object") return;
    if (Array.isArray(node)) return node.forEach(collectMedia);

    if (node.originalUrl && node.id) {
      media.set(node.id, {
        id: node.id,
        url: node.originalUrl,
        name: node.name ?? "",
        fileName: node.fileName ?? "",
        size: node.size ?? 0,
      });
    }

    for (const value of Object.values(node)) collectMedia(value);
  };

  collectMedia(tourOk);
  collectMedia(postOk.length ? postOk : postCandidates);
  collectMedia(cities);
  collectMedia(Object.values(reference));

  const mediaList = [...media.values()];
  await save("media-inventory", mediaList);
  console.log(`    unique assets: ${mediaList.length}`);

  // --- Report -------------------------------------------------------------
  report.counts = {
    tours_listed: tourList.length,
    tours_detailed: tourOk.length,
    posts_listed: postList.length,
    posts_detailed: postOk.length || postCandidates.length,
    cities: cities.length,
    destinations: reference.destinations?.length ?? 0,
    travel_styles: reference["travel-styles"]?.length ?? 0,
    blog_categories: reference["blog-categories"]?.length ?? 0,
    jobs: reference.jobs?.length ?? 0,
    media_assets: mediaList.length,
  };
  report.finished_at = new Date().toISOString();

  await save("_report", report);

  console.log("\n--- Summary ---");
  for (const [key, value] of Object.entries(report.counts)) {
    console.log(`  ${key.padEnd(20)} ${value}`);
  }
  if (report.errors.length) {
    console.log(`\n  ${report.errors.length} errors, see migration/snapshots/_report.json`);
  }
  console.log(`\nSnapshots written to ${OUT}`);
}

main().catch((error) => {
  console.error("\nExtraction failed:", error.message);
  process.exit(1);
});
