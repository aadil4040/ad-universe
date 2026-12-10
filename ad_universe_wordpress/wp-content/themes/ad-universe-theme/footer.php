<?php
/**
 * AD Universe Wireframe Footer (3-Column: Logo Left | Links Middle | Map + Address Right)
 * Zero Exposed Owner Links.
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ad_settings   = ad_universe_get_settings();
$home_url      = home_url( '/' );
$is_owner_req  = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
$is_cust_pwa   = function_exists( 'ad_universe_is_customer_pwa_request' ) && ad_universe_is_customer_pwa_request();
$is_tech_pwa   = function_exists( 'ad_universe_is_tech_pwa_request' ) && ad_universe_is_tech_pwa_request();
$is_pwa_app    = $is_cust_pwa || $is_tech_pwa;
$is_portal     = $is_owner_req || isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ) || $is_pwa_app; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$is_logged     = function_exists( 'is_user_logged_in' ) && is_user_logged_in();
$minimal_shell = $is_portal || $is_owner_req || $is_pwa_app;
?>

<?php if ( $minimal_shell ) : ?>
	</div>
<?php else : ?>
		<footer class="ad-wire-footer" role="contentinfo">
			<div class="ad-wire-foot-brand">
				<span class="ad-office-mark has-logo is-lg"><img class="ad-office-logo-img" src="<?php echo esc_url( ad_universe_asset_url( 'img/company-logo.png' ) ); ?>" width="44" height="32" alt="AD Universe"></span>
				<strong>AD Universe</strong>
				<span><?php echo esc_html( $ad_settings['helpline'] ); ?></span>
			</div>
			<div class="ad-wire-foot-links">
				<div>
					<a href="<?php echo esc_url( $home_url ); ?>"><?php esc_html_e( 'Overview', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'features', $home_url ) ); ?>"><?php esc_html_e( 'Features', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'pricing', $home_url ) ); ?>"><?php esc_html_e( 'Pricing & Plans', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'guide', $home_url ) ); ?>"><?php esc_html_e( 'Workspace guide', 'ad-universe' ); ?></a>
				</div>
				<div>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'register', $home_url ) ); ?>"><?php esc_html_e( 'Request a free trial', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( array( 'ad_page' => 'register', 'type' => 'reseller' ), $home_url ) ); ?>"><?php esc_html_e( 'Become a reseller', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'service', $home_url ) ); ?>"><?php esc_html_e( 'Doorstep Service', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'contact', $home_url ) ); ?>"><?php esc_html_e( 'Contact the team', 'ad-universe' ); ?></a>
				</div>
			</div>
			<div class="ad-wire-foot-map">
				<div class="ad-wire-map-box">
					<i class="fa-solid fa-location-dot" aria-hidden="true"></i>
					<div>
						<strong><?php esc_html_e( 'AD Sales & Service Hub', 'ad-universe' ); ?></strong>
						<span><?php esc_html_e( 'Alkapuri & Gotri Road, Vadodara, Gujarat 390021', 'ad-universe' ); ?></span>
					</div>
				</div>
				<a class="ad-wire-map-link" href="https://maps.google.com/?q=Vadodara,Gujarat" target="_blank" rel="noopener noreferrer">
					<i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> <?php esc_html_e( 'Open Map & Directions', 'ad-universe' ); ?>
				</a>
			</div>
		</footer>
	</div>
</div>
<?php endif; ?>

<?php if ( ! $minimal_shell ) : ?>
	<?php get_template_part( 'template-parts/modals' ); ?>
<?php else : ?>
	<div class="clean-toast-box" id="toastContainer" aria-live="polite"></div>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
