<?php
/**
 * WooCommerce Single Product Template
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ad_settings = ad_universe_get_settings();
?>
<main class="app-viewport" role="main">
	<?php
	do_action( 'woocommerce_before_main_content' );

	while ( have_posts() ) :
		the_post();
		global $product;
		if ( ! is_a( $product, 'WC_Product' ) ) {
			continue;
		}
		$product_id    = $product->get_id();
		$discount_text = ad_universe_get_discount_badge( $product );
		$warranty      = (string) get_post_meta( $product_id, '_ad_warranty_period', true );
		$wa_num        = preg_replace( '/\D+/', '', $ad_settings['whatsapp'] );
		$wa_msg        = sprintf(
			'Hello AD Sales & Service, I want to enquire/order: %s (Price: %s) - %s',
			$product->get_name(),
			wp_strip_all_tags( wc_price( (float) $product->get_price() ) ),
			get_permalink( $product_id )
		);
		$wa_url        = 'https://wa.me/' . $wa_num . '?text=' . rawurlencode( $wa_msg );
		?>
		<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'ad-single-product-wrap', $product ); ?>>
			<div class="detail-top-nav">
				<a href="<?php echo esc_url( ad_universe_get_shop_url() ); ?>" class="icon-circle-btn white-btn" title="<?php esc_attr_e( 'Back to Catalog', 'ad-universe' ); ?>" aria-label="<?php esc_attr_e( 'Back to Catalog', 'ad-universe' ); ?>">
					<i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
				</a>
				<?php if ( '' !== $discount_text ) : ?>
					<span class="card-discount-badge static-badge"><?php echo esc_html( $discount_text ); ?></span>
				<?php endif; ?>
				<button type="button"
					class="icon-circle-btn white-btn ad-wishlist-toggle"
					data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
					onclick="ADUniverseUI.toggleWishlist('<?php echo esc_js( (string) $product_id ); ?>', this)"
					aria-label="<?php esc_attr_e( 'Save to Wishlist', 'ad-universe' ); ?>">
					<i class="fa-regular fa-heart" aria-hidden="true"></i>
				</button>
			</div>

			<div class="ad-single-product-grid">
				<div class="ad-single-stage-card">
					<?php do_action( 'woocommerce_before_single_product_summary' ); ?>
				</div>

				<div class="detail-bottom-card">
					<?php do_action( 'woocommerce_before_single_product' ); ?>
					<div class="ad-sku-line">
						<?php if ( $product->get_sku() ) : ?>
							<span><?php echo esc_html( 'SKU: ' . $product->get_sku() ); ?></span>
						<?php endif; ?>
						<span><?php echo $product->is_in_stock() ? esc_html__( 'In Stock · Vadodara Dispatch', 'ad-universe' ) : esc_html__( 'Out of Stock', 'ad-universe' ); ?></span>
					</div>

					<h1 class="detail-title"><?php the_title(); ?></h1>
					<div class="detail-price-main"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>

					<?php if ( '' !== $warranty ) : ?>
						<div class="ad-warranty-pill">
							<i class="fa-solid fa-shield-check" aria-hidden="true"></i>
							<span><?php echo esc_html( $warranty ); ?></span>
						</div>
					<?php endif; ?>

					<div class="detail-desc">
						<?php echo wp_kses_post( apply_filters( 'woocommerce_short_description', $post->post_excerpt ) ); ?>
					</div>

					<div class="ad-wc-add-to-cart">
						<?php woocommerce_template_single_add_to_cart(); ?>
					</div>

					<div class="ad-single-extra-actions">
						<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer" class="detail-buy-button whatsapp-btn">
							<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
							<?php esc_html_e( 'Order / Enquire via WhatsApp', 'ad-universe' ); ?>
						</a>
						<a href="<?php echo esc_url( ad_universe_get_page_url_by_slug( 'book-doorstep-service', '/#doorstep-service' ) ); ?>" class="detail-buy-button secondary-pill">
							<i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
							<?php esc_html_e( 'Book Installation / Service', 'ad-universe' ); ?>
						</a>
					</div>
				</div>
			</div>

			<div class="ad-white-card ad-product-tabs-card">
				<?php do_action( 'woocommerce_after_single_product_summary' ); ?>
			</div>
		</div>
	<?php endwhile; ?>

	<?php do_action( 'woocommerce_after_main_content' ); ?>
</main>
<?php
get_footer();
