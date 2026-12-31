<?php
/**
 * Enquiry form.
 *
 * Reads context query parameters (?trai-nghiem=, ?nhu-cau=, ?diem-den=) passed
 * from Homepage, Experience Spotlight, Destination Hero, and Service CTAs so
 * the visitor never has to re-type their selected interest.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_tour_title = is_singular( 'ra_tour' ) ? get_the_title() : '';
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only prefill from GET links.
$ra_q_tour_id = absint( $_GET['tour'] ?? $_GET['t'] ?? 0 );
$ra_q_note    = isset( $_GET['ghi-chu'] )
	? sanitize_textarea_field( wp_unslash( $_GET['ghi-chu'] ) )
	: ( isset( $_GET['note'] ) ? sanitize_textarea_field( wp_unslash( $_GET['note'] ) ) : '' );
$ra_q_exp     = isset( $_GET['trai-nghiem'] ) ? sanitize_title( wp_unslash( $_GET['trai-nghiem'] ) ) : '';
$ra_q_intent  = isset( $_GET['nhu-cau'] ) ? sanitize_title( wp_unslash( $_GET['nhu-cau'] ) ) : '';
$ra_q_dest    = isset( $_GET['diem-den'] ) ? sanitize_text_field( wp_unslash( $_GET['diem-den'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended

$ra_prefill_notes = array();
if ( $ra_q_tour_id > 0 && '' === $ra_tour_title ) {
	$ra_tour_post = get_post( $ra_q_tour_id );
	if ( $ra_tour_post instanceof WP_Post && 'ra_tour' === $ra_tour_post->post_type && 'publish' === $ra_tour_post->post_status ) {
		$ra_tour_title      = get_the_title( $ra_tour_post );
		/* translators: %s: tour itinerary title. */
		$ra_prefill_notes[] = sprintf( __( 'Hành trình quan tâm: %s', 'realistic-asia' ), $ra_tour_title );
	}
}
if ( '' !== $ra_q_exp ) {
	$ra_exp_post = get_page_by_path( $ra_q_exp, OBJECT, 'ra_experience' );
	$ra_exp_name = $ra_exp_post instanceof WP_Post ? get_the_title( $ra_exp_post->ID ) : ucwords( str_replace( '-', ' ', $ra_q_exp ) );
	/* translators: %s: experience title. */
	$ra_prefill_notes[] = sprintf( __( 'Trải nghiệm quan tâm: %s', 'realistic-asia' ), $ra_exp_name );
}
if ( '' !== $ra_q_dest ) {
	$ra_dest_post = get_page_by_path( sanitize_title( $ra_q_dest ), OBJECT, 'ra_destination' );
	$ra_dest_name = $ra_dest_post instanceof WP_Post ? get_the_title( $ra_dest_post->ID ) : $ra_q_dest;
	/* translators: %s: destination name. */
	$ra_prefill_notes[] = sprintf( __( 'Điểm đến quan tâm: %s', 'realistic-asia' ), $ra_dest_name );
}
$ra_intent_labels = array(
	'partner'                  => __( 'Đăng ký đối tác lữ hành / Travel Advisor', 'realistic-asia' ),
	'tailor-made'              => __( 'Thiết kế hành trình riêng (Tailor-Made FIT)', 'realistic-asia' ),
	'tailor-made-tours'        => __( 'Thiết kế hành trình riêng (Tailor-Made FIT)', 'realistic-asia' ),
	'hanh-trinh-thiet-ke-rieng'=> __( 'Thiết kế hành trình riêng (Tailor-Made FIT)', 'realistic-asia' ),
	'group'                    => __( 'Lên kế hoạch cho đoàn riêng', 'realistic-asia' ),
	'private-group-travel'     => __( 'Lên kế hoạch cho đoàn riêng', 'realistic-asia' ),
	'du-lich-nhom-rieng'       => __( 'Lên kế hoạch cho đoàn riêng', 'realistic-asia' ),
	'edu'                      => __( 'Thiết kế hành trình học đường & giáo dục', 'realistic-asia' ),
	'educational-school-trips' => __( 'Thiết kế hành trình học đường & giáo dục', 'realistic-asia' ),
	'hanh-trinh-giao-duc'      => __( 'Thiết kế hành trình học đường & giáo dục', 'realistic-asia' ),
	'concierge'                => __( 'Chăm sóc & điều hành tại điểm đến 24/7', 'realistic-asia' ),
	'concierge-support'        => __( 'Chăm sóc & điều hành tại điểm đến 24/7', 'realistic-asia' ),
	'cham-soc-dieu-hanh'       => __( 'Chăm sóc & điều hành tại điểm đến 24/7', 'realistic-asia' ),
	'contact'                  => __( 'Trao đổi trực tiếp cùng đội ngũ', 'realistic-asia' ),
	'brochures'                => __( 'Nhận trọn bộ ấn phẩm & Sales Kit 2027/28', 'realistic-asia' ),
	'hotels'                   => __( 'Yêu cầu báo giá hệ thống khách sạn chọn lọc', 'realistic-asia' ),
);
if ( '' !== $ra_q_intent && isset( $ra_intent_labels[ $ra_q_intent ] ) ) {
	/* translators: %s: selected intent label. */
	$ra_prefill_notes[] = sprintf( __( 'Nhu cầu: %s', 'realistic-asia' ), $ra_intent_labels[ $ra_q_intent ] );
}
if ( '' !== $ra_q_note ) {
	$ra_q_note          = mb_substr( $ra_q_note, 0, 600 );
	/* translators: %s: custom tailoring note. */
	$ra_prefill_notes[] = sprintf( __( 'Ghi chú tùy chỉnh: %s', 'realistic-asia' ), $ra_q_note );
}
$ra_prefill_text = implode( "\n", $ra_prefill_notes );
$ra_is_partner   = ( 'partner' === $ra_q_intent );
$ra_source_url   = is_singular() ? (string) get_permalink() : home_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ) );
?>
<form class="enquiry-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
	<?php wp_nonce_field( 'ra_enquiry', 'ra_enquiry_nonce' ); ?>
	<input type="hidden" name="action" value="ra_enquiry">
	<input type="hidden" name="ra_source_url" value="<?php echo esc_url( $ra_source_url ); ?>">
	<input type="hidden" name="ra_lang" value="<?php echo esc_attr( ra_current_lang() ); ?>">
	<?php if ( '' !== $ra_q_intent ) : ?>
		<input type="hidden" name="ra_intent" value="<?php echo esc_attr( $ra_q_intent ); ?>">
	<?php endif; ?>

	<?php if ( $ra_tour_title ) : ?>
		<input type="hidden" name="ra_tour" value="<?php echo esc_attr( $ra_tour_title ); ?>">
	<?php endif; ?>

	<?php if ( '' !== $ra_prefill_text ) : ?>
		<div class="enquiry-context" role="note">
			<p class="enquiry-context__label"><?php esc_html_e( 'Thông tin đã chọn trước:', 'realistic-asia' ); ?></p>
			<p class="enquiry-context__value"><?php echo nl2br( esc_html( $ra_prefill_text ) ); ?></p>
		</div>
	<?php endif; ?>

	<p class="field field--hp" aria-hidden="true">
		<label for="ra-website"><?php esc_html_e( 'Trang web', 'realistic-asia' ); ?></label>
		<input type="text" id="ra-website" name="ra_website" value="" tabindex="-1" autocomplete="off">
	</p>

	<fieldset class="enquiry-roles">
		<legend class="field__label"><?php esc_html_e( 'Bạn là...', 'realistic-asia' ); ?></legend>
		<div class="enquiry-roles__grid">
			<label class="enquiry-role">
				<input type="radio" name="ra_role" value="partner" <?php checked( $ra_is_partner || '' === $ra_q_intent ); ?>>
				<span>
					<strong><?php esc_html_e( 'Đại lý du lịch / Travel Advisor', 'realistic-asia' ); ?></strong>
					<small><?php esc_html_e( 'Làm việc trong ngành lữ hành', 'realistic-asia' ); ?></small>
				</span>
			</label>
			<label class="enquiry-role">
				<input type="radio" name="ra_role" value="traveller" <?php checked( ! $ra_is_partner && '' !== $ra_q_intent ); ?>>
				<span>
					<strong><?php esc_html_e( 'Du khách cá nhân', 'realistic-asia' ); ?></strong>
					<small><?php esc_html_e( 'Tự lên kế hoạch cho chuyến đi của mình', 'realistic-asia' ); ?></small>
				</span>
			</label>
		</div>
	</fieldset>

	<div class="grid grid--2">
		<p class="field">
			<label class="field__label" for="ra-name">
				<?php esc_html_e( 'Họ và tên', 'realistic-asia' ); ?>
				<span class="field__required" aria-hidden="true">*</span>
			</label>
			<input type="text" id="ra-name" name="ra_name" required autocomplete="name">
		</p>

		<p class="field">
			<label class="field__label" for="ra-email">
				<?php esc_html_e( 'Email', 'realistic-asia' ); ?>
				<span class="field__required" aria-hidden="true">*</span>
			</label>
			<input type="email" id="ra-email" name="ra_email" required autocomplete="email">
		</p>

		<p class="field">
			<label class="field__label" for="ra-phone"><?php esc_html_e( 'Số điện thoại', 'realistic-asia' ); ?></label>
			<input type="tel" id="ra-phone" name="ra_phone" autocomplete="tel">
			<span class="field__hint"><?php esc_html_e( 'Kèm mã quốc gia nếu bạn ở nước ngoài.', 'realistic-asia' ); ?></span>
		</p>

		<p class="field">
			<label class="field__label" for="ra-travellers"><?php esc_html_e( 'Số người tham gia dự kiến', 'realistic-asia' ); ?></label>
			<input type="number" id="ra-travellers" name="ra_travellers" min="1" max="60">
		</p>

		<p class="field">
			<label class="field__label" for="ra-start"><?php esc_html_e( 'Ngày khởi hành dự kiến', 'realistic-asia' ); ?></label>
			<input type="date" id="ra-start" name="ra_start">
		</p>

		<p class="field">
			<label class="field__label" for="ra-duration"><?php esc_html_e( 'Số ngày dự kiến', 'realistic-asia' ); ?></label>
			<input type="number" id="ra-duration" name="ra_duration" min="1" max="90">
		</p>
	</div>

	<p class="field">
		<label class="field__label" for="ra-message">
			<?php esc_html_e( 'Bạn hình dung chuyến đi thế nào?', 'realistic-asia' ); ?>
		</label>
		<textarea id="ra-message" name="ra_message" rows="6"><?php echo esc_textarea( '' !== $ra_prefill_text ? $ra_prefill_text . "\n\n" : '' ); ?></textarea>
		<span class="field__hint">
			<?php esc_html_e( 'Những nơi bạn muốn đến, nhịp đi bạn thích, hoặc bất cứ điều gì quan trọng với bạn.', 'realistic-asia' ); ?>
		</span>
	</p>

	<p>
		<button type="submit" class="button button--gold">
			<?php esc_html_e( 'Gửi yêu cầu tư vấn', 'realistic-asia' ); ?>
		</button>
	</p>

	<p class="field__hint">
		<?php esc_html_e( 'Chúng tôi chỉ dùng thông tin này để tư vấn hành trình cho bạn.', 'realistic-asia' ); ?>
	</p>
</form>
