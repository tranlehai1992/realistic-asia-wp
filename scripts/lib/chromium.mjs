/**
 * Locate the Chromium that `playwright-core` downloaded.
 *
 * The repo depends on playwright-core rather than playwright, so no browser
 * ships with the install and none is resolved automatically. Three scripts
 * need the same lookup; this is that lookup, once.
 *
 * Install the browser with:
 *   node node_modules/playwright-core/cli.js install chromium
 */

import { existsSync } from "node:fs";
import { readdir } from "node:fs/promises";
import { homedir, platform } from "node:os";
import { join } from "node:path";

/** Per-platform layout of a downloaded Chromium build. */
const LAYOUTS = {
  win32: ["chrome-win64/chrome.exe", "chrome-win/chrome.exe"],
  darwin: ["chrome-mac/Chromium.app/Contents/MacOS/Chromium"],
  linux: ["chrome-linux/chrome"],
};

function cacheRoot() {
  if (process.env.PLAYWRIGHT_BROWSERS_PATH) return process.env.PLAYWRIGHT_BROWSERS_PATH;

  switch (platform()) {
    case "win32":
      return join(homedir(), "AppData", "Local", "ms-playwright");
    case "darwin":
      return join(homedir(), "Library", "Caches", "ms-playwright");
    default:
      return join(homedir(), ".cache", "ms-playwright");
  }
}

/** Per-platform system browser fallbacks when no Playwright Chromium cache exists. */
const SYSTEM_BROWSERS = {
  win32: [
    "C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe",
    "C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe",
    "C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe",
    "C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe",
  ],
  darwin: [
    "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome",
    "/Applications/Microsoft Edge.app/Contents/MacOS/Microsoft Edge",
  ],
  linux: ["/usr/bin/chromium", "/usr/bin/chromium-browser", "/usr/bin/google-chrome"],
};

/**
 * @returns {Promise<string|null>} Path to a Chromium executable, newest first.
 */
export async function findChromium() {
  const root = cacheRoot();

  if (existsSync(root)) {
    const entries = await readdir(root);
    const builds = entries
      .filter((entry) => entry.startsWith("chromium-"))
      .sort()
      .reverse();

    const layouts = LAYOUTS[platform()] ?? LAYOUTS.linux;

    for (const build of builds) {
      for (const layout of layouts) {
        const executable = join(root, build, ...layout.split("/"));
        if (existsSync(executable)) return executable;
      }
    }
  }

  for (const candidate of SYSTEM_BROWSERS[platform()] ?? []) {
    if (existsSync(candidate)) return candidate;
  }

  return null;
}

/** Resolve Chromium or exit with an actionable message. */
export async function requireChromium() {
  const executable = await findChromium();

  if (!executable) {
    console.error("No Chromium found under the playwright browser cache.");
    console.error("Install it with:");
    console.error("  node node_modules/playwright-core/cli.js install chromium");
    process.exit(1);
  }

  return executable;
}
