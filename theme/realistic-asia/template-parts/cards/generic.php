<?php
/**
 * Generic card for cities, experiences, and responsible-travel projects.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_heading = in_array( $args['heading'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
$ra_type    = get_post_type();
$ra_eyebrow = '';
if ( 'ra_experience' === $ra_type ) {
	$ra_eyebrow = __( 'Trải nghiệm bản địa', 'realistic-asia' );
} elseif ( 'ra_project' === $ra_type ) {
	$ra_eyebrow = __( 'Dự án cộng đồng', 'realistic-asia' );
} elseif ( 'ra_destination' === $ra_type ) {
	$ra_eyebrow = __( 'Điểm đến', 'realistic-asia' );
}
?>
<article class="card">
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="card__media">
			<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php ra_card_thumbnail(); ?>
			</a>
		</div>
	<?php endif; ?>

	<div class="card__body">
		<?php if ( '' !== $ra_eyebrow ) : ?>
			<p class="eyebrow"><?php echo esc_html( $ra_eyebrow ); ?></p>
		<?php endif; ?>

		<?php ra_untranslated_badge(); ?>

		<<?php echo esc_html( $ra_heading ); ?> class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $ra_heading ); ?>>

		<?php if ( has_excerpt() ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
		<?php endif; ?>

		<div class="card__footer">
			<a class="card__action" href="<?php the_permalink(); ?>">
				<?php esc_html_e( 'Khám phá thêm', 'realistic-asia' ); ?>
				<?php echo ra_icon( 'arrow-right', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
			</a>
		</div>
	</div>
</article>
