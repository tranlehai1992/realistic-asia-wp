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

$ra_trail = array(
	array(
		'label' => __( 'Trang chủ', 'realistic-asia' ),
		'url'   => home_url( '/' ),
	),
);

if ( is_singular() ) {
	$ra_type = get_post_type_object( get_post_type() );

	if ( $ra_type && $ra_type->has_archive ) {
		$ra_archive = get_post_type_archive_link( get_post_type() );

		if ( $ra_archive ) {
			$ra_trail[] = array(
				'label' => $ra_type->labels->name,
				'url'   => $ra_archive,
			);
		}
	}

	$ra_trail[] = array( 'label' => get_the_title(), 'url' => '' );
} elseif ( is_post_type_archive() ) {
	$ra_trail[] = array( 'label' => post_type_archive_title( '', false ), 'url' => '' );
} elseif ( is_tax() || is_category() ) {
	$ra_term = get_queried_object();
	$ra_trail[] = array( 'label' => $ra_term->name ?? '', 'url' => '' );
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
