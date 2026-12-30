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
		'post_type'      => 'ra_destination',
		'posts_per_page' => 6,
		'post_status'    => 'publish',
		'no_found_rows'  => true,
		// Show untranslated records while the translation backlog is worked
		// through; see inc/multilingual.php.
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);

$ra_tours = new WP_Query(
	array(
		'post_type'      => 'ra_tour',
		'posts_per_page' => 6,
		'post_status'    => 'publish',
		'no_found_rows'  => true,
		// Show untranslated records while the translation backlog is worked
		// through; see inc/multilingual.php.
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);

$ra_posts = new WP_Query(
	array(
		'post_type'      => 'post',
		'posts_per_page' => 3,
		'post_status'    => 'publish',
		'no_found_rows'  => true,
		// Show untranslated records while the translation backlog is worked
		// through; see inc/multilingual.php.
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);
/*
 * PRODUCT.md calls the experience image-led, so the hero carries real
 * photography. Falls back to a plain forest panel when no destination has an
 * image yet, rather than showing a grey placeholder.
 */
$ra_hero_image = 0;

$ra_hero_source = get_posts(
	array(
		'post_type'          => 'ra_destination',
		'posts_per_page'     => 1,
		'post_status'        => 'publish',
		'orderby'            => 'rand',
		'offset'             => 6,
		'lang'               => '',
		'ra_untranslated_ok' => true,
		'meta_query'         => array(
			array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ),
		),
	)
);

// Deliberately not one of the six destinations shown in the grid below; the
// same photograph twice on one screen reads as a mistake.
if ( $ra_hero_source ) {
	$ra_hero_image = (int) get_post_thumbnail_id( $ra_hero_source[0] );
}
?>

<main id="main" class="site-main" tabindex="-1">
	<section class="hero">
		<?php if ( $ra_hero_image ) : ?>
			<div class="hero__media">
				<?php ra_image( $ra_hero_image, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
			</div>
		<?php endif; ?>

		<div class="container hero__inner">
			<p class="eyebrow"><?php esc_html_e( 'Chuyên gia du lịch bản địa', 'realistic-asia' ); ?></p>
			<h1 class="hero__title"><?php esc_html_e( 'Hành trình châu Á được thiết kế riêng cho bạn', 'realistic-asia' ); ?></h1>
			<p class="hero__lead">
				<?php esc_html_e( 'Chúng tôi lắng nghe nhịp đi, sở thích và quỹ thời gian của bạn, rồi dựng nên một lịch trình không giống bất kỳ ai khác.', 'realistic-asia' ); ?>
			</p>
			<div class="hero__actions">
				<a class="button button--primary" href="<?php echo esc_url( home_url( '/lien-he/' ) ); ?>">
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
				<h2><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></h2>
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
				<h2><?php esc_html_e( 'Hành trình gợi ý', 'realistic-asia' ); ?></h2>
				<p class="lead"><?php esc_html_e( 'Những lịch trình mẫu để bắt đầu. Mọi hành trình đều có thể điều chỉnh theo ý bạn.', 'realistic-asia' ); ?></p>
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

	<?php if ( $ra_posts->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<h2><?php esc_html_e( 'Câu chuyện hành trình', 'realistic-asia' ); ?></h2>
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
