<?php
/**
 * Enquiry submission handling & lightweight Sales CRM Desk in wp-admin.
 *
 * Stores each enquiry as a private `ra_enquiry` post with B2B/B2C role,
 * source page attribution, language, pipeline status, and internal sales notes;
 * emails the sales team with Reply-To + sends a localized auto-confirmation to
 * the sender; and provides status/role filtering plus one-click CSV export.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Available CRM pipeline statuses for incoming enquiries.
 *
 * @return array<string,string>
 */
function ra_enquiry_statuses(): array {
	return array(
		'new'       => __( 'Mới', 'realistic-asia' ),
		'contacted' => __( 'Đang tư vấn', 'realistic-asia' ),
		'quoted'    => __( 'Đã báo giá', 'realistic-asia' ),
		'won'       => __( 'Đã chốt', 'realistic-asia' ),
		'archived'  => __( 'Lưu trữ / Hủy', 'realistic-asia' ),
	);
}

/**
 * Human-readable label for a sender role (`partner` vs `traveller`).
 */
function ra_enquiry_role_label( string $role ): string {
	return 'traveller' === $role
		? __( 'Khách lẻ (B2C)', 'realistic-asia' )
		: __( 'Đối tác (B2B)', 'realistic-asia' );
}

/**
 * Register the private enquiry post type.
 */
function ra_register_enquiry_post_type(): void {
	register_post_type(
		'ra_enquiry',
		array(
			'labels'       => array(
				'name'          => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
				'singular_name' => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
				'all_items'     => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => true,
			'menu_icon'    => 'dashicons-email-alt',
			'supports'     => array( 'title' ),
			'capabilities' => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap' => true,
		)
	);
}
add_action( 'init', 'ra_register_enquiry_post_type' );

/**
 * Build the redirect URL after an enquiry attempt.
 *
 * @param string $state Enquiry status query value.
 */
function ra_enquiry_redirect_url( string $state ): string {
	$referer = wp_get_referer();
	$target  = $referer ? remove_query_arg( 'enquiry', $referer ) : ra_get_page_url( 'lien-he', '/lien-he/' );

	return add_query_arg( 'enquiry', $state, $target ) . '#enquiry-status';
}

/**
 * Resolve the destination email address for incoming sales enquiries.
 */
function ra_enquiry_recipient(): string {
	$configured = sanitize_email( (string) get_option( 'ra_sales_email', '' ) );
	$fallback   = sanitize_email( (string) get_option( 'admin_email', '' ) );
	$recipient  = '' !== $configured ? $configured : $fallback;

	return (string) apply_filters( 'ra_enquiry_recipient', $recipient );
}

/**
 * Check whether the current IP has exceeded the submission rate limit.
 *
 * Caps submissions at 5 per 10 minutes per hashed client IP using transients.
 */
function ra_enquiry_is_rate_limited(): bool {
	$ip = isset( $_SERVER['REMOTE_ADDR'] )
		? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) )
		: '';

	if ( '' === $ip ) {
		return false;
	}

	$key   = 'ra_enq_rl_' . substr( hash( 'sha256', $ip . wp_salt( 'nonce' ) ), 0, 16 );
	$count = (int) get_transient( $key );

	if ( $count >= 5 ) {
		return true;
	}

	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );

	return false;
}

/**
 * Handle a submitted enquiry.
 */
function ra_handle_enquiry(): void {
	$nonce = isset( $_POST['ra_enquiry_nonce'] )
		? sanitize_text_field( wp_unslash( (string) $_POST['ra_enquiry_nonce'] ) )
		: '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'ra_enquiry' ) ) {
		wp_safe_redirect( ra_enquiry_redirect_url( 'error' ) );
		exit;
	}

	// Honeypot check: bots fill hidden fields; silently report success without storing or emailing.
	$honeypot = isset( $_POST['ra_website'] )
		? trim( sanitize_text_field( wp_unslash( (string) $_POST['ra_website'] ) ) )
		: '';

	if ( '' !== $honeypot ) {
		wp_safe_redirect( ra_enquiry_redirect_url( 'sent' ) );
		exit;
	}

	if ( ra_enquiry_is_rate_limited() ) {
		wp_safe_redirect( ra_enquiry_redirect_url( 'rate_limited' ) );
		exit;
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['ra_name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['ra_email'] ?? '' ) );
	$variant = sanitize_key( (string) wp_unslash( $_POST['ra_form_variant'] ?? '' ) );
	$consent = ! empty( $_POST['ra_consent'] );

	if ( '' === $name || ! is_email( $email ) || ( 'contact' === $variant && ! $consent ) ) {
		wp_safe_redirect( ra_enquiry_redirect_url( 'invalid' ) );
		exit;
	}

	$raw_role   = sanitize_key( (string) wp_unslash( $_POST['ra_role'] ?? 'partner' ) );
	$role       = in_array( $raw_role, array( 'partner', 'traveller' ), true ) ? $raw_role : 'partner';
	$raw_lang   = sanitize_key( (string) wp_unslash( $_POST['ra_lang'] ?? ra_current_lang() ) );
	$lang       = in_array( $raw_lang, array( 'vi', 'en' ), true ) ? $raw_lang : 'vi';
	$source     = esc_url_raw( (string) wp_unslash( $_POST['ra_source_url'] ?? wp_get_referer() ) );
	$phone_code = sanitize_text_field( wp_unslash( $_POST['ra_phone_code'] ?? '' ) );
	$phone_num  = sanitize_text_field( wp_unslash( $_POST['ra_phone'] ?? '' ) );
	$full_phone = '' !== $phone_num ? trim( ( '' !== $phone_code && 0 !== strpos( $phone_num, '+' ) ? $phone_code . ' ' : '' ) . $phone_num ) : '';
	$wa_code    = sanitize_text_field( wp_unslash( $_POST['ra_wa_code'] ?? '' ) );
	$wa_num     = sanitize_text_field( wp_unslash( $_POST['ra_whatsapp'] ?? '' ) );
	$full_wa    = '' !== $wa_num ? trim( ( '' !== $wa_code && 0 !== strpos( $wa_num, '+' ) ? $wa_code . ' ' : '' ) . $wa_num ) : '';

	$fields = array(
		'ra_role'            => $role,
		'ra_status'          => 'new',
		'ra_lang'            => $lang,
		'ra_intent'          => sanitize_title( (string) wp_unslash( $_POST['ra_intent'] ?? '' ) ),
		'ra_source_url'      => $source,
		'ra_title'           => sanitize_text_field( wp_unslash( $_POST['ra_title'] ?? '' ) ),
		'ra_name'            => $name,
		'ra_email'           => $email,
		'ra_company'         => sanitize_text_field( wp_unslash( $_POST['ra_company'] ?? '' ) ),
		'ra_company_website' => sanitize_text_field( wp_unslash( $_POST['ra_company_website'] ?? '' ) ),
		'ra_nationality'     => sanitize_text_field( wp_unslash( $_POST['ra_nationality'] ?? '' ) ),
		'ra_phone'           => $full_phone,
		'ra_whatsapp'        => $full_wa,
		'ra_topic'           => sanitize_key( (string) wp_unslash( $_POST['ra_topic'] ?? '' ) ),
		'ra_reply_via'       => sanitize_key( (string) wp_unslash( $_POST['ra_reply_via'] ?? 'email' ) ),
		'ra_consult_lang'    => sanitize_key( (string) wp_unslash( $_POST['ra_consult_lang'] ?? '' ) ),
		'ra_booking_ref'     => sanitize_text_field( wp_unslash( $_POST['ra_booking_ref'] ?? '' ) ),
		'ra_video_tz'        => sanitize_text_field( wp_unslash( $_POST['ra_video_tz'] ?? '' ) ),
		'ra_video_date'      => sanitize_text_field( wp_unslash( $_POST['ra_video_date'] ?? '' ) ),
		'ra_video_time'      => sanitize_text_field( wp_unslash( $_POST['ra_video_time'] ?? '' ) ),
		'ra_newsletter'      => ! empty( $_POST['ra_newsletter'] ) ? 'yes' : 'no',
		'ra_travellers'      => absint( wp_unslash( $_POST['ra_travellers'] ?? 0 ) ),
		'ra_start'           => sanitize_text_field( wp_unslash( $_POST['ra_start'] ?? '' ) ),
		'ra_duration'        => absint( wp_unslash( $_POST['ra_duration'] ?? 0 ) ),
		'ra_message'         => sanitize_textarea_field( wp_unslash( $_POST['ra_message'] ?? '' ) ),
		'ra_tour'            => sanitize_text_field( wp_unslash( $_POST['ra_tour'] ?? '' ) ),
	);

	$enquiry_id = wp_insert_post(
		array(
			'post_type'   => 'ra_enquiry',
			'post_status' => 'publish',
			'post_title'  => sprintf(
				/* translators: 1: name, 2: date. */
				__( '%1$s - %2$s', 'realistic-asia' ),
				$name,
				wp_date( 'd/m/Y H:i' )
			),
		),
		true
	);

	if ( is_wp_error( $enquiry_id ) ) {
		wp_safe_redirect( ra_enquiry_redirect_url( 'error' ) );
		exit;
	}

	foreach ( $fields as $key => $value ) {
		update_post_meta( (int) $enquiry_id, $key, $value );
	}

	$role_tag = 'traveller' === $role ? '[Traveller B2C]' : '[Partner B2B]';
	$lines    = array(
		__( 'Yêu cầu tư vấn mới từ Realistic Asia', 'realistic-asia' ),
		'',
		__( 'Loại khách:', 'realistic-asia' ) . ' ' . ra_enquiry_role_label( $role ),
		__( 'Họ tên:', 'realistic-asia' ) . ' ' . $name,
		__( 'Email:', 'realistic-asia' ) . ' ' . $email,
		__( 'Điện thoại:', 'realistic-asia' ) . ' ' . $fields['ra_phone'],
		__( 'Số người:', 'realistic-asia' ) . ' ' . ( $fields['ra_travellers'] ?: '—' ),
		__( 'Khởi hành:', 'realistic-asia' ) . ' ' . ( $fields['ra_start'] ?: '—' ),
		__( 'Số ngày:', 'realistic-asia' ) . ' ' . ( $fields['ra_duration'] ?: '—' ),
		__( 'Ngôn ngữ:', 'realistic-asia' ) . ' ' . strtoupper( $lang ),
	);

	if ( $fields['ra_tour'] ) {
		$lines[] = __( 'Quan tâm hành trình:', 'realistic-asia' ) . ' ' . $fields['ra_tour'];
	}
	if ( $source ) {
		$lines[] = __( 'Trang gửi:', 'realistic-asia' ) . ' ' . $source;
	}

	$lines[] = '';
	$lines[] = $fields['ra_message'];

	$clean_name = str_replace( array( "\r", "\n", '<', '>' ), '', $name );
	$headers    = array(
		'Content-Type: text/plain; charset=UTF-8',
		sprintf( 'Reply-To: %s <%s>', $clean_name, $email ),
	);

	$recipient = ra_enquiry_recipient();
	if ( '' !== $recipient ) {
		wp_mail(
			$recipient,
			sprintf( '%s %s — %s', $role_tag, __( 'Yêu cầu tư vấn mới', 'realistic-asia' ), $clean_name ),
			implode( "\n", $lines ),
			$headers
		);
	}

	// Best-effort localized auto-confirmation to the visitor / travel advisor.
	ra_send_enquiry_confirmation( $email, $clean_name, $lang, $fields['ra_tour'] );

	wp_safe_redirect( ra_enquiry_redirect_url( 'sent' ) );
	exit;
}
add_action( 'admin_post_nopriv_ra_enquiry', 'ra_handle_enquiry' );
add_action( 'admin_post_ra_enquiry', 'ra_handle_enquiry' );

/**
 * Send a concise localized confirmation email to the person who submitted an enquiry.
 */
function ra_send_enquiry_confirmation( string $email, string $name, string $lang, string $tour ): void {
	if ( ! is_email( $email ) ) {
		return;
	}

	$reply_to = ra_enquiry_recipient() ?: 'request@realisticasia.com';
	$headers  = array(
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: Realistic Asia <' . $reply_to . '>',
	);

	if ( 'en' === $lang ) {
		$subject = 'We have received your enquiry — Realistic Asia';
		$body    = array(
			sprintf( 'Dear %s,', $name ),
			'',
			'Thank you for reaching out to Realistic Asia. Your request has been received by our specialist team on the ground.',
			$tour ? 'Selected itinerary: ' . $tour : '',
			'A dedicated travel consultant will respond within 24–48 hours (often much sooner).',
			'',
			'Need urgent assistance?',
			'Hotline: +84 977 860 338',
			'WhatsApp: +84 971 900 132',
			'USA & Canada (toll-free): +1 (800) 956-6340',
			'Email: request@realisticasia.com',
			'',
			'Warm regards,',
			'The Realistic Asia Team',
			'Hanoi · Bangkok · Siem Reap · Luang Prabang',
		);
	} else {
		$subject = 'Realistic Asia đã nhận được yêu cầu tư vấn của bạn';
		$body    = array(
			sprintf( 'Chào %s,', $name ),
			'',
			'Cảm ơn bạn đã liên hệ với Realistic Asia. Đội ngũ chuyên gia bản địa của chúng tôi đã tiếp nhận yêu cầu của bạn.',
			$tour ? 'Hành trình quan tâm: ' . $tour : '',
			'Một chuyên viên phụ trách riêng sẽ liên hệ lại trong vòng 24–48 giờ làm việc.',
			'',
			'Cần trao đổi gấp?',
			'Hotline: +84 977 860 338',
			'WhatsApp: +84 971 900 132',
			'Mỹ & Canada (miễn cước): +1 (800) 956-6340',
			'Email: request@realisticasia.com',
			'',
			'Trân trọng,',
			'Đội ngũ Realistic Asia',
			'Hà Nội · Bangkok · Siem Reap · Luang Prabang',
		);
	}

	wp_mail( $email, $subject, implode( "\n", array_filter( $body, static fn( string $l ): bool => '' !== $l || true ) ), $headers );
}

/**
 * Show enquiry CRM columns in wp-admin.
 *
 * @param array<string,string> $columns Existing columns.
 * @return array<string,string>
 */
function ra_enquiry_columns( array $columns ): array {
	return array(
		'cb'        => $columns['cb'] ?? '',
		'title'     => __( 'Người gửi', 'realistic-asia' ),
		'ra_role'   => __( 'Phân loại', 'realistic-asia' ),
		'ra_status' => __( 'Trạng thái', 'realistic-asia' ),
		'ra_email'  => __( 'Email', 'realistic-asia' ),
		'ra_phone'  => __( 'Điện thoại', 'realistic-asia' ),
		'ra_tour'   => __( 'Hành trình / Nguồn', 'realistic-asia' ),
		'date'      => $columns['date'] ?? '',
	);
}
add_filter( 'manage_ra_enquiry_posts_columns', 'ra_enquiry_columns' );

/**
 * Render custom enquiry CRM columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function ra_enquiry_column_content( string $column, int $post_id ): void {
	if ( 'ra_role' === $column ) {
		$role = (string) get_post_meta( $post_id, 'ra_role', true ) ?: 'partner';
		$bg   = 'partner' === $role ? '#1B3A2D' : '#857751';
		printf(
			'<span style="display:inline-block;padding:2px 8px;font-size:11px;font-weight:600;color:#fff;background:%s;border-radius:3px;">%s</span>',
			esc_attr( $bg ),
			esc_html( ra_enquiry_role_label( $role ) )
		);
		return;
	}

	if ( 'ra_status' === $column ) {
		$status   = (string) get_post_meta( $post_id, 'ra_status', true ) ?: 'new';
		$statuses = ra_enquiry_statuses();
		$colors   = array(
			'new'       => '#9E4B28',
			'contacted' => '#2563EB',
			'quoted'    => '#857751',
			'won'       => '#15803D',
			'archived'  => '#6B7280',
		);
		printf(
			'<span style="display:inline-block;padding:2px 8px;font-size:11px;font-weight:600;color:#fff;background:%s;border-radius:3px;">%s</span>',
			esc_attr( $colors[ $status ] ?? '#6B7280' ),
			esc_html( $statuses[ $status ] ?? $status )
		);
		return;
	}

	if ( 'ra_email' === $column ) {
		$email = (string) get_post_meta( $post_id, 'ra_email', true );
		if ( $email ) {
			printf( '<a href="mailto:%1$s">%1$s</a>', esc_html( $email ) );
		}
		return;
	}

	if ( 'ra_phone' === $column ) {
		$phone = (string) get_post_meta( $post_id, 'ra_phone', true );
		echo $phone ? esc_html( $phone ) : '—';
		return;
	}

	if ( 'ra_tour' === $column ) {
		$tour   = (string) get_post_meta( $post_id, 'ra_tour', true );
		$source = (string) get_post_meta( $post_id, 'ra_source_url', true );
		if ( $tour ) {
			echo esc_html( $tour );
		} elseif ( $source ) {
			$path = (string) wp_parse_url( $source, PHP_URL_PATH );
			printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $source ), esc_html( $path ?: $source ) );
		} else {
			echo '—';
		}
	}
}
add_action( 'manage_ra_enquiry_posts_custom_column', 'ra_enquiry_column_content', 10, 2 );

/**
 * Add status & role filters to the Enquiries wp-admin list screen.
 */
function ra_enquiry_admin_filters( string $post_type ): void {
	if ( 'ra_enquiry' !== $post_type ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- admin list filter.
	$selected_status = isset( $_GET['ra_status_filter'] ) ? sanitize_key( (string) wp_unslash( $_GET['ra_status_filter'] ) ) : '';
	$selected_role   = isset( $_GET['ra_role_filter'] ) ? sanitize_key( (string) wp_unslash( $_GET['ra_role_filter'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	echo '<select name="ra_status_filter">';
	echo '<option value="">' . esc_html__( 'Tất cả trạng thái', 'realistic-asia' ) . '</option>';
	foreach ( ra_enquiry_statuses() as $key => $label ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $selected_status, $key, false ), esc_html( $label ) );
	}
	echo '</select>';

	echo '<select name="ra_role_filter">';
	echo '<option value="">' . esc_html__( 'Tất cả phân loại', 'realistic-asia' ) . '</option>';
	printf( '<option value="partner"%s>%s</option>', selected( $selected_role, 'partner', false ), esc_html__( 'Đối tác (B2B)', 'realistic-asia' ) );
	printf( '<option value="traveller"%s>%s</option>', selected( $selected_role, 'traveller', false ), esc_html__( 'Khách lẻ (B2C)', 'realistic-asia' ) );
	echo '</select>';
}
add_action( 'restrict_manage_posts', 'ra_enquiry_admin_filters' );

/**
 * Apply admin status & role filters to the Enquiries query.
 */
function ra_enquiry_filter_query( WP_Query $query ): void {
	if ( ! is_admin() || ! $query->is_main_query() || 'ra_enquiry' !== $query->get( 'post_type' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- admin list filter.
	$status = isset( $_GET['ra_status_filter'] ) ? sanitize_key( (string) wp_unslash( $_GET['ra_status_filter'] ) ) : '';
	$role   = isset( $_GET['ra_role_filter'] ) ? sanitize_key( (string) wp_unslash( $_GET['ra_role_filter'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$meta_query = array();
	if ( '' !== $status ) {
		$meta_query[] = array( 'key' => 'ra_status', 'value' => $status );
	}
	if ( '' !== $role ) {
		$meta_query[] = array( 'key' => 'ra_role', 'value' => $role );
	}

	if ( $meta_query ) {
		$query->set( 'meta_query', $meta_query );
	}
}
add_action( 'pre_get_posts', 'ra_enquiry_filter_query' );

/**
 * Add an Export CSV button above the Enquiries table in wp-admin.
 */
function ra_enquiry_export_button( string $which ): void {
	global $typenow;
	if ( 'top' !== $which || 'ra_enquiry' !== $typenow || ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$url = wp_nonce_url( admin_url( 'admin-post.php?action=ra_export_enquiries' ), 'ra_export_enquiries' );
	printf(
		'<div class="alignleft actions"><a class="button" href="%s">%s</a></div>',
		esc_url( $url ),
		esc_html__( 'Xuất CSV danh sách lead', 'realistic-asia' )
	);
}
add_action( 'manage_posts_extra_tablenav', 'ra_enquiry_export_button' );

/**
 * Neutralize spreadsheet formula injection characters before writing a CSV cell.
 */
function ra_csv_safe_cell( string $value ): string {
	if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
		return "'" . $value;
	}

	return $value;
}

/**
 * Export all enquiries as UTF-8 BOM CSV for Excel / CRM import.
 */
function ra_handle_export_enquiries(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'realistic-asia' ), 403 );
	}
	check_admin_referer( 'ra_export_enquiries' );

	$posts = get_posts(
		array(
			'post_type'      => 'ra_enquiry',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="realistic-asia-leads-' . wp_date( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	if ( ! $out ) {
		exit;
	}

	// UTF-8 BOM so Microsoft Excel opens Vietnamese diacritics cleanly.
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array( 'ID', 'Date', 'Role', 'Status', 'Name', 'Email', 'Phone', 'Travellers', 'Start Date', 'Duration', 'Tour', 'Language', 'Source URL', 'Message', 'Sales Notes' ) );

	$statuses = ra_enquiry_statuses();
	foreach ( $posts as $post ) {
		$id     = (int) $post->ID;
		$role   = (string) get_post_meta( $id, 'ra_role', true ) ?: 'partner';
		$status = (string) get_post_meta( $id, 'ra_status', true ) ?: 'new';
		$row    = array(
			(string) $id,
			get_the_date( 'Y-m-d H:i', $post ),
			ra_enquiry_role_label( $role ),
			$statuses[ $status ] ?? $status,
			(string) get_post_meta( $id, 'ra_name', true ),
			(string) get_post_meta( $id, 'ra_email', true ),
			(string) get_post_meta( $id, 'ra_phone', true ),
			(string) get_post_meta( $id, 'ra_travellers', true ),
			(string) get_post_meta( $id, 'ra_start', true ),
			(string) get_post_meta( $id, 'ra_duration', true ),
			(string) get_post_meta( $id, 'ra_tour', true ),
			strtoupper( (string) get_post_meta( $id, 'ra_lang', true ) ?: 'vi' ),
			(string) get_post_meta( $id, 'ra_source_url', true ),
			(string) get_post_meta( $id, 'ra_message', true ),
			(string) get_post_meta( $id, 'ra_sales_notes', true ),
		);
		fputcsv( $out, array_map( 'ra_csv_safe_cell', $row ) );
	}

	fclose( $out );
	exit;
}
add_action( 'admin_post_ra_export_enquiries', 'ra_handle_export_enquiries' );

/**
 * Show the full enquiry details + editable CRM status/notes on the edit screen.
 */
function ra_enquiry_meta_box(): void {
	add_meta_box(
		'ra-enquiry-detail',
		__( 'Nội dung yêu cầu & Xử lý Sale', 'realistic-asia' ),
		static function ( WP_Post $post ): void {
			$role   = (string) get_post_meta( $post->ID, 'ra_role', true ) ?: 'partner';
			$status = (string) get_post_meta( $post->ID, 'ra_status', true ) ?: 'new';
			$notes  = (string) get_post_meta( $post->ID, 'ra_sales_notes', true );
			$source = (string) get_post_meta( $post->ID, 'ra_source_url', true );
			$lang   = strtoupper( (string) get_post_meta( $post->ID, 'ra_lang', true ) ?: 'vi' );

			$labels = array(
				'ra_name'            => __( 'Họ tên', 'realistic-asia' ),
				'ra_company'         => __( 'Công ty / Đại lý', 'realistic-asia' ),
				'ra_company_website' => __( 'Website', 'realistic-asia' ),
				'ra_nationality'     => __( 'Quốc tịch / Thị trường', 'realistic-asia' ),
				'ra_email'           => __( 'Email', 'realistic-asia' ),
				'ra_phone'           => __( 'Điện thoại', 'realistic-asia' ),
				'ra_whatsapp'        => __( 'WhatsApp', 'realistic-asia' ),
				'ra_topic'           => __( 'Chủ đề trao đổi', 'realistic-asia' ),
				'ra_reply_via'       => __( 'Kênh phản hồi mong muốn', 'realistic-asia' ),
				'ra_consult_lang'    => __( 'Ngôn ngữ tư vấn', 'realistic-asia' ),
				'ra_booking_ref'     => __( 'Mã đặt dịch vụ', 'realistic-asia' ),
				'ra_video_date'      => __( 'Ngày gọi video', 'realistic-asia' ),
				'ra_video_time'      => __( 'Giờ gọi video', 'realistic-asia' ),
				'ra_video_tz'        => __( 'Múi giờ', 'realistic-asia' ),
				'ra_travellers'      => __( 'Số người', 'realistic-asia' ),
				'ra_start'           => __( 'Khởi hành', 'realistic-asia' ),
				'ra_duration'        => __( 'Số ngày', 'realistic-asia' ),
				'ra_tour'            => __( 'Hành trình quan tâm', 'realistic-asia' ),
				'ra_message'         => __( 'Nội dung', 'realistic-asia' ),
			);

			echo '<table class="widefat striped" style="margin-bottom:16px;">';
			printf( '<tr><th style="width:180px">%s</th><td><strong>%s</strong> (%s)</td></tr>', esc_html__( 'Phân loại & Ngôn ngữ', 'realistic-asia' ), esc_html( ra_enquiry_role_label( $role ) ), esc_html( $lang ) );
			foreach ( $labels as $key => $label ) {
				$value = (string) get_post_meta( $post->ID, $key, true );
				if ( 'ra_email' === $key && '' !== $value ) {
					$display = sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_html( $value ) );
				} elseif ( 'ra_phone' === $key && '' !== $value ) {
					$display = sprintf( '<a href="tel:%1$s">%2$s</a>', esc_attr( preg_replace( '/[^+\d]/', '', $value ) ), esc_html( $value ) );
				} else {
					$display = nl2br( esc_html( $value ) );
				}
				printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), $display ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			}
			if ( $source ) {
				printf( '<tr><th>%s</th><td><a href="%1$s" target="_blank" rel="noopener">%1$s</a></td></tr>', esc_html__( 'Trang nguồn gửi', 'realistic-asia' ), esc_url( $source ) );
			}
			echo '</table>';

			wp_nonce_field( 'ra_save_enquiry_crm', 'ra_enquiry_crm_nonce' );
			echo '<table class="form-table" role="presentation"><tbody>';
			echo '<tr><th scope="row"><label for="ra-crm-status">' . esc_html__( 'Trạng thái xử lý', 'realistic-asia' ) . '</label></th><td><select id="ra-crm-status" name="ra_status">';
			foreach ( ra_enquiry_statuses() as $k => $l ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $status, $k, false ), esc_html( $l ) );
			}
			echo '</select></td></tr>';
			echo '<tr><th scope="row"><label for="ra-crm-notes">' . esc_html__( 'Ghi chú nội bộ của Sale', 'realistic-asia' ) . '</label></th><td><textarea id="ra-crm-notes" name="ra_sales_notes" rows="4" class="large-text">' . esc_textarea( $notes ) . '</textarea></td></tr>';
			echo '</tbody></table>';
		},
		'ra_enquiry',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ra_enquiry_meta_box' );

/**
 * Persist CRM status & internal notes when saving an enquiry in wp-admin.
 */
function ra_save_enquiry_crm( int $post_id ): void {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$nonce = isset( $_POST['ra_enquiry_crm_nonce'] ) ? sanitize_text_field( (string) wp_unslash( $_POST['ra_enquiry_crm_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'ra_save_enquiry_crm' ) ) {
		return;
	}

	if ( isset( $_POST['ra_status'] ) ) {
		$status = sanitize_key( (string) wp_unslash( $_POST['ra_status'] ) );
		if ( array_key_exists( $status, ra_enquiry_statuses() ) ) {
			update_post_meta( $post_id, 'ra_status', $status );
		}
	}

	if ( isset( $_POST['ra_sales_notes'] ) ) {
		update_post_meta( $post_id, 'ra_sales_notes', sanitize_textarea_field( (string) wp_unslash( $_POST['ra_sales_notes'] ) ) );
	}
}
add_action( 'save_post_ra_enquiry', 'ra_save_enquiry_crm' );
