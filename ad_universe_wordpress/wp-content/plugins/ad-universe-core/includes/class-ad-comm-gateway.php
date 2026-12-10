<?php
/**
 * Company-Isolated Communication Gateway:
 * 1. Hostinger / Custom SMTP via WordPress phpmailer_init + wp_mail_failed capture
 * 2. SMS Gateway HTTP API (Fast2SMS, MSG91, Twilio, Custom HTTP)
 * 3. Meta WhatsApp Cloud API + Company-Scoped Webhook Verification & Receiver
 * 4. Automatic Complaint / Service / AMC Email Dispatch & Bulk Promotional Emailer
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Comm_Gateway {

	/**
	 * Explicit company ID override while sending mail.
	 */
	private static ?int $mail_context_cid = null;

	/**
	 * Temporary draft SMTP override during live "Send Test Email".
	 *
	 * @var array<string,mixed>|null
	 */
	private static ?array $override_email_cfg = null;

	/**
	 * Capture SMTP transaction lines during Send Test Email (redacting auth secrets).
	 */
	private static bool $capture_smtp_debug = false;

	/**
	 * Captured sanitized SMTP debug lines.
	 *
	 * @var array<int,string>
	 */
	private static array $smtp_debug_lines = array();

	/**
	 * Last wp_mail_failed error message.
	 */
	private static string $last_mail_error = '';

	/**
	 * Register WordPress PHPMailer, failure capture & WhatsApp webhook REST hooks.
	 */
	public static function init(): void {
		if ( function_exists( 'add_action' ) ) {
			add_action( 'phpmailer_init', array( __CLASS__, 'configure_phpmailer' ), 999 );
			add_action( 'wp_mail_failed', array( __CLASS__, 'capture_mail_failure' ) );
			add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		}
	}

	/**
	 * Derive AES-256 encryption key for storing SMTP passwords & API tokens at rest.
	 */
	private static function get_crypto_key(): string {
		$salt = '';
		if ( defined( 'AUTH_KEY' ) && '' !== (string) AUTH_KEY ) {
			$salt .= (string) AUTH_KEY;
		}
		if ( defined( 'SECURE_AUTH_SALT' ) && '' !== (string) SECURE_AUTH_SALT ) {
			$salt .= (string) SECURE_AUTH_SALT;
		}
		if ( '' === $salt && function_exists( 'wp_salt' ) ) {
			$salt = (string) wp_salt( 'auth' );
		}
		if ( '' === $salt ) {
			$salt = 'ad-universe-local-gateway-key-' . (string) ( __FILE__ );
		}
		return hash( 'sha256', $salt, true );
	}

	/**
	 * Encrypt a credential secret at rest using AES-256-CBC.
	 */
	public static function encrypt_secret( string $plain ): string {
		$plain = (string) $plain;
		if ( '' === $plain ) {
			return '';
		}
		if ( str_starts_with( $plain, 'enc1:' ) ) {
			return $plain;
		}
		if ( function_exists( 'openssl_encrypt' ) ) {
			$iv  = random_bytes( 16 );
			$enc = openssl_encrypt( $plain, 'aes-256-cbc', self::get_crypto_key(), OPENSSL_RAW_DATA, $iv );
			if ( false !== $enc ) {
				return 'enc1:' . base64_encode( $iv . $enc ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			}
		}
		return 'b64:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt a stored credential secret safely.
	 */
	public static function decrypt_secret( string $stored ): string {
		if ( '' === $stored ) {
			return '';
		}
		if ( str_starts_with( $stored, 'enc1:' ) ) {
			$raw = base64_decode( substr( $stored, 5 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			if ( false !== $raw && strlen( $raw ) > 16 && function_exists( 'openssl_decrypt' ) ) {
				$iv  = substr( $raw, 0, 16 );
				$ct  = substr( $raw, 16 );
				$dec = openssl_decrypt( $ct, 'aes-256-cbc', self::get_crypto_key(), OPENSSL_RAW_DATA, $iv );
				return false !== $dec ? (string) $dec : '';
			}
			return '';
		}
		if ( str_starts_with( $stored, 'b64:' ) ) {
			$dec = base64_decode( substr( $stored, 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			return false !== $dec ? (string) $dec : '';
		}
		return $stored;
	}

	/**
	 * Mask a secret for UI display without leaking key material.
	 */
	public static function mask_secret( string $plain ): string {
		$len = strlen( $plain );
		if ( 0 === $len ) {
			return '';
		}
		if ( $len <= 4 ) {
			return str_repeat( '*', $len );
		}
		return '••••' . substr( $plain, -4 );
	}

	/**
	 * Default channel schema values per company.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_channel_defaults( int $cid, string $channel ): array {
		$webhook = function_exists( 'home_url' )
			? home_url( '/wp-json/ad-universe/v1/whatsapp-webhook/' . $cid )
			: '/wp-json/ad-universe/v1/whatsapp-webhook/' . $cid;

		return match ( $channel ) {
			'email' => array(
				'channel'           => 'email',
				'branch_name'       => 'Main Branch',
				'smtp_host'         => '',
				'port'              => 465,
				'encryption'        => 'ssl',
				'username'          => '',
				'smtp_password'     => '',
				'from_email'        => '',
				'display_name'      => 'AD Universe',
				'is_active'         => 1,
				'has_smtp_password' => false,
				'smtp_password_mask' => '',
				'last_test_at'      => '',
				'last_test_status'  => '',
			),
			'sms' => array(
				'channel'         => 'sms',
				'branch_name'     => 'Main Branch',
				'sms_provider'    => 'fast2sms',
				'api_key'         => '',
				'sender_id'       => 'ADUNIV',
				'dlt_template_id' => '',
				'endpoint_url'    => 'https://www.fast2sms.com/dev/bulkV2',
				'is_active'       => 0,
				'has_api_key'     => false,
				'api_key_mask'    => '',
				'last_test_at'    => '',
				'last_test_status' => '',
			),
			default => array(
				'channel'          => 'whatsapp',
				'branch_name'      => 'Main Branch',
				'phone_number_id'  => '',
				'waba_id'          => '',
				'access_token'     => '',
				'webhook_url'      => $webhook,
				'verify_token'     => 'ad_wa_' . substr( md5( 'wa_' . $cid ), 0, 16 ),
				'template_name'    => 'hello_world',
				'language_code'    => 'en_US',
				'is_active'        => 0,
				'has_access_token' => false,
				'access_token_mask' => '',
				'last_test_at'     => '',
				'last_test_status' => '',
			),
		};
	}

	/**
	 * Fetch company-isolated channel config safely (secrets stripped by default).
	 *
	 * @return array<string,mixed>
	 */
	public static function get_channel_config( int $cid, string $channel, bool $with_secrets = false ): array {
		$channel = in_array( $channel, array( 'email', 'sms', 'whatsapp' ), true ) ? $channel : 'email';
		$defs    = self::get_channel_defaults( $cid, $channel );
		if ( $cid <= 0 ) {
			return $defs;
		}
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return $defs;
		}
		$p   = $wpdb->prefix ?? 'wp_';
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$p}ad_messaging_configs WHERE company_id = %d AND channel = %s ORDER BY id DESC LIMIT 1", $cid, $channel ),
			ARRAY_A
		);
		if ( ! is_array( $row ) || empty( $row['config_json'] ) ) {
			return $defs;
		}
		$decoded = json_decode( (string) $row['config_json'], true );
		$cfg     = is_array( $decoded ) ? array_merge( $defs, $decoded ) : $defs;
		if ( ! empty( $row['branch_name'] ) ) {
			$cfg['branch_name'] = (string) $row['branch_name'];
		}
		$cfg['config_id']  = (int) ( $row['id'] ?? 0 );
		$cfg['updated_at'] = (string) ( $row['updated_at'] ?? '' );

		// Legacy field fallbacks.
		if ( 'email' === $channel ) {
			if ( empty( $cfg['from_email'] ) && ! empty( $cfg['email'] ) && is_email( (string) $cfg['email'] ) ) {
				$cfg['from_email'] = (string) $cfg['email'];
			}
			if ( empty( $cfg['encryption'] ) ) {
				$cfg['encryption'] = ! empty( $cfg['ssl'] ) ? 'ssl' : ( 587 === (int) ( $cfg['port'] ?? 0 ) ? 'tls' : 'none' );
			}
			$plain_pw                 = self::decrypt_secret( (string) ( $cfg['smtp_password'] ?? '' ) );
			$cfg['has_smtp_password'] = '' !== $plain_pw;
			$cfg['smtp_password_mask'] = self::mask_secret( $plain_pw );
			$cfg['smtp_password']     = $with_secrets ? $plain_pw : '';
		} elseif ( 'sms' === $channel ) {
			if ( empty( $cfg['endpoint_url'] ) && ! empty( $cfg['sms_api'] ) ) {
				$cfg['endpoint_url'] = (string) $cfg['sms_api'];
			}
			if ( empty( $cfg['api_key'] ) && ! empty( $cfg['username'] ) && ! empty( $decoded['sms_api'] ) ) {
				$cfg['api_key'] = (string) $cfg['username'];
			}
			$plain_key            = self::decrypt_secret( (string) ( $cfg['api_key'] ?? '' ) );
			$cfg['has_api_key']   = '' !== $plain_key;
			$cfg['api_key_mask']  = self::mask_secret( $plain_key );
			$cfg['api_key']       = $with_secrets ? $plain_key : '';
		} else {
			if ( empty( $cfg['waba_id'] ) && ! empty( $cfg['business_id'] ) ) {
				$cfg['waba_id'] = (string) $cfg['business_id'];
			}
			$plain_tok               = self::decrypt_secret( (string) ( $cfg['access_token'] ?? '' ) );
			$cfg['has_access_token'] = '' !== $plain_tok;
			$cfg['access_token_mask'] = self::mask_secret( $plain_tok );
			$cfg['access_token']     = $with_secrets ? $plain_tok : '';
			$cfg['webhook_url']      = $defs['webhook_url'];
		}
		return $cfg;
	}

	/**
	 * Strip credential secrets before attaching ad_messaging_configs rows to frontend dashboard JSON.
	 *
	 * @param array<int,array<string,mixed>> $rows Raw DB rows.
	 * @return array<int,array<string,mixed>>
	 */
	public static function mask_config_rows( array $rows ): array {
		foreach ( $rows as &$r ) {
			$dec = json_decode( (string) ( $r['config_json'] ?? '{}' ), true );
			if ( ! is_array( $dec ) ) {
				continue;
			}
			foreach ( array( 'smtp_password', 'api_key', 'access_token' ) as $sk ) {
				if ( isset( $dec[ $sk ] ) && '' !== (string) $dec[ $sk ] ) {
					$plain                  = self::decrypt_secret( (string) $dec[ $sk ] );
					$dec[ 'has_' . $sk ]    = '' !== $plain;
					$dec[ $sk . '_mask' ]   = self::mask_secret( $plain );
					unset( $dec[ $sk ] );
				}
			}
			$r['config_json'] = wp_json_encode( $dec );
		}
		unset( $r );
		return $rows;
	}

	/**
	 * Save / upsert Email SMTP, SMS Gateway, or WhatsApp Cloud API config for a company.
	 *
	 * @param array<string,mixed> $input Form payload.
	 * @return array<string,mixed>
	 */
	public static function save_channel_config( int $cid, string $channel, array $input ): array {
		global $wpdb;
		$p       = $wpdb->prefix ?? 'wp_';
		$channel = sanitize_key( $channel );
		if ( ! in_array( $channel, array( 'email', 'sms', 'whatsapp' ), true ) ) {
			return array( 'success' => false, 'message' => 'Invalid messaging channel.' );
		}

		$existing = self::get_channel_config( $cid, $channel, true );
		$branch   = sanitize_text_field( wp_unslash( (string) ( $input['branch_name'] ?? $existing['branch_name'] ?? 'Main Branch' ) ) ) ?: 'Main Branch';
		$now_sql  = function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' );

		if ( 'email' === $channel ) {
			$host      = sanitize_text_field( wp_unslash( (string) ( $input['smtp_host'] ?? '' ) ) );
			$port      = absint( $input['port'] ?? 465 );
			if ( $port <= 0 || $port > 65535 ) {
				$port = 465;
			}
			$enc_raw   = strtolower( sanitize_key( (string) ( $input['encryption'] ?? '' ) ) );
			if ( ! in_array( $enc_raw, array( 'ssl', 'tls', 'none' ), true ) ) {
				$enc_raw = ! empty( $input['ssl'] ) ? 'ssl' : ( 587 === $port ? 'tls' : ( 465 === $port ? 'ssl' : 'none' ) );
			}
			$username  = sanitize_text_field( wp_unslash( (string) ( $input['username'] ?? '' ) ) );
			$new_pass  = (string) wp_unslash( (string) ( $input['smtp_password'] ?? '' ) );
			$pass_use  = '' !== trim( $new_pass ) ? $new_pass : (string) ( $existing['smtp_password'] ?? '' );
			$from_in   = trim( sanitize_text_field( wp_unslash( (string) ( $input['from_email'] ?? $input['email'] ?? '' ) ) ) );
			$from_mail = '' !== $from_in ? sanitize_email( $from_in ) : ( is_email( $username ) ? sanitize_email( $username ) : '' );
			if ( '' !== $from_in && ! is_email( $from_mail ) ) {
				return array( 'success' => false, 'message' => 'Enter a valid From Email address.' );
			}
			if ( false !== stripos( $host, 'hostinger' ) && is_email( $username ) ) {
				if ( '' === $from_mail ) {
					$from_mail = sanitize_email( $username );
				} elseif ( strtolower( $from_mail ) !== strtolower( sanitize_email( $username ) ) ) {
					return array( 'success' => false, 'message' => 'For Hostinger SMTP (smtp.hostinger.com), From Email must match SMTP Username to prevent 553 5.7.1 Sender address rejected errors.' );
				}
			}
			$from_name = sanitize_text_field( wp_unslash( (string) ( $input['from_name'] ?? $input['display_name'] ?? 'AD Universe' ) ) ) ?: 'AD Universe';
			$active    = array_key_exists( 'is_active', $input ) ? ( ! empty( $input['is_active'] ) ? 1 : 0 ) : 1;

			if ( $active && '' === $host ) {
				return array( 'success' => false, 'message' => 'SMTP Host (e.g. smtp.hostinger.com) is required.' );
			}

			$cfg = array(
				'branch_name'      => $branch,
				'smtp_host'        => $host,
				'port'             => $port,
				'encryption'       => $enc_raw,
				'ssl'              => 'ssl' === $enc_raw ? 1 : 0,
				'username'         => $username,
				'smtp_password'    => '' !== $pass_use ? self::encrypt_secret( $pass_use ) : '',
				'from_email'       => $from_mail,
				'email'            => $from_mail,
				'display_name'     => $from_name,
				'is_active'        => $active,
				'last_test_at'     => (string) ( $existing['last_test_at'] ?? '' ),
				'last_test_status' => (string) ( $existing['last_test_status'] ?? '' ),
			);
		} elseif ( 'sms' === $channel ) {
			$provider = sanitize_key( (string) ( $input['sms_provider'] ?? $existing['sms_provider'] ?? 'fast2sms' ) );
			if ( ! in_array( $provider, array( 'fast2sms', 'msg91', 'twilio', 'custom' ), true ) ) {
				$provider = 'custom';
			}
			$new_key  = trim( (string) wp_unslash( (string) ( $input['api_key'] ?? '' ) ) );
			$key_use  = '' !== $new_key ? $new_key : (string) ( $existing['api_key'] ?? '' );
			$sender   = preg_replace( '/[^A-Za-z0-9_+\-]/', '', sanitize_text_field( wp_unslash( (string) ( $input['sender_id'] ?? 'ADUNIV' ) ) ) ) ?: 'ADUNIV';
			$dlt_id   = sanitize_text_field( wp_unslash( (string) ( $input['dlt_template_id'] ?? '' ) ) );
			$ep_raw   = trim( (string) wp_unslash( (string) ( $input['endpoint_url'] ?? $input['sms_api'] ?? '' ) ) );
			if ( '' === $ep_raw ) {
				$ep_raw = match ( $provider ) {
					'msg91'    => 'https://control.msg91.com/api/v5/flow/',
					'twilio'   => 'https://api.twilio.com/2010-04-01/Accounts/YOUR_SID/Messages.json',
					'fast2sms' => 'https://www.fast2sms.com/dev/bulkV2',
					default    => '',
				};
			}
			$endpoint = esc_url_raw( $ep_raw );
			$active   = ! empty( $input['is_active'] ) ? 1 : 0;
			if ( $active && ( '' === $key_use || '' === $endpoint ) ) {
				return array( 'success' => false, 'message' => 'API Key / Auth Token and valid Endpoint URL are required when activating SMS Gateway.' );
			}

			$cfg = array(
				'branch_name'      => $branch,
				'sms_provider'     => $provider,
				'api_key'          => '' !== $key_use ? self::encrypt_secret( $key_use ) : '',
				'sender_id'        => substr( $sender, 0, 20 ),
				'dlt_template_id'  => $dlt_id,
				'endpoint_url'     => $endpoint,
				'sms_api'          => $endpoint,
				'is_active'        => $active,
				'last_test_at'     => (string) ( $existing['last_test_at'] ?? '' ),
				'last_test_status' => (string) ( $existing['last_test_status'] ?? '' ),
			);
		} else {
			$phone_id = preg_replace( '/[^A-Za-z0-9_\-]/', '', sanitize_text_field( wp_unslash( (string) ( $input['phone_number_id'] ?? '' ) ) ) );
			$waba_id  = preg_replace( '/[^A-Za-z0-9_\-]/', '', sanitize_text_field( wp_unslash( (string) ( $input['waba_id'] ?? $input['business_id'] ?? '' ) ) ) );
			$new_tok  = trim( (string) wp_unslash( (string) ( $input['access_token'] ?? '' ) ) );
			$tok_use  = '' !== $new_tok ? $new_tok : (string) ( $existing['access_token'] ?? '' );
			$ver_tok  = sanitize_text_field( wp_unslash( (string) ( $input['verify_token'] ?? '' ) ) );
			if ( '' === $ver_tok ) {
				$ver_tok = (string) ( $existing['verify_token'] ?? 'ad_wa_' . substr( md5( 'wa_' . $cid ), 0, 16 ) );
			}
			$tpl_name = sanitize_text_field( wp_unslash( (string) ( $input['template_name'] ?? 'hello_world' ) ) ) ?: 'hello_world';
			$lang     = sanitize_text_field( wp_unslash( (string) ( $input['language_code'] ?? 'en_US' ) ) ) ?: 'en_US';
			$active   = ! empty( $input['is_active'] ) ? 1 : 0;
			if ( $active && ( '' === $phone_id || '' === $tok_use ) ) {
				return array( 'success' => false, 'message' => 'WhatsApp Phone Number ID and Permanent Access Token are required when activating WhatsApp Cloud API.' );
			}
			$wa_url = function_exists( 'home_url' ) ? home_url( '/wp-json/ad-universe/v1/whatsapp-webhook/' . $cid ) : '/wp-json/ad-universe/v1/whatsapp-webhook/' . $cid;

			$cfg = array(
				'branch_name'      => $branch,
				'phone_number_id'  => $phone_id,
				'waba_id'          => $waba_id,
				'business_id'      => $waba_id,
				'access_token'     => '' !== $tok_use ? self::encrypt_secret( $tok_use ) : '',
				'webhook_url'      => $wa_url,
				'verify_token'     => $ver_tok,
				'template_name'    => $tpl_name,
				'language_code'    => $lang,
				'is_active'        => $active,
				'last_test_at'     => (string) ( $existing['last_test_at'] ?? '' ),
				'last_test_status' => (string) ( $existing['last_test_status'] ?? '' ),
			);
		}

		$existing_id = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$p}ad_messaging_configs WHERE company_id = %d AND channel = %s ORDER BY id DESC LIMIT 1", $cid, $channel )
		);
		$payload = array(
			'company_id'  => $cid,
			'channel'     => $channel,
			'branch_name' => $branch,
			'config_json' => wp_json_encode( $cfg ),
			'updated_at'  => $now_sql,
		);
		if ( $existing_id > 0 ) {
			$wpdb->update( "{$p}ad_messaging_configs", $payload, array( 'id' => $existing_id, 'company_id' => $cid ) );
		} else {
			$wpdb->insert( "{$p}ad_messaging_configs", $payload );
		}

		if ( class_exists( 'AD_Universe_Security' ) ) {
			AD_Universe_Security::log_audit( 'MESSAGING_CONFIG_SAVED', array( 'channel' => $channel, 'active' => $cfg['is_active'] ?? 0 ), $cid );
		}

		$label = match ( $channel ) {
			'sms'      => 'SMS Gateway API',
			'whatsapp' => 'WhatsApp Cloud API',
			default    => 'Email SMTP',
		};
		$safe_cfg = self::get_channel_config( $cid, $channel, false );
		return array(
			'success' => true,
			'channel' => $channel,
			'config'  => $safe_cfg,
			'message' => "{$label} settings saved cleanly for {$branch}.",
		);
	}

	/**
	 * Update test outcome metadata on stored channel config without clobbering secrets.
	 */
	private static function record_channel_test_result( int $cid, string $channel, string $status_msg ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return;
		}
		$p   = $wpdb->prefix ?? 'wp_';
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, config_json FROM {$p}ad_messaging_configs WHERE company_id = %d AND channel = %s ORDER BY id DESC LIMIT 1", $cid, $channel ),
			ARRAY_A
		);
		if ( ! is_array( $row ) || empty( $row['id'] ) ) {
			return;
		}
		$dec = json_decode( (string) ( $row['config_json'] ?? '{}' ), true );
		$dec = is_array( $dec ) ? $dec : array();
		$dec['last_test_at']     = function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' );
		$dec['last_test_status'] = substr( sanitize_text_field( $status_msg ), 0, 220 );
		$wpdb->update(
			"{$p}ad_messaging_configs",
			array( 'config_json' => wp_json_encode( $dec ) ),
			array( 'id' => (int) $row['id'], 'company_id' => $cid )
		);
	}

	/**
	 * Capture WordPress PHPMailer errors on wp_mail_failed.
	 *
	 * @param mixed $wp_error WP_Error instance from wp_mail_failed.
	 */
	public static function capture_mail_failure( $wp_error ): void {
		if ( is_object( $wp_error ) && method_exists( $wp_error, 'get_error_message' ) ) {
			self::$last_mail_error = trim( (string) $wp_error->get_error_message() );
		}
	}

	/**
	 * Connect saved company Email SMTP settings to WordPress PHPMailer via phpmailer_init.
	 *
	 * @param mixed $phpmailer PHPMailer instance passed by reference.
	 */
	public static function configure_phpmailer( $phpmailer ): void {
		if ( ! is_object( $phpmailer ) ) {
			return;
		}
		$cfg = self::$override_email_cfg;
		if ( null === $cfg ) {
			$cid = self::$mail_context_cid;
			if ( null === $cid && class_exists( 'AD_Universe_Security' ) ) {
				$cid = AD_Universe_Security::get_company_id();
			}
			$cid = max( 1, (int) $cid );
			$cfg = self::get_channel_config( $cid, 'email', true );
			if ( empty( $cfg['is_active'] ) ) {
				return;
			}
		}

		$host = trim( (string) ( $cfg['smtp_host'] ?? '' ) );
		if ( '' === $host ) {
			return;
		}

		$port = (int) ( $cfg['port'] ?? 465 );
		if ( $port <= 0 ) {
			$port = 465;
		}
		$enc  = strtolower( (string) ( $cfg['encryption'] ?? 'ssl' ) );
		$user = trim( (string) ( $cfg['username'] ?? '' ) );
		$pass = (string) ( $cfg['smtp_password'] ?? '' );
		$from = trim( (string) ( $cfg['from_email'] ?? $cfg['email'] ?? '' ) );
		if ( '' === $from && function_exists( 'is_email' ) && is_email( $user ) ) {
			$from = $user;
		}
		$fname = trim( (string) ( $cfg['display_name'] ?? 'AD Universe' ) ) ?: 'AD Universe';

		if ( method_exists( $phpmailer, 'isSMTP' ) ) {
			$phpmailer->isSMTP();
		} else {
			$phpmailer->Mailer = 'smtp';
		}
		$phpmailer->Host    = $host;
		$phpmailer->Port    = $port;
		$phpmailer->Timeout = 15;

		if ( 'ssl' === $enc ) {
			$phpmailer->SMTPSecure  = 'ssl';
			$phpmailer->SMTPAutoTLS = false;
		} elseif ( 'tls' === $enc ) {
			$phpmailer->SMTPSecure  = 'tls';
			$phpmailer->SMTPAutoTLS = true;
		} else {
			$phpmailer->SMTPSecure  = '';
			$phpmailer->SMTPAutoTLS = false;
		}

		if ( '' !== $user || '' !== $pass ) {
			$phpmailer->SMTPAuth = true;
			$phpmailer->Username = $user;
			$phpmailer->Password = $pass;
		} else {
			$phpmailer->SMTPAuth = false;
		}

		if ( '' !== $from && ( ! function_exists( 'is_email' ) || is_email( $from ) ) ) {
			if ( method_exists( $phpmailer, 'setFrom' ) ) {
				try {
					$phpmailer->setFrom( $from, $fname, false );
				} catch ( \Throwable $e ) {
					$phpmailer->From     = $from;
					$phpmailer->FromName = $fname;
				}
			} else {
				$phpmailer->From     = $from;
				$phpmailer->FromName = $fname;
			}
		}

		if ( self::$capture_smtp_debug ) {
			$phpmailer->SMTPDebug   = 2;
			$phpmailer->Debugoutput = static function ( string $str ): void {
				$clean = trim( $str );
				if ( '' === $clean ) {
					return;
				}
				// Redact base64 auth lines & credentials in debug trace.
				if ( preg_match( '/CLIENT -> SERVER:\s*[A-Za-z0-9+\/=]{8,}$/i', $clean ) && ! str_contains( strtoupper( $clean ), 'EHLO' ) && ! str_contains( strtoupper( $clean ), 'MAIL FROM' ) && ! str_contains( strtoupper( $clean ), 'RCPT TO' ) ) {
					$clean = 'CLIENT -> SERVER: [REDACTED_AUTH_CREDENTIAL]';
				}
				if ( count( self::$smtp_debug_lines ) < 25 ) {
					self::$smtp_debug_lines[] = $clean;
				}
			};
		}
	}

	/**
	 * Send email strictly within a given company's SMTP context and capture delivery status.
	 *
	 * @param array<int,string>        $headers      Optional mail headers.
	 * @param array<string,mixed>|null $override_cfg Optional unsaved SMTP config override (for Test button).
	 * @return array<string,mixed>
	 */
	public static function send_company_email( int $cid, string $to, string $subject, string $body, array $headers = array(), ?array $override_cfg = null, bool $capture_debug = false ): array {
		$cid = max( 1, $cid );
		$to  = sanitize_email( $to );
		if ( ! function_exists( 'is_email' ) || ! is_email( $to ) ) {
			return array( 'sent' => false, 'error' => 'Invalid recipient email address.' );
		}

		$cfg = $override_cfg ?? self::get_channel_config( $cid, 'email', true );
		$prev_cid   = self::$mail_context_cid;
		$prev_ov    = self::$override_email_cfg;
		$prev_dbg   = self::$capture_smtp_debug;
		$prev_lines = self::$smtp_debug_lines;
		$prev_err   = self::$last_mail_error;

		self::$mail_context_cid   = $cid;
		self::$override_email_cfg = $override_cfg;
		self::$capture_smtp_debug = $capture_debug;
		self::$smtp_debug_lines   = array();
		self::$last_mail_error    = '';

		$sent = false;
		try {
			$has_ct = false;
			$has_fr = false;
			foreach ( $headers as $h ) {
				if ( stripos( (string) $h, 'Content-Type:' ) === 0 ) {
					$has_ct = true;
				}
				if ( stripos( (string) $h, 'From:' ) === 0 ) {
					$has_fr = true;
				}
			}
			$is_html = str_contains( $body, '<html' ) || str_contains( $body, '<div' ) || str_contains( $body, '<p>' ) || str_contains( $body, '<br' );
			if ( ! $has_ct && $is_html ) {
				$headers[] = 'Content-Type: text/html; charset=UTF-8';
			}
			$from_email = trim( (string) ( $cfg['from_email'] ?? $cfg['email'] ?? '' ) );
			$from_name  = trim( (string) ( $cfg['display_name'] ?? 'AD Universe' ) ) ?: 'AD Universe';
			if ( ! $has_fr && '' !== $from_email && is_email( $from_email ) ) {
				$headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';
			}

			if ( function_exists( 'wp_mail' ) ) {
				$sent = (bool) @wp_mail( $to, $subject, $body, $headers );
			} else {
				self::$last_mail_error = 'wp_mail() function unavailable in current PHP environment.';
			}
		} catch ( \Throwable $e ) {
			self::$last_mail_error = $e->getMessage();
			$sent                  = false;
		} finally {
			$err_msg    = self::$last_mail_error;
			$dbg_lines  = self::$smtp_debug_lines;
			self::$mail_context_cid   = $prev_cid;
			self::$override_email_cfg = $prev_ov;
			self::$capture_smtp_debug = $prev_dbg;
			self::$smtp_debug_lines   = $prev_lines;
			self::$last_mail_error    = $prev_err;
		}

		$smtp_summary = '';
		foreach ( $dbg_lines as $ln ) {
			if ( str_contains( $ln, 'SERVER -> CLIENT:' ) ) {
				$smtp_summary = $ln;
			}
		}

		return array(
			'sent'         => $sent,
			'error'        => $err_msg,
			'smtp_host'    => (string) ( $cfg['smtp_host'] ?? '' ),
			'smtp_port'    => (int) ( $cfg['port'] ?? 465 ),
			'encryption'   => (string) ( $cfg['encryption'] ?? 'ssl' ),
			'smtp_active'  => ! empty( $cfg['is_active'] ) && '' !== (string) ( $cfg['smtp_host'] ?? '' ),
			'smtp_reply'   => $smtp_summary,
			'debug_trace'  => $dbg_lines,
		);
	}

	/**
	 * Live "Send Test Email" handler returning exact SMTP response or diagnostic error.
	 *
	 * @param array<string,mixed> $input Form payload (test_email + optional draft overrides).
	 * @return array<string,mixed>
	 */
	public static function send_test_email( int $cid, array $input ): array {
		$to = sanitize_email( wp_unslash( (string) ( $input['test_email'] ?? $input['to'] ?? '' ) ) );
		if ( ! function_exists( 'is_email' ) || ! is_email( $to ) ) {
			return array( 'success' => false, 'message' => 'Enter a valid Test Recipient Email address.' );
		}

		$saved = self::get_channel_config( $cid, 'email', true );
		$host  = trim( sanitize_text_field( wp_unslash( (string) ( $input['smtp_host'] ?? $saved['smtp_host'] ?? '' ) ) ) );
		if ( '' === $host ) {
			return array( 'success' => false, 'message' => 'Enter and save your SMTP Host (e.g. smtp.hostinger.com) before sending a test email.' );
		}
		$port = absint( $input['port'] ?? $saved['port'] ?? 465 ) ?: 465;
		$enc  = strtolower( sanitize_key( (string) ( $input['encryption'] ?? $saved['encryption'] ?? ( 587 === $port ? 'tls' : 'ssl' ) ) ) );
		if ( ! in_array( $enc, array( 'ssl', 'tls', 'none' ), true ) ) {
			$enc = 'ssl';
		}
		$user = trim( sanitize_text_field( wp_unslash( (string) ( $input['username'] ?? $saved['username'] ?? '' ) ) ) );
		$pw   = trim( (string) wp_unslash( (string) ( $input['smtp_password'] ?? '' ) ) );
		if ( '' === $pw ) {
			$pw = (string) ( $saved['smtp_password'] ?? '' );
		}
		$from_in   = trim( sanitize_text_field( wp_unslash( (string) ( $input['from_email'] ?? $saved['from_email'] ?? '' ) ) ) );
		$from_mail = is_email( $from_in ) ? $from_in : ( is_email( $user ) ? $user : '' );
		$from_name = trim( sanitize_text_field( wp_unslash( (string) ( $input['from_name'] ?? $input['display_name'] ?? $saved['display_name'] ?? 'AD Universe' ) ) ) ) ?: 'AD Universe';

		$override = array(
			'smtp_host'     => $host,
			'port'          => $port,
			'encryption'    => $enc,
			'username'      => $user,
			'smtp_password' => $pw,
			'from_email'    => $from_mail,
			'display_name'  => $from_name,
			'is_active'     => 1,
		);

		$crow     = class_exists( 'AD_Universe_Security' ) ? AD_Universe_Security::get_company_row( $cid ) : array();
		$comp_nm  = (string) ( $crow['name'] ?? 'AD Universe' );
		$subj     = "[{$comp_nm}] Live SMTP Test — {$host}:{$port} (" . strtoupper( $enc ) . ')';
		$html     = '<div style="font-family:Arial,sans-serif;max-width:560px;padding:18px;border:1px solid #e2ddd6;border-radius:10px;background:#faf6f1;color:#2b2623;">'
			. '<h2 style="margin:0 0 8px;color:#b55132;">AD Universe SMTP Connection Verified</h2>'
			. '<p style="margin:0 0 10px;">Your custom company SMTP server delivered this live test message cleanly.</p>'
			. '<ul style="margin:0;padding-left:18px;font-size:13px;line-height:1.6;">'
			. '<li><strong>Company:</strong> ' . esc_html( $comp_nm ) . '</li>'
			. '<li><strong>SMTP Host:</strong> ' . esc_html( "{$host}:{$port} (" . strtoupper( $enc ) . ')' ) . '</li>'
			. '<li><strong>Username:</strong> ' . esc_html( $user ?: '—' ) . '</li>'
			. '<li><strong>From:</strong> ' . esc_html( "{$from_name} <{$from_mail}>" ) . '</li>'
			. '<li><strong>Timestamp (UTC):</strong> ' . esc_html( gmdate( 'Y-m-d H:i:s' ) ) . '</li>'
			. '</ul></div>';

		$res = self::send_company_email( $cid, $to, $subj, $html, array(), $override, true );
		$detail = ! empty( $res['sent'] )
			? ( $res['smtp_reply'] ? "SMTP accepted via {$host}:{$port} (" . strtoupper( $enc ) . ") — {$res['smtp_reply']}" : "Test email delivered via {$host}:{$port} (" . strtoupper( $enc ) . ") to {$to}." )
			: ( $res['error'] ?: ( $res['smtp_reply'] ?: "SMTP delivery failed on {$host}:{$port} (" . strtoupper( $enc ) . '). Check SMTP host, port, encryption, or mailbox password.' ) );

		self::record_channel_test_result( $cid, 'email', ( ! empty( $res['sent'] ) ? 'PASS: ' : 'ERR: ' ) . $detail );
		self::log_service_message( $cid, null, 'email', 'smtp_test', $to, '', $to, "SMTP Test to {$to}", ! empty( $res['sent'] ) ? 'Emailed (SMTP)' : 'SMTP Failed: ' . substr( $detail, 0, 80 ) );

		return array(
			'success'     => ! empty( $res['sent'] ),
			'message'     => $detail,
			'smtp_detail' => $detail,
			'debug_trace' => $res['debug_trace'],
		);
	}

	/**
	 * Send an SMS using Company's configured SMS Gateway API (Fast2SMS / MSG91 / Twilio / Custom HTTP).
	 *
	 * @param array<string,mixed>|null $override_cfg Optional form override for live testing.
	 * @return array<string,mixed>
	 */
	public static function send_company_sms( int $cid, string $mobile, string $message, ?array $override_cfg = null ): array {
		$cfg    = $override_cfg ?? self::get_channel_config( $cid, 'sms', true );
		$digits = preg_replace( '/\D+/', '', $mobile );
		if ( strlen( $digits ) < 10 ) {
			return array( 'success' => false, 'message' => 'Enter a valid 10+ digit recipient mobile number.' );
		}
		if ( null === $override_cfg && empty( $cfg['is_active'] ) ) {
			return array( 'success' => false, 'message' => 'SMS Gateway API is currently toggled OFF.' );
		}
		$prov   = strtolower( (string) ( $cfg['sms_provider'] ?? 'fast2sms' ) );
		$key    = trim( (string) ( $cfg['api_key'] ?? '' ) );
		$sender = trim( (string) ( $cfg['sender_id'] ?? 'ADUNIV' ) ) ?: 'ADUNIV';
		$dlt_id = trim( (string) ( $cfg['dlt_template_id'] ?? '' ) );
		$url    = trim( (string) ( $cfg['endpoint_url'] ?? '' ) );

		if ( '' === $key || '' === $url ) {
			return array( 'success' => false, 'message' => 'SMS API Key / Auth Token and Endpoint URL are required.' );
		}

		$ten = strlen( $digits ) > 10 ? substr( $digits, -10 ) : $digits;
		$e164 = strlen( $digits ) === 10 ? '+91' . $digits : '+' . $digits;

		if ( ! function_exists( 'wp_remote_post' ) ) {
			return array( 'success' => false, 'message' => 'WordPress HTTP API (wp_remote_post) unavailable.' );
		}

		$args = array( 'timeout' => 15, 'headers' => array() );
		$target_url = $url;
		$method     = 'POST';

		if ( 'fast2sms' === $prov ) {
			$args['headers'] = array(
				'authorization' => $key,
				'content-type'  => 'application/json',
			);
			$body = array(
				'sender_id' => $sender,
				'numbers'   => $ten,
			);
			if ( '' !== $dlt_id ) {
				$body['route']            = 'dlt';
				$body['message']          = $dlt_id;
				$body['variables_values'] = $message;
			} else {
				$body['route']   = 'q';
				$body['message'] = $message;
			}
			$args['body'] = wp_json_encode( $body );
		} elseif ( 'msg91' === $prov ) {
			$args['headers'] = array(
				'authkey'      => $key,
				'content-type' => 'application/json',
			);
			$args['body'] = wp_json_encode(
				array(
					'template_id' => $dlt_id ?: 'AD_UNIVERSE_SMS',
					'sender'      => $sender,
					'recipients'  => array(
						array(
							'mobiles' => strlen( $digits ) === 10 ? '91' . $digits : $digits,
							'var1'    => $message,
						),
					),
				)
			);
		} elseif ( 'twilio' === $prov ) {
			$auth_header = str_contains( $key, ':' )
				? 'Basic ' . base64_encode( $key ) // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				: 'Bearer ' . $key;
			$args['headers'] = array(
				'Authorization' => $auth_header,
				'Content-Type'  => 'application/x-www-form-urlencoded',
			);
			$args['body'] = array(
				'To'   => $e164,
				'From' => $sender,
				'Body' => $message,
			);
		} else {
			if ( str_contains( $url, '{mobile}' ) || str_contains( $url, '{message}' ) ) {
				$method     = 'GET';
				$target_url = strtr(
					$url,
					array(
						'{mobile}'      => rawurlencode( $ten ),
						'{e164}'        => rawurlencode( $e164 ),
						'{message}'     => rawurlencode( $message ),
						'{sender_id}'   => rawurlencode( $sender ),
						'{template_id}' => rawurlencode( $dlt_id ),
						'{api_key}'     => rawurlencode( $key ),
					)
				);
			} else {
				$args['headers'] = array(
					'Authorization' => 'Bearer ' . $key,
					'Content-Type'  => 'application/json',
				);
				$args['body'] = wp_json_encode(
					array(
						'mobile'          => $ten,
						'sender_id'       => $sender,
						'dlt_template_id' => $dlt_id,
						'message'         => $message,
					)
				);
			}
		}

		$resp = ( 'GET' === $method && function_exists( 'wp_remote_get' ) )
			? wp_remote_get( $target_url, $args )
			: wp_remote_post( $target_url, $args );

		if ( is_wp_error( $resp ) ) {
			return array(
				'success' => false,
				'message' => 'SMS Gateway HTTP Error: ' . $resp->get_error_message(),
			);
		}

		$code = function_exists( 'wp_remote_retrieve_response_code' ) ? (int) wp_remote_retrieve_response_code( $resp ) : (int) ( $resp['response']['code'] ?? 200 );
		$raw  = function_exists( 'wp_remote_retrieve_body' ) ? (string) wp_remote_retrieve_body( $resp ) : (string) ( $resp['body'] ?? '' );
		$json = json_decode( $raw, true );

		$ok = $code >= 200 && $code < 300;
		if ( is_array( $json ) && isset( $json['return'] ) && false === $json['return'] ) {
			$ok = false;
		}
		if ( is_array( $json ) && isset( $json['type'] ) && 'error' === strtolower( (string) $json['type'] ) ) {
			$ok = false;
		}

		$api_msg = '';
		if ( is_array( $json ) ) {
			$api_msg = (string) ( $json['message'] ?? $json['request_id'] ?? $json['sid'] ?? $json['status'] ?? wp_json_encode( $json ) );
		} else {
			$api_msg = substr( trim( wp_strip_all_tags( $raw ) ), 0, 220 );
		}

		return array(
			'success'   => $ok,
			'http_code' => $code,
			'provider'  => strtoupper( $prov ),
			'message'   => $ok
				? strtoupper( $prov ) . " SMS dispatched cleanly (HTTP {$code}" . ( '' !== $api_msg ? " — {$api_msg}" : '' ) . ').'
				: strtoupper( $prov ) . " SMS failed (HTTP {$code}" . ( '' !== $api_msg ? " — {$api_msg}" : '' ) . ').',
		);
	}

	/**
	 * Live "Send Test SMS" handler with company isolation & exact API response.
	 *
	 * @param array<string,mixed> $input Form payload.
	 * @return array<string,mixed>
	 */
	public static function send_test_sms( int $cid, array $input ): array {
		$saved = self::get_channel_config( $cid, 'sms', true );
		$prov  = sanitize_key( (string) ( $input['sms_provider'] ?? $saved['sms_provider'] ?? 'fast2sms' ) );
		$key   = trim( (string) wp_unslash( (string) ( $input['api_key'] ?? '' ) ) );
		if ( '' === $key ) {
			$key = (string) ( $saved['api_key'] ?? '' );
		}
		$ep = trim( (string) wp_unslash( (string) ( $input['endpoint_url'] ?? $saved['endpoint_url'] ?? '' ) ) );
		if ( '' === $ep ) {
			$ep = match ( $prov ) {
				'msg91'    => 'https://control.msg91.com/api/v5/flow/',
				'fast2sms' => 'https://www.fast2sms.com/dev/bulkV2',
				default    => (string) ( $saved['endpoint_url'] ?? '' ),
			};
		}
		$ovr = array(
			'sms_provider'    => $prov,
			'api_key'         => $key,
			'sender_id'       => sanitize_text_field( wp_unslash( (string) ( $input['sender_id'] ?? $saved['sender_id'] ?? 'ADUNIV' ) ) ),
			'dlt_template_id' => sanitize_text_field( wp_unslash( (string) ( $input['dlt_template_id'] ?? $saved['dlt_template_id'] ?? '' ) ) ),
			'endpoint_url'    => esc_url_raw( $ep ),
			'is_active'       => 1,
		);
		$mob = (string) ( $input['test_mobile'] ?? $input['mobile'] ?? '' );
		$msg = sanitize_text_field( wp_unslash( (string) ( $input['test_message'] ?? '' ) ) ) ?: 'AD Universe SMS Gateway live test alert.';
		$res = self::send_company_sms( $cid, $mob, $msg, $ovr );

		self::record_channel_test_result( $cid, 'sms', ( ! empty( $res['success'] ) ? 'PASS: ' : 'ERR: ' ) . (string) ( $res['message'] ?? '' ) );
		self::log_service_message( $cid, null, 'sms', 'sms_test', 'Test SMS', preg_replace( '/\D+/', '', $mob ), '', $msg, ! empty( $res['success'] ) ? 'SMS Dispatched' : 'SMS Failed' );
		return $res;
	}

	/**
	 * Send WhatsApp Cloud API message via Meta Graph API (v20.0).
	 *
	 * @param array<string,mixed>|null $override_cfg Optional draft override.
	 * @return array<string,mixed>
	 */
	public static function send_company_whatsapp( int $cid, string $mobile, string $message, string $mode = 'text', ?array $override_cfg = null ): array {
		$cfg    = $override_cfg ?? self::get_channel_config( $cid, 'whatsapp', true );
		$digits = preg_replace( '/\D+/', '', $mobile );
		if ( strlen( $digits ) < 10 ) {
			return array( 'success' => false, 'message' => 'Enter a valid 10+ digit WhatsApp recipient number.' );
		}
		if ( null === $override_cfg && empty( $cfg['is_active'] ) ) {
			return array( 'success' => false, 'message' => 'WhatsApp Cloud API is currently toggled OFF.' );
		}

		$phone_id = trim( (string) ( $cfg['phone_number_id'] ?? '' ) );
		$token    = trim( (string) ( $cfg['access_token'] ?? '' ) );
		$tpl_name = trim( (string) ( $cfg['template_name'] ?? 'hello_world' ) ) ?: 'hello_world';
		$lang     = trim( (string) ( $cfg['language_code'] ?? 'en_US' ) ) ?: 'en_US';
		if ( '' === $phone_id || '' === $token ) {
			return array( 'success' => false, 'message' => 'WhatsApp Phone Number ID and Permanent Access Token are required.' );
		}
		if ( ! function_exists( 'wp_remote_post' ) ) {
			return array( 'success' => false, 'message' => 'WordPress HTTP API (wp_remote_post) unavailable.' );
		}

		$wa_to    = strlen( $digits ) === 10 ? '91' . $digits : $digits;
		$graph    = 'https://graph.facebook.com/v20.0/' . rawurlencode( $phone_id ) . '/messages';
		$payload  = ( 'template' === $mode )
			? array(
				'messaging_product' => 'whatsapp',
				'to'                => $wa_to,
				'type'              => 'template',
				'template'          => array(
					'name'     => $tpl_name,
					'language' => array( 'code' => $lang ),
				),
			)
			: array(
				'messaging_product' => 'whatsapp',
				'recipient_type'    => 'individual',
				'to'                => $wa_to,
				'type'              => 'text',
				'text'              => array(
					'preview_url' => false,
					'body'        => $message,
				),
			);

		$resp = wp_remote_post(
			$graph,
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return array(
				'success' => false,
				'message' => 'WhatsApp Cloud HTTP Error: ' . $resp->get_error_message(),
			);
		}

		$code = function_exists( 'wp_remote_retrieve_response_code' ) ? (int) wp_remote_retrieve_response_code( $resp ) : (int) ( $resp['response']['code'] ?? 200 );
		$raw  = function_exists( 'wp_remote_retrieve_body' ) ? (string) wp_remote_retrieve_body( $resp ) : (string) ( $resp['body'] ?? '' );
		$json = json_decode( $raw, true );

		$ok = $code >= 200 && $code < 300 && empty( $json['error'] );
		if ( $ok ) {
			$wamid = (string) ( $json['messages'][0]['id'] ?? 'accepted' );
			return array(
				'success'   => true,
				'http_code' => $code,
				'wamid'     => $wamid,
				'message'   => "WhatsApp Cloud API message sent cleanly to +{$wa_to} (ID: {$wamid}).",
			);
		}

		$err_txt = is_array( $json['error'] ?? null )
			? trim( (string) ( $json['error']['error_user_msg'] ?? $json['error']['message'] ?? '' ) )
			: substr( trim( wp_strip_all_tags( $raw ) ), 0, 220 );

		return array(
			'success'   => false,
			'http_code' => $code,
			'message'   => "WhatsApp Cloud API error (HTTP {$code}" . ( '' !== $err_txt ? " — {$err_txt}" : '' ) . ').',
		);
	}

	/**
	 * Live "Send Test WhatsApp" handler.
	 *
	 * @param array<string,mixed> $input Form payload.
	 * @return array<string,mixed>
	 */
	public static function send_test_whatsapp( int $cid, array $input ): array {
		$saved    = self::get_channel_config( $cid, 'whatsapp', true );
		$phone_id = preg_replace( '/[^A-Za-z0-9_\-]/', '', sanitize_text_field( wp_unslash( (string) ( $input['phone_number_id'] ?? $saved['phone_number_id'] ?? '' ) ) ) );
		$tok      = trim( (string) wp_unslash( (string) ( $input['access_token'] ?? '' ) ) );
		if ( '' === $tok ) {
			$tok = (string) ( $saved['access_token'] ?? '' );
		}
		$mode = 'template' === sanitize_key( (string) ( $input['wa_mode'] ?? 'text' ) ) ? 'template' : 'text';
		$ovr  = array(
			'phone_number_id' => $phone_id,
			'waba_id'         => sanitize_text_field( wp_unslash( (string) ( $input['waba_id'] ?? $saved['waba_id'] ?? '' ) ) ),
			'access_token'    => $tok,
			'template_name'   => sanitize_text_field( wp_unslash( (string) ( $input['template_name'] ?? $saved['template_name'] ?? 'hello_world' ) ) ) ?: 'hello_world',
			'language_code'   => sanitize_text_field( wp_unslash( (string) ( $input['language_code'] ?? $saved['language_code'] ?? 'en_US' ) ) ) ?: 'en_US',
			'is_active'       => 1,
		);
		$mob  = (string) ( $input['test_mobile'] ?? $input['mobile'] ?? '' );
		$msg  = sanitize_text_field( wp_unslash( (string) ( $input['test_message'] ?? '' ) ) ) ?: 'AD Universe WhatsApp Cloud API live test message.';
		$res  = self::send_company_whatsapp( $cid, $mob, $msg, $mode, $ovr );

		self::record_channel_test_result( $cid, 'whatsapp', ( ! empty( $res['success'] ) ? 'PASS: ' : 'ERR: ' ) . (string) ( $res['message'] ?? '' ) );
		self::log_service_message( $cid, null, 'whatsapp', 'wa_test', 'Test WhatsApp', preg_replace( '/\D+/', '', $mob ), '', $msg, ! empty( $res['success'] ) ? 'WhatsApp Sent' : 'WhatsApp Failed' );
		return $res;
	}

	/**
	 * Register REST API endpoint for Meta WhatsApp Cloud Webhook verification & incoming messages.
	 */
	public static function register_rest_routes(): void {
		if ( ! function_exists( 'register_rest_route' ) ) {
			return;
		}
		register_rest_route(
			'ad-universe/v1',
			'/whatsapp-webhook/(?P<cid>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'handle_whatsapp_webhook_verify' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'handle_whatsapp_webhook_event' ),
					'permission_callback' => '__return_true',
				),
			)
		);
	}

	/**
	 * Handle Meta WhatsApp webhook hub.challenge verification per company_id.
	 *
	 * @param mixed $request WP_REST_Request.
	 */
	public static function handle_whatsapp_webhook_verify( $request ) {
		$cid       = absint( is_object( $request ) && method_exists( $request, 'get_param' ) ? $request->get_param( 'cid' ) : 0 );
		$mode      = sanitize_text_field( (string) ( $_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token     = sanitize_text_field( (string) ( $_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$challenge = sanitize_text_field( (string) ( $_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $cid <= 0 ) {
			return new \WP_Error( 'invalid_company', 'Invalid company scope.', array( 'status' => 404 ) );
		}
		$cfg      = self::get_channel_config( $cid, 'whatsapp', false );
		$expected = (string) ( $cfg['verify_token'] ?? '' );
		if ( 'subscribe' === $mode && '' !== $expected && '' !== $token && hash_equals( $expected, $token ) ) {
			status_header( 200 );
			header( 'Content-Type: text/plain' );
			echo $challenge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}
		return new \WP_Error( 'forbidden', 'Invalid WhatsApp Verify Token.', array( 'status' => 403 ) );
	}

	/**
	 * Handle incoming Meta WhatsApp webhook JSON notification safely within company_id scope.
	 *
	 * @param mixed $request WP_REST_Request.
	 */
	public static function handle_whatsapp_webhook_event( $request ) {
		$cid = absint( is_object( $request ) && method_exists( $request, 'get_param' ) ? $request->get_param( 'cid' ) : 0 );
		if ( $cid <= 0 ) {
			return new \WP_Error( 'invalid_company', 'Invalid company scope.', array( 'status' => 404 ) );
		}
		if ( class_exists( 'AD_Universe_Security' ) && ! AD_Universe_Security::get_company_row( $cid ) ) {
			return new \WP_Error( 'company_not_found', 'Company not found.', array( 'status' => 404 ) );
		}
		$raw  = is_object( $request ) && method_exists( $request, 'get_body' ) ? (string) $request->get_body() : '';
		$data = json_decode( $raw, true );
		$msg_count = 0;
		if ( is_array( $data['entry'][0]['changes'][0]['value']['messages'] ?? null ) ) {
			foreach ( $data['entry'][0]['changes'][0]['value']['messages'] as $in_msg ) {
				$from = preg_replace( '/\D+/', '', (string) ( $in_msg['from'] ?? '' ) );
				$txt  = sanitize_text_field( (string) ( $in_msg['text']['body'] ?? '[WhatsApp Media/Interactive]' ) );
				self::log_service_message( $cid, null, 'whatsapp', 'wa_inbound', $from ?: 'WhatsApp User', $from, '', $txt, 'Received' );
				++$msg_count;
			}
		}
		return array( 'success' => true, 'company_id' => $cid, 'processed' => $msg_count );
	}

	/**
	 * Automatically notify Customer via Company SMTP on Complaint / Service / AMC events.
	 *
	 * @param array<string,mixed> $ctx Event metadata.
	 */
	public static function send_event_email( int $cid, int $customer_id, string $event_type, array $ctx = array() ): bool {
		if ( $cid <= 0 || $customer_id <= 0 ) {
			return false;
		}
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'get_row' ) ) {
			return false;
		}
		$p    = $wpdb->prefix ?? 'wp_';
		$cust = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, full_name, mobile, email FROM {$p}ad_customers WHERE id = %d AND company_id = %d LIMIT 1", $customer_id, $cid ),
			ARRAY_A
		);
		if ( ! is_array( $cust ) || empty( $cust['email'] ) || ! function_exists( 'is_email' ) || ! is_email( (string) $cust['email'] ) ) {
			return false;
		}

		$crow      = class_exists( 'AD_Universe_Security' ) ? ( AD_Universe_Security::get_company_row( $cid ) ?: array() ) : array();
		$comp_name = (string) ( $crow['name'] ?? 'AD Universe' );
		$cname     = (string) ( $cust['full_name'] ?? 'Customer' );
		$ticket_no = (string) ( $ctx['ticket_no'] ?? '' );
		$status    = (string) ( $ctx['status'] ?? '' );
		$otp       = (string) ( $ctx['otp'] ?? '' );
		$tech_name = (string) ( $ctx['technician_name'] ?? '' );
		$tech_mob  = (string) ( $ctx['technician_mobile'] ?? '' );

		$subject = "[{$comp_name}] Service Update";
		$body    = '';

		if ( 'complaint_created' === $event_type ) {
			$subject = "[{$comp_name}] Service Ticket Confirmed — {$ticket_no}";
			$body    = "Namaste {$cname},\n\nYour service request ({$ticket_no}) has been registered.\n"
				. "Appliance / Issue: " . (string) ( $ctx['category'] ?? 'Service' ) . " — " . (string) ( $ctx['description'] ?? '' ) . "\n"
				. ( '' !== $otp ? "6-Digit Completion OTP (share ONLY after work finishes): {$otp}\n" : '' )
				. "\nThank you,\n{$comp_name}";
		} elseif ( 'technician_assigned' === $event_type ) {
			$subject = "[{$comp_name}] Technician Assigned for {$ticket_no}";
			$body    = "Namaste {$cname},\n\nTechnician {$tech_name}" . ( '' !== $tech_mob ? " ({$tech_mob})" : '' )
				. " has been assigned to your service ticket {$ticket_no}.\n"
				. "Your technician will contact you before arrival.\n\nThank you,\n{$comp_name}";
		} elseif ( 'complaint_status' === $event_type ) {
			$subject = "[{$comp_name}] Ticket {$ticket_no} Status: {$status}";
			$body    = "Namaste {$cname},\n\nYour service ticket {$ticket_no} status has been updated to: {$status}.\n"
				. ( in_array( $status, array( 'Accepted', 'On the Way', 'Arrived', 'In Repair', 'Work Completed' ), true ) && '' !== $otp
					? "Your 6-Digit Completion OTP (share ONLY once job is complete): {$otp}\n"
					: '' )
				. ( in_array( $status, array( 'Completed', 'Closed', 'OTP Verified' ), true )
					? "Thank you for choosing {$comp_name}! We appreciate your business.\n"
					: '' );
		} elseif ( 'amc_created' === $event_type ) {
			$cno   = (string) ( $ctx['contract_no'] ?? '' );
			$plan  = (string) ( $ctx['plan_name'] ?? 'AMC Plan' );
			$freq  = (string) ( $ctx['frequency'] ?? 'Quarterly' );
			$start = (string) ( $ctx['start_date'] ?? '' );
			$end   = (string) ( $ctx['end_date'] ?? '' );
			$vis   = (int) ( $ctx['visits'] ?? 4 );
			$subject = "[{$comp_name}] AMC Contract Activated — {$cno}";
			$body    = "Namaste {$cname},\n\nYour AMC contract {$cno} ({$plan}) is now active!\n"
				. "Schedule Frequency: {$freq} ({$vis} auto-scheduled visits)\n"
				. "Coverage Period: {$start} to {$end}\n\nThank you,\n{$comp_name}";
		} else {
			return false;
		}

		$mail_res = self::send_company_email( $cid, (string) $cust['email'], $subject, nl2br( esc_html( $body ) ) );
		self::log_service_message(
			$cid,
			$customer_id,
			'email',
			$event_type,
			$cname,
			(string) ( $cust['mobile'] ?? '' ),
			(string) $cust['email'],
			$subject,
			! empty( $mail_res['sent'] ) ? 'Emailed (SMTP)' : 'Email Queued'
		);
		return ! empty( $mail_res['sent'] );
	}

	/**
	 * Send Bulk Offer / Promotional Emails to selected or all company customers via saved SMTP.
	 *
	 * @param array<string,mixed> $input Form payload.
	 * @return array<string,mixed>
	 */
	public static function send_bulk_promo_emails( int $cid, int $uid, array $input ): array {
		global $wpdb;
		$p       = $wpdb->prefix ?? 'wp_';
		$mode    = 'selected' === sanitize_key( (string) ( $input['target_mode'] ?? 'all' ) ) ? 'selected' : 'all';
		$area_in = trim( sanitize_text_field( wp_unslash( (string) ( $input['area'] ?? '' ) ) ) );
		$subject = sanitize_text_field( wp_unslash( (string) ( $input['subject'] ?? '' ) ) );
		$heading = sanitize_text_field( wp_unslash( (string) ( $input['headline'] ?? '' ) ) );
		$message = sanitize_textarea_field( wp_unslash( (string) ( $input['message_body'] ?? $input['message'] ?? '' ) ) );
		$coupon  = strtoupper( sanitize_text_field( wp_unslash( (string) ( $input['coupon_code'] ?? '' ) ) ) );
		$cta_url = esc_url_raw( trim( (string) wp_unslash( (string) ( $input['cta_url'] ?? '' ) ) ) );

		if ( mb_strlen( $subject ) < 3 || mb_strlen( $message ) < 5 ) {
			return array( 'success' => false, 'message' => 'Offer Subject and Message Body are required.' );
		}

		$customers = array();
		if ( 'selected' === $mode ) {
			$raw_ids = $input['customer_ids'] ?? array();
			if ( is_string( $raw_ids ) ) {
				$raw_ids = explode( ',', $raw_ids );
			}
			$ids = array_values( array_unique( array_filter( array_map( 'absint', is_array( $raw_ids ) ? $raw_ids : array() ) ) ) );
			if ( empty( $ids ) ) {
				return array( 'success' => false, 'message' => 'Select at least one customer checkbox to send promotional email.' );
			}
			foreach ( $ids as $id_one ) {
				$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, company_id, full_name, mobile, email, area FROM {$p}ad_customers WHERE id = %d LIMIT 1", $id_one ), ARRAY_A );
				if ( ! $row ) {
					continue;
				}
				if ( (int) ( $row['company_id'] ?? 0 ) !== $cid ) {
					return array( 'success' => false, 'http_status' => 403, 'message' => 'Cross-company customer selection blocked.' );
				}
				$customers[] = $row;
			}
		} else {
			$all = $wpdb->get_results(
				$wpdb->prepare( "SELECT id, company_id, full_name, mobile, email, area FROM {$p}ad_customers WHERE company_id = %d AND (is_active = 1 OR is_active IS NULL) ORDER BY id DESC LIMIT 500", $cid ),
				ARRAY_A
			) ?: array();
			foreach ( $all as $row ) {
				if ( '' !== $area_in && 0 !== strcasecmp( trim( (string) ( $row['area'] ?? '' ) ), $area_in ) ) {
					continue;
				}
				$customers[] = $row;
			}
		}

		if ( empty( $customers ) ) {
			return array( 'success' => false, 'message' => 'No matching customers found in your company.' );
		}

		$crow      = class_exists( 'AD_Universe_Security' ) ? ( AD_Universe_Security::get_company_row( $cid ) ?: array() ) : array();
		$comp_name = (string) ( $crow['name'] ?? 'AD Universe' );
		$cset      = json_decode( (string) ( $crow['settings_json'] ?? '{}' ), true ) ?: array();
		$care_no   = (string) ( $cset['care_no'] ?? $crow['phone'] ?? '' );

		$sent       = 0;
		$failed     = 0;
		$skipped    = 0;
		$seen_email = array();
		$errors     = array();
		$now_sql    = function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' );

		foreach ( $customers as $cu ) {
			$email = sanitize_email( (string) ( $cu['email'] ?? '' ) );
			if ( '' === $email || ! is_email( $email ) ) {
				++$skipped;
				continue;
			}
			$ekey = strtolower( $email );
			if ( isset( $seen_email[ $ekey ] ) ) {
				continue;
			}
			$seen_email[ $ekey ] = true;

			$tokens = array(
				'{customer_name}' => (string) ( $cu['full_name'] ?? 'Valued Customer' ),
				'{area}'          => (string) ( $cu['area'] ?? 'Your Area' ),
				'{company_name}'  => $comp_name,
				'{care_no}'       => $care_no,
				'{coupon_code}'   => $coupon,
			);
			$p_subj = strtr( $subject, $tokens );
			$p_msg  = strtr( $message, $tokens );
			$p_head = '' !== $heading ? strtr( $heading, $tokens ) : $p_subj;

			$html = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;border:1px solid #e2ddd6;border-radius:14px;overflow:hidden;background:#faf6f1;color:#2b2623;">'
				. '<div style="background:#b55132;color:#ffffff;padding:18px 22px;">'
				. '<div style="font-size:12px;text-transform:uppercase;letter-spacing:1px;opacity:0.9;">' . esc_html( $comp_name ) . '</div>'
				. '<h2 style="margin:6px 0 0;font-size:20px;">' . esc_html( $p_head ) . '</h2></div>'
				. '<div style="padding:20px 22px;font-size:14px;line-height:1.6;">'
				. nl2br( esc_html( $p_msg ) )
				. ( '' !== $coupon ? '<div style="margin:14px 0;padding:10px 14px;border:1px dashed #b55132;border-radius:8px;background:#fff;font-weight:700;">Use Offer Code: <span style="color:#b55132;">' . esc_html( $coupon ) . '</span></div>' : '' )
				. ( '' !== $cta_url ? '<p style="margin:16px 0 0;"><a href="' . esc_url( $cta_url ) . '" style="display:inline-block;padding:10px 18px;border-radius:999px;background:#b55132;color:#ffffff;text-decoration:none;font-weight:700;">Claim Offer Now</a></p>' : '' )
				. ( '' !== $care_no ? '<p style="margin:16px 0 0;font-size:12px;color:#6b625c;">Customer Care: ' . esc_html( $care_no ) . '</p>' : '' )
				. '</div></div>';

			$res = self::send_company_email( $cid, $email, $p_subj, $html );
			if ( ! empty( $res['sent'] ) ) {
				++$sent;
				$wpdb->insert(
					"{$p}ad_customer_notifications",
					array(
						'company_id'  => $cid,
						'customer_id' => (int) $cu['id'],
						'title'       => $p_subj,
						'message'     => $p_msg,
						'channel'     => 'email',
						'ref_type'    => 'promo_offer',
						'ref_id'      => $uid,
						'created_at'  => $now_sql,
					)
				);
			} else {
				++$failed;
				if ( count( $errors ) < 3 && ! empty( $res['error'] ) ) {
					$errors[] = "{$email}: {$res['error']}";
				}
			}
		}

		self::log_service_message(
			$cid,
			null,
			'email',
			'bulk_promo_offer',
			"{$sent} Customers (" . strtoupper( $mode ) . ')',
			'',
			'',
			"[Promo] {$subject}" . ( '' !== $coupon ? " (Code: {$coupon})" : '' ),
			$sent > 0 ? "Emailed {$sent}/" . count( $customers ) : 'No Emails Sent',
			$uid
		);
		if ( class_exists( 'AD_Universe_Security' ) ) {
			AD_Universe_Security::log_audit( 'BULK_PROMO_EMAIL', array( 'sent' => $sent, 'failed' => $failed, 'skipped' => $skipped ), $cid );
		}

		return array(
			'success'          => $sent > 0 || 0 === $failed,
			'sent_count'       => $sent,
			'failed_count'     => $failed,
			'skipped_no_email' => $skipped,
			'total_targeted'   => count( $customers ),
			'errors'           => $errors,
			'message'          => "Promotional email campaign finished: {$sent} sent" . ( $skipped > 0 ? ", {$skipped} skipped (no email)" : '' ) . ( $failed > 0 ? ", {$failed} failed." : '.' ),
		);
	}

	/**
	 * Append clean log row into ad_service_messages.
	 */
	private static function log_service_message( int $cid, ?int $customer_id, string $channel, string $type, string $recipient, string $mobile, string $email, string $text, string $status, ?int $uid = null ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! method_exists( $wpdb, 'insert' ) ) {
			return;
		}
		$p = $wpdb->prefix ?? 'wp_';
		$wpdb->insert(
			"{$p}ad_service_messages",
			array(
				'company_id'     => $cid,
				'customer_id'    => $customer_id ?: null,
				'channel'        => $channel,
				'message_type'   => $type,
				'recipient_name' => $recipient ?: 'Recipient',
				'mobile'         => $mobile ?: null,
				'email'          => $email ?: null,
				'message_text'   => substr( $text, 0, 1000 ),
				'status'         => substr( $status, 0, 30 ),
				'sent_by'        => $uid ?: ( function_exists( 'get_current_user_id' ) ? get_current_user_id() : null ),
				'created_at'     => function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' ),
			)
		);
	}
}
