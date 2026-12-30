/**
 * Compile a .po file into the .mo binary WordPress actually reads.
 *
 * There was no script for this. The .mo in the repo was produced by hand with
 * a tool that is not on this machine, which is the arrangement where a string
 * gets translated in the .po, nobody notices the .mo was not rebuilt, and the
 * page keeps showing English for a fix that was made weeks ago. A .po with no
 * compiler beside it is a translation that silently does not apply.
 *
 * Usage: node scripts/build-mo.mjs theme/realistic-asia/languages/en_US.po
 *        node scripts/build-mo.mjs --check theme/realistic-asia/languages/en_US.po
 *
 * --check compiles and compares rather than writing, so a reviewer can ask
 * whether the .mo beside the .po is the one that .po makes.
 */

import { readFileSync, writeFileSync, existsSync } from "node:fs";

/* ------------------------------------------------------------------ parse */

/*
 * Enough of the PO grammar for this theme: msgid/msgstr, plural forms, and the
 * continuation strings that follow either. Not msgctxt - the theme uses none,
 * and guessing at a format nobody writes here would be a feature with no
 * caller and no way to know it was wrong.
 */
function parsePo(text) {
  const entries = [];
  let current = null;
  let field = null;

  const unquote = (line) => {
    const match = line.match(/^\s*"(.*)"\s*$/);

    if (!match) return null;

    return match[1]
      .replace(/\\n/g, "\n")
      .replace(/\\t/g, "\t")
      .replace(/\\"/g, '"')
      .replace(/\\\\/g, "\\");
  };

  const close = () => {
    if (current) entries.push(current);
    current = null;
    field = null;
  };

  for (const raw of text.split(/\r?\n/)) {
    const line = raw.trim();

    if (line === "") {
      close();
      continue;
    }

    if (line.startsWith("#")) continue;

    let match = line.match(/^msgid\s+(.*)$/);

    if (match) {
      if (current && field !== "msgid") close();
      current = current ?? { id: "", plural: null, str: [] };
      current.id = unquote(match[1]) ?? "";
      field = "msgid";
      continue;
    }

    match = line.match(/^msgid_plural\s+(.*)$/);

    if (match && current) {
      current.plural = unquote(match[1]) ?? "";
      field = "plural";
      continue;
    }

    match = line.match(/^msgstr\[(\d+)\]\s+(.*)$/);

    if (match && current) {
      current.str[Number(match[1])] = unquote(match[2]) ?? "";
      field = "str" + match[1];
      continue;
    }

    match = line.match(/^msgstr\s+(.*)$/);

    if (match && current) {
      current.str[0] = unquote(match[1]) ?? "";
      field = "str0";
      continue;
    }

    // A bare quoted line continues whichever field was last named.
    const more = unquote(line);

    if (more === null || !current || !field) continue;

    if (field === "msgid") {
      current.id += more;
    } else if (field === "plural") {
      current.plural += more;
    } else {
      const index = Number(field.slice(3));
      current.str[index] = (current.str[index] ?? "") + more;
    }
  }

  close();

  return entries;
}

/* ---------------------------------------------------------------- compile */

// The separator gettext puts between a singular and its plural, and between
// the plural translations, inside one .mo entry.
const SEP = String.fromCharCode(0);

function compile(entries) {
  /*
   * Untranslated entries are dropped rather than written empty. An empty
   * msgstr in a .mo means "the translation of this is the empty string", so
   * gettext would hand the page nothing at all instead of falling back to the
   * English in the template. The header, whose msgid is "", is the one empty
   * id that belongs in the file.
   */
  const rows = entries
    .filter((entry) => entry.str.some((s) => s))
    .map((entry) => ({
      key: entry.plural === null ? entry.id : entry.id + SEP + entry.plural,
      value:
        entry.plural === null
          ? entry.str[0] ?? ""
          : entry.str.map((s) => s ?? "").join(SEP),
    }))
    .sort((a, b) =>
      Buffer.from(a.key, "utf8").compare(Buffer.from(b.key, "utf8"))
    );

  const keys = rows.map((row) => Buffer.from(row.key, "utf8"));
  const values = rows.map((row) => Buffer.from(row.value, "utf8"));
  const count = rows.length;

  // A header, two tables of (length, offset), then the strings themselves.
  const head = 28;
  let offset = head + count * 16;

  const keyTable = Buffer.alloc(count * 8);
  const valueTable = Buffer.alloc(count * 8);

  keys.forEach((buf, i) => {
    keyTable.writeUInt32LE(buf.length, i * 8);
    keyTable.writeUInt32LE(offset, i * 8 + 4);
    offset += buf.length + 1;
  });

  values.forEach((buf, i) => {
    valueTable.writeUInt32LE(buf.length, i * 8);
    valueTable.writeUInt32LE(offset, i * 8 + 4);
    offset += buf.length + 1;
  });

  const header = Buffer.alloc(head);

  header.writeUInt32LE(0x950412de, 0); // Magic, little-endian.
  header.writeUInt32LE(0, 4); // Revision.
  header.writeUInt32LE(count, 8);
  header.writeUInt32LE(head, 12); // Where the key table starts.
  header.writeUInt32LE(head + count * 8, 16); // Where the value table starts.
  header.writeUInt32LE(0, 20); // Hash table size - none is written.
  header.writeUInt32LE(0, 24); // Hash table offset.

  const parts = [header, keyTable, valueTable];
  const zero = Buffer.from([0]);

  for (const buf of keys) parts.push(buf, zero);
  for (const buf of values) parts.push(buf, zero);

  return Buffer.concat(parts);
}

/* ------------------------------------------------------------------- main */

const args = process.argv.slice(2);
const check = args.includes("--check");
const source = args.find((arg) => !arg.startsWith("--"));

if (!source) {
  console.error("Usage: node scripts/build-mo.mjs [--check] <file.po>");
  process.exit(2);
}

const entries = parsePo(readFileSync(source, "utf8"));
const built = compile(entries);
const target = source.replace(/\.po$/, ".mo");

if (check) {
  const same =
    existsSync(target) && Buffer.compare(readFileSync(target), built) === 0;

  console.log(
    same
      ? `${target} is what ${source} compiles to`
      : `${target} is NOT what ${source} compiles to - run without --check`
  );

  process.exit(same ? 0 : 1);
}

writeFileSync(target, built);

const total = entries.filter((entry) => entry.id !== "").length;
const done = entries.filter((entry) => entry.id !== "" && entry.str.some((s) => s)).length;

console.log(`${target}: ${done} of ${total} strings translated`);
