<?php
/**
 * Enquiry submission feedback.
 *
 * The handler redirects to /lien-he/?enquiry=sent, but nothing was reading
 * that, so a traveller who submitted the form saw an empty form again with no
 * confirmation. On the primary conversion path that is the worst place to
 * leave someone uncertain.
 *
 * Wording follows the feedback rules in the design system: say what happened
 * and what comes next.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_state = isset( $_GET['enquiry'] ) ? sanitize_key( wp_unslash( $_GET['enquiry'] ) ) : '';

if ( ! in_array( $ra_state, array( 'sent', 'invalid', 'error', 'rate_limited' ), true ) ) {
	return;
}

$ra_messages = array(
	'sent'         => array(
		'kind'  => 'success',
		'title' => __( 'Đã gửi yêu cầu', 'realistic-asia' ),
		'text'  => __( 'Chuyên gia phụ trách khu vực bạn quan tâm sẽ liên hệ trong vòng một ngày làm việc.', 'realistic-asia' ),
	),
	'invalid'      => array(
		'kind'  => 'warning',
		'title' => __( 'Thông tin chưa hoàn tất', 'realistic-asia' ),
		'text'  => __( 'Vui lòng kiểm tra lại họ tên và email, rồi gửi lại.', 'realistic-asia' ),
	),
	'rate_limited' => array(
		'kind'  => 'warning',
		'title' => __( 'Bạn vừa gửi nhiều yêu cầu liên tiếp', 'realistic-asia' ),
		'text'  => __( 'Vui lòng đợi vài phút trước khi gửi thêm, hoặc liên hệ trực tiếp với chúng tôi.', 'realistic-asia' ),
	),
	'error'        => array(
		'kind'  => 'danger',
		'title' => __( 'Chưa thể gửi yêu cầu', 'realistic-asia' ),
		'text'  => __( 'Kết nối bị gián đoạn. Hãy thử gửi lại, hoặc liên hệ trực tiếp với chúng tôi.', 'realistic-asia' ),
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
</div>
