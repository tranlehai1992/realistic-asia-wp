<?php
/**
 * Generic archive for categories, duration taxonomies, jobs, and fallback CPTs.
 *
 * Upgraded to the unified architectural page-hero and sharp editorial grid.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_card    = 'generic';
$ra_eyebrow = '';
$ra_title   = get_the_archive_title();

if ( is_tax( 'ra_duration' ) ) {
	$ra_card    = 'tour';
	$ra_eyebrow = __( 'Hành trình gợi ý', 'realistic-asia' );
	$ra_term    = get_queried_object();
	if ( $ra_term instanceof WP_Term ) {
		$ra_title = ra_translate_duration_name( $ra_term->slug, $ra_term->name );
	}
} elseif ( is_category() || is_tag() ) {
	$ra_card    = 'post';
	$ra_eyebrow = __( 'Góc nhìn & Cảm hứng', 'realistic-asia' );
} elseif ( is_post_type_archive( 'ra_job' ) ) {
	$ra_eyebrow = __( 'Tuyển dụng', 'realistic-asia' );
}
?>
<main id="main" class="site-main" tabindex="-1">
	<header class="page-hero page-hero--editorial band--pat-arches">
		<div class="container">
			<?php if ( '' !== $ra_eyebrow ) : ?>
				<p class="eyebrow eyebrow--gold-ink"><?php echo esc_html( $ra_eyebrow ); ?></p>
			<?php endif; ?>
			<h1 class="page-hero__title"><?php echo esc_html( $ra_title ); ?></h1>
			<?php
			$ra_description = get_the_archive_description();
			if ( $ra_description ) :
				?>
				<div class="page-hero__lead"><?php echo wp_kses_post( $ra_description ); ?></div>
			<?php endif; ?>
		</div>
	</header>

	<div class="dst-breadcrumb-wrap">
		<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
	</div>

	<section class="band band--ivory">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3 grid--editorial">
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
						<a class="button button--gold" href="<?php echo esc_url( ra_get_page_url( 'lien-he', '/lien-he/' ) ); ?>">
							<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php get_template_part( 'template-parts/global/cta-dark' ); ?>
</main>
<?php
get_footer();
