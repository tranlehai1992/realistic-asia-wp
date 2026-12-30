<?php
/**
 * FAQ accordion.
 *
 * Panels render open; the script collapses them. Without JavaScript every
 * answer stays readable.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_faqs = ra_get_group( 'ra_faq' );

if ( ! $ra_faqs ) {
	return;
}
?>
<section class="section faq-section">
	<div class="container">
		<h2><?php esc_html_e( 'Câu hỏi thường gặp', 'realistic-asia' ); ?></h2>

		<div class="faq">
			<?php foreach ( $ra_faqs as $ra_index => $ra_faq ) : ?>
				<?php
				$ra_panel_id = 'faq-panel-' . (int) $ra_index;
				$ra_button_id = 'faq-trigger-' . (int) $ra_index;
				?>
				<div class="faq__item">
					<h3>
						<button
							class="faq__trigger"
							id="<?php echo esc_attr( $ra_button_id ); ?>"
							type="button"
							aria-controls="<?php echo esc_attr( $ra_panel_id ); ?>"
						>
							<span><?php echo esc_html( $ra_faq['question'] ?? '' ); ?></span>
							<span class="faq__icon" aria-hidden="true">+</span>
						</button>
					</h3>
					<div
						class="faq__panel prose"
						id="<?php echo esc_attr( $ra_panel_id ); ?>"
						role="region"
						aria-labelledby="<?php echo esc_attr( $ra_button_id ); ?>"
					>
						<?php echo wp_kses_post( $ra_faq['answer'] ?? '' ); ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
