<?php
/**
 * Editorial Blog / Insights card matching realisticasia.com/travel-blogs:
 * sharp 0px 3:2 photo, tracked uppercase gold category + date kicker,
 * Cormorant Garamond title, excerpt, and underlined "Read the article" link.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_heading    = in_array( $args['heading'] ?? '', array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
$ra_post_id    = (int) get_the_ID();
$ra_categories = get_the_category( $ra_post_id );
$ra_cat_name   = ( $ra_categories && ! is_wp_error( $ra_categories ) ) ? $ra_categories[0]->name : '';
$ra_thumb_id   = ra_tour_thumbnail_id( $ra_post_id );
?>
<article class="card card--editorial card--post">
	<?php if ( $ra_thumb_id ) : ?>
		<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php ra_image( $ra_thumb_id, 'ra-card' ); ?>
		</a>
	<?php endif; ?>

	<div class="card__body">
		<p class="card__kicker">
			<?php if ( '' !== $ra_cat_name ) : ?>
				<span><?php echo esc_html( $ra_cat_name ); ?></span>
				<span aria-hidden="true"> · </span>
			<?php endif; ?>
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
				<?php echo esc_html( get_the_date() ); ?>
			</time>
		</p>

		<?php ra_untranslated_badge(); ?>

		<<?php echo esc_html( $ra_heading ); ?> class="card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $ra_heading ); ?>>

		<?php if ( has_excerpt() ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22 ) ); ?></p>
		<?php endif; ?>

		<div class="card__footer">
			<a class="editorial-link card__editorial-link" href="<?php the_permalink(); ?>">
				<?php esc_html_e( 'Đọc bài viết', 'realistic-asia' ); ?>
			</a>
		</div>
	</div>
</article>
