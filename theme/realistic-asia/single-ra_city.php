<?php
/**
 * Single template for ra_city (175 legacy city guide URLs).
 *
 * Upgraded to the unified architectural editorial layout: crisp hero, breadcrumb,
 * split prose overview, related tours visiting this city, highlights, FAQ, and
 * Deep Forest closing CTA band.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_city_id    = (int) get_the_ID();
	$ra_city_title = get_the_title();
	$ra_lang       = ra_current_lang();
	$ra_contact    = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_highlights = ra_get_group( 'ra_highlights', $ra_city_id );

	$ra_city_tours = new WP_Query(
		array(
			'post_type'      => 'ra_tour',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			's'              => $ra_city_title,
			'lang'           => $ra_lang,
			'no_found_rows'  => true,
		)
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="entry entry--city">
		<?php if ( has_post_thumbnail() ) : ?>
			<header class="dst-hero dst-hero--compact">
				<div class="dst-hero__media" aria-hidden="true"><?php ra_hero_thumbnail(); ?></div>
				<div class="container dst-hero__inner">
					<p class="eyebrow eyebrow--gold dst-hero__kicker"><?php esc_html_e( 'Cẩm nang địa phương', 'realistic-asia' ); ?></p>
					<h1 class="dst-hero__title"><?php echo esc_html( $ra_city_title ); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="dst-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</div>
			</header>
		<?php else : ?>
			<header class="page-hero page-hero--editorial band--pat-arches">
				<div class="container">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Cẩm nang địa phương', 'realistic-asia' ); ?></p>
					<h1 class="page-hero__title"><?php echo esc_html( $ra_city_title ); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="page-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</div>
			</header>
		<?php endif; ?>

		<div class="dst-breadcrumb-wrap">
			<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
		</div>

		<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
			<section class="band band--ivory">
				<div class="container container--narrow">
					<div class="prose"><?php the_content(); ?></div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $ra_highlights ) : ?>
			<section class="band band--forest band--pat-lattice">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Trải nghiệm đáng nhớ tại địa phương', 'realistic-asia' ); ?></h2>
					</header>
					<div class="dst-highlights-grid">
						<?php foreach ( $ra_highlights as $ra_idx => $ra_item ) : ?>
							<div class="dst-highlight-item">
								<span class="dst-highlight-item__num"><?php echo esc_html( sprintf( '%02d', $ra_idx + 1 ) ); ?></span>
								<h3><?php echo esc_html( $ra_item['title'] ?? '' ); ?></h3>
								<?php if ( ! empty( $ra_item['text'] ) ) : ?>
									<p><?php echo esc_html( $ra_item['text'] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $ra_city_tours->have_posts() ) : ?>
			<section class="band band--stone band--pat-rings">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Hành trình mẫu', 'realistic-asia' ); ?></p>
						<h2>
							<?php
							printf(
								/* translators: %s: city name. */
								esc_html__( 'Hành trình đi qua %s', 'realistic-asia' ),
								esc_html( $ra_city_title )
							);
							?>
						</h2>
					</header>
					<div class="grid grid--3 grid--editorial">
						<?php
						while ( $ra_city_tours->have_posts() ) :
							$ra_city_tours->the_post();
							get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h3' ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/global/faq' ); ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'title'       => sprintf(
					/* translators: %s: city name. */
					__( 'Đưa %s vào hành trình riêng của bạn?', 'realistic-asia' ),
					$ra_city_title
				),
				'primary_url' => add_query_arg( 'diem-den', rawurlencode( $ra_city_title ), $ra_contact ),
			)
		);
		?>
	</article>
	</main>
	<?php
endwhile;

get_footer();
