<?php
/**
 * Template Name: Dịch vụ & Hành trình thiết kế riêng (Service / Tailor-Made FIT)
 *
 * 1-to-1 architectural parity with realisticasia.com/tailor-made-tours and
 * /services/{private-group-travel, educational-school-trips, concierge-support}:
 *  1. Full-bleed Hero (SERVICES / PORTFOLIO, H1, lead, Send a brief + How it works)
 *  2. 4-column Quick Glance Strip (service-specific metrics, directly below hero)
 *  3. 2-column Asymmetric "WHAT WE HANDLE" split (left intro + "WELL SUITED TO" chips,
 *     right 2×3 numbered editorial ledger 01..06 with vertical & horizontal hairlines)
 *  4. Warm Stone "HOW IT WORKS" (#how-it-works) with arches motif, left header, and
 *     4 numbered steps with circular badges (1..4)
 *  5. 2-column Asymmetric "QUESTIONS FROM PARTNERS" split (left "Good to know" + email,
 *     right 4-item native accordion)
 *  6. Deep Forest "Have a client in mind?" CTA (Send a brief + email + phone + rule)
 *  7. Ivory "Other services" 5-column 4:3 photo strip (excluding current service), flush to footer
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id = (int) get_the_ID();
	$ra_lang    = ra_current_lang();
	$ra_is_vi   = ( 'vi' === $ra_lang );
	$ra_slug    = (string) get_post_field( 'post_name', $ra_page_id );
	$ra_title   = get_the_title();
	$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_tours   = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );
	$ra_hero_id = (int) get_post_thumbnail_id( $ra_page_id ) ?: ra_get_home_hero_image_id();

	$ra_service_key = 'fit';
	if ( false !== strpos( $ra_slug, 'group' ) || false !== strpos( $ra_slug, 'nhom' ) ) {
		$ra_service_key = 'group';
	} elseif ( false !== strpos( $ra_slug, 'edu' ) || false !== strpos( $ra_slug, 'school' ) || false !== strpos( $ra_slug, 'giao-duc' ) ) {
		$ra_service_key = 'edu';
	} elseif ( false !== strpos( $ra_slug, 'concierge' ) || false !== strpos( $ra_slug, 'cham-soc' ) || false !== strpos( $ra_slug, 'dieu-hanh' ) ) {
		$ra_service_key = 'concierge';
	}

	$ra_profile    = ra_service_editorial_profile( $ra_service_key, $ra_lang );
	$ra_brief_url  = add_query_arg( 'nhu-cau', $ra_profile['intent'], $ra_contact );
	$ra_lead       = has_excerpt() ? get_the_excerpt() : (string) $ra_profile['lead'];
	$ra_glance     = (array) $ra_profile['glance'];
	$ra_suited     = (array) $ra_profile['suited'];
	$ra_handles    = (array) $ra_profile['handles'];
	$ra_steps      = (array) $ra_profile['steps'];
	$ra_faqs_meta  = ra_get_group( 'ra_faq', $ra_page_id );
	$ra_faqs       = ! empty( $ra_faqs_meta ) ? $ra_faqs_meta : (array) $ra_profile['faqs'];

	// Helper to build Travel Style term URL preserving /en/ prefix.
	$ra_style_card = static function ( string $slug, string $label ) use ( $ra_lang, $ra_tours ): array {
		$term = get_term_by( 'slug', $slug, 'ra_travel_style' );
		$img  = ( $term && ! is_wp_error( $term ) ) ? ra_travel_style_image_id( (int) $term->term_id ) : 0;
		$url  = $ra_tours;
		if ( $term && ! is_wp_error( $term ) ) {
			$tmp = get_term_link( $term );
			if ( ! is_wp_error( $tmp ) ) {
				$url = (string) $tmp;
				if ( 'en' === $ra_lang && false === strpos( (string) wp_parse_url( $url, PHP_URL_PATH ), '/en/' ) ) {
					$url = home_url( '/en/' . ltrim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' ) );
				}
			}
		}
		return array(
			'title' => $label,
			'url'   => $url,
			'img'   => $img,
		);
	};

	$ra_page_card = static function ( string $canonical_slug, string $fallback_path, string $label ): array {
		$pid = ra_get_translated_page_id( $canonical_slug );
		$img = $pid ? (int) get_post_thumbnail_id( $pid ) : 0;
		return array(
			'title' => $label,
			'url'   => ra_get_page_url( $canonical_slug, $fallback_path ),
			'img'   => $img,
		);
	};

	$ra_all_portfolio = array(
		'fit'       => $ra_page_card(
			'hanh-trinh-thiet-ke-rieng',
			'/hanh-trinh-thiet-ke-rieng/',
			$ra_is_vi ? 'Hành trình thiết kế riêng' : 'Tailor-Made FIT'
		),
		'luxury'    => $ra_style_card(
			'luxury',
			$ra_is_vi ? 'Sang trọng & Thượng lưu' : 'Luxury & High-End'
		),
		'group'     => $ra_page_card(
			'du-lich-nhom-rieng',
			'/du-lich-nhom-rieng/',
			$ra_is_vi ? 'Du lịch nhóm riêng' : 'Private Groups'
		),
		'mice'      => $ra_style_card(
			'mice',
			'MICE'
		),
		'edu'       => $ra_page_card(
			'hanh-trinh-giao-duc',
			'/hanh-trinh-giao-duc/',
			$ra_is_vi ? 'Giáo dục & Học đường' : 'Educational & School'
		),
		'concierge' => $ra_page_card(
			'cham-soc-dieu-hanh',
			'/cham-soc-dieu-hanh/',
			$ra_is_vi ? 'Chăm sóc & Hỗ trợ' : 'Concierge & Support'
		),
	);
	unset( $ra_all_portfolio[ $ra_service_key ] );
	$ra_other_services = array_values( $ra_all_portfolio );
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="dst-hero dst-hero--style svc-hero">
			<?php if ( $ra_hero_id ) : ?>
				<div class="dst-hero__media" aria-hidden="true">
					<?php ra_image( $ra_hero_id, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
				</div>
			<?php endif; ?>
			<div class="container dst-hero__inner">
				<p class="eyebrow eyebrow--gold eyebrow--dash dst-hero__kicker"><?php esc_html_e( 'Dịch vụ / Danh mục đối tác', 'realistic-asia' ); ?></p>
				<h1 class="dst-hero__title svc-hero__title"><?php echo esc_html( $ra_title ); ?></h1>
				<p class="dst-hero__lead"><?php echo esc_html( $ra_lead ); ?></p>
				<div class="dst-hero__actions">
					<a class="button button--gold" href="<?php echo esc_url( $ra_brief_url ); ?>">
						<?php esc_html_e( 'Gửi yêu cầu thiết kế', 'realistic-asia' ); ?>
					</a>
					<a class="hero__ghost-link" href="#how-it-works">
						<?php esc_html_e( 'Quy trình làm việc', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
		</header>

		<section class="glance-strip svc-glance" aria-label="<?php esc_attr_e( 'Cam kết dịch vụ', 'realistic-asia' ); ?>">
			<div class="container">
				<div class="glance-strip__grid">
					<?php foreach ( $ra_glance as $ra_g ) : ?>
						<div class="glance-strip__item">
							<p class="glance-strip__label"><?php echo esc_html( (string) $ra_g['label'] ); ?></p>
							<p class="glance-strip__value"><?php echo esc_html( (string) $ra_g['value'] ); ?></p>
							<p class="glance-strip__note"><?php echo esc_html( (string) $ra_g['note'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section class="band band--ivory svc-what">
			<div class="container">
				<div class="svc-what__split">
					<div class="svc-what__intro">
						<p class="eyebrow eyebrow--gold-ink eyebrow--dash"><?php esc_html_e( 'Phạm vi phụ trách', 'realistic-asia' ); ?></p>
						<h2>
							<?php
							printf(
								/* translators: %s: service title. */
								esc_html__( '%s, điều hành trọn vẹn từ đầu đến cuối', 'realistic-asia' ),
								esc_html( $ra_title )
							);
							?>
						</h2>
						<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
							<div class="prose svc-what__prose"><?php the_content(); ?></div>
						<?php else : ?>
							<p class="svc-what__prose"><?php echo esc_html( (string) $ra_profile['intro'] ); ?></p>
						<?php endif; ?>

						<?php if ( ! empty( $ra_suited ) ) : ?>
							<div class="svc-suited">
								<p class="svc-suited__label"><?php esc_html_e( 'Phù hợp cho', 'realistic-asia' ); ?></p>
								<ul class="svc-suited__list">
									<?php foreach ( $ra_suited as $ra_chip ) : ?>
										<li><?php echo esc_html( (string) $ra_chip ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</div>

					<ol class="svc-what__grid">
						<?php foreach ( $ra_handles as $ra_hi => $ra_h ) : ?>
							<li class="svc-handle-cell">
								<span class="svc-handle-cell__num"><?php echo esc_html( sprintf( '%02d', $ra_hi + 1 ) ); ?></span>
								<h3><?php echo esc_html( (string) $ra_h['title'] ); ?></h3>
								<p><?php echo esc_html( (string) $ra_h['text'] ); ?></p>
							</li>
						<?php endforeach; ?>
					</ol>
				</div>
			</div>
		</section>

		<section id="how-it-works" class="band band--stone band--pat-arches svc-steps">
			<div class="container">
				<header class="svc-steps__head">
					<p class="eyebrow eyebrow--gold-ink eyebrow--dash"><?php esc_html_e( 'Quy trình làm việc', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Từ yêu cầu đầu tiên đến khi đón khách', 'realistic-asia' ); ?></h2>
				</header>

				<ol class="svc-steps-grid">
					<?php foreach ( $ra_steps as $ra_step ) : ?>
						<li class="svc-step">
							<span class="svc-step__circle" aria-hidden="true"><?php echo esc_html( (string) $ra_step['num'] ); ?></span>
							<h3><?php echo esc_html( (string) $ra_step['title'] ); ?></h3>
							<p><?php echo esc_html( (string) $ra_step['text'] ); ?></p>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>

		<section class="band band--ivory svc-faq">
			<div class="container">
				<div class="svc-faq__split">
					<div class="svc-faq__intro">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Câu hỏi từ đối tác', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Thông tin cần biết', 'realistic-asia' ); ?></h2>
						<p class="svc-faq__helper">
							<?php esc_html_e( 'Cần trao đổi thêm? Gửi email tới', 'realistic-asia' ); ?><br>
							<a class="editorial-link svc-faq__email" href="mailto:request@realisticasia.com">REQUEST@REALISTICASIA.COM</a>
						</p>
					</div>

					<div class="svc-faq__list faq__list">
						<?php foreach ( $ra_faqs as $ra_faq ) : ?>
							<details class="faq__item">
								<summary class="faq__question"><?php echo esc_html( (string) ( $ra_faq['question'] ?? '' ) ); ?></summary>
								<div class="faq__answer prose"><?php echo wp_kses_post( (string) ( $ra_faq['answer'] ?? '' ) ); ?></div>
							</details>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</section>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'eyebrow'         => $ra_title,
				'title'           => __( 'Đang có khách hàng cần lên lịch trình?', 'realistic-asia' ),
				'lead'            => __( 'Chia sẻ yêu cầu của bạn và đội ngũ bản địa của chúng tôi sẽ gửi đề xuất thiết kế riêng, thường trong vòng 24 đến 48 giờ.', 'realistic-asia' ),
				'primary_label'   => __( 'Gửi yêu cầu thiết kế', 'realistic-asia' ),
				'primary_url'     => $ra_brief_url,
				'secondary_label' => 'request@realisticasia.com',
				'secondary_url'   => 'mailto:request@realisticasia.com',
				'phone'           => '+84 977 860 338',
				'divider'         => true,
			)
		);
		?>

		<section class="band band--ivory svc-more">
			<div class="container">
				<header class="ts-more__head">
					<h2 class="ts-more__title"><?php esc_html_e( 'Các dịch vụ khác', 'realistic-asia' ); ?></h2>
					<a class="editorial-link" href="<?php echo esc_url( $ra_tours ); ?>">
						<?php esc_html_e( 'Phong cách du lịch', 'realistic-asia' ); ?>
					</a>
				</header>

				<ul class="svc-more-grid">
					<?php foreach ( $ra_other_services as $ra_os ) : ?>
						<li>
							<a class="svc-more-card" href="<?php echo esc_url( $ra_os['url'] ); ?>">
								<?php if ( ! empty( $ra_os['img'] ) ) : ?>
									<?php ra_image( (int) $ra_os['img'], 'ra-card' ); ?>
								<?php endif; ?>
								<span class="svc-more-card__label"><?php echo esc_html( $ra_os['title'] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	</main>
	<?php
endwhile;

get_footer();
