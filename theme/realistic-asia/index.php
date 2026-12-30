<?php
/**
 * Fallback template.
 *
 * Every content type has a dedicated template; this exists as the WordPress
 * hierarchy's last resort and to satisfy the theme validity check.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();
?>

<main id="main" class="site-main" tabindex="-1">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<article <?php post_class( 'entry' ); ?>>
					<h1 class="entry__title"><?php the_title(); ?></h1>
					<div class="entry__content"><?php the_content(); ?></div>
				</article>
			<?php endwhile; ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Chưa có nội dung.', 'realistic-asia' ); ?></p>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();
