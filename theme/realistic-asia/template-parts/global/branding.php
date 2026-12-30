<?php
/**
 * Site branding.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_is_home = is_front_page() && is_home();
?>
<div class="branding">
	<?php if ( has_custom_logo() ) : ?>
		<?php the_custom_logo(); ?>
	<?php else : ?>
		<?php if ( $ra_is_home ) : ?>
			<span class="branding__name"><?php bloginfo( 'name' ); ?></span>
		<?php else : ?>
			<a class="branding__name" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<?php bloginfo( 'name' ); ?>
			</a>
		<?php endif; ?>
	<?php endif; ?>
</div>
