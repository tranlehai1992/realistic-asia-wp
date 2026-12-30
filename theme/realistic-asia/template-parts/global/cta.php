<?php
/**
 * CTA band.
 *
 * Parameterised, not a hard-coded button. v1.0 passes one action; v2.0 can
 * pass a reserve action alongside it without editing any template.
 * See the 2026-09-02 version plan in docs/decisions.md.
 *
 * @package RealisticAsia
 *
 * @var array<string,mixed> $args {
 *     @type string $title
 *     @type string $text
 *     @type string $variant  band|inline
 *     @type array  $actions  Ordered; the first is primary. Max two shown.
 * }
 */

declare( strict_types = 1 );

$ra_title   = $args['title'] ?? __( 'Bắt đầu hành trình của riêng bạn', 'realistic-asia' );
$ra_text    = $args['text'] ?? __( 'Chia sẻ mong muốn của bạn, chuyên gia địa phương sẽ thiết kế lịch trình phù hợp.', 'realistic-asia' );
$ra_variant = $args['variant'] ?? 'band';

$ra_actions = $args['actions'] ?? array(
	array(
		'label'   => __( 'Thiết kế hành trình', 'realistic-asia' ),
		'url'     => ra_get_page_url( 'lien-he', '/lien-he/' ),
		'variant' => 'primary',
	),
);

// Never more than two. A third action signals an information architecture
// problem, per the design system.
$ra_actions = array_slice( $ra_actions, 0, 2 );
?>
<div class="cta cta--<?php echo esc_attr( $ra_variant ); ?>">
	<h2 class="cta__title"><?php echo esc_html( $ra_title ); ?></h2>

	<?php if ( $ra_text ) : ?>
		<p class="cta__text"><?php echo esc_html( $ra_text ); ?></p>
	<?php endif; ?>

	<div class="cta__actions">
		<?php foreach ( $ra_actions as $ra_index => $ra_action ) : ?>
			<a
				class="button button--<?php echo esc_attr( $ra_action['variant'] ?? ( 0 === $ra_index ? 'primary' : 'on-dark' ) ); ?>"
				href="<?php echo esc_url( $ra_action['url'] ); ?>"
			>
				<?php echo esc_html( $ra_action['label'] ); ?>
			</a>
		<?php endforeach; ?>
	</div>
</div>
