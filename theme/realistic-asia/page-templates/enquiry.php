<?php
/**
 * Template Name: Trang liên hệ
 *
 * The enquiry page. Assign it to the Vietnamese and English contact pages.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();
?>

<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

<main id="main" class="site-main" tabindex="-1">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<section class="section">
			<div class="container">
				<h1><?php the_title(); ?></h1>

				<?php get_template_part( 'template-parts/forms/enquiry-status' ); ?>

				<div class="grid grid--2">
					<div class="prose">
						<?php the_content(); ?>
					</div>

					<div>
						<?php get_template_part( 'template-parts/forms/enquiry' ); ?>
					</div>
				</div>
			</div>
		</section>
		<?php
	endwhile;
	?>
</main>

<?php
get_footer();
