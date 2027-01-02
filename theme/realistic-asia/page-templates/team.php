<?php
/**
 * Template Name: Đội ngũ (Meet the Team)
 *
 * Matches realisticasia.com/meet-the-team:
 * - Split editorial hero (copy + CTAs left, Night of Gratitude full-team photo right)
 * - 4-tab About sub-navigation ("Our Team" active) + 4-column Team Proof bar
 * - 5-pill Department jump navigation bar
 * - Full 51-member team roster across 5 departments (Leadership 5-col, others 6-col)
 *   driven by WP option `ra_team_roster` with "Video intro" badges & interactive Bio/Video modal
 * - Dark Deep Forest "Off the clock — A team that travels together" 9-photo carousel (`ra_team_gallery`)
 * - Deep Forest "Work with us" closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id      = (int) get_the_ID();
	$ra_is_vi        = ( 'vi' === ra_current_lang() );
	$ra_nav          = ra_get_nav_data();
	$ra_hero_id      = (int) get_post_thumbnail_id( $ra_page_id ) ?: ra_get_home_hero_image_id();
	$ra_how          = ra_get_page_url( 'cach-lam-viec', '' );
	$ra_contact      = ra_get_page_url( 'lien-he', '/lien-he/' );
	$ra_partner      = add_query_arg( 'nhu-cau', 'partner', $ra_contact );
	$ra_responsible  = (string) ( $ra_nav['responsible_url'] ?: home_url( '/du-lich-co-trach-nhiem/' ) );
	if ( '' === $ra_how || home_url( '/' ) === $ra_how ) {
		$ra_how = $ra_contact;
	}

	$ra_roster  = get_option( 'ra_team_roster', array() );
	$ra_roster  = is_array( $ra_roster ) ? $ra_roster : array();
	$ra_gallery = get_option( 'ra_team_gallery', array() );
	$ra_gallery = is_array( $ra_gallery ) ? $ra_gallery : array();

	$ra_total_staff = 0;
	foreach ( $ra_roster as $ra_grp ) {
		$ra_total_staff += count( (array) ( $ra_grp['members'] ?? array() ) );
	}
	if ( $ra_total_staff < 1 ) {
		$ra_total_staff = 51;
	}
	?>
	<main id="main" class="site-main" tabindex="-1">
		<header class="team-hero band--pat-arches">
			<div class="container team-hero__grid">
				<div class="team-hero__copy">
					<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Về Realistic Asia · Đội ngũ', 'realistic-asia' ); ?></p>
					<h1 class="team-hero__title"><?php esc_html_e( 'Những con người đứng sau mỗi hành trình', 'realistic-asia' ); ?></h1>
					<p class="team-hero__lead">
						<?php esc_html_e( 'Các chuyên viên tư vấn, điều hành và trưởng văn phòng từng là người du lịch bụi, chủ nhà bản địa, người mới đến và cư dân lâu năm. Cùng nhau, chúng tôi mang hiểu biết thực địa vào mọi chương trình thiết kế cho bạn.', 'realistic-asia' ); ?>
					</p>
					<div class="team-hero__actions">
						<a class="button button--gold" href="#teams"><?php esc_html_e( 'Gặp gỡ đội ngũ', 'realistic-asia' ); ?></a>
						<a class="editorial-link" href="<?php echo esc_url( $ra_how ); ?>"><?php esc_html_e( 'Cách chúng tôi hợp tác', 'realistic-asia' ); ?></a>
					</div>
				</div>
				<?php if ( $ra_hero_id ) : ?>
					<figure class="team-hero__media">
						<?php ra_image( $ra_hero_id, 'ra-hero', array( 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
					</figure>
				<?php endif; ?>
			</div>
		</header>

		<?php get_template_part( 'template-parts/navigation/about-tabs', null, array( 'active' => 'team' ) ); ?>

		<section class="glance-strip" aria-label="<?php esc_attr_e( 'Quy mô đội ngũ', 'realistic-asia' ); ?>">
			<div class="container">
				<div class="glance-strip__grid">
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Nhân sự', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php echo esc_html( (string) $ra_total_staff ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'trên năm bộ phận', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Văn phòng trực thuộc', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( '4 quốc gia', 'realistic-asia' ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'Hà Nội, Bangkok, Siem Reap, Luang Prabang', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Ngôn ngữ tư vấn', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">EN · DE · ES</p>
						<p class="glance-strip__note"><?php esc_html_e( 'Tư vấn theo ngôn ngữ khách hàng', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Thị trường đối tác', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( '3 đại diện', 'realistic-asia' ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'Anh, Mỹ, Úc & New Zealand', 'realistic-asia' ); ?></p>
					</div>
				</div>
			</div>
		</section>

		<section id="teams" class="band band--ivory team-roster-band">
			<div class="container">
				<?php if ( ! empty( $ra_roster ) ) : ?>
					<nav class="team-jump" aria-label="<?php esc_attr_e( 'Nhảy nhanh tới bộ phận', 'realistic-asia' ); ?>">
						<?php foreach ( $ra_roster as $ra_jidx => $ra_jgrp ) : ?>
							<?php
							$ra_jtitle = $ra_is_vi ? (string) ( $ra_jgrp['dept_vi'] ?? '' ) : (string) ( $ra_jgrp['dept_en'] ?? '' );
							$ra_jslug  = ! empty( $ra_jgrp['slug'] ) ? sanitize_html_class( (string) $ra_jgrp['slug'] ) : 'group-' . ( $ra_jidx + 1 );
							$ra_jcnt   = count( (array) ( $ra_jgrp['members'] ?? array() ) );
							if ( ! $ra_jcnt ) {
								continue;
							}
							?>
							<a class="team-jump__pill" href="#<?php echo esc_attr( $ra_jslug ); ?>">
								<span><?php echo esc_html( $ra_jtitle ); ?></span>
								<span class="team-jump__count"><?php echo esc_html( (string) $ra_jcnt ); ?></span>
							</a>
						<?php endforeach; ?>
					</nav>

					<?php foreach ( $ra_roster as $ra_gidx => $ra_grp ) : ?>
						<?php
						$ra_dtitle = $ra_is_vi ? (string) ( $ra_grp['dept_vi'] ?? '' ) : (string) ( $ra_grp['dept_en'] ?? '' );
						$ra_dslug  = ! empty( $ra_grp['slug'] ) ? sanitize_html_class( (string) $ra_grp['slug'] ) : 'group-' . ( $ra_gidx + 1 );
						$ra_mems   = (array) ( $ra_grp['members'] ?? array() );
						$ra_mcnt   = count( $ra_mems );
						if ( ! $ra_mcnt ) {
							continue;
						}
						$ra_grid_cls = ( 0 === $ra_gidx ) ? 'dst-team-grid team-grid--lead' : 'dst-team-grid';
						?>
						<div id="<?php echo esc_attr( $ra_dslug ); ?>" class="team-dept<?php echo 0 === $ra_gidx ? ' team-dept--first' : ''; ?>">
							<div class="team-dept__head">
								<h2><?php echo esc_html( $ra_dtitle ); ?></h2>
								<span class="team-dept__count">
									<?php
									printf(
										/* translators: %d: number of people in the department. */
										esc_html__( '%d thành viên', 'realistic-asia' ),
										$ra_mcnt
									);
									?>
								</span>
							</div>
							<div class="<?php echo esc_attr( $ra_grid_cls ); ?>">
								<?php foreach ( $ra_mems as $ra_m ) : ?>
									<?php
									$ra_mimg   = (int) ( $ra_m['image'] ?? 0 );
									$ra_mname  = (string) ( $ra_m['name'] ?? '' );
									$ra_mrole  = $ra_is_vi ? (string) ( $ra_m['role_vi'] ?? '' ) : (string) ( $ra_m['role_en'] ?? '' );
									$ra_mid    = ! empty( $ra_m['id'] ) ? sanitize_html_class( (string) $ra_m['id'] ) : '';
									$ra_mvideo = trim( (string) ( $ra_m['video_url'] ?? '' ) );
									$ra_mbio   = $ra_is_vi
										? trim( (string) ( $ra_m['bio_vi'] ?? $ra_m['bio_en'] ?? '' ) )
										: trim( (string) ( $ra_m['bio_en'] ?? '' ) );
									$ra_mfull  = $ra_mimg ? (string) wp_get_attachment_image_url( $ra_mimg, 'ra-card' ) : '';
									$ra_first  = explode( ' ', trim( $ra_mname ) )[0] ?: $ra_mname;
									$ra_mcta_l = sprintf(
										/* translators: %s: team member's first name. */
										__( 'Lên hành trình cùng %s', 'realistic-asia' ),
										$ra_first
									);
									$ra_mcta_u = add_query_arg(
										'ghi-chu',
										sprintf( __( 'Lên hành trình cùng %s', 'realistic-asia' ), $ra_mname ),
										$ra_contact
									);
									?>
									<article class="dst-team-card team-card"<?php echo '' !== $ra_mid ? ' id="' . esc_attr( $ra_mid ) . '"' : ''; ?>>
										<button
											type="button"
											class="team-card__btn"
											data-team-member
											data-member-name="<?php echo esc_attr( $ra_mname ); ?>"
											data-member-role="<?php echo esc_attr( $ra_mrole ); ?>"
											data-member-bio="<?php echo esc_attr( $ra_mbio ); ?>"
											data-member-photo="<?php echo esc_url( $ra_mfull ); ?>"
											data-member-video="<?php echo esc_url( $ra_mvideo ); ?>"
											data-member-cta-label="<?php echo esc_attr( $ra_mcta_l ); ?>"
											data-member-cta-url="<?php echo esc_url( $ra_mcta_u ); ?>"
										>
											<span class="dst-team-card__media team-card__media">
												<?php if ( $ra_mimg ) : ?>
													<?php ra_image( $ra_mimg, 'ra-card' ); ?>
												<?php endif; ?>
												<?php if ( '' !== $ra_mvideo ) : ?>
													<span class="team-card__video-badge" aria-hidden="true">
														<span class="team-card__play">▶</span>
														<?php esc_html_e( 'Video giới thiệu', 'realistic-asia' ); ?>
													</span>
												<?php endif; ?>
											</span>
											<strong class="dst-team-card__name"><?php echo esc_html( $ra_mname ); ?></strong>
											<?php if ( '' !== $ra_mrole ) : ?>
												<small class="dst-team-card__role"><?php echo esc_html( $ra_mrole ); ?></small>
											<?php endif; ?>
										</button>
									</article>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				<?php elseif ( '' !== trim( (string) get_the_content() ) ) : ?>
					<div class="container--narrow prose"><?php the_content(); ?></div>
				<?php endif; ?>
			</div>
		</section>

		<?php if ( ! empty( $ra_gallery ) ) : ?>
			<section class="band band--forest ab-life">
				<div class="container">
					<header class="ab-section-head ab-life__head">
						<div>
							<p class="eyebrow eyebrow--gold"><?php esc_html_e( 'Ngoài giờ làm việc', 'realistic-asia' ); ?></p>
							<h2><?php esc_html_e( 'Đội ngũ cùng nhau trải nghiệm thực địa', 'realistic-asia' ); ?></h2>
						</div>
						<a class="hero__ghost-link" href="<?php echo esc_url( $ra_responsible ); ?>">
							<?php esc_html_e( 'Hành trình du lịch có trách nhiệm', 'realistic-asia' ); ?>
						</a>
					</header>

					<div class="team-life-carousel" data-team-carousel>
						<div class="team-life-track" data-team-track>
							<?php foreach ( $ra_gallery as $ra_gitem ) : ?>
								<?php
								$ra_gid = (int) ( $ra_gitem['image'] ?? 0 );
								if ( ! $ra_gid ) {
									continue;
								}
								?>
								<figure class="team-life-slide">
									<?php ra_image( $ra_gid, 'ra-hero', array( 'loading' => 'eager' ) ); ?>
								</figure>
							<?php endforeach; ?>
						</div>
						<button type="button" class="team-life-nav team-life-nav--prev" data-team-prev aria-label="<?php esc_attr_e( 'Ảnh trước', 'realistic-asia' ); ?>">‹</button>
						<button type="button" class="team-life-nav team-life-nav--next" data-team-next aria-label="<?php esc_attr_e( 'Ảnh tiếp theo', 'realistic-asia' ); ?>">›</button>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'eyebrow'         => __( 'Làm việc cùng chúng tôi', 'realistic-asia' ),
				'title'           => __( 'Kết nối trực tiếp với một chuyên gia riêng cho khách hàng của bạn', 'realistic-asia' ),
				'lead'            => __( 'Chia sẻ về doanh nghiệp và những hành trình bạn đang bán. Chúng tôi sẽ giới thiệu chuyên viên tư vấn phù hợp nhất với thị trường và ngôn ngữ của bạn.', 'realistic-asia' ),
				'primary_label'   => __( 'Giới thiệu doanh nghiệp của bạn', 'realistic-asia' ),
				'primary_url'     => $ra_partner,
				'secondary_label' => 'request@realisticasia.com',
				'secondary_url'   => 'mailto:request@realisticasia.com',
				'divider'         => true,
			)
		);
		?>

		<div id="ra-team-modal" class="team-modal" hidden>
			<div class="team-modal__backdrop" data-team-close></div>
			<div class="team-modal__panel" role="dialog" aria-modal="true" aria-labelledby="ra-team-modal-name">
				<button type="button" class="team-modal__close" data-team-close aria-label="<?php esc_attr_e( 'Đóng', 'realistic-asia' ); ?>">×</button>
				<div class="team-modal__media">
					<img alt="" data-tm-photo hidden>
					<div class="team-modal__video-wrap" data-tm-video-wrap hidden></div>
					<button type="button" class="team-modal__video-btn" data-tm-video-btn hidden>
						<span aria-hidden="true">▶</span>
						<span><?php esc_html_e( 'Xem video giới thiệu', 'realistic-asia' ); ?></span>
					</button>
				</div>
				<div class="team-modal__body">
					<p class="eyebrow eyebrow--gold-ink team-modal__role" data-tm-role></p>
					<h2 id="ra-team-modal-name" class="team-modal__name" data-tm-name></h2>
					<p class="team-modal__bio" data-tm-bio></p>
					<div class="team-modal__actions">
						<a class="button button--gold" href="<?php echo esc_url( $ra_contact ); ?>" data-tm-cta></a>
						<a class="editorial-link" href="mailto:request@realisticasia.com">request@realisticasia.com</a>
					</div>
				</div>
			</div>
		</div>
	</main>
	<?php
endwhile;

get_footer();
