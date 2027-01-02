<?php
/**
 * Standard static & legal page template (Privacy Policy, Terms & Conditions, etc.).
 *
 * Legal pages (`chinh-sach-bao-mat`, `privacy-policy`, `dieu-khoan-va-dieu-kien`,
 * `terms-and-conditions`) render 1-to-1 with realisticasia.com/pages/*:
 * - Left-aligned warm stone `.lg-head` with subtle arches motif + Licence meta line
 * - 2-column `.lg-grid`: sticky left numbered `.lg-toc` (`01`..`N`) + 72ch `.lg-body`
 * - Bottom warm stone `.lg-foot` callout with cross-link to the sibling legal page
 * - No breadcrumb, FAQ, or dark forest CTA band on legal pages
 *
 * Non-legal static pages keep the calm editorial header + prose + CTA band.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_post_id = (int) get_the_ID();
	$ra_slug    = (string) get_post_field( 'post_name', $ra_post_id );

	if ( ra_is_legal_page( $ra_post_id ) ) :
		$ra_raw_content = apply_filters( 'the_content', (string) get_the_content() );
		$ra_prepared    = ra_prepare_legal_toc( (string) $ra_raw_content );
		$ra_toc         = $ra_prepared['toc'];
		$ra_html        = $ra_prepared['html'];

		$ra_is_privacy  = in_array( $ra_slug, array( 'chinh-sach-bao-mat', 'privacy-policy' ), true );
		$ra_sibling_url = $ra_is_privacy
			? ra_get_page_url( 'dieu-khoan-va-dieu-kien', '/dieu-khoan-va-dieu-kien/' )
			: ra_get_page_url( 'chinh-sach-bao-mat', '/chinh-sach-bao-mat/' );
		$ra_sibling_lbl = $ra_is_privacy
			? __( 'Điều khoản và Điều kiện', 'realistic-asia' )
			: __( 'Chính sách bảo mật', 'realistic-asia' );
		?>
		<main id="main" class="site-main lg" tabindex="-1">
			<article class="lg-doc">
				<header class="lg-head">
					<div class="container">
						<p class="eyebrow eyebrow--gold-ink lg-kicker"><?php esc_html_e( 'Pháp lý', 'realistic-asia' ); ?></p>
						<h1 class="lg-title"><?php the_title(); ?></h1>
						<p class="lg-meta">
							<?php esc_html_e( 'Công ty TNHH Realistic Asia · Giấy phép Kinh doanh Dịch vụ Lữ hành Quốc tế số 01-1665/2022/CDLQGVN-GP LHQT', 'realistic-asia' ); ?>
						</p>
					</div>
				</header>

				<div class="container lg-grid<?php echo empty( $ra_toc ) ? ' lg-grid--no-toc' : ''; ?>">
					<?php if ( ! empty( $ra_toc ) ) : ?>
						<aside class="lg-toc" aria-label="<?php esc_attr_e( 'Mục lục trang', 'realistic-asia' ); ?>" data-legal-toc>
							<p class="lg-toc__title"><?php esc_html_e( 'Trong trang này', 'realistic-asia' ); ?></p>
							<ol>
								<?php foreach ( $ra_toc as $ra_item ) : ?>
									<li>
										<a href="#<?php echo esc_attr( $ra_item['id'] ); ?>"><?php echo esc_html( $ra_item['label'] ); ?></a>
									</li>
								<?php endforeach; ?>
							</ol>
						</aside>
					<?php endif; ?>

					<div class="lg-main">
						<div class="lg-body">
							<?php echo $ra_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtered the_content HTML. ?>
						</div>

						<footer class="lg-foot">
							<div>
								<h2><?php esc_html_e( 'Bạn có câu hỏi về trang này?', 'realistic-asia' ); ?></h2>
								<p>
									<?php
									printf(
										wp_kses(
											/* translators: %s: mailto link to request@realisticasia.com. */
											__( 'Gửi email tới %s và đội ngũ của chúng tôi sẽ phản hồi.', 'realistic-asia' ),
											array(
												'a' => array(
													'href' => array(),
												),
											)
										),
										'<a href="mailto:request@realisticasia.com">request@realisticasia.com</a>'
									);
									?>
								</p>
							</div>
							<nav aria-label="<?php esc_attr_e( 'Tài liệu pháp lý liên quan', 'realistic-asia' ); ?>">
								<a class="editorial-link" href="<?php echo esc_url( $ra_sibling_url ); ?>">
									<?php echo esc_html( $ra_sibling_lbl ); ?>
								</a>
							</nav>
						</footer>
					</div>
				</div>
			</article>
		</main>
		<?php
	else :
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
	endif;
endwhile;

get_footer();
