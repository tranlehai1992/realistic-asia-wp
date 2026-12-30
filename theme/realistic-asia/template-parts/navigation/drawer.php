<?php
/**
 * Mobile navigation drawer.
 *
 * Accordion rather than a mega menu on small screens, per the navigation state
 * table. Background scroll locks while open and focus returns to the trigger
 * on close; both are handled in assets/src/js/theme.js.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

$ra_nav                 = ra_get_nav_data();
$ra_drawer_destinations = $ra_nav['destinations'];
$ra_drawer_tours        = $ra_nav['tour_archive'];
?>
<div class="drawer-backdrop" data-drawer-backdrop hidden></div>

<div
	class="drawer"
	id="nav-drawer"
	role="dialog"
	aria-modal="true"
	aria-label="<?php esc_attr_e( 'Menu', 'realistic-asia' ); ?>"
	hidden
>
	<div class="drawer__head">
		<span class="drawer__title"><?php esc_html_e( 'Menu', 'realistic-asia' ); ?></span>
		<button type="button" class="drawer__close" data-drawer-close>
			<span class="screen-reader-text"><?php esc_html_e( 'Đóng menu', 'realistic-asia' ); ?></span>
			<?php echo ra_icon( 'x', 'ra-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG helper. ?>
		</button>
	</div>

	<nav class="drawer__nav" aria-label="<?php esc_attr_e( 'Điều hướng', 'realistic-asia' ); ?>">
		<?php if ( $ra_drawer_destinations ) : ?>
			<div class="drawer__section">
				<button
					type="button"
					class="drawer__accordion"
					aria-expanded="false"
					aria-controls="drawer-destinations"
				>
					<?php esc_html_e( 'Điểm đến', 'realistic-asia' ); ?>
					<span class="drawer__chevron" aria-hidden="true"></span>
				</button>
				<ul class="drawer__list" id="drawer-destinations" hidden>
					<?php foreach ( $ra_drawer_destinations as $ra_item ) : ?>
						<li>
							<a href="<?php echo esc_url( $ra_item['url'] ); ?>">
								<?php echo esc_html( $ra_item['title'] ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<ul class="drawer__list drawer__list--flat">
			<?php if ( $ra_drawer_tours ) : ?>
				<li>
					<a href="<?php echo esc_url( $ra_drawer_tours ); ?>"<?php echo is_post_type_archive( 'ra_tour' ) ? ' aria-current="page"' : ''; ?>>
						<?php esc_html_e( 'Hành trình', 'realistic-asia' ); ?>
					</a>
				</li>
			<?php endif; ?>

			<?php if ( ! empty( $ra_nav['experience_archive'] ) ) : ?>
				<li>
					<a href="<?php echo esc_url( $ra_nav['experience_archive'] ); ?>"<?php echo is_post_type_archive( 'ra_experience' ) ? ' aria-current="page"' : ''; ?>>
						<?php esc_html_e( 'Trải nghiệm', 'realistic-asia' ); ?>
					</a>
				</li>
			<?php endif; ?>

			<?php if ( ! empty( $ra_nav['responsible_url'] ) ) : ?>
				<li>
					<a href="<?php echo esc_url( $ra_nav['responsible_url'] ); ?>">
						<?php esc_html_e( 'Du lịch có trách nhiệm', 'realistic-asia' ); ?>
					</a>
				</li>
			<?php endif; ?>

			<?php if ( $ra_nav['stories_id'] ) : ?>
				<li>
					<a href="<?php echo esc_url( $ra_nav['stories_url'] ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $ra_nav['stories_title'] ); ?>
					</a>
				</li>
			<?php endif; ?>

			<?php if ( $ra_nav['about_id'] ) : ?>
				<li>
					<a href="<?php echo esc_url( $ra_nav['about_url'] ); ?>"<?php echo is_page( $ra_nav['about_id'] ) ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( $ra_nav['about_title'] ); ?>
					</a>
				</li>
			<?php endif; ?>
		</ul>
	</nav>

	<div class="drawer__foot">
		<?php if ( $ra_nav['contact_id'] ) : ?>
			<a class="button button--primary button--block" href="<?php echo esc_url( $ra_nav['contact_url'] ); ?>">
				<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
			</a>
		<?php endif; ?>

		<?php // The switcher sits at the end of the drawer, per the design system. ?>
		<?php get_template_part( 'template-parts/navigation/language-switcher' ); ?>
	</div>
</div>
