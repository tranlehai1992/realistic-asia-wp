<?php
/**
 * Destination detail — 1-to-1 architectural parity with realisticasia.com/destinations/{country}:
 *  1. Full-bleed 662px editorial hero with gold CTA + Sample Itineraries ghost link
 *  2. Sticky in-page section anchor bar (Overview | Highlights | Routes | Itineraries | Where to stay | When to go | Travel guide | Q&A)
 *  3. 4-column Quick Glance facts bar (Ideal length, Gateways, Best time, Time zone)
 *  4. Split Overview band (lead + expandable prose + 3 country key stats + stylized country map)
 *  5. 4-column Warm Stone Trust Metrics strip
 *  6. Deep Forest "Best places to visit" band (8 linked ra_city photo cards + expandable remaining places)
 *  7. Ivory "Three ways to see {Country}" Suggested Routes 3-col cards (numbered stops + prefilled proposal + sample itinerary)
 *  8. Ivory "{Country} holiday ideas" Sample Itineraries (inline Length/Style/Place filters + 6 cards + Show 6 more)
 *  9. Warm Stone "Hotels we work with in {Country}" regional hotel showcase (4-col photo grids by region)
 * 10. Ivory "When to go" Regional Monthly Climate Matrix with inline weather SVG icons & legend
 * 11. Deep Forest "Good to know before travelling" interactive 13-chapter Travel Guide book
 * 12. Ivory "Frequently asked questions" 2-tab accordion (For travel partners | Travelling in {Country})
 * 13. Ivory "Our travellers in {Country}" guest photography row + Tripadvisor link
 * 14. Warm Stone "The people planning your clients' journeys" local consultant team strip
 * 15. Deep Forest Closing CTA band (flush into footer)
 *
 * All content is driven by WordPress CPTs and custom meta boxes in inc/fields.php.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_destination_id = (int) get_the_ID();
	$ra_destination    = get_the_title();
	$ra_dest_slug      = (string) get_post_field( 'post_name', $ra_destination_id );
	$ra_norm_slug      = (string) preg_replace( '/-2$/', '', $ra_dest_slug );
	$ra_lang           = ra_current_lang();
	$ra_is_vi          = ( 'vi' === $ra_lang );
	$ra_contact        = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_hotels_url     = ra_get_page_url( 'khach-san', '/khach-san/' );
	$ra_team_url       = ra_get_page_url( 'doi-ngu', '/doi-ngu/' );
	$ra_tour_archive   = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );

	$ra_glance        = ra_destination_glance( $ra_dest_slug, $ra_destination_id );
	$ra_overview_lead = trim( (string) get_post_meta( $ra_destination_id, 'ra_overview_lead', true ) );
	$ra_overview_more = trim( (string) get_post_meta( $ra_destination_id, 'ra_overview_more', true ) );
	$ra_map_image     = (int) get_post_meta( $ra_destination_id, 'ra_map_image', true );
	$ra_dest_stats    = ra_get_group( 'ra_dest_stats', $ra_destination_id );
	$ra_cities        = ra_query_cities_for_destination( $ra_destination_id, $ra_lang );
	$ra_highlights    = ra_get_group( 'ra_highlights', $ra_destination_id );
	$ra_routes        = ra_get_group( 'ra_routes', $ra_destination_id );
	$ra_hotels_flat   = ra_get_group( 'ra_hotels', $ra_destination_id );
	$ra_climate_intro = trim( (string) get_post_meta( $ra_destination_id, 'ra_climate_intro', true ) );
	$ra_weather       = ra_get_group( 'ra_weather', $ra_destination_id );
	$ra_guide         = ra_get_group( 'ra_travel_guide', $ra_destination_id );
	$ra_faqs          = ra_get_group( 'ra_faq', $ra_destination_id );
	$ra_gallery       = ra_get_group( 'ra_gallery', $ra_destination_id );
	$ra_tripadvisor   = trim( (string) get_post_meta( $ra_destination_id, 'ra_tripadvisor_url', true ) );
	$ra_team          = ra_get_group( 'ra_dest_team', $ra_destination_id );

	// Query up to 36 matching tours for interactive Search / Length / Style / Includes filter + Show 6 more.
	$ra_related_tours = ra_query_tours_for_destination( $ra_destination_id, $ra_lang, 36 );
	$ra_tour_posts    = $ra_related_tours->posts;
	$ra_total_tours   = (int) $ra_related_tours->found_posts;

	// Build filter options from returned tours using real relational ra_city_ids + destination cities.
	$ra_city_by_id = array();
	foreach ( $ra_cities as $ra_c ) {
		$ra_city_by_id[ (int) $ra_c->ID ] = array(
			'slug' => (string) preg_replace( '/-en$/', '', (string) $ra_c->post_name ),
			'name' => trim( (string) $ra_c->post_title ),
		);
	}

	$ra_style_counts  = array();
	$ra_style_labels  = array();
	$ra_place_counts  = array();
	$ra_place_labels  = array();
	$ra_len_counts    = array(
		'up-to-9' => 0,
		'10-14'   => 0,
		'15-plus' => 0,
	);
	$ra_tour_meta_map = array();
	foreach ( $ra_tour_posts as $ra_tp ) {
		$ra_tid  = (int) $ra_tp->ID;
		$ra_days = (int) get_post_meta( $ra_tid, 'ra_duration_days', true );
		$ra_bucket = ( $ra_days > 0 && $ra_days <= 9 ) ? 'up-to-9' : ( $ra_days <= 14 ? '10-14' : '15-plus' );
		if ( isset( $ra_len_counts[ $ra_bucket ] ) ) {
			++$ra_len_counts[ $ra_bucket ];
		}

		$ra_tstyle = get_the_terms( $ra_tid, 'ra_travel_style' );
		$ra_sslugs = array();
		if ( is_array( $ra_tstyle ) ) {
			foreach ( $ra_tstyle as $ra_st ) {
				$ra_sn                      = (string) preg_replace( '/-(en|vi)$/', '', (string) $ra_st->slug );
				$ra_sslugs[]                = $ra_sn;
				$ra_style_counts[ $ra_sn ]  = ( $ra_style_counts[ $ra_sn ] ?? 0 ) + 1;
				$ra_style_labels[ $ra_sn ]  = ra_translate_style_name( $ra_sn, $ra_st->name );
			}
		}

		$ra_matched_places = array();
		$ra_place_names    = array();
		$ra_cids           = get_post_meta( $ra_tid, 'ra_city_ids', true );
		if ( is_array( $ra_cids ) && ! empty( $ra_cids ) ) {
			foreach ( $ra_cids as $ra_cid ) {
				$ra_cid_int = (int) $ra_cid;
				$ra_cinfo   = $ra_city_by_id[ $ra_cid_int ] ?? null;
				if ( ! $ra_cinfo && function_exists( 'pll_get_post' ) ) {
					$ra_lc = (int) pll_get_post( $ra_cid_int, $ra_lang );
					if ( $ra_lc && isset( $ra_city_by_id[ $ra_lc ] ) ) {
						$ra_cinfo = $ra_city_by_id[ $ra_lc ];
					}
				}
				if ( $ra_cinfo && '' !== $ra_cinfo['slug'] && ! isset( $ra_matched_places[ $ra_cinfo['slug'] ] ) ) {
					$ra_matched_places[ $ra_cinfo['slug'] ] = true;
					$ra_place_names[]                       = $ra_cinfo['name'];
					$ra_place_counts[ $ra_cinfo['slug'] ]   = ( $ra_place_counts[ $ra_cinfo['slug'] ] ?? 0 ) + 1;
					$ra_place_labels[ $ra_cinfo['slug'] ]   = $ra_cinfo['name'];
				}
			}
		}
		if ( empty( $ra_matched_places ) ) {
			$ra_haystack = mb_strtolower( $ra_tp->post_title . ' ' . wp_strip_all_tags( (string) $ra_tp->post_excerpt ), 'UTF-8' );
			foreach ( array_slice( $ra_cities, 0, 18 ) as $ra_c ) {
				$ra_cname = (string) $ra_c->post_title;
				$ra_cslug = (string) preg_replace( '/-en$/', '', (string) $ra_c->post_name );
				if ( '' !== $ra_cname && false !== mb_strpos( $ra_haystack, mb_strtolower( $ra_cname, 'UTF-8' ) ) ) {
					$ra_matched_places[ $ra_cslug ] = true;
					$ra_place_names[]               = $ra_cname;
					$ra_place_counts[ $ra_cslug ]   = ( $ra_place_counts[ $ra_cslug ] ?? 0 ) + 1;
					$ra_place_labels[ $ra_cslug ]   = $ra_cname;
				}
			}
		}

		$ra_search_blob = mb_strtolower(
			trim( $ra_tp->post_title . ' ' . wp_strip_all_tags( (string) $ra_tp->post_excerpt ) . ' ' . implode( ' ', $ra_place_names ) ),
			'UTF-8'
		);
		$ra_tour_meta_map[ $ra_tid ] = array(
			'days'   => $ra_days,
			'bucket' => $ra_bucket,
			'styles' => implode( ',', array_values( array_unique( $ra_sslugs ) ) ),
			'places' => implode( ',', array_keys( $ra_matched_places ) ),
			'search' => $ra_search_blob,
		);
	}
	arsort( $ra_style_counts );
	$ra_style_options = array();
	foreach ( $ra_style_counts as $ra_sk => $ra_sc ) {
		$ra_style_options[ $ra_sk ] = $ra_style_labels[ $ra_sk ] . ' (' . $ra_sc . ')';
	}
	arsort( $ra_place_counts );
	$ra_place_options = array();
	foreach ( array_slice( $ra_place_counts, 0, 28, true ) as $ra_pk => $ra_pc ) {
		$ra_place_options[ $ra_pk ] = $ra_place_labels[ $ra_pk ] . ' (' . $ra_pc . ')';
	}

	// Group contracted partner hotels by region preserving order.
	$ra_hotel_regions = array();
	foreach ( $ra_hotels_flat as $ra_h ) {
		$ra_reg = trim( (string) ( $ra_h['region'] ?? '' ) );
		if ( '' === $ra_reg ) {
			$ra_reg = $ra_destination;
		}
		$ra_hotel_regions[ $ra_reg ][] = $ra_h;
	}

	// Split FAQs into Partner vs Traveller tabs if partner items exist.
	$ra_partner_faqs   = array();
	$ra_traveller_faqs = array();
	foreach ( $ra_faqs as $ra_f ) {
		if ( 'partner' === ( $ra_f['group'] ?? '' ) ) {
			$ra_partner_faqs[] = $ra_f;
		} else {
			$ra_traveller_faqs[] = $ra_f;
		}
	}
	$ra_has_faq_tabs = ! empty( $ra_partner_faqs ) && ! empty( $ra_traveller_faqs );

	// Fallback secondary overview photo if no stylized country map is assigned.
	$ra_overview_img = $ra_map_image;
	$ra_is_map_img   = $ra_map_image > 0;
	if ( ! $ra_overview_img && ! empty( $ra_tour_posts ) ) {
		foreach ( $ra_tour_posts as $ra_tp ) {
			$tid = (int) get_post_thumbnail_id( $ra_tp->ID );
			if ( $tid && $tid !== (int) get_post_thumbnail_id( $ra_destination_id ) ) {
				$ra_overview_img = $tid;
				break;
			}
		}
	}

	// Trust metrics tailored for Vietnam licence parity on Vietnam page.
	$ra_trust_args = array();
	if ( in_array( $ra_norm_slug, array( 'vietnam', 'viet-nam' ), true ) ) {
		$ra_trust_args['metrics'] = array(
			array(
				'figure' => __( '15 năm', 'realistic-asia' ),
				'label'  => __( 'Thiết kế hành trình tại Việt Nam', 'realistic-asia' ),
			),
			array(
				'figure' => '01-1665/2022',
				'label'  => __( 'Giấy phép Kinh doanh Dịch vụ Lữ hành Quốc tế (CDLQGVN-GP LHQT)', 'realistic-asia' ),
			),
			array(
				'figure' => __( '4 văn phòng', 'realistic-asia' ),
				'label'  => __( 'Đội ngũ trực thuộc tại Việt Nam, Thái Lan, Campuchia và Lào', 'realistic-asia' ),
			),
			array(
				'figure' => '24/7',
				'label'  => __( 'Hỗ trợ tại điểm đến xuyên suốt chuyến đi của khách', 'realistic-asia' ),
			),
		);
	}

	$ra_raw_content = trim( (string) get_the_content() );
	$ra_hero_lead   = has_excerpt()
		? wp_trim_words( get_the_excerpt(), 30 )
		: __( 'Hành trình thiết kế riêng cho đối tác lữ hành và khách hàng — lên kế hoạch và vận hành trực tiếp bởi đội ngũ bản địa của chúng tôi.', 'realistic-asia' );

	$ra_has_places = ! empty( $ra_cities ) || ! empty( $ra_highlights );
	$ra_month_labels = $ra_is_vi
		? array( 'Th 1', 'Th 2', 'Th 3', 'Th 4', 'Th 5', 'Th 6', 'Th 7', 'Th 8', 'Th 9', 'Th 10', 'Th 11', 'Th 12' )
		: array( 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' );
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="dst-hero">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="dst-hero__media" aria-hidden="true">
					<?php ra_hero_thumbnail(); ?>
				</div>
			<?php endif; ?>
			<div class="container dst-hero__inner">
				<p class="eyebrow eyebrow--gold dst-hero__kicker"><?php esc_html_e( 'Cẩm nang điểm đến', 'realistic-asia' ); ?></p>
				<h1 class="dst-hero__title"><?php echo esc_html( $ra_destination ); ?></h1>
				<p class="dst-hero__lead"><?php echo esc_html( $ra_hero_lead ); ?></p>
				<div class="dst-hero__actions">
					<a class="button button--gold" href="<?php echo esc_url( add_query_arg( 'diem-den', $ra_destination, $ra_contact ) ); ?>">
						<?php
						printf(
							/* translators: %s: destination name. */
							esc_html__( 'Thiết kế hành trình %s', 'realistic-asia' ),
							esc_html( $ra_destination )
						);
						?>
					</a>
					<?php if ( ! empty( $ra_tour_posts ) ) : ?>
						<a class="hero__ghost-link" href="#itineraries">
							<?php esc_html_e( 'Hành trình mẫu', 'realistic-asia' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</header>

		<nav class="anchor-bar" aria-label="<?php esc_attr_e( 'Mục lục trang điểm đến', 'realistic-asia' ); ?>">
			<div class="container anchor-bar__inner">
				<a href="#overview"><?php esc_html_e( 'Tổng quan', 'realistic-asia' ); ?></a>
				<?php if ( $ra_has_places ) : ?>
					<a href="#highlights"><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></a>
				<?php endif; ?>
				<?php if ( ! empty( $ra_routes ) ) : ?>
					<a href="#routes"><?php esc_html_e( 'Tuyến gợi ý', 'realistic-asia' ); ?></a>
				<?php endif; ?>
				<?php if ( ! empty( $ra_tour_posts ) ) : ?>
					<a href="#itineraries"><?php esc_html_e( 'Hành trình mẫu', 'realistic-asia' ); ?></a>
				<?php endif; ?>
				<?php if ( ! empty( $ra_hotel_regions ) ) : ?>
					<a href="#where-to-stay"><?php esc_html_e( 'Nơi lưu trú', 'realistic-asia' ); ?></a>
				<?php endif; ?>
				<?php if ( ! empty( $ra_weather ) ) : ?>
					<a href="#when-to-go"><?php esc_html_e( 'Thời tiết', 'realistic-asia' ); ?></a>
				<?php endif; ?>
				<?php if ( ! empty( $ra_guide ) ) : ?>
					<a href="#travel-guide"><?php esc_html_e( 'Cẩm nang', 'realistic-asia' ); ?></a>
				<?php endif; ?>
				<?php if ( ! empty( $ra_faqs ) ) : ?>
					<a href="#faq"><?php esc_html_e( 'Hỏi đáp', 'realistic-asia' ); ?></a>
				<?php endif; ?>
			</div>
		</nav>

		<section class="glance-strip" aria-label="<?php esc_attr_e( 'Thông tin nhanh', 'realistic-asia' ); ?>">
			<div class="container">
				<div class="glance-strip__grid">
					<?php foreach ( $ra_glance as $ra_g ) : ?>
						<div class="glance-strip__item">
							<p class="glance-strip__label"><?php echo esc_html( $ra_g['label'] ); ?></p>
							<p class="glance-strip__value"><?php echo esc_html( $ra_g['value'] ); ?></p>
							<p class="glance-strip__note"><?php echo esc_html( $ra_g['note'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="overview" class="band band--ivory dst-overview">
			<div class="container">
				<div class="dst-overview__grid<?php echo $ra_overview_img ? '' : ' dst-overview__grid--single'; ?>">
					<div class="dst-overview__copy">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Tổng quan', 'realistic-asia' ); ?></p>
						<h2>
							<?php
							printf(
								/* translators: %s: destination name. */
								esc_html__( 'Khám phá %s', 'realistic-asia' ),
								esc_html( $ra_destination )
							);
							?>
						</h2>

						<?php if ( '' !== $ra_overview_lead ) : ?>
							<div class="prose dst-overview__prose">
								<p class="dst-overview__lead"><?php echo esc_html( $ra_overview_lead ); ?></p>
								<?php if ( '' !== $ra_overview_more ) : ?>
									<details class="dst-guide-drawer">
										<summary class="editorial-link dst-guide-drawer__toggle">
											<?php
											printf(
												/* translators: %s: destination name. */
												esc_html__( 'Tìm hiểu thêm về %s', 'realistic-asia' ),
												esc_html( $ra_destination )
											);
											?>
										</summary>
										<div class="dst-guide-drawer__body prose">
											<?php echo wp_kses_post( wpautop( $ra_overview_more ) ); ?>
										</div>
									</details>
								<?php endif; ?>
							</div>
						<?php elseif ( '' !== $ra_raw_content ) : ?>
							<div class="prose dst-overview__prose">
								<?php
								$ra_plain_words = str_word_count( wp_strip_all_tags( $ra_raw_content ) );
								if ( $ra_plain_words > 240 ) {
									$ra_paragraphs = preg_split( '/<\/p>/i', apply_filters( 'the_content', $ra_raw_content ) );
									$ra_intro_html = '';
									$ra_rest_html  = '';
									$ra_p_count    = 0;
									foreach ( (array) $ra_paragraphs as $ra_chunk ) {
										$ra_trim = trim( $ra_chunk );
										if ( '' === $ra_trim ) {
											continue;
										}
										$ra_piece = $ra_trim . '</p>';
										if ( $ra_p_count < 2 && false === stripos( $ra_trim, '<h2' ) ) {
											$ra_intro_html .= $ra_piece;
											++$ra_p_count;
										} else {
											$ra_rest_html .= $ra_piece;
										}
									}
									echo wp_kses_post( '' !== $ra_intro_html ? $ra_intro_html : wpautop( wp_trim_words( wp_strip_all_tags( $ra_raw_content ), 110 ) ) );
									if ( '' !== trim( wp_strip_all_tags( $ra_rest_html ) ) ) :
										?>
										<details class="dst-guide-drawer">
											<summary class="editorial-link dst-guide-drawer__toggle">
												<?php esc_html_e( 'Đọc cẩm nang chi tiết điểm đến', 'realistic-asia' ); ?>
											</summary>
											<div class="dst-guide-drawer__body prose">
												<?php echo wp_kses_post( $ra_rest_html ); ?>
											</div>
										</details>
										<?php
									endif;
								} else {
									the_content();
								}
								?>
							</div>
						<?php endif; ?>

						<?php if ( ! empty( $ra_dest_stats ) ) : ?>
							<dl class="dst-stats-row">
								<?php foreach ( $ra_dest_stats as $ra_st ) : ?>
									<div class="dst-stats-row__item">
										<dt><?php echo esc_html( (string) ( $ra_st['label'] ?? '' ) ); ?></dt>
										<dd><?php echo esc_html( (string) ( $ra_st['num'] ?? '' ) ); ?></dd>
									</div>
								<?php endforeach; ?>
							</dl>
						<?php endif; ?>
					</div>

					<?php if ( $ra_overview_img ) : ?>
						<figure class="dst-overview__media<?php echo $ra_is_map_img ? ' dst-overview__media--map' : ''; ?>">
							<?php ra_image( $ra_overview_img, 'ra-hero' ); ?>
						</figure>
					<?php endif; ?>
				</div>
			</div>
		</section>

		<?php get_template_part( 'template-parts/global/trust-metrics', null, $ra_trust_args ); ?>

		<?php if ( ! empty( $ra_cities ) ) : ?>
			<?php
			$ra_top_cities  = array_slice( $ra_cities, 0, 8 );
			$ra_more_cities = array_slice( $ra_cities, 8 );
			$ra_fallback_id = (int) get_post_thumbnail_id( $ra_destination_id );
			?>
			<section id="highlights" class="band band--forest band--pat-lattice dst-places">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Những điểm đến không thể bỏ lỡ', 'realistic-asia' ); ?></h2>
					</header>

					<div class="dst-places-grid">
						<?php foreach ( $ra_top_cities as $ra_city ) : ?>
							<?php
							$ra_cid   = (int) $ra_city->ID;
							$ra_ctid  = (int) get_post_thumbnail_id( $ra_cid ) ?: $ra_fallback_id;
							$ra_cname = get_the_title( $ra_cid );
							?>
							<a class="dst-place-card" href="<?php echo esc_url( (string) get_permalink( $ra_cid ) ); ?>">
								<span class="dst-place-card__media">
									<?php if ( $ra_ctid ) : ?>
										<?php ra_image( $ra_ctid, 'ra-card' ); ?>
									<?php endif; ?>
								</span>
								<span class="dst-place-card__label"><?php echo esc_html( $ra_cname ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>

					<?php if ( ! empty( $ra_more_cities ) ) : ?>
						<div class="dst-places-more" data-dst-more-places>
							<div class="dst-places-more__panel" id="dst-more-places-panel" hidden>
								<ul class="dst-places-more__list">
									<?php foreach ( $ra_more_cities as $ra_mc ) : ?>
										<li>
											<a href="<?php echo esc_url( (string) get_permalink( $ra_mc->ID ) ); ?>">
												<?php echo esc_html( get_the_title( $ra_mc->ID ) ); ?>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
							<p class="dst-places-more__cta">
								<button
									type="button"
									class="button button--outline-light"
									data-toggle-target="dst-more-places-panel"
									data-label-closed="<?php echo esc_attr( sprintf( __( 'Xem thêm %1$d địa danh tại %2$s', 'realistic-asia' ), count( $ra_more_cities ), $ra_destination ) ); ?>"
									data-label-open="<?php echo esc_attr__( 'Thu gọn danh sách địa danh', 'realistic-asia' ); ?>"
									aria-expanded="false"
									aria-controls="dst-more-places-panel"
								>
									<?php
									printf(
										/* translators: 1: number of places, 2: destination name. */
										esc_html__( 'Xem thêm %1$d địa danh tại %2$s', 'realistic-asia' ),
										count( $ra_more_cities ),
										esc_html( $ra_destination )
									);
									?>
								</button>
							</p>
						</div>
					<?php endif; ?>
				</div>
			</section>
		<?php elseif ( ! empty( $ra_highlights ) ) : ?>
			<section id="highlights" class="band band--forest band--pat-lattice">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Những điểm đến không thể bỏ lỡ', 'realistic-asia' ); ?></h2>
					</header>
					<div class="dst-highlights-grid">
						<?php foreach ( $ra_highlights as $ra_idx => $ra_item ) : ?>
							<div class="dst-highlight-item">
								<span class="dst-highlight-item__num"><?php echo esc_html( sprintf( '%02d', $ra_idx + 1 ) ); ?></span>
								<h3><?php echo esc_html( $ra_item['title'] ?? '' ); ?></h3>
								<?php if ( ! empty( $ra_item['text'] ) ) : ?>
									<p><?php echo esc_html( $ra_item['text'] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_routes ) ) : ?>
			<section id="routes" class="band band--ivory dst-routes">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Tuyến hành trình gợi ý', 'realistic-asia' ); ?></p>
						<h2>
							<?php
							printf(
								/* translators: %s: destination name. */
								esc_html__( 'Ba cách khám phá %s', 'realistic-asia' ),
								esc_html( $ra_destination )
							);
							?>
						</h2>
						<p class="lead">
							<?php esc_html_e( 'Những cấu trúc hành trình đã được kiểm chứng qua hàng nghìn chuyến đi. Chia sẻ thời gian, sở thích và ngân sách của khách hàng, chúng tôi sẽ tinh chỉnh từng chi tiết cho bạn.', 'realistic-asia' ); ?>
						</p>
					</header>

					<div class="dst-routes-grid">
						<?php foreach ( $ra_routes as $ra_rt ) : ?>
							<?php
							$ra_r_title   = trim( (string) ( $ra_rt['title'] ?? '' ) );
							$ra_r_days    = trim( (string) ( $ra_rt['days'] ?? '' ) );
							$ra_r_text    = trim( (string) ( $ra_rt['text'] ?? '' ) );
							$ra_r_img     = (int) ( $ra_rt['image'] ?? 0 );
							$ra_r_stops   = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\|/', (string) ( $ra_rt['stops'] ?? '' ) ) ) ) );
							$ra_r_tour_id = (int) ( $ra_rt['tour_id'] ?? 0 );
							$ra_r_tour    = $ra_r_tour_id && 'publish' === get_post_status( $ra_r_tour_id ) ? (string) get_permalink( $ra_r_tour_id ) : '';
							$ra_r_note    = $ra_r_title . ( '' !== $ra_r_days ? ', ' . $ra_r_days : '' ) . ( ! empty( $ra_r_stops ) ? ': ' . implode( ' – ', $ra_r_stops ) : '' );
							$ra_r_enquiry = add_query_arg(
								array(
									'diem-den' => $ra_destination,
									'ghi-chu'  => $ra_r_note,
								),
								$ra_contact
							);
							?>
							<article class="dst-route-card">
								<div class="dst-route-card__media">
									<?php if ( $ra_r_img ) : ?>
										<?php ra_image( $ra_r_img, 'ra-card' ); ?>
									<?php endif; ?>
									<?php if ( '' !== $ra_r_days ) : ?>
										<span class="dst-route-card__days"><?php echo esc_html( $ra_r_days ); ?></span>
									<?php endif; ?>
								</div>
								<div class="dst-route-card__body">
									<h3 class="dst-route-card__title"><?php echo esc_html( $ra_r_title ); ?></h3>
									<?php if ( '' !== $ra_r_text ) : ?>
										<p class="dst-route-card__text"><?php echo esc_html( $ra_r_text ); ?></p>
									<?php endif; ?>

									<?php if ( ! empty( $ra_r_stops ) ) : ?>
										<ol class="dst-route-card__stops">
											<?php foreach ( $ra_r_stops as $ra_si => $ra_stop ) : ?>
												<li>
													<span class="dst-route-card__num"><?php echo esc_html( sprintf( '%02d', $ra_si + 1 ) ); ?></span>
													<span><?php echo esc_html( $ra_stop ); ?></span>
												</li>
											<?php endforeach; ?>
										</ol>
									<?php endif; ?>

									<div class="dst-route-card__actions">
										<a class="editorial-link" href="<?php echo esc_url( $ra_r_enquiry ); ?>">
											<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
										</a>
										<?php if ( '' !== $ra_r_tour ) : ?>
											<a class="dst-card-ask" href="<?php echo esc_url( $ra_r_tour ); ?>">
												<?php esc_html_e( 'Xem lịch trình mẫu', 'realistic-asia' ); ?>
											</a>
										<?php endif; ?>
									</div>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_tour_posts ) ) : ?>
			<section id="itineraries" class="band band--ivory dst-ideas" data-dst-ideas>
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Hành trình mẫu', 'realistic-asia' ); ?></p>
						<h2>
							<?php
							printf(
								/* translators: %s: destination name. */
								esc_html__( 'Gợi ý hành trình tại %s', 'realistic-asia' ),
								esc_html( $ra_destination )
							);
							?>
						</h2>
						<p class="lead">
							<?php esc_html_e( 'Điểm khởi đầu cho hành trình của khách hàng. Mọi chương trình đều có thể tinh chỉnh linh hoạt theo sở thích, nhịp đi và ngân sách, kèm bảng giá đối tác trong bản đề xuất riêng.', 'realistic-asia' ); ?>
						</p>
					</header>

					<div class="filter-strip filter-strip--4" role="region" aria-label="<?php esc_attr_e( 'Lọc hành trình mẫu', 'realistic-asia' ); ?>">
						<label class="filter-strip__search">
							<span class="screen-reader-text"><?php esc_html_e( 'Tìm kiếm hành trình', 'realistic-asia' ); ?></span>
							<?php echo ra_icon( 'search', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
							<input type="search" data-dst-filter="q" placeholder="<?php esc_attr_e( 'Tìm theo tên hoặc điểm dừng', 'realistic-asia' ); ?>">
						</label>

						<label class="filter-strip__select">
							<span class="filter-strip__label"><?php esc_html_e( 'Thời lượng', 'realistic-asia' ); ?></span>
							<select data-dst-filter="length">
								<option value=""><?php esc_html_e( 'Mọi thời lượng', 'realistic-asia' ); ?></option>
								<?php if ( $ra_len_counts['up-to-9'] > 0 ) : ?>
									<option value="up-to-9"><?php echo esc_html( __( 'Đến 9 ngày', 'realistic-asia' ) . ' (' . $ra_len_counts['up-to-9'] . ')' ); ?></option>
								<?php endif; ?>
								<?php if ( $ra_len_counts['10-14'] > 0 ) : ?>
									<option value="10-14"><?php echo esc_html( __( '10–14 ngày', 'realistic-asia' ) . ' (' . $ra_len_counts['10-14'] . ')' ); ?></option>
								<?php endif; ?>
								<?php if ( $ra_len_counts['15-plus'] > 0 ) : ?>
									<option value="15-plus"><?php echo esc_html( __( 'Từ 15 ngày', 'realistic-asia' ) . ' (' . $ra_len_counts['15-plus'] . ')' ); ?></option>
								<?php endif; ?>
							</select>
						</label>

						<label class="filter-strip__select">
							<span class="filter-strip__label"><?php esc_html_e( 'Phong cách', 'realistic-asia' ); ?></span>
							<select data-dst-filter="style">
								<option value=""><?php esc_html_e( 'Mọi phong cách', 'realistic-asia' ); ?></option>
								<?php foreach ( $ra_style_options as $ra_sk => $ra_sl ) : ?>
									<option value="<?php echo esc_attr( $ra_sk ); ?>"><?php echo esc_html( $ra_sl ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>

						<label class="filter-strip__select">
							<span class="filter-strip__label"><?php esc_html_e( 'Điểm dừng', 'realistic-asia' ); ?></span>
							<select data-dst-filter="place">
								<option value=""><?php esc_html_e( 'Mọi địa danh', 'realistic-asia' ); ?></option>
								<?php foreach ( $ra_place_options as $ra_pk => $ra_pl ) : ?>
									<option value="<?php echo esc_attr( $ra_pk ); ?>"><?php echo esc_html( $ra_pl ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>

						<div class="filter-strip__count" data-dst-count data-total="<?php echo esc_attr( (string) $ra_total_tours ); ?>" role="status">
							<strong data-dst-count-num><?php echo esc_html( (string) $ra_total_tours ); ?></strong>
							<span><?php esc_html_e( 'hành trình', 'realistic-asia' ); ?></span>
						</div>
					</div>

					<p class="filter-strip__reset" data-dst-reset-wrap hidden>
						<button type="button" class="editorial-link" data-dst-reset style="background:none;border-top:0;border-left:0;border-right:0;cursor:pointer;">
							<?php esc_html_e( 'Xóa bộ lọc', 'realistic-asia' ); ?>
						</button>
					</p>

					<div class="grid grid--3 grid--editorial" data-dst-tour-grid>
						<?php
						foreach ( $ra_tour_posts as $ra_tidx => $ra_tp ) :
							$post = $ra_tp;
							setup_postdata( $post );
							$ra_tm = $ra_tour_meta_map[ $ra_tp->ID ] ?? array(
								'bucket' => '10-14',
								'styles' => '',
								'places' => '',
								'search' => '',
							);
							?>
							<div
								class="dst-tour-slot"
								data-dst-tour
								data-length="<?php echo esc_attr( $ra_tm['bucket'] ); ?>"
								data-styles="<?php echo esc_attr( $ra_tm['styles'] ); ?>"
								data-places="<?php echo esc_attr( $ra_tm['places'] ); ?>"
								data-search="<?php echo esc_attr( $ra_tm['search'] ); ?>"
								<?php echo $ra_tidx >= 6 ? ' hidden' : ''; ?>
							>
								<?php get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h3' ) ); ?>
							</div>
							<?php
						endforeach;
						wp_reset_postdata();
						?>
					</div>

					<div class="empty-state" data-dst-empty hidden>
						<p class="empty-state__title"><?php esc_html_e( 'Không có kết quả phù hợp', 'realistic-asia' ); ?></p>
						<p><?php esc_html_e( 'Thử bỏ bớt bộ lọc, hoặc cho chúng tôi biết mong muốn của bạn.', 'realistic-asia' ); ?></p>
					</div>

					<div class="dst-ideas__footer">
						<?php if ( count( $ra_tour_posts ) > 6 ) : ?>
							<button type="button" class="button button--dark" data-dst-show-more>
								<?php esc_html_e( 'Xem thêm 6 hành trình', 'realistic-asia' ); ?>
							</button>
						<?php endif; ?>
						<?php if ( $ra_tour_archive ) : ?>
							<a class="button button--outline" href="<?php echo esc_url( add_query_arg( 'diem-den', rawurlencode( $ra_dest_slug ), $ra_tour_archive ) ); ?>">
								<?php
								printf(
									/* translators: 1: total number of tours, 2: destination name. */
									esc_html__( 'Xem tất cả %1$d hành trình %2$s', 'realistic-asia' ),
									$ra_total_tours,
									esc_html( $ra_destination )
								);
								?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_hotel_regions ) ) : ?>
			<section id="where-to-stay" class="band band--stone band--pat-rings dst-stays">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Nơi lưu trú', 'realistic-asia' ); ?></p>
						<h2>
							<?php
							printf(
								/* translators: %s: destination name. */
								esc_html__( 'Khách sạn đối tác tại %s', 'realistic-asia' ),
								esc_html( $ra_destination )
							);
							?>
						</h2>
						<p class="lead">
							<?php esc_html_e( 'Tuyển chọn tiêu biểu từ hệ thống khách sạn, khu nghỉ dưỡng và du thuyền hợp đồng trực tiếp — được kiểm định thực tế về cá tính kiến trúc và chất lượng dịch vụ.', 'realistic-asia' ); ?>
						</p>
					</header>

					<?php foreach ( $ra_hotel_regions as $ra_reg_name => $ra_reg_hotels ) : ?>
						<div class="dst-stay-region">
							<h3 class="dst-stay-region__title"><?php echo esc_html( $ra_reg_name ); ?></h3>
							<div class="dst-stay-grid">
								<?php foreach ( $ra_reg_hotels as $ra_hotel ) : ?>
									<?php
									$ra_hname = trim( (string) ( $ra_hotel['name'] ?? '' ) );
									$ra_hloc  = trim( (string) ( $ra_hotel['location'] ?? '' ) );
									$ra_himg  = (int) ( $ra_hotel['image'] ?? 0 );
									$ra_hlink = add_query_arg(
										array(
											'nhu-cau'  => 'hotels',
											'diem-den' => $ra_destination,
											'ghi-chu'  => $ra_hname . ( '' !== $ra_hloc ? ' (' . $ra_hloc . ')' : '' ),
										),
										$ra_contact
									);
									?>
									<a class="dst-stay-card" href="<?php echo esc_url( $ra_hlink ); ?>">
										<span class="dst-stay-card__media">
											<?php if ( $ra_himg ) : ?>
												<?php ra_image( $ra_himg, 'ra-card' ); ?>
											<?php endif; ?>
										</span>
										<strong class="dst-stay-card__name"><?php echo esc_html( $ra_hname ); ?></strong>
										<?php if ( '' !== $ra_hloc ) : ?>
											<small class="dst-stay-card__loc"><?php echo esc_html( $ra_hloc ); ?></small>
										<?php endif; ?>
									</a>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>

					<p class="band__center-cta">
						<a class="button button--dark" href="<?php echo esc_url( $ra_hotels_url ); ?>">
							<?php
							printf(
								/* translators: %s: destination name. */
								esc_html__( 'Xem bộ sưu tập khách sạn %s', 'realistic-asia' ),
								esc_html( $ra_destination )
							);
							?>
						</a>
					</p>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_weather ) ) : ?>
			<?php $ra_legend = ra_weather_legend(); ?>
			<section id="when-to-go" class="band band--ivory dst-weather">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Khí hậu', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Thời điểm lý tưởng', 'realistic-asia' ); ?></h2>
						<?php if ( '' !== $ra_climate_intro ) : ?>
							<p class="lead"><?php echo esc_html( $ra_climate_intro ); ?></p>
						<?php endif; ?>
					</header>

					<div class="dst-weather-wrap">
						<table class="dst-weather-table">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Khu vực', 'realistic-asia' ); ?></th>
									<?php foreach ( $ra_month_labels as $ra_ml ) : ?>
										<th scope="col"><?php echo esc_html( $ra_ml ); ?></th>
									<?php endforeach; ?>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $ra_weather as $ra_wrow ) : ?>
									<?php
									$ra_wreg   = trim( (string) ( $ra_wrow['region'] ?? '' ) );
									$ra_wcodes = array_map( 'absint', explode( ',', (string) ( $ra_wrow['months'] ?? '' ) ) );
									?>
									<tr>
										<th scope="row"><?php echo esc_html( $ra_wreg ); ?></th>
										<?php for ( $ra_m = 0; $ra_m < 12; $ra_m++ ) : ?>
											<?php
											$ra_code  = $ra_wcodes[ $ra_m ] ?? 1;
											$ra_label = $ra_legend[ $ra_code ] ?? '';
											?>
											<td title="<?php echo esc_attr( $ra_label ); ?>">
												<?php echo ra_weather_icon_svg( $ra_code ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
												<span class="screen-reader-text"><?php echo esc_html( $ra_label ); ?></span>
											</td>
										<?php endfor; ?>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

					<ul class="dst-weather-legend">
						<?php foreach ( $ra_legend as $ra_lcode => $ra_ltext ) : ?>
							<li>
								<?php echo ra_weather_icon_svg( $ra_lcode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
								<span><?php echo esc_html( $ra_ltext ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_guide ) ) : ?>
			<section id="travel-guide" class="band band--forest band--pat-scales dst-guide-book">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Cẩm nang du lịch', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Những điều cần biết trước chuyến đi', 'realistic-asia' ); ?></h2>
						<p class="lead">
							<?php
							printf(
								/* translators: 1: destination name, 2: chapter count. */
								esc_html__( 'Cẩm nang thực tế tại %1$s gồm %2$d chương ngắn gọn — chọn nhanh từng mục hoặc lật qua từng chương.', 'realistic-asia' ),
								esc_html( $ra_destination ),
								count( $ra_guide )
							);
							?>
						</p>
					</header>

					<div class="dst-book" data-dst-book>
						<div class="dst-book__toc" role="tablist" aria-label="<?php esc_attr_e( 'Mục lục cẩm nang', 'realistic-asia' ); ?>">
							<div class="dst-book__cover-head">
								<p class="dst-book__brand">Realistic Asia · <?php esc_html_e( 'Cẩm nang', 'realistic-asia' ); ?></p>
								<h3><?php echo esc_html( $ra_destination ); ?></h3>
								<p class="dst-book__sub"><?php esc_html_e( 'Ghi chú thực tế từ đội ngũ bản địa, sẵn sàng chia sẻ tới khách hàng trước ngày khởi hành.', 'realistic-asia' ); ?></p>
							</div>
							<ol class="dst-book__chapters">
								<?php foreach ( $ra_guide as $ra_gi => $ra_ch ) : ?>
									<li>
										<button
											type="button"
											role="tab"
											class="dst-book__tab<?php echo 0 === $ra_gi ? ' is-active' : ''; ?>"
											aria-selected="<?php echo 0 === $ra_gi ? 'true' : 'false'; ?>"
											aria-controls="dst-chapter-<?php echo esc_attr( (string) $ra_gi ); ?>"
											data-book-tab="<?php echo esc_attr( (string) $ra_gi ); ?>"
										>
											<span class="dst-book__num"><?php echo esc_html( sprintf( '%02d', $ra_gi + 1 ) ); ?></span>
											<span class="dst-book__ctitle"><?php echo esc_html( (string) ( $ra_ch['title'] ?? '' ) ); ?></span>
										</button>
									</li>
								<?php endforeach; ?>
							</ol>
						</div>

						<div class="dst-book__reader">
							<?php foreach ( $ra_guide as $ra_gi => $ra_ch ) : ?>
								<article
									id="dst-chapter-<?php echo esc_attr( (string) $ra_gi ); ?>"
									class="dst-book__panel<?php echo 0 === $ra_gi ? ' is-active' : ''; ?>"
									role="tabpanel"
									data-book-panel="<?php echo esc_attr( (string) $ra_gi ); ?>"
									<?php echo 0 === $ra_gi ? '' : ' hidden'; ?>
								>
									<p class="dst-book__kicker">
										<?php
										printf(
											/* translators: 1: chapter number, 2: total chapters. */
											esc_html__( 'Chương %1$02d / %2$02d', 'realistic-asia' ),
											$ra_gi + 1,
											count( $ra_guide )
										);
										?>
									</p>
									<h3 class="dst-book__heading"><?php echo esc_html( (string) ( $ra_ch['title'] ?? '' ) ); ?></h3>
									<div class="dst-book__body prose">
										<?php echo wp_kses_post( (string) ( $ra_ch['body'] ?? '' ) ); ?>
									</div>
								</article>
							<?php endforeach; ?>

							<div class="dst-book__nav">
								<button type="button" class="dst-book__btn" data-book-prev disabled>
									&larr; <?php esc_html_e( 'Chương trước', 'realistic-asia' ); ?>
								</button>
								<span class="dst-book__counter" data-book-counter>01 / <?php echo esc_html( sprintf( '%02d', count( $ra_guide ) ) ); ?></span>
								<button type="button" class="dst-book__btn" data-book-next<?php echo count( $ra_guide ) <= 1 ? ' disabled' : ''; ?>>
									<?php esc_html_e( 'Chương tiếp theo', 'realistic-asia' ); ?> &rarr;
								</button>
							</div>
						</div>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_faqs ) ) : ?>
			<section id="faq" class="band band--ivory dst-faq-sec" data-dst-faq>
				<div class="container container--narrow">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Hỏi đáp', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Câu hỏi thường gặp', 'realistic-asia' ); ?></h2>
					</header>

					<?php if ( $ra_has_faq_tabs ) : ?>
						<div class="dst-faq-tabs" role="tablist">
							<button type="button" role="tab" class="dst-faq-tab is-active" aria-selected="true" data-faq-tab="partner">
								<?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?>
								<span class="dst-faq-tab__count"><?php echo esc_html( (string) count( $ra_partner_faqs ) ); ?></span>
							</button>
							<button type="button" role="tab" class="dst-faq-tab" aria-selected="false" data-faq-tab="traveller">
								<?php
								printf(
									/* translators: %s: destination name. */
									esc_html__( 'Du lịch tại %s', 'realistic-asia' ),
									esc_html( $ra_destination )
								);
								?>
								<span class="dst-faq-tab__count"><?php echo esc_html( (string) count( $ra_traveller_faqs ) ); ?></span>
							</button>
						</div>

						<div class="faq__list" data-faq-panel="partner">
							<?php foreach ( $ra_partner_faqs as $ra_fi => $ra_item ) : ?>
								<details class="faq__item"<?php echo 0 === $ra_fi ? ' open' : ''; ?>>
									<summary class="faq__question"><?php echo esc_html( (string) ( $ra_item['question'] ?? '' ) ); ?></summary>
									<div class="faq__answer prose"><?php echo wp_kses_post( (string) ( $ra_item['answer'] ?? '' ) ); ?></div>
								</details>
							<?php endforeach; ?>
						</div>

						<div class="faq__list" data-faq-panel="traveller" hidden>
							<?php foreach ( $ra_traveller_faqs as $ra_fi => $ra_item ) : ?>
								<details class="faq__item"<?php echo 0 === $ra_fi ? ' open' : ''; ?>>
									<summary class="faq__question"><?php echo esc_html( (string) ( $ra_item['question'] ?? '' ) ); ?></summary>
									<div class="faq__answer prose"><?php echo wp_kses_post( (string) ( $ra_item['answer'] ?? '' ) ); ?></div>
								</details>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<div class="faq__list">
							<?php foreach ( $ra_faqs as $ra_fi => $ra_item ) : ?>
								<details class="faq__item"<?php echo 0 === $ra_fi ? ' open' : ''; ?>>
									<summary class="faq__question"><?php echo esc_html( (string) ( $ra_item['question'] ?? '' ) ); ?></summary>
									<div class="faq__answer prose"><?php echo wp_kses_post( (string) ( $ra_item['answer'] ?? '' ) ); ?></div>
								</details>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_gallery ) ) : ?>
			<section class="band band--ivory dst-guests">
				<div class="container">
					<div class="dst-guests__head">
						<div>
							<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Từ những du khách đã đi cùng chúng tôi', 'realistic-asia' ); ?></p>
							<h2>
								<?php
								printf(
									/* translators: %s: destination name. */
									esc_html__( 'Du khách của chúng tôi tại %s', 'realistic-asia' ),
									esc_html( $ra_destination )
								);
								?>
							</h2>
						</div>
						<?php if ( '' !== $ra_tripadvisor ) : ?>
							<a class="editorial-link" href="<?php echo esc_url( $ra_tripadvisor ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Đọc đánh giá trên Tripadvisor', 'realistic-asia' ); ?>
							</a>
						<?php endif; ?>
					</div>

					<div class="dst-guests-grid">
						<?php foreach ( array_slice( $ra_gallery, 0, 3 ) as $ra_gitem ) : ?>
							<?php
							$ra_gid  = (int) ( $ra_gitem['image'] ?? 0 );
							$ra_gcap = trim( (string) ( $ra_gitem['caption'] ?? '' ) );
							if ( ! $ra_gid ) {
								continue;
							}
							?>
							<figure class="dst-guest-card">
								<span class="dst-guest-card__media">
									<?php ra_image( $ra_gid, 'ra-card' ); ?>
								</span>
								<?php if ( '' !== $ra_gcap ) : ?>
									<figcaption class="dst-guest-card__cap"><?php echo esc_html( $ra_gcap ); ?></figcaption>
								<?php endif; ?>
							</figure>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $ra_team ) ) : ?>
			<section class="band band--stone dst-team">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink">
							<?php
							printf(
								/* translators: %s: destination name. */
								esc_html__( 'Đội ngũ của chúng tôi tại %s', 'realistic-asia' ),
								esc_html( $ra_destination )
							);
							?>
						</p>
						<h2><?php esc_html_e( 'Những chuyên gia thiết kế hành trình cho khách hàng của bạn', 'realistic-asia' ); ?></h2>
						<p class="lead">
							<?php esc_html_e( 'Đội ngũ tư vấn và điều hành trực tiếp tại Hà Nội am hiểu sâu sắc từng điểm đến, đồng hành cùng bạn từ bản phác thảo đầu tiên cho đến khi khách trở về.', 'realistic-asia' ); ?>
						</p>
					</header>

					<div class="dst-team-grid">
						<?php foreach ( $ra_team as $ra_member ) : ?>
							<?php
							$ra_mname = trim( (string) ( $ra_member['name'] ?? '' ) );
							$ra_mrole = trim( (string) ( $ra_member['role'] ?? '' ) );
							$ra_mimg  = (int) ( $ra_member['image'] ?? 0 );
							?>
							<article class="dst-team-card">
								<span class="dst-team-card__media">
									<?php if ( $ra_mimg ) : ?>
										<?php ra_image( $ra_mimg, 'ra-card' ); ?>
									<?php endif; ?>
								</span>
								<strong class="dst-team-card__name"><?php echo esc_html( $ra_mname ); ?></strong>
								<?php if ( '' !== $ra_mrole ) : ?>
									<small class="dst-team-card__role"><?php echo esc_html( $ra_mrole ); ?></small>
								<?php endif; ?>
							</article>
						<?php endforeach; ?>
					</div>

					<p class="band__center-cta">
						<a class="editorial-link" href="<?php echo esc_url( $ra_team_url ); ?>">
							<?php esc_html_e( 'Gặp gỡ toàn bộ đội ngũ', 'realistic-asia' ); ?>
						</a>
					</p>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'title'           => sprintf(
					/* translators: %s: destination name. */
					__( 'Đang lên kế hoạch hành trình %s cho khách hàng?', 'realistic-asia' ),
					$ra_destination
				),
				'primary_label'   => __( 'Bắt đầu yêu cầu tư vấn', 'realistic-asia' ),
				'primary_url'     => add_query_arg( 'diem-den', $ra_destination, $ra_contact ),
				'secondary_label' => 'request@realisticasia.com',
				'secondary_url'   => 'mailto:request@realisticasia.com',
				'phone'           => '+84 977 860 338',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
