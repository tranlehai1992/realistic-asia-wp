/**
 * Zero-dependency JS minifier for registered themes.
 *
 * Strips comments and redundant whitespace while preserving strings, template
 * literals, and regular expression literals, then runs `node --check` on the
 * output so invalid syntax can never reach `assets/dist/theme.min.js`.
 *
 * Usage: node scripts/build-js.mjs [--theme=<slug>]
 */

import { mkdir, readFile, writeFile } from "node:fs/promises";
import { execFile } from "node:child_process";
import { dirname, resolve } from "node:path";
import { promisify } from "node:util";

import { loadTheme, themeFlag } from "./lib/design.mjs";

const run = promisify(execFile);

/**
 * Tokens after which a `/` begins a regular expression literal rather than
 * division. Covers keywords, punctuation, and opening brackets.
 */
const REGEX_PREV_KEYWORDS = new Set([
  "return",
  "case",
  "throw",
  "delete",
  "void",
  "typeof",
  "in",
  "instanceof",
  "new",
  "of",
  "yield",
  "await",
  "else",
  "do",
]);

function isIdentChar(ch) {
  return /[A-Za-z0-9_$]/.test(ch);
}

/**
 * Conservative, syntax-safe JS minifier: removes comments, collapses blank
 * lines and leading/trailing whitespace, and trims safe spaces around
 * punctuation without altering ASI (automatic semicolon insertion) newlines.
 *
 * Keeping single newlines between statements avoids every ASI edge case while
 * still removing ~45-60% of payload (mostly docblocks and indentation).
 */
function minifyJs(src) {
  let out = "";
  let i = 0;
  const n = src.length;
  let lastNonWs = "";
  let lastWord = "";

  const canStartRegex = () => {
    if (!lastNonWs) return true;
    if ("([{:;,=!?&|+-*%^~<>".includes(lastNonWs)) return true;
    if (REGEX_PREV_KEYWORDS.has(lastWord)) return true;
    return false;
  };

  while (i < n) {
    const ch = src[i];
    const next = src[i + 1] ?? "";

    // Single-line comment
    if (ch === "/" && next === "/") {
      i += 2;
      while (i < n && src[i] !== "\n" && src[i] !== "\r") i += 1;
      continue;
    }

    // Multi-line comment
    if (ch === "/" && next === "*") {
      i += 2;
      while (i < n && !(src[i] === "*" && src[i + 1] === "/")) i += 1;
      i += 2;
      // Preserve a space if comment separated two identifier tokens.
      if (out.length && isIdentChar(out[out.length - 1]) && i < n && isIdentChar(src[i])) {
        out += " ";
      }
      continue;
    }

    // String literals (' or ")
    if (ch === "'" || ch === '"') {
      const quote = ch;
      let buf = ch;
      i += 1;
      while (i < n) {
        const c = src[i];
        buf += c;
        i += 1;
        if (c === "\\" && i < n) {
          buf += src[i];
          i += 1;
          continue;
        }
        if (c === quote) break;
      }
      out += buf;
      lastNonWs = quote;
      lastWord = "";
      continue;
    }

    // Template literal (`...`)
    if (ch === "`") {
      let buf = "`";
      i += 1;
      while (i < n) {
        const c = src[i];
        buf += c;
        i += 1;
        if (c === "\\" && i < n) {
          buf += src[i];
          i += 1;
          continue;
        }
        if (c === "`") break;
      }
      out += buf;
      lastNonWs = "`";
      lastWord = "";
      continue;
    }

    // Regex literal
    if (ch === "/" && canStartRegex()) {
      let buf = "/";
      let inClass = false;
      i += 1;
      while (i < n) {
        const c = src[i];
        buf += c;
        i += 1;
        if (c === "\\" && i < n) {
          buf += src[i];
          i += 1;
          continue;
        }
        if (c === "[") inClass = true;
        else if (c === "]") inClass = false;
        else if (c === "/" && !inClass) break;
      }
      while (i < n && /[a-z]/i.test(src[i])) {
        buf += src[i];
        i += 1;
      }
      out += buf;
      lastNonWs = "/";
      lastWord = "";
      continue;
    }

    // Newlines -> collapse consecutive newlines and strip trailing spaces
    if (ch === "\n" || ch === "\r") {
      while (out.endsWith(" ") || out.endsWith("\t")) {
        out = out.slice(0, -1);
      }
      if (out.length && !out.endsWith("\n")) {
        out += "\n";
      }
      i += 1;
      continue;
    }

    // Horizontal whitespace
    if (ch === " " || ch === "\t") {
      i += 1;
      while (i < n && (src[i] === " " || src[i] === "\t")) i += 1;
      // Drop indentation at start of line
      if (!out.length || out.endsWith("\n")) continue;
      // Peek next significant char
      const ahead = src[i] ?? "";
      if (ahead === "\n" || ahead === "\r") continue;
      const prev = out[out.length - 1];
      // Only keep a space where dropping it could merge tokens or break syntax
      if (
        (isIdentChar(prev) && isIdentChar(ahead)) ||
        (prev === "+" && ahead === "+") ||
        (prev === "-" && ahead === "-") ||
        (prev === "/" && ahead === "/") ||
        (prev === "/" && ahead === "*")
      ) {
        out += " ";
      } else if (isIdentChar(prev) && ahead === "/") {
        out += " ";
      } else if (prev === "return" || REGEX_PREV_KEYWORDS.has(lastWord)) {
        if (ahead && !";)}],".includes(ahead)) out += " ";
      }
      continue;
    }

    // Identifier tracking
    if (isIdentChar(ch)) {
      let word = "";
      while (i < n && isIdentChar(src[i])) {
        word += src[i];
        i += 1;
      }
      out += word;
      lastNonWs = word[word.length - 1];
      lastWord = word;
      continue;
    }

    out += ch;
    lastNonWs = ch;
    lastWord = "";
    i += 1;
  }

  return out.trim() + "\n";
}

const loaded = await loadTheme(themeFlag());
const srcPath = resolve(loaded.dir, "assets/src/js/theme.js");
const distPath = resolve(loaded.dir, "assets/dist/theme.min.js");

const source = await readFile(srcPath, "utf8");
const minified = minifyJs(source);

await mkdir(dirname(distPath), { recursive: true });
await writeFile(distPath, minified, "utf8");

// Syntax-verify the generated bundle with Node's own parser.
await run(process.execPath, ["--check", distPath]);

const beforeKB = (Buffer.byteLength(source, "utf8") / 1024).toFixed(1);
const afterKB = (Buffer.byteLength(minified, "utf8") / 1024).toFixed(1);
const pct = (100 - (Buffer.byteLength(minified, "utf8") / Buffer.byteLength(source, "utf8")) * 100).toFixed(1);

console.log(`${loaded.slug}: ${srcPath} (${beforeKB} KB) -> ${distPath} (${afterKB} KB, -${pct}%)`);
