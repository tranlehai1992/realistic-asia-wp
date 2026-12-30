<?php
/**
 * Blog / Travel Stories archive.
 *
 * Scopes posts to the active language (6 Vietnamese flagship stories on VI,
 * 170 English stories on EN) and resolves the translated posts-page title.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_lang       = ra_current_lang();
$ra_posts_page = (int) get_option( 'page_for_posts' );
if ( $ra_posts_page && function_exists( 'pll_get_post' ) ) {
	$ra_translated_page = pll_get_post( $ra_posts_page, $ra_lang );
	if ( $ra_translated_page && 'publish' === get_post_status( (int) $ra_translated_page ) ) {
		$ra_posts_page = (int) $ra_translated_page;
	}
}

$ra_paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

$ra_blog = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => (int) get_option( 'posts_per_page' ),
		'paged'          => $ra_paged,
		'lang'           => $ra_lang,
	)
);

if ( ! $ra_blog->have_posts() ) {
	$ra_blog = new WP_Query(
		array(
			'post_type'          => 'post',
			'post_status'        => 'publish',
			'posts_per_page'     => (int) get_option( 'posts_per_page' ),
			'paged'              => $ra_paged,
			'lang'               => '',
			'ra_untranslated_ok' => true,
		)
	);
}
?>

<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

<main id="main" class="site-main" tabindex="-1">
	<header class="page-header">
		<div class="container">
			<p class="eyebrow"><?php esc_html_e( 'Góc nhìn chuyên gia', 'realistic-asia' ); ?></p>
			<h1>
				<?php
				$ra_page_title = $ra_posts_page
					? (string) get_post_field( 'post_title', $ra_posts_page )
					: '';

				echo esc_html(
					'' !== $ra_page_title
						? $ra_page_title
						: __( 'Câu chuyện hành trình', 'realistic-asia' )
				);
				?>
			</h1>

			<?php
			$ra_intro = $ra_posts_page ? get_post_field( 'post_content', $ra_posts_page ) : '';
			if ( $ra_intro ) :
				?>
				<div class="lead"><?php echo wp_kses_post( $ra_intro ); ?></div>
			<?php endif; ?>
		</div>
	</header>

	<section class="section">
		<div class="container">
			<?php if ( $ra_blog->have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( $ra_blog->have_posts() ) :
						$ra_blog->the_post();
						get_template_part( 'template-parts/cards/post', null, array( 'heading' => 'h2' ) );
					endwhile;
					wp_reset_postdata();
					?>
				</div>

				<?php
				$ra_links = paginate_links(
					array(
						'total'     => (int) $ra_blog->max_num_pages,
						'current'   => $ra_paged,
						'mid_size'  => 1,
						'prev_text' => __( 'Trước', 'realistic-asia' ),
						'next_text' => __( 'Sau', 'realistic-asia' ),
					)
				);
				if ( $ra_links ) :
					?>
					<nav class="navigation pagination" aria-label="<?php esc_attr_e( 'Điều hướng trang', 'realistic-asia' ); ?>">
						<div class="nav-links"><?php echo wp_kses_post( (string) $ra_links ); ?></div>
					</nav>
				<?php endif; ?>
			<?php else : ?>
				<div class="empty-state">
					<p class="empty-state__title"><?php esc_html_e( 'Chưa có bài viết', 'realistic-asia' ); ?></p>
					<p><?php esc_html_e( 'Nội dung đang được cập nhật.', 'realistic-asia' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
