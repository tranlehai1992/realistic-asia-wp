<?php
/**
 * Staging protections.
 *
 * Active whenever the site is reachable on a public hostname that is not the
 * production domain. A preview build carries unreviewed translations, demo
 * content, and Realistic Asia's original English copy; none of it should be
 * indexed or duplicated in search.
 *
 * Remove or disable this file only when the site becomes production.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current request is a staging or preview environment.
 *
 * Anything that is not localhost and not the production domain is treated as
 * a preview, which fails safe: a new tunnel host is protected by default.
 */
function ra_is_staging(): bool {
	if ( defined( 'RA_FORCE_PRODUCTION' ) && RA_FORCE_PRODUCTION ) {
		return false;
	}

	$host = strtolower( (string) ( $_SERVER['HTTP_HOST'] ?? '' ) );

	if ( '' === $host ) {
		return false;
	}

	// Local development is not staging; it is not reachable from outside.
	foreach ( array( 'localhost', '127.0.0.1', '.local', '.test' ) as $local ) {
		if ( false !== strpos( $host, $local ) ) {
			return false;
		}
	}

	// The production domain, once it is live.
	foreach ( array( 'realisticasia.com' ) as $production ) {
		$plen = strlen( $production );
		if ( strlen( $host ) >= $plen && substr( $host, -$plen ) === $production ) {
			return false;
		}
	}

	return true;
}

/**
 * Require a password on preview hosts.
 *
 * ngrok provided this at the tunnel; Cloudflare's quick tunnels do not, so the
 * gate moves into the application. Without it the preview would be open to
 * anyone who guessed the hostname, carrying Realistic Asia's own content and
 * unreviewed translations.
 *
 * Set RA_PREVIEW_USER and RA_PREVIEW_PASS in wp-config.php.
 */
function ra_staging_auth(): void {
	if ( ! ra_is_staging() ) {
		return;
	}

	if ( ! defined( 'RA_PREVIEW_USER' ) || ! defined( 'RA_PREVIEW_PASS' ) ) {
		return;
	}

	// A logged-in editor is already authenticated.
	if ( is_user_logged_in() ) {
		return;
	}

	$user = $_SERVER['PHP_AUTH_USER'] ?? '';
	$pass = $_SERVER['PHP_AUTH_PW'] ?? '';

	// Some FastCGI setups pass credentials only in the raw header.
	if ( '' === $user && ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
		$decoded = base64_decode( substr( (string) $_SERVER['HTTP_AUTHORIZATION'], 6 ), true );

		if ( is_string( $decoded ) && false !== strpos( $decoded, ':' ) ) {
			[ $user, $pass ] = explode( ':', $decoded, 2 );
		}
	}

	if ( hash_equals( RA_PREVIEW_USER, (string) $user ) && hash_equals( RA_PREVIEW_PASS, (string) $pass ) ) {
		return;
	}

	header( 'WWW-Authenticate: Basic realm="Realistic Asia preview"' );
	header( 'HTTP/1.0 401 Unauthorized' );
	exit( 'Bản xem thử. Cần mật khẩu để truy cập.' );
}
add_action( 'init', 'ra_staging_auth', 1 );

/**
 * Keep every preview page out of search engines via WordPress core's `wp_robots`
 * filter so only a single robots meta tag is emitted.
 *
 * @param array<string,bool|string> $robots Robots directives.
 * @return array<string,bool|string>
 */
function ra_staging_noindex( array $robots ): array {
	if ( ra_is_staging() ) {
		return array(
			'noindex'   => true,
			'nofollow'  => true,
			'noarchive' => true,
			'nosnippet' => true,
		);
	}

	return $robots;
}
add_filter( 'wp_robots', 'ra_staging_noindex', 99 );

/**
 * Serve a blanket-deny robots.txt on preview hosts.
 *
 * @param string $output Default robots.txt body.
 * @return string
 */
function ra_staging_robots( string $output ): string {
	if ( ! ra_is_staging() ) {
		return $output;
	}

	return "User-agent: *\nDisallow: /\n";
}
add_filter( 'robots_txt', 'ra_staging_robots', 10, 1 );

/**
 * Show a persistent preview banner.
 *
 * A reviewer should never be unsure whether they are looking at the live site.
 */
function ra_staging_banner(): void {
	if ( ! ra_is_staging() || is_admin() ) {
		return;
	}

	$demo = function_exists( 'ra_demo_count' ) ? ra_demo_count() : 0;

	printf(
		'<div class="staging-banner" role="status"><strong>%s</strong> %s</div>',
		esc_html__( 'Bản xem thử', 'realistic-asia' ),
		esc_html(
			$demo
				? sprintf(
					/* translators: %d: number of demo records. */
					__( 'Nội dung đang được rà soát, gồm %d bản ghi mẫu. Không phải website chính thức.', 'realistic-asia' ),
					$demo
				)
				: __( 'Nội dung đang được rà soát. Không phải website chính thức.', 'realistic-asia' )
		)
	);
}
add_action( 'wp_body_open', 'ra_staging_banner', 5 );

/**
 * Disable search engine pinging and feeds on preview hosts.
 */
function ra_staging_quiet(): void {
	if ( ! ra_is_staging() ) {
		return;
	}

	remove_action( 'do_pings', 'do_all_pings', 10 );
	add_filter( 'pings_open', '__return_false' );
}
add_action( 'init', 'ra_staging_quiet' );
