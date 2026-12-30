<?php
/**
 * Site branding.
 *
 * Matches realisticasia.com's architectural header identity: gold-bordered
 * dragonfly emblem + clean uppercase wordmark centered on mobile and aligned
 * left on desktop.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_home_url = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
?>
<div class="branding">
	<?php if ( has_custom_logo() ) : ?>
		<?php the_custom_logo(); ?>
	<?php else : ?>
		<a class="branding__emblem" href="<?php echo esc_url( $ra_home_url ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php echo ra_emblem_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
		</a>
		<a class="branding__name" href="<?php echo esc_url( $ra_home_url ); ?>" rel="home">
			<?php bloginfo( 'name' ); ?>
		</a>
	<?php endif; ?>
</div>
