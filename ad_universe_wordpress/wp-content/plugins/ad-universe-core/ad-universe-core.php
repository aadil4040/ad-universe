<?php
/**
 * Plugin Name: AD Universe Core & WooCommerce Integration
 * Description: Enterprise companion plugin for AD Universe & AD Sales & Service: Doorstep RO Service Booking, Multi-Role Portal Login, One-Click WooCommerce Catalog Seeder, Indian GSTIN Checkout Field, AMC Plans, Elementor Widgets & Local SEO Schema.
 * Version: 5.4.0
 * Author: AD Universe Engineering & WP Agent Company
 * Requires at least: 6.3
 * Requires PHP: 8.1
 * WC requires at least: 8.5
 * WC tested up to: 9.4
 * Text Domain: ad-universe-core
 * License: GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AD_UNIVERSE_CORE_VERSION', '5.4.0' );
define( 'AD_UNIVERSE_CORE_FILE', __FILE__ );
define( 'AD_UNIVERSE_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AD_UNIVERSE_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-activator.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-security.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-comm-gateway.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-excel.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-portal-auth.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-erp-api.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-suite-api.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-portal-ui.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-customer-pwa.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-technician-pwa.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-suite-ui.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-woocommerce-catalog.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-woocommerce-hooks.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-service-booking.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-shortcodes.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-seo-schema.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-elementor-widgets.php';
require_once AD_UNIVERSE_CORE_DIR . 'includes/class-ad-admin-page.php';

register_activation_hook( __FILE__, array( 'AD_Universe_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AD_Universe_Activator', 'deactivate' ) );

/**
 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
 */
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Detect core WordPress system routes (wp-admin, wp-login.php, admin-ajax.php, /wp-json/)
 * so portal routing and rewrites never hijack them.
 */
function ad_universe_is_wp_system_route(): bool {
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return true;
	}
	if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
		return true;
	}
	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return true;
	}
	global $pagenow;
	$cur_page = isset( $pagenow ) ? strtolower( (string) $pagenow ) : '';
	if ( in_array( $cur_page, array( 'wp-login.php', 'admin-ajax.php', 'wp-cron.php', 'xmlrpc.php' ), true ) ) {
		return true;
	}
	$raw_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path    = strtolower( (string) ( function_exists( 'wp_parse_url' ) ? wp_parse_url( $raw_uri, PHP_URL_PATH ) : parse_url( $raw_uri, PHP_URL_PATH ) ) );
	return str_contains( $path, '/wp-admin' )
		|| str_contains( $path, '/wp-login.php' )
		|| str_ends_with( $path, 'wp-login.php' )
		|| str_contains( $path, 'admin-ajax.php' )
		|| str_contains( $path, '/wp-json/' )
		|| str_ends_with( rtrim( $path, '/' ), '/wp-json' );
}

/**
 * Determine if current request targets the separate Dedicated Owner Portal (/owner-portal or ?ad_portal=owner).
 */
function ad_universe_is_owner_portal_request(): bool {
	if ( ad_universe_is_wp_system_route() ) {
		return false;
	}
	if ( isset( $_GET['ad_owner'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return true;
	}
	if ( isset( $_GET['ad_portal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$p = sanitize_key( wp_unslash( (string) $_GET['ad_portal'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $p, array( 'owner', 'owner-portal' ), true ) ) {
			return true;
		}
	}
	$raw_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	$path    = trim( (string) ( function_exists( 'wp_parse_url' ) ? wp_parse_url( $raw_uri, PHP_URL_PATH ) : parse_url( $raw_uri, PHP_URL_PATH ) ), '/' );
	$home_p  = defined( 'ABSPATH' ) && function_exists( 'home_url' )
		? trim( (string) ( function_exists( 'wp_parse_url' ) ? wp_parse_url( home_url( '/' ), PHP_URL_PATH ) : parse_url( home_url( '/' ), PHP_URL_PATH ) ), '/' )
		: '';
	if ( '' !== $home_p && str_starts_with( $path, $home_p ) ) {
		$path = trim( substr( $path, strlen( $home_p ) ), '/' );
	}
	$seg = strtolower( sanitize_title( explode( '/', $path )[0] ?? '' ) );
	return 'owner-portal' === $seg;
}

/**
 * Extract candidate company slug and portal sub-segment from an arbitrary request URI.
 *
 * @return array{slug:string,sub:string}|null
 */
function ad_universe_extract_slug_from_uri( string $raw_uri ): ?array {
	$path   = trim( (string) ( function_exists( 'wp_parse_url' ) ? wp_parse_url( $raw_uri, PHP_URL_PATH ) : parse_url( $raw_uri, PHP_URL_PATH ) ), '/' );
	$home_p = defined( 'ABSPATH' ) && function_exists( 'home_url' )
		? trim( (string) ( function_exists( 'wp_parse_url' ) ? wp_parse_url( home_url( '/' ), PHP_URL_PATH ) : parse_url( home_url( '/' ), PHP_URL_PATH ) ), '/' )
		: '';
	if ( '' !== $home_p && str_starts_with( $path, $home_p ) ) {
		$path = trim( substr( $path, strlen( $home_p ) ), '/' );
	}
	$reserved = array(
		'', 'home', 'home-page', 'homepage', 'overview', 'index', 'index.php',
		'owner-portal', 'owner',
		'shop', 'cart', 'checkout', 'my-account', 'book-doorstep-service', 'amc-plans',
		'wp-admin', 'wp-login', 'wp-login.php', 'wp-content', 'wp-includes', 'wp-json', 'admin-ajax.php', 'admin-post.php', 'xmlrpc.php', 'wp-cron.php', 'portal', 'tests',
	);
	$parts = array_values( array_filter( explode( '/', $path ) ) );
	if ( ! empty( $parts ) && 'index.php' === strtolower( (string) $parts[0] ) ) {
		array_shift( $parts );
	}
	if ( empty( $parts ) ) {
		return null;
	}
	$first = sanitize_title( (string) $parts[0] );
	if ( '' === $first || in_array( $first, $reserved, true ) ) {
		return null;
	}
	return array(
		'slug' => $first,
		'sub'  => isset( $parts[1] ) ? strtolower( sanitize_title( (string) $parts[1] ) ) : '',
	);
}

/**
 * Look up a company record by its normalized slug.
 *
 * @return array<string,mixed>|null
 */
function ad_universe_resolve_company_by_slug_string( string $slug ): ?array {
	$clean = sanitize_title( $slug );
	if ( '' === $clean || in_array( $clean, array( 'owner-portal', 'owner', 'portal', 'wp-admin', 'wp-login' ), true ) ) {
		return null;
	}
	global $wpdb;
	if ( isset( $wpdb ) && method_exists( $wpdb, 'get_row' ) ) {
		$tbl = $wpdb->prefix . 'ad_companies';
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$tbl} WHERE company_slug = %s LIMIT 1", $clean ), ARRAY_A );
		if ( is_array( $row ) && ! empty( $row['id'] ) ) {
			return $row;
		}
	}
	return null;
}

/**
 * Resolve optional /<company-slug>/ prefix from the current request URI.
 *
 * @return array<string,mixed>|null
 */
function ad_universe_resolve_company_by_request_slug(): ?array {
	if ( ad_universe_is_wp_system_route() ) {
		return null;
	}
	static $cache = array();
	$raw_uri      = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
	if ( array_key_exists( $raw_uri, $cache ) ) {
		$hit = $cache[ $raw_uri ];
		return is_array( $hit ) ? $hit : null;
	}
	$extracted = ad_universe_extract_slug_from_uri( $raw_uri );
	if ( ! is_array( $extracted ) || '' === $extracted['slug'] ) {
		$cache[ $raw_uri ] = null;
		return null;
	}
	$row = ad_universe_resolve_company_by_slug_string( $extracted['slug'] );
	if ( is_array( $row ) && ! empty( $row['id'] ) ) {
		if ( '' !== $extracted['sub'] && empty( $_GET['ad_portal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$role_map = array(
				'crm'        => 'crm',
				'billing'    => 'billing',
				'erp'        => 'billing',
				'tech'       => 'technician',
				'technician' => 'technician',
				'admin'      => 'admin',
				'customer'   => 'customer',
				'portal'     => 'customer',
			);
			if ( isset( $role_map[ $extracted['sub'] ] ) ) {
				$_GET['ad_portal'] = $role_map[ $extracted['sub'] ];
			}
		}
		$cache[ $raw_uri ] = $row;
		return $row;
	}
	$cache[ $raw_uri ] = null;
	return null;
}

/**
 * Resolve company slug on AJAX / admin-post requests via explicit company_slug param or HTTP_REFERER path.
 * Only used for verified Super Admin / Platform Owner cross-tenant requests (never for tenant-bound users).
 *
 * @return array<string,mixed>|null
 */
function ad_universe_resolve_company_from_ajax_context(): ?array {
	if ( ! ad_universe_is_wp_system_route() ) {
		return null;
	}
	// Never resolve a tenant slug if explicit owner portal context is requested.
	$req_portal = sanitize_key( (string) wp_unslash( $_REQUEST['portal_role'] ?? $_REQUEST['ad_portal'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( in_array( $req_portal, array( 'owner', 'platform' ), true ) || isset( $_REQUEST['ad_owner'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return null;
	}
	$explicit_slug = sanitize_title( (string) wp_unslash( $_REQUEST['company_slug'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' !== $explicit_slug ) {
		$row = ad_universe_resolve_company_by_slug_string( $explicit_slug );
		if ( is_array( $row ) && ! empty( $row['id'] ) ) {
			return $row;
		}
	}
	$referer = isset( $_SERVER['HTTP_REFERER'] ) ? (string) $_SERVER['HTTP_REFERER'] : '';
	if ( '' !== $referer ) {
		$ref_query = (string) ( function_exists( 'wp_parse_url' ) ? wp_parse_url( $referer, PHP_URL_QUERY ) : parse_url( $referer, PHP_URL_QUERY ) );
		if ( '' !== $ref_query ) {
			$qvars = array();
			parse_str( $ref_query, $qvars );
			$ref_portal = sanitize_key( (string) ( $qvars['ad_portal'] ?? '' ) );
			if ( isset( $qvars['ad_owner'] ) || in_array( $ref_portal, array( 'owner', 'owner-portal', 'platform' ), true ) ) {
				return null;
			}
		}
		$extracted = ad_universe_extract_slug_from_uri( $referer );
		if ( is_array( $extracted ) && '' !== $extracted['slug'] ) {
			$row = ad_universe_resolve_company_by_slug_string( $extracted['slug'] );
			if ( is_array( $row ) && ! empty( $row['id'] ) ) {
				return $row;
			}
		}
	}
	return null;
}

/**
 * Resolve dynamic portal URLs based on Deployment Mode ('wp_local' vs 'saas_bridge').
 */
function ad_universe_resolve_portal_url( string $role, ?string $company_slug = null ): string {
	$opts = get_option( 'ad_universe_core_settings', array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}

	$mode        = (string) ( $opts['portal_mode'] ?? 'wp_local' );
	$saas_domain = rtrim( (string) ( $opts['saas_domain'] ?? '' ), '/' );

	$req_company = ad_universe_resolve_company_by_request_slug();
	$slug_use    = null !== $company_slug ? sanitize_title( $company_slug ) : sanitize_title( (string) ( $req_company['company_slug'] ?? '' ) );
	$base_home   = '' !== $slug_use ? home_url( '/' . $slug_use . '/' ) : home_url( '/' );

	$local_map = array(
		'customer'   => add_query_arg( 'ad_portal', 'customer', $base_home ),
		'technician' => add_query_arg( 'ad_portal', 'technician', $base_home ),
		'crm'        => add_query_arg( 'ad_portal', 'crm', $base_home ),
		'billing'    => add_query_arg( 'ad_portal', 'billing', $base_home ),
		'admin'      => add_query_arg( 'ad_portal', 'admin', $base_home ),
		'staff'      => add_query_arg( 'ad_portal', 'staff', $base_home ),
		'platform'   => AD_Universe_Security::get_hidden_owner_url(),
	);

	if ( 'saas_bridge' !== $mode ) {
		return $local_map[ $role ] ?? $local_map['customer'];
	}

	$paths = array(
		'customer'   => (string) ( $opts['customer_portal'] ?? '/customer/login.php' ),
		'technician' => (string) ( $opts['tech_portal'] ?? '/technician/login.php' ),
		'crm'        => '/crm/',
		'billing'    => '/billing/',
		'admin'      => '/admin/',
		'staff'      => (string) ( $opts['staff_portal'] ?? '/login.php' ),
		'platform'   => (string) ( $opts['platform_portal'] ?? '/platform/login.php' ),
	);

	$target = $paths[ $role ] ?? '/login.php';
	if ( preg_match( '#^https?://#i', $target ) ) {
		return $target;
	}
	if ( '' !== $saas_domain ) {
		return $saas_domain . '/' . ltrim( $target, '/' );
	}
	return home_url( '/' . ltrim( $target, '/' ) );
}

/**
 * Register clean WordPress rewrite rules for /owner-portal and /<company-slug>/<portal> workspaces.
 */
function ad_universe_register_slug_rewrites(): void {
	if ( ! function_exists( 'add_rewrite_rule' ) || ! function_exists( 'add_rewrite_tag' ) ) {
		return;
	}
	add_rewrite_tag( '%ad_company_slug%', '([^/]+)' );
	add_rewrite_tag( '%ad_portal_route%', '([^/]+)' );
	add_rewrite_rule( '^owner-portal/?$', 'index.php?ad_portal_route=owner', 'top' );

	global $wpdb;
	if ( isset( $wpdb ) && method_exists( $wpdb, 'get_col' ) ) {
		$tbl = $wpdb->prefix . 'ad_companies';
		$slugs = $wpdb->get_col( "SELECT company_slug FROM {$tbl} WHERE company_slug IS NOT NULL AND company_slug != ''" );
		if ( is_array( $slugs ) ) {
			foreach ( $slugs as $raw_slug ) {
				$cslug = sanitize_title( (string) $raw_slug );
				if ( '' === $cslug ) {
					continue;
				}
				add_rewrite_rule( '^' . preg_quote( $cslug, '/' ) . '/?$', 'index.php?ad_company_slug=' . $cslug, 'top' );
				add_rewrite_rule(
					'^' . preg_quote( $cslug, '/' ) . '/(crm|billing|erp|tech|technician|admin|customer|portal)/?$',
					'index.php?ad_company_slug=' . $cslug . '&ad_portal_route=$matches[1]',
					'top'
				);
			}
		}
	}

	if ( function_exists( 'get_option' ) && '1' === (string) get_option( 'ad_universe_flush_rewrites', '' ) && function_exists( 'flush_rewrite_rules' ) ) {
		flush_rewrite_rules( false );
		if ( function_exists( 'delete_option' ) ) {
			delete_option( 'ad_universe_flush_rewrites' );
		}
	}
}

/**
 * Resolve cleanly into portal/owner query context during parse_request / template_redirect without WordPress 404.
 */
function ad_universe_normalize_slug_route(): void {
	if ( ad_universe_is_wp_system_route() ) {
		return;
	}
	$qv_slug  = function_exists( 'get_query_var' ) ? sanitize_title( (string) get_query_var( 'ad_company_slug' ) ) : '';
	$qv_route = function_exists( 'get_query_var' ) ? sanitize_key( (string) get_query_var( 'ad_portal_route' ) ) : '';
	$is_owner = ad_universe_is_owner_portal_request() || 'owner' === $qv_route;
	$comp     = ad_universe_resolve_company_by_request_slug();
	if ( null === $comp && '' !== $qv_slug ) {
		global $wpdb;
		if ( isset( $wpdb ) && method_exists( $wpdb, 'get_row' ) ) {
			$comp = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ad_companies WHERE company_slug = %s LIMIT 1", $qv_slug ), ARRAY_A );
		}
	}
	if ( $is_owner && empty( $_GET['ad_portal'] ) && ! isset( $_GET['ad_owner'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$_GET['ad_portal'] = 'owner';
	} elseif ( '' !== $qv_route && empty( $_GET['ad_portal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rmap = array(
			'crm'        => 'crm',
			'billing'    => 'billing',
			'erp'        => 'billing',
			'tech'       => 'technician',
			'technician' => 'technician',
			'admin'      => 'admin',
			'customer'   => 'customer',
			'portal'     => 'customer',
		);
		if ( isset( $rmap[ $qv_route ] ) ) {
			$_GET['ad_portal'] = $rmap[ $qv_route ];
		}
	}
	if ( $is_owner || isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ) || null !== $comp ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		global $wp_query;
		if ( is_object( $wp_query ) ) {
			$wp_query->is_404  = false;
			$wp_query->is_page = true;
		}
		if ( function_exists( 'status_header' ) && ! headers_sent() ) {
			status_header( 200 );
		}
	}
}

/**
 * Strip the WordPress black Admin Bar globally across public website, all portals, and mobile apps.
 */
function ad_universe_disable_admin_bar_globally(): void {
	if ( function_exists( 'show_admin_bar' ) ) {
		show_admin_bar( false );
	}
	if ( function_exists( 'remove_action' ) ) {
		remove_action( 'admin_bar_init', '_wp_admin_bar_init' );
		remove_action( 'wp_head', '_admin_bar_bump_cb' );
		remove_action( 'wp_body_open', 'wp_admin_bar_render', 0 );
		remove_action( 'wp_footer', 'wp_admin_bar_render', 1000 );
		remove_action( 'in_admin_header', 'wp_admin_bar_render' );
	}
	if ( function_exists( 'wp_dequeue_style' ) ) {
		wp_dequeue_style( 'admin-bar' );
		wp_deregister_style( 'admin-bar' );
	}
	if ( function_exists( 'wp_dequeue_script' ) ) {
		wp_dequeue_script( 'admin-bar' );
		wp_deregister_script( 'admin-bar' );
	}
}

/**
 * Boot all plugin modules.
 */
function ad_universe_core_init(): void {
	if ( function_exists( 'get_option' ) && get_option( 'ad_universe_core_db_version' ) !== AD_UNIVERSE_CORE_VERSION ) {
		AD_Universe_Activator::activate();
	}
	if ( ! ad_universe_is_wp_system_route() && empty( $_GET['ad_portal'] ) && ! isset( $_GET['ad_owner'] ) && ad_universe_is_owner_portal_request() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$_GET['ad_portal'] = 'owner';
	}
	if ( function_exists( 'show_admin_bar' ) ) {
		show_admin_bar( false );
	}
	if ( function_exists( 'add_action' ) ) {
		add_action( 'init', 'ad_universe_disable_admin_bar_globally', 1 );
		add_action( 'after_setup_theme', 'ad_universe_disable_admin_bar_globally', 99 );
		add_action(
			'init',
			static function (): void {
				if ( function_exists( 'show_admin_bar' ) ) {
					show_admin_bar( false );
				}
				if ( function_exists( 'remove_action' ) ) {
					remove_action( 'admin_bar_init', '_wp_admin_bar_init' );
					remove_action( 'wp_head', '_admin_bar_bump_cb' );
				}
			},
			0
		);
		add_action(
			'wp',
			static function (): void {
				if ( function_exists( 'show_admin_bar' ) ) {
					show_admin_bar( false );
				}
				if ( function_exists( 'remove_action' ) ) {
					remove_action( 'wp_head', '_admin_bar_bump_cb' );
				}
			},
			0
		);
		add_action( 'init', 'ad_universe_register_slug_rewrites', 5 );
		add_action( 'template_redirect', 'ad_universe_normalize_slug_route', 0 );
		add_action( 'wp_enqueue_scripts', 'ad_universe_disable_admin_bar_globally', PHP_INT_MAX );
		add_action( 'admin_enqueue_scripts', 'ad_universe_disable_admin_bar_globally', PHP_INT_MAX );
	}
	if ( function_exists( 'add_filter' ) ) {
		add_filter( 'show_admin_bar', '__return_false', PHP_INT_MAX );
		add_filter( 'admin_bar_menu', '__return_false', PHP_INT_MAX );
		add_filter(
			'body_class',
			static fn( array $classes ): array => array_values( array_diff( $classes, array( 'admin-bar' ) ) ),
			PHP_INT_MAX
		);
		add_filter(
			'admin_body_class',
			static fn( string $cls ): string => trim( str_replace( 'admin-bar', '', $cls ) )
		);
		add_filter(
			'query_vars',
			static function ( array $vars ): array {
				$vars[] = 'ad_company_slug';
				$vars[] = 'ad_portal_route';
				return $vars;
			}
		);
		add_filter(
			'redirect_canonical',
			static function ( $redirect_url ) {
				if ( ad_universe_is_wp_system_route() ) {
					return $redirect_url;
				}
				if ( ad_universe_is_owner_portal_request() || isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ) || null !== ad_universe_resolve_company_by_request_slug() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					return false;
				}
				return $redirect_url;
			}
		);
		add_filter(
			'pre_handle_404',
			static function ( bool $preempt ): bool {
				if ( ad_universe_is_wp_system_route() ) {
					return $preempt;
				}
				if ( ad_universe_is_owner_portal_request() || isset( $_GET['ad_portal'] ) || isset( $_GET['ad_owner'] ) || null !== ad_universe_resolve_company_by_request_slug() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					return true;
				}
				return $preempt;
			}
		);
	}
	AD_Universe_Portal_Auth::init();
	AD_Universe_Comm_Gateway::init();
	AD_Universe_ERP_API::init();
	AD_Universe_WooCommerce_Hooks::init();
	AD_Universe_Service_Booking::init();
	AD_Universe_Shortcodes::init();
	AD_Universe_SEO_Schema::init();
	AD_Universe_Elementor_Widgets::init();
	AD_Universe_Admin_Page::init();
}
add_action( 'plugins_loaded', 'ad_universe_core_init' );
