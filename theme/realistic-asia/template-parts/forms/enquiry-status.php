<?php
/**
 * Enquiry submission feedback with live post-submit quick contact options.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag after redirect.
$ra_state = isset( $_GET['enquiry'] ) ? sanitize_key( wp_unslash( $_GET['enquiry'] ) ) : '';

if ( ! in_array( $ra_state, array( 'sent', 'invalid', 'error', 'rate_limited' ), true ) ) {
	return;
}

$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );

$ra_messages = array(
	'sent'         => array(
		'kind'  => 'success',
		'title' => __( 'Đã gửi yêu cầu thành công', 'realistic-asia' ),
		'text'  => __( 'Cảm ơn bạn đã liên hệ Realistic Asia. Chuyên gia phụ trách khu vực của chúng tôi sẽ phản hồi trong vòng 24–48 giờ làm việc.', 'realistic-asia' ),
	),
	'invalid'      => array(
		'kind'  => 'warning',
		'title' => __( 'Thông tin chưa hoàn tất', 'realistic-asia' ),
		'text'  => __( 'Vui lòng kiểm tra lại họ tên, địa chỉ email và xác nhận đồng ý Chính sách bảo mật, rồi gửi lại.', 'realistic-asia' ),
	),
	'rate_limited' => array(
		'kind'  => 'warning',
		'title' => __( 'Bạn vừa gửi nhiều yêu cầu liên tiếp', 'realistic-asia' ),
		'text'  => __( 'Vui lòng đợi vài phút trước khi gửi thêm, hoặc liên hệ trực tiếp với chúng tôi qua Hotline / WhatsApp.', 'realistic-asia' ),
	),
	'error'        => array(
		'kind'  => 'danger',
		'title' => __( 'Chưa thể gửi yêu cầu', 'realistic-asia' ),
		'text'  => __( 'Kết nối bị gián đoạn. Hãy thử gửi lại, hoặc liên hệ trực tiếp với chúng tôi qua email request@realisticasia.com.', 'realistic-asia' ),
	),
);

$ra_message = $ra_messages[ $ra_state ];
?>
<div
	class="notice notice--<?php echo esc_attr( $ra_message['kind'] ); ?>"
	role="<?php echo 'success' === $ra_state ? 'status' : 'alert'; ?>"
	tabindex="-1"
	id="enquiry-status"
>
	<p class="notice__title"><?php echo esc_html( $ra_message['title'] ); ?></p>
	<p class="notice__text"><?php echo esc_html( $ra_message['text'] ); ?></p>

	<?php if ( 'sent' === $ra_state ) : ?>
		<div class="notice__quick-grid">
			<a class="notice__quick" href="https://wa.me/84971900132" target="_blank" rel="noopener">
				<strong><?php esc_html_e( 'Nhắn tin WhatsApp', 'realistic-asia' ); ?></strong>
				<span>+84 971 900 132</span>
			</a>
			<a class="notice__quick" href="tel:+84977860338">
				<strong><?php esc_html_e( 'Gọi văn phòng Hà Nội', 'realistic-asia' ); ?></strong>
				<span>+84 977 860 338</span>
			</a>
			<a class="notice__quick" href="<?php echo esc_url( add_query_arg( 'topic', 'beratung', $ra_contact ) ); ?>">
				<strong><?php esc_html_e( 'Đặt lịch gọi video', 'realistic-asia' ); ?></strong>
				<span>Google Meet</span>
			</a>
			<a class="notice__quick" href="tel:+18009566340">
				<strong><?php esc_html_e( 'Mỹ & Canada (miễn cước)', 'realistic-asia' ); ?></strong>
				<span>+1 (800) 956-6340</span>
			</a>
		</div>
	<?php endif; ?>
</div>
