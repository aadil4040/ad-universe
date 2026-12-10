<?php
/**
 * 404 Not Found Template
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main class="app-viewport" role="main">
	<div class="ad-white-card ad-404-card">
		<div class="ad-404-code">404</div>
		<h1><?php esc_html_e( 'Page Not Found', 'ad-universe' ); ?></h1>
		<p><?php esc_html_e( 'The page you requested could not be located. Jump back to our RO store or book a doorstep technician in Vadodara.', 'ad-universe' ); ?></p>
		<div class="ad-hero-cta-row centered">
			<a href="<?php echo esc_url( ad_universe_get_shop_url() ); ?>" class="detail-buy-button compact-pill"><?php esc_html_e( 'Browse Shop', 'ad-universe' ); ?></a>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="detail-buy-button secondary-pill compact-pill"><?php esc_html_e( 'Back to Home', 'ad-universe' ); ?></a>
		</div>
	</div>
</main>
<?php
get_footer();
