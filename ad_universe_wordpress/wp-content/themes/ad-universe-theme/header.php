<?php
/**
 * AD Universe Header — Left-Side Navigation Rail Shell (Zero Top Menu Bar)
 * Matches 0.10.0 left-rail architecture in AD Universe #20374e colors.
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ad_settings    = ad_universe_get_settings();
$cart_count     = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
$is_owner_req   = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
$is_cust_pwa    = function_exists( 'ad_universe_is_customer_pwa_request' ) && ad_universe_is_customer_pwa_request();
$is_tech_pwa    = function_exists( 'ad_universe_is_tech_pwa_request' ) && ad_universe_is_tech_pwa_request();
$is_pwa_app     = $is_cust_pwa || $is_tech_pwa;
$is_portal      = $is_owner_req || isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ) || $is_pwa_app; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$is_logged      = function_exists( 'is_user_logged_in' ) && is_user_logged_in();
$is_verified_ow = $is_logged && class_exists( 'AD_Universe_Security' ) && ( AD_Universe_Security::is_verified_owner_user( get_current_user_id() ) || ( isset( $_GET['ad_owner'] ) && AD_Universe_Security::has_verified_owner_gate() ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$minimal_shell  = $is_portal || $is_owner_req || $is_pwa_app;
$curr_label     = isset( $_GET['ad_store'] ) ? __( 'Online Store & Service', 'ad-universe' ) : ( $is_portal ? __( 'Workspace', 'ad-universe' ) : ( function_exists( 'get_the_title' ) ? get_the_title() : 'AD Universe' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
	<meta name="theme-color" content="<?php echo $is_pwa_app ? '#b55132' : '#fbfaf9'; ?>">
	<script>(function(){try{var t=localStorage.getItem('ad_theme');document.documentElement.setAttribute('data-theme',t==='dark'?'dark':'light');}catch(e){}})();</script>
	<?php if ( $is_tech_pwa ) : ?>
		<meta name="apple-mobile-web-app-capable" content="yes">
		<meta name="mobile-web-app-capable" content="yes">
		<meta name="apple-mobile-web-app-status-bar-style" content="default">
		<meta name="apple-mobile-web-app-title" content="AD Field">
		<link rel="manifest" href="<?php echo esc_url( add_query_arg( 'ad_pwa', 'tech-manifest', home_url( '/' ) ) ); ?>">
		<link rel="apple-touch-icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/pwa/tech-icon-192.png' ); ?>">
		<link rel="icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/pwa/tech-icon-192.png' ); ?>" type="image/png">
	<?php elseif ( $is_cust_pwa ) : ?>
		<meta name="apple-mobile-web-app-capable" content="yes">
		<meta name="mobile-web-app-capable" content="yes">
		<meta name="apple-mobile-web-app-status-bar-style" content="default">
		<meta name="apple-mobile-web-app-title" content="AD Care">
		<link rel="manifest" href="<?php echo esc_url( add_query_arg( 'ad_pwa', 'customer-manifest', home_url( '/' ) ) ); ?>">
		<link rel="apple-touch-icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/pwa/customer-icon-192.png' ); ?>">
		<link rel="icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/pwa/customer-icon-192.png' ); ?>" type="image/png">
	<?php else : ?>
		<link rel="icon" href="<?php echo esc_url( ad_universe_asset_url( 'img/favicon.png' ) ); ?>" type="image/png">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'public-site' . ( $is_pwa_app ? ' ad-app-only-mode' : ' ad-left-rail-body' ) . ( $is_portal ? '' : ' ad-home-landing' ) . ( $is_cust_pwa ? ' ad-customer-pwa-body' : '' ) . ( $is_tech_pwa ? ' ad-customer-pwa-body ad-tech-pwa-body' : '' ) . ( $is_pwa_app && isset( $_GET['ad_app'] ) ? ' ad-app-webview' : '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>>
<?php wp_body_open(); ?>

<?php if ( $minimal_shell ) : ?>
	<div class="ad-portal-outer">
<?php else : ?>
<div class="pub-shell">
	<?php get_template_part( 'template-parts/left-rail-shell' ); ?>
	<div class="pub-frame">
		<header class="pub-bar" role="banner">
			<div class="pub-bar-path">
				<button type="button" class="pub-menu" onclick="ADUniverseUI.toggleLeftRail()" aria-label="<?php esc_attr_e( 'Open navigation', 'ad-universe' ); ?>">
					<i class="fa-solid fa-bars" aria-hidden="true"></i>
				</button>
				<span class="pub-bar-product">
					<span class="ad-office-mark has-logo is-sm"><img class="ad-office-logo-img" src="<?php echo esc_url( ad_universe_asset_url( 'img/company-logo.png' ) ); ?>" width="24" height="17" alt=""></span>
					<span>AD Universe</span>
				</span>
				<span class="pub-path-slash" aria-hidden="true">/</span>
				<span class="pub-bar-current"><?php echo esc_html( $curr_label ?: 'AD Sales & Service' ); ?></span>
			</div>

			<div class="ad-crm-topsearch">
				<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
				<input type="search" placeholder="<?php esc_attr_e( 'Search customers, tickets, modules...', 'ad-universe' ); ?>" oninput="window.adGlobalTopSearch && adGlobalTopSearch(this.value)">
			</div>

			<div class="ad-topbar-controls" style="flex:none;">
				<?php echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $ad_settings['helpline'] ) ); ?>" class="icon-circle-btn" title="<?php esc_attr_e( 'Call Helpline', 'ad-universe' ); ?>" aria-label="<?php esc_attr_e( 'Call Helpline', 'ad-universe' ); ?>">
					<i class="fa-solid fa-phone" aria-hidden="true"></i>
				</a>
				<button type="button" class="pub-top-sign" onclick="ADUniverseUI.openLoginModal('customer')">
					<i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Sign in', 'ad-universe' ); ?></span>
				</button>
			</div>
		</header>
<?php endif; ?>
