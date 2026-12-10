<?php
/**
 * WooCommerce Product Card Template (Pop-Out AD Sales & Service Style)
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $product;

if ( ! is_a( $product, 'WC_Product' ) || ! $product->is_visible() ) {
	return;
}

$product_id    = $product->get_id();
$discount_text = ad_universe_get_discount_badge( $product );
$permalink     = get_permalink( $product_id );
?>
<article <?php wc_product_class( 'mockup-product-card', $product ); ?>>
	<?php if ( '' !== $discount_text ) : ?>
		<span class="card-discount-badge"><?php echo esc_html( $discount_text ); ?></span>
	<?php endif; ?>

	<a href="<?php echo esc_url( $permalink ); ?>" class="card-image-box" aria-label="<?php echo esc_attr( $product->get_name() ); ?>">
		<?php
		if ( has_post_thumbnail( $product_id ) ) {
			echo $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'card-img', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo '<img src="' . esc_url( ad_universe_asset_url( 'img/products/product-brio-ro.svg' ) ) . '" alt="' . esc_attr( $product->get_name() ) . '" class="card-img" loading="lazy">';
		}
		?>
	</a>

	<h3 class="card-prod-name">
		<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
	</h3>

	<div class="card-prod-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>

	<div class="card-actions-dock">
		<button type="button"
			class="circle-action-btn ad-wishlist-toggle"
			data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
			onclick="ADUniverseUI.toggleWishlist('<?php echo esc_js( (string) $product_id ); ?>', this)"
			title="<?php esc_attr_e( 'Save to Wishlist', 'ad-universe' ); ?>"
			aria-label="<?php esc_attr_e( 'Save to Wishlist', 'ad-universe' ); ?>">
			<i class="fa-regular fa-heart" aria-hidden="true"></i>
		</button>

		<?php if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) : ?>
			<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
				data-quantity="1"
				data-product_id="<?php echo esc_attr( (string) $product_id ); ?>"
				data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
				class="circle-action-btn bag-black add_to_cart_button ajax_add_to_cart"
				title="<?php esc_attr_e( 'Add to Bag', 'ad-universe' ); ?>"
				aria-label="<?php esc_attr_e( 'Add to Bag', 'ad-universe' ); ?>">
				<i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
			</a>
		<?php else : ?>
			<a href="<?php echo esc_url( $permalink ); ?>" class="circle-action-btn bag-black" title="<?php esc_attr_e( 'View Options', 'ad-universe' ); ?>" aria-label="<?php esc_attr_e( 'View Options', 'ad-universe' ); ?>">
				<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
			</a>
		<?php endif; ?>
	</div>
</article>
