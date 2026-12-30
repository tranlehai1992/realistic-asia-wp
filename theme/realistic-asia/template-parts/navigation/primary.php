<?php
/**
 * Primary navigation with mega menu, search trigger, and mobile drawer.
 *
 * Built to the navigation state table in the design system: aria-expanded on
 * every trigger, Esc closes, focus returns to the trigger, and the current
 * page carries aria-current.
 *
 * The destination panel is data-driven, not a hard-coded URL list. The design
 * system is explicit that the menu should lead from what a traveller wants to
 * a destination, rather than presenting a long list of links.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_destinations = get_posts(
	array(
		'post_type'          => 'ra_destination',
		'posts_per_page'     => 12,
		'post_status'        => 'publish',
		'orderby'            => 'title',
		'order'              => 'ASC',
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);

$ra_styles = get_terms(
	array(
		'taxonomy'   => 'ra_travel_style',
		'hide_empty' => true,
		'number'     => 8,
		'lang'       => '',
	)
);

$ra_tour_archive = get_post_type_archive_link( 'ra_tour' );
?>
<nav class="nav-primary" aria-label="<?php esc_attr_e( 'Điều hướng chính', 'realistic-asia' ); ?>">
	<ul class="nav-primary__list">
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
					<span class="nav-primary__chevron" aria-hidden="true"></span>
				</button>

				<div class="mega" id="mega-destinations" data-mega hidden>
					<div class="container mega__inner">
						<div class="mega__lead">
							<p class="eyebrow"><?php esc_html_e( 'Khám phá châu Á', 'realistic-asia' ); ?></p>
							<p class="mega__text">
								<?php esc_html_e( 'Nói cho chúng tôi biết bạn muốn gì, chúng tôi gợi ý nơi phù hợp.', 'realistic-asia' ); ?>
							</p>
							<a class="button button--secondary" href="<?php echo esc_url( (string) get_post_type_archive_link( 'ra_destination' ) ); ?>">
								<?php esc_html_e( 'Xem tất cả điểm đến', 'realistic-asia' ); ?>
							</a>
						</div>

						<div class="mega__columns">
							<div class="mega__group">
								<p class="mega__heading"><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></p>
								<ul class="mega__list">
									<?php foreach ( $ra_destinations as $ra_destination ) : ?>
										<li>
											<a href="<?php echo esc_url( (string) get_permalink( $ra_destination ) ); ?>">
												<?php echo esc_html( get_the_title( $ra_destination ) ); ?>
												<?php ra_untranslated_badge( $ra_destination->ID ); ?>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>

							<?php if ( $ra_styles && ! is_wp_error( $ra_styles ) ) : ?>
								<div class="mega__group">
									<p class="mega__heading"><?php esc_html_e( 'Phong cách du lịch', 'realistic-asia' ); ?></p>
									<ul class="mega__list">
										<?php foreach ( $ra_styles as $ra_style ) : ?>
											<li>
												<a href="<?php echo esc_url( (string) get_term_link( $ra_style ) ); ?>">
													<?php echo esc_html( $ra_style->name ); ?>
												</a>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</li>
		<?php endif; ?>

		<?php if ( $ra_tour_archive ) : ?>
			<li class="nav-primary__item">
				<a href="<?php echo esc_url( $ra_tour_archive ); ?>"<?php echo is_post_type_archive( 'ra_tour' ) ? ' aria-current="page"' : ''; ?>>
					<?php esc_html_e( 'Hành trình', 'realistic-asia' ); ?>
				</a>
			</li>
		<?php endif; ?>

		<?php
		$ra_stories = (int) get_option( 'page_for_posts' );
		if ( $ra_stories ) :
			?>
			<li class="nav-primary__item">
				<a href="<?php echo esc_url( (string) get_permalink( $ra_stories ) ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( (string) get_post_field( 'post_title', $ra_stories ) ); ?>
				</a>
			</li>
		<?php endif; ?>

		<?php
		$ra_about = ra_find_page( 'gioi-thieu' );
		if ( $ra_about ) :
			?>
			<li class="nav-primary__item">
				<a href="<?php echo esc_url( (string) get_permalink( $ra_about ) ); ?>"<?php echo is_page( $ra_about ) ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( (string) get_post_field( 'post_title', $ra_about ) ); ?>
				</a>
			</li>
		<?php endif; ?>
	</ul>

	<div class="nav-primary__actions">
		<button
			type="button"
			class="nav-icon-button"
			aria-expanded="false"
			aria-controls="search-overlay"
			data-search-trigger
		>
			<span class="screen-reader-text"><?php esc_html_e( 'Tìm kiếm', 'realistic-asia' ); ?></span>
			<span class="nav-icon-button__glyph" aria-hidden="true">⌕</span>
		</button>

		<?php get_template_part( 'template-parts/navigation/language-switcher' ); ?>

		<?php
		$ra_contact = ra_find_page( 'lien-he' );
		if ( $ra_contact ) :
			?>
			<a class="button button--primary nav-primary__cta" href="<?php echo esc_url( (string) get_permalink( $ra_contact ) ); ?>">
				<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
			</a>
		<?php endif; ?>
	</div>
</nav>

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
