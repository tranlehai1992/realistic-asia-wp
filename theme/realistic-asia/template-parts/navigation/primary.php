<?php
/**
 * Primary navigation matching realisticasia.com's 2-tier architectural header:
 * - Row 1 (rendered with branding): emblem left, centered wordmark + tagline,
 *   compact VI/EN switcher directly beside the outlined Agent Hub CTA right.
 * - Row 2: full-width single-line uppercase navigation bar (About Us,
 *   Destinations mega menu, Travel Styles dropdown, Responsible Travel,
 *   Resources, hairline divider, Request a Proposal, and My Trips).
 *
 * Desktop supports smooth hover-to-open submenus with forgiving intent delay,
 * alongside click, keyboard (Enter/Space/Esc), and outside-click close.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_nav              = ra_get_nav_data();
$ra_destinations     = $ra_nav['destinations'];
$ra_styles           = $ra_nav['styles'];
$ra_tour_archive     = $ra_nav['tour_archive'];
$ra_dest_archive     = $ra_nav['dest_archive'];
$ra_exp_archive      = $ra_nav['experience_archive'];
$ra_project_archive  = $ra_nav['project_archive'];
$ra_responsible_url  = $ra_nav['responsible_url'];
$ra_about_url        = $ra_nav['about_url'] ?: home_url( '/gioi-thieu/' );
$ra_contact_url      = $ra_nav['contact_url'] ?: home_url( '/lien-he/' );
$ra_stories_url      = $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' );
$ra_home_url         = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
$ra_agent_hub_url    = (string) apply_filters( 'ra_agent_hub_url', add_query_arg( 'nhu-cau', 'partner', $ra_contact_url ) );
$ra_my_trips_url     = (string) apply_filters( 'ra_my_trips_url', $ra_tour_archive ?: $ra_contact_url );
$ra_multi_url        = (string) ( $ra_nav['multi_url'] ?? ( $ra_dest_archive ?: $ra_tour_archive ) );
$ra_news_url         = (string) ( $ra_nav['news_url'] ?? $ra_stories_url );
$ra_team_url         = (string) ( $ra_nav['team_url'] ?? ( $ra_about_url . '#team' ) );
$ra_how_url          = (string) ( $ra_nav['how_url'] ?? ( $ra_about_url . '#how-we-work' ) );
$ra_brochures_url    = (string) ( $ra_nav['brochures_url'] ?? ( $ra_home_url . '#brochures' ) );

$ra_style_urls = array();
foreach ( $ra_styles as $ra_st ) {
	$ra_style_urls[ (string) $ra_st['slug'] ] = (string) $ra_st['url'];
}

// Sort Travel Styles to match realisticasia.com's editorial priority order.
$ra_style_order = array(
	'culture-and-history' => 1,
	'adventure'           => 2,
	'family'              => 3,
	'culinary'            => 4,
	'local-immersion'     => 5,
	'slow-travel'         => 6,
	'sustainable-tours'   => 7,
	'beach'               => 8,
	'romantic'            => 9,
	'wellness'            => 10,
	'luxury'              => 11,
	'mice'                => 12,
);
usort(
	$ra_styles,
	static function ( array $a, array $b ) use ( $ra_style_order ): int {
		return ( $ra_style_order[ (string) $a['slug'] ] ?? 99 ) <=> ( $ra_style_order[ (string) $b['slug'] ] ?? 99 );
	}
);

// Split destinations into Core (Vietnam, Thailand, Cambodia, Laos) vs More of Asia, matching realisticasia.com.
$ra_core_order = array(
	'viet-nam'  => 1,
	'vietnam'   => 1,
	'thai-lan'  => 2,
	'thailand'  => 2,
	'campuchia' => 3,
	'cambodia'  => 3,
	'lao'       => 4,
	'laos'      => 4,
);
$ra_more_order = array(
	'trung-quoc'     => 1,
	'china'          => 1,
	'sri-lanka'      => 2,
	'singapore'      => 3,
	'nepal'          => 4,
	'malaysia'       => 5,
	'bali-indonesia' => 6,
	'bali'           => 6,
	'indonesia'      => 6,
	'an-do'          => 7,
	'india'          => 7,
	'nhat-ban'       => 8,
	'japan'          => 8,
	'han-quoc'       => 9,
	'south-korea'    => 9,
	'philippines'    => 10,
	'myanmar'        => 11,
);
$ra_core_dests = array();
$ra_more_dests = array();
foreach ( $ra_destinations as $ra_dest ) {
	$ra_slug = (string) $ra_dest['slug'];
	if ( isset( $ra_core_order[ $ra_slug ] ) ) {
		$ra_core_dests[] = $ra_dest;
	} else {
		$ra_more_dests[] = $ra_dest;
	}
}
usort(
	$ra_core_dests,
	static function ( array $a, array $b ) use ( $ra_core_order ): int {
		return ( $ra_core_order[ (string) $a['slug'] ] ?? 99 ) <=> ( $ra_core_order[ (string) $b['slug'] ] ?? 99 );
	}
);
usort(
	$ra_more_dests,
	static function ( array $a, array $b ) use ( $ra_more_order ): int {
		return ( $ra_more_order[ (string) $a['slug'] ] ?? 99 ) <=> ( $ra_more_order[ (string) $b['slug'] ] ?? 99 );
	}
);
if ( empty( $ra_core_dests ) ) {
	$ra_core_dests = array_slice( $ra_destinations, 0, 4 );
	$ra_more_dests = array_slice( $ra_destinations, 4 );
}
?>
<div class="header-utility">
	<?php get_template_part( 'template-parts/navigation/language-switcher' ); ?>

	<a class="header-utility__btn" href="<?php echo esc_url( $ra_agent_hub_url ); ?>">
		<?php echo ra_icon( 'user', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
		<span><?php esc_html_e( 'Cổng đối tác', 'realistic-asia' ); ?></span>
	</a>
</div>

<button
	type="button"
	class="nav-toggle"
	aria-expanded="false"
	aria-controls="nav-drawer"
	data-drawer-trigger
>
	<span class="screen-reader-text"><?php esc_html_e( 'Mở menu', 'realistic-asia' ); ?></span>
	<span class="nav-toggle__bars" aria-hidden="true"></span>
</button>

<nav class="nav-primary" aria-label="<?php esc_attr_e( 'Điều hướng chính', 'realistic-asia' ); ?>">
	<ul class="nav-primary__list">
		<li class="nav-primary__item has-mega">
			<button
				type="button"
				class="nav-primary__trigger"
				aria-expanded="false"
				aria-controls="mega-about"
				data-mega-trigger
			>
				<?php esc_html_e( 'Giới thiệu', 'realistic-asia' ); ?>
				<?php echo ra_icon( 'chevron-down', 'nav-primary__chev-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
			</button>

			<div class="mega" id="mega-about" data-mega hidden>
				<div class="container">
					<ul class="mega__grid mega__grid--4">
						<li><a href="<?php echo esc_url( $ra_about_url ); ?>"><?php esc_html_e( 'Câu chuyện & Triết lý', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_team_url ); ?>"><?php esc_html_e( 'Đội ngũ của chúng tôi', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_how_url ); ?>"><?php esc_html_e( 'Cách chúng tôi làm việc', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_contact_url ); ?>"><?php esc_html_e( 'Liên hệ tư vấn', 'realistic-asia' ); ?></a></li>
					</ul>
				</div>
			</div>
		</li>

		<?php if ( $ra_destinations ) : ?>
			<li class="nav-primary__item has-mega">
				<button
					type="button"
					class="nav-primary__trigger"
					aria-expanded="false"
					aria-controls="mega-destinations"
					data-mega-trigger
				>
					<?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?>
					<?php echo ra_icon( 'chevron-down', 'nav-primary__chev-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
				</button>

				<div class="mega" id="mega-destinations" data-mega hidden>
					<div class="container mega__inner--dest">
						<div class="mega__group">
							<p class="mega__heading"><?php esc_html_e( 'Điểm đến cốt lõi', 'realistic-asia' ); ?></p>
							<ul class="mega__grid mega__grid--2">
								<?php foreach ( $ra_core_dests as $ra_destination ) : ?>
									<li>
										<a href="<?php echo esc_url( $ra_destination['url'] ); ?>">
											<?php echo esc_html( $ra_destination['title'] ); ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>

						<?php if ( $ra_more_dests ) : ?>
							<div class="mega__group">
								<p class="mega__heading"><?php esc_html_e( 'Khám phá thêm châu Á', 'realistic-asia' ); ?></p>
								<ul class="mega__grid mega__grid--3">
									<?php foreach ( $ra_more_dests as $ra_destination ) : ?>
										<li>
											<a href="<?php echo esc_url( $ra_destination['url'] ); ?>">
												<?php echo esc_html( $ra_destination['title'] ); ?>
											</a>
										</li>
									<?php endforeach; ?>
									<?php if ( $ra_multi_url ) : ?>
										<li>
											<a class="mega__all-link" href="<?php echo esc_url( $ra_multi_url ); ?>">
												<?php esc_html_e( 'Hành trình liên tuyến', 'realistic-asia' ); ?>
											</a>
										</li>
									<?php endif; ?>
								</ul>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</li>
		<?php endif; ?>

		<?php if ( $ra_styles ) : ?>
			<li class="nav-primary__item has-mega">
				<button
					type="button"
					class="nav-primary__trigger"
					aria-expanded="false"
					aria-controls="mega-styles"
					data-mega-trigger
				>
					<?php esc_html_e( 'Phong cách du lịch', 'realistic-asia' ); ?>
					<?php echo ra_icon( 'chevron-down', 'nav-primary__chev-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
				</button>

				<div class="mega" id="mega-styles" data-mega hidden>
					<div class="container">
						<ul class="mega__grid mega__grid--3">
							<?php foreach ( $ra_styles as $ra_style ) : ?>
								<li>
									<a href="<?php echo esc_url( $ra_style['url'] ); ?>">
										<?php echo esc_html( $ra_style['name'] ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
			</li>
		<?php endif; ?>

		<li class="nav-primary__item has-mega">
			<button
				type="button"
				class="nav-primary__trigger"
				aria-expanded="false"
				aria-controls="mega-responsible"
				data-mega-trigger
			>
				<?php esc_html_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?>
				<?php echo ra_icon( 'chevron-down', 'nav-primary__chev-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
			</button>

			<div class="mega" id="mega-responsible" data-mega hidden>
				<div class="container">
					<ul class="mega__grid mega__grid--5">
						<li><a href="<?php echo esc_url( $ra_responsible_url ); ?>"><?php esc_html_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?></a></li>
						<?php if ( $ra_exp_archive ) : ?>
							<li><a href="<?php echo esc_url( $ra_exp_archive ); ?>"><?php esc_html_e( 'Trải nghiệm bền vững', 'realistic-asia' ); ?></a></li>
						<?php endif; ?>
						<li><a href="<?php echo esc_url( $ra_style_urls['sustainable-tours'] ?? ( $ra_tour_archive ?: $ra_responsible_url ) ); ?>"><?php esc_html_e( 'Hành trình bền vững', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_responsible_url . '#accommodations' ); ?>"><?php esc_html_e( 'Lưu trú bền vững', 'realistic-asia' ); ?></a></li>
						<?php if ( $ra_project_archive ) : ?>
							<li><a href="<?php echo esc_url( $ra_project_archive ); ?>"><?php esc_html_e( 'Dự án của chúng tôi', 'realistic-asia' ); ?></a></li>
						<?php endif; ?>
					</ul>
				</div>
			</div>
		</li>

		<li class="nav-primary__item has-mega">
			<button
				type="button"
				class="nav-primary__trigger"
				aria-expanded="false"
				aria-controls="mega-resources"
				data-mega-trigger
			>
				<?php esc_html_e( 'Tài nguyên', 'realistic-asia' ); ?>
				<?php echo ra_icon( 'chevron-down', 'nav-primary__chev-svg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
			</button>

			<div class="mega" id="mega-resources" data-mega hidden>
				<div class="container">
					<ul class="mega__grid mega__grid--4">
						<?php if ( $ra_tour_archive ) : ?>
							<li><a href="<?php echo esc_url( $ra_tour_archive ); ?>"><?php esc_html_e( 'Hành trình sẵn sàng triển khai', 'realistic-asia' ); ?></a></li>
						<?php endif; ?>
						<li><a href="<?php echo esc_url( $ra_brochures_url ); ?>"><?php esc_html_e( 'Bộ sưu tập ấn phẩm', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_news_url ); ?>"><?php esc_html_e( 'Tin tức & Cập nhật', 'realistic-asia' ); ?></a></li>
						<li><a href="<?php echo esc_url( $ra_stories_url ); ?>"><?php esc_html_e( 'Góc nhìn & Cảm hứng', 'realistic-asia' ); ?></a></li>
					</ul>
				</div>
			</div>
		</li>
	</ul>

	<div class="nav-primary__end">
		<a class="nav-primary__proposal" href="<?php echo esc_url( $ra_contact_url ); ?>">
			<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
		</a>
		<a class="nav-primary__trips" href="<?php echo esc_url( $ra_my_trips_url ); ?>">
			<?php echo ra_icon( 'user-circle', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
			<span><?php esc_html_e( 'Chuyến đi của tôi', 'realistic-asia' ); ?></span>
		</a>
	</div>
</nav>
