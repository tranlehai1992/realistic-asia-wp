<?php
/**
 * Single template for ra_project.
 *
 * Upgraded to the unified architectural layout with full-bleed hero,
 * breadcrumb, split editorial body + CSR participation card, highlights, FAQ,
 * and Deep Forest CTA band.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_id         = (int) get_the_ID();
	$ra_contact    = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_proj_arch  = get_post_type_archive_link( 'ra_project' ) ?: home_url( '/du-an-cong-dong/' );
	$ra_highlights = ra_get_group( 'ra_highlights', $ra_id );
	?>
	<main id="main" class="site-main" tabindex="-1">
	<article class="entry entry--project">
		<header class="dst-hero dst-hero--compact">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="dst-hero__media" aria-hidden="true"><?php ra_hero_thumbnail(); ?></div>
			<?php endif; ?>
			<div class="container dst-hero__inner">
				<p class="eyebrow eyebrow--gold dst-hero__kicker"><?php esc_html_e( 'Du lịch có trách nhiệm · Dự án cộng đồng', 'realistic-asia' ); ?></p>
				<h1 class="dst-hero__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="dst-hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<div class="dst-breadcrumb-wrap">
			<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
		</div>

		<section class="band band--ivory">
			<div class="container tour-layout">
				<div class="tour-layout__main">
					<div class="prose"><?php the_content(); ?></div>

					<?php if ( $ra_highlights ) : ?>
						<div class="tour-block" style="margin-top:2.5rem;padding-top:2rem;border-top:1px solid #d9d6ca;">
							<h2><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></h2>
							<div class="tour-highlights">
								<?php foreach ( $ra_highlights as $ra_idx => $ra_item ) : ?>
									<div class="tour-highlight-card">
										<span class="tour-highlight-card__num"><?php echo esc_html( sprintf( '%02d', $ra_idx + 1 ) ); ?></span>
										<h3><?php echo esc_html( $ra_item['title'] ?? '' ); ?></h3>
										<?php if ( ! empty( $ra_item['text'] ) ) : ?>
											<p><?php echo esc_html( $ra_item['text'] ); ?></p>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<aside class="tour-layout__aside">
					<div class="tour-sidecard">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Đồng hành cùng cộng đồng', 'realistic-asia' ); ?></p>
						<h2 class="tour-sidecard__title"><?php esc_html_e( 'Tham gia dự án trong hành trình của đoàn', 'realistic-asia' ); ?></h2>
						<p class="tour-sidecard__text">
							<?php esc_html_e( 'Đội ngũ vận hành bền vững của chúng tôi hỗ trợ tích hợp hoạt động cộng đồng thiết thực vào hành trình gia đình, trường học hoặc doanh nghiệp.', 'realistic-asia' ); ?>
						</p>
						<a class="button button--gold button--block" href="<?php echo esc_url( $ra_contact ); ?>">
							<?php esc_html_e( 'Liên hệ tư vấn', 'realistic-asia' ); ?>
						</a>
						<p class="tour-sidecard__direct">
							<a href="<?php echo esc_url( $ra_proj_arch ); ?>"><?php esc_html_e( 'Xem tất cả dự án cộng đồng', 'realistic-asia' ); ?></a>
						</p>
					</div>
				</aside>
			</div>
		</section>

		<?php get_template_part( 'template-parts/global/faq' ); ?>
		<?php get_template_part( 'template-parts/global/cta-dark' ); ?>
	</article>
	</main>
	<?php
endwhile;

get_footer();
