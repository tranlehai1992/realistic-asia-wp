<?php
/**
 * Reviews.
 *
 * Only rendered when ra_has_reviews() is true. The source has no review data
 * at all, verified 2026-09-02, so on real content this section stays hidden
 * rather than showing empty stars or a zero-rating badge.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_review_post = get_the_ID();
$ra_is_demo     = function_exists( 'ra_group_is_demo' ) && ra_group_is_demo( 'ra_reviews', $ra_review_post );

$ra_reviews = get_posts(
	array(
		'post_type'      => 'ra_review',
		'posts_per_page' => 3,
		'post_status'    => 'publish',
		'lang'           => '',
	)
);

if ( ! $ra_reviews ) {
	return;
}

$ra_average = (float) get_post_meta( $ra_review_post, 'ra_review_average', true );
$ra_count   = (int) get_post_meta( $ra_review_post, 'ra_review_count', true );
?>
<section class="section section--muted">
	<div class="container">
		<h2>
			<?php esc_html_e( 'Khách nói gì', 'realistic-asia' ); ?>
			<?php
			if ( $ra_is_demo && function_exists( 'ra_demo_badge' ) ) {
				ra_demo_badge();
			}
			?>
		</h2>

		<?php if ( $ra_average > 0 && $ra_count > 0 ) : ?>
			<p class="lead">
				<?php
				printf(
					/* translators: 1: average rating, 2: number of reviews. */
					esc_html__( '%1$s trên 5, từ %2$d đánh giá', 'realistic-asia' ),
					esc_html( number_format_i18n( $ra_average, 1 ) ),
					$ra_count
				);
				?>
			</p>
		<?php endif; ?>

		<div class="grid grid--3">
			<?php foreach ( $ra_reviews as $ra_review ) : ?>
				<?php
				$ra_name   = (string) get_post_meta( $ra_review->ID, 'ra_reviewer_name', true );
				$ra_rating = (float) get_post_meta( $ra_review->ID, 'ra_rating', true );
				$ra_source = (string) get_post_meta( $ra_review->ID, 'ra_source_name', true );
				?>
				<figure class="review">
					<?php if ( $ra_rating > 0 ) : ?>
						<p class="review__rating">
							<span class="screen-reader-text">
								<?php
								printf(
									/* translators: %s: rating out of five. */
									esc_html__( 'Đánh giá %s trên 5', 'realistic-asia' ),
									esc_html( number_format_i18n( $ra_rating, 1 ) )
								);
								?>
							</span>
							<span aria-hidden="true"><?php echo esc_html( str_repeat( '★', (int) round( $ra_rating ) ) ); ?></span>
						</p>
					<?php endif; ?>

					<blockquote class="review__quote">
						<?php echo wp_kses_post( wpautop( $ra_review->post_content ) ); ?>
					</blockquote>

					<figcaption class="review__author">
						<?php echo esc_html( $ra_name ?: get_the_title( $ra_review ) ); ?>
						<?php if ( $ra_source ) : ?>
							<span class="review__source"><?php echo esc_html( $ra_source ); ?></span>
						<?php endif; ?>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
