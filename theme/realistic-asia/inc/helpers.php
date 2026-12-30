<?php
/**
 * Shared template helpers.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

/**
 * Render an attachment as a responsive image, or nothing if it is missing.
 *
 * Templates never assume an image exists; the source data has gaps.
 *
 * @param int    $attachment_id Attachment ID.
 * @param string $size          Registered image size.
 * @param array<string,string> $attributes Extra HTML attributes.
 */
function ra_image( int $attachment_id, string $size = 'ra-card', array $attributes = array() ): void {
	if ( ! $attachment_id ) {
		return;
	}

	$defaults = array( 'loading' => 'lazy', 'decoding' => 'async' );

	echo wp_get_attachment_image( $attachment_id, $size, false, array_merge( $defaults, $attributes ) );
}

/**
 * Whether a post has any usable review data.
 *
 * Verified on 2026-09-02: the source has no reviews at all. Templates use this
 * to hide the review block entirely rather than render an empty rating, and
 * schema output must respect it too. See docs/decisions.md.
 *
 * @param int|null $post_id Post ID.
 */
function ra_has_reviews( ?int $post_id = null ): bool {
	$post_id = $post_id ?? get_the_ID();

	if ( ! $post_id ) {
		return false;
	}

	$count = (int) get_post_meta( $post_id, 'ra_review_count', true );

	return $count > 0;
}

/**
 * Find a term ID by slug across every language.
 *
 * Polylang filters term lookups by the current language. A slug from a filter
 * URL may belong to any language, so the lookup has to ignore that, and where
 * both a Vietnamese and an English term share a slug root, the one that
 * actually has posts wins.
 *
 * @param string $taxonomy Taxonomy name.
 * @param string $slug     Term slug from the request.
 * @return int Term ID, or 0 when not found.
 */
function ra_find_term( string $taxonomy, string $slug ): int {
	if ( '' === $slug ) {
		return 0;
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'lang'       => '',
			'slug'       => array( $slug, $slug . '-en', $slug . '-vi' ),
		)
	);

	if ( is_wp_error( $terms ) || ! $terms ) {
		return 0;
	}

	// Prefer whichever duplicate actually has tours attached.
	usort( $terms, static fn( $a, $b ) => $b->count <=> $a->count );

	return (int) $terms[0]->term_id;
}

/**
 * Clean archive title.
 *
 * WordPress prefixes archive titles with "Archives:", "Category:", and so on,
 * in English regardless of locale. The design system wants the bare name.
 *
 * @param string $title Raw archive title.
 */
function ra_clean_archive_title( string $title ): string {
	return trim( (string) preg_replace( '/^[^:]+:\s*/', '', wp_strip_all_tags( $title ) ) );
}
add_filter(
	'get_the_archive_title',
	static function ( $title ) {
		return ra_clean_archive_title( (string) $title );
	}
);

/**
 * Escape a translated string for an attribute in one call.
 *
 * @param string $text Untranslated text.
 */
function ra_attr( string $text ): string {
	// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- caller passes a literal.
	return esc_attr( __( $text, 'realistic-asia' ) );
}
