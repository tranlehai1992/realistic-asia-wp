<?php
/**
 * Template Name: Du lịch có trách nhiệm (Responsible Travel)
 *
 * Matches realisticasia.com/responsible and /sustainable-accommodation:
 * - Full-bleed 644px editorial Hero ("Travel that gives back to Asia")
 * - 5-tab Responsible sub-navigation bar + 4-column Travelife Proof bar
 * - 4 Mission Pillars (Environment, Community, Culture, Fair Business)
 * - Deep Forest "In Practice" impact band (6 concrete operational actions)
 * - #accommodations Sustainable Accommodations criteria (01-04)
 * - Community Projects showcase pulling live WP ra_project posts
 * - Deep Forest Closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id  = (int) get_the_ID();
	$ra_hero_id  = (int) get_post_thumbnail_id( $ra_page_id ) ?: ra_get_home_hero_image_id();
	$ra_exp_url  = get_post_type_archive_link( 'ra_experience' ) ?: home_url( '/trai-nghiem/' );
	$ra_proj_url = get_post_type_archive_link( 'ra_project' ) ?: home_url( '/du-an-cong-dong/' );
	$ra_contact  = ra_get_page_url( 'lien-he', '/lien-he/' );

	$ra_projects = new WP_Query(
		array(
			'post_type'      => 'ra_project',
			'post_status'    => 'publish',
			'posts_per_page' => 4,
			'lang'           => ra_current_lang(),
			'orderby'        => 'menu_order date',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);

	$ra_stories_url = ra_get_page_url( 'cau-chuyen', '/cau-chuyen/' );
	$ra_impact_posts = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 4,
			'lang'           => ra_current_lang(),
			's'              => 'vi' === ra_current_lang() ? 'bền vững' : 'sustainab',
			'no_found_rows'  => true,
		)
	);
	if ( ! $ra_impact_posts->have_posts() ) {
		$ra_impact_posts = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 4,
				'lang'           => ra_current_lang(),
				'no_found_rows'  => true,
			)
		);
	}

	$ra_policy_docs = array(
		array( 'kind' => __( 'Chính sách', 'realistic-asia' ), 'title' => __( 'Chính sách phát triển bền vững (Cập nhật mới nhất)', 'realistic-asia' ) ),
		array( 'kind' => __( 'Báo cáo', 'realistic-asia' ), 'title' => __( 'Báo cáo Phát triển Bền vững 2025', 'realistic-asia' ) ),
		array( 'kind' => __( 'Chính sách', 'realistic-asia' ), 'title' => __( 'Chính sách bảo vệ phúc lợi động vật', 'realistic-asia' ) ),
		array( 'kind' => __( 'Tài liệu', 'realistic-asia' ), 'title' => __( 'Bộ tài nguyên du lịch bền vững dành cho đối tác', 'realistic-asia' ) ),
		array( 'kind' => __( 'Danh mục', 'realistic-asia' ), 'title' => __( 'Danh mục cơ sở lưu trú bền vững (PDF)', 'realistic-asia' ) ),
	);

	$ra_pillars = array(
		array(
			'num'   => '01',
			'title' => __( 'Bảo vệ môi trường', 'realistic-asia' ),
			'text'  => __( 'Điều hướng du khách tránh những điểm quá tải, chỉ hợp tác với cơ sở bảo tồn động vật có đạo đức và khuyến khích trải nghiệm ít phát thải: đi bộ, đạp xe, chèo thuyền truyền thống.', 'realistic-asia' ),
		),
		array(
			'num'   => '02',
			'title' => __( 'Hỗ trợ cộng đồng địa phương', 'realistic-asia' ),
			'text'  => __( 'Ưu tiên hướng dẫn viên địa phương, khách sạn bản địa, nhà cung cấp quy mô nhỏ và tour du lịch cộng đồng để nguồn thu ở lại nơi du khách đi qua.', 'realistic-asia' ),
		),
		array(
			'num'   => '03',
			'title' => __( 'Gìn giữ văn hóa bản địa', 'realistic-asia' ),
			'text'  => __( 'Đồng hành cùng nghệ nhân, nhà sử học và chuyên gia văn hóa, tạo nguồn thu ổn định để duy trì các nghề thủ công và tri thức truyền thống.', 'realistic-asia' ),
		),
		array(
			'num'   => '04',
			'title' => __( 'Kinh doanh công bằng & minh bạch', 'realistic-asia' ),
			'text'  => __( 'Điều kiện làm việc công bằng cho đội ngũ, quan hệ đối tác dài hạn với nhà cung cấp và thông tin trung thực, đầy đủ trước chuyến đi cho mọi du khách.', 'realistic-asia' ),
		),
	);

	$ra_impact = array(
		array(
			'title' => __( 'Điện mặt trời tại văn phòng', 'realistic-asia' ),
			'text'  => __( 'Lắp đặt hệ thống năng lượng mặt trời tại văn phòng vận hành nhằm giảm phụ thuộc vào điện lưới.', 'realistic-asia' ),
		),
		array(
			'title' => __( 'Chuỗi nhà cung cấp đồng hành', 'realistic-asia' ),
			'text'  => __( 'Khảo sát định kỳ, chia sẻ sổ tay thực hành và ký kết Chính sách Bền vững cùng hệ thống đối tác lưu trú – vận chuyển.', 'realistic-asia' ),
		),
		array(
			'title' => __( 'Đào tạo bảo vệ trẻ em', 'realistic-asia' ),
			'text'  => __( 'Tập huấn cho tư vấn viên, hướng dẫn viên và tài xế về quy tắc ứng xử có trách nhiệm và bảo vệ trẻ em trong du lịch.', 'realistic-asia' ),
		),
		array(
			'title' => __( 'Mở rộng trải nghiệm bền vững', 'realistic-asia' ),
			'text'  => __( 'Liên tục bổ sung các chương trình du lịch cộng đồng mới tại Việt Nam, Thái Lan, Campuchia và Lào.', 'realistic-asia' ),
		),
		array(
			'title' => __( 'Cứu trợ khẩn cấp tại khu vực', 'realistic-asia' ),
			'text'  => __( 'Phối hợp cung cấp lương thực, nước sạch và nhu yếu phẩm kịp thời cho các gia đình chịu ảnh hưởng thiên tai.', 'realistic-asia' ),
		),
		array(
			'title' => __( 'Văn phòng xanh giảm nhựa dùng một lần', 'realistic-asia' ),
			'text'  => __( 'Loại bỏ chai nhựa dùng một lần trong vận hành tour và áp dụng quy trình tiết giảm giấy in toàn văn phòng.', 'realistic-asia' ),
		),
	);

	$ra_acc_criteria = array(
		array(
			'num'   => '01',
			'title' => __( 'Giảm tác động môi trường', 'realistic-asia' ),
			'text'  => __( 'Ưu tiên cơ sở lưu trú quy mô nhỏ và vừa sử dụng vật liệu thân thiện môi trường, có chương trình tiết kiệm năng lượng và nước rõ ràng.', 'realistic-asia' ),
		),
		array(
			'num'   => '02',
			'title' => __( 'Vận hành có đạo đức', 'realistic-asia' ),
			'text'  => __( 'Đãi ngộ công bằng cho nhân sự địa phương, chính sách bảo vệ trẻ em và nhóm dễ tổn thương cùng hướng dẫn ứng xử cho du khách.', 'realistic-asia' ),
		),
		array(
			'num'   => '03',
			'title' => __( 'Gắn kết cộng đồng bản địa', 'realistic-asia' ),
			'text'  => __( 'Tạo việc làm cho người dân xung quanh, sử dụng nông sản địa phương và chủ động tôn vinh di sản văn hóa vùng miền.', 'realistic-asia' ),
		),
		array(
			'num'   => '04',
			'title' => __( 'Trải nghiệm lưu trú đẳng cấp', 'realistic-asia' ),
			'text'  => __( 'Tiêu chuẩn dịch vụ tinh tế, ấm cúng và đáng tin cậy để mỗi đêm nghỉ đều trở thành điểm nhấn đáng nhớ cho khách hàng.', 'realistic-asia' ),
		),
	);
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="dst-hero">
			<?php if ( $ra_hero_id ) : ?>
				<div class="dst-hero__media" aria-hidden="true">
					<?php ra_image( $ra_hero_id, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
				</div>
			<?php endif; ?>
			<div class="container dst-hero__inner">
				<p class="eyebrow eyebrow--gold dst-hero__kicker"><?php esc_html_e( 'Du lịch có trách nhiệm · Từ năm 2011', 'realistic-asia' ); ?></p>
				<h1 class="dst-hero__title"><?php esc_html_e( 'Hành trình trao lại giá trị cho châu Á', 'realistic-asia' ); ?></h1>
				<p class="dst-hero__lead">
					<?php esc_html_e( 'Suốt 15 năm, Realistic Asia vận hành mọi chuyến đi với sự trân trọng dành cho mảnh đất quê hương: đặt con người bản địa lên hàng đầu, giảm tác động môi trường và xây dựng hợp tác công bằng khắp Đông Nam Á.', 'realistic-asia' ); ?>
				</p>
				<div class="dst-hero__actions">
					<a class="button button--gold" href="#impact">
						<?php esc_html_e( 'Báo cáo & Thực hành', 'realistic-asia' ); ?>
					</a>
					<a class="hero__ghost-link" href="<?php echo esc_url( $ra_exp_url ); ?>">
						<?php esc_html_e( 'Xem trải nghiệm bền vững', 'realistic-asia' ); ?>
					</a>
				</div>
			</div>
		</header>

		<?php get_template_part( 'template-parts/navigation/responsible-tabs', null, array( 'active' => 'approach' ) ); ?>

		<section class="glance-strip" aria-label="<?php esc_attr_e( 'Chứng nhận bền vững', 'realistic-asia' ); ?>">
			<div class="container">
				<div class="glance-strip__grid">
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Chứng nhận', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">Travelife</p>
						<p class="glance-strip__note"><?php esc_html_e( 'Đơn vị lữ hành đạt chứng nhận', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Kinh nghiệm', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( '15 năm', 'realistic-asia' ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'điều hành bản địa từ năm 2011', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Tiêu chuẩn', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">100+</p>
						<p class="glance-strip__note"><?php esc_html_e( 'tiêu chí bền vững được kiểm định', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Hiện diện thực địa', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( '4 quốc gia', 'realistic-asia' ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'văn phòng trực tiếp kiểm soát', 'realistic-asia' ); ?></p>
					</div>
				</div>
			</div>
		</section>

		<section class="band band--ivory">
			<div class="container">
				<div class="svc-intro">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Cách tiếp cận', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Sứ mệnh cho một tương lai du lịch bền vững', 'realistic-asia' ); ?></h2>
					<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
						<div class="prose"><?php the_content(); ?></div>
					<?php else : ?>
						<p class="lead">
							<?php esc_html_e( 'Chúng tôi gìn giữ những vùng đất giới thiệu tới khách hàng của bạn bởi đó chính là quê hương của chúng tôi — liên tục giảm dấu chân vận hành và gia tăng giá trị ở lại cùng cộng đồng địa phương.', 'realistic-asia' ); ?>
						</p>
					<?php endif; ?>
				</div>

				<div class="rt-pillars-grid">
					<?php foreach ( $ra_pillars as $ra_p ) : ?>
						<div class="svc-handle-item">
							<span class="svc-step__num"><?php echo esc_html( $ra_p['num'] ); ?></span>
							<h3><?php echo esc_html( $ra_p['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_p['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="impact" class="band band--forest band--pat-lattice">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Báo cáo bền vững', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Hành động cụ thể trong thực tế', 'realistic-asia' ); ?></h2>
				</header>
				<div class="dst-highlights-grid">
					<?php foreach ( $ra_impact as $ra_idx => $ra_item ) : ?>
						<div class="dst-highlight-item">
							<span class="dst-highlight-item__num"><?php echo esc_html( sprintf( '%02d', $ra_idx + 1 ) ); ?></span>
							<h3><?php echo esc_html( $ra_item['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_item['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section id="accommodations" class="band band--stone band--pat-rings">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Lưu trú bền vững', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Tiêu chí tuyển chọn cơ sở lưu trú', 'realistic-asia' ); ?></h2>
					<p class="lead">
						<?php esc_html_e( 'Các eco-lodge, khách sạn boutique và khu nghỉ được chính đội ngũ của chúng tôi khảo sát thực tế dựa trên bốn tiêu chuẩn cốt lõi.', 'realistic-asia' ); ?>
					</p>
				</header>

				<div class="svc-steps-grid">
					<?php foreach ( $ra_acc_criteria as $ra_c ) : ?>
						<div class="svc-step">
							<span class="svc-step__num"><?php echo esc_html( $ra_c['num'] ); ?></span>
							<h3><?php echo esc_html( $ra_c['title'] ); ?></h3>
							<p><?php echo esc_html( $ra_c['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<?php if ( $ra_projects->have_posts() ) : ?>
			<section class="band band--ivory">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Dự án của chúng tôi', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Đưa giá trị bền vững vào từng chương trình', 'realistic-asia' ); ?></h2>
					</header>
					<div class="dst-stay-grid">
						<?php
						while ( $ra_projects->have_posts() ) :
							$ra_projects->the_post();
							?>
							<article class="card card--editorial">
								<?php if ( has_post_thumbnail() ) : ?>
									<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
										<?php ra_image( (int) get_post_thumbnail_id(), 'ra-card' ); ?>
									</a>
								<?php endif; ?>
								<div class="card__body">
									<p class="card__kicker"><?php esc_html_e( 'Dự án cộng đồng', 'realistic-asia' ); ?></p>
									<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
									<?php if ( has_excerpt() ) : ?>
										<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
									<?php endif; ?>
								</div>
							</article>
							<?php
						endwhile;
						wp_reset_postdata();
						?>
					</div>
					<p class="band__center-cta">
						<a class="editorial-link" href="<?php echo esc_url( $ra_proj_url ); ?>">
							<?php esc_html_e( 'Xem tất cả dự án cộng đồng', 'realistic-asia' ); ?>
						</a>
					</p>
				</div>
			</section>
		<?php endif; ?>

		<section id="policies" class="band band--stone">
			<div class="container">
				<header class="band__head band__head--center">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Dành cho đối tác lữ hành', 'realistic-asia' ); ?></p>
					<h2><?php esc_html_e( 'Chính sách, báo cáo & tài liệu đối tác', 'realistic-asia' ); ?></h2>
					<p class="lead">
						<?php esc_html_e( 'Toàn bộ hồ sơ kiểm định bền vững để bộ phận sản phẩm hoặc thu mua của bạn đánh giá Realistic Asia một cách nhanh chóng, minh bạch.', 'realistic-asia' ); ?>
					</p>
				</header>

				<div class="policy-grid">
					<?php foreach ( $ra_policy_docs as $ra_doc ) : ?>
						<a class="policy-card" href="<?php echo esc_url( add_query_arg( array( 'nhu-cau' => 'sustainability', 'ghi-chu' => $ra_doc['title'] ), $ra_contact ) ); ?>">
							<span class="policy-card__kind"><?php echo esc_html( $ra_doc['kind'] ); ?></span>
							<strong class="policy-card__title"><?php echo esc_html( $ra_doc['title'] ); ?></strong>
							<span class="policy-card__arrow" aria-hidden="true">&rarr;</span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<?php if ( $ra_impact_posts->have_posts() ) : ?>
			<section class="band band--ivory">
				<div class="container">
					<div class="dst-guests__head">
						<div>
							<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Từ thực địa', 'realistic-asia' ); ?></p>
							<h2><?php esc_html_e( 'Những câu chuyện tạo nên khác biệt', 'realistic-asia' ); ?></h2>
						</div>
						<a class="editorial-link" href="<?php echo esc_url( $ra_stories_url ); ?>">
							<?php esc_html_e( 'Tất cả bài viết', 'realistic-asia' ); ?>
						</a>
					</div>
					<div class="dst-stay-grid">
						<?php
						while ( $ra_impact_posts->have_posts() ) :
							$ra_impact_posts->the_post();
							?>
							<a class="dst-stay-card" href="<?php the_permalink(); ?>">
								<span class="dst-stay-card__media">
									<?php if ( has_post_thumbnail() ) : ?>
										<?php ra_image( (int) get_post_thumbnail_id(), 'ra-card' ); ?>
									<?php endif; ?>
								</span>
								<strong class="dst-stay-card__name"><?php the_title(); ?></strong>
								<small class="dst-stay-card__loc"><?php echo esc_html( get_the_date() ); ?></small>
							</a>
							<?php
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'eyebrow'     => __( 'Dành cho đối tác lữ hành', 'realistic-asia' ),
				'title'       => __( 'Cần hồ sơ chính sách bền vững hoặc chương trình CSR cho đoàn?', 'realistic-asia' ),
				'primary_url' => $ra_contact,
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
