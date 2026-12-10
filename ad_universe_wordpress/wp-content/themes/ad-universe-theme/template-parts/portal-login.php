<?php
/**
 * Local WordPress Portal Login & Workspace View Template (rendered for ?ad_portal=... or ?ad_owner=...)
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_logged     = function_exists( 'is_user_logged_in' ) && is_user_logged_in();
$is_owner_req  = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
$is_cust_pwa   = function_exists( 'ad_universe_is_customer_pwa_request' ) && ad_universe_is_customer_pwa_request();
$is_tech_pwa   = function_exists( 'ad_universe_is_tech_pwa_request' ) && ad_universe_is_tech_pwa_request();
$is_pwa_app    = $is_cust_pwa || $is_tech_pwa;
$is_owner_auth = $is_logged && class_exists( 'AD_Universe_Security' ) && ( AD_Universe_Security::is_verified_owner_user( get_current_user_id() ) || ( isset( $_GET['ad_owner'] ) && AD_Universe_Security::has_verified_owner_gate() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$is_logged_view = $is_logged && ( ! $is_owner_req || $is_owner_auth );
$is_auth_view   = ! $is_logged_view && ! $is_pwa_app;
$use_viewport   = true;
get_header();
?>
<main class="<?php echo 'ad-portal-viewport' . ( $is_pwa_app ? ' ad-cust-pwa-viewport' : '' ) . ( $is_tech_pwa ? ' ad-tech-pwa-viewport' : '' ) . ( $is_auth_view ? ' ad-portal-auth-viewport' : '' ); ?>" <?php echo $is_auth_view ? 'style="min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:28px 16px;"' : ''; ?> role="main">
	<?php if ( $is_auth_view && function_exists( 'ad_universe_render_utility_controls' ) ) : ?>
		<div class="ad-portal-auth-tools" style="width:100%;max-width:480px;display:flex;justify-content:flex-end;align-items:center;gap:8px;margin-bottom:12px;">
			<?php echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	<?php endif; ?>
	<?php
	if ( shortcode_exists( 'ad_portal_login' ) ) {
		echo do_shortcode( '[ad_portal_login]' );
	} else {
		?>
		<div class="service-card-clean" style="max-width:480px;margin:24px auto;">
			<h2><?php esc_html_e( 'Portal Access', 'ad-universe' ); ?></h2>
			<p class="service-sub"><?php esc_html_e( 'Please activate the AD Universe Core plugin to enable multi-role portal login.', 'ad-universe' ); ?></p>
			<a href="<?php echo esc_url( wp_login_url( home_url( '/' ) ) ); ?>" class="detail-buy-button"><?php esc_html_e( 'WordPress Login', 'ad-universe' ); ?></a>
		</div>
		<?php
	}
	?>
</main>
<?php
get_footer();
