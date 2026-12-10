<?php
/**
 * Local WordPress & Coexistence Portal Authentication Handler
 * Routes authenticated users directly into their AD Universe Frontend Portal (?ad_portal=<role>)
 * instead of dumping them into the plain WordPress wp-admin dashboard.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Portal_Auth {

	/**
	 * Register AJAX login & portal isolation hooks.
	 */
	public static function init(): void {
		add_action( 'wp_ajax_ad_portal_login', array( __CLASS__, 'handle_ajax_login' ) );
		add_action( 'wp_ajax_nopriv_ad_portal_login', array( __CLASS__, 'handle_ajax_login' ) );
		add_action( 'wp_ajax_ad_customer_forgot_request', array( __CLASS__, 'handle_customer_forgot_request' ) );
		add_action( 'wp_ajax_nopriv_ad_customer_forgot_request', array( __CLASS__, 'handle_customer_forgot_request' ) );
		add_action( 'wp_ajax_ad_customer_forgot_reset', array( __CLASS__, 'handle_customer_forgot_reset' ) );
		add_action( 'wp_ajax_nopriv_ad_customer_forgot_reset', array( __CLASS__, 'handle_customer_forgot_reset' ) );
		add_action( 'wp_ajax_ad_portal_forgot_request', array( __CLASS__, 'handle_portal_forgot_request' ) );
		add_action( 'wp_ajax_nopriv_ad_portal_forgot_request', array( __CLASS__, 'handle_portal_forgot_request' ) );
		add_action( 'wp_ajax_ad_portal_forgot_reset', array( __CLASS__, 'handle_portal_forgot_reset' ) );
		add_action( 'wp_ajax_nopriv_ad_portal_forgot_reset', array( __CLASS__, 'handle_portal_forgot_reset' ) );
		add_action( 'wp_ajax_ad_portal_login_otp_request', array( __CLASS__, 'handle_portal_login_otp_request' ) );
		add_action( 'wp_ajax_nopriv_ad_portal_login_otp_request', array( __CLASS__, 'handle_portal_login_otp_request' ) );
		add_action( 'wp_ajax_ad_portal_login_otp_verify', array( __CLASS__, 'handle_portal_login_otp_verify' ) );
		add_action( 'wp_ajax_nopriv_ad_portal_login_otp_verify', array( __CLASS__, 'handle_portal_login_otp_verify' ) );
		add_action( 'wp_ajax_ad_owner_first_setup', array( __CLASS__, 'handle_owner_first_setup' ) );
		add_action( 'wp_ajax_nopriv_ad_owner_first_setup', array( __CLASS__, 'handle_owner_first_setup' ) );
		add_action( 'wp_ajax_ad_owner_forgot_request', array( __CLASS__, 'handle_owner_forgot_request' ) );
		add_action( 'wp_ajax_nopriv_ad_owner_forgot_request', array( __CLASS__, 'handle_owner_forgot_request' ) );
		add_action( 'wp_ajax_ad_owner_forgot_reset', array( __CLASS__, 'handle_owner_forgot_reset' ) );
		add_action( 'wp_ajax_nopriv_ad_owner_forgot_reset', array( __CLASS__, 'handle_owner_forgot_reset' ) );
		add_action( 'wp_ajax_ad_public_trial_signup', array( __CLASS__, 'handle_public_trial_signup' ) );
		add_action( 'wp_ajax_nopriv_ad_public_trial_signup', array( __CLASS__, 'handle_public_trial_signup' ) );
		add_action( 'wp_ajax_ad_public_reseller_signup', array( __CLASS__, 'handle_public_reseller_signup' ) );
		add_action( 'wp_ajax_nopriv_ad_public_reseller_signup', array( __CLASS__, 'handle_public_reseller_signup' ) );
		add_action( 'wp_ajax_ad_public_web_order', array( __CLASS__, 'handle_public_web_order' ) );
		add_action( 'wp_ajax_nopriv_ad_public_web_order', array( __CLASS__, 'handle_public_web_order' ) );
		add_action( 'init', array( __CLASS__, 'enforce_wp_backend_and_login_lockdown' ), 1 );
		add_action( 'admin_init', array( __CLASS__, 'restrict_non_admin_wp_backend' ), 1 );
		add_filter( 'login_redirect', array( __CLASS__, 'enforce_portal_login_redirect' ), PHP_INT_MAX, 3 );
		add_filter( 'logout_redirect', array( __CLASS__, 'enforce_portal_logout_redirect' ), PHP_INT_MAX, 3 );
		add_action( 'template_redirect', array( __CLASS__, 'enforce_standalone_app_lockdown' ), 1 );
		add_action( 'send_headers', array( __CLASS__, 'send_private_owner_headers' ) );
		add_shortcode( 'ad_portal_login', array( __CLASS__, 'render_login_shortcode' ) );
	}

	/**
	 * Send strict noindex/noarchive headers whenever Dedicated Owner Portal or hidden ?ad_owner=<secret> is accessed.
	 */
	public static function send_private_owner_headers(): void {
		$is_owner_portal = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
		if ( ! $is_owner_portal && ! isset( $_GET['ad_owner'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
			header( 'Cache-Control: no-store, private' );
		}
		if ( isset( $_GET['ad_owner'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$tok = sanitize_text_field( wp_unslash( (string) $_GET['ad_owner'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( AD_Universe_Security::verify_owner_gate_token( $tok ) ) {
				if ( ! headers_sent() ) {
					setcookie(
						'ad_owner_gate',
						$tok,
						array(
							'expires'  => time() + 43200,
							'path'     => '/',
							'secure'   => function_exists( 'is_ssl' ) && is_ssl(),
							'httponly' => true,
							'samesite' => 'Lax',
						)
					);
				}
				$_COOKIE['ad_owner_gate'] = $tok;
			}
		}
	}

	/**
	 * Perform safe portal redirect (records redirect target during unit testing instead of terminating CLI).
	 */
	private static function redirect_to_portal( string $url ): string {
		$GLOBALS['__ad_last_redirect'] = $url;
		if ( defined( 'AD_UNIT_TESTING' ) && AD_UNIT_TESTING ) {
			return $url;
		}
		if ( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $url );
		} elseif ( ! headers_sent() ) {
			header( 'Location: ' . $url, true, 302 );
		}
		exit;
	}

	/**
	 * Resolve hint portal from redirect_to / query parameter when user is logged out.
	 */
	public static function resolve_portal_hint_from_request(): string {
		$raw_hint = '';
		if ( ! empty( $_REQUEST['ad_portal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$raw_hint = sanitize_key( wp_unslash( (string) $_REQUEST['ad_portal'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} elseif ( ! empty( $_REQUEST['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$redir_to = (string) wp_unslash( (string) $_REQUEST['redirect_to'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( str_contains( $redir_to, 'owner' ) ) {
				$raw_hint = 'owner';
			} elseif ( str_contains( $redir_to, 'technician' ) || str_contains( $redir_to, 'ad_portal=tech' ) ) {
				$raw_hint = 'technician';
			} elseif ( str_contains( $redir_to, 'crm' ) ) {
				$raw_hint = 'crm';
			} elseif ( str_contains( $redir_to, 'billing' ) ) {
				$raw_hint = 'billing';
			} elseif ( str_contains( $redir_to, 'admin' ) && ! str_contains( $redir_to, 'wp-admin' ) ) {
				$raw_hint = 'admin';
			}
		}
		$allowed = array( 'owner', 'admin', 'crm', 'billing', 'technician', 'customer', 'staff' );
		return in_array( $raw_hint, $allowed, true ) ? $raw_hint : 'customer';
	}

	/**
	 * Resolve authoritative frontend portal URL for an authenticated WordPress user.
	 *
	 * @param mixed $user WP_User object (defaults to current logged-in user).
	 */
	public static function get_portal_redirect_for_user( $user = null, string $fallback_role = 'customer' ): string {
		$u = ( is_object( $user ) && ! empty( $user->ID ) )
			? $user
			: ( function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null );
		if ( ! is_object( $u ) || empty( $u->ID ) ) {
			return function_exists( 'ad_universe_resolve_portal_url' )
				? ad_universe_resolve_portal_url( $fallback_role )
				: add_query_arg( 'ad_portal', $fallback_role, home_url( '/' ) );
		}
		$uid = (int) $u->ID;
		if ( AD_Universe_Security::is_verified_owner_user( $uid ) ) {
			return add_query_arg( 'ad_portal', 'owner', home_url( '/' ) );
		}
		$cid       = function_exists( 'get_user_meta' ) ? (int) get_user_meta( $uid, '_ad_company_id', true ) : 1;
		$roles     = ( ! empty( $u->roles ) && is_array( $u->roles ) ) ? $u->roles : array();
		$is_co_adm = ( function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( $uid, '_ad_is_company_admin', true ) )
			|| in_array( 'ad_company_admin', $roles, true )
			|| in_array( 'shop_manager', $roles, true )
			|| ( function_exists( 'user_can' ) && user_can( $uid, 'manage_options' ) );
		$target_role = $is_co_adm
			? 'admin'
			: ( in_array( 'ad_crm', $roles, true )
				? 'crm'
				: ( in_array( 'ad_billing', $roles, true )
					? 'billing'
					: ( in_array( 'ad_technician', $roles, true ) ? 'technician' : 'customer' ) ) );
		return self::get_post_login_redirect( $u, $target_role, max( 1, $cid ) );
	}

	/**
	 * Detect WordPress system endpoints that must NEVER be blocked or redirected
	 * (wp-login.php, wp-admin/admin-ajax.php, /wp-json/, WP-CLI).
	 */
	private static function is_system_wp_endpoint(): bool {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return true;
		}
		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return true;
		}
		global $pagenow;
		$cur_page = isset( $pagenow ) ? strtolower( (string) $pagenow ) : '';
		if ( in_array( $cur_page, array( 'wp-login.php', 'admin-ajax.php', 'wp-cron.php', 'xmlrpc.php' ), true ) ) {
			return true;
		}
		$raw_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
		$path    = strtolower( (string) ( function_exists( 'wp_parse_url' ) ? wp_parse_url( $raw_uri, PHP_URL_PATH ) : parse_url( $raw_uri, PHP_URL_PATH ) ) );
		if ( '' !== $path ) {
			if ( str_contains( $path, '/wp-login.php' ) || str_ends_with( $path, 'wp-login.php' ) ) {
				return true;
			}
			if ( str_contains( $path, 'admin-ajax.php' ) ) {
				return true;
			}
			if ( str_contains( $path, '/wp-json/' ) || str_ends_with( rtrim( $path, '/' ), '/wp-json' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Block /wp-admin/ early on init ONLY for logged-in non-admin portal roles.
	 * Never blocks /wp-login.php, admin-ajax.php, /wp-json/, logged-out WP login flow, or manage_options Admins.
	 */
	public static function enforce_wp_backend_and_login_lockdown(): void {
		if ( self::is_system_wp_endpoint() ) {
			return;
		}
		if ( ! function_exists( 'is_admin' ) || ! is_admin() ) {
			return;
		}
		if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) {
			return;
		}
		self::restrict_non_admin_wp_backend();
	}

	/**
	 * Keep non-admin portal roles (Company Admin, Staff, Technician, Customer) out of /wp-admin/.
	 * WordPress Super Admins (manage_options) and system routes access /wp-admin/ freely.
	 */
	public static function restrict_non_admin_wp_backend(): ?string {
		if ( self::is_system_wp_endpoint() ) {
			return null;
		}
		global $pagenow;
		$cur_page = isset( $pagenow ) ? strtolower( (string) $pagenow ) : '';
		$req_act  = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( (string) $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'admin-post.php' === $cur_page && in_array( $req_act, array( 'ad_erp_export_csv', 'ad_erp_xlsx' ), true ) ) {
			return null;
		}
		if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) {
			return null;
		}
		$uid = (int) get_current_user_id();
		if ( AD_Universe_Security::is_wp_super_admin( $uid ) ) {
			return null;
		}
		AD_Universe_Security::log_audit( 'WP_ADMIN_LOCKDOWN_REDIRECT', array( 'uid' => $uid, 'page' => $cur_page ), AD_Universe_Security::get_company_id(), 'warn' );
		return self::redirect_to_portal( self::get_portal_redirect_for_user( wp_get_current_user() ) );
	}

	/**
	 * Never block or redirect /wp-login.php so WordPress Administrators can always sign in normally.
	 */
	public static function restrict_wp_login_page(): ?string {
		return null;
	}

	/**
	 * Force non-Super-Admin WordPress logins directly to their frontend portal (never wp-admin).
	 *
	 * @param mixed $user WP_User or WP_Error.
	 */
	public static function enforce_portal_login_redirect( string $redirect_to, string $requested_redirect_to, $user ): string {
		if ( is_object( $user ) && ! empty( $user->ID ) && ! AD_Universe_Security::is_wp_super_admin( (int) $user->ID ) ) {
			return self::get_portal_redirect_for_user( $user );
		}
		return $redirect_to;
	}

	/**
	 * Ensure logout redirects non-admin portal users back to their portal sign-in; preserve WP Super Admin logout.
	 *
	 * @param mixed $user WP_User or object.
	 */
	public static function enforce_portal_logout_redirect( string $redirect_to, string $requested_redirect_to, $user ): string {
		if ( '' !== $requested_redirect_to && ! str_contains( $requested_redirect_to, 'wp-login.php' ) ) {
			return $requested_redirect_to;
		}
		if ( is_object( $user ) && ! empty( $user->ID ) && AD_Universe_Security::is_wp_super_admin( (int) $user->ID ) ) {
			return $redirect_to;
		}
		if ( is_object( $user ) && ! empty( $user->ID ) ) {
			$roles = ( ! empty( $user->roles ) && is_array( $user->roles ) ) ? $user->roles : array();
			if ( in_array( 'ad_technician', $roles, true ) ) {
				return self::get_portal_redirect_for_user( $user, 'technician' );
			}
			return self::get_portal_redirect_for_user( $user, 'customer' );
		}
		return $redirect_to;
	}

	/**
	 * Lock logged-in Customers & Technicians inside standalone app mode (zero access to corporate website shell).
	 */
	public static function enforce_standalone_app_lockdown(): ?string {
		if ( self::is_system_wp_endpoint() ) {
			return null;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return null;
		}
		if ( isset( $_GET['ad_pwa'] ) || isset( $_GET['wc-ajax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return null;
		}
		if ( isset( $_GET['action'] ) && 'logout' === sanitize_key( wp_unslash( (string) $_GET['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return null;
		}
		if ( ! function_exists( 'is_user_logged_in' ) || ! is_user_logged_in() ) {
			return null;
		}
		if ( AD_Universe_Security::is_wp_super_admin( (int) get_current_user_id() ) ) {
			return null;
		}
		$role = AD_Universe_Security::get_current_portal_role();
		if ( ! in_array( $role, array( 'customer', 'technician' ), true ) ) {
			return null;
		}
		$on_own_app = false;
		if ( 'customer' === $role && function_exists( 'ad_universe_is_customer_pwa_request' ) ) {
			$on_own_app = ad_universe_is_customer_pwa_request() && ! isset( $_GET['ad_page'] ) && ! isset( $_GET['ad_store'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} elseif ( 'technician' === $role && function_exists( 'ad_universe_is_tech_pwa_request' ) ) {
			$on_own_app = ad_universe_is_tech_pwa_request() && ! isset( $_GET['ad_page'] ) && ! isset( $_GET['ad_store'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( ! $on_own_app ) {
			$dest = self::get_portal_redirect_for_user( wp_get_current_user(), $role );
			return self::redirect_to_portal( $dest );
		}
		return null;
	}

	/**
	 * Handle AJAX login safely from Multi-Portal Login Modal or Portal Login page.
	 */
	public static function handle_ajax_login(): void {
		$nonce_ok = check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false );
		if ( ! $nonce_ok ) {
			wp_send_json_error( array( 'message' => __( 'Security session expired. Refresh the page and try again.', 'ad-universe-core' ) ), 403 );
			return;
		}

		$identifier   = isset( $_POST['identifier'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['identifier'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$password     = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$role         = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( (string) $_POST['role'] ) ) : 'customer'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$owner_token  = isset( $_POST['owner_token'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['owner_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$company_code = isset( $_POST['company_code'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['company_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$branch_code  = isset( $_POST['branch_code'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['branch_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$result = self::attempt_wp_login( $identifier, $password, $role, $owner_token, $company_code, $branch_code );
		if ( ! empty( $result['success'] ) ) {
			wp_send_json_success( $result, 200 );
			return;
		}
		wp_send_json_error( $result, (int) ( $result['http_status'] ?? 401 ) );
	}

	/**
	 * Authenticate against WordPress users safely and route directly to Frontend Enterprise Portal.
	 *
	 * @return array<string,mixed>
	 */
	public static function attempt_wp_login( string $identifier, string $password, string $role = 'customer', string $owner_token = '', string $company_code = '', string $branch_code = '' ): array {
		$identifier   = trim( sanitize_text_field( $identifier ) );
		$company_code = trim( sanitize_text_field( $company_code ) );
		$branch_code  = strtoupper( trim( sanitize_text_field( $branch_code ) ) );
		if ( 'owner' === $role ) {
			$role = 'platform';
		}
		if ( 'platform' === $role ) {
			// Separate Dedicated Owner Portal never depends on a tenant Company Code or Branch Code.
			$company_code = '';
			$branch_code  = '';
		}
		if ( '' === $identifier || '' === trim( $password ) ) {
			return array(
				'success'     => false,
				'http_status' => 422,
				'message'     => __( 'Please enter both username/email/mobile and password.', 'ad-universe-core' ),
			);
		}

		if ( ! function_exists( 'wp_signon' ) ) {
			return array(
				'success'     => false,
				'http_status' => 500,
				'message'     => __( 'WordPress authentication service unavailable.', 'ad-universe-core' ),
			);
		}

		$target_cid = 0;
		$slug_comp  = ( 'platform' !== $role && function_exists( 'ad_universe_resolve_company_by_request_slug' ) ) ? ad_universe_resolve_company_by_request_slug() : null;
		if ( '' !== $company_code ) {
			$target_cid = AD_Universe_Security::resolve_company_id_from_code( $company_code );
			if ( $target_cid <= 0 ) {
				return array(
					'success'     => false,
					'http_status' => 404,
					'message'     => __( 'Invalid Company Code / Workspace Slug. Please check with your administrator.', 'ad-universe-core' ),
				);
			}
		} elseif ( is_array( $slug_comp ) && ! empty( $slug_comp['id'] ) ) {
			$target_cid = (int) $slug_comp['id'];
		}

		$login_name = $identifier;
		if ( is_email( $identifier ) && function_exists( 'get_user_by' ) ) {
			$u = get_user_by( 'email', $identifier );
			if ( $u && ! empty( $u->user_login ) ) {
				$login_name = (string) $u->user_login;
			}
		} elseif ( 'platform' !== $role && preg_match( '/^\+?[0-9]{10,13}$/', preg_replace( '/\s+/', '', $identifier ) ) ) {
			$digits = preg_replace( '/\D+/', '', $identifier );
			$tail10 = strlen( $digits ) > 10 ? substr( $digits, -10 ) : $digits;
			global $wpdb;
			if ( isset( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
				$cust_uid = $target_cid > 0
					? (int) $wpdb->get_var( $wpdb->prepare( "SELECT wp_user_id FROM {$wpdb->prefix}ad_customers WHERE company_id = %d AND mobile LIKE %s AND wp_user_id IS NOT NULL ORDER BY id DESC LIMIT 1", $target_cid, '%' . $tail10 ) )
					: (int) $wpdb->get_var( $wpdb->prepare( "SELECT wp_user_id FROM {$wpdb->prefix}ad_customers WHERE mobile LIKE %s AND wp_user_id IS NOT NULL ORDER BY id DESC LIMIT 1", '%' . $tail10 ) );
				if ( $cust_uid > 0 && function_exists( 'get_user_by' ) ) {
					$u = get_user_by( 'id', $cust_uid );
					if ( $u && ! empty( $u->user_login ) ) {
						$login_name = (string) $u->user_login;
					}
				}
			}
		}

		$user = wp_signon(
			array(
				'user_login'    => $login_name,
				'user_password' => $password,
				'remember'      => true,
			),
			function_exists( 'is_ssl' ) ? is_ssl() : false
		);

		if ( is_wp_error( $user ) ) {
			AD_Universe_Security::log_audit( 'LOGIN_FAILED', array( 'identifier' => $identifier, 'role' => $role ), $target_cid ?: 1, 'warn' );
			return array(
				'success'     => false,
				'http_status' => 401,
				'message'     => __( 'Invalid username/mobile or password. Check your credentials.', 'ad-universe-core' ),
			);
		}

		$user_cid = (int) get_user_meta( (int) $user->ID, '_ad_company_id', true );
		if ( $user_cid <= 0 ) {
			$user_cid = 1;
		}
		if ( $target_cid > 0 && 'platform' !== $role && $user_cid !== $target_cid ) {
			if ( function_exists( 'wp_logout' ) ) {
				wp_logout();
			}
			AD_Universe_Security::log_audit( 'LOGIN_CROSS_TENANT_BLOCKED', array( 'user_id' => (int) $user->ID, 'user_cid' => $user_cid, 'target_cid' => $target_cid ), $target_cid, 'error' );
			return array(
				'success'     => false,
				'http_status' => 403,
				'message'     => __( 'This user account belongs to another company workspace.', 'ad-universe-core' ),
			);
		}
		if ( 'platform' !== $role && ! AD_Universe_Security::is_user_active_in_company( (int) $user->ID, $user_cid ) ) {
			if ( function_exists( 'wp_logout' ) ) {
				wp_logout();
			}
			AD_Universe_Security::log_audit( 'LOGIN_INACTIVE_USER_BLOCKED', array( 'user_id' => (int) $user->ID, 'identifier' => $identifier ), $user_cid, 'warn' );
			return array(
				'success'     => false,
				'http_status' => 403,
				'message'     => __( 'Your account is deactivated. Ask your Company Administrator to reactivate your seat.', 'ad-universe-core' ),
			);
		}
		if ( 'platform' !== $role ) {
			$crow = AD_Universe_Security::get_company_row( $user_cid );
			if ( ! empty( $crow ) && ! AD_Universe_Security::is_company_subscription_valid( $crow ) ) {
				if ( function_exists( 'wp_logout' ) ) {
					wp_logout();
				}
				AD_Universe_Security::log_audit( 'LOGIN_COMPANY_EXPIRED', array( 'company_id' => $user_cid ), $user_cid, 'error' );
				return array(
					'success'     => false,
					'http_status' => 403,
					'message'     => __( 'This company trial/subscription is expired or suspended. Contact AD Universe Support.', 'ad-universe-core' ),
				);
			}
		}

		if ( 'platform' === $role ) {
			$is_cap_admin = is_object( $user ) && method_exists( $user, 'has_cap' ) && $user->has_cap( 'manage_options' );
			$is_verified  = '1' === (string) get_user_meta( (int) $user->ID, '_ad_owner_verified', true )
				|| AD_Universe_Security::verify_owner_gate_token( $owner_token )
				|| AD_Universe_Security::has_verified_owner_gate();
			if ( ! $is_cap_admin || ! $is_verified ) {
				if ( function_exists( 'wp_logout' ) ) {
					wp_logout();
				}
				AD_Universe_Security::log_audit( 'OWNER_LOGIN_DENIED', array( 'identifier' => $identifier, 'user_id' => (int) $user->ID ), $user_cid, 'error' );
				return array(
					'success'     => false,
					'http_status' => 403,
					'message'     => __( 'Owner Platform access requires a verified Platform Owner account.', 'ad-universe-core' ),
				);
			}
			update_user_meta( (int) $user->ID, '_ad_owner_verified', '1' );
			$secret = AD_Universe_Security::get_owner_gate_secret();
			if ( '' !== $secret && ! headers_sent() ) {
				setcookie(
					'ad_owner_gate',
					$secret,
					array(
						'expires'  => time() + 43200,
						'path'     => '/',
						'secure'   => function_exists( 'is_ssl' ) && is_ssl(),
						'httponly' => true,
						'samesite' => 'Lax',
					)
				);
			}
			$_COOKIE['ad_owner_gate'] = $secret;
		}

		$resolved_branch = null;
		$resolved_bid    = 0;
		if ( 'platform' !== $role ) {
			$uid_int           = (int) $user->ID;
			$user_assigned_bid = AD_Universe_Security::get_user_assigned_branch_id( $uid_int, $user_cid );
			$hq_branch         = AD_Universe_Security::get_hq_branch( $user_cid );
			$hq_bid            = (int) ( $hq_branch['id'] ?? 0 );
			$is_hq_admin       = AD_Universe_Security::is_company_hq_or_admin_scope( $role, $uid_int, $user_cid );

			if ( '' !== $branch_code ) {
				$br_row = AD_Universe_Security::resolve_branch_by_code( $user_cid, $branch_code );
				if ( null === $br_row || empty( $br_row['is_active'] ) ) {
					if ( function_exists( 'wp_logout' ) ) {
						wp_logout();
					}
					AD_Universe_Security::log_audit( 'LOGIN_INVALID_BRANCH', array( 'user_id' => $uid_int, 'branch_code' => $branch_code ), $user_cid, 'warn' );
					return array(
						'success'     => false,
						'http_status' => 403,
						'message'     => sprintf( __( 'Invalid or inactive Branch Code "%s" for this company workspace.', 'ad-universe-core' ), $branch_code ),
					);
				}
				$target_bid = (int) $br_row['id'];
				if ( ! $is_hq_admin ) {
					if ( ( $user_assigned_bid > 0 && $user_assigned_bid !== $target_bid ) || ( $user_assigned_bid <= 0 && empty( $br_row['is_hq'] ) ) ) {
						if ( function_exists( 'wp_logout' ) ) {
							wp_logout();
						}
						AD_Universe_Security::log_audit( 'LOGIN_CROSS_BRANCH_BLOCKED', array( 'user_id' => $uid_int, 'assigned_branch_id' => $user_assigned_bid, 'target_branch_id' => $target_bid ), $user_cid, 'error' );
						return array(
							'success'     => false,
							'http_status' => 403,
							'message'     => sprintf( __( 'Access denied: this user account is not assigned to branch %s.', 'ad-universe-core' ), $branch_code ),
						);
					}
				} elseif ( function_exists( 'update_user_meta' ) ) {
					update_user_meta( $uid_int, '_ad_active_branch_id', (string) $target_bid );
				}
				$resolved_branch = $br_row;
				$resolved_bid    = $target_bid;
			} else {
				$resolved_bid = $user_assigned_bid > 0 ? $user_assigned_bid : $hq_bid;
				if ( $resolved_bid > 0 ) {
					$resolved_branch = ( $hq_branch && (int) $hq_branch['id'] === $resolved_bid )
						? $hq_branch
						: AD_Universe_Security::resolve_branch_by_id( $user_cid, $resolved_bid );
				}
				if ( $is_hq_admin && function_exists( 'update_user_meta' ) ) {
					update_user_meta( $uid_int, '_ad_active_branch_id', '0' );
				}
			}
		}

		AD_Universe_Security::log_audit( 'PORTAL_LOGIN_OK', array( 'user_id' => (int) $user->ID, 'role' => $role, 'branch_id' => $resolved_bid ), $user_cid, 'info' );
		$dest = self::get_post_login_redirect( $user, $role, $user_cid );
		return array(
			'success'     => true,
			'role'        => $role,
			'branch_id'   => $resolved_bid,
			'branch_code' => (string) ( $resolved_branch['branch_code'] ?? ( 'platform' === $role ? 'PLATFORM' : 'MAIN' ) ),
			'branch_name' => (string) ( $resolved_branch['branch_name'] ?? ( 'platform' === $role ? 'Platform' : 'Main Branch (HQ)' ) ),
			'redirect'    => $dest,
			'message'     => __( 'Login successful! Opening AD Universe Portal...', 'ad-universe-core' ),
		);
	}

	/**
	 * Resolve Customer WP user account cleanly by Mobile Number, Email, or Login within optional Company scope.
	 *
	 * @return array{uid:int,company_id:int,email:string,name:string}|null
	 */
	private static function find_customer_account_for_reset( string $identifier, string $company_code = '' ): ?array {
		$ident = trim( sanitize_text_field( $identifier ) );
		if ( '' === $ident ) {
			return null;
		}
		$target_cid = 0;
		$slug_comp  = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
		if ( '' !== trim( $company_code ) ) {
			$target_cid = AD_Universe_Security::resolve_company_id_from_code( $company_code );
			if ( $target_cid <= 0 ) {
				return null;
			}
		} elseif ( is_array( $slug_comp ) && ! empty( $slug_comp['id'] ) ) {
			$target_cid = (int) $slug_comp['id'];
		}

		global $wpdb;
		$p        = $wpdb->prefix ?? 'wp_';
		$cust_row = null;
		if ( isset( $wpdb ) && method_exists( $wpdb, 'get_row' ) ) {
			$digits = preg_replace( '/\D+/', '', $ident );
			$tail10 = strlen( $digits ) >= 10 ? substr( $digits, -10 ) : '';
			if ( '' !== $tail10 ) {
				$cust_row = $target_cid > 0
					? $wpdb->get_row( $wpdb->prepare( "SELECT id, company_id, wp_user_id, full_name, email FROM {$p}ad_customers WHERE company_id = %d AND mobile LIKE %s AND wp_user_id > 0 ORDER BY id DESC LIMIT 1", $target_cid, '%' . $tail10 ), ARRAY_A )
					: $wpdb->get_row( $wpdb->prepare( "SELECT id, company_id, wp_user_id, full_name, email FROM {$p}ad_customers WHERE mobile LIKE %s AND wp_user_id > 0 ORDER BY id DESC LIMIT 1", '%' . $tail10 ), ARRAY_A );
			} elseif ( is_email( $ident ) ) {
				$cust_row = $target_cid > 0
					? $wpdb->get_row( $wpdb->prepare( "SELECT id, company_id, wp_user_id, full_name, email FROM {$p}ad_customers WHERE company_id = %d AND LOWER(email) = LOWER(%s) AND wp_user_id > 0 ORDER BY id DESC LIMIT 1", $target_cid, $ident ), ARRAY_A )
					: $wpdb->get_row( $wpdb->prepare( "SELECT id, company_id, wp_user_id, full_name, email FROM {$p}ad_customers WHERE LOWER(email) = LOWER(%s) AND wp_user_id > 0 ORDER BY id DESC LIMIT 1", $ident ), ARRAY_A );
			}
		}

		$uid   = (int) ( $cust_row['wp_user_id'] ?? 0 );
		$ucid  = (int) ( $cust_row['company_id'] ?? $target_cid ?: 1 );
		$email = sanitize_email( (string) ( $cust_row['email'] ?? '' ) );
		$cname = trim( (string) ( $cust_row['full_name'] ?? 'Customer' ) );

		if ( $uid <= 0 && function_exists( 'get_user_by' ) ) {
			$u = is_email( $ident ) ? get_user_by( 'email', $ident ) : get_user_by( 'login', $ident );
			if ( $u && ! empty( $u->ID ) ) {
				$uid   = (int) $u->ID;
				$ucid  = (int) get_user_meta( $uid, '_ad_company_id', true ) ?: 1;
				$email = $email ?: sanitize_email( (string) ( $u->user_email ?? '' ) );
				$cname = (string) ( $u->display_name ?: $u->user_login );
			}
		}

		if ( $uid <= 0 || ! AD_Universe_Security::is_user_active_in_company( $uid, $ucid ) ) {
			return null;
		}
		if ( $target_cid > 0 && $ucid !== $target_cid ) {
			return null;
		}
		if ( function_exists( 'get_user_by' ) ) {
			$wp_u = get_user_by( 'id', $uid );
			if ( $wp_u && empty( $email ) ) {
				$email = sanitize_email( (string) ( $wp_u->user_email ?? '' ) );
			}
			// Never allow password reset of admin/staff accounts through the customer OTP flow.
			if ( $wp_u && ! empty( $wp_u->roles ) && ! in_array( 'ad_customer', (array) $wp_u->roles, true ) && ! in_array( 'subscriber', (array) $wp_u->roles, true ) && ! in_array( 'customer', (array) $wp_u->roles, true ) ) {
				return null;
			}
		}

		return array(
			'uid'        => $uid,
			'company_id' => $ucid,
			'email'      => $email,
			'name'       => $cname,
		);
	}

	/**
	 * Send cryptographically random 6-digit OTP to Customer email for password reset (rate-limited, non-enumerating).
	 */
	public static function handle_customer_forgot_request(): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh.', 'ad-universe-core' ) ), 403 );
			return;
		}
		$ip_hash  = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
		$rate_key = 'ad_cust_rst_ip_' . $ip_hash;
		$cnt      = (int) ( function_exists( 'get_transient' ) ? get_transient( $rate_key ) : 0 );
		if ( $cnt >= 5 ) {
			wp_send_json_error( array( 'message' => __( 'Too many reset requests. Please try again in 10 minutes.', 'ad-universe-core' ) ), 429 );
			return;
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( $rate_key, $cnt + 1, 600 );
		}

		$ident = sanitize_text_field( wp_unslash( (string) ( $_POST['identifier'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ccode = sanitize_text_field( wp_unslash( (string) ( $_POST['company_code'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' === trim( $ident ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter your registered Mobile Number or Email.', 'ad-universe-core' ) ), 422 );
			return;
		}

		$acct = self::find_customer_account_for_reset( $ident, $ccode );
		if ( $acct && function_exists( 'set_transient' ) ) {
			$otp      = str_pad( (string) random_int( 100000, 999999 ), 6, '0', STR_PAD_LEFT );
			$tkey     = 'ad_cust_otp_' . md5( $acct['company_id'] . '_' . $acct['uid'] );
			set_transient(
				$tkey,
				array(
					'uid'        => $acct['uid'],
					'company_id' => $acct['company_id'],
					'hash'       => password_hash( $otp, PASSWORD_DEFAULT ),
					'expires'    => time() + 600,
					'attempts'   => 0,
				),
				600
			);
			if ( '' !== $acct['email'] && is_email( $acct['email'] ) ) {
				$subj = __( 'AD Care — Your Password Reset OTP', 'ad-universe-core' );
				$msg  = sprintf(
					/* translators: 1: Customer name, 2: 6-digit OTP */
					__( "Hello %1\$s,\n\nYour 6-digit verification code to reset your AD Care Customer App password is: %2\$s\n\nThis code is valid for 10 minutes.", 'ad-universe-core' ),
					$acct['name'],
					$otp
				);
				if ( class_exists( 'AD_Universe_Comm_Gateway' ) ) {
					AD_Universe_Comm_Gateway::send_company_email( (int) $acct['company_id'], $acct['email'], $subj, nl2br( esc_html( $msg ) ) );
				} elseif ( function_exists( 'wp_mail' ) ) {
					wp_mail( $acct['email'], $subj, $msg );
				}
			}
			AD_Universe_Security::log_audit( 'CUSTOMER_RESET_OTP_SENT', array( 'uid' => $acct['uid'] ), $acct['company_id'], 'info' );
		}

		wp_send_json_success(
			array(
				'message' => __( 'If an active customer account matches, a 6-digit reset OTP has been sent (valid 10 minutes).', 'ad-universe-core' ),
			),
			200
		);
	}

	/**
	 * Verify single-use Customer OTP and reset password cleanly (constant-time hash check + max 5 attempts lock).
	 */
	public static function handle_customer_forgot_reset(): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh.', 'ad-universe-core' ) ), 403 );
			return;
		}
		$ip_hash  = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
		$rate_key = 'ad_cust_rst_try_' . $ip_hash;
		$tries    = (int) ( function_exists( 'get_transient' ) ? get_transient( $rate_key ) : 0 );
		if ( $tries >= 8 ) {
			wp_send_json_error( array( 'message' => __( 'Too many OTP verification attempts. Please wait 10 minutes.', 'ad-universe-core' ) ), 429 );
			return;
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( $rate_key, $tries + 1, 600 );
		}

		$ident = sanitize_text_field( wp_unslash( (string) ( $_POST['identifier'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ccode = sanitize_text_field( wp_unslash( (string) ( $_POST['company_code'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$otp   = preg_replace( '/\D+/', '', (string) ( $_POST['otp'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$pass  = (string) ( $_POST['new_password'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$pass2 = (string) ( $_POST['confirm_password'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( '' === trim( $ident ) || strlen( $otp ) !== 6 || strlen( $pass ) < 6 || ! hash_equals( $pass, $pass2 ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter Mobile/Email, 6-digit OTP, and matching passwords (min 6 chars).', 'ad-universe-core' ) ), 422 );
			return;
		}

		$acct = self::find_customer_account_for_reset( $ident, $ccode );
		if ( ! $acct ) {
			wp_send_json_error( array( 'message' => __( 'Invalid or expired OTP code.', 'ad-universe-core' ) ), 403 );
			return;
		}

		$tkey = 'ad_cust_otp_' . md5( $acct['company_id'] . '_' . $acct['uid'] );
		$rec  = function_exists( 'get_transient' ) ? get_transient( $tkey ) : false;
		if ( ! is_array( $rec ) || empty( $rec['hash'] ) || time() > (int) ( $rec['expires'] ?? 0 ) || (int) ( $rec['attempts'] ?? 0 ) >= 5 ) {
			if ( function_exists( 'delete_transient' ) ) {
				delete_transient( $tkey );
			}
			wp_send_json_error( array( 'message' => __( 'OTP expired or locked. Request a fresh OTP.', 'ad-universe-core' ) ), 403 );
			return;
		}

		if ( ! password_verify( $otp, (string) $rec['hash'] ) ) {
			$rec['attempts'] = (int) ( $rec['attempts'] ?? 0 ) + 1;
			if ( $rec['attempts'] >= 5 ) {
				delete_transient( $tkey );
			} else {
				set_transient( $tkey, $rec, max( 60, (int) $rec['expires'] - time() ) );
			}
			AD_Universe_Security::log_audit( 'CUSTOMER_RESET_OTP_INVALID', array( 'uid' => $acct['uid'] ), $acct['company_id'], 'warn' );
			wp_send_json_error( array( 'message' => __( 'Incorrect OTP code.', 'ad-universe-core' ) ), 403 );
			return;
		}

		delete_transient( $tkey );
		if ( function_exists( 'wp_set_password' ) ) {
			wp_set_password( $pass, $acct['uid'] );
		}
		if ( function_exists( 'wp_set_current_user' ) ) {
			wp_set_current_user( $acct['uid'] );
		}
		if ( function_exists( 'wp_set_auth_cookie' ) && ! headers_sent() ) {
			wp_set_auth_cookie( $acct['uid'], true );
		}
		AD_Universe_Security::log_audit( 'CUSTOMER_PASSWORD_RESET_OK', array( 'uid' => $acct['uid'] ), $acct['company_id'], 'info' );

		wp_send_json_success(
			array(
				'redirect' => add_query_arg( 'ad_portal', 'customer', home_url( '/' ) ),
				'message'  => __( 'Password updated! Opening your AD Care App...', 'ad-universe-core' ),
			),
			200
		);
	}

	/**
	 * Route authenticated users to the sleek AD Universe Frontend Portal (NEVER dumping into wp-admin).
	 *
	 * @param mixed  $user Authenticated WP_User.
	 * @param string $requested_role Requested portal tab.
	 */
	public static function get_post_login_redirect( $user, string $requested_role, int $company_id = 0 ): string {
		$is_admin = is_object( $user ) && method_exists( $user, 'has_cap' )
			&& ( $user->has_cap( 'manage_options' )
				|| $user->has_cap( 'manage_woocommerce' )
				|| ( ! empty( $user->ID ) && function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( (int) $user->ID, '_ad_is_company_admin', true ) ) );

		if ( 'software' === $requested_role ) {
			$requested_role = 'billing';
		}

		$allowed_portals = array( 'customer', 'crm', 'billing', 'technician', 'admin', 'platform', 'owner', 'staff' );
		if ( ! in_array( $requested_role, $allowed_portals, true ) ) {
			$requested_role = 'customer';
		}

		if ( 'platform' === $requested_role || 'owner' === $requested_role ) {
			if ( $is_admin && ( AD_Universe_Security::has_verified_owner_gate() || ( ! empty( $user->ID ) && '1' === (string) get_user_meta( (int) $user->ID, '_ad_owner_verified', true ) ) ) ) {
				return add_query_arg( 'ad_portal', 'owner', home_url( '/' ) );
			}
			$requested_role = 'admin';
		}

		$base_url = home_url( '/' );
		if ( $company_id > 1 ) {
			$crow = AD_Universe_Security::get_company_row( $company_id );
			if ( ! empty( $crow['company_slug'] ) ) {
				$base_url = home_url( '/' . sanitize_title( (string) $crow['company_slug'] ) . '/' );
			}
		}

		if ( $is_admin ) {
			$target_portal = ( 'staff' === $requested_role ) ? 'admin' : $requested_role;
			return add_query_arg( 'ad_portal', $target_portal, $base_url );
		}

		// Non-admins are strictly locked to their assigned WordPress role portal!
		$roles = ( is_object( $user ) && ! empty( $user->roles ) && is_array( $user->roles ) ) ? $user->roles : array();
		if ( in_array( 'ad_crm', $roles, true ) ) {
			$locked = 'crm';
		} elseif ( in_array( 'ad_billing', $roles, true ) ) {
			$locked = 'billing';
		} elseif ( in_array( 'ad_technician', $roles, true ) ) {
			$locked = 'technician';
		} else {
			$locked = 'customer';
		}

		return add_query_arg( 'ad_portal', $locked, $base_url );
	}

	/**
	 * Render Frontend Enterprise Workspace (when signed in with permission) OR sleek Portal Login Card.
	 *
	 * @param array<string,string> $atts Shortcode attributes.
	 */
	public static function render_login_shortcode( array $atts = array() ): string {
		$has_owner_qs   = isset( $_GET['ad_owner'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$owner_qs_val   = $has_owner_qs ? sanitize_text_field( wp_unslash( (string) $_GET['ad_owner'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$owner_valid    = $has_owner_qs && AD_Universe_Security::verify_owner_gate_token( $owner_qs_val );
		$is_owner_route = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();

		$default_role = $owner_valid
			? 'platform'
			: ( $is_owner_route
				? 'owner'
				: ( isset( $_GET['ad_portal'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_portal'] ) ) : 'customer' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$atts = shortcode_atts(
			array(
				'role' => $default_role,
			),
			$atts,
			'ad_portal_login'
		);

		$requested = sanitize_key( (string) $atts['role'] );
		if ( 'software' === $requested ) {
			$requested = 'billing';
		}
		if ( 'owner-portal' === $requested ) {
			$requested = 'owner';
		}

		// Protect legacy hidden ?ad_portal=platform and invalid ?ad_owner= links cleanly.
		if ( ( $has_owner_qs && ! $owner_valid ) || ( 'platform' === $requested && ! $owner_valid && ! AD_Universe_Security::has_verified_owner_gate() ) ) {
			return '<div class="service-card-clean" style="max-width:480px;"><h2>' . esc_html__( 'Page Not Available', 'ad-universe-core' ) . '</h2><p class="service-sub">' . esc_html__( 'This workspace address could not be found. Sign in through your company portal.', 'ad-universe-core' ) . '</p><a href="' . esc_url( home_url( '/' ) ) . '" class="detail-buy-button">' . esc_html__( 'Return to AD Universe', 'ad-universe-core' ) . '</a></div>';
		}

		// Dedicated Owner Portal route (/owner-portal or /?ad_portal=owner)
		if ( 'owner' === $requested ) {
			self::send_private_owner_headers();
			if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() && class_exists( 'AD_Universe_Portal_UI' ) ) {
				$cur_uid = get_current_user_id();
				if ( current_user_can( 'manage_options' ) && AD_Universe_Security::is_verified_owner_user( $cur_uid ) ) {
					return AD_Universe_Portal_UI::render_workspace( 'platform' );
				}
			}
			if ( ! AD_Universe_Security::has_configured_owner() ) {
				return self::render_owner_first_setup_card();
			}
			return self::render_owner_login_card();
		}

		// If logged in to a non-owner tenant/admin portal, verify slug-to-tenant lock before rendering Workspace.
		if ( function_exists( 'is_user_logged_in' ) && is_user_logged_in() && class_exists( 'AD_Universe_Portal_UI' ) ) {
			$cur_uid   = get_current_user_id();
			$user_cid  = function_exists( 'get_user_meta' ) ? (int) get_user_meta( $cur_uid, '_ad_company_id', true ) : 0;
			$slug_comp = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
			$can_cross = function_exists( 'current_user_can' )
				&& current_user_can( 'manage_options' )
				&& ( AD_Universe_Security::has_verified_owner_gate()
					|| AD_Universe_Security::is_verified_owner_user( $cur_uid )
					|| ( $user_cid <= 0 && AD_Universe_Security::is_wp_super_admin( $cur_uid ) ) );
			if ( ! $can_cross && is_array( $slug_comp ) && ! empty( $slug_comp['id'] ) && $user_cid > 0 && (int) $slug_comp['id'] !== $user_cid ) {
				$own_dest = self::get_post_login_redirect( wp_get_current_user(), AD_Universe_Security::get_current_portal_role(), $user_cid );
				return '<div class="service-card-clean" style="max-width:480px;"><h2>' . esc_html__( 'Tenant Access Restricted', 'ad-universe-core' ) . '</h2><p class="service-sub">' . esc_html__( 'Your account belongs to a different company workspace and cannot open another company portal.', 'ad-universe-core' ) . '</p><a href="' . esc_url( $own_dest ) . '" class="detail-buy-button">' . esc_html__( 'Go to Your Company Workspace', 'ad-universe-core' ) . '</a></div>';
			}
			$active_cid = AD_Universe_Security::get_company_id();
			$active_crow = AD_Universe_Security::get_company_row( $active_cid );
			if ( ! empty( $active_crow ) && ! AD_Universe_Security::is_company_subscription_valid( $active_crow ) ) {
				return '<div class="service-card-clean" style="max-width:480px;margin:40px auto;text-align:center;"><h2>' . esc_html__( 'Subscription Expired', 'ad-universe-core' ) . '</h2><p class="service-sub">' . esc_html__( 'Your company subscription or 14-day trial has expired or been suspended. Please contact the platform administrator to renew.', 'ad-universe-core' ) . '</p></div>';
			}
			$portal = AD_Universe_Security::can_access_portal( $requested )
				? ( 'staff' === $requested ? AD_Universe_Security::get_current_portal_role() : $requested )
				: AD_Universe_Security::get_current_portal_role();
			return AD_Universe_Portal_UI::render_workspace( $portal );
		}

		$slug_comp = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
		$guest_crow = ( is_array( $slug_comp ) && ! empty( $slug_comp['id'] ) )
			? $slug_comp
			: ( ! in_array( $requested, array( 'owner', 'platform' ), true ) ? AD_Universe_Security::get_company_row( AD_Universe_Security::get_company_id() ) : null );
		if ( is_array( $guest_crow ) && ! empty( $guest_crow['id'] ) && ! AD_Universe_Security::is_company_subscription_valid( $guest_crow ) ) {
			return '<div class="service-card-clean" style="max-width:480px;margin:40px auto;text-align:center;"><h2>' . esc_html__( 'Subscription Expired', 'ad-universe-core' ) . '</h2><p class="service-sub">' . esc_html__( 'This company subscription or 14-day trial has expired or been suspended. Please contact the platform administrator to renew.', 'ad-universe-core' ) . '</p></div>';
		}
		if ( 'customer' === $requested && class_exists( 'AD_Universe_Customer_PWA' ) ) {
			return AD_Universe_Customer_PWA::render_auth_shell( is_array( $slug_comp ) ? $slug_comp : null );
		}
		if ( 'technician' === $requested && class_exists( 'AD_Universe_Technician_PWA' ) ) {
			return AD_Universe_Technician_PWA::render_auth_shell( is_array( $slug_comp ) ? $slug_comp : null );
		}
		$meta = self::get_portal_meta( $requested );

		ob_start();
		?>
		<div class="service-card-clean" style="max-width:480px;">
			<?php if ( is_array( $slug_comp ) && ! empty( $slug_comp['name'] ) ) : ?>
				<span class="ad-amc-tag" style="background:rgba(181,81,50,0.12);color:#9f4326;margin-bottom:6px;">
					<?php echo esc_html( (string) $slug_comp['name'] . ' (' . ( $slug_comp['company_code'] ?? '' ) . ')' ); ?>
				</span>
			<?php endif; ?>
			<span class="ad-amc-tag" style="background:<?php echo esc_attr( $meta['bg'] ); ?>;color:#fff;"><?php echo esc_html( $meta['badge'] ); ?></span>
			<h2><?php echo esc_html( $meta['title'] ); ?></h2>
			<p class="service-sub"><?php echo esc_html( $meta['sub'] ); ?></p>

			<form id="adPortalPasswordForm" onsubmit="return ADUniverseUI.handleAuthSubmit(event, '<?php echo esc_js( $meta['form_role'] ); ?>', this)">
				<?php if ( 'platform' === $meta['form_role'] ) : ?>
					<input type="hidden" name="owner_token" value="<?php echo esc_attr( $owner_valid ? $owner_qs_val : AD_Universe_Security::get_owner_gate_secret() ); ?>">
				<?php endif; ?>
				<?php if ( 'platform' !== $meta['form_role'] ) : ?>
					<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;">
						<div class="clean-form-row">
							<label class="clean-form-label" for="adPortalCompCode"><?php esc_html_e( 'Company Code (Optional)', 'ad-universe-core' ); ?></label>
							<input type="text" class="clean-input" id="adPortalCompCode" name="company_code" value="<?php echo esc_attr( (string) ( $slug_comp['company_code'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. ADU-001 or CO-XXXXXX', 'ad-universe-core' ); ?>">
						</div>
						<div class="clean-form-row">
							<label class="clean-form-label" for="adPortalBranchCode"><?php esc_html_e( 'Branch Code (Auto if blank)', 'ad-universe-core' ); ?></label>
							<input type="text" class="clean-input" id="adPortalBranchCode" name="branch_code" value="" placeholder="<?php esc_attr_e( 'e.g. MAIN or BR-01', 'ad-universe-core' ); ?>">
						</div>
					</div>
				<?php endif; ?>
				<div class="clean-form-row">
					<label class="clean-form-label" for="adPortalUser"><?php esc_html_e( 'Mobile / Username / Email', 'ad-universe-core' ); ?></label>
					<input type="text" class="clean-input" id="adPortalUser" name="identifier" placeholder="<?php esc_attr_e( 'Enter mobile, username or email', 'ad-universe-core' ); ?>" required>
				</div>
				<div class="clean-form-row">
					<label class="clean-form-label" for="adPortalPass"><?php esc_html_e( 'Password', 'ad-universe-core' ); ?></label>
					<input type="password" class="clean-input" id="adPortalPass" name="password" placeholder="<?php esc_attr_e( 'Enter password', 'ad-universe-core' ); ?>" required>
				</div>
				<button type="submit" class="detail-buy-button" style="background:<?php echo esc_attr( $meta['bg'] ); ?>;">
					<?php esc_html_e( 'Sign In to Portal', 'ad-universe-core' ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
				</button>
			</form>

			<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;justify-content:space-between;">
				<button type="button" class="cat-chip" onclick="ADUniverseUI.toggleGenericOtpPanel('adStaffOtpBox','login')"><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> <?php esc_html_e( 'Sign In with Email OTP', 'ad-universe-core' ); ?></button>
				<button type="button" class="cat-chip" onclick="ADUniverseUI.toggleGenericOtpPanel('adStaffOtpBox','forgot')"><i class="fa-solid fa-key" aria-hidden="true"></i> <?php esc_html_e( 'Forgot Password?', 'ad-universe-core' ); ?></button>
			</div>

			<div id="adStaffOtpBox" data-otp-role="<?php echo esc_attr( $meta['form_role'] ); ?>" hidden style="margin-top:14px;padding:14px;border:1px solid var(--ad-border,#e2ddd6);border-radius:12px;background:var(--ad-surface-alt,#f8f5f1);">
				<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
					<strong id="adStaffOtpBoxTitle"><?php esc_html_e( '6-Digit Email OTP Verification', 'ad-universe-core' ); ?></strong>
					<button type="button" class="cat-chip" onclick="document.getElementById('adStaffOtpBox').hidden=true;">&times;</button>
				</div>
				<form onsubmit="return ADUniverseUI.requestPortalOtp(event, this, 'adStaffOtpBox')">
					<div class="clean-form-row">
						<label class="clean-form-label" for="adStaffOtpIdent"><?php esc_html_e( 'Registered Username / Email / Mobile *', 'ad-universe-core' ); ?></label>
						<input type="text" class="clean-input" id="adStaffOtpIdent" name="identifier" placeholder="<?php esc_attr_e( 'Enter username, email or mobile', 'ad-universe-core' ); ?>" required>
					</div>
					<button type="submit" class="cat-chip active" style="width:100%;justify-content:center;"><?php esc_html_e( 'Send 6-Digit OTP to Registered Email', 'ad-universe-core' ); ?></button>
				</form>
				<form style="margin-top:10px;" onsubmit="return ADUniverseUI.submitPortalOtp(event, this, 'adStaffOtpBox')">
					<div class="clean-form-row">
						<label class="clean-form-label" for="adStaffOtpCode"><?php esc_html_e( '6-Digit Email OTP *', 'ad-universe-core' ); ?></label>
						<input type="text" class="clean-input" id="adStaffOtpCode" name="otp" maxlength="6" inputmode="numeric" placeholder="123456" required>
					</div>
					<div class="clean-form-row" data-otp-pass-row>
						<label class="clean-form-label" for="adStaffOtpNewPass"><?php esc_html_e( 'New Password (Min 8 Chars) *', 'ad-universe-core' ); ?></label>
						<input type="password" class="clean-input" id="adStaffOtpNewPass" name="new_password" minlength="8" placeholder="<?php esc_attr_e( 'Create new password', 'ad-universe-core' ); ?>">
					</div>
					<div class="clean-form-row" data-otp-pass-row>
						<label class="clean-form-label" for="adStaffOtpConfPass"><?php esc_html_e( 'Confirm New Password *', 'ad-universe-core' ); ?></label>
						<input type="password" class="clean-input" id="adStaffOtpConfPass" name="confirm_password" minlength="8" placeholder="<?php esc_attr_e( 'Confirm new password', 'ad-universe-core' ); ?>">
					</div>
					<button type="submit" class="detail-buy-button" data-otp-submit-btn style="width:100%;background:<?php echo esc_attr( $meta['bg'] ); ?>;"><?php esc_html_e( 'Verify OTP & Continue', 'ad-universe-core' ); ?></button>
				</form>
			</div>

			<div class="ad-login-footer-links">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>">&larr; <?php esc_html_e( 'AD Universe Overview', 'ad-universe-core' ); ?></a>
				<a href="<?php echo esc_url( function_exists( 'ad_universe_get_shop_url' ) ? ad_universe_get_shop_url() : home_url( '/' ) ); ?>"><?php esc_html_e( 'Open Storefront', 'ad-universe-core' ); ?> &rarr;</a>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render First-Time Owner Setup Screen (strictly locked once an Owner account exists).
	 */
	public static function render_owner_first_setup_card(): string {
		$logo = function_exists( 'ad_universe_asset_url' ) ? ad_universe_asset_url( 'img/company-logo.png' ) : '';
		ob_start();
		?>
		<div class="service-card-clean" id="adOwnerSetupCard" style="max-width:500px;width:100%;margin:20px auto;padding:28px;">
			<div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
				<?php if ( '' !== $logo ) : ?>
					<span style="display:inline-flex;align-items:center;justify-content:center;background:transparent;padding:0;"><img src="<?php echo esc_url( $logo ); ?>" width="34" height="24" alt="AD Universe" style="display:block;object-fit:contain;"></span>
				<?php endif; ?>
				<span class="ad-amc-tag" style="background:#b55132;color:#fff;margin:0;"><?php esc_html_e( 'FIRST-TIME OWNER SETUP · ONE-TIME LOCK', 'ad-universe-core' ); ?></span>
			</div>
			<h2 style="margin:0 0 6px;"><?php esc_html_e( 'Create Platform Owner Account', 'ad-universe-core' ); ?></h2>
			<p class="service-sub" style="margin:0 0 18px;"><?php esc_html_e( 'Set up your master Platform Owner Name, Email/User ID, and Password. Once created, this setup screen locks permanently so no additional owner can register here.', 'ad-universe-core' ); ?></p>

			<form id="adOwnerSetupForm" onsubmit="return ADUniverseUI.handleOwnerSetup(event, this)">
				<div class="clean-form-row">
					<label class="clean-form-label" for="ownerSetupName"><?php esc_html_e( 'Owner Full Name *', 'ad-universe-core' ); ?></label>
					<input type="text" class="clean-input" id="ownerSetupName" name="owner_name" placeholder="<?php esc_attr_e( 'e.g. Rajeshbhai Patel', 'ad-universe-core' ); ?>" required minlength="2">
				</div>
				<div class="clean-form-row">
					<label class="clean-form-label" for="ownerSetupEmail"><?php esc_html_e( 'Owner Email Address *', 'ad-universe-core' ); ?></label>
					<input type="email" class="clean-input" id="ownerSetupEmail" name="owner_email" placeholder="<?php esc_attr_e( 'owner@yourdomain.com', 'ad-universe-core' ); ?>" required>
				</div>
				<div class="clean-form-row">
					<label class="clean-form-label" for="ownerSetupUser"><?php esc_html_e( 'Owner User ID / Username *', 'ad-universe-core' ); ?></label>
					<input type="text" class="clean-input" id="ownerSetupUser" name="owner_username" placeholder="<?php esc_attr_e( 'e.g. master_owner', 'ad-universe-core' ); ?>" required minlength="3" autocomplete="username">
				</div>
				<div class="clean-form-row">
					<label class="clean-form-label" for="ownerSetupPass"><?php esc_html_e( 'Master Password (Min 8 Chars) *', 'ad-universe-core' ); ?></label>
					<input type="password" class="clean-input" id="ownerSetupPass" name="password" placeholder="<?php esc_attr_e( 'Minimum 8 characters', 'ad-universe-core' ); ?>" required minlength="8" autocomplete="new-password">
				</div>
				<div class="clean-form-row">
					<label class="clean-form-label" for="ownerSetupPass2"><?php esc_html_e( 'Confirm Master Password *', 'ad-universe-core' ); ?></label>
					<input type="password" class="clean-input" id="ownerSetupPass2" name="confirm_password" placeholder="<?php esc_attr_e( 'Re-enter master password', 'ad-universe-core' ); ?>" required minlength="8" autocomplete="new-password">
				</div>
				<button type="submit" class="detail-buy-button" style="width:100%;">
					<?php esc_html_e( 'Create Owner Account & Lock Setup', 'ad-universe-core' ); ?> <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
				</button>
			</form>

			<div id="adOwnerSetupKeyBox" hidden style="margin-top:16px;padding:16px;border:1px solid #16a34a;border-radius:12px;background:rgba(22,163,74,0.08);">
				<strong style="color:#15803d;"><?php esc_html_e( 'Owner Account Created & Setup Permanently Locked!', 'ad-universe-core' ); ?></strong>
				<p style="font-size:12.5px;margin:6px 0 8px;"><?php esc_html_e( 'Save this one-time Owner Recovery Key securely (you can also reset future passwords via Email OTP or WP Admin):', 'ad-universe-core' ); ?></p>
				<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px;">
					<code id="adOwnerSetupKeyVal" style="padding:8px 12px;border-radius:8px;background:var(--ad-surface-2,#fff);color:var(--ad-text,#1e293b);border:1px solid var(--ad-border-strong,#cbd5e1);font-weight:800;font-size:13px;"></code>
					<button type="button" class="cat-chip active" onclick="ADUniverseUI.copyText(document.getElementById('adOwnerSetupKeyVal').textContent)"><?php esc_html_e( 'Copy Key', 'ad-universe-core' ); ?></button>
				</div>
				<a id="adOwnerSetupLaunchBtn" href="<?php echo esc_url( add_query_arg( 'ad_portal', 'owner', home_url( '/' ) ) ); ?>" class="detail-buy-button" style="width:100%;display:flex;justify-content:center;align-items:center;gap:8px;">
					<?php esc_html_e( 'Open Owner Platform Console', 'ad-universe-core' ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
				</a>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render Dedicated Owner Sign-In & Forgot Password Card (NO Company Code field anywhere).
	 */
	public static function render_owner_login_card(): string {
		$logo       = function_exists( 'ad_universe_asset_url' ) ? ad_universe_asset_url( 'img/company-logo.png' ) : '';
		$is_wp_adm  = function_exists( 'is_user_logged_in' ) && is_user_logged_in() && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
		ob_start();
		?>
		<div class="service-card-clean" id="adOwnerPortalCard" style="max-width:480px;width:100%;margin:20px auto;padding:28px;">
			<div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
				<?php if ( '' !== $logo ) : ?>
					<span style="display:inline-flex;align-items:center;justify-content:center;background:transparent;padding:0;"><img src="<?php echo esc_url( $logo ); ?>" width="34" height="24" alt="AD Universe" style="display:block;object-fit:contain;"></span>
				<?php endif; ?>
				<span class="ad-amc-tag" style="background:#b55132;color:#fff;margin:0;"><?php esc_html_e( 'PLATFORM OWNER CONSOLE · PRIVATE', 'ad-universe-core' ); ?></span>
			</div>

			<div id="adOwnerSignInPane">
				<h2 style="margin:0 0 6px;"><?php esc_html_e( 'Owner Platform Sign-In', 'ad-universe-core' ); ?></h2>
				<p class="service-sub" style="margin:0 0 18px;"><?php esc_html_e( 'Dedicated access for SaaS Platform Owner. Manage client subscriptions, trial conversions, custom plans & platform leads.', 'ad-universe-core' ); ?></p>

				<form id="adOwnerDedicatedLoginForm" onsubmit="return ADUniverseUI.handleAuthSubmit(event, 'owner', this)">
					<div class="clean-form-row">
						<label class="clean-form-label" for="adOwnerEmailOrUser"><?php esc_html_e( 'Owner Email or User ID *', 'ad-universe-core' ); ?></label>
						<input type="text" class="clean-input" id="adOwnerEmailOrUser" name="identifier" placeholder="<?php esc_attr_e( 'Enter owner email or username', 'ad-universe-core' ); ?>" required autocomplete="username">
					</div>
					<div class="clean-form-row">
						<label class="clean-form-label" for="adOwnerPassInput"><?php esc_html_e( 'Owner Password *', 'ad-universe-core' ); ?></label>
						<input type="password" class="clean-input" id="adOwnerPassInput" name="password" placeholder="<?php esc_attr_e( 'Enter owner password', 'ad-universe-core' ); ?>" required autocomplete="current-password">
					</div>
					<button type="submit" class="detail-buy-button" style="width:100%;">
						<?php esc_html_e( 'Sign In to Owner Platform', 'ad-universe-core' ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
					</button>
				</form>

				<div style="margin-top:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;font-size:12.5px;">
					<button type="button" class="cat-chip" onclick="ADUniverseUI.toggleOwnerForgot(true)"><?php esc_html_e( 'Forgot / Reset Owner Password?', 'ad-universe-core' ); ?></button>
					<button type="button" class="cat-chip active" onclick="ADUniverseUI.toggleGenericOtpPanel('adOwnerLoginOtpBox','login')"><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> <?php esc_html_e( 'Sign In via Email OTP', 'ad-universe-core' ); ?></button>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:var(--ad-muted);">&larr; <?php esc_html_e( 'Return to Website', 'ad-universe-core' ); ?></a>
				</div>
				<div id="adOwnerLoginOtpBox" data-otp-role="platform" hidden style="margin-top:12px;padding:12px;border:1px solid var(--ad-border);border-radius:10px;background:var(--ad-surface-alt,#f8f5f1);">
					<form onsubmit="return ADUniverseUI.requestPortalOtp(event, this, 'adOwnerLoginOtpBox')">
						<label class="clean-form-label" for="adOwnerOtpLoginIdent"><?php esc_html_e( 'Owner Email or User ID *', 'ad-universe-core' ); ?></label>
						<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px;">
							<input type="text" class="clean-input" id="adOwnerOtpLoginIdent" name="identifier" placeholder="<?php esc_attr_e( 'Registered Owner Email / ID', 'ad-universe-core' ); ?>" style="flex:1;min-width:175px;" required>
							<button type="submit" class="cat-chip active"><?php esc_html_e( 'Send Login OTP', 'ad-universe-core' ); ?></button>
						</div>
					</form>
					<form style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;" onsubmit="return ADUniverseUI.submitPortalOtp(event, this, 'adOwnerLoginOtpBox')">
						<input type="text" class="clean-input" name="otp" maxlength="6" inputmode="numeric" placeholder="<?php esc_attr_e( '6-Digit Email OTP', 'ad-universe-core' ); ?>" style="flex:1;min-width:150px;" required>
						<button type="submit" class="detail-buy-button compact-pill" data-otp-submit-btn><?php esc_html_e( 'Verify & Sign In', 'ad-universe-core' ); ?></button>
					</form>
				</div>
			</div>

			<div id="adOwnerForgotCard" hidden>
				<h2 style="margin:0 0 6px;"><?php esc_html_e( 'Reset Owner Password', 'ad-universe-core' ); ?></h2>
				<p class="service-sub" style="margin:0 0 14px;"><?php esc_html_e( 'Request a 6-digit Email OTP on your registered Owner email, or verify using your one-time Recovery Key / WordPress Administrator session.', 'ad-universe-core' ); ?></p>

				<div style="padding:12px;border:1px solid var(--ad-border);border-radius:10px;background:var(--ad-surface-alt,#f8f5f1);margin-bottom:14px;">
					<label class="clean-form-label" for="adOwnerOtpReqEmail"><?php esc_html_e( 'Step 1 (Email Method): Send 6-Digit Reset OTP', 'ad-universe-core' ); ?></label>
					<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;">
						<input type="email" class="clean-input" id="adOwnerOtpReqEmail" placeholder="<?php esc_attr_e( 'Registered Owner Email', 'ad-universe-core' ); ?>" style="flex:1;min-width:190px;">
						<button type="button" class="cat-chip active" onclick="ADUniverseUI.sendOwnerResetOtp()"><?php esc_html_e( 'Send OTP', 'ad-universe-core' ); ?></button>
					</div>
				</div>

				<form id="adOwnerForgotResetForm" onsubmit="return ADUniverseUI.handleOwnerPasswordReset(event, this)">
					<div class="clean-form-row">
						<label class="clean-form-label" for="adOwnerResetModeSel"><?php esc_html_e( 'Verification Method *', 'ad-universe-core' ); ?></label>
						<select name="reset_mode" id="adOwnerResetModeSel" class="clean-input" onchange="ADUniverseUI.toggleOwnerResetMode(this.value)">
							<option value="email_otp"><?php esc_html_e( '6-Digit Email OTP', 'ad-universe-core' ); ?></option>
							<option value="recovery_admin"><?php esc_html_e( 'Recovery Key / WP Administrator Check', 'ad-universe-core' ); ?></option>
						</select>
					</div>
					<div class="clean-form-row">
						<label class="clean-form-label" for="adOwnerResetIdent"><?php esc_html_e( 'Owner Email or User ID *', 'ad-universe-core' ); ?></label>
						<input type="text" class="clean-input" id="adOwnerResetIdent" name="identifier" placeholder="<?php esc_attr_e( 'Registered owner email or username', 'ad-universe-core' ); ?>" required>
					</div>
					<div class="clean-form-row" id="adOwnerOtpInputRow">
						<label class="clean-form-label" for="adOwnerResetOtpVal"><?php esc_html_e( '6-Digit Email OTP *', 'ad-universe-core' ); ?></label>
						<input type="text" class="clean-input" id="adOwnerResetOtpVal" name="otp" placeholder="<?php esc_attr_e( 'Enter 6-digit OTP', 'ad-universe-core' ); ?>" maxlength="6">
					</div>
					<div class="clean-form-row" id="adOwnerRecKeyInputRow" hidden>
						<?php if ( $is_wp_adm ) : ?>
							<div style="padding:8px 10px;border-radius:8px;background:rgba(22,163,74,0.1);color:#15803d;font-size:12px;margin-bottom:8px;">
								<?php esc_html_e( 'WordPress Administrator session active — authorized to reset Owner password directly.', 'ad-universe-core' ); ?>
							</div>
						<?php endif; ?>
						<label class="clean-form-label" for="adOwnerResetRecKeyVal"><?php esc_html_e( 'Owner Recovery Key (Required unless signed in as WP Admin)', 'ad-universe-core' ); ?></label>
						<input type="text" class="clean-input" id="adOwnerResetRecKeyVal" name="recovery_key" placeholder="ADRK-...">
					</div>
					<div class="clean-form-row">
						<label class="clean-form-label" for="adOwnerResetNewPass"><?php esc_html_e( 'New Password (Min 8 Chars) *', 'ad-universe-core' ); ?></label>
						<input type="password" class="clean-input" id="adOwnerResetNewPass" name="new_password" placeholder="<?php esc_attr_e( 'Enter strong new password', 'ad-universe-core' ); ?>" required minlength="8" autocomplete="new-password">
					</div>
					<div class="clean-form-row">
						<label class="clean-form-label" for="adOwnerResetNewPass2"><?php esc_html_e( 'Confirm New Password *', 'ad-universe-core' ); ?></label>
						<input type="password" class="clean-input" id="adOwnerResetNewPass2" name="confirm_password" placeholder="<?php esc_attr_e( 'Re-enter new password', 'ad-universe-core' ); ?>" required minlength="8" autocomplete="new-password">
					</div>
					<button type="submit" class="detail-buy-button" style="width:100%;">
						<?php esc_html_e( 'Reset Owner Password', 'ad-universe-core' ); ?> <i class="fa-solid fa-key" aria-hidden="true"></i>
					</button>
				</form>

				<div style="margin-top:12px;">
					<button type="button" class="cat-chip" onclick="ADUniverseUI.toggleOwnerForgot(false)">&larr; <?php esc_html_e( 'Back to Owner Sign-In', 'ad-universe-core' ); ?></button>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Handle one-time First-Time Owner Setup (locks forever after creation).
	 */
	public static function handle_owner_first_setup(): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security session expired. Refresh page.', 'ad-universe-core' ) ), 403 );
			return;
		}
		if ( AD_Universe_Security::has_configured_owner() ) {
			AD_Universe_Security::log_audit( 'OWNER_SETUP_BLOCKED', array( 'reason' => 'already_bootstrapped' ), 1, 'warn' );
			wp_send_json_error( array( 'message' => __( 'First-Time Owner Setup is already locked because an Owner account exists.', 'ad-universe-core' ) ), 403 );
			return;
		}
		$name  = sanitize_text_field( wp_unslash( (string) ( $_POST['owner_name'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email = sanitize_email( wp_unslash( (string) ( $_POST['owner_email'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$uname = sanitize_user( wp_unslash( (string) ( $_POST['owner_username'] ?? '' ) ), true ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$pass  = (string) ( $_POST['password'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$pass2 = (string) ( $_POST['confirm_password'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( mb_strlen( $name ) < 2 || ! is_email( $email ) || strlen( $uname ) < 3 ) {
			wp_send_json_error( array( 'message' => __( 'Owner Name, valid Email, and User ID (min 3 chars) are required.', 'ad-universe-core' ) ), 422 );
			return;
		}
		if ( strlen( $pass ) < 8 || ! hash_equals( $pass, $pass2 ) ) {
			wp_send_json_error( array( 'message' => __( 'Password must be at least 8 characters and match confirmation.', 'ad-universe-core' ) ), 422 );
			return;
		}

		$uid         = 0;
		$by_login    = function_exists( 'get_user_by' ) ? get_user_by( 'login', $uname ) : null;
		$by_email    = function_exists( 'get_user_by' ) ? get_user_by( 'email', $email ) : null;
		$cur_wp_uid  = function_exists( 'get_current_user_id' ) ? get_current_user_id() : 0;
		$is_wp_admin = function_exists( 'is_user_logged_in' ) && is_user_logged_in() && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );

		if ( $by_login || $by_email ) {
			$matched_id = (int) ( $by_login ? $by_login->ID : $by_email->ID );
			// Only allow linking an already-existing account if the requester is currently logged in as that exact WP Administrator!
			if ( ! $is_wp_admin || $matched_id !== $cur_wp_uid ) {
				wp_send_json_error( array( 'message' => __( 'Username or Email already exists. Use a dedicated Owner Email and User ID.', 'ad-universe-core' ) ), 409 );
				return;
			}
			$uid = $matched_id;
			if ( function_exists( 'wp_set_password' ) ) {
				wp_set_password( $pass, $uid );
			}
			if ( function_exists( 'wp_update_user' ) ) {
				wp_update_user( array( 'ID' => $uid, 'display_name' => $name, 'user_email' => $email ) );
			}
			update_user_meta( $uid, '_ad_wp_super_admin', '1' );
		} else {
			$created = wp_insert_user(
				array(
					'user_login'   => $uname,
					'user_email'   => $email,
					'user_pass'    => $pass,
					'display_name' => $name,
					'role'         => 'administrator',
				)
			);
			if ( is_wp_error( $created ) ) {
				wp_send_json_error( array( 'message' => $created->get_error_message() ), 422 );
				return;
			}
			$uid = (int) $created;
			update_user_meta( $uid, '_ad_portal_only', '1' );
		}

		if ( $uid <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Could not create Owner user account.', 'ad-universe-core' ) ), 500 );
			return;
		}

		update_user_meta( $uid, '_ad_owner_verified', '1' );
		update_user_meta( $uid, '_ad_user_active', '1' );
		update_user_meta( $uid, '_ad_company_id', 1 );
		if ( function_exists( 'update_option' ) ) {
			update_option( 'ad_owner_bootstrapped', '1', 'no' );
			update_option( 'ad_owner_primary_uid', (string) $uid, 'no' );
		}

		$rec_key  = 'ADRK-' . strtoupper( bin2hex( random_bytes( 8 ) ) );
		$rec_hash = function_exists( 'wp_hash_password' ) ? wp_hash_password( $rec_key ) : password_hash( $rec_key, PASSWORD_DEFAULT );
		if ( function_exists( 'update_option' ) ) {
			update_option( 'ad_owner_recovery_hash', $rec_hash, 'no' );
		}

		$secret = AD_Universe_Security::get_owner_gate_secret();
		if ( function_exists( 'wp_set_current_user' ) ) {
			wp_set_current_user( $uid );
		}
		if ( function_exists( 'wp_set_auth_cookie' ) && ! headers_sent() ) {
			wp_set_auth_cookie( $uid, true );
		}
		if ( '' !== $secret && ! headers_sent() ) {
			setcookie(
				'ad_owner_gate',
				$secret,
				array(
					'expires'  => time() + 43200,
					'path'     => '/',
					'secure'   => function_exists( 'is_ssl' ) && is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}
		$_COOKIE['ad_owner_gate'] = $secret;

		AD_Universe_Security::log_audit( 'OWNER_FIRST_SETUP_COMPLETE', array( 'uid' => $uid, 'username' => $uname, 'email' => $email ), 1, 'info' );
		wp_send_json_success(
			array(
				'recovery_key' => $rec_key,
				'username'     => $uname,
				'redirect'     => add_query_arg( 'ad_portal', 'owner', home_url( '/' ) ),
				'message'      => __( 'Owner account created and setup locked cleanly!', 'ad-universe-core' ),
			),
			200
		);
	}

	/**
	 * Send cryptographically random 6-digit OTP to registered Owner email (non-enumerating + rate-limited).
	 */
	public static function handle_owner_forgot_request(): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'ad-universe-core' ) ), 403 );
			return;
		}
		$ip_hash  = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
		$rate_key = 'ad_own_rst_ip_' . $ip_hash;
		$cnt      = (int) ( function_exists( 'get_transient' ) ? get_transient( $rate_key ) : 0 );
		if ( $cnt >= 5 ) {
			wp_send_json_error( array( 'message' => __( 'Too many reset requests. Try again after 10 minutes.', 'ad-universe-core' ) ), 429 );
			return;
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( $rate_key, $cnt + 1, 600 );
		}

		$email = sanitize_email( wp_unslash( (string) ( $_POST['email'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid email address.', 'ad-universe-core' ) ), 422 );
			return;
		}

		$matched_owner = null;
		foreach ( AD_Universe_Security::get_verified_owners() as $ow ) {
			if ( 0 === strcasecmp( trim( (string) ( $ow->user_email ?? '' ) ), $email ) ) {
				$matched_owner = $ow;
				break;
			}
		}

		if ( $matched_owner && function_exists( 'set_transient' ) ) {
			$otp = str_pad( (string) random_int( 100000, 999999 ), 6, '0', STR_PAD_LEFT );
			set_transient(
				'ad_owner_reset_otp',
				array(
					'uid'      => (int) $matched_owner->ID,
					'email'    => strtolower( $email ),
					'hash'     => password_hash( $otp, PASSWORD_DEFAULT ),
					'expires'  => time() + 900,
					'attempts' => 0,
				),
				900
			);
			$subj = __( 'AD Universe Platform Owner — Password Reset OTP', 'ad-universe-core' );
			$msg  = sprintf(
				/* translators: 1: 6-digit OTP */
				__( "Your one-time verification code to reset your Platform Owner password is: %1\$s\n\nThis code expires in 15 minutes.", 'ad-universe-core' ),
				$otp
			);
			if ( class_exists( 'AD_Universe_Comm_Gateway' ) ) {
				AD_Universe_Comm_Gateway::send_company_email( 1, (string) $matched_owner->user_email, $subj, nl2br( esc_html( $msg ) ) );
			} elseif ( function_exists( 'wp_mail' ) ) {
				wp_mail( (string) $matched_owner->user_email, $subj, $msg );
			}
			AD_Universe_Security::log_audit( 'OWNER_RESET_OTP_SENT', array( 'uid' => (int) $matched_owner->ID ), 1, 'info' );
		}

		wp_send_json_success(
			array(
				'message' => __( 'If this email matches the registered Platform Owner account, a 6-digit OTP has been sent (valid 15 minutes).', 'ad-universe-core' ),
			),
			200
		);
	}

	/**
	 * Reset Owner password cleanly using Email OTP OR Recovery Key / WordPress Administrator session.
	 */
	public static function handle_owner_forgot_reset(): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'ad-universe-core' ) ), 403 );
			return;
		}
		if ( ! AD_Universe_Security::has_configured_owner() ) {
			wp_send_json_error( array( 'message' => __( 'No Owner account configured yet. Complete First-Time Setup.', 'ad-universe-core' ) ), 404 );
			return;
		}
		$ip_hash  = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
		$rate_key = 'ad_own_rst_try_' . $ip_hash;
		$tries    = (int) ( function_exists( 'get_transient' ) ? get_transient( $rate_key ) : 0 );
		if ( $tries >= 8 ) {
			wp_send_json_error( array( 'message' => __( 'Too many verification attempts. Please wait 10 minutes.', 'ad-universe-core' ) ), 429 );
			return;
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( $rate_key, $tries + 1, 600 );
		}

		$mode   = sanitize_key( (string) ( $_POST['reset_mode'] ?? 'email_otp' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ident  = sanitize_text_field( wp_unslash( (string) ( $_POST['identifier'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$otp    = preg_replace( '/\D+/', '', (string) ( $_POST['otp'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$rec    = trim( sanitize_text_field( wp_unslash( (string) ( $_POST['recovery_key'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$pass   = (string) ( $_POST['new_password'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$pass2  = (string) ( $_POST['confirm_password'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( '' === $ident || strlen( $pass ) < 8 || ! hash_equals( $pass, $pass2 ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter Owner Email/User ID and matching new password (min 8 chars).', 'ad-universe-core' ) ), 422 );
			return;
		}

		$target_owner = null;
		foreach ( AD_Universe_Security::get_verified_owners() as $ow ) {
			if ( 0 === strcasecmp( (string) ( $ow->user_email ?? '' ), $ident ) || 0 === strcasecmp( (string) ( $ow->user_login ?? '' ), $ident ) ) {
				$target_owner = $ow;
				break;
			}
		}
		if ( ! $target_owner ) {
			AD_Universe_Security::log_audit( 'OWNER_RESET_UNKNOWN_TARGET', array( 'ident' => $ident ), 1, 'warn' );
			wp_send_json_error( array( 'message' => __( 'Invalid verification details or Owner account not matched.', 'ad-universe-core' ) ), 403 );
			return;
		}
		$owner_uid = (int) $target_owner->ID;

		if ( 'recovery_admin' === $mode ) {
			$is_wp_admin = function_exists( 'is_user_logged_in' ) && is_user_logged_in() && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
			$rec_hash    = function_exists( 'get_option' ) ? (string) get_option( 'ad_owner_recovery_hash', '' ) : '';
			$rec_ok      = '' !== $rec && '' !== $rec_hash && (
				function_exists( 'wp_check_password' )
					? wp_check_password( $rec, $rec_hash )
					: password_verify( $rec, $rec_hash )
			);
			$gate_ok = '' !== $rec && AD_Universe_Security::verify_owner_gate_token( $rec );

			if ( ! $is_wp_admin && ! $rec_ok && ! $gate_ok ) {
				AD_Universe_Security::log_audit( 'OWNER_RESET_RECOVERY_DENIED', array( 'uid' => $owner_uid ), 1, 'error' );
				wp_send_json_error( array( 'message' => __( 'Invalid Recovery Key. Sign in to WordPress Admin or enter your valid ADRK recovery key.', 'ad-universe-core' ) ), 403 );
				return;
			}
			if ( $rec_ok && function_exists( 'update_option' ) ) {
				// Consume single-use recovery key immediately so replaying it fails.
				update_option( 'ad_owner_recovery_hash', '', 'no' );
			}
		} else {
			$rec_data = function_exists( 'get_transient' ) ? get_transient( 'ad_owner_reset_otp' ) : false;
			if ( ! is_array( $rec_data ) || time() > (int) ( $rec_data['expires'] ?? 0 ) || (int) ( $rec_data['uid'] ?? 0 ) !== $owner_uid ) {
				wp_send_json_error( array( 'message' => __( 'Reset OTP expired or not requested for this Owner account.', 'ad-universe-core' ) ), 403 );
				return;
			}
			$attempts = (int) ( $rec_data['attempts'] ?? 0 );
			if ( $attempts >= 5 ) {
				if ( function_exists( 'delete_transient' ) ) {
					delete_transient( 'ad_owner_reset_otp' );
				}
				wp_send_json_error( array( 'message' => __( 'Maximum OTP attempts exceeded. Request a new OTP.', 'ad-universe-core' ) ), 429 );
				return;
			}
			if ( strlen( $otp ) !== 6 || ! password_verify( $otp, (string) ( $rec_data['hash'] ?? '' ) ) ) {
				$rec_data['attempts'] = $attempts + 1;
				if ( function_exists( 'set_transient' ) ) {
					set_transient( 'ad_owner_reset_otp', $rec_data, max( 60, (int) $rec_data['expires'] - time() ) );
				}
				AD_Universe_Security::log_audit( 'OWNER_RESET_OTP_MISMATCH', array( 'uid' => $owner_uid, 'attempts' => $rec_data['attempts'] ), 1, 'warn' );
				wp_send_json_error( array( 'message' => __( 'Invalid 6-digit Email OTP.', 'ad-universe-core' ) ), 403 );
				return;
			}
			if ( function_exists( 'delete_transient' ) ) {
				delete_transient( 'ad_owner_reset_otp' );
			}
		}

		if ( function_exists( 'wp_set_password' ) ) {
			wp_set_password( $pass, $owner_uid );
		}
		AD_Universe_Security::log_audit( 'OWNER_PASSWORD_RESET_OK', array( 'uid' => $owner_uid, 'mode' => $mode ), 1, 'warn' );
		wp_send_json_success(
			array(
				'message' => __( 'Owner password updated! You can now sign in with your new password.', 'ad-universe-core' ),
			),
			200
		);
	}

	/**
	 * Public 14-day Free Trial Company Signup (from /?ad_page=register).
	 */
	public static function handle_public_trial_signup(): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh.', 'ad-universe-core' ) ), 403 );
			return;
		}
		global $wpdb;
		$p        = $wpdb->prefix;
		$comp     = sanitize_text_field( wp_unslash( (string) ( $_POST['company_name'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email    = sanitize_email( wp_unslash( (string) ( $_POST['email'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$phone    = preg_replace( '/\D+/', '', (string) ( $_POST['phone'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$country  = sanitize_text_field( wp_unslash( (string) ( $_POST['country'] ?? 'India' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$reseller = strtoupper( sanitize_text_field( wp_unslash( (string) ( $_POST['reseller_code'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$plan     = sanitize_key( (string) ( $_POST['package_tier'] ?? 'silver' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$pass     = (string) ( $_POST['password'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( mb_strlen( $comp ) < 2 || ! is_email( $email ) || strlen( $phone ) < 10 || strlen( $pass ) < 8 ) {
			wp_send_json_error( array( 'message' => __( 'Company name, valid email, 10-digit phone, and 8+ char password are required.', 'ad-universe-core' ) ), 422 );
			return;
		}
		$email_clash = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}ad_companies WHERE LOWER(owner_email) = LOWER(%s) LIMIT 1", $email ) );
		if ( $email_clash > 0 ) {
			wp_send_json_error( array( 'message' => __( 'A company workspace with this email is already registered.', 'ad-universe-core' ) ), 409 );
			return;
		}
		if ( function_exists( 'email_exists' ) && email_exists( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'This email address is already registered. Sign in or use another email.', 'ad-universe-core' ) ), 409 );
			return;
		}
		if ( ! in_array( $plan, array( 'silver', 'gold', 'premier' ), true ) ) {
			$plan = 'silver';
		}

		$code     = 'CO-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
		$base_slug = sanitize_title( $comp ) ?: 'workspace';
		$cslug    = $base_slug . '-' . strtolower( substr( $code, -4 ) );
		// Auto-activate ALL features for 14-day Free Trial workspaces.
		$features = AD_Universe_Security::get_package_default_features( 'premier' );
		$now      = gmdate( 'Y-m-d H:i:s' );
		$until    = gmdate( 'Y-m-d H:i:s', strtotime( '+14 days' ) );

		$ins = $wpdb->insert(
			"{$p}ad_companies",
			array(
				'company_code'     => $code,
				'company_slug'     => $cslug,
				'name'             => $comp,
				'owner_email'      => $email,
				'phone'            => $phone,
				'country'          => $country,
				'reseller_code'    => $reseller ?: null,
				'package_tier'     => 'premier',
				'features_json'    => wp_json_encode( $features ),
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
			wp_send_json_error( array( 'message' => __( 'Could not provision trial workspace. Please try again.', 'ad-universe-core' ) ), 500 );
			return;
		}
		$hq_branch = AD_Universe_Security::ensure_company_hq_branch(
			$new_cid,
			array(
				'name'        => $comp,
				'phone'       => $phone,
				'owner_email' => $email,
			)
		);

		$uname = sanitize_user( strtolower( preg_replace( '/[^a-z0-9]/i', '', $comp ) ) . wp_rand( 100, 999 ), true );
		$uid   = wp_insert_user(
			array(
				'user_login'   => $uname,
				'user_email'   => $email,
				'user_pass'    => $pass,
				'display_name' => $comp . ' Admin',
				'role'         => 'ad_crm',
			)
		);
		if ( ! is_wp_error( $uid ) ) {
			update_user_meta( (int) $uid, '_ad_company_id', $new_cid );
			update_user_meta( (int) $uid, '_ad_is_company_admin', '1' );
			update_user_meta( (int) $uid, '_ad_user_active', '1' );
			update_user_meta( (int) $uid, '_ad_branch_id', (string) ( (int) ( $hq_branch['id'] ?? 0 ) ) );
			update_user_meta( (int) $uid, '_ad_active_branch_id', '0' );
		}
		if ( $new_cid > 0 ) {
			$mgr_perms = array(
				'complaints' => array( 'view' => true, 'create' => true, 'edit' => true, 'assign' => true ),
				'customers'  => array( 'view' => true, 'create' => true, 'edit' => true, 'export' => false ),
				'billing'    => array( 'view' => true, 'create' => true, 'edit' => false, 'export' => false ),
				'amc'        => array( 'view' => true, 'create' => true, 'edit' => true ),
				'inventory'  => array( 'view' => true, 'create' => false, 'edit' => true ),
			);
			$wpdb->insert(
				"{$p}ad_custom_roles",
				array(
					'company_id'       => $new_cid,
					'role_key'         => 'branch-manager',
					'role_name'        => 'Branch Manager',
					'description'      => 'Full service desk, customer 360 & invoice creation (no CSV export)',
					'permissions_json' => wp_json_encode( $mgr_perms ),
					'is_active'        => 1,
					'created_at'       => $now,
					'updated_at'       => $now,
				)
			);
			$wpdb->insert(
				"{$p}ad_owner_leads",
				array(
					'lead_code'        => 'OWNL-' . strtoupper( bin2hex( random_bytes( 3 ) ) ),
					'company_name'     => $comp,
					'contact_name'     => $comp . ' Admin',
					'mobile'           => $phone,
					'email'            => $email,
					'city'             => $country,
					'source'           => 'Website Trial Signup',
					'interested_plan'  => ucfirst( $plan ),
					'stage'            => 'Trial Activated',
					'trial_company_id' => $new_cid,
					'notes'            => 'Auto-activated 14-day all-feature free trial.',
					'created_at'       => $now,
				)
			);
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
		AD_Universe_Security::log_audit( 'TRIAL_SIGNUP_ACTIVATED', array( 'company_code' => $code, 'slug' => $cslug, 'requested_plan' => $plan ), $new_cid, 'info' );

		wp_send_json_success(
			array(
				'company_code' => $code,
				'company_slug' => $cslug,
				'portal_url'   => home_url( '/' . $cslug . '/admin' ),
				'username'     => is_wp_error( $uid ) ? $email : $uname,
				'valid_until'  => $until,
				'message'      => "14-Day All-Features Free Trial {$code} ready! URL: /{$cslug}/admin · Login: " . ( is_wp_error( $uid ) ? $email : $uname ),
			),
			200
		);
	}

	/**
	 * Public Reseller Partner KYC Application (from /?ad_page=register&type=reseller).
	 */
	public static function handle_public_reseller_signup(): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'ad-universe-core' ) ), 403 );
			return;
		}
		global $wpdb;
		$name   = sanitize_text_field( wp_unslash( (string) ( $_POST['full_name'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$comp   = sanitize_text_field( wp_unslash( (string) ( $_POST['company_name'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$email  = sanitize_email( wp_unslash( (string) ( $_POST['email'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$mobile = preg_replace( '/\D+/', '', (string) ( $_POST['mobile'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$pan    = strtoupper( sanitize_text_field( wp_unslash( (string) ( $_POST['pan_gstin'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$bank   = sanitize_text_field( wp_unslash( (string) ( $_POST['bank_name'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$acct   = sanitize_text_field( wp_unslash( (string) ( $_POST['account_no'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ifsc   = strtoupper( sanitize_text_field( wp_unslash( (string) ( $_POST['ifsc_code'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( mb_strlen( $name ) < 2 || ! is_email( $email ) || strlen( $mobile ) < 10 ) {
			wp_send_json_error( array( 'message' => __( 'Full name, email, and 10-digit mobile are required.', 'ad-universe-core' ) ), 422 );
			return;
		}
		$rcode = 'RES-' . strtoupper( bin2hex( random_bytes( 3 ) ) );
		$wpdb->insert(
			"{$wpdb->prefix}ad_resellers",
			array(
				'reseller_code'  => $rcode,
				'full_name'      => $name,
				'company_name'   => $comp ?: $name,
				'email'          => $email,
				'mobile'         => $mobile,
				'pan_gstin'      => $pan,
				'bank_name'      => $bank,
				'account_no'     => $acct,
				'ifsc_code'      => $ifsc,
				'commission_pct' => 15.00,
				'status'         => 'Pending',
				'created_at'     => current_time( 'mysql' ),
			)
		);
		wp_send_json_success(
			array(
				'reseller_code' => $rcode,
				'message'       => "Reseller KYC submitted! Reference: {$rcode}. Owner approval will activate your partner code.",
			),
			200
		);
	}

	/**
	 * Public Webshop Order Capture (COD / Razorpay / Coupon + Live Order Tracking).
	 */
	public static function handle_public_web_order(): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'ad-universe-core' ) ), 403 );
			return;
		}
		global $wpdb;
		$cname  = sanitize_text_field( wp_unslash( (string) ( $_POST['customer_name'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$mobile = preg_replace( '/\D+/', '', (string) ( $_POST['mobile'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$addr   = sanitize_textarea_field( wp_unslash( (string) ( $_POST['address'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$items  = sanitize_textarea_field( wp_unslash( (string) ( $_POST['items_json'] ?? '[]' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$coupon = strtoupper( sanitize_text_field( wp_unslash( (string) ( $_POST['coupon_code'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$pmode  = sanitize_text_field( wp_unslash( (string) ( $_POST['payment_mode'] ?? 'COD' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$total  = max( 0.0, (float) ( $_POST['grand_total'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$disc   = ( 'AD10' === $coupon ) ? round( $total * 0.10, 2 ) : 0.0;
		$final  = max( 0.0, round( $total - $disc, 2 ) );

		if ( mb_strlen( $cname ) < 2 || strlen( $mobile ) < 10 || $final <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Valid name, 10-digit mobile, and cart items required.', 'ad-universe-core' ) ), 422 );
			return;
		}
		$ono = 'ORD-' . gmdate( 'Ymd' ) . '-' . strtoupper( bin2hex( random_bytes( 2 ) ) );
		$wpdb->insert(
			"{$wpdb->prefix}ad_web_orders",
			array(
				'company_id'      => 1,
				'order_no'        => $ono,
				'customer_name'   => $cname,
				'mobile'          => $mobile,
				'address'         => $addr ?: 'Vadodara',
				'items_json'      => $items,
				'coupon_code'     => $coupon ?: null,
				'discount_amount' => $disc,
				'shipping_amount' => 0.00,
				'grand_total'     => $final,
				'payment_mode'    => $pmode,
				'order_status'    => 'Pending',
				'created_at'      => current_time( 'mysql' ),
			)
		);
		wp_send_json_success(
			array(
				'order_no' => $ono,
				'total'    => $final,
				'message'  => "Webshop Order {$ono} placed via {$pmode} (Total: ₹{$final}).",
			),
			200
		);
	}

	/**
	 * Resolve active WP account for Universal Portal Forgot Password & Login OTP flows.
	 *
	 * @return array{uid:int,company_id:int,email:string,name:string,wp_user:object,role:string}|null
	 */
	private static function find_portal_account_for_otp( string $identifier, string $role = 'staff', string $company_code = '' ): ?array {
		$ident = trim( sanitize_text_field( $identifier ) );
		$role  = sanitize_key( $role ) ?: 'staff';
		if ( 'software' === $role ) {
			$role = 'billing';
		} elseif ( 'owner' === $role || 'owner-portal' === $role ) {
			$role = 'platform';
		}
		if ( '' === $ident ) {
			return null;
		}

		if ( 'platform' === $role ) {
			foreach ( AD_Universe_Security::get_verified_owners() as $ow ) {
				if ( 0 === strcasecmp( trim( (string) ( $ow->user_email ?? '' ) ), $ident ) || 0 === strcasecmp( trim( (string) ( $ow->user_login ?? '' ) ), $ident ) ) {
					$oem = sanitize_email( (string) ( $ow->user_email ?? '' ) );
					if ( '' === $oem || ! is_email( $oem ) ) {
						return null;
					}
					return array(
						'uid'        => (int) $ow->ID,
						'company_id' => 1,
						'email'      => $oem,
						'name'       => (string) ( $ow->display_name ?: $ow->user_login ),
						'wp_user'    => $ow,
						'role'       => 'platform',
					);
				}
			}
			return null;
		}

		if ( 'customer' === $role ) {
			$cust = self::find_customer_account_for_reset( $ident, $company_code );
			if ( ! $cust ) {
				return null;
			}
			$uobj = function_exists( 'get_user_by' ) ? get_user_by( 'id', (int) $cust['uid'] ) : null;
			if ( ! $uobj || '' === (string) ( $cust['email'] ?? '' ) ) {
				return null;
			}
			$cust['wp_user'] = $uobj;
			$cust['role']    = 'customer';
			return $cust;
		}

		$target_cid = 0;
		$slug_comp  = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
		if ( '' !== trim( $company_code ) ) {
			$target_cid = AD_Universe_Security::resolve_company_id_from_code( $company_code );
			if ( $target_cid <= 0 ) {
				return null;
			}
		} elseif ( is_array( $slug_comp ) && ! empty( $slug_comp['id'] ) ) {
			$target_cid = (int) $slug_comp['id'];
		}

		$u = null;
		if ( function_exists( 'get_user_by' ) ) {
			$u = is_email( $ident ) ? get_user_by( 'email', $ident ) : get_user_by( 'login', $ident );
		}
		if ( ( ! $u || empty( $u->ID ) ) && preg_match( '/^\+?[0-9]{10,13}$/', preg_replace( '/\s+/', '', $ident ) ) ) {
			$digits = preg_replace( '/\D+/', '', $ident );
			$tail10 = strlen( $digits ) >= 10 ? substr( $digits, -10 ) : $digits;
			global $wpdb;
			if ( isset( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
				$p      = $wpdb->prefix ?? 'wp_';
				$t_uid  = $target_cid > 0
					? (int) $wpdb->get_var( $wpdb->prepare( "SELECT wp_user_id FROM {$p}ad_technicians WHERE company_id = %d AND mobile LIKE %s AND wp_user_id > 0 ORDER BY id DESC LIMIT 1", $target_cid, '%' . $tail10 ) )
					: (int) $wpdb->get_var( $wpdb->prepare( "SELECT wp_user_id FROM {$p}ad_technicians WHERE mobile LIKE %s AND wp_user_id > 0 ORDER BY id DESC LIMIT 1", '%' . $tail10 ) );
				if ( $t_uid > 0 && function_exists( 'get_user_by' ) ) {
					$u = get_user_by( 'id', $t_uid );
				}
			}
			if ( ( ! $u || empty( $u->ID ) ) && function_exists( 'get_users' ) ) {
				$candidates = get_users( $target_cid > 0 ? array( 'meta_key' => '_ad_company_id', 'meta_value' => (string) $target_cid ) : array() );
				foreach ( $candidates as $cand ) {
					$cmob = preg_replace( '/\D+/', '', (string) get_user_meta( (int) $cand->ID, '_ad_mobile', true ) );
					if ( '' !== $cmob && substr( $cmob, -10 ) === $tail10 ) {
						$u = $cand;
						break;
					}
				}
			}
		}

		if ( ! $u || empty( $u->ID ) ) {
			return null;
		}
		$uid  = (int) $u->ID;
		$ucid = (int) get_user_meta( $uid, '_ad_company_id', true );
		if ( $ucid <= 0 ) {
			$ucid = 1;
		}
		if ( $target_cid > 0 && $ucid !== $target_cid ) {
			return null;
		}
		if ( ! AD_Universe_Security::is_user_active_in_company( $uid, $ucid ) ) {
			return null;
		}
		if ( AD_Universe_Security::is_verified_owner_user( $uid ) ) {
			return null; // Platform Owner resets/logins stay strictly on /owner-portal.
		}

		$roles    = ! empty( $u->roles ) && is_array( $u->roles ) ? $u->roles : array();
		$is_staff = ( method_exists( $u, 'has_cap' ) && ( $u->has_cap( 'manage_options' ) || $u->has_cap( 'manage_woocommerce' ) ) )
			|| '1' === (string) get_user_meta( $uid, '_ad_is_company_admin', true )
			|| ! empty( array_intersect( $roles, array( 'shop_manager', 'ad_crm', 'ad_billing', 'ad_technician' ) ) );
		if ( ! $is_staff ) {
			return null;
		}

		$email = sanitize_email( (string) ( $u->user_email ?? '' ) );
		if ( '' === $email || ! is_email( $email ) ) {
			return null;
		}

		return array(
			'uid'        => $uid,
			'company_id' => $ucid,
			'email'      => $email,
			'name'       => (string) ( $u->display_name ?: $u->user_login ),
			'wp_user'    => $u,
			'role'       => $role,
		);
	}

	/**
	 * Issue 6-digit Email OTP for Universal Portal Forgot Password or Email Login OTP.
	 */
	private static function dispatch_portal_otp( string $purpose ): void {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh.', 'ad-universe-core' ) ), 403 );
			return;
		}
		$ip_hash  = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
		$rate_key = 'ad_port_' . $purpose . '_ip_' . $ip_hash;
		$cnt      = (int) ( function_exists( 'get_transient' ) ? get_transient( $rate_key ) : 0 );
		if ( $cnt >= 6 ) {
			wp_send_json_error( array( 'message' => __( 'Too many OTP requests. Please wait 10 minutes before trying again.', 'ad-universe-core' ) ), 429 );
			return;
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( $rate_key, $cnt + 1, 600 );
		}

		$ident = sanitize_text_field( wp_unslash( (string) ( $_POST['identifier'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$role  = sanitize_key( wp_unslash( (string) ( $_POST['role'] ?? 'staff' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ccode = sanitize_text_field( wp_unslash( (string) ( $_POST['company_code'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' === trim( $ident ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter your registered Username, Email, or Mobile Number.', 'ad-universe-core' ) ), 422 );
			return;
		}

		$acct = self::find_portal_account_for_otp( $ident, $role, $ccode );
		if ( $acct && function_exists( 'set_transient' ) ) {
			$otp  = str_pad( (string) random_int( 100000, 999999 ), 6, '0', STR_PAD_LEFT );
			$tkey = 'ad_port_otp_' . md5( $purpose . '|' . $acct['role'] . '|' . $acct['company_id'] . '|' . $acct['uid'] );
			set_transient(
				$tkey,
				array(
					'uid'        => (int) $acct['uid'],
					'company_id' => (int) $acct['company_id'],
					'purpose'    => $purpose,
					'role'       => $acct['role'],
					'hash'       => password_hash( $otp, PASSWORD_DEFAULT ),
					'expires'    => time() + 600,
					'attempts'   => 0,
				),
				600
			);
			$crow      = AD_Universe_Security::get_company_row( (int) $acct['company_id'] ) ?: array();
			$comp_name = 'platform' === $acct['role'] ? 'AD Universe Platform' : (string) ( $crow['name'] ?? 'AD Universe' );
			$is_login  = 'login' === $purpose;
			$subj      = $is_login
				? "[{$comp_name}] Your 6-Digit Portal Login OTP"
				: "[{$comp_name}] Password Reset 6-Digit OTP";
			$msg_txt   = sprintf(
				"Hello %s,\n\nYour 6-digit %s OTP for %s (%s portal) is: %s\n\nValid for 10 minutes. Do not share this code with anyone.",
				$acct['name'],
				$is_login ? 'Sign-In' : 'Password Reset',
				$comp_name,
				strtoupper( $acct['role'] ),
				$otp
			);
			if ( class_exists( 'AD_Universe_Comm_Gateway' ) ) {
				AD_Universe_Comm_Gateway::send_company_email( (int) $acct['company_id'], $acct['email'], $subj, nl2br( esc_html( $msg_txt ) ) );
			} elseif ( function_exists( 'wp_mail' ) ) {
				wp_mail( $acct['email'], $subj, $msg_txt );
			}
			AD_Universe_Security::log_audit( strtoupper( 'PORTAL_' . $purpose . '_OTP_SENT' ), array( 'uid' => $acct['uid'], 'role' => $acct['role'] ), (int) $acct['company_id'], 'info' );
		}

		wp_send_json_success(
			array(
				'message' => 'login' === $purpose
					? __( 'If an active matching account has a registered email, a 6-digit Login OTP has been emailed via SMTP (valid 10 minutes).', 'ad-universe-core' )
					: __( 'If an active matching account has a registered email, a 6-digit Password Reset OTP has been emailed via SMTP (valid 10 minutes).', 'ad-universe-core' ),
			),
			200
		);
	}

	/**
	 * Send 6-digit Forgot Password OTP to registered Email across all portals.
	 */
	public static function handle_portal_forgot_request(): void {
		self::dispatch_portal_otp( 'forgot' );
	}

	/**
	 * Send 6-digit Passwordless Sign-In OTP to registered Email across all portals.
	 */
	public static function handle_portal_login_otp_request(): void {
		self::dispatch_portal_otp( 'login' );
	}

	/**
	 * Shared single-use OTP verification helper for portal reset & login OTP endpoints.
	 *
	 * @return array<string,mixed>|null Account record on success (exits with wp_send_json_error on failure).
	 */
	private static function verify_portal_otp_or_fail( string $purpose ): ?array {
		if ( ! check_ajax_referer( 'ad_portal_login_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security session expired. Refresh the page.', 'ad-universe-core' ) ), 403 );
			return null;
		}
		$ip_hash  = md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' ) );
		$rate_key = 'ad_port_try_' . $purpose . '_' . $ip_hash;
		$tries    = (int) ( function_exists( 'get_transient' ) ? get_transient( $rate_key ) : 0 );
		if ( $tries >= 8 ) {
			wp_send_json_error( array( 'message' => __( 'Too many OTP verification attempts. Wait 10 minutes.', 'ad-universe-core' ) ), 429 );
			return null;
		}
		if ( function_exists( 'set_transient' ) ) {
			set_transient( $rate_key, $tries + 1, 600 );
		}

		$ident = sanitize_text_field( wp_unslash( (string) ( $_POST['identifier'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$role  = sanitize_key( wp_unslash( (string) ( $_POST['role'] ?? 'staff' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ccode = sanitize_text_field( wp_unslash( (string) ( $_POST['company_code'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$otp   = trim( sanitize_text_field( wp_unslash( (string) ( $_POST['otp'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === trim( $ident ) || ! preg_match( '/^\d{6}$/', $otp ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter your Username/Mobile/Email and valid 6-digit OTP.', 'ad-universe-core' ) ), 422 );
			return null;
		}

		$acct = self::find_portal_account_for_otp( $ident, $role, $ccode );
		if ( ! $acct || ! function_exists( 'get_transient' ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid or expired 6-digit OTP.', 'ad-universe-core' ) ), 401 );
			return null;
		}
		$tkey  = 'ad_port_otp_' . md5( $purpose . '|' . $acct['role'] . '|' . $acct['company_id'] . '|' . $acct['uid'] );
		$saved = get_transient( $tkey );
		if ( ! is_array( $saved ) || empty( $saved['hash'] ) || time() > (int) ( $saved['expires'] ?? 0 ) || $purpose !== (string) ( $saved['purpose'] ?? '' ) ) {
			wp_send_json_error( array( 'message' => __( 'OTP expired or not requested yet. Request a fresh OTP.', 'ad-universe-core' ) ), 401 );
			return null;
		}
		if ( (int) ( $saved['attempts'] ?? 0 ) >= 5 ) {
			if ( function_exists( 'delete_transient' ) ) {
				delete_transient( $tkey );
			}
			wp_send_json_error( array( 'message' => __( 'Maximum OTP attempts exceeded. Request a new code.', 'ad-universe-core' ) ), 429 );
			return null;
		}
		if ( ! password_verify( $otp, (string) $saved['hash'] ) ) {
			$saved['attempts'] = (int) ( $saved['attempts'] ?? 0 ) + 1;
			if ( function_exists( 'set_transient' ) ) {
				set_transient( $tkey, $saved, max( 60, (int) $saved['expires'] - time() ) );
			}
			wp_send_json_error( array( 'message' => __( 'Incorrect 6-digit OTP. Check your email inbox and try again.', 'ad-universe-core' ) ), 401 );
			return null;
		}
		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( $tkey );
		}
		return $acct;
	}

	/**
	 * Verify 6-digit Forgot OTP, update password across any portal, and sign user in cleanly.
	 */
	public static function handle_portal_forgot_reset(): void {
		$acct = self::verify_portal_otp_or_fail( 'forgot' );
		if ( ! $acct ) {
			return;
		}
		$new_p = (string) wp_unslash( (string) ( $_POST['new_password'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$cnf_p = (string) wp_unslash( (string) ( $_POST['confirm_password'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$min_l = 'customer' === $acct['role'] ? 6 : 8;
		if ( strlen( $new_p ) < $min_l || ( '' !== $cnf_p && ! hash_equals( $new_p, $cnf_p ) ) ) {
			wp_send_json_error( array( 'message' => sprintf( __( 'Matching new password (minimum %d characters) is required.', 'ad-universe-core' ), $min_l ) ), 422 );
			return;
		}

		$uid  = (int) $acct['uid'];
		$cid  = (int) $acct['company_id'];
		$crow = AD_Universe_Security::get_company_row( $cid );
		if ( 'platform' !== $acct['role'] && ! empty( $crow ) && ! AD_Universe_Security::is_company_subscription_valid( $crow ) ) {
			wp_send_json_error( array( 'message' => __( 'Company subscription expired or suspended.', 'ad-universe-core' ) ), 403 );
			return;
		}

		if ( function_exists( 'wp_set_password' ) ) {
			wp_set_password( $new_p, $uid );
		}
		if ( 'platform' === $acct['role'] ) {
			$secret = AD_Universe_Security::get_owner_gate_secret();
			if ( '' !== $secret && ! headers_sent() ) {
				setcookie( 'ad_owner_gate', $secret, array( 'expires' => time() + 43200, 'path' => '/', 'secure' => function_exists( 'is_ssl' ) && is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
			}
			$_COOKIE['ad_owner_gate'] = $secret;
		} else {
			$otp_bcode = strtoupper( trim( sanitize_text_field( wp_unslash( (string) ( $_POST['branch_code'] ?? '' ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( '' !== $otp_bcode ) {
				$br_row = AD_Universe_Security::resolve_branch_by_code( $cid, $otp_bcode );
				if ( null === $br_row || empty( $br_row['is_active'] ) ) {
					wp_send_json_error( array( 'message' => __( 'Invalid or inactive Branch Code for this company workspace.', 'ad-universe-core' ) ), 403 );
					return;
				}
				$u_bid  = AD_Universe_Security::get_user_assigned_branch_id( $uid, $cid );
				$is_adm = AD_Universe_Security::is_company_hq_or_admin_scope( $acct['role'], $uid, $cid );
				if ( ! $is_adm && ( ( $u_bid > 0 && $u_bid !== (int) $br_row['id'] ) || ( $u_bid <= 0 && empty( $br_row['is_hq'] ) ) ) ) {
					wp_send_json_error( array( 'message' => __( 'Access denied: account not assigned to requested branch.', 'ad-universe-core' ) ), 403 );
					return;
				}
				if ( $is_adm && function_exists( 'update_user_meta' ) ) {
					update_user_meta( $uid, '_ad_active_branch_id', (string) (int) $br_row['id'] );
				}
			}
		}
		if ( function_exists( 'wp_set_current_user' ) ) {
			wp_set_current_user( $uid );
		}
		if ( function_exists( 'wp_set_auth_cookie' ) && ! headers_sent() ) {
			wp_set_auth_cookie( $uid, true );
		}
		AD_Universe_Security::log_audit( 'PORTAL_PASSWORD_RESET_OK', array( 'uid' => $uid, 'role' => $acct['role'] ), $cid, 'info' );
		$dest = self::get_post_login_redirect( $acct['wp_user'], $acct['role'], $cid );
		wp_send_json_success(
			array(
				'redirect' => $dest,
				'message'  => __( 'Password reset via Email OTP! Opening your portal...', 'ad-universe-core' ),
			),
			200
		);
	}

	/**
	 * Verify 6-digit Login OTP and sign user into their locked AD Universe Frontend Portal.
	 */
	public static function handle_portal_login_otp_verify(): void {
		$acct = self::verify_portal_otp_or_fail( 'login' );
		if ( ! $acct ) {
			return;
		}
		$uid  = (int) $acct['uid'];
		$cid  = (int) $acct['company_id'];
		$crow = AD_Universe_Security::get_company_row( $cid );
		if ( 'platform' !== $acct['role'] && ! empty( $crow ) && ! AD_Universe_Security::is_company_subscription_valid( $crow ) ) {
			wp_send_json_error( array( 'message' => __( 'Company subscription expired or suspended.', 'ad-universe-core' ) ), 403 );
			return;
		}

		if ( 'platform' === $acct['role'] ) {
			$secret = AD_Universe_Security::get_owner_gate_secret();
			if ( '' !== $secret && ! headers_sent() ) {
				setcookie( 'ad_owner_gate', $secret, array( 'expires' => time() + 43200, 'path' => '/', 'secure' => function_exists( 'is_ssl' ) && is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
			}
			$_COOKIE['ad_owner_gate'] = $secret;
		} else {
			$otp_bcode = strtoupper( trim( sanitize_text_field( wp_unslash( (string) ( $_POST['branch_code'] ?? '' ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( '' !== $otp_bcode ) {
				$br_row = AD_Universe_Security::resolve_branch_by_code( $cid, $otp_bcode );
				if ( null === $br_row || empty( $br_row['is_active'] ) ) {
					wp_send_json_error( array( 'message' => __( 'Invalid or inactive Branch Code for this company workspace.', 'ad-universe-core' ) ), 403 );
					return;
				}
				$u_bid  = AD_Universe_Security::get_user_assigned_branch_id( $uid, $cid );
				$is_adm = AD_Universe_Security::is_company_hq_or_admin_scope( $acct['role'], $uid, $cid );
				if ( ! $is_adm && ( ( $u_bid > 0 && $u_bid !== (int) $br_row['id'] ) || ( $u_bid <= 0 && empty( $br_row['is_hq'] ) ) ) ) {
					wp_send_json_error( array( 'message' => __( 'Access denied: account not assigned to requested branch.', 'ad-universe-core' ) ), 403 );
					return;
				}
				if ( $is_adm && function_exists( 'update_user_meta' ) ) {
					update_user_meta( $uid, '_ad_active_branch_id', (string) (int) $br_row['id'] );
				}
			}
		}
		if ( function_exists( 'wp_set_current_user' ) ) {
			wp_set_current_user( $uid );
		}
		if ( function_exists( 'wp_set_auth_cookie' ) && ! headers_sent() ) {
			wp_set_auth_cookie( $uid, true );
		}
		AD_Universe_Security::log_audit( 'PORTAL_OTP_LOGIN_OK', array( 'uid' => $uid, 'role' => $acct['role'] ), $cid, 'info' );
		$dest = self::get_post_login_redirect( $acct['wp_user'], $acct['role'], $cid );
		wp_send_json_success(
			array(
				'redirect' => $dest,
				'message'  => __( 'OTP verified! Signing into AD Universe Portal...', 'ad-universe-core' ),
			),
			200
		);
	}

	/**
	 * Role metadata descriptor.
	 *
	 * @return array<string,string>
	 */
	public static function get_portal_meta( string $role ): array {
		return match ( $role ) {
			'platform' => array(
				'badge'     => __( 'AD IT SOLUTION · PLATFORM OWNER', 'ad-universe-core' ),
				'title'     => __( 'Platform Owner Master Portal', 'ad-universe-core' ),
				'sub'       => __( 'Sign in to access system integrity snapshots, multi-module health, and deployment domain settings.', 'ad-universe-core' ),
				'bg'        => '#b94305',
				'form_role' => 'platform',
			),
			'technician' => array(
				'badge'     => __( 'TECHNICIAN PORTAL', 'ad-universe-core' ),
				'title'     => __( 'Field Technician Portal Login', 'ad-universe-core' ),
				'sub'       => __( 'Assigned doorstep jobs, parts requests, attendance check-in & commission ledger.', 'ad-universe-core' ),
				'bg'        => '#d74100',
				'form_role' => 'technician',
			),
			'crm' => array(
				'badge'     => __( 'CRM HELPDESK', 'ad-universe-core' ),
				'title'     => __( 'CRM & Complaints Login', 'ad-universe-core' ),
				'sub'       => __( 'Customer profiles, appliances, complaints lifecycle, technician dispatch & OTP completion.', 'ad-universe-core' ),
				'bg'        => '#e34d00',
				'form_role' => 'crm',
			),
			'billing', 'software' => array(
				'badge'     => __( 'GST BILLING ERP', 'ad-universe-core' ),
				'title'     => __( 'Billing & POS Login', 'ad-universe-core' ),
				'sub'       => __( 'GST sale bills, partial/full payments, POS counter & CSV formula-safe reports.', 'ad-universe-core' ),
				'bg'        => '#d74100',
				'form_role' => 'billing',
			),
			'admin', 'staff' => array(
				'badge'     => __( 'ENTERPRISE ADMIN SUITE', 'ad-universe-core' ),
				'title'     => __( 'Admin Enterprise Login', 'ad-universe-core' ),
				'sub'       => __( 'Full CRM, Technicians, Services/AMC, Inventory Approvals, GST Billing, HR Payroll & Audit Logs.', 'ad-universe-core' ),
				'bg'        => '#e34d00',
				'form_role' => 'admin',
			),
			default => array(
				'badge'     => __( 'CUSTOMER PORTAL', 'ad-universe-core' ),
				'title'     => __( 'Customer Self-Service Login', 'ad-universe-core' ),
				'sub'       => __( 'View complaints & completion OTP, invoices, registered appliances & AMC coverage.', 'ad-universe-core' ),
				'bg'        => '#e34d00',
				'form_role' => 'customer',
			),
		};
	}
}
