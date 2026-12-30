/**
 * Visual and accessibility QA against the running local site.
 *
 * Checks the things a status-code sweep cannot: real layout at three
 * breakpoints, horizontal overflow, tap target sizes, focus visibility,
 * heading order, and Vietnamese diacritic rendering.
 *
 * Uses the Chromium already installed under ms-playwright rather than
 * downloading another copy.
 *
 * Run: node scripts/qa-visual.mjs [baseUrl]
 */

import { chromium } from "playwright-core";
import { mkdir, writeFile } from "node:fs/promises";
import { homedir } from "node:os";

import { findChromium } from "./lib/chromium.mjs";

const BASE = process.argv[2] ?? "http://localhost:8080";
const OUT = "output/qa";

const VIEWPORTS = [
  { name: "mobile", width: 390, height: 844 },
  { name: "tablet", width: 768, height: 1024 },
  { name: "desktop", width: 1440, height: 900 },
];

const PAGES = [
  { name: "home", path: "/" },
  { name: "tour-archive", path: "/hanh-trinh/" },
  { name: "tour-filtered", path: "/hanh-trinh/?phong-cach=local-immersion" },
  { name: "blog", path: "/cau-chuyen/" },
  { name: "contact", path: "/lien-he/" },
  { name: "about", path: "/gioi-thieu/" },
  { name: "search", path: "/?s=vietnam" },
  // Detail templates. Tour detail is the highest-volume page in the site at
  // 234 URLs, and was missing from the first QA pass entirely.
  { name: "tour-detail", path: "/en/hanh-trinh/adventure-vietnam-in-17-days/" },
  { name: "experience", path: "/trai-nghiem/demo-lop-nau-an-hoi-an/" },
  { name: "city-detail", path: "/en/thanh-pho/bac-ha/" },
  { name: "destination-detail", path: "/en/diem-den/myanmar/" },
  { name: "blog-detail", path: "/en/beyond-angkor-discovering-siem-reaps-living-heritage-2/" },
  // The 404 page is expected to return 404; its own status is not a defect.
  { name: "not-found", path: "/khong-ton-tai/", expect404: true },
];

/** Checks that run inside the page. */
const AUDIT = () => {
  const problems = [];
  const doc = document.documentElement;

  // Horizontal overflow is the most common responsive failure.
  if (doc.scrollWidth > doc.clientWidth + 1) {
    const wide = [...document.querySelectorAll("*")]
      .filter((el) => el.getBoundingClientRect().right > doc.clientWidth + 1)
      .slice(0, 3)
      .map((el) => el.tagName.toLowerCase() + (el.className ? "." + String(el.className).split(" ")[0] : ""));

    problems.push({
      kind: "overflow",
      detail: `page scrolls horizontally by ${doc.scrollWidth - doc.clientWidth}px`,
      culprits: wide,
    });
  }

  // Tap targets. The design system requires 44px minimum.
  const small = [];
  for (const el of document.querySelectorAll("a, button, input, select, textarea")) {
    const box = el.getBoundingClientRect();
    if (box.width === 0 && box.height === 0) continue;
    if (el.closest("[hidden]")) continue;
    if (box.height < 44 && box.width < 44) {
      small.push({
        tag: el.tagName.toLowerCase(),
        cls: String(el.className || "").split(" ")[0],
        size: `${Math.round(box.width)}x${Math.round(box.height)}`,
        text: (el.textContent || "").trim().slice(0, 24),
      });
    }
  }
  if (small.length) {
    problems.push({ kind: "tap-target", detail: `${small.length} under 44px`, items: small.slice(0, 5) });
  }

  // Heading order.
  const levels = [...document.querySelectorAll("h1,h2,h3,h4,h5,h6")].map((h) => Number(h.tagName[1]));
  const h1Count = levels.filter((l) => l === 1).length;
  if (h1Count !== 1) {
    problems.push({ kind: "heading", detail: `${h1Count} h1 elements` });
  }
  for (let i = 1; i < levels.length; i += 1) {
    if (levels[i] - levels[i - 1] > 1) {
      problems.push({ kind: "heading", detail: `h${levels[i - 1]} jumps to h${levels[i]}` });
      break;
    }
  }

  // Images without alt.
  const noAlt = [...document.querySelectorAll("img:not([alt])")].length;
  if (noAlt) problems.push({ kind: "alt", detail: `${noAlt} images missing alt` });

  // Vietnamese diacritics: a glyph that fails to render collapses to zero width.
  const withDiacritics = [...document.querySelectorAll("h1, h2, h3, p, a")]
    .filter((el) => /[ăâđêôơưàáảãạằắẳẵặầấẩẫậèéẻẽẹềếểễệìíỉĩịòóỏõọồốổỗộờớởỡợùúủũụừứửữựỳýỷỹỵ]/i.test(el.textContent || ""))
    .slice(0, 40);

  const clipped = withDiacritics.filter((el) => {
    const style = getComputedStyle(el);
    return parseFloat(style.lineHeight) > 0 && el.scrollHeight > el.clientHeight + 2;
  }).length;

  return {
    problems,
    stats: {
      diacriticElements: withDiacritics.length,
      clippedText: clipped,
      images: document.querySelectorAll("img").length,
      links: document.querySelectorAll("a").length,
      scrollWidth: doc.scrollWidth,
      clientWidth: doc.clientWidth,
    },
  };
};

async function main() {
  const executablePath = await findChromium();

  if (!executablePath) {
    console.error("No Chromium found under ms-playwright. Install with: npx playwright install chromium");
    process.exit(1);
  }

  console.log("Using existing browser:", executablePath.replace(homedir(), "~"));
  console.log("Target:", BASE, "\n");

  await mkdir(OUT, { recursive: true });

  const browser = await chromium.launch({ executablePath, headless: true });
  const findings = [];

  for (const viewport of VIEWPORTS) {
    const context = await browser.newContext({
      viewport: { width: viewport.width, height: viewport.height },
      deviceScaleFactor: 1,
    });

    console.log(`--- ${viewport.name} (${viewport.width}px) ---`);

    for (const target of PAGES) {
      const page = await context.newPage();
      const consoleErrors = [];

      page.on("console", (message) => {
        if (message.type() === "error") consoleErrors.push(message.text().slice(0, 100));
      });
      page.on("pageerror", (error) => consoleErrors.push("JS: " + error.message.slice(0, 100)));

      try {
        await page.goto(BASE + target.path, { waitUntil: "networkidle", timeout: 40000 });
        const result = await page.evaluate(AUDIT);

        // A 404 page legitimately logs its own 404; only flag other errors.
        const realErrors = target.expect404
          ? consoleErrors.filter((text) => !/status of 404/.test(text))
          : consoleErrors;

        if (realErrors.length) {
          result.problems.push({ kind: "console", detail: realErrors[0], count: realErrors.length });
        }

        const status = result.problems.length ? `${result.problems.length} issue(s)` : "clean";
        console.log(`  ${target.name.padEnd(16)} ${status}`);

        for (const problem of result.problems) {
          console.log(`      [${problem.kind}] ${problem.detail}`);
          if (problem.culprits) console.log(`          ${problem.culprits.join(", ")}`);
          if (problem.items) {
            for (const item of problem.items) {
              console.log(`          ${item.tag}.${item.cls} ${item.size} "${item.text}"`);
            }
          }
        }

        findings.push({ viewport: viewport.name, page: target.name, ...result });

        // Screenshot the desktop and mobile views for review.
        if (viewport.name !== "tablet") {
          await page.screenshot({
            path: `${OUT}/${target.name}-${viewport.name}.png`,
            fullPage: false,
          });
        }
      } catch (error) {
        console.log(`  ${target.name.padEnd(16)} FAILED: ${error.message.split("\n")[0].slice(0, 70)}`);
        findings.push({ viewport: viewport.name, page: target.name, error: error.message });
      }

      await page.close();
    }

    await context.close();
    console.log("");
  }

  // Keyboard walk on one representative page.
  console.log("--- keyboard navigation (desktop) ---");
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await context.newPage();
  await page.goto(BASE + "/", { waitUntil: "networkidle" });

  const firstStop = await page.evaluate(() => {
    const el = document.querySelector("a, button");
    return el ? el.className || el.tagName : "none";
  });

  await page.keyboard.press("Tab");
  const focused = await page.evaluate(() => {
    const el = document.activeElement;
    if (!el) return null;
    const style = getComputedStyle(el);
    return {
      tag: el.tagName.toLowerCase(),
      cls: String(el.className || "").slice(0, 30),
      text: (el.textContent || "").trim().slice(0, 30),
      outline: style.outlineStyle !== "none" || style.boxShadow !== "none",
    };
  });

  console.log(`  first tab stop: ${focused?.tag}.${focused?.cls} "${focused?.text}"`);
  console.log(`  focus visible:  ${focused?.outline ? "yes" : "NO - focus indicator missing"}`);
  console.log(`  expected:       skip-link (was "${firstStop}")`);

  // Mega menu keyboard behaviour.
  const megaTrigger = await page.$("[data-mega-trigger]");
  if (megaTrigger) {
    await megaTrigger.click();
    const openState = await page.getAttribute("[data-mega-trigger]", "aria-expanded");
    await page.keyboard.press("Escape");
    const closedState = await page.getAttribute("[data-mega-trigger]", "aria-expanded");
    console.log(`  mega menu:      open=${openState} then Esc closes=${closedState === "false" ? "yes" : "NO"}`);
  }

  await context.close();
  await browser.close();

  await writeFile(`${OUT}/findings.json`, JSON.stringify(findings, null, 2), "utf8");

  const total = findings.reduce((sum, f) => sum + (f.problems?.length ?? 0), 0);
  console.log(`\n${total} issue(s) across ${findings.length} page renders`);
  console.log(`Screenshots and findings.json in ${OUT}/`);
}

main().catch((error) => {
  console.error("QA run failed:", error.message);
  process.exit(1);
});
