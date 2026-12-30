<?php
/**
 * Blog card.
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

$ra_categories = get_the_category();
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
		<?php if ( $ra_categories ) : ?>
			<p class="eyebrow"><?php echo esc_html( $ra_categories[0]->name ); ?></p>
		<?php endif; ?>

		<?php ra_untranslated_badge(); ?>

		<<?php echo esc_html( $ra_heading ); ?> class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $ra_heading ); ?>>

		<p class="card__meta">
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
				<?php echo esc_html( get_the_date() ); ?>
			</time>
		</p>

		<?php if ( has_excerpt() ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
		<?php endif; ?>
	</div>
</article>
