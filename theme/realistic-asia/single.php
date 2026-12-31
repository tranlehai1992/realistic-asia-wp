<?php
/**
 * Blog article matching realisticasia.com/travel-blogs/{id}-{slug}:
 * - Full-bleed editorial Hero with category kicker, huge Cormorant Garamond H1,
 *   date + computed reading time + Realistic Asia editorial byline
 * - 2-column layout: crisp editorial prose left + sticky Deep Forest "Build this
 *   into a journey" partner CTA card right
 * - Related articles 3-col strip + Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_id      = (int) get_the_ID();
	$ra_cats    = get_the_category( $ra_id );
	$ra_cat     = ( $ra_cats && ! is_wp_error( $ra_cats ) ) ? $ra_cats[0] : null;
	$ra_words   = str_word_count( wp_strip_all_tags( (string) get_the_content() ) );
	$ra_minutes = max( 1, (int) ceil( $ra_words / 220 ) );
	$ra_hero_id = ra_tour_thumbnail_id( $ra_id );
	$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_stories = ra_get_nav_data()['stories_url'] ?: home_url( '/cau-chuyen/' );

	$ra_rel = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'post__not_in'   => array( $ra_id ),
			'lang'           => ra_current_lang(),
			'no_found_rows'  => true,
		)
	);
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
					<a href="<?php echo esc_url( $ra_stories ); ?>"><?php esc_html_e( 'Góc nhìn & Cảm hứng', 'realistic-asia' ); ?></a>
					<?php if ( $ra_cat instanceof WP_Term ) : ?>
						<span> — <?php echo esc_html( $ra_cat->name ); ?></span>
					<?php endif; ?>
				</p>
				<h1 class="dst-hero__title tour-hero__title"><?php the_title(); ?></h1>
				<p class="article-hero__meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<span aria-hidden="true">·</span>
					<span>
						<?php
						printf(
							/* translators: %d: estimated minutes to read. */
							esc_html__( '%d phút đọc', 'realistic-asia' ),
							$ra_minutes
						);
						?>
					</span>
					<span aria-hidden="true">·</span>
					<span><?php esc_html_e( 'Đội ngũ chuyên gia Realistic Asia', 'realistic-asia' ); ?></span>
				</p>
			</div>
		</header>

		<div class="dst-breadcrumb-wrap">
			<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
		</div>

		<section class="band band--ivory">
			<div class="container tour-layout">
				<div class="tour-layout__main prose article-prose">
					<?php the_content(); ?>
				</div>

				<aside class="tour-layout__aside">
					<div class="article-partner-card">
						<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
						<h2 class="article-partner-card__title"><?php esc_html_e( 'Biến cảm hứng này thành hành trình riêng', 'realistic-asia' ); ?></h2>
						<p class="article-partner-card__text">
							<?php esc_html_e( 'Đội ngũ bản địa của chúng tôi có thể đưa những điểm đến trong bài viết này vào lịch trình thiết kế riêng cho khách của bạn kèm báo giá đối tác.', 'realistic-asia' ); ?>
						</p>
						<a class="button button--gold button--block" href="<?php echo esc_url( $ra_contact ); ?>">
							<?php esc_html_e( 'Yêu cầu tư vấn', 'realistic-asia' ); ?>
						</a>
					</div>
				</aside>
			</div>
		</section>

		<?php if ( $ra_rel->have_posts() ) : ?>
			<section class="band band--stone band--pat-rings">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Đọc tiếp', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Bài viết liên quan', 'realistic-asia' ); ?></h2>
					</header>
					<div class="grid grid--3 grid--editorial">
						<?php
						while ( $ra_rel->have_posts() ) :
							$ra_rel->the_post();
							get_template_part( 'template-parts/cards/post', null, array( 'heading' => 'h3' ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/global/cta-dark' ); ?>
	</article>
	</main>
	<?php
endwhile;

get_footer();
