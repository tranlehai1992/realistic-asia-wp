<?php
/**
 * Job detail.
 *
 * Applications route to the enquiry form rather than a separate system: the
 * legacy /job/apply page had no distinct mechanism either, and one inbox is
 * simpler for a team of this size until recruitment volume argues otherwise.
 *
 * WordPress resolves single.php before singular.php, so a custom post type
 * without its own file inherits the blog template and its publication date.
 * These types share the same layout; the file exists to claim the hierarchy.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article class="entry">
		<?php if ( has_post_thumbnail() ) : ?>
			<header class="hero">
				<div class="hero__media"><?php the_post_thumbnail( 'ra-hero', array( 'fetchpriority' => 'high' ) ); ?></div>
				<div class="container hero__inner">
					<h1 class="hero__title"><?php the_title(); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="hero__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
				</div>
			</header>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

		<main id="main" class="site-main" tabindex="-1">
			<div class="container">
				<?php if ( ! has_post_thumbnail() ) : ?>
					<h1><?php the_title(); ?></h1>
				<?php endif; ?>

				<div class="prose"><?php the_content(); ?></div>
			</div>

			<?php
			$ra_highlights = ra_get_group( 'ra_highlights' );
			if ( $ra_highlights ) :
				?>
				<section class="section section--muted">
					<div class="container">
						<h2><?php esc_html_e( 'Điểm nhấn', 'realistic-asia' ); ?></h2>
						<div class="grid grid--3">
							<?php foreach ( $ra_highlights as $ra_item ) : ?>
								<div class="highlight">
									<h3><?php echo esc_html( $ra_item['title'] ?? '' ); ?></h3>
									<?php if ( ! empty( $ra_item['text'] ) ) : ?>
										<p><?php echo esc_html( $ra_item['text'] ); ?></p>
									<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<?php get_template_part( 'template-parts/global/faq' ); ?>

			<div class="container section">
				<?php
				$ra_apply = function_exists( 'ra_find_page' ) ? ra_find_page( 'lien-he' ) : 0;

				get_template_part(
					'template-parts/global/cta',
					null,
					array(
						'title'   => __( 'Quan tâm tới vị trí này?', 'realistic-asia' ),
						'text'    => __( 'Gửi cho chúng tôi hồ sơ và vài dòng về lý do bạn muốn làm việc cùng Realistic Asia.', 'realistic-asia' ),
						'actions' => array(
							array(
								'label'   => __( 'Gửi hồ sơ ứng tuyển', 'realistic-asia' ),
								'url'     => $ra_apply ? (string) get_permalink( $ra_apply ) : home_url( '/lien-he/' ),
								'variant' => 'primary',
							),
						),
					)
				);
				?>
			</div>
		</main>
	</article>
	<?php
endwhile;

get_footer();
