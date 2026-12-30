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

$ra_filter_destinations = get_posts(
	array(
		'post_type'          => 'ra_destination',
		'posts_per_page'     => -1,
		'post_status'        => 'publish',
		'orderby'            => 'title',
		'order'              => 'ASC',
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);

$ra_filter_durations = get_terms(
	array( 'taxonomy' => 'ra_duration', 'hide_empty' => true, 'lang' => '' )
);

$ra_filter_styles = get_terms(
	array( 'taxonomy' => 'ra_travel_style', 'hide_empty' => true, 'lang' => '' )
);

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
						value="<?php echo esc_attr( $ra_option->post_name ); ?>"
						<?php selected( $ra_selected_destination, $ra_option->post_name ); ?>
					>
						<?php echo esc_html( get_the_title( $ra_option ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<?php if ( $ra_filter_durations && ! is_wp_error( $ra_filter_durations ) ) : ?>
			<p class="field">
				<label class="field__label" for="filter-duration"><?php esc_html_e( 'Thời lượng', 'realistic-asia' ); ?></label>
				<select id="filter-duration" name="thoi-luong">
					<option value=""><?php esc_html_e( 'Mọi thời lượng', 'realistic-asia' ); ?></option>
					<?php foreach ( $ra_filter_durations as $ra_option ) : ?>
						<option value="<?php echo esc_attr( $ra_option->slug ); ?>" <?php selected( $ra_selected_duration, $ra_option->slug ); ?>>
							<?php echo esc_html( $ra_option->name ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</p>
		<?php endif; ?>

		<?php if ( $ra_filter_styles && ! is_wp_error( $ra_filter_styles ) ) : ?>
			<p class="field">
				<label class="field__label" for="filter-style"><?php esc_html_e( 'Phong cách', 'realistic-asia' ); ?></label>
				<select id="filter-style" name="phong-cach">
					<option value=""><?php esc_html_e( 'Mọi phong cách', 'realistic-asia' ); ?></option>
					<?php foreach ( $ra_filter_styles as $ra_option ) : ?>
						<option value="<?php echo esc_attr( $ra_option->slug ); ?>" <?php selected( $ra_selected_style, $ra_option->slug ); ?>>
							<?php echo esc_html( $ra_option->name ); ?>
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
