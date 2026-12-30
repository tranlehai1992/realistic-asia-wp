<?php
/**
 * Homepage.
 *
 * Every section is driven by real content. Sections with nothing to show do
 * not render, rather than displaying placeholder scaffolding.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_destinations = new WP_Query(
	array(
		'post_type'              => 'ra_destination',
		'posts_per_page'         => 6,
		'post_status'            => 'publish',
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		// Show untranslated records while the translation backlog is worked
		// through; see inc/multilingual.php.
		'lang'                   => '',
		'ra_untranslated_ok'     => true,
	)
);

$ra_tours = new WP_Query(
	array(
		'post_type'          => 'ra_tour',
		'posts_per_page'     => 6,
		'post_status'        => 'publish',
		'no_found_rows'      => true,
		// Show untranslated records while the translation backlog is worked
		// through; see inc/multilingual.php.
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);

$ra_posts = new WP_Query(
	array(
		'post_type'              => 'post',
		'posts_per_page'         => 3,
		'post_status'            => 'publish',
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		// Show untranslated records while the translation backlog is worked
		// through; see inc/multilingual.php.
		'lang'                   => '',
		'ra_untranslated_ok'     => true,
	)
);
/*
 * PRODUCT.md calls the experience image-led, so the hero carries real
 * photography. Prefers the static front page's Featured Image so editors
 * control it from WordPress, falling back deterministically (cached, no SQL
 * ORDER BY RAND()) to a destination image outside the first 6 cards.
 */
$ra_experiences = new WP_Query(
	array(
		'post_type'              => 'ra_experience',
		'posts_per_page'         => 6,
		'post_status'            => 'publish',
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'lang'                   => '',
		'ra_untranslated_ok'     => true,
	)
);

$ra_projects = new WP_Query(
	array(
		'post_type'              => 'ra_project',
		'posts_per_page'         => 3,
		'post_status'            => 'publish',
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'lang'                   => '',
		'ra_untranslated_ok'     => true,
	)
);

$ra_hero_image = ra_get_home_hero_image_id();
$ra_nav        = ra_get_nav_data();
$ra_styles     = $ra_nav['styles'];
?>

<main id="main" class="site-main" tabindex="-1">
	<section class="hero">
		<?php if ( $ra_hero_image ) : ?>
			<div class="hero__media">
				<?php
				ra_image(
					$ra_hero_image,
					'ra-hero',
					array(
						'fetchpriority' => 'high',
						'loading'       => 'eager',
						'decoding'      => 'sync',
					)
				);
				?>
			</div>
		<?php endif; ?>

		<div class="container hero__inner">
			<p class="eyebrow"><?php esc_html_e( 'Chuyên gia du lịch bản địa', 'realistic-asia' ); ?></p>
			<h1 class="hero__title"><?php esc_html_e( 'Hành trình châu Á được thiết kế riêng cho bạn', 'realistic-asia' ); ?></h1>
			<p class="hero__lead">
				<?php esc_html_e( 'Chúng tôi lắng nghe nhịp đi, sở thích và quỹ thời gian của bạn, rồi dựng nên một lịch trình không giống bất kỳ ai khác.', 'realistic-asia' ); ?>
			</p>
			<div class="hero__actions">
				<a class="button button--primary" href="<?php echo esc_url( ra_get_page_url( 'lien-he', '/lien-he/' ) ); ?>">
					<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
				</a>
				<?php if ( $ra_tours->have_posts() ) : ?>
					<a class="button button--on-dark" href="<?php echo esc_url( get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/' ) ); ?>">
						<?php esc_html_e( 'Xem hành trình gợi ý', 'realistic-asia' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php if ( $ra_destinations->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<div class="section__head">
					<h2><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></h2>
					<?php if ( $ra_nav['dest_archive'] ) : ?>
						<a class="section__more" href="<?php echo esc_url( $ra_nav['dest_archive'] ); ?>">
							<?php esc_html_e( 'Xem tất cả điểm đến', 'realistic-asia' ); ?>
							<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_destinations->have_posts() ) :
						$ra_destinations->the_post();
						get_template_part( 'template-parts/cards/generic' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_tours->have_posts() ) : ?>
		<section class="section section--muted">
			<div class="container">
				<div class="section__head">
					<div>
						<h2><?php esc_html_e( 'Hành trình gợi ý', 'realistic-asia' ); ?></h2>
						<p class="lead"><?php esc_html_e( 'Những lịch trình mẫu để bắt đầu. Mọi hành trình đều có thể điều chỉnh theo ý bạn.', 'realistic-asia' ); ?></p>
					</div>
					<?php if ( $ra_nav['tour_archive'] ) : ?>
						<a class="section__more" href="<?php echo esc_url( $ra_nav['tour_archive'] ); ?>">
							<?php esc_html_e( 'Xem tất cả hành trình', 'realistic-asia' ); ?>
							<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_tours->have_posts() ) :
						$ra_tours->the_post();
						get_template_part( 'template-parts/cards/tour' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_experiences->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<div class="section__head">
					<div>
						<h2><?php esc_html_e( 'Trải nghiệm bản địa độc quyền', 'realistic-asia' ); ?></h2>
						<p class="lead"><?php esc_html_e( 'Những cuộc gặp gỡ thật cùng nghệ nhân, đầu bếp và cộng đồng bản địa mà bạn khó tìm thấy ở lịch trình đại trà.', 'realistic-asia' ); ?></p>
					</div>
					<?php if ( get_post_type_archive_link( 'ra_experience' ) ) : ?>
						<a class="section__more" href="<?php echo esc_url( (string) get_post_type_archive_link( 'ra_experience' ) ); ?>">
							<?php esc_html_e( 'Xem tất cả trải nghiệm', 'realistic-asia' ); ?>
							<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_experiences->have_posts() ) :
						$ra_experiences->the_post();
						get_template_part( 'template-parts/cards/generic' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_styles ) : ?>
		<section class="section section--muted">
			<div class="container">
				<h2><?php esc_html_e( 'Khám phá theo phong cách', 'realistic-asia' ); ?></h2>
				<ul class="chip-list">
					<?php foreach ( $ra_styles as $ra_style ) : ?>
						<li>
							<a class="chip chip--link" href="<?php echo esc_url( $ra_style['url'] ); ?>">
								<?php echo esc_html( $ra_style['name'] ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_projects->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<div class="section__head">
					<div>
						<h2><?php esc_html_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?></h2>
						<p class="lead"><?php esc_html_e( 'Các dự án cộng đồng và bảo tồn môi trường chúng tôi trực tiếp đồng hành tại điểm đến.', 'realistic-asia' ); ?></p>
					</div>
					<a class="section__more" href="<?php echo esc_url( ra_get_page_url( 'du-lich-co-trach-nhiem', '/du-lich-co-trach-nhiem/' ) ); ?>">
						<?php esc_html_e( 'Tìm hiểu thêm', 'realistic-asia' ); ?>
						<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					</a>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_projects->have_posts() ) :
						$ra_projects->the_post();
						get_template_part( 'template-parts/cards/generic' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_posts->have_posts() ) : ?>
		<section class="section section--muted">
			<div class="container">
				<div class="section__head">
					<h2><?php esc_html_e( 'Câu chuyện hành trình', 'realistic-asia' ); ?></h2>
					<?php if ( $ra_nav['stories_url'] ) : ?>
						<a class="section__more" href="<?php echo esc_url( $ra_nav['stories_url'] ); ?>">
							<?php esc_html_e( 'Xem tất cả bài viết', 'realistic-asia' ); ?>
							<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_posts->have_posts() ) :
						$ra_posts->the_post();
						get_template_part( 'template-parts/cards/post' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="section">
		<div class="container">
			<?php get_template_part( 'template-parts/global/cta' ); ?>
		</div>
	</section>
</main>

<?php
get_footer();
