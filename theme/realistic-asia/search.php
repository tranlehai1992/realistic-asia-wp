<?php
/**
 * Search results upgraded to the architectural editorial style with clean
 * inline re-search box and sharp 3-column result cards.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_paged  = max( 1, (int) get_query_var( 'paged' ) );
$ra_query  = get_search_query();
$ra_action = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );

$ra_results = new WP_Query(
	array(
		's'                  => $ra_query,
		'post_status'        => 'publish',
		'posts_per_page'     => 12,
		'paged'              => $ra_paged,
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);
$ra_found = (int) $ra_results->found_posts;
?>
<main id="main" class="site-main" tabindex="-1">
	<header class="page-hero page-hero--editorial band--pat-arches">
		<div class="container">
			<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Tìm kiếm', 'realistic-asia' ); ?></p>
			<h1 class="page-hero__title">
				<?php
				if ( '' !== trim( $ra_query ) ) {
					printf(
						/* translators: %s: search query. */
						esc_html__( 'Kết quả cho: %s', 'realistic-asia' ),
						esc_html( $ra_query )
					);
				} else {
					esc_html_e( 'Tìm điểm đến hoặc hành trình', 'realistic-asia' );
				}
				?>
			</h1>
			<p class="page-hero__lead" role="status">
				<?php
				printf(
					/* translators: %d: result count. */
					esc_html( _n( '%d kết quả phù hợp', '%d kết quả phù hợp', $ra_found, 'realistic-asia' ) ),
					$ra_found
				);
				?>
			</p>

			<form class="blog-search-bar blog-search-bar--simple" method="get" action="<?php echo esc_url( $ra_action ); ?>" role="search">
				<label class="blog-search-bar__input-wrap">
					<span class="screen-reader-text"><?php esc_html_e( 'Tìm kiếm', 'realistic-asia' ); ?></span>
					<?php echo ra_icon( 'search', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					<input type="search" name="s" value="<?php echo esc_attr( $ra_query ); ?>" placeholder="<?php esc_attr_e( 'Tìm điểm đến hoặc hành trình', 'realistic-asia' ); ?>">
				</label>
				<button type="submit" class="blog-search-bar__submit"><?php esc_html_e( 'Tìm kiếm', 'realistic-asia' ); ?></button>
			</form>
		</div>
	</header>

	<div class="dst-breadcrumb-wrap">
		<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
	</div>

	<section class="band band--ivory">
		<div class="container">
			<?php if ( $ra_results->have_posts() ) : ?>
				<div class="grid grid--3 grid--editorial">
					<?php
					while ( $ra_results->have_posts() ) :
						$ra_results->the_post();
						if ( 'ra_tour' === get_post_type() ) {
							get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h2' ) );
						} elseif ( 'post' === get_post_type() ) {
							get_template_part( 'template-parts/cards/post', null, array( 'heading' => 'h2' ) );
						} else {
							get_template_part( 'template-parts/cards/generic', null, array( 'heading' => 'h2' ) );
						}
					endwhile;
					wp_reset_postdata();
					?>
				</div>

				<?php
				$ra_links = paginate_links(
					array(
						'total'     => (int) $ra_results->max_num_pages,
						'current'   => $ra_paged,
						'mid_size'  => 1,
						'prev_text' => __( 'Trước', 'realistic-asia' ),
						'next_text' => __( 'Sau', 'realistic-asia' ),
					)
				);
				if ( $ra_links ) :
					?>
					<nav class="navigation pagination" aria-label="<?php esc_attr_e( 'Điều hướng trang', 'realistic-asia' ); ?>">
						<div class="nav-links"><?php echo wp_kses_post( (string) $ra_links ); ?></div>
					</nav>
				<?php endif; ?>
			<?php else : ?>
				<div class="empty-state">
					<p class="empty-state__title"><?php esc_html_e( 'Không tìm thấy kết quả', 'realistic-asia' ); ?></p>
					<p><?php esc_html_e( 'Thử một từ khóa khác, hoặc xem các hành trình nổi bật.', 'realistic-asia' ); ?></p>
					<p>
						<a class="button button--gold" href="<?php echo esc_url( get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/' ) ); ?>">
							<?php esc_html_e( 'Xem hành trình', 'realistic-asia' ); ?>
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
