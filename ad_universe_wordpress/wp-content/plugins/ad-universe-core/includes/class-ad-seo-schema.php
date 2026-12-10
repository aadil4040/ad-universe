<?php
/**
 * Technical SEO, Meta Description Fallback & JSON-LD Structured Data
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_SEO_Schema {

	/**
	 * Register head output hooks.
	 */
	public static function init(): void {
		add_action( 'wp_head', array( __CLASS__, 'render_head_metadata' ), 5 );
	}

	/**
	 * Output clean SEO meta tags (if no major SEO plugin active) + Schema.org JSON-LD.
	 */
	public static function render_head_metadata(): void {
		$has_seo_plugin = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' );
		if ( ! $has_seo_plugin ) {
			$desc = __( 'AD Universe & AD Sales & Service in Vadodara, Gujarat — Shop RO Water Purifiers, Alkaline Mineral Filters, Genuine OEM Spares & Certified Doorstep Service.', 'ad-universe-core' );
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}

		$schema = self::build_schema_graph();
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}

	/**
	 * Build Schema.org @graph array for LocalBusiness and active WooCommerce Product.
	 *
	 * @return array<string,mixed>
	 */
	public static function build_schema_graph(): array {
		$opts     = get_option( 'ad_universe_core_settings', array() );
		$helpline = is_array( $opts ) && ! empty( $opts['helpline'] ) ? (string) $opts['helpline'] : '+917383576240';

		$graph = array(
			array(
				'@type'       => 'LocalBusiness',
				'@id'         => trailingslashit( home_url( '/' ) ) . '#localbusiness',
				'name'        => 'AD Sales & Service (AD Universe)',
				'url'         => home_url( '/' ),
				'telephone'   => $helpline,
				'priceRange'  => '₹₹',
				'address'     => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => 'Yakutpura Headquarters',
					'addressLocality' => 'Vadodara',
					'addressRegion'   => 'GJ',
					'postalCode'      => '390006',
					'addressCountry'  => 'IN',
				),
				'areaServed'  => 'Vadodara, Gujarat',
				'description' => 'RO Water Purifiers, Copper + Alkaline Systems, OEM Membranes, Spare Parts, AMC Contracts and Certified Doorstep Repair in Vadodara.',
			),
		);

		if ( function_exists( 'is_product' ) && is_product() ) {
			global $product;
			if ( is_object( $product ) && method_exists( $product, 'get_name' ) ) {
				$graph[] = array(
					'@type'       => 'Product',
					'name'        => $product->get_name(),
					'sku'         => $product->get_sku(),
					'description' => wp_strip_all_tags( (string) $product->get_short_description() ),
					'offers'      => array(
						'@type'         => 'Offer',
						'priceCurrency' => 'INR',
						'price'         => (string) $product->get_price(),
						'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
						'url'           => get_permalink( $product->get_id() ),
					),
				);
			}
		}

		return array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);
	}
}
