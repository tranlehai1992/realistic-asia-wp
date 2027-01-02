<?php
/**
 * Blog & Travel Update article matching realisticasia.com/travel-blogs/{id}-{slug}:
 * - Full-bleed editorial Hero with Insights/Travel Updates + Destination kicker,
 *   Cormorant Garamond H1, localized date, Unicode-safe reading time & editorial byline
 * - 2-column editorial layout: rich prose (figures, tables, RA tip callout, FAQ cards)
 *   + sticky sidebar with Deep Forest partner card & numbered "In this article" TOC
 * - Destination-scoped Related Stories ("More on Vietnam" + "See all")
 * - Deep Forest partner closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_id            = (int) get_the_ID();
	$ra_lang          = ra_current_lang();
	$ra_nav           = ra_get_nav_data();
	$ra_stories_url   = $ra_nav['stories_url'] ?: home_url( '/cau-chuyen/' );
	$ra_news_url      = (string) ( $ra_nav['news_url'] ?? ra_get_page_url( 'tin-tuc-cap-nhat', '/tin-tuc-cap-nhat/' ) );
	$ra_contact_url   = $ra_nav['contact_url'] ?: home_url( '/lien-he/' );
	$ra_partner_url   = add_query_arg( 'nhu-cau', 'partner', $ra_contact_url );
	$ra_agent_hub_url = (string) apply_filters( 'ra_agent_hub_url', $ra_partner_url );

	$ra_cat_slugs     = wp_get_post_categories( $ra_id, array( 'fields' => 'slugs' ) );
	$ra_is_news       = ( in_array( 'news', $ra_cat_slugs, true ) || in_array( 'news-en', $ra_cat_slugs, true ) )
		&& ! in_array( 'blogs', $ra_cat_slugs, true )
		&& ! in_array( 'blogs-en', $ra_cat_slugs, true );

	$ra_section_label = $ra_is_news
		? __( 'Tin tức & Cập nhật', 'realistic-asia' )
		: __( 'Góc nhìn & Cảm hứng', 'realistic-asia' );
	$ra_section_url   = $ra_is_news ? $ra_news_url : $ra_stories_url;
	$ra_topic_param   = ( $ra_is_news && 'en' === $ra_lang ) ? 'topic' : 'chu-de';
	$ra_topic         = ra_post_primary_topic( $ra_id );
	$ra_topic_url     = ( $ra_topic instanceof WP_Term )
		? add_query_arg( $ra_topic_param, $ra_topic->slug, $ra_section_url )
		: $ra_section_url;

	$ra_raw_content   = (string) get_the_content();
	$ra_minutes       = ra_reading_time_minutes( $ra_raw_content );
	$ra_rendered      = (string) apply_filters( 'the_content', $ra_raw_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	$ra_article_parts = ra_prepare_article_toc( $ra_rendered );
	$ra_body_html     = $ra_article_parts['html'];
	$ra_toc           = $ra_article_parts['toc'];

	$ra_hero_id       = ra_tour_thumbnail_id( $ra_id );
	$ra_enquiry_note  = sprintf(
		/* translators: %s: article title. */
		__( 'Quan tâm từ bài viết: %s', 'realistic-asia' ),
		get_the_title( $ra_id )
	);
	$ra_aside_cta_url = add_query_arg( 'ghi-chu', $ra_enquiry_note, $ra_contact_url );

	// Query up to 3 related articles in the same destination/topic first, then backfill.
	$ra_rel_posts = array();
	$ra_exclude   = array( $ra_id );
	if ( $ra_topic instanceof WP_Term ) {
		$ra_rel_primary = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'post__not_in'   => $ra_exclude,
				'cat'            => (int) $ra_topic->term_id,
				'lang'           => $ra_lang,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		$ra_rel_posts = $ra_rel_primary->posts;
		foreach ( $ra_rel_posts as $ra_rp ) {
			$ra_exclude[] = (int) $ra_rp->ID;
		}
	}
	if ( count( $ra_rel_posts ) < 3 ) {
		$ra_rel_fill = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 3 - count( $ra_rel_posts ),
				'post__not_in'   => $ra_exclude,
				'lang'           => $ra_lang,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
		$ra_rel_posts = array_merge( $ra_rel_posts, $ra_rel_fill->posts );
	}
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="entry entry--article">
		<header class="dst-hero dst-hero--compact article-hero">
			<?php if ( $ra_hero_id ) : ?>
				<div class="dst-hero__media" aria-hidden="true">
					<?php ra_image( $ra_hero_id, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
				</div>
			<?php endif; ?>
			<div class="container dst-hero__inner">
				<p class="eyebrow eyebrow--gold article-hero__kicker">
					<a href="<?php echo esc_url( $ra_section_url ); ?>"><?php echo esc_html( $ra_section_label ); ?></a>
					<?php if ( $ra_topic instanceof WP_Term ) : ?>
						<span class="article-hero__sep" aria-hidden="true">—</span>
						<a href="<?php echo esc_url( $ra_topic_url ); ?>"><?php echo esc_html( $ra_topic->name ); ?></a>
					<?php endif; ?>
				</p>
				<h1 class="dst-hero__title article-hero__title"><?php the_title(); ?></h1>
				<p class="article-hero__meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
						<?php echo esc_html( ra_format_editorial_date( $ra_id, $ra_lang ) ); ?>
					</time>
					<span>
						<?php
						printf(
							/* translators: %d: estimated minutes to read. */
							esc_html__( '%d phút đọc', 'realistic-asia' ),
							$ra_minutes
						);
						?>
					</span>
					<span><?php esc_html_e( 'Đội ngũ chuyên gia Realistic Asia', 'realistic-asia' ); ?></span>
				</p>
			</div>
		</header>

		<section class="band band--ivory article-shell">
			<div class="container article-layout">
				<div class="article-layout__main prose article-prose">
					<?php echo $ra_body_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress `the_content` filtered post body. ?>
				</div>

				<aside class="article-layout__aside">
					<div class="article-partner-card">
						<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
						<h2 class="article-partner-card__title"><?php esc_html_e( 'Biến cảm hứng này thành hành trình riêng', 'realistic-asia' ); ?></h2>
						<p class="article-partner-card__text">
							<?php esc_html_e( 'Đội ngũ bản địa của chúng tôi có thể đưa những điểm đến trong bài viết này vào lịch trình thiết kế riêng cho khách của bạn kèm báo giá đối tác.', 'realistic-asia' ); ?>
						</p>
						<a class="button button--gold button--block" href="<?php echo esc_url( $ra_aside_cta_url ); ?>">
							<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
						</a>
					</div>

					<?php if ( count( $ra_toc ) >= 2 ) : ?>
						<nav class="article-toc" aria-label="<?php esc_attr_e( 'Mục lục bài viết', 'realistic-asia' ); ?>">
							<p class="article-toc__heading"><?php esc_html_e( 'Trong bài viết này', 'realistic-asia' ); ?></p>
							<ol class="article-toc__list">
								<?php foreach ( $ra_toc as $ra_idx => $ra_item ) : ?>
									<li class="article-toc__item">
										<a class="article-toc__link" href="#<?php echo esc_attr( $ra_item['id'] ); ?>">
											<span class="article-toc__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $ra_idx + 1 ) ); ?></span>
											<span><?php echo esc_html( $ra_item['label'] ); ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ol>
						</nav>
					<?php endif; ?>
				</aside>
			</div>
		</section>

		<?php if ( ! empty( $ra_rel_posts ) ) : ?>
			<section class="band band--stone article-related">
				<div class="container">
					<header class="article-related__head">
						<h2>
							<?php
							if ( $ra_topic instanceof WP_Term ) {
								printf(
									/* translators: %s: destination or topic category name. */
									esc_html__( 'Thêm bài viết về %s', 'realistic-asia' ),
									esc_html( $ra_topic->name )
								);
							} else {
								esc_html_e( 'Bài viết liên quan', 'realistic-asia' );
							}
							?>
						</h2>
						<a class="editorial-link" href="<?php echo esc_url( $ra_topic_url ); ?>">
							<?php esc_html_e( 'Xem tất cả', 'realistic-asia' ); ?>
						</a>
					</header>
					<div class="grid grid--3 grid--editorial">
						<?php
						global $post;
						foreach ( $ra_rel_posts as $ra_rp ) :
							$post = $ra_rp; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
							setup_postdata( $post );
							get_template_part( 'template-parts/cards/post', null, array( 'heading' => 'h3' ) );
						endforeach;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'eyebrow'         => __( 'Dành cho đối tác lữ hành', 'realistic-asia' ),
				'title'           => __( 'Đang lên kế hoạch hành trình tương tự cho khách hàng?', 'realistic-asia' ),
				'lead'            => __( 'Chia sẻ yêu cầu của bạn và đội ngũ bản địa của chúng tôi sẽ gửi lại đề xuất thiết kế riêng, thường trong vòng 24 đến 48 giờ. Chúng tôi đã thiết kế hành trình khắp châu Á suốt 15 năm.', 'realistic-asia' ),
				'primary_label'   => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
				'primary_url'     => $ra_contact_url,
				'secondary_label' => __( 'Bảng giá đối tác tại Cổng đối tác', 'realistic-asia' ),
				'secondary_url'   => $ra_agent_hub_url,
				'divider'         => true,
			)
		);
		?>
	</article>
	</main>
	<?php
endwhile;

get_footer();
