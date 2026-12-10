<?php
/**
 * Dedicated Installable Technician Mobile PWA ("AD Field" / "AD Universe Technician")
 * Vigor-inspired native mobile app shell (Splash, Easy Sign-In, Stealth Punch In Duty +
 * Silent Background GPS, Pre-Accept PII Lock, 5-Step Complaint Workflow, Assigned Technician Stock,
 * Company Main UPI QR w/ Bill Remark, 6-Digit OTP Close, Daily Completed Today & Clean Commission)
 * using transparent uploaded "FRESH WATER / AD SALES & SERVICE" PNG mascot emblem + AD Universe theme tokens.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Technician_PWA {

	/**
	 * Build standalone Field App login URL without leaking back to corporate website.
	 *
	 * @param array<string,mixed>|null $slug_comp Company row resolved from slug if any.
	 */
	public static function get_app_url( ?array $slug_comp = null, int $company_id = 0 ): string {
		$cslug = is_array( $slug_comp ) && ! empty( $slug_comp['company_slug'] ) ? (string) $slug_comp['company_slug'] : '';
		if ( '' === $cslug && $company_id > 1 && class_exists( 'AD_Universe_Security' ) ) {
			$crow  = AD_Universe_Security::get_company_row( $company_id );
			$cslug = (string) ( $crow['company_slug'] ?? '' );
		}
		$url = function_exists( 'ad_universe_resolve_portal_url' )
			? ad_universe_resolve_portal_url( 'technician', '' !== $cslug ? $cslug : null )
			: add_query_arg( 'ad_portal', 'technician', function_exists( 'home_url' ) ? home_url( '/' ) : '/' );
		if ( isset( $_GET['ad_app'] ) && function_exists( 'add_query_arg' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$url = add_query_arg( 'ad_app', '1', $url );
		}
		return $url;
	}

	/**
	 * Render unauthenticated Technician PWA Auth Shell (Splash Screen + Field Sign-In).
	 *
	 * @param array<string,mixed>|null $slug_comp Company resolved from clean subpath slug, if any.
	 */
	public static function render_auth_shell( ?array $slug_comp = null ): string {
		$logo_url  = function_exists( 'get_template_directory_uri' )
			? trailingslashit( get_template_directory_uri() ) . 'assets/pwa/tech-logo.png'
			: '';
		$comp_name = is_array( $slug_comp ) && ! empty( $slug_comp['name'] ) ? (string) $slug_comp['name'] : 'AD Sales & Service';
		$comp_code = is_array( $slug_comp ) && ! empty( $slug_comp['company_code'] ) ? (string) $slug_comp['company_code'] : '';

		ob_start();
		?>
		<div class="ad-cust-pwa-frame ad-tech-pwa-frame is-auth" id="adTechPwaAuthShell" data-pwa-role="technician">
			<!-- Mobile App Sticky Top Bar (100% Standalone — Zero Website Navigation Links) -->
			<header class="ad-cust-topbar ad-tech-topbar">
				<div class="ad-cust-topbar-left">
					<?php if ( '' !== $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-tech-logo-img" width="38" height="38" alt="AD Sales & Service Logo">
					<?php endif; ?>
					<div class="ad-cust-brand-text">
						<strong>AD Field</strong>
						<small><?php echo esc_html( $comp_name ); ?></small>
					</div>
				</div>
				<div class="ad-cust-topbar-right">
					<button type="button" class="ad-cust-icon-btn" id="adTechReplaySplashBtn" title="<?php esc_attr_e( 'Welcome Splash', 'ad-universe-core' ); ?>" onclick="ADUniverseUI.toggleTechSplash(true)">
						<i class="fa-solid fa-wrench" aria-hidden="true"></i>
					</button>
					<?php if ( function_exists( 'ad_universe_render_utility_controls' ) ) echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</header>

			<!-- 1. Vigor-Inspired Technician Splash Screen (Transparent PNG Emblem) -->
			<section class="ad-cust-splash-screen ad-tech-splash-screen" id="adTechSplashScreen" aria-label="<?php esc_attr_e( 'AD Field Welcome Splash', 'ad-universe-core' ); ?>">
				<div class="ad-cust-splash-inner">
					<span class="ad-cust-pill-badge"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> AD Field · Fresh Water Specialist App</span>
					<div class="ad-tech-splash-emblem">
						<?php if ( '' !== $logo_url ) : ?>
							<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-tech-logo-img ad-tech-splash-logo" width="168" height="168" alt="AD Sales & Service Field Technician Logo">
						<?php endif; ?>
					</div>
					<h1 class="ad-cust-splash-title"><?php esc_html_e( 'Smart Field Dispatch & Instant Job Closure', 'ad-universe-core' ); ?></h1>
					<p class="ad-cust-splash-sub"><?php esc_html_e( 'Punch in for daily duty, navigate to doorstep jobs, log assigned spare parts, collect exact UPI QR payments & verify 6-digit OTPs.', 'ad-universe-core' ); ?></p>
					<button type="button" class="ad-cust-primary-btn" id="adTechSplashContinueBtn" onclick="ADUniverseUI.dismissTechSplash()">
						<span><?php esc_html_e( 'Continue to Field Sign In', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
					</button>
				</div>
			</section>

			<!-- 2. Field Technician Sign-In Form -->
			<section class="ad-cust-auth-body" id="adTechLoginScreen">
				<div class="ad-tech-login-emblem-card">
					<?php if ( '' !== $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-tech-logo-img" width="72" height="72" alt="AD Sales & Service">
					<?php endif; ?>
					<div>
						<span class="ad-cust-care-badge is-war"><i class="fa-solid fa-helmet-safety" aria-hidden="true"></i> <?php esc_html_e( 'Technician Field Portal', 'ad-universe-core' ); ?></span>
						<h2 style="margin:6px 0 2px;"><?php esc_html_e( 'Field Team Sign In', 'ad-universe-core' ); ?></h2>
						<p style="margin:0;"><?php echo esc_html( $comp_name ); ?></p>
					</div>
				</div>

				<form id="adTechMobileLoginForm" class="ad-cust-form-stack" onsubmit="return ADUniverseUI.handleAuthSubmit(event, 'technician', this)">
					<?php if ( '' !== $comp_code ) : ?>
						<div class="ad-cust-company-chip">
							<i class="fa-solid fa-building-shield" aria-hidden="true"></i>
							<span><?php echo esc_html( $comp_name . ' (' . $comp_code . ')' ); ?></span>
						</div>
					<?php endif; ?>

					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adPortalUser"><?php esc_html_e( 'Technician ID / Mobile / Username *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-id-badge" aria-hidden="true"></i>
							<input type="text" id="adPortalUser" name="identifier" placeholder="<?php esc_attr_e( 'Enter tech username, email or mobile', 'ad-universe-core' ); ?>" required autocomplete="username">
						</div>
					</div>

					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adPortalPass"><?php esc_html_e( 'Password *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-lock" aria-hidden="true"></i>
							<input type="password" id="adPortalPass" name="password" placeholder="<?php esc_attr_e( 'Enter your field password', 'ad-universe-core' ); ?>" required autocomplete="current-password">
							<button type="button" class="ad-cust-eye-btn" aria-label="<?php esc_attr_e( 'Show or hide password', 'ad-universe-core' ); ?>" onclick="ADUniverseUI.togglePwdVisibility('adPortalPass', this)">
								<i class="fa-solid fa-eye" aria-hidden="true"></i>
							</button>
						</div>
					</div>

					<details class="ad-cust-opt-code" <?php echo '' !== $comp_code ? 'open' : ''; ?>>
						<summary><?php esc_html_e( 'Have a Company / Branch Code? (Optional)', 'ad-universe-core' ); ?></summary>
						<div class="ad-cust-pill-input" style="margin-top:8px;">
							<i class="fa-solid fa-building" aria-hidden="true"></i>
							<input type="text" id="adPortalCompCode" name="company_code" value="<?php echo esc_attr( $comp_code ); ?>" placeholder="<?php esc_attr_e( 'Company Code e.g. ADU-001 or CO-XXXXXX', 'ad-universe-core' ); ?>">
						</div>
						<div class="ad-cust-pill-input" style="margin-top:8px;">
							<i class="fa-solid fa-code-branch" aria-hidden="true"></i>
							<input type="text" id="adPortalBranchCode" name="branch_code" value="" placeholder="<?php esc_attr_e( 'Branch Code e.g. MAIN or BR-01 (Auto if blank)', 'ad-universe-core' ); ?>">
						</div>
					</details>

					<button type="submit" class="ad-cust-primary-btn">
						<span><?php esc_html_e( 'Sign In to Field App', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
					</button>
				</form>

				<div class="ad-cust-auth-links">
					<button type="button" class="ad-cust-link-btn" id="adTechOtpLoginToggleBtn" onclick="ADUniverseUI.toggleTechOtpMode('login')">
						<i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> <?php esc_html_e( 'Sign In with Email OTP', 'ad-universe-core' ); ?>
					</button>
					<button type="button" class="ad-cust-link-btn" id="adTechForgotToggleBtn" onclick="ADUniverseUI.toggleTechOtpMode('forgot')">
						<i class="fa-solid fa-key" aria-hidden="true"></i> <?php esc_html_e( 'Forgot Password / Reset OTP?', 'ad-universe-core' ); ?>
					</button>
				</div>
			</section>

			<!-- 3. Field Technician Email Login OTP & Forgot Password OTP Screen -->
			<section class="ad-cust-auth-body" id="adTechOtpScreen" data-otp-role="technician" hidden>
				<div class="ad-cust-auth-head">
					<?php if ( '' !== $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-tech-logo-img" width="52" height="52" alt="AD Sales & Service">
					<?php endif; ?>
					<div>
						<h2 id="adTechOtpTitle" style="margin:0;"><?php esc_html_e( 'Technician Email OTP', 'ad-universe-core' ); ?></h2>
						<p><?php esc_html_e( 'Verify the 6-digit OTP sent to your registered email address.', 'ad-universe-core' ); ?></p>
					</div>
				</div>
				<form class="ad-cust-form-stack" onsubmit="return ADUniverseUI.requestPortalOtp(event, this, 'adTechOtpScreen')">
					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adTechOtpIdent"><?php esc_html_e( 'Technician Username, Mobile or Email *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-id-badge" aria-hidden="true"></i>
							<input type="text" id="adTechOtpIdent" name="identifier" placeholder="<?php esc_attr_e( 'Enter tech username, mobile or email', 'ad-universe-core' ); ?>" required>
						</div>
					</div>
					<input type="hidden" name="company_code" value="<?php echo esc_attr( $comp_code ); ?>">
					<button type="submit" class="ad-cust-primary-btn">
						<span><?php esc_html_e( 'Send 6-Digit Email OTP', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
					</button>
				</form>
				<form class="ad-cust-form-stack" style="margin-top:16px;" onsubmit="return ADUniverseUI.submitPortalOtp(event, this, 'adTechOtpScreen')">
					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adTechOtpVal"><?php esc_html_e( '6-Digit Email OTP *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
							<input type="text" id="adTechOtpVal" name="otp" maxlength="6" inputmode="numeric" placeholder="<?php esc_attr_e( 'Enter 6-digit OTP', 'ad-universe-core' ); ?>" required>
						</div>
					</div>
					<div class="ad-cust-input-group" data-otp-pass-row>
						<label class="ad-cust-field-lbl" for="adTechOtpNewPass"><?php esc_html_e( 'New Password (Min 8 Chars) *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-lock" aria-hidden="true"></i>
							<input type="password" id="adTechOtpNewPass" name="new_password" minlength="8" placeholder="<?php esc_attr_e( 'Create new field password', 'ad-universe-core' ); ?>" autocomplete="new-password">
						</div>
					</div>
					<div class="ad-cust-input-group" data-otp-pass-row>
						<label class="ad-cust-field-lbl" for="adTechOtpConfPass"><?php esc_html_e( 'Confirm New Password *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-lock" aria-hidden="true"></i>
							<input type="password" id="adTechOtpConfPass" name="confirm_password" minlength="8" placeholder="<?php esc_attr_e( 'Re-enter new password', 'ad-universe-core' ); ?>" autocomplete="new-password">
						</div>
					</div>
					<button type="submit" class="ad-cust-primary-btn" data-otp-submit-btn>
						<span><?php esc_html_e( 'Verify OTP & Continue', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-check" aria-hidden="true"></i>
					</button>
				</form>
				<div class="ad-cust-auth-links">
					<button type="button" class="ad-cust-link-btn" onclick="ADUniverseUI.toggleTechOtpMode('')">&larr; <?php esc_html_e( 'Back to Field Sign In', 'ad-universe-core' ); ?></button>
				</div>
			</section>
		</div>
		<script>
		(function(){
			try {
				if (sessionStorage.getItem('ad_tech_splash_seen') === '1') {
					var sp = document.getElementById('adTechSplashScreen');
					if (sp) sp.hidden = true;
				}
			} catch (e) {}
		})();
		</script>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render authenticated Vigor-Inspired Technician Mobile PWA App.
	 * Preserves all Module 2 privacy/workflow guarantees & suite compatibility IDs cleanly.
	 *
	 * @param array<string,mixed> $ctx Prepared technician workspace context.
	 */
	public static function render_app( array $ctx ): string {
		$user           = $ctx['user'];
		$ajax_url       = (string) ( $ctx['ajax_url'] ?? admin_url( 'admin-ajax.php' ) );
		$nonce          = (string) ( $ctx['nonce'] ?? wp_create_nonce( 'ad_portal_api_nonce' ) );
		$complaints     = is_array( $ctx['complaints'] ?? null ) ? $ctx['complaints'] : array();
		$my_tech        = is_array( $ctx['my_technician'] ?? null ) ? $ctx['my_technician'] : array();
		$my_comms       = is_array( $ctx['my_commissions'] ?? null ) ? $ctx['my_commissions'] : array();
		$inventory      = is_array( $ctx['inventory'] ?? null ) ? $ctx['inventory'] : array();
		$tech_stock     = is_array( $ctx['tech_stock'] ?? null ) ? $ctx['tech_stock'] : array();
		$part_subs      = is_array( $ctx['part_submissions'] ?? null ) ? $ctx['part_submissions'] : array();
		$mfg_orders     = is_array( $ctx['mfg_orders'] ?? null ) ? $ctx['mfg_orders'] : array();
		$company_public = is_array( $ctx['company_public'] ?? null ) ? $ctx['company_public'] : array();

		$company_name = (string) ( $company_public['name'] ?? 'AD Sales & Service' );
		$company_upi  = (string) ( $company_public['upiId'] ?? 'aduniverse@icici' );
		$tech_name    = trim( (string) ( $my_tech['full_name'] ?? $user->display_name ?? $user->user_login ) ) ?: 'Technician';
		$first_name   = explode( ' ', $tech_name )[0];
		$emp_code     = trim( (string) ( $my_tech['emp_code'] ?? 'TECH' ) );
		$tech_cats    = trim( (string) ( $my_tech['categories'] ?? $my_tech['skills'] ?? 'RO Purifier' ) );
		$tech_areas   = trim( (string) ( $my_tech['service_areas'] ?? 'City Zone' ) );
		$is_on_duty   = ! empty( $my_tech['is_online'] );

		$logo_url     = function_exists( 'get_template_directory_uri' )
			? trailingslashit( get_template_directory_uri() ) . 'assets/pwa/tech-logo.png'
			: '';
		$app_cid      = (int) ( $my_tech['company_id'] ?? ( class_exists( 'AD_Universe_Security' ) ? AD_Universe_Security::get_company_id() : 1 ) );
		$app_exit_url = self::get_app_url( null, $app_cid );

		$today_ymd            = substr( (string) current_time( 'mysql' ), 0, 10 ) ?: gmdate( 'Y-m-d' );
		$tech_active_jobs     = array();
		$tech_done_today_jobs = array();
		$tech_pending_accept  = 0;
		foreach ( $complaints as $cp_item ) {
			$st_item = (string) ( $cp_item['status'] ?? 'Assigned' );
			if ( in_array( $st_item, array( 'OTP Verified', 'Closed', 'Completed' ), true ) ) {
				$closed_ts = (string) ( ! empty( $cp_item['closed_at'] ) ? $cp_item['closed_at'] : ( ! empty( $cp_item['otp_verified_at'] ) ? $cp_item['otp_verified_at'] : ( $cp_item['updated_at'] ?? $cp_item['created_at'] ?? '' ) ) );
				if ( '' !== $closed_ts && substr( $closed_ts, 0, 10 ) === $today_ymd ) {
					$tech_done_today_jobs[] = $cp_item;
				}
				continue;
			}
			if ( in_array( $st_item, array( 'New', 'Assigned' ), true ) ) {
				++$tech_pending_accept;
			}
			$tech_active_jobs[] = $cp_item;
		}
		$tech_in_progress = max( 0, count( $tech_active_jobs ) - $tech_pending_accept );

		// Map part names cleanly onto part submission history for the Stock & Approvals screen.
		$inv_name_map = array();
		foreach ( $inventory as $iv_it ) {
			$inv_name_map[ (int) ( $iv_it['id'] ?? 0 ) ] = (string) ( $iv_it['name'] ?? '' );
		}

		// Clean Commission sums (Today / This Week / This Month) strictly without customer profile links.
		$week_cutoff = gmdate( 'Y-m-d', strtotime( $today_ymd . ' -7 days' ) );
		$mon_prefix  = substr( $today_ymd, 0, 7 );
		$comm_today  = 0.0;
		$comm_week   = 0.0;
		$comm_month  = 0.0;
		foreach ( $my_comms as $mc ) {
			$ca   = (float) ( $mc['commission_amount'] ?? 0 );
			$cdat = substr( (string) ( $mc['created_at'] ?? '' ), 0, 10 );
			if ( $cdat === $today_ymd ) {
				$comm_today += $ca;
			}
			if ( $cdat >= $week_cutoff ) {
				$comm_week += $ca;
			}
			if ( str_starts_with( $cdat, $mon_prefix ) ) {
				$comm_month += $ca;
			}
		}

		$total_stock_units = array_reduce( $tech_stock, static fn( float $acc, array $s ): float => $acc + max( 0.0, (float) ( $s['available_qty'] ?? 0 ) ), 0.0 );

		ob_start();
		?>
		<script>(function(){var stored;try{stored=localStorage.getItem('ad_theme');}catch(e){}document.documentElement.dataset.theme=stored==='dark'?'dark':'light';})();</script>
		<div class="ad-portal-shell ad-cust-pwa-shell ad-tech-pwa-shell" id="adTechPwaShell" data-ajax="<?php echo esc_url( $ajax_url ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-portal-role="technician">
			<script>
			window.AD_INVENTORY_INDEX = <?php echo wp_json_encode( array_map( static fn( $it ) => array( 'id' => (int) $it['id'], 'code' => (string) ( $it['part_code'] ?? '' ), 'name' => (string) $it['name'], 'category' => (string) ( $it['category'] ?? 'Spares' ), 'sellingPrice' => (float) ( $it['selling_price'] ?? 0 ), 'stockQty' => (float) ( $it['stock_qty'] ?? 0 ) ), $inventory ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_TECH_STOCK = <?php echo wp_json_encode( $tech_stock, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_TECH_PROFILE = <?php echo wp_json_encode( array( 'id' => (int) ( $my_tech['id'] ?? 0 ), 'empCode' => $emp_code, 'name' => $tech_name, 'mobile' => (string) ( $my_tech['mobile'] ?? '' ), 'categories' => $tech_cats, 'areas' => $tech_areas, 'isOnline' => $is_on_duty ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_PORTAL_COMPANY = <?php echo wp_json_encode( array( 'name' => $company_name, 'upiId' => $company_upi, 'razorpayUrl' => (string) ( $company_public['razorpayUrl'] ?? '' ), 'phone' => (string) ( $company_public['phone'] ?? '' ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_TECH_COMPLAINTS = <?php echo wp_json_encode( $complaints, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_TECH_PARTS = <?php echo wp_json_encode( $part_subs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_TECH_MFG = <?php echo wp_json_encode( $mfg_orders, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			</script>

			<div class="ad-cust-pwa-frame ad-tech-pwa-frame" id="adTechPwaFrame">
				<!-- Sticky Top Header with Transparent Uploaded Mascot PNG Logo -->
				<header class="ad-cust-topbar ad-tech-topbar" role="banner">
					<div class="ad-cust-topbar-left">
						<?php if ( '' !== $logo_url ) : ?>
							<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-tech-logo-img" width="38" height="38" alt="AD Sales & Service Logo">
						<?php endif; ?>
						<div class="ad-cust-brand-text">
							<strong><?php echo esc_html( $company_name ); ?></strong>
							<small>AD Field &middot; <?php echo esc_html( $first_name ); ?></small>
						</div>
					</div>
					<div class="ad-cust-topbar-right">
						<?php if ( function_exists( 'ad_universe_render_utility_controls' ) ) echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<a href="<?php echo esc_url( wp_logout_url( $app_exit_url ) ); ?>" class="ad-cust-icon-btn" title="<?php esc_attr_e( 'Sign out', 'ad-universe-core' ); ?>" aria-label="<?php esc_attr_e( 'Sign out', 'ad-universe-core' ); ?>">
							<i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
						</a>
					</div>
				</header>

				<main class="ad-cust-pwa-content">
					<div id="adErpToast" class="ad-booking-feedback" role="status" style="display:none;margin-bottom:12px;"></div>

					<!-- ── SCREEN 1: FIELD DUTY & ASSIGNED JOBS (ZERO COMMISSION STRINGS HERE) ───────────── -->
					<section class="ad-cust-screen ad-tech-screen active" id="erpTab_crm" data-tech-screen="jobs">
						<!-- Stealth Duty Card (BIG Start Duty / Punch In + Side Punch Out, ZERO GPS Warning Text) -->
						<div class="ad-cust-card ad-tech-duty-card" id="adTechDutyCard">
							<div class="ad-tech-duty-flex">
								<div>
									<p class="ad-cust-eyebrow"><?php echo esc_html( $emp_code ); ?> &middot; <?php esc_html_e( 'Field Team', 'ad-universe-core' ); ?></p>
									<h2 style="margin:2px 0 0;font-size:18px;"><?php esc_html_e( 'Field Duty', 'ad-universe-core' ); ?></h2>
									<p class="ad-cust-muted" id="adTechDutySub" style="margin:3px 0 0;font-size:12.5px;">
										<?php echo $is_on_duty ? esc_html__( 'Punched In · Duty Active', 'ad-universe-core' ) : esc_html__( 'Tap Start Duty / Punch In to begin your shift.', 'ad-universe-core' ); ?>
									</p>
								</div>
								<span class="ad-tech-duty-dot <?php echo $is_on_duty ? 'is-online' : 'is-offline'; ?>" id="adTechDutyDot" aria-hidden="true"></span>
							</div>
							<div class="ad-tech-duty-actions" style="margin-top:12px;">
								<button type="button" id="adTechStartDutyBtn" class="ad-cust-primary-btn ad-tech-punch-btn <?php echo $is_on_duty ? 'is-active' : ''; ?>" data-duty-active="<?php echo $is_on_duty ? '1' : '0'; ?>" onclick="ADERP.techStartDuty(this)">
									<i class="fa-solid <?php echo $is_on_duty ? 'fa-circle-check' : 'fa-play'; ?>" aria-hidden="true"></i>
									<span><?php echo $is_on_duty ? esc_html__( 'Punched In · Active', 'ad-universe-core' ) : esc_html__( 'Start Duty / Punch In', 'ad-universe-core' ); ?></span>
								</button>
								<button type="button" id="adTechPunchOutBtn" class="ad-cust-secondary-btn is-danger ad-tech-punchout-btn" <?php echo $is_on_duty ? '' : 'hidden'; ?> onclick="ADERP.techEndDuty()">
									<i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
									<span><?php esc_html_e( 'Punch Out', 'ad-universe-core' ); ?></span>
								</button>
							</div>
						</div>

						<!-- Compact 3 Touch KPI Summary Tiles -->
						<div class="ad-tech-kpi-strip" style="margin-top:12px;">
							<div class="ad-tech-kpi-tile">
								<span><?php esc_html_e( 'Pending Accept', 'ad-universe-core' ); ?></span>
								<strong><?php echo esc_html( (string) $tech_pending_accept ); ?></strong>
							</div>
							<div class="ad-tech-kpi-tile">
								<span><?php esc_html_e( 'Active Jobs', 'ad-universe-core' ); ?></span>
								<strong><?php echo esc_html( (string) $tech_in_progress ); ?></strong>
							</div>
							<div class="ad-tech-kpi-tile is-good" onclick="ADERP.openTechPwaTab('done')">
								<span><?php esc_html_e( 'Completed Today', 'ad-universe-core' ); ?></span>
								<strong><?php echo esc_html( (string) count( $tech_done_today_jobs ) ); ?></strong>
							</div>
						</div>

						<!-- Assigned Complaints Mobile Feed + Bulk Accept (Strict Step-by-Step PII Lock) -->
						<div class="ad-cust-card ad-tech-feed-card" id="adTechAssignedQueueCard" style="margin-top:12px;">
							<div class="ad-tech-feed-head">
								<div>
									<h3 id="adJobQueueHeading" tabindex="-1" style="margin:0;"><?php esc_html_e( 'Assigned Complaints & Parts', 'ad-universe-core' ); ?></h3>
									<p class="ad-cust-muted" style="margin:2px 0 0;font-size:12px;"><?php esc_html_e( 'Workflow: Assigned → Accepted → In-Progress → OTP Verification → Completed.', 'ad-universe-core' ); ?></p>
								</div>
								<div class="ad-tech-bulk-controls">
									<label class="ad-tech-chk-lbl"><input type="checkbox" id="adTechSelectAllChk" onchange="ADERP.toggleAllTechAccept(this.checked)"> <?php esc_html_e( 'Select All', 'ad-universe-core' ); ?></label>
									<button type="button" class="cat-chip active" id="adTechBulkAcceptBtn" onclick="ADERP.bulkAcceptTechJobs()"><?php esc_html_e( 'Bulk Accept', 'ad-universe-core' ); ?></button>
								</div>
							</div>

							<?php if ( empty( $tech_active_jobs ) ) : ?>
								<div class="ad-subbox"><?php esc_html_e( 'No active assigned complaints right now.', 'ad-universe-core' ); ?></div>
							<?php else : ?>
								<div class="ad-tech-mobile-cards" id="adTechMobileFeed">
									<?php foreach ( $tech_active_jobs as $cp ) : ?>
										<?php
										$cp_cf   = json_decode( (string) ( $cp['custom_fields_json'] ?? '{}' ), true ) ?: array();
										$st      = (string) ( $cp['status'] ?? 'Assigned' );
										$locked  = ! empty( $cp['customer_locked'] ) || in_array( $st, array( 'New', 'Assigned' ), true );
										$cp_area = trim( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? $cp_cf['area'] ?? '' ) );
										$cname   = (string) ( $cp['dispatch_customer'] ?? 'Customer' );
										$app_lbl = trim( (string) ( $cp['dispatch_brand'] ?? '' ) . ' ' . (string) ( $cp['dispatch_model'] ?? '' ) );
										$app_lbl = $app_lbl ?: (string) ( $cp['dispatch_category'] ?? $cp['problem_category'] ?? 'Service' );
										$c_mob   = ! $locked ? trim( (string) ( $cp['cust_mobile'] ?? '' ) ) : '';
										$c_addr  = ! $locked ? trim( (string) ( $cp['cust_address'] ?? '' ) ) : '';
										$map_q   = ! $locked ? ( ( ! empty( $cp['lat'] ) && ! empty( $cp['lng'] ) ) ? ( $cp['lat'] . ',' . $cp['lng'] ) : rawurlencode( trim( $c_addr . ' ' . $cp_area ) ) ) : '';
										?>
										<article class="ad-tech-job-card <?php echo $locked ? 'is-awaiting-accept' : 'is-unlocked'; ?>" data-tech-job-id="<?php echo (int) $cp['id']; ?>" data-job-locked="<?php echo $locked ? '1' : '0'; ?>">
											<div class="ad-tech-job-top">
												<div style="display:flex;align-items:center;gap:8px;">
													<?php if ( $locked ) : ?>
														<input type="checkbox" class="ad-tech-accept-chk" value="<?php echo (int) $cp['id']; ?>" aria-label="Select <?php echo esc_attr( AD_Universe_Portal_UI::format_short_ticket( (string) $cp['ticket_no'] ) ); ?>">
													<?php endif; ?>
													<strong><?php echo esc_html( AD_Universe_Portal_UI::format_short_ticket( (string) $cp['ticket_no'] ) ); ?></strong>
												</div>
												<span class="ad-status-pill"><?php echo esc_html( $st ); ?></span>
											</div>
											<div class="ad-tech-job-body">
												<div class="ad-tech-job-title"><?php echo esc_html( $cname ); ?> &middot; <span><?php echo esc_html( $cp_area ?: 'Zone' ); ?></span></div>
												<div class="ad-tech-job-meta">
													<span><i class="fa-solid fa-box" aria-hidden="true"></i> <?php echo esc_html( $app_lbl ); ?></span>
													<span><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> <?php echo esc_html( AD_Universe_Portal_UI::clean_issue_text( (string) $cp['problem_category'] ) ); ?></span>
												</div>
												<p class="ad-tech-job-desc"><?php echo esc_html( AD_Universe_Portal_UI::clean_issue_text( (string) ( $cp['problem_description'] ?? '' ) ) ); ?></p>
												<?php if ( ! $locked ) : ?>
													<div class="ad-tech-unlocked-info">
														<?php if ( '' !== $c_mob ) : ?>
															<div><i class="fa-solid fa-phone" aria-hidden="true"></i> <a href="<?php echo esc_url( 'tel:' . preg_replace( '/\D+/', '', $c_mob ) ); ?>" class="ad-tech-tel-link"><strong><?php echo esc_html( $c_mob ); ?></strong></a></div>
														<?php endif; ?>
														<div><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?php echo esc_html( $c_addr ?: ( $cp_area ?: 'Site Address' ) ); ?></div>
													</div>
												<?php else : ?>
													<div class="ad-tech-locked-hint">
														<i class="fa-solid fa-lock" aria-hidden="true"></i> <?php esc_html_e( 'Accept complaint to view phone, address, navigation, parts & OTP', 'ad-universe-core' ); ?>
													</div>
												<?php endif; ?>
											</div>
											<div class="ad-tech-job-actions">
												<?php if ( $locked ) : ?>
													<button type="button" class="ad-cust-primary-btn" onclick="ADERP.acceptAndOpenTechJob(<?php echo (int) $cp['id']; ?>)">
														<i class="fa-solid fa-check" aria-hidden="true"></i> <span><?php esc_html_e( 'Accept Complaint', 'ad-universe-core' ); ?></span>
													</button>
												<?php else : ?>
													<div class="ad-tech-card-btn-row">
														<?php if ( '' !== $map_q ) : ?>
															<a class="cat-chip" href="<?php echo esc_url( 'https://maps.google.com/?q=' . $map_q ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> <?php esc_html_e( 'Navigate', 'ad-universe-core' ); ?></a>
														<?php endif; ?>
														<button type="button" class="ad-cust-primary-btn is-compact" style="flex:1;" onclick="ADERP.openTechJobDossier(<?php echo (int) $cp['id']; ?>)">
															<i class="fa-solid fa-list-check" aria-hidden="true"></i> <span><?php esc_html_e( 'Open Customer View & Steps', 'ad-universe-core' ); ?></span>
														</button>
													</div>
												<?php endif; ?>
											</div>
										</article>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

						<!-- Daily Reset Section: Verified / Closed Today ONLY (Auto-clears Tomorrow!) -->
						<div class="ad-cust-card ad-tech-completed-card" id="adTechCompletedTodayCard" style="margin-top:12px;">
							<div class="ad-tech-feed-head">
								<div>
									<h3 style="margin:0;"><?php esc_html_e( 'Completed Today', 'ad-universe-core' ); ?> <span class="ad-status-pill is-paid"><?php echo (int) count( $tech_done_today_jobs ); ?></span></h3>
									<p class="ad-cust-muted" style="margin:2px 0 0;font-size:12px;"><?php esc_html_e( 'Verified & closed today — automatically clears from this list tomorrow.', 'ad-universe-core' ); ?></p>
								</div>
							</div>
							<?php if ( empty( $tech_done_today_jobs ) ) : ?>
								<div class="ad-subbox"><?php esc_html_e( 'No complaints completed today yet.', 'ad-universe-core' ); ?></div>
							<?php else : ?>
								<div class="ad-tech-mobile-cards" id="adTechCompletedTodayFeed">
									<?php foreach ( $tech_done_today_jobs as $dcp ) : ?>
										<?php
										$d_area = trim( (string) ( $dcp['area'] ?? $dcp['dispatch_area'] ?? '' ) );
										$d_name = (string) ( $dcp['dispatch_customer'] ?? 'Customer' );
										$d_paid = (float) ( $dcp['collected_amount'] ?? 0 );
										?>
										<article class="ad-tech-job-card is-done-today" data-tech-done-id="<?php echo (int) $dcp['id']; ?>">
											<div class="ad-tech-job-top">
												<strong><?php echo esc_html( AD_Universe_Portal_UI::format_short_ticket( (string) $dcp['ticket_no'] ) ); ?></strong>
												<span class="ad-status-pill is-paid"><?php esc_html_e( 'Completed Today', 'ad-universe-core' ); ?></span>
											</div>
											<div class="ad-tech-job-title"><?php echo esc_html( $d_name ); ?> &middot; <span><?php echo esc_html( $d_area ?: 'Zone' ); ?></span></div>
											<div class="ad-tech-job-meta">
												<span><i class="fa-solid fa-wrench" aria-hidden="true"></i> <?php echo esc_html( (string) ( $dcp['problem_category'] ?? 'Service' ) ); ?></span>
												<?php if ( $d_paid > 0 ) : ?>
													<span><strong>&#8377;<?php echo esc_html( number_format( $d_paid, 2 ) ); ?></strong></span>
												<?php endif; ?>
											</div>
										</article>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

						<?php if ( ! empty( $mfg_orders ) ) : ?>
							<div class="ad-cust-card" id="adTechMfgTasksCard" style="margin-top:12px;">
								<h3 style="margin:0 0 10px;"><?php esc_html_e( 'My Custom Assembly Tasks', 'ad-universe-core' ); ?></h3>
								<div style="display:grid;gap:10px;">
									<?php foreach ( $mfg_orders as $mo ) : ?>
										<?php
										$chk_items = json_decode( (string) ( $mo['checklist_json'] ?? '[]' ), true ) ?: array();
										$raw_parts = json_decode( (string) ( $mo['raw_materials_json'] ?? '[]' ), true ) ?: array();
										$b_qty     = max( 1, (int) ( $mo['qty'] ?? 1 ) );
										?>
										<div class="ad-subbox" data-mfg-tech-id="<?php echo (int) $mo['id']; ?>">
											<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
												<strong><?php echo esc_html( $mo['order_no'] . ' — ' . $mo['product_name'] . ' (Qty ' . $mo['qty'] . ')' ); ?></strong>
												<span class="ad-status-pill"><?php echo esc_html( (string) $mo['status'] ); ?></span>
											</div>
											<?php if ( ! empty( $raw_parts ) ) : ?>
												<div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
													<?php foreach ( $raw_parts as $rp ) : ?>
														<span class="ad-dispatch-pill"><i class="fa-solid fa-puzzle-piece" aria-hidden="true"></i> <?php echo esc_html( (string) ( $rp['name'] ?? 'Part' ) . ' × ' . round( max( 0.01, (float) ( $rp['qty'] ?? 1 ) ) * $b_qty, 2 ) ); ?></span>
													<?php endforeach; ?>
												</div>
											<?php endif; ?>
											<div style="display:grid;gap:4px;">
												<?php foreach ( $chk_items as $ci => $chk ) : ?>
													<label style="display:flex;align-items:center;gap:8px;font-size:12.5px;">
														<input type="checkbox" onchange="ADERP.toggleTechMfgCheck(<?php echo (int) $mo['id']; ?>, <?php echo (int) $ci; ?>, this.checked)" <?php checked( ! empty( $chk['done'] ) ); ?>>
														<span><?php echo esc_html( (string) ( $chk['label'] ?? 'Step' ) ); ?></span>
													</label>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>
					</section>

					<!-- ── SCREEN 2: CLEAN COMMISSION TAB (STRICTLY TODAY / THIS WEEK / THIS MONTH + CUSTOMER NAME & COMMISSION ONLY) ── -->
					<section class="ad-cust-screen ad-tech-screen" id="erpTab_tech_commission" data-tech-screen="commission" hidden>
						<div class="ad-cust-card">
							<div class="ad-tech-feed-head" style="margin-bottom:12px;">
								<div>
									<h3 style="margin:0;"><?php esc_html_e( 'Commission Earnings', 'ad-universe-core' ); ?></h3>
									<p class="ad-cust-muted" style="margin:2px 0 0;font-size:12px;"><?php esc_html_e( 'Today, This Week & This Month total commission breakdown.', 'ad-universe-core' ); ?></p>
								</div>
							</div>
							<div class="ad-tech-comm-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter Commission List', 'ad-universe-core' ); ?>" style="margin-bottom:12px;">
								<button type="button" class="cat-chip active" data-comm-period="month" onclick="ADERP.filterTechCommission('month', this)"><?php esc_html_e( 'This Month', 'ad-universe-core' ); ?></button>
								<button type="button" class="cat-chip" data-comm-period="week" onclick="ADERP.filterTechCommission('week', this)"><?php esc_html_e( 'This Week', 'ad-universe-core' ); ?></button>
								<button type="button" class="cat-chip" data-comm-period="today" onclick="ADERP.filterTechCommission('today', this)"><?php esc_html_e( 'Today', 'ad-universe-core' ); ?></button>
							</div>
							<div class="ad-tech-kpi-strip ad-tech-comm-kpis" style="margin-bottom:14px;">
								<div class="ad-tech-kpi-tile"><span><?php esc_html_e( 'Today', 'ad-universe-core' ); ?></span><strong id="adTechCommTodayVal">&#8377;<?php echo esc_html( number_format( $comm_today, 2 ) ); ?></strong></div>
								<div class="ad-tech-kpi-tile"><span><?php esc_html_e( 'This Week', 'ad-universe-core' ); ?></span><strong id="adTechCommWeekVal">&#8377;<?php echo esc_html( number_format( $comm_week, 2 ) ); ?></strong></div>
								<div class="ad-tech-kpi-tile is-good"><span><?php esc_html_e( 'This Month', 'ad-universe-core' ); ?></span><strong id="adTechCommMonthVal">&#8377;<?php echo esc_html( number_format( $comm_month, 2 ) ); ?></strong></div>
							</div>
							<div class="ad-table-scroll">
								<table class="ad-erp-table is-compact" id="adTechCommissionTable">
									<thead><tr><th><?php esc_html_e( 'Customer Name', 'ad-universe-core' ); ?></th><th style="text-align:right;"><?php esc_html_e( 'Commission Amount', 'ad-universe-core' ); ?></th></tr></thead>
									<tbody>
										<?php if ( empty( $my_comms ) ) : ?>
											<tr><td colspan="2"><?php esc_html_e( 'No commission credited yet.', 'ad-universe-core' ); ?></td></tr>
										<?php else : ?>
											<?php foreach ( $my_comms as $mc ) : ?>
												<?php $cdat = substr( (string) ( $mc['created_at'] ?? '' ), 0, 10 ); ?>
												<tr data-comm-date="<?php echo esc_attr( $cdat ); ?>" data-comm-amt="<?php echo esc_attr( (string) ( $mc['commission_amount'] ?? 0 ) ); ?>">
													<td><strong><?php echo esc_html( (string) ( $mc['customer_name'] ?? 'Customer' ) ); ?></strong></td>
													<td style="text-align:right;"><strong>&#8377;<?php echo esc_html( number_format( (float) ( $mc['commission_amount'] ?? 0 ), 2 ) ); ?></strong></td>
												</tr>
											<?php endforeach; ?>
										<?php endif; ?>
									</tbody>
								</table>
							</div>
						</div>
					</section>

					<!-- ── SCREEN 3: MY STOCK & PROFILE TAB (ASSIGNED SPARE PARTS + LANGUAGE/DARK MODE) ── -->
					<section class="ad-cust-screen ad-tech-screen" id="adTechPwaScreenStock" data-tech-screen="stock" hidden>
						<!-- Assigned Spare Parts Inventory Card -->
						<div class="ad-cust-card" id="adTechMyStockCard">
							<div class="ad-cust-card-head" style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
								<div>
									<h3 style="margin:0;"><?php esc_html_e( 'My Assigned Spare Parts Stock', 'ad-universe-core' ); ?></h3>
									<p style="margin:3px 0 0;"><?php esc_html_e( 'Live van/bag spare parts issued to you by Store/Admin.', 'ad-universe-core' ); ?></p>
								</div>
								<span class="ad-status-pill is-paid"><?php echo esc_html( rtrim( rtrim( number_format( $total_stock_units, 2, '.', '' ), '0' ), '.' ) ?: '0' ); ?> <?php esc_html_e( 'Units', 'ad-universe-core' ); ?></span>
							</div>
							<div id="adTechMyStockList" style="display:grid;gap:10px;margin-top:12px;">
								<?php if ( empty( $tech_stock ) ) : ?>
									<div class="ad-subbox"><?php esc_html_e( 'No spare parts currently issued to your Technician Stock.', 'ad-universe-core' ); ?></div>
								<?php else : ?>
									<?php foreach ( $tech_stock as $ts ) : ?>
										<?php $av_q = (float) ( $ts['available_qty'] ?? 0 ); ?>
										<div class="ad-tech-stock-item" data-stock-item-id="<?php echo (int) $ts['item_id']; ?>">
											<div>
												<strong><?php echo esc_html( (string) $ts['name'] ); ?></strong>
												<small class="ad-cust-muted"><?php echo esc_html( (string) $ts['part_code'] . ' · ' . (string) $ts['category'] ); ?></small>
												<div class="ad-tech-stock-meta">
													<span>MRP &#8377;<?php echo esc_html( number_format( (float) $ts['selling_price'], 0 ) ); ?></span>
													<span>Issued: <?php echo esc_html( (string) $ts['issued_qty'] ); ?></span>
													<?php if ( (float) $ts['pending_qty'] > 0 ) : ?>
														<span class="ad-tech-pend-tag">Pending Approval: <?php echo esc_html( (string) $ts['pending_qty'] ); ?></span>
													<?php endif; ?>
												</div>
											</div>
											<div class="ad-tech-stock-qty <?php echo $av_q > 0 ? 'is-ok' : 'is-zero'; ?>">
												<strong><?php echo esc_html( rtrim( rtrim( number_format( $av_q, 2, '.', '' ), '0' ), '.' ) ?: '0' ); ?></strong>
												<small><?php esc_html_e( 'Left', 'ad-universe-core' ); ?></small>
											</div>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</div>

						<!-- Submitted Spare Parts Approval Status -->
						<div class="ad-cust-card" id="adTechPartApprovalCard" style="margin-top:12px;">
							<div class="ad-cust-card-head">
								<h3><?php esc_html_e( 'Spare Part Approval Status', 'ad-universe-core' ); ?></h3>
								<p><?php esc_html_e( 'Parts submitted on complaints awaiting or cleared by Office/Admin.', 'ad-universe-core' ); ?></p>
							</div>
							<div id="adTechPartSubsList" style="display:grid;gap:8px;margin-top:10px;">
								<?php if ( empty( $part_subs ) ) : ?>
									<div class="ad-subbox"><?php esc_html_e( 'No spare part submissions yet.', 'ad-universe-core' ); ?></div>
								<?php else : ?>
									<?php foreach ( array_slice( $part_subs, 0, 12 ) as $ps ) : ?>
										<?php
										$ps_iid  = (int) ( $ps['item_id'] ?? 0 );
										$ps_name = $inv_name_map[ $ps_iid ] ?? ( 'Part #' . $ps_iid );
										$ps_st   = (string) ( $ps['status'] ?? 'Pending' );
										?>
										<div class="ad-tech-part-row">
											<div>
												<strong><?php echo esc_html( $ps_name ); ?></strong>
												<small>&times; <?php echo esc_html( (string) $ps['qty'] ); ?> @ &#8377;<?php echo esc_html( number_format( (float) $ps['unit_price'], 0 ) ); ?></small>
											</div>
											<span class="ad-status-pill <?php echo 'Approved' === $ps_st ? 'is-paid' : ''; ?>"><?php echo esc_html( $ps_st ); ?></span>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</div>

						<!-- Technician Profile, Multi-Language & Dark/Light Mode + PWA Install -->
						<div class="ad-cust-card" id="adTechProfileSettingsCard" style="margin-top:12px;">
							<div class="ad-cust-profile-head" style="margin-bottom:12px;">
								<span class="ad-cust-avatar"><?php echo esc_html( strtoupper( substr( $tech_name, 0, 2 ) ) ); ?></span>
								<div>
									<h3 style="margin:0;"><?php echo esc_html( $tech_name ); ?></h3>
									<small class="ad-cust-muted"><?php echo esc_html( $emp_code . ( ! empty( $my_tech['mobile'] ) ? ' · ' . $my_tech['mobile'] : '' ) ); ?></small>
								</div>
							</div>
							<div class="ad-tech-profile-pills">
								<span><i class="fa-solid fa-layer-group" aria-hidden="true"></i> <?php echo esc_html( $tech_cats ); ?></span>
								<span><i class="fa-solid fa-map-pin" aria-hidden="true"></i> <?php echo esc_html( $tech_areas ); ?></span>
							</div>
							<div class="ad-cust-pref-row" style="margin-top:12px;">
								<span><?php esc_html_e( 'App Language & Theme', 'ad-universe-core' ); ?></span>
								<?php if ( function_exists( 'ad_universe_render_utility_controls' ) ) echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
							<div style="display:grid;gap:8px;margin-top:12px;">
								<button type="button" class="ad-cust-secondary-btn" id="adTechPwaInstallBtn" hidden onclick="ADERP.installTechPwa()">
									<i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i> <?php esc_html_e( 'Install AD Field Mobile App', 'ad-universe-core' ); ?>
								</button>
								<a href="<?php echo esc_url( wp_logout_url( $app_exit_url ) ); ?>" class="ad-cust-secondary-btn is-danger">
									<i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> <?php esc_html_e( 'Sign Out of AD Field', 'ad-universe-core' ); ?>
								</a>
							</div>
						</div>
					</section>
				</main>

				<!-- Vigor-Style Fixed Bottom Navigation Bar (Jobs | Done | Center Action | Commission | My Stock) -->
				<nav class="ad-cust-bottom-nav ad-tech-bottom-nav" aria-label="<?php esc_attr_e( 'Technician App Navigation', 'ad-universe-core' ); ?>">
					<button type="button" class="ad-cust-nav-item active" data-tech-nav="jobs" onclick="ADERP.openTechPwaTab('jobs', this)">
						<i class="fa-solid fa-house" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Jobs', 'ad-universe-core' ); ?></span>
					</button>
					<button type="button" class="ad-cust-nav-item" data-tech-nav="done" onclick="ADERP.openTechPwaTab('done', this)">
						<i class="fa-solid fa-circle-check" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Done', 'ad-universe-core' ); ?></span>
					</button>
					<button type="button" class="ad-cust-nav-fab" data-tech-nav="active" onclick="ADERP.openFirstUnlockedTechJob()" aria-label="<?php esc_attr_e( 'Open Active Job Steps', 'ad-universe-core' ); ?>">
						<i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
					</button>
					<button type="button" class="ad-cust-nav-item" data-tech-nav="commission" onclick="ADERP.openTechPwaTab('commission', this)">
						<i class="fa-solid fa-indian-rupee-sign" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Earnings', 'ad-universe-core' ); ?></span>
					</button>
					<button type="button" class="ad-cust-nav-item" data-tech-nav="stock" onclick="ADERP.openTechPwaTab('stock', this)">
						<i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i>
						<span><?php esc_html_e( 'My Stock', 'ad-universe-core' ); ?></span>
					</button>
				</nav>
			</div>

			<!-- Step-by-Step Job Workflow Bottom-Sheet / Mobile Modal (Tech Customer View + Status + Tech Stock Parts + Bill UPI QR + OTP Close) -->
			<dialog class="ad-dispatch-dialog ad-wide-dialog ad-tech-job-dialog" id="adTechJobModal" aria-labelledby="adTechJobModalTitle">
				<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
					<h2 id="adTechJobModalTitle" style="margin:0;font-size:17px;"><?php esc_html_e( 'Tech Customer View & 5-Step Flow', 'ad-universe-core' ); ?></h2>
					<button type="button" class="ad-erp-action" onclick="document.getElementById('adTechJobModal')?.close()">&times;</button>
				</header>
				<div id="adTechJobModalBody"></div>
			</dialog>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
