/**
 * Run `php -l` over every PHP file in a theme.
 *
 * This replaces a bash one-liner. npm runs scripts through cmd.exe on Windows,
 * where single quotes are not quoting characters: cmd took the pipe for itself
 * and the command died on Windows' own `find` before checking a single file.
 * Spawning php directly needs no shell and behaves the same on every platform.
 *
 * Run: node scripts/lint-php.mjs [--theme=<slug>]
 *      (no flag lints every theme in themes.json)
 */

import { readdir, readFile } from "node:fs/promises";
import { execFile } from "node:child_process";
import { join, resolve } from "node:path";
import { promisify } from "node:util";

const run = promisify(execFile);

const registry = JSON.parse(await readFile(resolve("themes.json"), "utf8"));
const themes = registry.themes ?? {};

const flag = process.argv.slice(2).find((arg) => arg.startsWith("--theme="));
const slug = flag ? flag.slice("--theme=".length) : null;

if (slug && !themes[slug]) {
  console.error(`Unknown theme "${slug}".`);
  console.error(`themes.json declares: ${Object.keys(themes).join(", ") || "(none)"}`);
  process.exit(1);
}

const selected = slug ? [slug] : Object.keys(themes);

if (!selected.length) {
  console.error("themes.json declares no themes to lint.");
  process.exit(1);
}

async function phpFiles(dir) {
  const found = [];

  for (const entry of await readdir(dir, { withFileTypes: true })) {
    const full = join(dir, entry.name);

    if (entry.isDirectory()) {
      found.push(...(await phpFiles(full)));
    } else if (entry.name.endsWith(".php")) {
      found.push(full);
    }
  }

  return found;
}

try {
  await run("php", ["--version"]);
} catch {
  console.error("php is not on PATH. See docs/local-development.md for the toolchain.");
  process.exit(1);
}

let checked = 0;
const failures = [];

for (const name of selected) {
  const dir = resolve(themes[name].dir);

  for (const file of await phpFiles(dir)) {
    checked += 1;

    try {
      await run("php", ["-l", file]);
    } catch (error) {
      // php -l puts the diagnostic on stdout and exits non-zero.
      const detail = `${error.stdout ?? ""}${error.stderr ?? ""}`.trim();
      failures.push(`${file}\n    ${detail.split(/\r?\n/).join("\n    ")}`);
    }
  }
}

if (failures.length) {
  console.error(`PHP syntax errors in ${failures.length} of ${checked} files:\n`);
  for (const failure of failures) console.error(`  - ${failure}\n`);
  process.exit(1);
}

console.log(`PHP OK - ${checked} files, ${selected.length} theme(s): ${selected.join(", ")}`);
