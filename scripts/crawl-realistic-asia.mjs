import { mkdir, writeFile } from "node:fs/promises";
import { dirname, resolve } from "node:path";

const SITE = "https://realisticasia.com";
const API = "https://api.realisticasia.com/web";
const OUTPUT_DIR = resolve("docs/site-inventory");
const CHECK_STATUS = !process.argv.includes("--skip-status");
const CONCURRENCY = 6;

const records = new Map();

function normalizeUrl(input) {
  try {
    const url = new URL(input, SITE);
    if (url.hostname !== "realisticasia.com" && url.hostname !== "www.realisticasia.com") return null;
    url.protocol = "https:";
    url.hostname = "realisticasia.com";
    url.hash = "";
    if (/^\/(?:_nuxt|_amplify|images|js|cdn-cgi)(?:\/|$)/.test(url.pathname)) return null;
    if (/%23|#/.test(url.pathname)) return null;
    if (/\.(?:css|js|mjs|map|jpe?g|png|gif|webp|avif|svg|ico|woff2?|ttf|eot|pdf|xml|txt)$/i.test(url.pathname)) return null;
    for (const key of [...url.searchParams.keys()]) {
      if (/^(utm_|fbclid|gclid)/i.test(key)) url.searchParams.delete(key);
    }
    if (url.pathname !== "/") url.pathname = url.pathname.replace(/\/+$/, "");
    return url.toString();
  } catch {
    return null;
  }
}

function classify(url) {
  const path = new URL(url).pathname;
  if (path === "/") return "Homepage";
  if (/^\/tour-item\//.test(path)) return "Tour detail";
  if (/^\/tour-page\//.test(path)) return "Tour collection detail";
  if (/^\/tours\//.test(path)) return "Destination tour listing";
  if (/^\/destinations\//.test(path)) return "Destination detail";
  if (/^\/cities\//.test(path)) return "City detail";
  if (/^\/travel-style\//.test(path)) return "Travel style archive";
  if (/^\/travel-blogs\/category\//.test(path)) return "Blog category archive";
  if (/^\/travel-blogs\//.test(path)) return "Blog detail";
  if (/^\/job\/\d+-/.test(path)) return "Job detail";
  if (/^\/pages\//.test(path)) return "Legal/content page";
  if (/^\/(account|login|register|checkout)(\/|$)/.test(path)) return "Account/commerce utility";
  if (/^\/book-now(\/|$)/.test(path)) return "Booking utility";
  if (/^\/free-trip-for-two(\/|$)/.test(path)) return "Campaign flow";
  if (/successfully|thank-you/.test(path)) return "Conversion confirmation";
  if (["/tour-search", "/destination-list", "/destinations", "/travel-blogs", "/travel-news", "/jobs"].includes(path)) return "Archive/listing";
  if (["/enquiry", "/contact-us", "/review"].includes(path)) return "Lead/trust page";
  return "Company/editorial page";
}

function migrationAction(type) {
  if (["Account/commerce utility", "Booking utility", "Conversion confirmation"].includes(type)) return "Rebuild + noindex review";
  if (type === "Campaign flow") return "Confirm campaign status; preserve or 301";
  return "Preserve URL or map exact 301";
}

function addUrl(input, source, extra = {}) {
  const url = normalizeUrl(input);
  if (!url) return;
  const existing = records.get(url) ?? {
    url,
    path: new URL(url).pathname + new URL(url).search,
    type: classify(url),
    sources: new Set(),
    title: "",
    entity_id: "",
    in_sitemap: false,
    status: "",
    redirect_to: "",
  };
  existing.sources.add(source);
  if (extra.title && !existing.title) existing.title = String(extra.title).replace(/\s+/g, " ").trim();
  if (extra.id !== undefined && extra.id !== null && existing.entity_id === "") existing.entity_id = String(extra.id);
  if (source === "sitemap.xml") existing.in_sitemap = true;
  records.set(url, existing);
}

async function fetchText(url) {
  const response = await fetch(url, {
    headers: { "user-agent": "RealisticAsia-MigrationInventory/1.0", accept: "text/html,application/xml,application/json" },
  });
  if (!response.ok) throw new Error(`${response.status} ${url}`);
  return response.text();
}

async function fetchJson(url) {
  return JSON.parse(await fetchText(url));
}

async function fetchPaginated(path, params = {}) {
  const firstUrl = new URL(`${API}/${path.replace(/^\//, "")}`);
  Object.entries({ ...params, per_page: 100, page: 1 }).forEach(([key, value]) => firstUrl.searchParams.set(key, value));
  const first = await fetchJson(firstUrl);
  const all = [...(first.data ?? [])];
  const lastPage = Number(first.meta?.last_page ?? 1);
  for (let page = 2; page <= lastPage; page += 1) {
    const pageUrl = new URL(firstUrl);
    pageUrl.searchParams.set("page", page);
    const result = await fetchJson(pageUrl);
    all.push(...(result.data ?? []));
  }
  return { data: all, meta: first.meta ?? {} };
}

function extractLinks(html) {
  const links = [];
  const regex = /href=["']([^"'#]+)["']/gi;
  for (const match of html.matchAll(regex)) {
    const href = match[1].replaceAll("&amp;", "&");
    if (!/^(mailto:|tel:|javascript:)/i.test(href)) links.push(href);
  }
  return links;
}

function citySlug(city) {
  if (city?.slug) return city.slug;
  return String(city?.name ?? city?.id ?? "city")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "");
}

async function collect() {
  const sitemapXml = await fetchText(`${SITE}/sitemap.xml`);
  for (const match of sitemapXml.matchAll(/<loc>(.*?)<\/loc>/g)) addUrl(match[1], "sitemap.xml");

  const corePages = [
    "/", "/tour-search", "/destination-list", "/destinations", "/travel-blogs", "/travel-news",
    "/about-us", "/responsible", "/meet-the-team", "/contact-us", "/jobs",
  ];
  for (const path of corePages) {
    try {
      const html = await fetchText(`${SITE}${path}`);
      addUrl(`${SITE}${path}`, "core crawl");
      for (const href of extractLinks(html)) addUrl(href, `linked from ${path}`);
    } catch (error) {
      console.warn(`Core crawl failed: ${error.message}`);
    }
  }

  const tours = await fetchPaginated("tour/search");
  const cityMap = new Map();
  for (const tour of tours.data) {
    addUrl(`/tour-item/${tour.slug}`, "tour API", { id: tour.id, title: tour.name });
    for (const city of [...(tour.cities ?? []), tour.startCity, tour.endCity].filter(Boolean)) cityMap.set(city.id, city);
  }
  for (const city of cityMap.values()) addUrl(`/cities/${city.id}-${citySlug(city)}`, "tour API city relation", { id: city.id, title: city.name });

  const posts = await fetchPaginated("blog/posts");
  for (const post of posts.data) addUrl(`/travel-blogs/${post.slug}`, "blog API", { id: post.id, title: post.title });

  const categories = await fetchJson(`${API}/blog/categories`);
  for (const category of categories.data ?? []) {
    addUrl(`/travel-blogs/category/${category.slug}`, "blog category API", { id: category.id, title: category.name });
    const categoryPages = Math.ceil(Number(category.postTotal ?? 0) / 12);
    for (let page = 1; page <= categoryPages; page += 1) {
      addUrl(`/travel-blogs/category/${category.slug}?page=${page}&per_page=12`, "derived category pagination", { id: category.id, title: category.name });
    }
  }

  const blogCategory = (categories.data ?? []).find((category) => Number(category.id) === 3);
  const newsCategory = (categories.data ?? []).find((category) => Number(category.id) === 1);
  for (let page = 1; page <= Math.ceil(Number(blogCategory?.postTotal ?? 0) / 12); page += 1) {
    addUrl(`/travel-blogs?page=${page}&per_page=12`, "derived blog pagination");
  }
  for (let page = 1; page <= Math.ceil(Number(newsCategory?.postTotal ?? 0) / 12); page += 1) {
    addUrl(`/travel-news?page=${page}&per_page=12`, "derived news pagination");
  }

  const destinations = await fetchJson(`${API}/destinations`);
  for (const destination of destinations.data ?? []) {
    addUrl(`/destinations/${destination.slug}`, "destination API", { id: destination.id, title: destination.title });
    addUrl(`/tours/${destination.slug}`, "derived Nuxt destination tour route", { id: destination.id, title: `${destination.title} tours` });
  }

  const travelStyles = await fetchJson(`${API}/travel-styles`);
  for (const style of travelStyles.data ?? []) addUrl(`/travel-style/${style.slug}`, "travel style API", { id: style.id, title: style.name });

  const jobs = await fetchJson(`${API}/job`);
  for (const job of jobs.data ?? []) addUrl(`/job/${job.id}-${job.slug}`, "job API", { id: job.id, title: job.title });

  return {
    api: {
      tours: tours.data.length,
      posts: posts.data.length,
      categories: (categories.data ?? []).length,
      destinations: (destinations.data ?? []).length,
      travel_styles: (travelStyles.data ?? []).length,
      jobs: (jobs.data ?? []).length,
      related_cities: cityMap.size,
    },
  };
}

async function checkUrl(record) {
  try {
    const response = await fetch(record.url, {
      method: "HEAD",
      redirect: "manual",
      headers: { "user-agent": "RealisticAsia-MigrationInventory/1.0" },
    });
    record.status = response.status;
    if (response.status >= 300 && response.status < 400) {
      record.redirect_to = normalizeUrl(response.headers.get("location")) ?? response.headers.get("location") ?? "";
    }
  } catch (error) {
    record.status = "ERROR";
    record.redirect_to = error.message;
  }
}

async function runPool(items, worker, concurrency) {
  let cursor = 0;
  async function next() {
    while (cursor < items.length) {
      const index = cursor++;
      await worker(items[index], index);
      if ((index + 1) % 100 === 0) console.log(`Checked ${index + 1}/${items.length}`);
    }
  }
  await Promise.all(Array.from({ length: concurrency }, next));
}

function csvCell(value) {
  const text = String(value ?? "");
  return /[",\n]/.test(text) ? `"${text.replaceAll('"', '""')}"` : text;
}

function summarize(items, apiCounts) {
  const byType = Object.entries(Object.groupBy(items, (item) => item.type))
    .map(([type, rows]) => ({ type, count: rows.length }))
    .sort((a, b) => b.count - a.count);
  const byStatus = Object.entries(Object.groupBy(items, (item) => String(item.status || "not checked")))
    .map(([status, rows]) => ({ status, count: rows.length }))
    .sort((a, b) => b.count - a.count);
  return { total: items.length, sitemap: items.filter((item) => item.in_sitemap).length, byType, byStatus, apiCounts };
}

async function writeOutputs(summary) {
  await mkdir(OUTPUT_DIR, { recursive: true });
  const items = [...records.values()]
    .map((item) => ({
      ...item,
      sources: [...item.sources].sort().join(" | "),
      migration_action: migrationAction(item.type),
    }))
    .sort((a, b) => a.url.localeCompare(b.url));
  const report = summarize(items, summary.api);

  const headers = ["url", "path", "type", "status", "redirect_to", "in_sitemap", "entity_id", "title", "sources", "migration_action"];
  const csv = [headers.join(","), ...items.map((item) => headers.map((key) => csvCell(item[key])).join(","))].join("\n") + "\n";

  const typeRows = report.byType.map((row) => `| ${row.type} | ${row.count} |`).join("\n");
  const statusRows = report.byStatus.map((row) => `| ${row.status} | ${row.count} |`).join("\n");
  const markdown = `# Realistic Asia URL Inventory\n\n` +
    `Generated: ${new Date().toISOString()}\n\n` +
    `Scope: public sitemap, server-rendered internal links, Nuxt route patterns, and public API entities. This is the migration baseline, not permission to remove a URL.\n\n` +
    `## Snapshot\n\n- Total unique URLs: **${report.total}**\n- URLs in public sitemap: **${report.sitemap}**\n- Tour API entities: **${report.apiCounts.tours}**\n- Blog API entities: **${report.apiCounts.posts}**\n- Related city URLs derived from tours: **${report.apiCounts.related_cities}**\n\n` +
    `## URL Groups\n\n| Group | Count |\n|---|---:|\n${typeRows}\n\n` +
    `## HTTP Status\n\n| Status | Count |\n|---|---:|\n${statusRows}\n\n` +
    `## Files\n\n- \`realisticasia-url-inventory.csv\`: working migration inventory.\n- \`realisticasia-url-inventory.json\`: machine-readable inventory and source counts.\n- \`../../scripts/crawl-realistic-asia.mjs\`: repeatable collector.\n\n` +
    `## Migration Rule\n\nEvery URL must end with one explicit decision: preserve the URL, map one-hop 301 to an equivalent page, intentionally return 410, or keep as a utility page with an indexing decision. No URL may disappear because it was absent from the current sitemap.\n\n` +
    `## Known Gaps Requiring External Data\n\n- Google Search Console landing-page and indexing exports.\n- Analytics landing pages and conversion data.\n- Backlink target export.\n- Server/CDN logs for URLs no longer linked internally.\n- Historical XML sitemaps or legacy CMS database export.\n`;

  await writeFile(resolve(OUTPUT_DIR, "realisticasia-url-inventory.csv"), csv, "utf8");
  await writeFile(resolve(OUTPUT_DIR, "realisticasia-url-inventory.json"), JSON.stringify({ summary: report, urls: items }, null, 2) + "\n", "utf8");
  await writeFile(resolve(OUTPUT_DIR, "README.md"), markdown, "utf8");
  return report;
}

const summary = await collect();
const items = [...records.values()];
console.log(`Collected ${items.length} unique URLs. Status check: ${CHECK_STATUS ? "on" : "off"}.`);
if (CHECK_STATUS) await runPool(items, checkUrl, CONCURRENCY);
const report = await writeOutputs(summary);
console.log(JSON.stringify(report, null, 2));
