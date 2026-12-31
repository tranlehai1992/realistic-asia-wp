<?php
/**
 * Template Name: Tin tức & Cập nhật (Travel Updates)
 *
 * Matches realisticasia.com/travel-news:
 * - Resources 3-tab sub-navigation ("Travel Updates" active)
 * - Centered patterned header ("News for travel partners")
 * - Compact Search bar
 * - Split featured update card + 3-column updates archive grid
 * - Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_lang     = ra_current_lang();
$ra_nav      = ra_get_nav_data();
$ra_tour_url = $ra_nav['tour_archive'] ?: home_url( '/hanh-trinh/' );
$ra_stories  = $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' );
$ra_self_url = (string) get_permalink();
$ra_keyword  = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$ra_args = array(
	'post_type'      => 'post',
	'post_status'    => 'publish',
	'posts_per_page' => 10,
	'lang'           => $ra_lang,
);
if ( '' !== $ra_keyword ) {
	$ra_args['s'] = $ra_keyword;
}

$ra_updates = new WP_Query( $ra_args );
if ( count( $ra_updates->posts ) < 4 && '' === $ra_keyword ) {
	$ra_args['lang'] = '';
	$ra_updates      = new WP_Query( $ra_args );
}

$ra_posts = $ra_updates->posts;
$ra_first = ! empty( $ra_posts ) ? array_shift( $ra_posts ) : null;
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

			<form class="blog-search-bar blog-search-bar--simple" method="get" action="<?php echo esc_url( $ra_self_url ); ?>" role="search">
				<label class="blog-search-bar__input-wrap">
					<span class="screen-reader-text"><?php esc_html_e( 'Tìm bản tin cập nhật', 'realistic-asia' ); ?></span>
					<?php echo ra_icon( 'search', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					<input type="search" name="q" value="<?php echo esc_attr( $ra_keyword ); ?>" placeholder="<?php esc_attr_e( 'Tìm bản tin, tuyến bay hoặc quy định nhập cảnh', 'realistic-asia' ); ?>">
				</label>
				<button type="submit" class="blog-search-bar__submit"><?php esc_html_e( 'Tìm kiếm', 'realistic-asia' ); ?></button>
			</form>
		</div>
	</header>

	<section class="band band--ivory">
		<div class="container">
			<?php if ( $ra_first instanceof WP_Post ) : ?>
				<?php
				$ra_fid   = (int) $ra_first->ID;
				$ra_fimg  = ra_tour_thumbnail_id( $ra_fid );
				$ra_fcats = get_the_category( $ra_fid );
				?>
				<article class="news-feature">
					<?php if ( $ra_fimg ) : ?>
						<a class="news-feature__media" href="<?php echo esc_url( (string) get_permalink( $ra_fid ) ); ?>" tabindex="-1" aria-hidden="true">
							<?php ra_image( $ra_fimg, 'ra-hero' ); ?>
						</a>
					<?php endif; ?>
					<div class="news-feature__body">
						<p class="card__kicker">
							<?php if ( ! empty( $ra_fcats ) ) : ?>
								<span><?php echo esc_html( $ra_fcats[0]->name ); ?></span> ·
							<?php endif; ?>
							<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $ra_fid ) ); ?>">
								<?php echo esc_html( (string) get_the_date( '', $ra_fid ) ); ?>
							</time>
						</p>
						<h2 class="news-feature__title">
							<a href="<?php echo esc_url( (string) get_permalink( $ra_fid ) ); ?>"><?php echo esc_html( get_the_title( $ra_fid ) ); ?></a>
						</h2>
						<p class="news-feature__excerpt">
							<?php echo esc_html( wp_trim_words( get_the_excerpt( $ra_fid ) ?: wp_strip_all_tags( $ra_first->post_content ), 34 ) ); ?>
						</p>
						<a class="editorial-link" href="<?php echo esc_url( (string) get_permalink( $ra_fid ) ); ?>">
							<?php esc_html_e( 'Đọc bài viết', 'realistic-asia' ); ?>
						</a>
					</div>
				</article>
			<?php endif; ?>

			<?php if ( ! empty( $ra_posts ) ) : ?>
				<div class="grid grid--3 grid--editorial">
					<?php
					global $post;
					foreach ( $ra_posts as $ra_p ) :
						$post = $ra_p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
						setup_postdata( $post );
						get_template_part( 'template-parts/cards/post', null, array( 'heading' => 'h3' ) );
					endforeach;
					wp_reset_postdata();
					?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<?php get_template_part( 'template-parts/global/cta-dark' ); ?>
</main>
<?php
get_footer();
