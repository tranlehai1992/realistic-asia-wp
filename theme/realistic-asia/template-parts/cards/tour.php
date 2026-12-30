<?php
/**
 * Tour card.
 *
 * Scannable metadata pills (duration, destination, travel style) and editorial
 * card footer link matching docs/design-guideline.html Tour Card contract.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_heading = in_array( $args['heading'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';

$ra_tour_id  = (int) get_the_ID();
$ra_duration = (int) get_post_meta( $ra_tour_id, 'ra_duration_days', true );
$ra_styles   = get_the_terms( $ra_tour_id, 'ra_travel_style' );
$ra_dest     = ra_tour_destination_label( $ra_tour_id );
$ra_style    = ( $ra_styles && ! is_wp_error( $ra_styles ) )
	? ra_translate_style_name( (string) $ra_styles[0]->slug, (string) $ra_styles[0]->name )
	: '';
?>
<article class="card card--tour">
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="card__media">
			<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php ra_card_thumbnail(); ?>
			</a>
			<?php if ( $ra_duration ) : ?>
				<span class="card__tag">
					<?php
					printf(
						/* translators: %d: number of days. */
						esc_html( _n( '%d ngày', '%d ngày', $ra_duration, 'realistic-asia' ) ),
						$ra_duration
					);
					?>
				</span>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="card__body">
		<div class="badge-list">
			<?php if ( '' !== $ra_dest ) : ?>
				<span class="badge badge--pill"><?php echo esc_html( $ra_dest ); ?></span>
			<?php endif; ?>
			<?php if ( '' !== $ra_style ) : ?>
				<span class="badge badge--pill badge--soft"><?php echo esc_html( $ra_style ); ?></span>
			<?php endif; ?>
			<?php ra_untranslated_badge(); ?>
		</div>

		<<?php echo esc_html( $ra_heading ); ?> class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $ra_heading ); ?>>

		<?php if ( has_excerpt() ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
		<?php endif; ?>

		<div class="card__footer">
			<a class="card__action" href="<?php the_permalink(); ?>">
				<?php esc_html_e( 'Xem lịch trình', 'realistic-asia' ); ?>
				<?php echo ra_icon( 'arrow-right', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
			</a>
		</div>
	</div>
</article>
