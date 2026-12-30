<?php
/**
 * Tour archive with filters.
 *
 * Runs its own query for the same reason home.php and search.php do: Polylang
 * narrows the main query before a theme hook can reach it, and the filters
 * need to compose with the untranslated-content fallback.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_paged = max( 1, (int) get_query_var( 'paged' ) );

$ra_destination = isset( $_GET['diem-den'] ) ? sanitize_title( wp_unslash( $_GET['diem-den'] ) ) : '';
$ra_duration    = isset( $_GET['thoi-luong'] ) ? sanitize_title( wp_unslash( $_GET['thoi-luong'] ) ) : '';
$ra_style       = isset( $_GET['phong-cach'] ) ? sanitize_title( wp_unslash( $_GET['phong-cach'] ) ) : '';

$ra_lang = ra_current_lang();

$ra_args = array(
	'post_type'          => 'ra_tour',
	'post_status'        => 'publish',
	'posts_per_page'     => (int) get_option( 'posts_per_page' ),
	'paged'              => $ra_paged,
	'lang'               => 'en' === $ra_lang ? 'en' : '',
	'ra_untranslated_ok' => 'en' !== $ra_lang,
);

/*
 * Resolve slugs to term IDs before querying.
 *
 * A slug-based tax_query resolves the term through Polylang's language filter,
 * which returns nothing for an English term while the reader is on the
 * Vietnamese side, and WordPress then compiles the clause to `0 = 1`. Looking
 * the term up across all languages first avoids that.
 */
$ra_tax_query = array();

/*
 * An unrecognised slug must not silently widen the results. Flag it so the
 * page reports no matches rather than quietly showing everything.
 */
$ra_bad_filter = false;

$ra_duration_term = ra_find_term( 'ra_duration', $ra_duration );
if ( '' !== $ra_duration && ! $ra_duration_term ) {
	$ra_bad_filter = true;
}
if ( $ra_duration_term ) {
	$ra_tax_query[] = array(
		'taxonomy'         => 'ra_duration',
		'field'            => 'term_id',
		'terms'            => $ra_duration_term,
		'include_children' => false,
	);
}

$ra_style_term = ra_find_term( 'ra_travel_style', $ra_style );
if ( '' !== $ra_style && ! $ra_style_term ) {
	$ra_bad_filter = true;
}
if ( $ra_style_term ) {
	$ra_tax_query[] = array(
		'taxonomy'         => 'ra_travel_style',
		'field'            => 'term_id',
		'terms'            => $ra_style_term,
		'include_children' => false,
	);
}

if ( count( $ra_tax_query ) > 1 ) {
	$ra_tax_query['relation'] = 'AND';
}

if ( $ra_tax_query ) {
	$ra_args['tax_query'] = $ra_tax_query;
}

/*
 * Destination is a post relationship, not a taxonomy: the importer stores the
 * related city IDs and the tour's own destination link. Filter by the
 * destination's imported source id.
 */
if ( '' !== $ra_destination ) {
	$ra_destination_post = get_posts(
		array(
			'post_type'              => 'ra_destination',
			'name'                   => $ra_destination,
			'posts_per_page'         => 1,
			'post_status'            => 'publish',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'lang'                   => '',
		)
	);

	if ( $ra_destination_post ) {
		$ra_args['s'] = ra_destination_search_term( (int) $ra_destination_post[0] );
	} else {
		$ra_bad_filter = true;
	}
}

// post__in with an empty array returns nothing, which is the honest answer
// for a filter value that matches no term.
if ( $ra_bad_filter ) {
	$ra_args['post__in'] = array( 0 );
}

$ra_tours = new WP_Query( $ra_args );
$ra_total = (int) $ra_tours->found_posts;
?>

<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

<main id="main" class="site-main" tabindex="-1">
	<header class="page-header">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'Lịch trình gợi ý', 'realistic-asia' ); ?></p>
			<h1><?php esc_html_e( 'Hành trình', 'realistic-asia' ); ?></h1>
			<p class="lead">
				<?php esc_html_e( 'Những lịch trình mẫu để bắt đầu. Mọi hành trình đều có thể điều chỉnh theo ý bạn.', 'realistic-asia' ); ?>
			</p>
		</div>
	</header>

	<section class="section">
		<div class="container">
			<?php get_template_part( 'template-parts/sections/tour-filters' ); ?>

			<p class="results-count" role="status">
				<?php
				$ra_showing = min( count( $ra_tours->posts ), $ra_total );
				printf(
					/* translators: 1: number shown, 2: total results. */
					esc_html__( 'Hiển thị %1$d trong %2$d hành trình', 'realistic-asia' ),
					(int) $ra_showing,
					$ra_total
				);
				?>
			</p>

			<?php if ( $ra_tours->have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( $ra_tours->have_posts() ) :
						$ra_tours->the_post();
						get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h2' ) );
					endwhile;
					wp_reset_postdata();
					?>
				</div>

				<?php
				$ra_links = paginate_links(
					array(
						'total'     => (int) $ra_tours->max_num_pages,
						'current'   => $ra_paged,
						'mid_size'  => 1,
						'prev_text' => __( 'Trước', 'realistic-asia' ),
						'next_text' => __( 'Sau', 'realistic-asia' ),
						'add_args'  => array_filter(
							array(
								'diem-den'   => $ra_destination,
								'thoi-luong' => $ra_duration,
								'phong-cach' => $ra_style,
							)
						),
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
					<p class="empty-state__title"><?php esc_html_e( 'Không có kết quả phù hợp', 'realistic-asia' ); ?></p>
					<p><?php esc_html_e( 'Thử bỏ bớt bộ lọc, hoặc cho chúng tôi biết mong muốn của bạn.', 'realistic-asia' ); ?></p>
					<p>
						<a class="button button--secondary" href="<?php echo esc_url( (string) get_post_type_archive_link( 'ra_tour' ) ); ?>">
							<?php esc_html_e( 'Xóa bộ lọc', 'realistic-asia' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
