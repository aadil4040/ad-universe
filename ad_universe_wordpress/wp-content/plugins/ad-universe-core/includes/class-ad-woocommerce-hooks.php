<?php
/**
 * WooCommerce Hooks: HPOS Checkout GSTIN, Delivery Slots, Cart Fragments & Free Vadodara Delivery
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_WooCommerce_Hooks {

	/**
	 * Valid Indian GSTIN regex (matching AD Universe Phase 7 Billing rules).
	 */
	public const GSTIN_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

	/**
	 * Hook into WooCommerce safely only when WC exists.
	 */
	public static function init(): void {
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'cart_fragments' ) );
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'add_checkout_fields' ) );
		add_action( 'woocommerce_checkout_process', array( __CLASS__, 'validate_checkout_fields' ) );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_checkout_order_meta' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'render_admin_order_meta' ) );
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'render_vadodara_delivery_notice' ) );
	}

	/**
	 * Refresh header badge, mobile dock badge, and mini-cart HTML via WooCommerce AJAX fragments.
	 *
	 * @param array<string,string> $fragments Existing fragments.
	 * @return array<string,string>
	 */
	public static function cart_fragments( array $fragments ): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $fragments;
		}
		$count = (int) WC()->cart->get_cart_contents_count();

		$fragments['#bagBadge'] = '<span class="icon-badge" id="bagBadge">' . esc_html( (string) $count ) . '</span>';

		$dock_style                 = $count > 0 ? '' : 'display:none;';
		$fragments['#dockCartBadge'] = '<span class="dock-badge" id="dockCartBadge" style="' . esc_attr( $dock_style ) . '">' . esc_html( (string) $count ) . '</span>';

		if ( function_exists( 'woocommerce_mini_cart' ) ) {
			ob_start();
			echo '<div class="ad-mini-cart-container" id="adMiniCartBody">';
			woocommerce_mini_cart();
			echo '</div>';
			$fragments['#adMiniCartBody'] = (string) ob_get_clean();
		}

		return $fragments;
	}

	/**
	 * Add optional Indian GSTIN & Preferred Installation/Delivery Slot fields to WooCommerce Checkout.
	 *
	 * @param array<string,array<string,mixed>> $fields Checkout fields.
	 * @return array<string,array<string,mixed>>
	 */
	public static function add_checkout_fields( array $fields ): array {
		$fields['billing']['billing_gstin'] = array(
			'type'        => 'text',
			'label'       => __( 'Business GSTIN (Optional for GST Invoice)', 'ad-universe-core' ),
			'placeholder' => __( 'e.g. 24ABCDE1234F1Z5', 'ad-universe-core' ),
			'required'    => false,
			'class'       => array( 'form-row-wide' ),
			'priority'    => 115,
			'maxlength'   => 15,
		);

		$fields['order']['ad_delivery_slot'] = array(
			'type'     => 'select',
			'label'    => __( 'Preferred Vadodara Delivery / Installation Slot', 'ad-universe-core' ),
			'required' => false,
			'class'    => array( 'form-row-wide' ),
			'options'  => array(
				'anytime'   => __( 'Anytime Today (Priority Vadodara Delivery)', 'ad-universe-core' ),
				'morning'   => __( 'Morning (9:00 AM - 12:00 PM)', 'ad-universe-core' ),
				'afternoon' => __( 'Afternoon (12:00 PM - 4:00 PM)', 'ad-universe-core' ),
				'evening'   => __( 'Evening (4:00 PM - 8:00 PM)', 'ad-universe-core' ),
			),
			'default'  => 'anytime',
		);

		return $fields;
	}

	/**
	 * Validate optional GSTIN format strictly when supplied.
	 */
	public static function validate_checkout_fields(): void {
		if ( isset( $_POST['billing_gstin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$gstin = strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['billing_gstin'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( '' !== $gstin && ! self::is_valid_gstin( $gstin ) ) {
				if ( function_exists( 'wc_add_notice' ) ) {
					wc_add_notice( __( 'Please enter a valid 15-character Indian GSTIN (or leave it blank for B2C billing).', 'ad-universe-core' ), 'error' );
				}
			}
		}
	}

	/**
	 * Validate Indian GSTIN string.
	 */
	public static function is_valid_gstin( string $gstin ): bool {
		return 1 === preg_match( self::GSTIN_REGEX, strtoupper( trim( $gstin ) ) );
	}

	/**
	 * Persist checkout meta cleanly on WC_Order (HPOS-compatible).
	 *
	 * @param WC_Order            $order Order instance.
	 * @param array<string,mixed> $data  Submitted checkout data.
	 */
	public static function save_checkout_order_meta( $order, array $data ): void {
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) ) {
			return;
		}
		if ( ! empty( $data['billing_gstin'] ) ) {
			$gstin = strtoupper( trim( sanitize_text_field( (string) $data['billing_gstin'] ) ) );
			if ( self::is_valid_gstin( $gstin ) ) {
				$order->update_meta_data( '_billing_gstin', $gstin );
			}
		}

		$allowed_slots = array( 'anytime', 'morning', 'afternoon', 'evening' );
		$slot          = isset( $data['ad_delivery_slot'] ) ? sanitize_key( (string) $data['ad_delivery_slot'] ) : 'anytime';
		if ( ! in_array( $slot, $allowed_slots, true ) ) {
			$slot = 'anytime';
		}
		$order->update_meta_data( '_ad_delivery_slot', $slot );
	}

	/**
	 * Render GSTIN & Delivery Slot inside WP Admin Order details safely.
	 *
	 * @param WC_Order $order Order instance.
	 */
	public static function render_admin_order_meta( $order ): void {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
			return;
		}
		$gstin = (string) $order->get_meta( '_billing_gstin' );
		$slot  = (string) $order->get_meta( '_ad_delivery_slot' );

		if ( '' !== $gstin ) {
			echo '<p><strong>' . esc_html__( 'Customer GSTIN:', 'ad-universe-core' ) . '</strong> ' . esc_html( $gstin ) . '</p>';
		}
		if ( '' !== $slot ) {
			echo '<p><strong>' . esc_html__( 'Preferred Slot:', 'ad-universe-core' ) . '</strong> ' . esc_html( ucfirst( $slot ) ) . '</p>';
		}
	}

	/**
	 * Display Vadodara free doorstep delivery banner cleanly above Cart.
	 */
	public static function render_vadodara_delivery_notice(): void {
		echo '<div class="woocommerce-info">' . esc_html__( 'Vadodara Express Coverage: Free doorstep delivery & optional certified technician installation available.', 'ad-universe-core' ) . '</div>';
	}
}
