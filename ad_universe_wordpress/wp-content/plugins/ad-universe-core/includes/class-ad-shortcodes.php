<?php
/**
 * Shortcodes: [ad_amc_plans], [ad_portal_gateway], [ad_catalog_showcase]
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Shortcodes {

	/**
	 * Register all shortcodes.
	 */
	public static function init(): void {
		add_shortcode( 'ad_amc_plans', array( __CLASS__, 'render_amc_plans' ) );
		add_shortcode( 'ad_portal_gateway', array( __CLASS__, 'render_portal_gateway' ) );
		add_shortcode( 'ad_catalog_showcase', array( __CLASS__, 'render_catalog_showcase' ) );
		add_shortcode( 'ad_storefront_app', array( __CLASS__, 'render_storefront_app' ) );
	}

	/**
	 * Render complete 4-Tab AD Sales & Service Storefront via [ad_storefront_app] shortcode.
	 */
	public static function render_storefront_app(): string {
		$tpl = function_exists( 'get_template_directory' ) ? get_template_directory() . '/template-parts/storefront-app.php' : '';
		if ( '' !== $tpl && is_file( $tpl ) ) {
			ob_start();
			include $tpl;
			return (string) ob_get_clean();
		}
		return self::render_catalog_showcase();
	}

	/**
	 * Render [ad_amc_plans] interactive pricing cards connected directly to WooCommerce SKUs.
	 */
	public static function render_amc_plans(): string {
		$plans       = AD_Universe_WooCommerce_Catalog::get_amc_plans_spec();
		$service_url = function_exists( 'ad_universe_get_page_url_by_slug' )
			? ad_universe_get_page_url_by_slug( 'book-doorstep-service', '#doorstep-service' )
			: '#doorstep-service';

		ob_start();
		?>
		<div class="ad-amc-wrapper">
			<div class="catalog-header">
				<h2 id="adAmcTitle" class="catalog-title"><?php esc_html_e( 'Annual Maintenance Contracts (AMC)', 'ad-universe-core' ); ?></h2>
				<span class="back-btn-pill"><?php esc_html_e( 'Vadodara Doorstep Care', 'ad-universe-core' ); ?></span>
			</div>

			<div class="ad-amc-grid">
				<?php foreach ( $plans as $plan ) : ?>
					<?php
					$wc_url = $service_url;
					$cta    = __( 'Book AMC Inspection', 'ad-universe-core' );
					if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
						$pid = wc_get_product_id_by_sku( $plan['sku'] );
						if ( $pid > 0 ) {
							$wc_url = get_permalink( $pid );
							$cta    = __( 'Subscribe via Checkout', 'ad-universe-core' );
						}
					}
					?>
					<article class="ad-amc-card <?php echo ! empty( $plan['popular'] ) ? 'popular' : ''; ?>">
						<span class="ad-amc-tag"><?php echo esc_html( $plan['tag'] ); ?></span>
						<h3><?php echo esc_html( $plan['title'] ); ?></h3>
						<div class="ad-amc-price">&#8377;<?php echo esc_html( $plan['price'] ); ?> <small style="font-size:13px;font-weight:600;color:#64748b;">/ <?php esc_html_e( 'year', 'ad-universe-core' ); ?></small></div>
						<ul class="ad-amc-list">
							<?php foreach ( $plan['features'] as $feat ) : ?>
								<li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo esc_html( $feat ); ?></li>
							<?php endforeach; ?>
						</ul>
						<a href="<?php echo esc_url( $wc_url ); ?>" class="detail-buy-button" style="margin-top:auto;">
							<?php echo esc_html( $cta ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
						</a>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render [ad_portal_gateway] enterprise portal coexistence bar.
	 */
	public static function render_portal_gateway(): string {
		$cust  = function_exists( 'ad_universe_resolve_portal_url' ) ? ad_universe_resolve_portal_url( 'customer' ) : add_query_arg( 'ad_portal', 'customer', home_url( '/' ) );
		$tech  = function_exists( 'ad_universe_resolve_portal_url' ) ? ad_universe_resolve_portal_url( 'technician' ) : add_query_arg( 'ad_portal', 'technician', home_url( '/' ) );
		$staff = function_exists( 'ad_universe_resolve_portal_url' ) ? ad_universe_resolve_portal_url( 'staff' ) : add_query_arg( 'ad_portal', 'staff', home_url( '/' ) );
		$plat  = function_exists( 'ad_universe_resolve_portal_url' ) ? ad_universe_resolve_portal_url( 'platform' ) : add_query_arg( 'ad_portal', 'platform', home_url( '/' ) );

		ob_start();
		?>
		<div class="ad-portal-gateway-card">
			<div>
				<h3 style="margin-bottom:4px;"><?php esc_html_e( 'AD Universe Enterprise Portals', 'ad-universe-core' ); ?></h3>
				<p style="font-size:13px;color:rgba(255,255,255,0.75);"><?php esc_html_e( 'Direct secure access to Customer Tracking, Field Technician App, CRM/Billing ERP & Platform Control.', 'ad-universe-core' ); ?></p>
			</div>
			<div class="ad-portal-links-row">
				<a href="<?php echo esc_url( $cust ); ?>" class="portal-pill-btn portal-cust">
					<i class="fa-solid fa-user-check" aria-hidden="true"></i> <?php esc_html_e( 'Customer Portal', 'ad-universe-core' ); ?>
				</a>
				<a href="<?php echo esc_url( $tech ); ?>" class="portal-pill-btn portal-tech">
					<i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> <?php esc_html_e( 'Technician App', 'ad-universe-core' ); ?>
				</a>
				<a href="<?php echo esc_url( $staff ); ?>" class="back-btn-pill">
					<i class="fa-solid fa-building-shield" aria-hidden="true"></i> <?php esc_html_e( 'Staff / Admin / CRM', 'ad-universe-core' ); ?>
				</a>
				<a href="<?php echo esc_url( $plat ); ?>" class="back-btn-pill">
					<i class="fa-solid fa-microchip" aria-hidden="true"></i> <?php esc_html_e( 'Platform Owner', 'ad-universe-core' ); ?>
				</a>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render [ad_catalog_showcase] with live WooCommerce query or safe fallback showcase.
	 *
	 * @param array<string,string> $atts Shortcode attributes.
	 */
	public static function render_catalog_showcase( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'limit'    => '8',
				'category' => '',
			),
			$atts,
			'ad_catalog_showcase'
		);

		$limit = max( 1, min( 24, absint( $atts['limit'] ) ) );

		if ( function_exists( 'wc_get_products' ) && class_exists( 'WooCommerce' ) ) {
			$args = array(
				'status' => 'publish',
				'limit'  => $limit,
				'return' => 'ids',
			);
			if ( '' !== $atts['category'] ) {
				$args['category'] = array( sanitize_title( $atts['category'] ) );
			}
			$ids = wc_get_products( $args );
			if ( ! empty( $ids ) ) {
				$terms = get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'hide_empty' => true,
						'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
					)
				);
				$shop_url = function_exists( 'ad_universe_get_shop_url' ) ? ad_universe_get_shop_url() : home_url( '/shop/' );

				ob_start();
				if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
					echo '<nav class="category-pill-row" aria-label="' . esc_attr__( 'Categories', 'ad-universe-core' ) . '">';
					echo '<a href="' . esc_url( $shop_url ) . '" class="cat-chip active">' . esc_html__( 'All Items', 'ad-universe-core' ) . '</a>';
					foreach ( $terms as $term ) {
						echo '<a href="' . esc_url( get_term_link( $term ) ) . '" class="cat-chip">' . esc_html( $term->name ) . '</a>';
					}
					echo '</nav>';
				}

				echo '<div class="catalog-grid">';
				foreach ( $ids as $pid ) {
					$post_obj = get_post( $pid );
					if ( ! $post_obj ) {
						continue;
					}
					$GLOBALS['post'] = $post_obj; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
					setup_postdata( $post_obj );
					if ( function_exists( 'wc_setup_product_data' ) ) {
						wc_setup_product_data( $post_obj );
					}
					wc_get_template_part( 'content', 'product' );
				}
				wp_reset_postdata();
				echo '</div>';
				return (string) ob_get_clean();
			}
		}

		// Clean interactive client-filterable preview when WooCommerce products aren't seeded yet.
		$items      = array_slice( AD_Universe_WooCommerce_Catalog::get_products_spec(), 0, $limit );
		$categories = array();
		foreach ( $items as $item ) {
			$slug = sanitize_title( (string) $item['category'] );
			$categories[ $slug ] = (string) $item['category'];
		}
		$theme_uri = function_exists( 'get_template_directory_uri' ) ? get_template_directory_uri() : '';

		ob_start();
		?>
		<div class="search-pill-box">
			<i class="fa-solid fa-magnifying-glass search-icon-left" aria-hidden="true"></i>
			<input type="search" id="adLocalCatalogSearch" class="search-pill-input" placeholder="<?php esc_attr_e( 'Search purifiers, membranes, filters, pumps...', 'ad-universe-core' ); ?>">
		</div>

		<div class="category-pill-row">
			<button type="button" class="cat-chip ad-local-cat-chip active" data-cat="all" onclick="ADUniverseUI.filterLocalCatalog('all', this)">
				<?php esc_html_e( 'All Items', 'ad-universe-core' ); ?>
			</button>
			<?php foreach ( $categories as $cslug => $cname ) : ?>
				<button type="button" class="cat-chip ad-local-cat-chip" data-cat="<?php echo esc_attr( $cslug ); ?>" onclick="ADUniverseUI.filterLocalCatalog('<?php echo esc_js( $cslug ); ?>', this)">
					<?php echo esc_html( $cname ); ?>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="catalog-grid ad-showcase-grid">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$reg      = (float) $item['regular_price'];
				$sale     = (float) $item['sale_price'];
				$pct      = ( $reg > 0 && $sale < $reg ) ? '-' . (int) round( ( ( $reg - $sale ) / $reg ) * 100 ) . '%' : '';
				$cat_slug = sanitize_title( (string) $item['category'] );
				$img_src  = $theme_uri . '/assets/img/products/' . rawurlencode( (string) $item['image_file'] );
				?>
				<article class="mockup-product-card" data-category="<?php echo esc_attr( $cat_slug ); ?>" data-title="<?php echo esc_attr( (string) $item['name'] ); ?>">
					<?php if ( '' !== $pct ) : ?>
						<span class="card-discount-badge"><?php echo esc_html( $pct ); ?></span>
					<?php endif; ?>
					<div class="card-image-box">
						<img src="<?php echo esc_url( $img_src ); ?>" alt="<?php echo esc_attr( (string) $item['name'] ); ?>" class="card-img" loading="lazy">
					</div>
					<h3 class="card-prod-name"><?php echo esc_html( (string) $item['name'] ); ?></h3>
					<div class="card-prod-price">
						&#8377;<?php echo esc_html( number_format_i18n( $sale ) ); ?>
						<span>&#8377;<?php echo esc_html( number_format_i18n( $reg ) ); ?></span>
					</div>
					<div class="card-actions-dock">
						<button type="button" class="circle-action-btn ad-wishlist-toggle" data-product-id="<?php echo esc_attr( (string) $item['sku'] ); ?>" onclick="ADUniverseUI.toggleWishlist('<?php echo esc_js( (string) $item['sku'] ); ?>')" title="<?php esc_attr_e( 'Save to Wishlist', 'ad-universe-core' ); ?>">
							<i class="fa-regular fa-heart" aria-hidden="true"></i>
						</button>
						<a href="#doorstep-service" class="circle-action-btn bag-black" title="<?php esc_attr_e( 'Enquire / Book', 'ad-universe-core' ); ?>">
							<i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
						</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
