<?php
/**
 * Generic archive for custom post types and taxonomies.
 *
 * Uses full-bleed Destination Cards on destination archives, Tour Cards on
 * tour/style archives, and polished generic/post cards elsewhere.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_card    = 'generic';
$ra_eyebrow = '';
$ra_title   = get_the_archive_title();

if ( is_post_type_archive( 'ra_destination' ) ) {
	$ra_card    = 'destination';
	$ra_eyebrow = __( 'Khám phá châu Á', 'realistic-asia' );
} elseif ( is_post_type_archive( 'ra_tour' ) || is_tax( array( 'ra_travel_style', 'ra_duration' ) ) ) {
	$ra_card    = 'tour';
	$ra_eyebrow = __( 'Hành trình gợi ý', 'realistic-asia' );
	if ( is_tax( 'ra_travel_style' ) ) {
		$ra_term = get_queried_object();
		if ( $ra_term instanceof WP_Term ) {
			$ra_title = ra_translate_style_name( $ra_term->slug, $ra_term->name );
		}
	} elseif ( is_tax( 'ra_duration' ) ) {
		$ra_term = get_queried_object();
		if ( $ra_term instanceof WP_Term ) {
			$ra_title = ra_translate_duration_name( $ra_term->slug, $ra_term->name );
		}
	}
} elseif ( is_post_type_archive( 'ra_experience' ) ) {
	$ra_eyebrow = __( 'Trải nghiệm chọn lọc', 'realistic-asia' );
} elseif ( is_post_type_archive( 'ra_project' ) ) {
	$ra_eyebrow = __( 'Du lịch có trách nhiệm', 'realistic-asia' );
} elseif ( is_home() || is_category() ) {
	$ra_card    = 'post';
	$ra_eyebrow = __( 'Góc nhìn chuyên gia', 'realistic-asia' );
}
?>

<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

<main id="main" class="site-main" tabindex="-1">
	<header class="page-header">
		<div class="container">
			<?php if ( '' !== $ra_eyebrow ) : ?>
				<p class="eyebrow"><?php echo esc_html( $ra_eyebrow ); ?></p>
			<?php endif; ?>
			<h1><?php echo esc_html( $ra_title ); ?></h1>
			<?php
			$ra_description = get_the_archive_description();
			if ( $ra_description ) :
				?>
				<div class="lead"><?php echo wp_kses_post( $ra_description ); ?></div>
			<?php endif; ?>
		</div>
	</header>

	<section class="section">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/cards/' . $ra_card, null, array( 'heading' => 'h2' ) );
					endwhile;
					?>
				</div>

				<?php
				the_posts_pagination(
					array(
						'mid_size'           => 1,
						'prev_text'          => __( 'Trước', 'realistic-asia' ),
						'next_text'          => __( 'Sau', 'realistic-asia' ),
						'screen_reader_text' => __( 'Điều hướng trang', 'realistic-asia' ),
					)
				);
				?>
			<?php else : ?>
				<div class="empty-state">
					<p class="empty-state__title"><?php esc_html_e( 'Không có kết quả phù hợp', 'realistic-asia' ); ?></p>
					<p><?php esc_html_e( 'Hãy thử bỏ bớt bộ lọc hoặc xem toàn bộ hành trình.', 'realistic-asia' ); ?></p>
					<p>
						<a class="button button--primary" href="<?php echo esc_url( ra_get_page_url( 'lien-he', '/lien-he/' ) ); ?>">
							<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
