<?php
/**
 * Shared Left-Side Navigation Rail for AD Universe Public Home, Subpages & Storefront
 * Enforces Left-Side Menu ONLY (no top horizontal menu bar) and #20374e AD Universe theme.
 * Never outputs any Owner/Platform portal URL.
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ad_settings = ad_universe_get_settings();
$shop_url    = ad_universe_get_shop_url();
$home_url    = home_url( '/' );
$curr_page   = isset( $_GET['ad_page'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$is_store    = isset( $_GET['ad_store'] ) || ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_woocommerce' ) && is_woocommerce() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$is_portal   = ( function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request() ) || isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$active_nav  = $is_store ? 'store' : ( $curr_page ?: 'overview' );
?>
<aside class="pub-rail" id="adPublicRail" aria-label="<?php esc_attr_e( 'Site navigation', 'ad-universe' ); ?>">
	<div class="pub-rail-top">
		<a class="pub-brand" href="<?php echo esc_url( $home_url ); ?>" aria-label="<?php esc_attr_e( 'AD Universe home', 'ad-universe' ); ?>">
			<span class="ad-office-mark has-logo"><img class="ad-office-logo-img" src="<?php echo esc_url( ad_universe_asset_url( 'img/company-logo.png' ) ); ?>" width="28" height="20" alt="AD Universe"></span>
			<span class="pub-nav-label">AD Universe</span>
		</a>
		<button type="button" class="pub-rail-close" onclick="ADUniverseUI.toggleLeftRail(false)" aria-label="<?php esc_attr_e( 'Close navigation', 'ad-universe' ); ?>">
			<i class="fa-solid fa-xmark" aria-hidden="true"></i>
		</button>
	</div>

	<p class="pub-nav-caption"><?php esc_html_e( 'Product & Store', 'ad-universe' ); ?></p>
	<nav class="pub-nav" aria-label="<?php esc_attr_e( 'Product navigation', 'ad-universe' ); ?>">
		<a href="<?php echo esc_url( $home_url ); ?>" <?php echo 'overview' === $active_nav && ! $is_portal ? 'aria-current="page"' : ''; ?>>
			<span class="pub-icon"><i class="fa-solid fa-house" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Overview', 'ad-universe' ); ?></span>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'features', $home_url ) ); ?>" <?php echo 'features' === $active_nav ? 'aria-current="page"' : ''; ?>>
			<span class="pub-icon"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Features', 'ad-universe' ); ?></span>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'pricing', $home_url ) ); ?>" <?php echo 'pricing' === $active_nav ? 'aria-current="page"' : ''; ?>>
			<span class="pub-icon"><i class="fa-solid fa-tag" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Pricing & Plans', 'ad-universe' ); ?></span>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'service', $home_url ) ); ?>" <?php echo 'service' === $active_nav ? 'aria-current="page"' : ''; ?>>
			<span class="pub-icon"><i class="fa-solid fa-wrench" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Doorstep Service', 'ad-universe' ); ?></span>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'guide', $home_url ) ); ?>" <?php echo 'guide' === $active_nav ? 'aria-current="page"' : ''; ?>>
			<span class="pub-icon"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Workspace guide', 'ad-universe' ); ?></span>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'contact', $home_url ) ); ?>" <?php echo 'contact' === $active_nav ? 'aria-current="page"' : ''; ?>>
			<span class="pub-icon"><i class="fa-solid fa-envelope" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Contact', 'ad-universe' ); ?></span>
		</a>
	</nav>

	<p class="pub-nav-caption" style="margin-top:8px;"><?php esc_html_e( 'Workspaces', 'ad-universe' ); ?></p>
	<nav class="pub-nav" aria-label="<?php esc_attr_e( 'Portal sign in', 'ad-universe' ); ?>">
		<button type="button" class="pub-nav-btn" onclick="ADUniverseUI.openLoginModal('customer')">
			<span class="pub-icon"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Customer Portal', 'ad-universe' ); ?></span>
		</button>
		<button type="button" class="pub-nav-btn" onclick="ADUniverseUI.openLoginModal('technician')">
			<span class="pub-icon"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Technician App', 'ad-universe' ); ?></span>
		</button>
		<button type="button" class="pub-nav-btn" onclick="ADUniverseUI.openLoginModal('crm')">
			<span class="pub-icon"><i class="fa-solid fa-headset" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'CRM / Billing / Admin', 'ad-universe' ); ?></span>
		</button>
	</nav>

	<div class="pub-rail-foot">
		<div style="display:flex;flex-wrap:wrap;gap:6px;padding:4px 6px 8px;">
			<?php echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'register', $home_url ) ); ?>">
			<span class="pub-icon"><i class="fa-solid fa-rocket" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Request a free trial', 'ad-universe' ); ?></span>
		</a>
		<a href="<?php echo esc_url( add_query_arg( array( 'ad_page' => 'register', 'type' => 'reseller' ), $home_url ) ); ?>">
			<span class="pub-icon"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span>
			<span class="pub-nav-label"><?php esc_html_e( 'Become a reseller', 'ad-universe' ); ?></span>
		</a>
	</div>
</aside>
<div class="pub-rail-backdrop" id="adRailBackdrop" onclick="ADUniverseUI.toggleLeftRail(false)"></div>
