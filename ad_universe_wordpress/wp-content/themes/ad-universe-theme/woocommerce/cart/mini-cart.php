<?php
/**
 * Custom WooCommerce Mini-Cart Drawer Contents
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_mini_cart' );

$ad_settings = ad_universe_get_settings();
$wa_num      = preg_replace( '/\D+/', '', $ad_settings['whatsapp'] );
?>

<?php if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() ) : ?>
	<div class="cart-items-scroll">
		<?php
		$wa_lines = array();
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

			if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				$product_name  = apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key );
				$thumbnail     = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'thumbnail', array( 'class' => 'cart-row-img' ) ), $cart_item, $cart_item_key );
				$product_price = apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key );
				$permalink     = $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '';

				$wa_lines[] = sprintf( '• %s (Qty: %d) - %s', wp_strip_all_tags( $product_name ), (int) $cart_item['quantity'], wp_strip_all_tags( $product_price ) );
				?>
				<div class="cart-row-item">
					<div class="cart-row-thumb"><?php echo wp_kses_post( $thumbnail ); ?></div>
					<div class="cart-row-info">
						<div class="cart-row-title">
							<?php if ( $permalink ) : ?>
								<a href="<?php echo esc_url( $permalink ); ?>"><?php echo wp_kses_post( $product_name ); ?></a>
							<?php else : ?>
								<?php echo wp_kses_post( $product_name ); ?>
							<?php endif; ?>
						</div>
						<div class="cart-row-price"><?php echo wp_kses_post( $product_price ); ?> &times; <?php echo esc_html( (string) $cart_item['quantity'] ); ?></div>
					</div>
					<a href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>"
						class="ad-cart-remove remove_from_cart_button"
						aria-label="<?php esc_attr_e( 'Remove item', 'ad-universe' ); ?>"
						data-product_id="<?php echo esc_attr( (string) $product_id ); ?>"
						data-cart_item_key="<?php echo esc_attr( $cart_item_key ); ?>"
						data-product_sku="<?php echo esc_attr( $_product->get_sku() ); ?>">
						<i class="fa-solid fa-trash-can" aria-hidden="true"></i>
					</a>
				</div>
				<?php
			}
		}
		?>
	</div>

	<div class="ad-mini-cart-footer">
		<div class="ad-mini-cart-row muted">
			<span><?php esc_html_e( 'Vadodara Delivery', 'ad-universe' ); ?></span>
			<strong><?php esc_html_e( 'FREE', 'ad-universe' ); ?></strong>
		</div>
		<div class="ad-mini-cart-row total">
			<span><?php esc_html_e( 'Subtotal', 'ad-universe' ); ?></span>
			<strong><?php echo wp_kses_post( WC()->cart->get_cart_subtotal() ); ?></strong>
		</div>

		<?php
		$wa_text = "*NEW ORDER FROM AD SALES & SERVICE*\n\n" . implode( "\n", $wa_lines ) . "\n\n*Subtotal:* " . wp_strip_all_tags( WC()->cart->get_cart_subtotal() ) . "\nPlease confirm delivery & installation slot.";
		$wa_link = 'https://wa.me/' . $wa_num . '?text=' . rawurlencode( $wa_text );
		?>
		<div class="ad-mini-cart-buttons">
			<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="detail-buy-button">
				<?php esc_html_e( 'Proceed to Checkout', 'ad-universe' ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
			</a>
			<a href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener noreferrer" class="detail-buy-button whatsapp-btn">
				<i class="fa-brands fa-whatsapp" aria-hidden="true"></i> <?php esc_html_e( 'Quick Order via WhatsApp', 'ad-universe' ); ?>
			</a>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="ad-view-cart-link">
				<?php esc_html_e( 'View Full Cart', 'ad-universe' ); ?>
			</a>
		</div>
	</div>
<?php else : ?>
	<div class="ad-empty-cart">
		<i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
		<p><strong><?php esc_html_e( 'Your bag is empty', 'ad-universe' ); ?></strong></p>
		<p><?php esc_html_e( 'Browse our catalog to add RO water purifiers, membranes & genuine spares.', 'ad-universe' ); ?></p>
		<a href="<?php echo esc_url( ad_universe_get_shop_url() ); ?>" class="detail-buy-button compact-pill">
			<?php esc_html_e( 'Browse Catalog', 'ad-universe' ); ?>
		</a>
	</div>
<?php endif; ?>

<?php do_action( 'woocommerce_after_mini_cart' ); ?>
