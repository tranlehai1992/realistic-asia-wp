<?php
/**
 * Language switcher.
 *
 * The design system requires hiding links to unpublished translations, so a
 * reader is never sent to a draft or a 404.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

if ( ! function_exists( 'pll_the_languages' ) ) {
	return;
}

$ra_languages = pll_the_languages(
	array(
		'raw'                    => 1,
		'hide_if_no_translation' => 1,
		'display_names_as'       => 'slug',
	)
);

if ( ! is_array( $ra_languages ) || count( $ra_languages ) < 2 ) {
	return;
}
?>
<div class="lang-switcher">
	<span class="screen-reader-text"><?php esc_html_e( 'Chọn ngôn ngữ', 'realistic-asia' ); ?></span>
	<ul class="lang-switcher__list">
		<?php foreach ( $ra_languages as $ra_language ) : ?>
			<li>
				<?php if ( ! empty( $ra_language['current_lang'] ) ) : ?>
					<span class="lang-switcher__current" aria-current="true" lang="<?php echo esc_attr( $ra_language['slug'] ); ?>">
						<?php echo esc_html( strtoupper( $ra_language['slug'] ) ); ?>
					</span>
				<?php else : ?>
					<a
						href="<?php echo esc_url( $ra_language['url'] ); ?>"
						lang="<?php echo esc_attr( $ra_language['slug'] ); ?>"
						hreflang="<?php echo esc_attr( $ra_language['locale'] ?? $ra_language['slug'] ); ?>"
					>
						<?php echo esc_html( strtoupper( $ra_language['slug'] ) ); ?>
					</a>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
