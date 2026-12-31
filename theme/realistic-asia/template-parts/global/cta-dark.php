<?php
/**
 * Full-width Deep Forest closing CTA band matching realisticasia.com's dark
 * bottom conversion band on Destinations, Tours, Experiences, and Services.
 *
 * @package RealisticAsia
 *
 * @var array<string,mixed> $args
 */

declare( strict_types = 1 );

$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
$ra_tours   = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );

$ra_eyebrow       = $args['eyebrow'] ?? __( 'Thiết kế riêng', 'realistic-asia' );
$ra_title         = $args['title'] ?? __( 'Đang lên kế hoạch hành trình tại châu Á?', 'realistic-asia' );
$ra_lead          = $args['lead'] ?? __( 'Chia sẻ yêu cầu của bạn và đội ngũ bản địa của chúng tôi sẽ gửi đề xuất thiết kế riêng, thường trong vòng 24 đến 48 giờ.', 'realistic-asia' );
$ra_primary_label = $args['primary_label'] ?? __( 'Yêu cầu tư vấn', 'realistic-asia' );
$ra_primary_url   = $args['primary_url'] ?? $ra_contact;
$ra_second_label  = $args['secondary_label'] ?? __( 'Xem hành trình mẫu', 'realistic-asia' );
$ra_second_url    = $args['secondary_url'] ?? $ra_tours;
$ra_phone         = isset( $args['phone'] ) ? trim( (string) $args['phone'] ) : '';
$ra_divider       = ! empty( $args['divider'] );
$ra_pattern       = isset( $args['pattern'] ) && in_array( (string) $args['pattern'], array( 'scales', 'arches', 'rings', 'lattice' ), true )
	? (string) $args['pattern']
	: 'scales';
?>
<section class="band band--forest band--pat-<?php echo esc_attr( $ra_pattern ); ?> cta-dark-band">
	<div class="container cta-dark-band__inner">
		<?php if ( '' !== $ra_eyebrow ) : ?>
			<p class="eyebrow eyebrow--gold"><?php echo esc_html( $ra_eyebrow ); ?></p>
		<?php endif; ?>
		<h2><?php echo esc_html( $ra_title ); ?></h2>
		<?php if ( '' !== $ra_lead ) : ?>
			<p class="cta-dark-band__lead"><?php echo esc_html( $ra_lead ); ?></p>
		<?php endif; ?>
		<div class="cta-dark-band__actions">
			<a class="button button--gold" href="<?php echo esc_url( $ra_primary_url ); ?>">
				<?php echo esc_html( $ra_primary_label ); ?>
			</a>
			<?php if ( '' !== $ra_second_label && '' !== $ra_second_url ) : ?>
				<?php $ra_is_mailto = str_starts_with( (string) $ra_second_url, 'mailto:' ); ?>
				<a class="hero__ghost-link<?php echo $ra_is_mailto ? ' hero__ghost-link--plain' : ''; ?>" href="<?php echo esc_url( $ra_second_url ); ?>">
					<?php echo esc_html( $ra_second_label ); ?>
				</a>
			<?php endif; ?>
			<?php if ( '' !== $ra_phone ) : ?>
				<a class="hero__ghost-link hero__ghost-link--plain" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $ra_phone ) ); ?>">
					<?php echo esc_html( $ra_phone ); ?>
				</a>
			<?php endif; ?>
		</div>
		<?php if ( $ra_divider ) : ?>
			<hr class="cta-dark-band__rule" aria-hidden="true">
		<?php endif; ?>
	</div>
</section>
