<?php
/**
 * Tour filters.
 *
 * Three criteria, per the design system: destination, duration, travel style.
 * A plain GET form, so filtering works without JavaScript and every filtered
 * view has a shareable URL.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_selected_destination = isset( $_GET['diem-den'] ) ? sanitize_title( wp_unslash( $_GET['diem-den'] ) ) : '';
$ra_selected_duration    = isset( $_GET['thoi-luong'] ) ? sanitize_title( wp_unslash( $_GET['thoi-luong'] ) ) : '';
$ra_selected_style       = isset( $_GET['phong-cach'] ) ? sanitize_title( wp_unslash( $_GET['phong-cach'] ) ) : '';

$ra_has_filters = '' !== $ra_selected_destination || '' !== $ra_selected_duration || '' !== $ra_selected_style;

$ra_filter_options      = ra_get_tour_filter_options();
$ra_filter_destinations = $ra_filter_options['destinations'];
$ra_filter_durations    = $ra_filter_options['durations'];
$ra_filter_styles       = $ra_filter_options['styles'];

$ra_action = (string) ( get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/' ) );
?>
<form class="filters" method="get" action="<?php echo esc_url( $ra_action ); ?>">
	<h2 class="filters__title"><?php esc_html_e( 'Tìm hành trình', 'realistic-asia' ); ?></h2>

	<div class="filters__row">
		<p class="field">
			<label class="field__label" for="filter-destination"><?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?></label>
			<select id="filter-destination" name="diem-den">
				<option value=""><?php esc_html_e( 'Tất cả điểm đến', 'realistic-asia' ); ?></option>
				<?php foreach ( $ra_filter_destinations as $ra_option ) : ?>
					<option
						value="<?php echo esc_attr( $ra_option['slug'] ); ?>"
						<?php selected( $ra_selected_destination, $ra_option['slug'] ); ?>
					>
						<?php echo esc_html( $ra_option['title'] ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<?php if ( $ra_filter_durations ) : ?>
			<p class="field">
				<label class="field__label" for="filter-duration"><?php esc_html_e( 'Thời lượng', 'realistic-asia' ); ?></label>
				<select id="filter-duration" name="thoi-luong">
					<option value=""><?php esc_html_e( 'Mọi thời lượng', 'realistic-asia' ); ?></option>
					<?php foreach ( $ra_filter_durations as $ra_option ) : ?>
						<option value="<?php echo esc_attr( $ra_option['slug'] ); ?>" <?php selected( $ra_selected_duration, $ra_option['slug'] ); ?>>
							<?php echo esc_html( $ra_option['name'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
		<?php endif; ?>

		<?php if ( $ra_filter_styles ) : ?>
			<p class="field">
				<label class="field__label" for="filter-style"><?php esc_html_e( 'Phong cách', 'realistic-asia' ); ?></label>
				<select id="filter-style" name="phong-cach">
					<option value=""><?php esc_html_e( 'Mọi phong cách', 'realistic-asia' ); ?></option>
					<?php foreach ( $ra_filter_styles as $ra_option ) : ?>
						<option value="<?php echo esc_attr( $ra_option['slug'] ); ?>" <?php selected( $ra_selected_style, $ra_option['slug'] ); ?>>
							<?php echo esc_html( $ra_option['name'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
		<?php endif; ?>

		<p class="filters__actions">
			<button type="submit" class="button button--primary">
				<?php esc_html_e( 'Xem kết quả', 'realistic-asia' ); ?>
			</button>

			<?php // Clearing filters must always be available, per the design system. ?>
			<?php if ( $ra_has_filters ) : ?>
				<a class="button button--ghost" href="<?php echo esc_url( $ra_action ); ?>">
					<?php esc_html_e( 'Xóa bộ lọc', 'realistic-asia' ); ?>
				</a>
			<?php endif; ?>
		</p>
	</div>
</form>
