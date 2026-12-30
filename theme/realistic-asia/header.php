<?php
/**
 * Site header.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<script>document.documentElement.classList.add('js');</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main"><?php esc_html_e( 'Chuyển tới nội dung chính', 'realistic-asia' ); ?></a>

<header class="site-header">
	<div class="container site-header__inner">
		<?php get_template_part( 'template-parts/global/branding' ); ?>
		<?php get_template_part( 'template-parts/navigation/primary' ); ?>
	</div>
</header>

<?php get_template_part( 'template-parts/navigation/drawer' ); ?>
<?php get_template_part( 'template-parts/navigation/search-overlay' ); ?>
