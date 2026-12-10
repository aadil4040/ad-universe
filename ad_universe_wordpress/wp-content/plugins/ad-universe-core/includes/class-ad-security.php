<?php
/**
 * Enterprise Security, Role Scoping, Server-Side Decimal Math & CSV Sanitization Helpers
 * Enforces strict tenant/company_id isolation, nonce & RBAC checks, OTP secrecy,
 * wholesale cost stripping, and spreadsheet formula-injection neutralization.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Security {

	/**
	 * Resolve effective AD Universe portal role for current WordPress user.
	 */
	public static function get_current_portal_role(): string {
		if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) {
			return 'guest';
		}
		if ( current_user_can( 'manage_options' ) ) {
			return 'admin';
		}
		$user = wp_get_current_user();
		if ( ! $user || empty( $user->roles ) || ! is_array( $user->roles ) ) {
			return 'customer';
		}
		if ( in_array( 'shop_manager', $user->roles, true ) ) {
			return 'admin';
		}
		if ( ! empty( $user->ID ) && function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( (int) $user->ID, '_ad_is_company_admin', true ) ) {
			return 'admin';
		}
		if ( in_array( 'ad_crm', $user->roles, true ) ) {
			return 'crm';
		}
		if ( in_array( 'ad_billing', $user->roles, true ) ) {
			return 'billing';
		}
		if ( in_array( 'ad_technician', $user->roles, true ) ) {
			return 'technician';
		}
		return 'customer';
	}

	/**
	 * Check whether logged-in user can view a requested portal view.
	 */
	public static function can_access_portal( string $requested_portal ): bool {
		$role = self::get_current_portal_role();
		if ( 'guest' === $role ) {
			return false;
		}
		if ( 'owner' === $requested_portal ) {
			return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) && self::is_verified_owner_user( get_current_user_id() );
		}
		if ( 'platform' === $requested_portal ) {
			return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) && self::has_verified_owner_gate();
		}
		if ( 'admin' === $role ) {
			return true; // Store / Company Admin can inspect company workspaces (except hidden platform owner gate).
		}
		if ( 'software' === $requested_portal ) {
			$requested_portal = 'billing';
		}
		if ( 'staff' === $requested_portal ) {
			return in_array( $role, array( 'crm', 'billing' ), true );
		}
		return $role === $requested_portal;
	}

	/**
	 * Determine whether user is a WordPress Super Admin (manage_options capability, never a non-admin portal role).
	 */
	public static function is_wp_super_admin( int $uid = 0 ): bool {
		if ( $uid <= 0 && function_exists( 'get_current_user_id' ) ) {
			$uid = (int) get_current_user_id();
		}
		if ( $uid <= 0 || ! function_exists( 'user_can' ) || ! user_can( $uid, 'manage_options' ) ) {
			return false;
		}
		$user  = function_exists( 'get_user_by' ) ? get_user_by( 'id', $uid ) : null;
		$roles = ( is_object( $user ) && ! empty( $user->roles ) && is_array( $user->roles ) ) ? $user->roles : array();
		foreach ( array( 'ad_customer', 'ad_technician', 'ad_crm', 'ad_billing', 'ad_staff', 'ad_company_admin', 'shop_manager' ) as $portal_role_slug ) {
			if ( in_array( $portal_role_slug, $roles, true ) ) {
				return false;
			}
		}
		if ( function_exists( 'get_user_meta' ) && ! in_array( 'administrator', $roles, true ) && '1' === (string) get_user_meta( $uid, '_ad_is_company_admin', true ) ) {
			return false;
		}
		return true;
	}

	/**
	 * All 25 SaaS module feature keys aligned with 0.10.0 & Guruch 11-video modules.
	 *
	 * @return array<string,string>
	 */
	public static function get_all_feature_keys(): array {
		return array(
			'dashboard'         => 'Executive Dashboard',
			'crm_portal'        => 'CRM Portal & Leads',
			'billing_portal'    => 'Billing / Accounts Portal',
			'pm_portal'         => 'Preventive Maintenance Portal',
			'technician_portal' => 'Technician Field Portal',
			'customer_portal'   => 'Customer 360 & Self-Service',
			'tracking'          => 'Technician 15s GPS Tracking',
			'complaint_map'     => 'Complaint & Dispatch Map',
			'customers'         => 'Customer 360 & Appliances',
			'billing'           => 'GST Billing, Split Pay & Hold Bill',
			'inventory'         => 'Inventory, BOM & Stock Transfer',
			'orders'            => 'Purchase, PO, GRN & Sales Orders',
			'reports'           => 'Trial Balance, P&L, BS & GSTR',
			'crm'               => 'Leads, IndiaMart & Form Builders',
			'complaints'        => 'Complaints & 6-Digit OTP',
			'services'          => 'AMC & Rental Periodic Billing',
			'field'             => 'Technician Party Allocation',
			'commissions'       => 'Technician Commissions',
			'expenses'          => 'Expenses & Travel KM Claims',
			'hr'                => 'HR, Payroll, Form 16 & Leaves',
			'loyalty'           => 'Loyalty Points & Wallet',
			'notifications'     => 'SMS, Email & WhatsApp Alerts',
			'website'           => 'Company Microsite & SEO',
			'webshop'           => 'Online Webshop, Cart & Razorpay',
			'reseller'          => 'Reseller Referral & KYC',
			'masters'           => 'Masters & Bulk CSV Import',
			'service_messages'  => 'Service & AMC Reminders',
			'manufacturing'     => 'Manufacturing & Custom BOM',
		);
	}

	/**
	 * Default enabled feature map for Silver, Gold, Premier, or Custom tiers.
	 *
	 * @return array<string,bool>
	 */
	public static function get_package_default_features( string $tier = 'silver' ): array {
		$tier = strtolower( trim( $tier ) );
		$all  = array_keys( self::get_all_feature_keys() );
		$map  = array();
		foreach ( $all as $k ) {
			$map[ $k ] = true;
		}
		if ( 'premier' === $tier ) {
			return $map;
		}
		$silver = array( 'dashboard', 'crm_portal', 'billing_portal', 'customer_portal', 'technician_portal', 'customers', 'billing', 'inventory', 'complaints', 'commissions', 'masters' );
		$gold   = array_merge( $silver, array( 'pm_portal', 'services', 'service_messages', 'manufacturing', 'orders', 'reports', 'crm', 'field', 'expenses', 'hr', 'notifications' ) );
		$allow  = ( 'gold' === $tier ) ? $gold : $silver;
		foreach ( $all as $k ) {
			$map[ $k ] = in_array( $k, $allow, true );
		}
		return $map;
	}

	/**
	 * Map an API operation name to its Owner-controlled SaaS feature flag key.
	 */
	public static function get_op_feature_key( string $op ): string {
		$map = array(
			'save_customer'              => 'customers',
			'update_customer'            => 'customers',
			'set_customer_credentials'   => 'customers',
			'send_customer_credentials'  => 'customers',
			'save_customer_address'      => 'customers',
			'delete_customer_address'    => 'customers',
			'add_appliance'              => 'customers',
			'update_appliance'           => 'customers',
			'toggle_appliance_status'    => 'customers',
			'get_appliance_history'      => 'customers',
			'book_complaint'                 => 'complaints',
			'assign_dispatch_technician'     => 'complaints',
			'update_complaint'               => 'complaints',
			'reopen_complaint'               => 'complaints',
			'sync_dispatch_state'            => 'complaints',
			'bulk_accept_complaints'         => 'complaints',
			'get_complaint_detail'           => 'complaints',
			'add_complaint_message'          => 'complaints',
			'submit_complaint_review'        => 'complaints',
			'save_technician'                => 'field',
			'update_technician'              => 'field',
			'allocate_tech_parties'          => 'field',
			'tech_attendance'                => 'field',
			'tech_gps_ping'                  => 'field',
			'save_inventory'                 => 'inventory',
			'update_inventory'               => 'inventory',
			'toggle_inventory_status'        => 'inventory',
			'toggle_technician_status'       => 'field',
			'submit_part'                    => 'inventory',
			'decide_part'                    => 'inventory',
			'create_bom_voucher'             => 'inventory',
			'stock_adjust_transfer'          => 'inventory',
			'create_stock_transfer'          => 'inventory',
			'receive_stock_transfer'         => 'inventory',
			'cancel_stock_transfer'          => 'inventory',
			'employee_stock_tx'              => 'inventory',
			'save_manufacturing_order'       => 'manufacturing',
			'complete_manufacturing_order'   => 'manufacturing',
			'update_manufacturing_checklist' => 'manufacturing',
			'create_amc'                     => 'services',
			'complete_pm_visit'              => 'services',
			'allocate_bulk_services'         => 'services',
			'get_scheduled_services'         => 'services',
			'receive_installment_payment'    => 'services',
			'create_rental_allocation'       => 'services',
			'mark_rental_bill'               => 'services',
			'send_service_reminder'          => 'service_messages',
			'notify_selected_services'       => 'service_messages',
			'save_message_templates'         => 'service_messages',
			'create_invoice'           => 'billing',
			'record_payment'           => 'billing',
			'generate_bill_from_complaint' => 'billing',
			'save_supplier'            => 'orders',
			'create_purchase'          => 'orders',
			'save_ledger_entry'        => 'reports',
			'reconcile_bank_entry'     => 'reports',
			'generate_payroll'         => 'hr',
			'save_hr_request'          => 'hr',
			'decide_hr_request'        => 'hr',
			'submit_expense_claim'     => 'expenses',
			'decide_expense_claim'     => 'expenses',
			'save_lead'                => 'crm',
			'update_lead_status'       => 'crm',
			'save_custom_form_field'   => 'crm',
			'save_project'             => 'crm',
			'connect_lead_webhook'     => 'crm',
			'test_lead_webhook'        => 'crm',
			'save_crm_master'          => 'masters',
			'update_crm_master'        => 'masters',
			'toggle_crm_master'        => 'masters',
			'delete_crm_master'        => 'masters',
			'save_location'            => 'masters',
			'delete_location'          => 'masters',
			'import_master_csv'        => 'masters',
			'import_customers_csv'     => 'customers',
			'import_customers_excel'   => 'customers',
			'save_messaging_config'    => 'notifications',
			'send_test_email'          => 'notifications',
			'send_test_sms'            => 'notifications',
			'send_test_whatsapp'       => 'notifications',
			'send_bulk_promo_emails'   => 'notifications',
			'adjust_loyalty_points'    => 'loyalty',
			'update_web_order'         => 'webshop',
		);
		return $map[ $op ] ?? '';
	}

	/**
	 * Merge default choices with active company CRM Master entries for a given master_type.
	 *
	 * @param array<int,array<string,mixed>> $crm_masters Rows from ad_crm_masters.
	 * @param string                         $master_type Master key (e.g. 'oem', 'complaint_issue').
	 * @param array<int,string>              $defaults    Built-in fallback options.
	 * @return array<int,string>
	 */
	public static function get_master_choices( array $crm_masters, string $master_type, array $defaults = array() ): array {
		$seen = array();
		$out  = array();
		foreach ( $crm_masters as $m ) {
			if ( (string) ( $m['master_type'] ?? '' ) !== $master_type ) {
				continue;
			}
			if ( isset( $m['is_active'] ) && empty( $m['is_active'] ) ) {
				continue;
			}
			$name = trim( (string) ( $m['name'] ?? '' ) );
			if ( '' !== $name && ! isset( $seen[ strtolower( $name ) ] ) ) {
				$seen[ strtolower( $name ) ] = true;
				$out[]                       = $name;
			}
		}
		foreach ( $defaults as $d ) {
			$name = trim( (string) $d );
			if ( '' !== $name && ! isset( $seen[ strtolower( $name ) ] ) ) {
				$seen[ strtolower( $name ) ] = true;
				$out[]                       = $name;
			}
		}
		return $out;
	}

	/**
	 * Merge active Master Appliance Categories (`category_brand` / `appliance_category`) with defaults.
	 *
	 * @param array<int,array<string,mixed>> $crm_masters Rows from ad_crm_masters.
	 * @return array<int,string>
	 */
	public static function get_master_category_choices( array $crm_masters ): array {
		$defaults = array( 'RO Purifier', 'Water Softener', 'Gas / Electric Geyser', 'Washing Machine', 'Split AC' );
		$primary  = self::get_master_choices( $crm_masters, 'category_brand', array() );
		$alt      = self::get_master_choices( $crm_masters, 'appliance_category', $defaults );
		return array_values( array_unique( array_merge( $primary, $alt ) ) );
	}

	/**
	 * Merge company Master AMC Plans (from ad_crm_masters where master_type = 'amc_plan') with built-in defaults.
	 *
	 * @param array<int,array<string,mixed>> $crm_masters Rows from ad_crm_masters.
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_amc_plan_masters( array $crm_masters ): array {
		$out  = array();
		$seen = array();
		foreach ( $crm_masters as $m ) {
			if ( 'amc_plan' !== (string) ( $m['master_type'] ?? '' ) ) {
				continue;
			}
			if ( isset( $m['is_active'] ) && empty( $m['is_active'] ) ) {
				continue;
			}
			$name = trim( (string) ( $m['name'] ?? '' ) );
			if ( '' === $name || isset( $seen[ strtolower( $name ) ] ) ) {
				continue;
			}
			$seen[ strtolower( $name ) ] = true;
			$meta                        = json_decode( (string) ( $m['meta_json'] ?? '{}' ), true );
			$meta                        = is_array( $meta ) ? $meta : array();
			$out[]                       = array(
				'id'              => (int) ( $m['id'] ?? 0 ),
				'code'            => (string) ( $m['code'] ?? '' ),
				'name'            => $name,
				'amount'          => max( 0.0, (float) ( $meta['amount'] ?? 2999 ) ),
				'duration_months' => max( 1, (int) ( $meta['duration_months'] ?? 12 ) ),
				'frequency'       => trim( (string) ( $meta['frequency'] ?? 'Quarterly' ) ) ?: 'Quarterly',
				'features'        => trim( (string) ( $meta['features'] ?? '' ) ),
				'description'     => trim( (string) ( $meta['description'] ?? '' ) ),
			);
		}
		$defaults = array(
			array(
				'id'              => 0,
				'code'            => 'AMC-GOLD',
				'name'            => 'Gold Complete RO AMC',
				'amount'          => 3499,
				'duration_months' => 12,
				'frequency'       => 'Quarterly',
				'features'        => '4 Quarterly PM Visits, Sediment + Carbon Filter Replacements, Unlimited Breakdown Visits',
				'description'     => 'Full 1-year preventive protection with quarterly scheduled service visits.',
			),
			array(
				'id'              => 0,
				'code'            => 'AMC-SILVER',
				'name'            => 'Silver Service-Only AMC',
				'amount'          => 1999,
				'duration_months' => 12,
				'frequency'       => 'Half Yearly',
				'features'        => '2 Half-Yearly Routine Services, TDS Check & Sanitisation, Priority Dispatch',
				'description'     => 'Labour & routine inspection AMC every 6 months.',
			),
			array(
				'id'              => 0,
				'code'            => 'AMC-PLATINUM',
				'name'            => 'Platinum Membrane + Total Care AMC',
				'amount'          => 4999,
				'duration_months' => 12,
				'frequency'       => 'Quarterly',
				'features'        => 'RO Membrane + Filters + Electricals Covered, 4 Quarterly Visits, Zero Visit Charge',
				'description'     => 'All-inclusive comprehensive spare + preventive maintenance contract.',
			),
		);
		foreach ( $defaults as $def ) {
			if ( ! isset( $seen[ strtolower( $def['name'] ) ] ) ) {
				$seen[ strtolower( $def['name'] ) ] = true;
				$out[]                              = $def;
			}
		}
		return $out;
	}

	/**
	 * Granular RBAC module & action schema for Company Admin Custom Role Builder.
	 *
	 * @return array<string,array{label:string,actions:array<string,string>}>
	 */
	public static function get_rbac_modules_schema(): array {
		return array(
			'complaints'    => array( 'label' => 'Complaints', 'actions' => array( 'view' => 'View', 'create' => 'Create', 'edit' => 'Edit / OTP', 'assign' => 'Assign Tech' ) ),
			'customers'     => array( 'label' => 'Customers', 'actions' => array( 'view' => 'View 360', 'create' => 'Add', 'edit' => 'Edit / Creds', 'export' => 'Export CSV' ) ),
			'billing'       => array( 'label' => 'Billing & GST', 'actions' => array( 'view' => 'View Bills', 'create' => 'Create Invoice', 'edit' => 'Record Pay / Hold', 'export' => 'Export CSV' ) ),
			'purchase'      => array( 'label' => 'Purchase/PO', 'actions' => array( 'view' => 'View PO', 'create' => 'Create PO / Supplier', 'edit' => 'Edit / GRN' ) ),
			'amc'           => array( 'label' => 'AMC', 'actions' => array( 'view' => 'View Calendar / Plans', 'create' => 'Create AMC / Rental', 'edit' => 'PM / Allocate / Notify' ) ),
			'inventory'     => array( 'label' => 'Inventory', 'actions' => array( 'view' => 'View Stock', 'create' => 'Add SKU / BOM', 'edit' => 'Transfer / Approve Parts' ) ),
			'technicians'   => array( 'label' => 'Technicians', 'actions' => array( 'view' => 'View Fleet', 'create' => 'Add Tech', 'edit' => 'Edit / Allocate / HR' ) ),
			'manufacturing' => array( 'label' => 'Manufacturing', 'actions' => array( 'view' => 'View Orders', 'create' => 'Create Order', 'edit' => 'Checklist / Stock' ) ),
			'accounts'      => array( 'label' => 'Accounts', 'actions' => array( 'view' => 'View Ledger / GSTR', 'create' => 'Post Entry', 'edit' => 'Reconcile / Payroll' ) ),
			'crm'           => array( 'label' => 'Leads/Messaging', 'actions' => array( 'view' => 'View Leads / Reminders', 'create' => 'Add Lead / Msg', 'edit' => 'Stage / Forms / Templates' ) ),
			'reports'       => array( 'label' => 'Reports', 'actions' => array( 'view' => 'Analytics & SLA', 'export' => 'Export Reports' ) ),
			'settings'      => array( 'label' => 'Settings', 'actions' => array( 'view' => 'Masters & Settings', 'create' => 'Add Masters / Locations', 'edit' => 'Company Settings' ) ),
		);
	}

	/**
	 * Map API operation to granular RBAC module + action tuple.
	 *
	 * @return array{0:string,1:string}|null
	 */
	public static function get_op_rbac_requirement( string $op ): ?array {
		$map = array(
			'save_customer'                 => array( 'customers', 'create' ),
			'update_customer'               => array( 'customers', 'edit' ),
			'set_customer_credentials'      => array( 'customers', 'edit' ),
			'send_customer_credentials'     => array( 'customers', 'edit' ),
			'save_customer_address'         => array( 'customers', 'edit' ),
			'delete_customer_address'       => array( 'customers', 'edit' ),
			'add_appliance'                 => array( 'customers', 'create' ),
			'update_appliance'              => array( 'customers', 'edit' ),
			'toggle_appliance_status'       => array( 'customers', 'edit' ),
			'import_customers_csv'          => array( 'customers', 'create' ),
			'import_customers_excel'        => array( 'customers', 'create' ),
			'get_customer_360'              => array( 'customers', 'view' ),
			'get_appliance_history'         => array( 'customers', 'view' ),
			'book_complaint'                => array( 'complaints', 'create' ),
			'assign_dispatch_technician'    => array( 'complaints', 'assign' ),
			'update_complaint'              => array( 'complaints', 'edit' ),
			'reopen_complaint'              => array( 'complaints', 'edit' ),
			'sync_dispatch_state'           => array( 'complaints', 'view' ),
			'get_complaint_detail'          => array( 'complaints', 'view' ),
			'add_complaint_message'         => array( 'complaints', 'edit' ),
			'create_invoice'                => array( 'billing', 'create' ),
			'generate_bill_from_complaint'  => array( 'billing', 'create' ),
			'record_payment'                => array( 'billing', 'edit' ),
			'update_web_order'              => array( 'billing', 'edit' ),
			'save_supplier'                 => array( 'purchase', 'create' ),
			'create_purchase'               => array( 'purchase', 'create' ),
			'create_amc'                    => array( 'amc', 'create' ),
			'complete_pm_visit'             => array( 'amc', 'edit' ),
			'allocate_bulk_services'        => array( 'amc', 'edit' ),
			'notify_selected_services'      => array( 'amc', 'edit' ),
			'receive_installment_payment'   => array( 'amc', 'edit' ),
			'create_rental_allocation'      => array( 'amc', 'create' ),
			'mark_rental_bill'              => array( 'amc', 'edit' ),
			'save_inventory'                => array( 'inventory', 'create' ),
			'update_inventory'              => array( 'inventory', 'edit' ),
			'toggle_inventory_status'       => array( 'inventory', 'edit' ),
			'create_bom_voucher'            => array( 'inventory', 'create' ),
			'stock_adjust_transfer'         => array( 'inventory', 'edit' ),
			'create_stock_transfer'         => array( 'inventory', 'edit' ),
			'receive_stock_transfer'        => array( 'inventory', 'edit' ),
			'cancel_stock_transfer'         => array( 'inventory', 'edit' ),
			'employee_stock_tx'             => array( 'inventory', 'edit' ),
			'decide_part'                   => array( 'inventory', 'edit' ),
			'save_technician'               => array( 'technicians', 'create' ),
			'update_technician'             => array( 'technicians', 'edit' ),
			'toggle_technician_status'      => array( 'technicians', 'edit' ),
			'allocate_tech_parties'         => array( 'technicians', 'edit' ),
			'save_hr_request'               => array( 'technicians', 'edit' ),
			'decide_hr_request'             => array( 'technicians', 'edit' ),
			'submit_expense_claim'          => array( 'accounts', 'create' ),
			'decide_expense_claim'          => array( 'accounts', 'edit' ),
			'save_manufacturing_order'      => array( 'manufacturing', 'create' ),
			'update_manufacturing_checklist' => array( 'manufacturing', 'edit' ),
			'complete_manufacturing_order'  => array( 'manufacturing', 'edit' ),
			'save_ledger_entry'             => array( 'accounts', 'create' ),
			'reconcile_bank_entry'          => array( 'accounts', 'edit' ),
			'generate_payroll'              => array( 'accounts', 'edit' ),
			'save_lead'                     => array( 'crm', 'create' ),
			'update_lead_status'            => array( 'crm', 'edit' ),
			'save_custom_form_field'        => array( 'crm', 'edit' ),
			'save_project'                  => array( 'crm', 'create' ),
			'send_service_reminder'         => array( 'crm', 'create' ),
			'save_message_templates'        => array( 'crm', 'edit' ),
			'save_location'                 => array( 'settings', 'create' ),
			'delete_location'               => array( 'settings', 'edit' ),
			'save_branch'                   => array( 'settings', 'create' ),
			'toggle_branch_status'          => array( 'settings', 'edit' ),
			'save_crm_master'               => array( 'settings', 'create' ),
			'update_crm_master'             => array( 'settings', 'edit' ),
			'toggle_crm_master'             => array( 'settings', 'edit' ),
			'delete_crm_master'             => array( 'settings', 'edit' ),
			'import_master_csv'             => array( 'settings', 'create' ),
			'save_company_settings'         => array( 'settings', 'edit' ),
			'save_messaging_config'         => array( 'settings', 'edit' ),
			'send_test_email'               => array( 'settings', 'edit' ),
			'send_test_sms'                 => array( 'settings', 'edit' ),
			'send_test_whatsapp'            => array( 'settings', 'edit' ),
			'send_bulk_promo_emails'        => array( 'crm', 'create' ),
			'connect_lead_webhook'          => array( 'settings', 'edit' ),
			'test_lead_webhook'             => array( 'settings', 'view' ),
			'adjust_loyalty_points'         => array( 'settings', 'edit' ),
		);
		return $map[ $op ] ?? null;
	}

	/**
	 * Fetch custom RBAC role assigned to user within their company (IDOR-safe).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function get_user_custom_role( int $uid, int $company_id ): ?array {
		if ( $uid <= 0 || $company_id <= 0 || ! function_exists( 'get_user_meta' ) ) {
			return null;
		}
		$role_id = (int) get_user_meta( $uid, '_ad_custom_role_id', true );
		if ( $role_id <= 0 ) {
			return null;
		}
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return null;
		}
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ad_custom_roles WHERE id = %d AND company_id = %d AND is_active = 1 LIMIT 1", $role_id, $company_id ),
			ARRAY_A
		);
		return is_array( $row ) && ! empty( $row['id'] ) ? $row : null;
	}

	/**
	 * Check whether user has granular RBAC permission for module + action.
	 */
	public static function user_has_rbac_perm( int $uid, int $company_id, string $portal_role, string $module, string $action = 'view' ): bool {
		if ( in_array( $portal_role, array( 'platform', 'admin' ), true ) ) {
			return true;
		}
		$crole = self::get_user_custom_role( $uid, $company_id );
		if ( is_array( $crole ) ) {
			$perms = json_decode( (string) ( $crole['permissions_json'] ?? '{}' ), true );
			$perms = is_array( $perms ) ? $perms : array();
			if ( ! empty( $perms[ $module ][ $action ] ) ) {
				return true;
			}
			// Legacy role JSON compatibility: pre-4.7 roles stored ledger under 'reports'.
			if ( 'accounts' === $module && ! array_key_exists( 'accounts', $perms ) ) {
				return ! empty( $perms['reports'][ $action ] );
			}
			return false;
		}
		// Fallback to direct ad_user_permissions override if configured.
		global $wpdb;
		if ( isset( $wpdb ) && method_exists( $wpdb, 'get_row' ) && $uid > 0 ) {
			$mod_alias = match ( $module ) {
				'complaints', 'customers' => 'crm',
				'amc' => 'services',
				'reports' => 'accounts',
				default => $module,
			};
			$row = $wpdb->get_row(
				$wpdb->prepare( "SELECT can_view, can_export FROM {$wpdb->prefix}ad_user_permissions WHERE company_id = %d AND wp_user_id = %d AND module_key = %s LIMIT 1", $company_id, $uid, $mod_alias ),
				ARRAY_A
			);
			if ( is_array( $row ) ) {
				if ( 'export' === $action ) {
					return ! empty( $row['can_export'] );
				}
				return ! empty( $row['can_view'] );
			}
		}
		return true;
	}

	/**
	 * Evaluate staff API authorization: Custom Role permissions govern staff modules across CRM/Billing boundaries.
	 *
	 * @param array<int,string> $legacy_allowed_roles Legacy portal roles allowed without custom role override.
	 */
	public static function can_staff_execute_op( string $role, int $uid, int $cid, string $op, array $legacy_allowed_roles ): bool {
		if ( in_array( $role, array( 'admin', 'platform', 'customer', 'technician' ), true ) ) {
			return in_array( $role, $legacy_allowed_roles, true );
		}
		if ( in_array( $role, array( 'crm', 'billing' ), true ) ) {
			$crole = self::get_user_custom_role( $uid, $cid );
			if ( is_array( $crole ) ) {
				$req = self::get_op_rbac_requirement( $op );
				if ( null !== $req ) {
					return self::user_has_rbac_perm( $uid, $cid, $role, $req[0], $req[1] );
				}
			}
		}
		return in_array( $role, $legacy_allowed_roles, true );
	}

	/**
	 * Check whether user account is active in their company (blocks deactivated staff mid-session).
	 */
	public static function is_user_active_in_company( int $uid, int $company_id ): bool {
		if ( $uid <= 0 ) {
			return false;
		}
		if ( function_exists( 'get_user_meta' ) && '0' === (string) get_user_meta( $uid, '_ad_user_active', true ) ) {
			return false;
		}
		global $wpdb;
		if ( isset( $wpdb ) && method_exists( $wpdb, 'get_row' ) ) {
			$tech = $wpdb->get_row(
				$wpdb->prepare( "SELECT id, status, is_active FROM {$wpdb->prefix}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $company_id, $uid ),
				ARRAY_A
			);
			if ( is_array( $tech ) && ( empty( $tech['is_active'] ) || 'active' !== (string) ( $tech['status'] ?? 'active' ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Count active company member seats across CRM, Billing, Company Admin & Technicians (de-duplicated).
	 * Customers do NOT consume staff seat licenses. Deactivated members free seats immediately.
	 *
	 * @return array{limit:int,used:int,active_staff:int,active_techs:int,available:int,members:array<int,array<string,mixed>>}
	 */
	public static function get_company_seat_usage( int $company_id ): array {
		global $wpdb;
		$comp        = self::get_company_row( $company_id );
		$limit       = max( 1, (int) ( $comp['max_users'] ?? 100 ) );
		$branches    = self::get_company_branches( $company_id );
		$branch_map  = array();
		$hq_branch   = null;
		foreach ( $branches as $br ) {
			$bid = (int) ( $br['id'] ?? 0 );
			if ( $bid > 0 ) {
				$branch_map[ $bid ] = $br;
				if ( ! empty( $br['is_hq'] ) && null === $hq_branch ) {
					$hq_branch = $br;
				}
			}
		}
		if ( null === $hq_branch && ! empty( $branches ) ) {
			$hq_branch = $branches[0];
		}
		$hq_id     = (int) ( $hq_branch['id'] ?? 0 );
		$tech_rows = ( isset( $wpdb ) && method_exists( $wpdb, 'get_results' ) )
			? ( $wpdb->get_results( $wpdb->prepare( "SELECT id, wp_user_id, branch_id, full_name, mobile, status, is_active FROM {$wpdb->prefix}ad_technicians WHERE company_id = %d ORDER BY id DESC", $company_id ), ARRAY_A ) ?: array() )
			: array();

		$active_techs    = 0;
		$tech_uids       = array();
		$tech_branch_map = array();
		$branch_counts   = array();
		foreach ( $branches as $br ) {
			$bid = (int) ( $br['id'] ?? 0 );
			$branch_counts[ $bid ] = array(
				'branch_id'    => $bid,
				'branch_code'  => (string) ( $br['branch_code'] ?? 'MAIN' ),
				'branch_name'  => (string) ( $br['branch_name'] ?? 'Main Branch (HQ)' ),
				'is_hq'        => ! empty( $br['is_hq'] ) ? 1 : 0,
				'active_count' => 0,
			);
		}
		foreach ( $tech_rows as $tr ) {
			$is_act = ! empty( $tr['is_active'] ) && 'active' === (string) ( $tr['status'] ?? 'active' );
			$t_bid  = (int) ( $tr['branch_id'] ?? 0 );
			if ( $t_bid <= 0 ) {
				$t_bid = $hq_id;
			}
			if ( ! empty( $tr['wp_user_id'] ) ) {
				$tuid                     = (int) $tr['wp_user_id'];
				$tech_uids[ $tuid ]       = $is_act;
				$tech_branch_map[ $tuid ] = $t_bid;
			}
			if ( $is_act ) {
				++$active_techs;
				if ( isset( $branch_counts[ $t_bid ] ) ) {
					++$branch_counts[ $t_bid ]['active_count'];
				}
			}
		}

		$members      = array();
		$active_staff = 0;
		if ( function_exists( 'get_users' ) ) {
			$wp_users = get_users( array( 'meta_key' => '_ad_company_id', 'meta_value' => (string) $company_id ) );
			foreach ( $wp_users as $u ) {
				$uid   = (int) ( $u->ID ?? 0 );
				$roles = is_array( $u->roles ?? null ) ? $u->roles : array();
				if ( in_array( 'ad_customer', $roles, true ) ) {
					continue;
				}
				if ( function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( $uid, '_ad_owner_verified', true ) ) {
					continue; // Super Platform Owner does not consume tenant seat license.
				}
				$ucid = function_exists( 'get_user_meta' ) ? (int) get_user_meta( $uid, '_ad_company_id', true ) : $company_id;
				if ( $ucid <= 0 ) {
					$ucid = 1;
				}
				if ( $ucid !== $company_id ) {
					continue;
				}
				$is_act     = self::is_user_active_in_company( $uid, $company_id );
				$crole      = self::get_user_custom_role( $uid, $company_id );
				$staff_type = function_exists( 'get_user_meta' ) ? (string) get_user_meta( $uid, '_ad_staff_type', true ) : '';
				$mb_bid     = function_exists( 'get_user_meta' ) ? (int) get_user_meta( $uid, '_ad_branch_id', true ) : 0;
				if ( $mb_bid <= 0 && isset( $tech_branch_map[ $uid ] ) ) {
					$mb_bid = $tech_branch_map[ $uid ];
				}
				if ( $mb_bid <= 0 || ( ! empty( $branch_map ) && ! isset( $branch_map[ $mb_bid ] ) ) ) {
					$mb_bid = $hq_id;
				}
				$mb_br      = $branch_map[ $mb_bid ] ?? $hq_branch ?? array();
				$role_label = in_array( 'administrator', $roles, true ) || ( function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( $uid, '_ad_is_company_admin', true ) )
					? ( ( $mb_bid > 0 && $hq_id > 0 && $mb_bid !== $hq_id ) ? 'Branch Manager / Admin' : 'Company Admin' )
					: ( 'office_staff' === $staff_type ? 'Office Staff' : ( in_array( 'ad_crm', $roles, true ) ? 'CRM Staff' : ( in_array( 'ad_billing', $roles, true ) ? 'Billing Staff' : ( in_array( 'ad_technician', $roles, true ) ? 'Technician' : ( $roles[0] ?? 'Staff' ) ) ) ) );

				$is_tech_user = isset( $tech_uids[ $uid ] ) || in_array( 'ad_technician', $roles, true );
				if ( $is_act && ! isset( $tech_uids[ $uid ] ) ) {
					++$active_staff;
					if ( isset( $branch_counts[ $mb_bid ] ) ) {
						++$branch_counts[ $mb_bid ]['active_count'];
					}
				}
				$members[] = array(
					'wp_user_id'       => $uid,
					'username'         => (string) ( $u->user_login ?? '' ),
					'display_name'     => (string) ( $u->display_name ?? '' ),
					'email'            => (string) ( $u->user_email ?? '' ),
					'role_label'       => $role_label,
					'branch_id'        => $mb_bid,
					'branch_code'      => (string) ( $mb_br['branch_code'] ?? ( $mb_bid > 0 ? 'BR-' . $mb_bid : 'MAIN' ) ),
					'branch_name'      => (string) ( $mb_br['branch_name'] ?? 'Main Branch (HQ)' ),
					'is_hq'            => ! empty( $mb_br['is_hq'] ) ? 1 : 0,
					'is_tech'          => $is_tech_user,
					'is_active'        => $is_act ? 1 : 0,
					'custom_role_id'   => (int) ( $crole['id'] ?? 0 ),
					'custom_role_name' => (string) ( $crole['role_name'] ?? '' ),
				);
			}
		}
		$used = $active_staff + $active_techs;
		return array(
			'limit'         => $limit,
			'used'          => $used,
			'active_staff'  => $active_staff,
			'active_techs'  => $active_techs,
			'available'     => max( 0, $limit - $used ),
			'members'       => $members,
			'branch_counts' => array_values( $branch_counts ),
		);
	}

	/**
	 * Check whether company subscription/trial is active & not expired.
	 */
	public static function is_company_subscription_valid( array $crow ): bool {
		if ( (string) ( $crow['status'] ?? 'active' ) !== 'active' ) {
			return false;
		}
		$expiry_raw = (string) ( $crow['valid_until'] ?? $crow['valid_to'] ?? '' );
		if ( '' !== $expiry_raw ) {
			$exp = strtotime( $expiry_raw );
			if ( false !== $exp && $exp < time() ) {
				return false;
			}
		} elseif ( ! empty( $crow['is_trial'] ) && ! empty( $crow['trial_started_at'] ) ) {
			$trial_start = strtotime( (string) $crow['trial_started_at'] );
			if ( false !== $trial_start && ( $trial_start + ( 14 * 86400 ) ) < time() ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Build an easy memorable first-time password for customers (e.g. Ramesh@3210).
	 */
	public static function build_easy_customer_password( string $full_name, string $mobile ): string {
		$parts = preg_split( '/\s+/', trim( $full_name ) ) ?: array( 'Customer' );
		$first = preg_replace( '/[^a-zA-Z]/', '', (string) ( $parts[0] ?? 'Customer' ) );
		if ( strlen( $first ) < 3 ) {
			$joined = preg_replace( '/[^a-zA-Z]/', '', $full_name );
			$first  = strlen( $joined ) >= 3 ? substr( $joined, 0, 8 ) : 'Customer';
		}
		$first = ucfirst( strtolower( substr( $first, 0, 10 ) ) );
		$digits = preg_replace( '/\D+/', '', $mobile );
		$tail   = strlen( $digits ) >= 4 ? substr( $digits, -4 ) : '1234';
		return $first . '@' . $tail;
	}

	/**
	 * Resolve Vadodara/regional default coordinates for known service areas when live pin is unavailable.
	 *
	 * @return array{0:float,1:float}
	 */
	public static function get_area_coordinates( string $area ): array {
		$a = strtolower( trim( $area ) );
		$map = array(
			'alkapuri'   => array( 22.3119, 73.1723 ),
			'gotri'      => array( 22.3145, 73.1365 ),
			'manjalpur'  => array( 22.2752, 73.1895 ),
			'karelibaug' => array( 22.3238, 73.2044 ),
			'waghodia'   => array( 22.3017, 73.2356 ),
			'tandalja'   => array( 22.2869, 73.1497 ),
			'akota'      => array( 22.2974, 73.1684 ),
			'sayajigunj' => array( 22.3095, 73.1859 ),
			'nizampura'  => array( 22.3317, 73.1803 ),
			'fatehgunj'  => array( 22.3204, 73.1891 ),
			'panigate'   => array( 22.2994, 73.2148 ),
			'makarpura'  => array( 22.2535, 73.1924 ),
			'vasna'      => array( 22.2932, 73.1419 ),
			'chhani'     => array( 22.3578, 73.1704 ),
		);
		foreach ( $map as $key => $coords ) {
			if ( str_contains( $a, $key ) ) {
				return $coords;
			}
		}
		return array( 22.3072, 73.1812 );
	}

	/**
	 * Per-company isolated upload subdirectory relative to wp-content/uploads/.
	 */
	public static function get_company_upload_subdir( ?int $company_id = null ): string {
		$row  = self::get_company_row( $company_id );
		$cid  = $company_id ?? self::get_company_id();
		$slug = sanitize_title( (string) ( $row['company_slug'] ?? '' ) );
		return 'ad-universe/companies/' . ( '' !== $slug ? $slug : 'company-' . max( 1, $cid ) );
	}

	/**
	 * Resolve a company ID by company code or slug.
	 */
	public static function resolve_company_id_from_code( string $company_code ): int {
		$code = trim( sanitize_text_field( $company_code ) );
		if ( '' === $code ) {
			return 0;
		}
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_var' ) ) {
			return 0;
		}
		$tbl = $wpdb->prefix . 'ad_companies';
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$tbl} WHERE UPPER(company_code) = %s OR LOWER(COALESCE(company_slug,'')) = %s LIMIT 1",
				strtoupper( $code ),
				strtolower( sanitize_title( $code ) )
			)
		);
	}

	/**
	 * Enforce strict Owner-controlled feature access on backend operations.
	 */
	public static function is_op_enabled( string $op, ?int $company_id = null ): bool {
		$fkey = self::get_op_feature_key( $op );
		if ( '' === $fkey ) {
			return true;
		}
		return self::is_feature_enabled( $fkey, $company_id );
	}

	/**
	 * Retrieve hidden 48-hex Owner Gate secret token (never exposed on public pages).
	 */
	public static function get_owner_gate_secret(): string {
		$sec = function_exists( 'get_option' ) ? (string) get_option( 'ad_universe_owner_gate_secret', '' ) : '';
		if ( '' === $sec ) {
			$sec = bin2hex( random_bytes( 24 ) );
			if ( function_exists( 'update_option' ) ) {
				update_option( 'ad_universe_owner_gate_secret', $sec, 'no' );
			}
		}
		return $sec;
	}

	/**
	 * Build private hidden Owner Portal URL (only visible inside WP Admin / Owner console).
	 */
	public static function get_hidden_owner_url(): string {
		$base = function_exists( 'home_url' ) ? home_url( '/' ) : '/';
		return function_exists( 'add_query_arg' )
			? add_query_arg( 'ad_owner', self::get_owner_gate_secret(), $base )
			: '/?ad_owner=' . self::get_owner_gate_secret();
	}

	/**
	 * Verify whether a specific WordPress user is an explicitly configured Platform Owner.
	 */
	public static function is_verified_owner_user( int $uid ): bool {
		if ( $uid <= 0 ) {
			return false;
		}
		if ( function_exists( 'user_can' ) && ! user_can( $uid, 'manage_options' ) ) {
			return false;
		}
		return function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( $uid, '_ad_owner_verified', true );
	}

	/**
	 * Check whether at least one Platform Owner account has been set up in the database.
	 * Fresh installs with only default WP Admin (without _ad_owner_verified) remain unconfigured
	 * so the First-Time Owner Setup screen displays once and then locks permanently.
	 */
	public static function has_configured_owner(): bool {
		if ( function_exists( 'get_option' ) && '1' === (string) get_option( 'ad_owner_bootstrapped', '0' ) ) {
			return true;
		}
		if ( function_exists( 'get_users' ) && function_exists( 'get_user_meta' ) ) {
			$owners = get_users(
				array(
					'meta_key'   => '_ad_owner_verified', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			foreach ( $owners as $o ) {
				$oid = (int) ( $o->ID ?? 0 );
				if ( self::is_verified_owner_user( $oid ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * List verified Platform Owner user objects cleanly.
	 *
	 * @return array<int,object>
	 */
	public static function get_verified_owners(): array {
		$res = array();
		if ( ! function_exists( 'get_users' ) || ! function_exists( 'get_user_meta' ) ) {
			return $res;
		}
		$users = get_users(
			array(
				'meta_key'   => '_ad_owner_verified', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		foreach ( $users as $u ) {
			if ( self::is_verified_owner_user( (int) ( $u->ID ?? 0 ) ) ) {
				$res[] = $u;
			}
		}
		return $res;
	}

	/**
	 * Timing-safe verification for supplied owner gate token.
	 */
	public static function verify_owner_gate_token( string $supplied ): bool {
		$expected = self::get_owner_gate_secret();
		return '' !== $supplied && '' !== $expected && hash_equals( $expected, trim( $supplied ) );
	}

	/**
	 * Verify if current request or session cookie holds a valid hidden Owner Gate token.
	 */
	public static function has_verified_owner_gate(): bool {
		if ( isset( $_GET['ad_owner'] ) && self::verify_owner_gate_token( (string) wp_unslash( $_GET['ad_owner'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}
		$cookie = isset( $_COOKIE['ad_owner_gate'] ) ? (string) $_COOKIE['ad_owner_gate'] : '';
		if ( '' !== $cookie && self::verify_owner_gate_token( $cookie ) ) {
			return true;
		}
		if ( function_exists( 'get_current_user_id' ) && function_exists( 'get_user_meta' ) ) {
			$uid = get_current_user_id();
			if ( $uid > 0 && '1' === (string) get_user_meta( $uid, '_ad_owner_verified', true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Current company_id context (multi-tenant safe helper).
	 * Enforces strict tenant isolation: non-owner users are locked to _ad_company_id,
	 * while verified owners / unbound Super Admins resolve the active tenant URL slug (or AJAX slug/referer) first.
	 */
	public static function get_company_id(): int {
		if ( function_exists( 'get_current_user_id' ) ) {
			$uid = get_current_user_id();
			if ( $uid > 0 && function_exists( 'get_user_meta' ) ) {
				$user_cid = (int) get_user_meta( $uid, '_ad_company_id', true );
				$can_cross_tenant = function_exists( 'current_user_can' )
					&& current_user_can( 'manage_options' )
					&& ( self::has_verified_owner_gate() || self::is_verified_owner_user( $uid ) || ( $user_cid <= 0 && self::is_wp_super_admin( $uid ) ) );

				if ( $can_cross_tenant ) {
					$is_owner_ctx = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
					$req_portal   = sanitize_key( (string) wp_unslash( $_REQUEST['portal_role'] ?? $_REQUEST['ad_portal'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					if ( ! $is_owner_ctx && ! in_array( $req_portal, array( 'owner', 'platform' ), true ) ) {
						$slug_co = function_exists( 'ad_universe_resolve_company_by_request_slug' )
							? ad_universe_resolve_company_by_request_slug()
							: null;
						if ( ( ! is_array( $slug_co ) || empty( $slug_co['id'] ) ) && function_exists( 'ad_universe_resolve_company_from_ajax_context' ) ) {
							$slug_co = ad_universe_resolve_company_from_ajax_context();
						}
						if ( is_array( $slug_co ) && ! empty( $slug_co['id'] ) ) {
							return (int) $slug_co['id'];
						}
					}
					if ( self::has_verified_owner_gate() ) {
						$inspect_cid = (int) get_user_meta( $uid, '_ad_owner_inspect_company_id', true );
						if ( $inspect_cid > 0 ) {
							return $inspect_cid;
						}
					}
				}
				if ( $user_cid > 0 ) {
					return $user_cid;
				}
				return 1;
			}
		}
		$guest_slug_co = function_exists( 'ad_universe_resolve_company_by_request_slug' )
			? ad_universe_resolve_company_by_request_slug()
			: null;
		if ( is_array( $guest_slug_co ) && ! empty( $guest_slug_co['id'] ) ) {
			return (int) $guest_slug_co['id'];
		}
		return 1;
	}

	/**
	 * Fetch active company record and feature permissions for tenant isolation.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_company_row( ?int $company_id = null ): array {
		global $wpdb;
		$cid = $company_id ?? self::get_company_id();
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return array(
				'id'           => $cid,
				'company_code' => 'ADU-001',
				'name'         => 'AD Sales & Service',
				'package_tier' => 'premier',
				'features_json' => wp_json_encode( self::get_package_default_features( 'premier' ) ),
				'valid_from'   => gmdate( 'Y-m-d H:i:s' ),
				'valid_until'  => gmdate( 'Y-m-d H:i:s', strtotime( '+5 years' ) ),
				'status'       => 'active',
			);
		}
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}ad_companies WHERE id = %d LIMIT 1", $cid ), ARRAY_A );
		if ( ! is_array( $row ) || empty( $row ) ) {
			return array(
				'id'           => $cid,
				'company_code' => 'ADU-001',
				'name'         => 'AD Sales & Service',
				'package_tier' => 'premier',
				'features_json' => wp_json_encode( self::get_package_default_features( 'premier' ) ),
				'valid_from'   => gmdate( 'Y-m-d H:i:s' ),
				'valid_until'  => gmdate( 'Y-m-d H:i:s', strtotime( '+5 years' ) ),
				'status'       => 'active',
			);
		}
		return $row;
	}

	/**
	 * Return boolean feature flags for a company.
	 *
	 * @return array<string,bool>
	 */
	public static function get_company_features( ?int $company_id = null ): array {
		$row  = self::get_company_row( $company_id );
		$tier = (string) ( $row['package_tier'] ?? 'silver' );
		$base = self::get_package_default_features( $tier );
		$raw  = json_decode( (string) ( $row['features_json'] ?? '' ), true );
		if ( is_array( $raw ) ) {
			foreach ( $base as $k => $v ) {
				if ( array_key_exists( $k, $raw ) ) {
					$base[ $k ] = ! empty( $raw[ $k ] );
				}
			}
		}
		return $base;
	}

	/**
	 * Check whether a specific module feature is enabled for the active company & within validity window.
	 */
	public static function is_feature_enabled( string $feature_key, ?int $company_id = null ): bool {
		$row = self::get_company_row( $company_id );
		if ( 'suspended' === strtolower( (string) ( $row['status'] ?? 'active' ) ) ) {
			return false;
		}
		$until = (string) ( $row['valid_until'] ?? '' );
		if ( '' !== $until && strtotime( $until ) !== false && strtotime( $until ) < time() ) {
			return false;
		}
		$flags = self::get_company_features( $company_id );
		return ! empty( $flags[ $feature_key ] );
	}

	/**
	 * Strip wholesale cost/profit columns for non-admin roles (Technicians, CRM, Customers).
	 *
	 * @param array<int,array<string,mixed>> $rows Database rows.
	 * @return array<int,array<string,mixed>>
	 */
	public static function strip_wholesale_fields( array $rows, string $role ): array {
		if ( 'admin' === $role ) {
			return $rows;
		}
		foreach ( $rows as &$row ) {
			if ( is_array( $row ) ) {
				unset( $row['cost_price'], $row['wholesale_cost'], $row['profit'] );
			}
		}
		return $rows;
	}

	/**
	 * Hide completion OTP from technicians until complaint is verified/closed.
	 *
	 * @param array<int,array<string,mixed>> $complaints Complaint rows.
	 * @return array<int,array<string,mixed>>
	 */
	public static function scope_complaint_otp( array $complaints, string $role ): array {
		if ( 'technician' !== $role ) {
			return $complaints;
		}
		foreach ( $complaints as &$row ) {
			if ( is_array( $row ) && (string) ( $row['status'] ?? '' ) !== 'OTP Verified' && (string) ( $row['status'] ?? '' ) !== 'Closed' ) {
				unset( $row['completion_otp'] );
			}
		}
		return $complaints;
	}

	/**
	 * Neutralize CSV formula injection (=, +, -, @, tab, CR) per Phase 11 safety rules.
	 */
	public static function sanitize_csv_cell( string $value ): string {
		$value = str_replace( array( "\r", "\n" ), ' ', $value );
		if ( '' !== $value && preg_match( '/^[=+\-@\t]/', $value ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Authoritative server-side invoice math using integer paise precision (Phase 6/9 safe).
	 *
	 * @param array<int,array<string,mixed>> $line_items Line items with qty & unit_price.
	 * @return array{subtotal:string,discount:string,tax:string,grand_total:string}
	 */
	public static function calculate_invoice_totals( array $line_items, float $discount_pct = 0.0, bool $is_gst = true, float $gst_rate = 18.0 ): array {
		$subtotal_paise = 0;
		foreach ( $line_items as $item ) {
			$qty_hundredths = (int) round( max( 0.0, (float) ( $item['qty'] ?? 1 ) ) * 100 );
			$price_paise    = (int) round( max( 0.0, (float) ( $item['unit_price'] ?? 0 ) ) * 100 );
			$subtotal_paise += (int) round( ( $qty_hundredths * $price_paise ) / 100 );
		}

		$discount_pct   = max( 0.0, min( 100.0, $discount_pct ) );
		$discount_paise = (int) round( $subtotal_paise * ( $discount_pct / 100.0 ) );
		$taxable_paise  = max( 0, $subtotal_paise - $discount_paise );
		$tax_paise      = $is_gst ? (int) round( $taxable_paise * ( max( 0.0, $gst_rate ) / 100.0 ) ) : 0;
		$grand_paise    = $taxable_paise + $tax_paise;

		return array(
			'subtotal'    => number_format( $subtotal_paise / 100, 2, '.', '' ),
			'discount'    => number_format( $discount_paise / 100, 2, '.', '' ),
			'tax'         => number_format( $tax_paise / 100, 2, '.', '' ),
			'grand_total' => number_format( $grand_paise / 100, 2, '.', '' ),
		);
	}

	/**
	 * Authoritative server-side paise-safe payroll computation (Phase 9: zero present days = 0 base earned).
	 *
	 * @return array{base_earned:string,net_payable:string,advance_deducted:string}
	 */
	public static function calculate_payroll_amounts( float $monthly_salary, int $present_days, int $days_in_month, float $commission_earned, float $advance_balance ): array {
		if ( $present_days <= 0 || $days_in_month <= 0 || $monthly_salary <= 0 ) {
			$base_paise = 0; // Explicitly removes unsafe 1-day fallback when attendance is zero.
		} else {
			$clamped_days = min( $present_days, $days_in_month );
			$salary_paise = (int) round( $monthly_salary * 100 );
			$base_paise   = (int) round( ( $salary_paise * $clamped_days ) / $days_in_month );
		}

		$comm_paise    = max( 0, (int) round( $commission_earned * 100 ) );
		$gross_paise   = $base_paise + $comm_paise;
		$adv_paise     = max( 0, (int) round( $advance_balance * 100 ) );
		$deduct_paise  = min( $gross_paise, $adv_paise );
		$net_paise     = max( 0, $gross_paise - $deduct_paise );

		return array(
			'base_earned'      => number_format( $base_paise / 100, 2, '.', '' ),
			'advance_deducted' => number_format( $deduct_paise / 100, 2, '.', '' ),
			'net_payable'      => number_format( $net_paise / 100, 2, '.', '' ),
		);
	}

	/**
	 * Record an immutable audit / error event safely.
	 */
	public static function log_audit( string $action, array $details = array(), ?int $company_id = null, string $severity = 'info' ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'insert' ) ) {
			return;
		}
		$cid     = $company_id ?? self::get_company_id();
		$uid     = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$raw_ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'cli';
		$salt    = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : 'ad-salt';
		$ip_hash = hash( 'sha256', $raw_ip . '|' . $salt );
		$sev     = in_array( $severity, array( 'info', 'warn', 'error' ), true ) ? $severity : 'info';

		$wpdb->insert(
			$wpdb->prefix . 'ad_audit_logs',
			array(
				'company_id'  => $cid,
				'wp_user_id'  => $uid ?: null,
				'portal_role' => self::get_current_portal_role(),
				'action'      => sanitize_text_field( $action ),
				'severity'    => $sev,
				'details'     => wp_json_encode( $details ),
				'ip_hash'     => $ip_hash,
				'created_at'  => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Fetch branches belonging to a company (HQ branch listed first).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_company_branches( int $company_id, bool $active_only = false ): array {
		global $wpdb;
		if ( $company_id <= 0 || ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_results' ) ) {
			return array();
		}
		$tbl   = $wpdb->prefix . 'ad_branches';
		$where = $active_only ? ' AND is_active = 1' : '';
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$tbl} WHERE company_id = %d{$where} ORDER BY is_hq DESC, id ASC",
				$company_id
			),
			ARRAY_A
		);
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Read-only lookup for a company's default MAIN / HQ branch (zero insert side-effects).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function get_hq_branch( int $company_id ): ?array {
		global $wpdb;
		if ( $company_id <= 0 || ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return null;
		}
		$tbl = $wpdb->prefix . 'ad_branches';
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tbl} WHERE company_id = %d AND is_hq = 1 ORDER BY id ASC LIMIT 1",
				$company_id
			),
			ARRAY_A
		);
		if ( is_array( $row ) && ! empty( $row['id'] ) ) {
			return $row;
		}
		$first = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tbl} WHERE company_id = %d ORDER BY id ASC LIMIT 1",
				$company_id
			),
			ARRAY_A
		);
		return ( is_array( $first ) && ! empty( $first['id'] ) ) ? $first : null;
	}

	/**
	 * Ensure a company has a default MAIN / HQ branch row (used on provisioning / write ops).
	 *
	 * @return array<string,mixed>
	 */
	public static function ensure_company_hq_branch( int $company_id, ?array $company_row = null ): array {
		$existing = self::get_hq_branch( $company_id );
		if ( null !== $existing ) {
			return $existing;
		}
		global $wpdb;
		$crow = $company_row ?: self::get_company_row( $company_id );
		if ( $company_id <= 0 || ! isset( $wpdb ) || ! method_exists( $wpdb, 'insert' ) ) {
			return array(
				'id'          => 0,
				'company_id'  => $company_id,
				'branch_code' => 'MAIN',
				'branch_name' => 'Main Branch (HQ)',
				'is_hq'       => 1,
				'is_active'   => 1,
			);
		}
		$tbl  = $wpdb->prefix . 'ad_branches';
		$name = trim( (string) ( $crow['name'] ?? 'Company' ) ) . ' — Main Branch (HQ)';
		$data = array(
			'company_id'   => $company_id,
			'branch_code'  => 'MAIN',
			'branch_name'  => $name,
			'is_hq'        => 1,
			'manager_name' => 'Company Admin',
			'phone'        => (string) ( $crow['phone'] ?? '' ),
			'email'        => (string) ( $crow['owner_email'] ?? '' ),
			'address'      => 'Head Office',
			'city'         => 'HQ',
			'state_name'   => 'Gujarat',
			'pincode'      => '',
			'is_active'    => 1,
			'created_at'   => current_time( 'mysql' ),
		);
		$wpdb->insert( $tbl, $data );
		$bid = (int) ( $wpdb->insert_id ?? 0 );
		if ( $bid > 0 ) {
			$data['id'] = $bid;
		}
		return $data;
	}

	/**
	 * Resolve a branch under a specific company by unique branch_code (IDOR-safe).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function resolve_branch_by_code( int $company_id, string $branch_code ): ?array {
		$code = strtoupper( trim( sanitize_text_field( $branch_code ) ) );
		if ( $company_id <= 0 || '' === $code ) {
			return null;
		}
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return null;
		}
		$tbl = $wpdb->prefix . 'ad_branches';
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tbl} WHERE company_id = %d AND UPPER(branch_code) = %s LIMIT 1",
				$company_id,
				$code
			),
			ARRAY_A
		);
		return ( is_array( $row ) && ! empty( $row['id'] ) ) ? $row : null;
	}

	/**
	 * Resolve a branch strictly scoped to company_id (prevents cross-company branch IDOR).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function resolve_branch_by_id( int $company_id, int $branch_id ): ?array {
		if ( $company_id <= 0 || $branch_id <= 0 ) {
			return null;
		}
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return null;
		}
		$tbl = $wpdb->prefix . 'ad_branches';
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$tbl} WHERE id = %d AND company_id = %d LIMIT 1",
				$branch_id,
				$company_id
			),
			ARRAY_A
		);
		return ( is_array( $row ) && ! empty( $row['id'] ) ) ? $row : null;
	}

	/**
	 * Return permanently assigned branch_id for a WP user within company_id (0 if HQ/unassigned).
	 */
	public static function get_user_assigned_branch_id( int $uid = 0, int $company_id = 0 ): int {
		$uid        = $uid > 0 ? $uid : ( function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0 );
		$company_id = $company_id > 0 ? $company_id : self::get_company_id();
		if ( $uid <= 0 ) {
			return 0;
		}
		$meta_bid = function_exists( 'get_user_meta' ) ? (int) get_user_meta( $uid, '_ad_branch_id', true ) : 0;
		if ( $meta_bid > 0 ) {
			// Verify against branches only when branch rows exist for company; preserve unit-test meta ids when mock table empty.
			$all_branches = self::get_company_branches( $company_id );
			if ( empty( $all_branches ) ) {
				return $meta_bid;
			}
			foreach ( $all_branches as $br ) {
				if ( (int) ( $br['id'] ?? 0 ) === $meta_bid ) {
					return $meta_bid;
				}
			}
		}
		global $wpdb;
		if ( isset( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
			$tech_bid = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT branch_id FROM {$wpdb->prefix}ad_technicians WHERE wp_user_id = %d AND company_id = %d ORDER BY id DESC LIMIT 1",
					$uid,
					$company_id
				)
			);
			if ( $tech_bid > 0 ) {
				return $tech_bid;
			}
		}
		return 0;
	}

	/**
	 * True only for HQ Company Admin or Platform Owner who may switch/view consolidated branches.
	 * Admins permanently assigned to a sub-branch act as Branch Managers and remain branch-locked.
	 */
	public static function is_company_hq_or_admin_scope( string $role = '', int $uid = 0, int $company_id = 0 ): bool {
		$uid        = $uid > 0 ? $uid : ( function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0 );
		$role       = '' !== $role ? $role : self::get_current_portal_role();
		$company_id = $company_id > 0 ? $company_id : self::get_company_id();
		if ( 'platform' === $role || self::is_verified_owner_user( $uid ) ) {
			return true;
		}
		$is_adm = ( 'admin' === $role )
			|| ( $uid > 0 && function_exists( 'user_can' ) && user_can( $uid, 'manage_options' ) )
			|| ( $uid > 0 && function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( $uid, '_ad_is_company_admin', true ) );
		if ( ! $is_adm ) {
			return false;
		}
		$assigned_bid = self::get_user_assigned_branch_id( $uid, $company_id );
		if ( $assigned_bid <= 0 ) {
			return true;
		}
		$hq = self::get_hq_branch( $company_id );
		if ( null !== $hq && (int) $hq['id'] === $assigned_bid ) {
			return true;
		}
		return false;
	}

	/**
	 * Resolve authoritative branch visibility scope for the current actor (zero trust on client filters for branch staff).
	 *
	 * @return array{branch_id:int,hq_branch_id:int,assigned_branch_id:int,is_consolidated:bool,can_switch:bool,branch_code:string,branch_name:string}
	 */
	public static function get_active_branch_scope( int $company_id = 0, int $uid = 0, string $role = '' ): array {
		$company_id = $company_id > 0 ? $company_id : self::get_company_id();
		$uid        = $uid > 0 ? $uid : ( function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0 );
		$role       = '' !== $role ? $role : self::get_current_portal_role();
		$hq         = self::get_hq_branch( $company_id );
		$hq_id      = (int) ( $hq['id'] ?? 0 );
		$assigned   = self::get_user_assigned_branch_id( $uid, $company_id );
		$can_switch = self::is_company_hq_or_admin_scope( $role, $uid, $company_id );

		if ( $can_switch ) {
			$filter_bid = 0;
			if ( isset( $_REQUEST['branch_filter_id'] ) && '' !== (string) $_REQUEST['branch_filter_id'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$filter_bid = max( 0, absint( $_REQUEST['branch_filter_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			} elseif ( $uid > 0 && function_exists( 'get_user_meta' ) ) {
				$meta_active = get_user_meta( $uid, '_ad_active_branch_id', true );
				if ( '' !== (string) $meta_active ) {
					$filter_bid = max( 0, (int) $meta_active );
				}
			}
			if ( $filter_bid > 0 ) {
				$br = self::resolve_branch_by_id( $company_id, $filter_bid );
				if ( null !== $br ) {
					return array(
						'branch_id'          => (int) $br['id'],
						'hq_branch_id'       => $hq_id,
						'assigned_branch_id' => $assigned,
						'is_consolidated'    => false,
						'can_switch'         => true,
						'branch_code'        => (string) ( $br['branch_code'] ?? '' ),
						'branch_name'        => (string) ( $br['branch_name'] ?? '' ),
					);
				}
			}
			return array(
				'branch_id'          => 0,
				'hq_branch_id'       => $hq_id,
				'assigned_branch_id' => $assigned,
				'is_consolidated'    => true,
				'can_switch'         => true,
				'branch_code'        => 'ALL',
				'branch_name'        => 'All Branches (Consolidated HQ)',
			);
		}

		$eff_bid = $assigned > 0 ? $assigned : $hq_id;
		$br      = $eff_bid > 0 ? self::resolve_branch_by_id( $company_id, $eff_bid ) : null;
		return array(
			'branch_id'          => $eff_bid,
			'hq_branch_id'       => $hq_id,
			'assigned_branch_id' => $assigned,
			'is_consolidated'    => ( $eff_bid <= 0 ),
			'can_switch'         => false,
			'branch_code'        => (string) ( $br['branch_code'] ?? ( $eff_bid > 0 ? 'BR-' . $eff_bid : 'MAIN' ) ),
			'branch_name'        => (string) ( $br['branch_name'] ?? ( null !== $hq ? (string) $hq['branch_name'] : 'Main Branch (HQ)' ) ),
		);
	}

	/**
	 * Build SQL WHERE fragment enforcing strict branch isolation when non-consolidated.
	 */
	public static function branch_sql_condition( string $alias = '', ?array $scope = null, int $company_id = 0 ): string {
		$scope = $scope ?: self::get_active_branch_scope( $company_id );
		if ( ! empty( $scope['is_consolidated'] ) || (int) ( $scope['branch_id'] ?? 0 ) <= 0 ) {
			return '';
		}
		$bid   = (int) $scope['branch_id'];
		$hq_id = (int) ( $scope['hq_branch_id'] ?? 0 );
		$col   = '' !== $alias ? "{$alias}.branch_id" : 'branch_id';
		if ( $hq_id > 0 && $bid === $hq_id ) {
			return " AND ({$col} = {$bid} OR {$col} = 0)";
		}
		return " AND {$col} = {$bid}";
	}

	/**
	 * Check whether an individual DB row is accessible under the resolved branch scope.
	 */
	public static function row_matches_branch_scope( array $row, ?array $scope = null, int $company_id = 0 ): bool {
		$scope = $scope ?: self::get_active_branch_scope( $company_id );
		if ( ! empty( $scope['is_consolidated'] ) || (int) ( $scope['branch_id'] ?? 0 ) <= 0 ) {
			return true;
		}
		$row_bid = (int) ( $row['branch_id'] ?? 0 );
		$bid     = (int) $scope['branch_id'];
		$hq_id   = (int) ( $scope['hq_branch_id'] ?? 0 );
		if ( $hq_id > 0 && $bid === $hq_id ) {
			return $row_bid === $bid || $row_bid === 0;
		}
		return $row_bid === $bid;
	}

	/**
	 * Determine authoritative branch_id when creating new operational entities.
	 */
	public static function resolve_write_branch_id( int $requested_branch_id = 0, int $company_id = 0, int $uid = 0, string $role = '' ): int {
		$company_id = $company_id > 0 ? $company_id : self::get_company_id();
		$scope      = self::get_active_branch_scope( $company_id, $uid, $role );
		if ( empty( $scope['can_switch'] ) ) {
			return (int) ( ( $scope['branch_id'] ?? 0 ) > 0 ? $scope['branch_id'] : ( $scope['hq_branch_id'] ?? 0 ) );
		}
		if ( $requested_branch_id > 0 && null !== self::resolve_branch_by_id( $company_id, $requested_branch_id ) ) {
			return $requested_branch_id;
		}
		if ( (int) ( $scope['branch_id'] ?? 0 ) > 0 ) {
			return (int) $scope['branch_id'];
		}
		return (int) ( $scope['hq_branch_id'] ?? 0 );
	}
}
