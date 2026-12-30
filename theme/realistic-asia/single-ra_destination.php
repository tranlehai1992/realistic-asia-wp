<?php
/**
 * Destination detail.
 *
 * Also the landing point for the legacy /tours/{slug} route, which was a
 * destination-scoped tour listing. Without the tour list below, everyone
 * redirected from those 15 URLs arrived at a page with no tours on it.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_destination_id = (int) get_the_ID();
	$ra_destination    = get_the_title();
	$ra_dest_slug      = (string) get_post_field( 'post_name', $ra_destination_id );

	/*
	 * Tours are related to destinations by name in the imported content rather
	 * than by a stored relationship: the source links tours to cities, and
	 * cities to countries, but never tours to destinations directly.
	 */
	$ra_lang          = ra_current_lang();
	$ra_related_tours = new WP_Query(
		array(
			'post_type'          => 'ra_tour',
			'post_status'        => 'publish',
			'posts_per_page'     => 6,
			's'                  => ra_destination_search_term( $ra_destination_id ),
			'lang'               => 'en' === $ra_lang ? 'en' : '',
			'ra_untranslated_ok' => 'en' !== $ra_lang,
			'no_found_rows'      => false,
		)
	);

	$ra_related_experiences = new WP_Query(
		array(
			'post_type'      => 'ra_experience',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'lang'           => $ra_lang,
			'no_found_rows'  => true,
		)
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="entry">
		<?php if ( has_post_thumbnail() ) : ?>
			<header class="hero">
				<div class="hero__media"><?php ra_hero_thumbnail(); ?></div>
				<div class="container hero__inner">
					<p class="eyebrow"><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></p>
					<h1 class="hero__title"><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</div>
			</header>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

		<div class="container">
			<?php if ( ! has_post_thumbnail() ) : ?>
				<h1><?php the_title(); ?></h1>
			<?php endif; ?>

			<?php if ( has_excerpt() && ! has_post_thumbnail() ) : ?>
				<p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
			<div class="container section">
				<div class="prose"><?php the_content(); ?></div>
			</div>
		<?php endif; ?>

		<?php if ( $ra_related_tours->have_posts() ) : ?>
			<section class="section section--muted">
				<div class="container">
					<div class="section__head">
						<h2>
							<?php
							printf(
								/* translators: %s: destination name. */
								esc_html__( 'Hành trình tại %s', 'realistic-asia' ),
								esc_html( $ra_destination )
							);
							?>
						</h2>
					</div>

					<div class="grid grid--3">
						<?php
						while ( $ra_related_tours->have_posts() ) :
							$ra_related_tours->the_post();
							get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h3' ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>

					<?php
					$ra_archive = get_post_type_archive_link( 'ra_tour' );
					if ( $ra_archive && $ra_related_tours->found_posts > 6 ) :
						?>
						<p class="section__action">
							<a class="button button--secondary" href="<?php echo esc_url( add_query_arg( 'diem-den', rawurlencode( $ra_dest_slug ), $ra_archive ) ); ?>">
								<?php
								printf(
									/* translators: %d: total number of tours. */
									esc_html__( 'Xem tất cả %d hành trình', 'realistic-asia' ),
									(int) $ra_related_tours->found_posts
								);
								?>
							</a>
						</p>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		$ra_highlights = ra_get_group( 'ra_highlights', $ra_destination_id );
		if ( $ra_highlights ) :
			?>
			<section class="section">
				<div class="container">
					<div class="section__head">
						<h2><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></h2>
					</div>
					<div class="grid grid--3">
						<?php foreach ( $ra_highlights as $ra_item ) : ?>
							<div class="highlight">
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

		<?php if ( $ra_related_experiences->have_posts() ) : ?>
			<section class="section section--muted">
				<div class="container">
					<div class="section__head">
						<h2><?php esc_html_e( 'Trải nghiệm bản địa độc quyền', 'realistic-asia' ); ?></h2>
					</div>
					<div class="grid grid--3">
						<?php
						while ( $ra_related_experiences->have_posts() ) :
							$ra_related_experiences->the_post();
							get_template_part( 'template-parts/cards/generic', null, array( 'heading' => 'h3' ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/global/faq' ); ?>

		<div class="container section">
			<?php
			get_template_part(
				'template-parts/global/cta',
				null,
				array(
					'title' => sprintf(
						/* translators: %s: destination name. */
						__( 'Muốn đi %s theo cách của bạn?', 'realistic-asia' ),
						$ra_destination
					),
				)
			);
			?>
		</div>
	</article>
	</main>
	<?php
endwhile;

get_footer();
