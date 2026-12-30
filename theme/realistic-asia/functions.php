<?php
/**
 * Realistic Asia theme bootstrap.
 *
 * Loads the theme in dependency order. Every file registered here is a single
 * responsibility; business content never lives in templates.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

define( 'RA_VERSION', '0.1.0' );
define( 'RA_DIR', get_template_directory() );
define( 'RA_URI', get_template_directory_uri() );

/**
 * Load a theme include, failing loudly during development rather than
 * silently rendering a half-built page.
 */
function ra_require( string $relative_path ): void {
	$path = RA_DIR . '/inc/' . $relative_path;

	if ( ! file_exists( $path ) ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: missing theme file path. */
						__( 'Realistic Asia theme: missing required file %s', 'realistic-asia' ),
						'inc/' . $relative_path
					)
				)
			);
		}
		return;
	}

	require_once $path;
}

ra_require( 'setup.php' );
ra_require( 'enqueue.php' );
ra_require( 'helpers.php' );

// Content model. Post types and taxonomies stay centralised, per AGENTS.md.
ra_require( 'post-types/register.php' );
ra_require( 'taxonomies.php' );

// SEO output. The legacy source carries no metadata, so this is authored.
ra_require( 'seo.php' );

// Legacy URL handling. Only fires on a 404, and only when the destination
// actually exists; see the batched-cutover rule in docs/roadmap.md.
ra_require( 'redirects.php' );

// Multilingual fallback while the translation backlog is worked through.
ra_require( 'multilingual.php' );

// Demo content labelling. Remove once real content replaces the placeholders.
ra_require( 'demo-content.php' );

// Staging protections. Active on any host that is not localhost or production.
ra_require( 'staging.php' );

// Translation review page. Remove once the Vietnamese copy is approved.
ra_require( 'translation-review.php' );

// Field layer. The project has no ACF; see the 2026-09-02 decision in docs/decisions.md.
ra_require( 'meta-boxes/repeatable-group.php' );
ra_require( 'fields.php' );

// Enquiry handling. The primary conversion path.
ra_require( 'enquiry.php' );
