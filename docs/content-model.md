# Content Model

This document defines the planned WordPress content structure.

## Custom Post Types

### Destination

Purpose: Store countries, regions, and major destinations.

Expected fields:

- Hero image
- Intro
- Overview
- Best time to visit
- Top places
- Suggested tours
- Related experiences
- Related blog posts
- FAQ
- CTA content

### Tour

Purpose: Store private/tailor-made itinerary pages.

Expected fields:

- Hero image
- Gallery
- Destination relationship
- Travel style relationship
- Duration
- Ideal traveler type
- Highlights
- Day-by-day itinerary
- Inclusions
- Exclusions
- Map or route summary
- FAQ
- Related experiences
- Related tours
- Enquiry CTA

Commercial fields registered in v1.0 but hidden and unused, so that v2.0 does not require a data migration across 234 populated records: `price`, `sale_price`, `currency`, `price_type`, `deposit_amount`.

Tour remains editorial content. It is not modelled as a commerce product. If v2.0 needs a purchasable entity it creates a separate record that references the Tour. See the 2026-09-02 version-plan decision in `docs/decisions.md`.

### Experience

Purpose: Store signature local experiences.

Expected fields:

- Hero image
- Gallery
- Location
- Destination relationship
- Experience theme
- Short description
- Full description
- Host or local expert
- Related tours
- CTA content

### Travel Style

Purpose: Store thematic travel categories.

Examples:

- Culture and History
- Adventure
- Family
- Culinary
- Local Immersion
- Slow Travel
- Sustainable Tours
- Beach
- Romantic
- Wellness
- Luxury
- MICE

### City

Purpose: Store individual cities and localities. This is the largest single content family at 175 URLs and was missing from the original content model.

Source: derived from the `cities` relation on tour records in the source API. Each city carries `id`, `name`, `slug`, `country`, `featuredImage`, `lat`, `lng`, and an `order` within its tour.

Current route: `/cities/:id-:slug`. The numeric ID prefix is an open decision in Track C.

Expected fields:

- Hero image
- Intro
- Overview
- Country or destination relationship
- Coordinates: latitude and longitude, available in the source data
- Highlights or things to do
- Best time to visit
- Related tours, derived from the tour-to-city relation
- Related experiences
- Related blog posts
- FAQ
- CTA content

Open question: whether City is a standalone CPT or a child entity of Destination. A standalone CPT is simpler to import, since the source data models cities independently and relates them to tours rather than nesting them under destinations.

### Job

Purpose: Store recruitment listings. 8 URLs, currently unmodelled.

Current route: `/job/:id-:slug`.

Expected fields:

- Job title
- Location
- Department or team
- Employment type
- Description
- Requirements
- Application deadline
- Application form placement

Note: expired roles need an explicit archival decision rather than being left to 404.

### Review

Purpose: Store testimonials and third-party review snippets.

Expected fields:

- Reviewer name
- Review date
- Rating
- Source
- Source URL
- Review content
- Related destination
- Related tour

### Responsible Travel Project

Purpose: Store sustainability and community project content.

Expected fields:

- Hero image
- Project location
- Project type
- Impact summary
- Related destination
- Gallery

## Taxonomies

- Destination region
- Tour style
- Experience theme
- Duration range
- Traveler type
- Blog category

Note: the source API exposes `travelStyle` as a single object on each tour, not an array. Confirm during Track G3 whether a tour can carry more than one travel style, since the relationship rules below assume it can.

## Relationship Rules

- A Destination can show related Tours, Experiences, Reviews, and Blog Posts.
- A Tour can link to one or more Destinations and Travel Styles.
- An Experience can link to one Destination and multiple Tours.
- A Travel Style page can show related Tours, Experiences, and Blog Posts.
- A City belongs to one Destination and can appear in many Tours.
- A Tour visits an ordered sequence of Cities. The source data preserves this order, and the itinerary depends on it.

## Coverage Against The URL Inventory

Every URL family in `docs/site-inventory/implementation-scope.md` must map to a content type.

| URL family | URLs | Content type | Status |
|---|---:|---|---|
| Tour detail | 234 | Tour CPT | Modelled |
| Blog detail | 208 | Core Posts | Modelled |
| City detail | 175 | City CPT | Added 2026-09-02 |
| Blog category and pagination | 77 | Blog category taxonomy | Modelled |
| Destination detail | 15 | Destination CPT | Modelled |
| Destination tour listing | 15 | Destination archive query | Modelled |
| Travel style | 12 | Travel Style taxonomy | Modelled |
| Job detail | 8 | Job CPT | Added 2026-09-02 |
| Static, company, legal, utility, campaign | 59 | Pages and system routes | Needs scope decisions |

Experience, Responsible Travel Project, and Review have no corresponding URL family in the current inventory. They are forward-looking content types for the rebuild, not migration targets. Review in particular will launch empty, since the source has no review data.

