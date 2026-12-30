<?php
/**
 * Blog article. 208 URLs.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="entry">
		<?php if ( has_post_thumbnail() ) : ?>
			<header class="hero">
				<div class="hero__media"><?php ra_hero_thumbnail(); ?></div>
				<div class="container hero__inner">
					<h1 class="hero__title"><?php the_title(); ?></h1>
				</div>
			</header>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

		<div class="container">
			<?php if ( ! has_post_thumbnail() ) : ?>
				<h1><?php the_title(); ?></h1>
			<?php endif; ?>

			<p class="card__meta">
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
					<?php echo esc_html( get_the_date() ); ?>
				</time>
			</p>

			<div class="prose"><?php the_content(); ?></div>
		</div>

		<div class="container section">
			<?php get_template_part( 'template-parts/global/cta', null, array( 'variant' => 'inline' ) ); ?>
		</div>
	</article>
	</main>
	<?php
endwhile;

get_footer();
