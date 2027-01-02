<?php
/**
 * Translation review page.
 *
 * The 33 Vietnamese translations sit as drafts, so their public URLs 404 and
 * WordPress preview links need a login. Neither helps a reviewer who just
 * wants to read the copy.
 *
 * This serves a single read-only page at /duyet-ban-dich/ listing every draft
 * with its Vietnamese text beside the English original, so the two can be
 * compared without an account.
 *
 * Only reachable on a staging host, and noindexed. Remove this file once the
 * translations are approved.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

const RA_REVIEW_SLUG = 'duyet-ban-dich';

/**
 * Register the review route.
 */
function ra_review_rewrite(): void {
	add_rewrite_rule( '^' . RA_REVIEW_SLUG . '/?$', 'index.php?ra_review=1', 'top' );
}
add_action( 'init', 'ra_review_rewrite' );

/**
 * Register the query var the route sets.
 *
 * @param string[] $vars Existing query vars.
 * @return string[]
 */
function ra_review_query_var( array $vars ): array {
	$vars[] = 'ra_review';

	return $vars;
}
add_filter( 'query_vars', 'ra_review_query_var' );

/**
 * Collect every Vietnamese translation with its English counterpart.
 *
 * @return array<int,array<string,mixed>>
 */
function ra_review_pairs(): array {
	$pairs = array();

	foreach ( array( 'ra_tour', 'ra_destination', 'page' ) as $post_type ) {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'draft', 'publish' ),
				'posts_per_page' => -1,
				'lang'           => 'vi',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		foreach ( $posts as $vi ) {
			$english_id = (int) get_post_meta( $vi->ID, 'ra_translation_of', true );

			if ( ! $english_id && function_exists( 'pll_get_post' ) ) {
				$english_id = (int) pll_get_post( $vi->ID, 'en' );
			}

			$english = $english_id ? get_post( $english_id ) : null;

			/*
			 * WordPress ships a default privacy policy full of "Suggested text"
			 * placeholders. Showing it as the source to compare against is
			 * misleading; there is no real original for those pages.
			 */
			if ( $english && false !== strpos( $english->post_content, 'Suggested text:' ) ) {
				$english = null;
			}

			$pairs[] = array(
				'type'   => $post_type,
				'status' => $vi->post_status,
				'vi'     => $vi,
				'en'     => $english,
			);
		}
	}

	return $pairs;
}

/**
 * Render the review page.
 */
function ra_review_render(): void {
	if ( ! get_query_var( 'ra_review' ) ) {
		return;
	}

	// Only on a preview host. Never expose this from production.
	if ( function_exists( 'ra_is_staging' ) && ! ra_is_staging() && ! is_user_logged_in() ) {
		return;
	}

	$pairs = ra_review_pairs();

	status_header( 200 );
	nocache_headers();

	get_header();
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="section">
			<div class="container">
				<p class="eyebrow"><?php esc_html_e( 'Rà soát nội dung', 'realistic-asia' ); ?></p>
				<h1><?php esc_html_e( 'Bản dịch tiếng Việt', 'realistic-asia' ); ?></h1>
				<p class="lead">
					<?php
					printf(
						/* translators: %d: number of translations. */
						esc_html__( '%d bản dịch đang chờ duyệt. Bản tiếng Anh gốc nằm bên phải để đối chiếu.', 'realistic-asia' ),
						count( $pairs )
					);
					?>
				</p>
				<p class="field__hint">
					<?php esc_html_e( 'Trang này chỉ dùng để rà soát và sẽ được gỡ bỏ sau khi nội dung được duyệt.', 'realistic-asia' ); ?>
				</p>
			</div>
		</header>

		<div class="container">
			<?php if ( ! $pairs ) : ?>
				<div class="empty-state">
					<p class="empty-state__title"><?php esc_html_e( 'Chưa có bản dịch nào', 'realistic-asia' ); ?></p>
				</div>
			<?php endif; ?>

			<?php
			$labels = array(
				'page'           => __( 'Trang', 'realistic-asia' ),
				'ra_destination' => __( 'Điểm đến', 'realistic-asia' ),
				'ra_tour'        => __( 'Hành trình', 'realistic-asia' ),
			);

			$current_type = '';

			foreach ( $pairs as $pair ) :
				if ( $pair['type'] !== $current_type ) {
					$current_type = $pair['type'];
					printf( '<h2 class="review-group">%s</h2>', esc_html( $labels[ $current_type ] ?? $current_type ) );
				}
				?>
				<article class="review-pair" id="tr-<?php echo (int) $pair['vi']->ID; ?>">
					<header class="review-pair__head">
						<h3><?php echo esc_html( $pair['vi']->post_title ); ?></h3>
						<span class="badge <?php echo 'draft' === $pair['status'] ? 'badge--demo' : ''; ?>">
							<?php echo esc_html( 'draft' === $pair['status'] ? __( 'Chờ duyệt', 'realistic-asia' ) : __( 'Đã đăng', 'realistic-asia' ) ); ?>
						</span>
					</header>

					<div class="review-pair__columns">
						<div class="review-pair__column">
							<p class="review-pair__label" lang="vi"><?php esc_html_e( 'Tiếng Việt', 'realistic-asia' ); ?></p>

							<?php if ( $pair['vi']->post_excerpt ) : ?>
								<p class="review-pair__excerpt"><?php echo esc_html( $pair['vi']->post_excerpt ); ?></p>
							<?php endif; ?>

							<div class="prose" lang="vi">
								<?php echo wp_kses_post( wpautop( $pair['vi']->post_content ) ); ?>
							</div>
						</div>

						<div class="review-pair__column">
							<p class="review-pair__label" lang="en"><?php esc_html_e( 'Bản gốc tiếng Anh', 'realistic-asia' ); ?></p>

							<?php if ( $pair['en'] ) : ?>
								<?php if ( $pair['en']->post_excerpt ) : ?>
									<p class="review-pair__excerpt" lang="en"><?php echo esc_html( $pair['en']->post_excerpt ); ?></p>
								<?php endif; ?>

								<div class="prose review-pair__source" lang="en">
									<?php echo wp_kses_post( wpautop( $pair['en']->post_content ) ); ?>
								</div>
							<?php else : ?>
								<p class="field__hint">
									<?php esc_html_e( 'Không có bản gốc để đối chiếu. Nội dung này được viết mới, không phải bản dịch.', 'realistic-asia' ); ?>
								</p>
							<?php endif; ?>
						</div>
					</div>

					<?php
					/*
					 * The itinerary is where most of the translation work sits,
					 * and it lives in meta rather than post_content. Showing only
					 * a progress count meant a reviewer could not actually read
					 * the part being reviewed.
					 */
					$itinerary    = ra_get_group( 'ra_itinerary', $pair['vi']->ID );
					$en_itinerary = $pair['en'] ? ra_get_group( 'ra_itinerary', $pair['en']->ID ) : array();

					if ( $itinerary ) :
						$translated = 0;

						foreach ( $itinerary as $day ) {
							if ( preg_match( '/[àáảãạăâđêôơư]/iu', (string) ( $day['title'] ?? '' ) ) ) {
								$translated++;
							}
						}
						?>
						<p class="review-pair__meta">
							<?php
							printf(
								/* translators: 1: translated days, 2: total days. */
								esc_html__( 'Lịch trình: %1$d/%2$d ngày đã dịch', 'realistic-asia' ),
								(int) $translated,
								count( $itinerary )
							);
							?>
						</p>

						<details class="review-itinerary">
							<summary><?php esc_html_e( 'Xem lịch trình theo ngày', 'realistic-asia' ); ?></summary>

							<?php foreach ( $itinerary as $index => $day ) : ?>
								<?php
								$is_translated = (bool) preg_match( '/[àáảãạăâđêôơư]/iu', (string) ( $day['title'] ?? '' ) );
								$source_day    = $en_itinerary[ $index ] ?? null;
								?>
								<div class="review-day">
									<p class="review-day__label">
										<?php
										printf(
											/* translators: %d: day number. */
											esc_html__( 'Ngày %d', 'realistic-asia' ),
											(int) ( $day['day_from'] ?? $index + 1 )
										);
										?>
										<?php if ( ! $is_translated ) : ?>
											<span class="badge badge--language" lang="en">EN</span>
										<?php endif; ?>
									</p>

									<div class="review-pair__columns">
										<div class="review-pair__column">
											<h4 class="review-day__title"><?php echo esc_html( $day['title'] ?? '' ); ?></h4>
											<div class="prose" lang="<?php echo $is_translated ? 'vi' : 'en'; ?>">
												<?php echo wp_kses_post( (string) ( $day['description'] ?? '' ) ); ?>
											</div>
										</div>

										<div class="review-pair__column">
											<?php if ( $source_day ) : ?>
												<h4 class="review-day__title" lang="en"><?php echo esc_html( $source_day['title'] ?? '' ); ?></h4>
												<div class="prose review-pair__source" lang="en">
													<?php echo wp_kses_post( (string) ( $source_day['description'] ?? '' ) ); ?>
												</div>
											<?php endif; ?>
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</details>
					<?php endif; ?>
				</article>
			<?php endforeach; ?>
		</div>
	</main>
	<?php
	get_footer();
	exit;
}
add_action( 'template_redirect', 'ra_review_render' );

/**
 * Never index the review page (via core `wp_robots` filter).
 *
 * @param array<string,bool|string> $robots Robots directives.
 * @return array<string,bool|string>
 */
function ra_review_noindex( array $robots ): array {
	if ( get_query_var( 'ra_review' ) ) {
		return array(
			'noindex'  => true,
			'nofollow' => true,
		);
	}

	return $robots;
}
add_filter( 'wp_robots', 'ra_review_noindex', 90 );
