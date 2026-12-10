<?php
/**
 * WooCommerce Shop / Category Archive Template (Renders Exact 4-Tab AD Sales & Service Storefront)
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

do_action( 'woocommerce_before_main_content' );

get_template_part( 'template-parts/storefront-app' );

do_action( 'woocommerce_after_main_content' );

get_footer();
