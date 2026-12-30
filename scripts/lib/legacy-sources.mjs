/**
 * Which page on the original site each demo deal corresponds to.
 *
 * Shared by two scripts that would otherwise keep their own copy: the image
 * fetcher, which borrows photography from these pages, and the review index,
 * which puts the original beside ours so the two can be compared side by side.
 *
 * One list, because two would disagree - and the one that disagreed would be
 * the one nobody was looking at.
 */

export const LEGACY_ORIGIN = "https://www.tripadeal.com.au";

/*
 * A legacy deal per demo deal, chosen because its destination matches. The
 * trips are not the same trips - ours are invented - so this is imagery, not
 * data, and nothing else is taken from these pages.
 */
export const SOURCES = [
  { key: "jpnsakura", path: "/deals/6380-unbelievable-japan" },
  { key: "vnmheritage", path: "/deals/5887-vietnam-mountain-discovery" },
  { key: "itaclassic", path: "/deals/6289-iconic-italy" },
  { key: "grcislands", path: "/deals/6235-greece-croatia-and-albania-cruise" },
  { key: "islring", path: "/deals/6366-wonders-of-iceland-and-fjords" },
  { key: "marsahara", path: "/deals/5716-colours-of-morocco" },
  { key: "egynile", path: "/deals/6099-treasures-of-egypt-oman" },
  { key: "thadiscover", path: "/deals/6053-northern-thailand-adventure" },
  { key: "perinca", path: "/deals/6186-treasures-of-peru" },
  { key: "indgolden", path: "/deals/6239-5-star-highlights-of-india" },
  { key: "turanatolia", path: "/deals/5778-ultimate-turkiye" },
  { key: "portugal-preview", path: "/deals/4171-spain-portugal-morocco" },
  // The home hero. A different Japan trip, so the home page and the Japan deal
  // do not open with the same photograph.
  { key: "hero", path: "/deals/6344-stunning-japan-tour-cruise" },

  /*
   * Cruises, one real sailing each.
   *
   * They were generated from region specs we wrote, which is why they had no
   * route map: there was no single page to take one from, and borrowing one
   * from a tour of the same region put a land route across a sailing. Ports,
   * days, photography and map now come from one document, so the map on the
   * page is a map of the page.
   *
   * Keyed by the page's own id, so nothing has to be kept in step by hand.
   */
  { key: "cru6196", path: "/deals/6196-norfolk-island-new-zealand-voyage" },
  { key: "cru6225", path: "/deals/6225-fiji-and-the-south-pacific-cruise" },
  { key: "cru6263", path: "/deals/6263-luxury-south-pacific-and-hawaii-explorer" },
  { key: "cru6205", path: "/deals/6205-kimberley-wonders-expedition-cruise" },
  { key: "cru6034", path: "/deals/6034-all-inclusive-sydney-to-singapore-cruise" },
  { key: "cru6018", path: "/deals/6018-luxury-antarctica-to-new-zealand-voyage" },
  { key: "cru6358", path: "/deals/6358-antarctica-chilean-patagonia-cruise" },
  { key: "cru6181", path: "/deals/6181-japan-explorer-cruise" },
  { key: "cru6368", path: "/deals/6368-hong-kong-to-japan-and-south-korea-cruise" },
  { key: "cru6370", path: "/deals/6370-singapore-malaysia-thailand-getaway-cruise" },
  { key: "cru6369", path: "/deals/6369-japan-to-taiwan-and-hong-kong-cruise" },
  { key: "cru6180", path: "/deals/6180-japan-cherry-blossoms-cruise" },
  { key: "cru6375", path: "/deals/6375-far-east-discovery-christmas-cruise" },
  { key: "cru6168", path: "/deals/6168-magnificent-mediterranean-cruise" },
  { key: "cru6233", path: "/deals/6233-greek-islands-and-turkiye-cruise" },
  { key: "cru6350", path: "/deals/6350-jewels-of-the-adriatic" },
  { key: "cru6364", path: "/deals/6364-mediterranean-odyssey" },
  { key: "cru6347", path: "/deals/6347-gems-of-italy-the-greek-islands-cruise" },
  { key: "cru6371", path: "/deals/6371-italy-turkiye-greek-islands-cruise" },
  { key: "cru6212", path: "/deals/6212-scandinavia-and-the-baltics-cruise" },
  { key: "cru6374", path: "/deals/6374-best-of-baltics-fjords" },
  { key: "cru6351", path: "/deals/6351-england-norway-and-arctic-expedition" },
  { key: "cru6372", path: "/deals/6372-cunards-new-york-caribbean-voyage" },
  { key: "cru6227", path: "/deals/6227-la-vegas-mexico-cruise" },
  { key: "cru6141", path: "/deals/6141-alaska-canada-discovery" },
  { key: "cru6026", path: "/deals/6026-luxury-seabourn-alaska-experience" },

  /*
   * Stays, and the artwork for the pinned offer. Hotel pages carry resort
   * photography rather than touring scenery, which is exactly what a stay needs
   * and why these were illustrated until now.
   *
   * `map: false` for the same reason it is false on the cruises: a photograph of
   * a lagoon is scenery and borrowing it is defensible, while a route map is a
   * claim about where this particular trip goes. Ours go somewhere else.
   */
  { key: "mdvlagoon", path: "/deals/6282-luxury-all-inclusive-maldives", map: false },
  { key: "usanycstay", path: "/deals/5533-iconic-new-york-city-fly-and-stay", map: false },
  { key: "thaphuket", path: "/deals/5639-southern-thailand-island-discovery", map: false },
  { key: "nrlvegas", path: "/deals/6270-rugby-league-las-vegas-new-york-escape", map: false },

  /*
   * That arrangement is gone, and the history is worth keeping.
   *
   * Cruises used to take their photography from a tour of the same region, with
   * `map: false` on every one, because a route map is a claim about where a
   * particular trip goes: borrowing one put a land route through central
   * Australia on the page for a Melbourne to Hobart sailing. Not an
   * approximation - wrong, in the one place a traveller would trust completely.
   *
   * Each cruise now has its own sailing behind it, listed above, so its ports,
   * its days, its photographs and its map come from a single document and the
   * map on the page is a map of the page.
   */
];

