<?php
/**
 * AD Universe Theme Customizer Settings (Domain-Agnostic & Local-Ready)
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register customizer sections and settings for AD Universe portals & contact info.
 */
function ad_universe_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'ad_universe_brand_section',
		array(
			'title'       => __( 'AD Universe Brand & Portal Links', 'ad-universe' ),
			'priority'    => 30,
			'description' => __( 'Uses local WordPress URLs automatically until you configure your live domain in AD Universe -> Settings.', 'ad-universe' ),
		)
	);

	$fields = array(
		'ad_universe_brand_subtitle' => array(
			'label'   => __( 'Brand Tagline / Location', 'ad-universe' ),
			'default' => 'Vadodara, Gujarat · RO Solutions',
			'type'    => 'text',
		),
		'ad_universe_helpline'       => array(
			'label'   => __( 'Helpline Phone (+91...)', 'ad-universe' ),
			'default' => '+917383576240',
			'type'    => 'text',
		),
		'ad_universe_whatsapp'       => array(
			'label'   => __( 'WhatsApp Order Number (digits only)', 'ad-universe' ),
			'default' => '917383576240',
			'type'    => 'text',
		),
	);

	foreach ( $fields as $key => $cfg ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $cfg['default'],
				'sanitize_callback' => 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $cfg['label'],
				'section' => 'ad_universe_brand_section',
				'type'    => 'text',
			)
		);
	}
}
add_action( 'customize_register', 'ad_universe_customize_register' );
