<?php
/**
 * Community Projects archive matching realisticasia.com/our-project:
 * - Split architectural editorial header with 2x2 impact figures right
 * - 5-tab Responsible Travel sub-navigation bar ("Projects" active)
 * - Crisp 3-column WordPress ra_project cards with clean badge overlay
 * - Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
$ra_projects = new WP_Query(
	array(
		'post_type'      => 'ra_project',
		'post_status'    => 'publish',
		'posts_per_page' => 18,
		'lang'           => ra_current_lang(),
		'orderby'        => 'menu_order date',
		'order'          => 'ASC',
	)
);
?>
<main id="main" class="site-main" tabindex="-1">
	<header class="split-head band--pat-arches">
		<div class="container split-head__grid">
			<div class="split-head__copy">
				<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?></p>
				<h1 class="split-head__title"><?php esc_html_e( 'Dự án của chúng tôi', 'realistic-asia' ); ?></h1>
				<p class="split-head__lead">
					<?php esc_html_e( 'Chúng tôi chăm sóc di sản và thiên nhiên tại các điểm đến thông qua những dự án cộng đồng tự khởi xướng, hợp tác phi lợi nhuận và hoạt động tình nguyện cùng đội ngũ. Nhiều dự án có thể lồng ghép trực tiếp vào chương trình đoàn của bạn.', 'realistic-asia' ); ?>
				</p>
			</div>

			<div class="split-head__stats">
				<div class="split-head__stat">
					<p class="split-head__num"><?php echo esc_html( (string) max( 4, (int) $ra_projects->found_posts ) ); ?></p>
					<p class="split-head__label"><?php esc_html_e( 'Dự án triển khai', 'realistic-asia' ); ?></p>
				</div>
				<div class="split-head__stat">
					<p class="split-head__num">4</p>
					<p class="split-head__label"><?php esc_html_e( 'Quốc gia đồng hành', 'realistic-asia' ); ?></p>
				</div>
				<div class="split-head__stat">
					<p class="split-head__num"><?php esc_html_e( '15 năm', 'realistic-asia' ); ?></p>
					<p class="split-head__label"><?php esc_html_e( 'Trao giá trị trở lại', 'realistic-asia' ); ?></p>
				</div>
				<div class="split-head__stat">
					<p class="split-head__num"><?php esc_html_e( 'Đoàn khách', 'realistic-asia' ); ?></p>
					<p class="split-head__label"><?php esc_html_e( 'Có thể cùng tham gia', 'realistic-asia' ); ?></p>
				</div>
			</div>
		</div>
	</header>

	<?php get_template_part( 'template-parts/navigation/responsible-tabs', null, array( 'active' => 'projects' ) ); ?>

	<section class="band band--ivory">
		<div class="container">
			<?php if ( $ra_projects->have_posts() ) : ?>
				<div class="grid grid--3 grid--editorial">
					<?php
					while ( $ra_projects->have_posts() ) :
						$ra_projects->the_post();
						$ra_pid   = (int) get_the_ID();
						$ra_ploc  = trim( (string) get_post_meta( $ra_pid, 'ra_location', true ) );
						$ra_pkind = trim( (string) get_post_meta( $ra_pid, 'ra_impact_metric', true ) );
						?>
						<article class="card card--editorial project-card">
							<?php if ( has_post_thumbnail() ) : ?>
								<a class="card__media project-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
									<?php ra_image( (int) get_post_thumbnail_id(), 'ra-card' ); ?>
									<span class="project-card__badge"><?php echo esc_html( '' !== $ra_pkind ? $ra_pkind : __( 'Dự án của chúng tôi', 'realistic-asia' ) ); ?></span>
								</a>
							<?php endif; ?>
							<div class="card__body">
								<p class="card__kicker"><?php echo esc_html( '' !== $ra_ploc ? $ra_ploc : __( 'Việt Nam · Đông Nam Á', 'realistic-asia' ) ); ?></p>
								<h2 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
								<?php if ( has_excerpt() ) : ?>
									<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 26 ) ); ?></p>
								<?php endif; ?>
								<div class="card__footer">
									<a class="editorial-link card__editorial-link" href="<?php the_permalink(); ?>">
										<?php esc_html_e( 'Tìm hiểu dự án', 'realistic-asia' ); ?>
									</a>
								</div>
							</div>
						</article>
						<?php
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			<?php else : ?>
				<div class="empty-state">
					<p class="empty-state__title"><?php esc_html_e( 'Đang cập nhật các dự án cộng đồng', 'realistic-asia' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="band band--stone band--pat-rings">
		<div class="container">
			<div class="dst-guests__head">
				<div>
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Dành cho đoàn & MICE', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Tích hợp ngày hoạt động CSR vào chương trình đoàn', 'realistic-asia' ); ?></h2>
					<p class="lead" style="margin-top:0.75rem;max-width:62ch;">
						<?php esc_html_e( 'Các đoàn doanh nghiệp và khen thưởng có thể dành nửa ngày hoặc trọn ngày đồng hành cùng một dự án cộng đồng. Chúng tôi chọn hoạt động phù hợp quy mô đoàn và thống nhất trước với địa phương để chuyến thăm thực sự hữu ích.', 'realistic-asia' ); ?>
					</p>
				</div>
				<a class="button button--dark" href="<?php echo esc_url( add_query_arg( 'nhu-cau', 'csr', $ra_contact ) ); ?>">
					<?php esc_html_e( 'Lên kế hoạch hoạt động CSR', 'realistic-asia' ); ?>
				</a>
			</div>

			<div class="style-pillars">
				<div class="style-pillar">
					<span class="style-pillar__num">01</span>
					<h3><?php esc_html_e( 'Chọn mục tiêu phù hợp', 'realistic-asia' ); ?></h3>
					<p><?php esc_html_e( 'Trường học vùng cao, sân chơi trẻ em, làm sạch bờ biển hay nông trại cộng đồng ngay trên tuyến hành trình của đoàn.', 'realistic-asia' ); ?></p>
				</div>
				<div class="style-pillar">
					<span class="style-pillar__num">02</span>
					<h3><?php esc_html_e( 'Chuẩn bị kỹ cùng địa phương', 'realistic-asia' ); ?></h3>
					<p><?php esc_html_e( 'Vật tư, thời gian, điều phối viên bản địa và tài liệu hướng dẫn đoàn được chuẩn bị chu đáo từ trước.', 'realistic-asia' ); ?></p>
				</div>
				<div class="style-pillar">
					<span class="style-pillar__num">03</span>
					<h3><?php esc_html_e( 'Tạo tác động bền vững', 'realistic-asia' ); ?></h3>
					<p><?php esc_html_e( 'Hoạt động gắn liền với kế hoạch dài hạn của cộng đồng và gửi lại báo cáo hình ảnh tác động sau chuyến đi.', 'realistic-asia' ); ?></p>
				</div>
			</div>
		</div>
	</section>

	<?php
	get_template_part(
		'template-parts/global/cta-dark',
		null,
		array(
			'title'           => __( 'Bạn có ý tưởng hoặc mục tiêu cộng đồng muốn đồng hành?', 'realistic-asia' ),
			'lead'            => __( 'Chia sẻ với chúng tôi về dự án hoặc tác động mà khách hàng của bạn mong muốn tạo ra. Đội ngũ Phát triển Bền vững sẽ phản hồi trực tiếp.', 'realistic-asia' ),
			'primary_label'   => __( 'Liên hệ đội ngũ bền vững', 'realistic-asia' ),
			'primary_url'     => add_query_arg( 'nhu-cau', 'csr', $ra_contact ),
			'secondary_label' => 'request@realisticasia.com',
			'secondary_url'   => 'mailto:request@realisticasia.com',
		)
	);
	?>
</main>
<?php
get_footer();
