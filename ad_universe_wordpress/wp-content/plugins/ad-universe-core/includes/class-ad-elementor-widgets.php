<?php
/**
 * Optional Elementor Widgets Integration (Gracefully No-Ops if Elementor is Inactive)
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Elementor_Widgets {

	/**
	 * Hook into Elementor lifecycle.
	 */
	public static function init(): void {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
	}

	/**
	 * Register dedicated "AD Universe" widget category inside Elementor editor.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 */
	public static function register_category( $elements_manager ): void {
		if ( is_object( $elements_manager ) && method_exists( $elements_manager, 'add_category' ) ) {
			$elements_manager->add_category(
				'ad-universe',
				array(
					'title' => __( 'AD Universe & Sales', 'ad-universe-core' ),
					'icon'  => 'fa fa-faucet-drip',
				)
			);
		}
	}

	/**
	 * Register AD Universe Elementor widgets lazily only when Elementor Widget_Base exists.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public static function register_widgets( $widgets_manager ): void {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $widgets_manager ) ) {
			return;
		}

		$specs = array(
			array(
				'name'      => 'ad_universe_catalog',
				'title'     => __( 'AD Universe Catalog Grid', 'ad-universe-core' ),
				'icon'      => 'eicon-products',
				'shortcode' => '[ad_catalog_showcase]',
			),
			array(
				'name'      => 'ad_universe_service_booking',
				'title'     => __( 'AD Doorstep Service Form', 'ad-universe-core' ),
				'icon'      => 'eicon-form-horizontal',
				'shortcode' => '[ad_service_booking]',
			),
			array(
				'name'      => 'ad_universe_amc_plans',
				'title'     => __( 'AD AMC Maintenance Plans', 'ad-universe-core' ),
				'icon'      => 'eicon-price-table',
				'shortcode' => '[ad_amc_plans]',
			),
			array(
				'name'      => 'ad_universe_portal_gateway',
				'title'     => __( 'AD Enterprise Portal Gateway', 'ad-universe-core' ),
				'icon'      => 'eicon-lock-user',
				'shortcode' => '[ad_portal_gateway]',
			),
		);

		foreach ( $specs as $spec ) {
			$widget = new AD_Universe_Generic_Elementor_Widget( array(), null, $spec );
			$widgets_manager->register( $widget );
		}
	}
}

if ( class_exists( '\Elementor\Widget_Base' ) ) {
	/**
	 * Shared Elementor wrapper widget delegating to AD Universe shortcodes cleanly.
	 */
	class AD_Universe_Generic_Elementor_Widget extends \Elementor\Widget_Base {

		/** @var array<string,string> */
		private array $spec;

		/**
		 * @param array<string,mixed>  $data Widget data.
		 * @param array<string,mixed>|null $args Widget args.
		 * @param array<string,string> $spec Widget descriptor.
		 */
		public function __construct( array $data = array(), $args = null, array $spec = array() ) {
			$this->spec = $spec;
			parent::__construct( $data, $args );
		}

		public function get_name(): string {
			return $this->spec['name'] ?? 'ad_universe_widget';
		}

		public function get_title(): string {
			return $this->spec['title'] ?? __( 'AD Universe Widget', 'ad-universe-core' );
		}

		public function get_icon(): string {
			return $this->spec['icon'] ?? 'eicon-apps';
		}

		public function get_categories(): array {
			return array( 'ad-universe' );
		}

		protected function render(): void {
			$sc = $this->spec['shortcode'] ?? '';
			if ( '' !== $sc ) {
				echo do_shortcode( $sc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
	}
}
