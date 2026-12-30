<?php
/**
 * Seed demonstration content for the TripADeal theme.
 *
 * This is demo content for a review build. It reads naturally on purpose: a
 * reviewer judging layout, density and tone cannot do it against placeholder
 * strings, and lorem ipsum hides the very problems a review exists to find - a
 * title that wraps to three lines, an itinerary that overflows its container,
 * a price that collides with a badge.
 *
 * Nothing here describes a real trip, and no price, inclusion or review is a
 * commitment to anybody. Every record this script touches is flagged in post
 * meta where a machine can read it, so the whole set can be removed with one
 * command and the handover can state exactly what is demo.
 *
 * Price and inventory are not set here. They belong to the commerce layer and
 * arrive through the real sync, so this content sits on top of the same
 * pipeline production will use:
 *
 *     node commerce/seed.mjs
 *     TAD_SYNC_SECRET=... node commerce/server.mjs
 *     TAD_SYNC_SECRET=... node commerce/push.mjs --reconcile
 *     wp eval-file scripts/seed-demo.php
 *
 * Run: wp eval-file scripts/seed-demo.php
 *      RA_PURGE_DEMO=1 wp eval-file scripts/seed-demo.php   (remove it all)
 *
 * No `declare(strict_types=1)` here on purpose: `wp eval-file` runs the file
 * through eval(), where a strict-types declaration is not the first statement
 * and fatals.
 *
 * @package TripADeal
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit( 'Run this through WP-CLI.' );
}

const TAD_SEED_FLAG = '_tad_demo';

/**
 * Remove everything this script created or decorated.
 *
 * Deals themselves arrive from the commerce sync rather than from here, but a
 * deal carrying demo editorial content is still demo, so it goes too. Re-run
 * the sync to bring the catalogue back.
 */
function tad_purge_demo(): void {
	$found = get_posts(
		array(
			'post_type'      => array( 'tad_deal', 'tad_departure', 'tad_review', 'tad_campaign', 'page', 'attachment' ),
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'ids',
			'meta_key'       => TAD_SEED_FLAG,
		)
	);

	/*
	 * Departures arrive from the sync and never carry the seed flag, so the
	 * query above does not see them, and deleting a deal does not take them
	 * with it - they are separate posts joined by meta, not children. Left
	 * alone they survive as orphans pointing at deals that no longer exist.
	 */
	$deals = array_values(
		array_filter(
			$found,
			static fn( $id ): bool => 'tad_deal' === get_post_type( (int) $id )
		)
	);

	$orphans = $deals
		? get_posts(
			array(
				'post_type'      => array( 'tad_departure', 'tad_review' ),
				'posts_per_page' => -1,
				'post_status'    => 'any',
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'     => '_com_deal_id',
						'value'   => $deals,
						'compare' => 'IN',
					),
				),
			)
		)
		: array();

	$all = array_unique( array_merge( $found, $orphans ) );

	foreach ( $all as $id ) {
		wp_delete_post( (int) $id, true );
	}

	WP_CLI::success( sprintf( 'Removed %d demo records, including %d departures and reviews attached to them.', count( $all ), count( $orphans ) ) );
	WP_CLI::log( 'Re-run the commerce push to restore the catalogue.' );
}

/**
 * Find an existing seeded post by its key, or make one.
 *
 * @param string              $key       Stable seed key.
 * @param string              $post_type Post type.
 * @param array<string,mixed> $args      Post args.
 */
function tad_seed_post( string $key, string $post_type, array $args ): int {
	$existing = get_posts(
		array(
			'post_type'      => $post_type,
			'posts_per_page' => 1,
			'post_status'    => 'any',
			'fields'         => 'ids',
			'meta_key'       => TAD_SEED_FLAG,
			'meta_value'     => $key,
		)
	);

	$args['post_type']   = $post_type;
	$args['post_status'] = 'publish';

	if ( $existing ) {
		$args['ID'] = (int) $existing[0];
		wp_update_post( $args );
		return (int) $existing[0];
	}

	$id = wp_insert_post( $args );

	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}

	update_post_meta( $id, TAD_SEED_FLAG, $key );

	return (int) $id;
}

/**
 * The deal the commerce sync created for a deal code.
 *
 * @param string $code Commerce deal code.
 * @return int Post id, or 0 when the sync has not run.
 */
function tad_deal_by_code( string $code ): int {
	$found = get_posts(
		array(
			'post_type'      => 'tad_deal',
			'posts_per_page' => 1,
			'post_status'    => 'any',
			'fields'         => 'ids',
			'meta_key'       => '_com_deal_code',
			'meta_value'     => $code,
			'no_found_rows'  => true,
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * The media-library id for a generated placeholder, importing it once.
 *
 * Idempotent through the same seed flag as everything else, so re-seeding does
 * not fill the media library with copies. Attachments are left unparented:
 * a placeholder is shared between a deal and the hero, and an attachment tied
 * to a parent disappears with it.
 *
 * Returns 0 when the file is absent, because the images are generated output
 * rather than repository content and a fresh checkout will not have them until
 * `node scripts/make-placeholders.mjs` has run.
 *
 * @param string $key Placeholder file name, without extension.
 */
function tad_placeholder_attachment( string $key ): int {
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'posts_per_page' => 1,
			'post_status'    => 'inherit',
			'fields'         => 'ids',
			'meta_key'       => TAD_SEED_FLAG,
			'meta_value'     => 'image-' . $key,
			'no_found_rows'  => true,
		)
	);

	if ( $existing ) {
		return (int) $existing[0];
	}

	$directory = getenv( 'TAD_PLACEHOLDER_DIR' ) ?: getcwd() . '/output/placeholders';
	$source    = '';

	/*
	 * A real photograph wins over a generated one. `fetch-legacy-images.mjs`
	 * writes .jpg; `make-placeholders.mjs` writes .png. Keeping both means a
	 * deal with no photograph still gets a tile rather than a grey rectangle.
	 */
	foreach ( array( 'jpg', 'png' ) as $extension ) {
		$candidate = $directory . '/' . $key . '.' . $extension;

		if ( file_exists( $candidate ) ) {
			$source = $candidate;
			break;
		}
	}

	if ( '' === $source ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$extension = pathinfo( $source, PATHINFO_EXTENSION );

	// Sideloading moves the file, so it gets a copy rather than the original.
	$temp = wp_tempnam( $key . '.' . $extension );

	if ( ! $temp || ! copy( $source, $temp ) ) {
		return 0;
	}

	$attachment_id = media_handle_sideload(
		array(
			'name'     => 'demo-' . $key . '.' . $extension,
			'tmp_name' => $temp,
		),
		0,
		null,
		array( 'post_title' => 'Placeholder illustration' )
	);

	if ( is_wp_error( $attachment_id ) ) {
		@unlink( $temp );
		return 0;
	}

	/*
	 * Empty alt on purpose. These illustrations carry no information a screen
	 * reader needs - the deal title next to them says everything - and
	 * describing a placeholder as though it depicted the destination would be
	 * a false description.
	 */
	update_post_meta( (int) $attachment_id, TAD_SEED_FLAG, 'image-' . $key );
	update_post_meta( (int) $attachment_id, '_wp_attachment_image_alt', '' );

	return (int) $attachment_id;
}

/**
 * Attach a generated placeholder as a post's featured image, plus a gallery.
 *
 * The deal page opens with a mosaic of five photographs, so the fetcher saves
 * `<key>.jpg` and `<key>-2.jpg` upwards. Missing extras are ordinary: a deal
 * whose source had one photograph gets one, and the mosaic collapses to it.
 *
 * @param int    $post_id Post to illustrate.
 * @param string $key     Placeholder file name, without extension.
 */
function tad_attach_placeholder( int $post_id, string $key ): void {
	$attachment_id = tad_placeholder_attachment( $key );

	if ( ! $attachment_id ) {
		return;
	}

	set_post_thumbnail( $post_id, $attachment_id );

	$gallery = array();

	for ( $index = 2; $index <= 5; $index++ ) {
		$extra = tad_placeholder_attachment( $key . '-' . $index );

		if ( $extra ) {
			$gallery[] = $extra;
		}
	}

	if ( $gallery ) {
		update_post_meta( $post_id, '_tad_gallery', $gallery );
	} else {
		delete_post_meta( $post_id, '_tad_gallery' );
	}

	/*
	 * The itinerary map, which is a different picture doing a different job: the
	 * photographs sell the places, the map answers where the trip actually goes.
	 * Stored separately so it is never shuffled into the gallery mosaic.
	 */
	$map = tad_placeholder_attachment( $key . '-map' );

	if ( $map ) {
		update_post_meta( $post_id, '_tad_map', $map );
	} else {
		delete_post_meta( $post_id, '_tad_map' );
	}
}

if ( getenv( 'RA_PURGE_DEMO' ) ) {
	tad_purge_demo();
	return;
}

$now = time();

/* --------------------------------------------------------------- terms */

$destinations = array(
	'asia'          => array( 'Asia', 0, 'The widest range of trips we run, from rail journeys through Japan to river cruising in the Mekong Delta. Most itineraries here include international flights.' ),
	'japan'         => array( 'Japan', 'asia', 'Cherry blossom in spring, snow country in winter, and a rail network that makes a two-week itinerary feel unhurried. Our Japan trips run on the Shinkansen between cities rather than on coaches.' ),
	'vietnam'       => array( 'Việt Nam', 'asia', 'Hanoi\'s old quarter, an overnight cruise on Ha Long Bay, and the waterways of the Mekong Delta. Twelve nights covers the length of the country without rushing it.' ),
	'thailand'      => array( 'Thailand', 'asia', 'Temples and street food in Bangkok, hill country around Chiang Mai, and a few unstructured nights on the Andaman coast to finish.' ),
	'maldives'      => array( 'Maldives', 'asia', 'Overwater villas, a house reef off the jetty, and seaplane transfers timed against the international flights rather than sold as a leg you have to make work yourself.' ),
	/*
	 * The Americas exist already - the cruise sync creates them from its own
	 * payload - and are listed here so a stay can hang off the same term rather
	 * than starting a second, top-level United States beside it.
	 */
	'north-america' => array( 'North America', 0, 'Alaska by sea, the Caribbean, and city stays on both coasts of the United States.' ),
	'united-states' => array( 'United States', 'north-america', 'City stays with flights, in the neighbourhoods worth walking from. Four nights is the shortest that survives the jet lag.' ),
	'india'         => array( 'India', 'asia', 'Delhi, Agra and Jaipur in ten nights, with two of them in a heritage palace hotel. First-time itineraries, guided throughout.' ),
	'europe'        => array( 'Europe', 0, 'Rail-based itineraries through the classic cities, plus island and coastal trips for travellers who want the pace slower.' ),
	'italy'         => array( 'Italy', 'europe', 'Rome, Florence and Venice, connected by first-class rail rather than by coach transfers. Ten nights, with unstructured days built into each city.' ),
	'greece'        => array( 'Greece', 'europe', 'Athens first, then Mykonos and Santorini by ferry. The island legs are deliberately light on scheduled touring.' ),
	'iceland'       => array( 'Iceland', 'europe', 'The Ring Road in eight nights, timed for the aurora season. Small groups, because the roads and the guesthouses do not take large ones.' ),
	'portugal'      => array( 'Portugal', 'europe', 'Lisbon, Porto and the terraced vineyards of the Douro Valley.' ),
	'turkey'        => array( 'Turkey', 'europe', 'Istanbul, the valleys of Cappadocia and the Turquoise Coast.' ),
	'africa'        => array( 'Africa', 0, 'North African itineraries built around the historic cities, with desert and river nights included rather than sold as extras.' ),
	'morocco'       => array( 'Morocco', 'africa', 'Marrakesh, Fes and the Atlas Mountains, with one night at a camp in the Sahara. Twelve nights, guided throughout.' ),
	'egypt'         => array( 'Egypt', 'africa', 'Cairo and the Pyramids, then four nights cruising the Nile between Luxor and Aswan.' ),
	'south-america' => array( 'South America', 0, 'High-altitude itineraries with acclimatisation built into the schedule rather than left to chance.' ),
	'peru'          => array( 'Peru', 'south-america', 'Cusco, the Sacred Valley and Machu Picchu, reached by the Vistadome rail service. Eleven nights, with the first two set aside for altitude.' ),
);

$term_ids = array();

foreach ( $destinations as $slug => list( $name, $parent, $intro ) ) {
	$existing = term_exists( $slug, 'tad_destination' );

	if ( $existing ) {
		$term_ids[ $slug ] = (int) $existing['term_id'];

		/*
		 * Re-parent a term that has moved. Creating terms but never correcting
		 * them meant this tree could only be right the first time it was built:
		 * the Americas were split into North and South, this list said so, and
		 * the United States stayed hanging off a continent with nothing left in
		 * it - keeping its archive, its URL and its place in the menu.
		 */
		$wanted = $parent ? (int) ( $term_ids[ $parent ] ?? 0 ) : 0;
		$term   = get_term( $term_ids[ $slug ], 'tad_destination' );

		if ( $term instanceof WP_Term && $term->parent !== $wanted ) {
			wp_update_term( $term_ids[ $slug ], 'tad_destination', array( 'parent' => $wanted ) );
		}
	} else {
		$created = wp_insert_term(
			$name,
			'tad_destination',
			array(
				'slug'   => $slug,
				'parent' => $parent ? ( $term_ids[ $parent ] ?? 0 ) : 0,
			)
		);

		$term_ids[ $slug ] = is_wp_error( $created ) ? 0 : (int) $created['term_id'];
	}

	if ( $term_ids[ $slug ] ) {
		update_term_meta( $term_ids[ $slug ], '_tad_intro', $intro );
	}
}

/*
 * The product line, named as the brand names it and in the order it sells.
 *
 * "Rail journey" is not here: a rail trip is a tour taken by train, and it was
 * a category of its own only because this seeder made one. It is a travel style
 * now, which is what the style taxonomy is for - and the top of the site is
 * three products rather than four, as it should be.
 */
$deal_types = array(
	'tour'   => 'Tours',
	'cruise' => 'Cruise',
	'stay'   => 'Hotels',
);

foreach ( $deal_types as $slug => $name ) {
	$existing = term_exists( $slug, 'tad_deal_type' );

	// Rename in place, so a term created under an older name follows the change.
	if ( $existing ) {
		wp_update_term( (int) $existing['term_id'], 'tad_deal_type', array( 'name' => $name ) );
	}
}

foreach ( $deal_types as $slug => $name ) {
	if ( ! term_exists( $slug, 'tad_deal_type' ) ) {
		wp_insert_term( $name, 'tad_deal_type', array( 'slug' => $slug ) );
	}
}

$travel_styles = array(
	'food-and-culture' => 'Food and culture',
	'rail-journeys'    => 'Rail journeys',
	'family'           => 'Family',
	'wildlife'         => 'Wildlife and nature',
	'beach'            => 'Beach and islands',
	'history'          => 'History and heritage',
);

foreach ( $travel_styles as $slug => $name ) {
	if ( ! term_exists( $slug, 'tad_travel_style' ) ) {
		wp_insert_term( $name, 'tad_travel_style', array( 'slug' => $slug ) );
	}
}

/* ----------------------------------------------------------- editorial */

/*
 * Shared clauses. Written once because a traveller comparing two deals reads
 * them side by side, and wording that drifts between deals reads as though the
 * terms differ when they do not.
 */
$standard_exclusions = "Visas and travel insurance\nMeals not listed in the itinerary\nOptional tours and personal spending\nTips for guides and drivers";

$standard_fine_print = 'Prices are per person, twin share, in USD, and include all taxes known at the time of publishing. A deposit secures your place; the balance is due 60 days before departure. Departures operate with a minimum group size and may be rescheduled if it is not met, in which case you may transfer to another date or receive a full refund. Itineraries are indicative: the order of touring can change with local conditions, though inclusions do not.';

$content = array(
	'JPNSAKURA' => array(
		'pitch'      => 'Thirteen nights from Tokyo to Kyoto, timed for the blossom, with the Shinkansen doing the travelling.',
		'overview'   => "Japan rewards travellers who move slowly through it, and this itinerary is built so you can. Thirteen nights covers Tokyo, Hakone, Kyoto, Nara and Hiroshima, with rail passes rather than coach transfers between them, so a travel day is two hours rather than most of one.\n\nSpring departures are timed for the cherry blossom in the Kansai region, which is a matter of averages rather than a guarantee; autumn departures trade the blossom for maple and for quieter temples. Both include two unstructured days in Kyoto, because the city is best seen at the pace you choose.",
		'inclusions' => "Return international flights in economy class\n13 nights in centrally located four-star hotels\nOne night in a traditional ryokan with kaiseki dinner\nShinkansen rail passes for all intercity travel\nDaily breakfast, four dinners\nEnglish-speaking guide throughout\nAll entrance fees listed in the itinerary",
		'itinerary'  => array(
			array( 'Days 1–2', 'Arrive Tokyo', 'Met at Haneda or Narita and transferred to your hotel in Shinjuku. The following day is a guided introduction to the city: Meiji Shrine, Harajuku, and the view from the Metropolitan Government Building, which costs nothing and beats the paid observation decks.' ),
			array( 'Day 3', 'Tokyo at your own pace', 'Nothing scheduled. Your guide will suggest routes depending on what you want: the fish market at Toyosu early, the galleries in Roppongi, or a day trip to Kamakura on the local line.' ),
			array( 'Days 4–5', 'Hakone and Mount Fuji', 'By rail to Hakone for a night in a ryokan with onsen baths and a kaiseki dinner. Fuji is visible on roughly half of clear days; the itinerary does not depend on it.' ),
			array( 'Days 6–8', 'Kyoto', 'The Shinkansen to Kyoto, then three nights. Guided touring covers Fushimi Inari early enough to walk it alone, Arashiyama, and the eastern temple district. One full day is left unscheduled.' ),
			array( 'Day 9', 'Nara', 'A day trip south to Nara: Todai-ji, the great bronze Buddha, and the deer park that surrounds them.' ),
			array( 'Days 10–11', 'Hiroshima and Miyajima', 'West by Shinkansen. The Peace Memorial Museum in the morning, then the ferry to Miyajima for the floating torii at high tide.' ),
			array( 'Days 12–13', 'Osaka, and home', 'Back to Osaka for a final night in Dotonbori, then a transfer to Kansai for your flight home.' ),
		),
		'faq'        => array(
			array( 'Will I see the cherry blossom?', 'Spring departures are timed against thirty years of bloom records for the Kansai region, which puts the peak in the first week of April most years. It shifts with the weather and nobody can promise it. If the blossom is the whole reason you are going, the late-March and early-April departures give you the best odds.' ),
			array( 'How much walking is involved?', 'Most days involve three to six kilometres, often on uneven temple paths and with stairs. Japanese rail stations have a lot of them, and not all have lifts. You carry your own bag between trains.' ),
			array( 'Are the rail passes included?', 'Yes, all intercity travel on the itinerary is covered. Local metro fares in Tokyo and Kyoto are not; budget around USD 10 a day.' ),
			array( 'Can I extend my stay?', 'Yes. Extra nights before or after can be added at the time of booking, and the return flight can be moved for a fare difference.' ),
		),
		'reviews'    => array(
			array( 5, 'The rail passes make the trip', 'Two weeks and I never sat on a coach once. Being able to get on a Shinkansen at nine and be in a different city before lunch changes what you can do with a day. The ryokan night was the highlight my wife still talks about.' ),
			array( 5, 'Well judged free days', 'I was worried a guided trip would be wall-to-wall schedule. It was not. Three days had nothing on them, and the guide gave us proper suggestions rather than handing us a map and disappearing.' ),
			array( 4, 'Hotels were the weak point', 'Everything ran on time and the guiding was excellent. The Tokyo hotel was small even by Tokyo standards. Worth knowing before you go rather than being surprised by it.' ),
		),
		'dest'       => array( 'asia', 'japan' ),
		'style'      => 'rail-journeys',
		'type'       => 'tour',
	),

	'VNMHERITAGE' => array(
		'pitch'      => 'Twelve nights the length of Vietnam, with an overnight cruise on Ha Long Bay and two nights in the Mekong Delta.',
		'overview'   => "Vietnam is long, and most itineraries either rush it or leave out the south. This one does neither: twelve nights from Hanoi to the Mekong Delta, with internal flights covering the distances that would otherwise eat two days each.\n\nThe pace is deliberate. Hanoi and Hoi An each get three nights, which is enough to stop being a tourist for an afternoon, and the delta leg is by boat rather than by road.",
		'inclusions' => "Return international flights in economy class\n12 nights of accommodation, four-star and one overnight cruise\nAll internal flights and transfers\nOvernight cruise on Ha Long Bay, all meals included\nDaily breakfast, five lunches, three dinners\nEnglish-speaking guides in each region\nCooking class in Hoi An",
		'itinerary'  => array(
			array( 'Days 1–3', 'Hanoi', 'Arrive and transfer to the Old Quarter. A guided walk through the thirty-six streets, the Temple of Literature, and an evening at a water puppet theatre. One free day.' ),
			array( 'Days 4–5', 'Ha Long Bay', 'East to the coast and aboard a traditional junk for an overnight cruise. Kayaking among the limestone karsts in the afternoon, squid fishing after dark for anyone still awake.' ),
			array( 'Days 6–8', 'Hue and Hoi An', 'A flight south to Hue for the imperial citadel and the royal tombs, then the coast road over the Hai Van Pass to Hoi An. Three nights, a cooking class, and a day with nothing in it.' ),
			array( 'Days 9–10', 'Ho Chi Minh City', 'South again. The War Remnants Museum, the old post office, and the Cu Chi tunnels for those who want them.' ),
			array( 'Days 11–12', 'Mekong Delta, and home', 'By boat into the delta: the floating market at Cai Rang at dawn, when it is a working market rather than a performance. Back to Ho Chi Minh City for your flight.' ),
		),
		'faq'        => array(
			array( 'When is the best time to go?', 'Vietnam has three climates at once, so no month is ideal everywhere. February to April is the most reliable compromise: dry in the north, before the heat builds in the south.' ),
			array( 'Is the Ha Long Bay cruise private?', 'No. The junk carries around twenty guests in cabins with private bathrooms. All meals on board are included.' ),
			array( 'Do I need a visa?', 'Most nationalities do. Vietnam issues an e-visa online and it is straightforward, but it is your responsibility and not included in the price.' ),
			array( 'How hot does it get?', 'The south sits around 32°C year-round with high humidity. The itinerary schedules touring for mornings for that reason.' ),
		),
		'reviews'    => array(
			array( 5, 'The delta leg is what sets it apart', 'Lots of Vietnam trips stop at Ho Chi Minh City. Getting out on the water at dawn for the floating market, before the day boats arrive, was worth the early start twice over.' ),
			array( 5, 'Three nights in Hoi An was right', 'Enough to have a suit made, eat at the same place twice and stop navigating by map. Shorter would have been a mistake.' ),
			array( 4, 'Long travel days in the middle', 'The flights are efficient but the transfers either side add up. Nothing anyone can fix - the country is that shape - but plan on two tiring days.' ),
		),
		'dest'       => array( 'asia', 'vietnam' ),
		'style'      => 'food-and-culture',
		'type'       => 'tour',
	),

	'ITACLASSIC' => array(
		'pitch'      => 'Rome, Florence and Venice in ten nights, connected by first-class rail rather than by coach.',
		'overview'   => "Three cities, ten nights, and no coach transfers: the legs between them are on Italy's high-speed trains, city centre to city centre, in about ninety minutes each.\n\nWhat that buys is time. Each city gets three nights rather than two, one full day in each is left unscheduled, and the guided touring starts early enough to reach the Vatican and the Uffizi before the queues form.",
		'inclusions' => "Return international flights in economy class\n10 nights in four-star hotels in the historic centres\nFirst-class rail between Rome, Florence and Venice\nSkip-the-line entry to the Vatican Museums, the Uffizi and the Accademia\nDaily breakfast, three dinners\nEnglish-speaking local guides in each city\nAirport and station transfers",
		'itinerary'  => array(
			array( 'Days 1–3', 'Rome', 'Arrive and transfer to your hotel near the Pantheon. A guided morning at the Colosseum and the Forum, a second at the Vatican Museums and St Peter\'s, and a free day between them.' ),
			array( 'Days 4–6', 'Florence', 'High-speed rail north. The Accademia for the David, the Uffizi, and the climb up the Duomo for those who want it. An afternoon in the Oltrarno with the workshops still working.' ),
			array( 'Day 7', 'Tuscany', 'A day out to Siena and San Gimignano, with lunch at a working vineyard in the Chianti hills.' ),
			array( 'Days 8–10', 'Venice, and home', 'Rail to Venice, arriving at Santa Lucia with the Grand Canal outside the door. St Mark\'s and the Doge\'s Palace guided, then two days to get lost, which is the correct way to use Venice.' ),
		),
		'faq'        => array(
			array( 'Are the museum entries really skip-the-line?', 'Yes. Timed entry is pre-booked for the Vatican Museums, the Uffizi and the Accademia. You will still pass through security, which takes a few minutes.' ),
			array( 'How much luggage can I take on the trains?', 'One large case and one piece of hand luggage per person, and you move them yourself between the platform and the hotel. Italian stations have lifts but not always working ones.' ),
			array( 'Is the Tuscany day optional?', 'It is included, but nothing obliges you to come. Some travellers stay in Florence instead, and that is a reasonable choice on a second visit.' ),
			array( 'What are the hotels like?', 'Four-star, in the historic centre of each city, which in Italy usually means an older building with smaller rooms than the equivalent elsewhere. The location is the trade.' ),
		),
		'reviews'    => array(
			array( 5, 'Trains, not coaches', 'Ninety minutes between cities on a train beats four hours on a bus, and you arrive in the middle of town rather than at a car park on the edge of it.' ),
			array( 4, 'Rome needs more than three nights', 'No complaint about how it was organised - we simply ran out of time. If you have not been before, add nights at the start.' ),
			array( 5, 'The guides made it', 'Three different local guides, all of them specialists, none of them reading from a script. The one in Florence spent twenty minutes on a single painting and it was the best twenty minutes of the trip.' ),
		),
		'dest'       => array( 'europe', 'italy' ),
		'style'      => 'history',
		'type'       => 'tour',
		/*
		 * This record is left deliberately stale, so the price-freshness rule
		 * can be reviewed on a real page: the price disappears and the enquiry
		 * path takes over.
		 */
		'stale'      => true,
	),

	'GRCISLANDS' => array(
		'pitch'      => 'Athens, Mykonos and Santorini in eleven nights, with the island legs left deliberately unscheduled.',
		'overview'   => "Two nights of guided touring in Athens, then nine nights on the islands with very little in them.\n\nThat is the point. Ferry transfers, hotels within walking distance of the harbour, and one included excursion on each island - the rest is yours. Travellers who want a full programme every day should look at the Italy itinerary instead.",
		'inclusions' => "Return international flights in economy class\n11 nights of accommodation, four-star\nFerry transfers between Athens, Mykonos and Santorini\nGuided touring in Athens including the Acropolis and its museum\nOne included excursion on each island\nDaily breakfast\nAll port and airport transfers",
		'itinerary'  => array(
			array( 'Days 1–3', 'Athens', 'Arrive and transfer to Plaka. A guided morning at the Acropolis and the museum below it, and an afternoon in the covered markets. One free day.' ),
			array( 'Days 4–7', 'Mykonos', 'The fast ferry across. Four nights, with a half-day boat trip to Delos included and nothing else scheduled.' ),
			array( 'Days 8–11', 'Santorini, and home', 'Ferry to Santorini and a hotel on the caldera rim. A guided walk through Oia and an included sunset cruise; the rest of the time is yours. Transfer to the airport for your flight home.' ),
		),
		'faq'        => array(
			array( 'Are the ferries included?', 'Yes, all inter-island ferry transfers are included and pre-booked in economy seating. Crossings run one to three hours depending on the route and the boat.' ),
			array( 'What happens if a ferry is cancelled?', 'Meltemi winds cancel sailings in July and August, occasionally. Your guide rebooks you on the next service and the hotels are adjusted. It is the one part of a Greek itinerary nobody can schedule around.' ),
			array( 'Is there much walking?', 'On Santorini, yes, and it is steep. The caldera villages are built on stairs and there is no way around them.' ),
			array( 'Can I have a caldera-view room?', 'Rooms with a caldera view are limited and carry a supplement. Ask when you book rather than on arrival.' ),
		),
		'reviews'    => array(
			array( 5, 'Finally a tour that leaves you alone', 'Two guided mornings in eleven nights and the rest was ours. That is exactly what we wanted and almost impossible to find as a package.' ),
			array( 5, 'Hotel locations were spot on', 'Both island hotels were a five-minute walk from the harbour. After a ferry with luggage, that matters more than the star rating.' ),
			array( 4, 'Santorini is steep', 'Worth taking seriously if your knees are not what they were. Beautiful, but we did not manage the walk to Oia and had to take the bus.' ),
		),
		'dest'       => array( 'europe', 'greece' ),
		'style'      => 'cruising',
		'type'       => 'cruise',
	),

	'ISLRING' => array(
		'pitch'      => 'The Ring Road in eight nights, timed for the aurora season, in groups small enough for the roads.',
		'overview'   => "Iceland's Ring Road is 1,300 kilometres, and doing it properly in eight nights means moving most days. This itinerary accepts that rather than pretending otherwise: the driving is the trip, and the stops are chosen because they are on the way.\n\nDepartures run between November and February, when the nights are long enough for the aurora and the glacier ice is at its most stable. Groups are capped at twenty because the guesthouses in the east cannot take more.",
		'inclusions' => "Return international flights in economy class\n8 nights of accommodation, three and four-star, including two rural guesthouses\nAll ground transport in a small coach\nGlacier lagoon boat trip and an ice cave visit\nBlue Lagoon entry with towel\nDaily breakfast, five dinners\nEnglish-speaking driver-guide throughout",
		'itinerary'  => array(
			array( 'Days 1–2', 'Reykjavik and the Golden Circle', 'Arrive and transfer into the city. The following day covers Thingvellir, the Geysir field and Gullfoss, with the first aurora watch after dinner if the sky is clear.' ),
			array( 'Days 3–4', 'The south coast', 'East past Seljalandsfoss and Skogafoss to the black sand at Reynisfjara, then on to Vik. A walk on Solheimajokull with crampons for those who want it.' ),
			array( 'Days 5–6', 'Jokulsarlon and the east', 'The glacier lagoon by boat among the icebergs, then an ice cave beneath Vatnajokull. Two nights in guesthouses in the eastern fjords, where the aurora forecast is usually best.' ),
			array( 'Day 7', 'Lake Myvatn', 'North to the geothermal field: mud pools, steam vents and the nature baths, which are quieter than the Blue Lagoon and warmer than they look.' ),
			array( 'Day 8', 'Back west, and home', 'The long drive across the highland edge to Reykjavik, with the Blue Lagoon on the way to the airport.' ),
		),
		'faq'        => array(
			array( 'Will I see the Northern Lights?', 'Nobody can promise it. Departures are timed for the season and the itinerary spends four nights in the darkest parts of the country, which is what improves the odds. Cloud decides the rest. Roughly four trips in five see them at least once.' ),
			array( 'How much driving is there?', 'Between two and five hours on most days, with stops. Day seven is the longest. If long coach days are difficult for you, this is not the right itinerary.' ),
			array( 'What should I bring?', 'Waterproof outer layers, proper boots with ankle support, and gloves you can use a camera in. Crampons are provided for the glacier walk.' ),
			array( 'Is the ice cave guaranteed?', 'No. Ice caves are natural and refreeze each season; if conditions make one unsafe the visit is replaced with an alternative excursion. It is not refunded separately.' ),
		),
		'reviews'    => array(
			array( 5, 'Saw them on the fourth night', 'Three cloudy nights and I had made peace with missing it. The fourth was clear and it went on for two hours. The guide woke the whole guesthouse and nobody minded.' ),
			array( 5, 'Small group makes the difference', 'Eighteen of us in a coach built for twenty. We got into places the big buses cannot park at.' ),
			array( 4, 'It is a lot of driving', 'Stated clearly beforehand and entirely true. Bring a book for the day seven transfer.' ),
		),
		'dest'       => array( 'europe', 'iceland' ),
		'style'      => 'wildlife',
		'type'       => 'tour',
	),

	'MARSAHARA' => array(
		'pitch'      => 'Marrakesh, Fes and the Atlas Mountains in twelve nights, with a night under canvas in the Sahara.',
		'overview'   => "Morocco in twelve nights, with the imperial cities at each end and the Atlas Mountains and the desert in between.\n\nThe desert night is included rather than sold as an extra, which is the part most travellers remember and the part most itineraries charge separately for. The camp is permanent, with proper beds and private bathrooms.",
		'inclusions' => "Return international flights in economy class\n11 nights in riads and hotels, one night in a desert camp\nAll ground transport by private coach\n4x4 transfer into the Erg Chebbi dunes\nCamel trek at sunset\nDaily breakfast, six dinners including the camp\nEnglish-speaking guide throughout",
		'itinerary'  => array(
			array( 'Days 1–3', 'Marrakesh', 'Arrive and transfer to a riad in the medina. A guided walk through the souks, the Bahia Palace and the Jardin Majorelle, then a free day.' ),
			array( 'Days 4–5', 'The High Atlas', 'Over the Tizi n\'Tichka pass, with a stop at the fortified village of Ait Benhaddou, and on to Ouarzazate.' ),
			array( 'Days 6–7', 'The Sahara', 'Through the Dades and Todra gorges, then a 4x4 transfer into the Erg Chebbi dunes. A camel trek at sunset and a night at the camp under a sky with nothing between you and it.' ),
			array( 'Days 8–10', 'Fes', 'North through the cedar forests of the Middle Atlas. Two guided days in the Fes el Bali medina, including the tanneries, and a free day.' ),
			array( 'Days 11–12', 'Rabat and Casablanca, and home', 'The coast road to Rabat for the Kasbah of the Udayas, then Casablanca for the Hassan II Mosque and your flight home.' ),
		),
		'faq'        => array(
			array( 'What is the desert camp actually like?', 'A permanent camp with proper beds, linen and private bathrooms with hot water in each tent. It is not a hotel and it is not roughing it either. Nights in the desert are cold from November to February.' ),
			array( 'Is the camel trek compulsory?', 'No. It is about forty minutes and the 4x4 takes anyone who would rather not to the same place.' ),
			array( 'How conservative should my clothing be?', 'Shoulders and knees covered is respectful and will make the souks easier. It is not legally required and Marrakesh is used to visitors.' ),
			array( 'Are the roads difficult?', 'The mountain passes are winding and the descent from Tizi n\'Tichka is long. Take something with you if you are prone to motion sickness.' ),
		),
		'reviews'    => array(
			array( 5, 'The desert night is the whole trip', 'We nearly booked a cheaper itinerary that made the camp an optional extra. Glad we did not. Best night of the two weeks by a distance.' ),
			array( 4, 'Fes medina is overwhelming', 'In a good way, but do not wander off. Our guide was excellent and we would have been lost within a minute without him.' ),
			array( 5, 'Riads over hotels every time', 'Three riads and two hotels. The riads were better in every respect and quieter than anything on the main roads.' ),
		),
		'dest'       => array( 'africa', 'morocco' ),
		'style'      => 'food-and-culture',
		'type'       => 'tour',
	),

	'EGYNILE' => array(
		'pitch'      => 'Cairo, the Pyramids, and four nights cruising the Nile between Luxor and Aswan.',
		'overview'   => "Eleven nights, with the four in the middle spent on the river. Cruising Luxor to Aswan means the temples come to you: the boat ties up and you walk off it to Edfu and Kom Ombo, instead of driving three hours each way.\n\nCairo is at the start, with the Pyramids and the Grand Egyptian Museum, and the itinerary schedules both for early morning, when it is twelve degrees cooler and considerably quieter.",
		'inclusions' => "Return international flights in economy class\n7 nights in five-star hotels, 4 nights aboard a river cruiser\nInternal flights Cairo to Luxor and Aswan to Cairo\nAll meals aboard the cruise, daily breakfast elsewhere\nEntry to the Pyramids, the Grand Egyptian Museum, Karnak, the Valley of the Kings, Edfu, Kom Ombo and Philae\nEgyptologist guide throughout\nAll transfers",
		'itinerary'  => array(
			array( 'Days 1–3', 'Cairo', 'Arrive and transfer to Giza. An early start for the Pyramids and the Sphinx, the Grand Egyptian Museum the following morning, and the Khan el-Khalili bazaar in the afternoon.' ),
			array( 'Day 4', 'Luxor', 'A short flight south. The temple complex at Karnak in the late afternoon, when the light is worth the wait.' ),
			array( 'Days 5–8', 'The Nile, Luxor to Aswan', 'Aboard the cruiser. The Valley of the Kings and Hatshepsut\'s temple on the west bank, then sailing south with stops at Edfu and Kom Ombo as the boat reaches them.' ),
			array( 'Days 9–10', 'Aswan', 'The temple of Philae by motorboat, the unfinished obelisk, and a felucca on the river at sunset. An optional excursion to Abu Simbel leaves before dawn.' ),
			array( 'Day 11', 'Home', 'A flight back to Cairo and onward connections.' ),
		),
		'faq'        => array(
			array( 'How hot does it get?', 'Luxor and Aswan pass 40°C from May to September. Departures run from October to April for that reason, and even then touring is scheduled for mornings.' ),
			array( 'Is Abu Simbel included?', 'No. It is an optional excursion with a three-hour drive each way starting around 4am, and it is priced separately because a good number of travellers choose to skip it.' ),
			array( 'What is the cruise boat like?', 'A five-star river cruiser with around fifty cabins, all with river-facing windows, a sun deck and a pool. All meals aboard are included.' ),
			array( 'Do I need a visa?', 'Most nationalities need one. It can be bought on arrival or online in advance, and it is not included in the price.' ),
		),
		'reviews'    => array(
			array( 5, 'Cruising beats driving', 'You wake up moored at a temple. No coaches, no queuing in the heat. After three days of Cairo traffic it felt like a different holiday.' ),
			array( 4, 'Early starts, all of them', 'Every morning began before six. It is the right call in that heat but be honest with yourself about whether you will enjoy it.' ),
			array( 5, 'Our Egyptologist was extraordinary', 'Twenty years of experience and he could read the hieroglyphs off the wall. Completely different from being handed an audio guide.' ),
		),
		'dest'       => array( 'africa', 'egypt' ),
		'style'      => 'history',
		'type'       => 'cruise',
	),

	'THADISCOVER' => array(
		'pitch'      => 'Bangkok, the hill country around Chiang Mai, and three unstructured nights on the Andaman coast.',
		'overview'   => "Thirteen nights that end on a beach, which is the right way round.\n\nBangkok and Chiang Mai carry the touring: temples, markets, an ethical elephant sanctuary that does not offer rides, and a cooking class that starts at the market rather than in the kitchen. The last three nights on the Andaman coast have nothing scheduled at all.",
		'inclusions' => "Return international flights in economy class\n13 nights of accommodation, four-star\nInternal flights Bangkok to Chiang Mai and Chiang Mai to Phuket\nHalf-day at an ethical elephant sanctuary, no riding\nThai cooking class including the market visit\nLong-tail boat trip in Phang Nga Bay\nDaily breakfast, four dinners\nEnglish-speaking guides",
		'itinerary'  => array(
			array( 'Days 1–4', 'Bangkok', 'Arrive and transfer to Sukhumvit. The Grand Palace and Wat Pho early, the canals of Thonburi by long-tail boat, the weekend market at Chatuchak if the dates line up, and a free day.' ),
			array( 'Days 5–9', 'Chiang Mai and the hills', 'A flight north. Doi Suthep above the city, a cooking class starting at the market, a half-day at an elephant sanctuary that neither rides nor performs, and two days with nothing in them.' ),
			array( 'Days 10–13', 'The Andaman coast, and home', 'South to Phuket and a beachfront hotel. One long-tail boat trip through Phang Nga Bay is included. Everything else is yours.' ),
		),
		'faq'        => array(
			array( 'Is the elephant sanctuary genuinely ethical?', 'No riding, no performances, no bullhooks. Visitors observe and help prepare food. It is the one excursion we get asked about most and the reason it is the one we vet most carefully.' ),
			array( 'When is the wet season?', 'The Andaman coast is wettest from May to October. Departures run November to March, which is dry on both coasts and the reason those months cost more.' ),
			array( 'Is Phuket too busy?', 'Parts of it are. The hotel is on a quieter northern beach rather than at Patong, deliberately.' ),
			array( 'How much should I budget for food?', 'Meals outside the itinerary run USD 5 to 15 from street stalls and local restaurants, more in hotels. Street food in Thailand is generally safe and usually better.' ),
		),
		'reviews'    => array(
			array( 5, 'Ending on the beach was right', 'By day ten we had temple fatigue. Three nights with nothing scheduled fixed it and we came home rested instead of needing another holiday.' ),
			array( 5, 'The sanctuary visit was the best half-day', 'No riding, no show. Just elephants, and someone explaining what had happened to each of them before they arrived.' ),
			array( 4, 'Bangkok traffic is real', 'Allow more time than seems sensible for any transfer. Nothing the itinerary can do about it, but worth knowing.' ),
		),
		'dest'       => array( 'asia', 'thailand' ),
		'style'      => 'beach',
		'type'       => 'tour',
	),

	'PERINCA' => array(
		'pitch'      => 'Cusco, the Sacred Valley and Machu Picchu in eleven nights, with two days set aside for altitude.',
		'overview'   => "Cusco sits at 3,400 metres, and the most common way to ruin a Peru trip is to fly straight in and start touring.\n\nThis itinerary does not. The first two days are deliberately light, and the Sacred Valley - which is lower - comes before Cusco proper rather than after. Machu Picchu is reached by the Vistadome rail service, with a night at Aguas Calientes so you are at the gate early rather than arriving with the day trains.",
		'inclusions' => "Return international flights in economy class\n11 nights of accommodation, four-star\nAll internal flights and ground transport\nVistadome rail to and from Aguas Calientes\nEntry to Machu Picchu with a licensed guide\nSacred Valley touring including Pisac and Ollantaytambo\nDaily breakfast, four lunches, three dinners",
		'itinerary'  => array(
			array( 'Days 1–2', 'Lima', 'Arrive and transfer to Miraflores. A half-day in the colonial centre and the Larco Museum, at sea level, before anything higher.' ),
			array( 'Days 3–5', 'The Sacred Valley', 'A flight to Cusco and straight down into the valley, which is 600 metres lower and a far kinder place to acclimatise. Pisac market, the terraces at Moray, and Ollantaytambo.' ),
			array( 'Days 6–7', 'Machu Picchu', 'The Vistadome to Aguas Calientes for the night, then the first buses up in the morning. A guided two hours, then time on your own before the descent.' ),
			array( 'Days 8–10', 'Cusco', 'Back up to the city, now acclimatised. The Qorikancha, the cathedral, San Blas, and a free day for the markets.' ),
			array( 'Day 11', 'Home', 'A flight to Lima and onward connections.' ),
		),
		'faq'        => array(
			array( 'How bad is the altitude?', 'Most people feel it: shortness of breath, a headache on the first evening, disturbed sleep. Going to the Sacred Valley first is the single most effective thing an itinerary can do about it. Coca tea helps, hurrying does not.' ),
			array( 'Do I have to hike the Inca Trail?', 'No, this itinerary does not include it. Machu Picchu is reached by train and bus, so the site is open to anyone who can manage uneven stone steps.' ),
			array( 'Can I climb Huayna Picchu?', 'Permits are separate, limited and sell out months ahead. Ask at the time of booking; it cannot be arranged on the day.' ),
			array( 'What is the Vistadome?', 'A rail service with panoramic windows along the Urubamba river. It is a scheduled train, not a private charter, and it is included in both directions.' ),
		),
		'reviews'    => array(
			array( 5, 'The acclimatisation plan works', 'Friends who flew into Cusco and toured on day one spent two days ill. We went to the valley first and barely noticed it. Worth choosing an itinerary on that basis alone.' ),
			array( 5, 'Staying at Aguas Calientes pays off', 'We were at the gate at six with about forty other people. By ten it was thousands. That hour is the difference between the photographs you want and the ones everyone has.' ),
			array( 4, 'Lima is skippable', 'Two nights felt like one too many, though I understand why it is there. The Larco Museum was good.' ),
		),
		'dest'       => array( 'south-america', 'peru' ),
		'style'      => 'history',
		'type'       => 'tour',
	),

	'INDGOLDEN' => array(
		'pitch'      => 'Delhi, Agra and Jaipur in ten nights, with two of them in a heritage palace hotel.',
		'overview'   => "The Golden Triangle is India's standard first itinerary because it works: three cities, short distances, and the Taj Mahal in the middle of it.\n\nTen nights rather than the usual seven, which buys a free day in each city and a slower road between them. Two nights are in a heritage property in Rajasthan - a genuine converted palace, not a hotel with the word in its name.",
		'inclusions' => "Return international flights in economy class\n10 nights of accommodation, including 2 in a heritage palace hotel\nAll ground transport by private air-conditioned car\nEntry to the Taj Mahal, Agra Fort, Amber Fort and the City Palace\nRickshaw ride through Old Delhi\nDaily breakfast, five dinners\nEnglish-speaking guide throughout",
		'itinerary'  => array(
			array( 'Days 1–3', 'Delhi', 'Arrive and transfer to your hotel. Old Delhi by cycle rickshaw through Chandni Chowk, the Jama Masjid, and Humayun\'s Tomb in New Delhi. One free day.' ),
			array( 'Days 4–5', 'Agra', 'The road south. The Taj Mahal at sunrise, when the marble changes colour and the crowds have not arrived, then Agra Fort in the afternoon.' ),
			array( 'Days 6–7', 'Into Rajasthan', 'West through Fatehpur Sikri, the abandoned Mughal capital, and on to a heritage palace hotel for two nights.' ),
			array( 'Days 8–10', 'Jaipur, and home', 'The pink city: Amber Fort in the morning, the City Palace and the Jantar Mantar observatory, and a free day for the bazaars. Back to Delhi for your flight.' ),
		),
		'faq'        => array(
			array( 'Is the Taj Mahal visit at sunrise?', 'Yes. It is busier at any other hour and considerably hotter. The gate opens before dawn and the itinerary is built around being there for it.' ),
			array( 'Will I get ill?', 'Bottled water only, including for brushing your teeth, and eat where the food is cooked to order. Most travellers are fine. Bring what your doctor recommends rather than buying it there.' ),
			array( 'How long are the drives?', 'Delhi to Agra is around four hours, Agra to Jaipur around five with the stop at Fatehpur Sikri. Private car with air conditioning throughout.' ),
			array( 'What is the heritage hotel?', 'A converted palace still owned by the family that built it, with around thirty rooms. Character rather than facilities: the pool is small and the wifi is patchy.' ),
		),
		'reviews'    => array(
			array( 5, 'Sunrise at the Taj is not optional', 'We saw it at six and walked past the queue at nine on the way out. Same monument, completely different experience.' ),
			array( 4, 'Ten nights is the right length', 'Friends did it in seven and spent the whole time in the car. The free days made it a holiday rather than a checklist.' ),
			array( 5, 'The palace hotel was a highlight', 'Faded in places and all the better for it. The family still lives in one wing and the owner ate dinner with us.' ),
		),
		'dest'       => array( 'asia', 'india' ),
		'style'      => 'history',
		'type'       => 'tour',
	),

	'MDVLAGOON'  => array(
		'pitch'      => 'Five nights in an overwater villa with a ladder into the lagoon, flights and seaplane transfers included.',
		'overview'   => "The Maldives is sold on one photograph, and the photograph is accurate. What it does not show is how the logistics work: the resort is an hour from the capital by seaplane, the seaplane only flies in daylight, and a badly timed international arrival can cost you a night in Malé.\n\nThis one is put together around that. The flights land in the morning, the transfer connects the same day, and you are in the water by the afternoon.",
		'inclusions' => "Return international flights in economy class\n5 nights in an overwater villa\nReturn seaplane transfers, timed to your flights\nBreakfast and dinner daily\nOne guided reef snorkel\nAll resort taxes and the green tax",
		'itinerary'  => array(
			array( 'Day 1', 'Malé and the lagoon', 'Land in the morning, clear customs, and cross to the seaplane terminal. Twenty-five minutes over the atolls, then a dhoni to the villa. The rest of the day is yours.' ),
			array( 'Days 2–4', 'The reef', 'Nothing is scheduled except the snorkel, which runs on the morning the tide suits it. The house reef is off the end of the jetty and does not require a boat.' ),
			array( 'Day 5', 'Home', 'A late checkout where the flight allows it, then the seaplane back. Day rooms are available at the resort for long waits.' ),
		),
		'faq'        => array(
			array( 'Is the seaplane included?', 'Yes, both ways, and it is timed against your international flights rather than sold as a separate leg you have to make work.' ),
			array( 'What happens if my flight is late?', 'Seaplanes do not fly after dark. If your arrival slips past the last transfer, the resort arranges a night in Malé and you fly over the next morning. That night is not included in the price, and no honest operator can promise otherwise.' ),
			array( 'Can we upgrade to all-inclusive?', 'Yes, at the resort or at the time of booking. Breakfast and dinner are already covered; the upgrade adds lunch and drinks.' ),
			array( 'Is it suitable for children?', 'The villa sleeps two. The resort takes children over eight, but this package is priced on twin share and is built for two adults.' ),
		),
		'reviews'    => array(
			array( 5, 'The transfer timing is the whole thing', 'We had done the Maldives once before and lost a day to a missed seaplane. This one was booked so the connection worked. In the water by two in the afternoon on day one.' ),
			array( 5, 'House reef better than the boat trips', 'The guided snorkel was good but the reef at the end of the jetty was better, and you can be on it in ten seconds.' ),
			array( 4, 'Half board is enough, just', 'Breakfast and dinner are covered and both are generous. Lunch and drinks are not, and resort prices are resort prices. Budget for it or take the upgrade.' ),
		),
		'dest'       => array( 'asia', 'maldives' ),
		'style'      => 'beach',
		'type'       => 'stay',
	),

	'USANYCSTAY' => array(
		'pitch'      => 'Four nights in Midtown with flights, walking distance to the park, the theatres and the museums.',
		'overview'   => "A hotel package rather than a tour: flights, four nights, and no schedule. New York does not need a guide so much as it needs a bed in the right place, and Midtown is the one part of Manhattan where everything is walkable and the subway is beneath you when it is not.\n\nWhat you do with the four days is yours. The hotel desk books theatre and restaurants, which is the part locals are better at than an itinerary written six months ahead.",
		'inclusions' => "Return international flights in economy class\n4 nights, four-star hotel in Midtown Manhattan\nAll hotel taxes and city fees\n24-hour desk with theatre and restaurant booking",
		'itinerary'  => array(
			array( 'Day 1', 'Arrive', 'Land, transfer at your own pace - the subway from JFK is faster than a cab at most hours - and check in. Nothing is scheduled.' ),
			array( 'Days 2–4', 'Manhattan', 'Central Park is eight blocks north, the theatre district four blocks west, the Met a walk across the park. Everything else is a subway ride.' ),
			array( 'Day 5', 'Home', 'Checkout is late morning. Bags can be left at the desk until your flight.' ),
		),
		'faq'        => array(
			array( 'Are transfers included?', 'No, and deliberately not. The AirTrain and subway cost a few dollars and beat a car in traffic; a private transfer can be added if you would rather.' ),
			array( 'Which hotel is it?', 'It is confirmed at the time of booking and named on your documents. We do not sell an unnamed room and tell you afterwards.' ),
			array( 'Is breakfast included?', 'No. Midtown has better breakfast within a block than any hotel buffet, at a fraction of what adding it to the package would cost.' ),
			array( 'Can I add nights?', 'Yes, before or after, at the room rate on the day. Extra nights are added at the time of booking.' ),
		),
		'reviews'    => array(
			array( 5, 'Location did the work', 'We walked everywhere for four days and only took the subway twice. Being able to drop bags back at the hotel between things is what made it.' ),
			array( 4, 'No breakfast is the right call', 'Would have added fifty dollars a day to the price. There is a diner on the corner that is better.' ),
			array( 5, 'Desk got us theatre tickets', 'Same evening, two tickets, at face value. I had given up online.' ),
		),
		'dest'       => array( 'north-america', 'united-states' ),
		'style'      => 'food-and-culture',
		'type'       => 'stay',
	),

	'THAPHUKET'  => array(
		'pitch'      => 'Seven nights on Kata Beach, room only. No flights, for anyone who already has them or is coming from somewhere else in Asia.',
		'overview'   => "A room and a beach, and nothing else in the price. This is the hotel equivalent of a cruise-only fare: it exists for people already travelling in the region, on points, or with a flight they booked before they decided where to stay.\n\nKata is the quieter of Phuket's west-coast beaches - it has surf in the green season and swimming the rest of the year, and it is twenty minutes from the noise of Patong.",
		'inclusions' => "7 nights in a beachfront resort room\nDaily breakfast\nAll hotel taxes\nBeach towels, loungers and umbrellas",
		'itinerary'  => array(
			array( 'Day 1', 'Check in', 'Getting to Phuket is yours to arrange. Check-in is from two in the afternoon; earlier arrivals can leave bags and use the pool.' ),
			array( 'Days 2–7', 'Kata Beach', 'Nothing scheduled. The beach is across the road, the old town is an hour by taxi, and the resort desk arranges day trips for anyone who wants one.' ),
			array( 'Day 8', 'Check out', 'Late morning checkout. Bags can be left at the desk.' ),
		),
		'faq'        => array(
			array( 'Why are there no flights?', 'Because you did not ask for any. This fare is the room, for travellers who have their own way in - the same reason cruise-only fares exist.' ),
			array( 'Can flights be added?', 'Not to this fare. If you want flights, the packaged stays include them and are priced accordingly.' ),
			array( 'When is the green season?', 'May to October. It rains hard and briefly most afternoons, the sea gets rough, and the price is lower for exactly that reason. The June departure is a green season date and is priced as one.' ),
			array( 'Are transfers from the airport included?', 'No. It is around an hour by taxi and the resort will arrange one on request, paid locally.' ),
		),
		'reviews'    => array(
			array( 5, 'Exactly what it says', 'Room, breakfast, beach. I had the flights on points. Nothing I did not want was in the price.' ),
			array( 4, 'Green season is a real trade', 'Cheap for a reason. Rained every afternoon for an hour and the sea was too rough to swim three days. Knew that going in and would do it again.' ),
			array( 5, 'Kata over Patong', 'Quiet, clean, and you can still get a taxi anywhere. Would not stay on the other beach again.' ),
		),
		'dest'       => array( 'asia', 'thailand' ),
		'style'      => 'beach',
		'type'       => 'stay',
	),

	'TURANATOLIA' => array(
		'pitch'      => 'Istanbul, the valleys of Cappadocia and the Turquoise Coast across twelve nights.',
		'overview'   => "Istanbul at the start, Cappadocia in the middle, and the Mediterranean coast to finish.\n\nThis season has now finished. The page remains because the itinerary may return, and because a URL with people arriving on it should say what happened rather than disappear.",
		'inclusions' => "Return international flights in economy class\n12 nights of accommodation, including 2 in a Cappadocian cave hotel\nAll internal flights and ground transport\nGuided touring in Istanbul, Cappadocia and along the coast\nDaily breakfast, six dinners\nEnglish-speaking guide throughout",
		'itinerary'  => array(
			array( 'Days 1–4', 'Istanbul', 'Hagia Sophia, the Blue Mosque, Topkapi Palace and the Grand Bazaar, with a Bosphorus ferry between the two continents and a free day.' ),
			array( 'Days 5–7', 'Cappadocia', 'A flight inland to the rock valleys. The underground city at Derinkuyu, the open-air museum at Goreme, and two nights in a cave hotel. Balloons at dawn, weather permitting, as an optional extra.' ),
			array( 'Days 8–12', 'The Turquoise Coast, and home', 'South to the Mediterranean: Antalya\'s old town, the ruins at Ephesus on the way, and three nights on the coast before flying home.' ),
		),
		'faq'        => array(
			array( 'Is this itinerary still running?', 'Not at present. The season has finished and no further departures are scheduled. Our team can suggest something comparable.' ),
			array( 'Were the balloons included?', 'No. Balloon flights in Cappadocia were an optional extra, weather dependent and booked locally, because they are cancelled often enough that including them in a package price is unfair.' ),
		),
		'reviews'    => array(
			array( 5, 'Cave hotel was better than expected', 'Actually carved into the rock, not a themed room. Warm, quiet, and the balcony looked straight down the valley.' ),
			array( 4, 'Ephesus deserved longer', 'Half a day on the way through. It is the best-preserved classical city I have seen and we were back on the coach too soon.' ),
		),
		'dest'       => array( 'europe', 'turkey' ),
		'style'      => 'history',
		'type'       => 'tour',
	),
);

$decorated     = 0;
$missing       = array();
$stale_fixture = false;

foreach ( $content as $code => $deal ) {
	$id = tad_deal_by_code( $code );

	if ( ! $id ) {
		$missing[] = $code;
		continue;
	}

	/*
	 * Flagged so the purge can find it. The deal came from the sync, but a deal
	 * carrying demo editorial content is demo, and a handover that says
	 * otherwise is the kind of half-truth that ships.
	 */
	update_post_meta( $id, TAD_SEED_FLAG, 'editorial-' . strtolower( $code ) );

	/*
	 * The source page's own words, where we have them.
	 *
	 * The overview, the inclusions and the day-by-day used to be written here
	 * and the photography and route map were borrowed from a real trip in the
	 * same region. A photograph of Japan is true of any trip to Japan; a route
	 * map is not, because it prints place names and asserts an order. The two
	 * disagreed in public - a map of a northern mountain loop over an itinerary
	 * running the length of Vietnam - so the half that has to match the map now
	 * comes from the same page the map does.
	 *
	 * Price, inventory and availability are untouched by this. They are the
	 * commerce layer's and nothing about money is read from anybody's website.
	 */
	$source_file = ( getenv( 'TAD_DEALS_DIR' ) ?: getcwd() . '/output/legacy/deals' ) . '/' . strtolower( $code ) . '.json';
	$source      = file_exists( $source_file ) ? json_decode( (string) file_get_contents( $source_file ), true ) : null;

	if ( is_array( $source ) && ! empty( $source['days'] ) ) {
		/*
		 * Put back the space the source page did not have.
		 *
		 * The overview is assembled from block elements whose text runs
		 * together once the markup is stripped, so it arrives with sentences
		 * glued at the join: "the Land of the Rising Sun.Your journey begins".
		 * Only where a full stop meets a capital, so "U.S." survives.
		 */
		$deal['overview'] = (string) preg_replace(
			'/([.!?])([A-Z])/',
			'$1 $2',
			(string) $source['overview']
		);

		/*
		 * The card blurb is the first two sentences of the overview rather than
		 * a separate line, so the card and the page cannot describe different
		 * trips - which is the whole failure this is fixing, one level down.
		 */
		/*
		 * `\s+`, not `s+`. It read `s+` for several commits, which matches a
		 * literal letter s and therefore never split anything: the blurb was
		 * whatever the first split produced, and on most overviews that was the
		 * lot. A regex that silently matches nothing is the worst kind, because
		 * the code around it keeps working.
		 */
		$sentences     = preg_split( '/(?<=[.!?])\s+/', $deal['overview'] );
		$deal['pitch'] = trim( implode( ' ', array_slice( (array) $sentences, 0, 2 ) ) );

		if ( ! empty( $source['inclusions'] ) ) {
			$deal['inclusions'] = implode( "
", array_map( 'strval', $source['inclusions'] ) );
		}

		$deal['itinerary'] = array();

		foreach ( $source['days'] as $day ) {
			$deal['itinerary'][] = array(
				(string) ( $day['label'] ?? '' ),
				(string) ( $day['title'] ?? '' ),
				(string) ( $day['body'] ?? '' ),
			);
		}
	}

	/*
	 * Published here, not by the sync. The sync creates deals as drafts because
	 * a deal must not appear on the site merely because a feed mentioned it;
	 * publishing waits for someone to write the editorial content. This script
	 * is that someone, so it is the right place - and the only place - for the
	 * status change.
	 */
	wp_update_post(
		array(
			'ID'           => $id,
			'post_status'  => 'publish',
			'post_excerpt' => $deal['pitch'],
			'post_content' => $deal['overview'],
		)
	);

	/*
	 * The title too, and from here rather than from the sync.
	 *
	 * A title is editorial - an editor may rename a deal and a feed must not
	 * undo it - so the sync sets it once, on creation, and never again. That is
	 * the right rule, and it is also why a deal kept a title promising cherry
	 * blossom and a bullet train while its itinerary changed underneath to a
	 * route that does neither.
	 */
	if ( is_array( $source ) && ! empty( $source['title'] ) ) {
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => (string) $source['title'],
				// And the URL with it. A slug reading cherry-blossom on a trip
				// that never sees any is the same lie in a quieter place, and
				// these are review URLs rather than ones anyone has bookmarked.
				'post_name'  => sanitize_title( (string) $source['title'] ),
			)
		);
	}

	update_post_meta( $id, '_tad_pitch', $deal['pitch'] );
	update_post_meta( $id, '_tad_inclusions', $deal['inclusions'] );
	update_post_meta( $id, '_tad_exclusions', $standard_exclusions );
	update_post_meta( $id, '_tad_fine_print', $standard_fine_print );

	$itinerary = array();

	foreach ( $deal['itinerary'] as list( $label, $title, $body ) ) {
		$itinerary[] = array(
			'label' => $label,
			'title' => $title,
			'body'  => $body,
		);
	}

	update_post_meta( $id, '_tad_itinerary', $itinerary );

	$faq = array();

	foreach ( $deal['faq'] as list( $question, $answer ) ) {
		$faq[] = array(
			'question' => $question,
			'answer'   => $answer,
		);
	}

	update_post_meta( $id, '_tad_faq', $faq );

	/*
	 * One record is left deliberately stale so the price-freshness rule can be
	 * seen working on a real page rather than taken on trust.
	 */
	if ( ! empty( $deal['stale'] ) ) {
		update_post_meta( $id, '_com_synced_at', gmdate( 'c', $now - ( 5 * HOUR_IN_SECONDS ) ) );
		$stale_fixture = true;
	}

	$destination_ids = array();

	foreach ( $deal['dest'] as $slug ) {
		if ( ! empty( $term_ids[ $slug ] ) ) {
			$destination_ids[] = $term_ids[ $slug ];
		}
	}

	wp_set_object_terms( $id, $destination_ids, 'tad_destination' );
	wp_set_object_terms( $id, array( $deal['style'] ), 'tad_travel_style' );
	wp_set_object_terms( $id, array( $deal['type'] ), 'tad_deal_type' );

	// Re-save so the derived duration band runs against the synced values.
	wp_update_post( array( 'ID' => $id ) );

	/* -------------------------------------------------------- reviews */

	foreach ( $deal['reviews'] as $index => list( $rating, $title, $body ) ) {
		$review_id = tad_seed_post(
			strtolower( $code ) . '-review-' . $index,
			'tad_review',
			array(
				'post_title'   => $title,
				'post_content' => $body,
			)
		);

		update_post_meta( $review_id, '_com_deal_id', $id );
		update_post_meta( $review_id, '_com_rating', $rating );
		update_post_meta( $review_id, '_com_verified', 'yes' );
		update_post_meta( $review_id, '_com_travelled_on', gmdate( 'F Y', $now - ( ( 60 + ( $index * 45 ) ) * DAY_IN_SECONDS ) ) );
		update_post_meta( $review_id, '_com_synced_at', gmdate( 'c', $now - 900 ) );
	}

	tad_attach_placeholder( $id, strtolower( $code ) );

	$decorated++;
}

/* ------------------------------------------ imagery for synced deals */

/*
 * Deals the commerce layer authored never pass through the editorial loop
 * above, so nothing has given them a picture. The copy is theirs; the
 * photography is a demo concern and belongs here.
 *
 * They are flagged as demo at the same time. They arrived from the sync rather
 * than from this script, but a catalogue of invented cruises is demo content
 * and a purge that leaves them behind would be telling half the truth.
 */
$system_authored = get_posts(
	array(
		'post_type'      => 'tad_deal',
		'posts_per_page' => -1,
		'post_status'    => 'any',
		'fields'         => 'ids',
		'meta_key'       => '_com_editorial',
		'meta_value'     => 'system',
		'no_found_rows'  => true,
	)
);

$illustrated = 0;

foreach ( $system_authored as $system_id ) {
	$code = strtolower( (string) get_post_meta( (int) $system_id, '_com_deal_code', true ) );

	if ( '' === $code ) {
		continue;
	}

	update_post_meta( (int) $system_id, TAD_SEED_FLAG, 'synced-' . $code );
	tad_attach_placeholder( (int) $system_id, $code );

	if ( has_post_thumbnail( (int) $system_id ) ) {
		$illustrated++;
	}
}

/* ------------------------------------------- the never-synced preview */

/*
 * A deal that exists editorially but has no commerce record at all. It must
 * render as a preview with no price and no booking, and it is the only way to
 * review that state, because every other record here comes from the sync.
 */
$preview_id = tad_seed_post(
	'portugal-preview',
	'tad_deal',
	array(
		'post_title'   => 'Portugal: Lisbon, Porto and the Douro Valley',
		'post_excerpt' => 'Ten nights from Lisbon to the terraced vineyards of the Douro, travelling north by rail.',
		'post_content' => "Lisbon, Porto and a river valley that has been making wine on terraces for two thousand years.\n\nThis itinerary is in preparation. Dates and prices are not yet confirmed, and the page is published so the editorial work can be reviewed before the commerce record exists.",
	)
);

update_post_meta( $preview_id, '_tad_pitch', 'Ten nights from Lisbon to the terraced vineyards of the Douro, travelling north by rail.' );
update_post_meta( $preview_id, '_tad_inclusions', "Return international flights in economy class\n10 nights of accommodation, four-star\nFirst-class rail between Lisbon and Porto\nDouro valley river cruise with lunch\nDaily breakfast" );
update_post_meta( $preview_id, '_tad_exclusions', $standard_exclusions );
update_post_meta(
	$preview_id,
	'_tad_itinerary',
	array(
		array( 'label' => 'Days 1–4', 'title' => 'Lisbon', 'body' => 'Alfama, Belem and the tram up to the castle, with a day trip to Sintra.' ),
		array( 'label' => 'Days 5–7', 'title' => 'Porto', 'body' => 'North by rail. The Ribeira waterfront, the port lodges across the river, and a free day.' ),
		array( 'label' => 'Days 8–10', 'title' => 'The Douro Valley', 'body' => 'Upriver through the terraces by boat, with two nights at a quinta among the vines.' ),
	)
);

wp_set_object_terms( $preview_id, array( $term_ids['europe'] ?? 0, $term_ids['portugal'] ?? 0 ), 'tad_destination' );
wp_set_object_terms( $preview_id, array( 'food-and-culture' ), 'tad_travel_style' );
wp_set_object_terms( $preview_id, array( 'tour' ), 'tad_deal_type' );
tad_attach_placeholder( $preview_id, 'portugal-preview' );
wp_update_post( array( 'ID' => $preview_id ) );

/* -------------------------------------------------- identity and hero */

/*
 * The home hero reads its heading from the site title and tagline, so an
 * unnamed site puts "TripADeal (Local)" across the top of the page. Both are
 * ordinary WordPress settings and stay editable in wp-admin.
 */
update_option( 'blogname', 'TripADeal' );
update_option( 'blogdescription', 'Guided trips worth the flight, priced in USD.' );

/*
 * Contact details and a promotion, so the bars above the header have something
 * to show. Every one is a customiser setting: they are business facts that
 * change, and a change to a phone number should not be a deployment.
 *
 * The number is deliberately a documentation-range one. A real number here
 * would be a real phone ringing every time somebody opened the demo.
 */
set_theme_mod( 'tad_phone', '+1 555 0100' );
set_theme_mod( 'tad_phone_hours', '9am - 7pm, seven days' );

/*
 * The line a traveller calls from the other side of the world, which the help
 * centre prints on a card of its own. Documentation range again, and for a
 * sharper reason than the sales number: this is the one somebody rings at
 * three in the morning because something has gone wrong.
 *
 * No office address is set. The card prints one when there is one, and this
 * edition's entity has not been named - an address invented for a real client
 * is worse than a card with no address on it.
 */
set_theme_mod( 'tad_phone_emergency', '+1 555 0111' );
/*
 * No support URL, so the Support link does not render.
 *
 * It pointed at the privacy policy, which is WordPress's own draft and returns
 * 404 - a visible link to a missing page. There is no support page because the
 * legal and support copy has to come from the client's counsel, and pointing
 * the link somewhere that merely resolves would hide that rather than show it.
 */
set_theme_mod( 'tad_support_url', '' );
set_theme_mod( 'tad_promo_message', 'Book by 30 November and hold your place with a USD $200 deposit.' );
set_theme_mod( 'tad_promo_url', (string) get_post_type_archive_link( 'tad_deal' ) );

$hero_id = tad_placeholder_attachment( 'hero' );

if ( $hero_id ) {
	$hero_url  = (string) wp_get_attachment_image_url( $hero_id, 'full' );
	$hero_meta = (array) wp_get_attachment_metadata( $hero_id );

	set_theme_mod( 'header_image', $hero_url );
	set_theme_mod(
		'header_image_data',
		(object) array(
			'attachment_id' => $hero_id,
			'url'           => $hero_url,
			'thumbnail_url' => $hero_url,
			// Read from the file, not assumed: the hero is a photograph now,
			// and a wrong height here makes the browser reserve the wrong space.
			'width'         => (int) ( $hero_meta['width'] ?? 2000 ),
			'height'        => (int) ( $hero_meta['height'] ?? 1100 ),
		)
	);
}

/* ------------------------------------------------------------- menus */

/**
 * The same URL on the Vietnamese side of the site.
 *
 * Polylang serves Vietnamese under a `/vi` prefix, and a menu item is stored as
 * a literal URL rather than as a reference, so a Vietnamese menu pointing at
 * English URLs would quietly throw the visitor back to the English site.
 *
 * @param string $url An English-side URL.
 */
function tad_vi_url( string $url ): string {
	$home = untrailingslashit( home_url() );

	return str_starts_with( $url, $home ) ? $home . '/vi' . substr( $url, strlen( $home ) ) : $url;
}

$archive   = (string) get_post_type_archive_link( 'tad_deal' );
$term_link = static function ( string $slug ) use ( $term_ids ): string {
	$link = get_term_link( $term_ids[ $slug ] ?? 0, 'tad_destination' );

	return is_wp_error( $link ) ? '' : (string) $link;
};

$menus = array(
	'primary' => array(
		'en' => array(
			'name'  => 'Primary',
			'items' => array(
				array( 'All deals', $archive ),
				array( 'Asia', $term_link( 'asia' ) ),
				array( 'Europe', $term_link( 'europe' ) ),
				array( 'Africa', $term_link( 'africa' ) ),
				array( 'South America', $term_link( 'south-america' ) ),
			),
		),
		'vi' => array(
			'name'  => 'Primary (Tiếng Việt)',
			'items' => array(
				array( 'Tất cả ưu đãi', tad_vi_url( $archive ) ),
				array( 'Châu Á', tad_vi_url( $term_link( 'asia' ) ) ),
				array( 'Châu Âu', tad_vi_url( $term_link( 'europe' ) ) ),
				array( 'Châu Phi', tad_vi_url( $term_link( 'africa' ) ) ),
				array( 'Nam Mỹ', tad_vi_url( $term_link( 'south-america' ) ) ),
			),
		),
	),
	'footer'  => array(
		'en' => array(
			'name'  => 'Footer',
			'items' => array(
				array( 'All deals', $archive ),
				array( 'Asia', $term_link( 'asia' ) ),
				array( 'Europe', $term_link( 'europe' ) ),
			),
		),
		'vi' => array(
			'name'  => 'Footer (Tiếng Việt)',
			'items' => array(
				array( 'Tất cả ưu đãi', tad_vi_url( $archive ) ),
				array( 'Châu Á', tad_vi_url( $term_link( 'asia' ) ) ),
				array( 'Châu Âu', tad_vi_url( $term_link( 'europe' ) ) ),
			),
		),
	),
);

$locations       = get_theme_mod( 'nav_menu_locations', array() );
$polylang        = get_option( 'polylang' );
$has_polylang    = is_array( $polylang );
$polylang_menus  = $has_polylang && isset( $polylang['nav_menus'] ) ? (array) $polylang['nav_menus'] : array();
$stylesheet      = get_stylesheet();

foreach ( $menus as $location => $per_language ) {
	foreach ( $per_language as $language => $menu ) {
		$existing = wp_get_nav_menu_object( $menu['name'] );
		$menu_id  = $existing ? (int) $existing->term_id : (int) wp_create_nav_menu( $menu['name'] );

		if ( ! $menu_id || is_wp_error( $menu_id ) ) {
			continue;
		}

		// Clear and rebuild, so a re-run does not stack duplicates.
		foreach ( wp_get_nav_menu_items( $menu_id ) ?: array() as $item ) {
			wp_delete_post( (int) $item->ID, true );
		}

		foreach ( $menu['items'] as list( $title, $url ) ) {
			if ( '' === $url ) {
				continue;
			}

			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'  => $title,
					'menu-item-url'    => $url,
					'menu-item-status' => 'publish',
				)
			);
		}

		if ( 'en' === $language ) {
			$locations[ $location ] = $menu_id;
		}

		/*
		 * Polylang keeps its own map of location to menu per language, and it
		 * is the one the front end reads. Without this the theme_mod above is
		 * set, `has_nav_menu()` is true in WP-CLI, and the navigation still
		 * renders as nothing on every page - which is exactly what happened.
		 */
		$polylang_menus[ $stylesheet ][ $location ][ $language ] = $menu_id;
	}
}

set_theme_mod( 'nav_menu_locations', $locations );

if ( $has_polylang ) {
	$polylang['nav_menus'] = $polylang_menus;
	update_option( 'polylang', $polylang );
}

/* ------------------------------------------------------------ report */

WP_CLI::success(
	sprintf(
		'Editorial content applied to %d deals, plus one unsynced preview. %d system-authored deals illustrated.',
		$decorated,
		$illustrated
	)
);

if ( $missing ) {
	WP_CLI::warning( 'No synced deal found for: ' . implode( ', ', $missing ) );
	WP_CLI::log( 'Run the commerce push first: TAD_SYNC_SECRET=... node commerce/push.mjs --reconcile' );
}

/*
 * The stale fixture is a backdated sync timestamp, and the hourly reconcile
 * overwrites it the next time it runs - correctly, because that is what a
 * working sync does. Saying so is the difference between a fixture that
 * quietly expires within the hour and one whose lifetime is understood.
 */
$cron_runs = ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON;

if ( $stale_fixture && $cron_runs && wp_next_scheduled( 'tad_reconcile_event' ) ) {
	WP_CLI::warning(
		sprintf(
			'The stale-price fixture will be overwritten by the reconcile in %s.',
			human_time_diff( time(), (int) wp_next_scheduled( 'tad_reconcile_event' ) )
		)
	);
	/*
	 * Deleting the event does not help: the theme reschedules it on `init`, so
	 * it is back on the next request. `DISABLE_WP_CRON` is the setting that
	 * holds - and it is the wrong trade on a build somebody is reviewing.
	 *
	 * Without the reconcile nothing refreshes the sync timestamps, and the
	 * price-freshness rule hides every price after two hours. A reviewer who
	 * opens the site the next morning finds a catalogue with no prices at all,
	 * which looks like a broken build rather than a demonstrated rule.
	 *
	 * So: leave the reconcile running, and re-run this script when the stale
	 * state is the thing being shown.
	 */
	WP_CLI::log( 'Re-run this script to restore it. Turning the reconcile off instead would stale the whole catalogue.' );
}

/* ------------------------------------------------------- policy pages */

/*
 * The pages a booking flow is obliged to link to: terms, privacy, refunds,
 * complaints. Brought over from the client's own site by
 * `scripts/fetch-legacy-pages.mjs` so a review sees a complete site rather than
 * a footer of dead links, and so the checkout can be tested with the documents
 * it has to show actually present.
 *
 * These are the client's Australian words on a build for that client. They are
 * wrong for this edition in ways nobody can see by reading them - Australian
 * consumer guarantees on a site quoting USD - so every one is flagged demo and
 * the handover says so twice. Counsel writes the real ones before anything
 * sells.
 *
 * Nothing is invented here. If the fetch has not been run there are no pages,
 * which is the honest state of a build with no legal copy.
 */
/*
 * WordPress's own sample content, which has been live on this build since the
 * install: "Hello world!" published at /hello-world/, a post nobody wrote on a
 * site with no blog. It is not in our sitemap, which is why it went unnoticed
 * for a fortnight, and it is reachable by anybody who guesses the address or
 * follows a feed.
 *
 * Trashed rather than deleted, because a seeder that erases posts by id is a
 * seeder that erases the wrong post on somebody else's install one day. Only
 * the untouched originals go: anything edited has a writer, and a writer's
 * work is not this script's to throw away.
 */
foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $tad_stock => $tad_stock_type ) {
	$tad_default = get_page_by_path( $tad_stock, OBJECT, $tad_stock_type );

	if ( $tad_default instanceof WP_Post && 'trash' !== $tad_default->post_status && ! get_post_meta( $tad_default->ID, TAD_SEED_FLAG, true ) ) {
		wp_trash_post( $tad_default->ID );
		WP_CLI::log( sprintf( 'Trashed WordPress stock content: %s.', $tad_stock ) );
	}
}

$tad_pages_dir = ( getenv( 'TAD_PAGES_DIR' ) ?: getcwd() . '/output/legacy/pages' );
$tad_pages     = glob( $tad_pages_dir . '/*.json' ) ?: array();
$tad_page_ids  = array();

foreach ( $tad_pages as $tad_file ) {
	$tad_page = json_decode( (string) file_get_contents( $tad_file ), true );

	if ( ! is_array( $tad_page ) || empty( $tad_page['slug'] ) || empty( $tad_page['html'] ) ) {
		continue;
	}

	$tad_existing = get_page_by_path( $tad_page['slug'] );

	$tad_page_id = $tad_existing
		? (int) $tad_existing->ID
		: wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_name'   => $tad_page['slug'],
				'post_title'  => $tad_page['title'],
			)
		);

	if ( ! $tad_page_id || is_wp_error( $tad_page_id ) ) {
		continue;
	}

	wp_update_post(
		array(
			'ID'           => $tad_page_id,
			'post_status'  => 'publish',
			'post_title'   => $tad_page['title'],
			'post_content' => wp_kses_post( (string) $tad_page['html'] ),
		)
	);

	update_post_meta( $tad_page_id, TAD_SEED_FLAG, 1 );
	$tad_page_ids[ $tad_page['slug'] ] = $tad_page_id;
}

/* ------------------------------------------ app, and the client's credentials */

/*
 * The app stores and the accreditation number.
 *
 * The client's own, reproduced rather than invented. The number is real and so
 * are the memberships; what nobody has confirmed is whether an Australian
 * accreditation covers the entity selling this edition in USD, which is the
 * same open question the Australian policy pages carry.
 *
 * Settings, so a build for a client with no app renders no column instead of
 * two badges pointing nowhere.
 */
set_theme_mod( 'tad_app_ios', 'https://apps.apple.com/au/app/tripadeal/id1550615510' );
set_theme_mod( 'tad_app_android', 'https://play.google.com/store/apps/details?id=com.tadapp' );
set_theme_mod( 'tad_iata_number', '02366523' );

/* ------------------------------------------------------ social channels */

/*
 * The brand's own accounts. Theme mods rather than constants, because an
 * account is a thing that changes hands and a URL in a template is a URL
 * somebody has to deploy to correct. The footer renders only the ones set, so
 * a client with no YouTube gets two icons rather than a broken third.
 */
foreach (
	array(
		'facebook'  => 'https://www.facebook.com/tripadeal',
		'instagram' => 'https://www.instagram.com/tripadeal',
		'youtube'   => 'https://www.youtube.com/tripadeal',
	) as $tad_channel => $tad_url
) {
	set_theme_mod( 'tad_social_' . $tad_channel, $tad_url );
}

/* --------------------------------------------- newsletter band picture */

/*
 * A photograph for the band above the footer. The client's own, already in the
 * library because it is a deal's hero: a beach, because the band's job is to
 * be the last warm thing on the page before the legal type starts.
 *
 * Set as a theme mod rather than hard-coded into the template, so changing it
 * is a customiser field and not a deploy.
 */
$tad_band_deal = get_page_by_path( 'phuket-seven-nights-on-kata-beach-room-only', OBJECT, 'tad_deal' );

if ( ! $tad_band_deal instanceof WP_Post ) {
	$tad_band_deal = get_page_by_path( 'maldives-five-nights-in-an-overwater-villa', OBJECT, 'tad_deal' );
}

if ( $tad_band_deal instanceof WP_Post ) {
	$tad_band_id = (int) get_post_thumbnail_id( $tad_band_deal );

	if ( $tad_band_id ) {
		set_theme_mod( 'tad_subscribe_image', $tad_band_id );
	}
}

/* ------------------------------------------------------ reviews index */

/*
 * The page behind "View all reviews".
 *
 * A page rather than a post-type archive, and the reviews keep no URLs of their
 * own. A single post-trip survey is four sentences about a hotel breakfast;
 * six thousand of them as separate pages is six thousand thin documents
 * competing with the deals they are about. They belong in a list and on the
 * trip they describe, which is where they are.
 *
 * Created rather than fetched: this page has no counterpart on the client's
 * site to copy, because theirs sends readers to the rating provider instead.
 */
$tad_reviews_page = get_page_by_path( 'reviews' );
$tad_reviews_id   = $tad_reviews_page instanceof WP_Post
	? $tad_reviews_page->ID
	: wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_name'   => 'reviews',
			'post_title'  => 'Traveller reviews',
			'post_status' => 'publish',
		)
	);

if ( $tad_reviews_id && ! is_wp_error( $tad_reviews_id ) ) {
	wp_update_post(
		array(
			'ID'          => $tad_reviews_id,
			'post_status' => 'publish',
			'post_title'  => 'Traveller reviews',
		)
	);

	update_post_meta( (int) $tad_reviews_id, '_wp_page_template', 'page-reviews.php' );
	update_post_meta( (int) $tad_reviews_id, TAD_SEED_FLAG, 1 );

	WP_CLI::log( sprintf( 'Reviews index at %s', get_permalink( (int) $tad_reviews_id ) ) );
}

if ( $tad_page_ids ) {
	/*
	 * Two menus, because they are two different promises. The legal row is what
	 * the law expects at the foot of every page; the support links are what a
	 * traveller with a question is looking for.
	 */
	$tad_menus = array(
		'legal'  => array(
			'name'  => 'Legal',
			'items' => array( 'booking-conditions', 'refund-policy', 'privacy-policy', 'terms-of-use' ),
		),
		'footer' => array(
			'name'  => 'Help',
			'items' => array( 'contact-us', 'complaints', 'flight-policy', 'travel-insurance' ),
		),
	);

	$tad_locations  = get_theme_mod( 'nav_menu_locations', array() );
	$tad_polylang   = get_option( 'polylang' );
	$tad_pll_menus  = is_array( $tad_polylang ) && isset( $tad_polylang['nav_menus'] ) ? (array) $tad_polylang['nav_menus'] : array();
	$tad_stylesheet = get_stylesheet();

	foreach ( $tad_menus as $tad_location => $tad_menu ) {
		$tad_menu_object = wp_get_nav_menu_object( $tad_menu['name'] );
		$tad_menu_id     = $tad_menu_object ? (int) $tad_menu_object->term_id : (int) wp_create_nav_menu( $tad_menu['name'] );

		if ( ! $tad_menu_id || is_wp_error( $tad_menu_id ) ) {
			continue;
		}

		// Rebuilt rather than appended, so re-running does not stack duplicates.
		foreach ( (array) wp_get_nav_menu_items( $tad_menu_id ) as $tad_item ) {
			wp_delete_post( (int) $tad_item->ID, true );
		}

		foreach ( $tad_menu['items'] as $tad_slug ) {
			if ( empty( $tad_page_ids[ $tad_slug ] ) ) {
				continue;
			}

			wp_update_nav_menu_item(
				$tad_menu_id,
				0,
				array(
					'menu-item-object-id' => $tad_page_ids[ $tad_slug ],
					'menu-item-object'    => 'page',
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
				)
			);
		}

		$tad_locations[ $tad_location ] = $tad_menu_id;

		/*
		 * Polylang keeps its own map of location to menu per language, and it is
		 * the one the front end reads. The theme mod alone leaves the footer
		 * rendering nothing while WP-CLI insists the location is filled - which
		 * is exactly what happened the first time these menus were assigned.
		 *
		 * The same menu serves both languages, because these pages are English
		 * and there is one of each. Pointing Vietnamese at a menu of nothing
		 * would be worse than pointing it at the documents it will be given
		 * translations of.
		 */
		foreach ( array( 'en', 'vi' ) as $tad_language ) {
			$tad_pll_menus[ $tad_stylesheet ][ $tad_location ][ $tad_language ] = $tad_menu_id;
		}
	}

	set_theme_mod( 'nav_menu_locations', $tad_locations );

	if ( is_array( $tad_polylang ) ) {
		$tad_polylang['nav_menus'] = $tad_pll_menus;
		update_option( 'polylang', $tad_polylang );
	}

	/*
	 * The Support link in the header, which has been empty since the first build
	 * because it had nowhere honest to point. It has somewhere now.
	 *
	 * The help centre, where there is one, and the contact page otherwise. On
	 * the client's own site those are two pages: contact us is a phone number
	 * and an address, support is the knowledge base and the enquiry form, and
	 * every link in this build that asks for it - the header, the FAQ block,
	 * the fallback for a departure nobody can book - wants the second.
	 */
	foreach ( array( 'support', 'contact-us' ) as $tad_support_slug ) {
		if ( ! empty( $tad_page_ids[ $tad_support_slug ] ) ) {
			set_theme_mod( 'tad_support_url', (string) get_permalink( $tad_page_ids[ $tad_support_slug ] ) );

			break;
		}
	}

	WP_CLI::log( sprintf( 'Policy pages: %d published, footer and legal menus rebuilt.', count( $tad_page_ids ) ) );
} else {
	WP_CLI::warning( 'No policy pages found. Run scripts/fetch-legacy-pages.mjs first; the footer keeps its dead links until you do.' );
}

/* ------------------------------------------------------------- offers */

/*
 * Four running campaigns, so the Offers menu has something to be about.
 *
 * Each points at a slice of the catalogue with a real filter, so clicking one
 * lands on deals that exist rather than on an empty archive - which is the
 * failure mode of every merchandising layer built before the stock it
 * merchandises.
 *
 * End dates are relative to the day this runs. A fixture with a date typed into
 * it expires, and then demonstrates the wrong thing.
 */
$tad_offers = array(
	array(
		'title'  => 'Bucket List Sale',
		'badge'  => 'Sitewide',
		'days'   => 18,
		'target' => '',
		'pitch'  => 'Save up to USD $500 per booking on every deal on the site. Minimum spend USD $700.',
		'terms'  => "Applies to new bookings only, made during the sale period, on a minimum spend of USD \$700 per booking.\n\nThe discount is applied per booking rather than per traveller, and cannot be combined with any other offer. It does not apply to deposits, amendment fees, or anything bought after the booking is confirmed.\n\nIf a booking is cancelled the discount is not refundable as cash and is not reinstated on a rebooking.",
	),
	array(
		'title'  => 'Alaska Flash Sale',
		'badge'  => 'Flash sale',
		'days'   => 4,
		'target' => 'destination=alaska',
		'pitch'  => 'USD $200 per person off selected Alaska sailings. Four days only.',
		'terms'  => "Applies to the Alaska deals listed during the sale period, on the twin share fare, for travel on departures shown as available at the time of booking.\n\nOne discount per person. Not combinable with other offers.\n\nSeats at the discounted fare are limited and may sell out before the sale ends.",
	),
	array(
		'title'  => 'Cruise Only Fares',
		'badge'  => 'New',
		'days'   => 30,
		'target' => 'type=cruise&package=cruise-only',
		'pitch'  => 'Already have your flights? Book the ship on its own, from any port we sail from.',
		'terms'  => "A cruise only fare covers the sailing, meals in the main dining rooms, and port charges.\n\nIt does not include flights, transfers, travel insurance, shore excursions, or anything bought onboard.\n\nGetting yourself to the ship on time is your responsibility. We recommend arriving in the departure port the day before it sails.",
	),
	array(
		/*
		 * Pinned: this one gets its own place in the menu bar rather than
		 * sitting in the Offers drawer with the rest. The original does the
		 * same with whatever the year's big push is, and the difference is a
		 * tick box rather than a template.
		 */
		'title'  => 'Rugby League Las Vegas',
		'badge'  => 'Event',
		'days'   => 120,
		'pinned' => 1,
		'menu'   => 'NRL Vegas',
		'cta'    => 'Rugby League Packages',
		'art'    => 'nrlvegas',
		'target' => 'destination=united-states',
		'pitch'  => 'Action-packed exclusive NRL travel packages.',
		'terms'  => "Packages cover flights, accommodation for the nights shown, and a ticket to the fixture named on your booking.

Match tickets are allocated by the organiser and seats are not chosen by us. A fixture moved or cancelled by the organiser is their decision, not ours: we will rebook the travel where we can, and the ticket is refunded under the organiser's terms rather than ours.

You must be 21 or over to stay at most of the hotels used.",
	),
	array(
		/*
		 * The offer behind the "Trip Only" badge in the Tours menu. The menu
		 * reads the badge and the explainer link off this record rather than
		 * carrying its own, so both stop when the campaign does.
		 */
		'title'  => 'Land Tour Only',
		'badge'  => 'New',
		'days'   => 45,
		'target' => 'type=tour&package=tour-only',
		'cta'    => 'See land tours',
		'pitch'  => 'Flights or no flights? Your choice. Book the touring on its own and fly your own way.',
		'terms'  => "A land only fare covers the touring, the accommodation and the meals listed on the deal, from the first day of the itinerary to the last.

It does not include international or domestic flights, airport transfers, or travel insurance.

Arriving in the starting city in time for day one is your responsibility. We recommend flying in the day before, and the deal page names the hotel if you want to book that night through us.",
	),
	array(
		'title'  => 'Last Call for Summer',
		'badge'  => 'Ending soon',
		'days'   => 2,
		'target' => 'destination=europe',
		'pitch'  => 'European departures still open for this season. Book before the dates are gone.',
		'terms'  => "Applies to the European deals listed during the sale period, subject to availability at the time of booking.\n\nAvailability here is genuine and limited: when a departure sells out it is removed from the site rather than left showing.",
	),
	array(
		/*
		 * The offer that gets a row of its own on the cruise page.
		 *
		 * `row` names the section it appears in rather than being derived from
		 * the target: the target is one cruise line, the row belongs to the
		 * whole cruise page, and a template working "cruise" out of
		 * "royal-caribbean" would be guessing at taxonomy.
		 *
		 * Royal Caribbean because the catalogue actually sells it - the ships
		 * are in the seed and the sailings are real records. An offer naming a
		 * line we do not carry would render an empty row, which is the one
		 * thing a promotion must never do.
		 */
		'title'  => '1 Million Points Giveaway',
		'badge'  => '1 Million PTS Giveaway',
		'days'   => 60,
		'target' => 'line=royal-caribbean',
		'row'    => 'cruise',
		'cta'    => 'Learn more',
		'pitch'  => 'Book a Royal Caribbean cruise to enter',
		'terms'  => "Every Royal Caribbean sailing booked and paid for during the promotion period is entered once, whichever deal it was booked from.\n\nOne entry per booking, not per traveller. A booking cancelled before travel is withdrawn from the draw.\n\nThe prize is one million Qantas Points credited to a single Frequent Flyer account. The winner is drawn after the promotion closes and contacted on the details held against their booking.",
	),
);

/*
 * Artwork borrowed from the images already in the library. A campaign with no
 * picture is not broken - the tile falls back to a flat panel - but four of them
 * in a row would look like a page that failed to load.
 */
$tad_offer_images = get_posts(
	array(
		'post_type'      => 'attachment',
		'posts_per_page' => count( $tad_offers ),
		'post_status'    => 'inherit',
		'fields'         => 'ids',
		'meta_key'       => TAD_SEED_FLAG,
		'orderby'        => 'rand',
	)
);

$tad_made = 0;

foreach ( $tad_offers as $tad_index => $tad_offer ) {
	$tad_existing = get_posts(
		array(
			'post_type'      => 'tad_campaign',
			'posts_per_page' => 1,
			'post_status'    => 'any',
			'fields'         => 'ids',
			'title'          => $tad_offer['title'],
		)
	);

	$tad_offer_id = $tad_existing
		? (int) $tad_existing[0]
		: wp_insert_post(
			array(
				'post_type'   => 'tad_campaign',
				'post_status' => 'publish',
				'post_title'  => $tad_offer['title'],
			)
		);

	if ( ! $tad_offer_id || is_wp_error( $tad_offer_id ) ) {
		continue;
	}

	wp_update_post(
		array(
			'ID'           => $tad_offer_id,
			'post_status'  => 'publish',
			'post_excerpt' => $tad_offer['pitch'],
			'post_content' => $tad_offer['terms'],
		)
	);

	update_post_meta( $tad_offer_id, TAD_SEED_FLAG, 1 );
	update_post_meta( $tad_offer_id, '_tad_campaign_badge', $tad_offer['badge'] );
	update_post_meta( $tad_offer_id, '_tad_campaign_ends', gmdate( 'Y-m-d', $now + $tad_offer['days'] * DAY_IN_SECONDS ) );
	update_post_meta( $tad_offer_id, '_tad_campaign_target', $tad_offer['target'] );

	foreach ( array( 'menu', 'cta', 'row' ) as $tad_extra ) {
		if ( ! empty( $tad_offer[ $tad_extra ] ) ) {
			update_post_meta( $tad_offer_id, '_tad_campaign_' . $tad_extra, $tad_offer[ $tad_extra ] );
		} else {
			delete_post_meta( $tad_offer_id, '_tad_campaign_' . $tad_extra );
		}
	}

	if ( ! empty( $tad_offer['pinned'] ) ) {
		update_post_meta( $tad_offer_id, '_tad_campaign_pinned', 1 );
	} else {
		delete_post_meta( $tad_offer_id, '_tad_campaign_pinned' );
	}

	/*
	 * A picture of what is on sale, taken from a deal the offer actually covers.
	 * The first version of this took a photograph at random from the library and
	 * put the Colosseum on an Alaska sale, which is the kind of detail a reviewer
	 * notices before anything else on the page.
	 */
	$tad_art = 0;

	/*
	 * An offer may name its own artwork, which is what a campaign with a design
	 * behind it does. Only then does it fall back to borrowing from a deal it
	 * covers.
	 */
	if ( ! empty( $tad_offer['art'] ) ) {
		$tad_art = tad_placeholder_attachment( $tad_offer['art'] );
	}

	if ( ! $tad_art && '' !== $tad_offer['target'] ) {
		parse_str( $tad_offer['target'], $tad_asked );

		$tad_tax = array();

		foreach ( $tad_asked as $tad_param => $tad_value ) {
			if ( isset( tad_filters()[ $tad_param ] ) ) {
				$tad_tax[] = array(
					'taxonomy' => tad_filters()[ $tad_param ],
					'field'    => 'slug',
					'terms'    => sanitize_title( (string) $tad_value ),
				);
			}
		}

		$tad_covered = $tad_tax
			? get_posts(
				array(
					'post_type'      => 'tad_deal',
					'posts_per_page' => 1,
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'lang'           => '',
					'meta_key'       => '_thumbnail_id',
					'tax_query'      => $tad_tax,
				)
			)
			: array();

		$tad_art = $tad_covered ? (int) get_post_thumbnail_id( (int) $tad_covered[0] ) : 0;
	}

	if ( ! $tad_art && isset( $tad_offer_images[ $tad_index ] ) ) {
		$tad_art = (int) $tad_offer_images[ $tad_index ];
	}

	if ( $tad_art ) {
		set_post_thumbnail( $tad_offer_id, $tad_art );
	}

	$tad_made++;
}

WP_CLI::log( sprintf( 'Offers: %d running campaigns.', $tad_made ) );


WP_CLI::log( 'Demo content for a review build. Not the client\'s catalogue. Purge with RA_PURGE_DEMO=1.' );
