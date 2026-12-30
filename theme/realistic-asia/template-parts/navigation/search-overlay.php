<?php
/**
 * Search overlay.
 *
 * Dialog semantics, Esc to close, focus moved into the input on open and
 * returned to the trigger on close, per the design system.
 *
 * The form submits normally, so search works with JavaScript disabled: the
 * overlay is the enhancement, not the mechanism.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );
?>
<div
	class="search-overlay"
	id="search-overlay"
	role="dialog"
	aria-modal="true"
	aria-label="<?php esc_attr_e( 'Tìm kiếm', 'realistic-asia' ); ?>"
	hidden
>
	<div class="container search-overlay__inner">
		<form class="search-overlay__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="field__label" for="search-overlay-input">
				<?php esc_html_e( 'Tìm hành trình, điểm đến hoặc cảm hứng', 'realistic-asia' ); ?>
			</label>

			<div class="search-overlay__row">
				<input
					type="search"
					id="search-overlay-input"
					name="s"
					value="<?php echo esc_attr( get_search_query() ); ?>"
					autocomplete="off"
					data-search-input
				>
				<button type="submit" class="button button--primary">
					<?php esc_html_e( 'Tìm', 'realistic-asia' ); ?>
				</button>
			</div>

			<p class="field__hint">
				<?php esc_html_e( 'Gợi ý theo nhóm: Điểm đến · Hành trình · Bài viết. Nhấn Esc để đóng.', 'realistic-asia' ); ?>
			</p>
		</form>

		<button type="button" class="search-overlay__close" data-search-close>
			<span class="screen-reader-text"><?php esc_html_e( 'Đóng tìm kiếm', 'realistic-asia' ); ?></span>
			<?php echo ra_icon( 'x', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
		</button>
	</div>
</div>
