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
			<img src="<?php echo esc_url( RA_URI . '/assets/img/ra-mark-sand-sq.webp' ); ?>" alt="" width="42" height="42" decoding="async">
		</a>
		<a class="branding__name" href="<?php echo esc_url( $ra_home_url ); ?>" rel="home">
			<img class="branding__wordmark" src="<?php echo esc_url( RA_URI . '/assets/img/ra-wordmark-ink.webp' ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="180" height="19" decoding="async">
			<small class="branding__tagline"><?php esc_html_e( 'Điều hành du lịch thiết kế riêng', 'realistic-asia' ); ?></small>
		</a>
	<?php endif; ?>
</div>
