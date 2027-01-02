<?php
/**
 * Demo content labelling.
 *
 * Placeholder content exists so the full interface can be reviewed before the
 * real material arrives. It must be impossible to mistake for real content and
 * impossible to ship by accident, so it is labelled on the front end and
 * flagged in the admin.
 *
 * Seeded and removed by scripts/seed-demo.php.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Whether a post is seeded demo content.
 *
 * @param int|null $post_id Post ID.
 */
function ra_is_demo( ?int $post_id = null ): bool {
	$post_id = $post_id ?? get_the_ID();

	return $post_id ? (bool) get_post_meta( $post_id, 'ra_is_demo', true ) : false;
}

/**
 * Whether a specific field group on a post is demo content.
 *
 * @param string   $group   Meta key of the group.
 * @param int|null $post_id Post ID.
 */
function ra_group_is_demo( string $group, ?int $post_id = null ): bool {
	$post_id = $post_id ?? get_the_ID();

	return $post_id ? (bool) get_post_meta( $post_id, $group . '_is_demo', true ) : false;
}

/**
 * Render a demo badge.
 *
 * @param string $context Optional label suffix, for example a group name.
 */
function ra_demo_badge( string $context = '' ): void {
	printf(
		'<span class="badge badge--demo" title="%s">%s%s</span>',
		esc_attr__( 'Nội dung mẫu, sẽ được thay bằng nội dung thật', 'realistic-asia' ),
		esc_html__( 'DEMO', 'realistic-asia' ),
		$context ? ' ' . esc_html( $context ) : ''
	);
}

/**
 * Count everything currently marked as demo.
 *
 * Cached in a transient and evaluated with a single SQL query instead of six
 * unbounded WP_Query(-1) calls on every wp-admin page load.
 */
function ra_demo_count(): int {
	$cached = get_transient( 'ra_demo_count' );
	if ( false !== $cached ) {
		return (int) $cached;
	}

	global $wpdb;

	$keys         = array(
		'ra_is_demo',
		'ra_gallery_is_demo',
		'ra_faq_is_demo',
		'ra_highlights_is_demo',
		'ra_inclusions_is_demo',
		'ra_reviews_is_demo',
	);
	$placeholders = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached via transient above.
	$count = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key IN ({$placeholders}) AND meta_value != '' AND meta_value != '0'", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			...$keys
		)
	);

	set_transient( 'ra_demo_count', $count, 10 * MINUTE_IN_SECONDS );

	return $count;
}

/**
 * Invalidate the cached demo count when posts or demo meta flags change.
 */
function ra_flush_demo_count_cache(): void {
	delete_transient( 'ra_demo_count' );
	delete_transient( 'ra_demo_post_ids' );
}
add_action( 'save_post', 'ra_flush_demo_count_cache' );
add_action( 'deleted_post', 'ra_flush_demo_count_cache' );

/**
 * Warn in the admin while demo content exists.
 *
 * Deliberately not dismissible: the point is that it stays visible until the
 * content is removed.
 */
function ra_demo_admin_notice(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$count = ra_demo_count();

	if ( ! $count ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%s</strong> %s</p><p><code>RA_PURGE_DEMO=1 wp eval-file scripts/seed-demo.php</code></p></div>',
		esc_html__( 'Website đang chứa nội dung mẫu.', 'realistic-asia' ),
		esc_html(
			sprintf(
				/* translators: %d: number of demo records. */
				__( '%d bản ghi được đánh dấu là nội dung mẫu và phải được thay hoặc xóa trước khi website vận hành chính thức.', 'realistic-asia' ),
				$count
			)
		)
	);
}
add_action( 'admin_notices', 'ra_demo_admin_notice' );

/**
 * Keep demo content out of search engines via core `wp_robots` filter.
 *
 * @param array<string,bool|string> $robots Robots directives.
 * @return array<string,bool|string>
 */
function ra_demo_noindex( array $robots ): array {
	if ( is_singular() && ra_is_demo() ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
		unset( $robots['index'], $robots['follow'] );
	}

	return $robots;
}
add_filter( 'wp_robots', 'ra_demo_noindex', 50 );

/**
 * Never emit AggregateRating from demo reviews.
 *
 * The review block may be shown so the layout can be judged, but a seeded
 * rating is not a real review and must not reach structured data. The
 * 2026-09-02 decision in docs/decisions.md forbids it.
 */
function ra_demo_has_real_reviews( ?int $post_id = null ): bool {
	return ! ra_group_is_demo( 'ra_reviews', $post_id );
}
