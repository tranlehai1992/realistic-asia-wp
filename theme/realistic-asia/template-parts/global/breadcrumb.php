<?php
/**
 * Breadcrumb trail.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

if ( is_front_page() ) {
	return;
}

$ra_home_url = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );

$ra_trail = array(
	array(
		'label' => __( 'Trang chủ', 'realistic-asia' ),
		'url'   => $ra_home_url,
	),
);

if ( is_singular() ) {
	$ra_post_type = (string) get_post_type();

	if ( 'post' === $ra_post_type ) {
		$ra_blog_id = (int) get_option( 'page_for_posts' );
		if ( $ra_blog_id && function_exists( 'pll_get_post' ) ) {
			$ra_translated_blog = pll_get_post( $ra_blog_id, ra_current_lang() );
			if ( $ra_translated_blog && 'publish' === get_post_status( (int) $ra_translated_blog ) ) {
				$ra_blog_id = (int) $ra_translated_blog;
			}
		}
		if ( $ra_blog_id ) {
			$ra_trail[] = array(
				'label' => (string) get_post_field( 'post_title', $ra_blog_id ),
				'url'   => (string) get_permalink( $ra_blog_id ),
			);
		}
	} else {
		$ra_type = get_post_type_object( $ra_post_type );

		if ( $ra_type && $ra_type->has_archive ) {
			$ra_archive = get_post_type_archive_link( $ra_post_type );

			if ( $ra_archive ) {
				$ra_trail[] = array(
					'label' => $ra_type->labels->name,
					'url'   => $ra_archive,
				);
			}
		}
	}

	$ra_trail[] = array( 'label' => get_the_title(), 'url' => '' );
} elseif ( is_post_type_archive() ) {
	$ra_trail[] = array( 'label' => post_type_archive_title( '', false ), 'url' => '' );
} elseif ( is_tax() || is_category() ) {
	$ra_term       = get_queried_object();
	$ra_term_label = $ra_term->name ?? '';
	$ra_base_slug  = isset( $ra_term->slug ) ? (string) preg_replace( '/-(en|vi)$/', '', (string) $ra_term->slug ) : '';
	if ( is_tax( 'ra_travel_style' ) && '' !== $ra_base_slug ) {
		$ra_term_label = ra_translate_style_name( $ra_base_slug, (string) $ra_term_label );
	} elseif ( is_tax( 'ra_duration' ) && '' !== $ra_base_slug ) {
		$ra_term_label = ra_translate_duration_name( $ra_base_slug, (string) $ra_term_label );
	} elseif ( is_tax( 'ra_traveller_type' ) && '' !== $ra_base_slug ) {
		$ra_term_label = ra_translate_traveller_name( $ra_base_slug, (string) $ra_term_label );
	}
	$ra_trail[] = array( 'label' => $ra_term_label, 'url' => '' );
} elseif ( is_home() ) {
	$ra_blog_id = (int) get_option( 'page_for_posts' );
	if ( $ra_blog_id && function_exists( 'pll_get_post' ) ) {
		$ra_translated_blog = pll_get_post( $ra_blog_id, ra_current_lang() );
		if ( $ra_translated_blog && 'publish' === get_post_status( (int) $ra_translated_blog ) ) {
			$ra_blog_id = (int) $ra_translated_blog;
		}
	}
	$ra_trail[] = array(
		'label' => $ra_blog_id ? (string) get_post_field( 'post_title', $ra_blog_id ) : __( 'Câu chuyện hành trình', 'realistic-asia' ),
		'url'   => '',
	);
} elseif ( is_search() ) {
	$ra_trail[] = array( 'label' => __( 'Kết quả tìm kiếm', 'realistic-asia' ), 'url' => '' );
}
?>
<nav class="breadcrumb" aria-label="<?php esc_attr_e( 'Đường dẫn', 'realistic-asia' ); ?>">
	<div class="container">
		<ol class="breadcrumb__list">
			<?php foreach ( $ra_trail as $ra_crumb ) : ?>
				<li>
					<?php if ( $ra_crumb['url'] ) : ?>
						<a href="<?php echo esc_url( $ra_crumb['url'] ); ?>"><?php echo esc_html( $ra_crumb['label'] ); ?></a>
					<?php else : ?>
						<span aria-current="page"><?php echo esc_html( $ra_crumb['label'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</nav>
