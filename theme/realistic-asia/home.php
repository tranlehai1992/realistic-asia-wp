<?php
/**
 * Blog index.
 *
 * Used for the posts page. Without this template WordPress falls back to
 * index.php, which renders no page heading.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_posts_page = (int) get_option( 'page_for_posts' );

/*
 * The posts page runs its own query rather than the main one.
 *
 * Polylang narrows the main query for a static posts page before pre_get_posts
 * runs, so the fallback in inc/multilingual.php cannot reach it. A dedicated
 * query is clearer than fighting the plugin's internals.
 */
$ra_paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

$ra_blog = new WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => (int) get_option( 'posts_per_page' ),
		'paged'          => $ra_paged,
		// Show untranslated posts while the backlog is worked through.
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);
?>

<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>

<main id="main" class="site-main" tabindex="-1">
	<header class="section">
		<div class="container">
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
			echo wp_kses_post(
				(string) paginate_links(
					array(
						'total'     => (int) $ra_blog->max_num_pages,
						'current'   => $ra_paged,
						'mid_size'  => 1,
						'prev_text' => __( 'Trước', 'realistic-asia' ),
						'next_text' => __( 'Sau', 'realistic-asia' ),
					)
				)
			);
			?>
		<?php else : ?>
			<div class="empty-state">
				<p class="empty-state__title"><?php esc_html_e( 'Chưa có bài viết', 'realistic-asia' ); ?></p>
				<p><?php esc_html_e( 'Nội dung đang được cập nhật.', 'realistic-asia' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();
