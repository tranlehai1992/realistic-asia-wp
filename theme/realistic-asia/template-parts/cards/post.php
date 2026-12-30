<?php
/**
 * Blog / Travel Story card.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_heading    = in_array( $args['heading'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
$ra_categories = get_the_category();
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
		<div class="card__meta-row">
			<?php if ( $ra_categories ) : ?>
				<span class="eyebrow"><?php echo esc_html( $ra_categories[0]->name ); ?></span>
			<?php endif; ?>
			<time class="card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
				<?php echo esc_html( get_the_date() ); ?>
			</time>
		</div>

		<?php ra_untranslated_badge(); ?>

		<<?php echo esc_html( $ra_heading ); ?> class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $ra_heading ); ?>>

		<?php if ( has_excerpt() ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
		<?php endif; ?>

		<div class="card__footer">
			<a class="card__action" href="<?php the_permalink(); ?>">
				<?php esc_html_e( 'Đọc bài viết', 'realistic-asia' ); ?>
				<?php echo ra_icon( 'arrow-right', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
			</a>
		</div>
	</div>
</article>
