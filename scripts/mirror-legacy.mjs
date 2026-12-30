/**
 * Render and archive the legacy site.
 *
 * Track G1. Three purposes, in priority order:
 *
 *   1. Insurance. api.realisticasia.com is the one dependency this project
 *      does not control.
 *   2. Content-parity comparison after import.
 *   3. The only source for static page content (about-us, meet-the-team,
 *      responsible) which has no API endpoint.
 *
 * Explicitly NOT a reference for theme implementation. The legacy site is a
 * Nuxt SPA whose rendered markup is non-semantic with generated class names;
 * docs/decisions.md records the same judgement about the HospiCore sample.
 *
 * wget cannot mirror a client-rendered SPA, so pages are rendered in a real
 * browser. Reuses the Chromium already under ms-playwright.
 *
 * Run: node scripts/mirror-legacy.mjs
 *      node scripts/mirror-legacy.mjs --limit 20     smoke test
 *      node scripts/mirror-legacy.mjs --static-only  just the pages with no API
 */

import { chromium } from "playwright-core";
import { mkdir, writeFile, readFile } from "node:fs/promises";
import { homedir } from "node:os";
import { join, dirname } from "node:path";

import { findChromium } from "./lib/chromium.mjs";

const SITE = "https://realisticasia.com";
const OUT = "migration/mirror";
const INVENTORY = "docs/site-inventory/realisticasia-url-inventory.csv";
const CONCURRENCY = 3;

const args = process.argv.slice(2);
const limitIndex = args.indexOf("--limit");
const LIMIT = limitIndex !== -1 ? Number(args[limitIndex + 1]) : Infinity;
const STATIC_ONLY = args.includes("--static-only");

/**
 * Pages with no API endpoint. These are the ones the mirror is genuinely
 * needed for; everything else already exists as JSON in migration/snapshots.
 */
const STATIC_PAGES = [
  "/",
  "/about-us",
  "/meet-the-team",
  "/responsible",
  "/our-project",
  "/contact-us",
  "/enquiry",
  "/tailor-made-tours",
  "/our-favourite-tours",
  "/ready-to-book-tours",
  "/special-offers",
  "/multi-country",
  "/travel-experiences",
  "/sustainable-tour",
  "/sustainable-experiences",
  "/sustainable-accommodation",
  "/pages/Privacy-Policy",
  "/pages/realistic-asia-terms-and-conditions",
  "/jobs",
  "/job/apply",
];

/** Turn a URL path into a safe file path. */
function pathToFile(urlPath) {
  const clean = urlPath.replace(/^\/|\/$/g, "") || "index";
  return join(OUT, clean.replace(/[^a-zA-Z0-9/_-]/g, "_") + ".html");
}

async function loadPaths() {
  if (STATIC_ONLY) return STATIC_PAGES;

  const csv = await readFile(INVENTORY, "utf8");
  const rows = csv.split(/\r?\n/).slice(1).filter(Boolean);

  const paths = rows
    .map((line) => {
      const cells = line.match(/("([^"]|"")*"|[^,]*)/g) ?? [];
      return (cells[2] ?? "").replace(/^"|"$/g, "");
    })
    .filter((p) => p.startsWith("/"));

  // Static pages first: they are the reason this exists.
  const unique = [...new Set([...STATIC_PAGES, ...paths])];
  return unique.slice(0, LIMIT);
}

async function main() {
  const executablePath = await findChromium();

  if (!executablePath) {
    console.error("No Chromium found under ms-playwright.");
    process.exit(1);
  }

  const paths = await loadPaths();
  await mkdir(OUT, { recursive: true });

  console.log(`Mirroring ${paths.length} pages from ${SITE}`);
  console.log(`Browser: ${executablePath.replace(homedir(), "~")}\n`);

  const browser = await chromium.launch({ executablePath, headless: true });
  const context = await browser.newContext({
    viewport: { width: 1440, height: 900 },
    userAgent: "RealisticAsia-MigrationArchive/1.0",
  });

  // Images are not needed: the archive is for text and structure, and the CDN
  // assets are already inventoried separately.
  await context.route("**/*.{png,jpg,jpeg,webp,avif,gif,svg,woff,woff2,ttf}", (route) => route.abort());

  const results = [];
  let cursor = 0;
  let done = 0;

  async function worker() {
    while (cursor < paths.length) {
      const index = cursor++;
      const urlPath = paths[index];
      const page = await context.newPage();

      try {
        /*
         * networkidle never fires on this SPA: it keeps connections open, and
         * every page timed out at 45s. domcontentloaded plus a fixed settle
         * captures the full rendered text in about 4 seconds.
         */
        const response = await page.goto(SITE + urlPath, {
          waitUntil: "domcontentloaded",
          timeout: 45000,
        });

        await page.waitForTimeout(2500);

        const html = await page.content();
        const title = await page.title();

        const text = await page.evaluate(() => {
          const main = document.querySelector("main") || document.body;
          return (main.innerText || "").replace(/\n{3,}/g, "\n\n").trim();
        });

        const file = pathToFile(urlPath);
        await mkdir(dirname(file), { recursive: true });
        await writeFile(file, html, "utf8");
        await writeFile(file.replace(/\.html$/, ".txt"), text, "utf8");

        results.push({
          path: urlPath,
          status: response?.status() ?? 0,
          title,
          words: text.split(/\s+/).filter(Boolean).length,
          file,
        });
      } catch (error) {
        results.push({ path: urlPath, status: 0, error: error.message.split("\n")[0].slice(0, 60) });
      }

      await page.close();
      done += 1;

      if (done % 10 === 0 || done === paths.length) {
        process.stdout.write(`\r  ${done}/${paths.length}`);
      }
    }
  }

  await Promise.all(Array.from({ length: CONCURRENCY }, worker));
  process.stdout.write("\n");

  await context.close();
  await browser.close();

  const ok = results.filter((r) => r.status === 200);
  const failed = results.filter((r) => r.status !== 200);

  await writeFile(
    join(OUT, "_manifest.json"),
    JSON.stringify(
      {
        mirrored_at: new Date().toISOString(),
        site: SITE,
        total: results.length,
        ok: ok.length,
        failed: failed.length,
        purpose: "Archive and content-parity comparison only. Not a reference for theme implementation.",
        pages: results,
      },
      null,
      2
    ),
    "utf8"
  );

  console.log(`\n  captured: ${ok.length}`);
  console.log(`  failed:   ${failed.length}`);

  if (failed.length) {
    console.log("\n  failures:");
    for (const f of failed.slice(0, 8)) {
      console.log(`    ${f.status || "err"}  ${f.path}  ${f.error ?? ""}`);
    }
  }

  const staticCaptured = ok.filter((r) => STATIC_PAGES.includes(r.path));
  console.log(`\n  static pages with no API endpoint: ${staticCaptured.length}/${STATIC_PAGES.length}`);

  const withContent = staticCaptured.filter((r) => r.words > 50);
  console.log(`  of those, carrying real text: ${withContent.length}`);

  console.log(`\nWritten to ${OUT}/ (.html and .txt per page, plus _manifest.json)`);
}

main().catch((error) => {
  console.error("Mirror failed:", error.message);
  process.exit(1);
});
