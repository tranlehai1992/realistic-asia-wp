/**
 * Package a WordPress theme into an upload-ready `.zip` archive (`dist/<slug>.zip`).
 *
 * Runs the full build pipeline first (design tokens + WCAG contrast check,
 * compiled CSS bundles, minified JS + syntax check, compiled `.mo` translations)
 * and packages only production theme files so the resulting zip can be uploaded
 * directly via WP Admin -> Appearance -> Themes -> Add New -> Upload Theme.
 *
 * Usage: node scripts/package-theme.mjs --theme=tripadeal
 *        node scripts/package-theme.mjs --theme=realistic-asia
 */

import { execFile } from "node:child_process";
import { existsSync } from "node:fs";
import { cp, mkdir, rm, stat } from "node:fs/promises";
import { join, resolve } from "node:path";
import { promisify } from "node:util";

import { loadTheme, themeFlag } from "./lib/design.mjs";

const run = promisify(execFile);
const loaded = await loadTheme(themeFlag());
const slug = loaded.slug;
const themeDir = resolve(loaded.dir);
const distRoot = resolve("dist");
const stageDir = join(distRoot, "_stage", slug);
const zipPath = join(distRoot, `${slug}.zip`);

console.log(`Packaging WordPress theme "${slug}" from ${loaded.dir}...`);

// 1. Design tokens & WCAG contrast contract
await run(process.execPath, [resolve("scripts/build-tokens.mjs"), `--theme=${slug}`]);

// 2. Compile SCSS bundles
const sassBin = resolve("node_modules/sass/sass.js");
if (slug === "tripadeal") {
  await run(process.execPath, [
    sassBin,
    "--no-source-map",
    "--no-charset",
    "--style=compressed",
    `${join(themeDir, "assets/src/scss/main.scss")}:${join(themeDir, "assets/dist/main.css")}`,
    `${join(themeDir, "assets/src/scss/page-booking-picker.scss")}:${join(themeDir, "assets/dist/booking-picker.css")}`,
    `${join(themeDir, "assets/src/scss/page-checkout.scss")}:${join(themeDir, "assets/dist/checkout.css")}`,
    `${join(themeDir, "assets/src/scss/page-category.scss")}:${join(themeDir, "assets/dist/category.css")}`,
    `${join(themeDir, "assets/src/scss/page-support.scss")}:${join(themeDir, "assets/dist/support.css")}`,
    `${join(themeDir, "assets/src/scss/page-editorial.scss")}:${join(themeDir, "assets/dist/editorial.css")}`,
  ]);
} else {
  await run(process.execPath, [
    sassBin,
    "--no-source-map",
    "--no-charset",
    "--style=compressed",
    join(themeDir, "assets/src/scss/main.scss"),
    join(themeDir, "assets/dist/main.css"),
  ]);
}

// 3. Minify JS & syntax-check
await run(process.execPath, [resolve("scripts/build-js.mjs"), `--theme=${slug}`]);

// 4. Compile translations if present
const langDir = join(themeDir, "languages");
for (const poName of ["vi.po", "en_US.po"]) {
  const poPath = join(langDir, poName);
  if (existsSync(poPath)) {
    await run(process.execPath, [resolve("scripts/build-mo.mjs"), poPath]);
  }
}

// 5. Stage clean production tree (exclude SCSS sources, design notes, OS junk)
await rm(join(distRoot, "_stage"), { recursive: true, force: true });
await mkdir(stageDir, { recursive: true });

await cp(themeDir, stageDir, {
  recursive: true,
  filter: (src) => {
    const norm = src.replace(/\\/g, "/");
    if (norm.includes("/assets/src/scss")) return false;
    if (norm.endsWith("/DESIGN.md")) return false;
    if (norm.endsWith(".DS_Store") || norm.endsWith("Thumbs.db")) return false;
    return true;
  },
});

// 6. Create upload-ready zip archive with POSIX `/` paths (required by Linux WordPress hosts)
await rm(zipPath, { force: true });

if (process.platform === "win32") {
  const stageRoot = join(distRoot, "_stage").replace(/'/g, "''");
  const outZip = zipPath.replace(/'/g, "''");
  const psScript = [
    "Add-Type -AssemblyName System.IO.Compression;",
    "Add-Type -AssemblyName System.IO.Compression.FileSystem;",
    `$root = (Resolve-Path '${stageRoot}').Path.TrimEnd('\\');`,
    `$zip = [System.IO.Compression.ZipFile]::Open('${outZip}', [System.IO.Compression.ZipArchiveMode]::Create);`,
    "try {",
    "  Get-ChildItem -Path $root -Recurse -File | ForEach-Object {",
    "    $rel = $_.FullName.Substring($root.Length + 1).Replace('\\', '/');",
    "    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $rel, [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null;",
    "  }",
    "} finally { $zip.Dispose() }",
  ].join(" ");
  await run("powershell.exe", ["-NoProfile", "-Command", psScript]);
} else {
  await run("zip", ["-rq", zipPath, slug], { cwd: join(distRoot, "_stage") });
}

await rm(join(distRoot, "_stage"), { recursive: true, force: true });

const info = await stat(zipPath);
console.log(`Built ${zipPath} (${(info.size / 1024).toFixed(1)} KB) — ready for WP Admin -> Themes -> Upload Theme.`);
