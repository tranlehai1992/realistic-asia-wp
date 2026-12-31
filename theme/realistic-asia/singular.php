<?php
/**
 * Standard static & legal page template (Privacy Policy, Terms & Conditions, etc.).
 *
 * Upgraded to the unified calm editorial header + narrow readable prose measure
 * + Deep Forest CTA band.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="entry entry--page">
		<?php if ( has_post_thumbnail() ) : ?>
			<header class="dst-hero dst-hero--compact">
				<div class="dst-hero__media" aria-hidden="true"><?php ra_hero_thumbnail(); ?></div>
				<div class="container dst-hero__inner">
					<h1 class="dst-hero__title"><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="dst-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</div>
			</header>
		<?php else : ?>
			<header class="page-hero page-hero--editorial band--pat-arches">
				<div class="container">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Thông tin', 'realistic-asia' ); ?></p>
					<h1 class="page-hero__title"><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="page-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</div>
			</header>
		<?php endif; ?>

		<div class="dst-breadcrumb-wrap">
			<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
		</div>

		<section class="band band--ivory">
			<div class="container container--narrow">
				<div class="prose article-prose"><?php the_content(); ?></div>
			</div>
		</section>

		<?php get_template_part( 'template-parts/global/faq' ); ?>
		<?php get_template_part( 'template-parts/global/cta-dark' ); ?>
	</article>
	</main>
	<?php
endwhile;

get_footer();
