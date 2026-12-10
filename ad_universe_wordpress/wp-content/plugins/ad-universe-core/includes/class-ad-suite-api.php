<?php
/**
 * AD Universe Extended Suite API: Multi-Company Owner Governance, Dynamic Form Builders,
 * Purchase/PO/GRN, BOM/Stock Transfer, Rental Periodic Billing, Accounts/GSTR,
 * HRM Leaves/Interviews/Form16, E-Commerce Orders, Loyalty & Company Settings.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Suite_API {

	/**
	 * Handle extended operations dispatched from AD_Universe_ERP_API.
	 *
	 * @param array<string,mixed> $input Request payload.
	 * @return array<string,mixed>
	 */
	public static function dispatch( string $op, array $input, string $role, int $cid, int $uid ): array {
		global $wpdb;
		$p = $wpdb->prefix;

		switch ( $op ) {
			// ── MULTI-COMPANY PLATFORM OWNER GOVERNANCE ──────────────────────
			case 'owner_change_password':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::is_verified_owner_user( $uid ) ) {
					return AD_Universe_ERP_API::deny( 'Verified Platform Owner authentication required.' );
				}
				$cur_p = (string) ( $input['current_password'] ?? '' );
				$new_p = (string) ( $input['new_password'] ?? '' );
				$cnf_p = (string) ( $input['confirm_password'] ?? '' );
				if ( '' === $cur_p || strlen( $new_p ) < 8 || ! hash_equals( $new_p, $cnf_p ) ) {
					return AD_Universe_ERP_API::fail( 'Current password and matching new password (min 8 characters) required.', 422 );
				}
				$owner_obj = function_exists( 'get_user_by' ) ? get_user_by( 'id', $uid ) : wp_get_current_user();
				if ( ! $owner_obj || empty( $owner_obj->user_pass ) ) {
					return AD_Universe_ERP_API::fail( 'Owner credential verification unavailable.', 500 );
				}
				$cur_valid = function_exists( 'wp_check_password' )
					? wp_check_password( $cur_p, (string) $owner_obj->user_pass, $uid )
					: password_verify( $cur_p, (string) $owner_obj->user_pass );
				if ( ! $cur_valid ) {
					AD_Universe_Security::log_audit( 'OWNER_PASS_CHANGE_FAILED', array( 'uid' => $uid ), 1, 'warn' );
					return AD_Universe_ERP_API::deny( 'Current Owner password does not match.' );
				}
				if ( function_exists( 'wp_set_password' ) ) {
					wp_set_password( $new_p, $uid );
				}
				if ( function_exists( 'wp_set_auth_cookie' ) && ! headers_sent() ) {
					wp_set_auth_cookie( $uid, true );
				}
				if ( function_exists( 'delete_transient' ) ) {
					delete_transient( 'ad_owner_reset_otp' );
				}
				AD_Universe_Security::log_audit( 'OWNER_PASSWORD_CHANGED', array( 'uid' => $uid ), 1, 'info' );
				return array( 'success' => true, 'message' => 'Platform Owner password updated successfully!' );

			case 'owner_rotate_recovery_key':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::is_verified_owner_user( $uid ) ) {
					return AD_Universe_ERP_API::deny( 'Verified Platform Owner authentication required.' );
				}
				$new_rk   = 'ADRK-' . strtoupper( bin2hex( random_bytes( 8 ) ) );
				$rec_hash = function_exists( 'wp_hash_password' ) ? wp_hash_password( $new_rk ) : password_hash( $new_rk, PASSWORD_DEFAULT );
				if ( function_exists( 'update_option' ) ) {
					update_option( 'ad_owner_recovery_hash', $rec_hash, 'no' );
				}
				AD_Universe_Security::log_audit( 'OWNER_RECOVERY_KEY_ROTATED', array( 'uid' => $uid ), 1, 'warn' );
				return array( 'success' => true, 'recovery_key' => $new_rk, 'message' => 'Fresh single-use Owner Recovery Key generated.' );

			case 'create_company':
			case 'save_company':
				if ( ! current_user_can( 'manage_options' ) || ( ! AD_Universe_Security::has_verified_owner_gate() && ! AD_Universe_Security::is_verified_owner_user( $uid ) ) ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$save_mode = sanitize_key( (string) ( $input['save_mode'] ?? '' ) );
				$edit_id   = ( 'create_company' === $op || 'create' === $save_mode ) ? 0 : absint( $input['company_id'] ?? 0 );
				$existing_comp = null;
				if ( $edit_id > 0 ) {
					$existing_comp = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_companies WHERE id = %d LIMIT 1", $edit_id ), ARRAY_A );
					if ( ! is_array( $existing_comp ) || empty( $existing_comp['id'] ) ) {
						return AD_Universe_ERP_API::fail( "Target company #{$edit_id} not found.", 404 );
					}
				}
				$name    = sanitize_text_field( wp_unslash( (string) ( $input['name'] ?? '' ) ) );
				$email   = sanitize_email( wp_unslash( (string) ( $input['owner_email'] ?? '' ) ) );
				$phone   = preg_replace( '/\D+/', '', (string) ( $input['phone'] ?? '' ) );
				$country = sanitize_text_field( wp_unslash( (string) ( $input['country'] ?? 'India' ) ) );
				$tier    = sanitize_key( (string) ( $input['package_tier'] ?? 'silver' ) );
				$plan_id = absint( $input['plan_id'] ?? 0 );
				if ( ! in_array( $tier, array( 'silver', 'gold', 'premier', 'custom' ), true ) ) {
					$tier = 'silver';
				}
				if ( mb_strlen( $name ) < 2 || ! is_email( $email ) ) {
					return AD_Universe_ERP_API::fail( 'Valid company name and owner email required.' );
				}

				$email_clash = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_companies WHERE LOWER(owner_email) = LOWER(%s) AND id != %d LIMIT 1", $email, $edit_id ) );
				if ( $email_clash > 0 && $email_clash !== $edit_id ) {
					return AD_Universe_ERP_API::fail( "Owner email '{$email}' is already registered to Company #{$email_clash}. Use a unique company email.", 409 );
				}

				$code_in = strtoupper( (string) preg_replace( '/[^A-Za-z0-9\-_]/', '', sanitize_text_field( wp_unslash( (string) ( $input['company_code'] ?? '' ) ) ) ) );
				if ( '' !== $code_in ) {
					$code_clash = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_companies WHERE UPPER(company_code) = %s AND id != %d LIMIT 1", $code_in, $edit_id ) );
					if ( $code_clash > 0 && $code_clash !== $edit_id ) {
						return AD_Universe_ERP_API::fail( "Company code '{$code_in}' is already assigned to Company #{$code_clash}.", 409 );
					}
				}

				$au = sanitize_user( wp_unslash( (string) ( $input['admin_username'] ?? '' ) ), true );
				$ap = (string) ( $input['admin_password'] ?? '' );
				$linked_admin_uid = 0;
				if ( $edit_id > 0 && function_exists( 'get_users' ) ) {
					$co_users = get_users(
						array(
							'meta_key'   => '_ad_company_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'meta_value' => (string) $edit_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
						)
					);
					foreach ( $co_users as $cu ) {
						$cu_id = (int) ( $cu->ID ?? 0 );
						if ( $cu_id > 0 && '1' === (string) get_user_meta( $cu_id, '_ad_is_company_admin', true ) ) {
							$linked_admin_uid = $cu_id;
							break;
						}
					}
				}
				if ( $edit_id <= 0 && ( '' !== $au || '' !== $ap ) ) {
					if ( '' === $au || strlen( $ap ) < 8 ) {
						return AD_Universe_ERP_API::fail( 'Both New Admin Username and Password (min 8 chars) are required when creating a company admin.' );
					}
					if ( function_exists( 'username_exists' ) && username_exists( $au ) ) {
						return AD_Universe_ERP_API::fail( "Admin username '{$au}' is already registered.", 409 );
					}
					$existing_email_uid = function_exists( 'email_exists' ) ? (int) email_exists( $email ) : 0;
					if ( $existing_email_uid > 0 ) {
						return AD_Universe_ERP_API::fail( "Admin email '{$email}' is already registered to another WordPress user.", 409 );
					}
				} elseif ( $edit_id > 0 && ( '' !== $au || '' !== $ap ) ) {
					$existing_uname_uid = ( '' !== $au && function_exists( 'username_exists' ) ) ? (int) username_exists( $au ) : 0;
					$existing_uname_cid = $existing_uname_uid > 0 && function_exists( 'get_user_meta' ) ? (int) get_user_meta( $existing_uname_uid, '_ad_company_id', true ) : 0;
					if ( $existing_uname_uid > 0 && $existing_uname_uid !== $linked_admin_uid && $existing_uname_cid !== $edit_id ) {
						return AD_Universe_ERP_API::fail( "Admin username '{$au}' is already registered.", 409 );
					}
					$existing_email_uid = function_exists( 'email_exists' ) ? (int) email_exists( $email ) : 0;
					$existing_email_cid = $existing_email_uid > 0 && function_exists( 'get_user_meta' ) ? (int) get_user_meta( $existing_email_uid, '_ad_company_id', true ) : 0;
					if ( $existing_email_uid > 0 && $existing_email_uid !== $linked_admin_uid && $existing_email_cid !== $edit_id ) {
						return AD_Universe_ERP_API::fail( "Admin email '{$email}' is already registered to another WordPress user.", 409 );
					}
				}

				$plan_row = null;
				if ( $plan_id > 0 ) {
					$plan_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_subscription_plans WHERE id = %d AND is_active = 1 LIMIT 1", $plan_id ), ARRAY_A );
				}
				if ( is_array( $plan_row ) && ! empty( $plan_row['features_json'] ) ) {
					$features = json_decode( (string) $plan_row['features_json'], true ) ?: AD_Universe_Security::get_package_default_features( $tier );
					$tier     = 'custom';
				} else {
					$features = AD_Universe_Security::get_package_default_features( 'custom' === $tier ? 'silver' : $tier );
				}
				if ( ( 'custom' === $tier && empty( $plan_row ) ) || ! empty( $input['use_custom_features'] ) ) {
					$posted_feats = is_array( $input['features'] ?? null ) ? $input['features'] : array();
					foreach ( array_keys( AD_Universe_Security::get_all_feature_keys() ) as $fk ) {
						$features[ $fk ] = ! empty( $posted_feats[ $fk ] );
					}
					if ( ! empty( $input['use_custom_features'] ) ) {
						$tier = 'custom';
					}
				}
				$v_from  = sanitize_text_field( (string) ( $input['valid_from'] ?? gmdate( 'Y-m-d\TH:i' ) ) );
				$v_until = sanitize_text_field( (string) ( $input['valid_until'] ?? gmdate( 'Y-m-d\TH:i', strtotime( '+' . ( is_array( $plan_row ) ? max( 1, (int) $plan_row['duration_days'] ) : 365 ) . ' days' ) ) ) );
				$v_from_sql  = gmdate( 'Y-m-d H:i:s', strtotime( $v_from ) ?: time() );
				$v_until_sql = gmdate( 'Y-m-d H:i:s', strtotime( $v_until ) ?: strtotime( '+1 year' ) );
				$status_in = sanitize_key( (string) ( $input['status'] ?? 'active' ) );
				$status    = in_array( $status_in, array( 'active', 'suspended' ), true ) ? $status_in : 'active';

				$raw_slug = trim( sanitize_text_field( wp_unslash( (string) ( $input['company_slug'] ?? '' ) ) ) );
				$base_slug = sanitize_title( '' !== $raw_slug ? $raw_slug : $name ) ?: ( 'company-' . time() );
				$reserved  = array( 'home', 'home-page', 'homepage', 'overview', 'index', 'owner-portal', 'owner', 'shop', 'cart', 'checkout', 'my-account', 'book-doorstep-service', 'amc-plans', 'wp-admin', 'wp-login', 'wp-content', 'wp-includes', 'wp-json', 'portal', 'tests' );
				if ( in_array( $base_slug, $reserved, true ) ) {
					$base_slug .= '-co';
				}
				$slug_in   = $base_slug;
				$slug_try  = 0;
				while ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_companies WHERE company_slug = %s AND id != %d LIMIT 1", $slug_in, $edit_id ) ) > 0 ) {
					++$slug_try;
					$slug_in = $slug_try <= 5 ? ( $base_slug . '-' . wp_rand( 10, 99 ) ) : ( $base_slug . '-' . strtolower( bin2hex( random_bytes( 2 ) ) ) );
					if ( $slug_try >= 10 ) {
						break;
					}
				}
				$def_users = is_array( $plan_row ) ? max( 1, (int) $plan_row['max_users'] ) : 100;
				$def_br    = is_array( $plan_row ) ? max( 1, (int) $plan_row['max_branches'] ) : 5;
				$row = array(
					'name'          => $name,
					'company_slug'  => $slug_in,
					'owner_email'   => $email,
					'phone'         => $phone,
					'country'       => $country,
					'gstin'         => strtoupper( sanitize_text_field( (string) ( $input['gstin'] ?? '' ) ) ) ?: null,
					'reseller_code' => strtoupper( sanitize_text_field( (string) ( $input['reseller_code'] ?? '' ) ) ) ?: null,
					'package_tier'  => $tier,
					'plan_id'       => $plan_id > 0 ? $plan_id : null,
					'features_json' => wp_json_encode( $features ),
					'max_users'     => max( 1, absint( $input['max_users'] ?? $def_users ) ),
					'max_branches'  => max( 1, absint( $input['max_branches'] ?? $def_br ) ),
					'valid_from'    => $v_from_sql,
					'valid_until'   => $v_until_sql,
					'is_trial'      => ! empty( $input['is_trial'] ) ? 1 : 0,
					'billing_cycle' => sanitize_key( (string) ( $input['billing_cycle'] ?? ( ! empty( $input['is_trial'] ) ? 'trial_14d' : 'monthly' ) ) ),
					'notes'         => sanitize_textarea_field( wp_unslash( (string) ( $input['notes'] ?? '' ) ) ) ?: null,
					'status'        => $status,
				);
				if ( $edit_id > 0 ) {
					if ( '' !== $code_in ) {
						$row['company_code'] = $code_in;
					}
					$upd = $wpdb->update( "{$p}ad_companies", $row, array( 'id' => $edit_id ) );
					if ( false === $upd ) {
						return AD_Universe_ERP_API::fail( 'Failed to update company: ' . ( ( isset( $wpdb->last_error ) ? (string) $wpdb->last_error : '' ) ?: 'Database update error.' ), 500 );
					}
					if ( $linked_admin_uid > 0 && '' !== $ap && strlen( $ap ) >= 8 && function_exists( 'wp_update_user' ) ) {
						wp_update_user(
							array(
								'ID'         => $linked_admin_uid,
								'user_email' => $email,
								'user_pass'  => $ap,
							)
						);
					} elseif ( 0 === $linked_admin_uid && '' !== $au && strlen( $ap ) >= 8 && function_exists( 'wp_insert_user' ) ) {
						if ( class_exists( 'AD_Universe_Activator' ) ) {
							AD_Universe_Activator::register_custom_roles();
						}
						$new_uid = wp_insert_user(
							array(
								'user_login'   => $au,
								'user_email'   => $email,
								'user_pass'    => $ap,
								'display_name' => $name . ' Admin',
								'role'         => 'ad_crm',
							)
						);
						if ( ! is_wp_error( $new_uid ) && (int) $new_uid > 0 ) {
							update_user_meta( (int) $new_uid, '_ad_company_id', (string) $edit_id );
							update_user_meta( (int) $new_uid, '_ad_is_company_admin', '1' );
							update_user_meta( (int) $new_uid, '_ad_user_active', '1' );
						}
					} elseif ( $linked_admin_uid > 0 && '' !== $email && function_exists( 'wp_update_user' ) && (string) ( $existing_comp['owner_email'] ?? '' ) !== $email ) {
						$email_owner_uid = function_exists( 'email_exists' ) ? (int) email_exists( $email ) : 0;
						if ( 0 === $email_owner_uid || $email_owner_uid === $linked_admin_uid ) {
							wp_update_user( array( 'ID' => $linked_admin_uid, 'user_email' => $email ) );
						}
					}
					if ( function_exists( 'update_option' ) ) {
						update_option( 'ad_universe_flush_rewrites', '1' );
					}
					if ( function_exists( 'ad_universe_register_slug_rewrites' ) ) {
						ad_universe_register_slug_rewrites();
					}
					if ( function_exists( 'flush_rewrite_rules' ) ) {
						flush_rewrite_rules( false );
					}
					AD_Universe_Security::log_audit( 'COMPANY_UPDATED', array( 'company_id' => $edit_id, 'tier' => $tier, 'max_users' => $row['max_users'] ), $edit_id );
					return array(
						'success'       => true,
						'company_id'    => $edit_id,
						'company_code'  => $code_in ?: (string) ( $existing_comp['company_code'] ?? '' ),
						'company_slug'  => $row['company_slug'],
						'workspace_url' => function_exists( 'home_url' ) ? home_url( '/' . $row['company_slug'] . '/' ) : '/' . $row['company_slug'] . '/',
						'message'       => "Company #{$edit_id} ({$row['company_slug']}) updated ({$tier}, {$row['max_users']} active seats).",
					);
				}
				unset( $row['id'] );
				if ( '' !== $code_in ) {
					$row['company_code'] = $code_in;
				} else {
					$gen_code = 'CO-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
					for ( $ctry = 0; $ctry < 8; $ctry++ ) {
						$c_exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_companies WHERE UPPER(company_code) = %s LIMIT 1", $gen_code ) );
						if ( $c_exists <= 0 ) {
							break;
						}
						$gen_code = 'CO-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
					}
					$row['company_code'] = $gen_code;
				}
				if ( ! empty( $row['is_trial'] ) ) {
					$row['trial_started_at'] = current_time( 'mysql' );
				}
				$row['settings_json'] = '{}';
				$row['created_at']    = current_time( 'mysql' );
				$ins    = $wpdb->insert( "{$p}ad_companies", $row );
				$new_id = (int) $wpdb->insert_id;
				if ( ( false === $ins || $new_id <= 0 ) && class_exists( 'AD_Universe_Activator' ) ) {
					AD_Universe_Activator::maybe_upgrade_columns( $p );
					$ins    = $wpdb->insert( "{$p}ad_companies", $row );
					$new_id = (int) $wpdb->insert_id;
				}
				if ( false === $ins || $new_id <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Failed to create company: ' . ( ( isset( $wpdb->last_error ) ? (string) $wpdb->last_error : '' ) ?: 'Database insert failed.' ), 500 );
				}
				$hq_branch = AD_Universe_Security::ensure_company_hq_branch( $new_id, $row );

				$admin_note = '';
				if ( '' !== $au && strlen( $ap ) >= 8 ) {
					if ( class_exists( 'AD_Universe_Activator' ) ) {
						AD_Universe_Activator::register_custom_roles();
					}
					$new_uid = wp_insert_user(
						array(
							'user_login'   => $au,
							'user_email'   => $email,
							'user_pass'    => $ap,
							'display_name' => $name . ' Admin',
							'role'         => 'ad_crm',
						)
					);
					if ( is_wp_error( $new_uid ) ) {
						return AD_Universe_ERP_API::fail( 'Company #' . $new_id . ' created (' . $row['company_code'] . '), but admin user failed: ' . $new_uid->get_error_message(), 422 );
					}
					update_user_meta( (int) $new_uid, '_ad_company_id', (string) $new_id );
					update_user_meta( (int) $new_uid, '_ad_is_company_admin', '1' );
					update_user_meta( (int) $new_uid, '_ad_user_active', '1' );
					update_user_meta( (int) $new_uid, '_ad_branch_id', (string) ( (int) ( $hq_branch['id'] ?? 0 ) ) );
					update_user_meta( (int) $new_uid, '_ad_active_branch_id', '0' );
					$admin_note = " Admin login '{$au}' ready (HQ Branch: MAIN).";
				}
				if ( function_exists( 'update_option' ) ) {
					update_option( 'ad_universe_flush_rewrites', '1' );
				}
				if ( function_exists( 'ad_universe_register_slug_rewrites' ) ) {
					ad_universe_register_slug_rewrites();
				}
				if ( function_exists( 'flush_rewrite_rules' ) ) {
					flush_rewrite_rules( false );
				}
				AD_Universe_Security::log_audit( 'COMPANY_CREATED', array( 'company_id' => $new_id, 'slug' => $row['company_slug'], 'max_users' => $row['max_users'] ), $new_id );
				return array(
					'success'       => true,
					'company_id'    => $new_id,
					'company_code'  => $row['company_code'],
					'company_slug'  => $row['company_slug'],
					'workspace_url' => function_exists( 'home_url' ) ? home_url( '/' . $row['company_slug'] . '/' ) : '/' . $row['company_slug'] . '/',
					'message'       => "Company {$row['company_code']} created (Slug: /{$row['company_slug']}/, {$row['max_users']} seats).{$admin_note}",
				);

			case 'update_company_features':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$target_cid = absint( $input['company_id'] ?? $cid );
				if ( $target_cid <= 0 ) {
					$target_cid = 1;
				}
				$comp = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_companies WHERE id = %d", $target_cid ), ARRAY_A );
				if ( ! $comp ) {
					return AD_Universe_ERP_API::fail( 'Target company not found.', 404 );
				}
				$posted = is_array( $input['features'] ?? null ) ? $input['features'] : array();
				$matrix = array();
				foreach ( array_keys( AD_Universe_Security::get_all_feature_keys() ) as $fk ) {
					$matrix[ $fk ] = ! empty( $posted[ $fk ] );
				}
				$wpdb->update(
					"{$p}ad_companies",
					array(
						'package_tier'  => 'custom',
						'features_json' => wp_json_encode( $matrix ),
					),
					array( 'id' => $target_cid )
				);
				AD_Universe_Security::log_audit( 'COMPANY_FEATURES_UPDATED', array( 'target_company_id' => $target_cid, 'features' => $matrix ), $cid );
				return array(
					'success'    => true,
					'message'    => "Permissions saved for {$comp['name']} (#{$target_cid}). Disabled modules are now locked out.",
					'company_id' => $target_cid,
					'features'   => $matrix,
				);

			case 'convert_trial_company':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$target_cid = absint( $input['company_id'] ?? 0 );
				$plan_id    = absint( $input['plan_id'] ?? 0 );
				$comp       = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_companies WHERE id = %d", $target_cid ), ARRAY_A );
				if ( ! $comp ) {
					return AD_Universe_ERP_API::fail( 'Company not found.', 404 );
				}
				$plan_row = $plan_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_subscription_plans WHERE id = %d LIMIT 1", $plan_id ), ARRAY_A ) : null;
				if ( $plan_id > 0 && ! $plan_row ) {
					return AD_Universe_ERP_API::fail( 'Selected custom plan was not found.', 404 );
				}
				$tier = sanitize_key( (string) ( $input['package_tier'] ?? ( is_array( $plan_row ) ? 'custom' : 'gold' ) ) );
				if ( ! in_array( $tier, array( 'silver', 'gold', 'premier', 'custom' ), true ) ) {
					$tier = 'custom';
				}
				if ( is_array( $plan_row ) ) {
					$tier = 'custom';
				}
				$max_users = isset( $input['max_users'] ) && absint( $input['max_users'] ) > 0
					? max( 1, absint( $input['max_users'] ) )
					: ( is_array( $plan_row ) ? max( 1, (int) ( $plan_row['max_users'] ?? 25 ) ) : ( 'premier' === $tier ? 50 : 25 ) );
				$max_branches = is_array( $plan_row )
					? max( 1, (int) ( $plan_row['max_branches'] ?? ( $comp['max_branches'] ?? 5 ) ) )
					: max( 1, absint( $input['max_branches'] ?? ( $comp['max_branches'] ?? 5 ) ) );

				$raw_until = trim( sanitize_text_field( (string) ( $input['valid_until'] ?? '' ) ) );
				if ( '' !== $raw_until && false !== strtotime( $raw_until ) ) {
					$until = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw_until )
						? gmdate( 'Y-m-d 23:59:59', strtotime( $raw_until ) )
						: gmdate( 'Y-m-d H:i:s', strtotime( $raw_until ) );
				} elseif ( is_array( $plan_row ) && (int) ( $plan_row['duration_days'] ?? 0 ) > 0 ) {
					$until = gmdate( 'Y-m-d 23:59:59', strtotime( '+' . max( 1, (int) $plan_row['duration_days'] ) . ' days' ) );
				} else {
					$months = max( 1, min( 60, absint( $input['valid_months'] ?? 12 ) ) );
					$until  = gmdate( 'Y-m-d 23:59:59', strtotime( "+{$months} months" ) );
				}
				$features = is_array( $plan_row ) && ! empty( $plan_row['features_json'] )
					? ( json_decode( (string) $plan_row['features_json'], true ) ?: AD_Universe_Security::get_package_default_features( 'premier' ) )
					: ( 'custom' === $tier
						? ( json_decode( (string) ( $comp['features_json'] ?? '{}' ), true ) ?: AD_Universe_Security::get_package_default_features( 'gold' ) )
						: AD_Universe_Security::get_package_default_features( $tier ) );
				$bcycle = sanitize_key( (string) ( $input['billing_cycle'] ?? 'annual' ) );
				if ( 'trial_14d' === $bcycle || '' === $bcycle ) {
					$bcycle = 'annual';
				}
				$wpdb->update(
					"{$p}ad_companies",
					array(
						'is_trial'      => 0,
						'package_tier'  => $tier,
						'plan_id'       => $plan_id > 0 ? $plan_id : null,
						'features_json' => wp_json_encode( $features ),
						'max_users'     => $max_users,
						'max_branches'  => $max_branches,
						'billing_cycle' => $bcycle,
						'valid_until'   => $until,
						'status'        => 'active',
					),
					array( 'id' => $target_cid )
				);
				$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_owner_leads SET stage = 'Won - Paid' WHERE trial_company_id = %d", $target_cid ) );
				$plan_lbl = is_array( $plan_row ) ? (string) $plan_row['plan_name'] : strtoupper( $tier );
				AD_Universe_Security::log_audit( 'TRIAL_CONVERTED_TO_PAID', array( 'target_company_id' => $target_cid, 'plan_name' => $plan_lbl, 'plan_id' => $plan_id, 'max_users' => $max_users, 'valid_until' => $until ), $target_cid );
				return array( 'success' => true, 'message' => "{$comp['name']} converted to Active Paid ({$plan_lbl} · {$max_users} seats · Valid until " . substr( $until, 0, 10 ) . ').' );

			case 'delete_trial_company':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$target_cid = absint( $input['company_id'] ?? 0 );
				$phrase     = trim( (string) ( $input['confirm_phrase'] ?? '' ) );
				if ( $target_cid <= 1 ) {
					return AD_Universe_ERP_API::fail( 'Primary Company #1 cannot be deleted.' );
				}
				if ( 'DELETE-TRIAL' !== $phrase && empty( $input['confirmed'] ) ) {
					return AD_Universe_ERP_API::fail( 'Confirmation required to delete trial workspace.' );
				}
				$comp = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_companies WHERE id = %d", $target_cid ), ARRAY_A );
				if ( ! $comp ) {
					return AD_Universe_ERP_API::fail( 'Trial company not found.', 404 );
				}
				if ( empty( $comp['is_trial'] ) && 'trial_14d' !== (string) ( $comp['billing_cycle'] ?? '' ) ) {
					return AD_Universe_ERP_API::fail( 'Only trial companies can be 1-click deleted. Use Reset Company Operational Data instead.', 409 );
				}
				$scoped_tables = array(
					'ad_customers', 'ad_customer_addresses', 'ad_appliances', 'ad_technicians', 'ad_complaints', 'ad_complaint_messages',
					'ad_invoices', 'ad_payments', 'ad_amc_contracts', 'ad_pm_schedules', 'ad_scheduled_services',
					'ad_installments', 'ad_inventory', 'ad_part_submissions', 'ad_stock_movements', 'ad_stock_transfers', 'ad_employee_stock', 'ad_manufacturing_orders',
					'ad_leads', 'ad_custom_forms', 'ad_projects', 'ad_suppliers', 'ad_purchases', 'ad_bom_vouchers',
					'ad_rental_allocations', 'ad_ledger_entries', 'ad_loyalty_ledger', 'ad_web_orders', 'ad_hr_attendance', 'ad_hr_expenses', 'ad_hr_payroll',
					'ad_hr_requests', 'ad_service_messages', 'ad_customer_notifications', 'ad_service_bookings',
					'ad_support_tickets', 'ad_messaging_configs', 'ad_lead_webhooks', 'ad_custom_roles', 'ad_user_permissions', 'ad_crm_masters', 'ad_locations', 'ad_branches', 'ad_audit_logs',
				);
				foreach ( $scoped_tables as $st ) {
					$wpdb->delete( $p . $st, array( 'company_id' => $target_cid ) );
				}
				$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_owner_leads SET trial_company_id = NULL WHERE trial_company_id = %d", $target_cid ) );
				$wpdb->delete( "{$p}ad_companies", array( 'id' => $target_cid ) );
				AD_Universe_Security::log_audit( 'TRIAL_COMPANY_DELETED', array( 'deleted_company_id' => $target_cid, 'name' => $comp['name'] ), 1, 'warn' );
				return array( 'success' => true, 'message' => "Trial workspace {$comp['name']} (#{$target_cid}) deleted cleanly." );

			case 'save_subscription_plan':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$pid    = absint( $input['plan_id'] ?? 0 );
				$pname  = sanitize_text_field( wp_unslash( (string) ( $input['plan_name'] ?? '' ) ) );
				$pcode  = strtoupper( sanitize_key( (string) ( $input['plan_code'] ?? '' ) ) );
				if ( mb_strlen( $pname ) < 2 ) {
					return AD_Universe_ERP_API::fail( 'Valid Plan Name required.' );
				}
				if ( '' === $pcode ) {
					$pcode = 'PLAN-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				}
				$posted = is_array( $input['features'] ?? null ) ? $input['features'] : array();
				$fmap   = array();
				foreach ( array_keys( AD_Universe_Security::get_all_feature_keys() ) as $fk ) {
					$fmap[ $fk ] = ! empty( $posted[ $fk ] );
				}
				$pdata = array(
					'plan_code'     => $pcode,
					'plan_name'     => $pname,
					'description'   => sanitize_text_field( wp_unslash( (string) ( $input['description'] ?? '' ) ) ) ?: null,
					'features_json' => wp_json_encode( $fmap ),
					'max_users'     => max( 1, absint( $input['max_users'] ?? 10 ) ),
					'max_branches'  => max( 1, absint( $input['max_branches'] ?? 2 ) ),
					'duration_days' => max( 1, absint( $input['duration_days'] ?? 365 ) ),
					'price_monthly' => max( 0.0, round( (float) ( $input['price_monthly'] ?? 0 ), 2 ) ),
					'price_annual'  => max( 0.0, round( (float) ( $input['price_annual'] ?? 0 ), 2 ) ),
					'is_active'     => array_key_exists( 'is_active', $input ) ? ( ! empty( $input['is_active'] ) ? 1 : 0 ) : 1,
				);
				$clash_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_subscription_plans WHERE plan_code = %s LIMIT 1", $pcode ) );
				if ( $clash_id > 0 && $clash_id !== $pid ) {
					return AD_Universe_ERP_API::fail( "Plan Code '{$pcode}' already exists. Click Edit on the existing plan or enter a unique Plan Code.", 422 );
				}
				if ( $pid > 0 ) {
					$wpdb->update( "{$p}ad_subscription_plans", $pdata, array( 'id' => $pid ) );
					AD_Universe_Security::log_audit( 'CUSTOM_PLAN_UPDATED', array( 'plan_id' => $pid, 'name' => $pname, 'max_users' => $pdata['max_users'] ), 1 );
					return array( 'success' => true, 'message' => "Custom Plan '{$pname}' updated ({$pdata['max_users']} users)." );
				}
				$pdata['created_at'] = current_time( 'mysql' );
				$wpdb->insert( "{$p}ad_subscription_plans", $pdata );
				AD_Universe_Security::log_audit( 'CUSTOM_PLAN_CREATED', array( 'name' => $pname, 'max_users' => $pdata['max_users'] ), 1 );
				return array( 'success' => true, 'message' => "Custom Plan '{$pname}' created ({$pdata['max_users']} active seats)." );

			case 'delete_subscription_plan':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$pid = absint( $input['plan_id'] ?? 0 );
				if ( $pid > 0 ) {
					$wpdb->delete( "{$p}ad_subscription_plans", array( 'id' => $pid ) );
				}
				return array( 'success' => true, 'message' => "Subscription plan #{$pid} removed." );

			case 'save_owner_lead':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$lid   = absint( $input['lead_id'] ?? 0 );
				$comp  = sanitize_text_field( wp_unslash( (string) ( $input['company_name'] ?? '' ) ) );
				$cname = sanitize_text_field( wp_unslash( (string) ( $input['contact_name'] ?? '' ) ) );
				$mob   = preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? '' ) );
				if ( '' === $comp || '' === $cname || strlen( $mob ) < 10 ) {
					return AD_Universe_ERP_API::fail( 'Company name, contact name, and 10-digit mobile required.' );
				}
				$ldata = array(
					'company_name'    => $comp,
					'contact_name'    => $cname,
					'mobile'          => $mob,
					'email'           => sanitize_email( wp_unslash( (string) ( $input['email'] ?? '' ) ) ) ?: null,
					'city'            => sanitize_text_field( wp_unslash( (string) ( $input['city'] ?? '' ) ) ) ?: null,
					'source'          => sanitize_text_field( wp_unslash( (string) ( $input['source'] ?? 'Website' ) ) ),
					'interested_plan' => sanitize_text_field( wp_unslash( (string) ( $input['interested_plan'] ?? 'Premier' ) ) ),
					'stage'           => sanitize_text_field( wp_unslash( (string) ( $input['stage'] ?? 'New' ) ) ),
					'next_followup'   => sanitize_text_field( (string) ( $input['next_followup'] ?? '' ) ) ?: null,
					'notes'           => sanitize_textarea_field( wp_unslash( (string) ( $input['notes'] ?? '' ) ) ) ?: null,
				);
				if ( $lid > 0 ) {
					$wpdb->update( "{$p}ad_owner_leads", $ldata, array( 'id' => $lid ) );
					return array( 'success' => true, 'message' => "SaaS inquiry '{$comp}' updated." );
				}
				$ldata['lead_code']  = 'OWNL-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$ldata['created_at'] = current_time( 'mysql' );
				$wpdb->insert( "{$p}ad_owner_leads", $ldata );
				return array( 'success' => true, 'message' => "Owner SaaS lead {$ldata['lead_code']} ({$comp}) added." );

			case 'update_owner_lead':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$lid   = absint( $input['lead_id'] ?? 0 );
				$stage = sanitize_text_field( wp_unslash( (string) ( $input['stage'] ?? 'Contacted' ) ) );
				$wpdb->update( "{$p}ad_owner_leads", array( 'stage' => $stage ), array( 'id' => $lid ) );
				return array( 'success' => true, 'message' => "Owner lead #{$lid} moved to {$stage}." );

			case 'convert_owner_lead_to_trial':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$lid  = absint( $input['lead_id'] ?? 0 );
				$lead = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_owner_leads WHERE id = %d", $lid ), ARRAY_A );
				if ( ! $lead ) {
					return AD_Universe_ERP_API::fail( 'Owner lead not found.', 404 );
				}
				$trial_email = (string) ( $lead['email'] ?: $lead['mobile'] . '@trial.aduniverse.in' );
				$email_clash = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_companies WHERE LOWER(owner_email) = LOWER(%s) LIMIT 1", $trial_email ) );
				if ( $email_clash > 0 ) {
					return AD_Universe_ERP_API::fail( "A company with email '{$trial_email}' already exists (Company #{$email_clash}).", 409 );
				}
				$code  = 'CO-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$cslug = ( sanitize_title( (string) $lead['company_name'] ) ?: 'trial' ) . '-' . strtolower( substr( $code, -4 ) );
				$now   = gmdate( 'Y-m-d H:i:s' );
				$until = gmdate( 'Y-m-d H:i:s', strtotime( '+14 days' ) );
				$ins   = $wpdb->insert(
					"{$p}ad_companies",
					array(
						'company_code'     => $code,
						'company_slug'     => $cslug,
						'name'             => (string) $lead['company_name'],
						'owner_email'      => $trial_email,
						'phone'            => (string) $lead['mobile'],
						'country'          => 'India',
						'package_tier'     => 'premier',
						'features_json'    => wp_json_encode( AD_Universe_Security::get_package_default_features( 'premier' ) ),
						'max_users'        => 10,
						'max_branches'     => 2,
						'valid_from'       => $now,
						'valid_until'      => $until,
						'is_trial'         => 1,
						'trial_started_at' => $now,
						'billing_cycle'    => 'trial_14d',
						'status'           => 'active',
						'settings_json'    => '{}',
						'created_at'       => $now,
					)
				);
				$new_cid = (int) $wpdb->insert_id;
				if ( false === $ins || $new_cid <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Failed to activate trial company: ' . ( ( isset( $wpdb->last_error ) ? (string) $wpdb->last_error : '' ) ?: 'Database insert failed.' ), 500 );
				}
				AD_Universe_Security::ensure_company_hq_branch(
					$new_cid,
					array(
						'name'        => (string) $lead['company_name'],
						'phone'       => (string) $lead['mobile'],
						'owner_email' => (string) $lead['email'],
					)
				);
				$wpdb->update( "{$p}ad_owner_leads", array( 'stage' => 'Trial Activated', 'trial_company_id' => $new_cid ), array( 'id' => $lid ) );
				if ( function_exists( 'update_option' ) ) {
					update_option( 'ad_universe_flush_rewrites', '1' );
				}
				if ( function_exists( 'ad_universe_register_slug_rewrites' ) ) {
					ad_universe_register_slug_rewrites();
				}
				if ( function_exists( 'flush_rewrite_rules' ) ) {
					flush_rewrite_rules( false );
				}
				AD_Universe_Security::log_audit( 'OWNER_LEAD_TO_TRIAL', array( 'lead_id' => $lid, 'company_id' => $new_cid, 'code' => $code ), $new_cid );
				return array( 'success' => true, 'message' => "14-Day Free Trial {$code} launched for {$lead['company_name']} (/{$cslug}/)." );

			case 'reset_company_data':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny( 'Private Owner verification required.' );
				}
				$target_cid = absint( $input['company_id'] ?? 0 );
				$code_in    = trim( sanitize_text_field( wp_unslash( (string) ( $input['confirm_code'] ?? $input['confirm_phrase'] ?? '' ) ) ) );
				if ( $target_cid <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Select a company to reset.', 422 );
				}
				$comp = $wpdb->get_row( $wpdb->prepare( "SELECT id, name, company_code FROM {$p}ad_companies WHERE id = %d", $target_cid ), ARRAY_A );
				if ( ! $comp ) {
					return AD_Universe_ERP_API::fail( 'Target company not found.', 404 );
				}
				$expected_code = strtoupper( trim( (string) ( $comp['company_code'] ?? '' ) ) );
				if ( '' === $code_in || '' === $expected_code || 0 !== strcasecmp( $code_in, $expected_code ) ) {
					AD_Universe_Security::log_audit( 'COMPANY_RESET_CODE_MISMATCH', array( 'target_company_id' => $target_cid, 'supplied' => $code_in ), $target_cid, 'warn' );
					return AD_Universe_ERP_API::fail( "Type exact Company Code ({$expected_code}) to confirm data reset.", 422 );
				}
				// Wipe ALL company-scoped operational, technician, customer, stock, invoice, and activity log records;
				// STRICTLY preserve ad_companies profile/plan/code and the primary Company Admin user!
				$scoped_tables = array(
					'ad_technicians', 'ad_customers', 'ad_customer_addresses', 'ad_appliances', 'ad_complaints', 'ad_complaint_messages', 'ad_invoices', 'ad_payments',
					'ad_amc_contracts', 'ad_pm_schedules', 'ad_scheduled_services', 'ad_installments', 'ad_inventory',
					'ad_part_submissions', 'ad_stock_movements', 'ad_stock_transfers', 'ad_employee_stock', 'ad_manufacturing_orders', 'ad_leads',
					'ad_projects', 'ad_suppliers', 'ad_purchases', 'ad_bom_vouchers', 'ad_rental_allocations',
					'ad_ledger_entries', 'ad_loyalty_ledger', 'ad_web_orders', 'ad_hr_attendance', 'ad_hr_expenses',
					'ad_hr_payroll', 'ad_hr_requests', 'ad_service_messages', 'ad_customer_notifications', 'ad_service_bookings',
					'ad_support_tickets', 'ad_user_permissions', 'ad_audit_logs',
				);
				foreach ( $scoped_tables as $st ) {
					$wpdb->delete( $p . $st, array( 'company_id' => $target_cid ) );
				}
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$p}ad_branches WHERE company_id = %d AND is_hq = 0", $target_cid ) );
				AD_Universe_Security::ensure_company_hq_branch( $target_cid, $comp );
				if ( function_exists( 'get_users' ) && function_exists( 'wp_delete_user' ) ) {
					$company_users      = get_users(
						array(
							'meta_key'   => '_ad_company_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
							'meta_value' => (string) $target_cid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
						)
					);
					$kept_primary_admin = false;
					foreach ( $company_users as $cu ) {
						$cu_id = (int) ( $cu->ID ?? 0 );
						if ( $cu_id <= 0 ) {
							continue;
						}
						if ( AD_Universe_Security::is_verified_owner_user( $cu_id ) || AD_Universe_Security::is_wp_super_admin( $cu_id ) ) {
							continue;
						}
						$is_co_admin = '1' === (string) get_user_meta( $cu_id, '_ad_is_company_admin', true );
						if ( $is_co_admin && ! $kept_primary_admin ) {
							$kept_primary_admin = true;
							continue;
						}
						wp_delete_user( $cu_id );
					}
				}
				AD_Universe_Security::log_audit(
					'COMPANY_DATA_RESET',
					array(
						'target_company_id' => $target_cid,
						'company_code'      => $expected_code,
						'name'              => $comp['name'],
						'event'             => 'Company Data Reset by Owner',
					),
					$target_cid,
					'warn'
				);
				return array( 'success' => true, 'message' => "Company Data Reset by Owner completed for {$comp['name']} ({$expected_code}). Company profile, plan & Admin login preserved." );

			case 'owner_audit_logs':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny();
				}
				$filter_cid = absint( $input['target_company_id'] ?? 0 );
				$rows       = $filter_cid > 0
					? ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_audit_logs WHERE company_id = %d ORDER BY id DESC LIMIT 120", $filter_cid ), ARRAY_A ) ?: array() )
					: ( $wpdb->get_results( "SELECT * FROM {$p}ad_audit_logs ORDER BY id DESC LIMIT 120", ARRAY_A ) ?: array() );
				return array( 'success' => true, 'logs' => $rows );

			case 'switch_inspect_company':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny();
				}
				$target_cid = max( 1, absint( $input['target_company_id'] ?? 1 ) );
				$exists_co  = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$p}ad_companies WHERE id = %d LIMIT 1", $target_cid ), ARRAY_A );
				if ( ! is_array( $exists_co ) || empty( $exists_co['id'] ) ) {
					return AD_Universe_ERP_API::fail( "Target company #{$target_cid} not found.", 404 );
				}
				update_user_meta( $uid, '_ad_owner_inspect_company_id', $target_cid );
				return array( 'success' => true, 'message' => "Switched Owner inspection scope to Company #{$target_cid}." );

			case 'decide_reseller':
				if ( ! current_user_can( 'manage_options' ) || ! AD_Universe_Security::has_verified_owner_gate() ) {
					return AD_Universe_ERP_API::deny();
				}
				$rid    = absint( $input['reseller_id'] ?? 0 );
				$status = in_array( (string) ( $input['status'] ?? 'Approved' ), array( 'Approved', 'Rejected' ), true ) ? (string) $input['status'] : 'Approved';
				$comm   = max( 0.0, min( 50.0, (float) ( $input['commission_pct'] ?? 15 ) ) );
				$wpdb->update( "{$p}ad_resellers", array( 'status' => $status, 'commission_pct' => $comm ), array( 'id' => $rid ) );
				return array( 'success' => true, 'message' => "Reseller #{$rid} marked {$status} ({$comm}%)." );

			// ── TECHNICIAN PARTY ALLOCATION & LIVE GPS ──────────────────────
			case 'allocate_tech_parties':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$tid     = absint( $input['technician_id'] ?? 0 );
				$areas   = sanitize_text_field( wp_unslash( (string) ( $input['service_areas'] ?? '' ) ) );
				$parties = sanitize_text_field( wp_unslash( (string) ( $input['allocated_party_ids'] ?? '' ) ) );
				if ( $tid <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Select a technician.' );
				}
				$wpdb->update(
					"{$p}ad_technicians",
					array(
						'service_areas'       => $areas,
						'allocated_party_ids' => $parties,
					),
					array( 'id' => $tid, 'company_id' => $cid )
				);
				return array( 'success' => true, 'message' => 'Technician party & area allocation saved.' );

			case 'tech_gps_ping':
				if ( ! in_array( $role, array( 'admin', 'technician' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$tid = 'technician' === $role
					? (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) )
					: absint( $input['technician_id'] ?? 0 );
				$lat = (float) ( $input['lat'] ?? 0 );
				$lng = (float) ( $input['lng'] ?? 0 );
				if ( $tid <= 0 || 0.0 === $lat || 0.0 === $lng ) {
					return AD_Universe_ERP_API::fail( 'Valid technician & coordinates required.' );
				}
				$wpdb->update(
					"{$p}ad_technicians",
					array( 'last_lat' => $lat, 'last_lng' => $lng, 'last_ping_at' => current_time( 'mysql' ), 'is_online' => 1 ),
					array( 'id' => $tid, 'company_id' => $cid )
				);
				return array( 'success' => true, 'message' => "GPS updated ({$lat}, {$lng})." );

			// ── CRM LEADS, DYNAMIC FORM BUILDERS & PROJECTS ─────────────────
			case 'save_lead':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$name   = sanitize_text_field( wp_unslash( (string) ( $input['full_name'] ?? '' ) ) );
				$mobile = preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? '' ) );
				$source = sanitize_text_field( wp_unslash( (string) ( $input['source'] ?? 'Website' ) ) );
				$status = sanitize_text_field( wp_unslash( (string) ( $input['status'] ?? 'New' ) ) );
				if ( mb_strlen( $name ) < 2 || strlen( $mobile ) < 10 ) {
					return AD_Universe_ERP_API::fail( 'Lead name and 10-digit mobile required.' );
				}
				$lcode = 'LD-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$cust_id = null;
				if ( ! empty( $input['mark_customer'] ) ) {
					$ccode = 'CUS-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
					$wpdb->insert(
						"{$p}ad_customers",
						array(
							'company_id'    => $cid,
							'customer_code' => $ccode,
							'full_name'     => $name,
							'mobile'        => $mobile,
							'email'         => sanitize_email( (string) ( $input['email'] ?? '' ) ),
							'area'          => 'Vadodara',
							'created_at'    => current_time( 'mysql' ),
						)
					);
					$cust_id = (int) $wpdb->insert_id;
					$status  = 'Closed';
				}
				$wpdb->insert(
					"{$p}ad_leads",
					array(
						'company_id'            => $cid,
						'lead_code'             => $lcode,
						'source'                => $source,
						'full_name'             => $name,
						'mobile'                => $mobile,
						'email'                 => sanitize_email( (string) ( $input['email'] ?? '' ) ),
						'status'                => $status,
						'assigned_to'           => sanitize_text_field( wp_unslash( (string) ( $input['assigned_to'] ?? 'Sales Desk' ) ) ),
						'next_followup'         => sanitize_text_field( (string) ( $input['next_followup'] ?? '' ) ) ?: null,
						'notes'                 => sanitize_textarea_field( wp_unslash( (string) ( $input['notes'] ?? '' ) ) ),
						'custom_fields_json'    => wp_json_encode( is_array( $input['custom_fields'] ?? null ) ? $input['custom_fields'] : array() ),
						'converted_customer_id' => $cust_id,
						'created_at'            => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Lead {$lcode} saved ({$status})." );

			case 'update_lead_status':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$lid    = absint( $input['lead_id'] ?? 0 );
				$status = sanitize_text_field( wp_unslash( (string) ( $input['status'] ?? 'Follow Up' ) ) );
				$wpdb->update( "{$p}ad_leads", array( 'status' => $status ), array( 'id' => $lid, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => "Lead #{$lid} status updated to {$status}." );

			case 'save_custom_form_field':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$ftype = in_array( (string) ( $input['form_type'] ?? 'lead' ), array( 'lead', 'ticket' ), true ) ? (string) $input['form_type'] : 'lead';
				$label = sanitize_text_field( wp_unslash( (string) ( $input['field_label'] ?? '' ) ) );
				$key   = sanitize_key( $label );
				if ( '' === $label || '' === $key ) {
					return AD_Universe_ERP_API::fail( 'Field label is required.' );
				}
				$wpdb->insert(
					"{$p}ad_custom_forms",
					array(
						'company_id'   => $cid,
						'form_type'    => $ftype,
						'field_key'    => $key,
						'field_label'  => $label,
						'field_type'   => sanitize_key( (string) ( $input['field_type'] ?? 'text' ) ) ?: 'text',
						'options_text' => sanitize_text_field( wp_unslash( (string) ( $input['options_text'] ?? '' ) ) ),
						'sort_order'   => absint( $input['sort_order'] ?? 10 ),
						'is_required'  => ! empty( $input['is_required'] ) ? 1 : 0,
						'is_active'    => 1,
					)
				);
				return array( 'success' => true, 'message' => "Dynamic {$ftype} field '{$label}' added." );

			case 'save_project':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$title = sanitize_text_field( wp_unslash( (string) ( $input['title'] ?? '' ) ) );
				if ( '' === $title ) {
					return AD_Universe_ERP_API::fail( 'Project / Work title required.' );
				}
				$pcode = 'PRJ-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$wpdb->insert(
					"{$p}ad_projects",
					array(
						'company_id'    => $cid,
						'project_code'  => $pcode,
						'title'         => $title,
						'module_name'   => sanitize_text_field( wp_unslash( (string) ( $input['module_name'] ?? 'Operations' ) ) ),
						'assigned_user' => sanitize_text_field( wp_unslash( (string) ( $input['assigned_user'] ?? 'Team' ) ) ),
						'status'        => sanitize_text_field( wp_unslash( (string) ( $input['status'] ?? 'In Progress' ) ) ),
						'due_date'      => sanitize_text_field( (string) ( $input['due_date'] ?? '' ) ) ?: null,
						'remarks'       => sanitize_textarea_field( wp_unslash( (string) ( $input['remarks'] ?? '' ) ) ),
						'created_at'    => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Project task {$pcode} saved." );

			// ── SUPPLIERS, PURCHASE, PO, GRN, BOM & STOCK TRANSFER ──────────
			case 'save_supplier':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$name   = sanitize_text_field( wp_unslash( (string) ( $input['name'] ?? '' ) ) );
				$mobile = preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? '' ) );
				if ( mb_strlen( $name ) < 2 || strlen( $mobile ) < 10 ) {
					return AD_Universe_ERP_API::fail( 'Supplier name and 10-digit mobile required.' );
				}
				$scode = 'SUP-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$wpdb->insert(
					"{$p}ad_suppliers",
					array(
						'company_id'     => $cid,
						'supplier_code'  => $scode,
						'name'           => $name,
						'mobile'         => $mobile,
						'email'          => sanitize_email( (string) ( $input['email'] ?? '' ) ),
						'gstin'          => strtoupper( sanitize_text_field( (string) ( $input['gstin'] ?? '' ) ) ) ?: null,
						'contact_person' => sanitize_text_field( wp_unslash( (string) ( $input['contact_person'] ?? '' ) ) ),
						'address'        => sanitize_textarea_field( wp_unslash( (string) ( $input['address'] ?? '' ) ) ),
						'due_balance'    => 0.00,
						'created_at'     => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Supplier {$scode} created." );

			case 'create_purchase':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$sup_id = absint( $input['supplier_id'] ?? 0 );
				$item_id = absint( $input['item_id'] ?? 0 );
				$dtype  = sanitize_key( (string) ( $input['doc_type'] ?? 'purchase' ) );
				if ( ! in_array( $dtype, array( 'purchase', 'po', 'grn', 'debit_note' ), true ) ) {
					$dtype = 'purchase';
				}
				$qty    = max( 0.01, (float) ( $input['qty'] ?? 1 ) );
				$rate   = max( 0.0, (float) ( $input['rate'] ?? 0 ) );
				$paid   = max( 0.0, (float) ( $input['paid_amount'] ?? 0 ) );
				if ( $sup_id <= 0 || $item_id <= 0 || $rate <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Supplier, Inventory Item, and positive rate required.' );
				}
				$p_item = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE id = %d AND company_id = %d LIMIT 1", $item_id, $cid ), ARRAY_A );
				if ( ! $p_item ) {
					return AD_Universe_ERP_API::fail( 'Selected inventory item does not belong to your company.', 403 );
				}
				$br_scope = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				if ( ! AD_Universe_Security::row_matches_branch_scope( $p_item, $br_scope, $cid ) ) {
					return AD_Universe_ERP_API::deny( 'Cross-branch stock update denied for this user.' );
				}
				$write_bid = (int) ( $p_item['branch_id'] ?? 0 ) > 0 ? (int) $p_item['branch_id'] : AD_Universe_Security::resolve_write_branch_id( absint( $input['branch_id'] ?? 0 ), $cid, $uid, $role );
				$sub   = round( $qty * $rate, 2 );
				$tax   = ! empty( $input['is_gst'] ) ? round( $sub * 0.18, 2 ) : 0.0;
				$grand = round( $sub + $tax, 2 );
				$pref  = match ( $dtype ) { 'po' => 'PO-', 'grn' => 'GRN-', 'debit_note' => 'DN-', default => 'PUR-' };
				$dno   = $pref . gmdate( 'Y' ) . '-' . strtoupper( bin2hex( random_bytes( 2 ) ) );

				$wpdb->insert(
					"{$p}ad_purchases",
					array(
						'company_id'   => $cid,
						'branch_id'    => $write_bid,
						'doc_type'     => $dtype,
						'doc_no'       => $dno,
						'supplier_id'  => $sup_id,
						'item_center'  => sanitize_text_field( wp_unslash( (string) ( $input['item_center'] ?? 'Main Store' ) ) ),
						'items_json'   => wp_json_encode( array( array( 'item_id' => $item_id, 'qty' => $qty, 'rate' => $rate ) ) ),
						'subtotal'     => $sub,
						'tax_amount'   => $tax,
						'grand_total'  => $grand,
						'paid_amount'  => min( $grand, $paid ),
						'payment_mode' => sanitize_text_field( wp_unslash( (string) ( $input['payment_mode'] ?? 'Cash' ) ) ),
						'status'       => ( 'po' === $dtype ) ? 'Pending PO' : 'Completed',
						'created_at'   => current_time( 'mysql' ),
					)
				);
				$pur_id     = (int) $wpdb->insert_id;
				$before_stk = (float) ( $p_item['stock_qty'] ?? 0 );
				if ( in_array( $dtype, array( 'purchase', 'grn' ), true ) ) {
					$after_stk = round( $before_stk + $qty, 2 );
					$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_inventory SET stock_qty = stock_qty + %f WHERE id = %d AND company_id = %d", $qty, $item_id, $cid ) );
					$wpdb->insert(
						"{$p}ad_stock_movements",
						array(
							'company_id'      => $cid,
							'branch_id'       => $write_bid,
							'item_id'         => $item_id,
							'sku_code'        => (string) ( $p_item['part_code'] ?? '' ),
							'movement_type'   => 'purchase_in',
							'before_qty'      => $before_stk,
							'delta_qty'       => $qty,
							'after_qty'       => $after_stk,
							'reference_type'  => 'purchase',
							'reference_id'    => $pur_id,
							'notes'           => "Purchase/GRN {$dno}",
							'idempotency_key' => 'pur-' . $dno,
							'created_by'      => $uid ?: null,
							'created_at'      => current_time( 'mysql' ),
						)
					);
					$due_add = max( 0.0, round( $grand - $paid, 2 ) );
					if ( $due_add > 0 ) {
						$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_suppliers SET due_balance = due_balance + %f WHERE id = %d AND company_id = %d", $due_add, $sup_id, $cid ) );
					}
				} elseif ( 'debit_note' === $dtype ) {
					$after_stk = max( 0.0, round( $before_stk - $qty, 2 ) );
					$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_inventory SET stock_qty = GREATEST(0, stock_qty - %f) WHERE id = %d AND company_id = %d", $qty, $item_id, $cid ) );
					$wpdb->insert(
						"{$p}ad_stock_movements",
						array(
							'company_id'      => $cid,
							'branch_id'       => $write_bid,
							'item_id'         => $item_id,
							'sku_code'        => (string) ( $p_item['part_code'] ?? '' ),
							'movement_type'   => 'purchase_return',
							'before_qty'      => $before_stk,
							'delta_qty'       => -$qty,
							'after_qty'       => $after_stk,
							'reference_type'  => 'purchase',
							'reference_id'    => $pur_id,
							'notes'           => "Debit Note {$dno}",
							'idempotency_key' => 'dn-' . $dno,
							'created_by'      => $uid ?: null,
							'created_at'      => current_time( 'mysql' ),
						)
					);
				}
				return array( 'success' => true, 'message' => "{$dno} saved (Total: ₹{$grand})." );

			case 'create_bom_voucher':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$mode    = in_array( (string) ( $input['voucher_mode'] ?? 'assemble' ), array( 'assemble', 'disassemble' ), true ) ? (string) $input['voucher_mode'] : 'assemble';
				$fin_id  = absint( $input['finished_item_id'] ?? 0 );
				$raw_id  = absint( $input['raw_item_id'] ?? 0 );
				$qty     = max( 1.0, (float) ( $input['finished_qty'] ?? 1 ) );
				$raw_qty = max( 1.0, (float) ( $input['raw_qty'] ?? 1 ) );
				if ( $fin_id <= 0 || $raw_id <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Select finished SKU and raw component SKU.' );
				}
				$vno = 'BOM-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$wpdb->insert(
					"{$p}ad_bom_vouchers",
					array(
						'company_id'       => $cid,
						'voucher_no'       => $vno,
						'voucher_mode'     => $mode,
						'finished_item_id' => $fin_id,
						'finished_qty'     => $qty,
						'raw_items_json'   => wp_json_encode( array( array( 'item_id' => $raw_id, 'qty' => $raw_qty ) ) ),
						'extra_expense'    => max( 0.0, (float) ( $input['extra_expense'] ?? 0 ) ),
						'damaged_qty'      => max( 0.0, (float) ( $input['damaged_qty'] ?? 0 ) ),
						'notes'            => sanitize_text_field( wp_unslash( (string) ( $input['notes'] ?? '' ) ) ),
						'created_at'       => current_time( 'mysql' ),
					)
				);
				if ( 'assemble' === $mode ) {
					$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_inventory SET stock_qty = GREATEST(0, stock_qty - %f) WHERE id = %d AND company_id = %d", $raw_qty, $raw_id, $cid ) );
					$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_inventory SET stock_qty = stock_qty + %f WHERE id = %d AND company_id = %d", $qty, $fin_id, $cid ) );
				} else {
					$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_inventory SET stock_qty = GREATEST(0, stock_qty - %f) WHERE id = %d AND company_id = %d", $qty, $fin_id, $cid ) );
					$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_inventory SET stock_qty = stock_qty + %f WHERE id = %d AND company_id = %d", $raw_qty, $raw_id, $cid ) );
				}
				return array( 'success' => true, 'message' => "Production Voucher {$vno} ({$mode}) processed." );

			case 'stock_adjust_transfer':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$item_id = absint( $input['item_id'] ?? 0 );
				$mode    = sanitize_key( (string) ( $input['mode'] ?? 'adjust' ) );
				$delta   = (float) ( $input['delta_qty'] ?? 0 );
				$center  = sanitize_text_field( wp_unslash( (string) ( $input['target_center'] ?? 'Branch Store' ) ) );
				if ( $item_id <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Select an inventory item.' );
				}
				$adj_item = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE id = %d AND company_id = %d LIMIT 1", $item_id, $cid ), ARRAY_A );
				if ( ! $adj_item ) {
					return AD_Universe_ERP_API::fail( 'Inventory item not found for this company.', 404 );
				}
				$br_scope = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				if ( ! AD_Universe_Security::row_matches_branch_scope( $adj_item, $br_scope, $cid ) ) {
					return AD_Universe_ERP_API::deny( 'Cross-branch stock adjustment denied.' );
				}
				if ( 'transfer' === $mode ) {
					$wpdb->update( "{$p}ad_inventory", array( 'item_center' => $center ), array( 'id' => $item_id, 'company_id' => $cid ) );
					return array( 'success' => true, 'message' => "Stock item moved to center '{$center}'." );
				}
				$before_qty = (float) ( $adj_item['stock_qty'] ?? 0 );
				$after_qty  = max( 0.0, round( $before_qty + $delta, 2 ) );
				$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_inventory SET stock_qty = GREATEST(0, stock_qty + %f) WHERE id = %d AND company_id = %d", $delta, $item_id, $cid ) );
				$wpdb->insert(
					"{$p}ad_stock_movements",
					array(
						'company_id'      => $cid,
						'branch_id'       => (int) ( $adj_item['branch_id'] ?? 0 ),
						'item_id'         => $item_id,
						'sku_code'        => (string) ( $adj_item['part_code'] ?? '' ),
						'movement_type'   => 'manual_adjust',
						'before_qty'      => $before_qty,
						'delta_qty'       => $delta,
						'after_qty'       => $after_qty,
						'reference_type'  => 'manual',
						'reference_id'    => $item_id,
						'notes'           => sanitize_text_field( wp_unslash( (string) ( $input['notes'] ?? 'Manual Stock Adjustment' ) ) ),
						'idempotency_key' => 'adj-' . $item_id . '-' . bin2hex( random_bytes( 3 ) ),
						'created_by'      => $uid ?: null,
						'created_at'      => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Stock adjusted by {$delta}." );

			// ── RENTAL ATTENDANCE -> PERIODIC INVOICING ──────────────────────
			case 'create_rental_allocation':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$cust_id = absint( $input['customer_id'] ?? 0 );
				$item    = sanitize_text_field( wp_unslash( (string) ( $input['item_name'] ?? 'Commercial RO Plant' ) ) );
				$rate    = max( 1.0, (float) ( $input['daily_rate'] ?? 150 ) );
				if ( $cust_id <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Select a customer for rental allocation.' );
				}
				$wpdb->insert(
					"{$p}ad_rental_allocations",
					array(
						'company_id'  => $cid,
						'customer_id' => $cust_id,
						'site_name'   => sanitize_text_field( wp_unslash( (string) ( $input['site_name'] ?? 'Primary Site' ) ) ),
						'item_name'   => $item,
						'daily_rate'  => $rate,
						'start_date'  => sanitize_text_field( (string) ( $input['start_date'] ?? gmdate( 'Y-m-d' ) ) ),
						'days_billed' => 0,
						'status'      => 'active',
						'created_at'  => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Rental allocation for {$item} (₹{$rate}/day) activated." );

			case 'mark_rental_bill':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$rid  = absint( $input['rental_id'] ?? 0 );
				$days = max( 1, absint( $input['days'] ?? 1 ) );
				$r    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_rental_allocations WHERE id = %d AND company_id = %d", $rid, $cid ), ARRAY_A );
				if ( ! $r ) {
					return AD_Universe_ERP_API::fail( 'Rental record not found.', 404 );
				}
				$wpdb->update( "{$p}ad_rental_allocations", array( 'days_billed' => (int) $r['days_billed'] + $days, 'last_attendance_date' => gmdate( 'Y-m-d' ) ), array( 'id' => $rid, 'company_id' => $cid ) );
				$items  = array( array( 'name' => 'Periodic Rental: ' . $r['item_name'] . " ({$days} days)", 'qty' => $days, 'unit_price' => (float) $r['daily_rate'] ) );
				$totals = AD_Universe_Security::calculate_invoice_totals( $items, 0.0, true, 18.0 );
				$inv_no = 'RNT-' . gmdate( 'Y' ) . '-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$wpdb->insert(
					"{$p}ad_invoices",
					array(
						'company_id'     => $cid,
						'invoice_no'     => $inv_no,
						'doc_type'       => 'periodic_rental',
						'customer_id'    => (int) $r['customer_id'],
						'is_gst'         => 1,
						'items_json'     => wp_json_encode( $items ),
						'subtotal'       => $totals['subtotal'],
						'tax_amount'     => $totals['tax'],
						'grand_total'    => $totals['grand_total'],
						'payment_status' => 'Unpaid',
						'created_at'     => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Periodic Invoice {$inv_no} created for {$days} day(s) (₹{$totals['grand_total']})." );

			// ── ACCOUNTS, JOURNAL, BANK RECONCILE & LOYALTY ──────────────────
			case 'save_ledger_entry':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$etype = sanitize_key( (string) ( $input['entry_type'] ?? 'journal' ) );
				$acct  = sanitize_text_field( wp_unslash( (string) ( $input['account_name'] ?? 'Cash / Bank' ) ) );
				$grp   = sanitize_text_field( wp_unslash( (string) ( $input['account_group'] ?? 'Current Assets' ) ) );
				$deb   = max( 0.0, (float) ( $input['debit_amount'] ?? 0 ) );
				$cred  = max( 0.0, (float) ( $input['credit_amount'] ?? 0 ) );
				$gst   = max( 0.0, (float) ( $input['gst_amount'] ?? 0 ) );
				if ( $deb <= 0 && $cred <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Positive debit or credit amount required.' );
				}
				$eno = 'ACC-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$wpdb->insert(
					"{$p}ad_ledger_entries",
					array(
						'company_id'    => $cid,
						'entry_no'      => $eno,
						'entry_type'    => $etype,
						'account_group' => $grp,
						'account_name'  => $acct,
						'debit_amount'  => $deb,
						'credit_amount' => $cred,
						'gst_amount'    => $gst,
						'ref_voucher'   => sanitize_text_field( wp_unslash( (string) ( $input['ref_voucher'] ?? '' ) ) ),
						'reconciled'    => 0,
						'entry_date'    => sanitize_text_field( (string) ( $input['entry_date'] ?? gmdate( 'Y-m-d' ) ) ),
						'notes'         => sanitize_textarea_field( wp_unslash( (string) ( $input['notes'] ?? '' ) ) ),
						'created_at'    => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Accounting Entry {$eno} posted ({$etype})." );

			case 'reconcile_bank_entry':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$eid = absint( $input['entry_id'] ?? 0 );
				$wpdb->update( "{$p}ad_ledger_entries", array( 'reconciled' => 1 ), array( 'id' => $eid, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => "Entry #{$eid} bank reconciled." );

			case 'adjust_loyalty_points':
				if ( ! AD_Universe_Security::is_feature_enabled( 'loyalty', $cid ) ) {
					return AD_Universe_ERP_API::deny( 'Loyalty Points module is disabled on your company plan.' );
				}
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$cust_id = absint( $input['customer_id'] ?? 0 );
				$delta   = (int) ( $input['points_delta'] ?? 0 );
				$tx      = ( $delta >= 0 ) ? 'earn' : 'redeem';
				$cust    = $wpdb->get_row( $wpdb->prepare( "SELECT id, loyalty_points FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A );
				if ( ! $cust || 0 === $delta ) {
					return AD_Universe_ERP_API::fail( 'Valid customer and non-zero points required.' );
				}
				$after = max( 0, (int) $cust['loyalty_points'] + $delta );
				$wpdb->update( "{$p}ad_customers", array( 'loyalty_points' => $after ), array( 'id' => $cust_id, 'company_id' => $cid ) );
				$wpdb->insert(
					"{$p}ad_loyalty_ledger",
					array(
						'company_id'    => $cid,
						'customer_id'   => $cust_id,
						'points_delta'  => $delta,
						'balance_after' => $after,
						'tx_type'       => $tx,
						'notes'         => sanitize_text_field( wp_unslash( (string) ( $input['notes'] ?? 'Manual adjustment' ) ) ),
						'created_at'    => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Loyalty balance updated ({$after} pts)." );

			// ── HRM REQUESTS & E-COMMERCE WEB ORDERS ─────────────────────────
			case 'save_hr_request':
				if ( ! in_array( $role, array( 'admin', 'technician', 'crm' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$rtype = sanitize_key( (string) ( $input['request_type'] ?? 'leave' ) );
				$title = sanitize_text_field( wp_unslash( (string) ( $input['title'] ?? '' ) ) );
				if ( '' === $title ) {
					return AD_Universe_ERP_API::fail( 'Title / Candidate / Reason required.' );
				}
				$req_tid = 'technician' === $role
					? (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) )
					: absint( $input['technician_id'] ?? 0 );
				if ( 'technician' === $role && 'holiday' === $rtype ) {
					$rtype = 'leave';
				}
				$wpdb->insert(
					"{$p}ad_hr_requests",
					array(
						'company_id'    => $cid,
						'technician_id' => $req_tid ?: null,
						'request_type'  => $rtype,
						'title'         => $title,
						'detail_text'   => sanitize_textarea_field( wp_unslash( (string) ( $input['detail_text'] ?? '' ) ) ),
						'from_date'     => sanitize_text_field( (string) ( $input['from_date'] ?? '' ) ) ?: null,
						'to_date'       => sanitize_text_field( (string) ( $input['to_date'] ?? '' ) ) ?: null,
						'amount'        => max( 0.0, (float) ( $input['amount'] ?? 0 ) ),
						'is_paid'       => ! empty( $input['is_paid'] ) ? 1 : 0,
						'status'        => ( 'holiday' === $rtype && 'technician' !== $role ) ? 'Published' : 'Pending',
						'created_at'    => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "HR {$rtype} entry saved." );

			case 'decide_hr_request':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$id     = absint( $input['request_id'] ?? 0 );
				$status = in_array( (string) ( $input['status'] ?? 'Approved' ), array( 'Approved', 'Denied' ), true ) ? (string) $input['status'] : 'Approved';
				$wpdb->update( "{$p}ad_hr_requests", array( 'status' => $status ), array( 'id' => $id, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => "HR request #{$id} {$status}." );

			case 'submit_expense_claim':
				if ( ! in_array( $role, array( 'admin', 'technician', 'crm' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$tid = 'technician' === $role
					? (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) )
					: absint( $input['technician_id'] ?? 0 );
				$amt = max( 0.0, (float) ( $input['amount'] ?? 0 ) );
				if ( $amt <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Positive claim amount required.' );
				}
				$wpdb->insert(
					"{$p}ad_hr_expenses",
					array(
						'company_id'    => $cid,
						'technician_id' => max( 1, $tid ),
						'expense_type'  => sanitize_text_field( wp_unslash( (string) ( $input['expense_type'] ?? 'Travel' ) ) ),
						'title'         => sanitize_text_field( wp_unslash( (string) ( $input['title'] ?? 'Field Claim' ) ) ),
						'travel_km'     => max( 0.0, (float) ( $input['travel_km'] ?? 0 ) ),
						'receipt_note'  => sanitize_text_field( wp_unslash( (string) ( $input['receipt_note'] ?? '' ) ) ),
						'amount'        => $amt,
						'status'        => 'Pending',
						'created_at'    => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Expense claim ₹{$amt} submitted." );

			case 'decide_expense_claim':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$id     = absint( $input['expense_id'] ?? 0 );
				$status = in_array( (string) ( $input['status'] ?? 'Approved' ), array( 'Approved', 'Rejected' ), true ) ? (string) $input['status'] : 'Approved';
				$wpdb->update( "{$p}ad_hr_expenses", array( 'status' => $status ), array( 'id' => $id, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => "Expense #{$id} marked {$status}." );

			case 'update_web_order':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$oid    = absint( $input['order_id'] ?? 0 );
				$status = sanitize_text_field( wp_unslash( (string) ( $input['order_status'] ?? 'Accepted' ) ) );
				$driver = sanitize_text_field( wp_unslash( (string) ( $input['driver_name'] ?? '' ) ) );
				$wo     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_web_orders WHERE id = %d AND company_id = %d", $oid, $cid ), ARRAY_A );
				if ( ! $wo ) {
					return AD_Universe_ERP_API::fail( 'Web order not found.', 404 );
				}
				$upd = array( 'order_status' => $status );
				if ( '' !== $driver ) {
					$upd['driver_name'] = $driver;
				}
				if ( ! empty( $input['convert_to_invoice'] ) && empty( $wo['invoice_id'] ) ) {
					$inv_no = 'INV-WEB-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
					$wpdb->insert(
						"{$p}ad_invoices",
						array(
							'company_id'     => $cid,
							'invoice_no'     => $inv_no,
							'doc_type'       => 'invoice',
							'customer_id'    => 1,
							'is_gst'         => 1,
							'items_json'     => (string) $wo['items_json'],
							'subtotal'       => (string) $wo['grand_total'],
							'tax_amount'     => '0.00',
							'grand_total'    => (string) $wo['grand_total'],
							'payment_status' => 'Paid' === $wo['payment_mode'] || 'Razorpay' === $wo['payment_mode'] ? 'Paid' : 'Unpaid',
							'created_at'     => current_time( 'mysql' ),
						)
					);
					$upd['invoice_id'] = (int) $wpdb->insert_id;
				}
				$wpdb->update( "{$p}ad_web_orders", $upd, array( 'id' => $oid, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => "Web Order #{$oid} updated ({$status})." );

			case 'save_company_settings':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$crow = AD_Universe_Security::get_company_row( $cid );
				$cur  = json_decode( (string) ( $crow['settings_json'] ?? '{}' ), true );
				if ( ! is_array( $cur ) ) {
					$cur = array();
				}
				$cur['inv_prefix']      = sanitize_text_field( wp_unslash( (string) ( $input['inv_prefix'] ?? 'INV-' ) ) );
				$cur['print_template']  = sanitize_key( (string) ( $input['print_template'] ?? 'standard' ) );
				$cur['label_category']  = sanitize_text_field( wp_unslash( (string) ( $input['label_category'] ?? 'Category' ) ) );
				$cur['label_color']     = sanitize_text_field( wp_unslash( (string) ( $input['label_color'] ?? 'Color' ) ) );
				$cur['suvidha_gstin']   = strtoupper( sanitize_text_field( wp_unslash( (string) ( $input['suvidha_gstin'] ?? '' ) ) ) );
				$cur['razorpay_mode']   = sanitize_key( (string) ( $input['razorpay_mode'] ?? 'test' ) );
				$cur['razorpay_key_id']     = sanitize_text_field( wp_unslash( (string) ( $input['razorpay_key_id'] ?? '' ) ) );
				$cur['google_maps_api_key'] = sanitize_text_field( wp_unslash( (string) ( $input['google_maps_api_key'] ?? '' ) ) );
				$cur['seo_title']       = sanitize_text_field( wp_unslash( (string) ( $input['seo_title'] ?? '' ) ) );
				$cur['seo_desc']        = sanitize_text_field( wp_unslash( (string) ( $input['seo_desc'] ?? '' ) ) );
				$cur['reg_mobile']      = sanitize_text_field( wp_unslash( (string) ( $input['reg_mobile'] ?? '' ) ) );
				$cur['care_no']         = sanitize_text_field( wp_unslash( (string) ( $input['care_no'] ?? '' ) ) );
				$cur['footer_text']     = sanitize_text_field( wp_unslash( (string) ( $input['footer_text'] ?? '' ) ) );
				$cur['job_terms']       = sanitize_textarea_field( wp_unslash( (string) ( $input['job_terms'] ?? '' ) ) );
				$cur['upi_qr_id']           = sanitize_text_field( wp_unslash( (string) ( $input['upi_qr_id'] ?? '' ) ) );
				$cur['review_msg']          = sanitize_textarea_field( wp_unslash( (string) ( $input['review_msg'] ?? '' ) ) );
				$cur['google_review_url']   = esc_url_raw( wp_unslash( (string) ( $input['google_review_url'] ?? '' ) ) );
				$raw_prim                   = trim( (string) wp_unslash( (string) ( $input['brand_primary_color'] ?? '' ) ) );
				$raw_acc                    = trim( (string) wp_unslash( (string) ( $input['brand_accent_color'] ?? '' ) ) );
				$b_prim                     = function_exists( 'sanitize_hex_color' ) ? sanitize_hex_color( $raw_prim ) : ( preg_match( '/^#[0-9a-fA-F]{6}$/', $raw_prim ) ? $raw_prim : '' );
				$b_acc                      = function_exists( 'sanitize_hex_color' ) ? sanitize_hex_color( $raw_acc ) : ( preg_match( '/^#[0-9a-fA-F]{6}$/', $raw_acc ) ? $raw_acc : '' );
				$cur['brand_primary_color'] = $b_prim ? $b_prim : '';
				$cur['brand_accent_color']  = $b_acc ? $b_acc : '';
				$cur['brand_logo_url']      = esc_url_raw( wp_unslash( (string) ( $input['brand_logo_url'] ?? '' ) ) );
				$wpdb->update( "{$p}ad_companies", array( 'settings_json' => wp_json_encode( $cur ) ), array( 'id' => $cid ) );
				return array( 'success' => true, 'message' => 'Company Invoice, Print, Job Sheet Terms, UPI QR, Review & SEO settings saved.' );

			// ── LOCATIONS (COUNTRY, STATE, CITY, AREA & PINCODE), MESSAGING & SUPPORT ──
			case 'save_location':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$country = sanitize_text_field( wp_unslash( (string) ( $input['country'] ?? 'India' ) ) ) ?: 'India';
				$state   = sanitize_text_field( wp_unslash( (string) ( $input['state_name'] ?? '' ) ) );
				$city    = sanitize_text_field( wp_unslash( (string) ( $input['city_name'] ?? '' ) ) );
				$area_n  = sanitize_text_field( wp_unslash( (string) ( $input['area_name'] ?? '' ) ) );
				$pin     = preg_replace( '/[^A-Za-z0-9\- ]+/', '', (string) ( $input['pincode'] ?? '' ) );
				if ( '' === $state ) {
					return AD_Universe_ERP_API::fail( 'Country and State name are required.' );
				}
				$wpdb->insert(
					"{$p}ad_locations",
					array(
						'company_id' => $cid,
						'country'    => $country,
						'state_name' => $state,
						'city_name'  => $city ?: null,
						'area_name'  => $area_n ?: null,
						'pincode'    => trim( $pin ) ?: null,
						'created_at' => current_time( 'mysql' ),
					)
				);
				$label_parts = array_filter( array( $area_n, $city, $state, $country ) );
				return array( 'success' => true, 'message' => 'Saved to Locations Master: ' . implode( ' · ', $label_parts ) );

			case 'delete_location':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$loc_id = absint( $input['location_id'] ?? 0 );
				if ( $loc_id <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Invalid location ID.' );
				}
				$wpdb->delete( "{$p}ad_locations", array( 'company_id' => $cid, 'id' => $loc_id ) );
				return array( 'success' => true, 'message' => 'Custom location removed from master.' );

			case 'save_messaging_config':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$chan = sanitize_key( (string) ( $input['channel'] ?? 'email' ) );
				return AD_Universe_Comm_Gateway::save_channel_config( $cid, $chan, $input );

			case 'send_test_email':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				return AD_Universe_Comm_Gateway::send_test_email( $cid, $input );

			case 'send_test_sms':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				return AD_Universe_Comm_Gateway::send_test_sms( $cid, $input );

			case 'send_test_whatsapp':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				return AD_Universe_Comm_Gateway::send_test_whatsapp( $cid, $input );

			case 'send_bulk_promo_emails':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				return AD_Universe_Comm_Gateway::send_bulk_promo_emails( $cid, $uid, $input );

			case 'connect_lead_webhook':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$prov   = sanitize_key( (string) ( $input['provider'] ?? 'google_ads' ) );
				$branch = sanitize_text_field( wp_unslash( (string) ( $input['branch_name'] ?? 'Main Branch' ) ) ) ?: 'Main Branch';
				$key    = 'adwh_' . bin2hex( random_bytes( 10 ) );
				$url    = home_url( '/wp-json/ad-universe/v1/lead-webhook/' . $cid . '/' . $prov );
				$wpdb->insert(
					"{$p}ad_lead_webhooks",
					array(
						'company_id'   => $cid,
						'provider'     => $prov,
						'branch_name'  => $branch,
						'webhook_url'  => $url,
						'webhook_key'  => $key,
						'is_connected' => 1,
					)
				);
				return array( 'success' => true, 'message' => ucfirst( str_replace( '_', ' ', $prov ) ) . " webhook connected ({$key})." );

			case 'test_lead_webhook':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$prov  = sanitize_key( (string) ( $input['provider'] ?? 'google_ads' ) );
				$lcode = 'LD-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$src   = ( 'facebook_leads' === $prov ) ? 'Facebook' : 'Google Ads';
				$wpdb->insert(
					"{$p}ad_leads",
					array(
						'company_id' => $cid,
						'lead_code'  => $lcode,
						'full_name'  => $src . ' Test Prospect',
						'mobile'     => '9898' . (string) wp_rand( 100000, 999999 ),
						'source'     => $src,
						'status'     => 'New',
						'notes'      => 'Webhook test event captured automatically',
						'created_at' => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => "Test {$src} lead {$lcode} captured into CRM Leads!" );

			case 'save_support_ticket':
				if ( ! in_array( $role, array( 'admin', 'crm', 'billing', 'platform' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$kind    = in_array( (string) ( $input['ticket_kind'] ?? 'support' ), array( 'support', 'customization' ), true ) ? (string) $input['ticket_kind'] : 'support';
				$subject = sanitize_text_field( wp_unslash( (string) ( $input['subject'] ?? '' ) ) );
				$msg     = sanitize_textarea_field( wp_unslash( (string) ( $input['message'] ?? '' ) ) );
				if ( '' === $subject || '' === $msg ) {
					return AD_Universe_ERP_API::fail( 'Subject and message are required.' );
				}
				$tno = ( 'customization' === $kind ? 'CUST-' : 'SUP-' ) . strtoupper( bin2hex( random_bytes( 3 ) ) );
				$wpdb->insert(
					"{$p}ad_support_tickets",
					array(
						'company_id'   => $cid,
						'ticket_no'    => $tno,
						'ticket_kind'  => $kind,
						'product_type' => sanitize_text_field( wp_unslash( (string) ( $input['product_type'] ?? 'AD Universe ERP' ) ) ),
						'error_type'   => sanitize_text_field( wp_unslash( (string) ( $input['error_type'] ?? 'Feature Request' ) ) ),
						'urgency'      => sanitize_text_field( wp_unslash( (string) ( $input['urgency'] ?? 'Normal' ) ) ),
						'subject'      => $subject,
						'message'      => $msg,
						'replies_json' => wp_json_encode( array( array( 'at' => current_time( 'mysql' ), 'text' => $msg ) ) ),
						'status'       => 'Open',
						'created_at'   => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => ucfirst( $kind ) . " ticket {$tno} submitted." );

			case 'reply_support_ticket':
				if ( ! in_array( $role, array( 'admin', 'crm', 'billing', 'platform' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$tid   = absint( $input['ticket_id'] ?? 0 );
				$reply = sanitize_textarea_field( wp_unslash( (string) ( $input['reply'] ?? '' ) ) );
				$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_support_tickets WHERE id = %d AND company_id = %d", $tid, $cid ), ARRAY_A );
				if ( ! $row || '' === $reply ) {
					return AD_Universe_ERP_API::fail( 'Ticket and reply text required.' );
				}
				$replies   = json_decode( (string) ( $row['replies_json'] ?? '[]' ), true ) ?: array();
				$replies[] = array( 'at' => current_time( 'mysql' ), 'text' => $reply );
				$wpdb->update(
					"{$p}ad_support_tickets",
					array( 'replies_json' => wp_json_encode( $replies ), 'status' => 'Responded' ),
					array( 'id' => $tid, 'company_id' => $cid )
				);
				return array( 'success' => true, 'message' => "Reply added to {$row['ticket_no']}." );

			// ── MYSERVICECRM MASTERS, INSTALLMENTS, EMPLOYEE STOCK & PERMISSIONS ──
			case 'save_crm_master':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$mtype = sanitize_key( (string) ( $input['master_type'] ?? 'oem' ) );
				$name  = sanitize_text_field( wp_unslash( (string) ( $input['name'] ?? '' ) ) );
				$code  = strtoupper( sanitize_text_field( wp_unslash( (string) ( $input['code'] ?? '' ) ) ) );
				if ( '' === $name ) {
					return AD_Universe_ERP_API::fail( 'Master entry name is required.' );
				}
				$meta_arr = array();
				if ( isset( $input['meta_amount'] ) && is_numeric( $input['meta_amount'] ) ) {
					$meta_arr['amount'] = max( 0.0, round( (float) $input['meta_amount'], 2 ) );
				}
				if ( isset( $input['meta_duration_months'] ) && is_numeric( $input['meta_duration_months'] ) ) {
					$meta_arr['duration_months'] = max( 1, min( 60, (int) $input['meta_duration_months'] ) );
				}
				if ( ! empty( $input['meta_frequency'] ) ) {
					$meta_arr['frequency'] = sanitize_text_field( wp_unslash( (string) $input['meta_frequency'] ) );
				}
				if ( isset( $input['meta_features'] ) ) {
					$meta_arr['features'] = sanitize_textarea_field( wp_unslash( (string) $input['meta_features'] ) );
				}
				if ( isset( $input['meta_description'] ) ) {
					$meta_arr['description'] = sanitize_textarea_field( wp_unslash( (string) $input['meta_description'] ) );
				}
				if ( isset( $input['meta_banner_subtitle'] ) && '' !== trim( (string) $input['meta_banner_subtitle'] ) ) {
					$meta_arr['description'] = sanitize_textarea_field( wp_unslash( (string) $input['meta_banner_subtitle'] ) );
				}
				if ( isset( $input['meta_warranty_months'] ) && is_numeric( $input['meta_warranty_months'] ) ) {
					$meta_arr['warranty_months'] = max( 0, (int) $input['meta_warranty_months'] );
				}
				if ( 'promo_banner' === $mtype ) {
					$target_cid = absint( $input['meta_customer_id'] ?? 0 );
					if ( $target_cid > 0 ) {
						$valid_c = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE id = %d AND company_id = %d LIMIT 1", $target_cid, $cid ) );
						$target_cid = $valid_c > 0 ? $valid_c : 0;
					}
					$meta_arr['customer_id'] = $target_cid;
					$meta_arr['cta_label']   = sanitize_text_field( wp_unslash( (string) ( $input['meta_cta_label'] ?? 'Explore Offer' ) ) ) ?: 'Explore Offer';
					$cta_t                   = sanitize_key( (string) ( $input['meta_cta_target'] ?? 'book' ) );
					$meta_arr['cta_target']  = in_array( $cta_t, array( 'book', 'bills', 'complaints', 'tickets', 'home' ), true ) ? $cta_t : 'book';
					$meta_arr['image_url']   = esc_url_raw( wp_unslash( (string) ( $input['meta_image_url'] ?? '' ) ) );
					$accent                  = sanitize_key( (string) ( $input['meta_accent'] ?? 'warm' ) );
					$meta_arr['accent']      = in_array( $accent, array( 'warm', 'teal', 'indigo', 'emerald' ), true ) ? $accent : 'warm';
				}
				$meta_json = wp_json_encode( $meta_arr ) ?: '{}';
				$wpdb->insert(
					"{$p}ad_crm_masters",
					array(
						'company_id'  => $cid,
						'master_type' => $mtype,
						'code'        => $code ?: null,
						'name'        => $name,
						'meta_json'   => $meta_json,
						'is_active'   => 1,
						'created_at'  => current_time( 'mysql' ),
					)
				);
				$new_mid = (int) ( $wpdb->insert_id ?? 0 );
				return array(
					'success' => true,
					'message' => strtoupper( $mtype ) . " '{$name}' added to Masters.",
					'id'      => $new_mid,
					'master'  => array(
						'id'          => $new_mid,
						'master_type' => $mtype,
						'code'        => $code,
						'name'        => $name,
						'meta'        => $meta_arr,
					),
				);

			case 'update_crm_master':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$mid  = absint( $input['master_id'] ?? 0 );
				$row  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_crm_masters WHERE id = %d AND company_id = %d", $mid, $cid ), ARRAY_A );
				if ( ! $row ) {
					return AD_Universe_ERP_API::fail( 'Master entry not found.', 404 );
				}
				$name = sanitize_text_field( wp_unslash( (string) ( $input['name'] ?? $row['name'] ) ) );
				$code = strtoupper( sanitize_text_field( wp_unslash( (string) ( $input['code'] ?? $row['code'] ?? '' ) ) ) );
				if ( '' === $name ) {
					return AD_Universe_ERP_API::fail( 'Master entry name is required.' );
				}
				$meta_arr = json_decode( (string) ( $row['meta_json'] ?? '{}' ), true );
				$meta_arr = is_array( $meta_arr ) ? $meta_arr : array();
				if ( array_key_exists( 'meta_amount', $input ) && is_numeric( $input['meta_amount'] ) ) {
					$meta_arr['amount'] = max( 0.0, round( (float) $input['meta_amount'], 2 ) );
				}
				if ( array_key_exists( 'meta_duration_months', $input ) && is_numeric( $input['meta_duration_months'] ) ) {
					$meta_arr['duration_months'] = max( 1, min( 60, (int) $input['meta_duration_months'] ) );
				}
				if ( array_key_exists( 'meta_frequency', $input ) ) {
					$meta_arr['frequency'] = sanitize_text_field( wp_unslash( (string) $input['meta_frequency'] ) );
				}
				if ( array_key_exists( 'meta_features', $input ) ) {
					$meta_arr['features'] = sanitize_textarea_field( wp_unslash( (string) $input['meta_features'] ) );
				}
				if ( array_key_exists( 'meta_description', $input ) ) {
					$meta_arr['description'] = sanitize_textarea_field( wp_unslash( (string) $input['meta_description'] ) );
				}
				if ( 'promo_banner' === (string) ( $row['master_type'] ?? '' ) ) {
					if ( array_key_exists( 'meta_customer_id', $input ) ) {
						$target_cid = absint( $input['meta_customer_id'] ?? 0 );
						if ( $target_cid > 0 ) {
							$valid_c = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE id = %d AND company_id = %d LIMIT 1", $target_cid, $cid ) );
							$target_cid = $valid_c > 0 ? $valid_c : 0;
						}
						$meta_arr['customer_id'] = $target_cid;
					}
					if ( array_key_exists( 'meta_cta_label', $input ) ) {
						$meta_arr['cta_label'] = sanitize_text_field( wp_unslash( (string) $input['meta_cta_label'] ) ) ?: 'Explore Offer';
					}
					if ( array_key_exists( 'meta_cta_target', $input ) ) {
						$cta_t                  = sanitize_key( (string) $input['meta_cta_target'] );
						$meta_arr['cta_target'] = in_array( $cta_t, array( 'book', 'bills', 'complaints', 'tickets', 'home' ), true ) ? $cta_t : 'book';
					}
					if ( array_key_exists( 'meta_image_url', $input ) ) {
						$meta_arr['image_url'] = esc_url_raw( wp_unslash( (string) $input['meta_image_url'] ) );
					}
					if ( array_key_exists( 'meta_accent', $input ) ) {
						$accent             = sanitize_key( (string) $input['meta_accent'] );
						$meta_arr['accent'] = in_array( $accent, array( 'warm', 'teal', 'indigo', 'emerald' ), true ) ? $accent : 'warm';
					}
				}
				$wpdb->update(
					"{$p}ad_crm_masters",
					array(
						'name'      => $name,
						'code'      => $code ?: null,
						'meta_json' => wp_json_encode( $meta_arr ) ?: '{}',
						'is_active' => array_key_exists( 'is_active', $input ) ? ( ! empty( $input['is_active'] ) ? 1 : 0 ) : (int) ( $row['is_active'] ?? 1 ),
					),
					array( 'id' => $mid, 'company_id' => $cid )
				);
				return array( 'success' => true, 'message' => "Master entry '{$name}' updated cleanly." );

			case 'toggle_crm_master':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$mid = absint( $input['master_id'] ?? 0 );
				$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_crm_masters WHERE id = %d AND company_id = %d", $mid, $cid ), ARRAY_A );
				if ( ! $row ) {
					return AD_Universe_ERP_API::fail( 'Master entry not found.', 404 );
				}
				$next = ! empty( $row['is_active'] ) ? 0 : 1;
				$wpdb->update( "{$p}ad_crm_masters", array( 'is_active' => $next ), array( 'id' => $mid, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => $row['name'] . ( $next ? ' activated.' : ' deactivated.' ) );

			case 'delete_crm_master':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$mid = absint( $input['master_id'] ?? 0 );
				$wpdb->delete( "{$p}ad_crm_masters", array( 'company_id' => $cid, 'id' => $mid ) );
				return array( 'success' => true, 'message' => 'Master entry deleted.' );

			case 'send_service_reminder':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'billing', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$cust_id  = absint( $input['customer_id'] ?? 0 );
				$amc_id   = absint( $input['contract_id'] ?? 0 ) ?: null;
				$pm_id    = absint( $input['pm_id'] ?? 0 ) ?: null;
				$comp_id  = absint( $input['complaint_id'] ?? 0 ) ?: null;
				$chan     = sanitize_key( (string) ( $input['channel'] ?? 'whatsapp' ) );
				if ( ! in_array( $chan, array( 'whatsapp', 'sms', 'email' ), true ) ) {
					$chan = 'whatsapp';
				}
				$mtype    = sanitize_key( (string) ( $input['message_type'] ?? 'service_reminder' ) );
				$cust_row = $cust_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT id, full_name, mobile, email FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ), ARRAY_A ) : null;
				$rec_name = sanitize_text_field( wp_unslash( (string) ( $input['recipient_name'] ?? ( $cust_row['full_name'] ?? '' ) ) ) );
				$mobile   = preg_replace( '/\D+/', '', (string) ( $input['mobile'] ?? ( $cust_row['mobile'] ?? '' ) ) );
				$email    = sanitize_email( wp_unslash( (string) ( $input['email'] ?? ( $cust_row['email'] ?? '' ) ) ) );
				$msg_text = sanitize_textarea_field( wp_unslash( (string) ( $input['message_text'] ?? '' ) ) );
				if ( '' === $msg_text ) {
					return AD_Universe_ERP_API::fail( 'Reminder message text is required.' );
				}
				$status = 'Logged';
				if ( 'email' === $chan && is_email( $email ) ) {
					$mail_res = AD_Universe_Comm_Gateway::send_company_email( $cid, $email, 'AD Universe Service & AMC Reminder', nl2br( esc_html( $msg_text ) ) );
					$status   = ! empty( $mail_res['sent'] ) ? 'Emailed (SMTP)' : 'Email Failed';
				} elseif ( 'whatsapp' === $chan ) {
					$wa_cfg = AD_Universe_Comm_Gateway::get_channel_config( $cid, 'whatsapp', true );
					if ( ! empty( $wa_cfg['is_active'] ) && '' !== $mobile ) {
						$wa_res = AD_Universe_Comm_Gateway::send_company_whatsapp( $cid, $mobile, $msg_text, 'text', $wa_cfg );
						$status = ! empty( $wa_res['success'] ) ? 'WhatsApp Sent' : 'WhatsApp Ready';
					} else {
						$status = 'WhatsApp Ready';
					}
				} elseif ( 'sms' === $chan ) {
					$sms_cfg = AD_Universe_Comm_Gateway::get_channel_config( $cid, 'sms', true );
					if ( ! empty( $sms_cfg['is_active'] ) && '' !== $mobile ) {
						$sms_res = AD_Universe_Comm_Gateway::send_company_sms( $cid, $mobile, $msg_text, $sms_cfg );
						$status  = ! empty( $sms_res['success'] ) ? 'SMS Dispatched' : 'SMS Failed';
					} else {
						$status = 'SMS Dispatched';
					}
				}
				$wpdb->insert(
					"{$p}ad_service_messages",
					array(
						'company_id'     => $cid,
						'customer_id'    => $cust_id ?: null,
						'contract_id'    => $amc_id,
						'pm_id'          => $pm_id,
						'complaint_id'   => $comp_id,
						'channel'        => $chan,
						'message_type'   => $mtype,
						'recipient_name' => $rec_name ?: 'Customer',
						'mobile'         => $mobile ?: null,
						'email'          => $email ?: null,
						'message_text'   => $msg_text,
						'status'         => $status,
						'sent_by'        => $uid,
						'created_at'     => current_time( 'mysql' ),
					)
				);
				$digits = preg_replace( '/\D+/', '', (string) $mobile );
				$wa_num = strlen( $digits ) === 10 ? '91' . $digits : $digits;
				$wa_url = ( 'whatsapp' === $chan && '' !== $wa_num ) ? 'https://wa.me/' . $wa_num . '?text=' . rawurlencode( $msg_text ) : '';
				return array(
					'success' => true,
					'message' => strtoupper( $chan ) . " service/AMC message logged for {$rec_name} ({$status}).",
					'wa_url'  => $wa_url,
					'id'      => (int) $wpdb->insert_id,
				);

			case 'save_message_templates':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$crow = AD_Universe_Security::get_company_row( $cid );
				$cur  = json_decode( (string) ( $crow['settings_json'] ?? '{}' ), true );
				if ( ! is_array( $cur ) ) {
					$cur = array();
				}
				$cur['message_templates'] = array(
					'service_assigned'   => sanitize_textarea_field( wp_unslash( (string) ( $input['tpl_service_assigned'] ?? '' ) ) ),
					'otp_share'          => sanitize_textarea_field( wp_unslash( (string) ( $input['tpl_otp_share'] ?? '' ) ) ),
					'pm_due_reminder'    => sanitize_textarea_field( wp_unslash( (string) ( $input['tpl_pm_due_reminder'] ?? '' ) ) ),
					'amc_expiry_reminder' => sanitize_textarea_field( wp_unslash( (string) ( $input['tpl_amc_expiry_reminder'] ?? '' ) ) ),
					'installment_due'    => sanitize_textarea_field( wp_unslash( (string) ( $input['tpl_installment_due'] ?? '' ) ) ),
					'review_request'     => sanitize_textarea_field( wp_unslash( (string) ( $input['tpl_review_request'] ?? '' ) ) ),
				);
				$wpdb->update( "{$p}ad_companies", array( 'settings_json' => wp_json_encode( $cur ) ), array( 'id' => $cid ) );
				return array( 'success' => true, 'message' => 'Service & AMC reminder templates saved.' );

			case 'import_master_csv':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$target = sanitize_key( (string) ( $input['import_target'] ?? 'customers' ) );
				$raw    = trim( (string) ( $input['csv_rows'] ?? '' ) );
				if ( '' === $raw ) {
					return AD_Universe_ERP_API::fail( 'Paste CSV lines (comma-separated) to import.' );
				}
				$lines    = preg_split( '/\r\n|\r|\n/', $raw ) ?: array();
				$imported = 0;
				foreach ( $lines as $line ) {
					$cols = array_map( 'trim', str_getcsv( $line ) );
					if ( count( $cols ) < 2 || '' === $cols[0] ) {
						continue;
					}
					if ( 'items' === $target ) {
						$sku = strtoupper( sanitize_text_field( $cols[0] ) );
						$dup = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_inventory WHERE company_id = %d AND part_code = %s", $cid, $sku ) );
						if ( $dup <= 0 ) {
							$wpdb->insert(
								"{$p}ad_inventory",
								array(
									'company_id'    => $cid,
									'part_code'     => $sku,
									'name'          => sanitize_text_field( $cols[1] ),
									'selling_price' => max( 0.0, (float) ( $cols[2] ?? 0 ) ),
									'stock_qty'     => max( 0.0, (float) ( $cols[3] ?? 10 ) ),
									'created_at'    => current_time( 'mysql' ),
								)
							);
							++$imported;
						}
					} else {
						$mob = preg_replace( '/\D+/', '', (string) $cols[1] );
						if ( strlen( $mob ) >= 10 ) {
							$dup = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND mobile = %s", $cid, $mob ) );
							if ( $dup <= 0 ) {
								$wpdb->insert(
									"{$p}ad_customers",
									array(
										'company_id'    => $cid,
										'customer_code' => 'CUS-' . strtoupper( bin2hex( random_bytes( 3 ) ) ),
										'full_name'     => sanitize_text_field( $cols[0] ),
										'mobile'        => $mob,
										'area'          => sanitize_text_field( $cols[2] ?? 'Vadodara' ) ?: 'Vadodara',
										'city'          => sanitize_text_field( $cols[3] ?? 'Vadodara' ) ?: 'Vadodara',
										'created_at'    => current_time( 'mysql' ),
									)
								);
								++$imported;
							}
						}
					}
				}
				if ( 'customer' === sanitize_key( (string) ( $input['import_target'] ?? '' ) ) || 'customers' === $target ) {
					return self::import_customers_csv_rows( $cid, $raw );
				}
				return array( 'success' => true, 'message' => "Imported {$imported} {$target} record(s) cleanly." );

			case 'import_customers_csv':
			case 'import_customers_excel':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$parsed_rows = array();
				if ( isset( $_FILES['import_file'] ) && is_array( $_FILES['import_file'] ) && UPLOAD_ERR_OK === (int) ( $_FILES['import_file']['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
					$fn_ext = strtolower( pathinfo( (string) ( $_FILES['import_file']['name'] ?? '' ), PATHINFO_EXTENSION ) );
					$tmp_f  = (string) ( $_FILES['import_file']['tmp_name'] ?? '' );
					if ( 'xlsx' === $fn_ext && '' !== $tmp_f ) {
						$parsed_rows = AD_Universe_Excel::parse_xlsx_file( $tmp_f );
					} elseif ( '' !== $tmp_f && is_file( $tmp_f ) ) {
						$raw = trim( (string) file_get_contents( $tmp_f ) );
					}
				}
				if ( empty( $parsed_rows ) ) {
					$raw = trim( (string) ( $raw ?? ( $input['csv_rows'] ?? '' ) ) );
					if ( '' === $raw ) {
						return AD_Universe_ERP_API::fail( 'Upload an Excel (.xlsx) or CSV file, or paste CSV lines matching the Sample Template.' );
					}
				}
				return self::import_customers_csv_rows( $cid, $raw ?? '', $parsed_rows );

			case 'allocate_bulk_services':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$raw_ids = $input['service_ids'] ?? array();
				if ( is_string( $raw_ids ) ) {
					$raw_ids = explode( ',', $raw_ids );
				}
				$ids     = array_values( array_unique( array_filter( array_map( 'absint', is_array( $raw_ids ) ? $raw_ids : array() ) ) ) );
				$tech_id = absint( $input['technician_id'] ?? 0 );
				if ( empty( $ids ) ) {
					return AD_Universe_ERP_API::fail( 'Select at least one scheduled service row.' );
				}
				$tech_name = '';
				if ( $tech_id > 0 ) {
					$t_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, full_name FROM {$p}ad_technicians WHERE id = %d AND company_id = %d AND is_active = 1 LIMIT 1", $tech_id, $cid ), ARRAY_A );
					if ( ! $t_row ) {
						return AD_Universe_ERP_API::fail( 'Selected technician not found in your company.', 404 );
					}
					$tech_name = (string) ( $t_row['full_name'] ?? '' );
				}
				$created       = 0;
				$allocated_ids = array();
				$now_ts        = current_time( 'mysql' );
				foreach ( $ids as $sid ) {
					$ss = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_scheduled_services WHERE id = %d AND company_id = %d", $sid, $cid ), ARRAY_A );
					if ( ! $ss || 'Completed' === (string) ( $ss['status'] ?? '' ) ) {
						continue;
					}
					$existing_tid = absint( $ss['ticket_id'] ?? 0 );
					if ( $existing_tid > 0 ) {
						if ( $tech_id > 0 ) {
							$wpdb->update(
								"{$p}ad_complaints",
								array( 'technician_id' => $tech_id, 'status' => 'Assigned', 'assigned_at' => $now_ts, 'updated_at' => $now_ts ),
								array( 'id' => $existing_tid, 'company_id' => $cid )
							);
							$wpdb->update(
								"{$p}ad_scheduled_services",
								array( 'status' => 'Allocated', 'technician_id' => $tech_id ),
								array( 'id' => $sid, 'company_id' => $cid )
							);
							$allocated_ids[] = $sid;
							++$created;
						}
						continue;
					}
					$cust    = $wpdb->get_row( $wpdb->prepare( "SELECT id, full_name, area, city, lat, lng FROM {$p}ad_customers WHERE id = %d AND company_id = %d", (int) $ss['customer_id'], $cid ), ARRAY_A ) ?: array();
					$addr_id = 0;
					if ( ! empty( $ss['appliance_id'] ) ) {
						$addr_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT address_id FROM {$p}ad_appliances WHERE id = %d AND company_id = %d LIMIT 1", (int) $ss['appliance_id'], $cid ) );
					}
					$addr_row = $addr_id > 0
						? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_customer_addresses WHERE id = %d AND company_id = %d LIMIT 1", $addr_id, $cid ), ARRAY_A )
						: null;
					$area     = trim( (string) ( $addr_row['area'] ?? $ss['area'] ?? ( $cust['area'] ?? '' ) ) );
					$coords   = AD_Universe_Security::get_area_coordinates( $area ?: (string) ( $addr_row['city'] ?? ( $cust['city'] ?? '' ) ) );
					$lat      = ! empty( $addr_row['lat'] ) ? (float) $addr_row['lat'] : ( ! empty( $cust['lat'] ) ? (float) $cust['lat'] : $coords[0] );
					$lng      = ! empty( $addr_row['lng'] ) ? (float) $addr_row['lng'] : ( ! empty( $cust['lng'] ) ? (float) $cust['lng'] : $coords[1] );
					$svc_type = ( 'warranty' === (string) $ss['source_type'] ) ? 'Warranty Routine Service' : 'AMC Service';
					$tkt_no   = 'TKT-' . gmdate( 'y' ) . '-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
					$wpdb->insert(
						"{$p}ad_complaints",
						array(
							'company_id'          => $cid,
							'ticket_no'           => $tkt_no,
							'customer_id'         => (int) $ss['customer_id'],
							'address_id'          => $addr_id ?: null,
							'appliance_id'        => ! empty( $ss['appliance_id'] ) ? (int) $ss['appliance_id'] : null,
							'technician_id'       => $tech_id ?: null,
							'area'                => $area ?: null,
							'source'              => 'Services Calendar',
							'service_type'        => $svc_type,
							'lat'                 => $lat,
							'lng'                 => $lng,
							'assigned_at'         => $tech_id > 0 ? $now_ts : null,
							'problem_category'    => (string) ( $ss['category'] ?: 'RO Purifier' ),
							'problem_description' => "{$svc_type} Visit #{$ss['visit_number']}/{$ss['total_visits']} ({$ss['source_ref']}) — " . ( $ss['model_name'] ?: $ss['category'] ),
							'custom_fields_json'  => wp_json_encode( array( 'call_type' => $svc_type, 'schedule_date' => $ss['scheduled_date'], 'source_ref' => $ss['source_ref'] ) ),
							'priority'            => 'Medium',
							'status'              => $tech_id > 0 ? 'Assigned' : 'New',
							'completion_otp'      => (string) wp_rand( 100000, 999999 ),
							'sla_due_at'          => gmdate( 'Y-m-d 18:00:00', strtotime( (string) $ss['scheduled_date'] ) ?: time() ),
							'created_at'          => $now_ts,
							'updated_at'          => $now_ts,
						)
					);
					$tkt_id = (int) ( $wpdb->insert_id ?? 0 );
					$wpdb->update(
						"{$p}ad_scheduled_services",
						array( 'status' => 'Allocated', 'ticket_id' => $tkt_id ?: null, 'technician_id' => $tech_id ?: null ),
						array( 'id' => $sid, 'company_id' => $cid )
					);
					$allocated_ids[] = $sid;
					++$created;
				}
				AD_Universe_Security::log_audit( 'BULK_SERVICES_ALLOCATED', array( 'count' => $created, 'tech_id' => $tech_id ), $cid );
				return array(
					'success'         => true,
					'message'         => $tech_id > 0 ? "{$created} service(s) bulk-allocated to {$tech_name}." : "{$created} scheduled service(s) added to Dispatch Queue.",
					'count'           => $created,
					'allocated_ids'   => $allocated_ids,
					'technician_id'   => $tech_id,
					'technician_name' => $tech_name,
				);

			case 'notify_selected_services':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'platform' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$raw_ids = $input['service_ids'] ?? array();
				if ( is_string( $raw_ids ) ) {
					$raw_ids = explode( ',', $raw_ids );
				}
				$ids  = array_values( array_unique( array_filter( array_map( 'absint', is_array( $raw_ids ) ? $raw_ids : array() ) ) ) );
				$chan = sanitize_key( (string) ( $input['channel'] ?? 'app_email' ) );
				if ( ! in_array( $chan, array( 'app_email', 'all', 'app', 'whatsapp', 'sms', 'email' ), true ) ) {
					$chan = 'app_email';
				}
				if ( empty( $ids ) ) {
					return AD_Universe_ERP_API::fail( 'Select at least one scheduled service row to notify.' );
				}
				$sent         = 0;
				$emailed      = 0;
				$wa_links     = array();
				$notified_ids = array();
				$send_email   = in_array( $chan, array( 'app_email', 'email', 'all' ), true );
				foreach ( $ids as $sid ) {
					$ss = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_scheduled_services WHERE id = %d AND company_id = %d", $sid, $cid ), ARRAY_A );
					if ( ! $ss ) {
						continue;
					}
					$cust = $wpdb->get_row( $wpdb->prepare( "SELECT id, full_name, mobile, email FROM {$p}ad_customers WHERE id = %d AND company_id = %d", (int) $ss['customer_id'], $cid ), ARRAY_A ) ?: array();
					$plan_lbl = ( 'warranty' === (string) $ss['source_type'] ) ? 'Warranty Routine Service' : 'AMC Service';
					$msg_text = sanitize_textarea_field( wp_unslash( (string) ( $input['custom_message'] ?? '' ) ) );
					if ( '' === $msg_text ) {
						$msg_text = sprintf(
							'Namaste %s, your upcoming %s (Visit #%d/%d) for %s (%s) is scheduled on %s. Our technician will visit per your slot.',
							(string) ( $cust['full_name'] ?? 'Customer' ),
							$plan_lbl,
							(int) $ss['visit_number'],
							(int) $ss['total_visits'],
							(string) ( $ss['model_name'] ?: $ss['category'] ),
							(string) ( $ss['source_ref'] ?? '' ),
							(string) $ss['scheduled_date']
						);
					}
					$wpdb->insert(
						"{$p}ad_customer_notifications",
						array(
							'company_id'  => $cid,
							'customer_id' => (int) $ss['customer_id'],
							'title'       => "{$plan_lbl} Reminder ({$ss['scheduled_date']})",
							'message'     => $msg_text,
							'channel'     => $chan,
							'ref_type'    => 'scheduled_service',
							'ref_id'      => $sid,
							'created_at'  => current_time( 'mysql' ),
						)
					);
					$email_ok = false;
					if ( $send_email && ! empty( $cust['email'] ) && is_email( (string) $cust['email'] ) ) {
						$mail_res = AD_Universe_Comm_Gateway::send_company_email( $cid, (string) $cust['email'], "{$plan_lbl} Reminder — {$ss['scheduled_date']}", nl2br( esc_html( $msg_text ) ) );
						$email_ok = ! empty( $mail_res['sent'] );
						if ( $email_ok ) {
							++$emailed;
						}
					}
					$wpdb->insert(
						"{$p}ad_service_messages",
						array(
							'company_id'     => $cid,
							'customer_id'    => (int) $ss['customer_id'],
							'channel'        => $chan,
							'message_type'   => $ss['source_type'] . '_service_reminder',
							'recipient_name' => (string) ( $cust['full_name'] ?? '' ),
							'mobile'         => (string) ( $cust['mobile'] ?? '' ),
							'email'          => (string) ( $cust['email'] ?? '' ),
							'message_text'   => $msg_text,
							'status'         => $email_ok ? 'App + Email Sent' : 'App Alert Sent',
							'sent_by'        => $uid,
							'created_at'     => current_time( 'mysql' ),
						)
					);
					$dig = preg_replace( '/\D+/', '', (string) ( $cust['mobile'] ?? '' ) );
					if ( strlen( $dig ) >= 10 ) {
						$wa_num     = strlen( $dig ) === 10 ? '91' . $dig : $dig;
						$wa_links[] = 'https://wa.me/' . $wa_num . '?text=' . rawurlencode( $msg_text );
					}
					$next_st = in_array( (string) $ss['status'], array( 'Allocated', 'Completed' ), true ) ? (string) $ss['status'] : 'Notified';
					$wpdb->update( "{$p}ad_scheduled_services", array( 'notified_at' => current_time( 'mysql' ), 'status' => $next_st ), array( 'id' => $sid, 'company_id' => $cid ) );
					$notified_ids[] = $sid;
					++$sent;
				}
				return array(
					'success'      => true,
					'message'      => "{$sent} customer(s) notified on Mobile App & Email" . ( $emailed > 0 ? " ({$emailed} email(s) dispatched)." : '.' ),
					'wa_links'     => $wa_links,
					'sent'         => $sent,
					'email_count'  => $emailed,
					'notified_ids' => $notified_ids,
				);

			case 'save_manufacturing_order':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$fin_item_in = absint( $input['finished_item_id'] ?? 0 ) ?: null;
				if ( $fin_item_in ) {
					$fin_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, name, category, selling_price FROM {$p}ad_inventory WHERE id = %d AND company_id = %d", $fin_item_in, $cid ), ARRAY_A );
					if ( ! $fin_row ) {
						return AD_Universe_ERP_API::fail( 'Selected finished product does not belong to your company.', 403 );
					}
				}
				$pname     = sanitize_text_field( wp_unslash( (string) ( $input['product_name'] ?? ( $fin_row['name'] ?? '' ) ) ) );
				$cat       = sanitize_text_field( wp_unslash( (string) ( $input['category'] ?? ( $fin_row['category'] ?? 'RO Purifier' ) ) ) ) ?: 'RO Purifier';
				$cust_id   = absint( $input['customer_id'] ?? 0 ) ?: null;
				$cust_name = sanitize_text_field( wp_unslash( (string) ( $input['customer_name'] ?? '' ) ) );
				if ( $cust_id && '' === $cust_name ) {
					$cust_name = (string) $wpdb->get_var( $wpdb->prepare( "SELECT full_name FROM {$p}ad_customers WHERE id = %d AND company_id = %d", $cust_id, $cid ) );
					if ( '' === $cust_name ) {
						return AD_Universe_ERP_API::fail( 'Selected customer does not belong to your company.', 403 );
					}
				}
				$qty        = max( 1.0, (float) ( $input['qty'] ?? 1 ) );
				$labor      = max( 0.0, (float) ( $input['labor_cost'] ?? 0 ) );
				$extra      = max( 0.0, (float) ( $input['extra_charges'] ?? 0 ) );
				$sell_price = max( 0.0, (float) ( $input['selling_price'] ?? 0 ) );
				$tech_id    = absint( $input['assigned_tech_id'] ?? 0 ) ?: null;
				$tech_name  = '';
				if ( $tech_id ) {
					$tech_name = (string) $wpdb->get_var( $wpdb->prepare( "SELECT full_name FROM {$p}ad_technicians WHERE id = %d AND company_id = %d", $tech_id, $cid ) );
					if ( '' === $tech_name ) {
						return AD_Universe_ERP_API::fail( 'Selected technician/staff does not belong to your company.', 403 );
					}
				}
				$raw_list   = $input['raw_materials'] ?? array();
				if ( is_string( $raw_list ) ) {
					$raw_list = json_decode( stripslashes( $raw_list ), true ) ?: array();
				}
				if ( '' === $pname || empty( $raw_list ) || ! is_array( $raw_list ) ) {
					return AD_Universe_ERP_API::fail( 'Finished product name and at least one raw material from inventory are required.' );
				}
				$clean_raw = array();
				$raw_total = 0.0;
				foreach ( $raw_list as $rm ) {
					$iid = absint( $rm['item_id'] ?? 0 );
					$rq  = max( 0.01, (float) ( $rm['qty'] ?? 1 ) );
					if ( $iid <= 0 ) {
						continue;
					}
					$inv = $wpdb->get_row( $wpdb->prepare( "SELECT id, part_code, name, cost_price, selling_price, stock_qty FROM {$p}ad_inventory WHERE id = %d AND company_id = %d", $iid, $cid ), ARRAY_A );
					if ( ! $inv ) {
						return AD_Universe_ERP_API::fail( "Raw part #{$iid} does not belong to your company inventory.", 403 );
					}
					$ucost       = isset( $rm['unit_cost'] ) && is_numeric( $rm['unit_cost'] ) ? max( 0.0, (float) $rm['unit_cost'] ) : (float) ( $inv['cost_price'] ?: $inv['selling_price'] ?? 0 );
					$clean_raw[] = array(
						'item_id'   => $iid,
						'part_code' => (string) ( $inv['part_code'] ?? '' ),
						'name'      => sanitize_text_field( (string) ( $inv['name'] ?? $rm['name'] ?? 'Raw Part' ) ),
						'qty'       => $rq,
						'unit_cost' => round( $ucost, 2 ),
					);
					$raw_total += ( $rq * $qty * $ucost );
				}
				if ( empty( $clean_raw ) ) {
					return AD_Universe_ERP_API::fail( 'Select at least one valid inventory component.' );
				}
				$total_cost = round( $raw_total + $labor + $extra, 2 );
				if ( $sell_price <= 0 ) {
					$sell_price = round( ( $total_cost / $qty ) * 1.25, 2 );
				}
				$checklist = $input['checklist'] ?? array(
					array( 'label' => 'Pick & verify all BOM raw parts from inventory', 'done' => false ),
					array( 'label' => 'Assemble chassis, pump, membrane & filter fittings', 'done' => false ),
					array( 'label' => 'Pressure, TDS & leak QC check before stock posting', 'done' => false ),
				);
				if ( is_string( $checklist ) ) {
					$checklist = json_decode( stripslashes( $checklist ), true ) ?: array();
				}
				$ono = 'MFG-' . gmdate( 'y' ) . '-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$wpdb->insert(
					"{$p}ad_manufacturing_orders",
					array(
						'company_id'         => $cid,
						'order_no'           => $ono,
						'customer_id'        => $cust_id,
						'customer_name'      => $cust_name ?: 'Stock Assembly',
						'product_name'       => $pname,
						'category'           => $cat,
						'finished_item_id'   => $fin_item_in,
						'qty'                => $qty,
						'raw_materials_json' => wp_json_encode( $clean_raw ),
						'raw_cost_total'     => round( $raw_total, 2 ),
						'labor_cost'         => round( $labor, 2 ),
						'extra_charges'      => round( $extra, 2 ),
						'total_cost'         => $total_cost,
						'selling_price'      => round( $sell_price, 2 ),
						'assigned_tech_id'   => $tech_id,
						'assigned_tech_name' => $tech_name ?: null,
						'checklist_json'     => wp_json_encode( $checklist ),
						'status'             => 'In Production',
						'created_at'         => current_time( 'mysql' ),
					)
				);
				$mfg_id = (int) $wpdb->insert_id;
				AD_Universe_Security::log_audit( 'MANUFACTURING_ORDER_CREATED', array( 'order_no' => $ono, 'product' => $pname, 'qty' => $qty, 'total_cost' => $total_cost ), $cid );
				return array(
					'success'    => true,
					'order_id'   => $mfg_id,
					'order_no'   => $ono,
					'total_cost' => $total_cost,
					'unit_cost'  => round( $total_cost / $qty, 2 ),
					'message'    => "Manufacturing Order {$ono} created (Qty {$qty}, Total Cost: ₹{$total_cost}, Assigned: " . ( $tech_name ?: 'Workshop' ) . ').',
				);

			case 'update_manufacturing_checklist':
				if ( ! in_array( $role, array( 'admin', 'billing', 'crm', 'technician' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$oid = absint( $input['order_id'] ?? 0 );
				$ord = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_manufacturing_orders WHERE id = %d AND company_id = %d", $oid, $cid ), ARRAY_A );
				if ( ! $ord ) {
					return AD_Universe_ERP_API::fail( 'Manufacturing order not found.', 404 );
				}
				if ( 'technician' === $role ) {
					$my_tid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_technicians WHERE company_id = %d AND wp_user_id = %d LIMIT 1", $cid, $uid ) );
					if ( $my_tid <= 0 || (int) ( $ord['assigned_tech_id'] ?? 0 ) !== $my_tid ) {
						return AD_Universe_ERP_API::deny();
					}
				}
				$chk = $input['checklist'] ?? array();
				if ( is_string( $chk ) ) {
					$chk = json_decode( stripslashes( $chk ), true ) ?: array();
				}
				$wpdb->update( "{$p}ad_manufacturing_orders", array( 'checklist_json' => wp_json_encode( $chk ) ), array( 'id' => $oid, 'company_id' => $cid ) );
				return array( 'success' => true, 'message' => "Assembly checklist saved for {$ord['order_no']}." );

			case 'complete_manufacturing_order':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$oid = absint( $input['order_id'] ?? 0 );
				$ord = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_manufacturing_orders WHERE id = %d AND company_id = %d", $oid, $cid ), ARRAY_A );
				if ( ! $ord ) {
					return AD_Universe_ERP_API::fail( 'Manufacturing order not found.', 404 );
				}
				if ( 'Completed' === (string) ( $ord['status'] ?? '' ) ) {
					return AD_Universe_ERP_API::fail( 'This production order is already completed.', 409 );
				}
				$raw_items = json_decode( (string) ( $ord['raw_materials_json'] ?? '[]' ), true ) ?: array();
				$qty_prod  = max( 1.0, (float) $ord['qty'] );

				// Validate sufficient raw component inventory first before mutating stock
				$validated_raw = array();
				foreach ( $raw_items as $rm ) {
					$iid = absint( $rm['item_id'] ?? 0 );
					if ( $iid <= 0 ) {
						continue;
					}
					$inv = $wpdb->get_row( $wpdb->prepare( "SELECT id, name, stock_qty FROM {$p}ad_inventory WHERE id = %d AND company_id = %d", $iid, $cid ), ARRAY_A );
					if ( ! $inv ) {
						return AD_Universe_ERP_API::fail( "Raw material #{$iid} not found in company inventory.", 404 );
					}
					$before = (float) $inv['stock_qty'];
					$use    = round( max( 0.01, (float) ( $rm['qty'] ?? 1 ) ) * $qty_prod, 2 );
					if ( $before < $use ) {
						return AD_Universe_ERP_API::fail( "Insufficient stock for {$inv['name']}: required {$use}, available {$before}.", 422 );
					}
					$validated_raw[] = array( 'id' => $iid, 'name' => (string) $inv['name'], 'before' => $before, 'use' => $use, 'after' => round( $before - $use, 2 ) );
				}

				$raw_deducted = array();
				foreach ( $validated_raw as $vr ) {
					$wpdb->update( "{$p}ad_inventory", array( 'stock_qty' => $vr['after'] ), array( 'id' => $vr['id'], 'company_id' => $cid ) );
					$wpdb->insert(
						"{$p}ad_stock_movements",
						array(
							'company_id'      => $cid,
							'item_id'         => $vr['id'],
							'movement_type'   => 'mfg_raw_out',
							'before_qty'      => $vr['before'],
							'delta_qty'       => -$vr['use'],
							'after_qty'       => $vr['after'],
							'reference_type'  => 'mfg_order',
							'reference_id'    => $oid,
							'idempotency_key' => 'mfg_out_' . $oid . '_' . $vr['id'],
							'created_by'      => $uid,
							'created_at'      => current_time( 'mysql' ),
						)
					);
					$raw_deducted[] = array( 'item_id' => $vr['id'], 'used' => $vr['use'], 'after_qty' => $vr['after'] );
				}

				$unit_cost = round( (float) $ord['total_cost'] / $qty_prod, 2 );
				$fin_id    = absint( $ord['finished_item_id'] ?? 0 );
				$fin_before = 0.0;
				$fin_after  = $qty_prod;
				if ( $fin_id <= 0 ) {
					$existing_fin = $wpdb->get_row( $wpdb->prepare( "SELECT id, stock_qty FROM {$p}ad_inventory WHERE company_id = %d AND LOWER(name) = LOWER(%s) LIMIT 1", $cid, (string) $ord['product_name'] ), ARRAY_A );
					if ( $existing_fin ) {
						$fin_id = (int) $existing_fin['id'];
					}
				}
				if ( $fin_id > 0 ) {
					$fin = $wpdb->get_row( $wpdb->prepare( "SELECT id, stock_qty FROM {$p}ad_inventory WHERE id = %d AND company_id = %d", $fin_id, $cid ), ARRAY_A );
					if ( $fin ) {
						$fin_before = (float) $fin['stock_qty'];
						$fin_after  = round( $fin_before + $qty_prod, 2 );
						$wpdb->update( "{$p}ad_inventory", array( 'stock_qty' => $fin_after, 'cost_price' => $unit_cost, 'selling_price' => (float) $ord['selling_price'] ), array( 'id' => $fin_id, 'company_id' => $cid ) );
					}
				} else {
					$sku = 'FG-' . strtoupper( substr( (string) preg_replace( '/[^A-Z0-9]/', '', strtoupper( (string) $ord['order_no'] ) ), -6 ) );
					$wpdb->insert(
						"{$p}ad_inventory",
						array(
							'company_id'      => $cid,
							'part_code'       => $sku,
							'name'            => (string) $ord['product_name'],
							'category'        => (string) ( $ord['category'] ?: 'Finished Machine' ),
							'item_type'       => 'physical',
							'cost_price'      => $unit_cost,
							'wholesale_price' => $unit_cost,
							'selling_price'   => (float) $ord['selling_price'],
							'stock_qty'       => $qty_prod,
							'created_at'      => current_time( 'mysql' ),
						)
					);
					$fin_id = (int) $wpdb->insert_id;
				}
				if ( $fin_id > 0 ) {
					$wpdb->insert(
						"{$p}ad_stock_movements",
						array(
							'company_id'      => $cid,
							'item_id'         => $fin_id,
							'movement_type'   => 'mfg_finished_in',
							'before_qty'      => $fin_before,
							'delta_qty'       => $qty_prod,
							'after_qty'       => $fin_after,
							'reference_type'  => 'mfg_order',
							'reference_id'    => $oid,
							'idempotency_key' => 'mfg_in_' . $oid . '_' . $fin_id,
							'created_by'      => $uid,
							'created_at'      => current_time( 'mysql' ),
						)
					);
				}
				$wpdb->update(
					"{$p}ad_manufacturing_orders",
					array( 'status' => 'Completed', 'finished_item_id' => $fin_id ?: null, 'completed_at' => current_time( 'mysql' ) ),
					array( 'id' => $oid, 'company_id' => $cid )
				);
				AD_Universe_Security::log_audit( 'MANUFACTURING_ORDER_COMPLETED', array( 'order_id' => $oid, 'order_no' => $ord['order_no'], 'finished_item_id' => $fin_id, 'qty_produced' => $qty_prod ), $cid );
				return array(
					'success'             => true,
					'order_id'            => $oid,
					'finished_item_id'    => $fin_id,
					'finished_stock_after'=> $fin_after,
					'raw_deducted'        => $raw_deducted,
					'message'             => "{$ord['order_no']} completed! Raw parts deducted and {$qty_prod} finished unit(s) stocked into Inventory.",
				);

			case 'receive_installment_payment':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'crm', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$iid  = absint( $input['installment_id'] ?? 0 );
				$row  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_installments WHERE id = %d AND company_id = %d", $iid, $cid ), ARRAY_A );
				if ( ! $row ) {
					return AD_Universe_ERP_API::fail( 'Installment not found.', 404 );
				}
				$mode = sanitize_text_field( wp_unslash( (string) ( $input['payment_mode'] ?? 'UPI' ) ) );
				$wpdb->update(
					"{$p}ad_installments",
					array(
						'paid_amount'  => (float) $row['amount'],
						'payment_mode' => $mode,
						'status'       => 'Paid',
						'paid_at'      => current_time( 'mysql' ),
					),
					array( 'id' => $iid, 'company_id' => $cid )
				);
				return array( 'success' => true, 'message' => "Installment #{$iid} marked Paid via {$mode}." );

			case 'employee_stock_tx':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$tech_id = absint( $input['technician_id'] ?? 0 );
				$item_id = absint( $input['item_id'] ?? 0 );
				$qty     = max( 1.0, (float) ( $input['qty'] ?? 1 ) );
				$dir     = ( 'return' === sanitize_key( (string) ( $input['direction'] ?? 'issue' ) ) ) ? 'return' : 'issue';
				$inv     = $wpdb->get_row( $wpdb->prepare( "SELECT id, branch_id, part_code, stock_qty, name FROM {$p}ad_inventory WHERE id = %d AND company_id = %d", $item_id, $cid ), ARRAY_A );
				$tech_r  = $tech_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT id, branch_id FROM {$p}ad_technicians WHERE id = %d AND company_id = %d LIMIT 1", $tech_id, $cid ), ARRAY_A ) : null;
				if ( ! $tech_r || ! $inv ) {
					return AD_Universe_ERP_API::fail( 'Valid employee/technician and stock item in your company required.' );
				}
				$br_scope = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				if ( ! AD_Universe_Security::row_matches_branch_scope( $inv, $br_scope, $cid ) || ! AD_Universe_Security::row_matches_branch_scope( $tech_r, $br_scope, $cid ) ) {
					return AD_Universe_ERP_API::deny( 'Cross-branch employee stock challan denied.' );
				}
				$ch_no = sanitize_text_field( wp_unslash( (string) ( $input['challan_no'] ?? '' ) ) ) ?: ( ( 'return' === $dir ? 'RET-' : 'ISS-' ) . strtoupper( bin2hex( random_bytes( 2 ) ) ) );
				$before = (float) $inv['stock_qty'];
				if ( 'issue' === $dir && $before < $qty ) {
					return AD_Universe_ERP_API::fail( 'Insufficient store stock (' . $before . ' available).', 422 );
				}
				$delta    = ( 'return' === $dir ) ? $qty : -$qty;
				$after    = max( 0.0, $before + $delta );
				$inv_bid  = (int) ( $inv['branch_id'] ?? 0 ) > 0 ? (int) $inv['branch_id'] : AD_Universe_Security::resolve_write_branch_id( 0, $cid, $uid, $role );
				$wpdb->update( "{$p}ad_inventory", array( 'stock_qty' => $after ), array( 'id' => $item_id, 'company_id' => $cid ) );
				$wpdb->insert(
					"{$p}ad_employee_stock",
					array(
						'company_id'    => $cid,
						'branch_id'     => $inv_bid,
						'challan_no'    => $ch_no,
						'technician_id' => $tech_id,
						'item_id'       => $item_id,
						'qty'           => $qty,
						'direction'     => $dir,
						'notes'         => sanitize_text_field( wp_unslash( (string) ( $input['notes'] ?? '' ) ) ),
						'issue_date'    => sanitize_text_field( (string) ( $input['issue_date'] ?? gmdate( 'Y-m-d' ) ) ),
						'created_at'    => current_time( 'mysql' ),
					)
				);
				$es_id = (int) $wpdb->insert_id;
				$wpdb->insert(
					"{$p}ad_stock_movements",
					array(
						'company_id'      => $cid,
						'branch_id'       => $inv_bid,
						'item_id'         => $item_id,
						'sku_code'        => (string) ( $inv['part_code'] ?? '' ),
						'movement_type'   => 'return' === $dir ? 'emp_return' : 'emp_issue',
						'before_qty'      => $before,
						'delta_qty'       => $delta,
						'after_qty'       => $after,
						'reference_type'  => 'employee_stock',
						'reference_id'    => $es_id,
						'notes'           => "Challan {$ch_no} ({$dir})",
						'idempotency_key' => 'emp-' . $ch_no . '-' . bin2hex( random_bytes( 2 ) ),
						'created_by'      => $uid ?: null,
						'created_at'      => current_time( 'mysql' ),
					)
				);
				return array( 'success' => true, 'message' => ( 'return' === $dir ? "Returned {$qty}" : "Issued {$qty}" ) . " of {$inv['name']} (Challan {$ch_no})." );

			case 'save_user_permissions':
				if ( 'admin' !== $role && 'platform' !== $role ) {
					return AD_Universe_ERP_API::deny();
				}
				$tuid = absint( $input['target_user_id'] ?? 0 );
				$mkey = sanitize_key( (string) ( $input['module_key'] ?? 'crm' ) );
				$view = ! empty( $input['can_view'] ) ? 1 : 0;
				$exp  = ! empty( $input['can_export'] ) ? 1 : 0;
				if ( $tuid <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Select a target user.' );
				}
				if ( 'platform' !== $role && function_exists( 'get_user_meta' ) ) {
					$target_ucid = (int) get_user_meta( $tuid, '_ad_company_id', true );
					if ( $target_ucid > 0 && $target_ucid !== $cid ) {
						return AD_Universe_ERP_API::deny( 'Cannot modify user permissions across company boundaries.' );
					}
				}
				$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_user_permissions WHERE company_id = %d AND wp_user_id = %d AND module_key = %s", $cid, $tuid, $mkey ) );
				if ( $exists ) {
					$wpdb->update( "{$p}ad_user_permissions", array( 'can_view' => $view, 'can_export' => $exp, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => (int) $exists, 'company_id' => $cid ) );
				} else {
					$wpdb->insert( "{$p}ad_user_permissions", array( 'company_id' => $cid, 'wp_user_id' => $tuid, 'module_key' => $mkey, 'can_view' => $view, 'can_export' => $exp, 'updated_at' => current_time( 'mysql' ) ) );
				}
				return array( 'success' => true, 'message' => "Permission matrix updated for user #{$tuid} ({$mkey})." );

			case 'save_custom_role':
				if ( ! in_array( $role, array( 'admin', 'platform' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$rid   = absint( $input['role_id'] ?? 0 );
				$rname = sanitize_text_field( wp_unslash( (string) ( $input['role_name'] ?? '' ) ) );
				if ( mb_strlen( $rname ) < 2 ) {
					return AD_Universe_ERP_API::fail( 'Custom Role Name required.' );
				}
				$rkey = sanitize_title( $rname ) ?: ( 'role-' . time() );
				$raw_perms = is_array( $input['perms'] ?? null ) ? $input['perms'] : array();
				$schema    = AD_Universe_Security::get_rbac_modules_schema();
				$clean_p   = array();
				foreach ( $schema as $mkey => $mcfg ) {
					$clean_p[ $mkey ] = array();
					foreach ( array_keys( $mcfg['actions'] ) as $act ) {
						$clean_p[ $mkey ][ $act ] = ! empty( $raw_perms[ $mkey ][ $act ] );
					}
				}
				$now = current_time( 'mysql' );
				$rdata = array(
					'company_id'       => $cid,
					'role_key'         => $rkey,
					'role_name'        => $rname,
					'description'      => sanitize_text_field( wp_unslash( (string) ( $input['description'] ?? '' ) ) ) ?: null,
					'permissions_json' => wp_json_encode( $clean_p ),
					'is_active'        => 1,
					'updated_at'       => $now,
				);
				if ( $rid > 0 ) {
					$own = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$p}ad_custom_roles WHERE id = %d AND company_id = %d", $rid, $cid ), ARRAY_A );
					if ( ! $own ) {
						return AD_Universe_ERP_API::deny( 'Cannot modify a custom role belonging to another company.' );
					}
					$wpdb->update( "{$p}ad_custom_roles", $rdata, array( 'id' => $rid, 'company_id' => $cid ) );
					AD_Universe_Security::log_audit( 'CUSTOM_ROLE_UPDATED', array( 'role_id' => $rid, 'name' => $rname ), $cid );
					return array( 'success' => true, 'message' => "Custom role '{$rname}' permissions updated." );
				}
				$clash = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_custom_roles WHERE company_id = %d AND role_key = %s", $cid, $rkey ) );
				if ( $clash > 0 ) {
					$rdata['role_key'] .= '-' . wp_rand( 10, 99 );
				}
				$rdata['created_at'] = $now;
				$wpdb->insert( "{$p}ad_custom_roles", $rdata );
				AD_Universe_Security::log_audit( 'CUSTOM_ROLE_CREATED', array( 'name' => $rname ), $cid );
				return array( 'success' => true, 'message' => "Custom role '{$rname}' created & ready to assign to staff." );

			case 'delete_custom_role':
				if ( ! in_array( $role, array( 'admin', 'platform' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$rid = absint( $input['role_id'] ?? 0 );
				$own = $wpdb->get_row( $wpdb->prepare( "SELECT id, role_name FROM {$p}ad_custom_roles WHERE id = %d AND company_id = %d", $rid, $cid ), ARRAY_A );
				if ( ! $own ) {
					return AD_Universe_ERP_API::deny( 'Role not found in your company.' );
				}
				$wpdb->delete( "{$p}ad_custom_roles", array( 'id' => $rid, 'company_id' => $cid ) );
				if ( function_exists( 'get_users' ) ) {
					foreach ( get_users( array( 'meta_key' => '_ad_company_id', 'meta_value' => (string) $cid ) ) as $u ) {
						if ( (int) get_user_meta( (int) $u->ID, '_ad_custom_role_id', true ) === $rid ) {
							update_user_meta( (int) $u->ID, '_ad_custom_role_id', '0' );
						}
					}
				}
				return array( 'success' => true, 'message' => "Custom role '{$own['role_name']}' deleted." );

			case 'assign_staff_custom_role':
				if ( ! in_array( $role, array( 'admin', 'platform' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$tuid = absint( $input['target_user_id'] ?? 0 );
				$rid  = absint( $input['role_id'] ?? 0 );
				if ( $tuid <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Valid staff user required.' );
				}
				$t_cid = (int) get_user_meta( $tuid, '_ad_company_id', true );
				if ( $t_cid <= 0 ) {
					$t_cid = 1;
				}
				if ( $t_cid !== $cid && 'platform' !== $role ) {
					return AD_Universe_ERP_API::deny( 'Cannot assign roles to users from another company.' );
				}
				if ( $rid > 0 ) {
					$own = $wpdb->get_row( $wpdb->prepare( "SELECT id, role_name FROM {$p}ad_custom_roles WHERE id = %d AND company_id = %d AND is_active = 1", $rid, $cid ), ARRAY_A );
					if ( ! $own ) {
						return AD_Universe_ERP_API::deny( 'Custom role does not belong to your company.' );
					}
					update_user_meta( $tuid, '_ad_custom_role_id', (string) $rid );
					AD_Universe_Security::log_audit( 'STAFF_ROLE_ASSIGNED', array( 'target_uid' => $tuid, 'role_id' => $rid, 'role_name' => $own['role_name'] ), $cid );
					return array( 'success' => true, 'message' => "Assigned custom role '{$own['role_name']}' to user #{$tuid}." );
				}
				update_user_meta( $tuid, '_ad_custom_role_id', '0' );
				return array( 'success' => true, 'message' => "Cleared custom role override for user #{$tuid} (using default role)." );

			case 'toggle_staff_status':
				if ( ! in_array( $role, array( 'admin', 'platform' ), true ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$tuid = absint( $input['target_user_id'] ?? 0 );
				if ( $tuid <= 0 || ( $tuid === $uid && 'platform' !== $role ) ) {
					return AD_Universe_ERP_API::fail( 'Choose another company staff member to activate/deactivate.' );
				}
				$t_cid = (int) get_user_meta( $tuid, '_ad_company_id', true );
				if ( $t_cid <= 0 ) {
					$t_cid = 1;
				}
				if ( $t_cid !== $cid && 'platform' !== $role ) {
					return AD_Universe_ERP_API::deny( 'Cannot change status of a user belonging to another company.' );
				}
				$cur_act = AD_Universe_Security::is_user_active_in_company( $tuid, $t_cid );
				$next    = array_key_exists( 'is_active', $input ) ? ( ! empty( $input['is_active'] ) ? 1 : 0 ) : ( $cur_act ? 0 : 1 );
				if ( 1 === $next && ! $cur_act ) {
					$seats = AD_Universe_Security::get_company_seat_usage( $t_cid );
					if ( $seats['used'] >= $seats['limit'] ) {
						AD_Universe_Security::log_audit( 'SEAT_LIMIT_REACHED', array( 'target_uid' => $tuid, 'used' => $seats['used'], 'limit' => $seats['limit'] ), $t_cid, 'warn' );
						return AD_Universe_ERP_API::fail( "Company license limit reached ({$seats['used']} / {$seats['limit']} Users Active across all branches). Cannot activate another user without freeing a seat.", 409 );
					}
				}
				update_user_meta( $tuid, '_ad_user_active', $next ? '1' : '0' );
				$wpdb->update(
					"{$p}ad_technicians",
					array(
						'is_active' => $next,
						'status'    => $next ? 'active' : 'inactive',
						'is_online' => $next ? 1 : 0,
					),
					array( 'wp_user_id' => $tuid, 'company_id' => $t_cid )
				);
				AD_Universe_Security::log_audit( 'STAFF_STATUS_CHANGED', array( 'target_uid' => $tuid, 'is_active' => $next ), $t_cid );
				$seats_after = AD_Universe_Security::get_company_seat_usage( $t_cid );
				return array(
					'success' => true,
					'message' => ( $next ? "Staff user #{$tuid} activated." : "Staff user #{$tuid} deactivated & seat freed." ) . " Pool: {$seats_after['used']} / {$seats_after['limit']} Users Active across all branches.",
				);

			// ── MULTI-BRANCH HIERARCHY & INTER-BRANCH STOCK TRANSFERS ────────
			case 'save_branch':
				if ( ! AD_Universe_Security::is_company_hq_or_admin_scope( $role, $uid, $cid ) ) {
					return AD_Universe_ERP_API::deny( 'Only Company Admin (HQ) or Platform Owner can create or manage company branches.' );
				}
				$edit_bid    = absint( $input['branch_id'] ?? 0 );
				$branch_name = sanitize_text_field( wp_unslash( (string) ( $input['branch_name'] ?? '' ) ) );
				$raw_bcode   = strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $input['branch_code'] ?? '' ) ) );
				if ( mb_strlen( $branch_name ) < 2 ) {
					return AD_Universe_ERP_API::fail( 'Valid Branch Name required (at least 2 characters).', 422 );
				}
				// Ensure company HQ row always exists before adding sub-branches.
				AD_Universe_Security::ensure_company_hq_branch( $cid );
				if ( '' === $raw_bcode && $edit_bid <= 0 ) {
					$cnt       = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_branches WHERE company_id = %d", $cid ) );
					$raw_bcode = 'BR-' . str_pad( (string) max( 1, $cnt ), 2, '0', STR_PAD_LEFT );
				}
				if ( strlen( $raw_bcode ) < 2 ) {
					return AD_Universe_ERP_API::fail( 'Valid Branch Code required (e.g. BR-01, SURAT-01).', 422 );
				}
				$crow_br = AD_Universe_Security::get_company_row( $cid );
				if ( $edit_bid > 0 ) {
					$existing_br = AD_Universe_Security::resolve_branch_by_id( $cid, $edit_bid );
					if ( ! $existing_br ) {
						return AD_Universe_ERP_API::deny( 'Branch not found for this company.' );
					}
					$dup_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_branches WHERE company_id = %d AND UPPER(branch_code) = %s AND id != %d LIMIT 1", $cid, $raw_bcode, $edit_bid ) );
					if ( $dup_id > 0 ) {
						return AD_Universe_ERP_API::fail( "Branch Code '{$raw_bcode}' already exists in this company.", 409 );
					}
					$bdata = array(
						'branch_code'  => empty( $existing_br['is_hq'] ) ? $raw_bcode : (string) ( $existing_br['branch_code'] ?: 'MAIN' ),
						'branch_name'  => $branch_name,
						'manager_name' => sanitize_text_field( wp_unslash( (string) ( $input['manager_name'] ?? '' ) ) ) ?: null,
						'phone'        => sanitize_text_field( wp_unslash( (string) ( $input['phone'] ?? '' ) ) ) ?: null,
						'email'        => sanitize_email( (string) ( $input['email'] ?? '' ) ) ?: null,
						'address'      => sanitize_textarea_field( wp_unslash( (string) ( $input['address'] ?? '' ) ) ) ?: null,
						'city'         => sanitize_text_field( wp_unslash( (string) ( $input['city'] ?? '' ) ) ) ?: null,
						'state_name'   => sanitize_text_field( wp_unslash( (string) ( $input['state_name'] ?? '' ) ) ) ?: null,
						'pincode'      => sanitize_text_field( wp_unslash( (string) ( $input['pincode'] ?? '' ) ) ) ?: null,
					);
					$wpdb->update( "{$p}ad_branches", $bdata, array( 'id' => $edit_bid, 'company_id' => $cid ) );
					AD_Universe_Security::log_audit( 'BRANCH_UPDATED', array( 'branch_id' => $edit_bid, 'branch_code' => $bdata['branch_code'] ), $cid );
					return array( 'success' => true, 'branch_id' => $edit_bid, 'branch_code' => $bdata['branch_code'], 'message' => "Branch '{$branch_name}' ({$bdata['branch_code']}) updated." );
				}
				$max_br = max( 1, (int) ( $crow_br['max_branches'] ?? 5 ) );
				$cur_br = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_branches WHERE company_id = %d", $cid ) );
				if ( $cur_br >= $max_br ) {
					return AD_Universe_ERP_API::fail( "Branch quota reached ({$cur_br} / {$max_br} branches allocated on your plan).", 409 );
				}
				$dup_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_branches WHERE company_id = %d AND UPPER(branch_code) = %s LIMIT 1", $cid, $raw_bcode ) );
				if ( $dup_id > 0 ) {
					return AD_Universe_ERP_API::fail( "Branch Code '{$raw_bcode}' already exists in this company.", 409 );
				}
				$bdata = array(
					'company_id'   => $cid,
					'branch_code'  => $raw_bcode,
					'branch_name'  => $branch_name,
					'is_hq'        => 0,
					'manager_name' => sanitize_text_field( wp_unslash( (string) ( $input['manager_name'] ?? '' ) ) ) ?: null,
					'phone'        => sanitize_text_field( wp_unslash( (string) ( $input['phone'] ?? '' ) ) ) ?: null,
					'email'        => sanitize_email( (string) ( $input['email'] ?? '' ) ) ?: null,
					'address'      => sanitize_textarea_field( wp_unslash( (string) ( $input['address'] ?? '' ) ) ) ?: null,
					'city'         => sanitize_text_field( wp_unslash( (string) ( $input['city'] ?? '' ) ) ) ?: null,
					'state_name'   => sanitize_text_field( wp_unslash( (string) ( $input['state_name'] ?? '' ) ) ) ?: null,
					'pincode'      => sanitize_text_field( wp_unslash( (string) ( $input['pincode'] ?? '' ) ) ) ?: null,
					'is_active'    => 1,
					'created_at'   => current_time( 'mysql' ),
				);
				$wpdb->insert( "{$p}ad_branches", $bdata );
				$new_bid = (int) $wpdb->insert_id;
				AD_Universe_Security::log_audit( 'BRANCH_CREATED', array( 'branch_id' => $new_bid, 'branch_code' => $raw_bcode, 'branch_name' => $branch_name ), $cid );
				return array( 'success' => true, 'branch_id' => $new_bid, 'branch_code' => $raw_bcode, 'message' => "Sub-branch '{$branch_name}' ({$raw_bcode}) created under your company." );

			case 'toggle_branch_status':
				if ( ! AD_Universe_Security::is_company_hq_or_admin_scope( $role, $uid, $cid ) ) {
					return AD_Universe_ERP_API::deny( 'Only Company Admin (HQ) can activate or deactivate branches.' );
				}
				$t_bid = absint( $input['branch_id'] ?? 0 );
				$br    = AD_Universe_Security::resolve_branch_by_id( $cid, $t_bid );
				if ( ! $br ) {
					return AD_Universe_ERP_API::fail( 'Branch not found.', 404 );
				}
				if ( ! empty( $br['is_hq'] ) ) {
					return AD_Universe_ERP_API::fail( 'Main Branch (HQ) cannot be deactivated.', 422 );
				}
				$next = array_key_exists( 'is_active', $input ) ? ( ! empty( $input['is_active'] ) ? 1 : 0 ) : ( empty( $br['is_active'] ) ? 1 : 0 );
				$wpdb->update( "{$p}ad_branches", array( 'is_active' => $next ), array( 'id' => $t_bid, 'company_id' => $cid ) );
				AD_Universe_Security::log_audit( 'BRANCH_STATUS_CHANGED', array( 'branch_id' => $t_bid, 'is_active' => $next ), $cid );
				return array( 'success' => true, 'is_active' => $next, 'message' => "Branch {$br['branch_code']} " . ( $next ? 'activated.' : 'deactivated.' ) );

			case 'switch_active_branch':
				if ( ! AD_Universe_Security::is_company_hq_or_admin_scope( $role, $uid, $cid ) ) {
					return AD_Universe_ERP_API::deny( 'Branch managers/staff cannot switch outside their assigned branch.' );
				}
				$target_bid = max( 0, absint( $input['branch_id'] ?? 0 ) );
				$br_label   = 'All Branches (Consolidated HQ)';
				$br_code    = 'ALL';
				if ( $target_bid > 0 ) {
					$br_row = AD_Universe_Security::resolve_branch_by_id( $cid, $target_bid );
					if ( ! $br_row ) {
						return AD_Universe_ERP_API::deny( 'Requested branch does not belong to your company.' );
					}
					$br_label = (string) $br_row['branch_name'];
					$br_code  = (string) $br_row['branch_code'];
				}
				if ( $uid > 0 && function_exists( 'update_user_meta' ) ) {
					update_user_meta( $uid, '_ad_active_branch_id', (string) $target_bid );
				}
				return array(
					'success'         => true,
					'branch_id'       => $target_bid,
					'branch_code'     => $br_code,
					'branch_name'     => $br_label,
					'is_consolidated' => ( 0 === $target_bid ),
					'message'         => "Workspace scope switched to {$br_label} ({$br_code}).",
				);

			case 'create_stock_transfer':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$from_bid   = absint( $input['from_branch_id'] ?? 0 );
				$to_bid     = absint( $input['to_branch_id'] ?? 0 );
				$src_item   = absint( $input['source_item_id'] ?? $input['item_id'] ?? 0 );
				$qty        = round( (float) ( $input['qty'] ?? 0 ), 2 );
				$notes      = sanitize_text_field( wp_unslash( (string) ( $input['notes'] ?? '' ) ) );
				$idemp_in   = sanitize_text_field( wp_unslash( (string) ( $input['idempotency_key'] ?? '' ) ) );
				$br_scope   = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				if ( empty( $br_scope['can_switch'] ) ) {
					$assigned_bid = (int) ( $br_scope['branch_id'] ?? 0 );
					if ( $from_bid <= 0 ) {
						$from_bid = $assigned_bid;
					}
					if ( $assigned_bid > 0 && $from_bid !== $assigned_bid ) {
						return AD_Universe_ERP_API::deny( 'You can only dispatch stock transfers from your own assigned branch.' );
					}
				}
				if ( $from_bid <= 0 || $to_bid <= 0 || $from_bid === $to_bid ) {
					return AD_Universe_ERP_API::fail( 'Select distinct Source and Destination branches within your company.', 422 );
				}
				if ( $src_item <= 0 || $qty <= 0 ) {
					return AD_Universe_ERP_API::fail( 'Select an inventory item and positive transfer quantity.', 422 );
				}
				$from_br = AD_Universe_Security::resolve_branch_by_id( $cid, $from_bid );
				$to_br   = AD_Universe_Security::resolve_branch_by_id( $cid, $to_bid );
				if ( ! $from_br || ! $to_br || empty( $from_br['is_active'] ) || empty( $to_br['is_active'] ) ) {
					return AD_Universe_ERP_API::fail( 'Both source and destination branches must be active in your company.', 422 );
				}
				$src_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE id = %d AND company_id = %d LIMIT 1", $src_item, $cid ), ARRAY_A );
				if ( ! $src_row ) {
					return AD_Universe_ERP_API::fail( 'Source inventory item not found.', 404 );
				}
				$src_row_bid = (int) ( $src_row['branch_id'] ?? 0 );
				$matches_src = ( $src_row_bid === $from_bid ) || ( 0 === $src_row_bid && ! empty( $from_br['is_hq'] ) );
				if ( ! $matches_src ) {
					return AD_Universe_ERP_API::fail( "Selected SKU belongs to another branch, not {$from_br['branch_code']}.", 422 );
				}
				if ( '' !== $idemp_in ) {
					$existing_trf = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_stock_transfers WHERE company_id = %d AND dispatch_idempotency_key = %s LIMIT 1", $cid, $idemp_in ) );
					if ( $existing_trf > 0 ) {
						return AD_Universe_ERP_API::fail( 'Duplicate transfer request blocked (idempotency key already processed).', 409 );
					}
				}
				$before = (float) ( $src_row['stock_qty'] ?? 0 );
				if ( empty( $src_row['allow_negative'] ) && $before < $qty ) {
					return AD_Universe_ERP_API::fail( "Insufficient stock in {$from_br['branch_code']} ({$before} available, {$qty} requested).", 422 );
				}
				$after  = round( $before - $qty, 2 );
				$trf_no = 'TRF-' . gmdate( 'Ymd' ) . '-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
				$d_idmp = '' !== $idemp_in ? $idemp_in : 'trf-out-' . $trf_no;
				$now    = current_time( 'mysql' );
				$wpdb->update( "{$p}ad_inventory", array( 'stock_qty' => $after ), array( 'id' => (int) $src_row['id'], 'company_id' => $cid ) );
				$wpdb->insert(
					"{$p}ad_stock_transfers",
					array(
						'company_id'               => $cid,
						'transfer_no'              => $trf_no,
						'from_branch_id'           => $from_bid,
						'to_branch_id'             => $to_bid,
						'source_item_id'           => (int) $src_row['id'],
						'dest_item_id'             => null,
						'part_code'                => (string) $src_row['part_code'],
						'item_name'                => (string) $src_row['name'],
						'qty'                      => $qty,
						'status'                   => 'In-Transit',
						'notes'                    => $notes ?: null,
						'dispatched_by'            => $uid ?: null,
						'dispatched_at'            => $now,
						'dispatch_idempotency_key' => $d_idmp,
					)
				);
				$trf_id = (int) $wpdb->insert_id;
				$wpdb->insert(
					"{$p}ad_stock_movements",
					array(
						'company_id'      => $cid,
						'branch_id'       => $from_bid,
						'from_branch_id'  => $from_bid,
						'to_branch_id'    => $to_bid,
						'item_id'         => (int) $src_row['id'],
						'sku_code'        => (string) $src_row['part_code'],
						'movement_type'   => 'transfer_out',
						'before_qty'      => $before,
						'delta_qty'       => -$qty,
						'after_qty'       => $after,
						'reference_type'  => 'stock_transfer',
						'reference_id'    => $trf_id,
						'notes'           => trim( "Dispatched {$trf_no} to {$to_br['branch_code']}" . ( '' !== $notes ? " — {$notes}" : '' ) ),
						'idempotency_key' => $d_idmp,
						'created_by'      => $uid ?: null,
						'created_at'      => $now,
					)
				);
				AD_Universe_Security::log_audit( 'STOCK_TRANSFER_DISPATCHED', array( 'transfer_id' => $trf_id, 'transfer_no' => $trf_no, 'from' => $from_bid, 'to' => $to_bid, 'qty' => $qty ), $cid );
				return array(
					'success'        => true,
					'transfer_id'    => $trf_id,
					'transfer_no'    => $trf_no,
					'status'         => 'In-Transit',
					'source_after'   => $after,
					'message'        => "Transfer {$trf_no} dispatched ({$qty} × {$src_row['part_code']}: {$from_br['branch_code']} → {$to_br['branch_code']}, status: In-Transit).",
				);

			case 'receive_stock_transfer':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing', 'crm' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$trf_id   = absint( $input['transfer_id'] ?? 0 );
				$r_idemp  = sanitize_text_field( wp_unslash( (string) ( $input['idempotency_key'] ?? '' ) ) );
				$trf      = $trf_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_stock_transfers WHERE id = %d AND company_id = %d LIMIT 1", $trf_id, $cid ), ARRAY_A ) : null;
				if ( ! $trf ) {
					return AD_Universe_ERP_API::fail( 'Stock transfer challan not found.', 404 );
				}
				$br_scope = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				$to_bid   = (int) ( $trf['to_branch_id'] ?? 0 );
				$from_bid = (int) ( $trf['from_branch_id'] ?? 0 );
				if ( empty( $br_scope['can_switch'] ) && $to_bid !== (int) ( $br_scope['branch_id'] ?? 0 ) ) {
					return AD_Universe_ERP_API::deny( 'Only destination branch staff/manager or Company Admin can accept this stock transfer.' );
				}
				if ( 'In-Transit' !== (string) ( $trf['status'] ?? '' ) ) {
					return AD_Universe_ERP_API::fail( "Transfer {$trf['transfer_no']} is already '{$trf['status']}' and cannot be received again.", 409 );
				}
				$r_key   = '' !== $r_idemp ? $r_idemp : 'trf-in-' . (string) $trf['transfer_no'];
				$now     = current_time( 'mysql' );
				$src_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE id = %d AND company_id = %d LIMIT 1", (int) $trf['source_item_id'], $cid ), ARRAY_A );
				$to_br   = AD_Universe_Security::resolve_branch_by_id( $cid, $to_bid );
				$from_br = AD_Universe_Security::resolve_branch_by_id( $cid, $from_bid );
				$dest    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE company_id = %d AND branch_id = %d AND part_code = %s LIMIT 1", $cid, $to_bid, (string) $trf['part_code'] ), ARRAY_A );
				if ( $dest ) {
					$dest_id     = (int) $dest['id'];
					$dest_before = (float) ( $dest['stock_qty'] ?? 0 );
				} else {
					$wpdb->insert(
						"{$p}ad_inventory",
						array(
							'company_id'                 => $cid,
							'branch_id'                  => $to_bid,
							'part_code'                  => (string) $trf['part_code'],
							'name'                       => (string) ( $src_row['name'] ?? $trf['item_name'] ),
							'category'                   => (string) ( $src_row['category'] ?? 'Spares' ),
							'brand'                      => $src_row['brand'] ?? null,
							'item_type'                  => (string) ( $src_row['item_type'] ?? 'physical' ),
							'hsn_code'                   => $src_row['hsn_code'] ?? null,
							'item_center'                => (string) ( $to_br['branch_name'] ?? 'Branch Store' ),
							'description'                => $src_row['description'] ?? null,
							'default_warranty_months'    => (int) ( $src_row['default_warranty_months'] ?? 0 ),
							'default_warranty_frequency' => $src_row['default_warranty_frequency'] ?? null,
							'cost_price'                 => (float) ( $src_row['cost_price'] ?? 0 ),
							'wholesale_price'            => (float) ( $src_row['wholesale_price'] ?? 0 ),
							'selling_price'              => (float) ( $src_row['selling_price'] ?? 0 ),
							'gst_pct'                    => (float) ( $src_row['gst_pct'] ?? 18.00 ),
							'stock_qty'                  => 0.00,
							'reorder_level'              => (float) ( $src_row['reorder_level'] ?? 5.00 ),
							'is_active'                  => 1,
							'created_at'                 => $now,
						)
					);
					$dest_id     = (int) $wpdb->insert_id;
					$dest_before = 0.0;
				}
				// Optimistic atomic transition guard (status = 'In-Transit') prevents duplicate concurrent receipt.
				$updated_trf = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$p}ad_stock_transfers SET status = 'Received', dest_item_id = %d, received_by = %d, received_at = %s, receive_idempotency_key = %s WHERE id = %d AND company_id = %d AND status = 'In-Transit'",
						$dest_id,
						$uid ?: 0,
						$now,
						$r_key,
						$trf_id,
						$cid
					)
				);
				if ( 0 === (int) $updated_trf ) {
					return AD_Universe_ERP_API::fail( "Transfer {$trf['transfer_no']} was already received or cancelled concurrently.", 409 );
				}
				$qty_in     = (float) $trf['qty'];
				$dest_after = round( $dest_before + $qty_in, 2 );
				$wpdb->update( "{$p}ad_inventory", array( 'stock_qty' => $dest_after ), array( 'id' => $dest_id, 'company_id' => $cid ) );
				$wpdb->insert(
					"{$p}ad_stock_movements",
					array(
						'company_id'      => $cid,
						'branch_id'       => $to_bid,
						'from_branch_id'  => $from_bid,
						'to_branch_id'    => $to_bid,
						'item_id'         => $dest_id,
						'sku_code'        => (string) $trf['part_code'],
						'movement_type'   => 'transfer_in',
						'before_qty'      => $dest_before,
						'delta_qty'       => $qty_in,
						'after_qty'       => $dest_after,
						'reference_type'  => 'stock_transfer',
						'reference_id'    => $trf_id,
						'notes'           => sprintf( 'Received %s from %s', (string) $trf['transfer_no'], (string) ( $from_br['branch_code'] ?? 'BR-' . $from_bid ) ),
						'idempotency_key' => $r_key,
						'created_by'      => $uid ?: null,
						'created_at'      => $now,
					)
				);
				AD_Universe_Security::log_audit( 'STOCK_TRANSFER_RECEIVED', array( 'transfer_id' => $trf_id, 'transfer_no' => $trf['transfer_no'], 'dest_item_id' => $dest_id, 'qty' => $qty_in ), $cid );
				return array(
					'success'      => true,
					'transfer_id'  => $trf_id,
					'status'       => 'Received',
					'dest_item_id' => $dest_id,
					'dest_after'   => $dest_after,
					'message'      => "Transfer {$trf['transfer_no']} accepted & received ({$qty_in} × {$trf['part_code']} added to " . ( $to_br['branch_code'] ?? 'destination branch' ) . ').',
				);

			case 'cancel_stock_transfer':
				if ( ! AD_Universe_Security::can_staff_execute_op( $role, $uid, $cid, $op, array( 'admin', 'billing' ) ) ) {
					return AD_Universe_ERP_API::deny();
				}
				$trf_id   = absint( $input['transfer_id'] ?? 0 );
				$trf      = $trf_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_stock_transfers WHERE id = %d AND company_id = %d LIMIT 1", $trf_id, $cid ), ARRAY_A ) : null;
				if ( ! $trf ) {
					return AD_Universe_ERP_API::fail( 'Stock transfer not found.', 404 );
				}
				$br_scope = AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
				$from_bid = (int) ( $trf['from_branch_id'] ?? 0 );
				if ( empty( $br_scope['can_switch'] ) && $from_bid !== (int) ( $br_scope['branch_id'] ?? 0 ) ) {
					return AD_Universe_ERP_API::deny( 'Only dispatching branch or Company Admin can cancel an In-Transit transfer.' );
				}
				if ( 'In-Transit' !== (string) ( $trf['status'] ?? '' ) ) {
					return AD_Universe_ERP_API::fail( "Transfer {$trf['transfer_no']} is already '{$trf['status']}'.", 409 );
				}
				$src_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}ad_inventory WHERE id = %d AND company_id = %d LIMIT 1", (int) $trf['source_item_id'], $cid ), ARRAY_A );
				$qty_ret = (float) $trf['qty'];
				$before  = (float) ( $src_row['stock_qty'] ?? 0 );
				$after   = round( $before + $qty_ret, 2 );
				$now     = current_time( 'mysql' );
				$wpdb->query( $wpdb->prepare( "UPDATE {$p}ad_stock_transfers SET status = 'Cancelled', received_by = %d, received_at = %s WHERE id = %d AND company_id = %d AND status = 'In-Transit'", $uid ?: 0, $now, $trf_id, $cid ) );
				if ( $src_row ) {
					$wpdb->update( "{$p}ad_inventory", array( 'stock_qty' => $after ), array( 'id' => (int) $src_row['id'], 'company_id' => $cid ) );
					$wpdb->insert(
						"{$p}ad_stock_movements",
						array(
							'company_id'      => $cid,
							'branch_id'       => $from_bid,
							'from_branch_id'  => $from_bid,
							'to_branch_id'    => (int) $trf['to_branch_id'],
							'item_id'         => (int) $src_row['id'],
							'sku_code'        => (string) $trf['part_code'],
							'movement_type'   => 'transfer_cancel_in',
							'before_qty'      => $before,
							'delta_qty'       => $qty_ret,
							'after_qty'       => $after,
							'reference_type'  => 'stock_transfer',
							'reference_id'    => $trf_id,
							'notes'           => "Cancelled {$trf['transfer_no']} — stock returned",
							'idempotency_key' => 'trf-cancel-' . (string) $trf['transfer_no'],
							'created_by'      => $uid ?: null,
							'created_at'      => $now,
						)
					);
				}
				return array( 'success' => true, 'status' => 'Cancelled', 'message' => "Transfer {$trf['transfer_no']} cancelled & {$qty_ret} units restored to source branch." );

			default:
				return AD_Universe_ERP_API::fail( 'Unsupported operation.', 400 );
		}
	}

	/**
	 * Append role-isolated extended datasets for the Left-Rail Portal Workspace.
	 *
	 * @param array<string,mixed> $data Base dashboard dataset.
	 * @return array<string,mixed>
	 */
	public static function extend_dashboard_data( array $data, string $role, int $cid, int $uid ): array {
		global $wpdb;
		$p = $wpdb->prefix;

		if ( 'platform' === $role ) {
			if ( AD_Universe_Security::has_verified_owner_gate() || AD_Universe_Security::is_verified_owner_user( $uid ) ) {
				$companies = $wpdb->get_results( "SELECT * FROM {$p}ad_companies ORDER BY id DESC LIMIT 100", ARRAY_A ) ?: array();
				$usage_map = array();
				foreach ( $companies as &$crow ) {
					$tcid  = (int) ( $crow['id'] ?? 1 );
					$seats = AD_Universe_Security::get_company_seat_usage( $tcid );
					$errs  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_audit_logs WHERE company_id = %d AND severity IN ('warn','error')", $tcid ) );
					$usage_map[ $tcid ] = array(
						'customers'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_customers WHERE company_id = %d", $tcid ) ),
						'complaints'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_complaints WHERE company_id = %d", $tcid ) ),
						'technicians'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_technicians WHERE company_id = %d", $tcid ) ),
						'active_seats' => $seats['used'],
						'seat_limit'   => $seats['limit'],
						'invoices'     => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}ad_invoices WHERE company_id = %d", $tcid ) ),
						'revenue'      => (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(grand_total),0) FROM {$p}ad_invoices WHERE company_id = %d AND is_held = 0", $tcid ) ),
						'error_logs'   => $errs,
					);
				}
				unset( $crow );
				$data['companies']          = $companies;
				$data['company_usage']      = $usage_map;
				$data['subscription_plans'] = $wpdb->get_results( "SELECT * FROM {$p}ad_subscription_plans ORDER BY is_active DESC, max_users ASC, id DESC LIMIT 60", ARRAY_A ) ?: array();
				$data['owner_leads']        = $wpdb->get_results( "SELECT * FROM {$p}ad_owner_leads ORDER BY id DESC LIMIT 120", ARRAY_A ) ?: array();
				$data['resellers']          = $wpdb->get_results( "SELECT * FROM {$p}ad_resellers ORDER BY id DESC LIMIT 100", ARRAY_A ) ?: array();
				$data['audit_logs']         = $wpdb->get_results( "SELECT * FROM {$p}ad_audit_logs ORDER BY id DESC LIMIT 150", ARRAY_A ) ?: array();
			}
			// Owner Portal must never fall through into tenant operational tables.
			return $data;
		}
		$is_office = in_array( $role, array( 'admin', 'crm', 'billing' ), true );
		$can_crole = in_array( $role, array( 'crm', 'billing' ), true ) && null !== AD_Universe_Security::get_user_custom_role( $uid, $cid );
		$br_scope  = $data['branch_scope'] ?? AD_Universe_Security::get_active_branch_scope( $cid, $uid, $role );
		$br_sql    = AD_Universe_Security::branch_sql_condition( '', $br_scope, $cid );
		$br_ss_sql = AD_Universe_Security::branch_sql_condition( 'ss', $br_scope, $cid );
		$data['branches']     = $data['branches'] ?? AD_Universe_Security::get_company_branches( $cid );
		$data['branch_scope'] = $br_scope;
		if ( in_array( $role, array( 'admin', 'crm' ), true ) || ( $can_crole && AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, 'amc', 'view' ) ) ) {
			$data['scheduled_services'] = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT ss.*, c.full_name AS customer_name, c.mobile AS customer_mobile, c.email AS customer_email, COALESCE(NULLIF(ss.area,''), c.area) AS area_name, t.full_name AS technician_name
					FROM {$p}ad_scheduled_services ss
					LEFT JOIN {$p}ad_customers c ON ss.customer_id = c.id AND ss.company_id = c.company_id
					LEFT JOIN {$p}ad_technicians t ON ss.technician_id = t.id AND ss.company_id = t.company_id
					WHERE ss.company_id = %d{$br_ss_sql} ORDER BY ss.scheduled_date ASC, ss.id DESC LIMIT 1000",
					$cid
				),
				ARRAY_A
			) ?: array();
		}
		if ( $is_office ) {
			$data['manufacturing_orders'] = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_manufacturing_orders WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
		} elseif ( 'technician' === $role ) {
			$tid = (int) ( $data['my_technician']['id'] ?? 0 );
			$tech_mfgs = $tid > 0
				? ( $wpdb->get_results( $wpdb->prepare( "SELECT id, order_no, customer_name, product_name, category, qty, raw_materials_json, checklist_json, status, created_at FROM {$p}ad_manufacturing_orders WHERE company_id = %d AND assigned_tech_id = %d ORDER BY id DESC LIMIT 50", $cid, $tid ), ARRAY_A ) ?: array() )
				: array();
			foreach ( $tech_mfgs as &$tm_row ) {
				$raw_decoded = json_decode( (string) ( $tm_row['raw_materials_json'] ?? '[]' ), true ) ?: array();
				$tm_row['raw_materials_json'] = wp_json_encode( array_map( static fn( $r ) => array( 'item_id' => (int) ( $r['item_id'] ?? 0 ), 'name' => (string) ( $r['name'] ?? '' ), 'qty' => (float) ( $r['qty'] ?? 1 ) ), $raw_decoded ) );
			}
			unset( $tm_row );
			$data['manufacturing_orders'] = $tech_mfgs;
		}
		if ( in_array( $role, array( 'admin', 'crm' ), true ) || $can_crole ) {
			$data['leads']             = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_leads WHERE company_id = %d{$br_sql} ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['custom_forms']      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_custom_forms WHERE company_id = %d ORDER BY sort_order ASC, id ASC", $cid ), ARRAY_A ) ?: array();
			$data['projects']          = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_projects WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['service_messages']  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_service_messages WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			if ( ! empty( $data['customers'] ) && is_array( $data['customers'] ) && function_exists( 'get_user_by' ) ) {
				foreach ( $data['customers'] as &$cust_row ) {
					$c_uid = (int) ( $cust_row['wp_user_id'] ?? 0 );
					if ( $c_uid > 0 ) {
						$uobj = get_user_by( 'id', $c_uid );
						if ( $uobj && ! empty( $uobj->user_login ) ) {
							$cust_row['portal_login'] = (string) $uobj->user_login;
						}
					}
				}
				unset( $cust_row );
			}
			$data['installments']      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_installments WHERE company_id = %d ORDER BY due_date ASC LIMIT 100", $cid ), ARRAY_A ) ?: array();
		}
		if ( $is_office ) {
			$data['locations']         = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_locations WHERE company_id = %d ORDER BY country ASC, state_name ASC, city_name ASC, id DESC LIMIT 500", $cid ), ARRAY_A ) ?: array();
			$raw_msgs                  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_messaging_configs WHERE company_id = %d ORDER BY id DESC LIMIT 30", $cid ), ARRAY_A ) ?: array();
			$data['messaging_configs'] = AD_Universe_Comm_Gateway::mask_config_rows( $raw_msgs );
			$data['comm_channels']     = array(
				'email'    => AD_Universe_Comm_Gateway::get_channel_config( $cid, 'email', false ),
				'sms'      => AD_Universe_Comm_Gateway::get_channel_config( $cid, 'sms', false ),
				'whatsapp' => AD_Universe_Comm_Gateway::get_channel_config( $cid, 'whatsapp', false ),
			);
			$data['lead_webhooks']     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_lead_webhooks WHERE company_id = %d ORDER BY id DESC LIMIT 20", $cid ), ARRAY_A ) ?: array();
			$data['support_tickets']   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_support_tickets WHERE company_id = %d ORDER BY id DESC LIMIT 50", $cid ), ARRAY_A ) ?: array();
			$data['crm_masters']       = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_crm_masters WHERE company_id = %d ORDER BY is_active DESC, id DESC LIMIT 250", $cid ), ARRAY_A ) ?: array();
			$data['employee_stock']    = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_employee_stock WHERE company_id = %d{$br_sql} ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			if ( empty( $br_scope['is_consolidated'] ) && (int) ( $br_scope['branch_id'] ?? 0 ) > 0 ) {
				$s_bid                    = (int) $br_scope['branch_id'];
				$data['stock_transfers']  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_stock_transfers WHERE company_id = %d AND (from_branch_id = %d OR to_branch_id = %d) ORDER BY id DESC LIMIT 120", $cid, $s_bid, $s_bid ), ARRAY_A ) ?: array();
			} else {
				$data['stock_transfers']  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_stock_transfers WHERE company_id = %d ORDER BY id DESC LIMIT 120", $cid ), ARRAY_A ) ?: array();
			}
			$data['stock_movements']   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_stock_movements WHERE company_id = %d{$br_sql} ORDER BY id DESC LIMIT 150", $cid ), ARRAY_A ) ?: array();
			$data['user_permissions']  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_user_permissions WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
		}
		if ( in_array( $role, array( 'admin', 'billing' ), true ) || $can_crole ) {
			$data['suppliers']          = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_suppliers WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['purchases']          = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_purchases WHERE company_id = %d{$br_sql} ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['bom_vouchers']       = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_bom_vouchers WHERE company_id = %d ORDER BY id DESC LIMIT 50", $cid ), ARRAY_A ) ?: array();
			$data['rental_allocations'] = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_rental_allocations WHERE company_id = %d ORDER BY id DESC LIMIT 50", $cid ), ARRAY_A ) ?: array();
			$data['ledger_entries']     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_ledger_entries WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
			$data['web_orders']         = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$p}ad_web_orders WHERE company_id = %d ORDER BY id DESC LIMIT 100", $cid ), ARRAY_A ) ?: array();
		}
		if ( in_array( $role, array( 'admin', 'technician', 'crm' ), true ) || ( $can_crole && ( AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, 'technicians', 'view' ) || AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $role, 'accounts', 'view' ) ) ) ) {
			$exp_sql = "SELECT * FROM {$p}ad_hr_expenses WHERE company_id = %d";
			$req_sql = "SELECT * FROM {$p}ad_hr_requests WHERE company_id = %d";
			if ( 'technician' === $role ) {
				$tid = (int) ( $data['my_technician']['id'] ?? 0 );
				$data['hr_expenses'] = $tid > 0 ? ( $wpdb->get_results( $wpdb->prepare( $exp_sql . ' AND technician_id = %d ORDER BY id DESC LIMIT 50', $cid, $tid ), ARRAY_A ) ?: array() ) : array();
				$data['hr_requests'] = $tid > 0 ? ( $wpdb->get_results( $wpdb->prepare( $req_sql . ' AND technician_id = %d ORDER BY id DESC LIMIT 50', $cid, $tid ), ARRAY_A ) ?: array() ) : array();
			} else {
				$data['hr_expenses'] = $wpdb->get_results( $wpdb->prepare( $exp_sql . ' ORDER BY id DESC LIMIT 50', $cid ), ARRAY_A ) ?: array();
				$data['hr_requests'] = $wpdb->get_results( $wpdb->prepare( $req_sql . ' ORDER BY id DESC LIMIT 50', $cid ), ARRAY_A ) ?: array();
			}
		}

		return $data;
	}

	/**
	 * Structured Bulk Customer Excel (.xlsx) / CSV Importer matching the Customer Template columns.
	 * Columns: Full Name, Mobile, Email, Country, State, City, Area, Pincode, Address[, Label], GSTIN, Credit Limit, Credit Days
	 *
	 * @param array<int,array<int,string>> $preparsed Optional parsed rows from XLSX.
	 * @return array<string,mixed>
	 */
	private static function import_customers_csv_rows( int $cid, string $raw, array $preparsed = array() ): array {
		global $wpdb;
		$p = $wpdb->prefix;
		if ( ! empty( $preparsed ) ) {
			$row_list = $preparsed;
		} else {
			$lines    = preg_split( '/\r\n|\r|\n/', trim( $raw ) ) ?: array();
			$row_list = array_map( static fn( $ln ) => array_map( 'trim', str_getcsv( $ln ) ), $lines );
		}
		$imported   = 0;
		$skipped    = 0;
		$hdr_map    = null;
		foreach ( $row_list as $idx => $cols ) {
			$cols = array_map( static fn( $v ) => trim( (string) $v ), $cols );
			if ( 0 === $idx && ! empty( $cols ) ) {
				$joined = strtolower( implode( '|', $cols ) );
				if ( str_contains( $joined, 'full name' ) || ( str_contains( $joined, 'mobile' ) && str_contains( $joined, 'city' ) ) ) {
					$hdr_map = array();
					foreach ( $cols as $ci => $hlabel ) {
						$hl = strtolower( preg_replace( '/[^a-z]/', '', $hlabel ) );
						if ( str_contains( $hl, 'fullname' ) || 'name' === $hl ) $hdr_map['name'] = $ci;
						elseif ( str_contains( $hl, 'mobile' ) || str_contains( $hl, 'phone' ) ) $hdr_map['mobile'] = $ci;
						elseif ( str_contains( $hl, 'email' ) ) $hdr_map['email'] = $ci;
						elseif ( str_contains( $hl, 'country' ) ) $hdr_map['country'] = $ci;
						elseif ( str_contains( $hl, 'state' ) ) $hdr_map['state'] = $ci;
						elseif ( str_contains( $hl, 'city' ) ) $hdr_map['city'] = $ci;
						elseif ( str_contains( $hl, 'area' ) || str_contains( $hl, 'zone' ) ) $hdr_map['area'] = $ci;
						elseif ( str_contains( $hl, 'pin' ) || str_contains( $hl, 'zip' ) ) $hdr_map['pincode'] = $ci;
						elseif ( str_contains( $hl, 'addr' ) ) $hdr_map['address'] = $ci;
						elseif ( str_contains( $hl, 'label' ) || str_contains( $hl, 'tag' ) ) $hdr_map['label'] = $ci;
						elseif ( str_contains( $hl, 'gst' ) ) $hdr_map['gstin'] = $ci;
						elseif ( str_contains( $hl, 'limit' ) ) $hdr_map['limit'] = $ci;
						elseif ( str_contains( $hl, 'day' ) ) $hdr_map['days'] = $ci;
					}
					continue;
				}
			}
			$pick = static function ( string $key, int $fallback_idx, string $def = '' ) use ( $cols, $hdr_map ): string {
				$pos = ( is_array( $hdr_map ) && isset( $hdr_map[ $key ] ) ) ? (int) $hdr_map[ $key ] : $fallback_idx;
				return isset( $cols[ $pos ] ) && '' !== trim( (string) $cols[ $pos ] ) ? trim( (string) $cols[ $pos ] ) : $def;
			};
			if ( count( $cols ) < 2 ) {
				++$skipped;
				continue;
			}
			$name = sanitize_text_field( $pick( 'name', 0 ) );
			$mob  = preg_replace( '/\D+/', '', $pick( 'mobile', 1 ) );
			if ( mb_strlen( $name ) < 2 || strlen( $mob ) < 10 ) {
				++$skipped;
				continue;
			}
			$dup = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_customers WHERE company_id = %d AND mobile = %s LIMIT 1", $cid, $mob ) );
			if ( $dup > 0 ) {
				++$skipped;
				continue;
			}
			$has_label = is_array( $hdr_map ) ? isset( $hdr_map['label'] ) : ( count( $cols ) >= 13 );
			$email     = sanitize_email( $pick( 'email', 2 ) );
			$country   = sanitize_text_field( $pick( 'country', 3, 'India' ) ) ?: 'India';
			$state     = sanitize_text_field( $pick( 'state', 4, 'Gujarat' ) ) ?: 'Gujarat';
			$city      = sanitize_text_field( $pick( 'city', 5, 'Vadodara' ) ) ?: 'Vadodara';
			$area      = sanitize_text_field( $pick( 'area', 6, 'Alkapuri' ) ) ?: 'Alkapuri';
			$pin       = preg_replace( '/[^A-Za-z0-9\- ]+/', '', $pick( 'pincode', 7, '390001' ) ) ?: '390001';
			$addr      = sanitize_textarea_field( $pick( 'address', 8 ) ) ?: "{$area}, {$city}, {$state} - {$pin}";
			$label     = $has_label ? ( sanitize_text_field( $pick( 'label', 9, 'Home' ) ) ?: 'Home' ) : 'Home';
			$gst_off   = $has_label ? 10 : 9;
			$gstin     = strtoupper( sanitize_text_field( $pick( 'gstin', $gst_off ) ) );
			$climit    = max( 0.0, (float) $pick( 'limit', $gst_off + 1, '0' ) );
			$cdays     = max( 0, absint( $pick( 'days', $gst_off + 2, '0' ) ) );
			$coords    = AD_Universe_Security::get_area_coordinates( $area );
			$wpdb->insert(
				"{$p}ad_customers",
				array(
					'company_id'    => $cid,
					'customer_code' => 'CUS-' . strtoupper( bin2hex( random_bytes( 3 ) ) ),
					'full_name'     => $name,
					'mobile'        => $mob,
					'email'         => is_email( $email ) ? $email : null,
					'country'       => $country,
					'state_name'    => $state,
					'city'          => $city,
					'area'          => $area,
					'pincode'       => $pin,
					'address'       => $addr,
					'gstin'         => ( '' !== $gstin && AD_Universe_WooCommerce_Hooks::is_valid_gstin( $gstin ) ) ? $gstin : null,
					'credit_limit'  => $climit,
					'credit_days'   => $cdays,
					'lat'           => $coords[0],
					'lng'           => $coords[1],
					'is_active'     => 1,
					'created_at'    => current_time( 'mysql' ),
				)
			);
			$new_cid = (int) $wpdb->insert_id;
			if ( $new_cid > 0 && ! ( $wpdb instanceof AD_Mock_WPDB ) ) {
				$wpdb->insert(
					"{$p}ad_customer_addresses",
					array(
						'company_id'   => $cid,
						'customer_id'  => $new_cid,
						'label'        => $label,
						'address_line' => $addr,
						'country'      => $country,
						'state_name'   => $state,
						'city'         => $city,
						'area'         => $area,
						'pincode'      => $pin,
						'lat'          => $coords[0],
						'lng'          => $coords[1],
						'is_default'   => 1,
						'created_at'   => current_time( 'mysql' ),
						'updated_at'   => current_time( 'mysql' ),
					)
				);
			}
			if ( $new_cid > 0 ) {
				AD_Universe_ERP_API::ensure_customer_portal_login( $cid, $new_cid, '', '', $email );
			}
			++$imported;
		}
		AD_Universe_Security::log_audit( 'CUSTOMERS_CSV_IMPORTED', array( 'imported' => $imported, 'skipped' => $skipped ), $cid );
		return array( 'success' => true, 'message' => "Imported {$imported} customer(s) cleanly with Mobile Login IDs" . ( $skipped > 0 ? " ({$skipped} skipped/duplicates)." : '.' ), 'imported' => $imported, 'skipped' => $skipped );
	}
}
