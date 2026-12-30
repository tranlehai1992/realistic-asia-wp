<?php
/**
 * Enquiry form.
 *
 * The primary conversion. Rendered by the theme so the fields, labels, and
 * error states match the design system; a form plugin can take over delivery
 * later without changing the markup contract.
 *
 * Every field has a real label. Borders use border-strong, since the plain
 * border token fails WCAG 1.4.11 for interface components.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_tour_title = is_singular( 'ra_tour' ) ? get_the_title() : '';
?>
<form class="enquiry-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
	<?php wp_nonce_field( 'ra_enquiry', 'ra_enquiry_nonce' ); ?>
	<input type="hidden" name="action" value="ra_enquiry">

	<?php if ( $ra_tour_title ) : ?>
		<input type="hidden" name="ra_tour" value="<?php echo esc_attr( $ra_tour_title ); ?>">
	<?php endif; ?>

	<p class="field field--hp" aria-hidden="true">
		<label for="ra-website"><?php esc_html_e( 'Trang web', 'realistic-asia' ); ?></label>
		<input type="text" id="ra-website" name="ra_website" value="" tabindex="-1" autocomplete="off">
	</p>

	<div class="grid grid--2">
		<p class="field">
			<label class="field__label" for="ra-name">
				<?php esc_html_e( 'Họ và tên', 'realistic-asia' ); ?>
				<span class="field__required" aria-hidden="true">*</span>
			</label>
			<input type="text" id="ra-name" name="ra_name" required autocomplete="name">
		</p>

		<p class="field">
			<label class="field__label" for="ra-email">
				<?php esc_html_e( 'Email', 'realistic-asia' ); ?>
				<span class="field__required" aria-hidden="true">*</span>
			</label>
			<input type="email" id="ra-email" name="ra_email" required autocomplete="email">
		</p>

		<p class="field">
			<label class="field__label" for="ra-phone"><?php esc_html_e( 'Số điện thoại', 'realistic-asia' ); ?></label>
			<input type="tel" id="ra-phone" name="ra_phone" autocomplete="tel">
			<span class="field__hint"><?php esc_html_e( 'Kèm mã quốc gia nếu bạn ở nước ngoài.', 'realistic-asia' ); ?></span>
		</p>

		<p class="field">
			<label class="field__label" for="ra-travellers"><?php esc_html_e( 'Số người tham gia dự kiến', 'realistic-asia' ); ?></label>
			<input type="number" id="ra-travellers" name="ra_travellers" min="1" max="60">
		</p>

		<p class="field">
			<label class="field__label" for="ra-start"><?php esc_html_e( 'Ngày khởi hành dự kiến', 'realistic-asia' ); ?></label>
			<input type="date" id="ra-start" name="ra_start">
		</p>

		<p class="field">
			<label class="field__label" for="ra-duration"><?php esc_html_e( 'Số ngày dự kiến', 'realistic-asia' ); ?></label>
			<input type="number" id="ra-duration" name="ra_duration" min="1" max="90">
		</p>
	</div>

	<p class="field">
		<label class="field__label" for="ra-message">
			<?php esc_html_e( 'Bạn hình dung chuyến đi thế nào?', 'realistic-asia' ); ?>
		</label>
		<textarea id="ra-message" name="ra_message" rows="6"></textarea>
		<span class="field__hint">
			<?php esc_html_e( 'Những nơi bạn muốn đến, nhịp đi bạn thích, hoặc bất cứ điều gì quan trọng với bạn.', 'realistic-asia' ); ?>
		</span>
	</p>

	<p>
		<button type="submit" class="button button--primary">
			<?php esc_html_e( 'Gửi yêu cầu tư vấn', 'realistic-asia' ); ?>
		</button>
	</p>

	<p class="field__hint">
		<?php esc_html_e( 'Chúng tôi chỉ dùng thông tin này để tư vấn hành trình cho bạn.', 'realistic-asia' ); ?>
	</p>
</form>
