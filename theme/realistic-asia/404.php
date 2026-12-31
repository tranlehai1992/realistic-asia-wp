<?php
/**
 * Not found (404) upgraded to the architectural editorial style.
 *
 * @package RealisticAsia
 */

declare( strict_types = 1 );

get_header();

$ra_home  = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
$ra_tours = get_post_type_archive_link( 'ra_tour' ) ?: home_url( '/hanh-trinh/' );
?>
<main id="main" class="site-main" tabindex="-1">
	<section class="page-hero page-hero--editorial band--pat-arches" style="padding-block:clamp(5rem,8vw,8rem);">
		<div class="container">
			<p class="eyebrow eyebrow--gold-ink">404</p>
			<h1 class="page-hero__title"><?php esc_html_e( 'Không tìm thấy trang này', 'realistic-asia' ); ?></h1>
			<p class="page-hero__lead">
				<?php esc_html_e( 'Trang bạn tìm có thể đã được chuyển hoặc không còn tồn tại.', 'realistic-asia' ); ?>
			</p>
			<div class="cta-dark-band__actions" style="margin-top:2rem;">
				<a class="button button--gold" href="<?php echo esc_url( $ra_home ); ?>">
					<?php esc_html_e( 'Về trang chủ', 'realistic-asia' ); ?>
				</a>
				<a class="button button--secondary" href="<?php echo esc_url( $ra_tours ); ?>">
					<?php esc_html_e( 'Xem hành trình', 'realistic-asia' ); ?>
				</a>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
