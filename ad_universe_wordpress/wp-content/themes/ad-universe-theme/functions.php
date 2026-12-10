<?php
/**
 * AD Universe Theme Setup, Enqueues, Menus, Elementor & WooCommerce Support
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AD_UNIVERSE_THEME_VERSION', '5.2.0' );

/**
 * Determine whether the current request is the public landing page or an alias URL
 * such as /home, /home-page, /homepage, or /overview (including WordPress static Home pages).
 */
function ad_universe_is_home_slug_request(): bool {
	if ( function_exists( 'ad_universe_resolve_company_by_request_slug' ) ) {
		ad_universe_resolve_company_by_request_slug();
	}
	if ( ( function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request() ) || isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return false;
	}
	if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		return false;
	}
	if ( function_exists( 'is_front_page' ) && is_front_page() ) {
		return true;
	}
	if ( function_exists( 'is_page' ) && is_page( array( 'home', 'home-page', 'homepage', 'overview' ) ) ) {
		return true;
	}
	$raw_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( (string) $_SERVER['REQUEST_URI'] ) : '/';
	$path    = (string) wp_parse_url( $raw_uri, PHP_URL_PATH );
	$slug    = trim( $path, '/' );
	$home_p  = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $home_p && str_starts_with( $slug, $home_p ) ) {
		$slug = trim( substr( $slug, strlen( $home_p ) ), '/' );
	}
	if ( function_exists( 'ad_universe_resolve_company_by_request_slug' ) ) {
		$comp = ad_universe_resolve_company_by_request_slug();
		if ( is_array( $comp ) && ! empty( $comp['company_slug'] ) ) {
			$cslug = sanitize_title( (string) $comp['company_slug'] );
			if ( $slug === $cslug ) {
				return true;
			}
			$slug = trim( substr( $slug, strlen( $cslug ) ), '/' );
		}
	}
	$base_aliases = array( '', 'home', 'home-page', 'homepage', 'overview', 'index', 'index.php' );
	if ( in_array( $slug, $base_aliases, true ) ) {
		return true;
	}
	// Handle locale/subfolder suffix like en/home or home/index.php cleanly.
	$parts = array_values( array_filter( explode( '/', $slug ) ) );
	return ! empty( $parts ) && in_array( end( $parts ), array( 'home', 'home-page', 'homepage' ), true );
}

require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/template-tags.php';

/**
 * Configure theme features and WooCommerce / Elementor compatibility.
 */
function ad_universe_setup(): void {
	if ( function_exists( 'show_admin_bar' ) ) {
		show_admin_bar( false );
	}
	load_theme_textdomain( 'ad-universe', get_template_directory() . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 96,
			'width'       => 320,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );

	// WooCommerce native + gallery support.
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 420,
			'single_image_width'    => 680,
			'product_grid'          => array(
				'default_rows'    => 3,
				'min_rows'        => 1,
				'default_columns' => 4,
				'min_columns'     => 2,
				'max_columns'     => 4,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus(
		array(
			'primary' => __( 'Primary Store & Service Menu', 'ad-universe' ),
			'footer'  => __( 'Footer Useful Links', 'ad-universe' ),
			'portals' => __( 'Enterprise Portal Shortcuts', 'ad-universe' ),
		)
	);
}
add_action( 'after_setup_theme', 'ad_universe_setup' );

/**
 * Register widget areas / sidebars.
 */
function ad_universe_widgets_init(): void {
	register_sidebar(
		array(
			'name'          => __( 'WooCommerce Shop Filters', 'ad-universe' ),
			'id'            => 'sidebar-shop',
			'description'   => __( 'Widgets displayed on WooCommerce shop & category archives.', 'ad-universe' ),
			'before_widget' => '<section id="%1$s" class="universe-shop-widget card-soft %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="universe-shop-widget-title">',
			'after_title'   => '</h3>',
		)
	);
}
add_action( 'widgets_init', 'ad_universe_widgets_init' );

/**
 * Register Elementor Pro theme locations if Elementor Pro is installed.
 */
function ad_universe_register_elementor_locations( $elementor_theme_manager ): void {
	if ( is_object( $elementor_theme_manager ) && method_exists( $elementor_theme_manager, 'register_all_core_location' ) ) {
		$elementor_theme_manager->register_all_core_location();
	}
}
add_action( 'elementor/theme/register_locations', 'ad_universe_register_elementor_locations' );

/**
 * Enqueue fonts, theme CSS, WooCommerce CSS, and frontend JS.
 */
function ad_universe_enqueue_assets(): void {
	wp_enqueue_style(
		'ad-universe-google-fonts',
		'https://fonts.googleapis.com/css2?family=Orbitron:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Rajdhani:wght@600;700&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'ad-universe-fontawesome',
		'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css',
		array(),
		'6.5.0'
	);

	$css_ver = static fn( string $rel ): string => file_exists( get_template_directory() . $rel ) ? (string) filemtime( get_template_directory() . $rel ) : AD_UNIVERSE_THEME_VERSION;

	wp_enqueue_style(
		'ad-universe-theme-css',
		get_template_directory_uri() . '/assets/css/theme.css',
		array( 'ad-universe-google-fonts' ),
		$css_ver( '/assets/css/theme.css' )
	);

	wp_enqueue_style(
		'ad-universe-dashboard-crm-css',
		get_template_directory_uri() . '/assets/css/dashboard-crm.css',
		array( 'ad-universe-theme-css' ),
		$css_ver( '/assets/css/dashboard-crm.css' )
	);

	foreach ( array( 'service-dispatch', 'customer-360', 'customer-pwa', 'tech-pwa' ) as $stylesheet ) {
		wp_enqueue_style( 'ad-universe-' . $stylesheet, get_template_directory_uri() . '/assets/css/' . $stylesheet . '.css', array( 'ad-universe-dashboard-crm-css' ), $css_ver( '/assets/css/' . $stylesheet . '.css' ) );
	}
	if ( function_exists( 'ad_universe_resolve_company_by_request_slug' ) ) {
		ad_universe_resolve_company_by_request_slug();
	}
	$is_owner_route = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
	$is_pwa_app     = ad_universe_is_customer_pwa_request() || ad_universe_is_tech_pwa_request();
	$load_landing_assets = ad_universe_is_home_slug_request()
		|| isset( $_GET['ad_page'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		|| isset( $_GET['ad_store'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $load_landing_assets && ! $is_owner_route && ! $is_pwa_app && ! isset( $_GET['ad_portal'] ) && ! isset( $_GET['ad_owner'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_enqueue_style( 'ad-universe-home-landing', get_template_directory_uri() . '/assets/css/home-landing.css', array( 'ad-universe-dashboard-crm-css' ), $css_ver( '/assets/css/home-landing.css' ) );
		wp_enqueue_script( 'ad-universe-home-landing', get_template_directory_uri() . '/assets/js/home-landing.js', array( 'ad-universe-redesign-js' ), AD_UNIVERSE_THEME_VERSION, true );
	}

	if ( class_exists( 'WooCommerce' ) && ! $is_pwa_app ) {
		wp_enqueue_style(
			'ad-universe-woocommerce-css',
			get_template_directory_uri() . '/assets/css/woocommerce.css',
			array( 'ad-universe-dashboard-crm-css' ),
			$css_ver( '/assets/css/woocommerce.css' )
		);
	}

	if ( ! $is_owner_route && ! $is_pwa_app ) {
		wp_enqueue_style(
			'ad-universe-leaflet-css',
			'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
			array(),
			'1.9.4'
		);
		wp_enqueue_script(
			'ad-universe-leaflet-js',
			'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
			array(),
			'1.9.4',
			true
		);
	}

	wp_enqueue_script(
		'ad-universe-theme-js',
		get_template_directory_uri() . '/assets/js/theme.js',
		array(),
		AD_UNIVERSE_THEME_VERSION,
		true
	);

	wp_enqueue_script(
		'ad-universe-redesign-js',
		get_template_directory_uri() . '/assets/js/ad-redesign.js',
		array( 'ad-universe-theme-js' ),
		AD_UNIVERSE_THEME_VERSION,
		true
	);

	wp_enqueue_script(
		'ad-universe-service-dispatch',
		get_template_directory_uri() . '/assets/js/service-dispatch.js',
		array( 'ad-universe-redesign-js' ),
		AD_UNIVERSE_THEME_VERSION,
		true
	);

	$settings = ad_universe_get_settings();
	wp_localize_script(
		'ad-universe-theme-js',
		'ADUniverseConfig',
		array(
			'homeUrl'        => trailingslashit( home_url( '/' ) ),
			'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
			'bookingNonce'   => wp_create_nonce( 'ad_service_booking_nonce' ),
			'loginNonce'     => wp_create_nonce( 'ad_portal_login_nonce' ),
			'miniCartNonce'  => wp_create_nonce( 'ad_mini_cart_nonce' ),
			'portalMode'     => $settings['portal_mode'],
			'saasDomain'     => $settings['saas_domain'],
			'wcActive'       => class_exists( 'WooCommerce' ),
			'wcAjaxUrl'      => class_exists( 'WooCommerce' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
			'shopUrl'        => ad_universe_get_shop_url(),
			'cartUrl'        => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : ad_universe_get_shop_url(),
			'checkoutUrl'    => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : ad_universe_get_shop_url(),
			'myAccountUrl'   => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : $settings['customer_portal'],
			'whatsappNumber' => preg_replace( '/\D+/', '', $settings['whatsapp'] ),
			'currencySymbol' => function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '₹',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ad_universe_enqueue_assets' );

/**
 * Remove default WooCommerce breadcrumbs/sidebar wrapper conflicts when using custom templates.
 */
function ad_universe_wc_layout_tweaks(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
}
add_action( 'init', 'ad_universe_wc_layout_tweaks' );

/**
 * Render fallback navigation items if Admin has not yet assigned a Primary Menu.
 */
function ad_universe_fallback_nav(): void {
	$shop = ad_universe_get_shop_url();
	$svc  = add_query_arg( 'view', 'service', $shop );
	echo '<ul class="ad-nav-list">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'ad-universe' ) . '</a></li>';
	echo '<li><a href="' . esc_url( $shop ) . '">' . esc_html__( 'Shop RO & Spares', 'ad-universe' ) . '</a></li>';
	echo '<li><a href="' . esc_url( ad_universe_get_page_url_by_slug( 'book-doorstep-service', $svc ) ) . '">' . esc_html__( 'Doorstep Service', 'ad-universe' ) . '</a></li>';
	echo '<li><a href="' . esc_url( ad_universe_get_page_url_by_slug( 'amc-plans', $svc ) ) . '">' . esc_html__( 'AMC Plans', 'ad-universe' ) . '</a></li>';
	echo '</ul>';
}

/**
 * Route ?ad_portal=..., ?ad_owner=..., /home, /home-page, ?ad_page=... and fallback storefront URLs cleanly
 * regardless of active WordPress front-page setting or permalink rules.
 */
function ad_universe_local_query_template( string $template ): string {
	$req_company = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
	if ( ( function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request() ) || isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$portal_tpl = get_template_directory() . '/template-parts/portal-login.php';
		if ( is_file( $portal_tpl ) ) {
			return $portal_tpl;
		}
	}
	if ( is_array( $req_company ) && ! isset( $_GET['ad_page'] ) && ! isset( $_GET['ad_store'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// Visiting /<company-slug>/ loads that company's portal login or authenticated workspace directly.
		$portal_tpl = get_template_directory() . '/template-parts/portal-login.php';
		if ( is_file( $portal_tpl ) ) {
			return $portal_tpl;
		}
	}
	if ( ad_universe_is_home_slug_request() || isset( $_GET['ad_page'] ) || isset( $_GET['ad_store'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$front_tpl = get_template_directory() . '/front-page.php';
		if ( is_file( $front_tpl ) ) {
			return $front_tpl;
		}
	}
	return $template;
}
add_filter( 'template_include', 'ad_universe_local_query_template', 99 );

/**
 * Ensure uploaded SVGs inside theme assets are served cleanly while restricting arbitrary user SVG uploads.
 * Note: Only admin users can import catalog assets via our internal seeder; public SVG uploads remain disabled for security.
 */
function ad_universe_safe_body_classes( array $classes ): array {
	$classes = array_values( array_diff( $classes, array( 'admin-bar' ) ) );
	$classes[] = 'ad-universe-body';
	if ( class_exists( 'WooCommerce' ) ) {
		$classes[] = 'ad-wc-enabled';
	}
	if ( ad_universe_is_customer_pwa_request() || ad_universe_is_tech_pwa_request() ) {
		$classes[] = 'ad-app-only-mode';
		if ( isset( $_GET['ad_app'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$classes[] = 'ad-app-webview';
		}
	}
	$is_isolated_portal = isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ) || ( function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request() ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $is_isolated_portal ) {
		$classes[] = 'ad-portal-isolated-mode';
	}
	return $classes;
}
add_filter( 'body_class', 'ad_universe_safe_body_classes', 99 );
add_filter( 'show_admin_bar', '__return_false', PHP_INT_MAX );

/**
 * Determine whether current request targets the Dedicated Customer Mobile PWA App (?ad_portal=customer).
 */
function ad_universe_is_customer_pwa_request(): bool {
	$portal_qs = isset( $_GET['ad_portal'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_portal'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'customer' === $portal_qs ) {
		return true;
	}
	if ( '' === $portal_qs && ! isset( $_GET['ad_owner'] ) && ! ( function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request() ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$comp = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
		if ( is_array( $comp ) && ! isset( $_GET['ad_page'] ) && ! isset( $_GET['ad_store'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return ! ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() )
				|| ( class_exists( 'AD_Universe_Security' ) && 'customer' === AD_Universe_Security::get_current_portal_role() );
		}
	}
	return false;
}

/**
 * Determine whether current request targets the Dedicated Technician Mobile PWA App (?ad_portal=technician).
 */
function ad_universe_is_tech_pwa_request(): bool {
	$portal_qs = isset( $_GET['ad_portal'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_portal'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( in_array( $portal_qs, array( 'technician', 'tech' ), true ) ) {
		return true;
	}
	if ( '' === $portal_qs && ! isset( $_GET['ad_owner'] ) && ! ( function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request() ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$comp = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
		if ( is_array( $comp ) && ! isset( $_GET['ad_page'] ) && ! isset( $_GET['ad_store'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return function_exists( 'is_user_logged_in' ) && is_user_logged_in()
				&& class_exists( 'AD_Universe_Security' ) && 'technician' === AD_Universe_Security::get_current_portal_role();
		}
	}
	return false;
}

/**
 * Serve dynamic root-scoped Customer & Technician PWA manifests and service workers (?ad_pwa=...).
 */
function ad_universe_serve_customer_pwa_endpoints(): bool {
	$pwa = isset( $_GET['ad_pwa'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_pwa'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'tech-manifest' === $pwa ) {
		$pwa_base = trailingslashit( get_template_directory_uri() ) . 'assets/pwa/';
		$scope    = trailingslashit( (string) ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) );
		$start    = add_query_arg( 'ad_portal', 'technician', home_url( '/' ) );
		$manifest = array(
			'id'               => $start,
			'name'             => 'AD Universe Technician',
			'short_name'       => 'AD Field',
			'description'      => 'Field technician punch-in duty, step-by-step complaint workflow, assigned spare parts stock, dynamic UPI QR, OTP verification, and commission tracker.',
			'start_url'        => $start,
			'scope'            => $scope,
			'display'          => 'standalone',
			'orientation'      => 'portrait',
			'theme_color'      => '#b55132',
			'background_color' => '#faf6f1',
			'categories'       => array( 'business', 'productivity' ),
			'icons'            => array(
				array( 'src' => $pwa_base . 'tech-icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
				array( 'src' => $pwa_base . 'tech-icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
				array( 'src' => $pwa_base . 'tech-icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
				array( 'src' => $pwa_base . 'tech-icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any' ),
			),
		);
		if ( ! headers_sent() ) {
			header( 'Content-Type: application/manifest+json; charset=utf-8' );
			header( 'Cache-Control: public, max-age=3600' );
		}
		echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		return true;
	}
	if ( 'tech-sw' === $pwa ) {
		$sw_file  = get_template_directory() . '/assets/pwa/tech-sw.js';
		$css_base = trailingslashit( get_template_directory_uri() ) . 'assets/css/';
		$pwa_base = trailingslashit( get_template_directory_uri() ) . 'assets/pwa/';
		$scope    = trailingslashit( (string) ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) );
		$precache = array(
			$css_base . 'theme.css',
			$css_base . 'customer-pwa.css',
			$css_base . 'tech-pwa.css',
			$pwa_base . 'tech-logo.png',
			$pwa_base . 'tech-icon-192.png',
			$pwa_base . 'tech-icon-512.png',
		);
		if ( ! headers_sent() ) {
			header( 'Content-Type: application/javascript; charset=utf-8' );
			header( 'Service-Worker-Allowed: ' . $scope );
			header( 'Cache-Control: no-cache' );
		}
		echo 'self.AD_PWA_PRECACHE = ' . wp_json_encode( $precache, JSON_UNESCAPED_SLASHES ) . ";\n";
		if ( is_file( $sw_file ) ) {
			readfile( $sw_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		}
		return true;
	}
	if ( 'customer-manifest' === $pwa ) {
		$pwa_base = trailingslashit( get_template_directory_uri() ) . 'assets/pwa/';
		$scope    = trailingslashit( (string) ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) );
		$start    = add_query_arg( 'ad_portal', 'customer', home_url( '/' ) );
		$manifest = array(
			'id'               => $start,
			'name'             => 'AD Universe Customer',
			'short_name'       => 'AD Care',
			'description'      => 'Manage registered water purifiers & home appliances, AMC coverage, service requests, bills, and alerts.',
			'start_url'        => $start,
			'scope'            => $scope,
			'display'          => 'standalone',
			'orientation'      => 'portrait',
			'theme_color'      => '#b55132',
			'background_color' => '#faf6f1',
			'categories'       => array( 'utilities', 'lifestyle' ),
			'icons'            => array(
				array( 'src' => $pwa_base . 'customer-icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
				array( 'src' => $pwa_base . 'customer-icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
				array( 'src' => $pwa_base . 'customer-icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
				array( 'src' => $pwa_base . 'customer-icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any' ),
			),
		);
		if ( ! headers_sent() ) {
			header( 'Content-Type: application/manifest+json; charset=utf-8' );
			header( 'Cache-Control: public, max-age=3600' );
		}
		echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		return true;
	}
	if ( 'customer-sw' === $pwa ) {
		$sw_file  = get_template_directory() . '/assets/pwa/customer-sw.js';
		$css_base = trailingslashit( get_template_directory_uri() ) . 'assets/css/';
		$img_base = trailingslashit( get_template_directory_uri() ) . 'assets/img/';
		$pwa_base = trailingslashit( get_template_directory_uri() ) . 'assets/pwa/';
		$scope    = trailingslashit( (string) ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) );
		$precache = array(
			$css_base . 'theme.css',
			$css_base . 'customer-pwa.css',
			$img_base . 'company-logo.png',
			$img_base . 'pwa/customer-splash-care.webp',
			$img_base . 'pwa/customer-home-care-banner.webp',
			$pwa_base . 'customer-icon-192.png',
			$pwa_base . 'customer-icon-512.png',
		);
		if ( ! headers_sent() ) {
			header( 'Content-Type: application/javascript; charset=utf-8' );
			header( 'Service-Worker-Allowed: ' . $scope );
			header( 'Cache-Control: no-cache' );
		}
		echo 'self.AD_PWA_PRECACHE = ' . wp_json_encode( $precache, JSON_UNESCAPED_SLASHES ) . ";\n";
		if ( is_file( $sw_file ) ) {
			readfile( $sw_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		}
		return true;
	}
	return false;
}
add_action(
	'template_redirect',
	static function (): void {
		if ( ad_universe_serve_customer_pwa_endpoints() ) {
			exit;
		}
	},
	1
);
