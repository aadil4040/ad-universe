<?php
/**
 * Real SQLite-Backed Local Testing Server for AD Universe v1.2.0
 * Provides genuine session-cookie login, multi-role isolation, and persistent
 * SQLite CRUD across all 29 enterprise tables without polluting production WP ZIPs.
 */

$uri        = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
$theme_root = __DIR__ . '/../wp-content/themes/ad-universe-theme';

// Serve static theme, plugin assets, and preview uploads cleanly
$static_roots = array(
	'#^/wp-content/themes/ad-universe-theme/(.+)$#'        => __DIR__ . '/../wp-content/themes/ad-universe-theme',
	'#^/wp-content/plugins/ad-universe-core/assets/(.+)$#' => __DIR__ . '/../wp-content/plugins/ad-universe-core/assets',
	'#^/tests/uploads/(.+)$#'                              => __DIR__ . '/uploads',
);
foreach ( $static_roots as $pattern => $base_dir ) {
	if ( preg_match( $pattern, $uri, $m ) ) {
		$rel  = str_replace( '..', '', $m[1] );
		$real_base = realpath( $base_dir );
		$file = $real_base ? realpath( $base_dir . '/' . $rel ) : false;
		if ( $file && $real_base && str_starts_with( $file, $real_base ) && is_file( $file ) ) {
			$ext  = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
			$mime = match ( $ext ) {
				'css'         => 'text/css; charset=utf-8',
				'js'          => 'application/javascript; charset=utf-8',
				'json'        => 'application/json; charset=utf-8',
				'png'         => 'image/png',
				'jpg', 'jpeg' => 'image/jpeg',
				'webp'        => 'image/webp',
				'gif'         => 'image/gif',
				'svg'         => 'image/svg+xml',
				'mp4'         => 'video/mp4',
				'webm'        => 'video/webm',
				default       => 'application/octet-stream',
			};
			header( 'Content-Type: ' . $mime );
			readfile( $file );
			exit;
		}
	}
}

// Handle logout cleanly (preserving standalone app redirect target cleanly)
if ( isset( $_GET['ad_logout'] ) ) {
	setcookie( 'ad_preview_uid', '', array( 'expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax' ) );
	setcookie( 'ad_owner_gate', '', array( 'expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax' ) );
	$logout_dest = isset( $_GET['redirect_to'] ) ? (string) wp_unslash( $_GET['redirect_to'] ) : '/';
	if ( '' === $logout_dest || ! str_starts_with( $logout_dest, '/' ) || str_starts_with( $logout_dest, '//' ) ) {
		$logout_dest = '/';
	}
	header( 'Location: ' . $logout_dest );
	exit;
}

define( 'ABSPATH', __DIR__ . '/../' );
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}
if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

class WP_Post {
	public string $post_status  = 'publish';
	public string $post_title   = '';
	public string $post_content = '';
}
class WP_Error {
	public string $msg;
	public function __construct( string $code = 'err', string $m = '' ) {
		$this->msg = '' !== $m ? $m : $code;
	}
	public function get_error_message(): string { return $this->msg; }
}
class AD_Preview_WP_User {
	public int $ID = 0;
	public string $user_login = '';
	public string $user_email = '';
	public string $user_pass = '';
	public string $display_name = '';
	public array $roles = array();
	public function has_cap( string $cap ): bool {
		if ( in_array( 'administrator', $this->roles, true ) ) {
			return true;
		}
		return in_array( $cap, $this->roles, true );
	}
}

$__clean_uri = '/' . trim( $uri, '/' ) . '/';
if ( $uri === '/' || $uri === '' ) {
	$__clean_uri = '/';
}
$GLOBALS['__clean_uri'] = $__clean_uri;
$GLOBALS['__wp_options'] = array(
	'ad_universe_owner_gate_secret' => 'previewowner0123456789abcdef0123456789abcdef0123',
);

function __( string $t, string $d = '' ): string { return $t; }
function esc_html__( string $t, string $d = '' ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( string $t, string $d = '' ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html_e( string $t, string $d = '' ): void { echo htmlspecialchars( $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr_e( string $t, string $d = '' ): void { echo htmlspecialchars( $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8' ); }
function esc_js( string $t ): string { return addslashes( $t ); }
function esc_url( string $u ): string { return htmlspecialchars( $u, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( string $u ): string { return trim( $u ); }
function wp_kses_post( string $h ): string { return $h; }
function wp_strip_all_tags( string $h ): string { return strip_tags( $h ); }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function sanitize_text_field( string $s ): string { return trim( strip_tags( $s ) ); }
function sanitize_textarea_field( string $s ): string { return trim( strip_tags( $s ) ); }
function sanitize_email( string $e ): string { return trim( (string) filter_var( $e, FILTER_SANITIZE_EMAIL ) ); }
function is_email( string $e ): bool { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function sanitize_key( string $s ): string { return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $s ) ); }
function sanitize_user( string $s, bool $strict = false ): string { return (string) preg_replace( '/[^a-zA-Z0-9_\-.]/', '', $s ); }
function sanitize_title( string $s ): string { return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ); }
function absint( $n ): int { return abs( (int) $n ); }
function wp_rand( int $min = 0, int $max = 9999 ): int { return random_int( $min, $max ); }
function number_format_i18n( float $n ): string { return number_format( $n ); }
function wp_json_encode( $d, int $flags = 0 ): string { return (string) json_encode( $d, $flags ); }
function current_time( string $type = 'mysql' ): string { return gmdate( 'Y-m-d H:i:s' ); }
function wp_salt( string $s = 'nonce' ): string { return 'ad-preview-salt-' . $s; }
function is_ssl(): bool { return false; }
function is_wp_error( $v ): bool { return $v instanceof WP_Error; }
function home_url( string $p = '/' ): string { return '/' . ltrim( $p, '/' ); }
function admin_url( string $p = '' ): string { return '/wp-admin/' . ltrim( $p, '/' ); }
function plugin_dir_path( string $f ): string { return dirname( $f ) . DIRECTORY_SEPARATOR; }
function plugin_dir_url( string $f ): string { return '/wp-content/plugins/ad-universe-core/'; }
function get_template_directory(): string { return __DIR__ . '/../wp-content/themes/ad-universe-theme'; }
function get_template_directory_uri(): string { return '/wp-content/themes/ad-universe-theme'; }
function get_option( string $k, $def = false ) {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'get_local_option' ) ) {
		$val = $GLOBALS['wpdb']->get_local_option( $k, null );
		if ( null !== $val ) {
			return $val;
		}
	}
	return $GLOBALS['__wp_options'][ $k ] ?? $def;
}
function add_option( string $k, $v, string $d = '', string $a = 'yes' ): bool { return update_option( $k, $v ); }
function update_option( string $k, $v, $a = null ): bool {
	$GLOBALS['__wp_options'][ $k ] = $v;
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'set_local_option' ) ) {
		$GLOBALS['wpdb']->set_local_option( $k, $v, 0 );
	}
	return true;
}
function delete_option( string $k ): bool {
	unset( $GLOBALS['__wp_options'][ $k ] );
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'delete_local_option' ) ) {
		$GLOBALS['wpdb']->delete_local_option( $k );
	}
	return true;
}
function get_transient( string $k ) {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'get_local_option' ) ) {
		return $GLOBALS['wpdb']->get_local_option( '_tr_' . $k, false );
	}
	return false;
}
function set_transient( string $k, $v, int $exp = 0 ): bool {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'set_local_option' ) ) {
		$GLOBALS['wpdb']->set_local_option( '_tr_' . $k, $v, max( 1, $exp ) );
		return true;
	}
	return false;
}
function delete_transient( string $k ): bool {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'delete_local_option' ) ) {
		$GLOBALS['wpdb']->delete_local_option( '_tr_' . $k );
	}
	return true;
}
function wp_hash_password( string $p ): string { return (string) password_hash( $p, PASSWORD_DEFAULT ); }
function wp_check_password( string $p, string $hash, $uid = '' ): bool { return password_verify( $p, $hash ); }
class AD_Preview_PHPMailer {
	public string $Mailer = 'mail';
	public string $Host = 'localhost';
	public int $Port = 25;
	public string $SMTPSecure = '';
	public bool $SMTPAutoTLS = true;
	public bool $SMTPAuth = false;
	public string $Username = '';
	public string $Password = '';
	public string $From = '';
	public string $FromName = '';
	public int $Timeout = 10;
	public int $SMTPDebug = 0;
	public $Debugoutput = null;
	public function isSMTP(): void { $this->Mailer = 'smtp'; }
	public function setFrom( string $addr, string $name = '', bool $auto = true ): void {
		$this->From = $addr;
		$this->FromName = $name;
	}
}
function wp_remote_post( string $url, array $args = array() ) {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'set_local_option' ) ) {
		$GLOBALS['wpdb']->set_local_option( '_last_preview_http', array( 'method' => 'POST', 'url' => $url, 'args' => $args ), 300 );
	}
	return new WP_Error( 'preview_offline_http', 'External HTTP gateway request prepared (' . $url . ') — live transmission requires outbound internet on WordPress.' );
}
function wp_remote_get( string $url, array $args = array() ) {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'set_local_option' ) ) {
		$GLOBALS['wpdb']->set_local_option( '_last_preview_http', array( 'method' => 'GET', 'url' => $url, 'args' => $args ), 300 );
	}
	return new WP_Error( 'preview_offline_http', 'External HTTP gateway GET prepared (' . $url . ') — live transmission requires outbound internet on WordPress.' );
}
function wp_remote_retrieve_response_code( $resp ): int { return is_array( $resp ) ? (int) ( $resp['response']['code'] ?? 0 ) : 0; }
function wp_remote_retrieve_body( $resp ): string { return is_array( $resp ) ? (string) ( $resp['body'] ?? '' ) : ''; }
function wp_mail( string $to, string $subject, string $body, $headers = array() ): bool {
	$pm = new AD_Preview_PHPMailer();
	if ( class_exists( 'AD_Universe_Comm_Gateway' ) ) {
		AD_Universe_Comm_Gateway::configure_phpmailer( $pm );
	}
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'set_local_option' ) ) {
		$GLOBALS['wpdb']->set_local_option(
			'_last_preview_mail',
			array(
				'to'         => $to,
				'subject'    => $subject,
				'body'       => $body,
				'headers'    => $headers,
				'mailer'     => $pm->Mailer,
				'host'       => $pm->Host,
				'port'       => $pm->Port,
				'encryption' => $pm->SMTPSecure,
				'from'       => $pm->From,
				'from_name'  => $pm->FromName,
			),
			600
		);
	}
	return true;
}
function wp_set_current_user( int $id ): AD_Preview_WP_User {
	$_COOKIE['ad_preview_uid'] = (string) $id;
	return wp_get_current_user();
}
function wp_set_auth_cookie( int $id, bool $remember = false ): void {
	if ( ! headers_sent() ) {
		setcookie( 'ad_preview_uid', (string) $id, array( 'expires' => time() + 43200, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax' ) );
	}
	$_COOKIE['ad_preview_uid'] = (string) $id;
}
function user_can( int $uid, string $cap ): bool {
	$u = get_user_by( 'id', $uid );
	return $u && $u->has_cap( $cap );
}
function get_theme_mod( string $k, $def = '' ) { return $def; }
function add_action( string $h, $c, int $p = 10, int $a = 1 ): void {}
function remove_action( string $h, $c, int $p = 10 ): void {}
function add_filter( string $h, $c, int $p = 10, int $a = 1 ): void {
	if ( 'show_admin_bar' === $h && '__return_false' === $c ) {
		$GLOBALS['__show_admin_bar'] = false;
	}
}
function show_admin_bar( bool $show ): void { $GLOBALS['__show_admin_bar'] = $show; }
function is_admin(): bool {
	$u = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	return str_starts_with( $u, '/wp-admin' );
}
function wp_doing_ajax(): bool {
	$u = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	return str_contains( $u, 'admin-ajax.php' );
}
function is_multisite(): bool { return false; }
function is_super_admin( int $uid = 0 ): bool { return user_can( $uid ?: get_current_user_id(), 'manage_options' ); }
function wp_safe_redirect( string $location, int $status = 302 ): bool {
	if ( ! headers_sent() ) {
		header( 'Location: ' . $location, true, $status );
	}
	return true;
}
function remove_filter( string $h, $c, int $p = 10 ): bool { return true; }
function apply_filters( string $h, $v ) { return $v; }
function wp_parse_url( string $url, int $component = -1 ) { return parse_url( $url, $component ); }
function status_header( int $code ): void { http_response_code( $code ); }
function nocache_headers(): void {}
function add_shortcode( string $t, $c ): void { $GLOBALS['__sc'][$t] = $c; }
function shortcode_exists( string $t ): bool { return isset( $GLOBALS['__sc'][$t] ); }
function shortcode_atts( array $p, array $a, string $s = '' ): array { return array_merge( $p, $a ); }
function do_shortcode( string $c ): string {
	if ( preg_match( '/^\[([a-z0-9_]+)/', trim( $c ), $m ) && isset( $GLOBALS['__sc'][$m[1]] ) ) {
		return (string) call_user_func( $GLOBALS['__sc'][$m[1]], array() );
	}
	return $c;
}
function register_activation_hook( string $f, $c ): void {}
function register_deactivation_hook( string $f, $c ): void {}
function wp_create_nonce( string $a ): string { return 'preview_nonce'; }
function check_ajax_referer( string $a, string $q = 'nonce', bool $die = true ): bool { return true; }
function wp_nonce_url( string $u, string $a ): string { return $u . '&_wpnonce=preview'; }
function wp_handle_upload( array $file, array $overrides = array() ): array {
	$cid = class_exists( 'AD_Universe_Security' ) ? AD_Universe_Security::get_company_id() : 1;
	$sub = 'companies/c' . max( 1, $cid );
	$dir = __DIR__ . '/uploads/' . $sub;
	if ( ! is_dir( $dir ) ) {
		@mkdir( $dir, 0775, true );
	}
	$ext   = strtolower( pathinfo( (string) ( $file['name'] ?? 'photo.png' ), PATHINFO_EXTENSION ) );
	$fname = 'appliance-' . gmdate( 'YmdHis' ) . '-' . bin2hex( random_bytes( 3 ) ) . '.' . ( $ext ?: 'png' );
	$dest  = $dir . '/' . $fname;
	$tmp   = (string) ( $file['tmp_name'] ?? '' );
	if ( '' === $tmp || ( ! @move_uploaded_file( $tmp, $dest ) && ! @copy( $tmp, $dest ) ) ) {
		return array( 'error' => 'Could not store uploaded appliance image.' );
	}
	return array(
		'file' => $dest,
		'url'  => '/tests/uploads/' . $sub . '/' . $fname,
		'type' => (string) ( $file['type'] ?? 'image/png' ),
	);
}
function check_admin_referer( string $a ): bool { return true; }
function flush_rewrite_rules(): void {}
function wp_die( string $m = '', int $code = 200 ): void { http_response_code( $code ); die( $m ); }
function trailingslashit( string $s ): string { return rtrim( $s, '/\\' ) . '/'; }
function selected( $a, $b, bool $echo = true ): string { $r = (string)$a === (string)$b ? ' selected="selected"' : ''; if($echo) echo $r; return $r; }
function checked( $a, $b = true, bool $echo = true ): string { $r = $a == $b ? ' checked="checked"' : ''; if($echo) echo $r; return $r; }
function disabled( $a, $b = true, bool $echo = true ): string { $r = (string) $a === (string) $b || ( true === $b && ! empty( $a ) && '0' !== (string) $a ) ? ' disabled="disabled"' : ''; if($echo) echo $r; return $r; }
function wp_send_json_success( $data = null, int $status = 200 ): void {
	http_response_code( $status );
	header( 'Content-Type: application/json' );
	echo json_encode( array( 'success' => true, 'data' => $data ) );
	exit;
}
function wp_send_json_error( $data = null, int $status = 400 ): void {
	http_response_code( $status );
	header( 'Content-Type: application/json' );
	echo json_encode( array( 'success' => false, 'data' => $data ) );
	exit;
}

function ad_preview_resolve_active_user(): ?array {
	if ( ! isset( $GLOBALS['wpdb'] ) || ! method_exists( $GLOBALS['wpdb'], 'get_user_by_id' ) ) {
		return null;
	}
	$uid = isset( $_COOKIE['ad_preview_uid'] ) ? (int) $_COOKIE['ad_preview_uid'] : 0;
	if ( $uid > 0 ) {
		return $GLOBALS['wpdb']->get_user_by_id( $uid );
	}
	if ( ! empty( $_GET['demo_auth'] ) ) {
		$p = $_GET['ad_portal'] ?? ( isset( $_GET['ad_owner'] ) ? 'platform' : 'admin' );
		$login = match ( $p ) {
			'platform', 'owner' => 'owner',
			'technician'        => 'tech1',
			'crm'               => 'crm_user',
			'billing'           => 'billing_user',
			'customer'          => 'customer1',
			default             => 'admin',
		};
		return $GLOBALS['wpdb']->find_user( $login );
	}
	return null;
}

function is_user_logged_in(): bool {
	return ad_preview_resolve_active_user() !== null;
}
function get_current_user_id(): int {
	$u = ad_preview_resolve_active_user();
	return $u ? (int) $u['ID'] : 0;
}
function wp_get_current_user(): AD_Preview_WP_User {
	$row = ad_preview_resolve_active_user();
	$u   = new AD_Preview_WP_User();
	if ( $row ) {
		$u->ID           = (int) $row['ID'];
		$u->user_login   = (string) $row['user_login'];
		$u->user_email   = (string) $row['user_email'];
		$u->user_pass    = (string) ( $row['user_pass_hash'] ?? '' );
		$u->display_name = (string) $row['display_name'];
		$u->roles        = array( (string) $row['role_slug'] );
	}
	return $u;
}
function current_user_can( string $cap ): bool {
	$u = wp_get_current_user();
	return $u->ID > 0 && $u->has_cap( $cap );
}
function get_user_meta( int $id, string $k, bool $single = false ) {
	if ( '_ad_owner_verified' === $k && ! empty( $_GET['demo_auth'] ) && ( isset( $_GET['ad_owner'] ) || 'owner' === ( $_GET['ad_portal'] ?? '' ) ) ) {
		return '1';
	}
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'get_meta' ) ) {
		return $GLOBALS['wpdb']->get_meta( $id, $k );
	}
	return '';
}
function update_user_meta( int $id, string $k, $v ): bool {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'set_meta' ) ) {
		$GLOBALS['wpdb']->set_meta( $id, $k, (string) $v );
	}
	return true;
}
function delete_user_meta( int $id, string $k ): bool {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'delete_meta' ) ) {
		$GLOBALS['wpdb']->delete_meta( $id, $k );
	}
	return true;
}
function get_users( array $args = array() ): array {
	if ( ! isset( $GLOBALS['wpdb'] ) || ! method_exists( $GLOBALS['wpdb'], 'list_local_users' ) ) {
		return array();
	}
	$cid_filter = ( isset( $args['meta_key'] ) && '_ad_company_id' === $args['meta_key'] && isset( $args['meta_value'] ) ) ? (int) $args['meta_value'] : null;
	$rows = $GLOBALS['wpdb']->list_local_users( $cid_filter );
	$out  = array();
	foreach ( $rows as $row ) {
		if ( ! empty( $args['meta_key'] ) && isset( $args['meta_value'] ) ) {
			if ( (string) $GLOBALS['wpdb']->get_meta( (int) $row['ID'], (string) $args['meta_key'] ) !== (string) $args['meta_value'] ) {
				continue;
			}
		}
		$u               = new AD_Preview_WP_User();
		$u->ID           = (int) $row['ID'];
		$u->user_login   = (string) $row['user_login'];
		$u->user_email   = (string) $row['user_email'];
		$u->user_pass    = (string) ( $row['user_pass_hash'] ?? '' );
		$u->display_name = (string) $row['display_name'];
		$u->roles        = array( (string) $row['role_slug'] );
		$out[]           = $u;
	}
	return $out;
}
function get_user_by( string $field, $value ) {
	if ( ! isset( $GLOBALS['wpdb'] ) ) {
		return false;
	}
	if ( 'id' === strtolower( $field ) && method_exists( $GLOBALS['wpdb'], 'get_user_by_id' ) ) {
		$row = $GLOBALS['wpdb']->get_user_by_id( (int) $value );
	} elseif ( method_exists( $GLOBALS['wpdb'], 'find_user' ) ) {
		$row = $GLOBALS['wpdb']->find_user( (string) $value );
	} else {
		$row = null;
	}
	if ( ! $row ) {
		return false;
	}
	$u               = new AD_Preview_WP_User();
	$u->ID           = (int) $row['ID'];
	$u->user_login   = (string) $row['user_login'];
	$u->user_email   = (string) $row['user_email'];
	$u->user_pass    = (string) ( $row['user_pass_hash'] ?? '' );
	$u->display_name = (string) $row['display_name'];
	$u->roles        = array( (string) $row['role_slug'] );
	return $u;
}
function wp_signon( array $creds, bool $sec = false ) {
	$login = trim( (string) ( $creds['user_login'] ?? '' ) );
	$pass  = (string) ( $creds['user_password'] ?? '' );
	if ( ! isset( $GLOBALS['wpdb'] ) || ! method_exists( $GLOBALS['wpdb'], 'find_user' ) ) {
		return new WP_Error( 'Auth DB unavailable' );
	}
	$row = $GLOBALS['wpdb']->find_user( $login );
	if ( ! $row || ! password_verify( $pass, (string) $row['user_pass_hash'] ) ) {
		return new WP_Error( 'Invalid credentials' );
	}
	setcookie( 'ad_preview_uid', (string) $row['ID'], array( 'expires' => time() + 43200, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax' ) );
	$_COOKIE['ad_preview_uid'] = (string) $row['ID'];
	$u               = new AD_Preview_WP_User();
	$u->ID           = (int) $row['ID'];
	$u->user_login   = (string) $row['user_login'];
	$u->user_email   = (string) $row['user_email'];
	$u->user_pass    = (string) ( $row['user_pass_hash'] ?? '' );
	$u->display_name = (string) $row['display_name'];
	$u->roles        = array( (string) $row['role_slug'] );
	return $u;
}
function wp_insert_user( array $args ) {
	$login = (string) ( $args['user_login'] ?? '' );
	if ( $GLOBALS['wpdb']->find_user( $login ) ) {
		return new WP_Error( 'Username already exists.' );
	}
	return $GLOBALS['wpdb']->create_user(
		$login,
		(string) ( $args['user_email'] ?? '' ),
		(string) ( $args['user_pass'] ?? 'Pass@1234' ),
		(string) ( $args['display_name'] ?? $login ),
		(string) ( $args['role'] ?? 'ad_customer' )
	);
}
function wp_set_password( string $password, int $user_id ): void {
	if ( isset( $GLOBALS['wpdb'] ) && method_exists( $GLOBALS['wpdb'], 'update_user_pass' ) ) {
		$GLOBALS['wpdb']->update_user_pass( $user_id, $password );
	}
}
function wp_update_user( array $args ) {
	$uid = (int) ( $args['ID'] ?? 0 );
	if ( $uid <= 0 || ! isset( $GLOBALS['wpdb'] ) ) {
		return new WP_Error( 'Invalid user ID.' );
	}
	if ( ! empty( $args['user_pass'] ) && method_exists( $GLOBALS['wpdb'], 'update_user_pass' ) ) {
		$GLOBALS['wpdb']->update_user_pass( $uid, (string) $args['user_pass'], $args['user_email'] ?? null, $args['display_name'] ?? null );
	}
	return $uid;
}

function wp_logout_url( string $r = '' ): string { return '/?ad_logout=1' . ( '' !== $r ? '&redirect_to=' . rawurlencode( $r ) : '' ); }
function wp_login_url( string $r = '' ): string { return '/?ad_portal=customer'; }
function add_query_arg( $k, $v = '', $url = '' ): string {
	if ( is_array( $k ) ) { return (string) $v . '?' . http_build_query( $k ); }
	$sep = str_contains( (string) $url, '?' ) ? '&' : '?';
	return (string) $url . $sep . rawurlencode( (string) $k ) . '=' . rawurlencode( (string) $v );
}
function get_page_by_path( string $s ) {
	$map = array(
		'book-doorstep-service' => '/book-doorstep-service/',
		'amc-plans'             => '/amc-plans/',
	);
	if ( isset( $map[ $s ] ) ) {
		$p               = new WP_Post();
		$p->post_title   = $s;
		$p->post_content = $map[ $s ];
		return $p;
	}
	return null;
}
function get_permalink( $p ): string { return ( $p instanceof WP_Post && $p->post_content ) ? $p->post_content : '/'; }
function get_bloginfo( string $k = '' ): string { return $k === 'charset' ? 'UTF-8' : 'AD UNIVERSE'; }
function bloginfo( string $k = '' ): void { echo htmlspecialchars( get_bloginfo( $k ), ENT_QUOTES, 'UTF-8' ); }
function language_attributes(): void { echo 'lang="en"'; }
function body_class( $extra = '' ): void {
	$base = is_array( $extra ) ? $extra : array_filter( preg_split( '/\s+/', (string) $extra ) );
	$cls  = function_exists( 'ad_universe_safe_body_classes' ) ? ad_universe_safe_body_classes( $base ) : array_merge( array( 'ad-universe-body' ), $base );
	echo 'class="' . htmlspecialchars( implode( ' ', array_unique( $cls ) ), ENT_QUOTES, 'UTF-8' ) . '"';
}
function wp_body_open(): void {}
function has_custom_logo(): bool { return false; }
function has_nav_menu( string $l ): bool { return false; }
function is_front_page(): bool {
	return in_array( $GLOBALS['__clean_uri'], array( '/', '/home/', '/home-page/', '/homepage/', '/overview/' ), true )
		&& ! isset( $_GET['ad_page'] )
		&& ! isset( $_GET['ad_store'] );
}
function is_page( $page = '' ): bool {
	if ( is_array( $page ) ) {
		foreach ( $page as $slug ) {
			if ( $GLOBALS['__clean_uri'] === '/' . trim( (string) $slug, '/' ) . '/' ) {
				return true;
			}
		}
		return false;
	}
	return $GLOBALS['__clean_uri'] === '/' . trim( (string) $page, '/' ) . '/';
}
function is_shop(): bool { return $GLOBALS['__clean_uri'] === '/shop/'; }
function wp_head(): void {
	echo '<script>(function(){try{var t=localStorage.getItem("ad_theme");document.documentElement.setAttribute("data-theme",t==="dark"?"dark":"light");}catch(e){}})();</script>';
	echo '<title>AD UNIVERSE — Expanding Possibilities &amp; Storefront</title>';
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
	echo '<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Rajdhani:wght@500;600;700&display=swap" rel="stylesheet">';
	echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">';
	echo '<link rel="stylesheet" href="/wp-content/themes/ad-universe-theme/assets/css/theme.css?v=500">';
	echo '<link rel="stylesheet" href="/wp-content/themes/ad-universe-theme/assets/css/dashboard-crm.css?v=500">';
	echo '<link rel="stylesheet" href="/wp-content/themes/ad-universe-theme/assets/css/service-dispatch.css?v=500">';
	echo '<link rel="stylesheet" href="/wp-content/themes/ad-universe-theme/assets/css/customer-360.css?v=500">';
	echo '<link rel="stylesheet" href="/wp-content/themes/ad-universe-theme/assets/css/customer-pwa.css?v=500">';
	echo '<link rel="stylesheet" href="/wp-content/themes/ad-universe-theme/assets/css/tech-pwa.css?v=500">';
	$is_pwa_preview = ( function_exists( 'ad_universe_is_customer_pwa_request' ) && ad_universe_is_customer_pwa_request() )
		|| ( function_exists( 'ad_universe_is_tech_pwa_request' ) && ad_universe_is_tech_pwa_request() );
	if ( function_exists( 'ad_universe_is_tech_pwa_request' ) && ad_universe_is_tech_pwa_request() ) {
		echo '<link rel="manifest" href="/?ad_pwa=tech-manifest">';
		echo '<link rel="apple-touch-icon" href="/wp-content/themes/ad-universe-theme/assets/pwa/tech-icon-192.png">';
		echo '<meta name="apple-mobile-web-app-capable" content="yes">';
		echo '<meta name="apple-mobile-web-app-title" content="AD Field">';
	} elseif ( function_exists( 'ad_universe_is_customer_pwa_request' ) && ad_universe_is_customer_pwa_request() ) {
		echo '<link rel="manifest" href="/?ad_pwa=customer-manifest">';
		echo '<link rel="apple-touch-icon" href="/wp-content/themes/ad-universe-theme/assets/pwa/customer-icon-192.png">';
		echo '<meta name="apple-mobile-web-app-capable" content="yes">';
		echo '<meta name="apple-mobile-web-app-title" content="AD Care">';
	}
	if ( ! $is_pwa_preview && ! ad_universe_is_owner_portal_request() && ! isset( $_GET['ad_portal'] ) && ! isset( $_GET['ad_owner'] ) && ( is_front_page() || isset( $_GET['ad_page'] ) || isset( $_GET['ad_store'] ) ) ) {
		echo '<link rel="stylesheet" href="/wp-content/themes/ad-universe-theme/assets/css/home-landing.css?v=500">';
	}
	if ( ! $is_pwa_preview ) {
		echo '<link rel="stylesheet" href="/wp-content/themes/ad-universe-theme/assets/css/woocommerce.css?v=500">';
	}
}
function wp_footer(): void {
	echo '<script>window.ADUniverseConfig={homeUrl:"/",ajaxUrl:"/wp-admin/admin-ajax.php",bookingNonce:"preview_nonce",loginNonce:"preview_nonce",portalMode:"wp_local",saasDomain:"",wcActive:false,whatsappNumber:"917383576240"};</script>';
	echo '<script src="/wp-content/themes/ad-universe-theme/assets/js/theme.js?v=500"></script>';
	echo '<script src="/wp-content/themes/ad-universe-theme/assets/js/ad-redesign.js?v=500"></script>';
	echo '<script src="/wp-content/themes/ad-universe-theme/assets/js/service-dispatch.js?v=500"></script>';
	$is_pwa_foot = ( function_exists( 'ad_universe_is_customer_pwa_request' ) && ad_universe_is_customer_pwa_request() )
		|| ( function_exists( 'ad_universe_is_tech_pwa_request' ) && ad_universe_is_tech_pwa_request() );
	if ( ! $is_pwa_foot && ! ad_universe_is_owner_portal_request() && ! isset( $_GET['ad_portal'] ) && ! isset( $_GET['ad_owner'] ) && ( is_front_page() || isset( $_GET['ad_page'] ) || isset( $_GET['ad_store'] ) ) ) {
		echo '<script src="/wp-content/themes/ad-universe-theme/assets/js/home-landing.js?v=500"></script>';
	}
}
function get_header(): void { include get_template_directory() . '/header.php'; }
function get_footer(): void { include get_template_directory() . '/footer.php'; }
function get_template_part( string $slug ): void {
	$path = get_template_directory() . '/' . ltrim( $slug, '/' ) . '.php';
	if ( is_file( $path ) ) {
		include $path;
	}
}
$GLOBALS['__loop_done'] = false;
function have_posts(): bool { if ( ! $GLOBALS['__loop_done'] ) { $GLOBALS['__loop_done'] = true; return true; } return false; }
function the_post(): void {}
function the_title(): void {
	echo match ( $GLOBALS['__clean_uri'] ) {
		'/book-doorstep-service/' => 'Book Doorstep Service',
		'/amc-plans/'             => 'AMC Maintenance Plans',
		'/shop/'                  => 'AD Sales &amp; Service Storefront',
		default                   => 'AD Universe',
	};
}
function get_the_content(): string { return ''; }
function the_content(): void {}

require_once __DIR__ . '/../wp-content/themes/ad-universe-theme/functions.php';
require_once __DIR__ . '/../wp-content/plugins/ad-universe-core/ad-universe-core.php';
require_once __DIR__ . '/preview_wpdb.php';

$GLOBALS['wpdb'] = new AD_Local_SQLite_WPDB( __DIR__ . '/local_preview.sqlite' );
if ( ! empty( $_GET['demo_auth'] ) ) {
	$demo_u = ad_preview_resolve_active_user();
	if ( $demo_u && (int) $demo_u['ID'] > 0 && ! headers_sent() ) {
		setcookie( 'ad_preview_uid', (string) $demo_u['ID'], array( 'expires' => time() + 43200, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax' ) );
		$_COOKIE['ad_preview_uid'] = (string) $demo_u['ID'];
	}
}
ad_universe_core_init();
AD_Universe_Service_Booking::init();
AD_Universe_Shortcodes::init();
AD_Universe_Portal_Auth::send_private_owner_headers();

if ( ad_universe_serve_customer_pwa_endpoints() ) {
	exit;
}

// Real AJAX Dispatcher executing against local_preview.sqlite
if ( $uri === '/wp-admin/admin-ajax.php' && ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) === 'POST' ) {
	$act = sanitize_key( (string) ( $_POST['action'] ?? '' ) );
	if ( 'ad_portal_login' === $act ) {
		AD_Universe_Portal_Auth::handle_ajax_login();
		exit;
	}
	if ( 'ad_customer_forgot_request' === $act ) {
		AD_Universe_Portal_Auth::handle_customer_forgot_request();
		exit;
	}
	if ( 'ad_customer_forgot_reset' === $act ) {
		AD_Universe_Portal_Auth::handle_customer_forgot_reset();
		exit;
	}
	if ( 'ad_portal_forgot_request' === $act ) {
		AD_Universe_Portal_Auth::handle_portal_forgot_request();
		exit;
	}
	if ( 'ad_portal_forgot_reset' === $act ) {
		AD_Universe_Portal_Auth::handle_portal_forgot_reset();
		exit;
	}
	if ( 'ad_portal_login_otp_request' === $act ) {
		AD_Universe_Portal_Auth::handle_portal_login_otp_request();
		exit;
	}
	if ( 'ad_portal_login_otp_verify' === $act ) {
		AD_Universe_Portal_Auth::handle_portal_login_otp_verify();
		exit;
	}
	if ( 'ad_owner_first_setup' === $act ) {
		AD_Universe_Portal_Auth::handle_owner_first_setup();
		exit;
	}
	if ( 'ad_owner_forgot_request' === $act ) {
		AD_Universe_Portal_Auth::handle_owner_forgot_request();
		exit;
	}
	if ( 'ad_owner_forgot_reset' === $act ) {
		AD_Universe_Portal_Auth::handle_owner_forgot_reset();
		exit;
	}
	if ( 'ad_erp_action' === $act ) {
		AD_Universe_ERP_API::handle_ajax();
		exit;
	}
	if ( 'ad_public_trial_signup' === $act ) {
		AD_Universe_Portal_Auth::handle_public_trial_signup();
		exit;
	}
	if ( 'ad_public_reseller_signup' === $act ) {
		AD_Universe_Portal_Auth::handle_public_reseller_signup();
		exit;
	}
	if ( 'ad_public_web_order' === $act ) {
		AD_Universe_Portal_Auth::handle_public_web_order();
		exit;
	}
	if ( 'ad_submit_service' === $act ) {
		$res = AD_Universe_Service_Booking::process_booking_payload( $_POST );
		if ( ! empty( $res['success'] ) ) {
			wp_send_json_success( $res, 200 );
		} else {
			wp_send_json_error( $res, (int) ( $res['http_status'] ?? 422 ) );
		}
		exit;
	}
	wp_send_json_error( array( 'message' => 'Unknown preview action.' ), 400 );
	exit;
}

if ( $uri === '/wp-admin/admin-ajax.php' && ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) === 'GET' && ( $_GET['action'] ?? '' ) === 'ad_erp_xlsx' ) {
	AD_Universe_ERP_API::handle_xlsx_download();
	exit;
}

if ( $uri === '/wp-admin/admin-post.php' && ( $_GET['action'] ?? '' ) === 'ad_erp_export_csv' ) {
	AD_Universe_ERP_API::handle_csv_export();
	exit;
}

if ( $uri === '/wp-admin/admin-post.php' && ( $_GET['action'] ?? '' ) === 'ad_erp_xlsx' ) {
	AD_Universe_ERP_API::handle_xlsx_download();
	exit;
}

if ( str_starts_with( $uri, '/wp-admin' ) ) {
	AD_Universe_Portal_Auth::restrict_non_admin_wp_backend();
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo 'WP Super Admin Access Granted';
	exit;
}

if ( str_starts_with( $uri, '/wp-login.php' ) ) {
	AD_Universe_Portal_Auth::restrict_wp_login_page();
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo 'WP Super Admin Login Screen';
	exit;
}

AD_Universe_Portal_Auth::enforce_standalone_app_lockdown();

if ( ad_universe_is_owner_portal_request() || isset( $_GET['ad_owner'] ) || isset( $_GET['ad_portal'] ) || null !== ad_universe_resolve_company_by_request_slug() ) {
	include get_template_directory() . '/template-parts/portal-login.php';
} elseif ( $GLOBALS['__clean_uri'] === '/book-doorstep-service/' ) {
	include get_template_directory() . '/page-templates/template-doorstep-service.php';
} elseif ( $GLOBALS['__clean_uri'] === '/amc-plans/' ) {
	include get_template_directory() . '/page-templates/template-amc-plans.php';
} else {
	include get_template_directory() . '/front-page.php';
}
