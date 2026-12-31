<?php
/**
 * Signature Experiences archive matching realisticasia.com/travel-experiences:
 * - Full-bleed 644px editorial Hero ("Experiences that turn a trip into a story")
 * - Split editorial Approach intro ("Built by hand, not for the masses")
 * - WordPress-driven Signature Experiences 3-col editorial catalogue
 * - 5 thematic chapters (Cultural, Culinary, Local, Lodges, Out of the ordinary)
 * - Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_lang     = ra_current_lang();
$ra_contact  = ra_get_page_url( 'lien-he', '/lien-he/' );
$ra_resp_url = ra_get_page_url( 'du-lich-co-trach-nhiem', '/du-lich-co-trach-nhiem/' );

$ra_exps = new WP_Query(
	array(
		'post_type'      => 'ra_experience',
		'post_status'    => 'publish',
		'posts_per_page' => 24,
		'lang'           => $ra_lang,
		'orderby'        => 'menu_order date',
		'order'          => 'DESC',
	)
);

$ra_hero_img = ( ! empty( $ra_exps->posts ) && has_post_thumbnail( $ra_exps->posts[0]->ID ) )
	? (int) get_post_thumbnail_id( $ra_exps->posts[0]->ID )
	: ra_get_home_hero_image_id();

$ra_chapters = array(
	array(
		'num'   => '01',
		'title' => __( 'Trải nghiệm văn hóa & di sản', 'realistic-asia' ),
		'text'  => __( 'Văn hóa sống động trong cách một vùng đất kể câu chuyện, giữ lễ hội và chế tác vật dụng thường ngày. Những điểm chạm văn hóa có chiều sâu làm nên linh hồn của hành trình.', 'realistic-asia' ),
	),
	array(
		'num'   => '02',
		'title' => __( 'Trải nghiệm ẩm thực bản địa', 'realistic-asia' ),
		'text'  => __( 'Ẩm thực kể lịch sử của cả vùng đất, và mỗi ký ức du hành đều mang một hương vị riêng — từ gánh hàng sớm đến bữa cơm thân mật trong căn bếp gia đình.', 'realistic-asia' ),
	),
	array(
		'num'   => '03',
		'title' => __( 'Đời sống & nghề thủ công địa phương', 'realistic-asia' ),
		'text'  => __( 'Cách chân thật nhất để hiểu một điểm đến là sống chậm lại cùng người dân bản địa: nghề thủ công truyền thống, nông trại hữu cơ và nhịp sống trên sông nước.', 'realistic-asia' ),
	),
	array(
		'num'   => '04',
		'title' => __( 'Khu nghỉ mang bản sắc vùng đất', 'realistic-asia' ),
		'text'  => __( 'Không chọn những khu nghỉ đại trà vô danh. Mọi khách sạn và eco-lodge đều được đội ngũ trực tiếp khảo sát để hài hòa với cảnh quan và cộng đồng xung quanh.', 'realistic-asia' ),
	),
	array(
		'num'   => '05',
		'title' => __( 'Khám phá ngoài lối mòn quen thuộc', 'realistic-asia' ),
		'text'  => __( 'Dành thời gian tại những vùng đất ít người đặt chân tới — kết hợp trekking nhẹ nhàng, thiên nhiên nguyên sơ và những khoảnh khắc tĩnh tại khó quên.', 'realistic-asia' ),
	),
);
?>
<main id="main" class="site-main" tabindex="-1">
	<header class="dst-hero">
		<?php if ( $ra_hero_img ) : ?>
			<div class="dst-hero__media" aria-hidden="true">
				<?php ra_image( $ra_hero_img, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
			</div>
		<?php endif; ?>
		<div class="container dst-hero__inner">
			<p class="eyebrow eyebrow--gold dst-hero__kicker"><?php esc_html_e( 'Trải nghiệm bản địa độc quyền', 'realistic-asia' ); ?></p>
			<h1 class="dst-hero__title"><?php esc_html_e( 'Những trải nghiệm biến chuyến đi thành câu chuyện', 'realistic-asia' ); ?></h1>
			<p class="dst-hero__lead">
				<?php esc_html_e( 'Các trải nghiệm quy mô nhỏ, chân thực do chính đội ngũ bản địa thiết kế. Triển khai riêng lẻ hoặc đan cài tinh tế vào lịch trình trọn gói của khách hàng.', 'realistic-asia' ); ?>
			</p>
			<div class="dst-hero__actions">
				<a class="button button--gold" href="#experiences-catalogue">
					<?php esc_html_e( 'Khám phá các trải nghiệm', 'realistic-asia' ); ?>
				</a>
				<a class="hero__ghost-link" href="<?php echo esc_url( $ra_resp_url ); ?>">
					<?php esc_html_e( 'Trải nghiệm bền vững', 'realistic-asia' ); ?>
				</a>
			</div>
		</div>
	</header>

	<div class="dst-breadcrumb-wrap">
		<?php get_template_part( 'template-parts/global/breadcrumb' ); ?>
	</div>

	<section class="band band--ivory">
		<div class="container">
			<div class="split-approach">
				<div class="split-approach__head">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Cách tiếp cận', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Thiết kế thủ công, không dành cho số đông', 'realistic-asia' ); ?></h2>
				</div>
				<div class="split-approach__copy">
					<p>
						<?php esc_html_e( 'Ngay từ những ngày đầu, chúng tôi chọn lối đi khác với các công ty sản xuất tour đại trà. Đội ngũ bản địa tại bốn văn phòng liên tục tìm kiếm, thử nghiệm và hoàn thiện những cuộc gặp gỡ thực sự có chiều sâu.', 'realistic-asia' ); ?>
					</p>
					<p>
						<?php esc_html_e( 'Mỗi trải nghiệm đều được vận hành ở quy mô nhỏ, tôn trọng nhịp sống cộng đồng và đảm bảo giá trị kinh tế chảy trực tiếp về cho người dân địa phương.', 'realistic-asia' ); ?>
					</p>
				</div>
			</div>
		</div>
	</section>

	<?php if ( $ra_exps->have_posts() ) : ?>
		<section id="experiences-catalogue" class="band band--stone band--pat-rings">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Độc quyền tại Realistic Asia', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Danh mục trải nghiệm chọn lọc', 'realistic-asia' ); ?></h2>
				</header>

				<div class="grid grid--3 grid--editorial">
					<?php
					while ( $ra_exps->have_posts() ) :
						$ra_exps->the_post();
						$ra_eid   = (int) get_the_ID();
						$ra_eloc  = trim( (string) get_post_meta( $ra_eid, 'ra_location', true ) );
						$ra_eslug = (string) get_post_field( 'post_name', $ra_eid );
						?>
						<article class="card card--editorial exp-archive-card">
							<?php if ( has_post_thumbnail() ) : ?>
								<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
									<?php ra_image( (int) get_post_thumbnail_id(), 'ra-card' ); ?>
								</a>
							<?php endif; ?>
							<div class="card__body">
								<p class="card__kicker"><?php echo esc_html( '' !== $ra_eloc ? $ra_eloc : __( 'Châu Á · Trải nghiệm riêng', 'realistic-asia' ) ); ?></p>
								<h3 class="card__title">
									<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
								</h3>
								<?php if ( has_excerpt() ) : ?>
									<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
								<?php endif; ?>
								<div class="card__footer">
									<a class="editorial-link card__editorial-link" href="<?php echo esc_url( add_query_arg( 'trai-nghiem', $ra_eslug, $ra_contact ) ); ?>">
										<?php esc_html_e( 'Thêm vào yêu cầu tư vấn', 'realistic-asia' ); ?>
									</a>
								</div>
							</div>
						</article>
						<?php
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="band band--ivory">
		<div class="container">
			<header class="band__head band__head--center">
				<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( '5 mạch trải nghiệm', 'realistic-asia' ); ?></p>
				<h2><?php esc_html_e( 'Những lát cắt tạo nên bản sắc chuyến đi', 'realistic-asia' ); ?></h2>
			</header>
			<div class="svc-handles-grid">
				<?php foreach ( $ra_chapters as $ra_ch ) : ?>
					<div class="svc-handle-item">
						<span class="svc-step__num"><?php echo esc_html( $ra_ch['num'] ); ?></span>
						<h3><?php echo esc_html( $ra_ch['title'] ); ?></h3>
						<p><?php echo esc_html( $ra_ch['text'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php
	get_template_part(
		'template-parts/global/cta-dark',
		null,
		array(
			'eyebrow' => __( 'Hợp tác cùng chúng tôi', 'realistic-asia' ),
			'title'   => __( 'Hãy cho chúng tôi biết khách hàng của bạn đang tìm kiếm điều gì', 'realistic-asia' ),
			'lead'    => __( 'Chúng tôi sẽ đề xuất những trải nghiệm phù hợp nhất và lồng ghép tinh tế vào lịch trình đề xuất trong vòng 24 đến 48 giờ.', 'realistic-asia' ),
		)
	);
	?>
</main>
<?php
get_footer();
