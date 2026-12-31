<?php
/**
 * Job detail upgraded to the unified architectural editorial layout.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();
	$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="entry entry--job">
		<header class="page-hero page-hero--editorial band--pat-arches">
			<div class="container">
				<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Tuyển dụng', 'realistic-asia' ); ?></p>
				<h1 class="page-hero__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="page-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<div class="dst-breadcrumb-wrap">
			<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
		</div>

		<section class="band band--ivory">
			<div class="container container--narrow">
				<div class="prose article-prose"><?php the_content(); ?></div>
			</div>
		</section>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'eyebrow'       => __( 'Tuyển dụng', 'realistic-asia' ),
				'title'         => __( 'Quan tâm tới vị trí này?', 'realistic-asia' ),
				'lead'          => __( 'Gửi cho chúng tôi hồ sơ và vài dòng về lý do bạn muốn đồng hành cùng Realistic Asia.', 'realistic-asia' ),
				'primary_label' => __( 'Gửi hồ sơ ứng tuyển', 'realistic-asia' ),
				'primary_url'   => $ra_contact,
			)
		);
		?>
	</article>
	</main>
	<?php
endwhile;

get_footer();
