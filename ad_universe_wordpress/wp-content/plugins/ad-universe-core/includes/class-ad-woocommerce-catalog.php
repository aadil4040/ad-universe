<?php
/**
 * Idempotent WooCommerce Catalog, AMC Plans & Pages Seeder for AD Universe
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_WooCommerce_Catalog {

	/**
	 * Official AD Sales & Service product definitions.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_products_spec(): array {
		return array(
			array(
				'sku'           => 'AD-P1',
				'name'          => 'Brio Copper + Alkaline RO',
				'category'      => 'RO Purifiers',
				'regular_price' => '14500',
				'sale_price'    => '9499',
				'warranty'      => '1 Year Comprehensive Warranty + Free Vadodara Installation',
				'featured'      => true,
				'image_file'    => 'product-brio-ro.png',
				'short_desc'    => '10-Stage RO+UV+UF+Copper+Alkaline purification. Restores active minerals & pH 8.5+. Includes 1-yr Vadodara warranty.',
				'description'   => 'Engineered for high-TDS Vadodara borewell and municipal water. Combines multi-stage RO filtration, UV disinfection, active copper infusion, and pH-balancing alkaline mineral cartridge with food-grade 10L storage tank.',
			),
			array(
				'sku'           => 'AD-P2',
				'name'          => 'Aqua Grand+ 10L RO',
				'category'      => 'RO Purifiers',
				'regular_price' => '11000',
				'sale_price'    => '6999',
				'warranty'      => '1 Year Warranty + Auto-Flush Controller',
				'featured'      => false,
				'image_file'    => 'product-aqua-grand.png',
				'short_desc'    => 'High-TDS specialist for Vadodara borewell water. Filmtec membrane with auto-flush sensor.',
				'description'   => 'Reliable 10-litre domestic RO purifier with auto-flush technology, TDS controller, and smart tank-full indicator designed for Indian homes.',
			),
			array(
				'sku'           => 'AD-P3',
				'name'          => 'Filmtec 80 GPD Membrane',
				'category'      => 'Membranes',
				'regular_price' => '2200',
				'sale_price'    => '1350',
				'warranty'      => 'Genuine OEM Element · Up to 2000 PPM TDS',
				'featured'      => false,
				'image_file'    => 'product-filmtec-membrane.png',
				'short_desc'    => 'USA-grade Polyamide TFC membrane with 98% salt rejection. Restores crisp sweet taste.',
				'description'   => 'Original 80 GPD thin-film composite RO membrane suitable for standard domestic 1812 membrane housings. Ideal for high-TDS borewell water up to 2000 PPM.',
			),
			array(
				'sku'           => 'AD-P4',
				'name'          => '100 GPD Booster Pump 24V',
				'category'      => 'Filters & Pumps',
				'regular_price' => '2600',
				'sale_price'    => '1650',
				'warranty'      => '6 Months Replacement Warranty',
				'featured'      => false,
				'image_file'    => 'product-booster-pump.png',
				'short_desc'    => '100% pure copper winding, 130 PSI working pressure, vibration-free silent performance.',
				'description'   => 'Heavy-duty 24V DC diaphragm booster pump built with 100% copper winding for consistent high flow and silent operation across domestic RO systems.',
			),
			array(
				'sku'           => 'AD-P5',
				'name'          => '4-Stage Pre-Filter Kit',
				'category'      => 'Filters & Pumps',
				'regular_price' => '1500',
				'sale_price'    => '899',
				'warranty'      => 'Complete 1-Service Filter Set',
				'featured'      => false,
				'image_file'    => 'product-prefilter-kit.png',
				'short_desc'    => 'Spun PP Candle + Sediment filter + Coconut Carbon Block + Teflon tape & connectors.',
				'description'   => 'Complete annual inline service kit including 10-inch spun polypropylene candle, sediment filter, activated coconut-shell carbon cartridge, elbows, and Teflon tape.',
			),
			array(
				'sku'           => 'AD-P6',
				'name'          => 'Bio+ Alkaline Mineral Filter',
				'category'      => 'Alkaline Systems',
				'regular_price' => '1100',
				'sale_price'    => '650',
				'warranty'      => 'Food-Grade NSF Media Cartridge',
				'featured'      => false,
				'image_file'    => 'product-alkaline-filter.png',
				'short_desc'    => 'Enriches filtered water with Ca, Mg, K minerals with negative ORP anti-oxidant power.',
				'description'   => 'Multi-mineral alkaline inline cartridge that balances drinking water pH between 8.0 and 8.8 while replenishing Calcium, Magnesium, and Potassium.',
			),
			array(
				'sku'           => 'AD-P7',
				'name'          => 'Washing Machine Drain Motor',
				'category'      => 'Appliances',
				'regular_price' => '1250',
				'sale_price'    => '750',
				'warranty'      => '3 Months Spare Warranty',
				'featured'      => false,
				'image_file'    => 'product-drain-motor.png',
				'short_desc'    => 'Heavy duty actuator motor compatible with LG, Samsung, Whirlpool top-load washers.',
				'description'   => 'OEM-grade drain tractor motor compatible with popular fully-automatic top-load washing machines serviced by AD Sales & Service technicians.',
			),
			array(
				'sku'           => 'AD-P8',
				'name'          => 'Gas Geyser Solenoid Valve',
				'category'      => 'Appliances',
				'regular_price' => '950',
				'sale_price'    => '580',
				'warranty'      => 'Tested High-Safety Ignition Assembly',
				'featured'      => false,
				'image_file'    => 'product-solenoid-valve.png',
				'short_desc'    => 'Dual-pulse spark ignition sensor with heavy duty magnetic valve for instant geysers.',
				'description'   => 'Precision-tested DC solenoid gas valve replacement for 6L and 10L instant LPG/PNG gas geysers.',
			),
			array(
				'sku'           => 'AD-AMC-SILVER',
				'name'          => 'Silver RO Care AMC (1 Year)',
				'category'      => 'AMC Plans',
				'regular_price' => '2499',
				'sale_price'    => '1799',
				'warranty'      => '3 Scheduled Visits + Unlimited Breakdown Calls',
				'featured'      => false,
				'virtual'       => true,
				'image_file'    => 'product-prefilter-kit.png',
				'short_desc'    => 'Includes 3 preventive maintenance visits, sediment & carbon filter kit, and priority Vadodara technician dispatch.',
				'description'   => 'Comprehensive 1-Year Silver Preventive Maintenance Plan covering 3 scheduled cleanings, pre-filter candle & inline sediment/carbon replacements, plus zero visiting fee on breakdowns.',
			),
			array(
				'sku'           => 'AD-AMC-GOLD',
				'name'          => 'Gold RO Complete AMC (1 Year)',
				'category'      => 'AMC Plans',
				'regular_price' => '4500',
				'sale_price'    => '3499',
				'warranty'      => 'Membrane + Electrical Parts + 4 Quarterly Visits',
				'featured'      => false,
				'virtual'       => true,
				'image_file'    => 'product-brio-ro.png',
				'short_desc'    => 'All filters, Filmtec RO membrane, booster pump & SMPS electrical coverage with 4 quarterly PM visits.',
				'description'   => 'Complete peace-of-mind Gold Annual Maintenance Contract covering all consumables, 1 RO membrane replacement, booster pump/adapter electrical coverage, and 4 scheduled preventive checkups.',
			),
			array(
				'sku'           => 'AD-AMC-COPPER',
				'name'          => 'Copper + Alkaline Pro AMC (1 Year)',
				'category'      => 'AMC Plans',
				'regular_price' => '5500',
				'sale_price'    => '4299',
				'warranty'      => 'Full Coverage + Alkaline/Copper Media + Same-Day SLA',
				'featured'      => false,
				'virtual'       => true,
				'image_file'    => 'product-alkaline-filter.png',
				'short_desc'    => 'Full RO coverage including Copper + Alkaline mineral cartridges, quarterly PM & priority Vadodara dispatch.',
				'description'   => 'Designed for Copper & Alkaline RO systems—covers membrane, pump, SMPS, pre-filters, copper/alkaline media recharge, TDS audit & priority doorstep service across Vadodara.',
			),
		);
	}

	/**
	 * AMC Plan display spec for shortcode & pages (maps to WooCommerce SKUs).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_amc_plans_spec(): array {
		return array(
			array(
				'sku'      => 'AD-AMC-SILVER',
				'title'    => 'Silver Care AMC',
				'tag'      => 'ESSENTIAL',
				'price'    => '1,799',
				'popular'  => false,
				'features' => array(
					'3 Scheduled Preventive Visits / Year',
					'Spun, Sediment & Carbon Filters Included',
					'Zero Visiting Charges on Breakdowns',
					'TDS & Pressure Calibration Check',
				),
			),
			array(
				'sku'      => 'AD-AMC-GOLD',
				'title'    => 'Gold Complete AMC',
				'tag'      => 'MOST POPULAR',
				'price'    => '3,499',
				'popular'  => true,
				'features' => array(
					'4 Quarterly Preventive Maintenance Visits',
					'All Filters + Genuine RO Membrane Included',
					'Booster Pump, SMPS & Solenoid Coverage',
					'Priority Vadodara Technician Dispatch',
				),
			),
			array(
				'sku'      => 'AD-AMC-COPPER',
				'title'    => 'Copper + Alkaline Pro',
				'tag'      => 'VIP SHIELD',
				'price'    => '4,299',
				'popular'  => false,
				'features' => array(
					'Everything in Gold Complete AMC',
					'Copper & Bio+ Alkaline Cartridge Recharge',
					'pH & ORP Mineral Audit on Every Visit',
					'WhatsApp & Portal Reminders + GST Invoice',
				),
			),
		);
	}

	/**
	 * Seed WooCommerce categories, products & core WordPress pages idempotently.
	 *
	 * @return array<string,mixed>
	 */
	public static function seed_all(): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return array( 'success' => false, 'message' => __( 'Insufficient permissions.', 'ad-universe-core' ) );
		}

		$pages_created    = self::seed_pages();
		$products_created = 0;
		$products_updated = 0;
		$inv_seeded       = self::seed_internal_inventory();
		$wc_notice        = '';

		if ( class_exists( 'WooCommerce' ) && class_exists( 'WC_Product_Simple' ) ) {
			$category_ids = array();
			$specs        = self::get_products_spec();

			foreach ( $specs as $spec ) {
				$cat_name = (string) $spec['category'];
				if ( ! isset( $category_ids[ $cat_name ] ) ) {
					$term = term_exists( $cat_name, 'product_cat' );
					if ( ! $term ) {
						$term = wp_insert_term( $cat_name, 'product_cat' );
					}
					if ( ! is_wp_error( $term ) && isset( $term['term_id'] ) ) {
						$category_ids[ $cat_name ] = (int) $term['term_id'];
					}
				}

				$existing_id = wc_get_product_id_by_sku( $spec['sku'] );
				if ( $existing_id > 0 ) {
					$product = wc_get_product( $existing_id );
					if ( ! $product ) {
						continue;
					}
					++$products_updated;
				} else {
					$product = new WC_Product_Simple();
					$product->set_sku( $spec['sku'] );
					++$products_created;
				}

				$product->set_name( $spec['name'] );
				$product->set_status( 'publish' );
				$product->set_catalog_visibility( 'visible' );
				$product->set_short_description( $spec['short_desc'] );
				$product->set_description( $spec['description'] );
				$product->set_regular_price( (string) $spec['regular_price'] );
				$product->set_sale_price( (string) $spec['sale_price'] );
				$product->set_price( (string) $spec['sale_price'] );
				$product->set_stock_status( 'instock' );
				$product->set_manage_stock( false );
				$product->set_featured( ! empty( $spec['featured'] ) );
				$product->set_virtual( ! empty( $spec['virtual'] ) );

				if ( isset( $category_ids[ $cat_name ] ) ) {
					$product->set_category_ids( array( $category_ids[ $cat_name ] ) );
				}

				if ( ! $product->get_image_id() && ! empty( $spec['image_file'] ) ) {
					$att_id = self::ensure_product_attachment( (string) $spec['image_file'], (string) $spec['name'], (string) $spec['sku'] );
					if ( $att_id > 0 ) {
						$product->set_image_id( $att_id );
					}
				}

				$saved_id = $product->save();
				if ( $saved_id > 0 && ! empty( $spec['warranty'] ) ) {
					update_post_meta( $saved_id, '_ad_warranty_period', sanitize_text_field( (string) $spec['warranty'] ) );
				}
			}
		} else {
			$wc_notice = sprintf(
				/* translators: 1: internal stock SKUs seeded, 2: pages created */
				__( 'AD Inventory (%1$d SKUs) & %2$d WordPress Pages created cleanly! Storefront works right now; install & activate WooCommerce anytime and click this button again to sync WooCommerce checkout products.', 'ad-universe-core' ),
				$inv_seeded,
				$pages_created
			);
		}

		return array(
			'success'          => true,
			'pages_created'    => $pages_created,
			'inv_seeded'       => $inv_seeded,
			'products_created' => $products_created,
			'products_updated' => $products_updated,
			'message'          => '' !== $wc_notice
				? $wc_notice
				: sprintf(
					/* translators: 1: products created, 2: products updated, 3: pages created */
					__( 'Catalog sync complete: %1$d WooCommerce products created, %2$d updated, %3$d pages created (+ %4$d inventory SKUs).', 'ad-universe-core' ),
					$products_created,
					$products_updated,
					$pages_created,
					$inv_seeded
				),
		);
	}

	/**
	 * Seed real storefront products into {$wpdb->prefix}ad_inventory so Portal Inventory works even without WooCommerce.
	 */
	public static function seed_internal_inventory(): int {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
			return 0;
		}
		$table = $wpdb->prefix . 'ad_inventory';
		$cid   = class_exists( 'AD_Universe_Security' ) ? AD_Universe_Security::get_company_id() : 1;
		$added = 0;

		foreach ( array_slice( self::get_products_spec(), 0, 8 ) as $spec ) {
			$sku = (string) $spec['sku'];
			$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE company_id = %d AND part_code = %s LIMIT 1", $cid, $sku ) );
			if ( $exists > 0 ) {
				continue;
			}
			$sale = (float) $spec['sale_price'];
			$wpdb->insert(
				$table,
				array(
					'company_id'    => $cid,
					'part_code'     => $sku,
					'name'          => (string) $spec['name'],
					'category'      => (string) $spec['category'],
					'item_type'     => 'physical',
					'cost_price'    => round( $sale * 0.72, 2 ),
					'selling_price' => $sale,
					'gst_pct'       => 18.00,
					'stock_qty'     => 10.00,
					'reorder_level' => 3.00,
					'is_active'     => 1,
					'created_at'    => current_time( 'mysql' ),
				)
			);
			++$added;
		}
		return $added;
	}

	/**
	 * Ensure core AD Universe pages exist without duplicating already-published pages.
	 */
	public static function seed_pages(): int {
		$pages = array(
			array(
				'slug'     => 'book-doorstep-service',
				'title'    => 'Book Doorstep Service',
				'content'  => '[ad_service_booking]',
				'template' => 'page-templates/template-doorstep-service.php',
			),
			array(
				'slug'     => 'amc-plans',
				'title'    => 'AMC Maintenance Plans',
				'content'  => '[ad_amc_plans]',
				'template' => 'page-templates/template-amc-plans.php',
			),
			array(
				'slug'     => 'enterprise-portals',
				'title'    => 'Enterprise Portals',
				'content'  => '[ad_portal_gateway]',
				'template' => '',
			),
		);

		$created = 0;
		foreach ( $pages as $p ) {
			$existing = get_page_by_path( $p['slug'] );
			if ( $existing instanceof WP_Post ) {
				continue;
			}
			$page_id = wp_insert_post(
				array(
					'post_title'   => $p['title'],
					'post_name'    => $p['slug'],
					'post_content' => $p['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( ! is_wp_error( $page_id ) && $page_id > 0 ) {
				if ( '' !== $p['template'] ) {
					update_post_meta( $page_id, '_wp_page_template', $p['template'] );
				}
				++$created;
			}
		}
		return $created;
	}

	/**
	 * Import bundled PNG product image into Media Library cleanly & idempotently.
	 */
	private static function ensure_product_attachment( string $filename, string $title, string $sku ): int {
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'posts_per_page' => 1,
				'meta_key'       => '_ad_seed_image_file',
				'meta_value'     => sanitize_text_field( $filename ),
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $existing ) ) {
			return (int) $existing[0];
		}

		$src = get_template_directory() . '/assets/img/products/' . basename( $filename );
		if ( ! is_file( $src ) || ! is_readable( $src ) ) {
			return 0;
		}

		$bytes = file_get_contents( $src );
		if ( false === $bytes ) {
			return 0;
		}

		$upload = wp_upload_bits( sanitize_file_name( $filename ), null, $bytes );
		if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
			return 0;
		}

		$filetype = wp_check_filetype( $upload['file'], null );
		$att_id   = wp_insert_attachment(
			array(
				'post_mime_type' => $filetype['type'] ?: 'image/png',
				'post_title'     => sanitize_text_field( $title ),
				'post_status'    => 'inherit',
			),
			$upload['file']
		);

		if ( is_wp_error( $att_id ) || $att_id <= 0 ) {
			return 0;
		}

		if ( defined( 'ABSPATH' ) && is_file( ABSPATH . 'wp-admin/includes/image.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$meta = wp_generate_attachment_metadata( $att_id, $upload['file'] );
			wp_update_attachment_metadata( $att_id, $meta );
		}

		update_post_meta( $att_id, '_ad_seed_image_file', sanitize_text_field( $filename ) );
		update_post_meta( $att_id, '_ad_source_sku', sanitize_text_field( $sku ) );
		return (int) $att_id;
	}
}
