<?php
/**
 * WordPress Admin Performance & VPS Resource Protection (1 vCPU / 990 MB RAM).
 *
 * Loaded ONLY inside `is_admin()` so frontend requests carry zero overhead.
 * Strictly PHP 7.4.29 compatible (no PHP 8+ syntax or functions).
 *
 * Optimisations included:
 * 1. Classic Editor on structured custom post types (`ra_tour`, `ra_destination`,
 *    `ra_city`, `ra_experience`, `ra_project`, `ra_review`, `ra_job`) — skips
 *    ~1.5 MB of React/Gutenberg JS and 15+ REST calls on meta-box-driven CPTs
 *    while preserving the Block Editor on standard `post` & `page`.
 * 2. Removes the slow core `postcustom` meta box (`SELECT DISTINCT meta_key
 *    FROM wp_postmeta` full-table scan on every edit screen).
 * 3. Removes external-network Dashboard RSS widgets (`dashboard_primary`,
 *    `dashboard_secondary`, `dashboard_quick_press`, `welcome_panel`) and adds
 *    a single cached Realistic Asia overview widget.
 * 4. Throttles Heartbeat API (disabled on Dashboard & list tables, 60s in post
 *    editors) to protect PHP-FPM `max_children=6` workers on VPS.
 * 5. Caps post revisions at 5 (`wp_revisions_to_keep`) to keep MariaDB compact.
 * 6. Adds a nonce-protected 1-click "Flush Theme Cache" action in the Admin Bar.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Use the lightweight Classic Editor on structured travel CPTs whose fields live
 * in custom meta boxes (`inc/fields.php` & `inc/meta-boxes/repeatable-group.php`).
 *
 * @param bool   $use_block_editor Whether to use the block editor.
 * @param string $post_type        Post type slug.
 * @return bool
 */
function ra_admin_disable_gutenberg_for_cpts( bool $use_block_editor, string $post_type ): bool {
	$structured_cpts = array(
		'ra_tour',
		'ra_destination',
		'ra_city',
		'ra_experience',
		'ra_project',
		'ra_review',
		'ra_job',
		'ra_enquiry',
	);

	if ( in_array( $post_type, $structured_cpts, true ) ) {
		return false;
	}

	return $use_block_editor;
}
add_filter( 'use_block_editor_for_post_type', 'ra_admin_disable_gutenberg_for_cpts', 20, 2 );

/**
 * Remove the core Custom Fields (`postcustom`) meta box, which executes a slow
 * `SELECT DISTINCT meta_key FROM wp_postmeta` scan on every post edit screen.
 */
function ra_admin_remove_slow_meta_boxes(): void {
	$screens = array(
		'post',
		'page',
		'ra_tour',
		'ra_destination',
		'ra_city',
		'ra_experience',
		'ra_project',
		'ra_review',
		'ra_job',
		'ra_enquiry',
	);

	foreach ( $screens as $screen ) {
		remove_meta_box( 'postcustom', $screen, 'normal' );
	}
}
add_action( 'add_meta_boxes', 'ra_admin_remove_slow_meta_boxes', 99 );

/**
 * Throttle the Heartbeat API to protect low-RAM VPS PHP-FPM workers:
 * - Dequeue Heartbeat & auth-check on Dashboard and list tables where autosave/
 *   post-locking is unused (using dequeue rather than deregister avoids WP 6.9+
 *   dependency notices from `wp-auth-check`).
 * - Slow interval from 15s to 60s inside post edit screens.
 */
function ra_admin_control_heartbeat(): void {
	global $pagenow;

	if ( in_array( $pagenow, array( 'index.php', 'edit.php', 'upload.php', 'edit-tags.php' ), true ) ) {
		remove_action( 'admin_enqueue_scripts', 'wp_auth_check_load' );
		wp_dequeue_script( 'wp-auth-check' );
		wp_dequeue_script( 'heartbeat' );
	}
}
add_action( 'admin_enqueue_scripts', 'ra_admin_control_heartbeat', 1 );

/**
 * Prevent WP_Theme::scandir() from traversing non-template asset/library
 * directories when scanning for page templates on post edit screens.
 *
 * @param array<int,string> $exclusions Excluded folder names.
 * @return array<int,string>
 */
function ra_admin_theme_scandir_exclusions( array $exclusions ): array {
	return array_values(
		array_unique(
			array_merge(
				$exclusions,
				array( 'assets', 'languages', 'inc', 'template-parts' )
			)
		)
	);
}
add_filter( 'theme_scandir_exclusions', 'ra_admin_theme_scandir_exclusions' );

/**
 * Increase Heartbeat polling interval to 60 seconds when active in editors.
 *
 * @param array<string,mixed> $settings Heartbeat settings.
 * @return array<string,mixed>
 */
function ra_admin_heartbeat_interval( array $settings ): array {
	$settings['interval'] = 60;

	return $settings;
}
add_filter( 'heartbeat_settings', 'ra_admin_heartbeat_interval' );

/**
 * Cap post revisions at 5 per record to keep MariaDB lean.
 *
 * @param int     $num  Current revision limit.
 * @param WP_Post $post Post object.
 * @return int
 */
function ra_admin_limit_revisions( int $num, WP_Post $post ): int {
	unset( $num, $post );

	return 5;
}
add_filter( 'wp_revisions_to_keep', 'ra_admin_limit_revisions', 10, 2 );

/**
 * Remove slow external-feed Dashboard widgets and add a compact, cached
 * Realistic Asia overview widget.
 */
function ra_admin_clean_dashboard(): void {
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_secondary', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_incoming_links', 'dashboard', 'normal' );

	if ( current_user_can( 'edit_posts' ) ) {
		wp_add_dashboard_widget(
			'ra_dashboard_overview',
			__( 'Realistic Asia — Tổng quan nội dung & Lead', 'realistic-asia' ),
			'ra_render_dashboard_overview_widget'
		);
	}
}
add_action( 'wp_dashboard_setup', 'ra_admin_clean_dashboard', 99 );

/**
 * Render the cached Realistic Asia admin dashboard overview (1 SQL query / 5 min).
 */
function ra_render_dashboard_overview_widget(): void {
	$stats = get_transient( 'ra_admin_overview_stats' );

	if ( ! is_array( $stats ) ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached in transient for 5 minutes.
		$rows = (array) $wpdb->get_results(
			"SELECT post_type, COUNT(*) AS cnt FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('ra_tour','ra_destination','ra_city','ra_experience','post','page','ra_enquiry') GROUP BY post_type",
			ARRAY_A
		);

		$counts = array();
		foreach ( $rows as $r ) {
			$counts[ (string) $r['post_type'] ] = (int) $r['cnt'];
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$new_leads = (int) $wpdb->get_var(
			"SELECT COUNT(p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID = m.post_id WHERE p.post_type = 'ra_enquiry' AND p.post_status = 'publish' AND m.meta_key = 'ra_status' AND m.meta_value = 'new'"
		);

		$stats = array(
			'tours'        => $counts['ra_tour'] ?? 0,
			'destinations' => $counts['ra_destination'] ?? 0,
			'cities'       => $counts['ra_city'] ?? 0,
			'experiences'  => $counts['ra_experience'] ?? 0,
			'posts'        => $counts['post'] ?? 0,
			'enquiries'    => $counts['ra_enquiry'] ?? 0,
			'new_leads'    => $new_leads,
		);

		set_transient( 'ra_admin_overview_stats', $stats, 5 * MINUTE_IN_SECONDS );
	}

	$flush_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=ra_flush_all_caches' ),
		'ra_flush_all_caches'
	);

	echo '<ul style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 16px;margin:0 0 14px;padding:0;list-style:none;">';
	printf(
		'<li><a href="%s"><strong>%d</strong> %s</a></li>',
		esc_url( admin_url( 'edit.php?post_type=ra_tour' ) ),
		(int) $stats['tours'],
		esc_html__( 'Hành trình (VI + EN)', 'realistic-asia' )
	);
	printf(
		'<li><a href="%s"><strong>%d</strong> %s</a></li>',
		esc_url( admin_url( 'edit.php?post_type=ra_destination' ) ),
		(int) $stats['destinations'],
		esc_html__( 'Điểm đến (VI + EN)', 'realistic-asia' )
	);
	printf(
		'<li><a href="%s"><strong>%d</strong> %s</a></li>',
		esc_url( admin_url( 'edit.php?post_type=ra_experience' ) ),
		(int) $stats['experiences'],
		esc_html__( 'Trải nghiệm (VI + EN)', 'realistic-asia' )
	);
	printf(
		'<li><a href="%s"><strong>%d</strong> %s</a></li>',
		esc_url( admin_url( 'edit.php' ) ),
		(int) $stats['posts'],
		esc_html__( 'Bài viết & Tin tức', 'realistic-asia' )
	);
	printf(
		'<li style="grid-column:1/-1;padding-top:6px;border-top:1px solid #dcdcde;"><a href="%s"><strong>%d</strong> %s (%d %s)</a></li>',
		esc_url( admin_url( 'edit.php?post_type=ra_enquiry' ) ),
		(int) $stats['enquiries'],
		esc_html__( 'Yêu cầu tư vấn (CRM)', 'realistic-asia' ),
		(int) $stats['new_leads'],
		esc_html__( 'mới chưa xử lý', 'realistic-asia' )
	);
	echo '</ul>';

	if ( current_user_can( 'manage_options' ) ) {
		printf(
			'<p style="margin:0;"><a class="button button-secondary" href="%s">%s</a></p>',
			esc_url( $flush_url ),
			esc_html__( 'Xóa cache giao diện ngay', 'realistic-asia' )
		);
	}
}

/**
 * Add a 1-click "Xóa cache giao diện" button to the WP Admin Bar for administrators.
 *
 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
 */
function ra_admin_bar_cache_button( WP_Admin_Bar $wp_admin_bar ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$url = wp_nonce_url(
		admin_url( 'admin-post.php?action=ra_flush_all_caches' ),
		'ra_flush_all_caches'
	);

	$wp_admin_bar->add_node(
		array(
			'id'    => 'ra-flush-cache',
			'title' => esc_html__( 'Xóa cache giao diện', 'realistic-asia' ),
			'href'  => $url,
			'meta'  => array(
				'title' => esc_attr__( 'Xóa toàn bộ transient điều hướng, bộ lọc tour, khách sạn và điểm đến', 'realistic-asia' ),
			),
		)
	);
}
add_action( 'admin_bar_menu', 'ra_admin_bar_cache_button', 90 );

/**
 * Handle manual cache flush from Admin Bar / Dashboard widget.
 */
function ra_handle_flush_all_caches(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Bạn không có quyền thực hiện thao tác này.', 'realistic-asia' ), 403 );
	}
	check_admin_referer( 'ra_flush_all_caches' );

	if ( function_exists( 'ra_flush_all_theme_transients' ) ) {
		ra_flush_all_theme_transients();
	} elseif ( function_exists( 'ra_flush_theme_caches' ) ) {
		ra_flush_theme_caches();
	}
	delete_transient( 'ra_admin_overview_stats' );
	delete_transient( 'ra_demo_count' );

	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}

	$referer = wp_get_referer();
	$target  = $referer ? remove_query_arg( 'ra_cache_flushed', $referer ) : admin_url();
	wp_safe_redirect( add_query_arg( 'ra_cache_flushed', '1', $target ) );
	exit;
}
add_action( 'admin_post_ra_flush_all_caches', 'ra_handle_flush_all_caches' );

/**
 * Show confirmation banner after manual cache flush.
 */
function ra_admin_cache_flushed_notice(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status flag.
	if ( empty( $_GET['ra_cache_flushed'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
		esc_html__( 'Đã xóa toàn bộ bộ nhớ đệm (transient) của giao diện Realistic Asia.', 'realistic-asia' )
	);
}
add_action( 'admin_notices', 'ra_admin_cache_flushed_notice' );

/**
 * Remove unused Comments column from travel CPT admin list tables so WordPress
 * does not execute comment-count subqueries on list screens.
 *
 * @param array<string,string> $columns Table columns.
 * @return array<string,string>
 */
function ra_admin_strip_comments_column( array $columns ): array {
	unset( $columns['comments'] );

	return $columns;
}
foreach ( array( 'ra_tour', 'ra_destination', 'ra_city', 'ra_experience', 'ra_project', 'ra_job', 'ra_review' ) as $ra_cpt_col ) {
	add_filter( "manage_{$ra_cpt_col}_posts_columns", 'ra_admin_strip_comments_column', 20 );
}

/**
 * Invalidate dashboard overview cache whenever content changes.
 */
function ra_admin_flush_overview_stats(): void {
	delete_transient( 'ra_admin_overview_stats' );
}
add_action( 'save_post', 'ra_admin_flush_overview_stats' );
add_action( 'deleted_post', 'ra_admin_flush_overview_stats' );
