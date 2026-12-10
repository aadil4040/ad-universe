<?php
/**
 * Plugin Activation, Custom Roles & Additive Non-Destructive Enterprise Schema
 * Creates all {$wpdb->prefix}ad_* tables safely using dbDelta (utf8mb4, company_id scoped).
 * Zero fake operational records are inserted automatically.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Activator {

	public const BOOKINGS_TABLE = 'ad_service_bookings';

	/**
	 * Run idempotent installation / upgrade on plugin activation or DB version bump.
	 */
	public static function activate(): void {
		self::register_custom_roles();
		self::install_tables();

		if ( false === get_option( 'ad_universe_core_settings', false ) ) {
			add_option(
				'ad_universe_core_settings',
				array(
					'portal_mode'          => 'wp_local',
					'saas_domain'          => '',
					'helpline'             => '+917383576240',
					'whatsapp'             => '917383576240',
					'customer_portal'      => '/customer/login.php',
					'tech_portal'          => '/technician/login.php',
					'staff_portal'         => '/login.php',
					'platform_portal'      => '/platform/login.php',
					'bridge_enabled'       => 0,
					'bridge_url'           => '/api/public_booking.php',
					'notify_email'         => '',
					'allow_negative_stock' => 0,
					'company_name'         => 'AD Sales & Service',
					'company_gstin'        => '',
					'company_address'      => 'Yakutpura Headquarters, Vadodara, Gujarat',
				),
				'',
				'no'
			);
		}

		if ( false === get_option( 'ad_universe_owner_gate_secret', false ) ) {
			add_option( 'ad_universe_owner_gate_secret', bin2hex( random_bytes( 24 ) ), '', 'no' );
		}

		update_option( 'ad_universe_core_db_version', AD_UNIVERSE_CORE_VERSION );
		update_option( 'ad_universe_flush_rewrites', '1' );
		if ( function_exists( 'ad_universe_register_slug_rewrites' ) ) {
			ad_universe_register_slug_rewrites();
		}
		flush_rewrite_rules( false );
	}

	/**
	 * Deactivation cleanup (preserves all database tables and data safely).
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Register dedicated WordPress portal roles with least-privilege capabilities.
	 */
	public static function register_custom_roles(): void {
		if ( ! function_exists( 'add_role' ) ) {
			return;
		}
		$roles = array(
			'ad_crm'        => array(
				'label' => __( 'AD CRM Operator', 'ad-universe-core' ),
				'caps'  => array( 'read' => true, 'ad_portal_crm' => true ),
			),
			'ad_billing'    => array(
				'label' => __( 'AD Billing / POS Operator', 'ad-universe-core' ),
				'caps'  => array( 'read' => true, 'ad_portal_billing' => true ),
			),
			'ad_technician' => array(
				'label' => __( 'AD Field Technician', 'ad-universe-core' ),
				'caps'  => array( 'read' => true, 'ad_portal_technician' => true ),
			),
			'ad_customer'   => array(
				'label' => __( 'AD Portal Customer', 'ad-universe-core' ),
				'caps'  => array( 'read' => true, 'ad_portal_customer' => true ),
			),
		);
		foreach ( $roles as $slug => $cfg ) {
			if ( function_exists( 'get_role' ) && ! get_role( $slug ) ) {
				add_role( $slug, $cfg['label'], $cfg['caps'] );
			}
		}
	}

	/**
	 * Execute non-destructive dbDelta across all enterprise AD Universe tables.
	 */
	public static function install_tables(): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_charset_collate' ) ) {
			return;
		}
		if ( ! defined( 'ABSPATH' ) || ! is_file( ABSPATH . 'wp-admin/includes/upgrade.php' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$prefix  = $wpdb->prefix;
		$charset = $wpdb->get_charset_collate();

		foreach ( self::get_all_table_ddls( $prefix, $charset ) as $sql ) {
			dbDelta( $sql );
		}
		self::maybe_upgrade_columns( $prefix );

		// Ensure default Company #1 exists (configuration record only; zero fake operational data).
		$comp_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$prefix}ad_companies" );
		if ( $comp_count <= 0 ) {
			$all_features = AD_Universe_Security::get_package_default_features( 'premier' );
			$wpdb->insert(
				"{$prefix}ad_companies",
				array(
					'company_code'  => 'ADU-001',
					'company_slug'  => 'ad-sales-service',
					'name'          => 'AD Sales & Service',
					'owner_email'   => function_exists( 'get_option' ) ? (string) get_option( 'admin_email', 'owner@aduniverse.local' ) : 'owner@aduniverse.local',
					'phone'         => '+917383576240',
					'country'       => 'India',
					'package_tier'  => 'premier',
					'features_json' => function_exists( 'wp_json_encode' ) ? wp_json_encode( $all_features ) : json_encode( $all_features ),
					'max_users'     => 100,
					'max_branches'  => 10,
					'valid_from'    => gmdate( 'Y-m-d H:i:s' ),
					'valid_until'   => gmdate( 'Y-m-d H:i:s', strtotime( '+5 years' ) ),
					'status'        => 'active',
					'settings_json' => '{}',
					'created_at'    => gmdate( 'Y-m-d H:i:s' ),
				)
			);
		}
		self::ensure_all_company_hq_branches( $prefix );
	}

	/**
	 * Ensure every company has a default MAIN / HQ branch and backfill unassigned (branch_id=0) rows to HQ.
	 */
	public static function ensure_all_company_hq_branches( string $prefix ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) ) {
			return;
		}
		$companies = $wpdb->get_results( "SELECT id, name, phone, owner_email, country FROM {$prefix}ad_companies ORDER BY id ASC", 'ARRAY_A' );
		if ( ! is_array( $companies ) || empty( $companies ) ) {
			return;
		}
		$branch_tables = array(
			"{$prefix}ad_service_bookings",
			"{$prefix}ad_customers",
			"{$prefix}ad_appliances",
			"{$prefix}ad_technicians",
			"{$prefix}ad_complaints",
			"{$prefix}ad_inventory",
			"{$prefix}ad_stock_movements",
			"{$prefix}ad_part_submissions",
			"{$prefix}ad_amc_contracts",
			"{$prefix}ad_invoices",
			"{$prefix}ad_leads",
			"{$prefix}ad_purchases",
			"{$prefix}ad_employee_stock",
			"{$prefix}ad_scheduled_services",
		);
		foreach ( $companies as $comp ) {
			$cid = (int) ( $comp['id'] ?? 0 );
			if ( $cid <= 0 ) {
				continue;
			}
			$hq = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id FROM {$prefix}ad_branches WHERE company_id = %d AND is_hq = 1 ORDER BY id ASC LIMIT 1",
					$cid
				),
				'ARRAY_A'
			);
			$hq_id = (int) ( $hq['id'] ?? 0 );
			if ( $hq_id <= 0 ) {
				$wpdb->insert(
					"{$prefix}ad_branches",
					array(
						'company_id'  => $cid,
						'branch_code' => 'MAIN',
						'branch_name' => trim( (string) ( $comp['name'] ?? 'Company' ) ) . ' — Main Branch (HQ)',
						'is_hq'       => 1,
						'phone'       => (string) ( $comp['phone'] ?? '' ),
						'email'       => (string) ( $comp['owner_email'] ?? '' ),
						'city'        => 'HQ',
						'state_name'  => 'Gujarat',
						'is_active'   => 1,
						'created_at'  => gmdate( 'Y-m-d H:i:s' ),
					)
				);
				$hq_id = (int) ( $wpdb->insert_id ?? 0 );
			}
			if ( $hq_id > 0 && method_exists( $wpdb, 'query' ) ) {
				foreach ( $branch_tables as $bt ) {
					$wpdb->query(
						$wpdb->prepare(
							"UPDATE {$bt} SET branch_id = %d WHERE company_id = %d AND (branch_id IS NULL OR branch_id = 0)",
							$hq_id,
							$cid
						)
					);
				}
			}
		}
	}

	/**
	 * Return all additive table DDLs (strictly non-destructive, safe on MySQL 5.7/8.0 & MariaDB 10.x).
	 *
	 * @return array<int,string>
	 */
	public static function get_all_table_ddls( string $prefix = 'wp_', string $charset = 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci' ): array {
		return array(
			"CREATE TABLE {$prefix}ad_branches (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_code varchar(30) NOT NULL,
				branch_name varchar(150) NOT NULL,
				is_hq tinyint(1) NOT NULL DEFAULT 0,
				manager_name varchar(120) NULL,
				phone varchar(30) NULL,
				email varchar(150) NULL,
				address text NULL,
				city varchar(100) NULL,
				state_name varchar(100) NULL,
				pincode varchar(20) NULL,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_branch_code (company_id, branch_code),
				KEY idx_comp_hq (company_id, is_hq)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_service_bookings (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				ticket_no varchar(40) NOT NULL,
				customer_name varchar(150) NOT NULL,
				mobile varchar(20) NOT NULL,
				service_type varchar(150) NOT NULL,
				area varchar(120) NOT NULL,
				address text NULL,
				lat decimal(10,8) NULL,
				lng decimal(11,8) NULL,
				notes text NULL,
				external_ticket_no varchar(50) NULL,
				sync_status varchar(30) NOT NULL DEFAULT 'local_only',
				status varchar(30) NOT NULL DEFAULT 'new',
				ip_hash varchar(64) NOT NULL DEFAULT '',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_ticket_no (ticket_no),
				KEY idx_mobile (mobile),
				KEY idx_status_created (status, created_at)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_customers (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				wp_user_id bigint(20) unsigned NULL,
				customer_code varchar(40) NOT NULL,
				full_name varchar(150) NOT NULL,
				mobile varchar(20) NOT NULL,
				email varchar(150) NULL,
				address text NULL,
				area varchar(120) NOT NULL DEFAULT 'Gotri',
				country varchar(100) NOT NULL DEFAULT 'India',
				state_name varchar(120) NOT NULL DEFAULT 'Gujarat',
				city varchar(100) NOT NULL DEFAULT 'Vadodara',
				pincode varchar(12) NOT NULL DEFAULT '390001',
				gstin varchar(20) NULL,
				credit_limit decimal(12,2) NOT NULL DEFAULT 0.00,
				credit_days int(11) NOT NULL DEFAULT 0,
				transport_info varchar(255) NULL,
				consignee_info varchar(255) NULL,
				contact_person varchar(150) NULL,
				site_details text NULL,
				loyalty_points int(11) NOT NULL DEFAULT 0,
				dob date NULL,
				lat decimal(10,7) NULL,
				lng decimal(10,7) NULL,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_code (company_id, customer_code),
				KEY idx_comp_branch (company_id, branch_id),
				KEY idx_comp_mobile (company_id, mobile),
				KEY idx_wp_user (wp_user_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_customer_addresses (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				customer_id bigint(20) unsigned NOT NULL,
				label varchar(60) NOT NULL DEFAULT 'Home',
				address_line varchar(255) NOT NULL,
				country varchar(80) NOT NULL DEFAULT 'India',
				state_name varchar(100) NOT NULL DEFAULT 'Gujarat',
				city varchar(100) NOT NULL DEFAULT 'Vadodara',
				area varchar(120) NOT NULL DEFAULT 'Alkapuri',
				pincode varchar(20) NULL,
				lat decimal(10,7) NULL,
				lng decimal(10,7) NULL,
				is_default tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NULL,
				PRIMARY KEY  (id),
				KEY idx_comp_cust_addr (company_id, customer_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_appliances (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				customer_id bigint(20) unsigned NOT NULL,
				address_id bigint(20) unsigned NULL,
				category varchar(80) NOT NULL DEFAULT 'RO Purifier',
				brand varchar(100) NOT NULL,
				model_name varchar(150) NOT NULL,
				serial_number varchar(100) NULL,
				purchase_date date NULL,
				warranty_until date NULL,
				photo_url varchar(500) NULL,
				inventory_id bigint(20) unsigned NULL,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_cust (company_id, customer_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_technicians (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				wp_user_id bigint(20) unsigned NULL,
				emp_code varchar(40) NOT NULL,
				full_name varchar(150) NOT NULL,
				mobile varchar(20) NOT NULL,
				skills varchar(255) NOT NULL DEFAULT 'RO,UV,Alkaline',
				categories varchar(255) NOT NULL DEFAULT 'RO Purifier',
				service_areas varchar(255) NOT NULL DEFAULT 'Vadodara All Zones',
				allocated_party_ids text NULL,
				commission_pct decimal(5,2) NOT NULL DEFAULT 10.00,
				base_salary decimal(12,2) NOT NULL DEFAULT 12000.00,
				wallet_balance decimal(12,2) NOT NULL DEFAULT 0.00,
				advance_balance decimal(12,2) NOT NULL DEFAULT 0.00,
				last_lat decimal(10,7) NULL,
				last_lng decimal(10,7) NULL,
				last_ping_at datetime NULL,
				status varchar(30) NOT NULL DEFAULT 'active',
				is_online tinyint(1) NOT NULL DEFAULT 0,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_emp (company_id, emp_code),
				KEY idx_wp_user (wp_user_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_complaints (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				ticket_no varchar(40) NOT NULL,
				customer_id bigint(20) unsigned NOT NULL,
				address_id bigint(20) unsigned NULL,
				appliance_id bigint(20) unsigned NULL,
				parent_complaint_id bigint(20) unsigned NULL,
				technician_id bigint(20) unsigned NULL,
				area varchar(120) NULL,
				source varchar(40) NOT NULL DEFAULT 'CRM',
				service_type varchar(40) NOT NULL DEFAULT 'Complaint',
				lat decimal(10,7) NULL,
				lng decimal(10,7) NULL,
				assigned_at datetime NULL,
				problem_category varchar(120) NOT NULL,
				problem_description text NOT NULL,
				problem_photo_url varchar(500) NULL,
				custom_fields_json longtext NULL,
				priority varchar(20) NOT NULL DEFAULT 'Medium',
				status varchar(40) NOT NULL DEFAULT 'New',
				completion_otp varchar(10) NULL,
				otp_verified_at datetime NULL,
				collected_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				payment_mode varchar(40) NULL,
				razorpay_link varchar(255) NULL,
				sla_due_at datetime NOT NULL,
				work_completed_at datetime NULL,
				closed_at datetime NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_ticket (company_id, ticket_no),
				KEY idx_comp_branch_status (company_id, branch_id, status),
				KEY idx_comp_status (company_id, status),
				KEY idx_comp_tech (company_id, technician_id),
				KEY idx_comp_parent (company_id, parent_complaint_id),
				KEY idx_comp_cust (company_id, customer_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_inventory (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				part_code varchar(50) NOT NULL,
				name varchar(180) NOT NULL,
				category varchar(100) NOT NULL DEFAULT 'Spares',
				brand varchar(120) NULL,
				item_type varchar(30) NOT NULL DEFAULT 'physical',
				hsn_code varchar(20) NULL,
				item_center varchar(80) NOT NULL DEFAULT 'Main Store',
				rack_code varchar(40) NULL,
				alt_unit varchar(30) NULL,
				description text NULL,
				default_warranty_months int(11) NOT NULL DEFAULT 0,
				default_warranty_frequency varchar(40) NULL,
				cost_price decimal(10,2) NOT NULL DEFAULT 0.00,
				wholesale_price decimal(10,2) NOT NULL DEFAULT 0.00,
				selling_price decimal(10,2) NOT NULL DEFAULT 0.00,
				gst_pct decimal(5,2) NOT NULL DEFAULT 18.00,
				stock_qty decimal(12,2) NOT NULL DEFAULT 0.00,
				reorder_level decimal(12,2) NOT NULL DEFAULT 5.00,
				classification varchar(40) NOT NULL DEFAULT 'Top Selling',
				youtube_url varchar(255) NULL,
				is_ecommerce tinyint(1) NOT NULL DEFAULT 1,
				allow_negative tinyint(1) NOT NULL DEFAULT 0,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_branch_sku (company_id, branch_id, part_code),
				KEY idx_comp_branch_inv (company_id, branch_id, is_active)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_stock_movements (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				from_branch_id bigint(20) unsigned NULL,
				to_branch_id bigint(20) unsigned NULL,
				item_id bigint(20) unsigned NOT NULL,
				sku_code varchar(50) NULL,
				movement_type varchar(40) NOT NULL,
				before_qty decimal(12,2) NOT NULL DEFAULT 0.00,
				delta_qty decimal(12,2) NOT NULL DEFAULT 0.00,
				after_qty decimal(12,2) NOT NULL DEFAULT 0.00,
				reference_type varchar(50) NULL,
				reference_id bigint(20) unsigned NULL,
				notes varchar(255) NULL,
				idempotency_key varchar(80) NULL,
				created_by bigint(20) unsigned NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_idemp (company_id, idempotency_key),
				KEY idx_comp_branch_created (company_id, branch_id, created_at),
				KEY idx_item_created (company_id, item_id, created_at)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_stock_transfers (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				transfer_no varchar(40) NOT NULL,
				from_branch_id bigint(20) unsigned NOT NULL,
				to_branch_id bigint(20) unsigned NOT NULL,
				source_item_id bigint(20) unsigned NOT NULL,
				dest_item_id bigint(20) unsigned NULL,
				part_code varchar(50) NOT NULL,
				item_name varchar(180) NOT NULL,
				qty decimal(12,2) NOT NULL DEFAULT 1.00,
				status varchar(30) NOT NULL DEFAULT 'In-Transit',
				notes varchar(255) NULL,
				dispatched_by bigint(20) unsigned NULL,
				dispatched_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				received_by bigint(20) unsigned NULL,
				received_at datetime NULL,
				dispatch_idempotency_key varchar(80) NULL,
				receive_idempotency_key varchar(80) NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_trf_no (company_id, transfer_no),
				KEY idx_comp_trf_status (company_id, status),
				KEY idx_comp_trf_branches (company_id, from_branch_id, to_branch_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_part_submissions (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				complaint_id bigint(20) unsigned NOT NULL,
				technician_id bigint(20) unsigned NOT NULL,
				item_id bigint(20) unsigned NOT NULL,
				qty decimal(10,2) NOT NULL DEFAULT 1.00,
				unit_price decimal(10,2) NOT NULL DEFAULT 0.00,
				status varchar(30) NOT NULL DEFAULT 'Pending',
				decision_reason varchar(255) NULL,
				approved_idempotency_key varchar(80) NULL,
				decided_by bigint(20) unsigned NULL,
				decided_at datetime NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_app_idemp (company_id, approved_idempotency_key),
				KEY idx_comp_status (company_id, status)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_amc_contracts (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				contract_no varchar(40) NOT NULL,
				customer_id bigint(20) unsigned NOT NULL,
				appliance_id bigint(20) unsigned NULL,
				address_id bigint(20) unsigned NULL,
				plan_name varchar(120) NOT NULL,
				plan_features text NULL,
				plan_description text NULL,
				category varchar(80) NOT NULL DEFAULT 'RO Purifier',
				model_name varchar(160) NULL,
				frequency varchar(40) NOT NULL DEFAULT 'Quarterly',
				duration_months int(11) NOT NULL DEFAULT 12,
				plan_source varchar(30) NOT NULL DEFAULT 'amc',
				amount decimal(10,2) NOT NULL DEFAULT 0.00,
				start_date date NOT NULL,
				end_date date NOT NULL,
				total_visits int(11) NOT NULL DEFAULT 4,
				completed_visits int(11) NOT NULL DEFAULT 0,
				status varchar(30) NOT NULL DEFAULT 'active',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_contract (company_id, contract_no),
				KEY idx_comp_cust (company_id, customer_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_pm_schedules (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				contract_id bigint(20) unsigned NOT NULL,
				customer_id bigint(20) unsigned NOT NULL,
				due_date date NOT NULL,
				status varchar(30) NOT NULL DEFAULT 'upcoming',
				visit_counted tinyint(1) NOT NULL DEFAULT 0,
				completed_at datetime NULL,
				last_reminded_date date NULL,
				PRIMARY KEY  (id),
				KEY idx_comp_due (company_id, status, due_date)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_invoices (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				invoice_no varchar(40) NOT NULL,
				doc_type varchar(30) NOT NULL DEFAULT 'invoice',
				customer_id bigint(20) unsigned NOT NULL,
				complaint_id bigint(20) unsigned NULL,
				technician_id bigint(20) unsigned NULL,
				customer_gstin varchar(20) NULL,
				is_gst tinyint(1) NOT NULL DEFAULT 1,
				gst_rate decimal(5,2) NOT NULL DEFAULT 18.00,
				items_json longtext NOT NULL,
				split_payments_json longtext NULL,
				is_held tinyint(1) NOT NULL DEFAULT 0,
				hide_header tinyint(1) NOT NULL DEFAULT 0,
				print_format varchar(30) NOT NULL DEFAULT 'standard',
				subtotal decimal(12,2) NOT NULL DEFAULT 0.00,
				discount_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				tax_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				grand_total decimal(12,2) NOT NULL DEFAULT 0.00,
				paid_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				payment_status varchar(30) NOT NULL DEFAULT 'Unpaid',
				commission_credited tinyint(1) NOT NULL DEFAULT 0,
				warranty_months int(11) NOT NULL DEFAULT 0,
				warranty_frequency varchar(40) NULL,
				product_category varchar(80) NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_inv (company_id, invoice_no),
				KEY idx_comp_cust (company_id, customer_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_payments (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				invoice_id bigint(20) unsigned NOT NULL,
				amount decimal(12,2) NOT NULL,
				payment_mode varchar(40) NOT NULL DEFAULT 'UPI',
				reference_no varchar(80) NULL,
				idempotency_key varchar(80) NULL,
				received_by bigint(20) unsigned NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_pay_idemp (company_id, idempotency_key),
				KEY idx_comp_inv (company_id, invoice_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_hr_attendance (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				technician_id bigint(20) unsigned NOT NULL,
				att_date date NOT NULL,
				status varchar(30) NOT NULL DEFAULT 'present',
				check_in_at datetime NULL,
				check_out_at datetime NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_tech_day (company_id, technician_id, att_date)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_hr_payroll (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				technician_id bigint(20) unsigned NOT NULL,
				pay_month varchar(7) NOT NULL,
				present_days int(11) NOT NULL DEFAULT 0,
				base_earned decimal(12,2) NOT NULL DEFAULT 0.00,
				commission_earned decimal(12,2) NOT NULL DEFAULT 0.00,
				advance_deducted decimal(12,2) NOT NULL DEFAULT 0.00,
				net_payable decimal(12,2) NOT NULL DEFAULT 0.00,
				is_locked tinyint(1) NOT NULL DEFAULT 0,
				payment_status varchar(30) NOT NULL DEFAULT 'Draft',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_tech_month (company_id, technician_id, pay_month)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_hr_expenses (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				technician_id bigint(20) unsigned NOT NULL,
				expense_type varchar(40) NOT NULL DEFAULT 'Expense',
				title varchar(180) NOT NULL,
				travel_km decimal(8,2) NOT NULL DEFAULT 0.00,
				receipt_note varchar(255) NULL,
				amount decimal(12,2) NOT NULL DEFAULT 0.00,
				status varchar(30) NOT NULL DEFAULT 'Pending',
				is_settled tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_status (company_id, status)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_audit_logs (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				wp_user_id bigint(20) unsigned NULL,
				portal_role varchar(30) NOT NULL DEFAULT 'system',
				action varchar(80) NOT NULL,
				severity varchar(20) NOT NULL DEFAULT 'info',
				details text NULL,
				ip_hash varchar(64) NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_action (company_id, action, created_at)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_companies (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_code varchar(40) NOT NULL,
				company_slug varchar(80) NULL,
				name varchar(180) NOT NULL,
				owner_email varchar(160) NOT NULL,
				phone varchar(30) NULL,
				country varchar(80) NOT NULL DEFAULT 'India',
				gstin varchar(20) NULL,
				reseller_code varchar(40) NULL,
				package_tier varchar(30) NOT NULL DEFAULT 'silver',
				plan_id bigint(20) unsigned NULL,
				features_json longtext NOT NULL,
				max_users int(11) NOT NULL DEFAULT 100,
				max_branches int(11) NOT NULL DEFAULT 5,
				valid_from datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				valid_until datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				is_trial tinyint(1) NOT NULL DEFAULT 0,
				trial_started_at datetime NULL,
				billing_cycle varchar(30) NOT NULL DEFAULT 'monthly',
				notes text NULL,
				status varchar(30) NOT NULL DEFAULT 'active',
				settings_json longtext NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_code (company_code),
				KEY idx_comp_slug (company_slug),
				KEY idx_status (status)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_resellers (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				reseller_code varchar(40) NOT NULL,
				full_name varchar(160) NOT NULL,
				company_name varchar(180) NOT NULL,
				email varchar(160) NOT NULL,
				mobile varchar(30) NOT NULL,
				pan_gstin varchar(30) NULL,
				bank_name varchar(120) NULL,
				account_no varchar(60) NULL,
				ifsc_code varchar(30) NULL,
				commission_pct decimal(5,2) NOT NULL DEFAULT 15.00,
				status varchar(30) NOT NULL DEFAULT 'Pending',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_res_code (reseller_code)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_leads (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				lead_code varchar(40) NOT NULL,
				source varchar(60) NOT NULL DEFAULT 'Website',
				full_name varchar(160) NOT NULL,
				mobile varchar(25) NOT NULL,
				email varchar(150) NULL,
				status varchar(40) NOT NULL DEFAULT 'New',
				assigned_to varchar(120) NULL,
				next_followup date NULL,
				notes text NULL,
				custom_fields_json longtext NULL,
				converted_customer_id bigint(20) unsigned NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_lead (company_id, lead_code),
				KEY idx_comp_status (company_id, status)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_custom_forms (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				form_type varchar(20) NOT NULL DEFAULT 'lead',
				field_key varchar(60) NOT NULL,
				field_label varchar(120) NOT NULL,
				field_type varchar(30) NOT NULL DEFAULT 'text',
				options_text varchar(255) NULL,
				sort_order int(11) NOT NULL DEFAULT 10,
				is_required tinyint(1) NOT NULL DEFAULT 0,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_form_field (company_id, form_type, field_key)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_projects (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				project_code varchar(40) NOT NULL,
				title varchar(180) NOT NULL,
				module_name varchar(120) NOT NULL DEFAULT 'Field Ops',
				assigned_user varchar(120) NULL,
				status varchar(30) NOT NULL DEFAULT 'Open',
				due_date date NULL,
				remarks text NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_proj (company_id, project_code)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_suppliers (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				supplier_code varchar(40) NOT NULL,
				name varchar(180) NOT NULL,
				mobile varchar(25) NOT NULL,
				email varchar(150) NULL,
				gstin varchar(20) NULL,
				contact_person varchar(150) NULL,
				address text NULL,
				due_balance decimal(12,2) NOT NULL DEFAULT 0.00,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_sup (company_id, supplier_code)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_purchases (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				doc_type varchar(30) NOT NULL DEFAULT 'purchase',
				doc_no varchar(40) NOT NULL,
				supplier_id bigint(20) unsigned NOT NULL,
				item_center varchar(80) NOT NULL DEFAULT 'Main Store',
				items_json longtext NOT NULL,
				subtotal decimal(12,2) NOT NULL DEFAULT 0.00,
				tax_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				grand_total decimal(12,2) NOT NULL DEFAULT 0.00,
				paid_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				payment_mode varchar(40) NOT NULL DEFAULT 'Cash',
				status varchar(30) NOT NULL DEFAULT 'Completed',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_pdoc (company_id, doc_no)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_bom_vouchers (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				voucher_no varchar(40) NOT NULL,
				voucher_mode varchar(30) NOT NULL DEFAULT 'assemble',
				finished_item_id bigint(20) unsigned NOT NULL,
				finished_qty decimal(12,2) NOT NULL DEFAULT 1.00,
				raw_items_json longtext NOT NULL,
				extra_expense decimal(12,2) NOT NULL DEFAULT 0.00,
				damaged_qty decimal(12,2) NOT NULL DEFAULT 0.00,
				notes varchar(255) NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_bom (company_id, voucher_no)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_rental_allocations (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				customer_id bigint(20) unsigned NOT NULL,
				site_name varchar(160) NOT NULL,
				item_name varchar(180) NOT NULL,
				daily_rate decimal(10,2) NOT NULL DEFAULT 0.00,
				start_date date NOT NULL,
				days_billed int(11) NOT NULL DEFAULT 0,
				last_attendance_date date NULL,
				status varchar(30) NOT NULL DEFAULT 'active',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_cust (company_id, customer_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_ledger_entries (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				entry_no varchar(40) NOT NULL,
				entry_type varchar(40) NOT NULL DEFAULT 'journal',
				account_group varchar(80) NOT NULL DEFAULT 'General Ledger',
				account_name varchar(160) NOT NULL,
				debit_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				credit_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				gst_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				ref_voucher varchar(60) NULL,
				reconciled tinyint(1) NOT NULL DEFAULT 0,
				entry_date date NOT NULL,
				notes text NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_ledg (company_id, entry_no)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_hr_requests (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				technician_id bigint(20) unsigned NULL,
				request_type varchar(30) NOT NULL DEFAULT 'leave',
				title varchar(180) NOT NULL,
				detail_text text NULL,
				from_date date NULL,
				to_date date NULL,
				amount decimal(12,2) NOT NULL DEFAULT 0.00,
				is_paid tinyint(1) NOT NULL DEFAULT 1,
				status varchar(30) NOT NULL DEFAULT 'Pending',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_req (company_id, request_type, status)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_loyalty_ledger (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				customer_id bigint(20) unsigned NOT NULL,
				points_delta int(11) NOT NULL DEFAULT 0,
				balance_after int(11) NOT NULL DEFAULT 0,
				tx_type varchar(40) NOT NULL DEFAULT 'earn',
				notes varchar(255) NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_cust (company_id, customer_id)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_web_orders (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				order_no varchar(40) NOT NULL,
				customer_name varchar(160) NOT NULL,
				mobile varchar(25) NOT NULL,
				address text NULL,
				items_json longtext NOT NULL,
				coupon_code varchar(40) NULL,
				discount_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				shipping_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				grand_total decimal(12,2) NOT NULL DEFAULT 0.00,
				payment_mode varchar(40) NOT NULL DEFAULT 'COD',
				order_status varchar(40) NOT NULL DEFAULT 'Pending',
				driver_name varchar(120) NULL,
				invoice_id bigint(20) unsigned NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_wo (company_id, order_no)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_locations (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				country varchar(80) NOT NULL DEFAULT 'India',
				state_name varchar(120) NOT NULL,
				city_name varchar(120) NULL,
				area_name varchar(140) NULL,
				pincode varchar(20) NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_loc (company_id, state_name)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_messaging_configs (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				channel varchar(30) NOT NULL DEFAULT 'email',
				branch_name varchar(120) NOT NULL DEFAULT 'Main Branch',
				config_json longtext NOT NULL,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_chan (company_id, channel)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_lead_webhooks (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				provider varchar(40) NOT NULL DEFAULT 'google_ads',
				branch_name varchar(120) NOT NULL DEFAULT 'Main Branch',
				webhook_url varchar(255) NOT NULL,
				webhook_key varchar(120) NOT NULL,
				is_connected tinyint(1) NOT NULL DEFAULT 1,
				last_test_at datetime NULL,
				PRIMARY KEY  (id),
				KEY idx_comp_prov (company_id, provider)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_support_tickets (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				ticket_no varchar(40) NOT NULL,
				ticket_kind varchar(30) NOT NULL DEFAULT 'support',
				product_type varchar(100) NOT NULL DEFAULT 'AD Universe ERP',
				error_type varchar(80) NOT NULL DEFAULT 'General',
				urgency varchar(40) NOT NULL DEFAULT 'Normal',
				subject varchar(200) NOT NULL,
				message text NOT NULL,
				replies_json longtext NULL,
				status varchar(30) NOT NULL DEFAULT 'Open',
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_sup (company_id, ticket_no)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_crm_masters (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				master_type varchar(40) NOT NULL,
				code varchar(50) NULL,
				name varchar(160) NOT NULL,
				meta_json longtext NULL,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_mtype (company_id, master_type)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_installments (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				contract_id bigint(20) unsigned NOT NULL,
				customer_id bigint(20) unsigned NOT NULL,
				installment_no int(11) NOT NULL DEFAULT 1,
				due_date date NOT NULL,
				amount decimal(12,2) NOT NULL DEFAULT 0.00,
				paid_amount decimal(12,2) NOT NULL DEFAULT 0.00,
				payment_mode varchar(40) NULL,
				status varchar(30) NOT NULL DEFAULT 'Due',
				paid_at datetime NULL,
				PRIMARY KEY  (id),
				KEY idx_comp_inst (company_id, contract_id, status)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_employee_stock (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				challan_no varchar(40) NOT NULL,
				technician_id bigint(20) unsigned NOT NULL,
				item_id bigint(20) unsigned NOT NULL,
				qty decimal(12,2) NOT NULL DEFAULT 1.00,
				direction varchar(20) NOT NULL DEFAULT 'issue',
				notes varchar(255) NULL,
				issue_date date NOT NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_emp_stk (company_id, technician_id, direction)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_user_permissions (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				wp_user_id bigint(20) unsigned NOT NULL,
				module_key varchar(50) NOT NULL,
				can_view tinyint(1) NOT NULL DEFAULT 1,
				can_export tinyint(1) NOT NULL DEFAULT 0,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_user_mod (company_id, wp_user_id, module_key)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_service_messages (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				customer_id bigint(20) unsigned NULL,
				contract_id bigint(20) unsigned NULL,
				pm_id bigint(20) unsigned NULL,
				complaint_id bigint(20) unsigned NULL,
				channel varchar(20) NOT NULL DEFAULT 'whatsapp',
				message_type varchar(40) NOT NULL DEFAULT 'service_reminder',
				recipient_name varchar(150) NULL,
				mobile varchar(30) NULL,
				email varchar(150) NULL,
				message_text text NOT NULL,
				status varchar(30) NOT NULL DEFAULT 'Sent',
				sent_by bigint(20) unsigned NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_msg (company_id, message_type, created_at)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_scheduled_services (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				branch_id bigint(20) unsigned NOT NULL DEFAULT 0,
				customer_id bigint(20) unsigned NOT NULL,
				appliance_id bigint(20) unsigned NULL,
				source_type varchar(30) NOT NULL DEFAULT 'amc',
				source_id bigint(20) unsigned NULL,
				source_ref varchar(60) NULL,
				category varchar(80) NOT NULL DEFAULT 'RO Purifier',
				model_name varchar(160) NULL,
				area varchar(120) NULL,
				scheduled_date date NOT NULL,
				visit_number int(11) NOT NULL DEFAULT 1,
				total_visits int(11) NOT NULL DEFAULT 4,
				status varchar(30) NOT NULL DEFAULT 'Scheduled',
				ticket_id bigint(20) unsigned NULL,
				technician_id bigint(20) unsigned NULL,
				notified_at datetime NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_sched (company_id, scheduled_date, status)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_complaint_messages (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				complaint_id bigint(20) unsigned NOT NULL,
				sender_role varchar(30) NOT NULL DEFAULT 'admin',
				sender_name varchar(150) NOT NULL,
				visibility varchar(20) NOT NULL DEFAULT 'internal',
				message_text text NOT NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_cmsg (company_id, complaint_id, created_at)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_manufacturing_orders (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				order_no varchar(40) NOT NULL,
				customer_id bigint(20) unsigned NULL,
				customer_name varchar(160) NULL,
				product_name varchar(180) NOT NULL,
				category varchar(80) NOT NULL DEFAULT 'RO Purifier',
				finished_item_id bigint(20) unsigned NULL,
				qty decimal(12,2) NOT NULL DEFAULT 1.00,
				raw_materials_json longtext NOT NULL,
				raw_cost_total decimal(12,2) NOT NULL DEFAULT 0.00,
				labor_cost decimal(12,2) NOT NULL DEFAULT 0.00,
				extra_charges decimal(12,2) NOT NULL DEFAULT 0.00,
				total_cost decimal(12,2) NOT NULL DEFAULT 0.00,
				selling_price decimal(12,2) NOT NULL DEFAULT 0.00,
				assigned_tech_id bigint(20) unsigned NULL,
				assigned_tech_name varchar(150) NULL,
				checklist_json longtext NULL,
				status varchar(30) NOT NULL DEFAULT 'In Production',
				completed_at datetime NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_mfg (company_id, order_no)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_customer_notifications (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				customer_id bigint(20) unsigned NOT NULL,
				title varchar(180) NOT NULL,
				message text NOT NULL,
				channel varchar(30) NOT NULL DEFAULT 'app',
				ref_type varchar(40) NULL,
				ref_id bigint(20) unsigned NULL,
				is_read tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				KEY idx_comp_notif (company_id, customer_id, is_read)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_subscription_plans (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				plan_code varchar(40) NOT NULL,
				plan_name varchar(120) NOT NULL,
				description varchar(255) NULL,
				features_json longtext NOT NULL,
				max_users int(11) NOT NULL DEFAULT 10,
				max_branches int(11) NOT NULL DEFAULT 2,
				duration_days int(11) NOT NULL DEFAULT 365,
				price_monthly decimal(12,2) NOT NULL DEFAULT 0.00,
				price_annual decimal(12,2) NOT NULL DEFAULT 0.00,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_plan_code (plan_code)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_owner_leads (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				lead_code varchar(40) NOT NULL,
				company_name varchar(180) NOT NULL,
				contact_name varchar(150) NOT NULL,
				mobile varchar(30) NOT NULL,
				email varchar(160) NULL,
				city varchar(120) NULL,
				source varchar(60) NOT NULL DEFAULT 'Website',
				interested_plan varchar(60) NOT NULL DEFAULT 'Premier',
				stage varchar(40) NOT NULL DEFAULT 'New',
				trial_company_id bigint(20) unsigned NULL,
				next_followup date NULL,
				notes text NULL,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_owner_lead (lead_code),
				KEY idx_stage (stage)
			) {$charset};",

			"CREATE TABLE {$prefix}ad_custom_roles (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				company_id bigint(20) unsigned NOT NULL DEFAULT 1,
				role_key varchar(60) NOT NULL,
				role_name varchar(120) NOT NULL,
				description varchar(255) NULL,
				permissions_json longtext NOT NULL,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
				PRIMARY KEY  (id),
				UNIQUE KEY uniq_comp_role (company_id, role_key)
			) {$charset};",
		);
	}

	/**
	 * Safely add additive columns on existing MySQL/MariaDB tables without touching existing rows.
	 */
	public static function maybe_upgrade_columns( string $prefix ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_col' ) ) {
			return;
		}
		$additions = array(
			"{$prefix}ad_service_bookings" => array(
				'company_id' => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 1',
				'branch_id'  => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
			),
			"{$prefix}ad_customers"        => array(
				'branch_id'  => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
				'country'    => "VARCHAR(100) NOT NULL DEFAULT 'India'",
				'state_name' => "VARCHAR(120) NOT NULL DEFAULT 'Gujarat'",
				'lat'        => 'DECIMAL(10,7) NULL',
				'lng'        => 'DECIMAL(10,7) NULL',
				'is_active'  => 'TINYINT(1) NOT NULL DEFAULT 1',
			),
			"{$prefix}ad_appliances"       => array(
				'branch_id'    => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
				'photo_url'    => 'VARCHAR(500) NULL',
				'inventory_id' => 'BIGINT(20) UNSIGNED NULL',
				'address_id'   => 'BIGINT(20) UNSIGNED NULL',
				'is_active'    => 'TINYINT(1) NOT NULL DEFAULT 1',
			),
			"{$prefix}ad_technicians"      => array(
				'branch_id'  => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
				'categories' => "VARCHAR(255) NOT NULL DEFAULT 'RO Purifier'",
				'is_active'  => 'TINYINT(1) NOT NULL DEFAULT 1',
			),
			"{$prefix}ad_inventory"        => array(
				'branch_id'                  => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
				'brand'                      => 'VARCHAR(120) NULL',
				'description'                => 'TEXT NULL',
				'default_warranty_months'    => 'INT(11) NOT NULL DEFAULT 0',
				'default_warranty_frequency' => 'VARCHAR(40) NULL',
				'is_active'                  => 'TINYINT(1) NOT NULL DEFAULT 1',
			),
			"{$prefix}ad_stock_movements"  => array(
				'branch_id'      => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
				'from_branch_id' => 'BIGINT(20) UNSIGNED NULL',
				'to_branch_id'   => 'BIGINT(20) UNSIGNED NULL',
				'sku_code'       => 'VARCHAR(50) NULL',
			),
			"{$prefix}ad_part_submissions" => array(
				'branch_id' => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
			),
			"{$prefix}ad_complaints"       => array(
				'branch_id'           => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
				'area'                => 'VARCHAR(120) NULL',
				'source'              => "VARCHAR(40) NOT NULL DEFAULT 'CRM'",
				'service_type'        => "VARCHAR(40) NOT NULL DEFAULT 'Complaint'",
				'lat'                 => 'DECIMAL(10,7) NULL',
				'lng'                 => 'DECIMAL(10,7) NULL',
				'assigned_at'         => 'DATETIME NULL',
				'address_id'          => 'BIGINT(20) UNSIGNED NULL',
				'parent_complaint_id' => 'BIGINT(20) UNSIGNED NULL',
				'problem_photo_url'   => 'VARCHAR(500) NULL',
			),
			"{$prefix}ad_amc_contracts"    => array(
				'branch_id'        => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
				'address_id'       => 'BIGINT(20) UNSIGNED NULL',
				'plan_features'    => 'TEXT NULL',
				'plan_description' => 'TEXT NULL',
				'category'         => "VARCHAR(80) NOT NULL DEFAULT 'RO Purifier'",
				'model_name'       => 'VARCHAR(160) NULL',
				'frequency'        => "VARCHAR(40) NOT NULL DEFAULT 'Quarterly'",
				'duration_months'  => 'INT(11) NOT NULL DEFAULT 12',
				'plan_source'      => "VARCHAR(30) NOT NULL DEFAULT 'amc'",
			),
			"{$prefix}ad_invoices"         => array(
				'branch_id'          => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
				'warranty_months'    => 'INT(11) NOT NULL DEFAULT 0',
				'warranty_frequency' => 'VARCHAR(40) NULL',
				'product_category'   => 'VARCHAR(80) NULL',
			),
			"{$prefix}ad_leads"            => array(
				'branch_id' => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
			),
			"{$prefix}ad_purchases"        => array(
				'branch_id' => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
			),
			"{$prefix}ad_employee_stock"   => array(
				'branch_id' => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
			),
			"{$prefix}ad_scheduled_services" => array(
				'branch_id' => 'BIGINT(20) UNSIGNED NOT NULL DEFAULT 0',
			),
			"{$prefix}ad_locations"        => array(
				'area_name' => 'VARCHAR(140) NULL',
				'pincode'   => 'VARCHAR(20) NULL',
			),
			"{$prefix}ad_audit_logs"       => array(
				'severity' => "VARCHAR(20) NOT NULL DEFAULT 'info'",
			),
			"{$prefix}ad_companies"        => array(
				'company_slug'     => 'VARCHAR(80) NULL',
				'plan_id'          => 'BIGINT(20) UNSIGNED NULL',
				'is_trial'         => 'TINYINT(1) NOT NULL DEFAULT 0',
				'trial_started_at' => 'DATETIME NULL',
				'billing_cycle'    => "VARCHAR(30) NOT NULL DEFAULT 'monthly'",
				'notes'            => 'TEXT NULL',
			),
		);
		foreach ( $additions as $table => $cols ) {
			$existing = $wpdb->get_col( "SHOW COLUMNS FROM {$table}", 0 );
			if ( ! is_array( $existing ) || empty( $existing ) ) {
				continue;
			}
			foreach ( $cols as $col => $def ) {
				if ( ! in_array( $col, $existing, true ) ) {
					$wpdb->query( "ALTER TABLE {$table} ADD COLUMN {$col} {$def}" );
				}
			}
		}
		// Migrate legacy company-only SKU unique key to branch-scoped unique key (company_id, branch_id, part_code).
		if ( ! str_contains( get_class( $wpdb ), 'SQLite' ) ) {
			$inv_table = "{$prefix}ad_inventory";
			$old_idx   = $wpdb->get_results( "SHOW INDEX FROM {$inv_table} WHERE Key_name = 'uniq_comp_sku'", 'ARRAY_A' );
			if ( ! empty( $old_idx ) ) {
				$wpdb->query( "ALTER TABLE {$inv_table} DROP INDEX uniq_comp_sku" );
			}
			$new_idx = $wpdb->get_results( "SHOW INDEX FROM {$inv_table} WHERE Key_name = 'uniq_comp_branch_sku'", 'ARRAY_A' );
			if ( empty( $new_idx ) ) {
				$wpdb->query( "ALTER TABLE {$inv_table} ADD UNIQUE KEY uniq_comp_branch_sku (company_id, branch_id, part_code)" );
			}
		}
	}

	/**
	 * Backwards-compatible SQL accessor for tests.
	 */
	public static function get_bookings_table_sql( string $prefix = 'wp_', string $charset = 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci' ): string {
		$all = self::get_all_table_ddls( $prefix, $charset );
		foreach ( $all as $ddl ) {
			if ( str_contains( $ddl, 'ad_service_bookings' ) ) {
				return str_replace( 'CREATE TABLE ', 'CREATE TABLE IF NOT EXISTS ', $ddl );
			}
		}
		return str_replace( 'CREATE TABLE ', 'CREATE TABLE IF NOT EXISTS ', $all[0] );
	}
}
