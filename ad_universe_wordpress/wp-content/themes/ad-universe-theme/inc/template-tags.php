<?php
/**
 * AD Universe Theme Template Helpers (Local-First Relative/WP URL Resolution)
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve consolidated AD Universe brand/portal settings dynamically for local WP or live domain.
 *
 * @return array<string,string>
 */
function ad_universe_get_settings(): array {
	$plugin_opts = get_option( 'ad_universe_core_settings', array() );
	if ( ! is_array( $plugin_opts ) ) {
		$plugin_opts = array();
	}

	$portal_mode = (string) ( $plugin_opts['portal_mode'] ?? 'wp_local' );
	$saas_domain = rtrim( (string) ( $plugin_opts['saas_domain'] ?? '' ), '/' );

	$resolve = static function ( string $role ) use ( $portal_mode, $saas_domain ): string {
		if ( function_exists( 'ad_universe_resolve_portal_url' ) ) {
			return ad_universe_resolve_portal_url( $role );
		}
		if ( 'saas_bridge' === $portal_mode ) {
			$map = array(
				'customer'   => '/customer/login.php',
				'technician' => '/technician/login.php',
				'staff'      => '/login.php',
				'platform'   => '/platform/login.php',
			);
			$rel = ltrim( $map[ $role ] ?? '/login.php', '/' );
			return '' !== $saas_domain ? $saas_domain . '/' . $rel : home_url( '/' . $rel );
		}
		return add_query_arg( 'ad_portal', $role, home_url( '/' ) );
	};

	return array(
		'portal_mode'     => $portal_mode,
		'saas_domain'     => $saas_domain,
		'brand_name'      => 'AD SALES & SERVICE',
		'brand_subtitle'  => (string) get_theme_mod( 'ad_universe_brand_subtitle', 'Vadodara, Gujarat · RO Solutions' ),
		'helpline'        => (string) ( $plugin_opts['helpline'] ?? get_theme_mod( 'ad_universe_helpline', '+917383576240' ) ),
		'whatsapp'        => (string) ( $plugin_opts['whatsapp'] ?? get_theme_mod( 'ad_universe_whatsapp', '917383576240' ) ),
		'customer_portal' => $resolve( 'customer' ),
		'tech_portal'     => $resolve( 'technician' ),
		'staff_portal'    => $resolve( 'staff' ),
	);
}

/**
 * Return safe asset URL inside theme.
 */
function ad_universe_asset_url( string $relative_path ): string {
	$clean = ltrim( $relative_path, '/' );
	return esc_url( get_template_directory_uri() . '/assets/' . $clean );
}

/**
 * Compute discount percentage label for a WooCommerce product (e.g. "-34%").
 *
 * @param object $product WC_Product instance.
 */
function ad_universe_get_discount_badge( $product ): string {
	if ( ! is_object( $product ) || ! method_exists( $product, 'is_on_sale' ) || ! $product->is_on_sale() ) {
		return '';
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
		return __( 'SALE', 'ad-universe' );
	}
	$pct = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
	return $pct > 0 ? '-' . $pct . '%' : '';
}

/**
 * Resolve shop page URL cleanly whether WooCommerce is active or running standalone/locally.
 */
function ad_universe_get_shop_url(): string {
	if ( class_exists( 'WooCommerce' ) && function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );
		if ( ! empty( $url ) && ( ! function_exists( 'wc_get_page_id' ) || -1 !== (int) wc_get_page_id( 'shop' ) ) ) {
			return (string) $url;
		}
		return add_query_arg( 'post_type', 'product', home_url( '/' ) );
	}
	$store_page = get_page_by_path( 'store' );
	if ( $store_page instanceof WP_Post && 'publish' === $store_page->post_status ) {
		return (string) get_permalink( $store_page );
	}
	return add_query_arg( 'ad_page', 'service', home_url( '/' ) );
}

/**
 * Resolve page URL by slug with local doorstep-service fallback.
 */
function ad_universe_get_page_url_by_slug( string $slug, string $fallback_query_or_anchor = '' ): string {
	$page = get_page_by_path( $slug );
	if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
		return (string) get_permalink( $page );
	}
	if ( '' !== $fallback_query_or_anchor ) {
		return $fallback_query_or_anchor;
	}
	return add_query_arg( 'ad_page', 'service', home_url( '/' ) );
}

/**
 * Default catalog spec when WooCommerce is not yet active or seeded.
 *
 * @return array<int,array<string,mixed>>
 */
function ad_universe_get_seed_catalog_spec(): array {
	return array(
		array(
			'sku'           => 'AD-P1',
			'name'          => 'Brio Copper + Alkaline RO',
			'category'      => 'RO Purifiers',
			'category_slug' => 'ro-purifiers',
			'price'         => '9499',
			'regular_price' => '14500',
			'discount'      => '-34%',
			'warranty'      => '1 Year Comprehensive Warranty + Free Vadodara Installation',
			'image'         => 'img/products/product-brio-ro.png',
			'featured'      => true,
			'short_desc'    => '10-Stage RO+UV+UF+Copper+Alkaline purification. Restores active minerals & pH 8.5+. Includes 1-yr Vadodara warranty.',
		),
		array(
			'sku'           => 'AD-P2',
			'name'          => 'Aqua Grand+ 10L RO',
			'category'      => 'RO Purifiers',
			'category_slug' => 'ro-purifiers',
			'price'         => '6999',
			'regular_price' => '11000',
			'discount'      => '-36%',
			'warranty'      => '1 Year Warranty + Auto-Flush Controller',
			'image'         => 'img/products/product-aqua-grand.png',
			'featured'      => false,
			'short_desc'    => 'High-TDS specialist for Vadodara borewell water. Filmtec membrane with auto-flush sensor.',
		),
		array(
			'sku'           => 'AD-P3',
			'name'          => 'Filmtec 80 GPD Membrane',
			'category'      => 'Membranes',
			'category_slug' => 'membranes',
			'price'         => '1350',
			'regular_price' => '2200',
			'discount'      => '-39%',
			'warranty'      => 'Genuine OEM Element · Up to 2000 PPM TDS',
			'image'         => 'img/products/product-filmtec-membrane.png',
			'featured'      => false,
			'short_desc'    => 'USA-grade Polyamide TFC membrane with 98% salt rejection. Restores crisp sweet taste.',
		),
		array(
			'sku'           => 'AD-P4',
			'name'          => '100 GPD Booster Pump 24V',
			'category'      => 'Filters & Pumps',
			'category_slug' => 'filters-pumps',
			'price'         => '1650',
			'regular_price' => '2600',
			'discount'      => '-37%',
			'warranty'      => '6 Months Replacement Warranty',
			'image'         => 'img/products/product-booster-pump.png',
			'featured'      => false,
			'short_desc'    => '100% pure copper winding, 130 PSI working pressure, vibration-free silent performance.',
		),
		array(
			'sku'           => 'AD-P5',
			'name'          => '4-Stage Pre-Filter Kit',
			'category'      => 'Filters & Pumps',
			'category_slug' => 'filters-pumps',
			'price'         => '899',
			'regular_price' => '1500',
			'discount'      => '-40%',
			'warranty'      => 'Complete 1-Service Filter Set',
			'image'         => 'img/products/product-prefilter-kit.png',
			'featured'      => false,
			'short_desc'    => 'Spun PP Candle + Sediment filter + Coconut Carbon Block + Teflon tape & connectors.',
		),
		array(
			'sku'           => 'AD-P6',
			'name'          => 'Bio+ Alkaline Mineral Filter',
			'category'      => 'Alkaline Systems',
			'category_slug' => 'alkaline-systems',
			'price'         => '650',
			'regular_price' => '1100',
			'discount'      => '-41%',
			'warranty'      => 'Food-Grade NSF Media Cartridge',
			'image'         => 'img/products/product-alkaline-filter.png',
			'featured'      => false,
			'short_desc'    => 'Enriches filtered water with Ca, Mg, K minerals with negative ORP anti-oxidant power.',
		),
		array(
			'sku'           => 'AD-P7',
			'name'          => 'Washing Machine Drain Motor',
			'category'      => 'Appliances',
			'category_slug' => 'appliances',
			'price'         => '750',
			'regular_price' => '1250',
			'discount'      => '-40%',
			'warranty'      => '3 Months Spare Warranty',
			'image'         => 'img/products/product-drain-motor.png',
			'featured'      => false,
			'short_desc'    => 'Heavy duty actuator motor compatible with LG, Samsung, Whirlpool top-load washers.',
		),
		array(
			'sku'           => 'AD-P8',
			'name'          => 'Gas Geyser Solenoid Valve',
			'category'      => 'Appliances',
			'category_slug' => 'appliances',
			'price'         => '580',
			'regular_price' => '950',
			'discount'      => '-39%',
			'warranty'      => 'Tested High-Safety Ignition Assembly',
			'image'         => 'img/products/product-solenoid-valve.png',
			'featured'      => false,
			'short_desc'    => 'Dual-pulse spark ignition sensor with heavy duty magnetic valve for instant geysers.',
		),
	);
}

/**
 * Render global 3-Language (EN / HI / GU) & Dark/Light Mode utility switcher.
 */
function ad_universe_render_utility_controls(): string {
	ob_start();
	?>
	<div class="ad-lang-switch" role="group" aria-label="<?php esc_attr_e( 'Language Switcher', 'ad-universe' ); ?>">
		<button type="button" class="ad-lang-btn active" data-ad-lang-btn="en" onclick="ADUniverseI18n && ADUniverseI18n.setLang('en')" aria-pressed="true">EN</button>
		<button type="button" class="ad-lang-btn" data-ad-lang-btn="hi" onclick="ADUniverseI18n && ADUniverseI18n.setLang('hi')" aria-pressed="false">हिंदी</button>
		<button type="button" class="ad-lang-btn" data-ad-lang-btn="gu" onclick="ADUniverseI18n && ADUniverseI18n.setLang('gu')" aria-pressed="false">ગુજ</button>
	</div>
	<button type="button" class="ad-theme-toggle" data-ad-theme-toggle="1" onclick="ADUniverseTheme && ADUniverseTheme.toggle()" aria-label="<?php esc_attr_e( 'Toggle Dark or Light Mode', 'ad-universe' ); ?>" aria-pressed="false">
		<i class="fa-solid fa-sun" aria-hidden="true"></i>
		<span><?php esc_html_e( 'Light', 'ad-universe' ); ?></span>
	</button>
	<?php
	return (string) ob_get_clean();
}
