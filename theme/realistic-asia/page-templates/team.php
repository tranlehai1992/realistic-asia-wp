<?php
/**
 * Template Name: Đội ngũ (Meet the Team)
 *
 * Matches realisticasia.com/meet-the-team:
 * - Split editorial hero (copy + CTAs left, full team photo right)
 * - 4-tab About sub-navigation ("Our Team" active) + 4-column Team Proof bar
 * - Full 51-member team roster across 5 specialist departments (Leadership,
 *   Sales & travel consultants, Marketing, Operations & back office, Partner
 *   representatives) driven by WP option `ra_team_roster`
 * - "A team that travels together" culture gallery driven by `ra_team_gallery`
 * - Deep Forest closing CTA band
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

while ( have_posts() ) :
	the_post();

	$ra_page_id  = (int) get_the_ID();
	$ra_is_vi    = ( 'vi' === ra_current_lang() );
	$ra_hero_id  = (int) get_post_thumbnail_id( $ra_page_id ) ?: ra_get_home_hero_image_id();
	$ra_how      = ra_get_page_url( 'cach-lam-viec', '' );
	$ra_contact  = ra_get_page_url( 'lien-he', '/lien-he/' );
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
						<?php esc_html_e( 'Các chuyên viên tư vấn, điều hành và trưởng văn phòng từng đi qua từng cung đường và sống cùng văn hóa địa phương — mang hiểu biết thực tế vào từng chương trình thiết kế cho bạn.', 'realistic-asia' ); ?>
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
						<p class="glance-strip__note"><?php esc_html_e( 'trên năm khối chuyên môn', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Văn phòng trực thuộc', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( '4 quốc gia', 'realistic-asia' ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'Hà Nội · Bangkok · Siem Reap · Luang Prabang', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Ngôn ngữ tư vấn', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value">VI · EN · DE · ES</p>
						<p class="glance-strip__note"><?php esc_html_e( 'Tư vấn theo ngôn ngữ khách hàng', 'realistic-asia' ); ?></p>
					</div>
					<div class="glance-strip__item">
						<p class="glance-strip__label"><?php esc_html_e( 'Thị trường đối tác', 'realistic-asia' ); ?></p>
						<p class="glance-strip__value"><?php esc_html_e( '3 khu vực', 'realistic-asia' ); ?></p>
						<p class="glance-strip__note"><?php esc_html_e( 'Anh, Mỹ, Úc & New Zealand', 'realistic-asia' ); ?></p>
					</div>
				</div>
			</div>
		</section>

		<section id="teams" class="band band--ivory">
			<div class="container">
				<?php if ( ! empty( $ra_roster ) ) : ?>
					<?php foreach ( $ra_roster as $ra_gidx => $ra_grp ) : ?>
						<?php
						$ra_dtitle = $ra_is_vi ? (string) ( $ra_grp['dept_vi'] ?? '' ) : (string) ( $ra_grp['dept_en'] ?? '' );
						$ra_mems   = (array) ( $ra_grp['members'] ?? array() );
						if ( empty( $ra_mems ) ) {
							continue;
						}
						?>
						<div class="team-dept<?php echo 0 === $ra_gidx ? ' team-dept--first' : ''; ?>">
							<div class="team-dept__head">
								<h2><?php echo esc_html( $ra_dtitle ); ?></h2>
								<span class="team-dept__count"><?php echo esc_html( (string) count( $ra_mems ) ); ?></span>
							</div>
							<div class="dst-team-grid">
								<?php foreach ( $ra_mems as $ra_m ) : ?>
									<?php
									$ra_mimg  = (int) ( $ra_m['image'] ?? 0 );
									$ra_mname = (string) ( $ra_m['name'] ?? '' );
									$ra_mrole = $ra_is_vi ? (string) ( $ra_m['role_vi'] ?? '' ) : (string) ( $ra_m['role_en'] ?? '' );
									?>
									<article class="dst-team-card">
										<span class="dst-team-card__media">
											<?php if ( $ra_mimg ) : ?>
												<?php ra_image( $ra_mimg, 'ra-card' ); ?>
											<?php endif; ?>
										</span>
										<strong class="dst-team-card__name"><?php echo esc_html( $ra_mname ); ?></strong>
										<?php if ( '' !== $ra_mrole ) : ?>
											<small class="dst-team-card__role"><?php echo esc_html( $ra_mrole ); ?></small>
										<?php endif; ?>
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
			<section class="band band--stone band--pat-rings">
				<div class="container">
					<header class="band__head band__head--center">
						<p class="eyebrow eyebrow--gold-ink"><?php esc_html_e( 'Văn hóa đội ngũ', 'realistic-asia' ); ?></p>
						<h2><?php esc_html_e( 'Đội ngũ cùng nhau trải nghiệm thực địa', 'realistic-asia' ); ?></h2>
					</header>
					<div class="dst-guests-grid">
						<?php foreach ( $ra_gallery as $ra_gitem ) : ?>
							<?php
							$ra_gid = (int) ( $ra_gitem['image'] ?? 0 );
							if ( ! $ra_gid ) {
								continue;
							}
							?>
							<figure class="dst-guest-card">
								<span class="dst-guest-card__media">
									<?php ra_image( $ra_gid, 'ra-card' ); ?>
								</span>
							</figure>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/global/cta-dark',
			null,
			array(
				'title'           => __( 'Kết nối trực tiếp với một chuyên gia riêng cho khách hàng của bạn', 'realistic-asia' ),
				'primary_label'   => __( 'Bắt đầu yêu cầu tư vấn', 'realistic-asia' ),
				'primary_url'     => $ra_contact,
				'secondary_label' => 'request@realisticasia.com',
				'secondary_url'   => 'mailto:request@realisticasia.com',
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
