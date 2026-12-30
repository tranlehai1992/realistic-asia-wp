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

$ra_drawer_destinations = get_posts(
	array(
		'post_type'          => 'ra_destination',
		'posts_per_page'     => 12,
		'post_status'        => 'publish',
		'orderby'            => 'title',
		'order'              => 'ASC',
		'lang'               => '',
		'ra_untranslated_ok' => true,
	)
);

$ra_drawer_tours   = get_post_type_archive_link( 'ra_tour' );
$ra_drawer_stories = (int) get_option( 'page_for_posts' );
$ra_drawer_about   = ra_find_page( 'gioi-thieu' );
$ra_drawer_contact = ra_find_page( 'lien-he' );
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
			<span aria-hidden="true">×</span>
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
							<a href="<?php echo esc_url( (string) get_permalink( $ra_item ) ); ?>">
								<?php echo esc_html( get_the_title( $ra_item ) ); ?>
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

			<?php if ( $ra_drawer_stories ) : ?>
				<li>
					<a href="<?php echo esc_url( (string) get_permalink( $ra_drawer_stories ) ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( (string) get_post_field( 'post_title', $ra_drawer_stories ) ); ?>
					</a>
				</li>
			<?php endif; ?>

			<?php if ( $ra_drawer_about ) : ?>
				<li>
					<a href="<?php echo esc_url( (string) get_permalink( $ra_drawer_about ) ); ?>"<?php echo is_page( $ra_drawer_about ) ? ' aria-current="page"' : ''; ?>>
						<?php echo esc_html( (string) get_post_field( 'post_title', $ra_drawer_about ) ); ?>
					</a>
				</li>
			<?php endif; ?>
		</ul>
	</nav>

	<div class="drawer__foot">
		<?php if ( $ra_drawer_contact ) : ?>
			<a class="button button--primary button--block" href="<?php echo esc_url( (string) get_permalink( $ra_drawer_contact ) ); ?>">
				<?php esc_html_e( 'Thiết kế hành trình', 'realistic-asia' ); ?>
			</a>
		<?php endif; ?>

		<?php // The switcher sits at the end of the drawer, per the design system. ?>
		<?php get_template_part( 'template-parts/navigation/language-switcher' ); ?>
	</div>
</div>
