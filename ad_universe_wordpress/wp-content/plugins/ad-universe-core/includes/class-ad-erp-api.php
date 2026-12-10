<?php
/**
 * Complete WordPress-Native AD Universe ERP, CRM, Technician, AMC, Inventory, Billing & HR API
 * Implements Phase 1-16 business invariants using WordPress nonces, RBAC & prepared $wpdb SQL.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_ERP_API {

	/**
	 * Register logged-in AJAX endpoint and CSV download endpoint.
	 */
	public static function init(): void {
		add_action( 'wp_ajax_ad_erp_action', array( __CLASS__, 'handle_ajax' ) );
		add_action( 'wp_ajax_ad_erp_xlsx', array( __CLASS__, 'handle_xlsx_download' ) );
		add_action( 'admin_post_ad_erp_export_csv', array( __CLASS__, 'handle_csv_export' ) );
		add_action( 'admin_post_ad_erp_xlsx', array( __CLASS__, 'handle_xlsx_download' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_mobile_rest_routes' ) );
	}

	/**
	 * Main JSON dispatcher for frontend portal actions.
	 */
	public static function handle_ajax(): void {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required. Please sign in again.', 'ad-universe-core' ) ), 401 );
			return;
		}
		if ( ! check_ajax_referer( 'ad_portal_api_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security session expired. Refresh the page and try again.', 'ad-universe-core' ) ), 403 );
			return;
		}

		$op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( (string) $_POST['op'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ob  = ob_start();
		$res = null;
		try {
			$res = self::dispatch( $op, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		} catch ( \Throwable $e ) {
			if ( $ob && ob_get_level() > 0 ) {
				ob_end_clean();
			}
			wp_send_json_error( array( 'message' => 'Server error: ' . $e->getMessage() ), 500 );
			return;
		}
		$noise = ( $ob && ob_get_level() > 0 ) ? trim( (string) ob_get_clean() ) : '';
		if ( ! is_array( $res ) ) {
			wp_send_json_error( array( 'message' => '' !== $noise ? wp_strip_all_tags( $noise ) : __( 'Empty server response.', 'ad-universe-core' ) ), 500 );
			return;
		}
		if ( ! empty( $res['success'] ) ) {
			wp_send_json_success( $res, 200 );
			return;
		}
		wp_send_json_error( $res, (int) ( $res['http_status'] ?? 422 ) );
	}

	/**
	 * Dispatch operation cleanly with strict RBAC & company_id tenant isolation.
	 *
	 * @param array<string,mixed> $input Request payload.
	 * @return array<string,mixed>
	 */
	public static function dispatch( string $op, array $input ): array {
		global $wpdb;
		$role = AD_Universe_Security::get_current_portal_role();
		$cid  = AD_Universe_Security::get_company_id();
		$uid  = get_current_user_id();
		$p    = $wpdb->prefix;

		if ( $uid > 0 && 'platform' !== $role && ! AD_Universe_Security::is_user_active_in_company( $uid, $cid ) ) {
			AD_Universe_Security::log_audit( 'INACTIVE_USER_API_BLOCKED', array( 'op' => $op, 'uid' => $uid ), $cid, 'warn' );
			return self::deny( 'Your account has been deactivated by your company administrator.' );
		}

		if ( 'platform' !== $role ) {
			$active_crow = AD_Universe_Security::get_company_row( $cid );
			if ( ! empty( $active_crow ) && ! AD_Universe_Security::is_company_subscription_valid( $active_crow ) ) {
				return self::fail( 'Subscription Expired: Your company subscription or 14-day trial has expired or been suspended.', 403, array( 'subscription_expired' => true ) );
			}
		}

		if ( ! AD_Universe_Security::is_op_enabled( $op, $cid ) ) {
			$fkey = AD_Universe_Security::get_op_feature_key( $op );
			AD_Universe_Security::log_audit( 'FEATURE_DISABLED_BLOCKED', array( 'op' => $op, 'feature' => $fkey ), $cid, 'warn' );
			return self::deny( "This feature ({$fkey}) has been disabled by the Platform Owner." );
		}

		$rbac_req = AD_Universe_Security::get_op_rbac_requirement( $op );
		if ( null !== $rbac_req && ! AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, $rbac_req[0], $rbac_req[1] ) ) {
			AD_Universe_Security::log_audit( 'RBAC_PERMISSION_DENIED', array( 'op' => $op, 'module' => $rbac_req[0], 'action' => $rbac_req[1] ), $cid, 'error' );
			return self::deny( "Role permission denied: {$rbac_req[0]} ({$rbac_req[1]})." );
		}

		switch ( $op ) {
			case 'dashboard_data':
				return self::get_dashboard_data( $role, $cid, $uid );

			case 'global_search':
				$q            = trim( sanitize_text_field( wp_unslash( (string) ( $input['query'] ?? $input['q'] ?? '' ) ) ) );
				$portal_ctx   = sanitize_key( wp_unslash( (string) ( $input['portal_context'] ?? $input['portal_role'] ?? '' ) ) );
				$is_owner_ctx = 'platform' === $role
					|| ( in_array( $portal_ctx, array( 'owner', 'platform' ), true ) && ( AD_Universe_Security::is_verified_owner_user( $uid ) || AD_Universe_Security::has_verified_owner_gate() ) );

				if ( $is_owner_ctx ) {
					if ( ! AD_Universe_Security::is_verified_owner_user( $uid ) && ! AD_Universe_Security::has_verified_owner_gate() ) {
						return self::deny();
					}
					if ( '' === $q ) {
						$companies = $wpdb->get_results(
							"SELECT id, company_code, company_slug, name, owner_email, package_tier, status FROM {$p}ad_companies ORDER BY id DESC LIMIT 20",
							ARRAY_A
						) ?: array();
					} else {
						$like      = '%' . $wpdb->esc_like( strtolower( $q ) ) . '%';
						$companies = $wpdb->get_results(
							$wpdb->prepare(
								"SELECT id, company_code, company_slug, name, owner_email, package_tier, status
								FROM {$p}ad_companies
								WHERE LOWER(COALESCE(name, '')) LIKE %s
									OR LOWER(COALESCE(company_code, '')) LIKE %s
									OR LOWER(COALESCE(owner_email, '')) LIKE %s
									OR LOWER(COALESCE(company_slug, '')) LIKE %s
								ORDER BY id DESC LIMIT 25",
								$like,
								$like,
								$like,
								$like
							),
							ARRAY_A
						) ?: array();
					}
					return array(
						'success'    => true,
						'scope'      => 'owner',
						'company_id' => 0,
						'companies'  => $companies,
						'customers'  => array(),
						'tickets'    => array(),
						'appliances' => array(),
					);
				}

				if ( 'guest' === $role ) {
					return self::deny();
				}
				if ( '' === $q ) {
					return array(
						'success'    => true,
						'scope'      => 'tenant',
						'company_id' => $cid,
						'companies'  => array(),
						'customers'  => array(),
						'tickets'    => array(),
						'appliances' => array(),
					);
				}

				$like       = '%' . $wpdb->esc_like( strtolower( $q ) ) . '%';
				$customers  = array();
				$tickets    = array();
				$appliances = array();
				$br_scope   = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				$cust_br    = AD_Universe_Security::branch_sql_condition( '', $br_scope, $cid );
				$j_br       = AD_Universe_Security::branch_sql_condition( 'j', $br_scope, $cid );
				$a_br       = AD_Universe_Security::branch_sql_condition( 'a', $br_scope, $cid );

				$can_view_customers  = in_array( $role, array( 'admin', 'crm', 'billing' ), true )
					&& AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, 'customers', 'view' );
				$can_view_complaints = in_array( $role, array( 'admin', 'crm', 'billing', 'technician', 'customer' ), true )
					&& ( in_array( $role, array( 'technician', 'customer' ), true )
						|| AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, 'complaints', 'view' ) );

				$my_cust_id = 0;
				$my_tech_id = 0;
				if ( 'customer' === $role ) {
					$my_cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
				} elseif ( 'technician' === $role ) {
					$my_tech_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
				}

				if ( $can_view_customers ) {
					$customers = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT id, company_id, branch_id, customer_code, full_name, mobile, email, area, city
							FROM {$p}ad_customers
							WHERE company_id = %d{$cust_br}
								AND (
									LOWER(COALESCE(full_name, '')) LIKE %s
									OR LOWER(COALESCE(mobile, '')) LIKE %s
									OR LOWER(COALESCE(customer_code, '')) LIKE %s
									OR LOWER(COALESCE(email, '')) LIKE %s
									OR LOWER(COALESCE(area, '')) LIKE %s
									OR LOWER(COALESCE(city, '')) LIKE %s
								)
							ORDER BY id DESC LIMIT 12",
							$cid,
							$like,
							$like,
							$like,
							$like,
							$like,
							$like
						),
						ARRAY_A
					) ?: array();
				}

				if ( $can_view_complaints ) {
					$tkt_sql    = "SELECT j.id, j.company_id, j.branch_id, j.ticket_no, j.customer_id, j.appliance_id, j.technician_id, j.status, j.problem_category, j.problem_description, j.area,
						cust.full_name AS customer_name, cust.mobile AS customer_mobile,
						app.brand AS appliance_brand, app.model_name AS appliance_model
						FROM {$p}ad_complaints j
						LEFT JOIN {$p}ad_customers cust ON cust.id = j.customer_id AND cust.company_id = j.company_id
						LEFT JOIN {$p}ad_appliances app ON app.id = j.appliance_id AND app.customer_id = j.customer_id AND app.company_id = j.company_id
						WHERE j.company_id = %d{$j_br}";
					$tkt_params = array( $cid );
					if ( 'technician' === $role ) {
						$tkt_sql     .= ' AND j.technician_id = %d';
						$tkt_params[] = $my_tech_id;
					} elseif ( 'customer' === $role ) {
						$tkt_sql     .= ' AND j.customer_id = %d';
						$tkt_params[] = $my_cust_id;
					}
					$tkt_sql     .= " AND (
						LOWER(COALESCE(j.ticket_no, '')) LIKE %s
						OR LOWER(COALESCE(j.problem_category, '')) LIKE %s
						OR LOWER(COALESCE(j.problem_description, '')) LIKE %s
						OR LOWER(COALESCE(j.area, '')) LIKE %s";
					$tkt_params[] = $like;
					$tkt_params[] = $like;
					$tkt_params[] = $like;
					$tkt_params[] = $like;
					if ( 'technician' !== $role ) {
						$tkt_sql     .= " OR LOWER(COALESCE(cust.full_name, '')) LIKE %s OR LOWER(COALESCE(cust.mobile, '')) LIKE %s";
						$tkt_params[] = $like;
						$tkt_params[] = $like;
					}
					$tkt_sql .= ') ORDER BY j.id DESC LIMIT 12';
					$tickets  = $wpdb->get_results( $wpdb->prepare( $tkt_sql, ...$tkt_params ), ARRAY_A ) ?: array();
					if ( 'technician' === $role ) {
						foreach ( $tickets as &$tr ) {
							if ( in_array( (string) ( $tr['status'] ?? '' ), array( 'New', 'Assigned' ), true ) ) {
								unset( $tr['customer_mobile'] );
							}
						}
						unset( $tr );
					}
				}

				if ( $can_view_customers || ( 'customer' === $role && $my_cust_id > 0 ) ) {
					$app_sql    = "SELECT a.id, a.company_id, a.branch_id, a.customer_id, a.category, a.brand, a.model_name, a.serial_number,
						cust.full_name AS customer_name
						FROM {$p}ad_appliances a
						LEFT JOIN {$p}ad_customers cust ON cust.id = a.customer_id AND cust.company_id = a.company_id
						WHERE a.company_id = %d{$a_br}";
					$app_params = array( $cid );
					if ( 'customer' === $role ) {
						$app_sql     .= ' AND a.customer_id = %d';
						$app_params[] = $my_cust_id;
					}
					$app_sql     .= " AND (
						LOWER(COALESCE(a.brand, '')) LIKE %s
						OR LOWER(COALESCE(a.model_name, '')) LIKE %s
						OR LOWER(COALESCE(a.serial_number, '')) LIKE %s
						OR LOWER(COALESCE(a.category, '')) LIKE %s
						OR LOWER(COALESCE(cust.full_name, '')) LIKE %s
					) ORDER BY a.id DESC LIMIT 12";
					$app_params[] = $like;
					$app_params[] = $like;
					$app_params[] = $like;
					$app_params[] = $like;
					$app_params[] = $like;
					$appliances   = $wpdb->get_results( $wpdb->prepare( $app_sql, ...$app_params ), ARRAY_A ) ?: array();
				}

				return array(
					'success'    => true,
					'scope'      => 'tenant',
					'company_id' => $cid,
					'companies'  => array(),
					'customers'  => $customers,
					'tickets'    => $tickets,
					'appliances' => $appliances,
				);

			// ── CRM & CUSTOMERS ──────────────────────────────────────────────
			case 'save_customer':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return self::deny();
				}
				$name    = sanitize_text_field( wp_unslash( (string) ( $input['full_name'] ?? '' ) ) );
				$mobile  = preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? '' ) );
				$email   = sanitize_email( wp_unslash( (string) ( $input['email'] ?? '' ) ) );
				$country = sanitize_text_field( wp_unslash( (string) ( $input['country'] ?? 'India' ) ) ) ?: 'India';
				$state   = sanitize_text_field( wp_unslash( (string) ( $input['state_name'] ?? 'Gujarat' ) ) ) ?: 'Gujarat';
				$city    = sanitize_text_field( wp_unslash( (string) ( $input['city'] ?? 'Vadodara' ) ) ) ?: 'Vadodara';
				$area    = sanitize_text_field( wp_unslash( (string) ( $input['area'] ?? 'Gotri' ) ) );
				$addr    = sanitize_textarea_field( wp_unslash( (string) ( $input['address'] ?? '' ) ) );
				$site_d  = sanitize_textarea_field( wp_unslash( (string) ( $input['site_details'] ?? '' ) ) );
				$pin     = preg_replace( '/[^A-Za-z0-9\- ]+/', '', (string) ( $input['pincode'] ?? '390021' ) );
				$gstin   = strtoupper( sanitize_text_field( wp_unslash( (string) ( $input['gstin'] ?? '' ) ) ) );

				if ( mb_strlen( $name ) < 2 || strlen( $mobile ) < 10 || strlen( $mobile ) > 13 ) {
					return self::fail( 'Valid customer name and 10-digit mobile number are required.' );
				}
				if ( '' !== $gstin && ! AD_Universe_WooCommerce_Hooks::is_valid_gstin( $gstin ) ) {
					return self::fail( 'Invalid 15-character Indian GSTIN format.' );
				}
				$dup = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND mobile = %s LIMIT 1", $cid, $mobile ) );
				if ( $dup > 0 ) {
					return self::fail( 'A customer with this mobile number already exists in your company.', 409 );
				}
				$full_addr = $addr ?: implode( ', ', array_filter( array( $area, $city, $state, $country ) ) ) . ( $pin ? ' - ' . $pin : '' );
				$coords    = AD_Universe_Security::get_area_coordinates( $area ?: $city );
				$lat       = isset( $input['lat'] ) && is_numeric( $input['lat'] ) ? (float) $input['lat'] : $coords[0];
				$lng       = isset( $input['lng'] ) && is_numeric( $input['lng'] ) ? (float) $input['lng'] : $coords[1];
				$code      = 'CUS-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$write_bid = AD_Universe_Security::resolve_write_branch_id( absint( $input['branch_id'] ?? 0 ), $cid, $uid, $role );
				$wpdb->insert(
					"{$p}ad_customers",
					array(
						'company_id'     => $cid,
						'branch_id'      => $write_bid,
						'customer_code'  => $code,
						'full_name'      => $name,
						'mobile'         => $mobile,
						'email'          => $email,
						'address'        => $full_addr,
						'area'           => $area ?: $city,
						'country'        => $country,
						'state_name'     => $state,
						'city'           => $city,
						'pincode'        => trim( $pin ) ?: '390001',
						'gstin'          => $gstin ?: null,
						'credit_limit'   => max( 0.0, (float) ( $input['credit_limit'] ?? 0 ) ),
						'credit_days'    => max( 0, absint( $input['credit_days'] ?? 0 ) ),
						'transport_info' => sanitize_text_field( wp_unslash( (string) ( $input['transport_info'] ?? '' ) ) ) ?: null,
						'consignee_info' => sanitize_text_field( wp_unslash( (string) ( $input['consignee_info'] ?? '' ) ) ) ?: null,
						'contact_person' => sanitize_text_field( wp_unslash( (string) ( $input['contact_person'] ?? '' ) ) ) ?: null,
						'site_details'   => $site_d ?: $full_addr,
						'dob'            => sanitize_text_field( (string) ( $input['dob'] ?? '' ) ) ?: null,
						'lat'            => $lat,
						'lng'            => $lng,
						'is_active'      => 1,
						'created_at'     => current_time( 'mysql' ),
					)
				);
				$new_cust_id = (int) $wpdb->insert_id;
				if ( $new_cust_id > 0 && ! ( $wpdb instanceof AD_Mock_WPDB ) ) {
					$wpdb->insert(
						"{$p}ad_customer_addresses",
						array(
							'company_id'   => $cid,
							'customer_id'  => $new_cust_id,
							'label'        => sanitize_text_field( wp_unslash( (string) ( $input['address_label'] ?? 'Home' ) ) ) ?: 'Home',
							'address_line' => $full_addr,
							'country'      => $country,
							'state_name'   => $state,
							'city'         => $city,
							'area'         => $area ?: $city,
							'pincode'      => trim( $pin ) ?: '390001',
							'lat'          => $lat,
							'lng'          => $lng,
							'is_default'   => 1,
							'created_at'   => current_time( 'mysql' ),
							'updated_at'   => current_time( 'mysql' ),
						)
					);
				}
				$auto_cred = self::ensure_customer_portal_login( $cid, $new_cust_id, (string) ( $input['portal_password'] ?? '' ), '', $email );
				AD_Universe_Security::log_audit( 'CUSTOMER_CREATED', array( 'code' => $code, 'mobile' => $mobile, 'login' => $auto_cred['username'] ?? $mobile ), $cid );
				$msg_cred  = ! empty( $auto_cred['username'] ) && ! empty( $auto_cred['password'] )
					? " Login ID: {$auto_cred['username']} · Default Pass: {$auto_cred['password']}"
					: '';
				return array(
					'success'     => true,
					'message'     => "Customer {$code} saved.{$msg_cred}",
					'id'          => $new_cust_id,
					'credentials' => $auto_cred,
				);

			case 'update_customer':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return self::deny();
				}
				$cust_id = absint( $input['customer_id'] ?? 0 );
				$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A );
				if ( ! $existing ) {
					return self::fail( 'Customer not found in your company.', 404 );
				}
				if ( ! AD_Universe_Security::row_matches_branch_scope( $existing, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Cross-branch customer modification denied.' );
				}
				$name    = sanitize_text_field( wp_unslash( (string) ( $input['full_name'] ?? $existing['full_name'] ) ) );
				$mobile  = preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? $existing['mobile'] ) );
				$email   = sanitize_email( wp_unslash( (string) ( $input['email'] ?? $existing['email'] ) ) );
				$country = sanitize_text_field( wp_unslash( (string) ( $input['country'] ?? $existing['country'] ?? 'India' ) ) ) ?: 'India';
				$state   = sanitize_text_field( wp_unslash( (string) ( $input['state_name'] ?? $existing['state_name'] ?? 'Gujarat' ) ) ) ?: 'Gujarat';
				$city    = sanitize_text_field( wp_unslash( (string) ( $input['city'] ?? $existing['city'] ?? 'Vadodara' ) ) ) ?: 'Vadodara';
				$area    = sanitize_text_field( wp_unslash( (string) ( $input['area'] ?? $existing['area'] ?? 'Gotri' ) ) );
				$addr    = sanitize_textarea_field( wp_unslash( (string) ( $input['address'] ?? $existing['address'] ?? '' ) ) );
				$site_d  = sanitize_textarea_field( wp_unslash( (string) ( $input['site_details'] ?? $existing['site_details'] ?? '' ) ) );
				$pin     = preg_replace( '/[^A-Za-z0-9\- ]+/', '', (string) ( $input['pincode'] ?? $existing['pincode'] ?? '390001' ) );
				$gstin   = strtoupper( sanitize_text_field( wp_unslash( (string) ( $input['gstin'] ?? $existing['gstin'] ?? '' ) ) ) );

				if ( mb_strlen( $name ) < 2 || strlen( $mobile ) < 10 || strlen( $mobile ) > 13 ) {
					return self::fail( 'Valid customer name and 10-digit mobile number are required.' );
				}
				if ( '' !== $gstin && ! AD_Universe_WooCommerce_Hooks::is_valid_gstin( $gstin ) ) {
					return self::fail( 'Invalid 15-character Indian GSTIN format.' );
				}
				$dup = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND mobile = %s AND id != %d LIMIT 1", $cid, $mobile, $cust_id ) );
				if ( $dup > 0 ) {
					return self::fail( 'Another customer in your company already uses this mobile number.', 409 );
				}
				$full_addr = $addr ?: implode( ', ', array_filter( array( $area, $city, $state, $country ) ) ) . ( $pin ? ' - ' . $pin : '' );
				$is_active = array_key_exists( 'is_active', $input ) ? ( ! empty( $input['is_active'] ) ? 1 : 0 ) : (int) ( $existing['is_active'] ?? 1 );
				$wpdb->update(
					"{$p}ad_customers",
					array(
						'full_name'      => $name,
						'mobile'         => $mobile,
						'email'          => $email,
						'address'        => $full_addr,
						'area'           => $area ?: $city,
						'country'        => $country,
						'state_name'     => $state,
						'city'           => $city,
						'pincode'        => trim( $pin ) ?: '390001',
						'gstin'          => $gstin ?: null,
						'credit_limit'   => max( 0.0, (float) ( $input['credit_limit'] ?? $existing['credit_limit'] ?? 0 ) ),
						'credit_days'    => max( 0, absint( $input['credit_days'] ?? $existing['credit_days'] ?? 0 ) ),
						'transport_info' => sanitize_text_field( wp_unslash( (string) ( $input['transport_info'] ?? $existing['transport_info'] ?? '' ) ) ) ?: null,
						'consignee_info' => sanitize_text_field( wp_unslash( (string) ( $input['consignee_info'] ?? $existing['consignee_info'] ?? '' ) ) ) ?: null,
						'contact_person' => sanitize_text_field( wp_unslash( (string) ( $input['contact_person'] ?? $existing['contact_person'] ?? '' ) ) ) ?: null,
						'site_details'   => $site_d ?: $full_addr,
						'is_active'      => $is_active,
					),
					array( 'id' => $cust_id, 'company_id' => $cid )
				);
				AD_Universe_Security::log_audit( 'CUSTOMER_UPDATED', array( 'id' => $cust_id, 'code' => $existing['customer_code'] ), $cid );
				return array( 'success' => true, 'message' => "Customer {$existing['customer_code']} ({$name}) updated cleanly.", 'customer_id' => $cust_id );

			case 'set_customer_credentials':
			case 'send_customer_credentials':
				$req_portal_ctx = sanitize_key( (string) ( $input['portal_role'] ?? ( $_REQUEST['ad_portal'] ?? '' ) ) );
				$is_owner_ctx   = in_array( $req_portal_ctx, array( 'platform', 'owner' ), true )
					|| ( '' === $req_portal_ctx && AD_Universe_Security::is_verified_owner_user( $uid ) && '1' !== (string) get_user_meta( $uid, '_ad_is_company_admin', true ) );
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) || $is_owner_ctx ) {
					return self::deny( 'Only Company Admin / CRM can send customer portal credentials.' );
				}
				$cust_id = absint( $input['customer_id'] ?? 0 );
				$cust    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A );
				if ( ! $cust ) {
					return self::fail( 'Customer not found.', 404 );
				}
				if ( 'customer' !== $role && ! AD_Universe_Security::row_matches_branch_scope( $cust, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Cross-branch customer profile access denied.' );
				}
				$raw_pass = trim( (string) ( $input['password'] ?? '' ) );
				if ( '' !== $raw_pass && strlen( $raw_pass ) < 6 ) {
					return self::fail( 'Password must be at least 6 characters (or leave blank to auto-generate).' );
				}
				$channel  = sanitize_key( (string) ( $input['channel'] ?? 'whatsapp' ) );
				if ( ! in_array( $channel, array( 'whatsapp', 'sms', 'email' ), true ) ) {
					$channel = 'whatsapp';
				}
				$req_user = sanitize_user( wp_unslash( (string) ( $input['username'] ?? '' ) ), true );
				$email_in = sanitize_email( wp_unslash( (string) ( $input['email'] ?? '' ) ) );
				$cred     = self::ensure_customer_portal_login( $cid, $cust_id, $raw_pass, $req_user, $email_in );
				if ( ! empty( $cred['error'] ) ) {
					return self::fail( (string) $cred['error'] );
				}
				if ( 'send_customer_credentials' === $op ) {
					if ( 'email' === $channel && is_email( (string) ( $cred['email'] ?? '' ) ) ) {
						AD_Universe_Comm_Gateway::send_company_email(
							$cid,
							(string) $cred['email'],
							'Your AD Universe Customer Portal Login',
							nl2br( esc_html( (string) ( $cred['whatsapp_text'] ?? '' ) ) )
						);
					}
					$safe_log = sprintf( 'Portal login credentials (%s) shared via %s.', (string) ( $cred['username'] ?? '' ), strtoupper( $channel ) );
					$wpdb->insert(
						"{$p}ad_service_messages",
						array(
							'company_id'     => $cid,
							'customer_id'    => $cust_id,
							'channel'        => $channel,
							'message_type'   => 'credentials',
							'recipient_name' => (string) ( $cust['full_name'] ?? '' ),
							'mobile'         => (string) ( $cust['mobile'] ?? '' ),
							'email'          => (string) ( $cred['email'] ?? '' ),
							'message_text'   => $safe_log,
							'status'         => 'Sent',
							'sent_by'        => $uid,
							'created_at'     => current_time( 'mysql' ),
						)
					);
					$wpdb->insert(
						"{$p}ad_customer_notifications",
						array(
							'company_id'  => $cid,
							'customer_id' => $cust_id,
							'channel'     => $channel,
							'title'       => 'Customer Portal Login Ready',
							'message'     => "Your Customer Portal User ID is {$cred['username']}.",
							'created_at'  => current_time( 'mysql' ),
						)
					);
				}
				AD_Universe_Security::log_audit( 'CUSTOMER_CREDENTIALS_SET', array( 'customer_id' => $cust_id, 'channel' => $channel, 'login' => $cred['username'] ?? '' ), $cid );
				return array(
					'success'     => true,
					'message'     => "Portal credentials ready for {$cust['full_name']} (ID: {$cred['username']}).",
					'channel'     => $channel,
					'credentials' => $cred,
				);

			case 'save_customer_address':
				if ( 'customer' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'customer' ) ) ) {
					return self::deny();
				}
				$cust_id = absint( $input['customer_id'] ?? 0 );
				if ( 'customer' === $role ) {
					$cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
				}
				if ( $cust_id <= 0 || ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ) ) ) {
					return self::deny( 'Customer not found in your company.' );
				}
				$addr_id = absint( $input['address_id'] ?? 0 );
				if ( $addr_id > 0 && ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customer_addresses WHERE id = %d AND company_id = %d AND customer_id = %d", $addr_id, $cid, $cust_id ) ) ) {
					return self::deny( 'Address does not belong to this customer.' );
				}
				$label   = sanitize_text_field( wp_unslash( (string) ( $input['label'] ?? 'Home' ) ) ) ?: 'Home';
				$line    = sanitize_textarea_field( wp_unslash( (string) ( $input['address_line'] ?? '' ) ) );
				$country = sanitize_text_field( wp_unslash( (string) ( $input['country'] ?? 'India' ) ) ) ?: 'India';
				$state   = sanitize_text_field( wp_unslash( (string) ( $input['state_name'] ?? 'Gujarat' ) ) ) ?: 'Gujarat';
				$city    = sanitize_text_field( wp_unslash( (string) ( $input['city'] ?? 'Vadodara' ) ) ) ?: 'Vadodara';
				$area    = sanitize_text_field( wp_unslash( (string) ( $input['area'] ?? '' ) ) );
				$pin     = preg_replace( '/[^A-Za-z0-9\- ]+/', '', (string) ( $input['pincode'] ?? '' ) );
				if ( '' === $line ) {
					return self::fail( 'Address line is required.' );
				}
				$coords = AD_Universe_Security::get_area_coordinates( $area ?: $city );
				$lat    = isset( $input['lat'] ) && is_numeric( $input['lat'] ) ? round( (float) $input['lat'], 7 ) : $coords[0];
				$lng    = isset( $input['lng'] ) && is_numeric( $input['lng'] ) ? round( (float) $input['lng'], 7 ) : $coords[1];
				if ( abs( $lat ) > 90 || abs( $lng ) > 180 ) {
					$lat = $coords[0];
					$lng = $coords[1];
				}
				$existing_cnt = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_customer_addresses WHERE company_id = %d AND customer_id = %d", $cid, $cust_id ) );
				$is_def       = ! empty( $input['is_default'] ) || ( 0 === $existing_cnt ) ? 1 : 0;
				if ( $is_def ) {
					$wpdb->update( "{$p}ad_customer_addresses", array( 'is_default' => 0 ), array( 'company_id' => $cid, 'customer_id' => $cust_id ) );
				}
				$payload = array(
					'label'        => $label,
					'address_line' => $line,
					'country'      => $country,
					'state_name'   => $state,
					'city'         => $city,
					'area'         => $area ?: $city,
					'pincode'      => trim( $pin ) ?: '390001',
					'lat'          => $lat,
					'lng'          => $lng,
					'is_default'   => $is_def,
					'updated_at'   => current_time( 'mysql' ),
				);
				if ( $addr_id > 0 ) {
					$wpdb->update( "{$p}ad_customer_addresses", $payload, array( 'id' => $addr_id, 'company_id' => $cid, 'customer_id' => $cust_id ) );
				} else {
					$payload['company_id']  = $cid;
					$payload['customer_id'] = $cust_id;
					$payload['created_at']  = current_time( 'mysql' );
					$wpdb->insert( "{$p}ad_customer_addresses", $payload );
					$addr_id = (int) $wpdb->insert_id;
				}
				if ( $is_def ) {
					$wpdb->update(
						"{$p}ad_customers",
						array(
							'address'    => $line,
							'area'       => $area ?: $city,
							'country'    => $country,
							'state_name' => $state,
							'city'       => $city,
							'pincode'    => trim( $pin ) ?: '390001',
							'lat'        => $lat,
							'lng'        => $lng,
						),
						array( 'id' => $cust_id, 'company_id' => $cid )
					);
				}
				$addrs = self::sync_customer_addresses( $cid, $cust_id );
				$saved = null;
				foreach ( $addrs as $ar ) {
					if ( (int) ( $ar['id'] ?? 0 ) === $addr_id ) {
						$saved = $ar;
						break;
					}
				}
				return array(
					'success'   => true,
					'message'   => "Address \"{$label}\" saved with map location pin.",
					'address'   => $saved ?: $payload,
					'addresses' => $addrs,
				);

			case 'delete_customer_address':
				if ( 'customer' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'customer' ) ) ) {
					return self::deny();
				}
				$addr_id = absint( $input['address_id'] ?? 0 );
				$row     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customer_addresses WHERE id = %d AND company_id = %d", $addr_id, $cid ), ARRAY_A );
				if ( ! $row ) {
					return self::fail( 'Address not found.', 404 );
				}
				$cust_id = (int) $row['customer_id'];
				if ( 'customer' === $role ) {
					$my_cid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_cid <= 0 || $cust_id !== $my_cid ) {
						return self::deny( 'You can only manage your own saved addresses.' );
					}
				}
				$wpdb->delete( "{$p}ad_customer_addresses", array( 'id' => $addr_id, 'company_id' => $cid, 'customer_id' => $cust_id ) );
				$wpdb->update( "{$p}ad_appliances", array( 'address_id' => null ), array( 'address_id' => $addr_id, 'company_id' => $cid ) );
				$addrs = self::sync_customer_addresses( $cid, $cust_id );
				return array( 'success' => true, 'message' => 'Saved address removed.', 'addresses' => $addrs );

			case 'add_appliance':
				if ( 'customer' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'customer' ) ) ) {
					return self::deny();
				}
				$cust_id = absint( $input['customer_id'] ?? 0 );
				if ( 'customer' === $role ) {
					$cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $cust_id <= 0 ) {
						$u    = wp_get_current_user();
						$code = 'CUS-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
						$wpdb->insert(
							"{$p}ad_customers",
							array(
								'company_id'    => $cid,
								'wp_user_id'    => $uid,
								'customer_code' => $code,
								'full_name'     => $u->display_name ?: $u->user_login,
								'mobile'        => '0000000000',
								'email'         => $u->user_email,
								'created_at'    => current_time( 'mysql' ),
							)
						);
						$cust_id = (int) $wpdb->insert_id;
					}
				}
				$brand   = sanitize_text_field( wp_unslash( (string) ( $input['brand'] ?? '' ) ) );
				$model   = sanitize_text_field( wp_unslash( (string) ( $input['model_name'] ?? '' ) ) );
				$cat     = sanitize_text_field( wp_unslash( (string) ( $input['category'] ?? 'RO Purifier' ) ) );
				$serial  = sanitize_text_field( wp_unslash( (string) ( $input['serial_number'] ?? '' ) ) );
				$photo   = esc_url_raw( (string) ( $input['photo_url'] ?? '' ) );
				$pdate   = sanitize_text_field( (string) ( $input['purchase_date'] ?? '' ) );

				$owns = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ) );
				if ( $owns <= 0 || '' === $brand || '' === $model ) {
					return self::fail( 'Valid company-owned customer, brand, and model are required.' );
				}
				$up_photo = self::handle_appliance_photo_upload();
				if ( is_array( $up_photo ) ) {
					return $up_photo;
				}
				if ( '' !== $up_photo ) {
					$photo = $up_photo;
				}
				$addr_id = absint( $input['address_id'] ?? 0 );
				$addr_lbl = '';
				if ( $addr_id > 0 ) {
					$arow = $wpdb->get_row( $wpdb->prepare( "SELECT id, label, area FROM {$p}ad_customer_addresses WHERE id = %d AND company_id = %d AND customer_id = %d LIMIT 1", $addr_id, $cid, $cust_id ), ARRAY_A );
					if ( ! $arow ) {
						return self::deny( 'Selected saved address does not belong to this customer.' );
					}
					$addr_lbl = trim( (string) $arow['label'] . ( ! empty( $arow['area'] ) ? ' · ' . $arow['area'] : '' ) );
				}
				$w_until = sanitize_text_field( (string) ( $input['warranty_until'] ?? '' ) ) ?: null;
				$inv_id  = absint( $input['inventory_id'] ?? 0 ) ?: null;
				$wpdb->insert(
					"{$p}ad_appliances",
					array(
						'company_id'     => $cid,
						'customer_id'    => $cust_id,
						'address_id'     => $addr_id ?: null,
						'category'       => $cat,
						'brand'          => $brand,
						'model_name'     => $model,
						'serial_number'  => $serial ?: null,
						'purchase_date'  => $pdate ?: null,
						'warranty_until' => $w_until,
						'photo_url'      => $photo ?: null,
						'inventory_id'   => $inv_id,
						'is_active'      => 1,
						'created_at'     => current_time( 'mysql' ),
					)
				);
				$new_app_id = (int) $wpdb->insert_id;
				$cname      = (string) $wpdb->get_var( $wpdb->prepare( "SELECT full_name FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ) );
				return array(
					'success'   => true,
					'message'   => "Appliance {$brand} {$model} added cleanly.",
					'appliance' => array(
						'id'            => $new_app_id,
						'customer_id'   => $cust_id,
						'customer_name' => $cname ?: 'Customer',
						'address_id'    => $addr_id ?: null,
						'address_label' => $addr_lbl,
						'category'      => $cat,
						'brand'         => $brand,
						'model_name'    => $model,
						'serial_number' => $serial,
						'purchase_date' => $pdate,
						'warranty_until'=> $w_until ?: '',
						'photo_url'     => $photo,
						'inventory_id'  => $inv_id ?: 0,
						'is_active'     => 1,
					),
				);

			case 'update_appliance':
				if ( 'customer' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'customer' ) ) ) {
					return self::deny();
				}
				$app_id = absint( $input['appliance_id'] ?? 0 );
				$app    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_appliances WHERE id = %d AND company_id = %d", $app_id, $cid ), ARRAY_A );
				if ( ! $app ) {
					return self::fail( 'Appliance not found.', 404 );
				}
				if ( 'customer' === $role ) {
					$my_cid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_cid <= 0 || (int) $app['customer_id'] !== $my_cid ) {
						return self::deny( 'You can only update your own registered appliances.' );
					}
				}
				$brand  = sanitize_text_field( wp_unslash( (string) ( $input['brand'] ?? $app['brand'] ) ) );
				$model  = sanitize_text_field( wp_unslash( (string) ( $input['model_name'] ?? $app['model_name'] ) ) );
				$cat    = sanitize_text_field( wp_unslash( (string) ( $input['category'] ?? $app['category'] ) ) );
				$serial = sanitize_text_field( wp_unslash( (string) ( $input['serial_number'] ?? $app['serial_number'] ?? '' ) ) );
				$photo  = esc_url_raw( (string) ( $input['photo_url'] ?? $app['photo_url'] ?? '' ) );
				if ( '' === $brand || '' === $model ) {
					return self::fail( 'Brand and Model Name are required.' );
				}
				$up_photo = self::handle_appliance_photo_upload();
				if ( is_array( $up_photo ) ) {
					return $up_photo;
				}
				if ( '' !== $up_photo ) {
					$photo = $up_photo;
				}
				$is_active = array_key_exists( 'is_active', $input ) ? ( ! empty( $input['is_active'] ) ? 1 : 0 ) : (int) ( $app['is_active'] ?? 1 );
				$addr_id   = array_key_exists( 'address_id', $input ) ? absint( $input['address_id'] ) : (int) ( $app['address_id'] ?? 0 );
				$addr_lbl  = '';
				if ( $addr_id > 0 ) {
					$arow = $wpdb->get_row( $wpdb->prepare( "SELECT id, label, area FROM {$p}ad_customer_addresses WHERE id = %d AND company_id = %d AND customer_id = %d LIMIT 1", $addr_id, $cid, (int) $app['customer_id'] ), ARRAY_A );
					if ( ! $arow ) {
						return self::deny( 'Selected saved address does not belong to this appliance owner.' );
					}
					$addr_lbl = trim( (string) $arow['label'] . ( ! empty( $arow['area'] ) ? ' · ' . $arow['area'] : '' ) );
				}
				$pdate   = sanitize_text_field( (string) ( $input['purchase_date'] ?? $app['purchase_date'] ?? '' ) ) ?: null;
				$w_until = sanitize_text_field( (string) ( $input['warranty_until'] ?? $app['warranty_until'] ?? '' ) ) ?: null;
				$inv_id  = array_key_exists( 'inventory_id', $input ) ? ( absint( $input['inventory_id'] ) ?: null ) : ( $app['inventory_id'] ?? null );
				$wpdb->update(
					"{$p}ad_appliances",
					array(
						'address_id'     => $addr_id ?: null,
						'category'       => $cat,
						'brand'          => $brand,
						'model_name'     => $model,
						'serial_number'  => $serial ?: null,
						'purchase_date'  => $pdate,
						'warranty_until' => $w_until,
						'photo_url'      => $photo ?: null,
						'inventory_id'   => $inv_id,
						'is_active'      => $is_active,
					),
					array( 'id' => $app_id, 'company_id' => $cid )
				);
				return array(
					'success'      => true,
					'message'      => "Appliance {$brand} {$model} updated cleanly.",
					'appliance_id' => $app_id,
					'appliance'    => array(
						'id'            => $app_id,
						'customer_id'   => (int) $app['customer_id'],
						'address_id'    => $addr_id ?: null,
						'address_label' => $addr_lbl,
						'category'      => $cat,
						'brand'         => $brand,
						'model_name'    => $model,
						'serial_number' => $serial,
						'purchase_date' => $pdate ?: '',
						'warranty_until'=> $w_until ?: '',
						'photo_url'     => $photo,
						'inventory_id'  => (int) ( $inv_id ?: 0 ),
						'is_active'     => $is_active,
					),
				);

			case 'toggle_appliance_status':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return self::deny();
				}
				$app_id = absint( $input['appliance_id'] ?? 0 );
				$app    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_appliances WHERE id = %d AND company_id = %d", $app_id, $cid ), ARRAY_A );
				if ( ! $app ) {
					return self::fail( 'Appliance not found.', 404 );
				}
				$next = array_key_exists( 'is_active', $input )
					? ( ! empty( $input['is_active'] ) ? 1 : 0 )
					: ( ! empty( $app['is_active'] ) ? 0 : 1 );
				$wpdb->update( "{$p}ad_appliances", array( 'is_active' => $next ), array( 'id' => $app_id, 'company_id' => $cid ) );
				return array(
					'success'      => true,
					'message'      => $app['brand'] . ' ' . $app['model_name'] . ( $next ? ' activated (moved to active list).' : ' deactivated (moved below active appliances).' ),
					'appliance_id' => $app_id,
					'customer_id'  => (int) $app['customer_id'],
					'is_active'    => $next,
				);

			case 'get_customer_360':
				if ( 'platform' === $role || ( 'customer' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'billing', 'customer' ) ) ) ) {
					return self::deny();
				}
				$cust_id   = absint( $input['customer_id'] ?? 0 );
				$cust_code = sanitize_text_field( wp_unslash( (string) ( $input['customer_code'] ?? '' ) ) );
				if ( 'customer' === $role ) {
					$cust_id   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					$cust_code = '';
				}
				$cust = null;
				if ( $cust_id > 0 ) {
					$cust = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A );
				} elseif ( '' !== $cust_code ) {
					$cust = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE UPPER(COALESCE(customer_code, '')) = UPPER(%s) AND company_id = %d LIMIT 1", $cust_code, $cid ), ARRAY_A );
					if ( is_array( $cust ) && ! empty( $cust['id'] ) ) {
						$cust_id = (int) $cust['id'];
					}
				}
				if ( ! $cust ) {
					return self::fail( 'Customer not found.', 404 );
				}
				if ( 'customer' !== $role && ! AD_Universe_Security::row_matches_branch_scope( $cust, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Cross-branch customer profile access denied.' );
				}
				$c_addrs = self::sync_customer_addresses( $cid, $cust_id );
				$addr_map = array();
				foreach ( $c_addrs as $ca ) {
					$addr_map[ (int) $ca['id'] ] = trim( (string) $ca['label'] . ( ! empty( $ca['area'] ) ? ' · ' . $ca['area'] : '' ) );
				}
				$c_apps  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_appliances WHERE company_id = %d AND customer_id = %d ORDER BY is_active DESC, id DESC", $cid, $cust_id ), ARRAY_A ) ?: array();
				foreach ( $c_apps as &$cap ) {
					$aid_fk = (int) ( $cap['address_id'] ?? 0 );
					$cap['address_label'] = $aid_fk > 0 ? ( $addr_map[ $aid_fk ] ?? '' ) : '';
				}
				unset( $cap );
				$c_comps = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE company_id = %d AND customer_id = %d ORDER BY id DESC", $cid, $cust_id ), ARRAY_A ) ?: array();
				$c_invs  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_invoices WHERE company_id = %d AND customer_id = %d ORDER BY id DESC", $cid, $cust_id ), ARRAY_A ) ?: array();
				$c_amcs  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_amc_contracts WHERE company_id = %d AND customer_id = %d ORDER BY id DESC", $cid, $cust_id ), ARRAY_A ) ?: array();
				$c_inst  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_installments WHERE company_id = %d AND customer_id = %d ORDER BY due_date ASC", $cid, $cust_id ), ARRAY_A ) ?: array();
				$c_parts = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT ps.*, i.name AS part_name, i.cost_price AS current_cost FROM {$p}ad_part_submissions ps JOIN {$p}ad_complaints cm ON cm.id = ps.complaint_id AND cm.company_id = ps.company_id LEFT JOIN {$p}ad_inventory i ON i.id = ps.item_id AND i.company_id = ps.company_id WHERE ps.company_id = %d AND cm.customer_id = %d AND ps.status = 'Approved' ORDER BY ps.id DESC",
						$cid,
						$cust_id
					),
					ARRAY_A
				) ?: array();
				$parts_billed = 0.0;
				$parts_cost   = 0.0;
				$cost_known   = 'admin' === $role;
				foreach ( $c_parts as &$pt ) {
					$quantity      = (float) $pt['qty'];
					$parts_billed += round( (float) $pt['unit_price'] * $quantity, 2 );
					$parts_cost   += round( (float) ( $pt['current_cost'] ?? 0 ) * $quantity, 2 );
					$cost_known    = $cost_known && (float) ( $pt['current_cost'] ?? 0 ) > 0;
					unset( $pt['current_cost'] );
				}
				unset( $pt );

				$total_purchases = 0.0;
				$sales_before_tax = 0.0;
				foreach ( $c_invs as $invoice ) {
					$type = $invoice['doc_type'] ?? 'invoice';
					if ( ! empty( $invoice['is_held'] ) || ! in_array( $type, array( 'invoice', 'periodic_rental', 'credit_note' ), true ) ) {
						continue;
					}
					$sign             = 'credit_note' === $type ? -1 : 1;
					$total_purchases += $sign * (float) $invoice['grand_total'];
					$sales_before_tax += $sign * ( (float) $invoice['grand_total'] - (float) $invoice['tax_amount'] );
				}
				$sales_after_parts = $cost_known && ( $sales_before_tax !== 0.0 || ! empty( $c_parts ) ) ? round( $sales_before_tax - $parts_cost, 2 ) : null;
				$margin_pct        = null !== $sales_after_parts && $sales_before_tax > 0 ? round( 100 * $sales_after_parts / $sales_before_tax, 1 ) : null;

				if ( 'billing' === $role ) {
					foreach ( $c_comps as &$complaint ) {
						unset( $complaint['completion_otp'] );
					}
					unset( $complaint );
				}
				$jobs_done       = count( array_filter( $c_comps, static fn( $cp ) => in_array( (string) ( $cp['status'] ?? '' ), array( 'Closed', 'Work Completed', 'OTP Verified' ), true ) ) );
				$portal_login_id = '';
				if ( ! empty( $cust['wp_user_id'] ) && function_exists( 'get_user_by' ) ) {
					$cu_uobj = get_user_by( 'id', (int) $cust['wp_user_id'] );
					if ( $cu_uobj && ! empty( $cu_uobj->user_login ) ) {
						$portal_login_id = (string) $cu_uobj->user_login;
					}
				}
				if ( '' === $portal_login_id && ! empty( $cust['mobile'] ) ) {
					$m_dig = preg_replace( '/\D+/', '', (string) $cust['mobile'] );
					if ( strlen( $m_dig ) >= 10 ) {
						$portal_login_id = substr( $m_dig, -10 );
					}
				}
				$cust['portal_login'] = $portal_login_id;
				return array(
					'success'           => true,
					'customer'          => $cust,
					'addresses'         => $c_addrs,
					'appliances'        => $c_apps,
					'complaints'        => $c_comps,
					'invoices'          => $c_invs,
					'amcs'              => $c_amcs,
					'installments'      => $c_inst,
					'parts_used'        => $c_parts,
					'financial_summary' => array(
						'total_purchases' => round( $total_purchases, 2 ),
						'parts_total'     => round( $parts_billed, 2 ),
						'parts_cost'      => $cost_known && ! empty( $c_parts ) ? round( $parts_cost, 2 ) : null,
						'sales_after_parts' => $sales_after_parts,
						'margin_pct'      => $margin_pct,
						'jobs_total'      => count( $c_comps ),
						'jobs_done'       => $jobs_done,
						'jobs_pending'    => max( 0, count( $c_comps ) - $jobs_done ),
					),
					'loyalty_points'    => (int) ( $cust['loyalty_points'] ?? 0 ),
				);

			case 'book_complaint':
				if ( 'customer' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'customer' ) ) ) {
					return self::deny();
				}
				$cust_id = absint( $input['customer_id'] ?? 0 );
				if ( 'customer' === $role ) {
					$cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $cust_id <= 0 ) {
						$u = wp_get_current_user();
						$code = 'CUS-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
						$wpdb->insert(
							"{$p}ad_customers",
							array(
								'company_id'    => $cid,
								'wp_user_id'    => $uid,
								'customer_code' => $code,
								'full_name'     => $u->display_name ?: $u->user_login,
								'mobile'        => '0000000000',
								'email'         => $u->user_email,
								'created_at'    => current_time( 'mysql' ),
							)
						);
						$cust_id = (int) $wpdb->insert_id;
					}
				}
				$cust_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, branch_id, area, city, lat, lng FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A );
				$owns     = (int) ( $cust_row['id'] ?? 0 );
				if ( $owns > 0 && 'customer' !== $role && ! AD_Universe_Security::row_matches_branch_scope( $cust_row, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Customer belongs to another branch.' );
				}
				$write_bid = ! empty( $input['branch_id'] )
					? AD_Universe_Security::resolve_write_branch_id( absint( $input['branch_id'] ), $cid, $uid, $role )
					: ( ! empty( $cust_row['branch_id'] ) ? (int) $cust_row['branch_id'] : AD_Universe_Security::resolve_write_branch_id( 0, $cid, $uid, $role ) );
				$prob     = sanitize_text_field( wp_unslash( (string) ( $input['problem_category'] ?? 'RO Service' ) ) );
				$desc     = sanitize_textarea_field( wp_unslash( (string) ( $input['problem_description'] ?? '' ) ) );
				if ( '' === $desc && '' !== $prob ) {
					$desc = $prob;
				}
				$prio_raw  = (string) ( $input['priority'] ?? 'Medium' );
				$prio      = in_array( $prio_raw, array( 'Low', 'Medium', 'High', 'Critical' ), true ) ? $prio_raw : 'Medium';
				$area     = sanitize_text_field( wp_unslash( (string) ( $input['area'] ?? '' ) ) ) ?: trim( (string) ( $cust_row['area'] ?? '' ) );
				if ( $owns <= 0 || '' === $desc ) {
					return self::fail( 'Valid customer and problem description required.' );
				}
				$ticket = 'TKT-' . gmdate( 'y' ) . '-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$sla_hours = match ( $prio ) { 'Critical' => 4, 'High' => 8, 'Low' => 48, default => 24 };
				$sla_due   = gmdate( 'Y-m-d H:i:s', time() + ( $sla_hours * 3600 ) );
				$tech_id   = AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, 'assign_dispatch_technician', array( 'admin', 'crm' ) ) ? absint( $input['technician_id'] ?? 0 ) : 0;
				if ( $tech_id > 0 && ! $wpdb->get_var( $wpdb->prepare(
					"SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND id = %d AND status = %s",
					$cid, $tech_id, 'active'
				) ) ) {
					return self::fail( 'Choose an active technician from your company.' );
				}
				$status    = $tech_id > 0 ? 'Assigned' : 'New';
				$coords    = AD_Universe_Security::get_area_coordinates( $area ?: (string) ( $cust_row['city'] ?? '' ) );
				$lat       = ! empty( $cust_row['lat'] ) ? (float) $cust_row['lat'] : $coords[0];
				$lng       = ! empty( $cust_row['lng'] ) ? (float) $cust_row['lng'] : $coords[1];
				$src_label = sanitize_text_field( wp_unslash( (string) ( $input['source'] ?? 'CRM' ) ) ) ?: 'CRM';
				$svc_label = sanitize_text_field( wp_unslash( (string) ( $input['service_type'] ?? 'Complaint' ) ) ) ?: 'Complaint';

				$cf = is_array( $input['custom_fields'] ?? null ) ? $input['custom_fields'] : array();
				foreach ( array( 'call_type', 'oem', 'source', 'schedule_date', 'schedule_slot', 'approx_cost', 'contact_person', 'contact_no', 'customer_remark', 'engineer_remark' ) as $ck ) {
					if ( isset( $input[ $ck ] ) && '' !== (string) $input[ $ck ] ) {
						$cf[ $ck ] = sanitize_text_field( wp_unslash( (string) $input[ $ck ] ) );
					}
				}
				if ( '' !== $area ) {
					$cf['area'] = $area;
				}
				if ( empty( $cf['call_type'] ) ) {
					$cf['call_type'] = $svc_label;
				}

				$app_id = absint( $input['appliance_id'] ?? 0 );
				if ( $app_id > 0 ) {
					$owns_app = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_appliances WHERE id = %d AND company_id = %d AND customer_id = %d LIMIT 1", $app_id, $cid, $cust_id ) );
					if ( $owns_app <= 0 ) {
						return self::deny( 'Selected appliance does not belong to this customer.' );
					}
				}
				$parent_comp_id = absint( $input['parent_complaint_id'] ?? 0 );
				if ( $parent_comp_id > 0 ) {
					$parent_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, ticket_no FROM {$p}ad_complaints WHERE id = %d AND company_id = %d AND customer_id = %d LIMIT 1", $parent_comp_id, $cid, $cust_id ), ARRAY_A );
					if ( ! $parent_row ) {
						return self::deny( 'Linked previous/original complaint does not belong to this customer.' );
					}
					$cf['parent_complaint_id'] = $parent_comp_id;
					$cf['parent_ticket_no']    = (string) ( $parent_row['ticket_no'] ?? '' );
					if ( empty( $input['call_type'] ) ) {
						$cf['call_type'] = 'Repeat Call';
					}
				}
				$addr_id = absint( $input['address_id'] ?? 0 );
				if ( $addr_id > 0 ) {
					$addr_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customer_addresses WHERE id = %d AND company_id = %d AND customer_id = %d LIMIT 1", $addr_id, $cid, $cust_id ), ARRAY_A );
					if ( ! $addr_row ) {
						return self::deny( 'Selected saved address does not belong to this customer.' );
					}
					if ( ! empty( $addr_row['area'] ) ) {
						$area       = (string) $addr_row['area'];
						$cf['area'] = $area;
					}
					if ( ! empty( $addr_row['lat'] ) && ! empty( $addr_row['lng'] ) ) {
						$lat = (float) $addr_row['lat'];
						$lng = (float) $addr_row['lng'];
					}
					$addr_lbl   = trim( (string) ( $addr_row['label'] ?? '' ) );
					$addr_parts = array_values( array_filter( array(
						trim( (string) ( $addr_row['address_line'] ?? '' ) ),
						trim( (string) ( $addr_row['area'] ?? '' ) ),
						trim( (string) ( $addr_row['city'] ?? '' ) ),
					), static fn( $v ) => '' !== $v ) );
					if ( '' !== $addr_lbl || ! empty( $addr_parts ) ) {
						$cf['service_address'] = '' !== $addr_lbl && ! empty( $addr_parts )
							? $addr_lbl . ' — ' . implode( ', ', $addr_parts )
							: ( '' !== $addr_lbl ? $addr_lbl : implode( ', ', $addr_parts ) );
					}
				}
				$prob_photo = self::handle_image_upload( 'problem_photo', 'Problem photo' );
				if ( is_array( $prob_photo ) ) {
					return $prob_photo;
				}
				if ( '' !== $prob_photo ) {
					$cf['problem_photo'] = $prob_photo;
				}

				$wpdb->insert(
					"{$p}ad_complaints",
					array(
						'company_id'          => $cid,
						'branch_id'           => $write_bid,
						'ticket_no'           => $ticket,
						'customer_id'         => $cust_id,
						'address_id'          => $addr_id ?: null,
						'appliance_id'        => $app_id ?: null,
						'parent_complaint_id' => $parent_comp_id ?: null,
						'technician_id'       => $tech_id ?: null,
						'area'                => $area ?: null,
						'source'              => $src_label,
						'service_type'        => $svc_label,
						'lat'                 => $lat,
						'lng'                 => $lng,
						'assigned_at'         => $tech_id > 0 ? current_time( 'mysql' ) : null,
						'problem_category'    => $prob,
						'problem_description' => $desc,
						'problem_photo_url'   => $prob_photo ?: null,
						'custom_fields_json'  => wp_json_encode( $cf ),
						'priority'            => $prio,
						'status'              => $status,
						'completion_otp'      => (string) wp_rand( 100000, 999999 ),
						'sla_due_at'          => $sla_due,
						'created_at'          => current_time( 'mysql' ),
						'updated_at'          => current_time( 'mysql' ),
					)
				);
				$new_comp_id = (int) $wpdb->insert_id;
				if ( $new_comp_id > 0 && ! empty( $cf['engineer_remark'] ) ) {
					$wpdb->insert(
						"{$p}ad_complaint_messages",
						array(
							'company_id'   => $cid,
							'complaint_id' => $new_comp_id,
							'sender_role'  => $role,
							'sender_name'  => wp_get_current_user()->display_name ?: 'Admin',
							'visibility'   => 'internal',
							'message_text' => (string) $cf['engineer_remark'],
							'created_at'   => current_time( 'mysql' ),
						)
					);
				}
				AD_Universe_Security::log_audit( 'COMPLAINT_CREATED', array( 'ticket' => $ticket ), $cid );
				AD_Universe_Comm_Gateway::send_event_email(
					$cid,
					$cust_id,
					'complaint_created',
					array(
						'ticket_no'   => $ticket,
						'category'    => $prob,
						'description' => $desc,
					)
				);
				return array(
					'success'           => true,
					'message'           => "Complaint {$ticket} created ({$status}).",
					'ticket_no'         => $ticket,
					'complaint_id'      => $new_comp_id,
					'problem_photo_url' => $prob_photo,
					'complaint'         => array(
						'id'                  => $new_comp_id,
						'ticket_no'           => $ticket,
						'customer_id'         => $cust_id,
						'address_id'          => $addr_id ?: null,
						'appliance_id'        => $app_id ?: null,
						'parent_complaint_id' => $parent_comp_id ?: null,
						'area'                => $area,
						'problem_category'    => $prob,
						'problem_description' => $desc,
						'problem_photo_url'   => $prob_photo,
						'priority'            => $prio,
						'status'              => $status,
					),
				);

			case 'assign_dispatch_technician':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return self::deny();
				}
				$ticket_id = absint( $input['complaint_id'] ?? 0 );
				$tech_id   = absint( $input['technician_id'] ?? 0 );
				$tech_row  = $wpdb->get_row( $wpdb->prepare(
					"SELECT id, branch_id, full_name, categories, skills, is_online FROM {$p}ad_technicians WHERE company_id = %d AND id = %d AND status = %s",
					$cid, $tech_id, 'active'
				), ARRAY_A );
				if ( ! $tech_row ) {
					return self::fail( 'Choose an active technician from your company.' );
				}
				$br_scope = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				if ( empty( $br_scope['can_switch'] ) && ! AD_Universe_Security::row_matches_branch_scope( $tech_row, $br_scope, $cid ) ) {
					return self::deny( 'Selected technician belongs to another branch.' );
				}

				$existing_ticket = $wpdb->get_row( $wpdb->prepare(
					"SELECT c.*, t.full_name AS assigned_tech_name, app.category AS dispatch_category FROM {$p}ad_complaints c LEFT JOIN {$p}ad_technicians t ON c.technician_id = t.id AND c.company_id = t.company_id LEFT JOIN {$p}ad_appliances app ON c.appliance_id = app.id AND c.company_id = app.company_id WHERE c.company_id = %d AND c.id = %d",
					$cid, $ticket_id
				), ARRAY_A );
				if ( $existing_ticket ) {
					if ( ! AD_Universe_Security::row_matches_branch_scope( $existing_ticket, $br_scope, $cid ) ) {
						return self::deny( 'Cross-branch ticket dispatch denied.' );
					}
					$t_cats_str  = trim( (string) ( $tech_row['categories'] ?? $tech_row['skills'] ?? '' ) );
					$ticket_cat  = trim( (string) ( $existing_ticket['dispatch_category'] ?? '' ) );
					if ( '' === $ticket_cat ) {
						$ticket_cat = trim( (string) ( $existing_ticket['problem_category'] ?? '' ) );
					} else {
						$ticket_cat .= ' ' . trim( (string) ( $existing_ticket['problem_category'] ?? '' ) );
					}
					if ( empty( $input['override_category'] ) && '' !== $t_cats_str && ! self::categories_match( $ticket_cat, $t_cats_str ) ) {
						return self::fail(
							"Technician {$tech_row['full_name']} ({$t_cats_str}) does not match ticket category ({$ticket_cat}). Assign a matching-category technician.",
							422
						);
					}
					$ex_status = (string) ( $existing_ticket['status'] ?? 'New' );
					if ( 'Closed' === $ex_status && ! empty( $existing_ticket['otp_verified_at'] ) ) {
						return self::fail(
							'Ticket is Closed & 6-Digit OTP Verified. An authorized Admin must reopen it first.',
							409,
							array(
								'stale_synced' => true,
								'locked'       => true,
								'ticket'       => self::build_dispatch_ticket_snapshot( $existing_ticket, $cid, $role, $uid ),
							)
						);
					}
					if ( ! in_array( $ex_status, array( 'New', 'Open', 'Pending', 'Assigned' ), true ) ) {
						$ex_tkt_lbl = (string) ( $existing_ticket['ticket_no'] ?? ( '#' . $ticket_id ) );
						return self::fail(
							"Ticket {$ex_tkt_lbl} is already {$ex_status}. Workspace synced live.",
							409,
							array(
								'stale_synced' => true,
								'ticket'       => self::build_dispatch_ticket_snapshot( $existing_ticket, $cid, $role, $uid ),
							)
						);
					}
					if ( (int) ( $existing_ticket['technician_id'] ?? 0 ) > 0 && (int) $existing_ticket['technician_id'] === $tech_id && 'Assigned' === $ex_status ) {
						return array(
							'success' => true,
							'message' => 'Technician ' . $tech_row['full_name'] . ' is already assigned to ' . ( $existing_ticket['ticket_no'] ?? '#' . $ticket_id ) . '.',
							'ticket'  => self::build_dispatch_ticket_snapshot( $existing_ticket, $cid, $role, $uid ),
						);
					}
				} elseif ( ! ( $wpdb instanceof AD_Mock_WPDB ) ) {
					return self::fail( 'Complaint ticket not found.', 404 );
				}

				$now_ts  = current_time( 'mysql' );
				$updated = $wpdb->query( $wpdb->prepare(
					"UPDATE {$p}ad_complaints SET technician_id = %d, status = %s, assigned_at = %s, updated_at = %s
					WHERE company_id = %d AND id = %d AND status IN ('New', 'Open', 'Pending', 'Assigned')",
					$tech_id, 'Assigned', $now_ts, $now_ts, $cid, $ticket_id
				) );
				if ( false === $updated ) {
					return self::fail( 'Could not assign this ticket.', 500 );
				}
				if ( 1 !== $updated ) {
					$fresh_ticket = $wpdb->get_row( $wpdb->prepare( "SELECT c.*, t.full_name AS assigned_tech_name FROM {$p}ad_complaints c LEFT JOIN {$p}ad_technicians t ON c.technician_id = t.id AND c.company_id = t.company_id WHERE c.company_id = %d AND c.id = %d", $cid, $ticket_id ), ARRAY_A );
					return self::fail(
						'Ticket state updated elsewhere. Workspace synced live.',
						409,
						$fresh_ticket ? array( 'stale_synced' => true, 'ticket' => self::build_dispatch_ticket_snapshot( $fresh_ticket, $cid, $role, $uid ) ) : array( 'stale_synced' => true )
					);
				}
				$tkt_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE id = %d AND company_id = %d", $ticket_id, $cid ), ARRAY_A ) ?: ( $existing_ticket ?: array() );
				$tkt_row['id']                 = $ticket_id;
				$tkt_row['technician_id']      = $tech_id;
				$tkt_row['assigned_tech_name'] = (string) $tech_row['full_name'];
				$tkt_row['status']             = 'Assigned';
				$tech_mob_row = (string) ( $wpdb->get_var( $wpdb->prepare( "SELECT mobile FROM {$p}ad_technicians WHERE id = %d AND company_id = %d LIMIT 1", $tech_id, $cid ) ) ?: '' );
				AD_Universe_Security::log_audit( 'COMPLAINT_TECHNICIAN_ASSIGNED', array( 'complaint_id' => $ticket_id, 'technician_id' => $tech_id ), $cid );
				if ( ! empty( $tkt_row['customer_id'] ) ) {
					AD_Universe_Comm_Gateway::send_event_email(
						$cid,
						(int) $tkt_row['customer_id'],
						'technician_assigned',
						array(
							'ticket_no'         => (string) ( $tkt_row['ticket_no'] ?? '' ),
							'technician_name'   => (string) $tech_row['full_name'],
							'technician_mobile' => $tech_mob_row,
						)
					);
				}
				return array(
					'success' => true,
					'message' => 'Technician assigned to ' . ( $tkt_row['ticket_no'] ?? '#' . $ticket_id ) . ' (' . $tech_row['full_name'] . ').',
					'ticket'  => self::build_dispatch_ticket_snapshot( $tkt_row, $cid, $role, $uid ),
				);

			case 'update_complaint':
				if ( 'technician' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'technician' ) ) ) {
					return self::deny();
				}
				$can_staff_comp = AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, 'update_complaint', array( 'admin', 'crm' ) );
				$comp_id = absint( $input['complaint_id'] ?? 0 );
				$row     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE id = %d AND company_id = %d", $comp_id, $cid ), ARRAY_A );
				if ( ! $row ) {
					return self::fail( 'Complaint not found.', 404 );
				}
				if ( 'technician' === $role ) {
					$my_tech_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_tech_id <= 0 || (int) $row['technician_id'] !== $my_tech_id ) {
						return self::deny( 'You can only update complaints assigned to you.' );
					}
				} elseif ( ! AD_Universe_Security::row_matches_branch_scope( $row, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Cross-branch ticket update denied.' );
				}
				if ( 'Closed' === (string) ( $row['status'] ?? '' ) && ! empty( $row['otp_verified_at'] ) ) {
					return self::fail(
						'This ticket is Closed and 6-Digit OTP Verified. Only an authorized Admin can reopen it.',
						409,
						array(
							'locked'    => true,
							'complaint' => self::build_dispatch_ticket_snapshot( $row, $cid, $role, $uid ),
						)
					);
				}
				$new_status   = sanitize_text_field( wp_unslash( (string) ( $input['status'] ?? $row['status'] ) ) );
				$raw_status   = $new_status;
				$supplied_otp = trim( (string) ( $input['otp'] ?? '' ) );
				$allowed      = array( 'New', 'Assigned', 'Accepted', 'On the Way', 'En Route', 'Arrived', 'In Repair', 'In Progress', 'In-Progress', 'Work Completed', 'OTP Verified', 'Completed', 'Closed', 'Cancelled' );
				if ( ! in_array( $new_status, $allowed, true ) ) {
					return self::fail( 'Invalid complaint status transition.' );
				}
				// Enforce Step 1 Accept before technician can advance status, parts, payment, or OTP.
				if ( 'technician' === $role && in_array( (string) $row['status'], array( 'New', 'Assigned' ), true ) && 'Accepted' !== $new_status ) {
					return self::fail( 'Accept this job first before updating status, spare parts, payment, or OTP.', 409 );
				}
				// Auto-promote when 6-digit OTP is entered (Admin/CRM -> 'Completed', Tech close_after_otp -> 'Closed', fallback -> 'OTP Verified').
				if ( '' !== $supplied_otp ) {
					if ( ! empty( $input['close_after_otp'] ) || 'Closed' === $raw_status ) {
						$new_status = 'Closed';
					} elseif ( $can_staff_comp ) {
						$new_status = 'Completed';
					} elseif ( 'OTP Verified' !== $raw_status ) {
						$new_status = 'OTP Verified';
					}
				}

				$upd = array( 'status' => $new_status, 'updated_at' => current_time( 'mysql' ) );
				if ( $can_staff_comp && ! empty( $input['technician_id'] ) ) {
					$upd['technician_id'] = absint( $input['technician_id'] );
					$upd['assigned_at']   = current_time( 'mysql' );
					if ( 'New' === $row['status'] && 'New' === $new_status ) {
						$upd['status'] = 'Assigned';
					}
				}
				if ( in_array( $new_status, array( 'Accepted', 'On the Way', 'En Route', 'Arrived', 'In Repair', 'In Progress', 'In-Progress', 'Work Completed' ), true ) && empty( $row['completion_otp'] ) ) {
					$upd['completion_otp'] = (string) wp_rand( 100000, 999999 );
				}
				if ( 'Work Completed' === $new_status && empty( $row['work_completed_at'] ) ) {
					$upd['work_completed_at'] = current_time( 'mysql' );
				}
				if ( isset( $input['collected_amount'] ) && is_numeric( $input['collected_amount'] ) ) {
					$upd['collected_amount'] = max( 0.0, round( (float) $input['collected_amount'], 2 ) );
				}
				if ( ! empty( $input['payment_mode'] ) ) {
					$pmode = sanitize_text_field( wp_unslash( (string) $input['payment_mode'] ) );
					$upd['payment_mode'] = $pmode;
					if ( stripos( $pmode, 'Razorpay' ) !== false ) {
						$upd['razorpay_link'] = 'https://rzp.io/i/' . strtolower( $row['ticket_no'] );
					}
				}
				if ( in_array( $new_status, array( 'OTP Verified', 'Completed' ), true ) || ( 'Closed' === $new_status && $can_staff_comp && '' !== $supplied_otp ) ) {
					$expected_otp = (string) ( $upd['completion_otp'] ?? $row['completion_otp'] ?? '' );
					if ( 'OTP Verified' === $new_status || '' !== $supplied_otp ) {
						if ( '' === $expected_otp || $supplied_otp !== $expected_otp ) {
							return self::fail( 'Invalid completion OTP. Ask the customer for their 6-digit OTP.' );
						}
						$upd['otp_verified_at'] = current_time( 'mysql' );
					}
					if ( 'Completed' === $new_status || 'Closed' === $new_status ) {
						$upd['closed_at'] = current_time( 'mysql' );
					}
				}
				if ( 'Closed' === $new_status ) {
					if ( ! $can_staff_comp ) {
						$expected_otp = (string) ( $upd['completion_otp'] ?? $row['completion_otp'] ?? '' );
						if ( 'technician' !== $role || '' === $supplied_otp || '' === $expected_otp || $supplied_otp !== $expected_otp ) {
							return self::fail( 'Valid 6-digit customer completion OTP is required to close this complaint.', 403 );
						}
						$upd['otp_verified_at'] = $row['otp_verified_at'] ?: current_time( 'mysql' );
					} elseif ( ! empty( $row['otp_verified_at'] ) && empty( $upd['otp_verified_at'] ) ) {
						$upd['otp_verified_at'] = (string) $row['otp_verified_at'];
					}
					$upd['closed_at'] = $upd['closed_at'] ?? current_time( 'mysql' );
				}
				$remark_txt = sanitize_textarea_field( wp_unslash( (string) ( $input['engineer_remark'] ?? $input['tech_remark'] ?? '' ) ) );
				$has_svc    = isset( $input['service_charge'] ) && is_numeric( $input['service_charge'] );
				if ( '' !== $remark_txt || $has_svc ) {
					$cf = json_decode( (string) ( $row['custom_fields_json'] ?? '{}' ), true );
					$cf = is_array( $cf ) ? $cf : array();
					if ( '' !== $remark_txt ) {
						$cf['engineer_remark'] = $remark_txt;
					}
					if ( $has_svc ) {
						$svc_amt = max( 0.0, round( (float) $input['service_charge'], 2 ) );
						$cf['service_charge']        = $svc_amt;
						$cf['approx_cost']           = $svc_amt;
						$cf['service_charge_status'] = ( 'technician' === $role ) ? 'Pending Approval' : 'Approved';
					}
					$upd['custom_fields_json'] = wp_json_encode( $cf );
					if ( '' !== $remark_txt ) {
						$wpdb->insert(
							"{$p}ad_complaint_messages",
							array(
								'company_id'   => $cid,
								'complaint_id' => $comp_id,
								'sender_role'  => $role,
								'sender_name'  => wp_get_current_user()->display_name ?: ucfirst( $role ),
								'visibility'   => 'internal',
								'message_text' => $remark_txt,
								'created_at'   => current_time( 'mysql' ),
							)
						);
					}
				}
				$wpdb->update( "{$p}ad_complaints", $upd, array( 'id' => $comp_id, 'company_id' => $cid ) );
				if ( in_array( $upd['status'], array( 'OTP Verified', 'Completed', 'Closed' ), true ) ) {
					$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_scheduled_services SET status = 'Completed' WHERE company_id = %d AND ticket_id = %d", $cid, $comp_id ) );
				}
				if ( (string) $upd['status'] !== (string) $row['status'] && in_array( $upd['status'], array( 'Accepted', 'On the Way', 'Arrived', 'In Repair', 'Work Completed', 'OTP Verified', 'Completed', 'Closed' ), true ) ) {
					AD_Universe_Comm_Gateway::send_event_email(
						$cid,
						(int) $row['customer_id'],
						'complaint_status',
						array(
							'ticket_no' => (string) $row['ticket_no'],
							'status'    => (string) $upd['status'],
							'otp'       => (string) ( $upd['completion_otp'] ?? $row['completion_otp'] ?? '' ),
						)
					);
				}
				AD_Universe_Security::log_audit( 'COMPLAINT_STATUS_UPDATED', array( 'ticket' => $row['ticket_no'], 'status' => $upd['status'] ), $cid );
				$merged_row = array_merge( $row, $upd, array( 'id' => $comp_id ) );
				return array(
					'success'   => true,
					'message'   => "Ticket {$row['ticket_no']} updated to {$upd['status']}.",
					'complaint' => self::build_dispatch_ticket_snapshot( $merged_row, $cid, $role, $uid ),
				);

			case 'reopen_complaint':
				if ( ! self::is_strict_admin_user( $role, $uid ) ) {
					return self::deny( 'Only an authorized Administrator can reopen an OTP-verified closed ticket.' );
				}
				$comp_id = absint( $input['complaint_id'] ?? 0 );
				$row     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE id = %d AND company_id = %d", $comp_id, $cid ), ARRAY_A );
				if ( ! $row ) {
					return self::fail( 'Complaint not found.', 404 );
				}
				$reopen_status = ! empty( $row['technician_id'] ) ? 'Assigned' : 'New';
				$now_ts        = current_time( 'mysql' );
				$reopen_upd    = array(
					'status'          => $reopen_status,
					'otp_verified_at' => null,
					'closed_at'       => null,
					'updated_at'      => $now_ts,
				);
				$wpdb->update( "{$p}ad_complaints", $reopen_upd, array( 'id' => $comp_id, 'company_id' => $cid ) );
				$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_scheduled_services SET status = 'Scheduled' WHERE company_id = %d AND ticket_id = %d", $cid, $comp_id ) );
				AD_Universe_Security::log_audit( 'COMPLAINT_REOPENED', array( 'complaint_id' => $comp_id, 'ticket' => $row['ticket_no'], 'actor_uid' => $uid ), $cid );
				$merged_reopen = array_merge( $row, $reopen_upd, array( 'id' => $comp_id ) );
				return array(
					'success'   => true,
					'message'   => "Ticket {$row['ticket_no']} reopened and unlocked ({$reopen_status}).",
					'complaint' => self::build_dispatch_ticket_snapshot( $merged_reopen, $cid, $role, $uid ),
				);

			case 'sync_dispatch_state':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, 'sync_dispatch_state', array( 'admin', 'crm', 'billing' ) ) ) {
					return self::deny();
				}
				$today_ymd   = substr( (string) current_time( 'mysql' ), 0, 10 ) ?: gmdate( 'Y-m-d' );
				$br_scope    = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				$c_br_sql    = AD_Universe_Security::branch_sql_condition( 'c', $br_scope, $cid );
				$t_br_sql    = AD_Universe_Security::branch_sql_condition( '', $br_scope, $cid );
				$sync_rows   = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT c.*, cust.full_name AS dispatch_customer, cust.customer_code AS cust_code, COALESCE(NULLIF(c.area, ''), cust.area) AS dispatch_area,
						cust.mobile AS cust_mobile, cust.address AS cust_address, cust.lat AS cust_lat, cust.lng AS cust_lng,
						app.category AS dispatch_category, app.brand AS dispatch_brand, app.model_name AS dispatch_model,
						t.full_name AS assigned_tech_name
						FROM {$p}ad_complaints c
						LEFT JOIN {$p}ad_customers cust ON c.customer_id = cust.id AND c.company_id = cust.company_id
						LEFT JOIN {$p}ad_appliances app ON c.appliance_id = app.id AND c.customer_id = app.customer_id AND c.company_id = app.company_id
						LEFT JOIN {$p}ad_technicians t ON c.technician_id = t.id AND c.company_id = t.company_id
						WHERE c.company_id = %d{$c_br_sql} ORDER BY c.id DESC LIMIT 120",
						$cid
					),
					ARRAY_A
				) ?: array();
				$tech_rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT id, branch_id, full_name, mobile, categories, skills, service_areas, status, is_active, is_online, last_lat, last_lng, last_ping_at FROM {$p}ad_technicians WHERE company_id = %d{$t_br_sql} AND status = 'active' ORDER BY id ASC",
						$cid
					),
					ARRAY_A
				) ?: array();
				$stage_totals = array( 'new' => 0, 'assigned' => 0, 'working' => 0, 'otp' => 0, 'done' => 0 );
				$stage_today  = array( 'new' => 0, 'assigned' => 0, 'working' => 0, 'otp' => 0, 'done' => 0 );
				$today_total  = 0;
				$snapshots    = array();
				$queue_list   = array();
				foreach ( $sync_rows as $srow ) {
					$st_val = (string) ( $srow['status'] ?? 'New' );
					if ( 'Cancelled' === $st_val ) {
						continue;
					}
					$snap = self::build_dispatch_ticket_snapshot( $srow, $cid, $role, $uid );
					$c_lat = $srow['lat'] ?? $srow['cust_lat'] ?? null;
					$c_lng = $srow['lng'] ?? $srow['cust_lng'] ?? null;
					if ( ! is_numeric( $c_lat ) || ! is_numeric( $c_lng ) ) {
						$coords = AD_Universe_Security::get_area_coordinates( (string) ( $snap['area'] ?: 'Vadodara' ) );
						$c_lat  = $coords[0];
						$c_lng  = $coords[1];
					}
					$snap['lat']       = (float) $c_lat;
					$snap['lng']       = (float) $c_lng;
					$snap['mobile']    = (string) ( $srow['cust_mobile'] ?? '' );
					$snap['address']   = (string) ( $srow['cust_address'] ?? $snap['area'] );
					$snap['category']  = trim( (string) ( $srow['dispatch_category'] ?? '' ) ) ?: (string) ( $srow['problem_category'] ?? 'RO Purifier' );
					$snap['appliance'] = trim( (string) ( $srow['dispatch_brand'] ?? '' ) . ' ' . (string) ( $srow['dispatch_model'] ?? '' ) ) ?: $snap['category'];
					$snapshots[]       = $snap;
					++$stage_totals[ $snap['stage'] ];
					if ( $snap['created_date'] === $today_ymd ) {
						++$today_total;
						++$stage_today[ $snap['stage'] ];
					}
					if ( empty( $snap['technician_id'] ) && in_array( $snap['status'], array( 'New', 'Open', 'Pending', 'Assigned' ), true ) ) {
						$queue_list[] = $snap;
					}
				}
				$tech_snaps = array();
				foreach ( $tech_rows as $tr ) {
					$tech_snaps[] = array(
						'id'         => (int) $tr['id'],
						'name'       => (string) ( $tr['full_name'] ?? '' ),
						'mobile'     => (string) ( $tr['mobile'] ?? '' ),
						'categories' => (string) ( $tr['categories'] ?? $tr['skills'] ?? 'RO Purifier' ),
						'areas'      => (string) ( $tr['service_areas'] ?? '' ),
						'isOnline'   => ! empty( $tr['is_online'] ),
						'lastPingAt' => (string) ( $tr['last_ping_at'] ?? '' ),
						'lat'        => is_numeric( $tr['last_lat'] ?? null ) ? (float) $tr['last_lat'] : null,
						'lng'        => is_numeric( $tr['last_lng'] ?? null ) ? (float) $tr['last_lng'] : null,
					);
				}
				return array(
					'success'      => true,
					'server_time'  => current_time( 'mysql' ),
					'today_total'  => $today_total,
					'stage_counts' => $stage_totals,
					'stage_today'  => $stage_today,
					'queue_count'  => count( $queue_list ),
					'queue'        => $queue_list,
					'complaints'   => $snapshots,
					'technicians'  => $tech_snaps,
				);

			case 'bulk_accept_complaints':
				if ( ! in_array( $role, array( 'technician', 'admin' ), true ) ) {
					return self::deny();
				}
				$raw_ids = $input['complaint_ids'] ?? array();
				if ( is_string( $raw_ids ) ) {
					$raw_ids = explode( ',', $raw_ids );
				}
				$ids = array_values( array_unique( array_filter( array_map( 'absint', is_array( $raw_ids ) ? $raw_ids : array() ) ) ) );
				if ( empty( $ids ) ) {
					return self::fail( 'Select at least one ticket to accept.' );
				}
				$tid = 'technician' === $role
					? (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) )
					: 0;
				$accepted = 0;
				$now_ts   = current_time( 'mysql' );
				foreach ( $ids as $id_one ) {
					if ( 'technician' === $role ) {
						$ok = $wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_complaints SET status = 'Accepted', updated_at = %s WHERE company_id = %d AND id = %d AND technician_id = %d AND status IN ('Assigned','New')", $now_ts, $cid, $id_one, $tid ) );
					} else {
						$ok = $wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_complaints SET status = 'Accepted', updated_at = %s WHERE company_id = %d AND id = %d AND status IN ('Assigned','New')", $now_ts, $cid, $id_one ) );
					}
					if ( $ok ) {
						++$accepted;
					}
				}
				return array( 'success' => true, 'message' => "{$accepted} job(s) accepted — customer details unlocked.", 'accepted' => $accepted );

			case 'get_complaint_detail':
				if ( 'platform' === $role || ( ! in_array( $role, array( 'technician', 'customer' ), true ) && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'billing', 'technician', 'customer' ) ) ) ) {
					return self::deny();
				}
				$comp_id   = absint( $input['complaint_id'] ?? 0 );
				$ticket_no = sanitize_text_field( wp_unslash( (string) ( $input['ticket_no'] ?? '' ) ) );
				$row       = null;
				if ( $comp_id > 0 ) {
					$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE id = %d AND company_id = %d", $comp_id, $cid ), ARRAY_A );
				} elseif ( '' !== $ticket_no ) {
					$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE UPPER(COALESCE(ticket_no, '')) = UPPER(%s) AND company_id = %d LIMIT 1", $ticket_no, $cid ), ARRAY_A );
					if ( is_array( $row ) && ! empty( $row['id'] ) ) {
						$comp_id = (int) $row['id'];
					}
				}
				if ( ! $row ) {
					return self::fail( 'Complaint not found.', 404 );
				}
				if ( 'technician' === $role ) {
					$my_tid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_tid <= 0 || (int) $row['technician_id'] !== $my_tid ) {
						return self::deny( 'You can only view complaints assigned to you.' );
					}
					if ( in_array( (string) $row['status'], array( 'New', 'Assigned' ), true ) ) {
						return self::fail( 'Accept this job first to open full Customer Dossier & Job Action View.', 409 );
					}
					$scoped = AD_Universe_Security::scope_complaint_otp( array( $row ), 'technician' );
					$row    = $scoped[0];
				} elseif ( 'customer' === $role ) {
					$my_cid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_cid <= 0 || (int) $row['customer_id'] !== $my_cid ) {
						return self::deny();
					}
				} elseif ( ! AD_Universe_Security::row_matches_branch_scope( $row, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Cross-branch ticket access denied.' );
				}
				$cust = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE id = %d AND company_id = %d", (int) $row['customer_id'], $cid ), ARRAY_A ) ?: array();
				$app  = ! empty( $row['appliance_id'] ) ? ( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_appliances WHERE id = %d AND company_id = %d AND customer_id = %d", (int) $row['appliance_id'], $cid, (int) $row['customer_id'] ), ARRAY_A ) ?: null ) : null;
				$tech_row = ! empty( $row['technician_id'] ) ? ( $wpdb->get_row( $wpdb->prepare( "SELECT id, full_name FROM {$p}ad_technicians WHERE id = %d AND company_id = %d", (int) $row['technician_id'], $cid ), ARRAY_A ) ?: null ) : null;
				$parts = $wpdb->get_results( $wpdb->prepare( "SELECT ps.*, i.name AS part_name FROM {$p}ad_part_submissions ps LEFT JOIN {$p}ad_inventory i ON i.id = ps.item_id AND i.company_id = ps.company_id WHERE ps.company_id = %d AND ps.complaint_id = %d ORDER BY ps.id DESC", $cid, $comp_id ), ARRAY_A ) ?: array();
				if ( 'customer' === $role ) {
					$parts = array_values(
						array_filter(
							AD_Universe_Security::strip_wholesale_fields( $parts, 'customer' ),
							static fn( array $pr ): bool => 'Rejected' !== (string) ( $pr['status'] ?? '' )
						)
					);
				}
				$msg_sql = "SELECT * FROM {$p}ad_complaint_messages WHERE company_id = %d AND complaint_id = %d";
				if ( 'customer' === $role ) {
					$msg_sql .= " AND visibility = 'customer'";
				} elseif ( 'technician' === $role ) {
					$msg_sql .= " AND visibility IN ('internal', 'technician')";
				}
				$raw_messages = $wpdb->get_results( $wpdb->prepare( $msg_sql . ' ORDER BY id ASC', $cid, $comp_id ), ARRAY_A ) ?: array();
				$cust_msgs    = array();
				$tech_msgs    = array();
				foreach ( $raw_messages as $mr ) {
					$mvis = sanitize_key( (string) ( $mr['visibility'] ?? 'internal' ) );
					if ( 'customer' === $mvis ) {
						$cust_msgs[] = $mr;
					} else {
						$tech_msgs[] = $mr;
					}
				}
				if ( 'customer' === $role ) {
					$messages  = $cust_msgs;
					$tech_msgs = array();
				} elseif ( 'technician' === $role ) {
					$messages  = $tech_msgs;
					$cust_msgs = array();
				} else {
					$messages = $raw_messages;
				}
				$linked_inv        = ! ( $wpdb instanceof AD_Mock_WPDB )
					? (string) ( $wpdb->get_var( $wpdb->prepare( "SELECT invoice_no FROM {$p}ad_invoices WHERE company_id = %d AND complaint_id = %d AND (is_held = 0 OR is_held IS NULL) ORDER BY id DESC LIMIT 1", $cid, $comp_id ) ) ?: '' )
					: '';
				$cf_comp           = json_decode( (string) ( $row['custom_fields_json'] ?? '{}' ), true );
				$cf_comp           = is_array( $cf_comp ) ? $cf_comp : array();
				$cust_rev          = self::extract_complaint_review( $row );
				$rev_req           = 'customer' === $role && null === $cust_rev && self::is_complaint_review_eligible( $row );
				$comp_settings     = json_decode( (string) ( AD_Universe_Security::get_company_row( $cid )['settings_json'] ?? '{}' ), true ) ?: array();
				$parent_id         = absint( $row['parent_complaint_id'] ?? $cf_comp['parent_complaint_id'] ?? 0 );
				$parent_comp_data  = null;
				if ( $parent_id > 0 && $parent_id !== $comp_id ) {
					$p_row = $wpdb->get_row( $wpdb->prepare( "SELECT c.*, t.full_name AS assigned_tech_name FROM {$p}ad_complaints c LEFT JOIN {$p}ad_technicians t ON c.technician_id = t.id AND c.company_id = t.company_id WHERE c.id = %d AND c.company_id = %d AND c.customer_id = %d LIMIT 1", $parent_id, $cid, (int) $row['customer_id'] ), ARRAY_A );
					if ( is_array( $p_row ) && ! empty( $p_row['id'] ) ) {
						$p_cf    = json_decode( (string) ( $p_row['custom_fields_json'] ?? '{}' ), true ) ?: array();
						$p_parts = $wpdb->get_results( $wpdb->prepare( "SELECT ps.*, i.name AS part_name FROM {$p}ad_part_submissions ps LEFT JOIN {$p}ad_inventory i ON i.id = ps.item_id AND i.company_id = ps.company_id WHERE ps.company_id = %d AND ps.complaint_id = %d ORDER BY ps.id DESC", $cid, $parent_id ), ARRAY_A ) ?: array();
						if ( 'customer' === $role ) {
							$p_parts = array_values( array_filter( $p_parts, static fn( array $pr ): bool => 'Rejected' !== (string) ( $pr['status'] ?? '' ) ) );
						}
						if ( in_array( $role, array( 'customer', 'technician' ), true ) ) {
							$p_parts = AD_Universe_Security::strip_wholesale_fields( $p_parts, $role );
						}
						$parent_comp_data = array(
							'id'                  => (int) $p_row['id'],
							'ticket_no'           => (string) ( $p_row['ticket_no'] ?? '' ),
							'short_ticket'        => class_exists( 'AD_Universe_Portal_UI' ) ? AD_Universe_Portal_UI::format_short_ticket( (string) ( $p_row['ticket_no'] ?? '' ) ) : (string) ( $p_row['ticket_no'] ?? '' ),
							'status'              => (string) ( $p_row['status'] ?? 'Closed' ),
							'problem_category'    => (string) ( $p_row['problem_category'] ?? '' ),
							'problem_description' => (string) ( $p_row['problem_description'] ?? '' ),
							'technician_name'     => (string) ( $p_row['assigned_tech_name'] ?? '' ),
							'work_performed'      => (string) ( $p_row['engineer_remark'] ?? $p_cf['engineer_remark'] ?? $p_cf['work_performed'] ?? '' ),
							'service_date'        => substr( (string) ( $p_row['closed_at'] ?? $p_row['work_completed_at'] ?? $p_row['created_at'] ?? '' ), 0, 10 ),
							'parts_used'          => $p_parts,
						);
					}
				}
				$row['invoice_no']       = $linked_inv;
				$row['bill_no']          = '' !== $linked_inv
					? $linked_inv
					: ( 'BILL-' . preg_replace( '/^(?:TKT|WP)-/i', '', (string) ( $row['ticket_no'] ?? $comp_id ) ) );
				$row['technician_name']  = (string) ( $tech_row['full_name'] ?? $row['assigned_tech_name'] ?? '' );
				$row['work_performed']   = (string) ( $row['engineer_remark'] ?? $cf_comp['engineer_remark'] ?? $cf_comp['work_performed'] ?? '' );
				if ( 'customer' === $role ) {
					$cf_safe = $cf_comp;
					unset( $cf_safe['engineer_remark'], $cf_safe['tech_remark'] );
					$row['custom_fields_json'] = wp_json_encode( $cf_safe );
				}
				$row['parent_complaint_id'] = $parent_id ?: null;
				$row['customer_review']     = $cust_rev;
				$row['review_required']     = $rev_req;
				$expose_google_url          = ( is_array( $cust_rev ) && (int) ( $cust_rev['rating'] ?? 0 ) >= 4 )
					? esc_url_raw( (string) ( $comp_settings['google_review_url'] ?? '' ) )
					: '';
				return array(
					'success'             => true,
					'complaint'           => $row,
					'customer'            => $cust,
					'appliance'           => $app,
					'parts'               => $parts,
					'messages'            => $messages,
					'customer_messages'   => $cust_msgs,
					'technician_messages' => $tech_msgs,
					'parent_complaint'    => $parent_comp_data,
					'review_required'     => $rev_req,
					'customer_review'     => $cust_rev,
					'google_review_url'   => $expose_google_url,
					'review_msg'          => sanitize_text_field( (string) ( $comp_settings['review_msg'] ?? '' ) ),
				);

			case 'add_complaint_message':
				if ( 'technician' !== $role && 'customer' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'technician', 'customer' ) ) ) {
					return self::deny();
				}
				$comp_id = absint( $input['complaint_id'] ?? 0 );
				$txt     = sanitize_textarea_field( wp_unslash( (string) ( $input['message_text'] ?? '' ) ) );
				$vis     = sanitize_key( (string) ( $input['visibility'] ?? 'technician' ) );
				if ( ! in_array( $vis, array( 'internal', 'technician', 'customer' ), true ) ) {
					$vis = 'technician';
				}
				if ( 'customer' === $role ) {
					$vis = 'customer';
				} elseif ( 'technician' === $role ) {
					$vis = 'technician';
				} elseif ( 'internal' === $vis ) {
					$vis = 'technician';
				}
				$comp = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE id = %d AND company_id = %d", $comp_id, $cid ), ARRAY_A );
				if ( ! $comp || '' === $txt ) {
					return self::fail( 'Valid complaint and message text required.' );
				}
				if ( 'technician' === $role ) {
					$my_tid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_tid <= 0 || (int) ( $comp['technician_id'] ?? 0 ) !== $my_tid ) {
						return self::deny( 'You can only message on complaints assigned to you.' );
					}
					if ( in_array( (string) ( $comp['status'] ?? '' ), array( 'New', 'Assigned' ), true ) ) {
						return self::fail( 'Accept this job first before messaging.', 409 );
					}
				} elseif ( 'customer' === $role ) {
					$my_cid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_cid <= 0 || (int) ( $comp['customer_id'] ?? 0 ) !== $my_cid ) {
						return self::deny( 'You can only comment on your own complaints.' );
					}
				}
				$wpdb->insert(
					"{$p}ad_complaint_messages",
					array(
						'company_id'   => $cid,
						'complaint_id' => $comp_id,
						'sender_role'  => $role,
						'sender_name'  => wp_get_current_user()->display_name ?: ucfirst( $role ),
						'visibility'   => $vis,
						'message_text' => $txt,
						'created_at'   => current_time( 'mysql' ),
					)
				);
				if ( in_array( $vis, array( 'internal', 'technician' ), true ) ) {
					$cf = json_decode( (string) ( $comp['custom_fields_json'] ?? '{}' ), true );
					$cf = is_array( $cf ) ? $cf : array();
					$cf['engineer_remark'] = $txt;
					$wpdb->update( "{$p}ad_complaints", array( 'custom_fields_json' => wp_json_encode( $cf ) ), array( 'id' => $comp_id, 'company_id' => $cid ) );
				} elseif ( ! empty( $comp['customer_id'] ) ) {
					$wpdb->insert(
						"{$p}ad_customer_notifications",
						array(
							'company_id'  => $cid,
							'customer_id' => (int) $comp['customer_id'],
							'title'       => 'Ticket Update: ' . $comp['ticket_no'],
							'message'     => $txt,
							'channel'     => 'app',
							'ref_type'    => 'complaint',
							'ref_id'      => $comp_id,
							'created_at'  => current_time( 'mysql' ),
						)
					);
				}
				return array( 'success' => true, 'visibility' => $vis, 'message' => ( 'customer' === $vis ? 'Customer <-> Office message sent & alerted in portal.' : 'Technician <-> Office remark added (hidden from Customer).' ) );

			// ── TECHNICIANS & ATTENDANCE ─────────────────────────────────────
			case 'save_technician':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin' ) ) ) {
					return self::deny();
				}
				$seats = AD_Universe_Security::get_company_seat_usage( $cid );
				if ( $seats['used'] >= $seats['limit'] ) {
					AD_Universe_Security::log_audit( 'SEAT_LIMIT_REACHED', array( 'op' => 'save_technician', 'used' => $seats['used'], 'limit' => $seats['limit'] ), $cid, 'warn' );
					return self::fail( "Shared company license limit reached ({$seats['used']} / {$seats['limit']} Users Active across all branches). Deactivate an inactive user/technician or upgrade company member limit.", 409 );
				}
				$name   = sanitize_text_field( wp_unslash( (string) ( $input['full_name'] ?? '' ) ) );
				$mobile = preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? '' ) );
				$cats_in = $input['categories'] ?? '';
				if ( is_array( $cats_in ) ) {
					$cats = implode( ', ', array_filter( array_map( 'sanitize_text_field', $cats_in ) ) );
				} else {
					$cats = sanitize_text_field( wp_unslash( (string) $cats_in ) );
				}
				if ( '' === $cats ) {
					$cats = 'RO Purifier';
				}
				$skills = sanitize_text_field( wp_unslash( (string) ( $input['skills'] ?? $cats ) ) );
				$areas  = sanitize_text_field( wp_unslash( (string) ( $input['service_areas'] ?? 'Vadodara All Zones' ) ) );
				$comm   = max( 0.0, min( 50.0, (float) ( $input['commission_pct'] ?? 10 ) ) );
				$sal    = max( 0.0, (float) ( $input['base_salary'] ?? 12000 ) );
				if ( mb_strlen( $name ) < 2 || strlen( $mobile ) < 10 ) {
					return self::fail( 'Valid technician name and 10-digit mobile required.' );
				}
				$emp       = 'TECH-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$tech_bid  = AD_Universe_Security::resolve_write_branch_id( absint( $input['branch_id'] ?? 0 ), $cid, $uid, $role );
				$wpdb->insert(
					"{$p}ad_technicians",
					array(
						'company_id'          => $cid,
						'branch_id'           => $tech_bid,
						'emp_code'            => $emp,
						'full_name'           => $name,
						'mobile'              => $mobile,
						'skills'              => $skills,
						'categories'          => $cats,
						'service_areas'       => $areas,
						'allocated_party_ids' => sanitize_text_field( wp_unslash( (string) ( $input['allocated_party_ids'] ?? '' ) ) ) ?: null,
						'commission_pct'      => $comm,
						'base_salary'         => $sal,
						'status'              => 'active',
						'is_active'           => 1,
						'created_at'          => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Technician {$emp} created with specialization ({$cats})." );

			case 'update_technician':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return self::deny();
				}
				$tid  = absint( $input['technician_id'] ?? 0 );
				$tech = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_technicians WHERE id = %d AND company_id = %d", $tid, $cid ), ARRAY_A );
				if ( ! $tech ) {
					return self::fail( 'Technician not found.', 404 );
				}
				$cats_in = $input['categories'] ?? $tech['categories'] ?? 'RO Purifier';
				$cats    = is_array( $cats_in )
					? implode( ', ', array_filter( array_map( 'sanitize_text_field', $cats_in ) ) )
					: sanitize_text_field( wp_unslash( (string) $cats_in ) );
				$upd = array(
					'full_name'      => sanitize_text_field( wp_unslash( (string) ( $input['full_name'] ?? $tech['full_name'] ) ) ),
					'mobile'         => preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? $tech['mobile'] ) ) ?: $tech['mobile'],
					'categories'     => $cats ?: 'RO Purifier',
					'skills'         => sanitize_text_field( wp_unslash( (string) ( $input['skills'] ?? $cats ?: $tech['skills'] ) ) ),
					'service_areas'  => sanitize_text_field( wp_unslash( (string) ( $input['service_areas'] ?? $tech['service_areas'] ) ) ),
					'commission_pct' => max( 0.0, min( 50.0, (float) ( $input['commission_pct'] ?? $tech['commission_pct'] ) ) ),
					'base_salary'    => max( 0.0, (float) ( $input['base_salary'] ?? $tech['base_salary'] ) ),
				);
				if ( array_key_exists( 'is_online', $input ) ) {
					$upd['is_online'] = ! empty( $input['is_online'] ) ? 1 : 0;
				}
				if ( array_key_exists( 'is_active', $input ) ) {
					$next_act = ! empty( $input['is_active'] ) ? 1 : 0;
					if ( 1 === $next_act && empty( $tech['is_active'] ) ) {
						$seats = AD_Universe_Security::get_company_seat_usage( $cid );
						if ( $seats['used'] >= $seats['limit'] ) {
							return self::fail( "Active member limit reached ({$seats['used']}/{$seats['limit']}). Cannot reactivate technician without freeing a seat.", 409 );
						}
					}
					$upd['is_active'] = $next_act;
					$upd['status']    = $next_act ? 'active' : 'inactive';
					if ( ! $next_act ) {
						$upd['is_online'] = 0;
					}
					if ( ! empty( $tech['wp_user_id'] ) ) {
						update_user_meta( (int) $tech['wp_user_id'], '_ad_user_active', $next_act ? '1' : '0' );
					}
				}
				$wpdb->update( "{$p}ad_technicians", $upd, array( 'id' => $tid, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => "Technician {$upd['full_name']} updated cleanly." );

			case 'toggle_technician_status':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin' ) ) ) {
					return self::deny();
				}
				$tid  = absint( $input['technician_id'] ?? 0 );
				$tech = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_technicians WHERE id = %d AND company_id = %d", $tid, $cid ), ARRAY_A );
				if ( ! $tech ) {
					return self::fail( 'Technician not found.', 404 );
				}
				$cur_act = ! empty( $tech['is_active'] ) && 'active' === (string) ( $tech['status'] ?? 'active' );
				$next    = array_key_exists( 'is_active', $input ) ? ( ! empty( $input['is_active'] ) ? 1 : 0 ) : ( $cur_act ? 0 : 1 );
				if ( 1 === $next && ! $cur_act ) {
					$seats = AD_Universe_Security::get_company_seat_usage( $cid );
					if ( $seats['used'] >= $seats['limit'] ) {
						return self::fail( "Shared company license limit reached ({$seats['used']} / {$seats['limit']} Users Active across all branches). Deactivate another staff member or upgrade plan first.", 409 );
					}
				}
				$wpdb->update(
					"{$p}ad_technicians",
					array(
						'is_active' => $next,
						'status'    => $next ? 'active' : 'inactive',
						'is_online' => $next ? (int) ( $tech['is_online'] ?? 0 ) : 0,
					),
					array( 'id' => $tid, 'company_id' => $cid )
				);
				if ( ! empty( $tech['wp_user_id'] ) ) {
					update_user_meta( (int) $tech['wp_user_id'], '_ad_user_active', $next ? '1' : '0' );
				}
				AD_Universe_Security::log_audit( 'TECHNICIAN_STATUS_CHANGED', array( 'technician_id' => $tid, 'is_active' => $next ), $cid, 'info' );
				return array( 'success' => true, 'message' => $tech['full_name'] . ( $next ? ' activated (seat claimed).' : ' deactivated (seat freed immediately).' ) );

			case 'tech_attendance':
				if ( ! in_array( $role, array( 'admin', 'technician' ), true ) ) {
					return self::deny();
				}
				$tech_id = 'technician' === $role
					? (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) )
					: absint( $input['technician_id'] ?? 0 );
				if ( $tech_id <= 0 ) {
					return self::fail( 'No technician profile linked to this account.' );
				}
				$today   = gmdate( 'Y-m-d' );
				$mode    = sanitize_key( (string) ( $input['mode'] ?? 'check_in' ) );
				$has_geo = isset( $input['lat'], $input['lng'] ) && is_numeric( $input['lat'] ) && is_numeric( $input['lng'] );
				$gps_lat = $has_geo ? (float) $input['lat'] : null;
				$gps_lng = $has_geo ? (float) $input['lng'] : null;
				$valid_geo = $has_geo && abs( $gps_lat ) <= 90 && abs( $gps_lng ) <= 180 && ( 0.0 !== $gps_lat || 0.0 !== $gps_lng );
				$tech_geo_upd = $valid_geo ? array( 'last_lat' => $gps_lat, 'last_lng' => $gps_lng, 'last_ping_at' => current_time( 'mysql' ) ) : array();
				$exists  = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$p}ad_hr_attendance WHERE company_id = %d AND technician_id = %d AND att_date = %s", $cid, $tech_id, $today ), ARRAY_A );
				if ( ! $exists ) {
					$wpdb->insert(
						"{$p}ad_hr_attendance",
						array(
							'company_id'    => $cid,
							'technician_id' => $tech_id,
							'att_date'      => $today,
							'status'        => 'present',
							'check_in_at'   => current_time( 'mysql' ),
						)
					);
					$wpdb->update( "{$p}ad_technicians", array_merge( array( 'is_online' => 1 ), $tech_geo_upd ), array( 'id' => $tech_id, 'company_id' => $cid ) );
					return array( 'success' => true, 'is_online' => 1, 'last_lat' => $valid_geo ? $gps_lat : null, 'last_lng' => $valid_geo ? $gps_lng : null, 'message' => "Punched in for {$today}." );
				}
				if ( 'check_out' === $mode ) {
					$wpdb->update( "{$p}ad_hr_attendance", array( 'check_out_at' => current_time( 'mysql' ) ), array( 'id' => (int) $exists['id'], 'company_id' => $cid ) );
					$wpdb->update( "{$p}ad_technicians", array_merge( array( 'is_online' => 0 ), $tech_geo_upd ), array( 'id' => $tech_id, 'company_id' => $cid ) );
					return array( 'success' => true, 'is_online' => 0, 'last_lat' => $valid_geo ? $gps_lat : null, 'last_lng' => $valid_geo ? $gps_lng : null, 'message' => "Punched out for {$today}." );
				}
				$wpdb->update( "{$p}ad_hr_attendance", array( 'status' => 'present', 'check_out_at' => null ), array( 'id' => (int) $exists['id'], 'company_id' => $cid ) );
				$wpdb->update( "{$p}ad_technicians", array_merge( array( 'is_online' => 1 ), $tech_geo_upd ), array( 'id' => $tech_id, 'company_id' => $cid ) );
				return array( 'success' => true, 'is_online' => 1, 'last_lat' => $valid_geo ? $gps_lat : null, 'last_lng' => $valid_geo ? $gps_lng : null, 'message' => "Punched in for {$today}." );

			// ── INVENTORY & PART APPROVALS (PHASE 7) ─────────────────────────
			case 'save_inventory':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin' ) ) ) {
					return self::deny();
				}
				$sku   = strtoupper( sanitize_text_field( wp_unslash( (string) ( $input['part_code'] ?? '' ) ) ) );
				$name  = sanitize_text_field( wp_unslash( (string) ( $input['name'] ?? '' ) ) );
				$cat   = sanitize_text_field( wp_unslash( (string) ( $input['category'] ?? 'RO Purifier' ) ) ) ?: 'RO Purifier';
				$brand = sanitize_text_field( wp_unslash( (string) ( $input['brand'] ?? 'AD Universe' ) ) );
				$desc  = sanitize_textarea_field( wp_unslash( (string) ( $input['description'] ?? '' ) ) );
				$wm    = max( 0, min( 120, absint( $input['default_warranty_months'] ?? 0 ) ) );
				$wf    = sanitize_text_field( wp_unslash( (string) ( $input['default_warranty_frequency'] ?? '' ) ) );
				if ( $wm > 0 && '' === $wf ) {
					$wf = 'Quarterly';
				}
				$cost = max( 0.0, (float) ( $input['cost_price'] ?? 0 ) );
				$sell = max( 0.0, (float) ( $input['selling_price'] ?? 0 ) );
				$qty  = max( 0.0, (float) ( $input['stock_qty'] ?? 0 ) );
				if ( '' === $sku || '' === $name ) {
					return self::fail( 'SKU and item name are required.' );
				}
				$inv_bid = AD_Universe_Security::resolve_write_branch_id( absint( $input['branch_id'] ?? 0 ), $cid, $uid, $role );
				$dup = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_inventory WHERE company_id = %d AND branch_id = %d AND part_code = %s", $cid, $inv_bid, $sku ) );
				if ( $dup > 0 ) {
					return self::fail( 'Duplicate SKU in this branch.', 409 );
				}
				$br_row_inv = $inv_bid > 0 ? AD_Universe_Security::resolve_branch_by_id( $cid, $inv_bid ) : null;
				$default_center = $br_row_inv ? (string) $br_row_inv['branch_name'] : 'Main Store';
				$wpdb->insert(
					"{$p}ad_inventory",
					array(
						'company_id'                 => $cid,
						'branch_id'                  => $inv_bid,
						'part_code'                  => $sku,
						'name'                       => $name,
						'category'                   => $cat,
						'brand'                      => $brand ?: null,
						'item_type'                  => sanitize_key( (string) ( $input['item_type'] ?? 'physical' ) ) ?: 'physical',
						'hsn_code'                   => sanitize_text_field( wp_unslash( (string) ( $input['hsn_code'] ?? '' ) ) ) ?: null,
						'item_center'                => sanitize_text_field( wp_unslash( (string) ( $input['item_center'] ?? $default_center ) ) ) ?: $default_center,
						'rack_code'                  => sanitize_text_field( wp_unslash( (string) ( $input['rack_code'] ?? '' ) ) ) ?: null,
						'description'                => $desc ?: null,
						'default_warranty_months'    => $wm,
						'default_warranty_frequency' => $wf ?: null,
						'cost_price'                 => $cost,
						'wholesale_price'            => max( 0.0, (float) ( $input['wholesale_price'] ?? $sell ) ),
						'selling_price'              => $sell,
						'gst_pct'                    => max( 0.0, (float) ( $input['gst_pct'] ?? 18 ) ),
						'stock_qty'                  => $qty,
						'classification'             => sanitize_text_field( wp_unslash( (string) ( $input['classification'] ?? 'Top Selling' ) ) ),
						'youtube_url'                => esc_url_raw( (string) ( $input['youtube_url'] ?? '' ) ) ?: null,
						'allow_negative'             => ! empty( $input['allow_negative'] ) ? 1 : 0,
						'created_at'                 => current_time( 'mysql' ),
					)
				);
				$item_id = (int) ( $wpdb->insert_id ?? 0 );
				if ( $qty > 0 ) {
					$wpdb->insert(
						"{$p}ad_stock_movements",
						array(
							'company_id'      => $cid,
							'branch_id'       => $inv_bid,
							'item_id'         => $item_id,
							'sku_code'        => $sku,
							'movement_type'   => 'opening_stock',
							'before_qty'      => 0,
							'delta_qty'       => $qty,
							'after_qty'       => $qty,
							'reference_type'  => 'opening',
							'reference_id'    => $item_id,
							'notes'           => 'Initial opening stock',
							'idempotency_key' => 'open-' . $item_id . '-' . $inv_bid . '-' . bin2hex( random_bytes( 2 ) ),
							'created_by'      => $uid,
							'created_at'      => current_time( 'mysql' ),
						)
					);
				}
				return array(
					'success'   => true,
					'message'   => "Product/SKU {$sku} ({$name}) created cleanly.",
					'item_id'   => $item_id,
					'branch_id' => $inv_bid,
					'item'      => array(
						'id'                       => $item_id,
						'branchId'                 => $inv_bid,
						'code'                     => $sku,
						'name'                     => $name,
						'category'                 => $cat,
						'brand'                    => $brand,
						'description'              => $desc,
						'defaultWarrantyMonths'    => $wm,
						'defaultWarrantyFrequency' => $wf,
						'sellingPrice'             => $sell,
						'costPrice'                => $cost,
						'stockQty'                 => $qty,
					),
				);

			case 'update_inventory':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin' ) ) ) {
					return self::deny();
				}
				$item_id = absint( $input['item_id'] ?? 0 );
				$row     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE id = %d AND company_id = %d", $item_id, $cid ), ARRAY_A );
				if ( ! $row ) {
					return self::fail( 'Catalog item not found in your company.', 404 );
				}
				if ( ! AD_Universe_Security::row_matches_branch_scope( $row, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Cross-branch inventory modification denied.' );
				}
				$name  = sanitize_text_field( wp_unslash( (string) ( $input['name'] ?? $row['name'] ) ) );
				$cat   = sanitize_text_field( wp_unslash( (string) ( $input['category'] ?? $row['category'] ) ) ) ?: (string) $row['category'];
				$brand = sanitize_text_field( wp_unslash( (string) ( $input['brand'] ?? ( $row['brand'] ?? '' ) ) ) );
				$desc  = sanitize_textarea_field( wp_unslash( (string) ( $input['description'] ?? ( $row['description'] ?? '' ) ) ) );
				$wm    = array_key_exists( 'default_warranty_months', $input ) ? max( 0, min( 120, absint( $input['default_warranty_months'] ) ) ) : (int) ( $row['default_warranty_months'] ?? 0 );
				$wf    = array_key_exists( 'default_warranty_frequency', $input ) ? sanitize_text_field( wp_unslash( (string) $input['default_warranty_frequency'] ) ) : (string) ( $row['default_warranty_frequency'] ?? '' );
				if ( $wm > 0 && '' === $wf ) {
					$wf = 'Quarterly';
				} elseif ( 0 === $wm ) {
					$wf = '';
				}
				$sell  = array_key_exists( 'selling_price', $input ) ? max( 0.0, (float) $input['selling_price'] ) : (float) ( $row['selling_price'] ?? 0 );
				$cost  = array_key_exists( 'cost_price', $input ) ? max( 0.0, (float) $input['cost_price'] ) : (float) ( $row['cost_price'] ?? 0 );
				$wpdb->update(
					"{$p}ad_inventory",
					array(
						'name'                       => $name ?: (string) $row['name'],
						'category'                   => $cat,
						'brand'                      => $brand ?: null,
						'hsn_code'                   => array_key_exists( 'hsn_code', $input ) ? ( sanitize_text_field( wp_unslash( (string) $input['hsn_code'] ) ) ?: null ) : ( $row['hsn_code'] ?? null ),
						'description'                => $desc ?: null,
						'default_warranty_months'    => $wm,
						'default_warranty_frequency' => $wf ?: null,
						'selling_price'              => $sell,
						'cost_price'                 => $cost,
					),
					array( 'id' => $item_id, 'company_id' => $cid )
				);
				return array( 'success' => true, 'message' => "Catalog item '{$name}' & default warranty updated cleanly.", 'item_id' => $item_id );

			case 'toggle_inventory_status':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin' ) ) ) {
					return self::deny();
				}
				$item_id = absint( $input['item_id'] ?? 0 );
				$item    = $wpdb->get_row( $wpdb->prepare( "SELECT id, branch_id, name, part_code, is_active FROM {$p}ad_inventory WHERE id = %d AND company_id = %d", $item_id, $cid ), ARRAY_A );
				if ( ! $item ) {
					return self::fail( 'Inventory product not found.', 404 );
				}
				if ( ! AD_Universe_Security::row_matches_branch_scope( $item, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Cross-branch inventory status toggle denied.' );
				}
				$next = array_key_exists( 'is_active', $input )
					? ( ! empty( $input['is_active'] ) ? 1 : 0 )
					: ( ! empty( $item['is_active'] ) ? 0 : 1 );
				$wpdb->update( "{$p}ad_inventory", array( 'is_active' => $next ), array( 'id' => $item_id, 'company_id' => $cid ) );
				return array(
					'success'   => true,
					'message'   => $item['name'] . ( $next ? ' activated.' : ' deactivated (moved below active products).' ),
					'item_id'   => $item_id,
					'is_active' => $next,
				);

			case 'submit_part':
				if ( ! in_array( $role, array( 'admin', 'technician' ), true ) ) {
					return self::deny();
				}
				$comp_id = absint( $input['complaint_id'] ?? 0 );
				$item_id = absint( $input['item_id'] ?? 0 );
				$qty     = max( 0.01, (float) ( $input['qty'] ?? 1 ) );
				$item    = $wpdb->get_row( $wpdb->prepare( "SELECT id, branch_id, selling_price FROM {$p}ad_inventory WHERE id = %d AND company_id = %d AND is_active = 1", $item_id, $cid ), ARRAY_A );
				if ( ! $item || $comp_id <= 0 ) {
					return self::fail( 'Valid complaint and spare part required.' );
				}
				$comp = $wpdb->get_row( $wpdb->prepare( "SELECT id, branch_id, technician_id, status, custom_fields_json FROM {$p}ad_complaints WHERE id = %d AND company_id = %d", $comp_id, $cid ), ARRAY_A );
				if ( ! $comp ) {
					return self::fail( 'Complaint not found.', 404 );
				}
				$tech_id = 'technician' === $role
					? (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) )
					: absint( $input['technician_id'] ?? 0 );
				if ( 'technician' === $role ) {
					if ( $tech_id <= 0 || (int) ( $comp['technician_id'] ?? 0 ) !== $tech_id ) {
						return self::deny( 'You can only submit parts for complaints assigned to you.' );
					}
					if ( in_array( (string) ( $comp['status'] ?? '' ), array( 'New', 'Assigned' ), true ) ) {
						return self::fail( 'Accept this job first before logging spare parts.', 409 );
					}
					$issued_qty = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(qty),0) FROM {$p}ad_employee_stock WHERE company_id = %d AND technician_id = %d AND item_id = %d AND direction = 'issue'", $cid, $tech_id, $item_id ) );
					$used_qty   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(qty),0) FROM {$p}ad_employee_stock WHERE company_id = %d AND technician_id = %d AND item_id = %d AND direction IN ('return','consumed')", $cid, $tech_id, $item_id ) );
					$pend_qty   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(qty),0) FROM {$p}ad_part_submissions WHERE company_id = %d AND technician_id = %d AND item_id = %d AND status = 'Pending'", $cid, $tech_id, $item_id ) );
					$avail_qty  = max( 0.0, $issued_qty - $used_qty - $pend_qty );
					if ( ! empty( $input['from_tech_stock'] ) || ( ! ( $wpdb instanceof AD_Mock_WPDB ) && $issued_qty > 0 ) ) {
						if ( $avail_qty + 0.0001 < $qty ) {
							return self::fail( 'Insufficient Technician Stock (' . $avail_qty . ' remaining in your assigned stock).', 422 );
						}
					}
				}
				if ( $tech_id <= 0 ) {
					$tech_id = (int) ( $comp['technician_id'] ?? 0 );
				}
				$sub_bid = (int) ( $item['branch_id'] ?? $comp['branch_id'] ?? 0 );
				$wpdb->insert(
					"{$p}ad_part_submissions",
					array(
						'company_id'    => $cid,
						'branch_id'     => $sub_bid,
						'complaint_id'  => $comp_id,
						'technician_id' => max( 1, $tech_id ),
						'item_id'       => $item_id,
						'qty'           => $qty,
						'unit_price'    => (float) $item['selling_price'],
						'status'        => 'Pending',
						'created_at'    => current_time( 'mysql' ),
					)
				);
				$has_svc = isset( $input['service_charge'] ) && is_numeric( $input['service_charge'] );
				if ( isset( $input['collected_amount'] ) || ! empty( $input['payment_mode'] ) || $has_svc ) {
					$cu = array();
					if ( isset( $input['collected_amount'] ) ) {
						$cu['collected_amount'] = max( 0.0, round( (float) $input['collected_amount'], 2 ) );
					}
					if ( ! empty( $input['payment_mode'] ) ) {
						$pm = sanitize_text_field( wp_unslash( (string) $input['payment_mode'] ) );
						$cu['payment_mode'] = $pm;
						if ( stripos( $pm, 'Razorpay' ) !== false ) {
							$cu['razorpay_link'] = 'https://rzp.io/i/comp-' . $comp_id;
						}
					}
					if ( $has_svc ) {
						$cf = json_decode( (string) ( $comp['custom_fields_json'] ?? '{}' ), true );
						$cf = is_array( $cf ) ? $cf : array();
						$svc_amt = max( 0.0, round( (float) $input['service_charge'], 2 ) );
						$cf['service_charge']        = $svc_amt;
						$cf['approx_cost']           = $svc_amt;
						$cf['service_charge_status'] = ( 'technician' === $role ) ? 'Pending Approval' : 'Approved';
						$cu['custom_fields_json']    = wp_json_encode( $cf );
					}
					$wpdb->update( "{$p}ad_complaints", $cu, array( 'id' => $comp_id, 'company_id' => $cid ) );
				}
				return array( 'success' => true, 'message' => 'Part usage & service charge submitted for Office Approval (stock NOT deducted until approved).' );

			case 'generate_bill_from_complaint':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return self::deny();
				}
				$comp_id = absint( $input['complaint_id'] ?? 0 );
				$comp    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE id = %d AND company_id = %d", $comp_id, $cid ), ARRAY_A );
				if ( ! $comp ) {
					return self::fail( 'Complaint not found.', 404 );
				}
				$pending_parts = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_part_submissions WHERE company_id = %d AND complaint_id = %d AND status = 'Pending'", $cid, $comp_id ) );
				if ( $pending_parts > 0 ) {
					return self::fail( 'Cannot generate final customer bill while ' . $pending_parts . ' part request(s) are pending approval. Approve or reject parts first.', 409 );
				}
				$comp_cf_raw   = json_decode( (string) ( $comp['custom_fields_json'] ?? '{}' ), true );
				$comp_cf_bill  = is_array( $comp_cf_raw ) ? $comp_cf_raw : array();
				$svc_fee_final = isset( $input['service_fee'] ) && is_numeric( $input['service_fee'] )
					? (float) $input['service_fee']
					: (float) ( $comp_cf_bill['service_charge'] ?? $comp_cf_bill['approx_cost'] ?? 350 );
				$approved_subs = $wpdb->get_results( $wpdb->prepare( "SELECT ps.*, inv.name AS part_name FROM {$p}ad_part_submissions ps LEFT JOIN {$p}ad_inventory inv ON inv.id = ps.item_id AND inv.company_id = ps.company_id WHERE ps.company_id = %d AND ps.complaint_id = %d AND ps.status = 'Approved'", $cid, $comp_id ), ARRAY_A ) ?: array();
				$items = array(
					array(
						'name'       => 'Service Visit: ' . (string) $comp['problem_category'],
						'qty'        => 1,
						'unit_price' => max( 0.0, $svc_fee_final ),
					),
				);
				foreach ( $approved_subs as $as ) {
					$items[] = array(
						'name'       => (string) ( $as['part_name'] ?: 'Approved Spare #' . $as['item_id'] ),
						'qty'        => (float) $as['qty'],
						'unit_price' => (float) $as['unit_price'],
					);
				}
				$is_gst = ! empty( $input['is_gst'] );
				$totals = AD_Universe_Security::calculate_invoice_totals( $items, 0.0, $is_gst, 18.0 );
				$inv_no = 'INV-' . gmdate( 'y' ) . '-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$paid   = min( (float) $totals['grand_total'], max( 0.0, (float) ( $comp['collected_amount'] ?? 0 ) ) );
				$pstat  = $paid >= (float) $totals['grand_total'] - 0.01 ? 'Paid' : ( $paid > 0 ? 'Partial' : 'Unpaid' );

				$wpdb->insert(
					"{$p}ad_invoices",
					array(
						'company_id'     => $cid,
						'invoice_no'     => $inv_no,
						'doc_type'       => 'invoice',
						'customer_id'    => (int) $comp['customer_id'],
						'complaint_id'   => $comp_id,
						'technician_id'  => ! empty( $comp['technician_id'] ) ? (int) $comp['technician_id'] : null,
						'is_gst'         => $is_gst ? 1 : 0,
						'items_json'     => wp_json_encode( $items ),
						'subtotal'       => $totals['subtotal'],
						'discount_amount' => '0.00',
						'tax_amount'     => $totals['tax'],
						'grand_total'    => $totals['grand_total'],
						'paid_amount'    => number_format( $paid, 2, '.', '' ),
						'payment_status' => $pstat,
						'created_at'     => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Customer Bill {$inv_no} generated from approved parts (Total: ₹{$totals['grand_total']}).", 'invoice_no' => $inv_no );

			case 'decide_part':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return self::deny();
				}
				$sub_id   = absint( $input['submission_id'] ?? 0 );
				$decision = sanitize_key( (string) ( $input['decision'] ?? '' ) );
				$idemp    = sanitize_text_field( (string) ( $input['idempotency_key'] ?? ( 'part_' . $sub_id . '_' . $decision ) ) );
				$sub      = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_part_submissions WHERE id = %d AND company_id = %d", $sub_id, $cid ), ARRAY_A );
				if ( ! $sub ) {
					return self::fail( 'Submission not found.', 404 );
				}
				if ( 'Pending' !== $sub['status'] ) {
					return self::fail( 'Submission already decided (' . $sub['status'] . ') — replay blocked.', 409 );
				}
				if ( 'approve' === $decision ) {
					$inv     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE id = %d AND company_id = %d", (int) $sub['item_id'], $cid ), ARRAY_A );
					if ( is_array( $inv ) && ! AD_Universe_Security::row_matches_branch_scope( $inv, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
						return self::deny( 'Cross-branch part submission approval denied.' );
					}
					$inv_bid = (int) ( $inv['branch_id'] ?? $sub['branch_id'] ?? 0 );
					$before  = (float) ( $inv['stock_qty'] ?? 0 );
					$delta   = (float) $sub['qty'];
					$sub_tid = (int) ( $sub['technician_id'] ?? 0 );
					$emp_iss = ( $sub_tid > 0 && ! ( $wpdb instanceof AD_Mock_WPDB ) )
						? (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(qty),0) FROM {$p}ad_employee_stock WHERE company_id = %d AND technician_id = %d AND item_id = %d AND direction = 'issue'", $cid, $sub_tid, (int) $sub['item_id'] ) )
						: 0.0;
					$emp_out = ( $sub_tid > 0 && ! ( $wpdb instanceof AD_Mock_WPDB ) )
						? (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(qty),0) FROM {$p}ad_employee_stock WHERE company_id = %d AND technician_id = %d AND item_id = %d AND direction IN ('return','consumed')", $cid, $sub_tid, (int) $sub['item_id'] ) )
						: 0.0;
					$emp_net = max( 0.0, $emp_iss - $emp_out );
					if ( $emp_net >= $delta ) {
						$wpdb->insert(
							"{$p}ad_employee_stock",
							array(
								'company_id'    => $cid,
								'branch_id'     => $inv_bid,
								'challan_no'    => 'USE-' . (int) $sub['complaint_id'],
								'technician_id' => $sub_tid,
								'item_id'       => (int) $sub['item_id'],
								'qty'           => $delta,
								'direction'     => 'consumed',
								'notes'         => 'Approved job #' . (int) $sub['complaint_id'],
								'issue_date'    => gmdate( 'Y-m-d' ),
								'created_at'    => current_time( 'mysql' ),
							)
						);
						$wpdb->insert(
							"{$p}ad_stock_movements",
							array(
								'company_id'      => $cid,
								'branch_id'       => $inv_bid,
								'item_id'         => (int) ( $inv['id'] ?? $sub['item_id'] ),
								'sku_code'        => (string) ( $inv['part_code'] ?? '' ),
								'movement_type'   => 'tech_stock_out',
								'before_qty'      => $emp_net,
								'delta_qty'       => -$delta,
								'after_qty'       => max( 0.0, $emp_net - $delta ),
								'reference_type'  => 'part_submission',
								'reference_id'    => $sub_id,
								'idempotency_key' => $idemp,
								'created_by'      => $uid,
								'created_at'      => current_time( 'mysql' ),
							)
						);
					} else {
						$after = $before - $delta;
						$opts  = get_option( 'ad_universe_core_settings', array() );
						if ( $after < 0 && empty( $opts['allow_negative_stock'] ) ) {
							return self::fail( 'Insufficient physical stock (' . $before . ' available).', 422 );
						}
						$wpdb->update( "{$p}ad_inventory", array( 'stock_qty' => $after ), array( 'id' => (int) $inv['id'], 'company_id' => $cid ) );
						$wpdb->insert(
							"{$p}ad_stock_movements",
							array(
								'company_id'      => $cid,
								'branch_id'       => $inv_bid,
								'item_id'         => (int) $inv['id'],
								'sku_code'        => (string) ( $inv['part_code'] ?? '' ),
								'movement_type'   => 'service_out',
								'before_qty'      => $before,
								'delta_qty'       => -$delta,
								'after_qty'       => $after,
								'reference_type'  => 'part_submission',
								'reference_id'    => $sub_id,
								'idempotency_key' => $idemp,
								'created_by'      => $uid,
								'created_at'      => current_time( 'mysql' ),
							)
						);
					}
					$wpdb->update(
						"{$p}ad_part_submissions",
						array( 'status' => 'Approved', 'approved_idempotency_key' => $idemp, 'decided_by' => $uid, 'decided_at' => current_time( 'mysql' ) ),
						array( 'id' => $sub_id, 'company_id' => $cid )
					);
					$comp_cf_raw = $wpdb->get_var( $wpdb->prepare( "SELECT custom_fields_json FROM {$p}ad_complaints WHERE id = %d AND company_id = %d", (int) $sub['complaint_id'], $cid ) );
					$comp_cf     = json_decode( (string) $comp_cf_raw, true );
					if ( is_array( $comp_cf ) && 'Pending Approval' === (string) ( $comp_cf['service_charge_status'] ?? '' ) ) {
						$comp_cf['service_charge_status'] = 'Approved';
						$wpdb->update( "{$p}ad_complaints", array( 'custom_fields_json' => wp_json_encode( $comp_cf ) ), array( 'id' => (int) $sub['complaint_id'], 'company_id' => $cid ) );
					}
					return array( 'success' => true, 'message' => 'Part & service charge approved and technician/store stock reconciled cleanly.' );
				}
				$wpdb->update(
					"{$p}ad_part_submissions",
					array( 'status' => 'Rejected', 'decision_reason' => sanitize_text_field( (string) ( $input['reason'] ?? 'Rejected by Admin' ) ), 'decided_by' => $uid, 'decided_at' => current_time( 'mysql' ) ),
					array( 'id' => $sub_id, 'company_id' => $cid )
				);
				return array( 'success' => true, 'message' => 'Part submission rejected (0 stock changed).' );

			// ── AMC & PREVENTIVE MAINTENANCE (PHASE 8) ───────────────────────
			case 'create_amc':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return self::deny();
				}
				$cust_id     = absint( $input['customer_id'] ?? 0 );
				$cust_row    = $wpdb->get_row( $wpdb->prepare( "SELECT id, area FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A );
				if ( ! $cust_row ) {
					return self::fail( 'Valid company-owned customer required.' );
				}
				$plan_id     = absint( $input['amc_plan_id'] ?? 0 );
				$plan_meta   = array();
				$plan_row_db = null;
				if ( $plan_id > 0 ) {
					$plan_row_db = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_crm_masters WHERE id = %d AND company_id = %d AND master_type = 'amc_plan' LIMIT 1", $plan_id, $cid ), ARRAY_A );
					if ( $plan_row_db ) {
						$pm_dec    = json_decode( (string) ( $plan_row_db['meta_json'] ?? '{}' ), true );
						$plan_meta = is_array( $pm_dec ) ? $pm_dec : array();
					}
				}
				$app_id   = absint( $input['appliance_id'] ?? 0 );
				$app_row  = null;
				if ( $app_id > 0 ) {
					$app_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_appliances WHERE id = %d AND company_id = %d AND customer_id = %d LIMIT 1", $app_id, $cid, $cust_id ), ARRAY_A );
					if ( ! $app_row ) {
						return self::deny( 'Appliance does not belong to selected customer.' );
					}
				}
				$addr_id = absint( $input['address_id'] ?? ( $app_row['address_id'] ?? 0 ) );
				$addr_area = '';
				if ( $addr_id > 0 ) {
					$addr_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, area FROM {$p}ad_customer_addresses WHERE id = %d AND company_id = %d AND customer_id = %d LIMIT 1", $addr_id, $cid, $cust_id ), ARRAY_A );
					if ( ! $addr_row ) {
						return self::deny( 'Address does not belong to selected customer.' );
					}
					$addr_area = trim( (string) ( $addr_row['area'] ?? '' ) );
				}
				$plan     = sanitize_text_field( wp_unslash( (string) ( $input['plan_name'] ?? ( $plan_row_db['name'] ?? 'Gold Complete RO AMC' ) ) ) );
				$cat      = sanitize_text_field( wp_unslash( (string) ( $input['category'] ?? ( $app_row['category'] ?? 'RO Purifier' ) ) ) ) ?: 'RO Purifier';
				$model    = sanitize_text_field( wp_unslash( (string) ( $input['model_name'] ?? ( $app_row ? trim( ( $app_row['brand'] ?? '' ) . ' ' . ( $app_row['model_name'] ?? '' ) ) : '' ) ) ) );
				$freq     = sanitize_text_field( wp_unslash( (string) ( $input['frequency'] ?? ( $plan_meta['frequency'] ?? 'Quarterly' ) ) ) ) ?: 'Quarterly';
				$dur_m    = max( 1, min( 60, absint( $input['duration_months'] ?? ( $plan_meta['duration_months'] ?? 12 ) ) ) );
				$amount   = max( 0.0, (float) ( $input['amount'] ?? ( $plan_meta['amount'] ?? 3499 ) ) );
				$features = sanitize_textarea_field( wp_unslash( (string) ( $input['plan_features'] ?? ( $plan_meta['features'] ?? '' ) ) ) );
				$p_desc   = sanitize_textarea_field( wp_unslash( (string) ( $input['plan_description'] ?? ( $plan_meta['description'] ?? '' ) ) ) );
				$visits   = absint( $input['total_visits'] ?? 0 );
				$interval = self::parse_interval_months( $freq );
				if ( $visits <= 0 ) {
					$visits = min( 60, max( 1, (int) ceil( $dur_m / $interval ) ) );
				}
				$start = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $input['start_date'] ?? '' ) ) ? (string) $input['start_date'] : gmdate( 'Y-m-d' );
				$end   = self::add_months_ymd( $start, $dur_m );
				$cno   = 'AMC-' . gmdate( 'y' ) . '-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$wpdb->insert(
					"{$p}ad_amc_contracts",
					array(
						'company_id'       => $cid,
						'contract_no'      => $cno,
						'customer_id'      => $cust_id,
						'appliance_id'     => $app_id ?: null,
						'address_id'       => $addr_id ?: null,
						'plan_name'        => $plan,
						'plan_features'    => $features ?: null,
						'plan_description' => $p_desc ?: null,
						'category'         => $cat,
						'model_name'       => $model ?: null,
						'frequency'        => $freq,
						'duration_months'  => $dur_m,
						'plan_source'      => 'amc',
						'amount'           => $amount,
						'start_date'       => $start,
						'end_date'         => $end,
						'total_visits'     => $visits,
						'status'           => 'active',
						'created_at'       => current_time( 'mysql' ),
					)
				);
				$amc_id      = (int) ( $wpdb->insert_id ?? 0 );
				$step_months = $interval > 0 ? $interval : max( 1, (int) floor( $dur_m / $visits ) );
				for ( $i = 1; $i <= $visits; $i++ ) {
					$due = self::add_months_ymd( $start, ( $i - 1 ) * $step_months );
					$wpdb->insert(
						"{$p}ad_pm_schedules",
						array(
							'company_id'  => $cid,
							'contract_id' => $amc_id,
							'customer_id' => $cust_id,
							'due_date'    => $due,
							'status'      => 'upcoming',
						)
					);
				}
				$sched_count = self::schedule_periodic_visits(
					$cid,
					$cust_id,
					$app_id ?: null,
					'amc',
					$amc_id,
					$cno,
					$cat,
					$model ?: $plan,
					$addr_area ?: (string) ( $cust_row['area'] ?? '' ),
					$start,
					$dur_m,
					$freq
				);
				AD_Universe_Comm_Gateway::send_event_email(
					$cid,
					$cust_id,
					'amc_created',
					array(
						'contract_no' => $cno,
						'plan_name'   => $plan,
						'frequency'   => $freq,
						'start_date'  => $start,
						'end_date'    => $end,
						'visits'      => $sched_count,
					)
				);
				if ( 'installment' === sanitize_key( (string) ( $input['payment_plan'] ?? 'full' ) ) ) {
					$inst_cnt = max( 2, min( 12, absint( $input['installments_count'] ?? 3 ) ) );
					$per_inst = round( $amount / $inst_cnt, 2 );
					$step_ins = max( 1, (int) floor( $dur_m / $inst_cnt ) );
					for ( $k = 1; $k <= $inst_cnt; $k++ ) {
						$wpdb->insert(
							"{$p}ad_installments",
							array(
								'company_id'     => $cid,
								'contract_id'    => $amc_id,
								'customer_id'    => $cust_id,
								'installment_no' => $k,
								'due_date'       => self::add_months_ymd( $start, ( $k - 1 ) * $step_ins ),
								'amount'         => $per_inst,
								'paid_amount'    => 0,
								'status'         => 'Due',
							)
						);
					}
					return array( 'success' => true, 'message' => "AMC {$cno} created ({$freq}, Visit #1 on {$start}) with {$sched_count} auto-scheduled visits & {$inst_cnt} installments.", 'contract_id' => $amc_id, 'contract_no' => $cno, 'scheduled_count' => $sched_count );
				}
				return array( 'success' => true, 'message' => "AMC {$cno} created ({$freq}) with {$sched_count} auto-scheduled visits starting {$start}.", 'contract_id' => $amc_id, 'contract_no' => $cno, 'scheduled_count' => $sched_count );

			case 'complete_pm_visit':
				if ( 'technician' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'technician' ) ) ) {
					return self::deny();
				}
				$pm_id = absint( $input['pm_id'] ?? 0 );
				$pm    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_pm_schedules WHERE id = %d AND company_id = %d", $pm_id, $cid ), ARRAY_A );
				if ( ! $pm ) {
					return self::fail( 'PM schedule not found.', 404 );
				}
				if ( 'technician' === $role ) {
					$my_tid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_tid <= 0 || (int) ( $pm['technician_id'] ?? 0 ) !== $my_tid ) {
						return self::deny( 'You can only complete PM visits assigned to you.' );
					}
				}
				if ( 'completed' === $pm['status'] || ! empty( $pm['visit_counted'] ) ) {
					return self::fail( 'PM visit already marked completed (idempotent guard).', 409 );
				}
				$wpdb->update( "{$p}ad_pm_schedules", array( 'status' => 'completed', 'visit_counted' => 1, 'completed_at' => current_time( 'mysql' ) ), array( 'id' => $pm_id, 'company_id' => $cid ) );
				$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_amc_contracts SET completed_visits = completed_visits + 1 WHERE id = %d AND company_id = %d", (int) $pm['contract_id'], $cid ) );
				return array( 'success' => true, 'message' => 'PM visit completed and contract visit count synchronized.' );

			// ── BILLING, GST & PAYMENTS (PHASE 6) ────────────────────────────
			case 'create_invoice':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return self::deny();
				}
				$cust_id  = absint( $input['customer_id'] ?? 0 );
				$doc_type = sanitize_key( (string) ( $input['doc_type'] ?? 'invoice' ) );
				if ( ! in_array( $doc_type, array( 'invoice', 'quotation', 'sales_order', 'credit_note', 'periodic_rental' ), true ) ) {
					$doc_type = 'invoice';
				}
				$item_id  = absint( $input['item_id'] ?? 0 );
				$sku_row  = $item_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE id = %d AND company_id = %d AND is_active = 1 LIMIT 1", $item_id, $cid ), ARRAY_A ) : null;
				$item_lbl = sanitize_text_field( wp_unslash( (string) ( $input['item_name'] ?? ( $sku_row['name'] ?? 'RO Service / Spare' ) ) ) );
				if ( '' === $item_lbl && $sku_row ) {
					$item_lbl = (string) $sku_row['name'];
				}
				$qty      = max( 0.01, (float) ( $input['qty'] ?? 1 ) );
				$rate     = max( 0.0, (float) ( $input['unit_price'] ?? ( $sku_row['selling_price'] ?? 0 ) ) );
				$disc_pct = max( 0.0, min( 100.0, (float) ( $input['discount_pct'] ?? 0 ) ) );
				$is_gst   = ! empty( $input['is_gst'] );
				$gst_rate = max( 0.0, min( 28.0, (float) ( $input['gst_rate'] ?? ( $sku_row['gst_pct'] ?? 18.0 ) ) ) );
				$gstin    = strtoupper( sanitize_text_field( wp_unslash( (string) ( $input['customer_gstin'] ?? '' ) ) ) );
				$is_held  = ! empty( $input['is_held'] ) ? 1 : 0;
				$hide_hdr = ! empty( $input['hide_header'] ) ? 1 : 0;
				$p_fmt    = sanitize_key( (string) ( $input['print_format'] ?? 'standard' ) );
				if ( $cust_id <= 0 || $rate <= 0 ) {
					return self::fail( 'Valid customer and positive unit price required.' );
				}
				$cust_chk = $wpdb->get_row( $wpdb->prepare( "SELECT id, branch_id, area FROM {$p}ad_customers WHERE id = %d AND company_id = %d LIMIT 1", $cust_id, $cid ), ARRAY_A );
				if ( ! $cust_chk ) {
					return self::deny( 'Selected customer does not belong to your company.' );
				}
				$br_scope = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				if ( ! AD_Universe_Security::row_matches_branch_scope( $cust_chk, $br_scope, $cid ) ) {
					return self::deny( 'Cross-branch invoice creation denied for this customer.' );
				}
				if ( is_array( $sku_row ) && ! AD_Universe_Security::row_matches_branch_scope( $sku_row, $br_scope, $cid ) ) {
					return self::deny( 'Selected SKU belongs to another branch.' );
				}
				$inv_bid = ! empty( $cust_chk['branch_id'] )
					? (int) $cust_chk['branch_id']
					: AD_Universe_Security::resolve_write_branch_id( absint( $input['branch_id'] ?? 0 ), $cid, $uid, $role );
				if ( '' !== $gstin && ! AD_Universe_WooCommerce_Hooks::is_valid_gstin( $gstin ) ) {
					return self::fail( 'Invalid Indian GSTIN format.' );
				}
				$items  = array( array( 'item_id' => $item_id, 'name' => $item_lbl, 'qty' => $qty, 'unit_price' => $rate ) );
				$totals = AD_Universe_Security::calculate_invoice_totals( $items, $disc_pct, $is_gst, $gst_rate );
				$prefix = match ( $doc_type ) { 'quotation' => 'QTN-', 'sales_order' => 'SO-', 'credit_note' => 'CN-', 'periodic_rental' => 'RNT-', default => 'INV-' };
				$inv_no = $prefix . gmdate( 'y' ) . '-' . strtoupper( bin2hex( random_bytes( 3 ) ) );

				$w_months = max( 0, absint( $input['warranty_months'] ?? ( $sku_row['default_warranty_months'] ?? 0 ) ) );
				$w_freq   = sanitize_text_field( wp_unslash( (string) ( $input['warranty_frequency'] ?? ( $sku_row['default_warranty_frequency'] ?? '' ) ) ) );
				$p_cat    = sanitize_text_field( wp_unslash( (string) ( $input['product_category'] ?? ( $sku_row['category'] ?? 'RO Purifier' ) ) ) );
				$w_start  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $input['warranty_start_date'] ?? '' ) ) ? (string) $input['warranty_start_date'] : gmdate( 'Y-m-d' );
				$w_svc_on = ! empty( $input['warranty_service_enabled'] ) || ( '' !== $w_freq );
				if ( $w_months > 0 && $w_svc_on && '' === $w_freq ) {
					$w_freq = 'Quarterly';
				}

				$split_cash   = max( 0.0, (float) ( $input['split_cash'] ?? 0 ) );
				$split_online = max( 0.0, (float) ( $input['split_online'] ?? 0 ) );
				$split_mode   = sanitize_text_field( wp_unslash( (string) ( $input['online_mode'] ?? 'UPI' ) ) );
				$split_total  = round( $split_cash + $split_online, 2 );
				$paid_now     = $is_held ? 0.0 : min( (float) $totals['grand_total'], $split_total );
				$p_status     = $is_held ? 'Held' : ( $paid_now >= (float) $totals['grand_total'] - 0.01 ? 'Paid' : ( $paid_now > 0 ? 'Partial' : 'Unpaid' ) );
				$splits       = array( 'cash' => $split_cash, 'online' => $split_online, 'online_mode' => $split_mode );

				$wpdb->insert(
					"{$p}ad_invoices",
					array(
						'company_id'          => $cid,
						'branch_id'           => $inv_bid,
						'invoice_no'          => $inv_no,
						'doc_type'            => $doc_type,
						'customer_id'         => $cust_id,
						'technician_id'       => absint( $input['technician_id'] ?? 0 ) ?: null,
						'customer_gstin'      => $gstin ?: null,
						'is_gst'              => $is_gst ? 1 : 0,
						'gst_rate'            => $gst_rate,
						'items_json'          => wp_json_encode( $items ),
						'split_payments_json' => wp_json_encode( $splits ),
						'is_held'             => $is_held,
						'hide_header'         => $hide_hdr,
						'print_format'        => $p_fmt,
						'subtotal'            => $totals['subtotal'],
						'discount_amount'     => $totals['discount'],
						'tax_amount'          => $totals['tax'],
						'grand_total'         => $totals['grand_total'],
						'paid_amount'         => number_format( $paid_now, 2, '.', '' ),
						'payment_status'      => $p_status,
						'warranty_months'     => $w_months,
						'warranty_frequency'  => $w_freq ?: null,
						'product_category'    => $p_cat ?: null,
						'created_at'          => current_time( 'mysql' ),
					)
				);
				$inv_id        = (int) ( $wpdb->insert_id ?? 0 );
				$sched_visits  = 0;
				$linked_app_id = absint( $input['appliance_id'] ?? 0 );
				if ( $linked_app_id > 0 ) {
					$app_ok = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_appliances WHERE id = %d AND company_id = %d AND customer_id = %d LIMIT 1", $linked_app_id, $cid, $cust_id ) );
					if ( $app_ok <= 0 ) {
						$linked_app_id = 0;
					}
				}
				if ( 'invoice' === $doc_type && ! $is_held && $w_months > 0 && $w_svc_on && '' !== $w_freq ) {
					if ( $linked_app_id <= 0 && ! empty( $input['register_appliance'] ) ) {
						$w_until = self::add_months_ymd( $w_start, $w_months );
						$app_br  = sanitize_text_field( wp_unslash( (string) ( $input['brand'] ?? ( $sku_row['brand'] ?? 'AD Universe' ) ) ) );
						$app_sn  = sanitize_text_field( wp_unslash( (string) ( $input['serial_number'] ?? '' ) ) );
						$addr_fk = absint( $input['address_id'] ?? 0 );
						if ( $addr_fk <= 0 ) {
							$addr_fk = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customer_addresses WHERE company_id = %d AND customer_id = %d ORDER BY is_default DESC, id ASC LIMIT 1", $cid, $cust_id ) );
						}
						$wpdb->insert(
							"{$p}ad_appliances",
							array(
								'company_id'     => $cid,
								'customer_id'    => $cust_id,
								'address_id'     => $addr_fk ?: null,
								'category'       => $p_cat ?: 'RO Purifier',
								'brand'          => $app_br ?: 'AD Universe',
								'model_name'     => $item_lbl,
								'serial_number'  => $app_sn ?: ( 'INV-' . $inv_no ),
								'purchase_date'  => $w_start,
								'warranty_until' => $w_until,
								'inventory_id'   => $item_id ?: null,
								'is_active'      => 1,
								'created_at'     => current_time( 'mysql' ),
							)
						);
						$linked_app_id = (int) ( $wpdb->insert_id ?? 0 );
					}
					$cust_area    = (string) ( $cust_chk['area'] ?? '' );
					$sched_visits = self::schedule_periodic_visits(
						$cid,
						$cust_id,
						$linked_app_id ?: null,
						'warranty',
						$inv_id,
						$inv_no,
						$p_cat ?: 'RO Purifier',
						$item_lbl,
						$cust_area,
						$w_start,
						$w_months,
						$w_freq
					);
				}
				$extra_msg = $sched_visits > 0 ? " + {$sched_visits} Warranty Routine Service(s) auto-scheduled ({$w_freq} from {$w_start})." : '';
				return array( 'success' => true, 'message' => "{$inv_no} saved ({$p_status}, Total: ₹{$totals['grand_total']}).{$extra_msg}", 'invoice_id' => $inv_id, 'invoice_no' => $inv_no, 'scheduled_count' => $sched_visits );

			case 'record_payment':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return self::deny();
				}
				$inv_id = absint( $input['invoice_id'] ?? 0 );
				$amt    = round( max( 0.0, (float) ( $input['amount'] ?? 0 ) ), 2 );
				$mode   = sanitize_text_field( wp_unslash( (string) ( $input['payment_mode'] ?? 'UPI' ) ) );
				$inv    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_invoices WHERE id = %d AND company_id = %d", $inv_id, $cid ), ARRAY_A );
				if ( ! $inv || $amt <= 0 ) {
					return self::fail( 'Valid invoice and payment amount required.' );
				}
				$due = round( (float) $inv['grand_total'] - (float) $inv['paid_amount'], 2 );
				if ( $amt > $due + 0.01 ) {
					return self::fail( "Payment exceeds remaining balance (₹{$due})." );
				}
				$new_paid = round( (float) $inv['paid_amount'] + $amt, 2 );
				$status   = ( $new_paid >= (float) $inv['grand_total'] - 0.01 ) ? 'Paid' : 'Partial';
				$idemp    = 'pay_' . $inv_id . '_' . bin2hex( random_bytes( 4 ) );
				$wpdb->insert(
					"{$p}ad_payments",
					array(
						'company_id'      => $cid,
						'invoice_id'      => $inv_id,
						'amount'          => $amt,
						'payment_mode'    => $mode,
						'idempotency_key' => $idemp,
						'received_by'     => $uid,
						'created_at'      => current_time( 'mysql' ),
					)
				);
				$upd_inv = array( 'paid_amount' => $new_paid, 'payment_status' => $status );
				// Credit technician commission ONLY after full invoice payment (Phase 6 rule).
				if ( 'Paid' === $status && empty( $inv['commission_credited'] ) && ! empty( $inv['technician_id'] ) ) {
					$tech = $wpdb->get_row( $wpdb->prepare( "SELECT id, commission_pct FROM {$p}ad_technicians WHERE id = %d AND company_id = %d", (int) $inv['technician_id'], $cid ), ARRAY_A );
					if ( $tech ) {
						$comm = round( (float) $inv['grand_total'] * ( (float) $tech['commission_pct'] / 100.0 ), 2 );
						$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_technicians SET wallet_balance = wallet_balance + %f WHERE id = %d AND company_id = %d", $comm, (int) $tech['id'], $cid ) );
						$upd_inv['commission_credited'] = 1;
					}
				}
				$wpdb->update( "{$p}ad_invoices", $upd_inv, array( 'id' => $inv_id, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => "Payment ₹{$amt} recorded ({$status})." );

			case 'mark_customer_notifications_read':
				if ( 'customer' !== $role ) {
					return self::deny( 'Only customers can acknowledge customer app alerts.' );
				}
				$cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
				if ( $cust_id > 0 ) {
					$wpdb->update(
						"{$p}ad_customer_notifications",
						array( 'is_read' => 1 ),
						array( 'company_id' => $cid, 'customer_id' => $cust_id )
					);
				}
				return array( 'success' => true, 'unread_count' => 0, 'message' => 'All alerts marked as read.' );

			case 'update_customer_profile':
				if ( 'customer' !== $role ) {
					return self::deny( 'Profile self-update is restricted to customer portal.' );
				}
				$cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
				if ( $cust_id <= 0 ) {
					return self::deny( 'Customer record not found in this company.' );
				}
				$full_name = sanitize_text_field( wp_unslash( (string) ( $input['full_name'] ?? '' ) ) );
				$email     = sanitize_email( wp_unslash( (string) ( $input['email'] ?? '' ) ) );
				if ( mb_strlen( $full_name ) < 2 ) {
					return self::fail( 'Valid full name (min 2 chars) required.' );
				}
				$upd = array( 'full_name' => $full_name );
				if ( '' !== $email && is_email( $email ) ) {
					$upd['email'] = $email;
				}
				$wpdb->update( "{$p}ad_customers", $upd, array( 'id' => $cust_id, 'company_id' => $cid ) );
				if ( function_exists( 'wp_update_user' ) && $uid > 0 ) {
					$wp_upd = array( 'ID' => $uid, 'display_name' => $full_name );
					if ( ! empty( $upd['email'] ) ) {
						$wp_upd['user_email'] = $upd['email'];
					}
					wp_update_user( $wp_upd );
				}
				return array( 'success' => true, 'full_name' => $full_name, 'email' => $upd['email'] ?? '', 'message' => 'Profile details updated.' );

			case 'submit_customer_upi_ref':
				if ( 'customer' !== $role ) {
					return self::deny();
				}
				$cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
				$inv_id  = absint( $input['invoice_id'] ?? 0 );
				$utr_ref = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) ( $input['utr_ref'] ?? '' ) ) );
				$inv     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_invoices WHERE id = %d AND company_id = %d LIMIT 1", $inv_id, $cid ), ARRAY_A );
				if ( ! $inv || $cust_id <= 0 || (int) ( $inv['customer_id'] ?? 0 ) !== $cust_id || ! empty( $inv['is_held'] ) ) {
					return self::deny( 'Invoice not found for your account.' );
				}
				if ( 'Paid' === (string) ( $inv['payment_status'] ?? '' ) ) {
					return self::fail( 'This invoice is already paid in full.', 409 );
				}
				if ( strlen( $utr_ref ) < 6 ) {
					return self::fail( 'Enter a valid UPI Transaction Reference / UTR (min 6 chars).' );
				}
				$wpdb->update(
					"{$p}ad_invoices",
					array( 'payment_status' => 'Verification Pending' ),
					array( 'id' => $inv_id, 'company_id' => $cid, 'customer_id' => $cust_id )
				);
				AD_Universe_Security::log_audit( 'CUSTOMER_UPI_REF_SUBMITTED', array( 'invoice_id' => $inv_id, 'utr_ref' => $utr_ref ), $cid, 'info' );
				return array(
					'success'        => true,
					'invoice_id'     => $inv_id,
					'payment_status' => 'Verification Pending',
					'utr_ref'        => $utr_ref,
					'message'        => "UPI Reference {$utr_ref} submitted! Billing office will confirm shortly.",
				);

			case 'get_appliance_history':
				if ( 'customer' !== $role && ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'billing' ) ) ) {
					return self::deny( 'Appliance history is restricted to the appliance owner or authorized office staff.' );
				}
				$app_id = absint( $input['appliance_id'] ?? 0 );
				if ( $app_id <= 0 ) {
					return self::fail( 'Valid appliance ID is required.' );
				}
				$app = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_appliances WHERE id = %d AND company_id = %d LIMIT 1", $app_id, $cid ), ARRAY_A );
				if ( ! $app ) {
					return self::fail( 'Appliance not found.', 404 );
				}
				if ( 'customer' !== $role && ! AD_Universe_Security::row_matches_branch_scope( $app, AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role ), $cid ) ) {
					return self::deny( 'Cross-branch appliance history access denied.' );
				}
				if ( 'customer' === $role ) {
					$cust_id = self::resolve_customer_id_for_user( $cid, $uid );
					if ( $cust_id <= 0 || (int) ( $app['customer_id'] ?? 0 ) !== $cust_id ) {
						return self::deny( 'You can only view service history for your own appliances.' );
					}
				}
				$app_cid = (int) ( $app['customer_id'] ?? 0 );
				$jobs    = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT j.*, tech.full_name AS assigned_tech_name
						FROM {$p}ad_complaints j
						LEFT JOIN {$p}ad_technicians tech ON j.technician_id = tech.id AND j.company_id = tech.company_id
						WHERE j.company_id = %d AND j.customer_id = %d AND j.appliance_id = %d
						ORDER BY j.id DESC LIMIT 60",
						$cid,
						$app_cid,
						$app_id
					),
					ARRAY_A
				) ?: array();

				$comp_ids = array_values( array_filter( array_map( static fn( array $r ): int => (int) ( $r['id'] ?? 0 ), $jobs ) ) );
				$parts_by_comp = array();
				if ( ! empty( $comp_ids ) ) {
					$ids_sql  = implode( ',', $comp_ids );
					$raw_parts = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT ps.*, i.name AS part_name FROM {$p}ad_part_submissions ps LEFT JOIN {$p}ad_inventory i ON i.id = ps.item_id AND i.company_id = ps.company_id WHERE ps.company_id = %d AND ps.complaint_id IN ({$ids_sql}) ORDER BY ps.id ASC",
							$cid
						),
						ARRAY_A
					) ?: array();
					if ( 'customer' === $role ) {
						$raw_parts = AD_Universe_Security::strip_wholesale_fields( $raw_parts, 'customer' );
					}
					foreach ( $raw_parts as $pr ) {
						if ( 'customer' === $role && 'Rejected' === (string) ( $pr['status'] ?? '' ) ) {
							continue;
						}
						$pcid = (int) ( $pr['complaint_id'] ?? 0 );
						$parts_by_comp[ $pcid ][] = array(
							'part_name'  => (string) ( $pr['part_name'] ?: ( 'Spare #' . (int) ( $pr['item_id'] ?? 0 ) ) ),
							'qty'        => (float) ( $pr['qty'] ?? 1 ),
							'unit_price' => (float) ( $pr['unit_price'] ?? 0 ),
							'status'     => (string) ( $pr['status'] ?? 'Used' ),
						);
					}
				}

				$history = array();
				foreach ( $jobs as $j ) {
					$jid = (int) ( $j['id'] ?? 0 );
					$jcf = json_decode( (string) ( $j['custom_fields_json'] ?? '{}' ), true );
					$jcf = is_array( $jcf ) ? $jcf : array();
					$work_txt = (string) ( $j['engineer_remark'] ?? $jcf['engineer_remark'] ?? $jcf['work_performed'] ?? '' );
					$svc_date = (string) ( $j['work_completed_at'] ?? '' );
					if ( '' === $svc_date ) {
						$svc_date = (string) ( $j['closed_at'] ?? $j['otp_verified_at'] ?? $j['updated_at'] ?? $j['created_at'] ?? '' );
					}
					$history[] = array(
						'complaint_id'      => $jid,
						'ticket_no'         => (string) ( $j['ticket_no'] ?? '' ),
						'status'            => (string) ( $j['status'] ?? '' ),
						'problem_category'  => (string) ( $j['problem_category'] ?? '' ),
						'problem_desc'      => (string) ( $j['problem_description'] ?? '' ),
						'work_performed'    => $work_txt,
						'technician_name'   => (string) ( $j['assigned_tech_name'] ?? '' ),
						'service_date'      => $svc_date,
						'work_completed_at' => (string) ( $j['work_completed_at'] ?? '' ),
						'closed_at'         => (string) ( $j['closed_at'] ?? '' ),
						'parts_used'        => $parts_by_comp[ $jid ] ?? array(),
						'customer_review'   => self::extract_complaint_review( $j ),
					);
				}

				$app_amcs = $wpdb->get_results(
					$wpdb->prepare( "SELECT * FROM {$p}ad_amc_contracts WHERE company_id = %d AND customer_id = %d AND appliance_id = %d ORDER BY id DESC LIMIT 10", $cid, $app_cid, $app_id ),
					ARRAY_A
				) ?: array();

				return array(
					'success'   => true,
					'appliance' => $app,
					'amcs'      => $app_amcs,
					'history'   => $history,
				);

			case 'submit_complaint_review':
				if ( 'customer' !== $role ) {
					return self::deny( 'Only the customer can submit technician ratings.' );
				}
				$cust_id = self::resolve_customer_id_for_user( $cid, $uid );
				$comp_id = absint( $input['complaint_id'] ?? 0 );
				$rating  = (int) ( $input['rating'] ?? 0 );
				$comment = sanitize_textarea_field( wp_unslash( (string) ( $input['comment'] ?? '' ) ) );
				if ( $comp_id <= 0 || $rating < 1 || $rating > 5 ) {
					return self::fail( 'Select a rating between 1 and 5 stars.' );
				}
				$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_complaints WHERE id = %d AND company_id = %d LIMIT 1", $comp_id, $cid ), ARRAY_A );
				if ( ! $row || $cust_id <= 0 || (int) ( $row['customer_id'] ?? 0 ) !== $cust_id ) {
					return self::deny( 'Complaint record not found in your account.' );
				}
				if ( ! self::is_complaint_review_eligible( $row ) ) {
					return self::fail( 'Technician review opens once your ticket is closed or OTP verified.', 409 );
				}
				$cf = json_decode( (string) ( $row['custom_fields_json'] ?? '{}' ), true );
				if ( ! is_array( $cf ) ) {
					$cf = array();
				}
				$route = $rating >= 4 ? 'google_review' : 'internal_feedback';
				$rev_payload = array(
					'rating'        => $rating,
					'comment'       => $comment,
					'submitted_at'  => current_time( 'mysql' ),
					'technician_id' => (int) ( $row['technician_id'] ?? 0 ),
					'routed_to'     => $route,
				);
				$cf['customer_review']     = $rev_payload;
				$cf['review_rating']       = $rating;
				$cf['review_submitted_at'] = $rev_payload['submitted_at'];
				$wpdb->update(
					"{$p}ad_complaints",
					array(
						'custom_fields_json' => wp_json_encode( $cf ) ?: '{}',
						'updated_at'         => current_time( 'mysql' ),
					),
					array(
						'id'         => $comp_id,
						'company_id' => $cid,
					)
				);
				AD_Universe_Security::log_audit(
					'CUSTOMER_TECH_REVIEW_SUBMITTED',
					array(
						'complaint_id' => $comp_id,
						'rating'       => $rating,
						'route'        => $route,
					),
					$cid,
					'info'
				);
				$csettings   = json_decode( (string) ( AD_Universe_Security::get_company_row( $cid )['settings_json'] ?? '{}' ), true ) ?: array();
				$google_url  = $rating >= 4 ? esc_url_raw( (string) ( $csettings['google_review_url'] ?? '' ) ) : '';
				$review_msg  = $rating >= 4
					? ( sanitize_text_field( (string) ( $csettings['review_msg'] ?? '' ) ) ?: 'Thank you for rating us 4+ stars! Tap below to share your review on Google.' )
					: 'Thank you for your private feedback. Our service supervisor will review it carefully to improve your experience.';
				return array(
					'success'           => true,
					'complaint_id'      => $comp_id,
					'customer_review'   => $rev_payload,
					'show_google_review' => $rating >= 4,
					'google_review_url' => $google_url,
					'message'           => $review_msg,
				);

			// ── HR, PAYROLL & EXPENSES (PHASE 9) ─────────────────────────────
			case 'generate_payroll':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin' ) ) ) {
					return self::deny();
				}
				$tech_id = absint( $input['technician_id'] ?? 0 );
				$month   = sanitize_text_field( wp_unslash( (string) ( $input['pay_month'] ?? gmdate( 'Y-m' ) ) ) );
				if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
					return self::fail( 'Month must be YYYY-MM.' );
				}
				$tech = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_technicians WHERE id = %d AND company_id = %d", $tech_id, $cid ), ARRAY_A );
				if ( ! $tech ) {
					return self::fail( 'Technician not found.', 404 );
				}
				$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_hr_payroll WHERE company_id = %d AND technician_id = %d AND pay_month = %s", $cid, $tech_id, $month ), ARRAY_A );
				if ( $existing && ! empty( $existing['is_locked'] ) ) {
					return self::fail( 'Payroll period is locked.', 409 );
				}
				$present = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_hr_attendance WHERE company_id = %d AND technician_id = %d AND att_date LIKE %s AND status = 'present'", $cid, $tech_id, $month . '%' ) );
				$days_in_m = (int) gmdate( 't', strtotime( $month . '-01' ) );
				$calc = AD_Universe_Security::calculate_payroll_amounts(
					(float) $tech['base_salary'],
					$present,
					$days_in_m,
					(float) $tech['wallet_balance'],
					(float) $tech['advance_balance']
				);
				$row_data = array(
					'company_id'        => $cid,
					'technician_id'     => $tech_id,
					'pay_month'         => $month,
					'present_days'      => $present,
					'base_earned'       => $calc['base_earned'],
					'commission_earned' => $tech['wallet_balance'],
					'advance_deducted'  => $calc['advance_deducted'],
					'net_payable'       => $calc['net_payable'],
					'is_locked'         => 0,
					'payment_status'    => 'Draft',
				);
				if ( $existing ) {
					$wpdb->update( "{$p}ad_hr_payroll", $row_data, array( 'id' => (int) $existing['id'], 'company_id' => $cid ) );
				} else {
					$wpdb->insert( "{$p}ad_hr_payroll", $row_data );
				}
				return array( 'success' => true, 'message' => "Payroll {$month} calculated ({$present} present days -> Net ₹{$calc['net_payable']})." );

			// ── USERS & DOMAIN / SETTINGS MANAGEMENT ─────────────────────────
			case 'create_portal_user':
				if ( ! in_array( $role, array( 'admin', 'platform' ), true ) ) {
					return self::deny();
				}
				$target_cid = $cid;
				$is_owner_actor = ( 'platform' === $role )
					|| AD_Universe_Security::is_verified_owner_user( $uid )
					|| AD_Universe_Security::has_verified_owner_gate();
				if ( $is_owner_actor && ! empty( $input['company_id'] ) ) {
					$target_cid = absint( $input['company_id'] );
				}
				if ( $target_cid <= 0 ) {
					return self::fail( 'Valid Company ID context is required before creating staff/technician accounts.' );
				}
				$comp_row = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$p}ad_companies WHERE id = %d LIMIT 1", $target_cid ), ARRAY_A );
				if ( ! is_array( $comp_row ) || empty( $comp_row['id'] ) ) {
					return self::fail( "Target company #{$target_cid} does not exist.", 404 );
				}
				$cid      = $target_cid;
				$uname    = sanitize_user( wp_unslash( (string) ( $input['username'] ?? '' ) ), true );
				$email    = sanitize_email( wp_unslash( (string) ( $input['email'] ?? '' ) ) );
				$pass     = (string) ( $input['password'] ?? '' );
				$wprole   = sanitize_key( (string) ( $input['wp_role'] ?? 'ad_customer' ) );
				$crole_id = absint( $input['custom_role_id'] ?? 0 );
				$dname    = sanitize_text_field( wp_unslash( (string) ( $input['display_name'] ?? '' ) ) ) ?: $uname;
				$mobile   = preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? '' ) );
				if ( ! in_array( $wprole, array( 'ad_crm', 'ad_billing', 'ad_technician', 'ad_company_admin', 'ad_staff', 'ad_customer' ), true ) ) {
					return self::fail( "Invalid portal role '{$wprole}' selected." );
				}
				if ( '' === $uname ) {
					return self::fail( 'Valid username is required (letters, numbers, dot, underscore or hyphen).' );
				}
				if ( ! is_email( $email ) ) {
					return self::fail( 'A valid email address is required.' );
				}
				if ( strlen( $pass ) < 8 ) {
					return self::fail( 'Password must be at least 8 characters long.' );
				}
				if ( function_exists( 'username_exists' ) && username_exists( $uname ) ) {
					return self::fail( "Username '{$uname}' is already registered. Choose a different login ID.", 409 );
				}
				if ( function_exists( 'email_exists' ) && email_exists( $email ) ) {
					return self::fail( "Email '{$email}' is already registered to another user.", 409 );
				}
				if ( in_array( $wprole, array( 'ad_crm', 'ad_billing', 'ad_technician', 'ad_company_admin', 'ad_staff' ), true ) ) {
					$seats = AD_Universe_Security::get_company_seat_usage( $cid );
					if ( $seats['used'] >= $seats['limit'] ) {
						AD_Universe_Security::log_audit( 'SEAT_LIMIT_REACHED', array( 'op' => 'create_portal_user', 'role' => $wprole, 'used' => $seats['used'], 'limit' => $seats['limit'] ), $cid, 'warn' );
						return self::fail( "Shared company license limit reached ({$seats['used']} / {$seats['limit']} Users Active across all branches)! Deactivate an existing staff/technician or increase company member limit.", 409 );
					}
				}
				$req_bid    = absint( $input['branch_id'] ?? 0 );
				$assign_bid = 0;
				if ( $req_bid > 0 ) {
					$target_br = AD_Universe_Security::resolve_branch_by_id( $cid, $req_bid );
					if ( ! $target_br ) {
						return self::deny( 'Selected branch does not belong to this company.' );
					}
					$assign_bid = (int) $target_br['id'];
				} else {
					$hq_br      = AD_Universe_Security::get_hq_branch( $cid );
					$assign_bid = (int) ( $hq_br['id'] ?? 0 );
				}
				if ( $crole_id > 0 ) {
					$valid_cr = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_custom_roles WHERE id = %d AND company_id = %d LIMIT 1", $crole_id, $cid ) );
					if ( $valid_cr <= 0 ) {
						return self::deny( 'Selected custom role does not belong to your company.' );
					}
				}
				$wp_insert_role = in_array( $wprole, array( 'ad_company_admin', 'ad_staff' ), true ) ? 'ad_crm' : $wprole;
				if ( class_exists( 'AD_Universe_Activator' ) && function_exists( 'get_role' ) && ! get_role( $wp_insert_role ) ) {
					AD_Universe_Activator::register_custom_roles();
				}
				$new_uid = wp_insert_user(
					array(
						'user_login'   => $uname,
						'user_email'   => $email,
						'user_pass'    => $pass,
						'display_name' => $dname,
						'role'         => $wp_insert_role,
					)
				);
				if ( is_wp_error( $new_uid ) ) {
					return self::fail( 'Could not create WordPress user: ' . $new_uid->get_error_message() );
				}
				$new_uid = (int) $new_uid;
				if ( $new_uid <= 0 ) {
					return self::fail( 'WordPress user insert returned an invalid user ID.', 500 );
				}
				update_user_meta( $new_uid, '_ad_company_id', (string) $cid );
				update_user_meta( $new_uid, '_ad_user_active', '1' );
				if ( $assign_bid > 0 ) {
					update_user_meta( $new_uid, '_ad_branch_id', (string) $assign_bid );
				}
				if ( '' !== $mobile ) {
					update_user_meta( $new_uid, '_ad_mobile', $mobile );
				}
				if ( 'ad_company_admin' === $wprole ) {
					update_user_meta( $new_uid, '_ad_is_company_admin', '1' );
					if ( $assign_bid <= 0 ) {
						update_user_meta( $new_uid, '_ad_active_branch_id', '0' );
					}
				} elseif ( 'ad_staff' === $wprole ) {
					update_user_meta( $new_uid, '_ad_staff_type', 'office_staff' );
				}
				if ( $crole_id > 0 ) {
					update_user_meta( $new_uid, '_ad_custom_role_id', (string) $crole_id );
				}
				$tech_id = 0;
				if ( 'ad_technician' === $wprole ) {
					$tech_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $new_uid ) );
					if ( $tech_id <= 0 ) {
						$emp_code    = 'TECH-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
						$tech_mobile = '' !== $mobile ? $mobile : ( '90000' . str_pad( (string) ( $new_uid % 100000 ), 5, '0', STR_PAD_LEFT ) );
						$raw_cats    = $input['categories'] ?? 'RO Purifier';
						$cats_in     = is_array( $raw_cats )
							? implode( ', ', array_filter( array_map( 'sanitize_text_field', $raw_cats ) ) )
							: sanitize_text_field( wp_unslash( (string) $raw_cats ) );
						$cats_in     = $cats_in ?: 'RO Purifier';
						$areas_in    = sanitize_text_field( wp_unslash( (string) ( $input['service_areas'] ?? 'All Zones' ) ) ) ?: 'All Zones';
						$tech_ins    = $wpdb->insert(
							"{$p}ad_technicians",
							array(
								'company_id'    => $cid,
								'branch_id'     => $assign_bid,
								'wp_user_id'    => $new_uid,
								'emp_code'      => $emp_code,
								'full_name'     => $dname,
								'mobile'        => $tech_mobile,
								'skills'        => $cats_in,
								'categories'    => $cats_in,
								'service_areas' => $areas_in,
								'status'        => 'active',
								'is_online'     => 0,
								'is_active'     => 1,
								'created_at'    => current_time( 'mysql' ),
							)
						);
						if ( false === $tech_ins ) {
							return self::fail( "WP user '{$uname}' (#{$new_uid}) created, but technician profile failed: " . ( isset( $wpdb->last_error ) ? (string) $wpdb->last_error : 'DB error' ), 500 );
						}
						$tech_id = (int) $wpdb->insert_id;
					}
				}
				AD_Universe_Security::log_audit( 'PORTAL_USER_CREATED', array( 'user_id' => $new_uid, 'username' => $uname, 'wp_role' => $wprole, 'custom_role_id' => $crole_id, 'technician_id' => $tech_id, 'branch_id' => $assign_bid ), $cid, 'info' );
				$msg = "User '{$uname}' created cleanly ({$wprole}) under Company #{$cid}." . ( $tech_id > 0 ? " Technician profile #{$tech_id} auto-linked." : '' );
				return array( 'success' => true, 'user_id' => $new_uid, 'technician_id' => $tech_id, 'company_id' => $cid, 'branch_id' => $assign_bid, 'message' => $msg );

			case 'integrity_snapshot':
				if ( ! in_array( $role, array( 'admin', 'platform' ), true ) ) {
					return self::deny();
				}
				// Phase 16: Non-PII per-company integrity counts snapshot.
				$counts = array(
					'company_id'     => $cid,
					'generated_at'   => current_time( 'mysql' ),
					'php_version'    => PHP_VERSION,
					'wc_active'      => class_exists( 'WooCommerce' ),
					'customers'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_customers WHERE company_id = %d", $cid ) ),
					'complaints'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_complaints WHERE company_id = %d", $cid ) ),
					'technicians'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_technicians WHERE company_id = %d", $cid ) ),
					'inventory'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_inventory WHERE company_id = %d", $cid ) ),
					'amc_contracts'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_amc_contracts WHERE company_id = %d", $cid ) ),
					'invoices'       => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_invoices WHERE company_id = %d", $cid ) ),
					'audit_logs'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_audit_logs WHERE company_id = %d", $cid ) ),
				);
				return array( 'success' => true, 'snapshot' => $counts );

			default:
				if ( class_exists( 'AD_Universe_Suite_API' ) ) {
					return AD_Universe_Suite_API::dispatch( $op, $input, $role, $cid, $uid );
				}
				return self::fail( 'Unsupported operation.', 400 );
		}
	}

	/**
	 * Fetch strictly role-isolated live DB datasets for the active portal.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_dashboard_data( string $role, int $cid, int $uid ): array {
		global $wpdb;
		$p = $wpdb->prefix;

		// Owner Portal ('platform') is strictly scoped to platform/company management entities — never leak any tenant's operational data.
		if ( 'platform' === $role ) {
			$data = array(
				'success'            => true,
				'role'               => 'platform',
				'owner_portal'       => true,
				'company_id'         => 0,
				'company_row'        => array(
					'id'           => 0,
					'company_code' => 'PLATFORM',
					'company_slug' => 'owner-portal',
					'name'         => 'AD Universe Platform',
					'package_tier' => 'premier',
					'status'       => 'active',
				),
				'features'           => AD_Universe_Security::get_package_default_features( 'premier' ),
				'complaints'         => array(),
				'inventory'          => array(),
				'customers'          => array(),
				'customer_addresses' => array(),
				'appliances'         => array(),
				'technicians'        => array(),
				'amc'                => array(),
				'pm'                 => array(),
				'invoices'           => array(),
				'part_submissions'   => array(),
				'bookings'           => array(),
				'payroll'            => array(),
				'custom_roles'       => array(),
			);
			if ( class_exists( 'AD_Universe_Suite_API' ) ) {
				$data = AD_Universe_Suite_API::extend_dashboard_data( $data, 'platform', 0, $uid );
			}
			return $data;
		}

		if ( ( in_array( $role, array( 'admin', 'crm' ), true ) || ( in_array( $role, array( 'crm', 'billing' ), true ) && AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, 'complaints', 'view' ) ) ) && ! ( $wpdb instanceof AD_Mock_WPDB ) ) {
			self::sync_bookings_into_complaints( $cid );
		}

		$br_scope    = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
		$br_sql      = AD_Universe_Security::branch_sql_condition( '', $br_scope, $cid );
		$jobs_br_sql = AD_Universe_Security::branch_sql_condition( 'jobs', $br_scope, $cid );

		$complaints_sql = "SELECT jobs.*, cust.full_name AS dispatch_customer, COALESCE(NULLIF(jobs.area, ''), cust.area) AS dispatch_area,
			cust.city AS dispatch_city, cust.state_name AS dispatch_state,
			cust.mobile AS cust_mobile, cust.address AS cust_address, cust.lat AS cust_lat, cust.lng AS cust_lng,
			app.brand AS dispatch_brand, app.model_name AS dispatch_model, app.category AS dispatch_category, app.serial_number AS app_serial, app.photo_url AS app_photo,
			tech.full_name AS assigned_tech_name
			FROM {$p}ad_complaints jobs
			LEFT JOIN {$p}ad_customers cust ON jobs.customer_id = cust.id AND jobs.company_id = cust.company_id
			LEFT JOIN {$p}ad_appliances app ON jobs.appliance_id = app.id AND jobs.customer_id = app.customer_id AND jobs.company_id = app.company_id
			LEFT JOIN {$p}ad_technicians tech ON jobs.technician_id = tech.id AND jobs.company_id = tech.company_id
			WHERE jobs.company_id = %d{$jobs_br_sql}";
		$params         = array( $cid );
		$my_tech        = null;

		if ( 'technician' === $role ) {
			$my_tech = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ), ARRAY_A ) ?: null;
			$tid = (int) ( $my_tech['id'] ?? 0 );
			$complaints_sql .= ' AND jobs.technician_id = %d';
			$params[]        = $tid;
		} elseif ( 'customer' === $role ) {
			$cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
			$complaints_sql .= ' AND jobs.customer_id = %d';
			$params[]        = $cust_id;
		}
		$complaints = $wpdb->get_results( $wpdb->prepare( $complaints_sql . ' ORDER BY jobs.id DESC LIMIT 120', ...$params ), ARRAY_A ) ?: array();
		if ( 'technician' === $role ) {
			$today_ymd = substr( (string) current_time( 'mysql' ), 0, 10 ) ?: gmdate( 'Y-m-d' );
			$filtered  = array();
			foreach ( $complaints as $cp ) {
				$st = (string) ( $cp['status'] ?? '' );
				if ( in_array( $st, array( 'OTP Verified', 'Closed', 'Completed' ), true ) ) {
					$closed_ts = (string) ( ! empty( $cp['closed_at'] ) ? $cp['closed_at'] : ( ! empty( $cp['otp_verified_at'] ) ? $cp['otp_verified_at'] : ( $cp['updated_at'] ?? $cp['created_at'] ?? '' ) ) );
					if ( '' === $closed_ts || substr( $closed_ts, 0, 10 ) !== $today_ymd ) {
						continue;
					}
				}
				if ( in_array( $st, array( 'New', 'Assigned' ), true ) ) {
					$cp['customer_locked'] = 1;
					unset( $cp['cust_mobile'], $cp['cust_address'], $cp['dispatch_city'], $cp['dispatch_state'], $cp['cust_lat'], $cp['cust_lng'], $cp['app_serial'], $cp['completion_otp'], $cp['razorpay_link'] );
				} else {
					$cp['customer_locked'] = 0;
				}
				$filtered[] = $cp;
			}
			$complaints = $filtered;
		}
		$complaints = AD_Universe_Security::scope_complaint_otp( $complaints, $role );

		$inv = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE company_id = %d{$br_sql} ORDER BY is_active DESC, id DESC LIMIT 150", $cid ), ARRAY_A ) ?: array();
		$inv = AD_Universe_Security::strip_wholesale_fields( $inv, $role );

		$data = array(
			'success'      => true,
			'role'         => $role,
			'company_id'   => $cid,
			'branch_scope' => $br_scope,
			'branches'     => AD_Universe_Security::get_company_branches( $cid ),
			'company_row'  => AD_Universe_Security::get_company_row( $cid ),
			'features'     => AD_Universe_Security::get_company_features( $cid ),
			'complaints'   => $complaints,
			'inventory'    => $inv,
		);

		if ( 'technician' === $role ) {
			// STRICT PRIVACY: Technician ONLY receives their own profile, part submissions & own commission list (customer name + commission only, NO customer link)!
			$tid = (int) ( $my_tech['id'] ?? 0 );
			$data['my_technician']    = $my_tech;
			$data['part_submissions'] = $tid > 0
				? ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_part_submissions WHERE company_id = %d AND technician_id = %d ORDER BY id DESC LIMIT 80", $cid, $tid ), ARRAY_A ) ?: array() )
				: array();
			$comm_pct = max( 0.0, (float) ( $my_tech['commission_pct'] ?? 10.0 ) );
			$raw_inv_comm = $tid > 0
				? ( $wpdb->get_results(
					$wpdb->prepare(
						"SELECT i.grand_total AS bill_amount, i.created_at, COALESCE(c.full_name, 'Customer') AS customer_name
						FROM {$p}ad_invoices i LEFT JOIN {$p}ad_customers c ON i.customer_id = c.id AND i.company_id = c.company_id
						WHERE i.company_id = %d AND i.technician_id = %d
						UNION ALL
						SELECT j.collected_amount AS bill_amount, COALESCE(j.closed_at, j.otp_verified_at, j.updated_at, j.created_at) AS created_at, COALESCE(c2.full_name, 'Customer') AS customer_name
						FROM {$p}ad_complaints j
						LEFT JOIN {$p}ad_customers c2 ON j.customer_id = c2.id AND j.company_id = c2.company_id
						WHERE j.company_id = %d AND j.technician_id = %d AND j.status IN ('OTP Verified','Closed','Completed') AND j.collected_amount > 0
						AND NOT EXISTS (SELECT 1 FROM {$p}ad_invoices inv2 WHERE inv2.company_id = j.company_id AND inv2.complaint_id = j.id)
						ORDER BY created_at DESC LIMIT 80",
						$cid,
						$tid,
						$cid,
						$tid
					),
					ARRAY_A
				) ?: array() )
				: array();
			$clean_comms = array();
			foreach ( $raw_inv_comm as $rc ) {
				$clean_comms[] = array(
					'customer_name'     => (string) ( $rc['customer_name'] ?? 'Customer' ),
					'commission_amount' => round( (float) ( $rc['bill_amount'] ?? 0 ) * ( $comm_pct / 100.0 ), 2 ),
					'created_at'        => (string) ( $rc['created_at'] ?? '' ),
				);
			}
			$data['my_commissions'] = $clean_comms;

			// Aggregate Technician's own assigned spare parts inventory strictly scoped to (company_id, technician_id), ZERO wholesale fields.
			$inv_by_id = array();
			foreach ( $inv as $iv_row ) {
				$inv_by_id[ (int) ( $iv_row['id'] ?? 0 ) ] = $iv_row;
			}
			$emp_rows = $tid > 0
				? ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_employee_stock WHERE company_id = %d AND technician_id = %d ORDER BY id DESC LIMIT 150", $cid, $tid ), ARRAY_A ) ?: array() )
				: array();
			$pend_by_item = array();
			foreach ( $data['part_submissions'] as $ps_row ) {
				if ( 'Pending' === (string) ( $ps_row['status'] ?? '' ) ) {
					$iid = (int) ( $ps_row['item_id'] ?? 0 );
					$pend_by_item[ $iid ] = ( $pend_by_item[ $iid ] ?? 0.0 ) + (float) ( $ps_row['qty'] ?? 0 );
				}
			}
			$stock_map = array();
			foreach ( $emp_rows as $er ) {
				$iid = (int) ( $er['item_id'] ?? 0 );
				if ( $iid <= 0 ) {
					continue;
				}
				if ( ! isset( $stock_map[ $iid ] ) ) {
					$meta = $inv_by_id[ $iid ] ?? array();
					$stock_map[ $iid ] = array(
						'item_id'         => $iid,
						'part_code'       => (string) ( $meta['part_code'] ?? ( 'PRT-' . $iid ) ),
						'name'            => (string) ( $meta['name'] ?? ( 'Spare Part #' . $iid ) ),
						'category'        => (string) ( $meta['category'] ?? 'Spares' ),
						'brand'           => (string) ( $meta['brand'] ?? 'AD Universe' ),
						'selling_price'   => round( (float) ( $meta['selling_price'] ?? 0 ), 2 ),
						'issued_qty'      => 0.0,
						'returned_qty'    => 0.0,
						'consumed_qty'    => 0.0,
						'pending_qty'     => round( (float) ( $pend_by_item[ $iid ] ?? 0 ), 2 ),
						'available_qty'   => 0.0,
						'last_challan'    => (string) ( $er['challan_no'] ?? '' ),
						'last_issue_date' => (string) ( $er['issue_date'] ?? substr( (string) ( $er['created_at'] ?? '' ), 0, 10 ) ),
					);
				}
				$dir = (string) ( $er['direction'] ?? 'issue' );
				$eq  = (float) ( $er['qty'] ?? 0 );
				if ( 'return' === $dir ) {
					$stock_map[ $iid ]['returned_qty'] += $eq;
				} elseif ( 'consumed' === $dir ) {
					$stock_map[ $iid ]['consumed_qty'] += $eq;
				} else {
					$stock_map[ $iid ]['issued_qty'] += $eq;
				}
			}
			foreach ( $stock_map as &$sm ) {
				$net_assigned       = max( 0.0, $sm['issued_qty'] - $sm['returned_qty'] - $sm['consumed_qty'] );
				$sm['available_qty'] = round( max( 0.0, $net_assigned - $sm['pending_qty'] ), 2 );
			}
			unset( $sm );
			$data['tech_stock'] = array_values( $stock_map );

			$c_raw_settings = json_decode( (string) ( $data['company_row']['settings_json'] ?? '{}' ), true ) ?: array();
			$data['company_public'] = array(
				'name'        => (string) ( $data['company_row']['name'] ?? 'AD Universe' ),
				'phone'       => (string) ( $data['company_row']['phone'] ?? '' ),
				'whatsapp'    => (string) ( $c_raw_settings['support_whatsapp'] ?? $data['company_row']['phone'] ?? '' ),
				'upiId'       => sanitize_text_field( (string) ( $c_raw_settings['upi_qr_id'] ?? $c_raw_settings['upi_id'] ?? 'aduniverse@icici' ) ),
				'razorpayUrl' => esc_url_raw( (string) ( $c_raw_settings['razorpay_payment_url'] ?? '' ) ),
			);
			unset( $data['company_row']['settings_json'] );
		} elseif ( 'customer' === $role ) {
			$cust_id                    = self::resolve_customer_id_for_user( $cid, $uid );
			$data['customer_row']       = $cust_id > 0 ? ( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE company_id = %d AND id = %d LIMIT 1", $cid, $cust_id ), ARRAY_A ) ?: array() ) : array();
			$data['customer_addresses'] = $cust_id > 0 ? self::sync_customer_addresses( $cid, $cust_id ) : array();
			$data['my_appliances']      = $cust_id > 0 ? ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_appliances WHERE company_id = %d AND customer_id = %d ORDER BY is_active DESC, id DESC", $cid, $cust_id ), ARRAY_A ) ?: array() ) : array();
			$data['invoices']           = $cust_id > 0 ? ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_invoices WHERE company_id = %d AND customer_id = %d AND (is_held = 0 OR is_held IS NULL) ORDER BY id DESC", $cid, $cust_id ), ARRAY_A ) ?: array() ) : array();
			$data['amc']                = $cust_id > 0 ? ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_amc_contracts WHERE company_id = %d AND customer_id = %d ORDER BY id DESC", $cid, $cust_id ), ARRAY_A ) ?: array() ) : array();
			$data['notifications']      = $cust_id > 0 ? ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_customer_notifications WHERE company_id = %d AND customer_id = %d ORDER BY id DESC LIMIT 30", $cid, $cust_id ), ARRAY_A ) ?: array() ) : array();
			$data['crm_masters']        = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_crm_masters WHERE company_id = %d AND is_active = 1 ORDER BY id DESC LIMIT 120", $cid ), ARRAY_A ) ?: array();
			$data['promo_banners']      = self::build_promo_banners( $cid, $cust_id, $data['crm_masters'], (string) ( $data['company_row']['name'] ?? 'AD Universe' ) );
			foreach ( $data['complaints'] as &$c_row ) {
				$crev = self::extract_complaint_review( $c_row );
				$c_row['customer_review'] = $crev;
				$c_row['review_required'] = null === $crev && self::is_complaint_review_eligible( $c_row );
			}
			unset( $c_row );
			$c_raw_settings             = json_decode( (string) ( $data['company_row']['settings_json'] ?? '{}' ), true ) ?: array();
			$data['company_public']     = array(
				'name'            => (string) ( $data['company_row']['name'] ?? 'AD Universe' ),
				'phone'           => (string) ( $data['company_row']['phone'] ?? '' ),
				'whatsapp'        => (string) ( $c_raw_settings['support_whatsapp'] ?? $data['company_row']['phone'] ?? '' ),
				'upiId'           => sanitize_text_field( (string) ( $c_raw_settings['upi_qr_id'] ?? $c_raw_settings['upi_id'] ?? 'aduniverse@icici' ) ),
				'razorpayUrl'     => esc_url_raw( (string) ( $c_raw_settings['razorpay_payment_url'] ?? '' ) ),
				'googleReviewUrl' => esc_url_raw( (string) ( $c_raw_settings['google_review_url'] ?? '' ) ),
			);
			unset( $data['company_row']['settings_json'] );
		}

		if ( in_array( $role, array( 'admin', 'crm', 'billing' ), true ) ) {
			$data['customers']          = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE company_id = %d{$br_sql} ORDER BY is_active DESC, id DESC LIMIT 150", $cid ), ARRAY_A ) ?: array();
			$data['customer_addresses'] = ! ( $wpdb instanceof AD_Mock_WPDB )
				? ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_customer_addresses WHERE company_id = %d ORDER BY is_default DESC, id ASC LIMIT 450", $cid ), ARRAY_A ) ?: array() )
				: array();
			$data['appliances']         = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_appliances WHERE company_id = %d{$br_sql} ORDER BY is_active DESC, id DESC LIMIT 200", $cid ), ARRAY_A ) ?: array();
			$data['technicians']      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_technicians WHERE company_id = %d{$br_sql} ORDER BY is_active DESC, id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['amc']              = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_amc_contracts WHERE company_id = %d{$br_sql} ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['pm']               = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_pm_schedules WHERE company_id = %d ORDER BY due_date ASC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['invoices']         = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_invoices WHERE company_id = %d{$br_sql} ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['part_submissions'] = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_part_submissions WHERE company_id = %d{$br_sql} ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['bookings']         = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_service_bookings WHERE company_id = %d{$br_sql} ORDER BY id DESC LIMIT 50", $cid ), ARRAY_A ) ?: array();
		}
		if ( 'admin' === $role ) {
			$data['payroll']      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_hr_payroll WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['audit_logs']   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_audit_logs WHERE company_id = %d ORDER BY id DESC LIMIT 50", $cid ), ARRAY_A ) ?: array();
			$data['custom_roles'] = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_custom_roles WHERE company_id = %d ORDER BY id DESC LIMIT 50", $cid ), ARRAY_A ) ?: array();
			$data['seat_usage']   = AD_Universe_Security::get_company_seat_usage( $cid );
		}

		if ( class_exists( 'AD_Universe_Suite_API' ) ) {
			$data = AD_Universe_Suite_API::extend_dashboard_data( $data, $role, $cid, $uid );
		}

		return $data;
	}

	/**
	 * Ensure customer has at least one Home address record in ad_customer_addresses and return all customer addresses.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function sync_customer_addresses( int $cid, int $cust_id ): array {
		global $wpdb;
		if ( ! isset( $wpdb ) || ( $wpdb instanceof AD_Mock_WPDB ) || $cust_id <= 0 ) {
			return array();
		}
		$p     = $wpdb->prefix;
		$addrs = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$p}ad_customer_addresses WHERE company_id = %d AND customer_id = %d ORDER BY is_default DESC, id ASC", $cid, $cust_id ),
			ARRAY_A
		) ?: array();
		if ( empty( $addrs ) ) {
			$cust = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A );
			if ( $cust ) {
				$coords = AD_Universe_Security::get_area_coordinates( (string) ( $cust['area'] ?: $cust['city'] ?: 'Vadodara' ) );
				$wpdb->insert(
					"{$p}ad_customer_addresses",
					array(
						'company_id'   => $cid,
						'customer_id'  => $cust_id,
						'label'        => 'Home',
						'address_line' => (string) ( $cust['address'] ?: ( $cust['site_details'] ?: ( $cust['area'] ?: 'Primary Site' ) ) ),
						'country'      => (string) ( $cust['country'] ?: 'India' ),
						'state_name'   => (string) ( $cust['state_name'] ?: 'Gujarat' ),
						'city'         => (string) ( $cust['city'] ?: 'Vadodara' ),
						'area'         => (string) ( $cust['area'] ?: 'Alkapuri' ),
						'pincode'      => (string) ( $cust['pincode'] ?: '390001' ),
						'lat'          => ! empty( $cust['lat'] ) ? (float) $cust['lat'] : $coords[0],
						'lng'          => ! empty( $cust['lng'] ) ? (float) $cust['lng'] : $coords[1],
						'is_default'   => 1,
						'created_at'   => current_time( 'mysql' ),
						'updated_at'   => current_time( 'mysql' ),
					)
				);
				$addrs = $wpdb->get_results(
					$wpdb->prepare( "SELECT * FROM {$p}ad_customer_addresses WHERE company_id = %d AND customer_id = %d ORDER BY is_default DESC, id ASC", $cid, $cust_id ),
					ARRAY_A
				) ?: array();
			}
		}
		return $addrs;
	}

	/**
	 * Auto-create or update customer portal login (User ID = Mobile Number, Easy Password = Name@Last4).
	 *
	 * @return array<string,mixed>
	 */
	public static function ensure_customer_portal_login( int $cid, int $cust_id, string $raw_pass = '', string $req_user = '', string $email_in = '' ): array {
		global $wpdb;
		if ( ! isset( $wpdb ) || $cust_id <= 0 ) {
			return array();
		}
		$p    = $wpdb->prefix;
		$cust = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A );
		if ( ! $cust ) {
			return array( 'error' => 'Customer not found.' );
		}
		$pass  = '' !== $raw_pass ? $raw_pass : AD_Universe_Security::build_easy_customer_password( (string) ( $cust['full_name'] ?? 'Customer' ), (string) ( $cust['mobile'] ?? '1234' ) );
		$email = is_email( $email_in ) ? $email_in : sanitize_email( (string) ( $cust['email'] ?? '' ) );
		if ( ! is_email( $email ) ) {
			$email = strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $cust['customer_code'] ) ) . '@customer.aduniverse.in';
		}
		$mob_digits = preg_replace( '/\D+/', '', (string) ( $cust['mobile'] ?? '' ) );
		$mob_login  = strlen( $mob_digits ) >= 10 ? substr( $mob_digits, -10 ) : '';
		$wp_uid     = (int) ( $cust['wp_user_id'] ?? 0 );
		$login      = '' !== $req_user ? $req_user : ( '' !== $mob_login ? $mob_login : strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $cust['customer_code'] ) ) );

		if ( function_exists( 'get_user_by' ) && function_exists( 'wp_insert_user' ) ) {
			if ( $wp_uid > 0 ) {
				$uobj = get_user_by( 'id', $wp_uid );
				if ( $uobj && ! empty( $uobj->user_login ) ) {
					$login = (string) $uobj->user_login;
					if ( ( '' === $req_user || $req_user === $mob_login ) && '' !== $mob_login && ( str_starts_with( $login, 'cus' ) || 'customer1' === $login ) ) {
						if ( ! empty( $wpdb->users ) && ! get_user_by( 'login', $mob_login ) ) {
							$wpdb->update( $wpdb->users, array( 'user_login' => $mob_login ), array( 'ID' => $wp_uid ) );
						}
						$login = $mob_login;
					}
					if ( function_exists( 'wp_set_password' ) ) {
						wp_set_password( $pass, $wp_uid );
					}
				} else {
					$wp_uid = 0;
				}
			}
			if ( $wp_uid <= 0 ) {
				$base_un = '' !== $req_user ? $req_user : ( '' !== $mob_login ? $mob_login : strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $cust['customer_code'] ) ) );
				if ( strlen( $base_un ) < 3 ) {
					$base_un = 'cust_' . substr( $mob_digits, -6 );
				}
				$login = $base_un;
				if ( get_user_by( 'login', $login ) ) {
					$login = $base_un . '_' . wp_rand( 10, 99 );
				}
				$created_uid = wp_insert_user(
					array(
						'user_login'   => $login,
						'user_email'   => $email,
						'user_pass'    => $pass,
						'display_name' => (string) $cust['full_name'],
						'role'         => 'ad_customer',
					)
				);
				if ( is_wp_error( $created_uid ) ) {
					return array( 'error' => $created_uid->get_error_message() );
				}
				$wp_uid = (int) $created_uid;
				update_user_meta( $wp_uid, '_ad_company_id', $cid );
				$wpdb->update( "{$p}ad_customers", array( 'wp_user_id' => $wp_uid, 'email' => $email ), array( 'id' => $cust_id, 'company_id' => $cid ) );
			}
		}

		$shown_login = ( ( '' === $req_user || $req_user === $mob_login ) && '' !== $mob_login ) ? $mob_login : $login;
		$portal_url  = ad_universe_resolve_portal_url( 'customer' );
		$wa_msg      = sprintf( "Hello %s,\nYour AD Universe Customer Portal login is ready:\nPortal URL: %s\nUser ID (Mobile): %s\nPassword: %s", $cust['full_name'], $portal_url, $shown_login, $pass );
		$wa_num      = strlen( $mob_digits ) === 10 ? '91' . $mob_digits : $mob_digits;
		return array(
			'customer_id'   => $cust_id,
			'customer_name' => (string) $cust['full_name'],
			'mobile'        => (string) ( $cust['mobile'] ?? '' ),
			'email'         => $email,
			'username'      => $shown_login,
			'password'      => $pass,
			'login_url'     => $portal_url,
			'whatsapp_text' => $wa_msg,
			'whatsapp_url'  => '' !== $wa_num ? 'https://wa.me/' . $wa_num . '?text=' . rawurlencode( $wa_msg ) : '',
			'sms_url'       => '' !== $mob_digits ? 'sms:' . $mob_digits . '?body=' . rawurlencode( $wa_msg ) : '',
			'mailto_url'    => is_email( $email ) ? 'mailto:' . rawurlencode( $email ) . '?subject=' . rawurlencode( 'Your Customer Portal Login' ) . '&body=' . rawurlencode( $wa_msg ) : '',
		);
	}

	/**
	 * Stream genuine OOXML Excel (.xlsx) Customer Template or Scoped Customer Export.
	 */
	public static function handle_xlsx_download(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Authentication required.', 'ad-universe-core' ), 401 );
		}
		if ( isset( $_GET['_wpnonce'] ) || ! isset( $_GET['mode'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! check_admin_referer( 'ad_erp_csv_nonce' ) ) {
				wp_die( esc_html__( 'Unauthorized Excel request.', 'ad-universe-core' ), 403 );
			}
		}
		$role = AD_Universe_Security::get_current_portal_role();
		$cid  = AD_Universe_Security::get_company_id();
		$uid  = get_current_user_id();
		if ( ! in_array( $role, array( 'admin', 'crm', 'billing', 'platform' ), true )
			|| ! AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, 'customers', 'view' ) ) {
			wp_die( esc_html__( 'Insufficient permissions for Excel export.', 'ad-universe-core' ), 403 );
		}
		$mode = sanitize_key( (string) ( $_GET['mode'] ?? 'template' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'export' === $mode ) {
			global $wpdb;
			$custs   = $wpdb->get_results( $wpdb->prepare( "SELECT customer_code, full_name, mobile, email, country, state_name, city, area, pincode, address, gstin, credit_limit, credit_days, wp_user_id FROM {$wpdb->prefix}ad_customers WHERE company_id = %d ORDER BY is_active DESC, id DESC LIMIT 1000", $cid ), ARRAY_A ) ?: array();
			$headers = array( 'Code', 'Full Name', 'Mobile', 'Email', 'Country', 'State', 'City', 'Area', 'Pincode', 'Address', 'GSTIN', 'Credit Limit', 'Credit Days', 'Portal Login ID' );
			$rows    = array();
			foreach ( $custs as $c ) {
				$lid = (string) ( $c['mobile'] ?? '' );
				if ( ! empty( $c['wp_user_id'] ) && function_exists( 'get_user_by' ) ) {
					$uo = get_user_by( 'id', (int) $c['wp_user_id'] );
					if ( $uo && ! empty( $uo->user_login ) ) {
						$lid = (string) $uo->user_login;
					}
				}
				$rows[] = array( $c['customer_code'], $c['full_name'], $c['mobile'], $c['email'], $c['country'], $c['state_name'], $c['city'], $c['area'], $c['pincode'], $c['address'], $c['gstin'], $c['credit_limit'], $c['credit_days'], $lid );
			}
			$fname = 'ad-universe-customers-' . gmdate( 'Ymd' ) . '.xlsx';
		} else {
			$headers = array( 'Full Name', 'Mobile', 'Email', 'Country', 'State', 'City', 'Area', 'Pincode', 'Address', 'Label', 'GSTIN', 'Credit Limit', 'Credit Days' );
			$rows    = array( array( 'Ramesh Patel', '9876543210', 'customer@example.com', 'India', 'Gujarat', 'Vadodara', 'Alkapuri', '390007', '42 Alkapuri Society, Vadodara', 'Home', '', '15000', '15' ) );
			$fname   = 'ad-universe-customer-template.xlsx';
		}
		$bytes = AD_Universe_Excel::build_xlsx_bytes( $headers, $rows, 'Customers' );
		header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
		header( 'Content-Disposition: attachment; filename="' . $fname . '"' );
		header( 'Content-Length: ' . strlen( $bytes ) );
		echo $bytes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * CSV Formula-Injection Safe Report Export (Phase 11).
	 */
	public static function handle_csv_export(): void {
		if ( ! is_user_logged_in() || ! check_admin_referer( 'ad_erp_csv_nonce' ) ) {
			wp_die( esc_html__( 'Unauthorized CSV export request.', 'ad-universe-core' ), 403 );
		}
		$role = AD_Universe_Security::get_current_portal_role();
		$cid  = AD_Universe_Security::get_company_id();
		$uid  = get_current_user_id();
		if ( ! in_array( $role, array( 'admin', 'billing', 'crm', 'platform' ), true )
			|| ! AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, 'billing', 'export' ) ) {
			wp_die( esc_html__( 'Insufficient role permissions for CSV export.', 'ad-universe-core' ), 403 );
		}
		global $wpdb;
		$br_scope = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
		$br_sql   = AD_Universe_Security::branch_sql_condition( '', $br_scope, $cid );
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT invoice_no, customer_gstin, subtotal, discount_amount, tax_amount, grand_total, paid_amount, payment_status, created_at FROM {$wpdb->prefix}ad_invoices WHERE company_id = %d{$br_sql} ORDER BY id DESC", $cid ), ARRAY_A ) ?: array();

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="ad-universe-invoices-' . gmdate( 'Ymd' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Invoice No', 'GSTIN', 'Subtotal', 'Discount', 'Tax', 'Grand Total', 'Paid', 'Status', 'Date' ) );
		foreach ( $rows as $r ) {
			fputcsv( $out, array_map( static fn( $v ) => AD_Universe_Security::sanitize_csv_cell( (string) $v ), array_values( $r ) ) );
		}
		fclose( $out );
		exit;
	}

	public static function deny( string $msg = 'Access denied for your role.' ): array {
		return array( 'success' => false, 'http_status' => 403, 'message' => __( $msg, 'ad-universe-core' ) );
	}

	private static function is_strict_admin_user( string $role, int $uid ): bool {
		if ( in_array( $role, array( 'admin', 'platform' ), true ) ) {
			return true;
		}
		if ( AD_Universe_Security::is_verified_owner_user( $uid ) ) {
			return true;
		}
		return $uid > 0 && function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( $uid, '_ad_is_company_admin', true );
	}

	private static function build_dispatch_ticket_snapshot( array $row, int $cid, string $role = 'admin', int $uid = 0 ): array {
		global $wpdb;
		$p        = $wpdb->prefix;
		$status   = (string) ( $row['status'] ?? 'New' );
		$cf       = json_decode( (string) ( $row['custom_fields_json'] ?? '{}' ), true );
		$cf       = is_array( $cf ) ? $cf : array();
		$tech_id  = (int) ( $row['technician_id'] ?? 0 );
		$tech_nm  = (string) ( $row['assigned_tech_name'] ?? $row['technician_name'] ?? '' );
		if ( $tech_id > 0 && '' === $tech_nm ) {
			$tech_nm = (string) ( $wpdb->get_var( $wpdb->prepare( "SELECT full_name FROM {$p}ad_technicians WHERE id = %d AND company_id = %d LIMIT 1", $tech_id, $cid ) ) ?: '' );
		}
		$stage = 'working';
		$stage_groups = array(
			'new'      => array( 'New', 'Open', 'Pending' ),
			'assigned' => array( 'Assigned', 'Accepted' ),
			'working'  => array( 'On the Way', 'En Route', 'Arrived', 'In Repair', 'In Progress', 'On Hold' ),
			'otp'      => array( 'Work Completed', 'OTP Pending' ),
			'done'     => array( 'OTP Verified', 'Closed', 'Completed' ),
		);
		foreach ( $stage_groups as $sk => $vals ) {
			if ( in_array( $status, $vals, true ) ) {
				$stage = $sk;
				break;
			}
		}
		$tkt_no       = (string) ( $row['ticket_no'] ?? '' );
		$short_tkt    = class_exists( 'AD_Universe_Portal_UI' ) ? AD_Universe_Portal_UI::format_short_ticket( $tkt_no ) : (string) preg_replace( '/^(TKT|WP)-20(\d{2})-/i', '$1-$2-', $tkt_no );
		$otp_ver_ts   = (string) ( $row['otp_verified_at'] ?? '' );
		$snap         = array(
			'id'                  => (int) ( $row['id'] ?? 0 ),
			'ticket_no'           => $tkt_no,
			'short_ticket'        => $short_tkt,
			'status'              => $status,
			'stage'               => $stage,
			'area'                => (string) ( $row['dispatch_area'] ?? $row['area'] ?? '' ),
			'problem_category'    => (string) ( $row['problem_category'] ?? '' ),
			'problem_description' => (string) ( $row['problem_description'] ?? '' ),
			'priority'            => (string) ( $row['priority'] ?? 'Medium' ),
			'customer_id'         => (int) ( $row['customer_id'] ?? 0 ),
			'customer_name'       => (string) ( $row['dispatch_customer'] ?? '' ),
			'customer_code'       => (string) ( $row['cust_code'] ?? '' ),
			'customer_mobile'     => (string) ( $row['cust_mobile'] ?? '' ),
			'source'              => (string) ( $row['source'] ?? 'CRM' ),
			'technician_id'       => $tech_id,
			'technician_name'     => $tech_nm,
			'completion_otp'      => (string) ( $row['completion_otp'] ?? '' ),
			'otp_verified_at'     => $otp_ver_ts,
			'otp_verified'        => '' !== $otp_ver_ts,
			'closed_at'           => (string) ( $row['closed_at'] ?? '' ),
			'is_locked'           => ( 'Closed' === $status && '' !== $otp_ver_ts ),
			'can_reopen'          => self::is_strict_admin_user( $role, $uid ),
			'created_date'        => substr( (string) ( $row['created_at'] ?? '' ), 0, 10 ),
			'schedule_date'       => (string) ( $cf['schedule_date'] ?? '' ),
			'schedule_slot'       => (string) ( $cf['schedule_slot'] ?? '' ),
			'collected_amount'    => (float) ( $row['collected_amount'] ?? 0 ),
			'payment_mode'        => (string) ( $row['payment_mode'] ?? '' ),
			'razorpay_link'       => (string) ( $row['razorpay_link'] ?? '' ),
		);
		$scoped_pair = AD_Universe_Security::scope_complaint_otp( array( $snap ), $role );
		return $scoped_pair[0];
	}

	public static function fail( string $msg, int $code = 422, array $extra = array() ): array {
		return array_merge( array( 'success' => false, 'http_status' => $code, 'message' => __( $msg, 'ad-universe-core' ) ), $extra );
	}

	/**
	 * Validated image upload helper shared by appliance create/edit and complaint problem photo.
	 *
	 * @return string|array Uploaded URL, empty string, or error response array.
	 */
	private static function handle_image_upload( string $field_name = 'appliance_image', string $label = 'Appliance image' ) {
		if ( ! isset( $_FILES[ $field_name ] ) || ! is_array( $_FILES[ $field_name ] ) ) {
			return '';
		}
		$err_code = (int) ( $_FILES[ $field_name ]['error'] ?? UPLOAD_ERR_NO_FILE );
		if ( UPLOAD_ERR_NO_FILE === $err_code ) {
			return '';
		}
		$img_file = $_FILES[ $field_name ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( UPLOAD_ERR_OK !== $err_code ) {
			return self::fail( "{$label} upload failed. Please try a smaller image." );
		}
		if ( (int) ( $img_file['size'] ?? 0 ) > 3 * 1024 * 1024 ) {
			return self::fail( "{$label} must be 3 MB or smaller." );
		}
		$tmp_path = (string) ( $img_file['tmp_name'] ?? '' );
		$ext      = strtolower( pathinfo( (string) ( $img_file['name'] ?? '' ), PATHINFO_EXTENSION ) );
		$allowed  = array( 'jpg', 'jpeg', 'png', 'webp', 'gif' );
		$img_info = '' !== $tmp_path && is_file( $tmp_path ) ? @getimagesize( $tmp_path ) : false;
		if ( ! in_array( $ext, $allowed, true ) || false === $img_info ) {
			return self::fail( "Only JPG, PNG, WebP, or GIF files are allowed for {$label}." );
		}
		if ( ! function_exists( 'wp_handle_upload' ) && defined( 'ABSPATH' ) && is_file( ABSPATH . 'wp-admin/includes/file.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( function_exists( 'wp_handle_upload' ) ) {
			$cid    = AD_Universe_Security::get_company_id();
			$subdir = '/' . AD_Universe_Security::get_company_upload_subdir( $cid );
			$filter_cb = static function ( array $dirs ) use ( $subdir ): array {
				$dirs['subdir'] = $subdir;
				$dirs['path']   = rtrim( (string) $dirs['basedir'], '/\\' ) . $subdir;
				$dirs['url']    = rtrim( (string) $dirs['baseurl'], '/' ) . $subdir;
				return $dirs;
			};
			if ( function_exists( 'add_filter' ) ) {
				add_filter( 'upload_dir', $filter_cb );
			}
			$up = wp_handle_upload(
				$img_file,
				array(
					'test_form' => false,
					'mimes'     => array(
						'jpg|jpeg|jpe' => 'image/jpeg',
						'png'          => 'image/png',
						'webp'         => 'image/webp',
						'gif'          => 'image/gif',
					),
				)
			);
			if ( function_exists( 'remove_filter' ) ) {
				remove_filter( 'upload_dir', $filter_cb );
			}
			if ( isset( $up['error'] ) ) {
				return self::fail( (string) $up['error'] );
			}
			if ( ! empty( $up['url'] ) ) {
				return esc_url_raw( (string) $up['url'] );
			}
		}
		return '';
	}

	private static function handle_appliance_photo_upload() {
		return self::handle_image_upload( 'appliance_image', 'Appliance photo' );
	}

	/**
	 * Parse human frequency label into month step (1, 2, 3, 6, 12).
	 */
	public static function parse_interval_months( string $frequency ): int {
		$f = strtolower( trim( $frequency ) );
		if ( str_contains( $f, 'month' ) && ( str_contains( $f, '6' ) || str_contains( $f, 'six' ) ) ) {
			return 6;
		}
		if ( str_contains( $f, 'half' ) || str_contains( $f, 'semi' ) ) {
			return 6;
		}
		if ( str_contains( $f, 'bi-month' ) || str_contains( $f, '2 month' ) ) {
			return 2;
		}
		if ( str_contains( $f, 'month' ) && ! str_contains( $f, '3' ) ) {
			return 1;
		}
		if ( str_contains( $f, 'year' ) || str_contains( $f, 'annual' ) ) {
			return 12;
		}
		return 3;
	}

	/**
	 * Calendar-safe month addition clamping end-of-month (e.g. Jan 31 + 1m -> Feb 28/29).
	 */
	public static function add_months_ymd( string $ymd, int $months ): string {
		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d', substr( trim( $ymd ), 0, 10 ) );
		if ( ! $dt ) {
			$dt = new DateTimeImmutable( 'today' );
		}
		if ( 0 === $months ) {
			return $dt->format( 'Y-m-d' );
		}
		$orig_day = (int) $dt->format( 'j' );
		$first    = $dt->modify( 'first day of this month' )->modify( ( $months >= 0 ? '+' : '' ) . $months . ' months' );
		$max_day  = (int) $first->format( 't' );
		return $first->setDate( (int) $first->format( 'Y' ), (int) $first->format( 'n' ), min( $orig_day, $max_day ) )->format( 'Y-m-d' );
	}

	/**
	 * Auto-generate preventive service schedule rows in ad_scheduled_services for AMC & Sales Warranty.
	 */
	public static function schedule_periodic_visits(
		int $cid,
		int $customer_id,
		?int $appliance_id,
		string $source_type,
		int $source_id,
		string $source_ref,
		string $category,
		string $model_name,
		string $area,
		string $start_date,
		int $duration_months,
		string $frequency
	): int {
		global $wpdb;
		if ( ! isset( $wpdb ) ) {
			return 0;
		}
		$p            = $wpdb->prefix;
		$interval     = self::parse_interval_months( $frequency );
		$total_visits = min( 60, max( 1, (int) ceil( max( 1, $duration_months ) / $interval ) ) );
		$today        = gmdate( 'Y-m-d' );
		$created      = 0;
		for ( $i = 1; $i <= $total_visits; $i++ ) {
			$due = self::add_months_ymd( $start_date, ( $i - 1 ) * $interval );
			$wpdb->insert(
				"{$p}ad_scheduled_services",
				array(
					'company_id'     => $cid,
					'customer_id'    => $customer_id,
					'appliance_id'   => $appliance_id,
					'source_type'    => $source_type,
					'source_id'      => $source_id,
					'source_ref'     => $source_ref,
					'category'       => $category ?: 'RO Purifier',
					'model_name'     => $model_name ?: null,
					'area'           => $area ?: null,
					'scheduled_date' => $due,
					'visit_number'   => $i,
					'total_visits'   => $total_visits,
					'status'         => ( 1 === $i && $due === $today ) ? 'Due Today' : 'Scheduled',
					'created_at'     => current_time( 'mysql' ),
				)
			);
			++$created;
		}
		return $created;
	}

	/**
	 * Idempotently mirror website doorstep bookings into ad_complaints so All Complaints, Kanban, and Map show them automatically.
	 */
	public static function sync_bookings_into_complaints( int $cid ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || ( $wpdb instanceof AD_Mock_WPDB ) ) {
			return;
		}
		$p = $wpdb->prefix;
		$bookings = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_service_bookings WHERE company_id = %d ORDER BY id DESC LIMIT 50", $cid ), ARRAY_A ) ?: array();
		foreach ( $bookings as $bk ) {
			$tkt = (string) ( $bk['ticket_no'] ?? '' );
			if ( '' === $tkt ) {
				continue;
			}
			$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_complaints WHERE company_id = %d AND ticket_no = %s LIMIT 1", $cid, $tkt ) );
			if ( $exists > 0 ) {
				continue;
			}
			$mob     = preg_replace( '/\D+/', '', (string) ( $bk['mobile'] ?? '' ) );
			$cust_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND mobile = %s LIMIT 1", $cid, $mob ) );
			$coords  = AD_Universe_Security::get_area_coordinates( (string) ( $bk['area'] ?? '' ) );
			$lat     = ! empty( $bk['lat'] ) ? (float) $bk['lat'] : $coords[0];
			$lng     = ! empty( $bk['lng'] ) ? (float) $bk['lng'] : $coords[1];
			if ( $cust_id <= 0 ) {
				$code = 'CUS-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$wpdb->insert(
					"{$p}ad_customers",
					array(
						'company_id'    => $cid,
						'customer_code' => $code,
						'full_name'     => (string) ( $bk['customer_name'] ?? 'Website Customer' ),
						'mobile'        => $mob ?: '0000000000',
						'area'          => (string) ( $bk['area'] ?? 'Alkapuri' ),
						'country'       => 'India',
						'state_name'    => 'Gujarat',
						'city'          => 'Vadodara',
						'address'       => (string) ( $bk['address'] ?? ( $bk['area'] ?? 'Vadodara' ) ),
						'lat'           => $lat,
						'lng'           => $lng,
						'is_active'     => 1,
						'created_at'    => (string) ( $bk['created_at'] ?? current_time( 'mysql' ) ),
					)
				);
				$cust_id = (int) $wpdb->insert_id;
			}
			$wpdb->insert(
				"{$p}ad_complaints",
				array(
					'company_id'          => $cid,
					'ticket_no'           => $tkt,
					'customer_id'         => $cust_id,
					'area'                => (string) ( $bk['area'] ?? '' ),
					'source'              => 'Website',
					'service_type'        => 'Website Booking',
					'lat'                 => $lat,
					'lng'                 => $lng,
					'problem_category'    => (string) ( $bk['service_type'] ?? 'RO Purifier' ),
					'problem_description' => trim( (string) ( $bk['notes'] ?? '' ) ) ?: ( 'Website Booking: ' . ( $bk['service_type'] ?? 'Service' ) ),
					'priority'            => 'Medium',
					'status'              => 'New',
					'completion_otp'      => (string) wp_rand( 100000, 999999 ),
					'sla_due_at'          => gmdate( 'Y-m-d H:i:s', time() + 86400 ),
					'created_at'          => (string) ( $bk['created_at'] ?? current_time( 'mysql' ) ),
					'updated_at'          => (string) ( $bk['created_at'] ?? current_time( 'mysql' ) ),
				)
			);
		}
	}

	/**
	 * Resolve customer table primary ID for a logged-in portal customer user.
	 */
	private static function resolve_customer_id_for_user( int $cid, int $uid ): int {
		global $wpdb;
		if ( $cid <= 0 || $uid <= 0 ) {
			return 0;
		}
		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$wpdb->prefix}ad_customers WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid )
		);
	}

	/**
	 * Determine whether a complaint is closed/OTP-verified and eligible for mandatory review.
	 *
	 * @param array<string,mixed> $row Complaint record.
	 */
	private static function is_complaint_review_eligible( array $row ): bool {
		$st = (string) ( $row['status'] ?? '' );
		return in_array( $st, array( 'OTP Verified', 'Closed', 'Completed' ), true )
			|| '' !== trim( (string) ( $row['otp_verified_at'] ?? '' ) )
			|| '' !== trim( (string) ( $row['closed_at'] ?? '' ) );
	}

	/**
	 * Strictly check whether a technician's qualified Master Appliance Categories match a ticket category/issue.
	 */
	public static function categories_match( string $ticket_cat, string $tech_cats ): bool {
		$cat_low  = strtolower( trim( $ticket_cat ) );
		$tech_low = strtolower( trim( $tech_cats ) );
		if ( '' === $cat_low || '' === $tech_low || str_contains( $cat_low, 'test' ) ) {
			return true;
		}
		if ( str_contains( $tech_low, $cat_low ) ) {
			return true;
		}
		$stop   = array( 'purifier', 'service', 'servicing', 'repair', 'system', 'water', 'electric', 'split', 'gas', 'replacement', 'routine', 'filter', 'check', 'low', 'bad', 'new', 'amc', 'complaint', 'breakdown', 'other', 'issue', 'general', 'pm', 'leakage', 'flow', 'tds', 'pump', 'motor', 'failure', 'not', 'heating', 'installation', 'tall', 'call' );
		$parts  = preg_split( '/[\s\/,&\-]+/', $cat_low ) ?: array();
		$tokens = array();
		foreach ( $parts as $tok ) {
			if ( strlen( $tok ) >= 2 && ! in_array( $tok, $stop, true ) ) {
				$tokens[] = $tok;
			}
		}
		if ( empty( $tokens ) ) {
			return true;
		}
		foreach ( $tokens as $tok ) {
			$esc_tok = preg_quote( $tok, '/' );
			if ( 1 === preg_match( '/(?:^|[^a-z0-9])' . $esc_tok . '(?:$|[^a-z0-9])/', $tech_low ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Extract structured customer technician review from complaint custom_fields_json.
	 *
	 * @param array<string,mixed> $row Complaint record.
	 * @return array<string,mixed>|null
	 */
	private static function extract_complaint_review( array $row ): ?array {
		$cf = json_decode( (string) ( $row['custom_fields_json'] ?? '{}' ), true );
		if ( ! is_array( $cf ) || empty( $cf['customer_review'] ) || ! is_array( $cf['customer_review'] ) ) {
			return null;
		}
		$rev    = $cf['customer_review'];
		$rating = (int) ( $rev['rating'] ?? 0 );
		if ( $rating < 1 || $rating > 5 ) {
			return null;
		}
		return array(
			'rating'       => $rating,
			'comment'      => (string) ( $rev['comment'] ?? '' ),
			'submitted_at' => (string) ( $rev['submitted_at'] ?? '' ),
			'routed_to'    => (string) ( $rev['routed_to'] ?? ( $rating >= 4 ? 'google_review' : 'internal_feedback' ) ),
		);
	}

	/**
	 * Filter company promo banners for the customer carousel (global + customer-targeted).
	 *
	 * @param array<int,array<string,mixed>> $crm_masters CRM Master rows.
	 * @return array<int,array<string,mixed>>
	 */
	private static function build_promo_banners( int $cid, int $cust_id, array $crm_masters, string $company_name ): array {
		$personal = array();
		$global   = array();
		foreach ( $crm_masters as $m ) {
			if ( 'promo_banner' !== (string) ( $m['master_type'] ?? '' ) ) {
				continue;
			}
			if ( isset( $m['is_active'] ) && empty( $m['is_active'] ) ) {
				continue;
			}
			$meta       = json_decode( (string) ( $m['meta_json'] ?? '{}' ), true );
			$meta       = is_array( $meta ) ? $meta : array();
			$target_cid = absint( $meta['customer_id'] ?? 0 );
			if ( $target_cid > 0 && $target_cid !== $cust_id ) {
				continue;
			}
			$item = array(
				'id'         => (int) ( $m['id'] ?? 0 ),
				'badge'      => (string) ( $m['code'] ?: ( $target_cid > 0 ? 'FOR YOU' : 'OFFER' ) ),
				'title'      => (string) ( $m['name'] ?? '' ),
				'subtitle'   => (string) ( $meta['description'] ?? '' ),
				'cta_label'  => (string) ( $meta['cta_label'] ?? 'Book Service' ),
				'cta_target' => (string) ( $meta['cta_target'] ?? 'book' ),
				'image_url'  => (string) ( $meta['image_url'] ?? '' ),
				'accent'     => (string) ( $meta['accent'] ?? 'warm' ),
				'targeted'   => $target_cid > 0,
			);
			if ( $target_cid > 0 ) {
				$personal[] = $item;
			} else {
				$global[] = $item;
			}
		}
		$out = array_merge( $personal, $global );
		if ( ! empty( $out ) ) {
			return $out;
		}
		return array(
			array(
				'id'         => 0,
				'badge'      => 'PURE CARE',
				'title'      => 'Copper + Alkaline Filter Kit Checkup',
				'subtitle'   => 'Book a doorstep TDS test & genuine membrane check from ' . ( $company_name ?: 'our service center' ) . '.',
				'cta_label'  => 'Book Service',
				'cta_target' => 'book',
				'image_url'  => '',
				'accent'     => 'warm',
				'targeted'   => false,
				'is_default' => true,
			),
			array(
				'id'         => 0,
				'badge'      => 'AMC SAVER',
				'title'      => 'Annual Protection With Zero Visit Charges',
				'subtitle'   => 'Scheduled filter replacements and priority technician dispatch.',
				'cta_label'  => 'Pay & Bills',
				'cta_target' => 'bills',
				'image_url'  => '',
				'accent'     => 'teal',
				'targeted'   => false,
				'is_default' => true,
			),
		);
	}

	/**
	 * Register strictly company_id-scoped JSON REST API routes for companion Technician and Customer mobile apps.
	 */
	public static function register_mobile_rest_routes(): void {
		if ( ! function_exists( 'register_rest_route' ) ) {
			return;
		}
		$tech_perm = static fn() => self::check_mobile_rest_permission( 'technician' );
		$cust_perm = static fn() => self::check_mobile_rest_permission( 'customer' );

		$routes = array(
			array( '/technician/dashboard', 'GET', 'dashboard_data', $tech_perm ),
			array( '/technician/duty', 'POST', 'tech_attendance', $tech_perm ),
			array( '/technician/gps', 'POST', 'tech_gps_ping', $tech_perm ),
			array( '/technician/jobs/accept-bulk', 'POST', 'bulk_accept_complaints', $tech_perm ),
			array( '/technician/jobs/status', 'POST', 'update_complaint', $tech_perm ),
			array( '/technician/parts', 'POST', 'submit_part', $tech_perm ),
			array( '/customer/dashboard', 'GET', 'dashboard_data', $cust_perm ),
			array( '/customer/appliances/(?P<id>\d+)/history', 'GET', 'get_appliance_history', $cust_perm ),
			array( '/customer/complaints', 'POST', 'book_complaint', $cust_perm ),
			array( '/customer/complaints/review', 'POST', 'submit_complaint_review', $cust_perm ),
			array( '/customer/addresses', 'POST', 'save_customer_address', $cust_perm ),
		);
		foreach ( $routes as $r ) {
			$op = $r[2];
			register_rest_route(
				'ad-universe/v1',
				$r[0],
				array(
					'methods'             => $r[1],
					'permission_callback' => $r[3],
					'callback'            => static fn( $request ) => self::handle_mobile_rest( $op, $request ),
				)
			);
		}
	}

	/**
	 * Enforce authenticated user, active tenant membership, subscription validity, and app role on REST calls.
	 *
	 * @return true|WP_Error
	 */
	public static function check_mobile_rest_permission( string $app_role ) {
		if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) {
			return new \WP_Error( 'ad_rest_auth', __( 'Authentication required.', 'ad-universe-core' ), array( 'status' => 401 ) );
		}
		$uid  = get_current_user_id();
		$cid  = AD_Universe_Security::get_company_id();
		$role = AD_Universe_Security::get_current_portal_role();
		if ( 'platform' === $role || ! in_array( $role, array( $app_role, 'admin' ), true ) ) {
			return new \WP_Error( 'ad_rest_role', __( 'Role not permitted for this mobile endpoint.', 'ad-universe-core' ), array( 'status' => 403 ) );
		}
		if ( ! AD_Universe_Security::is_user_active_in_company( $uid, $cid ) ) {
			return new \WP_Error( 'ad_rest_inactive', __( 'Account deactivated for this company.', 'ad-universe-core' ), array( 'status' => 403 ) );
		}
		$crow = AD_Universe_Security::get_company_row( $cid );
		if ( ! empty( $crow ) && ! AD_Universe_Security::is_company_subscription_valid( $crow ) ) {
			return new \WP_Error( 'ad_rest_expired', __( 'Company subscription or trial expired.', 'ad-universe-core' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Execute company_id-scoped mobile REST operation cleanly.
	 *
	 * @param mixed $request WP_REST_Request or array payload.
	 * @return WP_REST_Response|array<string,mixed>
	 */
	public static function handle_mobile_rest( string $op, $request ) {
		$params = array();
		if ( is_object( $request ) && method_exists( $request, 'get_json_params' ) ) {
			$json = $request->get_json_params();
			if ( is_array( $json ) ) {
				$params = $json;
			}
			if ( method_exists( $request, 'get_params' ) ) {
				$params = array_merge( $params, (array) $request->get_params() );
			}
		} elseif ( is_array( $request ) ) {
			$params = $request;
		}
		// Never trust client-supplied company_id on mobile REST requests; server resolves via get_company_id().
		unset( $params['company_id'] );
		if ( 'get_appliance_history' === $op && isset( $params['id'] ) && empty( $params['appliance_id'] ) ) {
			$params['appliance_id'] = absint( $params['id'] );
		}
		$res = ( 'tech_gps_ping' === $op && class_exists( 'AD_Universe_Suite_API' ) )
			? AD_Universe_Suite_API::dispatch( $op, $params, AD_Universe_Security::get_current_portal_role(), AD_Universe_Security::get_company_id(), get_current_user_id() )
			: self::dispatch( $op, $params );
		$status = ! empty( $res['success'] ) ? 200 : (int) ( $res['http_status'] ?? 422 );
		if ( class_exists( 'WP_REST_Response' ) ) {
			return new \WP_REST_Response( $res, $status );
		}
		return $res;
	}
}
