<?php
/**
 * Shared 5-tab sub-navigation bar for the Responsible Travel section
 * (Our Approach | Experiences | Tours | Accommodations | Projects),
 * matching realisticasia.com/responsible and /our-project.
 *
 * @package RealisticAsia
 *
 * @var array<string,mixed> $args {
 *     @type string $active approach|experiences|tours|accommodations|projects
 * }
 */

declare( strict_types = 1 );

$ra_active          = (string) ( $args['active'] ?? 'approach' );
$ra_nav             = ra_get_nav_data();
$ra_responsible_url = $ra_nav['responsible_url'] ?: ra_get_page_url( 'du-lich-co-trach-nhiem', '/du-lich-co-trach-nhiem/' );
$ra_exp_url         = $ra_nav['experience_archive'] ?: home_url( '/trai-nghiem/' );
$ra_proj_url        = $ra_nav['project_archive'] ?: home_url( '/du-an-cong-dong/' );
$ra_style_url       = $ra_nav['tour_archive'] ?: home_url( '/hanh-trinh/' );
foreach ( $ra_nav['styles'] as $ra_st ) {
	if ( 'sustainable-tours' === (string) $ra_st['slug'] ) {
		$ra_style_url = (string) $ra_st['url'];
		break;
	}
}
$ra_tabs = array(
	'approach'       => array( __( 'Cách tiếp cận', 'realistic-asia' ), $ra_responsible_url ),
	'experiences'    => array( __( 'Trải nghiệm', 'realistic-asia' ), $ra_exp_url ),
	'tours'          => array( __( 'Hành trình bền vững', 'realistic-asia' ), $ra_style_url ),
	'accommodations' => array( __( 'Lưu trú bền vững', 'realistic-asia' ), $ra_responsible_url . '#accommodations' ),
	'projects'       => array( __( 'Dự án', 'realistic-asia' ), $ra_proj_url ),
);
?>
<nav class="subnav-tabs" aria-label="<?php esc_attr_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?>">
	<div class="container subnav-tabs__inner">
		<?php foreach ( $ra_tabs as $ra_key => $ra_tab ) : ?>
			<a
				href="<?php echo esc_url( $ra_tab[1] ); ?>"
				<?php echo $ra_active === $ra_key ? 'class="is-active" aria-current="page"' : ''; ?>
			>
				<?php echo esc_html( $ra_tab[0] ); ?>
			</a>
		<?php endforeach; ?>
	</div>
</nav>
