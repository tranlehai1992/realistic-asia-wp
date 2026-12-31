<?php
/**
 * Shared 4-tab sub-navigation bar for the About Us / Company section
 * (Our Story | Our Team | How We Work | Get in Touch), matching realisticasia.com.
 *
 * @package RealisticAsia
 *
 * @var array<string,mixed> $args {
 *     @type string $active story|team|how|contact
 * }
 */

declare( strict_types = 1 );

$ra_active  = (string) ( $args['active'] ?? 'story' );
$ra_about   = ra_get_page_url( 'gioi-thieu', '/gioi-thieu/' );
$ra_team    = ra_get_page_url( 'doi-ngu', '' );
$ra_how     = ra_get_page_url( 'cach-lam-viec', '' );
$ra_contact = ra_get_page_url( 'lien-he', '/lien-he/' );
if ( '' === $ra_team || home_url( '/' ) === $ra_team ) {
	$ra_team = $ra_about . '#team';
}
if ( '' === $ra_how || home_url( '/' ) === $ra_how ) {
	$ra_how = $ra_about . '#how-we-work';
}

$ra_tabs = array(
	'story'   => array( __( 'Câu chuyện', 'realistic-asia' ), $ra_about ),
	'team'    => array( __( 'Đội ngũ của chúng tôi', 'realistic-asia' ), $ra_team ),
	'how'     => array( __( 'Cách chúng tôi làm việc', 'realistic-asia' ), $ra_how ),
	'contact' => array( __( 'Liên hệ tư vấn', 'realistic-asia' ), $ra_contact ),
);
?>
<nav class="subnav-tabs" aria-label="<?php esc_attr_e( 'Về Realistic Asia', 'realistic-asia' ); ?>">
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
