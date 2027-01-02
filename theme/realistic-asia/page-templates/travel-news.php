<?php
/**
 * Template Name: Tin tức & Cập nhật (Travel Updates)
 *
 * Matches realisticasia.com/travel-news:
 * - Resources 3-tab sub-navigation ("Travel Updates" active)
 * - Centered patterned header ("News for travel partners")
 * - Search + grouped Topic dropdown filter bar ("Destinations" & "Themes")
 * - Split featured top update on page 1 unfiltered + 2-column compact horizontal rows
 * - Centered boxed pagination (12 updates per page)
 * - Deep Forest partner closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_lang          = ra_current_lang();
$ra_nav           = ra_get_nav_data();
$ra_tour_url      = $ra_nav['tour_archive'] ?: home_url( '/hanh-trinh/' );
$ra_stories       = $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' );
$ra_contact_url   = $ra_nav['contact_url'] ?: home_url( '/lien-he/' );
$ra_partner_url   = add_query_arg( 'nhu-cau', 'partner', $ra_contact_url );
$ra_agent_hub_url = (string) apply_filters( 'ra_agent_hub_url', $ra_partner_url );
$ra_self_url      = (string) get_permalink();

$ra_paged       = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$ra_keyword     = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_topic_param = 'en' === $ra_lang ? 'topic' : 'chu-de';
$ra_topic       = '';
if ( isset( $_GET[ $ra_topic_param ] ) && '' !== trim( (string) wp_unslash( $_GET[ $ra_topic_param ] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ra_topic = sanitize_title( (string) wp_unslash( $_GET[ $ra_topic_param ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
} elseif ( isset( $_GET['topic'] ) && '' !== trim( (string) wp_unslash( $_GET['topic'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ra_topic = sanitize_title( (string) wp_unslash( $_GET['topic'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
} elseif ( isset( $_GET['chu-de'] ) && '' !== trim( (string) wp_unslash( $_GET['chu-de'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ra_topic = sanitize_title( (string) wp_unslash( $_GET['chu-de'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

$ra_find_cat = static function ( string $slug ): ?WP_Term {
	$found = get_terms(
		array(
			'taxonomy'   => 'category',
			'slug'       => $slug,
			'hide_empty' => false,
			'lang'       => '',
			'number'     => 1,
		)
	);
	return ( ! is_wp_error( $found ) && ! empty( $found ) && $found[0] instanceof WP_Term ) ? $found[0] : null;
};

$ra_news_slug    = 'en' === $ra_lang ? 'news-en' : 'news';
$ra_news_term    = $ra_find_cat( $ra_news_slug );
$ra_topic_groups = ra_news_topic_groups( $ra_lang );

// Normalize topic slug across language variants (e.g. ?topic=vietnam on EN resolves to vietnam-en).
$ra_topic_term = null;
if ( '' !== $ra_topic ) {
	$ra_try = $ra_find_cat( $ra_topic );
	if ( 'en' === $ra_lang && '-en' !== substr( $ra_topic, -3 ) ) {
		$ra_en_try = $ra_find_cat( $ra_topic . '-en' );
		if ( $ra_en_try instanceof WP_Term ) {
			$ra_try = $ra_en_try;
		}
	} elseif ( 'vi' === $ra_lang && '-en' === substr( $ra_topic, -3 ) ) {
		$ra_vi_try = $ra_find_cat( substr( $ra_topic, 0, -3 ) );
		if ( $ra_vi_try instanceof WP_Term ) {
			$ra_try = $ra_vi_try;
		}
	}
	if ( $ra_try instanceof WP_Term ) {
		$ra_topic_term = $ra_try;
		$ra_topic      = (string) $ra_try->slug;
	}
}

$ra_tax_query = array( 'relation' => 'AND' );
if ( $ra_news_term instanceof WP_Term ) {
	$ra_tax_query[] = array(
		'taxonomy' => 'category',
		'field'    => 'term_id',
		'terms'    => array( (int) $ra_news_term->term_id ),
	);
}
if ( $ra_topic_term instanceof WP_Term ) {
	$ra_tax_query[] = array(
		'taxonomy' => 'category',
		'field'    => 'term_id',
		'terms'    => array( (int) $ra_topic_term->term_id ),
	);
}

$ra_args = array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'posts_per_page' => 12,
	'paged'          => $ra_paged,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'lang'           => $ra_lang,
);
if ( count( $ra_tax_query ) > 1 ) {
	$ra_args['tax_query'] = $ra_tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
}
if ( '' !== $ra_keyword ) {
	$ra_args['s'] = $ra_keyword;
}

$ra_updates    = new WP_Query( $ra_args );
$ra_is_filtered = ( '' !== $ra_keyword || null !== $ra_topic_term );
$ra_posts      = $ra_updates->posts;
$ra_show_lead  = ( 1 === $ra_paged && ! $ra_is_filtered && ! empty( $ra_posts ) );
$ra_first      = $ra_show_lead ? array_shift( $ra_posts ) : null;
?>
<main id="main" class="site-main" tabindex="-1">
	<nav class="subnav-tabs" aria-label="<?php esc_attr_e( 'Tài nguyên cho đối tác', 'realistic-asia' ); ?>">
		<div class="container subnav-tabs__inner">
			<a href="<?php echo esc_url( $ra_tour_url ); ?>">
				<?php esc_html_e( 'Hành trình sẵn sàng triển khai', 'realistic-asia' ); ?>
			</a>
			<a class="is-active" href="<?php echo esc_url( $ra_self_url ); ?>" aria-current="page">
				<?php esc_html_e( 'Tin tức & Cập nhật', 'realistic-asia' ); ?>
			</a>
			<a href="<?php echo esc_url( $ra_stories ); ?>">
				<?php esc_html_e( 'Góc nhìn & Cảm hứng', 'realistic-asia' ); ?>
			</a>
		</div>
	</nav>

	<header class="page-hero page-hero--editorial band--pat-arches">
		<div class="container">
			<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Tin tức & Cập nhật', 'realistic-asia' ); ?></p>
			<h1 class="page-hero__title"><?php esc_html_e( 'Tin cập nhật dành cho đối tác lữ hành', 'realistic-asia' ); ?></h1>
			<p class="page-hero__lead">
				<?php esc_html_e( 'Đường bay và tuyến mới, lịch lễ hội, quy định xuất nhập cảnh và tin tức hoạt động từ các văn phòng của chúng tôi tại Việt Nam, Thái Lan, Campuchia và Lào.', 'realistic-asia' ); ?>
			</p>

			<form class="blog-search-bar" method="get" action="<?php echo esc_url( $ra_self_url ); ?>" role="search">
				<label class="blog-search-bar__input-wrap">
					<span class="screen-reader-text"><?php esc_html_e( 'Tìm bản tin cập nhật', 'realistic-asia' ); ?></span>
					<?php echo ra_icon( 'search', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					<input type="search" name="q" value="<?php echo esc_attr( $ra_keyword ); ?>" placeholder="<?php esc_attr_e( 'Tìm bản tin, tuyến bay hoặc nhập cảnh', 'realistic-asia' ); ?>">
				</label>

				<label class="blog-search-bar__select-wrap">
					<span class="filter-strip__label"><?php esc_html_e( 'Chủ đề', 'realistic-asia' ); ?></span>
					<select name="<?php echo esc_attr( $ra_topic_param ); ?>">
						<option value=""><?php esc_html_e( 'Tất cả chủ đề', 'realistic-asia' ); ?></option>
						<?php if ( ! empty( $ra_topic_groups['destinations'] ) ) : ?>
							<optgroup label="<?php esc_attr_e( 'Điểm đến', 'realistic-asia' ); ?>">
								<?php foreach ( $ra_topic_groups['destinations'] as $ra_term ) : ?>
									<option value="<?php echo esc_attr( $ra_term->slug ); ?>" <?php selected( $ra_topic, $ra_term->slug ); ?>>
										<?php echo esc_html( $ra_term->name ); ?>
									</option>
								<?php endforeach; ?>
							</optgroup>
						<?php endif; ?>
						<?php if ( ! empty( $ra_topic_groups['themes'] ) ) : ?>
							<optgroup label="<?php esc_attr_e( 'Chủ đề du lịch', 'realistic-asia' ); ?>">
								<?php foreach ( $ra_topic_groups['themes'] as $ra_term ) : ?>
									<option value="<?php echo esc_attr( $ra_term->slug ); ?>" <?php selected( $ra_topic, $ra_term->slug ); ?>>
										<?php echo esc_html( $ra_term->name ); ?>
									</option>
								<?php endforeach; ?>
							</optgroup>
						<?php endif; ?>
					</select>
				</label>

				<button type="submit" class="blog-search-bar__submit"><?php esc_html_e( 'Tìm kiếm', 'realistic-asia' ); ?></button>
			</form>
		</div>
	</header>

	<section class="band band--ivory">
		<div class="container">
			<?php if ( $ra_is_filtered ) : ?>
				<div class="news-filter-summary">
					<p class="news-filter-summary__count">
						<?php
						printf(
							/* translators: %d: number of matching news updates. */
							esc_html__( 'Tìm thấy %d bản tin', 'realistic-asia' ),
							(int) $ra_updates->found_posts
						);
						if ( $ra_topic_term instanceof WP_Term ) {
							echo ' · <strong>' . esc_html( $ra_topic_term->name ) . '</strong>';
						}
						if ( '' !== $ra_keyword ) {
							echo ' · “' . esc_html( $ra_keyword ) . '”';
						}
						?>
					</p>
					<a class="editorial-link" href="<?php echo esc_url( $ra_self_url ); ?>">
						<?php esc_html_e( 'Xóa bộ lọc', 'realistic-asia' ); ?>
					</a>
				</div>
			<?php endif; ?>

			<?php if ( $ra_first instanceof WP_Post ) : ?>
				<?php
				$ra_fid    = (int) $ra_first->ID;
				$ra_fimg   = ra_tour_thumbnail_id( $ra_fid );
				$ra_ftopic = ra_post_primary_topic( $ra_fid );
				$ra_fex    = trim( (string) get_post_field( 'post_excerpt', $ra_fid ) );
				if ( '' === $ra_fex ) {
					$ra_fex = wp_trim_words( wp_strip_all_tags( (string) $ra_first->post_content ), 28 );
				}
				?>
				<article class="news-feature">
					<?php if ( $ra_fimg ) : ?>
						<a class="news-feature__media" href="<?php echo esc_url( (string) get_permalink( $ra_fid ) ); ?>" tabindex="-1" aria-hidden="true">
							<?php ra_image( $ra_fimg, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
						</a>
					<?php endif; ?>
					<div class="news-feature__body">
						<p class="news-meta">
							<?php if ( $ra_ftopic instanceof WP_Term ) : ?>
								<span class="news-meta__topic"><?php echo esc_html( $ra_ftopic->name ); ?></span>
							<?php endif; ?>
							<time class="news-meta__date" datetime="<?php echo esc_attr( (string) get_the_date( 'c', $ra_fid ) ); ?>">
								<?php echo esc_html( ra_format_editorial_date( $ra_fid, $ra_lang ) ); ?>
							</time>
						</p>
						<h2 class="news-feature__title">
							<a href="<?php echo esc_url( (string) get_permalink( $ra_fid ) ); ?>"><?php echo esc_html( get_the_title( $ra_fid ) ); ?></a>
						</h2>
						<?php if ( '' !== $ra_fex ) : ?>
							<p class="news-feature__excerpt"><?php echo esc_html( $ra_fex ); ?></p>
						<?php endif; ?>
						<a class="editorial-link" href="<?php echo esc_url( (string) get_permalink( $ra_fid ) ); ?>">
							<?php esc_html_e( 'Đọc bài viết', 'realistic-asia' ); ?>
						</a>
					</div>
				</article>
			<?php endif; ?>

			<?php if ( ! empty( $ra_posts ) ) : ?>
				<div class="news-list">
					<?php foreach ( $ra_posts as $ra_p ) : ?>
						<?php
						$ra_pid    = (int) $ra_p->ID;
						$ra_pimg   = ra_tour_thumbnail_id( $ra_pid );
						$ra_ptopic = ra_post_primary_topic( $ra_pid );
						$ra_purl   = (string) get_permalink( $ra_pid );
						?>
						<article class="news-row">
							<?php if ( $ra_pimg ) : ?>
								<a class="news-row__media" href="<?php echo esc_url( $ra_purl ); ?>" tabindex="-1" aria-hidden="true">
									<?php ra_image( $ra_pimg, 'ra-card' ); ?>
								</a>
							<?php endif; ?>
							<div class="news-row__body">
								<p class="news-meta">
									<?php if ( $ra_ptopic instanceof WP_Term ) : ?>
										<span class="news-meta__topic"><?php echo esc_html( $ra_ptopic->name ); ?></span>
									<?php endif; ?>
									<time class="news-meta__date" datetime="<?php echo esc_attr( (string) get_the_date( 'c', $ra_pid ) ); ?>">
										<?php echo esc_html( ra_format_editorial_date( $ra_pid, $ra_lang ) ); ?>
									</time>
								</p>
								<h3 class="news-row__title">
									<a href="<?php echo esc_url( $ra_purl ); ?>"><?php echo esc_html( get_the_title( $ra_pid ) ); ?></a>
								</h3>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php elseif ( ! $ra_first instanceof WP_Post ) : ?>
				<div class="empty-state">
					<p class="empty-state__title"><?php esc_html_e( 'Không có bản tin phù hợp', 'realistic-asia' ); ?></p>
					<p>
						<a class="editorial-link" href="<?php echo esc_url( $ra_self_url ); ?>">
							<?php esc_html_e( 'Xem tất cả bản tin', 'realistic-asia' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>

			<?php
			if ( (int) $ra_updates->max_num_pages > 1 ) :
				$ra_add_args = array_filter(
					array(
						'q'             => $ra_keyword,
						$ra_topic_param => $ra_topic,
					),
					static fn( string $v ): bool => '' !== $v
				);
				$ra_links    = paginate_links(
					array(
						'base'      => trailingslashit( $ra_self_url ) . '%_%',
						'format'    => 'page/%#%/',
						'total'     => (int) $ra_updates->max_num_pages,
						'current'   => $ra_paged,
						'end_size'  => 1,
						'mid_size'  => 1,
						'prev_text' => __( 'Trước', 'realistic-asia' ),
						'next_text' => __( 'Sau', 'realistic-asia' ),
						'add_args'  => $ra_add_args,
					)
				);
				if ( $ra_links ) :
					?>
					<nav class="navigation pagination pagination--centered" aria-label="<?php esc_attr_e( 'Điều hướng trang', 'realistic-asia' ); ?>">
						<div class="nav-links"><?php echo wp_kses_post( (string) $ra_links ); ?></div>
					</nav>
					<?php
				endif;
			endif;
			?>
		</div>
	</section>

	<?php
	get_template_part(
		'template-parts/global/cta-dark',
		null,
		array(
			'eyebrow'         => __( 'Dành cho đối tác lữ hành', 'realistic-asia' ),
			'title'           => __( 'Cần trao đổi thêm về một thông tin cập nhật?', 'realistic-asia' ),
			'lead'            => __( 'Các văn phòng bản địa của chúng tôi có thể tư vấn rõ thay đổi này ảnh hưởng thế nào đến lịch trình của khách hàng. Gửi lời nhắn cho chúng tôi và đội ngũ sẽ phản hồi trong vòng 24 đến 48 giờ.', 'realistic-asia' ),
			'primary_label'   => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
			'primary_url'     => $ra_contact_url,
			'secondary_label' => __( 'Bảng giá đối tác tại Cổng đối tác', 'realistic-asia' ),
			'secondary_url'   => $ra_agent_hub_url,
			'divider'         => true,
		)
	);
	?>
</main>
<?php
get_footer();
