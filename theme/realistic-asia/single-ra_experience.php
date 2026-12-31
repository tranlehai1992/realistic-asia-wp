<?php
/**
 * Single template for ra_experience.
 *
 * Upgraded to the unified editorial layout: full-bleed hero with location kicker,
 * 2-column prose + sticky "Add this experience to my brief" card, highlights,
 * related experiences, FAQ, and Deep Forest CTA band.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_id         = (int) get_the_ID();
	$ra_slug       = (string) get_post_field( 'post_name', $ra_id );
	$ra_loc        = trim( (string) get_post_meta( $ra_id, 'ra_location', true ) );
	$ra_contact    = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_exp_arch   = get_post_type_archive_link( 'ra_experience' ) ?: home_url( '/trai-nghiem/' );
	$ra_highlights = ra_get_group( 'ra_highlights', $ra_id );

	$ra_more = new WP_Query(
		array(
			'post_type'      => 'ra_experience',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'post__not_in'   => array( $ra_id ),
			'lang'           => ra_current_lang(),
			'no_found_rows'  => true,
		)
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="entry entry--experience">
		<header class="dst-hero dst-hero--compact">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="dst-hero__media" aria-hidden="true"><?php ra_hero_thumbnail(); ?></div>
			<?php endif; ?>
			<div class="container dst-hero__inner">
				<p class="eyebrow eyebrow--gold dst-hero__kicker">
					<?php echo esc_html( '' !== $ra_loc ? $ra_loc : __( 'Trải nghiệm bản địa độc quyền', 'realistic-asia' ) ); ?>
				</p>
				<h1 class="dst-hero__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="dst-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<div class="dst-hero__actions">
					<a class="button button--gold" href="<?php echo esc_url( add_query_arg( 'trai-nghiem', $ra_slug, $ra_contact ) ); ?>">
						<?php esc_html_e( 'Thêm vào yêu cầu tư vấn', 'realistic-asia' ); ?>
					</a>
					<a class="hero__ghost-link" href="<?php echo esc_url( $ra_exp_arch ); ?>">
						<?php esc_html_e( 'Khám phá tất cả trải nghiệm', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
		</header>

		<div class="dst-breadcrumb-wrap">
			<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
		</div>

		<section class="band band--ivory">
			<div class="container tour-layout">
				<div class="tour-layout__main">
					<div class="prose"><?php the_content(); ?></div>

					<?php if ( $ra_highlights ) : ?>
						<div class="tour-block" style="margin-top:2.5rem;padding-top:2rem;border-top:1px solid #d9d6ca;">
							<h2><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></h2>
							<div class="tour-highlights">
								<?php foreach ( $ra_highlights as $ra_idx => $ra_item ) : ?>
									<div class="tour-highlight-card">
										<span class="tour-highlight-card__num"><?php echo esc_html( sprintf( '%02d', $ra_idx + 1 ) ); ?></span>
										<h3><?php echo esc_html( $ra_item['title'] ?? '' ); ?></h3>
										<?php if ( ! empty( $ra_item['text'] ) ) : ?>
											<p><?php echo esc_html( $ra_item['text'] ); ?></p>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<aside class="tour-layout__aside">
					<div class="tour-sidecard">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Độc quyền tại Realistic Asia', 'realistic-asia' ); ?></p>
						<h2 class="tour-sidecard__title"><?php esc_html_e( 'Lồng ghép trải nghiệm này vào lịch trình', 'realistic-asia' ); ?></h2>
						<p class="tour-sidecard__text">
							<?php esc_html_e( 'Phù hợp triển khai riêng lẻ trong ngày hoặc kết hợp mượt mà vào hành trình dài ngày do đội ngũ bản địa điều hành.', 'realistic-asia' ); ?>
						</p>
						<a class="button button--gold button--block" href="<?php echo esc_url( add_query_arg( 'trai-nghiem', $ra_slug, $ra_contact ) ); ?>">
							<?php esc_html_e( 'Thêm vào yêu cầu tư vấn', 'realistic-asia' ); ?>
						</a>
					</div>
				</aside>
			</div>
		</section>

		<?php get_template_part( 'template-parts/global/faq' ); ?>

		<?php if ( $ra_more->have_posts() ) : ?>
			<section class="band band--stone band--pat-rings">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Trải nghiệm nổi bật khác', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Khám phá thêm trải nghiệm bản địa', 'realistic-asia' ); ?></h2>
					</header>
					<div class="grid grid--3 grid--editorial">
						<?php
						while ( $ra_more->have_posts() ) :
							$ra_more->the_post();
							$ra_mloc = trim( (string) get_post_meta( get_the_ID(), 'ra_location', true ) );
							?>
							<article class="exp-mini">
								<?php if ( has_post_thumbnail() ) : ?>
									<a class="exp-mini__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
										<?php ra_image( (int) get_post_thumbnail_id(), 'ra-card' ); ?>
									</a>
								<?php endif; ?>
								<p class="exp-mini__loc"><?php echo esc_html( '' !== $ra_mloc ? $ra_mloc : __( 'Châu Á · Trải nghiệm riêng', 'realistic-asia' ) ); ?></p>
								<h3 class="exp-mini__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							</article>
							<?php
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
