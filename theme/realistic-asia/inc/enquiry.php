<?php
/**
 * Enquiry submission handling.
 *
 * Stores each enquiry as a post and emails the site admin. A form plugin can
 * replace this later; the markup contract in template-parts/forms/enquiry.php
 * stays the same either way.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Register the enquiry post type.
 *
 * Private: enquiries are records, not public content.
 */
function ra_register_enquiry_post_type(): void {
	register_post_type(
		'ra_enquiry',
		array(
			'labels'          => array(
				'name'          => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
				'singular_name' => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
				'all_items'     => __( 'Yêu cầu tư vấn', 'realistic-asia' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-email-alt',
			'supports'        => array( 'title' ),
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}
add_action( 'init', 'ra_register_enquiry_post_type' );

/**
 * Build the redirect URL after an enquiry attempt.
 *
 * Returns to the page the visitor submitted from (for example a tour detail
 * page or the English contact page) when the referer is a safe same-host URL,
 * falling back to the Vietnamese contact page.
 *
 * @param string $state Enquiry status query value.
 */
function ra_enquiry_redirect_url( string $state ): string {
	$referer = wp_get_referer();
	$target  = $referer ? remove_query_arg( 'enquiry', $referer ) : ra_get_page_url( 'lien-he', '/lien-he/' );

	return add_query_arg( 'enquiry', $state, $target ) . '#enquiry-status';
}

/**
 * Check whether the current IP has exceeded the submission rate limit.
 *
 * Caps submissions at 5 per 10 minutes per hashed client IP using WordPress
 * transients, avoiding external dependencies while stopping automated floods.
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
		? sanitize_text_field( wp_unslash( $_POST['ra_enquiry_nonce'] ) )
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

	$name  = sanitize_text_field( wp_unslash( $_POST['ra_name'] ?? '' ) );
	$email = sanitize_email( wp_unslash( $_POST['ra_email'] ?? '' ) );

	// Required fields. The browser validates too, but never trust that alone.
	if ( '' === $name || ! is_email( $email ) ) {
		wp_safe_redirect( ra_enquiry_redirect_url( 'invalid' ) );
		exit;
	}

	$fields = array(
		'ra_name'       => $name,
		'ra_email'      => $email,
		'ra_phone'      => sanitize_text_field( wp_unslash( $_POST['ra_phone'] ?? '' ) ),
		'ra_travellers' => absint( wp_unslash( $_POST['ra_travellers'] ?? 0 ) ),
		'ra_start'      => sanitize_text_field( wp_unslash( $_POST['ra_start'] ?? '' ) ),
		'ra_duration'   => absint( wp_unslash( $_POST['ra_duration'] ?? 0 ) ),
		'ra_message'    => sanitize_textarea_field( wp_unslash( $_POST['ra_message'] ?? '' ) ),
		'ra_tour'       => sanitize_text_field( wp_unslash( $_POST['ra_tour'] ?? '' ) ),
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

	// Notify the team. Delivery is best-effort; the record is already saved.
	$lines = array(
		__( 'Yêu cầu tư vấn mới', 'realistic-asia' ),
		'',
		__( 'Họ tên:', 'realistic-asia' ) . ' ' . $name,
		__( 'Email:', 'realistic-asia' ) . ' ' . $email,
		__( 'Điện thoại:', 'realistic-asia' ) . ' ' . $fields['ra_phone'],
		__( 'Số người:', 'realistic-asia' ) . ' ' . $fields['ra_travellers'],
		__( 'Khởi hành:', 'realistic-asia' ) . ' ' . $fields['ra_start'],
		__( 'Số ngày:', 'realistic-asia' ) . ' ' . $fields['ra_duration'],
	);

	if ( $fields['ra_tour'] ) {
		$lines[] = __( 'Quan tâm hành trình:', 'realistic-asia' ) . ' ' . $fields['ra_tour'];
	}

	$lines[] = '';
	$lines[] = $fields['ra_message'];

	wp_mail(
		(string) get_option( 'admin_email' ),
		__( 'Yêu cầu tư vấn mới từ website', 'realistic-asia' ),
		implode( "\n", $lines )
	);

	wp_safe_redirect( ra_enquiry_redirect_url( 'sent' ) );
	exit;
}
add_action( 'admin_post_nopriv_ra_enquiry', 'ra_handle_enquiry' );
add_action( 'admin_post_ra_enquiry', 'ra_handle_enquiry' );

/**
 * Show enquiry details in the admin list.
 *
 * @param array<string,string> $columns Existing columns.
 * @return array<string,string>
 */
function ra_enquiry_columns( array $columns ): array {
	return array(
		'cb'         => $columns['cb'] ?? '',
		'title'      => __( 'Người gửi', 'realistic-asia' ),
		'ra_email'   => __( 'Email', 'realistic-asia' ),
		'ra_phone'   => __( 'Điện thoại', 'realistic-asia' ),
		'ra_tour'    => __( 'Hành trình', 'realistic-asia' ),
		'date'       => $columns['date'] ?? '',
	);
}
add_filter( 'manage_ra_enquiry_posts_columns', 'ra_enquiry_columns' );

/**
 * Render the custom enquiry columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function ra_enquiry_column_content( string $column, int $post_id ): void {
	if ( ! in_array( $column, array( 'ra_email', 'ra_phone', 'ra_tour' ), true ) ) {
		return;
	}

	echo esc_html( (string) get_post_meta( $post_id, $column, true ) );
}
add_action( 'manage_ra_enquiry_posts_custom_column', 'ra_enquiry_column_content', 10, 2 );

/**
 * Show the full enquiry on the edit screen.
 */
function ra_enquiry_meta_box(): void {
	add_meta_box(
		'ra-enquiry-detail',
		__( 'Nội dung yêu cầu', 'realistic-asia' ),
		static function ( WP_Post $post ): void {
			$labels = array(
				'ra_name'       => __( 'Họ tên', 'realistic-asia' ),
				'ra_email'      => __( 'Email', 'realistic-asia' ),
				'ra_phone'      => __( 'Điện thoại', 'realistic-asia' ),
				'ra_travellers' => __( 'Số người', 'realistic-asia' ),
				'ra_start'      => __( 'Khởi hành', 'realistic-asia' ),
				'ra_duration'   => __( 'Số ngày', 'realistic-asia' ),
				'ra_tour'       => __( 'Hành trình quan tâm', 'realistic-asia' ),
				'ra_message'    => __( 'Nội dung', 'realistic-asia' ),
			);

			echo '<table class="widefat striped">';
			foreach ( $labels as $key => $label ) {
				$value = (string) get_post_meta( $post->ID, $key, true );
				printf(
					'<tr><th style="width:180px">%s</th><td>%s</td></tr>',
					esc_html( $label ),
					nl2br( esc_html( $value ) )
				);
			}
			echo '</table>';
		},
		'ra_enquiry',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ra_enquiry_meta_box' );
