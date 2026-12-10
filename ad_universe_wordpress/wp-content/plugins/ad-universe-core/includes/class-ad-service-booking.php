<?php
/**
 * Doorstep Service & Complaint Booking Shortcode, Rate-Limited AJAX & SaaS Bridge
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Service_Booking {

	/**
	 * Allowed Vadodara service types.
	 *
	 * @return array<int,string>
	 */
	public static function get_service_types(): array {
		return array(
			'RO Filter Replacement & Servicing',
			'New RO Water Purifier Installation',
			'Water Leakage / Low Water Flow',
			'Motor / Booster Pump Breakdown',
			'Annual Maintenance Contract (AMC)',
			'Washing Machine / Gas Geyser Repair',
		);
	}

	/**
	 * Allowed Vadodara localities.
	 *
	 * @return array<int,string>
	 */
	public static function get_areas(): array {
		return array(
			'Yakutpura (Headquarters)',
			'Alkapuri',
			'Manjalpur',
			'Karelibaug',
			'Gotri',
			'Waghodia Road',
			'Sayajigunj',
			'Fatehgunj',
			'Akota',
			'Subhanpura',
			'Other Vadodara Area',
		);
	}

	/**
	 * Allowed workflow statuses in WP inbox.
	 *
	 * @return array<string,string>
	 */
	public static function get_statuses(): array {
		return array(
			'new'        => __( 'New', 'ad-universe-core' ),
			'contacted'  => __( 'Contacted', 'ad-universe-core' ),
			'dispatched' => __( 'Technician Dispatched', 'ad-universe-core' ),
			'completed'  => __( 'Completed', 'ad-universe-core' ),
			'cancelled'  => __( 'Cancelled', 'ad-universe-core' ),
		);
	}

	/**
	 * Register hooks and shortcode.
	 */
	public static function init(): void {
		add_shortcode( 'ad_service_booking', array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_ajax_ad_submit_service', array( __CLASS__, 'handle_ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_ad_submit_service', array( __CLASS__, 'handle_ajax_submit' ) );
	}

	/**
	 * Render responsive doorstep repair booking form.
	 *
	 * @param array<string,string> $atts Shortcode attributes.
	 */
	public static function render_shortcode( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'title'    => __( 'Book Doorstep Service', 'ad-universe-core' ),
				'subtitle' => __( 'Fast arrival by certified technician across Vadodara.', 'ad-universe-core' ),
			),
			$atts,
			'ad_service_booking'
		);

		ob_start();
		?>
		<div class="service-card-clean">
			<h2><?php echo esc_html( $atts['title'] ); ?></h2>
			<p class="service-sub"><?php echo esc_html( $atts['subtitle'] ); ?></p>

			<form class="ad-service-booking-form" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" onsubmit="return ADUniverseUI.submitServiceBooking(event);">
				<input type="hidden" name="action" value="ad_submit_service">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'ad_service_booking_nonce' ) ); ?>">

				<div class="clean-form-row">
					<label class="clean-form-label" for="adBookingName"><?php esc_html_e( 'Customer Name', 'ad-universe-core' ); ?></label>
					<input type="text" class="clean-input" id="adBookingName" name="name" placeholder="<?php esc_attr_e( 'Your Full Name', 'ad-universe-core' ); ?>" required minlength="2" maxlength="120">
				</div>

				<div class="clean-form-row">
					<label class="clean-form-label" for="adBookingPhone"><?php esc_html_e( '10-Digit Mobile Number', 'ad-universe-core' ); ?></label>
					<input type="tel" class="clean-input" id="adBookingPhone" name="phone" placeholder="<?php esc_attr_e( 'Mobile Number', 'ad-universe-core' ); ?>" required pattern="[0-9+\-\s]{10,16}">
				</div>

				<div class="clean-form-row">
					<label class="clean-form-label" for="adBookingService"><?php esc_html_e( 'Service Type', 'ad-universe-core' ); ?></label>
					<select class="clean-input" id="adBookingService" name="service" required>
						<?php foreach ( self::get_service_types() as $srv ) : ?>
							<option value="<?php echo esc_attr( $srv ); ?>"><?php echo esc_html( $srv ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="clean-form-row">
					<label class="clean-form-label" for="adBookingArea"><?php esc_html_e( 'Vadodara Area / Locality', 'ad-universe-core' ); ?></label>
					<select class="clean-input" id="adBookingArea" name="area" required>
						<?php foreach ( self::get_areas() as $area ) : ?>
							<option value="<?php echo esc_attr( $area ); ?>"><?php echo esc_html( $area ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="clean-form-row">
					<label class="clean-form-label" for="adBookingNotes"><?php esc_html_e( 'Address / Issue Notes (Optional)', 'ad-universe-core' ); ?></label>
					<input type="text" class="clean-input" id="adBookingNotes" name="notes" placeholder="<?php esc_attr_e( 'House No / Society & brief issue', 'ad-universe-core' ); ?>" maxlength="300">
				</div>

				<!-- Honeypot anti-spam trap -->
				<div style="position:absolute;left:-9999px;" aria-hidden="true">
					<label for="adBookingWebsite">Website</label>
					<input type="text" id="adBookingWebsite" name="website" tabindex="-1" autocomplete="off" value="">
				</div>

				<button type="submit" class="detail-buy-button">
					<i class="fa-solid fa-ticket" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Book Doorstep Service Ticket', 'ad-universe-core' ); ?></span>
				</button>

				<div class="ad-booking-feedback" style="display:none;" role="status"></div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Process AJAX service booking safely with nonce, honeypot, rate limit, validation & prepared SQL.
	 */
	public static function handle_ajax_submit(): void {
		$nonce_ok = check_ajax_referer( 'ad_service_booking_nonce', 'nonce', false );
		if ( ! $nonce_ok ) {
			wp_send_json_error( array( 'message' => __( 'Security token expired. Please refresh and try again.', 'ad-universe-core' ) ), 403 );
			return;
		}

		$result = self::process_booking_payload( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! empty( $result['success'] ) ) {
			wp_send_json_success( $result, 200 );
			return;
		}
		$code = isset( $result['http_status'] ) ? (int) $result['http_status'] : 422;
		wp_send_json_error( $result, $code );
	}

	/**
	 * Core testable service booking processor.
	 *
	 * @param array<string,mixed> $raw Raw input payload.
	 * @return array<string,mixed>
	 */
	public static function process_booking_payload( array $raw ): array {
		// 1. Silent honeypot guard.
		if ( ! empty( $raw['website'] ) ) {
			return array(
				'success'   => true,
				'honeypot'  => true,
				'ticket_no' => 'WP-RECEIVED',
				'message'   => __( 'Service request received.', 'ad-universe-core' ),
			);
		}

		// 2. IP rate-limit guard (max 5 submissions per 10 minutes).
		$raw_ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$ip_hash = hash( 'sha256', $raw_ip . '|' . wp_salt( 'nonce' ) );
		$rl_key  = 'ad_srv_rl_' . substr( $ip_hash, 0, 20 );
		$hits    = (int) get_transient( $rl_key );
		if ( $hits >= 5 ) {
			return array(
				'success'     => false,
				'http_status' => 429,
				'message'     => __( 'Too many service requests. Please wait 10 minutes or call our helpline directly.', 'ad-universe-core' ),
			);
		}

		// 3. Strict validation & sanitization.
		$name    = isset( $raw['name'] ) ? sanitize_text_field( wp_unslash( (string) $raw['name'] ) ) : '';
		$mobile  = preg_replace( '/\D+/', '', (string) ( $raw['phone'] ?? '' ) );
		$service = isset( $raw['service'] ) ? sanitize_text_field( wp_unslash( (string) $raw['service'] ) ) : '';
		$area    = isset( $raw['area'] ) ? sanitize_text_field( wp_unslash( (string) $raw['area'] ) ) : '';
		$notes   = isset( $raw['notes'] ) ? sanitize_textarea_field( wp_unslash( (string) $raw['notes'] ) ) : '';

		if ( mb_strlen( $name ) < 2 || mb_strlen( $mobile ) < 10 || mb_strlen( $mobile ) > 13 || '' === $service || '' === $area ) {
			return array(
				'success'     => false,
				'http_status' => 422,
				'message'     => __( 'Please enter a valid customer name, 10-digit mobile number, service type, and area.', 'ad-universe-core' ),
			);
		}

		$lat = isset( $raw['lat'] ) ? filter_var( $raw['lat'], FILTER_VALIDATE_FLOAT ) : false;
		$lng = isset( $raw['lng'] ) ? filter_var( $raw['lng'], FILTER_VALIDATE_FLOAT ) : false;
		if ( false === $lat || $lat < -90 || $lat > 90 ) {
			$lat = null;
		}
		if ( false === $lng || $lng < -180 || $lng > 180 ) {
			$lng = null;
		}

		set_transient( $rl_key, $hits + 1, 600 );

		$ticket_no = 'WP-' . gmdate( 'y' ) . '-' . strtoupper( bin2hex( random_bytes( 2 ) ) );

		// 4. Optional live SaaS bridge (only when Portal Mode is saas_bridge and bridge_enabled is turned on).
		$sync_status        = 'local_only';
		$external_ticket_no = null;
		$opts               = get_option( 'ad_universe_core_settings', array() );
		$is_saas_mode       = is_array( $opts ) && ( ( $opts['portal_mode'] ?? 'wp_local' ) === 'saas_bridge' );

		if ( $is_saas_mode && ! empty( $opts['bridge_enabled'] ) && ! empty( $opts['bridge_url'] ) ) {
			$raw_bridge  = (string) $opts['bridge_url'];
			$saas_domain = rtrim( (string) ( $opts['saas_domain'] ?? '' ), '/' );
			if ( '' !== $saas_domain && str_starts_with( $raw_bridge, '/' ) ) {
				$raw_bridge = $saas_domain . $raw_bridge;
			}
			$bridge_res = self::forward_to_saas_api(
				$raw_bridge,
				array(
					'name'    => $name,
					'phone'   => $mobile,
					'service' => $service,
					'area'    => $area,
					'lat'     => $lat,
					'lng'     => $lng,
				)
			);
			$sync_status        = $bridge_res['sync_status'];
			$external_ticket_no = $bridge_res['external_ticket_no'];
		}

		// 5. Store cleanly in WordPress DB using prepared $wpdb->insert().
		global $wpdb;
		$req_comp = function_exists( 'ad_universe_resolve_company_by_request_slug' ) ? ad_universe_resolve_company_by_request_slug() : null;
		$cid      = absint( $raw['company_id'] ?? ( $req_comp['id'] ?? 1 ) ) ?: 1;
		if ( isset( $wpdb ) && method_exists( $wpdb, 'insert' ) ) {
			$table = $wpdb->prefix . AD_Universe_Activator::BOOKINGS_TABLE;
			$wpdb->insert(
				$table,
				array(
					'company_id'         => $cid,
					'ticket_no'          => $ticket_no,
					'customer_name'      => mb_substr( $name, 0, 150 ),
					'mobile'             => $mobile,
					'service_type'       => mb_substr( $service, 0, 150 ),
					'area'               => mb_substr( $area, 0, 120 ),
					'address'            => mb_substr( $area . ', Vadodara', 0, 250 ),
					'lat'                => $lat,
					'lng'                => $lng,
					'notes'              => mb_substr( $notes, 0, 500 ),
					'external_ticket_no' => $external_ticket_no,
					'sync_status'        => $sync_status,
					'status'             => 'new',
					'ip_hash'            => $ip_hash,
					'created_at'         => current_time( 'mysql' ),
					'updated_at'         => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
			);

			if ( ! ( $wpdb instanceof AD_Mock_WPDB ) && class_exists( 'AD_Universe_ERP_API' ) ) {
				AD_Universe_ERP_API::sync_bookings_into_complaints( $cid );
			}
		}

		// 6. Optional admin notification email (routed through company SMTP).
		if ( is_array( $opts ) && ! empty( $opts['notify_email'] ) && is_email( (string) $opts['notify_email'] ) ) {
			$subj = sprintf( '[AD Universe] New Doorstep Service Booking %s', $ticket_no );
			$body = sprintf(
				"Ticket: %s\nExternal SaaS Ticket: %s\nName: %s\nMobile: %s\nService: %s\nArea: %s\nNotes: %s",
				$ticket_no,
				$external_ticket_no ?: 'Local Only',
				$name,
				$mobile,
				$service,
				$area,
				$notes
			);
			$to_admin = sanitize_email( (string) $opts['notify_email'] );
			if ( class_exists( 'AD_Universe_Comm_Gateway' ) ) {
				AD_Universe_Comm_Gateway::send_company_email( $cid, $to_admin, $subj, nl2br( esc_html( $body ) ) );
			} elseif ( function_exists( 'wp_mail' ) ) {
				wp_mail( $to_admin, $subj, $body );
			}
		}

		$display_ticket = $external_ticket_no ?: $ticket_no;

		return array(
			'success'            => true,
			'ticket_no'          => $ticket_no,
			'external_ticket_no' => $external_ticket_no,
			'sync_status'        => $sync_status,
			'message'            => sprintf(
				/* translators: %s: ticket number */
				__( 'Service ticket %s booked successfully! Our Vadodara team will reach out shortly.', 'ad-universe-core' ),
				$display_ticket
			),
		);
	}

	/**
	 * Safely forward public booking to AD Universe Phase 7 SaaS API if configured on same host/HTTPS.
	 *
	 * @param string              $configured_url Configured bridge URL or relative path.
	 * @param array<string,mixed> $payload        Sanitized fields.
	 * @return array{sync_status:string,external_ticket_no:?string}
	 */
	public static function forward_to_saas_api( string $configured_url, array $payload ): array {
		$target = trim( $configured_url );
		if ( '' === $target ) {
			return array( 'sync_status' => 'local_only', 'external_ticket_no' => null );
		}

		if ( str_starts_with( $target, '/' ) ) {
			$target = home_url( $target );
		}

		// SSRF guard: validate URL and restrict to HTTP/HTTPS matching site host (unless explicit HTTPS API host).
		$validated = wp_http_validate_url( $target );
		if ( ! $validated ) {
			return array( 'sync_status' => 'invalid_bridge_url', 'external_ticket_no' => null );
		}

		$site_host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$target_host = (string) wp_parse_url( $validated, PHP_URL_HOST );
		$scheme      = strtolower( (string) wp_parse_url( $validated, PHP_URL_SCHEME ) );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return array( 'sync_status' => 'blocked_scheme', 'external_ticket_no' => null );
		}
		if ( '' !== $site_host && '' !== $target_host && 0 !== strcasecmp( $site_host, $target_host ) ) {
			return array( 'sync_status' => 'blocked_external_host', 'external_ticket_no' => null );
		}

		$response = wp_remote_post(
			$validated,
			array(
				'timeout' => 5,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Origin'       => home_url(),
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'sync_status' => 'bridge_unreachable', 'external_ticket_no' => null );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code >= 200 && $code < 300 && is_array( $body ) && ! empty( $body['success'] ) && ! empty( $body['ticket_no'] ) ) {
			return array(
				'sync_status'        => 'synced',
				'external_ticket_no' => sanitize_text_field( (string) $body['ticket_no'] ),
			);
		}

		return array( 'sync_status' => 'bridge_rejected_' . $code, 'external_ticket_no' => null );
	}
}
