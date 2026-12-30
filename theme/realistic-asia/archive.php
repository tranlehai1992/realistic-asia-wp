<?php
/**
 * Generic archive for custom post types and taxonomies.
 *
 * Card selection is by post type; the layout is shared.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_card = 'generic';
if ( is_post_type_archive( 'ra_tour' ) || is_tax( array( 'ra_travel_style', 'ra_duration' ) ) ) {
	$ra_card = 'tour';
} elseif ( is_home() || is_category() ) {
	$ra_card = 'post';
}
?>

<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

<main id="main" class="site-main" tabindex="-1">
	<header class="section">
		<div class="container">
			<h1><?php echo esc_html( get_the_archive_title() ); ?></h1>
			<?php
			$ra_description = get_the_archive_description();
			if ( $ra_description ) :
				?>
				<div class="lead"><?php echo wp_kses_post( $ra_description ); ?></div>
			<?php endif; ?>
		</div>
	</header>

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
			</div>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();
