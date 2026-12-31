<?php
/**
 * Insights & Inspiration (Blog archive) matching realisticasia.com/travel-blogs:
 * - Resources 3-tab sub-navigation ("Insights & Inspiration" active)
 * - Centered patterned editorial header ("Stories from the ground")
 * - Compact Search + Topic filter strip + Category filter chips
 * - Magazine feature row (lead story left + "Also new" 3-item column right) on page 1
 * - 3-column editorial story grid + pagination + Deep Forest CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_lang       = ra_current_lang();
$ra_nav        = ra_get_nav_data();
$ra_tour_url   = $ra_nav['tour_archive'] ?: home_url( '/hanh-trinh/' );
$ra_news_url   = ra_get_page_url( 'tin-tuc-cap-nhat', '' );
$ra_stories    = $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' );
if ( '' === $ra_news_url || home_url( '/' ) === $ra_news_url ) {
	$ra_news_url = $ra_stories;
}

$ra_paged   = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$ra_keyword = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ra_cat     = isset( $_GET['chu-de'] ) ? sanitize_title( wp_unslash( $_GET['chu-de'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$ra_query_args = array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'posts_per_page' => 13,
	'paged'          => $ra_paged,
	'lang'           => $ra_lang,
);
if ( '' !== $ra_keyword ) {
	$ra_query_args['s'] = $ra_keyword;
}
if ( '' !== $ra_cat ) {
	$ra_query_args['category_name'] = $ra_cat;
}

$ra_blog = new WP_Query( $ra_query_args );
if ( count( $ra_blog->posts ) < 4 && '' === $ra_keyword && '' === $ra_cat ) {
	$ra_query_args['lang']               = '';
	$ra_query_args['ra_untranslated_ok'] = true;
	$ra_blog                             = new WP_Query( $ra_query_args );
}

$ra_categories = get_categories(
	array(
		'hide_empty' => true,
		'number'     => 10,
	)
);
$ra_show_featured = ( 1 === $ra_paged && '' === $ra_keyword && '' === $ra_cat && count( $ra_blog->posts ) >= 4 );
$ra_all_posts     = $ra_blog->posts;
$ra_lead_post     = $ra_show_featured ? array_shift( $ra_all_posts ) : null;
$ra_side_posts    = $ra_show_featured ? array_splice( $ra_all_posts, 0, 3 ) : array();
?>
<main id="main" class="site-main" tabindex="-1">
	<nav class="subnav-tabs" aria-label="<?php esc_attr_e( 'Tài nguyên cho đối tác', 'realistic-asia' ); ?>">
		<div class="container subnav-tabs__inner">
			<a href="<?php echo esc_url( $ra_tour_url ); ?>">
				<?php esc_html_e( 'Hành trình sẵn sàng triển khai', 'realistic-asia' ); ?>
			</a>
			<a href="<?php echo esc_url( $ra_news_url ); ?>">
				<?php esc_html_e( 'Tin tức & Cập nhật', 'realistic-asia' ); ?>
			</a>
			<a class="is-active" href="<?php echo esc_url( $ra_stories ); ?>" aria-current="page">
				<?php esc_html_e( 'Góc nhìn & Cảm hứng', 'realistic-asia' ); ?>
			</a>
		</div>
	</nav>

	<header class="page-hero page-hero--editorial band--pat-arches">
		<div class="container">
			<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Góc nhìn & Cảm hứng', 'realistic-asia' ); ?></p>
			<h1 class="page-hero__title"><?php esc_html_e( 'Những câu chuyện từ thực địa', 'realistic-asia' ); ?></h1>
			<p class="page-hero__lead">
				<?php esc_html_e( 'Ý tưởng, điểm đến và con người mà đội ngũ bản địa tin rằng khách hàng của bạn nên biết — đúc kết từ 15 năm thiết kế hành trình khắp châu Á.', 'realistic-asia' ); ?>
			</p>

			<form class="blog-search-bar" method="get" action="<?php echo esc_url( $ra_stories ); ?>" role="search">
				<label class="blog-search-bar__input-wrap">
					<span class="screen-reader-text"><?php esc_html_e( 'Tìm bài viết', 'realistic-asia' ); ?></span>
					<?php echo ra_icon( 'search', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					<input type="search" name="q" value="<?php echo esc_attr( $ra_keyword ); ?>" placeholder="<?php esc_attr_e( 'Tìm câu chuyện, điểm đến hoặc chủ đề', 'realistic-asia' ); ?>">
				</label>

				<label class="blog-search-bar__select-wrap">
					<span class="filter-strip__label"><?php esc_html_e( 'Chủ đề', 'realistic-asia' ); ?></span>
					<select name="chu-de">
						<option value=""><?php esc_html_e( 'Tất cả chủ đề', 'realistic-asia' ); ?></option>
						<?php foreach ( $ra_categories as $ra_c ) : ?>
							<option value="<?php echo esc_attr( $ra_c->slug ); ?>" <?php selected( $ra_cat, $ra_c->slug ); ?>>
								<?php echo esc_html( $ra_c->name ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>

				<button type="submit" class="blog-search-bar__submit"><?php esc_html_e( 'Tìm kiếm', 'realistic-asia' ); ?></button>
			</form>

			<?php if ( ! empty( $ra_categories ) ) : ?>
				<div class="blog-chips" aria-label="<?php esc_attr_e( 'Lọc theo chủ đề', 'realistic-asia' ); ?>">
					<a class="blog-chip<?php echo '' === $ra_cat ? ' is-active' : ''; ?>" href="<?php echo esc_url( $ra_stories ); ?>">
						<?php esc_html_e( 'Tất cả bài viết', 'realistic-asia' ); ?>
					</a>
					<?php foreach ( $ra_categories as $ra_c ) : ?>
						<a
							class="blog-chip<?php echo $ra_cat === $ra_c->slug ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( add_query_arg( 'chu-de', $ra_c->slug, $ra_stories ) ); ?>"
						>
							<?php echo esc_html( $ra_c->name ); ?>
							<span><?php echo (int) $ra_c->count; ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</header>

	<section class="band band--ivory">
		<div class="container">
			<?php if ( $ra_show_featured && $ra_lead_post instanceof WP_Post ) : ?>
				<div class="blog-featured">
					<?php
					$ra_lid   = (int) $ra_lead_post->ID;
					$ra_limg  = ra_tour_thumbnail_id( $ra_lid );
					$ra_lcats = get_the_category( $ra_lid );
					?>
					<article class="blog-lead-card">
						<?php if ( $ra_limg ) : ?>
							<a class="blog-lead-card__media" href="<?php echo esc_url( (string) get_permalink( $ra_lid ) ); ?>" tabindex="-1" aria-hidden="true">
								<?php ra_image( $ra_limg, 'ra-hero' ); ?>
							</a>
						<?php endif; ?>
						<p class="card__kicker">
							<?php if ( ! empty( $ra_lcats ) ) : ?>
								<span><?php echo esc_html( $ra_lcats[0]->name ); ?></span> ·
							<?php endif; ?>
							<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $ra_lid ) ); ?>">
								<?php echo esc_html( (string) get_the_date( '', $ra_lid ) ); ?>
							</time>
						</p>
						<h2 class="blog-lead-card__title">
							<a href="<?php echo esc_url( (string) get_permalink( $ra_lid ) ); ?>"><?php echo esc_html( get_the_title( $ra_lid ) ); ?></a>
						</h2>
						<p class="blog-lead-card__excerpt">
							<?php echo esc_html( wp_trim_words( get_the_excerpt( $ra_lid ) ?: wp_strip_all_tags( $ra_lead_post->post_content ), 30 ) ); ?>
						</p>
						<a class="editorial-link" href="<?php echo esc_url( (string) get_permalink( $ra_lid ) ); ?>">
							<?php esc_html_e( 'Đọc bài viết', 'realistic-asia' ); ?>
						</a>
					</article>

					<aside class="blog-also-new">
						<p class="blog-also-new__heading"><?php esc_html_e( 'Bài viết mới nhất', 'realistic-asia' ); ?></p>
						<div class="blog-also-new__list">
							<?php foreach ( $ra_side_posts as $ra_sp ) : ?>
								<?php
								$ra_sid   = (int) $ra_sp->ID;
								$ra_simg  = ra_tour_thumbnail_id( $ra_sid );
								$ra_scats = get_the_category( $ra_sid );
								?>
								<article class="blog-mini">
									<?php if ( $ra_simg ) : ?>
										<a class="blog-mini__media" href="<?php echo esc_url( (string) get_permalink( $ra_sid ) ); ?>" tabindex="-1" aria-hidden="true">
											<?php ra_image( $ra_simg, 'ra-card' ); ?>
										</a>
									<?php endif; ?>
									<div class="blog-mini__body">
										<p class="card__kicker">
											<?php if ( ! empty( $ra_scats ) ) : ?>
												<span><?php echo esc_html( $ra_scats[0]->name ); ?></span> ·
											<?php endif; ?>
											<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $ra_sid ) ); ?>">
												<?php echo esc_html( (string) get_the_date( '', $ra_sid ) ); ?>
											</time>
										</p>
										<h3 class="blog-mini__title">
											<a href="<?php echo esc_url( (string) get_permalink( $ra_sid ) ); ?>"><?php echo esc_html( get_the_title( $ra_sid ) ); ?></a>
										</h3>
									</div>
								</article>
							<?php endforeach; ?>
						</div>
					</aside>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $ra_all_posts ) ) : ?>
				<div class="grid grid--3 grid--editorial">
					<?php
					global $post;
					foreach ( $ra_all_posts as $ra_p ) :
						$post = $ra_p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
						setup_postdata( $post );
						get_template_part( 'template-parts/cards/post', null, array( 'heading' => 'h2' ) );
					endforeach;
					wp_reset_postdata();
					?>
				</div>

				<?php
				$ra_links = paginate_links(
					array(
						'total'     => (int) $ra_blog->max_num_pages,
						'current'   => $ra_paged,
						'mid_size'  => 1,
						'prev_text' => __( 'Trước', 'realistic-asia' ),
						'next_text' => __( 'Sau', 'realistic-asia' ),
						'add_args'  => array_filter( array( 'q' => $ra_keyword, 'chu-de' => $ra_cat ) ),
					)
				);
				if ( $ra_links ) :
					?>
					<nav class="navigation pagination" aria-label="<?php esc_attr_e( 'Điều hướng trang', 'realistic-asia' ); ?>">
						<div class="nav-links"><?php echo wp_kses_post( (string) $ra_links ); ?></div>
					</nav>
				<?php endif; ?>
			<?php elseif ( ! $ra_show_featured ) : ?>
				<div class="empty-state">
					<p class="empty-state__title"><?php esc_html_e( 'Chưa có bài viết phù hợp', 'realistic-asia' ); ?></p>
					<p><a class="editorial-link" href="<?php echo esc_url( $ra_stories ); ?>"><?php esc_html_e( 'Xem tất cả bài viết', 'realistic-asia' ); ?></a></p>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php get_template_part( 'template-parts/global/cta-dark' ); ?>
</main>
<?php
get_footer();
