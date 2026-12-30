<?php
/**
 * Tour card.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

/*
 * Heading level follows context: h3 under a section h2 on the homepage, h2 when
 * the card grid sits directly under the page h1 on an archive. Skipping a level
 * breaks the document outline for screen reader users.
 */
$ra_heading = in_array( $args['heading'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';

$ra_id       = get_the_ID();
$ra_duration = (int) get_post_meta( $ra_id, 'ra_duration_days', true );
$ra_styles   = get_the_terms( $ra_id, 'ra_travel_style' );
?>
<article class="card">
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="card__media">
			<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php the_post_thumbnail( 'ra-card', array( 'loading' => 'lazy' ) ); ?>
			</a>
		</div>
	<?php endif; ?>

	<div class="card__body">
		<?php if ( $ra_styles && ! is_wp_error( $ra_styles ) ) : ?>
			<p class="eyebrow"><?php echo esc_html( $ra_styles[0]->name ); ?></p>
		<?php endif; ?>

		<?php ra_untranslated_badge(); ?>

		<<?php echo esc_html( $ra_heading ); ?> class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $ra_heading ); ?>>

		<?php if ( $ra_duration ) : ?>
			<p class="card__meta">
				<span>
					<?php
					printf(
						/* translators: %d: number of days. */
						esc_html( _n( '%d ngày', '%d ngày', $ra_duration, 'realistic-asia' ) ),
						(int) $ra_duration
					);
					?>
				</span>
			</p>
		<?php endif; ?>

		<?php if ( has_excerpt() ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
		<?php endif; ?>
	</div>
</article>
