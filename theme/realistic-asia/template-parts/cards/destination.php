<?php
/**
 * Destination card with full-bleed photography and dark bottom overlay,
 * matching the Destination Cards component in docs/design-guideline.html.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_heading = in_array( $args['heading'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
?>
<article class="destination-card">
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="destination-card__media" aria-hidden="true">
			<?php ra_card_thumbnail(); ?>
		</div>
	<?php endif; ?>

	<div class="destination-card__content">
		<p class="eyebrow destination-card__eyebrow"><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></p>

		<?php ra_untranslated_badge(); ?>

		<<?php echo esc_html( $ra_heading ); ?> class="destination-card__title">
			<a class="destination-card__link" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $ra_heading ); ?>>

		<?php if ( has_excerpt() ) : ?>
			<p class="destination-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18 ) ); ?></p>
		<?php endif; ?>
	</div>
</article>
