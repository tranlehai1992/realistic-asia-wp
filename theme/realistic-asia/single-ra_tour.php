<?php
/**
 * Tour detail.
 *
 * The highest-volume template at 234 URLs.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_id          = get_the_ID();
	$ra_duration    = (int) get_post_meta( $ra_id, 'ra_duration_days', true );
	$ra_itinerary   = ra_get_group( 'ra_itinerary' );
	$ra_highlights  = ra_get_group( 'ra_highlights' );
	$ra_inclusions  = ra_get_group( 'ra_inclusions' );
	$ra_gallery     = ra_get_group( 'ra_gallery' );
	$ra_styles      = get_the_terms( $ra_id, 'ra_travel_style' );
	$ra_cities      = get_post_meta( $ra_id, 'ra_city_ids', true );
	$ra_cities      = is_array( $ra_cities ) ? $ra_cities : array();

	$ra_accommodation = (string) get_post_meta( $ra_id, 'ra_accommodation', true );
	$ra_group_max     = (int) get_post_meta( $ra_id, 'ra_group_max', true );
	$ra_traveller     = get_the_terms( $ra_id, 'ra_traveller_type' );

	$ra_included    = array_filter( $ra_inclusions, static fn( $row ) => 'bao-gom' === ( $row['kind'] ?? '' ) );
	$ra_excluded    = array_filter( $ra_inclusions, static fn( $row ) => 'khong-bao-gom' === ( $row['kind'] ?? '' ) );
	?>

	<main id="main" class="site-main" tabindex="-1">
	<article class="tour">
		<header class="hero">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="hero__media">
					<?php ra_hero_thumbnail(); ?>
				</div>
			<?php endif; ?>

			<div class="container hero__inner">
				<?php
				$ra_style_label = ( $ra_styles && ! is_wp_error( $ra_styles ) )
					? ra_translate_style_name( (string) $ra_styles[0]->slug, (string) $ra_styles[0]->name )
					: '';
				$ra_dest_label  = ra_tour_destination_label( (int) $ra_id );
				?>
				<?php if ( '' !== $ra_style_label ) : ?>
					<p class="eyebrow"><?php echo esc_html( $ra_style_label ); ?></p>
				<?php endif; ?>

				<h1 class="hero__title"><?php the_title(); ?></h1>

				<?php if ( $ra_duration ) : ?>
					<p class="hero__lead">
						<?php
						printf(
							/* translators: %d: number of days. */
							esc_html( _n( 'Hành trình %d ngày', 'Hành trình %d ngày', $ra_duration, 'realistic-asia' ) ),
							(int) $ra_duration
						);
						?>
					</p>
				<?php endif; ?>

				<div class="hero__actions">
					<a class="button button--primary" href="#lien-he">
						<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
					</a>
					<?php if ( $ra_itinerary ) : ?>
						<a class="button button--on-dark" href="#hanh-trinh">
							<?php esc_html_e( 'Xem lịch trình', 'realistic-asia' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</header>

		<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

		<section class="tour-facts" aria-label="<?php esc_attr_e( 'Tóm tắt hành trình', 'realistic-asia' ); ?>">
			<div class="container">
				<dl class="tour-facts__grid">
					<?php if ( $ra_duration ) : ?>
						<div class="tour-facts__item">
							<dt><?php esc_html_e( 'Thời lượng', 'realistic-asia' ); ?></dt>
							<dd>
								<?php
								printf(
									/* translators: %d: number of days. */
									esc_html( _n( '%d ngày', '%d ngày', $ra_duration, 'realistic-asia' ) ),
									(int) $ra_duration
								);
								?>
							</dd>
						</div>
					<?php endif; ?>

					<div class="tour-facts__item">
						<dt><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></dt>
						<dd><?php echo esc_html( $ra_dest_label ); ?></dd>
					</div>

					<?php if ( '' !== $ra_style_label ) : ?>
						<div class="tour-facts__item">
							<dt><?php esc_html_e( 'Phong cách', 'realistic-asia' ); ?></dt>
							<dd><?php echo esc_html( $ra_style_label ); ?></dd>
						</div>
					<?php endif; ?>

					<div class="tour-facts__item">
						<dt><?php esc_html_e( 'Hình thức', 'realistic-asia' ); ?></dt>
						<dd><?php esc_html_e( 'Tour riêng thiết kế theo yêu cầu', 'realistic-asia' ); ?></dd>
					</div>
				</dl>
			</div>
		</section>

		<?php if ( get_the_content() ) : ?>
			<section class="section">
				<div class="container prose">
					<?php the_content(); ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $ra_highlights ) : ?>
			<section class="section section--muted">
				<div class="container">
					<h2><?php esc_html_e( 'Điểm nhấn hành trình', 'realistic-asia' ); ?></h2>
					<div class="grid grid--3">
						<?php foreach ( $ra_highlights as $ra_highlight ) : ?>
							<div class="highlight">
								<h3><?php echo esc_html( $ra_highlight['title'] ?? '' ); ?></h3>
								<?php if ( ! empty( $ra_highlight['text'] ) ) : ?>
									<p><?php echo esc_html( $ra_highlight['text'] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $ra_itinerary ) : ?>
			<section class="section" id="hanh-trinh">
				<div class="container">
					<h2><?php esc_html_e( 'Hành trình theo ngày', 'realistic-asia' ); ?></h2>

					<div class="itinerary">
						<?php foreach ( $ra_itinerary as $ra_day ) : ?>
							<?php
							$ra_from = (int) ( $ra_day['day_from'] ?? 0 );
							$ra_to   = (int) ( $ra_day['day_to'] ?? 0 );

							if ( $ra_to > $ra_from ) {
								/* translators: 1: first day, 2: last day. */
								$ra_label = sprintf( __( 'Ngày %1$d - %2$d', 'realistic-asia' ), $ra_from, $ra_to );
							} else {
								/* translators: %d: day number. */
								$ra_label = sprintf( __( 'Ngày %d', 'realistic-asia' ), $ra_from );
							}
							?>
							<div class="itinerary__day">
								<div class="itinerary__meta">
									<p class="itinerary__label"><?php echo esc_html( $ra_label ); ?></p>
									<?php if ( ! empty( $ra_day['image'] ) ) : ?>
										<?php ra_image( (int) $ra_day['image'], 'ra-thumb' ); ?>
									<?php endif; ?>
								</div>

								<div class="itinerary__content">
									<h3 class="itinerary__title"><?php echo esc_html( $ra_day['title'] ?? '' ); ?></h3>

									<div class="prose">
										<?php echo wp_kses_post( $ra_day['description'] ?? '' ); ?>
									</div>

									<?php if ( ! empty( $ra_day['meals'] ) || ! empty( $ra_day['accommodation'] ) ) : ?>
										<p class="itinerary__facts">
											<?php if ( ! empty( $ra_day['meals'] ) ) : ?>
												<span>
													<?php esc_html_e( 'Bữa ăn:', 'realistic-asia' ); ?>
													<?php echo esc_html( $ra_day['meals'] ); ?>
												</span>
											<?php endif; ?>
											<?php if ( ! empty( $ra_day['accommodation'] ) ) : ?>
												<span>
													<?php esc_html_e( 'Nơi nghỉ:', 'realistic-asia' ); ?>
													<?php echo esc_html( $ra_day['accommodation'] ); ?>
												</span>
											<?php endif; ?>
										</p>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $ra_included || $ra_excluded ) : ?>
			<section class="section section--muted">
				<div class="container">
					<div class="grid grid--2">
						<?php if ( $ra_included ) : ?>
							<div>
								<h2><?php esc_html_e( 'Bao gồm', 'realistic-asia' ); ?></h2>
								<ul class="list-check">
									<?php foreach ( $ra_included as $ra_row ) : ?>
										<li><?php echo esc_html( $ra_row['text'] ?? '' ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if ( $ra_excluded ) : ?>
							<div>
								<h2><?php esc_html_e( 'Không bao gồm', 'realistic-asia' ); ?></h2>
								<ul class="list-cross">
									<?php foreach ( $ra_excluded as $ra_row ) : ?>
										<li><?php echo esc_html( $ra_row['text'] ?? '' ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $ra_accommodation ) : ?>
			<section class="section">
				<div class="container">
					<h2><?php esc_html_e( 'Nơi nghỉ', 'realistic-asia' ); ?></h2>
					<div class="prose">
						<?php echo wp_kses_post( $ra_accommodation ); ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $ra_traveller && ! is_wp_error( $ra_traveller ) || $ra_group_max ) : ?>
			<section class="section section--muted">
				<div class="container">
					<h2><?php esc_html_e( 'Hành trình này phù hợp với', 'realistic-asia' ); ?></h2>

					<?php if ( $ra_traveller && ! is_wp_error( $ra_traveller ) ) : ?>
						<ul class="chip-list">
							<?php foreach ( $ra_traveller as $ra_term ) : ?>
								<li class="chip"><?php echo esc_html( ra_translate_traveller_name( (string) $ra_term->slug, (string) $ra_term->name ) ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<?php if ( $ra_group_max ) : ?>
						<p class="itinerary__facts">
							<span>
								<?php
								printf(
									/* translators: %d: maximum group size. */
									esc_html__( 'Nhóm tối đa %d khách', 'realistic-asia' ),
									$ra_group_max
								);
								?>
							</span>
						</p>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $ra_gallery ) : ?>
			<section class="section">
				<div class="container">
					<h2><?php esc_html_e( 'Hình ảnh hành trình', 'realistic-asia' ); ?></h2>
					<div class="gallery grid grid--3">
						<?php foreach ( $ra_gallery as $ra_item ) : ?>
							<?php if ( ! empty( $ra_item['image'] ) ) : ?>
								<figure class="gallery__item">
									<?php ra_image( (int) $ra_item['image'], 'ra-card' ); ?>
									<?php if ( ! empty( $ra_item['caption'] ) ) : ?>
										<figcaption><?php echo esc_html( $ra_item['caption'] ); ?></figcaption>
									<?php endif; ?>
								</figure>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/global/faq' ); ?>

		<?php
		/*
		 * Reviews are hidden entirely when absent. Verified 2026-09-02: the
		 * source has no review data at all, so no stars, no zero-rating badge,
		 * and no AggregateRating schema. See docs/decisions.md.
		 */
		if ( ra_has_reviews( $ra_id ) ) {
			get_template_part( 'template-parts/sections/reviews' );
		}
		?>

		<?php
		$ra_related = new WP_Query(
			array(
				'post_type'      => 'ra_tour',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'post__not_in'   => array( (int) $ra_id ),
				'lang'           => ra_current_lang(),
				'no_found_rows'  => true,
				'orderby'        => 'menu_order date',
				'order'          => 'ASC',
			)
		);
		if ( $ra_related->have_posts() ) :
			?>
			<section class="section section--muted related">
				<div class="container">
					<div class="section__head">
						<h2><?php esc_html_e( 'Hành trình tương tự', 'realistic-asia' ); ?></h2>
					</div>
					<div class="grid grid--3">
						<?php
						while ( $ra_related->have_posts() ) :
							$ra_related->the_post();
							get_template_part( 'template-parts/cards/tour', null, array( 'heading' => 'h3' ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<section class="section" id="lien-he">
			<div class="container">
				<?php
				get_template_part(
					'template-parts/global/cta',
					null,
					array(
						'title' => __( 'Quan tâm tới hành trình này?', 'realistic-asia' ),
						'text'  => __( 'Chúng tôi sẽ điều chỉnh lịch trình theo thời gian, sở thích và nhịp đi của bạn.', 'realistic-asia' ),
					)
				);
				?>
			</div>
		</section>
	</article>
	</main>

	<?php
endwhile;

get_footer();
