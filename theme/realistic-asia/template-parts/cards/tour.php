<?php
/**
 * Editorial Tour Card matching realisticasia.com's .dst-card style:
 * sharp 0px 3:2 photo, tracked uppercase gold meta line, Cormorant Garamond
 * title, and clean muted route/summary below with zero boxy card borders.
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

$ra_meta_parts = array();
if ( $ra_duration > 0 ) {
	$ra_meta_parts[] = sprintf(
		/* translators: %d: number of days. */
		_n( '%d ngày', '%d ngày', $ra_duration, 'realistic-asia' ),
		$ra_duration
	);
}
if ( '' !== $ra_dest ) {
	$ra_meta_parts[] = $ra_dest;
}
if ( '' !== $ra_style ) {
	$ra_meta_parts[] = $ra_style;
}
?>
<article class="card card--tour card--editorial">
	<?php
	$ra_thumb_id = ra_tour_thumbnail_id( $ra_tour_id );
	if ( $ra_thumb_id ) :
		?>
		<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php ra_image( $ra_thumb_id, 'ra-card' ); ?>
		</a>
	<?php endif; ?>

	<div class="card__body">
		<?php if ( ! empty( $ra_meta_parts ) ) : ?>
			<p class="card__kicker"><?php echo esc_html( implode( ' · ', $ra_meta_parts ) ); ?></p>
		<?php endif; ?>

		<?php ra_untranslated_badge(); ?>

		<<?php echo esc_html( $ra_heading ); ?> class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $ra_heading ); ?>>

		<?php if ( has_excerpt() ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
		<?php endif; ?>

		<div class="card__footer">
			<a class="editorial-link card__editorial-link" href="<?php the_permalink(); ?>">
				<?php esc_html_e( 'Xem lịch trình', 'realistic-asia' ); ?>
			</a>
		</div>
	</div>
</article>
