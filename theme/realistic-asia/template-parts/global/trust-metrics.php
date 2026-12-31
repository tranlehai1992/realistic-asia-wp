<?php
/**
 * 4-column stone metrics bar matching realisticasia.com's dst-trust strip
 * used across Destinations, Destination detail, About, and Services pages.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_metrics = ! empty( $args['metrics'] ) && is_array( $args['metrics'] ) ? $args['metrics'] : array(
	array(
		'figure' => __( '15 năm', 'realistic-asia' ),
		'label'  => __( 'Thiết kế hành trình riêng tại Đông Nam Á', 'realistic-asia' ),
	),
	array(
		'figure' => __( '4 văn phòng', 'realistic-asia' ),
		'label'  => __( 'Đội ngũ trực thuộc tại Việt Nam, Thái Lan, Campuchia và Lào', 'realistic-asia' ),
	),
	array(
		'figure' => '24–48 h',
		'label'  => __( 'Gửi đề xuất hành trình thiết kế riêng cho khách hàng của bạn', 'realistic-asia' ),
	),
	array(
		'figure' => '24/7',
		'label'  => __( 'Hỗ trợ tại điểm đến xuyên suốt chuyến đi của khách', 'realistic-asia' ),
	),
);
?>
<section class="trust-metrics" aria-label="<?php esc_attr_e( 'Năng lực vận hành bản địa', 'realistic-asia' ); ?>">
	<div class="container">
		<div class="trust-metrics__grid">
			<?php foreach ( $ra_metrics as $ra_m ) : ?>
				<div class="trust-metrics__item">
					<p class="trust-metrics__figure"><?php echo esc_html( $ra_m['figure'] ); ?></p>
					<p class="trust-metrics__label"><?php echo esc_html( $ra_m['label'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
