<?php
/**
 * Homepage.
 *
 * Structured to the template flow in docs/design-guideline.html
 * (Hero -> Proof -> Destinations -> Tours -> Experiences -> Travel Styles ->
 * Responsible Travel -> Travel Stories -> Final CTA). Every section is driven
 * by real, language-synchronised WordPress content.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_lang = ra_current_lang();

$ra_destinations = new WP_Query(
	array(
		'post_type'              => 'ra_destination',
		'posts_per_page'         => 6,
		'post_status'            => 'publish',
		'lang'                   => $ra_lang,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'orderby'                => 'menu_order title',
		'order'                  => 'ASC',
	)
);

$ra_tours = new WP_Query(
	array(
		'post_type'      => 'ra_tour',
		'posts_per_page' => 6,
		'post_status'    => 'publish',
		'lang'           => $ra_lang,
		'no_found_rows'  => true,
		'orderby'        => 'menu_order date',
		'order'          => 'ASC',
	)
);

if ( ! $ra_tours->have_posts() ) {
	$ra_tours = new WP_Query(
		array(
			'post_type'          => 'ra_tour',
			'posts_per_page'     => 6,
			'post_status'        => 'publish',
			'no_found_rows'      => true,
			'lang'               => '',
			'ra_untranslated_ok' => true,
		)
	);
}

$ra_experiences = new WP_Query(
	array(
		'post_type'              => 'ra_experience',
		'posts_per_page'         => 6,
		'post_status'            => 'publish',
		'lang'                   => $ra_lang,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
	)
);

$ra_projects = new WP_Query(
	array(
		'post_type'              => 'ra_project',
		'posts_per_page'         => 3,
		'post_status'            => 'publish',
		'lang'                   => $ra_lang,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
	)
);

$ra_posts = new WP_Query(
	array(
		'post_type'              => 'post',
		'posts_per_page'         => 3,
		'post_status'            => 'publish',
		'lang'                   => $ra_lang,
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
	)
);

if ( ! $ra_posts->have_posts() ) {
	$ra_posts = new WP_Query(
		array(
			'post_type'              => 'post',
			'posts_per_page'         => 3,
			'post_status'            => 'publish',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'lang'                   => '',
			'ra_untranslated_ok'     => true,
		)
	);
}

$ra_hero_image = ra_get_home_hero_image_id();
$ra_nav        = ra_get_nav_data();
$ra_styles     = $ra_nav['styles'];

/*
 * Four factual trust pillars grounded directly in migration/mirror/about-us.txt
 * (offices in Hanoi, Bangkok, Siem Reap, Luang Prabang; business license issued
 * 20/07/2011; 100% tailor-made private trips; local immersion & responsible
 * travel). No fabricated ratings, reviews, or prices.
 */
$ra_proof_items = array(
	array(
		'icon'  => 'route',
		'title' => __( 'Hành trình thiết kế riêng', 'realistic-asia' ),
		'text'  => __( 'Mọi lịch trình được xây dựng theo nhịp đi, sở thích và quỹ thời gian của riêng bạn.', 'realistic-asia' ),
	),
	array(
		'icon'  => 'globe',
		'title' => __( 'Chuyên gia bản địa từ 2011', 'realistic-asia' ),
		'text'  => __( 'Văn phòng trực tiếp tại Hà Nội, Bangkok, Siem Reap và Luang Prabang khắp 15 điểm đến châu Á.', 'realistic-asia' ),
	),
	array(
		'icon'  => 'compass',
		'title' => __( 'Trải nghiệm địa phương thật', 'realistic-asia' ),
		'text'  => __( 'Kết nối trực tiếp cùng nghệ nhân, đầu bếp và cộng đồng bản địa thay vì lịch trình đại trà.', 'realistic-asia' ),
	),
	array(
		'icon'  => 'leaf',
		'title' => __( 'Du lịch có trách nhiệm', 'realistic-asia' ),
		'text'  => __( 'Ưu tiên nhà cung cấp địa phương, bảo tồn văn hóa và đồng hành cùng các dự án cộng đồng.', 'realistic-asia' ),
	),
);
?>

<main id="main" class="site-main" tabindex="-1">
	<section class="hero hero--home">
		<?php if ( $ra_hero_image ) : ?>
			<div class="hero__media">
				<?php
				ra_image(
					$ra_hero_image,
					'ra-hero',
					array(
						'fetchpriority' => 'high',
						'loading'       => 'eager',
						'decoding'      => 'sync',
					)
				);
				?>
			</div>
		<?php endif; ?>

		<div class="container hero__inner">
			<p class="eyebrow"><?php esc_html_e( 'Chuyên gia du lịch bản địa', 'realistic-asia' ); ?></p>
			<h1 class="hero__title"><?php esc_html_e( 'Hành trình châu Á được thiết kế riêng cho bạn', 'realistic-asia' ); ?></h1>
			<p class="hero__lead">
				<?php esc_html_e( 'Chúng tôi lắng nghe nhịp đi, sở thích và quỹ thời gian của bạn, rồi dựng nên một lịch trình không giống bất kỳ ai khác.', 'realistic-asia' ); ?>
			</p>
			<div class="hero__actions">
				<a class="button button--primary button--large" href="<?php echo esc_url( ra_get_page_url( 'lien-he', '/lien-he/' ) ); ?>">
					<?php echo ra_icon( 'route', 'ra-icon ra-icon--sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
				</a>
				<?php if ( $ra_nav['dest_archive'] ) : ?>
					<a class="button button--on-dark button--large" href="<?php echo esc_url( $ra_nav['dest_archive'] ); ?>">
						<?php esc_html_e( 'Khám phá điểm đến', 'realistic-asia' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="proof-strip" aria-label="<?php esc_attr_e( 'Vì sao chọn Realistic Asia', 'realistic-asia' ); ?>">
		<div class="container">
			<div class="proof-strip__grid">
				<?php foreach ( $ra_proof_items as $ra_item ) : ?>
					<div class="proof-item">
						<span class="proof-item__icon" aria-hidden="true">
							<?php echo ra_icon( $ra_item['icon'], 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</span>
						<div>
							<h2 class="proof-item__title"><?php echo esc_html( $ra_item['title'] ); ?></h2>
							<p class="proof-item__text"><?php echo esc_html( $ra_item['text'] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php if ( $ra_destinations->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<div class="section__head">
					<div>
						<p class="eyebrow"><?php esc_html_e( '15 điểm đến châu Á', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Điểm đến nổi bật', 'realistic-asia' ); ?></h2>
						<p class="lead"><?php esc_html_e( 'Từ Việt Nam, Thái Lan, Campuchia, Lào đến Nhật Bản và Bali — mỗi vùng đất là một nhịp sống riêng.', 'realistic-asia' ); ?></p>
					</div>
					<?php if ( $ra_nav['dest_archive'] ) : ?>
						<a class="section__more" href="<?php echo esc_url( $ra_nav['dest_archive'] ); ?>">
							<?php esc_html_e( 'Xem tất cả điểm đến', 'realistic-asia' ); ?>
							<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_destinations->have_posts() ) :
						$ra_destinations->the_post();
						get_template_part( 'template-parts/cards/destination' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_tours->have_posts() ) : ?>
		<section class="section section--muted">
			<div class="container">
				<div class="section__head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Lịch trình gợi ý', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Hành trình gợi ý', 'realistic-asia' ); ?></h2>
						<p class="lead"><?php esc_html_e( 'Những lịch trình mẫu để bắt đầu. Mọi hành trình đều có thể điều chỉnh theo ý bạn.', 'realistic-asia' ); ?></p>
					</div>
					<?php if ( $ra_nav['tour_archive'] ) : ?>
						<a class="section__more" href="<?php echo esc_url( $ra_nav['tour_archive'] ); ?>">
							<?php esc_html_e( 'Xem tất cả hành trình', 'realistic-asia' ); ?>
							<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_tours->have_posts() ) :
						$ra_tours->the_post();
						get_template_part( 'template-parts/cards/tour' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_experiences->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<div class="section__head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Trải nghiệm chọn lọc', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Trải nghiệm bản địa độc quyền', 'realistic-asia' ); ?></h2>
						<p class="lead"><?php esc_html_e( 'Những cuộc gặp gỡ thật cùng nghệ nhân, đầu bếp và cộng đồng bản địa mà bạn khó tìm thấy ở lịch trình đại trà.', 'realistic-asia' ); ?></p>
					</div>
					<?php if ( $ra_nav['experience_archive'] ) : ?>
						<a class="section__more" href="<?php echo esc_url( $ra_nav['experience_archive'] ); ?>">
							<?php esc_html_e( 'Xem tất cả trải nghiệm', 'realistic-asia' ); ?>
							<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_experiences->have_posts() ) :
						$ra_experiences->the_post();
						get_template_part( 'template-parts/cards/generic' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_styles ) : ?>
		<section class="section section--muted">
			<div class="container">
				<div class="section__head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Nhịp đi của riêng bạn', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Khám phá theo phong cách', 'realistic-asia' ); ?></h2>
					</div>
				</div>
				<ul class="chip-list">
					<?php foreach ( $ra_styles as $ra_style ) : ?>
						<li>
							<a class="chip chip--link" href="<?php echo esc_url( $ra_style['url'] ); ?>">
								<?php echo esc_html( $ra_style['name'] ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_projects->have_posts() ) : ?>
		<section class="section">
			<div class="container">
				<div class="section__head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Cam kết bền vững', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?></h2>
						<p class="lead"><?php esc_html_e( 'Các dự án cộng đồng và bảo tồn môi trường chúng tôi trực tiếp đồng hành tại điểm đến.', 'realistic-asia' ); ?></p>
					</div>
					<a class="section__more" href="<?php echo esc_url( $ra_nav['responsible_url'] ); ?>">
						<?php esc_html_e( 'Tìm hiểu thêm', 'realistic-asia' ); ?>
						<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
					</a>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_projects->have_posts() ) :
						$ra_projects->the_post();
						get_template_part( 'template-parts/cards/generic' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $ra_posts->have_posts() ) : ?>
		<section class="section section--muted">
			<div class="container">
				<div class="section__head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Góc nhìn chuyên gia', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Câu chuyện hành trình', 'realistic-asia' ); ?></h2>
					</div>
					<?php if ( $ra_nav['stories_url'] ) : ?>
						<a class="section__more" href="<?php echo esc_url( $ra_nav['stories_url'] ); ?>">
							<?php esc_html_e( 'Xem tất cả bài viết', 'realistic-asia' ); ?>
							<?php echo ra_icon( 'arrow-right', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
						</a>
					<?php endif; ?>
				</div>
				<div class="grid grid--3">
					<?php
					while ( $ra_posts->have_posts() ) :
						$ra_posts->the_post();
						get_template_part( 'template-parts/cards/post' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="section">
		<div class="container">
			<?php get_template_part( 'template-parts/global/cta' ); ?>
		</div>
	</section>
</main>

<?php
get_footer();
