<?php
/**
 * WordPress Admin Console: Overview, Doorstep Bookings Inbox, Catalog Seeder & Settings
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Admin_Page {

	/**
	 * Register WP Admin hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_ad_seed_catalog', array( __CLASS__, 'handle_seed_catalog_post' ) );
		add_action( 'admin_post_ad_update_booking_status', array( __CLASS__, 'handle_update_booking_status' ) );
	}

	/**
	 * Add AD Universe top-level admin menu.
	 */
	public static function register_menus(): void {
		add_menu_page(
			__( 'AD Universe Suite', 'ad-universe-core' ),
			__( 'AD Universe', 'ad-universe-core' ),
			'manage_options',
			'ad-universe-admin',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-store',
			56
		);

		add_submenu_page(
			'ad-universe-admin',
			__( 'Doorstep Service Bookings', 'ad-universe-core' ),
			__( 'Service Bookings', 'ad-universe-core' ),
			'manage_options',
			'ad-universe-bookings',
			array( __CLASS__, 'render_bookings_page' )
		);

		add_submenu_page(
			'ad-universe-admin',
			__( 'Portal & Bridge Settings', 'ad-universe-core' ),
			__( 'Settings', 'ad-universe-core' ),
			'manage_options',
			'ad-universe-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Register settings safely with strict sanitization callback.
	 */
	public static function register_settings(): void {
		register_setting(
			'ad_universe_core_settings_group',
			'ad_universe_core_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitize settings array before saving to wp_options.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string,mixed>
	 */
	public static function sanitize_settings( $input ): array {
		if ( ! is_array( $input ) ) {
			$input = array();
		}
		$mode = isset( $input['portal_mode'] ) ? sanitize_key( (string) $input['portal_mode'] ) : 'wp_local';
		if ( ! in_array( $mode, array( 'wp_local', 'saas_bridge' ), true ) ) {
			$mode = 'wp_local';
		}
		return array(
			'portal_mode'     => $mode,
			'saas_domain'     => esc_url_raw( rtrim( (string) ( $input['saas_domain'] ?? '' ), '/' ) ),
			'helpline'        => sanitize_text_field( (string) ( $input['helpline'] ?? '+917383576240' ) ),
			'whatsapp'        => preg_replace( '/\D+/', '', (string) ( $input['whatsapp'] ?? '917383576240' ) ),
			'customer_portal' => esc_url_raw( (string) ( $input['customer_portal'] ?? '/customer/login.php' ) ),
			'tech_portal'     => esc_url_raw( (string) ( $input['tech_portal'] ?? '/technician/login.php' ) ),
			'staff_portal'    => esc_url_raw( (string) ( $input['staff_portal'] ?? '/login.php' ) ),
			'platform_portal' => esc_url_raw( (string) ( $input['platform_portal'] ?? '/platform/login.php' ) ),
			'bridge_enabled'  => ! empty( $input['bridge_enabled'] ) ? 1 : 0,
			'bridge_url'      => esc_url_raw( (string) ( $input['bridge_url'] ?? '/api/public_booking.php' ) ),
			'notify_email'    => sanitize_email( (string) ( $input['notify_email'] ?? '' ) ),
		);
	}

	/**
	 * Handle admin POST for one-click WooCommerce Catalog & Pages seeding.
	 */
	public static function handle_seed_catalog_post(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'ad-universe-core' ), 403 );
		}
		check_admin_referer( 'ad_seed_catalog_action' );

		$res = AD_Universe_WooCommerce_Catalog::seed_all();
		set_transient( 'ad_universe_admin_notice', $res['message'] ?? 'Done', 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=ad-universe-admin' ) );
		exit;
	}

	/**
	 * Handle admin POST for updating service booking status.
	 */
	public static function handle_update_booking_status(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized request.', 'ad-universe-core' ), 403 );
		}
		check_admin_referer( 'ad_update_booking_status_action' );

		$id     = isset( $_POST['booking_id'] ) ? absint( $_POST['booking_id'] ) : 0;
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( (string) $_POST['status'] ) ) : 'new';
		$valid  = array_keys( AD_Universe_Service_Booking::get_statuses() );

		if ( $id > 0 && in_array( $status, $valid, true ) ) {
			global $wpdb;
			$table = $wpdb->prefix . AD_Universe_Activator::BOOKINGS_TABLE;
			$cid   = AD_Universe_Security::get_company_id();
			$wpdb->update(
				$table,
				array(
					'status'     => $status,
					'updated_at' => current_time( 'mysql' ),
				),
				array( 'id' => $id, 'company_id' => $cid ),
				array( '%s', '%s' ),
				array( '%d', '%d' )
			);
			set_transient( 'ad_universe_admin_notice', __( 'Booking status updated.', 'ad-universe-core' ), 45 );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=ad-universe-bookings' ) );
		exit;
	}

	/**
	 * Render Overview & Coexistence Health Console.
	 */
	public static function render_dashboard_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$notice = get_transient( 'ad_universe_admin_notice' );
		if ( $notice ) {
			delete_transient( 'ad_universe_admin_notice' );
		}

		$wc_active        = class_exists( 'WooCommerce' );
		$elementor_active = did_action( 'elementor/loaded' );
		$doc_root         = defined( 'ABSPATH' ) ? rtrim( ABSPATH, '/\\' ) : '';
		$saas_api_exists  = '' !== $doc_root && is_file( $doc_root . '/api/public_booking.php' );

		global $wpdb;
		$booking_count = 0;
		if ( isset( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
			$table = $wpdb->prefix . AD_Universe_Activator::BOOKINGS_TABLE;
			$cid   = AD_Universe_Security::get_company_id();
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
				$booking_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE company_id = %d", $cid ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AD Universe — WordPress & WooCommerce Control Center', 'ad-universe-core' ); ?></h1>

			<?php if ( $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( (string) $notice ); ?></p></div>
			<?php endif; ?>

			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin:20px 0;">
				<div class="card" style="padding:16px;margin:0;">
					<h3><?php esc_html_e( 'WooCommerce Store', 'ad-universe-core' ); ?></h3>
					<p><strong><?php echo $wc_active ? esc_html__( 'Active & Connected', 'ad-universe-core' ) : esc_html__( 'Not Active (Install WooCommerce)', 'ad-universe-core' ); ?></strong></p>
				</div>
				<div class="card" style="padding:16px;margin:0;">
					<h3><?php esc_html_e( 'Elementor Builder', 'ad-universe-core' ); ?></h3>
					<p><strong><?php echo $elementor_active ? esc_html__( 'Active (4 AD Widgets Ready)', 'ad-universe-core' ) : esc_html__( 'Optional (Shortcodes Ready)', 'ad-universe-core' ); ?></strong></p>
				</div>
				<div class="card" style="padding:16px;margin:0;">
					<h3><?php esc_html_e( 'SaaS Coexistence API', 'ad-universe-core' ); ?></h3>
					<p><strong><?php echo $saas_api_exists ? esc_html__( 'Detected (/api/public_booking.php)', 'ad-universe-core' ) : esc_html__( 'Standalone WP Mode', 'ad-universe-core' ); ?></strong></p>
				</div>
				<div class="card" style="padding:16px;margin:0;">
					<h3><?php esc_html_e( 'Doorstep Bookings', 'ad-universe-core' ); ?></h3>
					<p><strong><?php echo esc_html( (string) $booking_count ); ?></strong></p>
				</div>
			</div>

			<div class="card" style="max-width:760px;padding:20px;margin-bottom:16px;">
				<h2><?php esc_html_e( 'Open AD Universe Frontend Website & Enterprise Portals', 'ad-universe-core' ); ?></h2>
				<p><?php esc_html_e( 'Work inside the AD Universe left-rail executive Frontend Workspace (CRM, Technicians, AMC/PM, Inventory, GST Billing, Accounts, HR Payroll) instead of wp-admin.', 'ad-universe-core' ); ?></p>
				<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
					<a href="<?php echo esc_url( add_query_arg( 'ad_portal', 'admin', home_url( '/' ) ) ); ?>" class="button button-primary"><?php esc_html_e( 'Open Admin Enterprise Portal', 'ad-universe-core' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_portal', 'crm', home_url( '/' ) ) ); ?>" class="button"><?php esc_html_e( 'CRM Portal', 'ad-universe-core' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_portal', 'technician', home_url( '/' ) ) ); ?>" class="button"><?php esc_html_e( 'Technician Portal', 'ad-universe-core' ); ?></a>
					<a href="<?php echo esc_url( function_exists( 'ad_universe_get_shop_url' ) ? ad_universe_get_shop_url() : home_url( '/' ) ); ?>" class="button"><?php esc_html_e( 'Open Storefront', 'ad-universe-core' ); ?></a>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button"><?php esc_html_e( 'Open Public Home', 'ad-universe-core' ); ?></a>
				</div>
				<div style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:12px 14px;">
					<strong><?php esc_html_e( 'Dedicated Platform Owner Portal URL (Hidden from Public & Staff Login):', 'ad-universe-core' ); ?></strong>
					<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:8px;">
						<input type="text" readonly value="<?php echo esc_attr( home_url( '/owner-portal' ) ); ?>" class="regular-text code" style="flex:1;min-width:220px;">
						<a href="<?php echo esc_url( home_url( '/owner-portal' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Open /owner-portal', 'ad-universe-core' ); ?></a>
						<a href="<?php echo esc_url( add_query_arg( 'ad_portal', 'owner', home_url( '/' ) ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Open ?ad_portal=owner', 'ad-universe-core' ); ?></a>
					</div>
				</div>
			</div>

			<div class="card" style="max-width:760px;padding:20px;">
				<h2><?php esc_html_e( 'One-Click AD Sales & Service Catalog + Pages Setup', 'ad-universe-core' ); ?></h2>
				<p><?php esc_html_e( 'Idempotently creates the 6 AD Universe categories, 8 real RO/Spares items, 3 Annual Maintenance (AMC) plans, internal Inventory SKUs, and core WordPress pages.', 'ad-universe-core' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ad_seed_catalog">
					<?php wp_nonce_field( 'ad_seed_catalog_action' ); ?>
					<?php submit_button( __( 'Seed / Sync AD Universe Catalog & Pages', 'ad-universe-core' ), 'primary', 'submit', false ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Doorstep Service Bookings Inbox Table.
	 */
	public static function render_bookings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$notice = get_transient( 'ad_universe_admin_notice' );
		if ( $notice ) {
			delete_transient( 'ad_universe_admin_notice' );
		}

		global $wpdb;
		$table    = $wpdb->prefix . AD_Universe_Activator::BOOKINGS_TABLE;
		$cid      = AD_Universe_Security::get_company_id();
		$bookings = array();
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
			$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$statuses = AD_Universe_Service_Booking::get_statuses();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Doorstep Service Bookings', 'ad-universe-core' ); ?></h1>
			<?php if ( $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( (string) $notice ); ?></p></div>
			<?php endif; ?>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Ticket', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Customer', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Mobile', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Service & Area', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'SaaS Sync', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Status', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Created', 'ad-universe-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $bookings ) ) : ?>
						<tr><td colspan="7"><?php esc_html_e( 'No doorstep service bookings received yet.', 'ad-universe-core' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $bookings as $row ) : ?>
							<tr>
								<td><strong><?php echo esc_html( (string) $row['ticket_no'] ); ?></strong></td>
								<td><?php echo esc_html( (string) $row['customer_name'] ); ?></td>
								<td><?php echo esc_html( (string) $row['mobile'] ); ?></td>
								<td>
									<?php echo esc_html( (string) $row['service_type'] ); ?><br>
									<small><?php echo esc_html( (string) $row['area'] ); ?></small>
								</td>
								<td>
									<?php echo esc_html( (string) $row['sync_status'] ); ?>
									<?php if ( ! empty( $row['external_ticket_no'] ) ) : ?>
										<br><small><?php echo esc_html( (string) $row['external_ticket_no'] ); ?></small>
									<?php endif; ?>
								</td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:6px;align-items:center;">
										<input type="hidden" name="action" value="ad_update_booking_status">
										<input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $row['id'] ); ?>">
										<?php wp_nonce_field( 'ad_update_booking_status_action' ); ?>
										<select name="status">
											<?php foreach ( $statuses as $skey => $slabel ) : ?>
												<option value="<?php echo esc_attr( $skey ); ?>" <?php selected( (string) $row['status'], $skey ); ?>><?php echo esc_html( $slabel ); ?></option>
											<?php endforeach; ?>
										</select>
										<button type="submit" class="button button-small"><?php esc_html_e( 'Save', 'ad-universe-core' ); ?></button>
									</form>
								</td>
								<td><?php echo esc_html( (string) $row['created_at'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render Portal & Bridge Settings Page.
	 */
	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$opts = get_option( 'ad_universe_core_settings', array() );
		if ( ! is_array( $opts ) ) {
			$opts = array();
		}
		$mode = (string) ( $opts['portal_mode'] ?? 'wp_local' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AD Universe Portal & Bridge Settings', 'ad-universe-core' ); ?></h1>
			<p><?php esc_html_e( 'Keep Deployment Mode on "Local WordPress Testing" while testing locally (no custom domain needed). When ready for production, switch to "Custom Domain + SaaS Bridge" and enter your domain URL below.', 'ad-universe-core' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'ad_universe_core_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ad_portal_mode"><?php esc_html_e( 'Deployment Mode', 'ad-universe-core' ); ?></label></th>
						<td>
							<select id="ad_portal_mode" name="ad_universe_core_settings[portal_mode]">
								<option value="wp_local" <?php selected( $mode, 'wp_local' ); ?>><?php esc_html_e( 'Local WordPress Testing (All Links Local / Relative — Zero External Domain Needed)', 'ad-universe-core' ); ?></option>
								<option value="saas_bridge" <?php selected( $mode, 'saas_bridge' ); ?>><?php esc_html_e( 'Custom Domain + SaaS Bridge (Connect Phase 7 Portals)', 'ad-universe-core' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_saas_domain"><?php esc_html_e( 'Live Domain / SaaS Base URL (Add Later)', 'ad-universe-core' ); ?></label></th>
						<td>
							<input type="url" id="ad_saas_domain" name="ad_universe_core_settings[saas_domain]" value="<?php echo esc_attr( (string) ( $opts['saas_domain'] ?? '' ) ); ?>" placeholder="https://your-domain.com" class="regular-text">
							<p class="description"><?php esc_html_e( 'Leave blank during local testing. Enter your live domain here when deploying alongside AD Universe SaaS portals.', 'ad-universe-core' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_helpline"><?php esc_html_e( 'Helpline Phone', 'ad-universe-core' ); ?></label></th>
						<td><input type="text" id="ad_helpline" name="ad_universe_core_settings[helpline]" value="<?php echo esc_attr( (string) ( $opts['helpline'] ?? '+917383576240' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_whatsapp"><?php esc_html_e( 'WhatsApp Number (Digits)', 'ad-universe-core' ); ?></label></th>
						<td><input type="text" id="ad_whatsapp" name="ad_universe_core_settings[whatsapp]" value="<?php echo esc_attr( (string) ( $opts['whatsapp'] ?? '917383576240' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_cust_portal"><?php esc_html_e( 'Customer Portal URL', 'ad-universe-core' ); ?></label></th>
						<td><input type="text" id="ad_cust_portal" name="ad_universe_core_settings[customer_portal]" value="<?php echo esc_attr( (string) ( $opts['customer_portal'] ?? '/customer/login.php' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_tech_portal"><?php esc_html_e( 'Technician Portal URL', 'ad-universe-core' ); ?></label></th>
						<td><input type="text" id="ad_tech_portal" name="ad_universe_core_settings[tech_portal]" value="<?php echo esc_attr( (string) ( $opts['tech_portal'] ?? '/technician/login.php' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_staff_portal"><?php esc_html_e( 'Staff / Admin / CRM Portal URL', 'ad-universe-core' ); ?></label></th>
						<td><input type="text" id="ad_staff_portal" name="ad_universe_core_settings[staff_portal]" value="<?php echo esc_attr( (string) ( $opts['staff_portal'] ?? '/login.php' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_plat_portal"><?php esc_html_e( 'Platform Owner Portal URL', 'ad-universe-core' ); ?></label></th>
						<td><input type="text" id="ad_plat_portal" name="ad_universe_core_settings[platform_portal]" value="<?php echo esc_attr( (string) ( $opts['platform_portal'] ?? '/platform/login.php' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable SaaS Ticket Sync', 'ad-universe-core' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="ad_universe_core_settings[bridge_enabled]" value="1" <?php checked( ! empty( $opts['bridge_enabled'] ) ); ?>>
								<?php esc_html_e( 'Forward new website service requests to /api/public_booking.php cleanly', 'ad-universe-core' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_bridge_url"><?php esc_html_e( 'SaaS Public Booking API Path', 'ad-universe-core' ); ?></label></th>
						<td><input type="text" id="ad_bridge_url" name="ad_universe_core_settings[bridge_url]" value="<?php echo esc_attr( (string) ( $opts['bridge_url'] ?? '/api/public_booking.php' ) ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th scope="row"><label for="ad_notify_email"><?php esc_html_e( 'Admin Alert Email (Optional)', 'ad-universe-core' ); ?></label></th>
						<td><input type="email" id="ad_notify_email" name="ad_universe_core_settings[notify_email]" value="<?php echo esc_attr( (string) ( $opts['notify_email'] ?? '' ) ); ?>" class="regular-text"></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
