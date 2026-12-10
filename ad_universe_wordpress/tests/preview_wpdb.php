<?php
/**
 * Local-Only SQLite WPDB Adapter & Test Credential Seed for preview_server.php.
 * Strictly stays inside tests/ — NEVER packaged into production WordPress ZIPs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Local_SQLite_WPDB {
	public string $prefix = 'wp_';
	public int $insert_id = 0;
	public PDO $pdo;

	public function __construct( string $db_path ) {
		$is_new = ! is_file( $db_path );
		$this->pdo = new PDO( 'sqlite:' . $db_path );
		$this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
		$this->pdo->exec( 'PRAGMA journal_mode=WAL;' );
		if ( $is_new ) {
			$this->bootstrap_schema();
		} else {
			$this->ensure_upgraded_columns();
		}
	}

	private function ensure_upgraded_columns(): void {
		$adds = array(
			"{$this->prefix}ad_service_bookings" => array(
				'company_id' => 'INTEGER NOT NULL DEFAULT 1',
				'branch_id'  => 'INTEGER NOT NULL DEFAULT 0',
			),
			"{$this->prefix}ad_customers"        => array(
				'branch_id'  => 'INTEGER NOT NULL DEFAULT 0',
				'country'    => "TEXT NOT NULL DEFAULT 'India'",
				'state_name' => "TEXT NOT NULL DEFAULT 'Gujarat'",
				'lat'        => 'REAL NULL',
				'lng'        => 'REAL NULL',
				'is_active'  => 'INTEGER NOT NULL DEFAULT 1',
			),
			"{$this->prefix}ad_appliances"       => array(
				'branch_id'    => 'INTEGER NOT NULL DEFAULT 0',
				'address_id'   => 'INTEGER NULL',
				'photo_url'    => 'TEXT NULL',
				'inventory_id' => 'INTEGER NULL',
				'is_active'    => 'INTEGER NOT NULL DEFAULT 1',
			),
			"{$this->prefix}ad_technicians"      => array(
				'branch_id'  => 'INTEGER NOT NULL DEFAULT 0',
				'categories' => "TEXT NOT NULL DEFAULT 'RO Purifier'",
				'is_active'  => 'INTEGER NOT NULL DEFAULT 1',
			),
			"{$this->prefix}ad_inventory"        => array(
				'branch_id'                  => 'INTEGER NOT NULL DEFAULT 0',
				'brand'                      => 'TEXT NULL',
				'description'                => 'TEXT NULL',
				'default_warranty_months'    => 'INTEGER NOT NULL DEFAULT 0',
				'default_warranty_frequency' => 'TEXT NULL',
				'is_active'                  => 'INTEGER NOT NULL DEFAULT 1',
			),
			"{$this->prefix}ad_stock_movements"  => array(
				'branch_id'      => 'INTEGER NOT NULL DEFAULT 0',
				'from_branch_id' => 'INTEGER NULL',
				'to_branch_id'   => 'INTEGER NULL',
				'sku_code'       => 'TEXT NULL',
			),
			"{$this->prefix}ad_part_submissions" => array(
				'branch_id' => 'INTEGER NOT NULL DEFAULT 0',
			),
			"{$this->prefix}ad_complaints"       => array(
				'branch_id'           => 'INTEGER NOT NULL DEFAULT 0',
				'area'                => 'TEXT NULL',
				'source'              => "TEXT NOT NULL DEFAULT 'CRM'",
				'service_type'        => "TEXT NOT NULL DEFAULT 'Complaint'",
				'lat'                 => 'REAL NULL',
				'lng'                 => 'REAL NULL',
				'assigned_at'         => 'TEXT NULL',
				'address_id'          => 'INTEGER NULL',
				'parent_complaint_id' => 'INTEGER NULL',
				'problem_photo_url'   => 'TEXT NULL',
			),
			"{$this->prefix}ad_amc_contracts"    => array(
				'branch_id'        => 'INTEGER NOT NULL DEFAULT 0',
				'address_id'       => 'INTEGER NULL',
				'plan_features'    => 'TEXT NULL',
				'plan_description' => 'TEXT NULL',
				'category'         => "TEXT NOT NULL DEFAULT 'RO Purifier'",
				'model_name'       => 'TEXT NULL',
				'frequency'        => "TEXT NOT NULL DEFAULT 'Quarterly'",
				'duration_months'  => 'INTEGER NOT NULL DEFAULT 12',
				'plan_source'      => "TEXT NOT NULL DEFAULT 'amc'",
			),
			"{$this->prefix}ad_invoices"         => array(
				'branch_id'          => 'INTEGER NOT NULL DEFAULT 0',
				'warranty_months'    => 'INTEGER NOT NULL DEFAULT 0',
				'warranty_frequency' => 'TEXT NULL',
				'product_category'   => 'TEXT NULL',
			),
			"{$this->prefix}ad_leads"            => array(
				'branch_id' => 'INTEGER NOT NULL DEFAULT 0',
			),
			"{$this->prefix}ad_purchases"        => array(
				'branch_id' => 'INTEGER NOT NULL DEFAULT 0',
			),
			"{$this->prefix}ad_employee_stock"   => array(
				'branch_id' => 'INTEGER NOT NULL DEFAULT 0',
			),
			"{$this->prefix}ad_scheduled_services" => array(
				'branch_id' => 'INTEGER NOT NULL DEFAULT 0',
			),
			"{$this->prefix}ad_manufacturing_orders" => array(
				'branch_id' => 'INTEGER NOT NULL DEFAULT 0',
			),
			"{$this->prefix}ad_locations"        => array(
				'area_name' => 'TEXT NULL',
				'pincode'   => 'TEXT NULL',
			),
			"{$this->prefix}ad_audit_logs"        => array(
				'severity' => "TEXT NOT NULL DEFAULT 'info'",
			),
			"{$this->prefix}ad_companies"        => array(
				'company_slug'     => 'TEXT NULL',
				'plan_id'          => 'INTEGER NULL',
				'is_trial'         => 'INTEGER NOT NULL DEFAULT 0',
				'trial_started_at' => 'TEXT NULL',
				'billing_cycle'    => "TEXT NOT NULL DEFAULT 'monthly'",
				'notes'            => 'TEXT NULL',
			),
		);
		foreach ( $adds as $tbl => $cols ) {
			$rows = $this->pdo->query( "PRAGMA table_info({$tbl})" )->fetchAll( PDO::FETCH_ASSOC ) ?: array();
			$have = array_column( $rows, 'name' );
			foreach ( $cols as $c => $def ) {
				if ( ! in_array( $c, $have, true ) ) {
					$this->pdo->exec( "ALTER TABLE {$tbl} ADD COLUMN {$c} {$def}" );
				}
			}
		}
		foreach ( AD_Universe_Activator::get_all_table_ddls( $this->prefix, '' ) as $raw ) {
			if (
				str_contains( $raw, 'ad_branches' )
				|| str_contains( $raw, 'ad_stock_transfers' )
				|| str_contains( $raw, 'ad_service_messages' )
				|| str_contains( $raw, 'ad_scheduled_services' )
				|| str_contains( $raw, 'ad_complaint_messages' )
				|| str_contains( $raw, 'ad_manufacturing_orders' )
				|| str_contains( $raw, 'ad_customer_notifications' )
				|| str_contains( $raw, 'ad_subscription_plans' )
				|| str_contains( $raw, 'ad_owner_leads' )
				|| str_contains( $raw, 'ad_custom_roles' )
				|| str_contains( $raw, 'ad_customer_addresses' )
			) {
				$this->pdo->exec( str_replace( 'CREATE TABLE ', 'CREATE TABLE IF NOT EXISTS ', $this->mysql_to_sqlite( $raw ) ) );
			}
		}
		$this->pdo->exec(
			"CREATE TABLE IF NOT EXISTS {$this->prefix}local_options (
				option_name TEXT PRIMARY KEY,
				option_value TEXT NOT NULL,
				expires_at INTEGER NOT NULL DEFAULT 0
			)"
		);
		$this->seed_default_custom_plans();
		// Backfill clean defaults & remove any QA synthetic noise rows from earlier runs.
		$this->pdo->exec( "UPDATE {$this->prefix}ad_companies SET company_slug = 'ad-sales-service' WHERE id = 1 AND (company_slug IS NULL OR company_slug = '')" );
		$this->pdo->exec( "UPDATE {$this->prefix}ad_complaints SET lat = 22.3119, lng = 73.1723 WHERE lat IS NULL AND LOWER(COALESCE(area,'')) LIKE '%alkapuri%'" );
		$this->pdo->exec( "DELETE FROM {$this->prefix}ad_complaints WHERE LOWER(problem_description) LIKE '%zero reload assign test%' OR LOWER(problem_category) LIKE '%zero reload assign test%'" );
		$this->pdo->exec( "UPDATE {$this->prefix}ad_technicians SET categories = 'RO Purifier, UV Purifier, Alkaline Ionizer' WHERE id = 1 AND (categories IS NULL OR categories = '' OR categories = 'RO Purifier')" );
		$this->pdo->exec( "UPDATE {$this->prefix}ad_technicians SET categories = 'Geyser, Washing Machine, AC' WHERE id = 2 AND (categories IS NULL OR categories = '' OR categories = 'RO Purifier')" );
		// Ensure default HQ branch exists for existing SQLite previews & backfill unassigned rows.
		AD_Universe_Activator::ensure_all_company_hq_branches( $this->prefix );
	}

	private function bootstrap_schema(): void {
		$ddls = AD_Universe_Activator::get_all_table_ddls( $this->prefix, '' );
		foreach ( $ddls as $raw ) {
			$this->pdo->exec( $this->mysql_to_sqlite( $raw ) );
		}

		$this->pdo->exec(
			"CREATE TABLE IF NOT EXISTS {$this->prefix}local_users (
				ID INTEGER PRIMARY KEY AUTOINCREMENT,
				user_login TEXT NOT NULL UNIQUE,
				user_email TEXT NOT NULL,
				user_pass_hash TEXT NOT NULL,
				display_name TEXT NOT NULL,
				role_slug TEXT NOT NULL
			)"
		);
		$this->pdo->exec(
			"CREATE TABLE IF NOT EXISTS {$this->prefix}local_usermeta (
				user_id INTEGER NOT NULL,
				meta_key TEXT NOT NULL,
				meta_value TEXT NOT NULL,
				PRIMARY KEY (user_id, meta_key)
			)"
		);
		$this->pdo->exec(
			"CREATE TABLE IF NOT EXISTS {$this->prefix}local_options (
				option_name TEXT PRIMARY KEY,
				option_value TEXT NOT NULL,
				expires_at INTEGER NOT NULL DEFAULT 0
			)"
		);

		$this->seed_local_testing_data();
	}

	private function mysql_to_sqlite( string $raw_ddl ): string {
		$s = preg_replace( '/,\s*PRIMARY KEY\s*\([^)]+\)/i', '', $raw_ddl );
		$s = preg_replace( '/,\s*KEY\s+\w+\s*\([^)]+\)/i', '', (string) $s );
		$s = preg_replace( '/,\s*UNIQUE KEY\s+\w+\s*\(([^)]+)\)/i', ', UNIQUE($1)', (string) $s );
		$s = str_ireplace(
			array( 'bigint(20) unsigned NOT NULL AUTO_INCREMENT', 'unsigned', 'AUTO_INCREMENT', 'longtext', 'mediumtext' ),
			array( 'INTEGER PRIMARY KEY AUTOINCREMENT', '', '', 'TEXT', 'TEXT' ),
			(string) $s
		);
		$s = preg_replace( '/\bbigint\(\d+\)/i', 'INTEGER', $s );
		$s = preg_replace( '/\bint\(\d+\)/i', 'INTEGER', (string) $s );
		$s = preg_replace( '/\btinyint\(\d+\)/i', 'INTEGER', (string) $s );
		return (string) $s;
	}

	private function seed_local_testing_data(): void {
		$now   = gmdate( 'Y-m-d H:i:s' );
		$until = gmdate( 'Y-m-d H:i:s', strtotime( '+365 days' ) );
		$feats = json_encode( AD_Universe_Security::get_package_default_features( 'premier' ) );

		$this->insert(
			"{$this->prefix}ad_companies",
			array(
				'company_code'  => 'ADU-001',
				'company_slug'  => 'ad-sales-service',
				'name'          => 'AD Sales & Service',
				'owner_email'   => 'admin@aduniverse.local',
				'phone'         => '+917383576240',
				'country'       => 'India',
				'package_tier'  => 'premier',
				'features_json' => $feats,
				'max_users'     => 50,
				'max_branches'  => 5,
				'valid_from'    => $now,
				'valid_until'   => $until,
				'status'        => 'active',
				'settings_json' => '{"upi_qr_id":"aduniverse@icici"}',
				'created_at'    => $now,
			)
		);
		$this->insert(
			"{$this->prefix}ad_branches",
			array(
				'company_id'   => 1,
				'branch_code'  => 'MAIN',
				'branch_name'  => 'AD Sales & Service — Main Branch (HQ)',
				'is_hq'        => 1,
				'manager_name' => 'AD Company Admin',
				'phone'        => '+917383576240',
				'email'        => 'admin@aduniverse.local',
				'address'      => 'Alkapuri Main Hub, Vadodara',
				'city'         => 'Vadodara',
				'state_name'   => 'Gujarat',
				'pincode'      => '390007',
				'is_active'    => 1,
				'created_at'   => $now,
			)
		);
		$hq_branch_id = $this->insert_id;
		$this->insert(
			"{$this->prefix}ad_branches",
			array(
				'company_id'   => 1,
				'branch_code'  => 'BR-01',
				'branch_name'  => 'Manjalpur South Branch',
				'is_hq'        => 0,
				'manager_name' => 'Priya CRM Desk',
				'phone'        => '+917383576241',
				'email'        => 'br01@aduniverse.local',
				'address'      => 'Manjalpur Cross Road, Vadodara',
				'city'         => 'Vadodara',
				'state_name'   => 'Gujarat',
				'pincode'      => '390011',
				'is_active'    => 1,
				'created_at'   => $now,
			)
		);

		$users = array(
			array( 'owner', 'owner@aduniverse.local', 'Owner@1234', 'Platform Owner', 'administrator', '1' ),
			array( 'admin', 'admin@aduniverse.local', 'Admin@1234', 'AD Company Admin', 'administrator', '0' ),
			array( 'crm_user', 'crm@aduniverse.local', 'Crm@1234', 'Priya CRM Desk', 'ad_crm', '0' ),
			array( 'billing_user', 'billing@aduniverse.local', 'Billing@1234', 'Karan Billing ERP', 'ad_billing', '0' ),
			array( 'tech1', 'tech1@aduniverse.local', 'Tech@1234', 'Rahul Technician', 'ad_technician', '0' ),
			array( 'tech2', 'tech2@aduniverse.local', 'Tech@1234', 'Amit Technician', 'ad_technician', '0' ),
			array( 'customer1', 'customer1@aduniverse.local', 'Customer@1234', 'Ramesh Patel', 'ad_customer', '0' ),
		);
		$uids = array();
		foreach ( $users as $u ) {
			$this->pdo->prepare( "INSERT INTO {$this->prefix}local_users (user_login,user_email,user_pass_hash,display_name,role_slug) VALUES (?,?,?,?,?)" )
				->execute( array( $u[0], $u[1], password_hash( $u[2], PASSWORD_DEFAULT ), $u[3], $u[4] ) );
			$uid = (int) $this->pdo->lastInsertId();
			$uids[ $u[0] ] = $uid;
			$this->set_meta( $uid, '_ad_company_id', '1' );
			if ( in_array( $u[0], array( 'crm_user', 'billing_user', 'tech1', 'customer1' ), true ) ) {
				$this->set_meta( $uid, '_ad_branch_id', (string) $hq_branch_id );
			} elseif ( 'tech2' === $u[0] ) {
				$this->set_meta( $uid, '_ad_branch_id', (string) $hq_branch_id );
			}
			if ( '1' === $u[5] ) {
				$this->set_meta( $uid, '_ad_owner_verified', '1' );
			}
		}

		// Local sample records for testing workflows immediately
		$this->insert(
			"{$this->prefix}ad_customers",
			array(
				'company_id'    => 1,
				'wp_user_id'    => $uids['customer1'],
				'customer_code' => 'CUS-1001',
				'full_name'     => 'Ramesh Patel',
				'mobile'        => '9876543210',
				'email'         => 'customer1@aduniverse.local',
				'area'          => 'Alkapuri',
				'country'       => 'India',
				'state_name'    => 'Gujarat',
				'city'          => 'Vadodara',
				'pincode'       => '390007',
				'address'       => '42 Alkapuri Society, Vadodara',
				'lat'           => 22.3119,
				'lng'           => 73.1723,
				'credit_limit'  => 15000,
				'credit_days'   => 15,
				'loyalty_points' => 120,
				'created_at'    => $now,
			)
		);
		$cust_id = $this->insert_id;

		$this->insert(
			"{$this->prefix}ad_appliances",
			array(
				'company_id'     => 1,
				'customer_id'    => $cust_id,
				'category'       => 'RO Purifier',
				'brand'          => 'AD Brio',
				'model_name'     => 'Brio Copper + Alkaline RO',
				'serial_number'  => 'ADRO-2026-8812',
				'purchase_date'  => '2026-01-15',
				'warranty_until' => '2027-01-15',
				'created_at'     => $now,
			)
		);
		$app_id = $this->insert_id;

		$this->insert(
			"{$this->prefix}ad_technicians",
			array(
				'company_id'          => 1,
				'wp_user_id'          => $uids['tech1'],
				'emp_code'            => 'TECH-01',
				'full_name'           => 'Rahul Technician',
				'mobile'              => '9898011111',
				'skills'              => 'RO, UV, Alkaline',
				'categories'          => 'RO Purifier, UV Purifier, Alkaline Ionizer',
				'service_areas'       => 'Alkapuri, Gotri',
				'allocated_party_ids' => 'CUS-1001',
				'commission_pct'      => 12.00,
				'base_salary'         => 15000.00,
				'wallet_balance'      => 650.00,
				'created_at'          => $now,
			)
		);
		$tech1_id = $this->insert_id;

		$this->insert(
			"{$this->prefix}ad_technicians",
			array(
				'company_id'          => 1,
				'wp_user_id'          => $uids['tech2'],
				'emp_code'            => 'TECH-02',
				'full_name'           => 'Amit Technician',
				'mobile'              => '9898022222',
				'skills'              => 'Geyser, Washing Machine',
				'categories'          => 'Geyser, Washing Machine, AC',
				'service_areas'       => 'Manjalpur, Karelibaug',
				'allocated_party_ids' => 'CUS-1002',
				'commission_pct'      => 10.00,
				'base_salary'         => 14000.00,
				'wallet_balance'      => 980.00,
				'created_at'          => $now,
			)
		);
		$tech2_id = $this->insert_id;

		$this->insert(
			"{$this->prefix}ad_inventory",
			array(
				'company_id'                 => 1,
				'part_code'                  => 'AD-BRIO-RO',
				'name'                       => 'Brio Copper + Alkaline RO',
				'category'                   => 'RO Purifier',
				'brand'                      => 'AD Universe',
				'hsn_code'                   => '8421',
				'description'                => '7-stage Copper + Alkaline RO Purifier with 1-Year Quarterly Routine Service Warranty.',
				'default_warranty_months'    => 12,
				'default_warranty_frequency' => 'Quarterly',
				'cost_price'                 => 9500.00,
				'wholesale_price'            => 12500.00,
				'selling_price'              => 15999.00,
				'stock_qty'                  => 12.00,
				'created_at'                 => $now,
			)
		);
		$this->insert(
			"{$this->prefix}ad_inventory",
			array(
				'company_id'                 => 1,
				'part_code'                  => 'RO-MEM-80',
				'name'                       => 'Filmtec 80 GPD Membrane',
				'category'                   => 'RO Purifier',
				'brand'                      => 'Kent',
				'hsn_code'                   => '8421',
				'description'                => 'High-recovery 80 GPD RO membrane element with 6-month performance check.',
				'default_warranty_months'    => 6,
				'default_warranty_frequency' => 'Half Yearly',
				'cost_price'                 => 750.00,
				'wholesale_price'            => 1050.00,
				'selling_price'              => 1350.00,
				'stock_qty'                  => 25.00,
				'created_at'                 => $now,
			)
		);
		$this->insert(
			"{$this->prefix}ad_inventory",
			array(
				'company_id'      => 1,
				'part_code'       => 'PRE-FIL-04',
				'name'            => '4-Stage Pre-Filter Kit',
				'category'        => 'Filters',
				'cost_price'      => 420.00,
				'wholesale_price' => 650.00,
				'selling_price'   => 899.00,
				'stock_qty'       => 40.00,
				'created_at'      => $now,
			)
		);

		$this->insert(
			"{$this->prefix}ad_complaints",
			array(
				'company_id'          => 1,
				'ticket_no'           => 'TKT-26-1001',
				'customer_id'         => $cust_id,
				'appliance_id'        => $app_id,
				'technician_id'       => $tech1_id,
				'area'                => 'Alkapuri',
				'source'              => 'CRM',
				'service_type'        => 'Complaint',
				'lat'                 => 22.3119,
				'lng'                 => 73.1723,
				'problem_category'    => 'RO Purifier',
				'problem_description' => 'TDS high and low flow from storage tank.',
				'priority'            => 'High',
				'status'              => 'Assigned',
				'sla_due_at'          => gmdate( 'Y-m-d H:i:s', strtotime( '+12 hours' ) ),
				'created_at'          => $now,
				'updated_at'          => $now,
			)
		);
		$this->insert(
			"{$this->prefix}ad_complaints",
			array(
				'company_id'          => 1,
				'ticket_no'           => 'TKT-26-1002',
				'customer_id'         => $cust_id,
				'appliance_id'        => $app_id,
				'technician_id'       => $tech1_id,
				'area'                => 'Alkapuri',
				'source'              => 'CRM',
				'service_type'        => 'Routine Service (AMC)',
				'lat'                 => 22.3128,
				'lng'                 => 73.1740,
				'problem_category'    => 'RO Purifier',
				'problem_description' => 'Routine Filter Service — customer has 6-digit OTP 482915.',
				'priority'            => 'Medium',
				'status'              => 'Work Completed',
				'completion_otp'      => '482915',
				'sla_due_at'          => gmdate( 'Y-m-d H:i:s', strtotime( '+24 hours' ) ),
				'created_at'          => $now,
				'updated_at'          => $now,
			)
		);
		$this->insert(
			"{$this->prefix}ad_complaints",
			array(
				'company_id'          => 1,
				'ticket_no'           => 'TKT-26-2001',
				'customer_id'         => $cust_id,
				'technician_id'       => $tech2_id,
				'area'                => 'Alkapuri',
				'source'              => 'CRM',
				'service_type'        => 'Complaint',
				'lat'                 => 22.3095,
				'lng'                 => 73.1710,
				'problem_category'    => 'Geyser',
				'problem_description' => 'Geyser safety valve check — assigned to Tech 2 (Amit).',
				'priority'            => 'Medium',
				'status'              => 'Assigned',
				'sla_due_at'          => gmdate( 'Y-m-d H:i:s', strtotime( '+24 hours' ) ),
				'created_at'          => $now,
				'updated_at'          => $now,
			)
		);

		$this->insert(
			"{$this->prefix}ad_employee_stock",
			array(
				'company_id'    => 1,
				'challan_no'    => 'ISS-2601',
				'technician_id' => $tech1_id,
				'item_id'       => 2,
				'qty'           => 4.00,
				'direction'     => 'issue',
				'notes'         => 'Initial field van RO membrane kit',
				'issue_date'    => gmdate( 'Y-m-d' ),
				'created_at'    => $now,
			)
		);
		$this->insert(
			"{$this->prefix}ad_employee_stock",
			array(
				'company_id'    => 1,
				'challan_no'    => 'ISS-2602',
				'technician_id' => $tech1_id,
				'item_id'       => 3,
				'qty'           => 6.00,
				'direction'     => 'issue',
				'notes'         => 'Initial field pre-filter kits',
				'issue_date'    => gmdate( 'Y-m-d' ),
				'created_at'    => $now,
			)
		);
		AD_Universe_Activator::ensure_all_company_hq_branches( $this->prefix );
	}

	public function get_charset_collate(): string {
		return '';
	}

	public function prepare( string $query, ...$args ): string {
		if ( count( $args ) === 1 && is_array( $args[0] ) ) {
			$args = $args[0];
		}
		$i = 0;
		return (string) preg_replace_callback(
			'/%(d|f|s)/',
			function ( array $m ) use ( &$i, $args ): string {
				$v = $args[ $i++ ] ?? '';
				if ( 'd' === $m[1] ) {
					return (string) (int) $v;
				}
				if ( 'f' === $m[1] ) {
					return (string) (float) $v;
				}
				return $this->pdo->quote( (string) $v );
			},
			$query
		);
	}

	public function query( string $sql ): int {
		$sql = preg_replace( '/\bGREATEST\s*\(\s*0\s*,/i', 'MAX(0,', $sql );
		return (int) $this->pdo->exec( (string) $sql );
	}

	public function get_var( string $sql ) {
		$stmt = $this->pdo->query( $sql );
		return $stmt ? $stmt->fetchColumn() : null;
	}

	public function get_row( string $sql, string $output = ARRAY_A ) {
		$stmt = $this->pdo->query( $sql );
		$row  = $stmt ? $stmt->fetch( PDO::FETCH_ASSOC ) : false;
		return $row ?: null;
	}

	public function get_results( string $sql, string $output = ARRAY_A ): array {
		$stmt = $this->pdo->query( $sql );
		return $stmt ? ( $stmt->fetchAll( PDO::FETCH_ASSOC ) ?: array() ) : array();
	}

	public function insert( string $table, array $data, array $format = array() ): int {
		$cols = array_keys( $data );
		$ph   = implode( ',', array_fill( 0, count( $cols ), '?' ) );
		$sql  = "INSERT INTO {$table} (" . implode( ',', $cols ) . ") VALUES ({$ph})";
		$stmt = $this->pdo->prepare( $sql );
		$stmt->execute( array_values( $data ) );
		$this->insert_id = (int) $this->pdo->lastInsertId();
		return 1;
	}

	public function update( string $table, array $data, array $where ): int {
		$sets = implode( ', ', array_map( static fn( $c ) => "{$c} = ?", array_keys( $data ) ) );
		$wcls = implode( ' AND ', array_map( static fn( $c ) => "{$c} = ?", array_keys( $where ) ) );
		$sql  = "UPDATE {$table} SET {$sets} WHERE {$wcls}";
		$stmt = $this->pdo->prepare( $sql );
		$stmt->execute( array_merge( array_values( $data ), array_values( $where ) ) );
		return $stmt->rowCount();
	}

	public function delete( string $table, array $where ): int {
		$wcls = implode( ' AND ', array_map( static fn( $c ) => "{$c} = ?", array_keys( $where ) ) );
		$sql  = "DELETE FROM {$table} WHERE {$wcls}";
		$stmt = $this->pdo->prepare( $sql );
		$stmt->execute( array_values( $where ) );
		return $stmt->rowCount();
	}

	public function set_meta( int $uid, string $key, string $val ): void {
		$this->pdo->prepare( "REPLACE INTO {$this->prefix}local_usermeta (user_id, meta_key, meta_value) VALUES (?,?,?)" )
			->execute( array( $uid, $key, $val ) );
	}

	public function get_meta( int $uid, string $key ): string {
		$stmt = $this->pdo->prepare( "SELECT meta_value FROM {$this->prefix}local_usermeta WHERE user_id = ? AND meta_key = ? LIMIT 1" );
		$stmt->execute( array( $uid, $key ) );
		$v = $stmt->fetchColumn();
		return false === $v ? '' : (string) $v;
	}

	public function find_user( string $identifier ): ?array {
		$stmt = $this->pdo->prepare( "SELECT * FROM {$this->prefix}local_users WHERE user_login = ? OR user_email = ? LIMIT 1" );
		$stmt->execute( array( $identifier, $identifier ) );
		$row = $stmt->fetch( PDO::FETCH_ASSOC );
		return $row ?: null;
	}

	public function get_user_by_id( int $uid ): ?array {
		$stmt = $this->pdo->prepare( "SELECT * FROM {$this->prefix}local_users WHERE ID = ? LIMIT 1" );
		$stmt->execute( array( $uid ) );
		$row = $stmt->fetch( PDO::FETCH_ASSOC );
		return $row ?: null;
	}

	public function create_user( string $login, string $email, string $pass, string $display, string $role ): int {
		$this->pdo->prepare( "INSERT INTO {$this->prefix}local_users (user_login,user_email,user_pass_hash,display_name,role_slug) VALUES (?,?,?,?,?)" )
			->execute( array( $login, $email, password_hash( $pass, PASSWORD_DEFAULT ), $display, $role ) );
		return (int) $this->pdo->lastInsertId();
	}

	public function update_user_pass( int $uid, string $pass, ?string $email = null, ?string $display = null ): void {
		$this->pdo->prepare( "UPDATE {$this->prefix}local_users SET user_pass_hash = ? WHERE ID = ?" )
			->execute( array( password_hash( $pass, PASSWORD_DEFAULT ), $uid ) );
		if ( null !== $email && '' !== $email ) {
			$this->pdo->prepare( "UPDATE {$this->prefix}local_users SET user_email = ? WHERE ID = ?" )
				->execute( array( $email, $uid ) );
		}
		if ( null !== $display && '' !== $display ) {
			$this->pdo->prepare( "UPDATE {$this->prefix}local_users SET display_name = ? WHERE ID = ?" )
				->execute( array( $display, $uid ) );
		}
	}

	public function list_local_users( ?int $company_id = null ): array {
		$rows = $this->pdo->query( "SELECT * FROM {$this->prefix}local_users ORDER BY ID ASC" )->fetchAll( PDO::FETCH_ASSOC ) ?: array();
		$out  = array();
		foreach ( $rows as $r ) {
			$uid = (int) $r['ID'];
			$cid = (int) ( $this->get_meta( $uid, '_ad_company_id' ) ?: 1 );
			if ( null !== $company_id && $cid !== $company_id ) {
				continue;
			}
			$out[] = $r;
		}
		return $out;
	}

	public function delete_meta( int $uid, string $key ): void {
		$this->pdo->prepare( "DELETE FROM {$this->prefix}local_usermeta WHERE user_id = ? AND meta_key = ?" )
			->execute( array( $uid, $key ) );
	}

	public function get_local_option( string $name, $default = false ) {
		$stmt = $this->pdo->prepare( "SELECT option_value, expires_at FROM {$this->prefix}local_options WHERE option_name = ? LIMIT 1" );
		$stmt->execute( array( $name ) );
		$row = $stmt->fetch( PDO::FETCH_ASSOC );
		if ( ! $row ) {
			return $default;
		}
		if ( (int) $row['expires_at'] > 0 && time() > (int) $row['expires_at'] ) {
			$this->delete_local_option( $name );
			return $default;
		}
		$decoded = json_decode( (string) $row['option_value'], true );
		return json_last_error() === JSON_ERROR_NONE ? $decoded : (string) $row['option_value'];
	}

	public function set_local_option( string $name, $val, int $ttl = 0 ): void {
		$exp = $ttl > 0 ? ( time() + $ttl ) : 0;
		$enc = is_string( $val ) ? $val : json_encode( $val );
		$this->pdo->prepare( "REPLACE INTO {$this->prefix}local_options (option_name, option_value, expires_at) VALUES (?,?,?)" )
			->execute( array( $name, (string) $enc, $exp ) );
	}

	public function delete_local_option( string $name ): void {
		$this->pdo->prepare( "DELETE FROM {$this->prefix}local_options WHERE option_name = ?" )
			->execute( array( $name ) );
	}

	public function seed_default_custom_plans(): void {
		try {
			$cnt = (int) $this->pdo->query( "SELECT COUNT(*) FROM {$this->prefix}ad_subscription_plans" )->fetchColumn();
		} catch ( Throwable $e ) {
			return;
		}
		if ( $cnt > 0 ) {
			return;
		}
		$now   = gmdate( 'Y-m-d H:i:s' );
		$plans = array(
			array( 'PLAN-STARTER5', 'Starter 5 Seats', 'Compact service desk & billing (5 active users)', AD_Universe_Security::get_package_default_features( 'silver' ), 5, 1, 365, 999, 9999 ),
			array( 'PLAN-GROWTH15', 'Growth 15 Seats', 'Full AMC, Dispatch Map, Inventory & Payroll (15 active users)', AD_Universe_Security::get_package_default_features( 'gold' ), 15, 3, 365, 1999, 19990 ),
			array( 'PLAN-PREMIER', 'Enterprise Premier', 'All 28 modules + Manufacturing & Custom RBAC (50 active users)', AD_Universe_Security::get_package_default_features( 'premier' ), 50, 10, 365, 3999, 39990 ),
		);
		foreach ( $plans as $pl ) {
			$this->insert(
				"{$this->prefix}ad_subscription_plans",
				array(
					'plan_code'     => $pl[0],
					'plan_name'     => $pl[1],
					'description'   => $pl[2],
					'features_json' => json_encode( $pl[3] ),
					'max_users'     => $pl[4],
					'max_branches'  => $pl[5],
					'duration_days' => $pl[6],
					'price_monthly' => $pl[7],
					'price_annual'  => $pl[8],
					'is_active'     => 1,
					'created_at'    => $now,
				)
			);
		}
	}
}
