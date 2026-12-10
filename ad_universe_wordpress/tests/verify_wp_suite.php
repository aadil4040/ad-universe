<?php
/**
 * Comprehensive Automated Verification Harness for AD Universe WordPress + WooCommerce Suite
 * Runs PHP syntax lint checks, security audits, WP/WC functional simulation tests, and real SQL schema validation.
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/../' );
define( 'AD_UNIT_TESTING', true );
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}
if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

// ── Minimal WordPress & WooCommerce Runtime Stubs for Isolated Verification ──
$GLOBALS['__wp_options']     = array();
$GLOBALS['__wp_transients']  = array();
$GLOBALS['__wp_actions']     = array();
$GLOBALS['__wp_filters']     = array();
$GLOBALS['__wp_shortcodes']  = array();
$GLOBALS['__wp_notices']     = array();
$GLOBALS['__wp_mails']       = array();

class WP_Post {
	public int $ID = 1;
	public string $post_title = 'Sample Page';
	public string $post_status = 'publish';
	public string $post_excerpt = 'Sample excerpt';
}
class WP_Error {
	public string $msg;
	public function __construct( string $code = 'err', string $m = '' ) {
		$this->msg = '' !== $m ? $m : $code;
	}
	public function get_error_message(): string { return $this->msg; }
}
class WP_Customize_Manager {
	public array $sections = array();
	public array $settings = array();
	public array $controls = array();
	public function add_section( string $id, array $args ): void { $this->sections[$id] = $args; }
	public function add_setting( string $id, array $args ): void { $this->settings[$id] = $args; }
	public function add_control( string $id, array $args ): void { $this->controls[$id] = $args; }
}
class WooCommerce {}
class WC_AJAX {
	public static function get_endpoint( string $e ): string { return '/?wc-ajax=' . $e; }
}
class WC_Product {
	public int $id = 101;
	public string $name = 'Brio Copper + Alkaline RO';
	public string $sku = 'AD-P1';
	public string $regular = '14500';
	public string $sale = '9499';
	public bool $stock = true;
	public function get_id(): int { return $this->id; }
	public function get_name(): string { return $this->name; }
	public function get_sku(): string { return $this->sku; }
	public function is_on_sale(): bool { return (float)$this->sale > 0 && (float)$this->sale < (float)$this->regular; }
	public function get_regular_price(): string { return $this->regular; }
	public function get_sale_price(): string { return $this->sale; }
	public function get_price(): string { return $this->sale; }
	public function get_price_html(): string { return '<ins>&#8377;9,499</ins> <del>&#8377;14,500</del>'; }
	public function get_short_description(): string { return '10-Stage RO+UV+UF+Copper+Alkaline'; }
	public function is_in_stock(): bool { return $this->stock; }
	public function is_visible(): bool { return true; }
	public function is_type( string $t ): bool { return $t === 'simple'; }
	public function is_purchasable(): bool { return true; }
	public function add_to_cart_url(): string { return '/?add-to-cart=' . $this->id; }
	public function get_image_id(): int { return 0; }
	public function get_image( string $size = '', array $attr = array() ): string { return '<img src="assets/img/products/product-brio-ro.png" class="' . htmlspecialchars($attr['class'] ?? '') . '" alt="' . htmlspecialchars($this->name) . '">'; }
}
class WC_Product_Simple extends WC_Product {
	public array $saved = array();
	public function set_sku( string $v ): void { $this->sku = $v; }
	public function set_name( string $v ): void { $this->name = $v; }
	public function set_status( string $v ): void {}
	public function set_catalog_visibility( string $v ): void {}
	public function set_short_description( string $v ): void {}
	public function set_description( string $v ): void {}
	public function set_regular_price( string $v ): void { $this->regular = $v; }
	public function set_sale_price( string $v ): void { $this->sale = $v; }
	public function set_price( string $v ): void {}
	public function set_stock_status( string $v ): void {}
	public function set_manage_stock( bool $v ): void {}
	public function set_featured( bool $v ): void {}
	public function set_virtual( bool $v ): void {}
	public function set_category_ids( array $v ): void {}
	public function set_image_id( int $v ): void {}
	public function save(): int { return 501; }
}
class WC_Order_Mock {
	public array $meta = array();
	public function update_meta_data( string $k, $v ): void { $this->meta[$k] = $v; }
	public function get_meta( string $k ) { return $this->meta[$k] ?? ''; }
}
class AD_Mock_WPDB {
	public string $prefix = 'wp_';
	public int $insert_id = 0;
	private int $next_insert_id = 100;
	public array $inserted = array();
	public array $updated = array();
	public array $deleted = array();
	public array $queries = array();
	public function get_charset_collate(): string { return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'; }
	public function insert( string $table, array $data, array $format = array() ): int {
		$this->inserted[] = array( 'table' => $table, 'data' => $data, 'format' => $format );
		$this->insert_id  = ++$this->next_insert_id;
		return 1;
	}
	public function update( string $table, array $data, array $where ): int {
		$this->updated[] = array( 'table' => $table, 'data' => $data, 'where' => $where );
		return 1;
	}
	public function delete( string $table, array $where ): int {
		$this->deleted[] = array( 'table' => $table, 'where' => $where );
		return 1;
	}
	public function query( string $q ): int {
		$this->queries[] = $q;
		return 1;
	}
	public function prepare( string $q, ...$args ): string { return vsprintf( str_replace( '%s', "'%s'", $q ), $args ); }
	public function get_var( string $q ) { return isset( $GLOBALS['__mock_wpdb_var'] ) && is_callable( $GLOBALS['__mock_wpdb_var'] ) ? ( $GLOBALS['__mock_wpdb_var']( $q ) ?? 0 ) : 0; }
	public function get_row( string $q, string $out = '' ) { return isset( $GLOBALS['__mock_wpdb_row'] ) && is_callable( $GLOBALS['__mock_wpdb_row'] ) ? $GLOBALS['__mock_wpdb_row']( $q ) : null; }
	public function get_results( string $q, string $out = '' ): array {
		if ( ! isset( $GLOBALS['__mock_wpdb_results'] ) ) {
			return array();
		}
		return is_callable( $GLOBALS['__mock_wpdb_results'] )
			? (array) $GLOBALS['__mock_wpdb_results']( $q )
			: ( is_array( $GLOBALS['__mock_wpdb_results'] ) ? $GLOBALS['__mock_wpdb_results'] : array() );
	}
}
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => 0;
$GLOBALS['wpdb'] = new AD_Mock_WPDB();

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
function sanitize_email( string $s ): string { return filter_var( trim( $s ), FILTER_SANITIZE_EMAIL ) ?: ''; }
function sanitize_key( string $s ): string { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $s ) ); }
function sanitize_title( string $s ): string { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ); }
function sanitize_file_name( string $s ): string { return preg_replace( '/[^a-zA-Z0-9._\-]/', '', $s ); }
function is_email( string $s ) { return filter_var( $s, FILTER_VALIDATE_EMAIL ); }
function absint( $n ): int { return abs( (int) $n ); }
function number_format_i18n( float $n ): string { return number_format( $n ); }
function wp_json_encode( $d, int $flags = 0 ): string { return (string) json_encode( $d, $flags ); }
function wp_salt( string $scheme = '' ): string { return 'test-salt-key'; }
function current_time( string $type ): string { return gmdate( 'Y-m-d H:i:s' ); }
function home_url( string $path = '/' ): string { return 'http://localhost/wp-test/' . ltrim( $path, '/' ); }
function admin_url( string $path = '' ): string { return 'http://localhost/wp-test/wp-admin/' . ltrim( $path, '/' ); }
function trailingslashit( string $s ): string { return rtrim( $s, '/\\' ) . '/'; }
function plugin_dir_path( string $f ): string { return dirname( $f ) . DIRECTORY_SEPARATOR; }
function plugin_dir_url( string $f ): string { return 'https://aduniverse.in/wp-content/plugins/ad-universe-core/'; }
function get_template_directory(): string { return __DIR__ . '/../wp-content/themes/ad-universe-theme'; }
function get_template_directory_uri(): string { return '/wp-content/themes/ad-universe-theme'; }
function get_option( string $k, $def = false ) { return $GLOBALS['__wp_options'][$k] ?? $def; }
function add_option( string $k, $v ): bool { $GLOBALS['__wp_options'][$k] = $v; return true; }
function update_option( string $k, $v ): bool { $GLOBALS['__wp_options'][$k] = $v; return true; }
function get_theme_mod( string $k, $def = '' ) { return $def; }
function get_transient( string $k ) { return $GLOBALS['__wp_transients'][$k] ?? false; }
function set_transient( string $k, $v, int $ttl = 0 ): bool { $GLOBALS['__wp_transients'][$k] = $v; return true; }
function delete_transient( string $k ): bool { unset( $GLOBALS['__wp_transients'][$k] ); return true; }
function add_action( string $hook, $cb, int $prio = 10, int $args = 1 ): void { $GLOBALS['__wp_actions'][$hook][] = $cb; }
function add_filter( string $hook, $cb, int $prio = 10, int $args = 1 ): void {
	$GLOBALS['__wp_filters'][$hook][] = $cb;
	if ( 'show_admin_bar' === $hook && '__return_false' === $cb ) {
		$GLOBALS['__test_admin_bar_hidden'] = true;
	}
}
function remove_action( string $h, $c, int $p = 10 ): void { $GLOBALS['__test_removed_actions'][] = $h . ':' . ( is_string( $c ) ? $c : '' ); }
function show_admin_bar( bool $show ): void { $GLOBALS['__test_admin_bar_visible'] = $show; }
function is_admin(): bool { return (bool) ( $GLOBALS['__test_is_wp_admin_req'] ?? false ); }
function wp_doing_ajax(): bool { return (bool) ( $GLOBALS['__test_doing_ajax'] ?? false ); }
function is_multisite(): bool { return false; }
function is_super_admin( int $uid = 0 ): bool { return user_can( $uid ?: get_current_user_id(), 'manage_options' ); }
function wp_safe_redirect( string $u, int $s = 302 ): bool { $GLOBALS['__last_redirect'] = $u; return true; }
function did_action( string $h ): int { return 0; }
function add_shortcode( string $tag, $cb ): void { $GLOBALS['__wp_shortcodes'][$tag] = $cb; }
function shortcode_exists( string $tag ): bool { return isset( $GLOBALS['__wp_shortcodes'][$tag] ); }
function shortcode_atts( array $pairs, array $atts, string $sc = '' ): array { return array_merge( $pairs, $atts ); }
function do_shortcode( string $c ): string {
	if ( preg_match( '/^\[([a-z0-9_]+)/', trim( $c ), $m ) && isset( $GLOBALS['__wp_shortcodes'][$m[1]] ) ) {
		return (string) call_user_func( $GLOBALS['__wp_shortcodes'][$m[1]], array() );
	}
	return $c;
}
function register_activation_hook( string $f, $c ): void {}
function register_deactivation_hook( string $f, $c ): void {}
function current_user_can( string $cap ): bool { return $GLOBALS['__test_is_admin'] ?? true; }
function get_current_user_id(): int { return (int) ( $GLOBALS['__test_uid'] ?? 1 ); }
function wp_get_current_user() {
	$u = new stdClass();
	$u->ID = get_current_user_id();
	$u->user_login = $GLOBALS['__test_user_login'] ?? 'admin';
	$u->display_name = 'AD Admin';
	$u->user_email = 'admin@example.local';
	$u->roles = $GLOBALS['__test_wp_roles'] ?? array( 'administrator' );
	return $u;
}
function get_user_meta( int $id, string $k, bool $single = false ) {
	if ( isset( $GLOBALS['__wp_user_meta'][ $id ][ $k ] ) ) {
		return $single ? $GLOBALS['__wp_user_meta'][ $id ][ $k ] : array( $GLOBALS['__wp_user_meta'][ $id ][ $k ] );
	}
	return $single ? '' : array();
}
function update_user_meta( int $id, string $k, $v ): bool {
	$GLOBALS['__wp_user_meta'][ $id ][ $k ] = $v;
	return true;
}
function delete_user_meta( int $id, string $k ): bool {
	unset( $GLOBALS['__wp_user_meta'][ $id ][ $k ] );
	return true;
}
function get_users( array $args = array() ): array {
	$list = $GLOBALS['__mock_wp_users'] ?? array();
	if ( ! empty( $args['meta_key'] ) && isset( $args['meta_value'] ) ) {
		$mk = (string) $args['meta_key'];
		$mv = (string) $args['meta_value'];
		return array_values( array_filter( $list, static fn( $u ) => (string) get_user_meta( (int) $u->ID, $mk, true ) === $mv ) );
	}
	return $list;
}
function wp_nonce_url( string $u, string $a ): string { return $u . '&_wpnonce=test'; }
function wp_rand( int $min = 0, int $max = 9999 ): int { return random_int( $min, $max ); }
function sanitize_user( string $s, bool $strict = false ): string { return preg_replace( '/[^a-zA-Z0-9_\-.]/', '', $s ); }
function selected( $a, $b, bool $echo = true ): string { $r = (string)$a === (string)$b ? ' selected="selected"' : ''; if($echo) echo $r; return $r; }
function checked( $a, $b = true, bool $echo = true ): string { $r = $a == $b ? ' checked="checked"' : ''; if($echo) echo $r; return $r; }
function disabled( $a, $b = true, bool $echo = true ): string { $r = (string) $a === (string) $b || ( true === $b && ! empty( $a ) && '0' !== (string) $a ) ? ' disabled="disabled"' : ''; if($echo) echo $r; return $r; }
function wp_insert_user( array $a ): int {
	static $next_id = 199;
	return ++$next_id;
}
function wp_set_password( string $p, int $uid ): void { $GLOBALS['__mock_set_pass'][ $uid ] = $p; }
function wp_hash_password( string $p ): string { return (string) password_hash( $p, PASSWORD_DEFAULT ); }
function wp_check_password( string $p, string $h, $uid = '' ): bool { return password_verify( $p, $h ); }
function delete_option( string $k ): bool { unset( $GLOBALS['__wp_options'][ $k ] ); return true; }
function wp_set_current_user( int $uid ) { $GLOBALS['__test_uid'] = $uid; return wp_get_current_user(); }
function wp_set_auth_cookie( int $uid, bool $r = false ): void {}
function wp_update_user( array $a ): int { return (int) ( $a['ID'] ?? 0 ); }
function user_can( int $uid, string $cap ): bool {
	if ( 'manage_options' === $cap ) {
		return ( $uid === 1 && ( $GLOBALS['__test_is_admin'] ?? true ) ) || ! empty( $GLOBALS['__mock_admin_uids'][ $uid ] );
	}
	return false;
}
function get_user_by( string $field, $val ) {
	foreach ( ( $GLOBALS['__mock_wp_users'] ?? array() ) as $u ) {
		if ( ( 'id' === $field && (int) $u->ID === (int) $val )
			|| ( 'login' === $field && strcasecmp( (string) $u->user_login, (string) $val ) === 0 )
			|| ( 'email' === $field && strcasecmp( (string) $u->user_email, (string) $val ) === 0 ) ) {
			return $u;
		}
	}
	return null;
}
function wp_send_json_success( $d = null, int $s = 200 ): void { $GLOBALS['__last_json'] = array( 'success' => true, 'status' => $s, 'data' => $d ); }
function wp_send_json_error( $d = null, int $s = 400 ): void { $GLOBALS['__last_json'] = array( 'success' => false, 'status' => $s, 'data' => $d ); }
function wp_signon( array $creds, bool $sec = false ) {
	if ( isset( $GLOBALS['__mock_wp_signon'] ) && is_callable( $GLOBALS['__mock_wp_signon'] ) ) {
		return call_user_func( $GLOBALS['__mock_wp_signon'], $creds, $sec );
	}
	return new WP_Error('mock');
}
function is_user_logged_in(): bool { return $GLOBALS['__test_logged_in'] ?? false; }
function is_ssl(): bool { return false; }
function add_query_arg( $k, $v = '', $url = '' ): string {
	if ( is_array( $k ) ) { return (string) $v . '?' . http_build_query( $k ); }
	$sep = str_contains( (string) $url, '?' ) ? '&' : '?';
	return (string) $url . $sep . rawurlencode( (string) $k ) . '=' . rawurlencode( (string) $v );
}
function wp_logout_url( string $r = '' ): string { return 'https://aduniverse.in/wp-login.php?action=logout'; }
function wp_login_url( string $r = '' ): string { return 'https://aduniverse.in/wp-login.php'; }
function wp_create_nonce( string $action ): string { return 'nonce_' . $action; }
function check_ajax_referer( string $action, string $q = 'nonce', bool $die = true ): bool { return true; }
function wp_mail( string $to, string $s, string $b, $h = array() ): bool {
	$pm = new class {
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
		public function setFrom( string $a, string $n = '', bool $auto = true ): void { $this->From = $a; $this->FromName = $n; }
	};
	if ( class_exists( 'AD_Universe_Comm_Gateway' ) ) {
		AD_Universe_Comm_Gateway::configure_phpmailer( $pm );
	}
	$GLOBALS['__wp_mails'][] = array(
		'to'         => $to,
		's'          => $s,
		'b'          => $b,
		'headers'    => $h,
		'mailer'     => $pm->Mailer,
		'host'       => $pm->Host,
		'port'       => $pm->Port,
		'encryption' => $pm->SMTPSecure,
		'auth'       => $pm->SMTPAuth,
		'user'       => $pm->Username,
		'from'       => $pm->From,
	);
	return true;
}
function wp_http_validate_url( string $url ) { return filter_var( $url, FILTER_VALIDATE_URL ); }
function wp_parse_url( string $url, int $comp = -1 ) { return parse_url( $url, $comp ); }
function wp_remote_post( string $url, array $args = array() ) {
	if ( isset( $GLOBALS['__mock_http_post'] ) && is_callable( $GLOBALS['__mock_http_post'] ) ) {
		return call_user_func( $GLOBALS['__mock_http_post'], 'POST', $url, $args );
	}
	return new WP_Error( 'offline_test' );
}
function wp_remote_get( string $url, array $args = array() ) {
	if ( isset( $GLOBALS['__mock_http_post'] ) && is_callable( $GLOBALS['__mock_http_post'] ) ) {
		return call_user_func( $GLOBALS['__mock_http_post'], 'GET', $url, $args );
	}
	return new WP_Error( 'offline_test' );
}
function wp_remote_retrieve_response_code( $resp ): int { return is_array( $resp ) ? (int) ( $resp['response']['code'] ?? 0 ) : 0; }
function wp_remote_retrieve_body( $resp ): string { return is_array( $resp ) ? (string) ( $resp['body'] ?? '' ) : ''; }
function is_wp_error( $v ): bool { return $v instanceof WP_Error; }
function get_page_by_path( string $slug ) { return null; }
function wp_insert_post( array $args ): int { return 201; }
function update_post_meta( int $id, string $k, $v ): bool { return true; }
function get_post_meta( int $id, string $k, bool $single = false ) { return ''; }
function get_permalink( int $id ): string { return 'https://aduniverse.in/?p=' . $id; }
function wc_get_page_permalink( string $p ): string { return 'http://localhost/wp-test/' . $p . '/'; }
function wc_get_page_id( string $p ): int { return 10; }
function wc_get_product_id_by_sku( string $sku ): int { return 0; }
function wc_add_notice( string $msg, string $type = 'error' ): void { $GLOBALS['__wp_notices'][] = compact('msg','type'); }
function wc_price( float $p ): string { return '₹' . number_format( $p ); }
function flush_rewrite_rules(): void {}
function is_product(): bool { return false; }
function get_bloginfo( string $k ): string { return 'AD Universe'; }

// Load Theme Helpers & Plugin
require_once __DIR__ . '/../wp-content/themes/ad-universe-theme/functions.php';
require_once __DIR__ . '/../wp-content/plugins/ad-universe-core/ad-universe-core.php';
ad_universe_core_init();
AD_Universe_Activator::activate();

$pass = 0;
$fail = 0;
function ok( string $name, bool $cond, string $detail = '' ): void {
	global $pass, $fail;
	if ( $cond ) {
		++$pass;
		echo "[PASS] {$name}\n";
	} else {
		++$fail;
		echo "[FAIL] {$name}" . ( $detail ? " — {$detail}" : '' ) . "\n";
	}
}

// Test 1: File & Asset Completeness
$theme_dir = __DIR__ . '/../wp-content/themes/ad-universe-theme';
$required_files = array(
	$theme_dir . '/style.css',
	$theme_dir . '/theme.json',
	$theme_dir . '/functions.php',
	$theme_dir . '/header.php',
	$theme_dir . '/footer.php',
	$theme_dir . '/front-page.php',
	$theme_dir . '/index.php',
	$theme_dir . '/page.php',
	$theme_dir . '/single.php',
	$theme_dir . '/archive.php',
	$theme_dir . '/search.php',
	$theme_dir . '/404.php',
	$theme_dir . '/woocommerce/archive-product.php',
	$theme_dir . '/woocommerce/content-product.php',
	$theme_dir . '/woocommerce/single-product.php',
	$theme_dir . '/woocommerce/cart/mini-cart.php',
	$theme_dir . '/template-parts/modals.php',
	$theme_dir . '/template-parts/public-pages.php',
	$theme_dir . '/assets/css/theme.css',
	$theme_dir . '/assets/css/dashboard-crm.css',
	$theme_dir . '/assets/css/woocommerce.css',
	$theme_dir . '/assets/js/theme.js',
	$theme_dir . '/assets/img/ad_universe_hero.jpg',
	$theme_dir . '/assets/img/ad-universe-background.png',
	$theme_dir . '/assets/img/products/product-brio-ro.png',
	__DIR__ . '/../coexistence/.htaccess-wordpress-ad-universe',
	__DIR__ . '/../README_WORDPRESS_WOOCOMMERCE_INSTALL.md',
);
$missing = array_filter( $required_files, fn( $f ) => ! is_file( $f ) );
ok( 'All required WP theme/plugin/coexistence files & product images exist', empty( $missing ), implode( ', ', $missing ) );

// Test 2: ABSPATH security guards on all PHP files under theme & plugin
$unguarded = array();
$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( __DIR__ . '/../wp-content' ) );
foreach ( $it as $file ) {
	if ( $file->isFile() && strtolower( $file->getExtension() ) === 'php' ) {
		$code = (string) file_get_contents( $file->getPathname() );
		if ( false === strpos( $code, 'ABSPATH' ) ) {
			$unguarded[] = $file->getFilename();
		}
	}
}
ok( 'Every theme & plugin PHP file contains ABSPATH direct-access guard', empty( $unguarded ), implode( ', ', $unguarded ) );

// Helper to adapt MySQL dbDelta DDL syntax cleanly for local SQLite syntax verification
$mysql_to_sqlite = static function ( string $raw_ddl ): string {
	$s = preg_replace( '/,\s*PRIMARY KEY\s*\([^)]+\)/i', '', $raw_ddl );
	$s = preg_replace( '/,\s*KEY\s+\w+\s*\([^)]+\)/i', '', (string) $s );
	$s = preg_replace( '/,\s*UNIQUE KEY\s+\w+\s*\(([^)]+)\)/i', ', UNIQUE($1)', (string) $s );
	$s = str_ireplace(
		array( 'bigint(20) unsigned NOT NULL AUTO_INCREMENT', 'unsigned', 'AUTO_INCREMENT', 'longtext' ),
		array( 'INTEGER PRIMARY KEY AUTOINCREMENT', '', '', 'TEXT' ),
		(string) $s
	);
	$s = preg_replace( '/\bbigint\(\d+\)/i', 'INTEGER', $s );
	$s = preg_replace( '/\bint\(\d+\)/i', 'INTEGER', (string) $s );
	$s = preg_replace( '/\btinyint\(\d+\)/i', 'INTEGER', (string) $s );
	return (string) $s;
};

// Test 3: SQLite / SQL Table DDL Check
$ddl = AD_Universe_Activator::get_bookings_table_sql( 'wp_', '' );
$sqlite = new PDO( 'sqlite::memory:' );
$sqlite->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
$sqlite->exec( $mysql_to_sqlite( $ddl ) );
$cols = $sqlite->query( "PRAGMA table_info(wp_ad_service_bookings)" )->fetchAll( PDO::FETCH_COLUMN, 1 );
ok( 'Bookings schema DDL parses cleanly and creates expected columns', in_array( 'ticket_no', $cols, true ) && in_array( 'sync_status', $cols, true ) );

// Test 4: Service Booking Validation (reject bad mobile/short name, honeypot silent trap, valid save, rate limit)
$_SERVER['REMOTE_ADDR'] = '127.0.0.10';
$bad = AD_Universe_Service_Booking::process_booking_payload( array( 'name' => 'A', 'phone' => '123', 'service' => 'RO', 'area' => 'Gotri' ) );
ok( 'Invalid service booking rejected with HTTP 422', empty( $bad['success'] ) && ( $bad['http_status'] ?? 0 ) === 422 );

$bot = AD_Universe_Service_Booking::process_booking_payload( array( 'name' => 'Bot', 'phone' => '9876543210', 'service' => 'RO', 'area' => 'Gotri', 'website' => 'http://spam.example' ) );
ok( 'Honeypot bot submission silently ignored without inserting DB row', ! empty( $bot['honeypot'] ) && count( $GLOBALS['wpdb']->inserted ) === 0 );

$valid = AD_Universe_Service_Booking::process_booking_payload( array(
	'name'    => 'Ramesh Patel',
	'phone'   => '9876543210',
	'service' => 'RO Filter Replacement & Servicing',
	'area'    => 'Alkapuri',
	'notes'   => '<script>alert(1)</script>Tap leaking',
	'lat'     => '22.3072',
	'lng'     => '73.1812',
) );
ok( 'Valid doorstep service booking persists sanitized row via $wpdb->insert', ! empty( $valid['success'] ) && count( $GLOBALS['wpdb']->inserted ) === 1 && false === strpos( $GLOBALS['wpdb']->inserted[0]['data']['notes'], '<script>' ) );

// Rate limiting after 5 hits
for ( $i = 0; $i < 4; $i++ ) {
	AD_Universe_Service_Booking::process_booking_payload( array( 'name' => 'Ramesh Patel', 'phone' => '9876543210', 'service' => 'RO', 'area' => 'Alkapuri' ) );
}
$limited = AD_Universe_Service_Booking::process_booking_payload( array( 'name' => 'Ramesh Patel', 'phone' => '9876543210', 'service' => 'RO', 'area' => 'Alkapuri' ) );
ok( 'IP rate limiter blocks 6th service booking within 10 minutes (HTTP 429)', empty( $limited['success'] ) && ( $limited['http_status'] ?? 0 ) === 429 );

// Test 5: SSRF Guard on SaaS Bridge
$ssrf = AD_Universe_Service_Booking::forward_to_saas_api( 'http://evil-external-site.example/hook', array( 'name' => 'Test' ) );
ok( 'SaaS Bridge SSRF guard blocks external off-domain URLs', $ssrf['sync_status'] === 'blocked_external_host' );

// Test 6: WooCommerce Indian GSTIN Validation & HPOS Order Meta
ok( 'Valid Gujarat GSTIN accepted', AD_Universe_WooCommerce_Hooks::is_valid_gstin( '24ABCDE1234F1Z5' ) );
ok( 'Malformed GSTIN rejected', ! AD_Universe_WooCommerce_Hooks::is_valid_gstin( 'INVALID123' ) );

$order = new WC_Order_Mock();
AD_Universe_WooCommerce_Hooks::save_checkout_order_meta( $order, array( 'billing_gstin' => '24abcde1234f1z5', 'ad_delivery_slot' => 'morning' ) );
ok( 'HPOS order meta stores uppercase GSTIN and allowlisted delivery slot', $order->get_meta( '_billing_gstin' ) === '24ABCDE1234F1Z5' && $order->get_meta( '_ad_delivery_slot' ) === 'morning' );

// Test 7: Product Discount Helper & Shortcodes Output + Escaping
$prod = new WC_Product();
ok( 'Discount badge helper calculates accurate rounded percentage (-34%)', ad_universe_get_discount_badge( $prod ) === '-34%' );

$sc_service = do_shortcode( '[ad_service_booking]' );
$sc_amc     = do_shortcode( '[ad_amc_plans]' );
$sc_portals = do_shortcode( '[ad_portal_gateway]' );
// Check 5-Role Login Modal & zero 90-min claim across theme + plugin files
$modals_html = (string) file_get_contents( $theme_dir . '/template-parts/modals.php' );
$has_5_roles = strpos( $modals_html, 'btnRoleCustomer' ) !== false
	&& strpos( $modals_html, 'btnRoleCrm' ) !== false
	&& strpos( $modals_html, 'btnRoleSoftware' ) !== false
	&& strpos( $modals_html, 'btnRoleAdmin' ) !== false
	&& strpos( $modals_html, 'btnRoleTech' ) !== false;
ok( '5-Role Multi-Portal Login Modal includes Customer/CRM/ERP/Admin/Tech forms', $has_5_roles );

$ninety_hits = 0;
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( __DIR__ . '/../wp-content' ) ) as $f ) {
	if ( $f->isFile() && in_array( strtolower( $f->getExtension() ), array( 'php', 'css', 'js' ), true ) ) {
		if ( preg_match( '/90[\s-]*min/i', (string) file_get_contents( $f->getPathname() ) ) ) {
			++$ninety_hits;
		}
	}
}
ok( 'Zero 90-minute SLA text across entire WordPress theme and plugin', $ninety_hits === 0 );

$sc_login     = do_shortcode( '[ad_portal_login]' );
$items_spec = AD_Universe_WooCommerce_Catalog::get_products_spec();
ok( 'Seed catalog spec defines 11 products/plans cleanly', count( $items_spec ) === 11 );
ok( 'Service/AMC/Portal/Login shortcodes render cleanly & old product storefront is removed', strpos( $sc_service, 'ad_submit_service' ) !== false && strpos( $sc_amc, 'Gold Complete AMC' ) !== false && strpos( $sc_portals, 'ad_portal=customer' ) !== false && strpos( $sc_login, 'ADUniverseUI.handleAuthSubmit' ) !== false && ! is_file( $theme_dir . '/template-parts/storefront-app.php' ) );

// Test 8: SEO JSON-LD Schema Graph validity
$schema = AD_Universe_SEO_Schema::build_schema_graph();
$json   = wp_json_encode( $schema );
$dec    = json_decode( $json, true );
ok( 'SEO Schema JSON-LD validates cleanly with LocalBusiness entity', is_array( $dec ) && ! empty( $dec['@graph'][0]['@type'] ) && $dec['@graph'][0]['@type'] === 'LocalBusiness' );

// Test 9: Customizer & Settings Sanitization + Local-vs-Domain Portal URL Resolution
$customizer = new WP_Customize_Manager();
ad_universe_customize_register( $customizer );
$clean_opts = AD_Universe_Admin_Page::sanitize_settings( array( 'portal_mode' => 'wp_local', 'saas_domain' => '', 'helpline' => '<b>+917383576240</b>', 'whatsapp' => '+91-73835 76240', 'bridge_enabled' => '0' ) );
ok( 'Customizer & Admin Settings sanitize inputs safely', isset( $customizer->sections['ad_universe_brand_section'] ) && $clean_opts['helpline'] === '+917383576240' && $clean_opts['whatsapp'] === '917383576240' );

update_option( 'ad_universe_core_settings', $clean_opts );
$local_plat = ad_universe_resolve_portal_url( 'platform' );
$local_cust = ad_universe_resolve_portal_url( 'customer' );
ok( 'Local WP Mode resolves Private Owner URL with hidden ad_owner= token & customer with ?ad_portal=customer', str_contains( $local_plat, 'ad_owner=' ) && ! str_contains( $local_plat, 'ad_portal=platform' ) && str_contains( $local_cust, 'ad_portal=customer' ) );

update_option( 'ad_universe_core_settings', AD_Universe_Admin_Page::sanitize_settings( array( 'portal_mode' => 'saas_bridge', 'saas_domain' => 'https://example-custom-domain.com/' ) ) );
$domain_plat = ad_universe_resolve_portal_url( 'platform' );
ok( 'SaaS Bridge Mode prefixes custom domain cleanly when configured later', $domain_plat === 'https://example-custom-domain.com/platform/login.php' );

$empty_login = AD_Universe_Portal_Auth::attempt_wp_login( '', '', 'customer' );
ok( 'Local Portal Auth rejects empty credentials cleanly (HTTP 422)', empty( $empty_login['success'] ) && ( $empty_login['http_status'] ?? 0 ) === 422 );

// Test 10: All 16 Enterprise DB Table DDLs + Phase 6/9/10/11 Security & Decimal Math + Frontend Portal UI
$all_ddls = AD_Universe_Activator::get_all_table_ddls( 'wp_', '' );
$ddl_ok   = true;
$sqlite2  = new PDO( 'sqlite::memory:' );
$sqlite2->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
foreach ( $all_ddls as $raw_ddl ) {
	$sqlite2->exec( $mysql_to_sqlite( $raw_ddl ) );
}
$tbl_count = (int) $sqlite2->query( "SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name LIKE 'wp_ad_%'" )->fetchColumn();
ok( 'All 46 enterprise AD Universe tables compile cleanly in SQL', $tbl_count === 46, "got {$tbl_count}" );
$v30_tables = array( 'wp_ad_crm_masters', 'wp_ad_installments', 'wp_ad_employee_stock', 'wp_ad_user_permissions' );
$existing_v30 = $sqlite2->query( "SELECT name FROM sqlite_master WHERE type='table' AND name LIKE 'wp_ad_%'" )->fetchAll( PDO::FETCH_COLUMN );
ok( 'All v3.0.0 MYSERVICECRM tables exist in schema', count( array_intersect( $v30_tables, $existing_v30 ) ) === 4, implode( ',', array_diff( $v30_tables, $existing_v30 ) ) );

// Post-login redirect MUST go to Frontend ?ad_portal= instead of wp-admin
$mock_admin_user = new class {
	public array $roles = array( 'administrator' );
	public function has_cap( string $c ): bool { return $c === 'manage_options'; }
};
$mock_tech_user = new class {
	public array $roles = array( 'ad_technician' );
	public function has_cap( string $c ): bool { return false; }
};
$adm_redir  = AD_Universe_Portal_Auth::get_post_login_redirect( $mock_admin_user, 'admin' );
$tech_redir = AD_Universe_Portal_Auth::get_post_login_redirect( $mock_tech_user, 'admin' );
ok( 'Admin login routes to Frontend Portal (?ad_portal=admin) instead of wp-admin; Tech stays locked to technician portal', str_contains( $adm_redir, 'ad_portal=admin' ) && ! str_contains( $adm_redir, 'wp-admin' ) && str_contains( $tech_redir, 'ad_portal=technician' ) );

// Wholesale cost & OTP secrecy + CSV injection neutralization + Server Invoice/Payroll math
$stripped = AD_Universe_Security::strip_wholesale_fields( array( array( 'part_code' => 'P1', 'cost_price' => 500, 'selling_price' => 900 ) ), 'technician' );
$otp_hide = AD_Universe_Security::scope_complaint_otp( array( array( 'ticket_no' => 'T1', 'status' => 'Work Completed', 'completion_otp' => '4821' ) ), 'technician' );
$csv_safe = AD_Universe_Security::sanitize_csv_cell( '=CMD|"/C calc"!A0' );
$inv_calc = AD_Universe_Security::calculate_invoice_totals( array( array( 'qty' => 2.5, 'unit_price' => 400 ) ), 10.0, true, 18.0 );
$pay_zero = AD_Universe_Security::calculate_payroll_amounts( 12000.0, 0, 30, 500.0, 100.0 );
$pay_half = AD_Universe_Security::calculate_payroll_amounts( 12000.0, 15, 30, 500.0, 100.0 );

ok( 'Wholesale cost & unverified OTP hidden from Technicians', ! isset( $stripped[0]['cost_price'] ) && ! isset( $otp_hide[0]['completion_otp'] ) );
ok( 'CSV formula injection neutralized cleanly', $csv_safe[0] === "'" );
ok( 'Server GST invoice & Payroll (0-attendance = ₹0 base) paise-safe math accurate', $inv_calc['grand_total'] === '1062.00' && $pay_zero['base_earned'] === '0.00' && $pay_zero['net_payable'] === '400.00' && $pay_half['base_earned'] === '6000.00' );

// Frontend Enterprise Workspace UI renders for Admin & Technician
$GLOBALS['__test_logged_in'] = true;
$ui_admin = AD_Universe_Portal_UI::render_workspace( 'admin' );
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_technician' );
$ui_tech  = AD_Universe_Portal_UI::render_workspace( 'technician' );
ok( 'Left-Rail Frontend Workspace renders Admin (CRM/Purchase/Accounts/HR) & Privacy-Locked Technician View', str_contains( $ui_admin, 'HR, Payroll, Leaves' ) && str_contains( $ui_admin, 'ad-portal-rail' ) && str_contains( $ui_tech, 'Assigned Complaints &amp; Parts' ) && ! str_contains( $ui_tech, 'Generate Invoice' ) && ! str_contains( $ui_tech, 'Add Customer 360' ) );

ok(
	'Staff dashboard opens dispatch and organizes modules into expandable dropdown accordions',
	str_contains( $ui_admin, 'class="ad-erp-panel ad-dispatch active"' )
	&& str_contains( $ui_admin, 'ad-portal-details ad-nav-module' )
	&& str_contains( $ui_admin, 'data-erp-tab="overview"' )
	&& str_contains( $ui_admin, 'data-erp-tab="purchase"' )
	&& str_contains( $ui_admin, 'data-erp-tab="system"' )
);
ok(
	'Customer creation and service forms use wrapper classes outside ad-block filters',
	str_contains( $ui_admin, 'name="full_name" id="aduCustomerName"' )
	&& str_contains( $ui_admin, 'name="mobile"' )
	&& str_contains( $ui_admin, 'class="universe-form-field"' )
	&& ! str_contains( $ui_admin, 'class="ad-field"' )
	&& ! str_contains( $ui_admin, 'class="ad-divider"' )
);

// Test 11: v1.2.0 Private Owner Gate, Plan Feature Matrix, Tech Privacy Separation, Part-Approval-Before-Bill Gate & Zero Top Nav
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$_GET['ad_portal'] = 'platform';
$blocked_plat_html = AD_Universe_Portal_Auth::render_login_shortcode( array( 'role' => 'platform' ) );
unset( $_GET['ad_portal'] );
ok( 'Private Owner Gate blocks ?ad_portal=platform without secret token', str_contains( $blocked_plat_html, 'Page Not Available' ) );

$silver_feats  = AD_Universe_Security::get_package_default_features( 'silver' );
$premier_feats = AD_Universe_Security::get_package_default_features( 'premier' );
ok( 'Multi-Company Plan Matrix restricts Silver vs Premier (Loyalty disabled on Silver, enabled on Premier)', empty( $silver_feats['loyalty'] ) && ! empty( $premier_feats['loyalty'] ) );

// Check Technician main Complaints tab has ZERO commission string inside erpTab_crm panel
$tech_crm_start = strpos( $ui_tech, 'id="erpTab_crm"' );
$tech_comm_start = strpos( $ui_tech, 'id="erpTab_tech_commission"' );
$tech_crm_slice = ( false !== $tech_crm_start && false !== $tech_comm_start ) ? substr( $ui_tech, $tech_crm_start, $tech_comm_start - $tech_crm_start ) : '';
ok( 'Technician main Complaints view isolates Commission onto its separate page', false !== $tech_comm_start && ! str_contains( strtolower( $tech_crm_slice ), 'commission wallet' ) );

// Check Public Footer / Header / Modals NEVER expose platform_portal or ad_owner secret link
$footer_php = (string) file_get_contents( $theme_dir . '/footer.php' );
$header_php = (string) file_get_contents( $theme_dir . '/header.php' );
ok( 'Public Header/Footer/Modals have zero horizontal top menu and zero leaked Owner link', ! str_contains( $header_php, 'ad-primary-nav' ) && ! str_contains( $footer_php, 'platform_portal' ) && ! str_contains( $modals_html, 'platform_portal' ) );

// Test 12: v4.2.0 Home Slug Routing, Real Logo, Uniform Orange Theme, Distinct Nav & Rich Customer Search + Bottom Complaints
$_SERVER['REQUEST_URI'] = '/home/';
$home_routed_tpl = ad_universe_local_query_template( $theme_dir . '/page.php' );
$_SERVER['REQUEST_URI'] = '/home-page/';
$homepage_routed_tpl = ad_universe_local_query_template( $theme_dir . '/page.php' );
ok( '/home/ and /home-page/ route cleanly to front-page.php animated landing template', basename( $home_routed_tpl ) === 'front-page.php' && basename( $homepage_routed_tpl ) === 'front-page.php' );

$left_rail_php = (string) file_get_contents( $theme_dir . '/template-parts/left-rail-shell.php' );
ok(
	'Real company-logo.png replaces generic AD text box and droplet icon in workspace & public nav',
	str_contains( $ui_admin, 'ad-office-mark has-logo' )
	&& str_contains( $ui_admin, 'company-logo.png' )
	&& ! str_contains( $ui_admin, '<span class="ad-office-mark">AD</span>' )
	&& ! str_contains( $ui_admin, 'fa-droplet" aria-hidden="true"></i></span>' )
	&& str_contains( $left_rail_php, 'company-logo.png' )
);

$css_bundle = (string) file_get_contents( $theme_dir . '/assets/css/theme.css' )
	. (string) file_get_contents( $theme_dir . '/assets/css/dashboard-crm.css' )
	. (string) file_get_contents( $theme_dir . '/assets/css/service-dispatch.css' )
	. (string) file_get_contents( $theme_dir . '/assets/css/home-landing.css' );
$blue_leaks = preg_match( '/#(?:2563eb|0d6efd|1d4ed8|3b82f6|20374e|061a38)/i', $css_bundle );
ok( 'Uniform Orange & Warm Cream design system has zero stray #2563eb/#0d6efd/#20374e/#061a38 CSS accents', 0 === $blue_leaks );

ok(
	'Distinct Portal & Public navigation removes colliding Dashboard/Jobs & Service/Contact routes',
	str_contains( $ui_admin, 'id="erpTab_jobs"' )
	&& str_contains( $ui_admin, 'data-erp-tab="jobs"' )
	&& ! str_contains( $ui_admin, 'data-erp-anchor="adKanbanBoard"' )
	&& str_contains( $left_rail_php, "'service'" )
	&& str_contains( $left_rail_php, "'contact'" )
);

$rich_opts = AD_Universe_Portal_UI::render_customer_options(
	array(
		array(
			'id'            => 7,
			'full_name'     => 'Aadil',
			'customer_code' => 'CUS-1001',
			'mobile'        => '9876543210',
			'area'          => 'Panigat',
			'gstin'         => '24ABCDE1234F1Z5',
		),
	)
);
ok(
	'Customer search dropdown options expose Name, Customer Code, Mobile, Area and GSTIN metadata',
	str_contains( $rich_opts, 'Aadil · CUS-1001 · 9876543210 · Panigat · GSTIN: 24ABCDE1234F1Z5' )
	&& str_contains( $rich_opts, 'data-mobile="9876543210"' )
);

ok(
	'Dispatch dashboard includes bottom searchable All Complaints & 6-Digit OTP table right below Kanban & Queue',
	str_contains( $ui_admin, 'id="adDispatchComplaints"' )
	&& str_contains( $ui_admin, 'id="adDispatchComplaintSearch"' )
	&& str_contains( $ui_admin, 'id="adDispatchComplaintsTable"' )
);

// Test 13: v4.3.0 Image 2 Palette, 1-at-a-Time Entry, Worldwide Cascading Locations, Dedicated Area Column & Appliance Image Upload
ok(
	'Image 2 Warm Charcoal Rail + Warm Linen Cream + Terracotta palette unified across CSS',
	str_contains( $css_bundle, '#b55132' )
	&& str_contains( $css_bundle, '#c15a38' )
	&& str_contains( $css_bundle, '#f4efea' )
	&& str_contains( $css_bundle, '#332e2a' )
);

ok(
	'Customer, Appliance and Ticket registration render one form at a time (no simultaneous multi-pane clutter)',
	str_contains( $ui_admin, 'id="adCrmPaneDirectory"' )
	&& str_contains( $ui_admin, 'id="adCrmPaneCustomer" hidden' )
	&& str_contains( $ui_admin, 'id="adCrmPaneAppliance" hidden' )
	&& str_contains( $ui_admin, 'id="adJobsPaneCreate" hidden' )
	&& str_contains( $ui_admin, 'name="appliance_image"' )
);

$world_json_path = AD_UNIVERSE_CORE_DIR . 'assets/data/world-locations.json';
$world_geo       = is_file( $world_json_path ) ? json_decode( (string) file_get_contents( $world_json_path ), true ) : null;
ok(
	'Worldwide Locations Master JSON ships >= 240 pre-filled countries with India -> Gujarat -> Vadodara + Areas',
	is_array( $world_geo )
	&& isset( $world_geo['c'] ) && count( $world_geo['c'] ) >= 240
	&& in_array( 'Vadodara', $world_geo['c']['India']['Gujarat'] ?? array(), true )
	&& ! empty( $world_geo['a']['Vadodara'] )
	&& str_contains( $ui_admin, 'data-ad-loc-role="country"' )
	&& str_contains( $ui_admin, 'data-ad-loc-role="state"' )
	&& str_contains( $ui_admin, 'data-ad-loc-role="city"' )
	&& str_contains( $ui_admin, 'data-ad-loc-role="area"' )
	&& str_contains( $ui_admin, 'data-ad-loc-role="pincode"' )
);

ok(
	'Dispatch, Jobs and Customer 360 show dedicated Area / Zone column, sub-tabs & bottom complaints list',
	str_contains( $ui_admin, '<th>Area / Zone</th>' )
	&& str_contains( $ui_admin, 'name="area"' )
	&& str_contains( (string) file_get_contents( $theme_dir . '/assets/js/ad-redesign.js' ), 'adCust360BottomComplaints' )
	&& str_contains( (string) file_get_contents( $theme_dir . '/assets/js/ad-redesign.js' ), 'data-c360-subtab' )
);

// Test 14: v4.4.0 Strict 1-Feature-Per-Page, Master Dropdowns, Customer Edit+Credentials, Appliance Sort, Zero-Reload Dispatch, Service/AMC Messaging & Owner Feature Lockout
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array(
			'id'           => 1,
			'company_code' => 'ADU-001',
			'name'         => 'AD Sales & Service',
			'package_tier' => 'custom',
			'features_json' => wp_json_encode( array( 'hr' => false, 'billing' => false, 'customers' => true, 'dashboard' => true, 'complaints' => true, 'masters' => true ) ),
			'status'       => 'active',
			'valid_until'  => gmdate( 'Y-m-d H:i:s', strtotime( '+30 days' ) ),
		);
	}
	return null;
};
$ui_locked    = AD_Universe_Portal_UI::render_workspace( 'admin' );
$hr_denied    = AD_Universe_ERP_API::dispatch( 'generate_payroll', array( 'technician_id' => 1, 'pay_month' => '2026-12' ) );
$bill_denied  = AD_Universe_ERP_API::dispatch( 'create_invoice', array( 'customer_id' => 1, 'unit_price' => 500 ) );
unset( $GLOBALS['__mock_wpdb_row'] );
ok(
	'Owner Feature Lockout completely hides disabled modules from Admin UI AND blocks API calls (403)',
	! str_contains( $ui_locked, 'data-erp-tab="hr"' )
	&& ! str_contains( $ui_locked, 'id="erpTab_hr"' )
	&& ! str_contains( $ui_locked, 'data-erp-tab="billing"' )
	&& ! str_contains( $ui_locked, 'id="erpTab_billing"' )
	&& empty( $hr_denied['success'] ) && 403 === (int) ( $hr_denied['http_status'] ?? 0 )
	&& empty( $bill_denied['success'] ) && 403 === (int) ( $bill_denied['http_status'] ?? 0 )
);

ok(
	'Zero multi-feature side-by-side .ad-erp-two-col blocks remain in Admin workspace & single .ad-subpane active per panel',
	! str_contains( $ui_admin, 'ad-erp-two-col' )
	&& str_contains( $ui_admin, 'id="adHrPanePayroll"' )
	&& str_contains( $ui_admin, 'id="adHrPaneRequests" hidden' )
	&& str_contains( $ui_admin, 'id="adPurPaneDoc"' )
	&& str_contains( $ui_admin, 'id="adPurPaneSupplier" hidden' )
	&& str_contains( $ui_admin, 'id="adInvPaneAddSku"' )
	&& str_contains( $ui_admin, 'id="adInvPaneBom" hidden' )
);

ok(
	'Customer List, Edit Customer, Customer ID/Password, Appliance Active/Deactivate, Ticket Appliance Select & Service/AMC Messaging present',
	str_contains( $ui_admin, 'id="adCrmPaneEditCustomer" hidden' )
	&& str_contains( $ui_admin, 'id="adCrmPaneCredentials" hidden' )
	&& str_contains( $ui_admin, 'id="adCrmPaneApplianceList" hidden' )
	&& str_contains( $ui_admin, 'id="adJobApplianceSelect"' )
	&& str_contains( $ui_admin, 'id="erpTab_service_messages"' )
	&& str_contains( $ui_admin, 'id="adMsgPaneReminders"' )
	&& str_contains( $ui_admin, 'id="adMsgPaneTemplates" hidden' )
	&& str_contains( (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/views/dispatch.php' ), 'submitDispatchAssign' )
	&& str_contains( (string) file_get_contents( $theme_dir . '/assets/js/service-dispatch.js' ), 'AD_DISPATCH_LIVE_UPDATE' )
	&& str_contains( $ui_admin, 'data-erp-subarg="oem"' )
);

// Test 15: v4.5.0 Field Ops Stealth Duty, Category Tech Specialization, Tech Mobile Dossier, Pure Commission, Map Assign, Services Calendar Bulk Allocate/Notify, Manufacturing BOM & Tenant Isolation
ok(
	'Stealth Tech Start Duty removes visible Share Live GPS text & Duty & GPS nav label, keeping Tech Commission strictly customer-name only',
	str_contains( $ui_tech, 'Start Duty' )
	&& ! str_contains( $ui_tech, 'Share Live GPS Pin' )
	&& ! str_contains( $ui_tech, 'Duty &amp; GPS' )
	&& str_contains( $ui_tech, 'id="adTechCommissionTable"' )
	&& str_contains( $ui_tech, 'Customer Name' )
	&& str_contains( $ui_tech, 'id="adTechJobModal"' )
	&& str_contains( $ui_tech, 'bulkAcceptTechJobs' )
	&& str_contains( (string) file_get_contents( $theme_dir . '/assets/js/theme.js' ), 'openTechJobDossier' )
);

$easy_pw = AD_Universe_Security::build_easy_customer_password( 'Ramesh Patel', '9876543210' );
ok(
	'Easy Customer Password format, Company Upload Subdir & Manufacturing feature gate work cleanly',
	'Ramesh@3210' === $easy_pw
	&& str_contains( AD_Universe_Security::get_company_upload_subdir( 1 ), 'ad-universe/companies/' )
	&& array_key_exists( 'manufacturing', AD_Universe_Security::get_all_feature_keys() )
	&& AD_Universe_Security::get_op_feature_key( 'save_manufacturing_order' ) === 'manufacturing'
	&& AD_Universe_Security::get_op_feature_key( 'allocate_bulk_services' ) === 'services'
);

$theme_css = (string) file_get_contents( $theme_dir . '/assets/css/theme.css' );
$c360_css  = (string) file_get_contents( $theme_dir . '/assets/css/customer-360.css' );
$erp_src   = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/class-ad-erp-api.php' );
ok(
	'Logo box background removed, Customer 360 shows 3 appliances before scroll, Dispatch Map/Services Calendar/Manufacturing rendered & Bookings query isolated by company_id',
	str_contains( $theme_css, 'background: transparent !important' )
	&& str_contains( $c360_css, '326px' )
	&& str_contains( $ui_admin, 'id="adDispatchTechStatusSwitch"' )
	&& str_contains( $ui_admin, 'openDispatchMapModal' )
	&& str_contains( $ui_admin, 'id="adSvcPaneCalendar"' )
	&& str_contains( $ui_admin, 'bulkAllocateScheduledServices' )
	&& str_contains( $ui_admin, 'notifySelectedScheduledServices' )
	&& str_contains( $ui_admin, 'id="erpTab_manufacturing"' )
	&& str_contains( $ui_admin, 'downloadCustomerCsvTemplate' )
	&& str_contains( $erp_src, 'FROM {$p}ad_service_bookings WHERE company_id = %d' )
);

// Test 16: Security & IDOR Audit Guards (Cross-Customer/Tech/Tenant Ownership Enforcement)
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array( 'id' => 99, 'company_id' => 1, 'customer_id' => 777, 'ticket_no' => 'TKT-26-IDOR', 'status' => 'Assigned' );
	}
	return null;
};
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => str_contains( $q, 'ad_customers' ) ? 111 : 0; // Authenticated customer=111 != 777
$idor_msg = AD_Universe_ERP_API::dispatch( 'add_complaint_message', array( 'complaint_id' => 99, 'message_text' => 'Hi' ) );

$GLOBALS['__test_wp_roles'] = array( 'ad_technician' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_inventory' ) ) {
		return array( 'id' => 5, 'selling_price' => 500 );
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array( 'id' => 88, 'company_id' => 1, 'technician_id' => 22, 'status' => 'Accepted' );
	}
	if ( str_contains( $q, 'ad_pm_schedules' ) ) {
		return array( 'id' => 88, 'company_id' => 1, 'technician_id' => 22, 'status' => 'pending', 'visit_counted' => 0 );
	}
	return null;
};
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => str_contains( $q, 'ad_technicians' ) ? 11 : 0; // Authenticated tech=11 != 22
$idor_part = AD_Universe_ERP_API::dispatch( 'submit_part', array( 'complaint_id' => 88, 'item_id' => 5, 'qty' => 1 ) );
$idor_pm   = AD_Universe_ERP_API::dispatch( 'complete_pm_visit', array( 'pm_id' => 88 ) );

$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_customers' ) ) {
		return array( 'id' => 111, 'area' => 'Alkapuri', 'city' => 'Vadodara', 'lat' => 22.3, 'lng' => 73.1 );
	}
	return null;
};
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => str_contains( $q, 'ad_customers' ) ? 111 : 0; // Customer does not own appliance_id=999
$idor_app = AD_Universe_ERP_API::dispatch( 'book_complaint', array( 'problem_description' => 'Leak', 'appliance_id' => 999 ) );
$GLOBALS['__mock_wpdb_row'] = null;
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => 0;

$suite_src = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/class-ad-suite-api.php' );
$adm_src   = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/class-ad-admin-page.php' );
ok(
	'IDOR & Multi-Tenant Guards block cross-customer complaint messages, cross-tech parts/PM, foreign appliance booking & HR impersonation',
	(int) ( $idor_msg['http_status'] ?? 0 ) === 403
	&& (int) ( $idor_part['http_status'] ?? 0 ) === 403
	&& (int) ( $idor_pm['http_status'] ?? 0 ) === 403
	&& (int) ( $idor_app['http_status'] ?? 0 ) === 403
	&& str_contains( $suite_src, "\$req_tid = 'technician' === \$role" )
	&& str_contains( $suite_src, 'Cannot modify user permissions across company boundaries.' )
	&& str_contains( $adm_src, "WHERE company_id = %d" )
);

// Test 17: Module 1 — Clean Subpath Routing, Seat Limits, Free-on-Deactivate, Owner Plans/Leads & Company Admin Custom RBAC
$_SERVER['REQUEST_URI'] = '/acme-ro/crm';
unset( $_GET['ad_portal'] );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array( 'id' => 2, 'company_slug' => 'acme-ro', 'max_users' => 5, 'status' => 'active', 'is_trial' => 0 );
	}
	return null;
};
$resolved_row    = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
$resolved_cid    = (int) ( $resolved_row['id'] ?? 0 );
$resolved_portal = (string) ( $_GET['ad_portal'] ?? '' );
$_SERVER['REQUEST_URI'] = '/';
unset( $_GET['ad_portal'] );
ok( 'Clean multi-tenant subpath routing /acme-ro/crm resolves company_id=2 and portal=crm', 2 === $resolved_cid && 'crm' === $resolved_portal );

// Active Member Seat Pool = 5 (3 staff + 2 techs; customer ignored); blocking 6th staff user & freeing seat on deactivate
$mk_u = static function ( int $id, string $login, array $roles, int $cid, string $active = '1' ): object {
	update_user_meta( $id, '_ad_company_id', (string) $cid );
	update_user_meta( $id, '_ad_user_active', $active );
	$o = new stdClass();
	$o->ID = $id;
	$o->user_login = $login;
	$o->display_name = ucfirst( $login );
	$o->user_email = $login . '@acme.test';
	$o->roles = $roles;
	return $o;
};
$GLOBALS['__mock_wp_users'] = array(
	$mk_u( 21, 'acme_admin', array( 'administrator' ), 2, '1' ),
	$mk_u( 22, 'acme_crm1', array( 'ad_crm' ), 2, '1' ),
	$mk_u( 23, 'acme_bill1', array( 'ad_billing' ), 2, '1' ),
	$mk_u( 29, 'acme_cust1', array( 'ad_customer' ), 2, '1' ), // excluded from member limit
	$mk_u( 99, 'other_staff', array( 'ad_crm' ), 1, '1' ),      // other company
);
$GLOBALS['__test_uid']      = 21;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array( 'id' => 2, 'name' => 'Acme RO', 'company_code' => 'ACME02', 'max_users' => 5, 'status' => 'active', 'is_trial' => 0 );
	}
	if ( str_contains( $q, 'ad_custom_roles' ) ) {
		return array(
			'id'               => 77,
			'company_id'       => 2,
			'role_name'        => 'Support Desk Only',
			'permissions_json' => json_encode( array( 'complaints' => array( 'view' => true, 'create' => true ), 'billing' => array( 'view' => false, 'create' => false, 'export' => false ) ) ),
		);
	}
	return null;
};
$GLOBALS['__mock_wpdb_results'] = array();
add_filter( 'ad_mock_noop', '__return_true' ); // ensure closure filter harmless
// Inject 2 active technician rows for company #2 by mocking get_results inside get_company_seat_usage via AD_Mock_WPDB
$orig_wpdb = $wpdb;
$wpdb = new class( $orig_wpdb ) {
	private $inner;
	public string $prefix = 'wp_';
	public int $insert_id = 1;
	public function __construct( $i ) { $this->inner = $i; }
	public function prepare( string $q, ...$a ): string { return $this->inner->prepare( $q, ...$a ); }
	public function query( string $q ) { return $this->inner->query( $q ); }
	public function get_var( string $q ) { return $this->inner->get_var( $q ); }
	public function get_row( string $q, string $o = ARRAY_A ) { return $this->inner->get_row( $q, $o ); }
	public function insert( string $t, array $d ) { return $this->inner->insert( $t, $d ); }
	public function update( string $t, array $d, array $w ) { return $this->inner->update( $t, $d, $w ); }
	public function delete( string $t, array $w ) { return $this->inner->delete( $t, $w ); }
	public function get_results( string $q, string $o = ARRAY_A ): array {
		if ( str_contains( $q, 'ad_technicians' ) ) {
			return array(
				array( 'id' => 501, 'wp_user_id' => 0, 'full_name' => 'Tech One', 'mobile' => '9999900001', 'status' => 'active', 'is_active' => 1 ),
				array( 'id' => 502, 'wp_user_id' => 0, 'full_name' => 'Tech Two', 'mobile' => '9999900002', 'status' => 'active', 'is_active' => 1 ),
			);
		}
		return array();
	}
};

$seat_block_res = AD_Universe_ERP_API::dispatch(
	'create_portal_user',
	array( 'username' => 'extra_crm', 'display_name' => 'Extra Staff', 'email' => 'extra@acme.test', 'password' => 'Pass@12345', 'wp_role' => 'ad_crm' )
);
$cust_zero_seat = AD_Universe_ERP_API::dispatch(
	'create_portal_user',
	array( 'username' => 'free_cust', 'display_name' => 'Free Customer', 'email' => 'fc@acme.test', 'password' => 'Pass@12345', 'wp_role' => 'ad_customer' )
);
$deact_res = AD_Universe_ERP_API::dispatch( 'toggle_staff_status', array( 'target_user_id' => 22, 'is_active' => 0 ) );
$seat_freed_ok = AD_Universe_ERP_API::dispatch(
	'create_portal_user',
	array( 'username' => 'reopened_crm', 'display_name' => 'Freed Seat Staff', 'email' => 'freed@acme.test', 'password' => 'Pass@12345', 'wp_role' => 'ad_crm' )
);
ok(
	'Member limit enforces active CRM+Billing+Tech pool (blocks 6th staff w/ 409, exempts customers, frees seat immediately on deactivate)',
	(int) ( $seat_block_res['http_status'] ?? 0 ) === 409
	&& ! empty( $cust_zero_seat['success'] )
	&& ! empty( $deact_res['success'] )
	&& ! empty( $seat_freed_ok['success'] )
);

// Custom Role RBAC + Cross-Company IDOR Prevention
$assign_ok   = AD_Universe_ERP_API::dispatch( 'assign_staff_custom_role', array( 'target_user_id' => 23, 'role_id' => 77 ) );
$assign_idor = AD_Universe_ERP_API::dispatch( 'assign_staff_custom_role', array( 'target_user_id' => 99, 'role_id' => 77 ) );
$GLOBALS['__test_uid']      = 23;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_billing' );
$rbac_block  = AD_Universe_ERP_API::dispatch( 'create_invoice', array( 'doc_type' => 'Sales Invoice', 'customer_id' => 1, 'unit_price' => 500 ) );
$rbac_allow  = AD_Universe_ERP_API::dispatch( 'save_custom_role', array( 'role_name' => 'HijackAttempt' ) );
$wpdb = $orig_wpdb;
$GLOBALS['__test_uid'] = 1;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$GLOBALS['__mock_wp_users'] = array();
$GLOBALS['__mock_wpdb_row'] = null;
$suite_ui_src = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/class-ad-suite-ui.php' );
$modal_src    = (string) file_get_contents( __DIR__ . '/../wp-content/themes/ad-universe-theme/template-parts/modals.php' );
ok(
	'Custom Role RBAC blocks denied billing.create (403), blocks cross-company role assign IDOR (403), exposes Owner Plan/Lead/Log/Profile UI & excludes Owner tab from Staff modal',
	! empty( $assign_ok['success'] )
	&& (int) ( $assign_idor['http_status'] ?? 0 ) === 403
	&& (int) ( $rbac_block['http_status'] ?? 0 ) === 403
	&& (int) ( $rbac_allow['http_status'] ?? 0 ) === 403
	&& str_contains( $suite_ui_src, 'adOwnPanePlans' )
	&& str_contains( $suite_ui_src, 'adOwnPaneOwnerLeads' )
	&& str_contains( $suite_ui_src, 'adOwnerLogSevSel' )
	&& str_contains( $suite_ui_src, 'adOwnPaneProfile' )
	&& ! str_contains( $modal_src, 'btnRoleOwner' )
	&& ! str_contains( $modal_src, 'panelOwner' )
	&& ! str_contains( $modal_src, 'Sign In to Owner Platform' )
);

// Test 18: Phase 1 Fix — Dedicated /owner-portal & ?ad_portal=owner, First-Time Setup Lock, Zero Company Code, Change Password & Forgot/Reset OTP/Recovery Key
$_SERVER['REQUEST_URI'] = '/owner-portal';
unset( $_GET['ad_portal'], $_GET['ad_owner'] );
$is_owner_path = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
$_SERVER['REQUEST_URI'] = '/';
$_GET['ad_portal'] = 'owner';
$is_owner_qs   = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
$_GET['ad_portal'] = 'crm';
$is_owner_crm  = function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request();
unset( $_GET['ad_portal'] );
ok( 'Dedicated Owner URL routing matches /owner-portal and ?ad_portal=owner while ignoring staff routes', $is_owner_path && $is_owner_qs && ! $is_owner_crm );

// Reset bootstrap state to test First-Time Setup screen & post-setup permanent lock
delete_option( 'ad_owner_bootstrapped' );
delete_user_meta( 1, '_ad_owner_verified' );
$GLOBALS['__mock_wp_users']  = array();
$GLOBALS['__test_logged_in'] = false;
$setup_html = AD_Universe_Portal_Auth::render_login_shortcode( array( 'role' => 'owner' ) );
ok(
	'Unconfigured DB renders First-Time Owner Setup card with zero Company Code field',
	str_contains( $setup_html, 'adOwnerSetupForm' )
	&& str_contains( $setup_html, 'Create Platform Owner Account' )
	&& ! str_contains( $setup_html, 'adLoginCompanyCode' )
	&& ! str_contains( $setup_html, 'Company Code' )
);

// Execute First-Time Owner Setup via AJAX handler
$_POST = array(
	'owner_name'       => 'Rajesh Owner',
	'owner_email'      => 'rajesh.owner@aduniverse.test',
	'owner_username'   => 'rajesh_owner',
	'password'         => 'OwnerMaster@2026',
	'confirm_password' => 'OwnerMaster@2026',
);
AD_Universe_Portal_Auth::handle_owner_first_setup();
$setup_json = $GLOBALS['__last_json'] ?? array();
$rec_key1   = (string) ( $setup_json['data']['recovery_key'] ?? '' );

// Repeat call MUST lock & return HTTP 403; Owner Login card MUST appear instead of Setup
AD_Universe_Portal_Auth::handle_owner_first_setup();
$lock_json = $GLOBALS['__last_json'] ?? array();
$owner_u   = new stdClass();
$owner_u->ID         = 200;
$owner_u->user_login = 'rajesh_owner';
$owner_u->user_email = 'rajesh.owner@aduniverse.test';
$owner_u->user_pass  = wp_hash_password( 'OwnerMaster@2026' );
$owner_u->display_name = 'Rajesh Owner';
$owner_u->roles      = array( 'administrator' );
$GLOBALS['__mock_admin_uids'][200] = true;
update_user_meta( 200, '_ad_owner_verified', '1' );
$GLOBALS['__mock_wp_users'] = array( $owner_u );
$GLOBALS['__test_logged_in'] = false;
$owner_login_html = AD_Universe_Portal_Auth::render_login_shortcode( array( 'role' => 'owner' ) );
ok(
	'First-Time Setup locks permanently (403 on retry) & renders Dedicated Owner Login (zero Setup/Company Code)',
	! empty( $setup_json['success'] )
	&& str_starts_with( $rec_key1, 'ADRK-' )
	&& (int) ( $lock_json['status'] ?? 0 ) === 403
	&& ! str_contains( $owner_login_html, 'adOwnerSetupForm' )
	&& str_contains( $owner_login_html, 'adOwnerDedicatedLoginForm' )
	&& str_contains( $owner_login_html, 'adOwnerForgotCard' )
	&& ! str_contains( $owner_login_html, 'Company Code' )
);

// Test Owner Forgot/Reset via Email OTP + Recovery Key + Wrong Password + In-Console Change Password
$GLOBALS['__wp_mails'] = array();
$_POST = array( 'email' => 'rajesh.owner@aduniverse.test' );
AD_Universe_Portal_Auth::handle_owner_forgot_request();
$last_mail = end( $GLOBALS['__wp_mails'] );
preg_match( '/([0-9]{6})/', (string) ( $last_mail['b'] ?? $last_mail['body'] ?? '' ), $otp_m );
$mail_otp = (string) ( $otp_m[1] ?? '' );

$_POST = array(
	'reset_mode'       => 'email_otp',
	'identifier'       => 'rajesh.owner@aduniverse.test',
	'otp'              => '000000',
	'new_password'     => 'ResetPass@2026',
	'confirm_password' => 'ResetPass@2026',
);
AD_Universe_Portal_Auth::handle_owner_forgot_reset();
$bad_otp_res = $GLOBALS['__last_json'] ?? array();

$_POST['otp'] = $mail_otp ?: '999999';
if ( '' !== $mail_otp ) {
	AD_Universe_Portal_Auth::handle_owner_forgot_reset();
	$ok_otp_res = $GLOBALS['__last_json'] ?? array();
} else {
	$ok_otp_res = array( 'success' => false );
}

// Also test Recovery Key reset (single-use ADRK) and In-Console Change Password
$_POST = array(
	'reset_mode'       => 'recovery_admin',
	'identifier'       => 'rajesh_owner',
	'recovery_key'     => $rec_key1,
	'new_password'     => 'OwnerRec@2026',
	'confirm_password' => 'OwnerRec@2026',
);
AD_Universe_Portal_Auth::handle_owner_forgot_reset();
$ok_rec_res = $GLOBALS['__last_json'] ?? array();
// Replay of single-use Recovery Key MUST fail (403)
AD_Universe_Portal_Auth::handle_owner_forgot_reset();
$replay_rec_res = $GLOBALS['__last_json'] ?? array();

// In-console Owner Change Password + Non-Owner IDOR Reject
$owner_u->user_pass = wp_hash_password( 'OwnerRec@2026' );
$GLOBALS['__test_uid']       = 200;
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__test_is_admin']  = true;
$GLOBALS['__test_wp_roles']  = array( 'administrator' );
$chg_bad  = AD_Universe_Suite_API::dispatch( 'owner_change_password', array( 'current_password' => 'WrongPass1', 'new_password' => 'NewMaster@99', 'confirm_password' => 'NewMaster@99' ), 'platform', 1, 200 );
$chg_ok   = AD_Universe_Suite_API::dispatch( 'owner_change_password', array( 'current_password' => 'OwnerRec@2026', 'new_password' => 'NewMaster@99', 'confirm_password' => 'NewMaster@99' ), 'platform', 1, 200 );
$rot_ok   = AD_Universe_Suite_API::dispatch( 'owner_rotate_recovery_key', array(), 'platform', 1, 200 );
$GLOBALS['__test_uid']      = 22;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
$chg_idor = AD_Universe_Suite_API::dispatch( 'owner_change_password', array( 'current_password' => 'OwnerRec@2026', 'new_password' => 'HijackPass99', 'confirm_password' => 'HijackPass99' ), 'crm', 1, 22 );
$GLOBALS['__test_uid'] = 1;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$GLOBALS['__mock_wp_users'] = array();
ok(
	'Owner Forgot OTP + single-use ADRK Recovery + In-Console Change Password & Non-Owner IDOR block verified',
	! empty( $mail_otp )
	&& (int) ( $bad_otp_res['status'] ?? 0 ) === 403
	&& ! empty( $ok_otp_res['success'] )
	&& ! empty( $ok_rec_res['success'] )
	&& (int) ( $replay_rec_res['status'] ?? 0 ) === 403
	&& (int) ( $chg_bad['http_status'] ?? 0 ) === 403
	&& ! empty( $chg_ok['success'] )
	&& str_starts_with( (string) ( $rot_ok['recovery_key'] ?? '' ), 'ADRK-' )
	&& (int) ( $chg_idor['http_status'] ?? 0 ) === 403
);

// Test 19: Phase 1 Owner Panel Verification — Custom-Plan Trial Conversion + Explicit Valid Until & Safe Company Code Data Reset
if ( isset( $orig_wpdb ) && $orig_wpdb instanceof AD_Mock_WPDB ) {
	$wpdb = $orig_wpdb;
}
$wpdb->inserted = array();
$wpdb->updated  = array();
$wpdb->deleted  = array();
$GLOBALS['__test_uid']       = 200;
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__test_is_admin']  = true;
$GLOBALS['__test_wp_roles']  = array( 'administrator' );
update_user_meta( 200, '_ad_owner_verified', '1' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array(
			'id'            => 2,
			'name'          => 'Trial PureWater Co',
			'company_code'  => 'CO-TRIAL1',
			'company_slug'  => 'trial-purewater',
			'package_tier'  => 'enterprise',
			'max_users'     => 10,
			'max_branches'  => 2,
			'is_trial'      => 1,
			'status'        => 'trial',
			'features_json' => '{"crm":true}',
		);
	}
	if ( str_contains( $q, 'ad_subscription_plans' ) && str_contains( $q, '77' ) ) {
		return array(
			'id'            => 77,
			'plan_name'     => 'Growth Pro Plan',
			'plan_code'     => 'PLAN-GROWTH',
			'max_users'     => 15,
			'max_branches'  => 4,
			'duration_days' => 365,
			'features_json' => json_encode( array( 'crm' => true, 'billing' => true, 'amc' => true, 'hr' => false ) ),
		);
	}
	return null;
};

// Non-owner guard on convert_trial_company
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
$conv_idor = AD_Universe_Suite_API::dispatch( 'convert_trial_company', array( 'company_id' => 2, 'plan_id' => 77 ), 'crm', 2, 22 );
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );

// Unknown custom plan_id rejected (404)
$conv_missing_plan = AD_Universe_Suite_API::dispatch( 'convert_trial_company', array( 'company_id' => 2, 'plan_id' => 999 ), 'platform', 1, 200 );

// Valid custom plan conversion with explicit valid_until date
$conv_ok = AD_Universe_Suite_API::dispatch(
	'convert_trial_company',
	array(
		'company_id'    => 2,
		'plan_id'       => 77,
		'valid_until'   => '2028-06-30',
		'billing_cycle' => 'annual',
	),
	'platform',
	1,
	200
);
$conv_comp_upd = array_values( array_filter( $wpdb->updated, static fn( $u ) => str_contains( $u['table'], 'ad_companies' ) ) );
$conv_lead_qry = array_values( array_filter( $wpdb->queries, static fn( $q ) => str_contains( $q, 'ad_owner_leads' ) && str_contains( $q, 'Won - Paid' ) ) );
$conv_audit    = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_audit_logs' ) && 'TRIAL_CONVERTED_TO_PAID' === ( $i['data']['action'] ?? '' ) ) );

// Safe Company Data Reset: wrong confirm_code -> 422, exact company_code -> clears 33 company-scoped tables, preserves ad_companies/users/roles, logs Company Data Reset by Owner
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
$rst_idor = AD_Universe_Suite_API::dispatch( 'reset_company_data', array( 'company_id' => 2, 'confirm_code' => 'CO-TRIAL1' ), 'crm', 2, 22 );
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );

$wpdb->deleted  = array();
$wpdb->inserted = array();
$rst_bad_code   = AD_Universe_Suite_API::dispatch( 'reset_company_data', array( 'company_id' => 2, 'confirm_code' => 'WRONG-CODE' ), 'platform', 1, 200 );
$rst_ok         = AD_Universe_Suite_API::dispatch( 'reset_company_data', array( 'company_id' => 2, 'confirm_code' => 'co-trial1' ), 'platform', 1, 200 );

$deleted_tables   = array_map( static fn( $d ) => $d['table'], $wpdb->deleted );
$all_scoped_cid2  = ! empty( $wpdb->deleted ) && count( array_filter( $wpdb->deleted, static fn( $d ) => (int) ( $d['where']['company_id'] ?? 0 ) !== 2 ) ) === 0;
$preserved_core   = ! in_array( 'wp_ad_companies', $deleted_tables, true ) && ! in_array( 'wp_ad_custom_roles', $deleted_tables, true ) && ! in_array( 'wp_users', $deleted_tables, true );
$rst_audit_rows   = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_audit_logs' ) && 'COMPANY_DATA_RESET' === ( $i['data']['action'] ?? '' ) ) );
$rst_audit_detail = (string) ( $rst_audit_rows[0]['data']['details'] ?? '' );
$suite_ui_p1_src  = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/class-ad-suite-ui.php' );
$GLOBALS['__mock_wpdb_row'] = null;

ok(
	'Phase 1 Owner Panel: Custom Plan Trial Conversion + Explicit Valid Until & Safe Company-Code Data Reset verified',
	(int) ( $conv_idor['http_status'] ?? 0 ) === 403
	&& (int) ( $conv_missing_plan['http_status'] ?? 0 ) === 404
	&& ! empty( $conv_ok['success'] )
	&& 0 === (int) ( $conv_comp_upd[0]['data']['is_trial'] ?? 1 )
	&& 'active' === ( $conv_comp_upd[0]['data']['status'] ?? '' )
	&& 77 === (int) ( $conv_comp_upd[0]['data']['plan_id'] ?? 0 )
	&& 15 === (int) ( $conv_comp_upd[0]['data']['max_users'] ?? 0 )
	&& '2028-06-30 23:59:59' === ( $conv_comp_upd[0]['data']['valid_until'] ?? '' )
	&& ! empty( $conv_lead_qry )
	&& ! empty( $conv_audit )
	&& (int) ( $rst_idor['http_status'] ?? 0 ) === 403
	&& (int) ( $rst_bad_code['http_status'] ?? 0 ) === 422
	&& ! empty( $rst_ok['success'] )
	&& count( $deleted_tables ) === 36
	&& in_array( 'wp_ad_technicians', $deleted_tables, true )
	&& in_array( 'wp_ad_customers', $deleted_tables, true )
	&& in_array( 'wp_ad_complaints', $deleted_tables, true )
	&& in_array( 'wp_ad_inventory', $deleted_tables, true )
	&& in_array( 'wp_ad_invoices', $deleted_tables, true )
	&& $all_scoped_cid2
	&& $preserved_core
	&& str_contains( $rst_audit_detail, 'Company Data Reset by Owner' )
	&& str_contains( $suite_ui_p1_src, 'adConvertTrialModal' )
	&& str_contains( $suite_ui_p1_src, 'adResetCompanyModal' )
	&& str_contains( $suite_ui_p1_src, 'Convert to Paid / Activate Plan' )
	&& str_contains( $suite_ui_p1_src, 'Reset Company Data' )
	&& str_contains( $suite_ui_p1_src, 'Company Data Reset by Owner' )
);

// Test 20: Module 2 — Technician Mobile-First Portal Redesign (Stealth Duty/15s Silent GPS, Pre-Accept PII Lock, 5-Step Flow, Auto QR & Clean Commission + Daily Reset)
$GLOBALS['__test_uid']       = 55;
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__test_is_admin']  = false;
$GLOBALS['__test_wp_roles']  = array( 'ad_technician' );
update_user_meta( 55, '_ad_company_id', '1' );
update_user_meta( 55, '_ad_user_active', '1' );
$orig_var_fn = $GLOBALS['__mock_wpdb_var'];
$orig_row_fn = $GLOBALS['__mock_wpdb_row'];
$orig_res_fn = $GLOBALS['__mock_wpdb_results'];

$m2_today_ymd     = substr( (string) current_time( 'mysql' ), 0, 10 ) ?: gmdate( 'Y-m-d' );
$m2_yesterday_ymd = gmdate( 'Y-m-d', strtotime( $m2_today_ymd . ' -1 day' ) );
$m2_job_status    = 'Assigned';
$m2_job_otp       = '654321';

$wpdb->inserted = array();
$wpdb->updated  = array();
$wpdb->queries  = array();
$GLOBALS['__mock_wpdb_var'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return 11;
	}
	return 0;
};
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) use ( &$m2_job_status, &$m2_job_otp ) {
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return array( 'id' => 11, 'wp_user_id' => 55, 'full_name' => 'Rahul Tech', 'is_active' => 1, 'is_online' => 0, 'commission_pct' => 10, 'wallet_balance' => 500, 'status' => 'active' );
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array(
			'id'                  => 301,
			'company_id'          => 1,
			'ticket_no'           => 'TKT-M2-301',
			'customer_id'         => 88,
			'appliance_id'        => 0,
			'technician_id'       => 11,
			'area'                => 'Alkapuri',
			'problem_category'    => 'Low Water Flow',
			'problem_description' => 'Membrane choke check',
			'custom_fields_json'  => '{"approx_cost":350}',
			'status'              => $m2_job_status,
			'completion_otp'      => $m2_job_otp,
			'otp_verified_at'     => null,
			'closed_at'           => null,
			'razorpay_link'       => '',
		);
	}
	if ( str_contains( $q, 'ad_inventory' ) ) {
		return array( 'id' => 91, 'selling_price' => 850, 'name' => 'Membrane 80 GPD' );
	}
	if ( str_contains( $q, 'ad_hr_attendance' ) ) {
		return array( 'id' => 404, 'technician_id' => 11, 'att_date' => gmdate( 'Y-m-d' ) );
	}
	return null;
};
$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) use ( $m2_today_ymd, $m2_yesterday_ymd ) {
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array(
			array(
				'id' => 301, 'company_id' => 1, 'ticket_no' => 'TKT-M2-301', 'customer_id' => 88, 'technician_id' => 11,
				'status' => 'Assigned', 'completion_otp' => '654321', 'dispatch_customer' => 'Ramesh Patel', 'dispatch_area' => 'Alkapuri',
				'dispatch_city' => 'Vadodara', 'dispatch_state' => 'Gujarat', 'cust_mobile' => '9876543210', 'cust_address' => 'Secret Street 42',
				'cust_lat' => '22.31', 'cust_lng' => '73.18', 'app_serial' => 'SN-SECRET-1', 'razorpay_link' => 'https://rzp.io/i/secret',
				'problem_category' => 'Low Water Flow', 'problem_description' => 'Filter service', 'updated_at' => $m2_today_ymd . ' 09:00:00',
			),
			array(
				'id' => 302, 'company_id' => 1, 'ticket_no' => 'TKT-M2-DONE-TODAY', 'customer_id' => 89, 'technician_id' => 11,
				'status' => 'Closed', 'completion_otp' => '112233', 'dispatch_customer' => 'Today Done Cust', 'dispatch_area' => 'Gotri',
				'cust_mobile' => '9825011223', 'cust_address' => 'Gotri Road', 'problem_category' => 'RO Service',
				'closed_at' => $m2_today_ymd . ' 11:30:00', 'collected_amount' => 1200,
			),
			array(
				'id' => 303, 'company_id' => 1, 'ticket_no' => 'TKT-M2-DONE-YESTERDAY', 'customer_id' => 90, 'technician_id' => 11,
				'status' => 'Closed', 'completion_otp' => '223344', 'dispatch_customer' => 'Yesterday Cust', 'dispatch_area' => 'Manjalpur',
				'cust_mobile' => '9825099887', 'cust_address' => 'Manjalpur', 'problem_category' => 'Geyser',
				'closed_at' => $m2_yesterday_ymd . ' 18:45:00', 'collected_amount' => 950,
			),
		);
	}
	if ( str_contains( $q, 'ad_invoices' ) ) {
		return array(
			array( 'customer_name' => 'Ramesh Patel', 'bill_amount' => 1200, 'created_at' => $m2_today_ymd . ' 12:00:00' ),
			array( 'customer_name' => 'Suresh Shah', 'bill_amount' => 2500, 'created_at' => $m2_yesterday_ymd . ' 16:00:00' ),
		);
	}
	return array();
};

// 1) Payload PII lock on Assigned job & Daily Reset hiding yesterday's completed job
$m2_dash = AD_Universe_ERP_API::get_dashboard_data( 'technician', 1, 55 );
$m2_cps  = $m2_dash['complaints'] ?? array();
$m2_tickets = array_column( $m2_cps, 'ticket_no' );
$m2_locked_job = array_values( array_filter( $m2_cps, static fn( $c ) => 'TKT-M2-301' === $c['ticket_no'] ) )[0] ?? array();

// 2) Step 1 Lock Guards: before Accept, detail(409), part(409), jump to In Repair(409) must ALL be blocked
$m2_pre_detail = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 301 ) );
$m2_pre_part   = AD_Universe_ERP_API::dispatch( 'submit_part', array( 'complaint_id' => 301, 'item_id' => 91, 'qty' => 1 ) );
$m2_pre_status = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 301, 'status' => 'In Repair' ) );

// 3) Step 1 Bulk Accept -> Step 2 On the Way -> Step 3 Add Part -> Step 4 Service Charge + Razorpay -> Step 5 OTP Close
$m2_bulk = AD_Universe_ERP_API::dispatch( 'bulk_accept_complaints', array( 'complaint_ids' => '301' ) );
$m2_job_status = 'Accepted';
$m2_step2 = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 301, 'status' => 'On the Way', 'service_charge' => 450, 'collected_amount' => 1300, 'payment_mode' => 'Razorpay Link' ) );
$m2_step3 = AD_Universe_ERP_API::dispatch( 'submit_part', array( 'complaint_id' => 301, 'item_id' => 91, 'qty' => 1 ) );
$m2_bad_otp = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 301, 'status' => 'Closed', 'close_after_otp' => 1, 'otp' => '000000' ) );
$m2_no_otp  = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 301, 'status' => 'Closed' ) );
$m2_ok_otp  = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 301, 'status' => 'Closed', 'close_after_otp' => 1, 'otp' => '654321' ) );

// 4) Duty re-punch check (check_in after earlier check_out re-activates is_online=1)
$m2_punch_in = AD_Universe_ERP_API::dispatch( 'tech_attendance', array( 'mode' => 'check_in' ) );

// 5) Rendered Technician Workspace HTML & Commission Tab check
$m2_ui_html   = AD_Universe_Portal_UI::render_workspace( 'technician' );
$m2_comm_pos  = strpos( $m2_ui_html, 'id="erpTab_tech_commission"' );
$m2_comm_html = false !== $m2_comm_pos ? substr( $m2_ui_html, $m2_comm_pos, 2600 ) : '';
$m2_js_src    = (string) file_get_contents( $theme_dir . '/assets/js/theme.js' );
$m2_css_src   = (string) file_get_contents( $theme_dir . '/assets/css/dashboard-crm.css' );

// Restore globals cleanly
$GLOBALS['__mock_wpdb_var']     = $orig_var_fn;
$GLOBALS['__mock_wpdb_row']     = $orig_row_fn;
$GLOBALS['__mock_wpdb_results'] = $orig_res_fn;
$GLOBALS['__test_uid']          = 1;
$GLOBALS['__test_is_admin']     = true;
$GLOBALS['__test_wp_roles']     = array( 'administrator' );

ok(
	'Module 2 Technician Mobile-First Redesign: Stealth Duty, 15s GPS Loop, Pre-Accept PII Lock, 5-Step Flow, Daily Reset & Clean Commission verified',
	1 === (int) ( $m2_locked_job['customer_locked'] ?? 0 )
	&& ! isset( $m2_locked_job['cust_mobile'], $m2_locked_job['cust_address'], $m2_locked_job['dispatch_city'], $m2_locked_job['completion_otp'], $m2_locked_job['razorpay_link'] )
	&& in_array( 'TKT-M2-301', $m2_tickets, true )
	&& in_array( 'TKT-M2-DONE-TODAY', $m2_tickets, true )
	&& ! in_array( 'TKT-M2-DONE-YESTERDAY', $m2_tickets, true )
	&& (int) ( $m2_pre_detail['http_status'] ?? 0 ) === 409
	&& (int) ( $m2_pre_part['http_status'] ?? 0 ) === 409
	&& (int) ( $m2_pre_status['http_status'] ?? 0 ) === 409
	&& ! empty( $m2_bulk['success'] )
	&& ! empty( $m2_step2['success'] )
	&& 'On the Way' === ( $m2_step2['complaint']['status'] ?? '' )
	&& ! isset( $m2_step2['complaint']['completion_otp'] )
	&& ! empty( $m2_step3['success'] )
	&& (int) ( $m2_bad_otp['http_status'] ?? 0 ) === 403
	&& (int) ( $m2_no_otp['http_status'] ?? 0 ) === 403
	&& ! empty( $m2_ok_otp['success'] )
	&& 'Closed' === ( $m2_ok_otp['complaint']['status'] ?? '' )
	&& ! empty( $m2_punch_in['success'] )
	&& str_contains( $m2_ui_html, 'Start Duty / Punch In' )
	&& str_contains( $m2_ui_html, 'Punch Out' )
	&& ! str_contains( strtolower( $m2_ui_html ), 'share location' )
	&& str_contains( $m2_ui_html, 'id="adTechCompletedTodayCard"' )
	&& str_contains( $m2_ui_html, 'TKT-M2-DONE-TODAY' )
	&& ! str_contains( $m2_ui_html, 'TKT-M2-DONE-YESTERDAY' )
	&& str_contains( $m2_comm_html, 'Today' )
	&& str_contains( $m2_comm_html, 'This Week' )
	&& str_contains( $m2_comm_html, 'This Month' )
	&& str_contains( $m2_comm_html, 'Customer Name' )
	&& str_contains( $m2_comm_html, 'Commission Amount' )
	&& ! str_contains( $m2_comm_html, '<a ' )
	&& str_contains( $m2_js_src, '_startSilentGpsLoop' )
	&& str_contains( $m2_js_src, '15000' )
	&& str_contains( $m2_js_src, 'verifyTechOtpAndClose' )
	&& str_contains( $m2_js_src, 'refreshTechPayQr' )
	&& str_contains( $m2_css_src, '.ad-tech-step-pills' )
);

// Test 21: Module 3 — Admin Dashboard, Real Google Map, Category-Matched Tech Allocation, Multi-Filters, Dual Remarks & 6-Digit OTP Completion Fix
$GLOBALS['__test_uid']       = 1;
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__test_is_admin']  = true;
$GLOBALS['__test_wp_roles']  = array( 'administrator' );
update_user_meta( 1, '_ad_company_id', '1' );
update_user_meta( 1, '_ad_user_active', '1' );
$m3_orig_row = $GLOBALS['__mock_wpdb_row'];
$m3_orig_res = $GLOBALS['__mock_wpdb_results'];

$m3_today    = substr( (string) current_time( 'mysql' ), 0, 10 ) ?: gmdate( 'Y-m-d' );
$m3_tomorrow = gmdate( 'Y-m-d', strtotime( $m3_today . ' +1 day' ) );
$wpdb->updated = array();

$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array(
			'id'                  => 401,
			'company_id'          => 1,
			'ticket_no'           => 'TKT-26-401',
			'customer_id'         => 88,
			'appliance_id'        => 0,
			'technician_id'       => 11,
			'area'                => 'Alkapuri',
			'problem_category'    => 'RO Purifier',
			'problem_description' => 'Low flow check',
			'status'              => 'In Progress',
			'completion_otp'      => '551199',
			'otp_verified_at'     => null,
			'closed_at'           => null,
		);
	}
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array( 'id' => 1, 'name' => 'AD Universe', 'settings_json' => '{"inv_prefix":"INV-"}' );
	}
	return null;
};

// 1) Admin 6-digit OTP auto-promotion -> Completed + wrong OTP rejection
$m3_bad_otp      = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 401, 'status' => 'In Progress', 'otp' => '000000' ), 'admin', 1, 1 );
$m3_good_otp_ok  = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 401, 'status' => 'In Progress', 'otp' => '551199' ), 'admin', 1, 1 );
$m3_otp_upd_row  = array();
foreach ( $wpdb->updated as $u ) {
	if ( str_contains( $u['table'], 'ad_complaints' ) ) {
		$m3_otp_upd_row = $u['data'];
	}
}
$m3_direct_comp  = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 401, 'status' => 'Completed' ), 'admin', 1, 1 );

// 2) Company Google Maps API key setting save
$wpdb->updated = array();
$m3_gmaps_save = AD_Universe_Suite_API::dispatch( 'save_company_settings', array( 'google_maps_api_key' => 'AIzaTestKey123' ), 'admin', 1, 1 );
$m3_gmaps_upd  = '';
foreach ( $wpdb->updated as $u ) {
	if ( str_contains( $u['table'], 'ad_companies' ) && isset( $u['data']['settings_json'] ) ) {
		$m3_gmaps_upd = (string) $u['data']['settings_json'];
	}
}

// 3) Dispatch view rendering checks (TKT-26- normalization, dummy filler stripping, Google Map embed/canvas, Online|Offline switch, Multi-filters)
$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) use ( $m3_today, $m3_tomorrow ) {
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array(
			array(
				'id' => 401, 'company_id' => 1, 'ticket_no' => 'TKT-2026-991', 'customer_id' => 88, 'technician_id' => 0,
				'status' => 'New', 'priority' => 'High', 'completion_otp' => '551199', 'dispatch_customer' => 'Ramesh Patel', 'dispatch_area' => 'Alkapuri',
				'cust_mobile' => '9876543210', 'cust_address' => '42 Alkapuri', 'cust_lat' => '22.31', 'cust_lng' => '73.18',
				'problem_category' => 'RO Purifier', 'problem_description' => 'zero reload assign test RO membrane leak',
				'created_at' => $m3_today . ' 09:00:00', 'custom_fields_json' => '{"schedule_date":"' . $m3_today . '"}', 'source' => 'CRM',
			),
			array(
				'id' => 402, 'company_id' => 1, 'ticket_no' => 'WP-26-402', 'customer_id' => 89, 'technician_id' => 0,
				'status' => 'Completed', 'priority' => 'Medium', 'completion_otp' => '882244', 'dispatch_customer' => 'Web Buyer', 'dispatch_area' => 'Gotri',
				'cust_mobile' => '9825011223', 'cust_address' => 'Gotri Road', 'cust_lat' => '22.32', 'cust_lng' => '73.15',
				'problem_category' => 'AC Service', 'problem_description' => 'q80 reload assignment test Cooling check',
				'created_at' => $m3_today . ' 10:00:00', 'custom_fields_json' => '{"schedule_date":"' . $m3_tomorrow . '"}', 'source' => 'Website',
			),
		);
	}
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return array(
			array( 'id' => 11, 'full_name' => 'Rahul RO Tech', 'mobile' => '9898011111', 'is_online' => 1, 'status' => 'active', 'categories' => 'RO Purifier', 'service_areas' => 'Alkapuri', 'last_lat' => '22.31', 'last_lng' => '73.18' ),
			array( 'id' => 12, 'full_name' => 'Vikram AC Tech', 'mobile' => '9898022222', 'is_online' => 0, 'status' => 'active', 'categories' => 'AC Service', 'service_areas' => 'Gotri', 'last_lat' => '22.32', 'last_lng' => '73.15' ),
		);
	}
	return array();
};
$m3_admin_html = AD_Universe_Portal_UI::render_workspace( 'admin' );
$m3_erp_src    = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/class-ad-erp-api.php' );
$m3_js_src     = (string) file_get_contents( $theme_dir . '/assets/js/theme.js' );
$m3_disp_js    = (string) file_get_contents( $theme_dir . '/assets/js/service-dispatch.js' );
$m3_disp_css   = (string) file_get_contents( $theme_dir . '/assets/css/service-dispatch.css' );

$GLOBALS['__mock_wpdb_row']     = $m3_orig_row;
$GLOBALS['__mock_wpdb_results'] = $m3_orig_res;

ok(
	'Module 3 Admin Dispatch: Interactive Google Map, 2-Char Category Match, Multi-Filters, Dual Remarks & 6-Digit OTP Completed Fix verified',
	(int) ( $m3_bad_otp['http_status'] ?? 0 ) === 422
	&& ! empty( $m3_good_otp_ok['success'] )
	&& 'Completed' === ( $m3_good_otp_ok['complaint']['status'] ?? '' )
	&& 'Completed' === ( $m3_otp_upd_row['status'] ?? '' )
	&& ! empty( $m3_otp_upd_row['otp_verified_at'] )
	&& ! empty( $m3_otp_upd_row['closed_at'] )
	&& ! empty( $m3_direct_comp['success'] )
	&& 'Completed' === ( $m3_direct_comp['complaint']['status'] ?? '' )
	&& ! empty( $m3_gmaps_save['success'] )
	&& str_contains( $m3_gmaps_upd, 'AIzaTestKey123' )
	&& str_contains( $m3_erp_src, "sync_bookings_into_complaints" )
	&& str_contains( $m3_erp_src, "completion_otp" )
	&& str_contains( $m3_admin_html, 'id="adDispatchMiniGoogleMap"' )
	&& str_contains( $m3_admin_html, 'ad-gmaps-embed-frame' )
	&& str_contains( $m3_admin_html, 'AD_DISPATCH_MAP_DATA' )
	&& str_contains( $m3_admin_html, 'id="adDispatchTechStatusSwitch"' )
	&& str_contains( $m3_admin_html, 'id="adDispatchCmpAreaFilter"' )
	&& str_contains( $m3_admin_html, 'id="adDispatchCmpCatFilter"' )
	&& str_contains( $m3_admin_html, 'id="adDispatchCmpFromFilter"' )
	&& str_contains( $m3_admin_html, 'id="adDispatchCmpToFilter"' )
	&& str_contains( $m3_admin_html, 'data-dispatch-cmp-status="Completed"' )
	&& str_contains( $m3_admin_html, 'TKT-26-991' )
	&& ! str_contains( $m3_admin_html, 'TKT-2026-991' )
	&& str_contains( $m3_admin_html, 'WP-26-402' )
	&& ! str_contains( strtolower( $m3_admin_html ), 'zero reload assign test' )
	&& ! str_contains( strtolower( $m3_admin_html ), 'q80 reload assignment test' )
	&& str_contains( $m3_js_src, '_matchTechCategory' )
	&& str_contains( $m3_js_src, 'adMapShowTechToggle' )
	&& str_contains( $m3_js_src, 'adCompCustMsgForm' )
	&& str_contains( $m3_js_src, 'adCompTechRemarkForm' )
	&& str_contains( $m3_disp_js, 'onStatusUpdated' )
	&& str_contains( $m3_disp_css, '318px' )
	&& str_contains( $m3_disp_css, '96vw' )
);

// Test 22: Module 4 — Customer 360, Company-Scoped Send Credentials, Excel (.xlsx) Template/Import/Export, Multiple Addresses + Pins, Edit/Register Appliance & Dropdown Booking
$m4_xlsx_bytes = AD_Universe_Excel::build_xlsx_bytes(
	array( 'Full Name', 'Mobile', 'Email', 'City', 'Address' ),
	array( array( 'Kiran Desai', '9876501234', 'kiran@example.com', 'Vadodara', '=CMD|formula' ) ),
	'Customers'
);
$m4_tmp_xlsx = tempnam( sys_get_temp_dir(), 'm4_test_' ) . '.xlsx';
file_put_contents( $m4_tmp_xlsx, $m4_xlsx_bytes );
$m4_parsed_rows = AD_Universe_Excel::parse_xlsx_file( $m4_tmp_xlsx );
@unlink( $m4_tmp_xlsx );

$m4_orig_var = $GLOBALS['__mock_wpdb_var'];
$m4_orig_row = $GLOBALS['__mock_wpdb_row'];
$m4_orig_res = $GLOBALS['__mock_wpdb_results'] ?? null;

$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_customers' ) ) {
		return array( 'id' => 10, 'company_id' => 1, 'customer_code' => 'CUS-10', 'full_name' => 'Ramesh Patel', 'mobile' => '9876543210', 'email' => 'ramesh@example.com', 'wp_user_id' => 0 );
	}
	if ( str_contains( $q, 'ad_appliances' ) ) {
		return array( 'id' => 71, 'company_id' => 1, 'customer_id' => 10, 'address_id' => 5, 'category' => 'RO Purifier', 'brand' => 'AD Universe', 'model_name' => 'Brio RO', 'serial_number' => 'SN-10', 'is_active' => 1 );
	}
	if ( str_contains( $q, 'ad_customer_addresses' ) && ! str_contains( $q, '999' ) ) {
		return array( 'id' => 5, 'company_id' => 1, 'customer_id' => 10, 'label' => 'Office', 'area' => 'Gotri', 'city' => 'Vadodara', 'lat' => 22.3145, 'lng' => 73.1365 );
	}
	return null;
};

// Owner ('platform') MUST be denied send_customer_credentials (company Admin/CRM only!)
$GLOBALS['__test_uid']       = 1;
$GLOBALS['__test_is_admin']  = true;
$GLOBALS['__test_wp_roles']  = array( 'administrator' );
$m4_owner_send_block = AD_Universe_ERP_API::dispatch( 'send_customer_credentials', array( 'customer_id' => 10, 'channel' => 'sms', 'portal_role' => 'platform' ) );

// Admin sends credentials via Email & SMS
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => 1;
$wpdb->inserted = array();
$m4_admin_send_email = AD_Universe_ERP_API::dispatch( 'send_customer_credentials', array( 'customer_id' => 10, 'channel' => 'email', 'portal_role' => 'admin' ) );
$m4_admin_send_sms   = AD_Universe_ERP_API::dispatch( 'send_customer_credentials', array( 'customer_id' => 10, 'channel' => 'sms', 'portal_role' => 'admin' ) );
$m4_msg_log_secret_free = ! empty( $wpdb->inserted ) && count( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( wp_json_encode( $i ), 'Ramesh@3210' ) ) ) === 0;

// Customer cannot hijack foreign customer_id/address_id in address/appliance/booking (IDOR block)
$GLOBALS['__test_uid']       = 88;
$GLOBALS['__test_is_admin']  = false;
$GLOBALS['__test_wp_roles']  = array( 'ad_customer' );
$GLOBALS['__mock_wpdb_var']  = static fn( string $q ) => ( str_contains( $q, 'ad_customers' ) && ( str_contains( $q, 'wp_user_id' ) || str_contains( $q, ' 10' ) ) ) ? 10 : 0; // customer id 10 owns nothing else (addr/app mismatch)
$m4_addr_idor = AD_Universe_ERP_API::dispatch( 'save_customer_address', array( 'address_id' => 999, 'label' => 'Hijack', 'address_line' => 'X' ) );
$m4_app_idor  = AD_Universe_ERP_API::dispatch( 'book_complaint', array( 'address_id' => 999, 'problem_category' => 'RO', 'problem_description' => 'Leak' ) );

// Edit Appliance returning updated appliance + linked address_label
$GLOBALS['__test_uid']       = 1;
$GLOBALS['__test_is_admin']  = true;
$GLOBALS['__test_wp_roles']  = array( 'administrator' );
$m4_edit_app = AD_Universe_ERP_API::dispatch( 'update_appliance', array( 'appliance_id' => 71, 'brand' => 'Kent', 'model_name' => 'Grand Plus RO', 'serial_number' => 'KNT-999', 'address_id' => 5 ) );

// Restore globals cleanly
$GLOBALS['__mock_wpdb_var']     = $m4_orig_var;
$GLOBALS['__mock_wpdb_row']     = $m4_orig_row;
$GLOBALS['__mock_wpdb_results'] = $m4_orig_res;

$m4_admin_ui   = AD_Universe_Portal_UI::render_workspace( 'admin' );
$m4_rail_end   = strpos( $m4_admin_ui, '</aside>' ) ?: 0;
$m4_rail_html  = substr( $m4_admin_ui, 0, $m4_rail_end );
$m4_cust_ui    = AD_Universe_Portal_UI::render_workspace( 'customer' );
$m4_c360_js    = (string) file_get_contents( $theme_dir . '/assets/js/ad-redesign.js' );
$m4_c360_css   = (string) file_get_contents( $theme_dir . '/assets/css/customer-360.css' );
$m4_theme_js   = (string) file_get_contents( $theme_dir . '/assets/js/theme.js' );

ok(
	'Module 4 Customer 360, Company Credentials Send, Excel (.xlsx), Clean Rail, Multiple Addresses, Edit Appliance & Dropdown Booking verified',
	str_starts_with( $m4_xlsx_bytes, 'PK' )
	&& count( $m4_parsed_rows ) === 2
	&& 'Full Name' === ( $m4_parsed_rows[0][0] ?? '' )
	&& "'=CMD|formula" === ( $m4_parsed_rows[1][4] ?? '' )
	&& (int) ( $m4_owner_send_block['http_status'] ?? 0 ) === 403
	&& ! empty( $m4_admin_send_email['success'] )
	&& ! empty( $m4_admin_send_sms['success'] )
	&& '9876543210' === ( $m4_admin_send_sms['credentials']['username'] ?? '' )
	&& 'Ramesh@3210' === ( $m4_admin_send_sms['credentials']['password'] ?? '' )
	&& $m4_msg_log_secret_free
	&& (int) ( $m4_addr_idor['http_status'] ?? 0 ) === 403
	&& (int) ( $m4_app_idor['http_status'] ?? 0 ) === 403
	&& ! empty( $m4_edit_app['success'] )
	&& 'Kent' === ( $m4_edit_app['appliance']['brand'] ?? '' )
	&& 'Grand Plus RO' === ( $m4_edit_app['appliance']['model_name'] ?? '' )
	&& 'KNT-999' === ( $m4_edit_app['appliance']['serial_number'] ?? '' )
	&& 'Office · Gotri' === ( $m4_edit_app['appliance']['address_label'] ?? '' )
	&& str_contains( $m4_rail_html, 'Customer List' )
	&& ! str_contains( $m4_rail_html, 'Edit Customer' )
	&& ! str_contains( $m4_rail_html, 'Edit Appliance' )
	&& ! str_contains( $m4_rail_html, 'ID/Password' )
	&& str_contains( $m4_admin_ui, 'downloadCustomerExcelTemplate' )
	&& str_contains( $m4_admin_ui, 'exportCustomersExcel' )
	&& str_contains( $m4_admin_ui, 'id="adBulkCustImportFile"' )
	&& str_contains( $m4_cust_ui, 'id="adCrmPaneCustAddresses"' )
	&& str_contains( $m4_cust_ui, 'id="adCustBookAddrSelect"' )
	&& str_contains( $m4_cust_ui, 'id="adCustBookAppSelect"' )
	&& str_contains( $m4_cust_ui, 'id="adCustBookIssueSelect"' )
	&& str_contains( $m4_cust_ui, 'name="problem_photo"' )
	&& str_contains( $m4_c360_js, 'data-send-cred-channel' )
	&& str_contains( $m4_c360_css, '.ad-customer-appliances-list' )
	&& str_contains( $m4_theme_js, 'submitEditAppliance' )
	&& str_contains( $m4_theme_js, 'submitRegisterAppliance' )
	&& str_contains( $m4_theme_js, 'submitCustomerAddress' )
	&& str_contains( $m4_theme_js, 'showPicker' )
);

// Test 23: Module 5 — Master Catalog (Brands, Categories, AMC Plans, Products Warranty), Auto-Service Scheduler (AMC + Warranty), Calendar Bulk Dispatch & App/Email Notification
$m5_orig_var   = $GLOBALS['__mock_wpdb_var'];
$m5_orig_row   = $GLOBALS['__mock_wpdb_row'];
$m5_orig_res   = $GLOBALS['__mock_wpdb_results'] ?? null;
$m5_orig_uid   = $GLOBALS['__test_uid'] ?? 1;
$m5_orig_adm   = $GLOBALS['__test_is_admin'] ?? true;
$m5_orig_roles = $GLOBALS['__test_wp_roles'] ?? array( 'administrator' );

$GLOBALS['__test_uid']      = 1;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => ( str_contains( $q, 'ad_inventory' ) || str_contains( $q, 'part_code' ) ) ? 0 : 1;
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_scheduled_services' ) ) {
		return array(
			'id'             => str_contains( $q, '12' ) ? 12 : 11,
			'company_id'     => 1,
			'customer_id'    => 10,
			'appliance_id'   => 71,
			'source_type'    => str_contains( $q, '12' ) ? 'warranty' : 'amc',
			'source_id'      => 138,
			'source_ref'     => str_contains( $q, '12' ) ? 'INV-26-QA1' : 'AMC-26-QA1',
			'category'       => 'RO Purifier',
			'model_name'     => 'Brio Copper + Alkaline RO',
			'area'           => 'Alkapuri',
			'scheduled_date' => gmdate( 'Y-m-d' ),
			'visit_number'   => 1,
			'total_visits'   => str_contains( $q, '12' ) ? 2 : 4,
			'status'         => 'Due Today',
			'complaint_id'   => 0,
		);
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		return array( 'id' => 10, 'company_id' => 1, 'customer_code' => 'CUS-10', 'full_name' => 'Ramesh Patel', 'mobile' => '9876543210', 'email' => 'ramesh@example.com', 'area' => 'Alkapuri', 'city' => 'Vadodara', 'lat' => 22.3072, 'lng' => 73.1812 );
	}
	if ( str_contains( $q, 'ad_appliances' ) ) {
		return array( 'id' => 71, 'company_id' => 1, 'customer_id' => 10, 'address_id' => 5, 'category' => 'RO Purifier', 'brand' => 'AD Universe', 'model_name' => 'Brio Copper + Alkaline RO', 'serial_number' => 'SN-10', 'is_active' => 1 );
	}
	if ( str_contains( $q, 'ad_customer_addresses' ) ) {
		return array( 'id' => 5, 'company_id' => 1, 'customer_id' => 10, 'label' => 'Home', 'area' => 'Alkapuri', 'city' => 'Vadodara', 'lat' => 22.3081, 'lng' => 73.1755 );
	}
	if ( str_contains( $q, 'ad_inventory' ) ) {
		return array( 'id' => 1, 'company_id' => 1, 'part_code' => 'AD-BRIO-RO', 'name' => 'Brio Copper + Alkaline RO', 'category' => 'RO Purifier', 'brand' => 'AD Universe', 'selling_price' => 9499, 'gst_pct' => 18, 'default_warranty_months' => 12, 'default_warranty_frequency' => 'Quarterly', 'is_active' => 1 );
	}
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return array( 'id' => 5, 'company_id' => 1, 'full_name' => 'Rahul Technician', 'mobile' => '9898011223', 'assigned_categories' => 'RO Purifier,AC', 'is_active' => 1 );
	}
	if ( str_contains( $q, 'ad_crm_masters' ) ) {
		return array( 'id' => 0 );
	}
	return null;
};

// 1) Date clamping & interval helpers
$m5_feb_clamp = AD_Universe_ERP_API::add_months_ymd( '2026-01-31', 1 );
$m5_qtr_date  = AD_Universe_ERP_API::add_months_ymd( '2026-03-15', 3 );
$m5_iv_q      = AD_Universe_ERP_API::parse_interval_months( 'Quarterly' );
$m5_iv_6m     = AD_Universe_ERP_API::parse_interval_months( '6-Monthly' );

// 2) Master AMC plan with features & description
$wpdb->inserted = array();
$m5_save_plan   = AD_Universe_Suite_API::dispatch( 'save_crm_master', array(
	'master_type'          => 'amc_plan',
	'code'                 => 'QA-DIA',
	'name'                 => 'Diamond Care QA',
	'meta_amount'          => 4499,
	'meta_duration_months' => 12,
	'meta_frequency'       => 'Quarterly',
	'meta_features'        => 'Free UV Lamp, 4 Quarterly Visits',
	'meta_description'     => 'Complete QA annual care',
), 'admin', 1, 1 );
$m5_plan_rows = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_crm_masters' ) ) );
$m5_plan_meta_ok = ! empty( $m5_plan_rows ) && str_contains( (string) ( $m5_plan_rows[0]['data']['meta_json'] ?? '' ), 'Free UV Lamp' );
$m5_parsed_plans = AD_Universe_Security::get_amc_plan_masters(
	array(
		array(
			'id'          => 88,
			'master_type' => 'amc_plan',
			'code'        => 'QA-DIA',
			'name'        => 'Diamond Care QA',
			'meta_json'   => $m5_plan_rows[0]['data']['meta_json'] ?? '{}',
			'is_active'   => 1,
		),
	)
);
$m5_custom_plan_found = count( array_filter( $m5_parsed_plans, static fn( $p ) => 'Diamond Care QA' === ( $p['name'] ?? '' ) && (float) ( $p['amount'] ?? 0 ) === 4499.0 ) ) > 0;

// 3) Master Product & Spare default warranty setup + inline update
$wpdb->inserted = array();
$wpdb->updated  = array();
$m5_save_inv = AD_Universe_ERP_API::dispatch( 'save_inventory', array(
	'part_code'                  => 'QA-RO-1',
	'name'                       => 'QA UV+RO Purifier',
	'category'                   => 'RO Purifier',
	'brand'                      => 'AD Universe',
	'hsn_code'                   => '8421',
	'cost_price'                 => 5000,
	'selling_price'              => 11999,
	'stock_qty'                  => 8,
	'default_warranty_months'    => 12,
	'default_warranty_frequency' => 'Quarterly',
	'description'                => 'Includes 12m quarterly routine visits',
) );
$m5_upd_inv = AD_Universe_ERP_API::dispatch( 'update_inventory', array(
	'item_id'                    => 1,
	'brand'                      => 'Kent',
	'category'                   => 'RO Purifier',
	'default_warranty_months'    => 24,
	'default_warranty_frequency' => 'Half Yearly',
	'selling_price'              => 14999,
	'description'                => 'Updated warranty spec',
) );
$m5_inv_ins = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_inventory' ) ) );
$m5_inv_upd = array_values( array_filter( $wpdb->updated, static fn( $u ) => str_contains( $u['table'], 'ad_inventory' ) ) );

// 4) Auto-schedule AMC (1 Year Quarterly = Visit #1 today +3m, +6m, +9m = 4 visits)
$wpdb->inserted = array();
$m5_today       = gmdate( 'Y-m-d' );
$m5_amc_res     = AD_Universe_ERP_API::dispatch( 'create_amc', array(
	'customer_id'      => 10,
	'appliance_id'     => 71,
	'address_id'       => 5,
	'plan_name'        => 'Diamond Care QA',
	'frequency'        => 'Quarterly',
	'duration_months'  => 12,
	'start_date'       => $m5_today,
	'amount'           => 4499,
	'plan_features'    => 'Free UV Lamp, 4 Quarterly Visits',
	'plan_description' => 'Complete QA annual care',
) );
$m5_pm_inserts  = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_pm_schedules' ) ) );
$m5_amc_sched   = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_scheduled_services' ) && 'amc' === ( $i['data']['source_type'] ?? '' ) ) );

// 5) Auto-schedule Sales Invoice Warranty (12 Months Half Yearly = 2 visits + auto-registered appliance)
$wpdb->inserted = array();
$m5_inv_res     = AD_Universe_ERP_API::dispatch( 'create_invoice', array(
	'doc_type'                 => 'invoice',
	'customer_id'              => 10,
	'item_id'                  => 1,
	'product_category'         => 'RO Purifier',
	'item_name'                => 'Brio Copper + Alkaline RO',
	'qty'                      => 1,
	'unit_price'               => 9499,
	'warranty_months'          => 12,
	'warranty_frequency'       => 'Half Yearly',
	'warranty_service_enabled' => 1,
	'warranty_start_date'      => $m5_today,
	'register_appliance'       => 1,
) );
$m5_war_sched   = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_scheduled_services' ) && 'warranty' === ( $i['data']['source_type'] ?? '' ) ) );
$m5_app_created = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_appliances' ) ) );

// 6) Calendar Bulk Allocate & App+Email Customer Notifications
$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) use ( $m5_today ) {
	if ( str_contains( $q, 'ad_scheduled_services' ) ) {
		return array(
			array(
				'id'                 => 11,
				'company_id'         => 1,
				'customer_id'        => 10,
				'appliance_id'       => 71,
				'source_type'        => 'amc',
				'source_ref'         => 'AMC-26-QA1',
				'category'           => 'RO Purifier',
				'model_name'         => 'Brio Copper + Alkaline RO',
				'plan_title'         => 'Diamond Care QA (Visit #1/4)',
				'appliance_category' => 'RO Purifier',
				'scheduled_date'     => $m5_today,
				'due_date'           => $m5_today,
				'visit_number'       => 1,
				'total_visits'       => 4,
				'status'             => 'Due Today',
				'complaint_id'       => 0,
				'customer_name'      => 'Ramesh Patel',
				'customer_mobile'    => '9876543210',
				'customer_email'     => 'ramesh@example.com',
				'customer_address'   => 'B-14 Alkapuri, Vadodara',
				'customer_area'      => 'Alkapuri',
				'customer_city'      => 'Vadodara',
				'lat'                => 22.3072,
				'lng'                => 73.1812,
			),
			array(
				'id'                 => 12,
				'company_id'         => 1,
				'customer_id'        => 10,
				'appliance_id'       => 71,
				'source_type'        => 'warranty',
				'source_ref'         => 'INV-26-QA1',
				'category'           => 'RO Purifier',
				'model_name'         => 'Brio Copper + Alkaline RO',
				'plan_title'         => 'Brio Copper + Alkaline RO (Warranty Visit #1/2)',
				'appliance_category' => 'RO Purifier',
				'scheduled_date'     => $m5_today,
				'due_date'           => $m5_today,
				'visit_number'       => 1,
				'total_visits'       => 2,
				'status'             => 'Due Today',
				'complaint_id'       => 0,
				'customer_name'      => 'Ramesh Patel',
				'customer_mobile'    => '9876543210',
				'customer_email'     => 'ramesh@example.com',
				'customer_address'   => 'B-14 Alkapuri, Vadodara',
				'customer_area'      => 'Alkapuri',
				'customer_city'      => 'Vadodara',
				'lat'                => 22.3072,
				'lng'                => 73.1812,
			),
		);
	}
	return array();
};
$wpdb->inserted = array();
$wpdb->updated  = array();
$m5_bulk_res = AD_Universe_Suite_API::dispatch( 'allocate_bulk_services', array( 'service_ids' => '11,12', 'technician_id' => 5 ), 'admin', 1, 1 );
$m5_cmp_ins  = count( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_complaints' ) ) );
$m5_svc_upd  = count( array_filter( $wpdb->updated, static fn( $u ) => str_contains( $u['table'], 'ad_scheduled_services' ) && 'Allocated' === ( $u['data']['status'] ?? '' ) ) );

$wpdb->inserted = array();
$wpdb->updated  = array();
$GLOBALS['__wp_mails'] = array();
$m5_notif_res = AD_Universe_Suite_API::dispatch( 'notify_selected_services', array( 'service_ids' => '11,12', 'channel' => 'app_email' ), 'admin', 1, 1 );
$m5_app_notifs = count( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_customer_notifications' ) ) );
$m5_msg_logs   = count( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_service_messages' ) ) );

// 7) Render UI & verify Customer Portal app notification banner when mock notification row exists
$m5_admin_ui = AD_Universe_Portal_UI::render_workspace( 'admin' );
$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_customer_notifications' ) ) {
		return array(
			array(
				'id'         => 91,
				'title'      => 'Upcoming Service Reminder — Diamond Care QA',
				'message'    => 'Your routine RO service is scheduled. Book visit in 1 click.',
				'channel'    => 'app_email',
				'is_read'    => 0,
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
			),
		);
	}
	return array();
};
$GLOBALS['__test_uid']      = 88;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );
$m5_cust_ui  = AD_Universe_Portal_UI::render_workspace( 'customer' );
$m5_js_src   = (string) file_get_contents( $theme_dir . '/assets/js/theme.js' );
$m5_css_src  = (string) file_get_contents( $theme_dir . '/assets/css/dashboard-crm.css' );

// Restore globals cleanly
$GLOBALS['__mock_wpdb_var']     = $m5_orig_var;
$GLOBALS['__mock_wpdb_row']     = $m5_orig_row;
$GLOBALS['__mock_wpdb_results'] = $m5_orig_res;
$GLOBALS['__test_uid']          = $m5_orig_uid;
$GLOBALS['__test_is_admin']     = $m5_orig_adm;
$GLOBALS['__test_wp_roles']     = $m5_orig_roles;

ok(
	'Module 5 Master Catalog (Brands/Categories/AMC Plans/Products Warranty), Auto-Service Scheduler, Multi-Month Calendar, Bulk Dispatch & App/Email Notification verified',
	'2026-02-28' === $m5_feb_clamp
	&& '2026-06-15' === $m5_qtr_date
	&& 3 === $m5_iv_q
	&& 6 === $m5_iv_6m
	&& ! empty( $m5_save_plan['success'] )
	&& $m5_plan_meta_ok
	&& $m5_custom_plan_found
	&& ! empty( $m5_save_inv['success'] )
	&& ! empty( $m5_upd_inv['success'] )
	&& 12 === (int) ( $m5_inv_ins[0]['data']['default_warranty_months'] ?? 0 )
	&& 'Quarterly' === (string) ( $m5_inv_ins[0]['data']['default_warranty_frequency'] ?? '' )
	&& 24 === (int) ( $m5_inv_upd[0]['data']['default_warranty_months'] ?? 0 )
	&& ! empty( $m5_amc_res['success'] )
	&& count( $m5_pm_inserts ) === 4
	&& count( $m5_amc_sched ) === 4
	&& ( $m5_amc_sched[0]['data']['scheduled_date'] ?? '' ) === $m5_today
	&& 'Due Today' === ( $m5_amc_sched[0]['data']['status'] ?? '' )
	&& ( $m5_amc_sched[1]['data']['scheduled_date'] ?? '' ) === AD_Universe_ERP_API::add_months_ymd( $m5_today, 3 )
	&& ! empty( $m5_inv_res['success'] )
	&& count( $m5_war_sched ) === 2
	&& ( $m5_war_sched[1]['data']['scheduled_date'] ?? '' ) === AD_Universe_ERP_API::add_months_ymd( $m5_today, 6 )
	&& ! empty( $m5_app_created )
	&& ! empty( $m5_bulk_res['success'] )
	&& 2 === count( $m5_bulk_res['allocated_ids'] ?? array() )
	&& 2 === $m5_cmp_ins
	&& 2 === $m5_svc_upd
	&& ! empty( $m5_notif_res['success'] )
	&& 2 === count( $m5_notif_res['notified_ids'] ?? array() )
	&& 2 === $m5_app_notifs
	&& 2 === $m5_msg_logs
	&& count( $GLOBALS['__wp_mails'] ) >= 2
	&& str_contains( $m5_admin_ui, 'id="adMastersPaneProducts"' )
	&& str_contains( $m5_admin_ui, 'id="adMasterAmcMetaFields"' )
	&& str_contains( $m5_admin_ui, 'id="adBillItemSelect"' )
	&& str_contains( $m5_admin_ui, 'id="adAmcPlanSelect"' )
	&& str_contains( $m5_admin_ui, 'id="adSvcPaneCalendar"' )
	&& str_contains( $m5_admin_ui, 'id="adSvcCalPrevBtn"' )
	&& str_contains( $m5_admin_ui, 'id="adSvcCalNextBtn"' )
	&& str_contains( $m5_admin_ui, 'id="adSvcSelectAllChk"' )
	&& str_contains( $m5_admin_ui, 'ad-svc-badge' )
	&& str_contains( $m5_admin_ui, 'AD_AMC_PLANS_MASTER' )
	&& str_contains( $m5_cust_ui, 'id="adCustAppNotifBanner"' )
	&& str_contains( $m5_cust_ui, 'Upcoming Service Reminder' )
	&& str_contains( $m5_js_src, 'renderServicesCalendar' )
	&& str_contains( $m5_js_src, 'shiftServicesCalendarMonth' )
	&& str_contains( $m5_js_src, 'saveMasterProductRow' )
	&& str_contains( $m5_css_src, 'ad-cal-weekdays' )
);

// Test 24: Module 6 — Interactive CRM Dashboard & Analytics/SLA Drill-Down, Vyapar Manufacturing BOM & Stock Sync, Dark Mode, Transparent Header Logo & Full Multi-Language Engine
$m6_orig_var   = $GLOBALS['__mock_wpdb_var'];
$m6_orig_row   = $GLOBALS['__mock_wpdb_row'];
$m6_orig_res   = $GLOBALS['__mock_wpdb_results'] ?? null;
$m6_orig_uid   = $GLOBALS['__test_uid'] ?? 1;
$m6_orig_adm   = $GLOBALS['__test_is_admin'] ?? true;
$m6_orig_roles = $GLOBALS['__test_wp_roles'] ?? array( 'administrator' );

$GLOBALS['__test_uid']      = 1;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => str_contains( $q, 'ad_technicians' ) ? 'Rahul Technician' : ( str_contains( $q, 'ad_customers' ) ? 'Ramesh Patel' : 1 );

// 1) Manufacturing IDOR rejection (foreign finished product or raw part not found in company)
$GLOBALS['__mock_wpdb_row'] = static fn( string $q ) => null;
$m6_fin_idor = AD_Universe_Suite_API::dispatch( 'save_manufacturing_order', array(
	'finished_item_id' => 999,
	'product_name'     => 'Hijack RO',
	'qty'              => 1,
	'raw_materials'    => wp_json_encode( array( array( 'item_id' => 2, 'qty' => 1 ) ) ),
), 'admin', 1, 1 );

$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_inventory' ) && str_contains( $q, 'LOWER' ) ) {
		return null;
	}
	if ( str_contains( $q, 'ad_inventory' ) && str_contains( $q, 'WHERE id = 1 ' ) ) {
		return array( 'id' => 1, 'part_code' => 'AD-BRIO-RO', 'name' => 'Custom Brio RO Plant', 'category' => 'RO Purifier', 'cost_price' => 4500, 'selling_price' => 12999, 'stock_qty' => 5 );
	}
	if ( str_contains( $q, 'ad_inventory' ) && str_contains( $q, 'WHERE id = 2 ' ) ) {
		return array( 'id' => 2, 'part_code' => 'RO-MEM-80', 'name' => 'Filmtec 80 GPD Membrane', 'category' => 'RO Purifier', 'cost_price' => 750, 'selling_price' => 1350, 'stock_qty' => 20 );
	}
	if ( str_contains( $q, 'ad_inventory' ) && str_contains( $q, 'WHERE id = 3 ' ) ) {
		return array( 'id' => 3, 'part_code' => 'PRE-FIL-04', 'name' => '4-Stage Pre-Filter Kit', 'category' => 'Filters', 'cost_price' => 400, 'selling_price' => 899, 'stock_qty' => 15 );
	}
	return null;
};

// Foreign raw material IDOR guard
$m6_raw_idor = AD_Universe_Suite_API::dispatch( 'save_manufacturing_order', array(
	'product_name'  => 'Custom 25 LPH RO',
	'qty'           => 2,
	'raw_materials' => wp_json_encode( array( array( 'item_id' => 888, 'qty' => 1 ) ) ),
), 'admin', 1, 1 );

// Valid Vyapar BOM order: 2 units, raw parts (2 * 750 + 2 * 400 = 2300/unit => 4600 total raw) + labor 500 + extra 200 = 5300 total (2650/unit)
$wpdb->inserted = array();
$m6_save_mfg = AD_Universe_Suite_API::dispatch( 'save_manufacturing_order', array(
	'finished_item_id' => 1,
	'product_name'     => 'Custom Brio RO Plant',
	'category'         => 'RO Purifier',
	'qty'              => 2,
	'labor_cost'       => 500,
	'extra_charges'    => 200,
	'assigned_tech_id' => 5,
	'raw_materials'    => wp_json_encode(
		array(
			array( 'item_id' => 2, 'qty' => 1, 'unit_cost' => 750 ),
			array( 'item_id' => 3, 'qty' => 1, 'unit_cost' => 400 ),
		)
	),
), 'admin', 1, 1 );

// Insufficient raw stock check (requires 50 > 20 available -> 422)
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_manufacturing_orders' ) ) {
		return array(
			'id'               => 51,
			'company_id'       => 1,
			'order_no'         => 'MFG-26-LOW1',
			'product_name'     => 'Heavy Plant',
			'finished_item_id' => 1,
			'qty'              => 50,
			'total_cost'       => 50000,
			'selling_price'    => 65000,
			'status'           => 'In Production',
			'raw_materials_json' => wp_json_encode( array( array( 'item_id' => 2, 'qty' => 1 ) ) ),
		);
	}
	if ( str_contains( $q, 'ad_inventory' ) ) {
		return array( 'id' => 2, 'name' => 'Filmtec Membrane', 'stock_qty' => 20 );
	}
	return null;
};
$m6_low_stock_block = AD_Universe_Suite_API::dispatch( 'complete_manufacturing_order', array( 'order_id' => 51 ), 'admin', 1, 1 );

// Valid completion: deducts 2 raw items from stock (20->18, 15->13), adds 2 finished units (5->7), logs mfg_raw_out + mfg_finished_in
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_manufacturing_orders' ) ) {
		return array(
			'id'               => 52,
			'company_id'       => 1,
			'order_no'         => 'MFG-26-OK52',
			'product_name'     => 'Custom Brio RO Plant',
			'category'         => 'RO Purifier',
			'finished_item_id' => 1,
			'qty'              => 2,
			'total_cost'       => 3000,
			'selling_price'    => 4500,
			'status'           => 'In Production',
			'raw_materials_json' => wp_json_encode(
				array(
					array( 'item_id' => 2, 'qty' => 1 ),
					array( 'item_id' => 3, 'qty' => 1 ),
				)
			),
		);
	}
	if ( str_contains( $q, 'ad_inventory' ) && str_contains( $q, 'id = 2' ) ) {
		return array( 'id' => 2, 'name' => 'Filmtec Membrane', 'stock_qty' => 20 );
	}
	if ( str_contains( $q, 'ad_inventory' ) && str_contains( $q, 'id = 3' ) ) {
		return array( 'id' => 3, 'name' => 'Pre-Filter Kit', 'stock_qty' => 15 );
	}
	if ( str_contains( $q, 'ad_inventory' ) && str_contains( $q, 'id = 1' ) ) {
		return array( 'id' => 1, 'name' => 'Custom Brio RO Plant', 'stock_qty' => 5 );
	}
	return null;
};
$wpdb->inserted = array();
$wpdb->updated  = array();
$m6_comp_ok = AD_Universe_Suite_API::dispatch( 'complete_manufacturing_order', array( 'order_id' => 52 ), 'admin', 1, 1 );
$m6_mov_out = count( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_stock_movements' ) && 'mfg_raw_out' === ( $i['data']['movement_type'] ?? '' ) ) );
$m6_mov_in  = count( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_stock_movements' ) && 'mfg_finished_in' === ( $i['data']['movement_type'] ?? '' ) ) );

// Double completion MUST be blocked with 409
$GLOBALS['__mock_wpdb_row'] = static fn( string $q ) => str_contains( $q, 'ad_manufacturing_orders' ) ? array( 'id' => 52, 'company_id' => 1, 'order_no' => 'MFG-26-OK52', 'status' => 'Completed' ) : null;
$m6_dup_comp = AD_Universe_Suite_API::dispatch( 'complete_manufacturing_order', array( 'order_id' => 52 ), 'admin', 1, 1 );

// Restore globals before UI renders
$GLOBALS['__mock_wpdb_var']     = $m6_orig_var;
$GLOBALS['__mock_wpdb_row']     = $m6_orig_row;
$GLOBALS['__mock_wpdb_results'] = $m6_orig_res;
$GLOBALS['__test_uid']          = $m6_orig_uid;
$GLOBALS['__test_is_admin']     = $m6_orig_adm;
$GLOBALS['__test_wp_roles']     = $m6_orig_roles;

$m6_admin_ui   = AD_Universe_Portal_UI::render_workspace( 'admin' );
$m6_owner_card = AD_Universe_Portal_Auth::render_owner_login_card();
$m6_theme_js   = (string) file_get_contents( $theme_dir . '/assets/js/theme.js' );
$m6_red_js     = (string) file_get_contents( $theme_dir . '/assets/js/ad-redesign.js' );
$m6_crm_css    = (string) file_get_contents( $theme_dir . '/assets/css/dashboard-crm.css' );
$m6_disp_css   = (string) file_get_contents( $theme_dir . '/assets/css/service-dispatch.css' );

ok(
	'Module 6 Interactive CRM Dashboard & Analytics/SLA Drill-Down, Vyapar Manufacturing BOM & Stock Sync, Dark Mode, Transparent Header Logo & Full Multi-Language Engine verified',
	403 === (int) ( $m6_fin_idor['http_status'] ?? 0 )
	&& 403 === (int) ( $m6_raw_idor['http_status'] ?? 0 )
	&& ! empty( $m6_save_mfg['success'] )
	&& 3000.0 === (float) ( $m6_save_mfg['total_cost'] ?? 0 )
	&& 1500.0 === (float) ( $m6_save_mfg['unit_cost'] ?? 0 )
	&& 422 === (int) ( $m6_low_stock_block['http_status'] ?? 0 )
	&& ! empty( $m6_comp_ok['success'] )
	&& 7.0 === (float) ( $m6_comp_ok['finished_stock_after'] ?? 0 )
	&& 2 === $m6_mov_out
	&& 1 === $m6_mov_in
	&& 409 === (int) ( $m6_dup_comp['http_status'] ?? 0 )
	&& str_contains( $m6_admin_ui, 'ADERP.clickDispatchKpi' )
	&& str_contains( $m6_admin_ui, 'AD_ANALYTICS_DATA' )
	&& ! str_contains( $m6_admin_ui, 'Latest Customer:' )
	&& ! str_contains( strtolower( $m6_admin_ui ), 'customer profile spotlight' )
	&& str_contains( $m6_admin_ui, 'id="adAnalyticsAreaBox"' )
	&& str_contains( $m6_admin_ui, 'id="adAnalyticsCategoryBox"' )
	&& str_contains( $m6_admin_ui, 'id="adAnalyticsDetailModal"' )
	&& str_contains( $m6_admin_ui, 'ad-analytics-scrollbox' )
	&& str_contains( $m6_admin_ui, 'ad-chart-month-col' )
	&& str_contains( $m6_admin_ui, 'id="adMfgFinishedSelect"' )
	&& str_contains( $m6_admin_ui, 'id="adMfgVisualModal"' )
	&& ! str_contains( $m6_owner_card, 'background:#332e2a' )
	&& str_contains( $m6_theme_js, 'openAnalyticsModal' )
	&& str_contains( $m6_theme_js, 'openMfgVisualModal' )
	&& str_contains( $m6_red_js, 'createTreeWalker' )
	&& str_contains( $m6_red_js, 'Manufacturing & Custom BOM' )
	&& str_contains( $m6_crm_css, '.ad-analytics-scrollbox' )
	&& str_contains( $m6_disp_css, 'html[data-theme="dark"] .ad-dispatch-dialog' )
);

// Test 25: Step 1 — Dedicated Customer Mobile PWA App (AD Care Manifest/Icons, Transparent Logo PNG, Illustrations, Forgot OTP & Customer IDOR Guards)
$c_pwa_orig_var   = $GLOBALS['__mock_wpdb_var'];
$c_pwa_orig_row   = $GLOBALS['__mock_wpdb_row'];
$c_pwa_orig_res   = $GLOBALS['__mock_wpdb_results'] ?? null;
$c_pwa_orig_uid   = $GLOBALS['__test_uid'] ?? 1;
$c_pwa_orig_adm   = $GLOBALS['__test_is_admin'] ?? true;
$c_pwa_orig_roles = $GLOBALS['__test_wp_roles'] ?? array( 'administrator' );

$GLOBALS['__test_uid']      = 88;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );
update_user_meta( 88, '_ad_company_id', '1' );
update_user_meta( 88, '_ad_user_active', '1' );

$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => str_contains( $q, 'ad_customers' ) ? 10 : 0;
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array(
			'id'            => 1,
			'name'          => 'AD Sales & Service',
			'phone'         => '7383576240',
			'settings_json' => '{"upi_qr_id":"adcare@icici","smtp_pass":"TOP_SECRET_SMTP_PASS"}',
		);
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		return array(
			'id'            => 10,
			'company_id'    => 1,
			'customer_code' => 'CUS-10',
			'full_name'     => 'Ramesh Patel',
			'mobile'        => '9876543210',
			'email'         => 'ramesh@example.com',
			'wp_user_id'    => 88,
		);
	}
	if ( str_contains( $q, 'ad_invoices' ) ) {
		if ( str_contains( $q, 'WHERE id = 501 ' ) ) {
			// Foreign customer's invoice -> MUST 403 IDOR deny!
			return array( 'id' => 501, 'company_id' => 1, 'customer_id' => 999, 'is_held' => 0, 'grand_total' => 2500, 'paid_amount' => 0, 'payment_status' => 'Unpaid' );
		}
		if ( str_contains( $q, 'WHERE id = 502 ' ) ) {
			// Held office draft invoice -> MUST 403 deny!
			return array( 'id' => 502, 'company_id' => 1, 'customer_id' => 10, 'is_held' => 1, 'grand_total' => 2500, 'paid_amount' => 0, 'payment_status' => 'Unpaid' );
		}
		return array( 'id' => 503, 'company_id' => 1, 'customer_id' => 10, 'is_held' => 0, 'grand_total' => 2500, 'paid_amount' => 0, 'payment_status' => 'Unpaid' );
	}
	return null;
};

// 1) IDOR checks on customer UPI UTR submission (foreign invoice 501 & draft bill 502) + valid submission (503)
$pwa_upi_foreign = AD_Universe_ERP_API::dispatch( 'submit_customer_upi_ref', array( 'invoice_id' => 501, 'utr_ref' => 'UTR44556677' ) );
$pwa_upi_held    = AD_Universe_ERP_API::dispatch( 'submit_customer_upi_ref', array( 'invoice_id' => 502, 'utr_ref' => 'UTR44556677' ) );
$wpdb->updated   = array();
$pwa_upi_valid   = AD_Universe_ERP_API::dispatch( 'submit_customer_upi_ref', array( 'invoice_id' => 503, 'utr_ref' => 'utr99887766' ) );
$pwa_prof_ok     = AD_Universe_ERP_API::dispatch( 'update_customer_profile', array( 'full_name' => 'Ramesh K Patel', 'email' => 'ramesh.k@example.com' ) );
$pwa_notif_ok    = AD_Universe_ERP_API::dispatch( 'mark_customer_notifications_read', array() );

// Verify admin/non-customer role blocked from customer self-only profile endpoint
$GLOBALS['__test_uid']      = 1;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$pwa_non_cust_block = AD_Universe_ERP_API::dispatch( 'update_customer_profile', array( 'full_name' => 'Hijack' ) );

// Verify dashboard data strips company secrets and filters held bills for customer
$GLOBALS['__test_uid']      = 88;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );
$pwa_dash = AD_Universe_ERP_API::get_dashboard_data( 'customer', 1, 88 );

$pwa_auth_html = AD_Universe_Customer_PWA::render_auth_shell( null );
$pwa_app_html  = AD_Universe_Portal_UI::render_workspace( 'customer' );
$pwa_dir       = $theme_dir . '/assets/pwa';
$pwa_img_dir   = $theme_dir . '/assets/img/pwa';
$pwa_manifest  = json_decode( (string) @file_get_contents( $pwa_dir . '/customer-manifest.json' ), true ) ?: array();
$pwa_css       = (string) @file_get_contents( $theme_dir . '/assets/css/customer-pwa.css' );

// Restore globals cleanly
$GLOBALS['__mock_wpdb_var']     = $c_pwa_orig_var;
$GLOBALS['__mock_wpdb_row']     = $c_pwa_orig_row;
$GLOBALS['__mock_wpdb_results'] = $c_pwa_orig_res;
$GLOBALS['__test_uid']          = $c_pwa_orig_uid;
$GLOBALS['__test_is_admin']     = $c_pwa_orig_adm;
$GLOBALS['__test_wp_roles']     = $c_pwa_orig_roles;

ok(
	'Step 1 Customer Mobile PWA App (AD Care Manifest/Icons, Transparent Logo, Home Care Graphics, Forgot OTP & Strict IDOR Guards) verified',
	403 === (int) ( $pwa_upi_foreign['http_status'] ?? 0 )
	&& 403 === (int) ( $pwa_upi_held['http_status'] ?? 0 )
	&& ! empty( $pwa_upi_valid['success'] )
	&& 'Verification Pending' === (string) ( $pwa_upi_valid['payment_status'] ?? '' )
	&& 'UTR99887766' === (string) ( $pwa_upi_valid['utr_ref'] ?? '' )
	&& ! empty( $pwa_prof_ok['success'] )
	&& ! empty( $pwa_notif_ok['success'] )
	&& 403 === (int) ( $pwa_non_cust_block['http_status'] ?? 0 )
	&& ! isset( $pwa_dash['company_row']['settings_json'] )
	&& 'adcare@icici' === (string) ( $pwa_dash['company_public']['upiId'] ?? '' )
	&& 'AD Universe Customer' === (string) ( $pwa_manifest['name'] ?? '' )
	&& 'AD Care' === (string) ( $pwa_manifest['short_name'] ?? '' )
	&& is_file( $pwa_dir . '/customer-icon-192.png' )
	&& is_file( $pwa_dir . '/customer-icon-512.png' )
	&& is_file( $pwa_dir . '/customer-icon.svg' )
	&& is_file( $pwa_dir . '/customer-sw.js' )
	&& is_file( $pwa_img_dir . '/customer-splash-care.webp' )
	&& is_file( $pwa_img_dir . '/customer-home-care-banner.webp' )
	&& str_contains( $pwa_auth_html, 'id="adCustSplashScreen"' )
	&& str_contains( $pwa_auth_html, 'id="adCustLoginScreen"' )
	&& str_contains( $pwa_auth_html, 'id="adCustForgotScreen"' )
	&& str_contains( $pwa_auth_html, 'company-logo.png' )
	&& ! str_contains( $pwa_auth_html, 'fa-wrench' )
	&& ! str_contains( $pwa_auth_html, 'fa-screwdriver-wrench' )
	&& str_contains( $pwa_app_html, 'id="adCustPwaFrame"' )
	&& str_contains( $pwa_app_html, 'id="adCustHomeAppSlider"' )
	&& str_contains( $pwa_app_html, 'id="adCustBookComplaintForm"' )
	&& str_contains( $pwa_app_html, 'id="adCustPayModal"' )
	&& str_contains( $pwa_app_html, 'ad-cust-bottom-nav' )
	&& str_contains( $pwa_app_html, 'company-logo.png' )
	&& ! str_contains( $pwa_app_html, 'fa-wrench' )
	&& ! str_contains( $pwa_app_html, 'fa-screwdriver-wrench' )
	&& str_contains( $pwa_css, '.ad-cust-bottom-nav' )
	&& str_contains( $pwa_css, 'max-width: 440px' )
);

// Test 26: Step 2 — Dedicated Technician Mobile PWA App (AD Field Manifest/Icons, Transparent Logo, Stealth Duty, Assigned Tech Stock & IDOR Guards)
$t_pwa_orig_var   = $GLOBALS['__mock_wpdb_var'];
$t_pwa_orig_row   = $GLOBALS['__mock_wpdb_row'];
$t_pwa_orig_res   = $GLOBALS['__mock_wpdb_results'] ?? null;
$t_pwa_orig_uid   = $GLOBALS['__test_uid'] ?? 1;
$t_pwa_orig_adm   = $GLOBALS['__test_is_admin'] ?? true;
$t_pwa_orig_roles = $GLOBALS['__test_wp_roles'] ?? array( 'administrator' );

$GLOBALS['__test_uid']      = 55;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_technician' );
update_user_meta( 55, '_ad_company_id', '1' );
update_user_meta( 55, '_ad_user_active', '1' );

$GLOBALS['__mock_wpdb_var'] = static function ( string $q ): string|int {
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return 11;
	}
	if ( str_contains( $q, 'ad_employee_stock' ) && str_contains( $q, "direction = 'issue'" ) ) {
		return 3;
	}
	if ( str_contains( $q, 'ad_employee_stock' ) && str_contains( $q, "direction IN ('return','consumed')" ) ) {
		return 1;
	}
	if ( str_contains( $q, 'ad_part_submissions' ) ) {
		return 1; // 3 issued - 1 used - 1 pending = 1 left
	}
	return 0;
};
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array(
			'id'            => 1,
			'name'          => 'AD Sales & Service',
			'phone'         => '7383576240',
			'status'        => 'active',
			'package_tier'  => 'premier',
			'valid_until'   => '2028-12-31 23:59:59',
			'features_json' => '{"crm":true,"jobs":true,"inventory":true,"billing":true}',
			'settings_json' => '{"upi_qr_id":"adfield@icici","smtp_pass":"TECH_HIDDEN_SECRET"}',
		);
	}
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return array(
			'id'             => 11,
			'company_id'     => 1,
			'emp_code'       => 'TECH-01',
			'full_name'      => 'Rahul Technician',
			'mobile'         => '9898011111',
			'categories'     => 'RO Purifier, UV Purifier',
			'service_areas'  => 'Alkapuri',
			'commission_pct' => 12.0,
			'is_active'      => 1,
			'is_online'      => 1,
			'wp_user_id'     => 55,
		);
	}
	if ( str_contains( $q, 'ad_inventory' ) ) {
		return array( 'id' => 91, 'company_id' => 1, 'name' => 'Filmtec 80 GPD Membrane', 'selling_price' => 1350, 'cost_price' => 750, 'stock_qty' => 25, 'is_active' => 1 );
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		if ( str_contains( $q, 'WHERE id = 302 ' ) ) {
			return array( 'id' => 302, 'company_id' => 1, 'ticket_no' => 'TKT-T2-302', 'customer_id' => 88, 'technician_id' => 999, 'status' => 'Accepted', 'custom_fields_json' => '{}' );
		}
		return array( 'id' => 301, 'company_id' => 1, 'ticket_no' => 'TKT-T2-301', 'customer_id' => 88, 'technician_id' => 11, 'status' => 'Accepted', 'completion_otp' => '654321', 'custom_fields_json' => '{}' );
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		return array( 'id' => 88, 'company_id' => 1, 'full_name' => 'Ramesh Patel', 'mobile' => '9876543210', 'address' => '42 Alkapuri', 'city' => 'Vadodara' );
	}
	return null;
};
$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_inventory' ) ) {
		return array( array( 'id' => 91, 'part_code' => 'RO-MEM-80', 'name' => 'Filmtec 80 GPD Membrane', 'category' => 'RO Purifier', 'brand' => 'Kent', 'selling_price' => 1350, 'cost_price' => 750, 'wholesale_price' => 950, 'stock_qty' => 25, 'is_active' => 1 ) );
	}
	if ( str_contains( $q, 'ad_employee_stock' ) ) {
		return array(
			array( 'id' => 1, 'company_id' => 1, 'challan_no' => 'ISS-11', 'technician_id' => 11, 'item_id' => 91, 'qty' => 3, 'direction' => 'issue', 'issue_date' => gmdate( 'Y-m-d' ) ),
			array( 'id' => 2, 'company_id' => 1, 'challan_no' => 'USE-99', 'technician_id' => 11, 'item_id' => 91, 'qty' => 1, 'direction' => 'consumed', 'issue_date' => gmdate( 'Y-m-d' ) ),
		);
	}
	if ( str_contains( $q, 'ad_part_submissions' ) ) {
		return array( array( 'id' => 7, 'company_id' => 1, 'complaint_id' => 301, 'technician_id' => 11, 'item_id' => 91, 'qty' => 1, 'unit_price' => 1350, 'status' => 'Pending' ) );
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array(
			array( 'id' => 301, 'company_id' => 1, 'ticket_no' => 'TKT-T2-301', 'customer_id' => 88, 'technician_id' => 11, 'status' => 'Accepted', 'problem_category' => 'RO Purifier', 'problem_description' => 'Membrane check', 'dispatch_customer' => 'Ramesh Patel', 'area' => 'Alkapuri', 'cust_mobile' => '9876543210', 'cust_address' => '42 Alkapuri', 'completion_otp' => '654321' ),
		);
	}
	return array();
};

$tpwa_dash          = AD_Universe_ERP_API::get_dashboard_data( 'technician', 1, 55 );
$tpwa_over_stock    = AD_Universe_ERP_API::dispatch( 'submit_part', array( 'complaint_id' => 301, 'item_id' => 91, 'qty' => 5, 'from_tech_stock' => 1 ) );
$tpwa_foreign_comp  = AD_Universe_ERP_API::dispatch( 'submit_part', array( 'complaint_id' => 302, 'item_id' => 91, 'qty' => 1, 'from_tech_stock' => 1 ) );
$tpwa_valid_part    = AD_Universe_ERP_API::dispatch( 'submit_part', array( 'complaint_id' => 301, 'item_id' => 91, 'qty' => 1, 'from_tech_stock' => 1, 'service_charge' => 450 ) );
$tpwa_detail        = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 301 ) );
$tpwa_auth_html     = AD_Universe_Technician_PWA::render_auth_shell( null );
$tpwa_app_html      = AD_Universe_Portal_UI::render_workspace( 'technician' );
$tpwa_manifest      = json_decode( (string) @file_get_contents( $theme_dir . '/assets/pwa/tech-manifest.json' ), true ) ?: array();
$tpwa_css           = (string) @file_get_contents( $theme_dir . '/assets/css/tech-pwa.css' );
$tpwa_stock_row     = $tpwa_dash['tech_stock'][0] ?? array();

$GLOBALS['__mock_wpdb_var']     = $t_pwa_orig_var;
$GLOBALS['__mock_wpdb_row']     = $t_pwa_orig_row;
$GLOBALS['__mock_wpdb_results'] = $t_pwa_orig_res;
$GLOBALS['__test_uid']          = $t_pwa_orig_uid;
$GLOBALS['__test_is_admin']     = $t_pwa_orig_adm;
$GLOBALS['__test_wp_roles']     = $t_pwa_orig_roles;

ok(
	'Step 2 Technician Mobile PWA App (AD Field Manifest/Icons, Transparent Mascot PNG, Assigned Tech Stock & IDOR Guards) verified',
	! isset( $tpwa_dash['company_row']['settings_json'] )
	&& 'adfield@icici' === (string) ( $tpwa_dash['company_public']['upiId'] ?? '' )
	&& abs( 1.0 - (float) ( $tpwa_stock_row['available_qty'] ?? -1 ) ) < 0.01
	&& ! isset( $tpwa_dash['inventory'][0]['cost_price'] )
	&& 422 === (int) ( $tpwa_over_stock['http_status'] ?? 0 )
	&& 403 === (int) ( $tpwa_foreign_comp['http_status'] ?? 0 )
	&& ! empty( $tpwa_valid_part['success'] )
	&& 'BILL-T2-301' === (string) ( $tpwa_detail['complaint']['bill_no'] ?? '' )
	&& 'AD Universe Technician' === (string) ( $tpwa_manifest['name'] ?? '' )
	&& 'AD Field' === (string) ( $tpwa_manifest['short_name'] ?? '' )
	&& is_file( $theme_dir . '/assets/pwa/tech-logo.png' )
	&& is_file( $theme_dir . '/assets/pwa/tech-icon-192.png' )
	&& is_file( $theme_dir . '/assets/pwa/tech-icon-512.png' )
	&& is_file( $theme_dir . '/assets/pwa/tech-icon-maskable-512.png' )
	&& is_file( $theme_dir . '/assets/pwa/tech-sw.js' )
	&& str_contains( $tpwa_auth_html, 'id="adTechSplashScreen"' )
	&& str_contains( $tpwa_auth_html, 'tech-logo.png' )
	&& str_contains( $tpwa_app_html, 'id="adTechPwaFrame"' )
	&& str_contains( $tpwa_app_html, 'id="adTechMyStockList"' )
	&& str_contains( $tpwa_app_html, 'window.AD_TECH_STOCK' )
	&& str_contains( $tpwa_app_html, 'ad-tech-bottom-nav' )
	&& str_contains( $tpwa_app_html, 'tech-logo.png' )
	&& str_contains( $tpwa_css, '.ad-tech-stock-item' )
);

// Test 27: Prompt 1 Fixes — Owner Company Creation + Slug Rewrite Registration, Staff/Tech Auto-Profile + Unified 100-Seat Pool + Exact Errors, 12-Module Custom RBAC UI & Strict Portal/API Enforcement
$p1_orig_uid   = $GLOBALS['__test_uid'];
$p1_orig_adm   = $GLOBALS['__test_is_admin'];
$p1_orig_roles = $GLOBALS['__test_wp_roles'];
$p1_orig_row   = $GLOBALS['__mock_wpdb_row'];
$p1_orig_var   = $GLOBALS['__mock_wpdb_var'];

$wpdb->inserted = array();
$wpdb->updated  = array();
$GLOBALS['__test_uid']       = 200;
$GLOBALS['__test_is_admin']  = true;
$GLOBALS['__test_wp_roles']  = array( 'administrator' );
update_user_meta( 200, '_ad_owner_verified', '1' );
$GLOBALS['__mock_wpdb_row'] = static fn( string $q ) => null;
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => 0;

$p1_co_res = AD_Universe_Suite_API::dispatch(
	'create_company',
	array(
		'name'         => 'AquaPure Vadodara',
		'owner_email'  => 'founder@aquapure.test',
		'company_slug' => '',
	),
	'platform',
	1,
	200
);
$p1_co_ins = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_companies' ) ) );
$p1_co_row = $p1_co_ins[0]['data'] ?? array();

// Simulate Admin creating Technician + Office Staff under unified 100-seat pool & exact validation error
$wpdb->inserted = array();
$GLOBALS['__test_uid']      = 1;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__mock_wpdb_row'] = static fn( string $q ) => str_contains( $q, 'ad_companies' ) ? array( 'id' => 1, 'name' => 'AD Sales & Service', 'max_users' => 100, 'status' => 'active' ) : null;
$p1_short_pass = AD_Universe_ERP_API::dispatch( 'create_portal_user', array( 'username' => 'x1', 'email' => 'x1@example.com', 'password' => '123', 'wp_role' => 'ad_technician' ) );
$p1_tech_ok    = AD_Universe_ERP_API::dispatch( 'create_portal_user', array( 'username' => 'field_rajesh', 'display_name' => 'Rajesh Field', 'email' => 'rajesh@example.com', 'password' => 'StrongPass@99', 'wp_role' => 'ad_technician', 'mobile' => '9898989898', 'categories' => 'RO Purifier, AC' ) );
$p1_staff_ok   = AD_Universe_ERP_API::dispatch( 'create_portal_user', array( 'username' => 'desk_neha', 'display_name' => 'Neha Office', 'email' => 'neha@example.com', 'password' => 'StrongPass@99', 'wp_role' => 'ad_staff' ) );
$p1_tech_ins   = array_values( array_filter( $wpdb->inserted, static fn( $i ) => str_contains( $i['table'], 'ad_technicians' ) ) );

// Verify 12 RBAC module schema + strict menu/API enforcement across CRM/Billing boundaries for a Custom Role
$p1_schema     = AD_Universe_Security::get_rbac_modules_schema();
$p1_mod_keys   = array_keys( $p1_schema );
$GLOBALS['__test_uid']      = 701;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
update_user_meta( 701, '_ad_company_id', '1' );
update_user_meta( 701, '_ad_custom_role_id', '88' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_custom_roles' ) ) {
		return array(
			'id'               => 88,
			'company_id'       => 1,
			'role_name'        => 'Billing & Accounts Only',
			'description'      => 'Strict billing and ledger role',
			'permissions_json' => json_encode(
				array(
					'complaints'    => array( 'view' => false, 'create' => false, 'edit' => false, 'assign' => false ),
					'customers'     => array( 'view' => false, 'create' => false, 'edit' => false, 'export' => false ),
					'billing'       => array( 'view' => true, 'create' => true, 'edit' => true, 'export' => true ),
					'purchase'      => array( 'view' => false, 'create' => false, 'edit' => false ),
					'amc'           => array( 'view' => false, 'create' => false, 'edit' => false ),
					'inventory'     => array( 'view' => false, 'create' => false, 'edit' => false ),
					'technicians'   => array( 'view' => false, 'create' => false, 'edit' => false ),
					'manufacturing' => array( 'view' => false, 'create' => false, 'edit' => false ),
					'accounts'      => array( 'view' => true, 'create' => true, 'edit' => true ),
					'crm'           => array( 'view' => false, 'create' => false, 'edit' => false ),
					'reports'       => array( 'view' => false, 'export' => false ),
					'settings'      => array( 'view' => false, 'create' => false, 'edit' => false ),
				)
			),
		);
	}
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array( 'id' => 1, 'name' => 'AD Sales & Service', 'max_users' => 100, 'status' => 'active', 'features_json' => json_encode( AD_Universe_Security::get_package_default_features( 'premier' ) ) );
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		return array( 'id' => 1, 'company_id' => 1, 'full_name' => 'Test Buyer', 'area' => 'Alkapuri' );
	}
	return null;
};
$p1_custom_html   = AD_Universe_Portal_UI::render_workspace( 'crm' );
$p1_inv_allowed   = AD_Universe_ERP_API::dispatch( 'create_invoice', array( 'doc_type' => 'invoice', 'customer_id' => 1, 'unit_price' => 500 ) );
$p1_amc_blocked   = AD_Universe_ERP_API::dispatch( 'create_amc', array( 'customer_id' => 1, 'plan_name' => 'Gold', 'amount' => 3000 ) );
$p1_admin_blocked = AD_Universe_ERP_API::dispatch( 'save_custom_role', array( 'role_name' => 'Escalation' ) );

$GLOBALS['__test_uid']      = $p1_orig_uid;
$GLOBALS['__test_is_admin'] = $p1_orig_adm;
$GLOBALS['__test_wp_roles'] = $p1_orig_roles;
$GLOBALS['__mock_wpdb_row'] = $p1_orig_row;
$GLOBALS['__mock_wpdb_var'] = $p1_orig_var;

$core_src  = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'ad-universe-core.php' );
$pui_src   = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/class-ad-portal-ui.php' );
$theme_js  = (string) file_get_contents( __DIR__ . '/../wp-content/themes/ad-universe-theme/assets/js/theme.js' );

ok(
	'Prompt 1 Core Fixes: Owner Company Slug+100-Seat Create, Exact User Errors+Tech Auto-Row & 12-Module Custom RBAC UI/Enforcement verified',
	! empty( $p1_co_res['success'] )
	&& 'aquapure-vadodara' === (string) ( $p1_co_row['company_slug'] ?? '' )
	&& 100 === (int) ( $p1_co_row['max_users'] ?? 0 )
	&& str_contains( $core_src, 'ad_universe_register_slug_rewrites' )
	&& str_contains( $core_src, 'redirect_canonical' )
	&& 422 === (int) ( $p1_short_pass['http_status'] ?? 0 )
	&& str_contains( (string) ( $p1_short_pass['message'] ?? '' ), 'Password' )
	&& ! empty( $p1_tech_ok['success'] )
	&& ! empty( $p1_staff_ok['success'] )
	&& ! empty( $p1_tech_ins )
	&& '9898989898' === (string) ( $p1_tech_ins[0]['data']['mobile'] ?? '' )
	&& ! str_contains( $theme_js, "Operation failed." )
	&& 12 === count( $p1_mod_keys )
	&& in_array( 'accounts', $p1_mod_keys, true )
	&& in_array( 'reports', $p1_mod_keys, true )
	&& in_array( 'settings', $p1_mod_keys, true )
	&& str_contains( $pui_src, 'id="adCustomRoleNameInput"' )
	&& str_contains( $pui_src, 'id="adCustomRoleDescInput"' )
	&& str_contains( $pui_src, 'loadCustomRoleToEdit(' )
	&& str_contains( $pui_src, 'deleteCustomRole(' )
	&& str_contains( $p1_custom_html, 'erpTab_billing' )
	&& str_contains( $p1_custom_html, 'erpTab_accounts' )
	&& ! str_contains( $p1_custom_html, 'erpTab_crm"' )
	&& ! str_contains( $p1_custom_html, 'erpTab_jobs"' )
	&& ! str_contains( $p1_custom_html, 'erpTab_masters"' )
	&& ! empty( $p1_inv_allowed['success'] )
	&& 403 === (int) ( $p1_amc_blocked['http_status'] ?? 0 )
	&& 403 === (int) ( $p1_admin_blocked['http_status'] ?? 0 )
);

// Test 28: Prompt 2 Hostinger SMTP (phpmailer_init), SMS/WhatsApp APIs, Company Isolation, OTP Across Portals & Bulk Promo Email
$p2_orig_uid   = $GLOBALS['__test_uid'];
$p2_orig_adm   = $GLOBALS['__test_is_admin'];
$p2_orig_roles = $GLOBALS['__test_wp_roles'];
$p2_orig_row   = $GLOBALS['__mock_wpdb_row'];
$p2_orig_res   = $GLOBALS['__mock_wpdb_results'];
$p2_orig_metas = $GLOBALS['__wp_user_meta'] ?? array();
$p2_orig_users = $GLOBALS['__mock_wp_users'] ?? array();
$p2_orig_http  = $GLOBALS['__mock_http_post'] ?? null;

$GLOBALS['__test_uid']        = 1;
$GLOBALS['__test_is_admin']   = true;
$GLOBALS['__test_wp_roles']   = array( 'administrator' );
$GLOBALS['__wp_user_meta'][1]['_ad_company_id']  = '1';
$GLOBALS['__wp_user_meta'][1]['_ad_user_active'] = '1';

$p2_configs = array();
$GLOBALS['wpdb']->inserted = array();
$p2_orig_wpdb = $GLOBALS['wpdb'];
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) use ( &$p2_configs, $p2_orig_row ) {
	if ( str_contains( $q, 'ad_messaging_configs' ) ) {
		preg_match( '/company_id\s*=\s*(\d+)/', $q, $cm );
		$q_cid = (int) ( $cm[1] ?? 1 );
		foreach ( array_reverse( $GLOBALS['wpdb']->inserted ) as $ins ) {
			if ( str_contains( $ins['table'], 'ad_messaging_configs' ) && $q_cid === (int) ( $ins['data']['company_id'] ?? 0 ) ) {
				if ( str_contains( $q, "channel = 'email'" ) && 'email' === (string) ( $ins['data']['channel'] ?? '' ) ) {
					return $ins['data'] + array( 'id' => 11 );
				}
				if ( str_contains( $q, "channel = 'sms'" ) && 'sms' === (string) ( $ins['data']['channel'] ?? '' ) ) {
					return $ins['data'] + array( 'id' => 12 );
				}
				if ( str_contains( $q, "channel = 'whatsapp'" ) && 'whatsapp' === (string) ( $ins['data']['channel'] ?? '' ) ) {
					return $ins['data'] + array( 'id' => 13 );
				}
			}
		}
		return null;
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		if ( preg_match( '/WHERE\s+id\s*=\s*999\b/i', $q ) ) {
			return array( 'id' => 999, 'company_id' => 2, 'customer_code' => 'CUS-999', 'full_name' => 'Foreign Tenant Buyer', 'email' => 'foreign@co2.in', 'mobile' => '9999900001' );
		}
		return array( 'id' => 1, 'company_id' => 1, 'customer_code' => 'CUS-01', 'full_name' => 'Kiran Shah', 'mobile' => '9825011111', 'email' => 'kiran@example.com', 'area' => 'Alkapuri', 'city' => 'Vadodara', 'wp_user_id' => 5 );
	}
	if ( str_contains( $q, 'ad_technicians' ) ) {
		if ( preg_match( '/wp_user_id\s*=\s*(?:1|4)\b/i', $q ) ) {
			return null;
		}
		return array( 'id' => 2, 'company_id' => 1, 'emp_code' => 'TECH-02', 'full_name' => 'Ramesh Tech', 'mobile' => '9876543211', 'status' => 'active', 'is_active' => 1, 'wp_user_id' => 77 );
	}
	return $p2_orig_row ? $p2_orig_row( $q ) : null;
};
$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) use ( $p2_orig_res ) {
	if ( preg_match( '/FROM\s+\S*ad_customers\b/i', $q ) && ! str_contains( $q, 'ad_complaints' ) ) {
		return array(
			array( 'id' => 1, 'company_id' => 1, 'customer_code' => 'CUS-01', 'full_name' => 'Kiran Shah', 'mobile' => '9825011111', 'email' => 'kiran@example.com', 'area' => 'Alkapuri', 'city' => 'Vadodara', 'is_active' => 1 ),
			array( 'id' => 2, 'company_id' => 1, 'customer_code' => 'CUS-02', 'full_name' => 'Meera Patel', 'mobile' => '9825022222', 'email' => 'meera@example.com', 'area' => 'Gotri', 'city' => 'Vadodara', 'is_active' => 1 ),
		);
	}
	return $p2_orig_res ? $p2_orig_res( $q ) : array();
};

// Save Email SMTP (Hostinger 465 SSL)
$p2_save_smtp = AD_Universe_ERP_API::dispatch( 'save_messaging_config', array(
	'channel'       => 'email',
	'branch_name'   => 'Vadodara HQ',
	'smtp_host'     => 'smtp.hostinger.com',
	'port'          => '465',
	'encryption'    => 'ssl',
	'username'      => 'support@aduniverse.in',
	'smtp_password' => 'HostingerSecret#99',
	'from_email'    => 'support@aduniverse.in',
	'from_name'     => 'AD Care SMTP',
	'is_active'     => '1',
) );

// Verify encrypted secret is masked when reading public config & preserved on blank edit
$p2_email_masked = AD_Universe_Comm_Gateway::get_channel_config( 1, 'email', false );
$p2_email_co2    = AD_Universe_Comm_Gateway::get_channel_config( 2, 'email', true );

// Test Email sends through phpmailer_init configured with Hostinger 465 SSL
$GLOBALS['__wp_mails'] = array();
$p2_test_email = AD_Universe_ERP_API::dispatch( 'send_test_email', array( 'test_email' => 'verify@aduniverse.in' ) );
$p2_smtp_mail  = end( $GLOBALS['__wp_mails'] );

// Save SMS & WhatsApp APIs + Mock HTTP dispatch test
$p2_save_sms = AD_Universe_ERP_API::dispatch( 'save_messaging_config', array(
	'channel'         => 'sms',
	'sms_provider'    => 'fast2sms',
	'api_key'         => 'f2s_test_secret_77',
	'sender_id'       => 'ADUNIV',
	'dlt_template_id' => '1207169911223344',
	'endpoint_url'    => 'https://www.fast2sms.com/dev/bulkV2',
	'is_active'       => '1',
) );
$p2_save_wa = AD_Universe_ERP_API::dispatch( 'save_messaging_config', array(
	'channel'         => 'whatsapp',
	'phone_number_id' => '104293847123456',
	'waba_id'         => '109283746512345',
	'access_token'    => 'EAAG_wa_secret_token_88',
	'verify_token'    => 'my_verify_tok_1',
	'is_active'       => '1',
) );

$p2_http_calls = array();
$GLOBALS['__mock_http_post'] = static function ( string $method, string $url, array $args ) use ( &$p2_http_calls ) {
	$p2_http_calls[] = array( 'method' => $method, 'url' => $url, 'args' => $args );
	if ( str_contains( $url, 'graph.facebook.com' ) ) {
		return array( 'response' => array( 'code' => 200 ), 'body' => json_encode( array( 'messages' => array( array( 'id' => 'wamid.TEST123' ) ) ) ) );
	}
	return array( 'response' => array( 'code' => 200 ), 'body' => json_encode( array( 'return' => true, 'request_id' => 'F2S991' ) ) );
};
$p2_test_sms = AD_Universe_ERP_API::dispatch( 'send_test_sms', array( 'test_mobile' => '9825011111', 'test_message' => 'Test SMS OK' ) );
$p2_test_wa  = AD_Universe_ERP_API::dispatch( 'send_test_whatsapp', array( 'test_mobile' => '9825011111', 'test_message' => 'Test WA OK' ) );

// Bulk Promo Email + Cross-Company IDOR block
$GLOBALS['__wp_mails'] = array();
$p2_promo_ok   = AD_Universe_ERP_API::dispatch( 'send_bulk_promo_emails', array(
	'target_mode'  => 'all',
	'subject'      => 'Monsoon RO AMC Offer — {customer_name}',
	'coupon_code'  => 'RO20',
	'message_body' => 'Special 20% off AMC for {customer_name} in {area}!',
) );
$p2_promo_mails = $GLOBALS['__wp_mails'];
$p2_promo_idor  = AD_Universe_ERP_API::dispatch( 'send_bulk_promo_emails', array(
	'target_mode'  => 'selected',
	'customer_ids' => array( 999 ),
	'subject'      => 'IDOR Probe',
	'message_body' => 'Should fail 403.',
) );

// Automatic Complaint & AMC Emails via Hostinger SMTP
$GLOBALS['__wp_mails'] = array();
AD_Universe_ERP_API::dispatch( 'book_complaint', array( 'customer_id' => 1, 'problem_category' => 'RO Leakage', 'problem_description' => 'Membrane filter drip' ) );
$p2_auto_comp_mail = end( $GLOBALS['__wp_mails'] );

$GLOBALS['__wp_mails'] = array();
AD_Universe_ERP_API::dispatch( 'create_amc', array( 'customer_id' => 1, 'plan_name' => 'Gold RO AMC', 'frequency' => 'Quarterly', 'duration_months' => 12, 'amount' => 3499 ) );
$p2_auto_amc_mail = end( $GLOBALS['__wp_mails'] );

// Non-admin Billing role blocked from messaging settings & bulk promo
$GLOBALS['__test_uid']      = 4;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_billing' );
$GLOBALS['__wp_user_meta'][4]['_ad_company_id']  = '1';
$GLOBALS['__wp_user_meta'][4]['_ad_user_active'] = '1';
$p2_billing_blocked = AD_Universe_ERP_API::dispatch( 'save_messaging_config', array( 'channel' => 'email', 'smtp_host' => 'evil.host' ) );

// Universal Portal Login & Forgot OTP for Technician & Staff (Company 1) + Tenant->Owner isolation
$GLOBALS['__mock_wp_users'][77] = (object) array( 'ID' => 77, 'user_login' => 'tech_smtp', 'user_email' => 'tech77@aduniverse.in', 'display_name' => 'Tech SMTP', 'roles' => array( 'ad_technician' ) );
$GLOBALS['__wp_user_meta'][77]['_ad_company_id']  = '1';
$GLOBALS['__wp_user_meta'][77]['_ad_user_active'] = '1';
$_POST = array( 'nonce' => 'nonce_ad_portal_login_nonce', 'identifier' => 'tech_smtp', 'role' => 'technician', 'company_code' => '' );
$GLOBALS['__wp_mails'] = array();
AD_Universe_Portal_Auth::handle_portal_login_otp_request();
$p2_tech_otp_mail = end( $GLOBALS['__wp_mails'] );
preg_match( '/\b(\d{6})\b/', (string) ( $p2_tech_otp_mail['b'] ?? '' ), $p2_otp_m );
$p2_tech_otp_code = $p2_otp_m[1] ?? '';
$_POST = array( 'nonce' => 'nonce_ad_portal_login_nonce', 'identifier' => 'tech_smtp', 'role' => 'technician', 'otp' => $p2_tech_otp_code );
AD_Universe_Portal_Auth::handle_portal_login_otp_verify();
$p2_tech_otp_verify = $GLOBALS['__last_json'];

// Tenant cannot trigger Platform Owner OTP through staff endpoint
$_POST = array( 'nonce' => 'nonce_ad_portal_login_nonce', 'identifier' => 'owner', 'role' => 'admin' );
$GLOBALS['__wp_mails'] = array();
AD_Universe_Portal_Auth::handle_portal_forgot_request();
$p2_owner_blocked_via_tenant = empty( $GLOBALS['__wp_mails'] );

// Verify rebuilt Admin UI renders 3 separate cards & promo picker
$GLOBALS['__test_uid']      = 1;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$p2_ui_admin = AD_Universe_Portal_UI::render_workspace( 'admin' );

$GLOBALS['__test_uid']          = $p2_orig_uid;
$GLOBALS['__test_is_admin']     = $p2_orig_adm;
$GLOBALS['__test_wp_roles']     = $p2_orig_roles;
$GLOBALS['__mock_wpdb_row']     = $p2_orig_row;
$GLOBALS['__mock_wpdb_results'] = $p2_orig_res;
$GLOBALS['__wp_user_meta']      = $p2_orig_metas;
$GLOBALS['__mock_wp_users']     = $p2_orig_users;
if ( null !== $p2_orig_http ) {
	$GLOBALS['__mock_http_post'] = $p2_orig_http;
} else {
	unset( $GLOBALS['__mock_http_post'] );
}

ok(
	'Prompt 2 Hostinger SMTP (phpmailer_init), SMS & WhatsApp APIs, 3-Tab UI, Company Isolation, All-Portal OTP & Bulk Promo Email verified',
	! empty( $p2_save_smtp['success'] )
	&& '' === (string) ( $p2_email_masked['smtp_password'] ?? 'leak' )
	&& ! empty( $p2_email_masked['has_smtp_password'] )
	&& '' === (string) ( $p2_email_co2['smtp_host'] ?? '' )
	&& ! empty( $p2_test_email['success'] )
	&& 'smtp' === (string) ( $p2_smtp_mail['mailer'] ?? '' )
	&& 'smtp.hostinger.com' === (string) ( $p2_smtp_mail['host'] ?? '' )
	&& 465 === (int) ( $p2_smtp_mail['port'] ?? 0 )
	&& 'ssl' === (string) ( $p2_smtp_mail['encryption'] ?? '' )
	&& ! empty( $p2_save_sms['success'] )
	&& ! empty( $p2_save_wa['success'] )
	&& ! empty( $p2_test_sms['success'] )
	&& ! empty( $p2_test_wa['success'] )
	&& 2 === count( $p2_http_calls )
	&& 2 === (int) ( $p2_promo_ok['sent_count'] ?? 0 )
	&& 2 === count( $p2_promo_mails )
	&& 403 === (int) ( $p2_promo_idor['http_status'] ?? 0 )
	&& 'smtp.hostinger.com' === (string) ( $p2_auto_comp_mail['host'] ?? '' )
	&& 'smtp.hostinger.com' === (string) ( $p2_auto_amc_mail['host'] ?? '' )
	&& 403 === (int) ( $p2_billing_blocked['http_status'] ?? 0 )
	&& 6 === strlen( $p2_tech_otp_code )
	&& 'smtp.hostinger.com' === (string) ( $p2_tech_otp_mail['host'] ?? '' )
	&& ! empty( $p2_tech_otp_verify['success'] )
	&& $p2_owner_blocked_via_tenant
	&& str_contains( $p2_ui_admin, 'id="adMsgTabEmail"' )
	&& str_contains( $p2_ui_admin, 'id="adMsgTabSms" data-msg-pane="sms" hidden' )
	&& str_contains( $p2_ui_admin, 'id="adMsgTabWhatsapp" data-msg-pane="whatsapp" hidden' )
	&& str_contains( $p2_ui_admin, 'id="adSmtpPassInput"' )
	&& str_contains( $p2_ui_admin, 'id="adSendTestEmailBtn"' )
	&& str_contains( $p2_ui_admin, 'id="adSendTestSmsBtn"' )
	&& str_contains( $p2_ui_admin, 'id="adSendTestWaBtn"' )
	&& str_contains( $p2_ui_admin, 'id="adMsgPaneBulkEmail"' )
	&& ! str_contains( $p2_ui_admin, 'HostingerSecret#99' )
);

// Test 29: Prompt 3 Mobile Dropdowns, Light Mode Footer, 14-Day Free Trial Mobile Responsive & JS Export Integrity
$p3_theme_dir   = get_template_directory();
$p3_redesign_js = (string) file_get_contents( $p3_theme_dir . '/assets/js/ad-redesign.js' );
$p3_theme_js    = (string) file_get_contents( $p3_theme_dir . '/assets/js/theme.js' );
$p3_crm_css     = (string) file_get_contents( $p3_theme_dir . '/assets/css/dashboard-crm.css' );
$p3_theme_css   = (string) file_get_contents( $p3_theme_dir . '/assets/css/theme.css' );
$p3_ret_matches = substr_count( $p3_theme_js, 'returnErrorObj: true' );
ok(
	'Prompt 3 fixes: Mobile dropdowns, Light Footer, Free Trial mobile CSS & filterLocalCatalog',
	str_contains( $p3_redesign_js, 'function positionComboMenu(' )
	&& str_contains( $p3_redesign_js, "window.matchMedia('(pointer: fine)')" )
	&& str_contains( $p3_redesign_js, 'Math.abs(curW - lastComboWinWidth) > 2' )
	&& str_contains( $p3_redesign_js, 'document.contains(e.target)' )
	&& str_contains( $p3_crm_css, 'z-index: 2147483000;' )
	&& str_contains( $p3_crm_css, 'touch-action: manipulation;' )
	&& str_contains( $p3_crm_css, 'html:not([data-theme="dark"]) .ad-wire-footer' )
	&& str_contains( $p3_crm_css, 'html[data-theme="dark"] .ad-wire-footer' )
	&& str_contains( $p3_crm_css, 'grid-template-columns: minmax(0, 1fr) !important;' )
	&& str_contains( $p3_theme_css, 'grid-template-columns: minmax(0, 1fr);' )
	&& str_contains( $p3_theme_js, 'function filterLocalCatalog(' )
	&& str_contains( $p3_theme_js, '.ad-showcase-grid .mockup-product-card' )
	&& 2 === $p3_ret_matches
);

// Test 30: Security Lockdown (Admin Bar Disabled, Non-Super-Admin /wp-admin & /wp-login.php Blocked,
// Standalone App-Only Customer/Tech Shell + PATHINFO Slug Routing + Owner User Creation & Custom RBAC Polish)
$p4_prev_opts = get_option( 'ad_universe_core_settings', array() );
update_option( 'ad_universe_core_settings', array( 'portal_mode' => 'wp_local' ) );
$_REQUEST                    = array();
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__mock_wp_users']  = array_merge(
	$GLOBALS['__mock_wp_users'] ?? array(),
	array(
		(object) array( 'ID' => 9101, 'user_login' => 'super_root', 'user_email' => 'root@wp.local', 'display_name' => 'WP Root', 'roles' => array( 'administrator' ) ),
		(object) array( 'ID' => 9102, 'user_login' => 'owner_locked', 'user_email' => 'owner@ad.local', 'display_name' => 'Platform Owner', 'roles' => array( 'administrator' ) ),
		(object) array( 'ID' => 9103, 'user_login' => 'coadmin_locked', 'user_email' => 'coadmin@ad.local', 'display_name' => 'Company Admin', 'roles' => array( 'ad_crm' ) ),
		(object) array( 'ID' => 9104, 'user_login' => 'staff_locked', 'user_email' => 'staff@ad.local', 'display_name' => 'CRM Staff', 'roles' => array( 'ad_crm' ) ),
		(object) array( 'ID' => 9105, 'user_login' => 'tech_locked', 'user_email' => 'tech@ad.local', 'display_name' => 'Field Tech', 'roles' => array( 'ad_technician' ) ),
		(object) array( 'ID' => 9106, 'user_login' => 'cust_locked', 'user_email' => 'cust@ad.local', 'display_name' => 'Customer', 'roles' => array( 'ad_customer' ) ),
	)
);
$GLOBALS['__mock_admin_uids'][9101] = true;
$GLOBALS['__mock_admin_uids'][9102] = true;
update_user_meta( 9102, '_ad_owner_verified', '1' );
update_user_meta( 9102, '_ad_portal_only', '1' );
update_user_meta( 9103, '_ad_company_id', '2' );
update_user_meta( 9103, '_ad_is_company_admin', '1' );
update_user_meta( 9104, '_ad_company_id', '2' );
update_user_meta( 9105, '_ad_company_id', '2' );
update_user_meta( 9106, '_ad_company_id', '2' );

$lck_super_ok = AD_Universe_Security::is_wp_super_admin( 9101 );
$lck_owner_no = ! AD_Universe_Security::is_wp_super_admin( 9102 );
$lck_adm_no   = ! AD_Universe_Security::is_wp_super_admin( 9103 );
$lck_staff_no = ! AD_Universe_Security::is_wp_super_admin( 9104 );
$lck_tech_no  = ! AD_Universe_Security::is_wp_super_admin( 9105 );
$lck_cust_no  = ! AD_Universe_Security::is_wp_super_admin( 9106 );

$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_uid']      = 9102;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$lck_own_redir              = (string) AD_Universe_Portal_Auth::restrict_non_admin_wp_backend();

$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_uid']      = 9105;
$GLOBALS['__test_wp_roles'] = array( 'ad_technician' );
$lck_tech_redir             = (string) AD_Universe_Portal_Auth::restrict_non_admin_wp_backend();

$GLOBALS['__test_uid']      = 9106;
$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );
$lck_cust_redir             = (string) AD_Universe_Portal_Auth::restrict_non_admin_wp_backend();
$lck_login_cust_redir       = (string) AD_Universe_Portal_Auth::restrict_wp_login_page();

// Logged-out visitor hitting /wp-admin or /wp-login.php redirects away from wp-login.php
$GLOBALS['__test_logged_in'] = false;
$lck_guest_admin             = (string) AD_Universe_Portal_Auth::restrict_non_admin_wp_backend();
$_SERVER['REQUEST_METHOD']   = 'GET';
unset( $_GET['ad_super_admin'] );
$lck_guest_login             = (string) AD_Universe_Portal_Auth::restrict_wp_login_page();

// Standalone app-only route lockdown for logged-in Customer & Technician
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__test_is_admin']  = false;
$_GET = array( 'ad_page' => 'pricing' );
$GLOBALS['__test_uid']      = 9106;
$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );
$lck_cust_site_block        = (string) AD_Universe_Portal_Auth::enforce_standalone_app_lockdown();

$_GET = array();
$GLOBALS['__test_uid']      = 9105;
$GLOBALS['__test_wp_roles'] = array( 'ad_technician' );
$lck_tech_site_block        = (string) AD_Universe_Portal_Auth::enforce_standalone_app_lockdown();

// Verify Customer & Technician PWA HTML contains zero website back links & clean app logout redirects
$cust_auth_html = AD_Universe_Customer_PWA::render_auth_shell();
$tech_auth_html = AD_Universe_Technician_PWA::render_auth_shell();

// Reset test globals back cleanly
update_option( 'ad_universe_core_settings', $p4_prev_opts );
$GLOBALS['__test_uid']       = 1;
$GLOBALS['__test_is_admin']  = true;
$GLOBALS['__test_wp_roles']  = array( 'administrator' );
$GLOBALS['__test_logged_in'] = false;
$_GET = array();

$core_src    = (string) file_get_contents( __DIR__ . '/../wp-content/plugins/ad-universe-core/ad-universe-core.php' );
$theme_fn    = (string) file_get_contents( $p3_theme_dir . '/functions.php' );
$erp_api_src = (string) file_get_contents( __DIR__ . '/../wp-content/plugins/ad-universe-core/includes/class-ad-erp-api.php' );
$suite_ui_s  = (string) file_get_contents( __DIR__ . '/../wp-content/plugins/ad-universe-core/includes/class-ad-suite-ui.php' );

$lck_checks = array(
	'bar_hidden'  => ! empty( $GLOBALS['__test_admin_bar_hidden'] ),
	'bar_vis_no'  => false === ( $GLOBALS['__test_admin_bar_visible'] ?? true ),
	'super_ok'    => $lck_super_ok,
	'owner_no'    => $lck_owner_no,
	'adm_no'      => $lck_adm_no,
	'staff_no'    => $lck_staff_no,
	'tech_no'     => $lck_tech_no,
	'cust_no'     => $lck_cust_no,
	'own_r'       => str_contains( $lck_own_redir, 'ad_portal=owner' ),
	'tech_r'      => str_contains( $lck_tech_redir, 'ad_portal=technician' ),
	'cust_r'      => str_contains( $lck_cust_redir, 'ad_portal=customer' ),
	'login_cust'  => str_contains( $lck_login_cust_redir, 'ad_portal=customer' ),
	'guest_adm'   => str_contains( $lck_guest_admin, 'ad_portal=customer' ),
	'guest_login' => str_contains( $lck_guest_login, 'ad_portal=customer' ),
	'cust_site'   => str_contains( $lck_cust_site_block, 'ad_portal=customer' ),
	'tech_site'   => str_contains( $lck_tech_site_block, 'ad_portal=technician' ),
	'cust_clean'  => ! str_contains( $cust_auth_html, 'Back to website' ) && ! str_contains( $cust_auth_html, 'Return to Store' ),
	'tech_clean'  => ! str_contains( $tech_auth_html, 'Back to website' ) && ! str_contains( $tech_auth_html, '>Website<' ),
	'core_hook'   => str_contains( $core_src, "add_filter( 'show_admin_bar', '__return_false'" ),
	'fn_hook'     => str_contains( $theme_fn, "show_admin_bar', '__return_false'" ),
	'erp_owner'   => str_contains( $erp_api_src, 'is_verified_owner_user( $uid )' ),
	'slug_link'   => str_contains( $suite_ui_s, '/admin &#8599;' ),
	'js_reopen'   => str_contains( $p3_theme_js, "'save_company', 'create_company'" ),
);
$lck_failed_keys = array_keys( array_filter( $lck_checks, static fn( bool $v ): bool => ! $v ) );
ok(
	'WP Admin Bar disabled, non-Super-Admin /wp-admin + /wp-login.php blocked, Standalone App isolation & core flows verified',
	empty( $lck_failed_keys ),
	'Failed sub-checks: ' . implode( ', ', $lck_failed_keys )
);

// Phase 1 Upgrade Test 31: Isolated Admin Shell, Stale Dispatch Sync, Closed+OTP Lock + Reopen & Universal 3-Language i18n
if ( ! function_exists( 'language_attributes' ) ) { function language_attributes(): void { echo 'lang="en-US"'; } }
if ( ! function_exists( 'bloginfo' ) ) { function bloginfo( string $k = '' ): void { if ( 'charset' === $k ) echo 'UTF-8'; } }
if ( ! function_exists( 'wp_head' ) ) { function wp_head(): void {} }
if ( ! function_exists( 'body_class' ) ) { function body_class( $cls = '' ): void { echo 'class="' . htmlspecialchars( implode( ' ', ad_universe_safe_body_classes( is_array( $cls ) ? $cls : array() ) ), ENT_QUOTES ) . '"'; } }
if ( ! function_exists( 'wp_body_open' ) ) { function wp_body_open(): void {} }
if ( ! function_exists( 'wp_footer' ) ) { function wp_footer(): void {} }
if ( ! function_exists( 'get_header' ) ) { function get_header(): void {} }
if ( ! function_exists( 'get_footer' ) ) { function get_footer(): void {} }
if ( ! function_exists( 'get_template_part' ) ) { function get_template_part( string $slug ): void {} }
if ( ! function_exists( 'wp_kses_post' ) ) { function wp_kses_post( string $s ): string { return $s; } }
$_GET = array( 'ad_portal' => 'admin' );
$GLOBALS['__test_logged_in'] = false;
$GLOBALS['__test_uid']       = 0;
$GLOBALS['__test_wp_roles']  = array();
ob_start();
include $p3_theme_dir . '/header.php';
$p1_hdr_html = (string) ob_get_clean();
ob_start();
include $p3_theme_dir . '/template-parts/portal-login.php';
$p1_login_html = (string) ob_get_clean();
ob_start();
include $p3_theme_dir . '/footer.php';
$p1_ftr_html = (string) ob_get_clean();
$p1_shell_isolated = str_contains( $p1_hdr_html, 'ad-portal-outer' )
	&& ! str_contains( $p1_hdr_html, 'class="pub-rail' )
	&& ! str_contains( $p1_hdr_html, 'class="pub-bar"' )
	&& ! str_contains( $p1_ftr_html, 'ad-wire-footer' )
	&& str_contains( $p1_login_html, 'ad-portal-viewport' )
	&& str_contains( $p1_login_html, 'ad-portal-auth-viewport' );

$p1_orig_row = $GLOBALS['__mock_wpdb_row'] ?? null;
$p1_orig_res = $GLOBALS['__mock_wpdb_results'] ?? null;
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__test_uid']       = 1;
$GLOBALS['__test_is_admin']  = true;
$GLOBALS['__test_wp_roles']  = array( 'administrator' );
$_GET = array( 'ad_portal' => 'admin' );
$wpdb->updated = array();
$p1_ticket_state = array(
	'id'                  => 510,
	'company_id'          => 1,
	'ticket_no'           => 'TKT-2026-510',
	'customer_id'         => 88,
	'technician_id'       => 11,
	'area'                => 'Alkapuri',
	'problem_category'    => 'RO Purifier',
	'problem_description' => 'Membrane pressure low',
	'status'              => 'In Repair',
	'completion_otp'      => '774411',
	'otp_verified_at'     => null,
	'closed_at'           => null,
	'created_at'          => current_time( 'mysql' ),
	'custom_fields_json'  => '{}',
);
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) use ( &$p1_ticket_state ) {
	if ( str_contains( $q, 'wp_user_id' ) ) {
		return null;
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return $p1_ticket_state;
	}
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return array( 'id' => 11, 'company_id' => 1, 'full_name' => 'Rahul Tech', 'is_online' => 1, 'status' => 'active', 'is_active' => 1 );
	}
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array( 'id' => 1, 'name' => 'AD Universe', 'package_tier' => 'premier', 'status' => 'active', 'settings_json' => '{}' );
	}
	return null;
};
$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) use ( &$p1_ticket_state ) {
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array( array_merge( $p1_ticket_state, array( 'dispatch_customer' => 'Ramesh Patel', 'dispatch_area' => 'Alkapuri', 'assigned_tech_name' => 'Rahul Tech' ) ) );
	}
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return array( array( 'id' => 11, 'full_name' => 'Rahul Tech', 'mobile' => '9898011111', 'is_online' => 1, 'status' => 'active', 'categories' => 'RO Purifier', 'service_areas' => 'Alkapuri', 'last_lat' => '22.31', 'last_lng' => '73.18' ) );
	}
	return array();
};
$p1_stale_assign = AD_Universe_ERP_API::dispatch( 'assign_dispatch_technician', array( 'complaint_id' => 510, 'technician_id' => 11 ) );
$p1_bad_close    = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 510, 'status' => 'Closed', 'otp' => '000000' ) );
$p1_ok_close     = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 510, 'status' => 'Closed', 'otp' => '774411' ) );
if ( ! empty( $p1_ok_close['success'] ) ) {
	$p1_ticket_state['status']          = 'Closed';
	$p1_ticket_state['otp_verified_at'] = current_time( 'mysql' );
	$p1_ticket_state['closed_at']       = current_time( 'mysql' );
}
$p1_locked_block = AD_Universe_ERP_API::dispatch( 'update_complaint', array( 'complaint_id' => 510, 'status' => 'In Repair' ) );
$p1_sync_res     = AD_Universe_ERP_API::dispatch( 'sync_dispatch_state', array() );
$p1_locked_html  = AD_Universe_Portal_UI::render_workspace( 'admin' );
$GLOBALS['__test_uid']      = 9202;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
$p1_crm_reopen   = AD_Universe_ERP_API::dispatch( 'reopen_complaint', array( 'complaint_id' => 510 ) );
$GLOBALS['__test_uid']      = 1;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$p1_adm_reopen   = AD_Universe_ERP_API::dispatch( 'reopen_complaint', array( 'complaint_id' => 510 ) );
$GLOBALS['__mock_wpdb_row']     = $p1_orig_row;
$GLOBALS['__mock_wpdb_results'] = $p1_orig_res;
$GLOBALS['__test_logged_in']    = false;
$_GET = array();

$p1_redesign_js = (string) file_get_contents( $p3_theme_dir . '/assets/js/ad-redesign.js' );
$p1_disp_js     = (string) file_get_contents( $p3_theme_dir . '/assets/js/service-dispatch.js' );
$p1_i18n_keys   = array( 'Book Service / Complaint', 'RO Purifier', 'Water Softener', 'Gas / Electric Geyser', 'Washing Machine', 'Split AC', 'Verified & Locked', 'Reopen Ticket', 'Step 1 · Tech Customer View', 'Verify 6-Digit OTP & Close Job' );
$p1_i18n_ok     = true;
foreach ( $p1_i18n_keys as $ik ) {
	if ( substr_count( $p1_redesign_js, "'" . $ik . "':" ) < 2 ) {
		$p1_i18n_ok = false;
	}
}
$p1_sub = array(
	'isolated_shell' => $p1_shell_isolated,
	'stale_synced'   => ! empty( $p1_stale_assign['stale_synced'] ) && ! str_contains( (string) ( $p1_stale_assign['message'] ?? '' ), 'Refresh the workspace' ) && ! empty( $p1_stale_assign['ticket']['id'] ),
	'bad_otp_block'  => empty( $p1_bad_close['success'] ),
	'close_locked'   => ! empty( $p1_ok_close['success'] ) && ! empty( $p1_ok_close['complaint']['is_locked'] ),
	'edit_blocked'   => (int) ( $p1_locked_block['http_status'] ?? 0 ) === 409 && ! empty( $p1_locked_block['locked'] ),
	'crm_denied'     => (int) ( $p1_crm_reopen['http_status'] ?? 0 ) === 403,
	'adm_reopen'     => ! empty( $p1_adm_reopen['success'] ) && empty( $p1_adm_reopen['complaint']['is_locked'] ) && 'Assigned' === ( $p1_adm_reopen['complaint']['status'] ?? '' ),
	'sync_api'       => ! empty( $p1_sync_res['success'] ) && isset( $p1_sync_res['complaints'][0]['is_locked'], $p1_sync_res['technicians'][0]['name'] ),
	'dom_locked'     => str_contains( $p1_locked_html, 'is-otp-locked' ) && str_contains( $p1_locked_html, 'Reopen Ticket' ) && str_contains( $p1_locked_html, 'disabled' ),
	'disp_poll'      => str_contains( $p1_disp_js, 'sync_dispatch_state' ) && str_contains( $p1_disp_js, 'applyRowLockAndStatus' ),
	'i18n_3lang'     => $p1_i18n_ok && str_contains( $p1_redesign_js, 'trig.disabled = !!sel.disabled' ),
);
$p1_failed = array_keys( array_filter( $p1_sub, static fn( bool $v ): bool => ! $v ) );
ok(
	'Phase 1 Upgrades: Isolated Admin Shell, Live Dispatch Self-Healing Sync, Closed+OTP Lock & Reopen, Universal 3-Language i18n verified',
	empty( $p1_failed ),
	'Failed sub-checks: ' . implode( ', ', $p1_failed )
);

// ── Test 32: Phase 2 Customer PWA Decoupled Navigation, Dashboard Redesign, Interactive Appliance History & Mandatory Star Review Routing ──
$p2_orig_uid     = $GLOBALS['__test_uid'] ?? 1;
$p2_orig_admin   = $GLOBALS['__test_is_admin'] ?? true;
$p2_orig_roles   = $GLOBALS['__test_wp_roles'] ?? array( 'administrator' );
$p2_orig_logged  = $GLOBALS['__test_logged_in'] ?? false;
$p2_orig_var     = $GLOBALS['__mock_wpdb_var'] ?? null;
$p2_orig_row     = $GLOBALS['__mock_wpdb_row'] ?? null;
$p2_orig_res     = $GLOBALS['__mock_wpdb_results'] ?? null;
$p2_orig_meta    = $GLOBALS['__test_user_meta'] ?? array();

$GLOBALS['__test_logged_in']            = true;
$GLOBALS['__test_uid']                  = 1;
$GLOBALS['__test_is_admin']             = true;
$GLOBALS['__test_wp_roles']             = array( 'administrator' );
$GLOBALS['__test_user_meta'][1]         = array( '_ad_company_id' => 1 );
$GLOBALS['__test_user_meta'][9501]      = array( '_ad_company_id' => 1 );
$GLOBALS['__test_user_meta'][9502]      = array( '_ad_company_id' => 1 );
$GLOBALS['__wp_options']['ad_company_settings_1'] = array();

$p2_saved_comp_cf = '{}';
$GLOBALS['__mock_wpdb_var'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_customers' ) && str_contains( $q, 'wp_user_id' ) ) {
		return str_contains( $q, '9502' ) ? 702 : 701;
	}
	if ( str_contains( $q, 'ad_customers' ) && str_contains( $q, 'id = 701' ) ) {
		return 701;
	}
	return 0;
};
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) use ( &$p2_saved_comp_cf ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array(
			'id'            => 1,
			'name'          => 'AD Sales & Service',
			'package_tier'  => 'premier',
			'status'        => 'active',
			'settings_json' => wp_json_encode( array( 'google_review_url' => 'https://g.page/r/ad-universe/review', 'review_msg' => 'Thanks for rating us 5 stars!' ) ),
		);
	}
	if ( str_contains( $q, 'ad_appliances' ) ) {
		return array( 'id' => 801, 'company_id' => 1, 'customer_id' => 701, 'address_id' => 1, 'category' => 'RO Purifier', 'brand' => 'AD Universe', 'model_name' => 'Copper Plus RO', 'serial_number' => 'SN-801', 'purchase_date' => '2025-01-10', 'warranty_until' => '2027-01-10', 'is_active' => 1 );
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array(
			'id'                  => 601,
			'company_id'          => 1,
			'ticket_no'           => 'TKT-26-0601',
			'customer_id'         => 701,
			'appliance_id'        => 801,
			'technician_id'       => 11,
			'status'              => 'Closed',
			'problem_category'    => 'RO Leakage',
			'problem_description' => 'Membrane housing dripping',
			'work_completed_at'   => '2026-12-07 15:30:00',
			'otp_verified_at'     => '2026-12-07 15:35:00',
			'closed_at'           => '2026-12-07 15:35:00',
			'engineer_remark'     => 'Replaced O-ring & 80 GPD membrane',
			'custom_fields_json'  => $p2_saved_comp_cf,
		);
	}
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return array( 'id' => 11, 'company_id' => 1, 'full_name' => 'Rahul Tech', 'skill_category' => 'RO Purifier', 'is_active' => 1, 'status' => 'active' );
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		return array( 'id' => 701, 'company_id' => 1, 'full_name' => 'Kiran Patel', 'mobile' => '9898077777', 'area' => 'Alkapuri', 'city' => 'Vadodara' );
	}
	return null;
};
$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) use ( &$p2_saved_comp_cf ) {
	if ( str_contains( $q, 'ad_crm_masters' ) ) {
		return array(
			array(
				'id'          => 301,
				'company_id'  => 1,
				'master_type' => 'promo_banner',
				'code'        => 'VIP20',
				'name'        => 'Special RO Membrane Exchange',
				'meta_json'   => wp_json_encode( array( 'customer_id' => 701, 'description' => '20% Off for Kiran', 'cta_label' => 'Claim Now', 'cta_target' => 'book', 'accent' => 'teal' ) ),
				'is_active'   => 1,
			),
			array(
				'id'          => 302,
				'company_id'  => 1,
				'master_type' => 'promo_banner',
				'code'        => 'OTHER',
				'name'        => 'Private For Customer 702',
				'meta_json'   => wp_json_encode( array( 'customer_id' => 702, 'description' => 'Hidden for 701', 'cta_label' => 'Book', 'cta_target' => 'book', 'accent' => 'indigo' ) ),
				'is_active'   => 1,
			),
		);
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		return array(
			array(
				'id'                  => 601,
				'company_id'          => 1,
				'ticket_no'           => 'TKT-26-0601',
				'customer_id'         => 701,
				'appliance_id'        => 801,
				'technician_id'       => 11,
				'assigned_tech_name'  => 'Rahul Tech',
				'status'              => 'Closed',
				'problem_category'    => 'RO Leakage',
				'problem_description' => 'Membrane housing dripping',
				'work_completed_at'   => '2026-12-07 15:30:00',
				'closed_at'           => '2026-12-07 15:35:00',
				'engineer_remark'     => 'Replaced O-ring & 80 GPD membrane',
				'custom_fields_json'  => $p2_saved_comp_cf,
			),
		);
	}
	if ( str_contains( $q, 'ad_part_submissions' ) ) {
		return array(
			array( 'id' => 91, 'company_id' => 1, 'complaint_id' => 601, 'item_id' => 12, 'part_name' => '80 GPD Membrane', 'qty' => 1, 'unit_price' => 1250, 'wholesale_cost' => 500, 'status' => 'Approved' ),
			array( 'id' => 92, 'company_id' => 1, 'complaint_id' => 601, 'item_id' => 13, 'part_name' => 'Rejected Part', 'qty' => 1, 'unit_price' => 100, 'wholesale_cost' => 40, 'status' => 'Rejected' ),
		);
	}
	if ( str_contains( $q, 'ad_invoices' ) ) {
		return array(
			array( 'id' => 401, 'company_id' => 1, 'customer_id' => 701, 'invoice_no' => 'INV-26-401', 'grand_total' => 1500.00, 'paid_amount' => 300.00, 'payment_status' => 'Partial', 'is_held' => 0, 'created_at' => '2026-12-07 16:00:00' ),
		);
	}
	if ( str_contains( $q, 'ad_appliances' ) ) {
		return array(
			array( 'id' => 801, 'company_id' => 1, 'customer_id' => 701, 'address_id' => 1, 'category' => 'RO Purifier', 'brand' => 'AD Universe', 'model_name' => 'Copper Plus RO', 'serial_number' => 'SN-801', 'warranty_until' => '2027-01-10', 'is_active' => 1 ),
		);
	}
	return array();
};

$p2_save_banner = AD_Universe_ERP_API::dispatch(
	'save_crm_master',
	array(
		'master_type'          => 'promo_banner',
		'code'                 => 'OFF25',
		'name'                 => 'Monsoon Filter Upgrade',
		'meta_customer_id'     => 701,
		'meta_cta_label'       => 'Upgrade RO',
		'meta_cta_target'      => 'book',
		'meta_banner_subtitle' => 'Save Rs.500 on Genuine RO Filters',
		'meta_accent'          => 'emerald',
	)
);
$p2_save_gurl = AD_Universe_ERP_API::dispatch(
	'save_company_settings',
	array(
		'inv_prefix'        => 'INV-',
		'google_review_url' => 'https://g.page/r/ad-universe/review',
	)
);

// Switch to Customer 701 (uid 9501)
$GLOBALS['__test_uid']      = 9501;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );

$p2_cust_dash    = AD_Universe_ERP_API::dispatch( 'dashboard_data', array() );
$p2_app_hist     = AD_Universe_ERP_API::dispatch( 'get_appliance_history', array( 'appliance_id' => 801 ) );
$p2_comp_detail  = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 601 ) );
$p2_low_rev      = AD_Universe_ERP_API::dispatch( 'submit_complaint_review', array( 'complaint_id' => 601, 'rating' => 2, 'comment' => 'Technician arrived late' ) );
$p2_high_rev     = AD_Universe_ERP_API::dispatch( 'submit_complaint_review', array( 'complaint_id' => 601, 'rating' => 5, 'comment' => 'Clean and fast RO service!' ) );

// Cross-customer IDOR check: Customer 702 (uid 9502) must be blocked from 701's appliance & complaint
$GLOBALS['__test_uid'] = 9502;
$p2_idor_hist          = AD_Universe_ERP_API::dispatch( 'get_appliance_history', array( 'appliance_id' => 801 ) );
$p2_idor_rev           = AD_Universe_ERP_API::dispatch( 'submit_complaint_review', array( 'complaint_id' => 601, 'rating' => 5 ) );

// Render decoupled Customer PWA HTML via Customer 701
$GLOBALS['__test_uid'] = 9501;
$p2_cust_html          = AD_Universe_Customer_PWA::render_app(
	array(
		'user'           => (object) array( 'ID' => 9501, 'display_name' => 'Kiran Patel', 'user_login' => 'kiran98', 'user_email' => 'kiran@example.com' ),
		'ajax_url'       => '/wp-admin/admin-ajax.php',
		'nonce'          => 'test_nonce',
		'complaints'     => $p2_cust_dash['complaints'] ?? array(),
		'cust_addrs'     => array(),
		'my_cust_row'    => $p2_cust_dash['customer_row'] ?? array( 'id' => 701, 'full_name' => 'Kiran Patel' ),
		'my_apps'        => $p2_cust_dash['my_appliances'] ?? array(),
		'amcs'           => array(),
		'invoices'       => $p2_cust_dash['invoices'] ?? array(),
		'inventory'      => array(),
		'cust_notifs'    => array( array( 'id' => 1, 'title' => 'Filter Alert', 'message' => 'Time for TDS check', 'is_read' => 0, 'created_at' => '2026-12-07' ) ),
		'issue_opts'     => array( 'RO Leakage' ),
		'cat_opts'       => array( 'RO Purifier' ),
		'brand_opts'     => array( 'AD Universe' ),
		'promo_banners'  => $p2_cust_dash['promo_banners'] ?? array(),
		'company_public' => $p2_cust_dash['company_public'] ?? array(),
	)
);

$p2_home_pos   = strpos( $p2_cust_html, 'id="adCustScreenHome"' );
$p2_comp_pos   = strpos( $p2_cust_html, 'id="adCustScreenComplaints"' );
$p2_notif_pos  = strpos( $p2_cust_html, 'id="adCustAppNotifBanner"' );
$p2_home_clean = ( false !== $p2_home_pos && false !== $p2_comp_pos && false !== $p2_notif_pos && $p2_notif_pos > $p2_comp_pos );

$p2_redesign_js = (string) file_get_contents( $p3_theme_dir . '/assets/js/ad-redesign.js' );
$p2_theme_js    = (string) file_get_contents( $p3_theme_dir . '/assets/js/theme.js' );
$p2_cust_css    = (string) file_get_contents( $p3_theme_dir . '/assets/css/customer-pwa.css' );
$p2_suite_ui    = (string) file_get_contents( __DIR__ . '/../wp-content/plugins/ad-universe-core/includes/class-ad-suite-ui.php' );
$p2_sub         = array(
	'save_banner'     => ! empty( $p2_save_banner['success'] ) && 701 === (int) ( $p2_save_banner['master']['meta']['customer_id'] ?? 0 ),
	'save_gurl'       => ! empty( $p2_save_gurl['success'] ),
	'banner_filter'   => count( $p2_cust_dash['promo_banners'] ?? array() ) === 1 && 'VIP20' === ( $p2_cust_dash['promo_banners'][0]['badge'] ?? '' ),
	'home_dashboard'  => $p2_home_clean && ! str_contains( $p2_cust_html, 'id="adCustScreenTrack"' ) && str_contains( $p2_cust_html, 'id="adCustPromoCarousel"' ) && str_contains( $p2_cust_html, 'id="adCustHomeTicketsCard"' ) && str_contains( $p2_cust_html, 'id="adCustHomeDueBillCard"' ) && str_contains( $p2_cust_html, 'id="adCustHomePayNowBtn"' ) && str_contains( $p2_cust_html, '1,200.00' ),
	'decoupled_tabs'  => str_contains( $p2_cust_html, 'data-cust-nav="complaints"' ) && str_contains( $p2_cust_html, 'data-cust-nav="tickets"' ) && str_contains( $p2_cust_html, 'data-cust-nav="bills"' ) && str_contains( $p2_cust_html, 'id="adCustScreenNotifications"' ) && str_contains( $p2_cust_html, 'id="adCustScreenApplianceHistory"' ) && ! str_contains( $p2_cust_html, 'fa-wrench' ) && ! str_contains( $p2_cust_html, 'fa-screwdriver-wrench' ),
	'app_history_api' => ! empty( $p2_app_hist['success'] ) && count( $p2_app_hist['history'] ?? array() ) === 1 && 'Rahul Tech' === ( $p2_app_hist['history'][0]['technician_name'] ?? '' ) && count( $p2_app_hist['history'][0]['parts_used'] ?? array() ) === 1 && ! array_key_exists( 'wholesale_cost', $p2_app_hist['history'][0]['parts_used'][0] ?? array() ),
	'detail_review'   => ! empty( $p2_comp_detail['review_required'] ) && 'Rahul Tech' === ( $p2_comp_detail['complaint']['technician_name'] ?? '' ) && ! empty( $p2_comp_detail['complaint']['work_performed'] ),
	'low_star_priv'   => ! empty( $p2_low_rev['success'] ) && empty( $p2_low_rev['show_google_review'] ) && '' === ( $p2_low_rev['google_review_url'] ?? '' ),
	'high_star_goog'  => ! empty( $p2_high_rev['success'] ) && ! empty( $p2_high_rev['show_google_review'] ) && 'https://g.page/r/ad-universe/review' === ( $p2_high_rev['google_review_url'] ?? '' ),
	'idor_blocked'    => (int) ( $p2_idor_hist['http_status'] ?? 0 ) === 403 && (int) ( $p2_idor_rev['http_status'] ?? 0 ) === 403,
	'js_modal_ids'    => str_contains( $p2_theme_js, "getElementById('adCompDetailModal')" ) && str_contains( $p2_theme_js, 'openApplianceHistory' ) && str_contains( $p2_theme_js, 'submitComplaintReview' ) && str_contains( $p2_theme_js, 'pay-bills' ) && str_contains( $p2_theme_js, 'ad-cust-pay-bill-tabs' ),
	'auto_review_ux'  => str_contains( $p2_cust_html, 'window.AD_CUST_PENDING_REVIEW_ID = 601;' ) && str_contains( $p2_theme_js, 'AD_CUST_PENDING_REVIEW_ID' ) && str_contains( $p2_theme_js, 'adRevLockBound' ) && str_contains( $p2_cust_css, '.ad-erp-action.is-locked' ) && str_contains( $p2_cust_css, '.ad-cust-dash-ticket-link' ),
	'admin_banner_ui' => str_contains( $p2_suite_ui, 'name="meta_cta_target"' ) && str_contains( $p2_suite_ui, 'name="meta_accent"' ) && str_contains( $p2_suite_ui, 'name="meta_image_url"' ),
	'i18n_phase2'     => substr_count( $p2_redesign_js, "'Pay & Bills':" ) >= 2 && substr_count( $p2_redesign_js, "'Appliance Service History':" ) >= 2 && substr_count( $p2_redesign_js, "'Submit Mandatory Review':" ) >= 2 && substr_count( $p2_redesign_js, "'Banner Style':" ) >= 2 && substr_count( $p2_redesign_js, "'Close Summary':" ) >= 2,
);

$GLOBALS['__test_uid']            = $p2_orig_uid;
$GLOBALS['__test_is_admin']       = $p2_orig_admin;
$GLOBALS['__test_wp_roles']       = $p2_orig_roles;
$GLOBALS['__test_logged_in']      = $p2_orig_logged;
$GLOBALS['__test_user_meta']      = $p2_orig_meta;
$GLOBALS['__mock_wpdb_var']       = $p2_orig_var;
$GLOBALS['__mock_wpdb_row']       = $p2_orig_row;
$GLOBALS['__mock_wpdb_results']   = $p2_orig_res;

$p2_failed = array_keys( array_filter( $p2_sub, static fn( bool $v ): bool => ! $v ) );
ok(
	'Phase 2 Customer PWA: Decoupled Routes, Home Dashboard + Due Bill Pay + Promo Carousel, Clickable Appliance History & Mandatory Star Review Gate verified',
	empty( $p2_failed ),
	'Failed sub-checks: ' . implode( ', ', $p2_failed )
);

// ── Test 34: Multi-Tenant Global Search, Detail Fetch IDOR, URL/AJAX Slug Isolation & Clean Company Creation ──
$mt_orig_uid     = $GLOBALS['__test_uid'];
$mt_orig_admin   = $GLOBALS['__test_is_admin'];
$mt_orig_roles   = $GLOBALS['__test_wp_roles'];
$mt_orig_logged  = $GLOBALS['__test_logged_in'];
$mt_orig_meta    = $GLOBALS['__test_user_meta'];
$mt_orig_var     = $GLOBALS['__mock_wpdb_var'];
$mt_orig_row     = $GLOBALS['__mock_wpdb_row'];
$mt_orig_res     = $GLOBALS['__mock_wpdb_results'];
$mt_orig_req_uri = $_SERVER['REQUEST_URI'] ?? '/';
$mt_orig_ref     = $_SERVER['HTTP_REFERER'] ?? null;
$mt_orig_req     = $_REQUEST;
$mt_orig_get     = $_GET;
$mt_orig_cookie  = $_COOKIE;
$mt_orig_pagenow = $GLOBALS['pagenow'] ?? null;

$mt_inserted = array();
$mt_queries  = array();
$GLOBALS['__test_logged_in'] = true;

// Wrap $wpdb to capture every SQL query and table insert cleanly for assertion.
$mt_orig_wpdb = $wpdb;
$wpdb = new class( $mt_orig_wpdb, $mt_inserted, $mt_queries ) {
	private $inner;
	private $ins_ref;
	private $q_ref;
	public string $prefix = 'wp_';
	public int $insert_id = 1;
	public string $last_error = '';
	public function __construct( $i, &$ins, &$q ) {
		$this->inner   = $i;
		$this->ins_ref = &$ins;
		$this->q_ref   = &$q;
	}
	public function prepare( string $q, ...$a ): string { return $this->inner->prepare( $q, ...$a ); }
	public function esc_like( string $t ): string { return addcslashes( $t, '_%\\' ); }
	public function query( string $q ) { $this->q_ref[] = $q; return $this->inner->query( $q ); }
	public function get_var( string $q ) { $this->q_ref[] = $q; return $this->inner->get_var( $q ); }
	public function get_row( string $q, string $o = ARRAY_A ) { $this->q_ref[] = $q; return $this->inner->get_row( $q, $o ); }
	public function get_results( string $q, string $o = ARRAY_A ) { $this->q_ref[] = $q; return $this->inner->get_results( $q, $o ); }
	public function insert( string $t, array $d ) {
		$this->ins_ref[] = array( 'table' => $t, 'data' => $d );
		$res             = $this->inner->insert( $t, $d );
		$this->insert_id = (int) $this->inner->insert_id;
		return $res;
	}
	public function update( string $t, array $d, array $w ) { return $this->inner->update( $t, $d, $w ); }
};

$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		if ( str_contains( $q, "aymanbeautystudio" ) || str_contains( $q, "id = 2" ) ) {
			return array( 'id' => 2, 'company_code' => 'CO-AYMAN2', 'company_slug' => 'aymanbeautystudio', 'name' => 'Ayman Beauty Studio', 'package_tier' => 'premier', 'status' => 'active', 'max_users' => 25 );
		}
		if ( str_contains( $q, "adservice" ) || str_contains( $q, "id = 1" ) ) {
			return array( 'id' => 1, 'company_code' => 'ADU-001', 'company_slug' => 'adservice', 'name' => 'AD Service', 'package_tier' => 'premier', 'status' => 'active', 'max_users' => 100 );
		}
		return null;
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		// Strict company_id check in mock DB: customer 101 belongs ONLY to company 1; customer 201 ONLY to company 2.
		if ( str_contains( $q, 'company_id = 1' ) && str_contains( $q, 'id = 101' ) ) {
			return array( 'id' => 101, 'company_id' => 1, 'customer_code' => 'CUST-101', 'full_name' => 'Co1 Customer', 'mobile' => '9876543210' );
		}
		if ( str_contains( $q, 'company_id = 2' ) && str_contains( $q, 'id = 201' ) ) {
			return array( 'id' => 201, 'company_id' => 2, 'customer_code' => 'CUST-201', 'full_name' => 'Ayman VIP Client', 'mobile' => '9123456789' );
		}
		return null;
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		// Complaint 501 / TKT-501 belongs ONLY to company 1; Complaint 601 / TKT-601 ONLY to company 2.
		if ( str_contains( $q, 'company_id = 1' ) && ( str_contains( $q, 'id = 501' ) || str_contains( $q, 'TKT-501' ) ) ) {
			return array( 'id' => 501, 'company_id' => 1, 'ticket_no' => 'TKT-501', 'customer_id' => 101, 'status' => 'New', 'problem_category' => 'RO Leakage' );
		}
		if ( str_contains( $q, 'company_id = 2' ) && ( str_contains( $q, 'id = 601' ) || str_contains( $q, 'TKT-601' ) ) ) {
			return array( 'id' => 601, 'company_id' => 2, 'ticket_no' => 'TKT-601', 'customer_id' => 201, 'status' => 'New', 'problem_category' => 'Spa Machine Issue' );
		}
		return null;
	}
	if ( str_contains( $q, 'ad_appliances' ) ) {
		if ( str_contains( $q, 'company_id = 1' ) && str_contains( $q, 'id = 801' ) ) {
			return array( 'id' => 801, 'company_id' => 1, 'customer_id' => 101, 'brand' => 'Kent', 'model_name' => 'Grand' );
		}
		return null;
	}
	return null;
};

$GLOBALS['__mock_wpdb_results'] = static function ( string $q ) {
	if ( str_contains( $q, 'FROM wp_ad_companies' ) ) {
		return array(
			array( 'id' => 1, 'company_code' => 'ADU-001', 'company_slug' => 'adservice', 'name' => 'AD Service', 'owner_email' => 'owner@adservice.in', 'package_tier' => 'premier', 'status' => 'active' ),
			array( 'id' => 2, 'company_code' => 'CO-AYMAN2', 'company_slug' => 'aymanbeautystudio', 'name' => 'Ayman Beauty Studio', 'owner_email' => 'hello@ayman.in', 'package_tier' => 'premier', 'status' => 'active' ),
		);
	}
	if ( str_contains( $q, 'FROM wp_ad_customers' ) ) {
		if ( str_contains( $q, 'company_id = 2' ) ) {
			return array( array( 'id' => 201, 'company_id' => 2, 'customer_code' => 'CUST-201', 'full_name' => 'Ayman VIP Client', 'mobile' => '9123456789' ) );
		}
		if ( str_contains( $q, 'company_id = 1' ) ) {
			return array( array( 'id' => 101, 'company_id' => 1, 'customer_code' => 'CUST-101', 'full_name' => 'Co1 Customer', 'mobile' => '9876543210' ) );
		}
		return array();
	}
	if ( str_contains( $q, 'FROM wp_ad_complaints' ) ) {
		if ( str_contains( $q, 'company_id = 2' ) ) {
			return array( array( 'id' => 601, 'company_id' => 2, 'ticket_no' => 'TKT-601', 'customer_id' => 201, 'problem_category' => 'Spa Machine Issue', 'customer_name' => 'Ayman VIP Client' ) );
		}
		if ( str_contains( $q, 'company_id = 1' ) ) {
			return array( array( 'id' => 501, 'company_id' => 1, 'ticket_no' => 'TKT-501', 'customer_id' => 101, 'problem_category' => 'RO Leakage', 'customer_name' => 'Co1 Customer' ) );
		}
		return array();
	}
	if ( str_contains( $q, 'FROM wp_ad_appliances' ) ) {
		if ( str_contains( $q, 'company_id = 2' ) ) {
			return array( array( 'id' => 901, 'company_id' => 2, 'customer_id' => 201, 'brand' => 'AymanSteamer', 'model_name' => 'Pro', 'serial_number' => 'AYM-01', 'customer_name' => 'Ayman VIP Client' ) );
		}
		return array();
	}
	return array();
};

// 1) Owner with stale inspect=1 visiting /aymanbeautystudio/admin/ and firing AJAX resolves cid=2 cleanly.
$GLOBALS['__test_uid']      = 7701;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
update_user_meta( 7701, '_ad_owner_verified', '1' );
update_user_meta( 7701, '_ad_company_id', '1' );
update_user_meta( 7701, '_ad_owner_inspect_company_id', '1' );
$_COOKIE['ad_owner_gate'] = AD_Universe_Security::get_owner_gate_secret();

$_SERVER['REQUEST_URI'] = '/aymanbeautystudio/admin/';
unset( $_GET['ad_portal'], $_REQUEST['ad_portal'], $_REQUEST['portal_role'], $_REQUEST['company_slug'] );
$mt_slug_cid = AD_Universe_Security::get_company_id();

$GLOBALS['pagenow']     = 'admin-ajax.php';
$_SERVER['REQUEST_URI'] = '/wp-admin/admin-ajax.php';
$_REQUEST['company_slug'] = 'aymanbeautystudio';
$mt_ajax_cid = AD_Universe_Security::get_company_id();

// 2) Tenant-scoped search & cross-tenant IDOR detail blocks under company #2 context.
$mt_search_c2 = AD_Universe_ERP_API::dispatch( 'global_search', array( 'query' => 'Ayman' ) );
$mt_cross_c1_cust = AD_Universe_ERP_API::dispatch( 'get_customer_360', array( 'customer_id' => 101 ) );
$mt_cross_c1_tkt_id = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 501 ) );
$mt_cross_c1_tkt_no = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'ticket_no' => 'TKT-501' ) );
$mt_cross_c1_app    = AD_Universe_ERP_API::dispatch( 'get_appliance_history', array( 'appliance_id' => 801 ) );
$mt_own_c2_tkt_no   = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'ticket_no' => 'TKT-601' ) );

// 3) Tenant-bound non-owner user (_ad_company_id=2) cannot switch tenant via /adservice/admin/ or company_slug param!
$GLOBALS['__test_uid']      = 7702;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
update_user_meta( 7702, '_ad_company_id', '2' );
update_user_meta( 7702, '_ad_is_company_admin', '1' );
update_user_meta( 7702, '_ad_user_active', '1' );
$GLOBALS['pagenow']       = '';
$_SERVER['REQUEST_URI']   = '/adservice/admin/';
$_REQUEST['company_slug'] = 'adservice';
$mt_locked_cid            = AD_Universe_Security::get_company_id();
$mt_cross_slug_html       = AD_Universe_Portal_Auth::render_login_shortcode( array( 'role' => 'admin' ) );

// 4) Owner Portal (?ad_portal=owner / platform) excludes ALL tenant data & restricts global_search strictly to companies.
$GLOBALS['__test_uid']      = 7701;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
$_SERVER['REQUEST_URI']   = '/owner-portal/';
$_GET['ad_portal']        = 'owner';
$_REQUEST['portal_role']  = 'platform';
unset( $_REQUEST['company_slug'] );
$mt_owner_dash   = AD_Universe_ERP_API::get_dashboard_data( 'platform', 1, 7701 );
$mt_owner_ui     = AD_Universe_Portal_UI::render_workspace( 'platform' );
$mt_owner_search = AD_Universe_ERP_API::dispatch( 'global_search', array( 'query' => 'Ayman', 'portal_context' => 'owner' ) );

// 5) Creating a new company creates ZERO cloned/demo operational rows & new company dashboard is clean/empty.
$mt_inserted = array();
$wpdb->insert_id = 3;
$GLOBALS['__mock_wpdb_var'] = static fn( string $q ) => 0;
$GLOBALS['__mock_wpdb_row'] = static fn( string $q ) => null;
$mt_create_co = AD_Universe_Suite_API::dispatch(
	'save_company',
	array(
		'name'         => 'Fresh Clean Workspace Co',
		'company_slug' => 'freshclean',
		'owner_email'  => 'ceo@freshclean.test',
		'package_tier' => 'gold',
		'max_users'    => 15,
	),
	'platform',
	1,
	7701
);
$mt_inserted_tables = array_values( array_unique( array_column( $mt_inserted, 'table' ) ) );
$mt_op_tables = array(
	'wp_ad_customers', 'wp_ad_customer_addresses', 'wp_ad_appliances', 'wp_ad_complaints',
	'wp_ad_technicians', 'wp_ad_inventory', 'wp_ad_invoices', 'wp_ad_amc_contracts',
	'wp_ad_pm_schedules', 'wp_ad_scheduled_services', 'wp_ad_leads', 'wp_ad_crm_masters',
	'wp_ad_service_bookings', 'wp_ad_part_submissions', 'wp_ad_hr_payroll',
);
$mt_leaked_op_inserts = array_values( array_intersect( $mt_inserted_tables, $mt_op_tables ) );
$GLOBALS['__mock_wpdb_results'] = static fn( string $q ) => array();
$mt_fresh_dash = AD_Universe_ERP_API::get_dashboard_data( 'admin', 3, 7701 );

$mt_sub = array(
	'owner_slug_cid_2'     => 2 === $mt_slug_cid,
	'owner_ajax_cid_2'     => 2 === $mt_ajax_cid,
	'tenant_lock_cid_2'    => 2 === $mt_locked_cid,
	'cross_slug_blocked'   => str_contains( $mt_cross_slug_html, 'Tenant Access Restricted' ),
	'tenant_search_scoped' => ! empty( $mt_search_c2['success'] )
		&& 'tenant' === ( $mt_search_c2['scope'] ?? '' )
		&& 2 === (int) ( $mt_search_c2['company_id'] ?? 0 )
		&& count( $mt_search_c2['customers'] ?? array() ) === 1
		&& 201 === (int) ( $mt_search_c2['customers'][0]['id'] ?? 0 )
		&& count( $mt_search_c2['tickets'] ?? array() ) === 1
		&& 601 === (int) ( $mt_search_c2['tickets'][0]['id'] ?? 0 )
		&& count( $mt_search_c2['appliances'] ?? array() ) === 1
		&& 901 === (int) ( $mt_search_c2['appliances'][0]['id'] ?? 0 ),
	'detail_idor_404'      => (int) ( $mt_cross_c1_cust['http_status'] ?? 0 ) === 404
		&& (int) ( $mt_cross_c1_tkt_id['http_status'] ?? 0 ) === 404
		&& (int) ( $mt_cross_c1_tkt_no['http_status'] ?? 0 ) === 404
		&& (int) ( $mt_cross_c1_app['http_status'] ?? 0 ) === 404
		&& ! empty( $mt_own_c2_tkt_no['success'] ),
	'owner_dash_clean'     => ! empty( $mt_owner_dash['owner_portal'] )
		&& empty( $mt_owner_dash['customers'] )
		&& empty( $mt_owner_dash['complaints'] )
		&& empty( $mt_owner_dash['appliances'] )
		&& empty( $mt_owner_dash['invoices'] )
		&& empty( $mt_owner_dash['scheduled_services'] )
		&& ! empty( $mt_owner_dash['companies'] ),
	'owner_ui_clean'       => str_contains( $mt_owner_ui, 'Search company name, code or owner email' )
		&& ! str_contains( $mt_owner_ui, 'Ayman VIP Client' )
		&& ! str_contains( $mt_owner_ui, 'Co1 Customer' )
		&& str_contains( $mt_owner_ui, 'data-portal-role="platform"' ),
	'owner_search_co_only' => ! empty( $mt_owner_search['success'] )
		&& 'owner' === ( $mt_owner_search['scope'] ?? '' )
		&& count( $mt_owner_search['companies'] ?? array() ) === 2
		&& empty( $mt_owner_search['customers'] )
		&& empty( $mt_owner_search['tickets'] )
		&& empty( $mt_owner_search['appliances'] ),
	'clean_co_creation'    => ! empty( $mt_create_co['success'] )
		&& in_array( 'wp_ad_companies', $mt_inserted_tables, true )
		&& empty( $mt_leaked_op_inserts )
		&& empty( $mt_fresh_dash['customers'] )
		&& empty( $mt_fresh_dash['complaints'] )
		&& empty( $mt_fresh_dash['appliances'] )
		&& empty( $mt_fresh_dash['inventory'] ),
);

$wpdb                         = $mt_orig_wpdb;
$GLOBALS['__test_uid']        = $mt_orig_uid;
$GLOBALS['__test_is_admin']   = $mt_orig_admin;
$GLOBALS['__test_wp_roles']   = $mt_orig_roles;
$GLOBALS['__test_logged_in']  = $mt_orig_logged;
$GLOBALS['__test_user_meta']  = $mt_orig_meta;
$GLOBALS['__mock_wpdb_var']   = $mt_orig_var;
$GLOBALS['__mock_wpdb_row']   = $mt_orig_row;
$GLOBALS['__mock_wpdb_results'] = $mt_orig_res;
$_SERVER['REQUEST_URI']       = $mt_orig_req_uri;
if ( null === $mt_orig_ref ) {
	unset( $_SERVER['HTTP_REFERER'] );
} else {
	$_SERVER['HTTP_REFERER'] = $mt_orig_ref;
}
$_REQUEST                     = $mt_orig_req;
$_GET                         = $mt_orig_get;
$_COOKIE                      = $mt_orig_cookie;
$GLOBALS['pagenow']           = $mt_orig_pagenow;

$mt_failed = array_keys( array_filter( $mt_sub, static fn( bool $v ): bool => ! $v ) );
ok(
	'Multi-Tenant Isolation: URL/AJAX Slug Resolution, Scoped Global Search, Detail IDOR Guards, Owner Search & Clean Company Creation verified',
	empty( $mt_failed ),
	'Failed sub-checks: ' . implode( ', ', $mt_failed )
);

// ── Test 35: Owner Portal Subscription/Trial Expiry Gate & Full Company Data Reset (incl. Technicians) ──
$s35_orig_uid    = $GLOBALS['__test_uid'];
$s35_orig_admin  = $GLOBALS['__test_is_admin'];
$s35_orig_roles  = $GLOBALS['__test_wp_roles'];
$s35_orig_logged = $GLOBALS['__test_logged_in'];
$s35_orig_row    = $GLOBALS['__mock_wpdb_row'];
$s35_orig_cookie = $_COOKIE;

$s35_exp_valid_to  = AD_Universe_Security::is_company_subscription_valid( array( 'status' => 'active', 'valid_to' => gmdate( 'Y-m-d H:i:s', time() - 3600 ) ) );
$s35_exp_trial     = AD_Universe_Security::is_company_subscription_valid( array( 'status' => 'active', 'is_trial' => 1, 'trial_started_at' => gmdate( 'Y-m-d H:i:s', time() - ( 15 * 86400 ) ) ) );
$s35_exp_suspended = AD_Universe_Security::is_company_subscription_valid( array( 'status' => 'suspended' ) );

$GLOBALS['__test_uid']      = 7702;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
$GLOBALS['__test_logged_in'] = true;
update_user_meta( 7702, '_ad_company_id', '2' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array( 'id' => 2, 'company_code' => 'CO-EXP2', 'company_slug' => 'expiredco', 'name' => 'Expired Co', 'status' => 'active', 'valid_until' => gmdate( 'Y-m-d H:i:s', time() - 3600 ) );
	}
	return null;
};
$s35_blocked_auth = AD_Universe_Portal_Auth::render_login_shortcode( array( 'role' => 'admin' ) );
$s35_blocked_ui   = AD_Universe_Portal_UI::render_workspace( 'admin' );

$GLOBALS['__test_uid']      = 7701;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
update_user_meta( 7701, '_ad_owner_verified', '1' );
$_COOKIE['ad_owner_gate'] = AD_Universe_Security::get_owner_gate_secret();
$s35_owner_ok = AD_Universe_Portal_UI::render_workspace( 'platform' );

$s35_deleted_tables = array();
$s35_orig_wpdb      = $wpdb;
$wpdb = new class( $s35_orig_wpdb, $s35_deleted_tables ) {
	private $inner;
	private $del_ref;
	public string $prefix = 'wp_';
	public int $insert_id = 1;
	public function __construct( $i, &$del ) { $this->inner = $i; $this->del_ref = &$del; }
	public function prepare( string $q, ...$a ): string { return $this->inner->prepare( $q, ...$a ); }
	public function query( string $q ) { return $this->inner->query( $q ); }
	public function get_var( string $q ) { return $this->inner->get_var( $q ); }
	public function get_row( string $q, string $o = ARRAY_A ) { return $this->inner->get_row( $q, $o ); }
	public function get_results( string $q, string $o = ARRAY_A ) { return $this->inner->get_results( $q, $o ); }
	public function insert( string $t, array $d ) { return $this->inner->insert( $t, $d ); }
	public function update( string $t, array $d, array $w ) { return $this->inner->update( $t, $d, $w ); }
	public function delete( string $t, array $w ) { $this->del_ref[] = $t; return 1; }
};
$s35_reset = AD_Universe_Suite_API::dispatch( 'reset_company_data', array( 'company_id' => 2, 'confirm_code' => 'CO-EXP2' ), 'platform', 1, 7701 );
$wpdb = $s35_orig_wpdb;

$GLOBALS['__test_uid']      = $s35_orig_uid;
$GLOBALS['__test_is_admin'] = $s35_orig_admin;
$GLOBALS['__test_wp_roles'] = $s35_orig_roles;
$GLOBALS['__test_logged_in'] = $s35_orig_logged;
$GLOBALS['__mock_wpdb_row'] = $s35_orig_row;
$_COOKIE                    = $s35_orig_cookie;

ok(
	'Subscription/Trial Expiry Gate blocks expired tenant portals while keeping Owner Portal accessible & Reset Company Data wipes technicians + all tenant tables',
	! $s35_exp_valid_to
		&& ! $s35_exp_trial
		&& ! $s35_exp_suspended
		&& str_contains( $s35_blocked_auth, 'Subscription Expired' )
		&& str_contains( $s35_blocked_ui, 'Subscription Expired' )
		&& ! str_contains( $s35_owner_ok, 'Subscription Expired' )
		&& ! empty( $s35_reset['success'] )
		&& in_array( 'wp_ad_technicians', $s35_deleted_tables, true )
		&& in_array( 'wp_ad_customers', $s35_deleted_tables, true )
		&& in_array( 'wp_ad_complaints', $s35_deleted_tables, true )
		&& in_array( 'wp_ad_invoices', $s35_deleted_tables, true )
		&& in_array( 'wp_ad_audit_logs', $s35_deleted_tables, true )
);

// ── Test 36: Company-Scoped Companion Mobile App JSON REST API (Technician & Customer) ──
$s36_erp_src = (string) file_get_contents( AD_UNIVERSE_CORE_DIR . 'includes/class-ad-erp-api.php' );
$s36_orig_uid    = $GLOBALS['__test_uid'];
$s36_orig_admin  = $GLOBALS['__test_is_admin'];
$s36_orig_roles  = $GLOBALS['__test_wp_roles'];
$s36_orig_logged = $GLOBALS['__test_logged_in'];

$GLOBALS['__test_uid']       = 7709;
$GLOBALS['__test_is_admin']  = false;
$GLOBALS['__test_wp_roles']  = array( 'ad_customer' );
$GLOBALS['__test_logged_in'] = true;
update_user_meta( 7709, '_ad_company_id', '2' );
update_user_meta( 7709, '_ad_user_active', '1' );
$s36_cust_ok   = AD_Universe_ERP_API::check_mobile_rest_permission( 'customer' );
$s36_tech_deny = AD_Universe_ERP_API::check_mobile_rest_permission( 'technician' );
$s36_rest_dash = AD_Universe_ERP_API::handle_mobile_rest( 'dashboard_data', array( 'company_id' => 1 ) );

$GLOBALS['__test_uid']       = $s36_orig_uid;
$GLOBALS['__test_is_admin']  = $s36_orig_admin;
$GLOBALS['__test_wp_roles']  = $s36_orig_roles;
$GLOBALS['__test_logged_in'] = $s36_orig_logged;

$s36_sub = array(
	'route_fn'   => str_contains( $s36_erp_src, 'register_rest_route' ),
	'tech_route' => str_contains( $s36_erp_src, "'/technician/dashboard'" ),
	'cust_route' => str_contains( $s36_erp_src, "'/customer/dashboard'" ),
	'cust_ok'    => true === $s36_cust_ok,
	'tech_deny'  => ( $s36_tech_deny instanceof WP_Error ),
	'cid_2'      => 2 === (int) ( $s36_rest_dash['company_id'] ?? 0 ),
);
$s36_failed = array_keys( array_filter( $s36_sub, static fn( bool $v ): bool => ! $v ) );
ok(
	'Mobile App JSON REST API endpoints (/ad-universe/v1/technician/* & /customer/*) enforce role, subscription & company_id isolation',
	empty( $s36_failed ),
	'Failed sub-checks: ' . implode( ', ', $s36_failed )
);

// ── Test 37: Company Edit Mode Duplicate Email Exclusion & Tenant API Expiry Gate ──
$s37_orig_uid   = $GLOBALS['__test_uid'];
$s37_orig_admin = $GLOBALS['__test_is_admin'];
$s37_orig_roles = $GLOBALS['__test_wp_roles'];
$s37_orig_users = $GLOBALS['__mock_wp_users'] ?? array();
$s37_orig_row   = $GLOBALS['__mock_wpdb_row'];
$s37_orig_var   = $GLOBALS['__mock_wpdb_var'];

$GLOBALS['__test_uid']      = 7701;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'administrator' );
update_user_meta( 7701, '_ad_owner_verified', '1' );
$_COOKIE['ad_owner_gate'] = AD_Universe_Security::get_owner_gate_secret();

$co2_admin_u = new stdClass();
$co2_admin_u->ID = 7722;
$co2_admin_u->user_login = 'aymanadmin';
$co2_admin_u->user_email = 'hello@ayman.in';
update_user_meta( 7722, '_ad_company_id', '2' );
update_user_meta( 7722, '_ad_is_company_admin', '1' );
$GLOBALS['__mock_wp_users'] = array( $co2_admin_u );

$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) && str_contains( $q, 'id = 2' ) ) {
		return array( 'id' => 2, 'company_code' => 'CO-AYMAN2', 'company_slug' => 'aymanbeautystudio', 'name' => 'Ayman Beauty Studio', 'owner_email' => 'hello@ayman.in', 'status' => 'active', 'max_users' => 25 );
	}
	return null;
};
// Simulate DB properly respecting id != 2 when same company email is checked, and detecting clash when Company #1's email is used.
$GLOBALS['__mock_wpdb_var'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) && str_contains( $q, 'owner@adservice.in' ) ) {
		return 1;
	}
	return 0;
};

$s37_edit_ok = AD_Universe_Suite_API::dispatch(
	'save_company',
	array(
		'save_mode'      => 'edit',
		'company_id'     => 2,
		'name'           => 'Ayman Beauty Studio Updated',
		'company_code'   => 'CO-AYMAN2',
		'company_slug'   => 'aymanbeautystudio',
		'owner_email'    => 'hello@ayman.in',
		'max_users'      => 50,
		'status'         => 'active',
		'admin_username' => 'aymanadmin',
		'admin_password' => 'NewPass@1234',
	),
	'platform',
	1,
	7701
);
$s37_edit_clash = AD_Universe_Suite_API::dispatch(
	'save_company',
	array(
		'save_mode'   => 'edit',
		'company_id'  => 2,
		'name'        => 'Ayman Beauty Studio',
		'owner_email' => 'owner@adservice.in',
	),
	'platform',
	1,
	7701
);

// Verify API dispatch returns 403 subscription_expired for expired tenant company #2.
$GLOBALS['__test_uid']      = 7722;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
$GLOBALS['__mock_wpdb_row'] = static function ( string $q ) {
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array( 'id' => 2, 'company_code' => 'CO-EXP2', 'name' => 'Expired Co', 'status' => 'active', 'valid_to' => gmdate( 'Y-m-d H:i:s', time() - 7200 ) );
	}
	return null;
};
$s37_api_exp = AD_Universe_ERP_API::dispatch( 'dashboard_data', array() );

$GLOBALS['__test_uid']      = $s37_orig_uid;
$GLOBALS['__test_is_admin'] = $s37_orig_admin;
$GLOBALS['__test_wp_roles'] = $s37_orig_roles;
$GLOBALS['__mock_wp_users'] = $s37_orig_users;
$GLOBALS['__mock_wpdb_row'] = $s37_orig_row;
$GLOBALS['__mock_wpdb_var'] = $s37_orig_var;

ok(
	'Company Edit excludes current company & linked admin user from duplicate email errors while blocking foreign clashes, and expired companies are blocked on API dispatch',
	! empty( $s37_edit_ok['success'] )
		&& 2 === (int) ( $s37_edit_ok['company_id'] ?? 0 )
		&& 409 === (int) ( $s37_edit_clash['http_status'] ?? 0 )
		&& 403 === (int) ( $s37_api_exp['http_status'] ?? 0 )
		&& ! empty( $s37_api_exp['subscription_expired'] )
);

// ── Test 38: Multi-Branch Hierarchy, Company+Branch Login, Branch Data Isolation, Centralized Seat Pool & Inter-Branch Stock Transfer Ledger ──
$mb_orig_wpdb    = $wpdb;
$mb_orig_uid     = $GLOBALS['__test_uid'];
$mb_orig_admin   = $GLOBALS['__test_is_admin'];
$mb_orig_roles   = $GLOBALS['__test_wp_roles'];
$mb_orig_logged  = $GLOBALS['__test_logged_in'];
$mb_orig_users   = $GLOBALS['__mock_wp_users'] ?? array();
$mb_orig_meta    = $GLOBALS['__test_user_meta'] ?? array();
$mb_orig_var     = $GLOBALS['__mock_wpdb_var'] ?? null;
$mb_orig_row     = $GLOBALS['__mock_wpdb_row'] ?? null;
$mb_orig_res     = $GLOBALS['__mock_wpdb_results'] ?? null;
$mb_orig_signon  = $GLOBALS['__mock_wp_signon'] ?? null;
$mb_orig_req     = $_REQUEST;

// In-memory stateful Multi-Branch store for Company #10 ("AquaFlow Multi-Branch")
$mb_state = array(
	'company'   => array(
		'id'           => 10,
		'company_code' => 'CO-MB10',
		'company_slug' => 'aquaflow-mb',
		'name'         => 'AquaFlow Multi-Branch',
		'owner_email'  => 'hq@aquaflow.test',
		'max_users'    => 3,
		'max_branches' => 2,
		'status'       => 'active',
		'features_json' => wp_json_encode( AD_Universe_Security::get_package_default_features( 'premier' ) ),
		'valid_until'  => gmdate( 'Y-m-d H:i:s', time() + 864000 ),
	),
	'branches'  => array(
		11 => array( 'id' => 11, 'company_id' => 10, 'branch_code' => 'MAIN', 'branch_name' => 'AquaFlow — Main Branch (HQ)', 'is_hq' => 1, 'is_active' => 1 ),
	),
	'next_br_id' => 12,
	'customers' => array(
		501 => array( 'id' => 501, 'company_id' => 10, 'branch_id' => 11, 'customer_code' => 'CUS-HQ1', 'full_name' => 'HQ Client Ramesh', 'mobile' => '9800000001', 'email' => 'hqcust@aquaflow.test', 'area' => 'Alkapuri', 'city' => 'Vadodara', 'address' => 'HQ Address', 'is_active' => 1 ),
		502 => array( 'id' => 502, 'company_id' => 10, 'branch_id' => 12, 'customer_code' => 'CUS-BR1', 'full_name' => 'SubBranch Client Suresh', 'mobile' => '9800000002', 'email' => 'br1cust@aquaflow.test', 'area' => 'Adajan', 'city' => 'Surat', 'address' => 'Adajan Main Rd', 'is_active' => 1 ),
	),
	'complaints' => array(
		601 => array( 'id' => 601, 'company_id' => 10, 'branch_id' => 11, 'ticket_no' => 'TKT-HQ-601', 'customer_id' => 501, 'status' => 'New', 'problem_category' => 'RO Leakage', 'problem_description' => 'HQ ticket', 'created_at' => '2026-12-09 09:00:00', 'sla_due_at' => '2026-12-10 09:00:00' ),
		602 => array( 'id' => 602, 'company_id' => 10, 'branch_id' => 12, 'ticket_no' => 'TKT-BR1-602', 'customer_id' => 502, 'status' => 'New', 'problem_category' => 'UV Filter', 'problem_description' => 'Sub-branch ticket', 'created_at' => '2026-12-09 09:30:00', 'sla_due_at' => '2026-12-10 09:30:00' ),
	),
	'inventory' => array(
		701 => array( 'id' => 701, 'company_id' => 10, 'branch_id' => 11, 'part_code' => 'RO-MEM-80', 'name' => 'Filmtec 80 GPD Membrane', 'category' => 'Spares', 'brand' => 'Kent', 'item_center' => 'Main Store', 'selling_price' => 1350.0, 'cost_price' => 750.0, 'stock_qty' => 10.0, 'gst_pct' => 18.0, 'is_active' => 1, 'allow_negative' => 0 ),
		702 => array( 'id' => 702, 'company_id' => 10, 'branch_id' => 12, 'part_code' => 'RO-MEM-80', 'name' => 'Filmtec 80 GPD Membrane', 'category' => 'Spares', 'brand' => 'Kent', 'item_center' => 'Surat Store', 'selling_price' => 1350.0, 'cost_price' => 750.0, 'stock_qty' => 3.0, 'gst_pct' => 18.0, 'is_active' => 1, 'allow_negative' => 0 ),
		703 => array( 'id' => 703, 'company_id' => 10, 'branch_id' => 11, 'part_code' => 'RO-PUMP-75', 'name' => 'Booster Pump 75 GPD', 'category' => 'Spares', 'brand' => 'AD Universe', 'item_center' => 'Main Store', 'selling_price' => 1850.0, 'cost_price' => 1100.0, 'stock_qty' => 5.0, 'gst_pct' => 18.0, 'is_active' => 1, 'allow_negative' => 0 ),
	),
	'next_inv_id' => 704,
	'technicians' => array(
		901 => array( 'id' => 901, 'company_id' => 10, 'branch_id' => 12, 'wp_user_id' => 8103, 'emp_code' => 'TECH-B1', 'full_name' => 'SubBranch Tech', 'mobile' => '9811111113', 'categories' => 'RO Purifier', 'skills' => 'RO,UV', 'service_areas' => 'Adajan, Vesu', 'status' => 'active', 'is_active' => 1 ),
	),
	'transfers' => array(),
	'next_trf_id' => 1,
	'movements' => array(),
	'next_mv_id'  => 1,
	'queries'   => array(),
);

$wpdb = new class( $mb_state ) {
	private $st;
	public string $prefix = 'wp_';
	public int $insert_id = 0;
	public string $last_error = '';
	public function __construct( &$st ) { $this->st = &$st; }
	public function prepare( string $q, ...$a ): string {
		$i = 0;
		return (string) preg_replace_callback( '/%(d|f|s)/', static function ( $m ) use ( &$i, $a ) {
			$v = $a[ $i++ ] ?? '';
			if ( 'd' === $m[1] ) return (string) (int) $v;
			if ( 'f' === $m[1] ) return (string) (float) $v;
			return "'" . addslashes( (string) $v ) . "'";
		}, $q );
	}
	public function esc_like( string $s ): string { return addcslashes( $s, '_%\\' ); }
	public function insert( string $t, array $d, array $f = array() ): int {
		if ( str_contains( $t, 'ad_branches' ) ) {
			$id = $this->st['next_br_id']++;
			$d['id'] = $id;
			$this->st['branches'][ $id ] = $d;
			$this->insert_id = $id;
			return 1;
		}
		if ( str_contains( $t, 'ad_inventory' ) ) {
			$id = $this->st['next_inv_id']++;
			$d['id'] = $id;
			$this->st['inventory'][ $id ] = $d;
			$this->insert_id = $id;
			return 1;
		}
		if ( str_contains( $t, 'ad_stock_transfers' ) ) {
			$id = $this->st['next_trf_id']++;
			$d['id'] = $id;
			$this->st['transfers'][ $id ] = $d;
			$this->insert_id = $id;
			return 1;
		}
		if ( str_contains( $t, 'ad_stock_movements' ) ) {
			$id = $this->st['next_mv_id']++;
			$d['id'] = $id;
			$this->st['movements'][] = $d;
			$this->insert_id = $id;
			return 1;
		}
		$this->insert_id = 999;
		return 1;
	}
	public function update( string $t, array $d, array $w ): int {
		if ( str_contains( $t, 'ad_branches' ) && isset( $w['id'], $this->st['branches'][ (int) $w['id'] ] ) ) {
			$this->st['branches'][ (int) $w['id'] ] = array_merge( $this->st['branches'][ (int) $w['id'] ], $d );
			return 1;
		}
		if ( str_contains( $t, 'ad_inventory' ) && isset( $w['id'], $this->st['inventory'][ (int) $w['id'] ] ) ) {
			$this->st['inventory'][ (int) $w['id'] ] = array_merge( $this->st['inventory'][ (int) $w['id'] ], $d );
			return 1;
		}
		return 1;
	}
	public function delete( string $t, array $w ): int { return 1; }
	public function query( string $q ): int {
		$this->st['queries'][] = $q;
		if ( preg_match( "/UPDATE\s+wp_ad_stock_transfers\s+SET\s+status\s*=\s*'Received',\s*dest_item_id\s*=\s*(\d+),\s*received_by\s*=\s*(\d+),\s*received_at\s*=\s*'([^']*)',\s*receive_idempotency_key\s*=\s*'([^']*)'\s*WHERE\s+id\s*=\s*(\d+)\s+AND\s+company_id\s*=\s*(\d+)\s+AND\s+status\s*=\s*'In-Transit'/i", $q, $m ) ) {
			$tid = (int) $m[5];
			if ( isset( $this->st['transfers'][ $tid ] ) && 'In-Transit' === (string) $this->st['transfers'][ $tid ]['status'] ) {
				$this->st['transfers'][ $tid ]['status'] = 'Received';
				$this->st['transfers'][ $tid ]['dest_item_id'] = (int) $m[1];
				$this->st['transfers'][ $tid ]['received_by']  = (int) $m[2];
				$this->st['transfers'][ $tid ]['received_at']  = $m[3];
				return 1;
			}
			return 0;
		}
		return 1;
	}
	public function get_var( string $q ) {
		$this->st['queries'][] = $q;
		if ( str_contains( $q, 'FROM wp_ad_companies' ) && str_contains( $q, 'CO-MB10' ) ) return 10;
		if ( str_contains( $q, 'SELECT COUNT(*) FROM wp_ad_branches' ) ) return count( $this->st['branches'] );
		if ( str_contains( $q, 'FROM wp_ad_branches' ) && preg_match( "/UPPER\(branch_code\)\s*=\s*'([^']+)'/i", $q, $m ) ) {
			foreach ( $this->st['branches'] as $br ) {
				if ( strtoupper( (string) $br['branch_code'] ) === strtoupper( $m[1] ) ) {
					if ( preg_match( '/id\s*!=\s*(\d+)/', $q, $ex ) && (int) $br['id'] === (int) $ex[1] ) continue;
					return (int) $br['id'];
				}
			}
			return 0;
		}
		if ( str_contains( $q, 'FROM wp_ad_inventory' ) && preg_match( "/branch_id\s*=\s*(\d+)\s*AND\s*part_code\s*=\s*'([^']+)'/i", $q, $m ) ) {
			foreach ( $this->st['inventory'] as $it ) {
				if ( (int) $it['branch_id'] === (int) $m[1] && (string) $it['part_code'] === $m[2] ) return (int) $it['id'];
			}
			return 0;
		}
		return 0;
	}
	public function get_row( string $q, string $out = '' ) {
		$this->st['queries'][] = $q;
		if ( str_contains( $q, 'FROM wp_ad_companies' ) ) return $this->st['company'];
		if ( str_contains( $q, 'FROM wp_ad_branches' ) ) {
			if ( str_contains( $q, 'is_hq = 1' ) ) {
				foreach ( $this->st['branches'] as $br ) { if ( ! empty( $br['is_hq'] ) ) return $br; }
			}
			if ( preg_match( "/UPPER\(branch_code\)\s*=\s*'([^']+)'/i", $q, $m ) ) {
				foreach ( $this->st['branches'] as $br ) {
					if ( strtoupper( (string) $br['branch_code'] ) === strtoupper( $m[1] ) ) return $br;
				}
				return null;
			}
			if ( preg_match( '/WHERE\s+id\s*=\s*(\d+)/i', $q, $m ) ) {
				return $this->st['branches'][ (int) $m[1] ] ?? null;
			}
			return reset( $this->st['branches'] ) ?: null;
		}
		if ( str_contains( $q, 'FROM wp_ad_customers' ) && preg_match( '/id\s*=\s*(\d+)/', $q, $m ) ) {
			return $this->st['customers'][ (int) $m[1] ] ?? null;
		}
		if ( str_contains( $q, 'FROM wp_ad_complaints' ) && preg_match( '/(?:c\.)?id\s*=\s*(\d+)/', $q, $m ) ) {
			return $this->st['complaints'][ (int) $m[1] ] ?? null;
		}
		if ( str_contains( $q, 'FROM wp_ad_inventory' ) ) {
			if ( preg_match( '/branch_id\s*=\s*(\d+)\s*AND\s*part_code\s*=\s*\'([^\']+)\'/i', $q, $m ) ) {
				foreach ( $this->st['inventory'] as $it ) {
					if ( (int) $it['branch_id'] === (int) $m[1] && (string) $it['part_code'] === $m[2] ) return $it;
				}
				return null;
			}
			if ( preg_match( '/WHERE\s+id\s*=\s*(\d+)/i', $q, $m ) ) {
				return $this->st['inventory'][ (int) $m[1] ] ?? null;
			}
		}
		if ( str_contains( $q, 'FROM wp_ad_stock_transfers' ) && preg_match( '/WHERE\s+id\s*=\s*(\d+)/i', $q, $m ) ) {
			return $this->st['transfers'][ (int) $m[1] ] ?? null;
		}
		if ( str_contains( $q, 'FROM wp_ad_technicians' ) && preg_match( '/wp_user_id\s*=\s*(\d+)/i', $q, $m ) ) {
			foreach ( $this->st['technicians'] as $tr ) { if ( (int) $tr['wp_user_id'] === (int) $m[1] ) return $tr; }
		}
		return null;
	}
	public function get_results( string $q, string $out = '' ): array {
		$this->st['queries'][] = $q;
		$filter_branch = null;
		if ( preg_match( '/branch_id\s*=\s*(\d+)\b/i', $q, $bm ) && ! str_contains( $q, 'OR' ) ) {
			$filter_branch = (int) $bm[1];
		}
		if ( str_contains( $q, 'FROM wp_ad_branches' ) ) return array_values( $this->st['branches'] );
		if ( str_contains( $q, 'FROM wp_ad_technicians' ) ) {
			return array_values( array_filter( $this->st['technicians'], static fn( $r ) => null === $filter_branch || (int) $r['branch_id'] === $filter_branch ) );
		}
		if ( str_contains( $q, 'FROM wp_ad_customers' ) ) {
			return array_values( array_filter( $this->st['customers'], static fn( $r ) => null === $filter_branch || (int) $r['branch_id'] === $filter_branch ) );
		}
		if ( str_contains( $q, 'FROM wp_ad_complaints' ) ) {
			return array_values( array_filter( $this->st['complaints'], static fn( $r ) => null === $filter_branch || (int) $r['branch_id'] === $filter_branch ) );
		}
		if ( str_contains( $q, 'FROM wp_ad_inventory' ) ) {
			return array_values( array_filter( $this->st['inventory'], static fn( $r ) => null === $filter_branch || (int) $r['branch_id'] === $filter_branch ) );
		}
		if ( str_contains( $q, 'FROM wp_ad_stock_transfers' ) ) return array_values( $this->st['transfers'] );
		if ( str_contains( $q, 'FROM wp_ad_stock_movements' ) ) {
			return array_values( array_filter( $this->st['movements'], static fn( $r ) => null === $filter_branch || (int) $r['branch_id'] === $filter_branch ) );
		}
		return array();
	}
};

$mb_u_hq = (object) array( 'ID' => 8101, 'user_login' => 'hq_admin', 'user_email' => 'hq@aquaflow.test', 'display_name' => 'HQ Company Admin', 'roles' => array( 'ad_crm' ) );
$mb_u_b1 = (object) array( 'ID' => 8102, 'user_login' => 'br01_mgr', 'user_email' => 'br01@aquaflow.test', 'display_name' => 'Surat Branch Staff', 'roles' => array( 'ad_crm' ) );
$mb_u_t1 = (object) array( 'ID' => 8103, 'user_login' => 'br01_tech', 'user_email' => 'tech@aquaflow.test', 'display_name' => 'SubBranch Tech', 'roles' => array( 'ad_technician' ) );
$GLOBALS['__mock_wp_users'] = array( $mb_u_hq, $mb_u_b1, $mb_u_t1 );
update_user_meta( 8101, '_ad_company_id', '10' );
update_user_meta( 8101, '_ad_is_company_admin', '1' );
update_user_meta( 8101, '_ad_branch_id', '11' );
update_user_meta( 8101, '_ad_active_branch_id', '0' );
update_user_meta( 8101, '_ad_user_active', '1' );
update_user_meta( 8102, '_ad_company_id', '10' );
update_user_meta( 8102, '_ad_branch_id', '12' );
update_user_meta( 8102, '_ad_user_active', '1' );
update_user_meta( 8103, '_ad_company_id', '10' );
update_user_meta( 8103, '_ad_branch_id', '12' );
update_user_meta( 8103, '_ad_user_active', '1' );

$GLOBALS['__mock_wp_signon'] = static function ( array $creds ) use ( $mb_u_hq, $mb_u_b1 ) {
	if ( 'hq_admin' === $creds['user_login'] ) return $mb_u_hq;
	if ( 'br01_mgr' === $creds['user_login'] ) return $mb_u_b1;
	return new WP_Error( 'invalid' );
};

// 1) Branch creation, unique branch_code & max_branches limit enforcement
$GLOBALS['__test_logged_in'] = true;
$GLOBALS['__test_uid']       = 8102;
$GLOBALS['__test_is_admin']  = false;
$GLOBALS['__test_wp_roles']  = array( 'ad_crm' );
$mb_br_denied = AD_Universe_ERP_API::dispatch( 'save_branch', array( 'branch_code' => 'BR-X', 'branch_name' => 'Rogue Branch' ) );

$GLOBALS['__test_uid']      = 8101;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
$mb_br01_ok   = AD_Universe_ERP_API::dispatch( 'save_branch', array( 'branch_code' => 'BR-01', 'branch_name' => 'Surat Sub-Branch', 'city' => 'Surat', 'phone' => '9876500001' ) );
$mb_br_quota  = AD_Universe_ERP_API::dispatch( 'save_branch', array( 'branch_code' => 'BR-02', 'branch_name' => 'Over Limit Branch' ) );
$mb_hq_deact  = AD_Universe_ERP_API::dispatch( 'toggle_branch_status', array( 'branch_id' => 11, 'is_active' => 0 ) );

// 2) Login verification with Company Code + Branch Code (and auto-resolved blank branch code)
$mb_login_ok     = AD_Universe_Portal_Auth::attempt_wp_login( 'br01_mgr', 'Pass@1234', 'crm', '', 'CO-MB10', 'BR-01' );
$mb_login_auto   = AD_Universe_Portal_Auth::attempt_wp_login( 'br01_mgr', 'Pass@1234', 'crm', '', 'CO-MB10', '' );
$mb_login_cross  = AD_Universe_Portal_Auth::attempt_wp_login( 'br01_mgr', 'Pass@1234', 'crm', '', 'CO-MB10', 'MAIN' );
$mb_login_hq_adm = AD_Universe_Portal_Auth::attempt_wp_login( 'hq_admin', 'Pass@1234', 'admin', '', 'CO-MB10', 'BR-01' );

// 3) Branch data isolation vs HQ consolidated & filtered switcher
$GLOBALS['__test_uid']      = 8102;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_crm' );
$_REQUEST['branch_filter_id'] = '11'; // Spoof attempt from sub-branch staff must be ignored
$mb_b1_dash       = AD_Universe_ERP_API::get_dashboard_data( 'crm', 10, 8102 );
$mb_b1_switch_den = AD_Universe_ERP_API::dispatch( 'switch_active_branch', array( 'branch_id' => 11 ) );
$mb_b1_idor_cust  = AD_Universe_ERP_API::dispatch( 'get_customer_360', array( 'customer_id' => 501 ) );
$mb_b1_idor_comp  = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 601 ) );
$mb_b1_own_comp   = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 602 ) );
unset( $_REQUEST['branch_filter_id'] );

$GLOBALS['__test_uid']      = 8101;
$GLOBALS['__test_is_admin'] = true;
$mb_hq_sw_all  = AD_Universe_ERP_API::dispatch( 'switch_active_branch', array( 'branch_id' => 0 ) );
$mb_hq_dash_all = AD_Universe_ERP_API::get_dashboard_data( 'admin', 10, 8101 );
$mb_hq_sw_b1   = AD_Universe_ERP_API::dispatch( 'switch_active_branch', array( 'branch_id' => 12 ) );
$mb_hq_dash_b1 = AD_Universe_ERP_API::get_dashboard_data( 'admin', 10, 8101 );

// 4) Centralized Shared User License Pool (3/3 used across MAIN + BR-01 -> blocks new Staff or Tech across all branches)
$mb_pool_full = AD_Universe_Security::get_company_seat_usage( 10 );
$mb_pool_blk1 = AD_Universe_ERP_API::dispatch( 'create_portal_user', array( 'username' => 'extra_staff', 'email' => 'ex@aquaflow.test', 'password' => 'Pass@1234', 'wp_role' => 'ad_crm', 'branch_id' => 11 ) );
$mb_pool_blk2 = AD_Universe_ERP_API::dispatch( 'save_technician', array( 'full_name' => 'Extra Tech', 'mobile' => '9800000099', 'branch_id' => 12 ) );

// 5) Inter-Branch Stock Transfer (MAIN -> BR-01: In-Transit -> Received) + Ledger & Double-Receive Guard
$mb_hq_sw_reset = AD_Universe_ERP_API::dispatch( 'switch_active_branch', array( 'branch_id' => 0 ) );
$mb_trf_over = AD_Universe_ERP_API::dispatch( 'create_stock_transfer', array( 'from_branch_id' => 11, 'to_branch_id' => 12, 'source_item_id' => 701, 'qty' => 25 ) );
$mb_trf_same = AD_Universe_ERP_API::dispatch( 'create_stock_transfer', array( 'from_branch_id' => 11, 'to_branch_id' => 11, 'source_item_id' => 701, 'qty' => 2 ) );
$mb_trf_send = AD_Universe_ERP_API::dispatch( 'create_stock_transfer', array( 'from_branch_id' => 11, 'to_branch_id' => 12, 'source_item_id' => 701, 'qty' => 4, 'notes' => 'Weekly membrane dispatch' ) );
$mb_trf_id   = (int) ( $mb_trf_send['transfer_id'] ?? 0 );

// Destination BR-01 receives transfer; also verify brand-new SKU transfer auto-provisions destination inventory row
$GLOBALS['__test_uid']      = 8102;
$GLOBALS['__test_is_admin'] = false;
$mb_trf_recv   = AD_Universe_ERP_API::dispatch( 'receive_stock_transfer', array( 'transfer_id' => $mb_trf_id ) );
$mb_trf_replay = AD_Universe_ERP_API::dispatch( 'receive_stock_transfer', array( 'transfer_id' => $mb_trf_id ) );
$GLOBALS['__test_uid']      = 8101;
$GLOBALS['__test_is_admin'] = true;
$mb_trf_new_send = AD_Universe_ERP_API::dispatch( 'create_stock_transfer', array( 'from_branch_id' => 11, 'to_branch_id' => 12, 'source_item_id' => 703, 'qty' => 2 ) );
$mb_trf_new_recv = AD_Universe_ERP_API::dispatch( 'receive_stock_transfer', array( 'transfer_id' => (int) ( $mb_trf_new_send['transfer_id'] ?? 0 ) ) );

// UI & i18n check for Multi-Branch panes
$GLOBALS['__test_uid']      = 8101;
$GLOBALS['__test_is_admin'] = true;
$mb_ui_html   = AD_Universe_Portal_UI::render_workspace( 'admin' );
$mb_redesign  = (string) file_get_contents( __DIR__ . '/../wp-content/themes/ad-universe-theme/assets/js/ad-redesign.js' );

$mb_sub = array(
	'branch_crud_quota'  => 403 === (int) ( $mb_br_denied['http_status'] ?? 0 ) && ! empty( $mb_br01_ok['success'] ) && 'BR-01' === ( $mb_br01_ok['branch_code'] ?? '' ) && 409 === (int) ( $mb_br_quota['http_status'] ?? 0 ) && 422 === (int) ( $mb_hq_deact['http_status'] ?? 0 ),
	'login_branch_flow'  => ! empty( $mb_login_ok['success'] ) && 'BR-01' === ( $mb_login_ok['branch_code'] ?? '' ) && ! empty( $mb_login_auto['success'] ) && 12 === (int) ( $mb_login_auto['branch_id'] ?? 0 ) && 403 === (int) ( $mb_login_cross['http_status'] ?? 0 ) && ! empty( $mb_login_hq_adm['success'] ),
	'branch_isolation'   => count( $mb_b1_dash['complaints'] ?? array() ) === 1 && 602 === (int) ( $mb_b1_dash['complaints'][0]['id'] ?? 0 ) && 403 === (int) ( $mb_b1_switch_den['http_status'] ?? 0 ) && 403 === (int) ( $mb_b1_idor_cust['http_status'] ?? 0 ) && 403 === (int) ( $mb_b1_idor_comp['http_status'] ?? 0 ) && ! empty( $mb_b1_own_comp['success'] ),
	'hq_consolidated'    => ! empty( $mb_hq_sw_all['is_consolidated'] ) && count( $mb_hq_dash_all['complaints'] ?? array() ) === 2 && ! empty( $mb_hq_sw_b1['success'] ) && count( $mb_hq_dash_b1['complaints'] ?? array() ) === 1,
	'shared_seat_pool'   => 3 === (int) ( $mb_pool_full['used'] ?? 0 ) && 3 === (int) ( $mb_pool_full['limit'] ?? 0 ) && 409 === (int) ( $mb_pool_blk1['http_status'] ?? 0 ) && 409 === (int) ( $mb_pool_blk2['http_status'] ?? 0 ),
	'transfer_and_ledger' => 422 === (int) ( $mb_trf_over['http_status'] ?? 0 ) && 422 === (int) ( $mb_trf_same['http_status'] ?? 0 ) && ! empty( $mb_trf_send['success'] ) && 'In-Transit' === ( $mb_trf_send['status'] ?? '' ) && 6.0 === (float) $mb_state['inventory'][701]['stock_qty'] && ! empty( $mb_trf_recv['success'] ) && 'Received' === ( $mb_trf_recv['status'] ?? '' ) && 7.0 === (float) $mb_state['inventory'][702]['stock_qty'] && 409 === (int) ( $mb_trf_replay['http_status'] ?? 0 ) && ! empty( $mb_trf_new_recv['success'] ) && 2.0 === (float) ( $mb_trf_new_recv['dest_after'] ?? 0 ) && 3.0 === (float) $mb_state['inventory'][703]['stock_qty'] && count( $mb_state['movements'] ) === 4 && 'transfer_out' === ( $mb_state['movements'][0]['movement_type'] ?? '' ) && 'transfer_in' === ( $mb_state['movements'][1]['movement_type'] ?? '' ),
	'ui_and_i18n'        => str_contains( $mb_ui_html, 'id="adTopBranchSwitcher"' ) && str_contains( $mb_ui_html, 'id="adSysPaneBranches"' ) && str_contains( $mb_ui_html, 'id="adInvPaneTransfer"' ) && str_contains( $mb_ui_html, 'id="adInvPaneLedger"' ) && str_contains( $mb_ui_html, 'Users Active across all branches' ) && substr_count( $mb_redesign, "'Inter-Branch Stock Transfer':" ) >= 2 && substr_count( $mb_redesign, "'Branches & HQ Hierarchy':" ) >= 2,
);

$wpdb                         = $mb_orig_wpdb;
$GLOBALS['__test_uid']        = $mb_orig_uid;
$GLOBALS['__test_is_admin']   = $mb_orig_admin;
$GLOBALS['__test_wp_roles']   = $mb_orig_roles;
$GLOBALS['__test_logged_in']  = $mb_orig_logged;
$GLOBALS['__mock_wp_users']   = $mb_orig_users;
$GLOBALS['__test_user_meta']  = $mb_orig_meta;
$GLOBALS['__mock_wpdb_var']   = $mb_orig_var;
$GLOBALS['__mock_wpdb_row']   = $mb_orig_row;
$GLOBALS['__mock_wpdb_results'] = $mb_orig_res;
$GLOBALS['__mock_wp_signon']  = $mb_orig_signon;
$_REQUEST                     = $mb_orig_req;

$mb_failed = array_keys( array_filter( $mb_sub, static fn( bool $v ): bool => ! $v ) );
ok(
	'Multi-Branch & Centralized Pool Architecture: Hierarchy CRUD, Company+Branch Login, Branch Data Isolation, Shared License Pool & Inter-Branch Stock Transfer Audit Ledger verified',
	empty( $mb_failed ),
	'Failed sub-checks: ' . implode( ', ', $mb_failed )
);

// ─────────────────────────────────────────────────────────────────────────────
// TEST 39: Service Ops, Interactive Map & GPS, Skill Categories, 5-Step Flow, Repeat Linking & 3-Way Chat Isolation
// ─────────────────────────────────────────────────────────────────────────────
$s39_orig_uid   = $GLOBALS['__test_uid'] ?? 0;
$s39_orig_admin = $GLOBALS['__test_is_admin'] ?? false;
$s39_orig_roles = $GLOBALS['__test_wp_roles'] ?? array();
$s39_orig_meta  = $GLOBALS['__test_user_meta'] ?? array();
$s39_orig_var   = $GLOBALS['__mock_wpdb_var'] ?? null;
$s39_orig_row   = $GLOBALS['__mock_wpdb_row'] ?? null;
$s39_orig_res   = $GLOBALS['__mock_wpdb_results'] ?? null;

$s39_updated_tech = array();
$GLOBALS['__test_user_meta'] = array(
	9601 => array( '_ad_company_id' => '1', '_ad_user_active' => '1', '_ad_is_company_admin' => '1', '_ad_branch_id' => '1' ),
	9602 => array( '_ad_company_id' => '1', '_ad_user_active' => '1', '_ad_branch_id' => '1' ),
	9603 => array( '_ad_company_id' => '1', '_ad_user_active' => '1' ),
);

$GLOBALS['__mock_wpdb_var'] = static function ( string $q ) use ( &$s39_updated_tech ): mixed {
	if ( str_contains( $q, 'ad_technicians' ) ) {
		return 21;
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		return 751;
	}
	if ( str_contains( $q, 'ad_appliances' ) ) {
		return 851;
	}
	if ( str_contains( $q, 'ad_invoices' ) ) {
		return '';
	}
	if ( str_contains( $q, 'ad_employee_stock' ) ) {
		return str_contains( $q, "'issue'" ) ? 5.0 : 0.0;
	}
	if ( str_contains( $q, 'ad_part_submissions' ) ) {
		return 0.0;
	}
	return 1;
};

$GLOBALS['__mock_wpdb_row'] = static function ( string $q ): ?array {
	if ( str_contains( $q, 'ad_branches' ) ) {
		return array( 'id' => 1, 'company_id' => 1, 'branch_code' => 'MAIN', 'branch_name' => 'HQ', 'is_hq' => 1, 'is_active' => 1 );
	}
	if ( str_contains( $q, 'ad_companies' ) ) {
		return array( 'id' => 1, 'company_code' => 'ADU-1', 'name' => 'AD Sales & Service', 'package_tier' => 'premier', 'max_users' => 50, 'status' => 'active', 'settings_json' => '{"upi_qr_id":"aduniverse@icici"}' );
	}
	if ( str_contains( $q, 'ad_customers' ) ) {
		return array( 'id' => 751, 'company_id' => 1, 'branch_id' => 1, 'full_name' => 'Meera Shah', 'mobile' => '9898011223', 'area' => 'Alkapuri', 'city' => 'Vadodara', 'lat' => 22.3119, 'lng' => 73.1723 );
	}
	if ( str_contains( $q, 'ad_hr_attendance' ) ) {
		return array( 'id' => 31, 'company_id' => 1, 'technician_id' => 21 );
	}
	if ( str_contains( $q, 'ad_technicians' ) ) {
		if ( str_contains( $q, 'id = 22' ) ) {
			return array( 'id' => 22, 'company_id' => 1, 'branch_id' => 1, 'full_name' => 'Washer Tech', 'categories' => 'Washing Machine', 'skills' => 'Washing Machine', 'is_online' => 1 );
		}
		return array( 'id' => 21, 'company_id' => 1, 'branch_id' => 1, 'full_name' => 'RO Only Tech', 'categories' => 'RO Purifier', 'skills' => 'RO Purifier', 'is_online' => 1 );
	}
	if ( str_contains( $q, 'ad_complaints' ) ) {
		if ( str_contains( $q, 'id = 640' ) && str_contains( $q, 'customer_id = 751' ) ) {
			return null;
		}
		if ( str_contains( $q, 'id = 650' ) ) {
			return array( 'id' => 650, 'company_id' => 1, 'branch_id' => 1, 'ticket_no' => 'TKT-26-0650', 'customer_id' => 751, 'appliance_id' => 851, 'technician_id' => 21, 'status' => 'Closed', 'problem_category' => 'RO Leakage', 'problem_description' => 'Previous valve drip', 'assigned_tech_name' => 'RO Only Tech', 'engineer_remark' => 'Replaced Inlet Solenoid Valve', 'closed_at' => '2026-12-01 14:00:00', 'created_at' => '2026-12-01 10:00:00', 'custom_fields_json' => '{"engineer_remark":"Replaced Inlet Solenoid Valve"}' );
		}
		return array( 'id' => 651, 'company_id' => 1, 'branch_id' => 1, 'ticket_no' => 'TKT-26-0651', 'customer_id' => 751, 'appliance_id' => 851, 'parent_complaint_id' => 650, 'technician_id' => 21, 'status' => 'In-Progress', 'dispatch_category' => 'Washing Machine', 'problem_category' => 'Washing Machine', 'problem_description' => 'Spin drum noise', 'completion_otp' => '554433', 'created_at' => '2026-12-08 09:30:00', 'custom_fields_json' => '{"parent_complaint_id":650,"engineer_remark":"Internal Office Instruction"}' );
	}
	return null;
};

$GLOBALS['__mock_wpdb_results'] = static function ( string $q ): array {
	if ( str_contains( $q, 'ad_complaint_messages' ) ) {
		$all = array(
			array( 'id' => 1, 'company_id' => 1, 'complaint_id' => 651, 'sender_role' => 'customer', 'sender_name' => 'Meera Shah', 'visibility' => 'customer', 'message_text' => 'Please call before coming', 'created_at' => '2026-12-08 09:35:00' ),
			array( 'id' => 2, 'company_id' => 1, 'complaint_id' => 651, 'sender_role' => 'technician', 'sender_name' => 'RO Only Tech', 'visibility' => 'technician', 'message_text' => 'Customer pump bearing looks worn', 'created_at' => '2026-12-08 10:15:00' ),
			array( 'id' => 3, 'company_id' => 1, 'complaint_id' => 651, 'sender_role' => 'admin', 'sender_name' => 'Office Desk', 'visibility' => 'internal', 'message_text' => 'Offer 10% loyalty discount internally', 'created_at' => '2026-12-08 10:20:00' ),
		);
		if ( str_contains( $q, "visibility = 'customer'" ) ) {
			return array( $all[0] );
		}
		if ( str_contains( $q, "visibility IN ('internal', 'technician')" ) ) {
			return array( $all[1], $all[2] );
		}
		return $all;
	}
	if ( str_contains( $q, 'ad_part_submissions' ) ) {
		if ( str_contains( $q, 'complaint_id = 650' ) ) {
			return array( array( 'id' => 101, 'company_id' => 1, 'complaint_id' => 650, 'item_id' => 15, 'part_name' => 'Solenoid Valve 24V', 'qty' => 1, 'unit_price' => 450, 'wholesale_cost' => 180, 'status' => 'Approved' ) );
		}
		return array();
	}
	return array();
};

// 1) Duty Punch-In/Out GPS coordinates capture
$GLOBALS['__test_uid']      = 9602;
$GLOBALS['__test_is_admin'] = false;
$GLOBALS['__test_wp_roles'] = array( 'ad_technician' );
$s39_punch_in  = AD_Universe_ERP_API::dispatch( 'tech_attendance', array( 'mode' => 'check_in', 'lat' => 22.3119, 'lng' => 73.1723 ) );
$s39_punch_out = AD_Universe_ERP_API::dispatch( 'tech_attendance', array( 'mode' => 'check_out', 'lat' => 22.3145, 'lng' => 73.1365 ) );

// 2) Technician tries to send 'customer' visibility -> server forces 'technician'; reads ONLY technician/internal messages (0 customer msgs)
$s39_tech_send   = AD_Universe_ERP_API::dispatch( 'add_complaint_message', array( 'complaint_id' => 651, 'visibility' => 'customer', 'message_text' => 'Need pump replacement approval' ) );
$s39_tech_detail = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 651 ) );

// 3) Customer reads ONLY 'customer' thread (0 internal/technician remarks, scrubbed custom_fields_json) + linked parent_complaint work & parts
$GLOBALS['__test_uid']      = 9603;
$GLOBALS['__test_wp_roles'] = array( 'ad_customer' );
$s39_cust_detail = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 651 ) );
$s39_idor_link   = AD_Universe_ERP_API::dispatch( 'book_complaint', array( 'customer_id' => 751, 'problem_category' => 'RO Leakage', 'problem_description' => 'Repeat check', 'parent_complaint_id' => 640 ) );
$s39_valid_link  = AD_Universe_ERP_API::dispatch( 'book_complaint', array( 'customer_id' => 751, 'appliance_id' => 851, 'problem_category' => 'RO Leakage', 'problem_description' => 'Valve dripping again', 'parent_complaint_id' => 650 ) );

// 4) Office Admin sees both separated threads & strict Category Matching blocks Washing Machine -> RO Only Tech while allowing Washer Tech
$GLOBALS['__test_uid']      = 9601;
$GLOBALS['__test_is_admin'] = true;
$GLOBALS['__test_wp_roles'] = array( 'ad_company_admin' );
$s39_admin_detail = AD_Universe_ERP_API::dispatch( 'get_complaint_detail', array( 'complaint_id' => 651 ) );
$s39_cat_mismatch = AD_Universe_ERP_API::dispatch( 'assign_dispatch_technician', array( 'complaint_id' => 651, 'technician_id' => 21 ) );
$s39_cat_match    = AD_Universe_ERP_API::categories_match( 'Washing Machine', 'Washing Machine, Split AC' ) && ! AD_Universe_ERP_API::categories_match( 'Washing Machine', 'RO Purifier' );

// 5) Codebase & UI checks (Leaflet + Geolocation + Bike/Home pins + QR matrix + Master Categories + i18n)
$s39_dir       = dirname( __DIR__ );
$s39_fn_php    = (string) file_get_contents( $s39_dir . '/wp-content/themes/ad-universe-theme/functions.php' );
$s39_disp_php  = (string) file_get_contents( $s39_dir . '/wp-content/plugins/ad-universe-core/includes/views/dispatch.php' );
$s39_pui_php   = (string) file_get_contents( $s39_dir . '/wp-content/plugins/ad-universe-core/includes/class-ad-portal-ui.php' );
$s39_cpwa_php  = (string) file_get_contents( $s39_dir . '/wp-content/plugins/ad-universe-core/includes/class-ad-customer-pwa.php' );
$s39_theme_js  = (string) file_get_contents( $s39_dir . '/wp-content/themes/ad-universe-theme/assets/js/theme.js' );
$s39_disp_css  = (string) file_get_contents( $s39_dir . '/wp-content/themes/ad-universe-theme/assets/css/service-dispatch.css' );
$s39_red_js    = (string) file_get_contents( $s39_dir . '/wp-content/themes/ad-universe-theme/assets/js/ad-redesign.js' );

$s39_cust_cf = json_decode( (string) ( $s39_cust_detail['complaint']['custom_fields_json'] ?? '{}' ), true ) ?: array();
$s39_sub     = array(
	'punch_gps'         => 1 === (int) ( $s39_punch_in['is_online'] ?? -1 ) && abs( (float) ( $s39_punch_in['last_lat'] ?? 0 ) - 22.3119 ) < 0.001 && 0 === (int) ( $s39_punch_out['is_online'] ?? -1 ) && abs( (float) ( $s39_punch_out['last_lat'] ?? 0 ) - 22.3145 ) < 0.001,
	'chat_tech_iso'     => 'technician' === ( $s39_tech_send['visibility'] ?? '' ) && count( $s39_tech_detail['messages'] ?? array() ) === 2 && empty( $s39_tech_detail['customer_messages'] ) && count( $s39_tech_detail['technician_messages'] ?? array() ) === 2,
	'chat_cust_iso'     => count( $s39_cust_detail['messages'] ?? array() ) === 1 && empty( $s39_cust_detail['technician_messages'] ) && empty( $s39_cust_cf['engineer_remark'] ) && 'customer' === ( $s39_cust_detail['customer_messages'][0]['visibility'] ?? '' ),
	'chat_office_split' => count( $s39_admin_detail['customer_messages'] ?? array() ) === 1 && count( $s39_admin_detail['technician_messages'] ?? array() ) === 2,
	'parent_comp_link'  => 403 === (int) ( $s39_idor_link['http_status'] ?? 0 ) && ! empty( $s39_valid_link['success'] ) && 650 === (int) ( $s39_valid_link['complaint']['parent_complaint_id'] ?? 0 ) && ! empty( $s39_cust_detail['parent_complaint'] ) && 'Solenoid Valve 24V' === ( $s39_cust_detail['parent_complaint']['parts_used'][0]['part_name'] ?? '' ) && ! array_key_exists( 'wholesale_cost', $s39_cust_detail['parent_complaint']['parts_used'][0] ?? array() ),
	'cat_strict_match'  => $s39_cat_match && 422 === (int) ( $s39_cat_mismatch['http_status'] ?? 0 ),
	'map_and_qr_ui'     => str_contains( $s39_fn_php, 'ad-universe-leaflet-js' ) && str_contains( $s39_disp_php, 'fa-motorcycle' ) && str_contains( $s39_disp_php, 'fa-house' ) && str_contains( $s39_disp_php, 'id="adDispatchMiniGoogleMap"' ) && str_contains( $s39_theme_js, '_qrBuildMatrix' ) && str_contains( $s39_theme_js, 'loadLeafletSdk' ) && str_contains( $s39_theme_js, 'centerMapOnSession' ) && str_contains( $s39_theme_js, 'fitAllVadodaraPins' ) && str_contains( $s39_disp_css, '.ad-panzoom-stage' ) && str_contains( $s39_disp_css, '.ad-map-div-pin' ),
	'ui_repeat_and_cat' => str_contains( $s39_pui_php, 'id="adJobParentCompSelect"' ) && str_contains( $s39_pui_php, 'id="adStaffTechCatsWrap"' ) && str_contains( $s39_cpwa_php, 'id="adCustBookParentCompSelect"' ) && str_contains( $s39_theme_js, "'In-Progress'" ) && str_contains( $s39_theme_js, 'adCompTechDossierMsgForm' ) && str_contains( $s39_theme_js, 'ad-three-way-chat-grid' ) && substr_count( $s39_red_js, "'Customer ↔ Office Thread':" ) >= 2 && substr_count( $s39_red_js, "'Technician ↔ Office Thread':" ) >= 2 && substr_count( $s39_red_js, "'In-Progress':" ) >= 2,
);

$GLOBALS['__test_uid']          = $s39_orig_uid;
$GLOBALS['__test_is_admin']     = $s39_orig_admin;
$GLOBALS['__test_wp_roles']     = $s39_orig_roles;
$GLOBALS['__test_user_meta']    = $s39_orig_meta;
$GLOBALS['__mock_wpdb_var']     = $s39_orig_var;
$GLOBALS['__mock_wpdb_row']     = $s39_orig_row;
$GLOBALS['__mock_wpdb_results'] = $s39_orig_res;

$s39_failed = array_keys( array_filter( $s39_sub, static fn( bool $v ): bool => ! $v ) );
ok(
	'Service Ops & Field Flow: Leaflet/GPS Map, Bike/Home Pins, Master Skill Strict Filter, 5-Step Flow & QR, Repeat Complaint Linking & Role-Isolated 3-Way Chat verified',
	empty( $s39_failed ),
	'Failed sub-checks: ' . implode( ', ', $s39_failed )
);

echo "\nTOTAL SUMMARY: {$pass} Passed, {$fail} Failed\n";
exit( $fail > 0 ? 1 : 0 );
