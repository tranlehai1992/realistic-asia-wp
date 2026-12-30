<?php
/**
 * Search results.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

/*
 * Search runs its own query, for the same reason home.php does: Polylang has
 * already narrowed the main query by the time a theme hook can reach it, and
 * fighting the plugin's internals proved unreliable.
 */
$ra_paged = max( 1, (int) get_query_var( 'paged' ) );

$ra_results = new WP_Query(
	array(
		's'                  => get_search_query(),
		'post_status'        => 'publish',
		'posts_per_page'     => (int) get_option( 'posts_per_page' ),
		'paged'              => $ra_paged,
		// Show untranslated records while the backlog is worked through.
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);

$ra_found = (int) $ra_results->found_posts;
?>

<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

<main id="main" class="site-main" tabindex="-1">
	<header class="section">
		<div class="container">
			<h1>
				<?php
				printf(
					/* translators: %s: search query. */
					esc_html__( 'Kết quả cho: %s', 'realistic-asia' ),
					esc_html( get_search_query() )
				);
				?>
			</h1>
			<p class="lead" role="status">
				<?php
				printf(
					/* translators: %d: result count. */
					esc_html( _n( '%d kết quả', '%d kết quả', $ra_found, 'realistic-asia' ) ),
					$ra_found
				);
				?>
			</p>
		</div>
	</header>

	<div class="container">
		<?php if ( $ra_results->have_posts() ) : ?>
			<div class="grid grid--3">
				<?php
				while ( $ra_results->have_posts() ) :
					$ra_results->the_post();
					get_template_part( 'template-parts/cards/generic', null, array( 'heading' => 'h2' ) );
				endwhile;
				wp_reset_postdata();
				?>
			</div>

			<?php
			echo wp_kses_post(
				(string) paginate_links(
					array(
						'total'     => (int) $ra_results->max_num_pages,
						'current'   => $ra_paged,
						'mid_size'  => 1,
						'prev_text' => __( 'Trước', 'realistic-asia' ),
						'next_text' => __( 'Sau', 'realistic-asia' ),
					)
				)
			);
			?>
		<?php else : ?>
			<div class="empty-state">
				<p class="empty-state__title"><?php esc_html_e( 'Không tìm thấy kết quả', 'realistic-asia' ); ?></p>
				<p><?php esc_html_e( 'Thử một từ khóa khác, hoặc xem các hành trình nổi bật.', 'realistic-asia' ); ?></p>
				<p>
					<a class="button button--secondary" href="<?php echo esc_url( get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/' ) ); ?>">
						<?php esc_html_e( 'Xem hành trình', 'realistic-asia' ); ?>
					</a>
				</p>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();
