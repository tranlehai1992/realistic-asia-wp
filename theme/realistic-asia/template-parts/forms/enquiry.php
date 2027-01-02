<?php
/**
 * Contact & Enquiry form — 1-to-1 parity with realisticasia.com/contact-us.
 *
 * Preserves full local GET prefill (?tour=, ?t=, ?trai-nghiem=, ?nhu-cau=,
 * ?diem-den=, ?ghi-chu=, ?note=) AND adds live realisticasia.com query aliases
 * (?as=agent|traveller, ?topic=reiseplanung|partnerschaft|beratung|buchung|feedback|sonstiges).
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_lang       = ra_current_lang();
$ra_tour_title = is_singular( 'ra_tour' ) ? get_the_title() : '';
$ra_privacy    = ra_get_page_url( 'chinh-sach-bao-mat', '/chinh-sach-bao-mat/' );
$ra_tours_url  = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only prefill from GET links.
$ra_q_tour_id = absint( $_GET['tour'] ?? $_GET['t'] ?? 0 );
$ra_q_note    = isset( $_GET['ghi-chu'] )
	? sanitize_textarea_field( wp_unslash( $_GET['ghi-chu'] ) )
	: ( isset( $_GET['note'] ) ? sanitize_textarea_field( wp_unslash( $_GET['note'] ) ) : '' );
$ra_q_exp     = isset( $_GET['trai-nghiem'] ) ? sanitize_title( wp_unslash( $_GET['trai-nghiem'] ) ) : '';
$ra_q_intent  = isset( $_GET['nhu-cau'] ) ? sanitize_title( wp_unslash( $_GET['nhu-cau'] ) ) : '';
$ra_q_dest    = isset( $_GET['diem-den'] )
	? sanitize_text_field( wp_unslash( $_GET['diem-den'] ) )
	: ( isset( $_GET['destination'] ) ? sanitize_text_field( wp_unslash( $_GET['destination'] ) ) : '' );
$ra_q_as      = isset( $_GET['as'] ) ? sanitize_key( wp_unslash( $_GET['as'] ) ) : '';
$ra_q_topic   = isset( $_GET['topic'] ) ? sanitize_key( wp_unslash( $_GET['topic'] ) ) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended

// Normalize role prefill (`partner` | `traveller` | ``).
$ra_role_prefill = '';
if ( in_array( $ra_q_as, array( 'agent', 'partner' ), true ) || 'partner' === $ra_q_intent ) {
	$ra_role_prefill = 'partner';
} elseif ( 'traveller' === $ra_q_as ) {
	$ra_role_prefill = 'traveller';
}

// Normalize topic prefill supporting both live German keys and semantic slugs.
$ra_topic_map = array(
	'reiseplanung' => 'reiseplanung',
	'trip'         => 'reiseplanung',
	'partnerschaft'=> 'partnerschaft',
	'partner'      => 'partnerschaft',
	'partnership'  => 'partnerschaft',
	'beratung'     => 'beratung',
	'video'        => 'beratung',
	'consultation' => 'beratung',
	'buchung'      => 'buchung',
	'booking'      => 'buchung',
	'feedback'     => 'feedback',
	'sonstiges'    => 'sonstiges',
	'other'        => 'sonstiges',
);
$ra_selected_topic = $ra_topic_map[ $ra_q_topic ] ?? ( 'partner' === $ra_role_prefill ? 'partnerschaft' : 'reiseplanung' );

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
	'partner'                   => __( 'Đăng ký đối tác lữ hành / Travel Advisor', 'realistic-asia' ),
	'tailor-made'               => __( 'Thiết kế hành trình riêng (Tailor-Made FIT)', 'realistic-asia' ),
	'tailor-made-tours'         => __( 'Thiết kế hành trình riêng (Tailor-Made FIT)', 'realistic-asia' ),
	'hanh-trinh-thiet-ke-rieng' => __( 'Thiết kế hành trình riêng (Tailor-Made FIT)', 'realistic-asia' ),
	'group'                     => __( 'Lên kế hoạch cho đoàn riêng', 'realistic-asia' ),
	'private-group-travel'      => __( 'Lên kế hoạch cho đoàn riêng', 'realistic-asia' ),
	'du-lich-nhom-rieng'        => __( 'Lên kế hoạch cho đoàn riêng', 'realistic-asia' ),
	'edu'                       => __( 'Thiết kế hành trình học đường & giáo dục', 'realistic-asia' ),
	'educational-school-trips'  => __( 'Thiết kế hành trình học đường & giáo dục', 'realistic-asia' ),
	'hanh-trinh-giao-duc'       => __( 'Thiết kế hành trình học đường & giáo dục', 'realistic-asia' ),
	'concierge'                 => __( 'Chăm sóc & điều hành tại điểm đến 24/7', 'realistic-asia' ),
	'concierge-support'         => __( 'Chăm sóc & điều hành tại điểm đến 24/7', 'realistic-asia' ),
	'cham-soc-dieu-hanh'        => __( 'Chăm sóc & điều hành tại điểm đến 24/7', 'realistic-asia' ),
	'contact'                   => __( 'Trao đổi trực tiếp cùng đội ngũ', 'realistic-asia' ),
	'brochures'                 => __( 'Nhận trọn bộ ấn phẩm & Sales Kit 2027/28', 'realistic-asia' ),
	'hotels'                    => __( 'Yêu cầu báo giá hệ thống khách sạn chọn lọc', 'realistic-asia' ),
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
if ( 'beratung' === $ra_selected_topic && empty( $ra_prefill_notes ) ) {
	$ra_prefill_notes[] = __( 'Tôi muốn đặt lịch tư vấn hành trình miễn phí qua cuộc gọi video.', 'realistic-asia' );
}

$ra_prefill_text = implode( "\n", $ra_prefill_notes );
$ra_message_val  = '' !== $ra_prefill_text ? $ra_prefill_text . "\n\n" : '';
$ra_source_url   = is_singular() ? (string) get_permalink() : home_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ) );
$ra_default_dial = 'en' === $ra_lang ? '+1' : '+84';

$ra_dial_codes = array(
	'+84'  => 'VN +84',
	'+1'   => 'US/CA +1',
	'+61'  => 'AU +61',
	'+44'  => 'UK +44',
	'+49'  => 'DE +49',
	'+33'  => 'FR +33',
	'+34'  => 'ES +34',
	'+41'  => 'CH +41',
	'+43'  => 'AT +43',
	'+31'  => 'NL +31',
	'+64'  => 'NZ +64',
	'+65'  => 'SG +65',
	'+66'  => 'TH +66',
	'+855' => 'KH +855',
	'+856' => 'LA +856',
	'+81'  => 'JP +81',
	'+82'  => 'KR +82',
	'+91'  => 'IN +91',
);

$ra_nationalities = array(
	'Vietnam',
	'United States',
	'Australia',
	'United Kingdom',
	'Canada',
	'Germany',
	'France',
	'Spain',
	'Switzerland',
	'Austria',
	'Netherlands',
	'Belgium',
	'Italy',
	'New Zealand',
	'Singapore',
	'Thailand',
	'Cambodia',
	'Laos',
	'Japan',
	'South Korea',
	'India',
	'Malaysia',
	'Indonesia',
	'Philippines',
	'Ireland',
	'Sweden',
	'Norway',
	'Denmark',
	'Finland',
	'Portugal',
	'Poland',
	'South Africa',
	'United Arab Emirates',
	'Brazil',
	'Mexico',
	'Other',
);

$ra_topics = array(
	'reiseplanung'  => __( 'Lập kế hoạch & tư vấn hành trình', 'realistic-asia' ),
	'partnerschaft' => __( 'Hợp tác cùng chúng tôi với tư cách đối tác lữ hành', 'realistic-asia' ),
	'beratung'      => __( 'Đặt lịch tư vấn qua cuộc gọi video', 'realistic-asia' ),
	'buchung'       => __( 'Hỗ trợ đơn đặt dịch vụ hiện có', 'realistic-asia' ),
	'feedback'      => __( 'Góp ý về chuyến đi đã trải nghiệm', 'realistic-asia' ),
	'sonstiges'     => __( 'Câu hỏi khác', 'realistic-asia' ),
);

$ra_timezones = array(
	'Asia/Ho_Chi_Minh'    => __( 'Việt Nam (GMT+7)', 'realistic-asia' ),
	'Europe/Berlin'       => __( 'Đức (Berlin)', 'realistic-asia' ),
	'Europe/Vienna'       => __( 'Áo (Vienna)', 'realistic-asia' ),
	'Europe/Zurich'       => __( 'Thụy Sĩ (Zurich)', 'realistic-asia' ),
	'Europe/London'       => __( 'Vương quốc Anh (London)', 'realistic-asia' ),
	'America/New_York'    => __( 'Mỹ / Canada (New York / Toronto)', 'realistic-asia' ),
	'America/Los_Angeles' => __( 'Mỹ / Canada (Los Angeles / Vancouver)', 'realistic-asia' ),
	'Australia/Sydney'    => __( 'Úc (Sydney)', 'realistic-asia' ),
);
?>
<form class="enquiry-form rf-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-contact-form novalidate>
	<?php wp_nonce_field( 'ra_enquiry', 'ra_enquiry_nonce' ); ?>
	<input type="hidden" name="action" value="ra_enquiry">
	<input type="hidden" name="ra_source_url" value="<?php echo esc_url( $ra_source_url ); ?>">
	<input type="hidden" name="ra_lang" value="<?php echo esc_attr( $ra_lang ); ?>">
	<input type="hidden" name="ra_form_variant" value="contact">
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
		<legend class="field__label">
			<?php esc_html_e( 'Bạn là...', 'realistic-asia' ); ?>
			<span class="field__required" aria-hidden="true">*</span>
		</legend>
		<div class="enquiry-roles__grid">
			<label class="enquiry-role">
				<input type="radio" name="ra_role" value="partner" data-role-radio <?php checked( 'partner', $ra_role_prefill ); ?> required>
				<span>
					<strong><?php esc_html_e( 'Đại lý du lịch / Travel Advisor', 'realistic-asia' ); ?></strong>
					<small><?php esc_html_e( 'Tôi làm việc trong ngành lữ hành', 'realistic-asia' ); ?></small>
				</span>
			</label>
			<label class="enquiry-role">
				<input type="radio" name="ra_role" value="traveller" data-role-radio <?php checked( 'traveller', $ra_role_prefill ); ?> required>
				<span>
					<strong><?php esc_html_e( 'Du khách cá nhân', 'realistic-asia' ); ?></strong>
					<small><?php esc_html_e( 'Tôi đang tự lên kế hoạch cho chuyến đi của mình', 'realistic-asia' ); ?></small>
				</span>
			</label>
		</div>
	</fieldset>

	<div class="rf-row rf-row--2" data-b2b-row <?php echo 'partner' === $ra_role_prefill ? '' : 'hidden'; ?>>
		<p class="field">
			<label class="field__label" for="ra-company">
				<?php esc_html_e( 'Tên công ty / đại lý', 'realistic-asia' ); ?>
				<span class="field__required" aria-hidden="true">*</span>
			</label>
			<input type="text" id="ra-company" name="ra_company" placeholder="<?php esc_attr_e( 'Tên công ty hoặc đại lý du lịch của bạn', 'realistic-asia' ); ?>" autocomplete="organization">
		</p>
		<p class="field">
			<label class="field__label" for="ra-company-web"><?php esc_html_e( 'Trang web (không bắt buộc)', 'realistic-asia' ); ?></label>
			<input type="text" id="ra-company-web" name="ra_company_website" placeholder="www.youragency.com" autocomplete="url">
		</p>
	</div>

	<div class="rf-row rf-row--2">
		<div class="field">
			<label class="field__label" for="ra-name">
				<span class="field__required" aria-hidden="true">*</span>
				<?php esc_html_e( 'Họ và tên', 'realistic-asia' ); ?>
			</label>
			<div class="rf-joined">
				<select id="ra-title" name="ra_title" aria-label="<?php esc_attr_e( 'Danh xưng', 'realistic-asia' ); ?>">
					<option value=""><?php esc_html_e( 'Danh xưng', 'realistic-asia' ); ?></option>
					<option value="Mr"><?php esc_html_e( 'Ông / Mr', 'realistic-asia' ); ?></option>
					<option value="Ms"><?php esc_html_e( 'Bà / Ms', 'realistic-asia' ); ?></option>
				</select>
				<input type="text" id="ra-name" name="ra_name" required autocomplete="name" placeholder="<?php esc_attr_e( 'Họ và tên đầy đủ của bạn', 'realistic-asia' ); ?>">
			</div>
		</div>

		<p class="field">
			<label class="field__label" for="ra-nationality">
				<span class="field__required" aria-hidden="true">*</span>
				<span
					data-nat-label
					data-label-default="<?php esc_attr_e( 'Quốc tịch', 'realistic-asia' ); ?>"
					data-label-partner="<?php esc_attr_e( 'Quốc tịch / Thị trường', 'realistic-asia' ); ?>"
				><?php echo 'partner' === $ra_role_prefill ? esc_html__( 'Quốc tịch / Thị trường', 'realistic-asia' ) : esc_html__( 'Quốc tịch', 'realistic-asia' ); ?></span>
			</label>
			<select id="ra-nationality" name="ra_nationality" autocomplete="country-name">
				<option value=""><?php esc_html_e( 'Chọn quốc tịch', 'realistic-asia' ); ?></option>
				<?php foreach ( $ra_nationalities as $ra_nat ) : ?>
					<option value="<?php echo esc_attr( $ra_nat ); ?>"><?php echo esc_html( $ra_nat ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
	</div>

	<div class="rf-row rf-row--2">
		<div class="field">
			<label class="field__label" for="ra-phone">
				<span class="field__required" aria-hidden="true">*</span>
				<?php esc_html_e( 'Số điện thoại', 'realistic-asia' ); ?>
			</label>
			<div class="rf-joined rf-joined--dial">
				<select id="ra-phone-code" name="ra_phone_code" data-phone-code aria-label="<?php esc_attr_e( 'Mã quốc gia điện thoại', 'realistic-asia' ); ?>">
					<?php foreach ( $ra_dial_codes as $ra_code => $ra_clabel ) : ?>
						<option value="<?php echo esc_attr( $ra_code ); ?>" <?php selected( $ra_default_dial, $ra_code ); ?>><?php echo esc_html( $ra_clabel ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="tel" id="ra-phone" name="ra_phone" autocomplete="tel-national" placeholder="<?php esc_attr_e( 'Số điện thoại', 'realistic-asia' ); ?>">
			</div>
		</div>

		<div class="field">
			<label class="field__label" for="ra-whatsapp"><?php esc_html_e( 'WhatsApp (không bắt buộc)', 'realistic-asia' ); ?></label>
			<div class="rf-joined rf-joined--dial">
				<select id="ra-wa-code" name="ra_wa_code" data-wa-code aria-label="<?php esc_attr_e( 'Mã quốc gia WhatsApp', 'realistic-asia' ); ?>">
					<?php foreach ( $ra_dial_codes as $ra_code => $ra_clabel ) : ?>
						<option value="<?php echo esc_attr( $ra_code ); ?>" <?php selected( $ra_default_dial, $ra_code ); ?>><?php echo esc_html( $ra_clabel ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="tel" id="ra-whatsapp" name="ra_whatsapp" autocomplete="tel-national" placeholder="<?php esc_attr_e( 'Số WhatsApp', 'realistic-asia' ); ?>">
			</div>
		</div>
	</div>

	<p class="field">
		<label class="field__label" for="ra-topic"><?php esc_html_e( 'Nội dung bạn muốn trao đổi?', 'realistic-asia' ); ?></label>
		<select id="ra-topic" name="ra_topic" data-topic-select>
			<?php foreach ( $ra_topics as $ra_tkey => $ra_tlabel ) : ?>
				<option value="<?php echo esc_attr( $ra_tkey ); ?>" <?php selected( $ra_selected_topic, $ra_tkey ); ?>><?php echo esc_html( $ra_tlabel ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>

	<div class="rf-row rf-row--2">
		<fieldset class="field rf-reply-group">
			<legend class="field__label"><?php esc_html_e( 'Bạn muốn chúng tôi phản hồi qua đâu?', 'realistic-asia' ); ?></legend>
			<div class="rf-segment">
				<label class="rf-segment__item">
					<input type="radio" name="ra_reply_via" value="email" checked>
					<span>Email</span>
				</label>
				<label class="rf-segment__item">
					<input type="radio" name="ra_reply_via" value="phone">
					<span><?php esc_html_e( 'Điện thoại', 'realistic-asia' ); ?></span>
				</label>
				<label class="rf-segment__item">
					<input type="radio" name="ra_reply_via" value="whatsapp">
					<span>WhatsApp</span>
				</label>
			</div>
		</fieldset>

		<p class="field">
			<label class="field__label" for="ra-consult-lang"><?php esc_html_e( 'Ngôn ngữ tư vấn', 'realistic-asia' ); ?></label>
			<select id="ra-consult-lang" name="ra_consult_lang">
				<option value="vi" <?php selected( 'vi', $ra_lang ); ?>><?php esc_html_e( 'Tiếng Việt', 'realistic-asia' ); ?></option>
				<option value="en" <?php selected( 'en', $ra_lang ); ?>>English</option>
				<option value="de">Deutsch</option>
				<option value="es">Español</option>
				<option value=""><?php esc_html_e( 'Không yêu cầu cụ thể', 'realistic-asia' ); ?></option>
			</select>
		</p>
	</div>

	<div class="rf-cond-box" data-video-box <?php echo 'beratung' === $ra_selected_topic ? '' : 'hidden'; ?>>
		<p class="rf-cond-box__note">
			<?php esc_html_e( 'Tư vấn trực tuyến miễn phí qua Google Meet. Chọn khung giờ thuận tiện và chúng tôi sẽ gửi xác nhận qua email.', 'realistic-asia' ); ?>
		</p>
		<div class="rf-row rf-row--3">
			<p class="field">
				<label class="field__label" for="ra-video-tz"><?php esc_html_e( 'Múi giờ của bạn', 'realistic-asia' ); ?></label>
				<select id="ra-video-tz" name="ra_video_tz">
					<?php foreach ( $ra_timezones as $ra_tz_val => $ra_tz_label ) : ?>
						<option value="<?php echo esc_attr( $ra_tz_val ); ?>"><?php echo esc_html( $ra_tz_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="field">
				<label class="field__label" for="ra-video-date"><?php esc_html_e( 'Ngày mong muốn', 'realistic-asia' ); ?></label>
				<input type="date" id="ra-video-date" name="ra_video_date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
			</p>
			<p class="field">
				<label class="field__label" for="ra-video-time"><?php esc_html_e( 'Khung giờ mong muốn', 'realistic-asia' ); ?></label>
				<input type="time" id="ra-video-time" name="ra_video_time" step="900">
			</p>
		</div>
	</div>

	<div class="rf-cond-box" data-booking-box <?php echo 'buchung' === $ra_selected_topic ? '' : 'hidden'; ?>>
		<p class="field">
			<label class="field__label" for="ra-booking-ref"><?php esc_html_e( 'Mã đặt dịch vụ (không bắt buộc)', 'realistic-asia' ); ?></label>
			<input type="text" id="ra-booking-ref" name="ra_booking_ref" placeholder="RA-2026-XXXX">
		</p>
	</div>

	<p class="field">
		<label class="field__label" for="ra-message">
			<span class="field__required" aria-hidden="true">*</span>
			<?php esc_html_e( 'Nội dung tin nhắn', 'realistic-asia' ); ?>
		</label>
		<textarea id="ra-message" name="ra_message" rows="5" maxlength="3000" data-msg-input placeholder="<?php esc_attr_e( 'Hãy chia sẻ câu hỏi, nhu cầu của khách hàng hoặc hành trình bạn đang ấp ủ...', 'realistic-asia' ); ?>"><?php echo esc_textarea( $ra_message_val ); ?></textarea>
		<span class="rf-msg-meta">
			<span class="field__hint"><?php esc_html_e( 'Vui lòng không nhập thông tin hộ chiếu, thẻ thanh toán hoặc thông tin sức khỏe nhạy cảm.', 'realistic-asia' ); ?></span>
			<span class="rf-counter" data-msg-counter><?php echo esc_html( (string) mb_strlen( $ra_message_val ) ); ?> / 3000</span>
		</span>
	</p>

	<div class="rf-row rf-row--2">
		<p class="field">
			<label class="field__label" for="ra-email">
				<span class="field__required" aria-hidden="true">*</span>
				Email
			</label>
			<input type="email" id="ra-email" name="ra_email" required autocomplete="email" placeholder="you@example.com">
		</p>
	</div>

	<div class="rf-consents">
		<label class="rf-check">
			<input type="checkbox" name="ra_consent" value="1" required>
			<span>
				<?php
				printf(
					wp_kses(
						/* translators: %s: Privacy Policy URL. */
						__( 'Tôi đồng ý để Realistic Asia lưu trữ và sử dụng thông tin nhằm phản hồi yêu cầu của tôi theo <a href="%s" target="_blank" rel="noopener">Chính sách bảo mật</a>.', 'realistic-asia' ),
						array(
							'a' => array(
								'href'   => array(),
								'target' => array(),
								'rel'    => array(),
							),
						)
					),
					esc_url( $ra_privacy )
				);
				?>
			</span>
		</label>

		<label class="rf-check">
			<input type="checkbox" name="ra_newsletter" value="1">
			<span><?php esc_html_e( 'Gửi cho tôi ý tưởng hành trình và ưu đãi du lịch qua email (không bắt buộc, có thể hủy bất cứ lúc nào).', 'realistic-asia' ); ?></span>
		</label>
	</div>

	<div class="rf-submit-row">
		<button type="submit" class="button button--dark rf-submit-btn">
			<?php esc_html_e( 'Gửi tin nhắn', 'realistic-asia' ); ?>
		</button>
	</div>

	<p class="rf-fineprint">
		<?php
		printf(
			wp_kses(
				/* translators: %s: Sample itineraries URL. */
				__( 'Đang lên kế hoạch cho một chuyến đi cụ thể? <a href="%s">Xem bộ sưu tập hành trình mẫu</a> để chúng tôi chuẩn bị đề xuất nhanh hơn.', 'realistic-asia' ),
				array(
					'a' => array(
						'href' => array(),
					),
				)
			),
			esc_url( $ra_tours_url )
		);
		?>
	</p>
</form>
