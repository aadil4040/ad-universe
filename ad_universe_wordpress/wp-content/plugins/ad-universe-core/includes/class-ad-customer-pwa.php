<?php
/**
 * Dedicated Installable Customer Mobile PWA ("AD Care" / "AD Universe Customer")
 * Vigor-inspired native mobile app shell (Splash, Easy Login, Forgot OTP, Home Slider,
 * Step-by-Step Booking, Live Complaints & Bills + UPI QR/Razorpay, Profile & Addresses)
 * themed cleanly in AD Universe Warm Linen, Terracotta & Charcoal with Transparent Logo PNG.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Customer_PWA {

	/**
	 * Build standalone app login URL without leaking back to main corporate website.
	 *
	 * @param array<string,mixed>|null $slug_comp Company row from slug request if available.
	 */
	public static function get_app_url( ?array $slug_comp = null, int $company_id = 0 ): string {
		$cslug = is_array( $slug_comp ) && ! empty( $slug_comp['company_slug'] ) ? (string) $slug_comp['company_slug'] : '';
		if ( '' === $cslug && $company_id > 1 && class_exists( 'AD_Universe_Security' ) ) {
			$crow  = AD_Universe_Security::get_company_row( $company_id );
			$cslug = (string) ( $crow['company_slug'] ?? '' );
		}
		$url = function_exists( 'ad_universe_resolve_portal_url' )
			? ad_universe_resolve_portal_url( 'customer', '' !== $cslug ? $cslug : null )
			: add_query_arg( 'ad_portal', 'customer', function_exists( 'home_url' ) ? home_url( '/' ) : '/' );
		if ( isset( $_GET['ad_app'] ) && function_exists( 'add_query_arg' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$url = add_query_arg( 'ad_app', '1', $url );
		}
		return $url;
	}

	/**
	 * Render unauthenticated Customer PWA Auth Shell (Splash Screen + Easy Login + Forgot OTP).
	 *
	 * @param array<string,mixed>|null $slug_comp Company resolved from clean subpath slug, if any.
	 */
	public static function render_auth_shell( ?array $slug_comp = null ): string {
		$logo_url   = function_exists( 'ad_universe_asset_url' ) ? ad_universe_asset_url( 'img/company-logo.png' ) : '';
		$splash_img = function_exists( 'get_template_directory_uri' ) ? trailingslashit( get_template_directory_uri() ) . 'assets/img/pwa/customer-splash-care.webp' : '';
		$home_img   = function_exists( 'get_template_directory_uri' ) ? trailingslashit( get_template_directory_uri() ) . 'assets/img/pwa/customer-home-care-banner.webp' : '';
		$comp_name  = is_array( $slug_comp ) && ! empty( $slug_comp['name'] ) ? (string) $slug_comp['name'] : 'AD Universe';
		$comp_code  = is_array( $slug_comp ) && ! empty( $slug_comp['company_code'] ) ? (string) $slug_comp['company_code'] : '';

		ob_start();
		?>
		<div class="ad-cust-pwa-frame is-auth" id="adCustPwaAuthShell" data-pwa-role="customer">
			<!-- Mobile App Sticky Top Bar (100% Standalone — Zero Website Navigation Links) -->
			<header class="ad-cust-topbar">
				<div class="ad-cust-topbar-left">
					<?php if ( '' !== $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-cust-logo-img ad-cust-logo-ink" width="32" height="23" alt="AD Universe Logo">
					<?php endif; ?>
					<div class="ad-cust-brand-text">
						<strong>AD Care</strong>
						<small><?php echo esc_html( $comp_name ); ?></small>
					</div>
				</div>
				<div class="ad-cust-topbar-right">
					<button type="button" class="ad-cust-icon-btn" id="adCustReplaySplashBtn" title="<?php esc_attr_e( 'Welcome Splash', 'ad-universe-core' ); ?>" onclick="ADUniverseUI.toggleCustSplash(true)">
						<i class="fa-solid fa-droplet" aria-hidden="true"></i>
					</button>
					<?php if ( function_exists( 'ad_universe_render_utility_controls' ) ) echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</header>

			<!-- 1. Vigor-Inspired Customer Splash Overlay -->
			<section class="ad-cust-splash-screen" id="adCustSplashScreen" aria-label="<?php esc_attr_e( 'AD Care Welcome Splash', 'ad-universe-core' ); ?>">
				<div class="ad-cust-splash-inner">
					<div class="ad-cust-splash-logo-wrap">
						<?php if ( '' !== $logo_url ) : ?>
							<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-cust-logo-img ad-cust-logo-ink ad-cust-splash-logo" width="64" height="46" alt="AD Universe">
						<?php endif; ?>
					</div>
					<span class="ad-cust-pill-badge"><i class="fa-solid fa-droplet" aria-hidden="true"></i> AD Care · Home Water &amp; Appliance Care</span>
					<div class="ad-cust-splash-art">
						<?php if ( '' !== $splash_img ) : ?>
							<img src="<?php echo esc_url( $splash_img ); ?>" alt="<?php esc_attr_e( 'Pure Water & Home Appliance Care', 'ad-universe-core' ); ?>">
						<?php endif; ?>
					</div>
					<h1 class="ad-cust-splash-title"><?php esc_html_e( 'Pure Water & Effortless Appliance Care', 'ad-universe-core' ); ?></h1>
					<p class="ad-cust-splash-sub"><?php esc_html_e( 'Track live service visits, inspect AMC coverage, download approved GST bills & book doorstep support in seconds.', 'ad-universe-core' ); ?></p>
					<button type="button" class="ad-cust-primary-btn" id="adCustSplashContinueBtn" onclick="ADUniverseUI.dismissCustSplash()">
						<span><?php esc_html_e( 'Continue to Sign In', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
					</button>
				</div>
			</section>

			<!-- 2. Easy Mobile + Password Login Screen -->
			<section class="ad-cust-auth-body" id="adCustLoginScreen">
				<?php if ( '' !== $home_img ) : ?>
					<div class="ad-cust-auth-banner">
						<img src="<?php echo esc_url( $home_img ); ?>" alt="<?php esc_attr_e( 'Customer Home Appliance Care', 'ad-universe-core' ); ?>">
						<div class="ad-cust-auth-banner-cap">
							<span><i class="fa-solid fa-house" aria-hidden="true"></i> <?php esc_html_e( 'Customer Self-Service', 'ad-universe-core' ); ?></span>
							<strong><?php echo esc_html( $comp_name ); ?></strong>
						</div>
					</div>
				<?php endif; ?>

				<div class="ad-cust-auth-head">
					<?php if ( '' !== $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-cust-logo-img ad-cust-logo-ink" width="44" height="32" alt="AD Universe">
					<?php endif; ?>
					<div>
						<h2 style="margin:0;"><?php esc_html_e( 'Welcome Back', 'ad-universe-core' ); ?></h2>
						<p><?php esc_html_e( 'Sign in with your Mobile Number and Easy Password.', 'ad-universe-core' ); ?></p>
					</div>
				</div>

				<form id="adCustMobileLoginForm" class="ad-cust-form-stack" onsubmit="return ADUniverseUI.handleAuthSubmit(event, 'customer', this)">
					<?php if ( '' !== $comp_code ) : ?>
						<div class="ad-cust-company-chip">
							<i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
							<span><?php echo esc_html( $comp_name . ' (' . $comp_code . ')' ); ?></span>
						</div>
					<?php endif; ?>

					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adPortalUser"><?php esc_html_e( 'Mobile Number / Customer ID *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-mobile-screen" aria-hidden="true"></i>
							<input type="text" id="adPortalUser" name="identifier" placeholder="<?php esc_attr_e( 'Enter 10-digit mobile number or ID', 'ad-universe-core' ); ?>" required autocomplete="username">
						</div>
					</div>

					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adPortalPass"><?php esc_html_e( 'Password *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-lock" aria-hidden="true"></i>
							<input type="password" id="adPortalPass" name="password" placeholder="<?php esc_attr_e( 'e.g. Name@MobileLast4', 'ad-universe-core' ); ?>" required autocomplete="current-password">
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
						<span><?php esc_html_e( 'Sign In to AD Care', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
					</button>
				</form>

				<div class="ad-cust-auth-links">
					<button type="button" class="ad-cust-link-btn" id="adCustOtpLoginBtn" onclick="ADUniverseUI.toggleCustomerOtpLogin(true)">
						<i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> <?php esc_html_e( 'Sign In via Email OTP', 'ad-universe-core' ); ?>
					</button>
					<button type="button" class="ad-cust-link-btn" id="adCustForgotToggleBtn" onclick="ADUniverseUI.toggleCustomerForgot(true)">
						<i class="fa-solid fa-key" aria-hidden="true"></i> <?php esc_html_e( 'Forgot Password / Reset via OTP?', 'ad-universe-core' ); ?>
					</button>
				</div>
			</section>

			<!-- 2b. Passwordless Email Login OTP Screen -->
			<section class="ad-cust-auth-body" id="adCustOtpLoginScreen" data-otp-role="customer" hidden>
				<div class="ad-cust-auth-head">
					<?php if ( '' !== $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-cust-logo-img ad-cust-logo-ink" width="40" height="29" alt="AD Universe">
					<?php endif; ?>
					<div>
						<h2 style="margin:0;"><?php esc_html_e( 'Sign In with Email OTP', 'ad-universe-core' ); ?></h2>
						<p><?php esc_html_e( 'Receive a instant 6-digit login code on your registered email via company SMTP.', 'ad-universe-core' ); ?></p>
					</div>
				</div>
				<form class="ad-cust-form-stack" onsubmit="return ADUniverseUI.requestPortalOtp(event, this, 'adCustOtpLoginScreen')">
					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adCustOtpLoginIdent"><?php esc_html_e( 'Mobile Number or Registered Email *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-envelope" aria-hidden="true"></i>
							<input type="text" id="adCustOtpLoginIdent" name="identifier" placeholder="<?php esc_attr_e( 'e.g. 9876543210 or email', 'ad-universe-core' ); ?>" required>
						</div>
					</div>
					<input type="hidden" name="company_code" value="<?php echo esc_attr( $comp_code ); ?>">
					<button type="submit" class="ad-cust-primary-btn">
						<span><?php esc_html_e( 'Send 6-Digit Login OTP', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
					</button>
				</form>
				<form class="ad-cust-form-stack" style="margin-top:16px;" onsubmit="return ADUniverseUI.submitPortalOtp(event, this, 'adCustOtpLoginScreen')">
					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adCustOtpLoginVal"><?php esc_html_e( '6-Digit Login OTP *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
							<input type="text" id="adCustOtpLoginVal" name="otp" maxlength="6" inputmode="numeric" placeholder="<?php esc_attr_e( 'Enter 6-digit OTP', 'ad-universe-core' ); ?>" required>
						</div>
					</div>
					<button type="submit" class="ad-cust-primary-btn" data-otp-submit-btn>
						<span><?php esc_html_e( 'Verify OTP & Sign In', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-check" aria-hidden="true"></i>
					</button>
				</form>
				<div class="ad-cust-auth-links">
					<button type="button" class="ad-cust-link-btn" onclick="ADUniverseUI.toggleCustomerOtpLogin(false)">&larr; <?php esc_html_e( 'Back to Password Sign In', 'ad-universe-core' ); ?></button>
				</div>
			</section>

			<!-- 3. Forgot Password + 6-Digit OTP Verification Screen -->
			<section class="ad-cust-auth-body" id="adCustForgotScreen" hidden>
				<div class="ad-cust-auth-head">
					<?php if ( '' !== $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-cust-logo-img ad-cust-logo-ink" width="40" height="29" alt="AD Universe">
					<?php endif; ?>
					<div>
						<h2 style="margin:0;"><?php esc_html_e( 'Reset Password via OTP', 'ad-universe-core' ); ?></h2>
						<p><?php esc_html_e( 'Verify the 6-digit code sent to your registered email or mobile alert.', 'ad-universe-core' ); ?></p>
					</div>
				</div>

				<form id="adCustForgotReqForm" class="ad-cust-form-stack" onsubmit="return ADUniverseUI.sendCustomerForgotOtp(event, this)">
					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adCustForgotIdent"><?php esc_html_e( 'Registered Mobile Number or Email *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-mobile-screen" aria-hidden="true"></i>
							<input type="text" id="adCustForgotIdent" name="identifier" placeholder="<?php esc_attr_e( 'e.g. 9876543210 or email', 'ad-universe-core' ); ?>" required>
						</div>
					</div>
					<input type="hidden" name="company_code" id="adCustForgotCompCode" value="<?php echo esc_attr( $comp_code ); ?>">
					<button type="submit" class="ad-cust-primary-btn">
						<span><?php esc_html_e( 'Send 6-Digit Reset OTP', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
					</button>
				</form>

				<form id="adCustForgotResetForm" class="ad-cust-form-stack" style="margin-top:16px;" onsubmit="return ADUniverseUI.submitCustomerForgotReset(event, this)">
					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adCustForgotOtpVal"><?php esc_html_e( '6-Digit OTP *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
							<input type="text" id="adCustForgotOtpVal" name="otp" maxlength="6" inputmode="numeric" placeholder="<?php esc_attr_e( 'Enter 6-digit OTP', 'ad-universe-core' ); ?>" required>
						</div>
					</div>
					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adCustForgotNewPass"><?php esc_html_e( 'New Password (Min 6 Chars) *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-lock" aria-hidden="true"></i>
							<input type="password" id="adCustForgotNewPass" name="new_password" minlength="6" placeholder="<?php esc_attr_e( 'Create new easy password', 'ad-universe-core' ); ?>" required autocomplete="new-password">
						</div>
					</div>
					<div class="ad-cust-input-group">
						<label class="ad-cust-field-lbl" for="adCustForgotNewPass2"><?php esc_html_e( 'Confirm New Password *', 'ad-universe-core' ); ?></label>
						<div class="ad-cust-pill-input">
							<i class="fa-solid fa-lock" aria-hidden="true"></i>
							<input type="password" id="adCustForgotNewPass2" name="confirm_password" minlength="6" placeholder="<?php esc_attr_e( 'Re-enter new password', 'ad-universe-core' ); ?>" required autocomplete="new-password">
						</div>
					</div>
					<button type="submit" class="ad-cust-primary-btn">
						<span><?php esc_html_e( 'Verify OTP & Update Password', 'ad-universe-core' ); ?></span>
						<i class="fa-solid fa-check" aria-hidden="true"></i>
					</button>
				</form>

				<div class="ad-cust-auth-links">
					<button type="button" class="ad-cust-link-btn" onclick="ADUniverseUI.toggleCustomerForgot(false)">&larr; <?php esc_html_e( 'Back to Sign In', 'ad-universe-core' ); ?></button>
				</div>
			</section>
		</div>
		<script>
		(function(){
			try {
				if (sessionStorage.getItem('ad_cust_splash_seen') === '1') {
					var sp = document.getElementById('adCustSplashScreen');
					if (sp) sp.hidden = true;
				}
			} catch (e) {}
		})();
		</script>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render logged-in Vigor-Inspired Customer Mobile PWA App.
	 *
	 * @param array<string,mixed> $ctx Prepared customer workspace context.
	 */
	public static function render_app( array $ctx ): string {
		$user           = $ctx['user'];
		$ajax_url       = (string) $ctx['ajax_url'];
		$nonce          = (string) $ctx['nonce'];
		$complaints     = is_array( $ctx['complaints'] ?? null ) ? $ctx['complaints'] : array();
		$cust_addrs     = is_array( $ctx['cust_addrs'] ?? null ) ? $ctx['cust_addrs'] : array();
		$my_cust_row    = is_array( $ctx['my_cust_row'] ?? null ) ? $ctx['my_cust_row'] : array();
		$my_apps        = is_array( $ctx['my_apps'] ?? null ) ? $ctx['my_apps'] : array();
		$amcs           = is_array( $ctx['amcs'] ?? null ) ? $ctx['amcs'] : array();
		$invoices       = array_values( array_filter( (array) ( $ctx['invoices'] ?? array() ), static fn( $iv ) => empty( $iv['is_held'] ) ) );
		$inventory      = is_array( $ctx['inventory'] ?? null ) ? $ctx['inventory'] : array();
		$cust_notifs    = is_array( $ctx['cust_notifs'] ?? null ) ? $ctx['cust_notifs'] : array();
		$issue_opts     = is_array( $ctx['issue_opts'] ?? null ) ? $ctx['issue_opts'] : array();
		$cat_opts       = is_array( $ctx['cat_opts'] ?? null ) ? $ctx['cat_opts'] : array();
		$brand_opts     = is_array( $ctx['brand_opts'] ?? null ) ? $ctx['brand_opts'] : array();
		$promo_banners  = is_array( $ctx['promo_banners'] ?? null ) ? $ctx['promo_banners'] : array();
		$company_public = is_array( $ctx['company_public'] ?? null ) ? $ctx['company_public'] : array();

		$company_name   = (string) ( $company_public['name'] ?? 'AD Universe' );
		$company_upi    = (string) ( $company_public['upiId'] ?? 'aduniverse@icici' );
		$company_phone  = (string) ( $company_public['phone'] ?? '' );
		$company_wa     = preg_replace( '/\D+/', '', (string) ( $company_public['whatsapp'] ?? $company_phone ) );
		$company_rzp    = (string) ( $company_public['razorpayUrl'] ?? '' );
		$company_grev   = (string) ( $company_public['googleReviewUrl'] ?? '' );
		$cust_name      = trim( (string) ( $my_cust_row['full_name'] ?? $user->display_name ?? $user->user_login ) ) ?: 'Customer';
		$first_name     = explode( ' ', $cust_name )[0];
		$cust_mobile    = trim( (string) ( $my_cust_row['mobile'] ?? '' ) );
		$cust_email     = trim( (string) ( $my_cust_row['email'] ?? $user->user_email ?? '' ) );
		$cust_code      = trim( (string) ( $my_cust_row['customer_code'] ?? '' ) );
		$cust_initials  = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $cust_name ) ?: 'CU', 0, 2 ) );

		$open_complaints      = array_values( array_filter( $complaints, static fn( $c ) => ! in_array( (string) ( $c['status'] ?? '' ), array( 'Completed', 'Closed', 'Cancelled', 'OTP Verified' ), true ) ) );
		$open_comp            = count( $open_complaints );
		$latest_open_ticket   = $open_complaints[0] ?? null;
		$pending_review_row   = null;
		foreach ( $complaints as $c_rev_chk ) {
			if ( ! empty( $c_rev_chk['review_required'] ) ) {
				$pending_review_row = $c_rev_chk;
				break;
			}
		}
		$unread_n             = count( array_filter( $cust_notifs, static fn( $n ) => empty( $n['is_read'] ) ) );
		$unpaid_invoices      = array();
		$total_due_amt        = 0.0;
		foreach ( $invoices as $iv ) {
			$iv_due = max( 0.0, round( (float) ( $iv['grand_total'] ?? 0 ) - (float) ( $iv['paid_amount'] ?? 0 ), 2 ) );
			if ( 'Paid' !== (string) ( $iv['payment_status'] ?? '' ) && $iv_due > 0.01 ) {
				$total_due_amt    += $iv_due;
				$iv['_due_calc']   = $iv_due;
				$unpaid_invoices[] = $iv;
			}
		}
		$total_due_amt    = round( $total_due_amt, 2 );
		$unpaid_n         = count( $unpaid_invoices );
		$first_unpaid_inv = $unpaid_invoices[0] ?? null;

		// Determine active AMC or Warranty status for Home hero card
		$active_amc   = $amcs[0] ?? null;
		$today_ymd    = gmdate( 'Y-m-d' );
		$warranty_app = null;
		foreach ( $my_apps as $ap ) {
			if ( ! empty( $ap['warranty_until'] ) && (string) $ap['warranty_until'] >= $today_ymd ) {
				$warranty_app = $ap;
				break;
			}
		}

		$logo_url     = function_exists( 'ad_universe_asset_url' ) ? ad_universe_asset_url( 'img/company-logo.png' ) : '';
		$home_img     = function_exists( 'get_template_directory_uri' ) ? trailingslashit( get_template_directory_uri() ) . 'assets/img/pwa/customer-home-care-banner.webp' : '';
		$splash_img   = function_exists( 'get_template_directory_uri' ) ? trailingslashit( get_template_directory_uri() ) . 'assets/img/pwa/customer-splash-care.webp' : '';
		$app_cid      = (int) ( $my_cust_row['company_id'] ?? ( class_exists( 'AD_Universe_Security' ) ? AD_Universe_Security::get_company_id() : 1 ) );
		$app_exit_url = self::get_app_url( null, $app_cid );

		$my_addr_map = array();
		foreach ( $cust_addrs as $ca_row ) {
			$my_addr_map[ (int) ( $ca_row['id'] ?? 0 ) ] = trim( (string) ( $ca_row['label'] ?? 'Home' ) . ( ! empty( $ca_row['area'] ) ? ' · ' . $ca_row['area'] : '' ) );
		}

		ob_start();
		?>
		<script>(function(){var stored;try{stored=localStorage.getItem('ad_theme');}catch(e){}document.documentElement.dataset.theme=stored==='dark'?'dark':'light';})();</script>
		<div class="ad-portal-shell ad-cust-pwa-shell" id="adCustPwaShell" data-ajax="<?php echo esc_url( $ajax_url ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-portal-role="customer">
			<script>
			window.AD_CUSTOMER_ROW = <?php echo wp_json_encode( array( 'id' => (int) ( $my_cust_row['id'] ?? 0 ), 'name' => $cust_name, 'mobile' => $cust_mobile, 'email' => $cust_email, 'code' => $cust_code ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_CUSTOMER_ADDRESSES = <?php echo wp_json_encode( array_map( static fn( $ad ) => array( 'id' => (int) $ad['id'], 'customerId' => (int) $ad['customer_id'], 'label' => (string) ( $ad['label'] ?? 'Home' ), 'addressLine' => (string) ( $ad['address_line'] ?? '' ), 'country' => (string) ( $ad['country'] ?? 'India' ), 'stateName' => (string) ( $ad['state_name'] ?? 'Gujarat' ), 'city' => (string) ( $ad['city'] ?? 'Vadodara' ), 'area' => (string) ( $ad['area'] ?? '' ), 'pincode' => (string) ( $ad['pincode'] ?? '' ), 'lat' => isset( $ad['lat'] ) && is_numeric( $ad['lat'] ) ? (float) $ad['lat'] : null, 'lng' => isset( $ad['lng'] ) && is_numeric( $ad['lng'] ) ? (float) $ad['lng'] : null, 'isDefault' => ! empty( $ad['is_default'] ) ), $cust_addrs ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_CUSTOMER_COMPLAINTS = <?php echo wp_json_encode( array_map( static fn( array $cp ): array => array( 'id' => (int) ( $cp['id'] ?? 0 ), 'applianceId' => (int) ( $cp['appliance_id'] ?? 0 ), 'ticket' => AD_Universe_Portal_UI::format_short_ticket( (string) ( $cp['ticket_no'] ?? '' ) ), 'category' => (string) ( $cp['dispatch_category'] ?? $cp['problem_category'] ?? 'Service' ), 'issue' => AD_Universe_Portal_UI::clean_issue_text( (string) ( $cp['problem_category'] ?? 'Service' ) ), 'status' => (string) ( $cp['status'] ?? 'New' ), 'date' => substr( (string) ( $cp['created_at'] ?? '' ), 0, 10 ) ), $complaints ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_APPLIANCE_INDEX = <?php echo wp_json_encode( array_map( static fn( $a ) => array( 'id' => (int) $a['id'], 'customerId' => (int) $a['customer_id'], 'addressId' => (int) ( $a['address_id'] ?? 0 ), 'addressLabel' => $my_addr_map[ (int) ( $a['address_id'] ?? 0 ) ] ?? '', 'category' => (string) ( $a['category'] ?? 'RO Purifier' ), 'brand' => (string) ( $a['brand'] ?? '' ), 'modelName' => (string) ( $a['model_name'] ?? '' ), 'label' => trim( $a['brand'] . ' ' . $a['model_name'] ), 'serial' => (string) ( $a['serial_number'] ?? '' ), 'purchaseDate' => (string) ( $a['purchase_date'] ?? '' ), 'warrantyUntil' => (string) ( $a['warranty_until'] ?? '' ), 'photoUrl' => (string) ( $a['photo_url'] ?? '' ), 'inventoryId' => (int) ( $a['inventory_id'] ?? 0 ), 'isActive' => ! isset( $a['is_active'] ) || ! empty( $a['is_active'] ) ), $my_apps ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_WORLD_LOCATIONS_URL = <?php echo wp_json_encode( AD_UNIVERSE_CORE_URL . 'assets/data/world-locations.json' ); ?>;
			window.AD_PORTAL_COMPANY = <?php echo wp_json_encode( array( 'name' => $company_name, 'upiId' => $company_upi, 'razorpayUrl' => $company_rzp, 'phone' => $company_phone, 'whatsapp' => $company_wa, 'googleReviewUrl' => $company_grev ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_CUSTOMER_BILLS_DUE = <?php echo wp_json_encode( array_map( static fn( $u ) => array( 'id' => (int) ( $u['id'] ?? 0 ), 'invoiceNo' => (string) ( $u['invoice_no'] ?? '' ), 'due' => (float) ( $u['_due_calc'] ?? 0 ) ), $unpaid_invoices ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_CUST_PROMO_BANNERS = <?php echo wp_json_encode( $promo_banners, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
			window.AD_CUST_PENDING_REVIEW_ID = <?php echo (int) ( $pending_review_row['id'] ?? 0 ); ?>;
			</script>

			<div class="ad-cust-pwa-frame" id="adCustPwaFrame">
				<!-- Sticky Mobile PWA Header (Transparent Website Logo PNG — Zero Background Box) -->
				<header class="ad-cust-topbar" role="banner">
					<div class="ad-cust-topbar-left">
						<?php if ( '' !== $logo_url ) : ?>
							<img src="<?php echo esc_url( $logo_url ); ?>" class="ad-cust-logo-img ad-cust-logo-ink" width="32" height="23" alt="AD Universe Logo">
						<?php endif; ?>
						<div class="ad-cust-brand-text">
							<strong><?php echo esc_html( $company_name ); ?></strong>
							<small>AD Care · <?php echo esc_html( $first_name ); ?></small>
						</div>
					</div>
					<div class="ad-cust-topbar-right">
						<?php if ( function_exists( 'ad_universe_render_utility_controls' ) ) echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<button type="button" class="ad-cust-icon-btn ad-cust-bell-btn" id="adCustNotifBellBtn" onclick="ADERP.openCustPwaTab('notifications', null, this)" aria-label="<?php esc_attr_e( 'Notifications', 'ad-universe-core' ); ?>">
							<i class="fa-solid fa-bell" aria-hidden="true"></i>
							<?php if ( $unread_n > 0 ) : ?>
								<span class="ad-cust-bell-badge" id="adCustNotifCount"><?php echo (int) $unread_n; ?></span>
							<?php endif; ?>
						</button>
						<button type="button" class="ad-cust-icon-btn ad-cust-profile-pill-btn" id="adCustProfileTopBtn" onclick="ADERP.openCustPwaTab('profile', null, this)" title="<?php esc_attr_e( 'My Profile', 'ad-universe-core' ); ?>" aria-label="<?php esc_attr_e( 'My Profile', 'ad-universe-core' ); ?>">
							<span><?php echo esc_html( $cust_initials ); ?></span>
						</button>
						<a href="<?php echo esc_url( wp_logout_url( $app_exit_url ) ); ?>" class="ad-cust-icon-btn" title="<?php esc_attr_e( 'Sign out', 'ad-universe-core' ); ?>" aria-label="<?php esc_attr_e( 'Sign out', 'ad-universe-core' ); ?>">
							<i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
						</a>
					</div>
				</header>

				<main class="ad-cust-pwa-content">
					<div id="adErpToast" class="ad-booking-feedback" role="status" style="display:none;margin-bottom:12px;"></div>

					<!-- ── SCREEN 1: ACTIONABLE HOME DASHBOARD ───────────────────────────── -->
					<section class="ad-cust-screen active" id="adCustScreenHome" data-cust-screen="home">
						<div class="ad-cust-greet-row">
							<div>
								<p class="ad-cust-eyebrow"><?php esc_html_e( 'Home Care Overview', 'ad-universe-core' ); ?></p>
								<h1 class="ad-cust-greet-title"><span><?php esc_html_e( 'Hi,', 'ad-universe-core' ); ?></span> <?php echo esc_html( $first_name ); ?></h1>
							</div>
							<button type="button" class="ad-cust-cta-pill" id="adCustQuickBookBtn" onclick="ADERP.openCustPwaTab('book', 'complaint')">
								<i class="fa-solid fa-plus" aria-hidden="true"></i>
								<span><?php esc_html_e( 'Book Service', 'ad-universe-core' ); ?></span>
							</button>
						</div>

						<?php if ( $pending_review_row ) : ?>
							<div class="ad-cust-review-nudge" id="adCustPendingReviewNudge">
								<div>
									<strong><i class="fa-solid fa-star" aria-hidden="true"></i> <?php esc_html_e( 'Rate Your Recent Service Visit', 'ad-universe-core' ); ?></strong>
									<small><?php echo esc_html( AD_Universe_Portal_UI::format_short_ticket( (string) ( $pending_review_row['ticket_no'] ?? '' ) ) . ' · ' . AD_Universe_Portal_UI::clean_issue_text( (string) ( $pending_review_row['problem_category'] ?? '' ) ) ); ?></small>
								</div>
								<button type="button" class="ad-cust-chip-btn is-primary" onclick="ADERP.openComplaintDetail(<?php echo (int) $pending_review_row['id']; ?>)"><?php esc_html_e( 'Rate Tech', 'ad-universe-core' ); ?></button>
							</div>
						<?php endif; ?>

						<!-- Dynamic Master-Admin Controlled Promotional Banner / Offer Carousel -->
						<?php if ( ! empty( $promo_banners ) ) : ?>
							<div class="ad-cust-promo-carousel" id="adCustPromoCarousel" aria-label="<?php esc_attr_e( 'Featured Offers', 'ad-universe-core' ); ?>">
								<div class="ad-cust-promo-track" id="adCustPromoTrack">
									<?php foreach ( $promo_banners as $b_idx => $bn ) : ?>
										<?php
										$bn_acc = preg_replace( '/[^a-z]/', '', (string) ( $bn['accent'] ?? 'warm' ) ) ?: 'warm';
										$bn_tgt = preg_replace( '/[^a-z_]/', '', (string) ( $bn['cta_target'] ?? 'book' ) ) ?: 'book';
										?>
										<article class="ad-cust-promo-slide is-<?php echo esc_attr( $bn_acc ); ?> <?php echo 0 === $b_idx ? 'active' : ''; ?>" data-promo-index="<?php echo (int) $b_idx; ?>" <?php echo 0 === $b_idx ? '' : 'hidden'; ?>>
											<div class="ad-cust-promo-copy">
												<span class="ad-cust-promo-badge"><?php echo esc_html( (string) ( $bn['badge'] ?? 'OFFER' ) ); ?></span>
												<h3><?php echo esc_html( (string) ( $bn['title'] ?? '' ) ); ?></h3>
												<?php if ( ! empty( $bn['subtitle'] ) ) : ?>
													<p><?php echo esc_html( (string) $bn['subtitle'] ); ?></p>
												<?php endif; ?>
												<button type="button" class="ad-cust-promo-cta" onclick="ADERP.openCustPwaTab('<?php echo esc_js( $bn_tgt ); ?>')">
													<span><?php echo esc_html( (string) ( $bn['cta_label'] ?? 'Book Offer' ) ); ?></span>
													<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
												</button>
											</div>
											<?php if ( ! empty( $bn['image_url'] ) ) : ?>
												<div class="ad-cust-promo-img">
													<img src="<?php echo esc_url( (string) $bn['image_url'] ); ?>" alt="<?php echo esc_attr( (string) ( $bn['title'] ?? 'Offer' ) ); ?>">
												</div>
											<?php endif; ?>
										</article>
									<?php endforeach; ?>
								</div>
								<?php if ( count( $promo_banners ) > 1 ) : ?>
									<div class="ad-cust-promo-controls">
										<button type="button" class="ad-cust-promo-arrow" onclick="ADERP.stepPromoBanner(-1)" aria-label="<?php esc_attr_e( 'Previous Offer', 'ad-universe-core' ); ?>"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
										<div class="ad-cust-promo-dots" id="adCustPromoDots">
											<?php foreach ( $promo_banners as $b_idx => $bn ) : ?>
												<button type="button" class="ad-cust-promo-dot <?php echo 0 === $b_idx ? 'active' : ''; ?>" onclick="ADERP.goPromoBanner(<?php echo (int) $b_idx; ?>)" aria-label="Slide <?php echo (int) ( $b_idx + 1 ); ?>"></button>
											<?php endforeach; ?>
										</div>
										<button type="button" class="ad-cust-promo-arrow" onclick="ADERP.stepPromoBanner(1)" aria-label="<?php esc_attr_e( 'Next Offer', 'ad-universe-core' ); ?>"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
									</div>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<!-- Actionable Home Summary Grid: Active Service Tickets + Outstanding Due Bill -->
						<div class="ad-cust-dash-grid">
							<article class="ad-cust-card ad-cust-dash-card" id="adCustHomeTicketsCard">
								<div class="ad-cust-dash-card-head">
									<span class="ad-cust-dash-ico"><i class="fa-solid fa-ticket" aria-hidden="true"></i></span>
									<span class="ad-status-pill"><?php echo (int) $open_comp; ?> <?php esc_html_e( 'Open', 'ad-universe-core' ); ?></span>
								</div>
								<h3><?php esc_html_e( 'Active Service Tickets', 'ad-universe-core' ); ?></h3>
								<?php if ( ! empty( $open_complaints ) ) : ?>
									<div class="ad-cust-dash-ticket-list">
										<?php foreach ( array_slice( $open_complaints, 0, 2 ) as $ht_row ) : ?>
											<?php $ht_otp = trim( (string) ( $ht_row['completion_otp'] ?? '' ) ); ?>
											<button type="button" class="ad-cust-dash-ticket-link" onclick="ADERP.openComplaintDetail(<?php echo (int) $ht_row['id']; ?>)">
												<span>
													<strong><?php echo esc_html( AD_Universe_Portal_UI::format_short_ticket( (string) ( $ht_row['ticket_no'] ?? '' ) ) ); ?></strong>
													<small><?php echo esc_html( (string) ( $ht_row['status'] ?? 'Open' ) ); ?><?php echo '' !== $ht_otp ? ' · OTP: ' . esc_html( $ht_otp ) : ''; ?></small>
												</span>
												<i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
											</button>
										<?php endforeach; ?>
									</div>
								<?php else : ?>
									<p class="ad-cust-dash-sub"><?php esc_html_e( 'No open tickets right now.', 'ad-universe-core' ); ?></p>
								<?php endif; ?>
								<div class="ad-cust-dash-foot">
									<button type="button" class="ad-cust-chip-btn is-primary" onclick="ADERP.openCustPwaTab('tickets')"><?php esc_html_e( 'Track Tickets', 'ad-universe-core' ); ?></button>
								</div>
							</article>

							<article class="ad-cust-card ad-cust-dash-card <?php echo $total_due_amt > 0 ? 'has-due' : ''; ?>" id="adCustHomeDueBillCard">
								<div class="ad-cust-dash-card-head">
									<span class="ad-cust-dash-ico is-bill"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i></span>
									<span class="ad-status-pill <?php echo $total_due_amt > 0 ? '' : 'is-paid'; ?>"><?php echo $unpaid_n > 0 ? esc_html( $unpaid_n . ' Due' ) : esc_html__( 'All Settled', 'ad-universe-core' ); ?></span>
								</div>
								<h3><?php esc_html_e( 'Outstanding / Due Bill', 'ad-universe-core' ); ?></h3>
								<div class="ad-cust-due-amt">&#8377;<?php echo esc_html( number_format( $total_due_amt, 2 ) ); ?></div>
								<div class="ad-cust-dash-foot">
									<?php if ( $total_due_amt > 0 && $first_unpaid_inv ) : ?>
										<button type="button" class="ad-cust-chip-btn is-primary" id="adCustHomePayNowBtn" onclick="ADERP.payLatestDueBill()">
											<i class="fa-solid fa-qrcode" aria-hidden="true"></i> <?php esc_html_e( 'Pay Now', 'ad-universe-core' ); ?>
										</button>
									<?php endif; ?>
									<button type="button" class="ad-cust-chip-btn" onclick="ADERP.openCustPwaTab('bills')"><?php esc_html_e( 'All Bills', 'ad-universe-core' ); ?></button>
								</div>
							</article>
						</div>

						<!-- Vigor Hero Card: Active AMC / Warranty Protection -->
						<div class="ad-cust-hero-card">
							<?php if ( '' !== $home_img ) : ?>
								<div class="ad-cust-hero-art">
									<img src="<?php echo esc_url( $home_img ); ?>" alt="<?php esc_attr_e( 'Pure Water & Appliance Care', 'ad-universe-core' ); ?>">
								</div>
							<?php endif; ?>
							<div class="ad-cust-hero-body">
								<?php if ( $active_amc ) : ?>
									<span class="ad-cust-care-badge is-amc"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> <?php esc_html_e( 'Active AMC Plan', 'ad-universe-core' ); ?></span>
									<h2><?php echo esc_html( (string) ( $active_amc['plan_name'] ?? 'Complete Care AMC' ) ); ?></h2>
									<p>
										<span><?php echo esc_html( (string) ( $active_amc['frequency'] ?? 'Quarterly' ) ); ?></span> &middot;
										<span><?php esc_html_e( 'Valid until', 'ad-universe-core' ); ?></span> <?php echo esc_html( (string) ( $active_amc['end_date'] ?? '—' ) ); ?> &middot;
										<?php echo (int) ( $active_amc['completed_visits'] ?? 0 ); ?>/<?php echo (int) ( $active_amc['total_visits'] ?? 4 ); ?> <span><?php esc_html_e( 'Visits', 'ad-universe-core' ); ?></span>
									</p>
								<?php elseif ( $warranty_app ) : ?>
									<span class="ad-cust-care-badge is-war"><i class="fa-solid fa-certificate" aria-hidden="true"></i> <span><?php esc_html_e( 'Active Product Warranty', 'ad-universe-core' ); ?></span></span>
									<h2><?php echo esc_html( trim( (string) $warranty_app['brand'] . ' ' . (string) $warranty_app['model_name'] ) ); ?></h2>
									<p><span><?php esc_html_e( 'Warranty valid until', 'ad-universe-core' ); ?></span> <?php echo esc_html( (string) $warranty_app['warranty_until'] ); ?></p>
								<?php else : ?>
									<span class="ad-cust-care-badge"><i class="fa-solid fa-droplet" aria-hidden="true"></i> <?php esc_html_e( 'Doorstep Appliance Care', 'ad-universe-core' ); ?></span>
									<h2><?php esc_html_e( 'Keep Your Purifiers Running Pure', 'ad-universe-core' ); ?></h2>
									<p><?php esc_html_e( 'Schedule filter care or request urgent technician support in two taps.', 'ad-universe-core' ); ?></p>
								<?php endif; ?>
							</div>
						</div>

						<!-- Interactive Registered Appliances Slider (Click Card for Full Service History) -->
						<div class="ad-cust-sec-head">
							<h3><?php esc_html_e( 'My Appliances', 'ad-universe-core' ); ?></h3>
							<button type="button" class="ad-cust-text-action" onclick="ADERP.openCustPwaTab('book', 'appliance')">+ <?php esc_html_e( 'Add New', 'ad-universe-core' ); ?></button>
						</div>
						<div class="ad-cust-app-slider" id="adCustHomeAppSlider">
							<?php if ( empty( $my_apps ) ) : ?>
								<div class="ad-cust-empty-card">
									<?php if ( '' !== $splash_img ) : ?>
										<img src="<?php echo esc_url( $splash_img ); ?>" width="54" height="54" alt="">
									<?php endif; ?>
									<div>
										<strong><?php esc_html_e( 'No appliances registered yet', 'ad-universe-core' ); ?></strong>
										<p><?php esc_html_e( 'Add your RO purifier or appliance for faster 1-tap service.', 'ad-universe-core' ); ?></p>
									</div>
								</div>
							<?php else : ?>
								<?php foreach ( $my_apps as $ap ) : ?>
									<?php
									$ap_id   = (int) $ap['id'];
									$ap_act  = ! isset( $ap['is_active'] ) || ! empty( $ap['is_active'] );
									$ap_aid  = (int) ( $ap['address_id'] ?? 0 );
									$ap_albl = $my_addr_map[ $ap_aid ] ?? 'Primary Home';
									$war_dt  = (string) ( $ap['warranty_until'] ?? '' );
									$war_ok  = '' !== $war_dt && $war_dt >= $today_ymd;
									?>
									<article class="ad-cust-app-slide-card is-interactive <?php echo $ap_act ? '' : 'is-inactive'; ?>" data-appliance-id="<?php echo $ap_id; ?>" role="button" tabindex="0" onclick="ADERP.openApplianceHistory(<?php echo $ap_id; ?>)" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();ADERP.openApplianceHistory(<?php echo $ap_id; ?>);}">
										<div class="ad-cust-app-slide-top">
											<span class="ad-cust-app-ico"><i class="fa-solid fa-droplet" aria-hidden="true"></i></span>
											<span class="ad-cust-mini-badge <?php echo $war_ok ? 'good' : ''; ?>"><?php echo $war_ok ? esc_html__( 'Warranty Active', 'ad-universe-core' ) : esc_html__( 'Care Ready', 'ad-universe-core' ); ?></span>
										</div>
										<h4><?php echo esc_html( trim( $ap['brand'] . ' ' . $ap['model_name'] ) ); ?></h4>
										<p class="ad-cust-slide-meta"><span><?php echo esc_html( (string) $ap['category'] ); ?></span><?php if ( ! empty( $ap['serial_number'] ) ) : ?> · S/N <?php echo esc_html( (string) $ap['serial_number'] ); ?><?php endif; ?></p>
										<div class="ad-cust-slide-foot">
											<span class="ad-cust-addr-tag"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> <?php esc_html_e( 'History', 'ad-universe-core' ); ?></span>
											<button type="button" class="ad-cust-chip-btn" onclick="event.stopPropagation();ADERP.quickBookForAppliance(<?php echo (int) $ap_aid; ?>, <?php echo $ap_id; ?>)"><?php esc_html_e( 'Service', 'ad-universe-core' ); ?></button>
										</div>
										<small class="ad-cust-slide-addr"><?php echo esc_html( $ap_albl ); ?></small>
									</article>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>
					</section>

					<!-- ── SCREEN 2: BOOK COMPLAINT / REGISTER APPLIANCE ─────────────── -->
					<section class="ad-cust-screen" id="adCustScreenBook" data-cust-screen="book" hidden>
						<div class="ad-cust-seg-switch" role="tablist">
							<button type="button" class="active" id="adCustBookSubBtn" onclick="ADERP.openCrmMode('ticket', this)"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> <?php esc_html_e( 'Book Complaint', 'ad-universe-core' ); ?></button>
							<button type="button" id="adCustAppSubBtn" onclick="ADERP.openCrmMode('appliance', this)"><i class="fa-solid fa-droplet" aria-hidden="true"></i> <?php esc_html_e( '+ Register Appliance', 'ad-universe-core' ); ?></button>
						</div>

						<!-- Book Complaint Step-by-Step Pane -->
						<div class="ad-cust-card ad-crm-pane" id="adCrmPaneTicket">
							<div class="ad-cust-card-head">
								<h3><?php esc_html_e( 'Book Complaint / Service Request', 'ad-universe-core' ); ?></h3>
								<p><?php esc_html_e( 'Choose your Saved Address, Appliance & Issue with optional photo.', 'ad-universe-core' ); ?></p>
							</div>
							<form class="ad-cust-form-stack" id="adCustBookComplaintForm" enctype="multipart/form-data" onsubmit="return ADERP.submitBookComplaintWithFiles(event, this)">
								<label class="universe-form-field"><span><?php esc_html_e( '1. Saved Service Address (with Map Pin) *', 'ad-universe-core' ); ?></span>
									<select name="address_id" id="adCustBookAddrSelect" class="clean-input" onchange="ADERP.onCustBookAddressChange(this.value)" required>
										<?php if ( empty( $cust_addrs ) ) : ?>
											<option value="0"><?php esc_html_e( 'Primary Address', 'ad-universe-core' ); ?></option>
										<?php else : ?>
											<?php foreach ( $cust_addrs as $cad ) : ?>
												<option value="<?php echo (int) $cad['id']; ?>" data-area="<?php echo esc_attr( (string) ( $cad['area'] ?? '' ) ); ?>" data-lat="<?php echo esc_attr( (string) ( $cad['lat'] ?? '' ) ); ?>" data-lng="<?php echo esc_attr( (string) ( $cad['lng'] ?? '' ) ); ?>" <?php selected( ! empty( $cad['is_default'] ), true ); ?>>
													<?php echo esc_html( trim( (string) ( $cad['label'] ?? 'Home' ) ) . ' — ' . trim( (string) ( $cad['address_line'] ?? '' ) . ', ' . (string) ( $cad['area'] ?? '' ) ) ); ?>
												</option>
											<?php endforeach; ?>
										<?php endif; ?>
									</select>
								</label>
								<div class="ad-cust-inline-pin-bar" id="adCustBookAddrPinBar">
									<span class="ad-cust-pin-lbl" id="adCustBookPinText"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?php esc_html_e( 'Pin synced with selected address', 'ad-universe-core' ); ?></span>
									<button type="button" class="ad-cust-chip-btn" onclick="ADERP.openCrmMode('cust_addresses')">+ <?php esc_html_e( 'Edit / Add Address', 'ad-universe-core' ); ?></button>
								</div>

								<label class="universe-form-field"><span><?php esc_html_e( '2. Registered Appliance (at Selected Address)', 'ad-universe-core' ); ?></span>
									<select name="appliance_id" id="adCustBookAppSelect" class="clean-input" onchange="ADERP.populateCustBookParentComplaints && ADERP.populateCustBookParentComplaints(this.value)">
										<option value="0"><?php esc_html_e( 'General Service / Select Appliance...', 'ad-universe-core' ); ?></option>
										<?php foreach ( $my_apps as $ap ) : ?>
											<?php if ( isset( $ap['is_active'] ) && empty( $ap['is_active'] ) ) continue; ?>
											<option value="<?php echo esc_attr( (string) $ap['id'] ); ?>" data-addr-id="<?php echo (int) ( $ap['address_id'] ?? 0 ); ?>"><?php echo esc_html( trim( $ap['brand'] . ' ' . $ap['model_name'] ) ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>

								<label class="universe-form-field"><span><?php esc_html_e( 'Link Previous / Original Complaint (Optional — Repeat Issue)', 'ad-universe-core' ); ?></span>
									<select name="parent_complaint_id" id="adCustBookParentCompSelect" class="clean-input">
										<option value="0"><?php esc_html_e( 'None (New Issue)', 'ad-universe-core' ); ?></option>
										<?php foreach ( $complaints as $pcp ) : ?>
											<option value="<?php echo (int) $pcp['id']; ?>" data-app-id="<?php echo (int) ( $pcp['appliance_id'] ?? 0 ); ?>"><?php echo esc_html( AD_Universe_Portal_UI::format_short_ticket( (string) ( $pcp['ticket_no'] ?? '' ) ) . ' · ' . AD_Universe_Portal_UI::clean_issue_text( (string) ( $pcp['problem_category'] ?? 'Service' ) ) . ' (' . substr( (string) ( $pcp['created_at'] ?? '' ), 0, 10 ) . ')' ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>

								<label class="universe-form-field"><span><?php esc_html_e( '3. Issue / Service Category *', 'ad-universe-core' ); ?></span>
									<select name="problem_category" id="adCustBookIssueSelect" class="clean-input" required>
										<?php foreach ( $issue_opts as $is ) : ?><option value="<?php echo esc_attr( $is ); ?>"><?php echo esc_html( $is ); ?></option><?php endforeach; ?>
										<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
									</select>
								</label>

								<div class="ad-cust-two-col">
									<label class="universe-form-field"><span><?php esc_html_e( 'Preferred Date', 'ad-universe-core' ); ?></span><input type="date" name="schedule_date" class="clean-input" value="<?php echo esc_attr( $today_ymd ); ?>"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Preferred Time', 'ad-universe-core' ); ?></span><input type="time" name="schedule_slot" class="clean-input"></label>
								</div>

								<label class="universe-form-field"><span><?php esc_html_e( '4. Optional Problem Photo', 'ad-universe-core' ); ?></span>
									<input type="file" name="problem_photo" class="clean-input" accept="image/png,image/jpeg,image/webp,image/gif" onchange="window.ADERP && ADERP.previewImageFile && ADERP.previewImageFile(this, 'adCustProbPhotoPreview')">
									<img id="adCustProbPhotoPreview" class="ad-upload-preview" alt="" hidden>
								</label>

								<label class="universe-form-field"><span><?php esc_html_e( 'Additional Notes (Optional)', 'ad-universe-core' ); ?></span><input type="text" name="problem_description" class="clean-input" placeholder="<?php esc_attr_e( 'Optional note (issue dropdown saved automatically)', 'ad-universe-core' ); ?>"></label>

								<button type="submit" class="ad-cust-primary-btn">
									<span><?php esc_html_e( 'Submit Service Ticket', 'ad-universe-core' ); ?></span>
									<i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
								</button>
							</form>
						</div>

						<!-- Register Appliance Pane -->
						<div class="ad-cust-card ad-crm-pane" id="adCrmPaneAppliance" hidden>
							<div class="ad-cust-card-head">
								<h3><?php esc_html_e( 'Register My Appliance', 'ad-universe-core' ); ?></h3>
								<p><?php esc_html_e( 'Link product brand, model, warranty date & installation address.', 'ad-universe-core' ); ?></p>
							</div>
							<form class="ad-cust-form-stack" id="adCustRegisterAppForm" enctype="multipart/form-data" onsubmit="return ADERP.submitRegisterAppliance(event, this)">
								<label class="universe-form-field"><span><?php esc_html_e( 'Installed at Saved Address *', 'ad-universe-core' ); ?></span>
									<select name="address_id" id="adCustAppAddrSelect" class="clean-input">
										<option value="0"><?php esc_html_e( 'Default Primary Address', 'ad-universe-core' ); ?></option>
										<?php foreach ( $cust_addrs as $cad ) : ?>
											<option value="<?php echo (int) $cad['id']; ?>" <?php selected( ! empty( $cad['is_default'] ), true ); ?>><?php echo esc_html( trim( (string) ( $cad['label'] ?? 'Home' ) ) . ' — ' . trim( (string) ( $cad['area'] ?? '' ) . ', ' . (string) ( $cad['city'] ?? '' ) ) ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
								<label class="universe-form-field"><span><?php esc_html_e( 'Pick Catalog Product (Optional)', 'ad-universe-core' ); ?></span>
									<select name="inventory_id" class="clean-input" onchange="ADERP.applyInventoryProductToForm(this)">
										<option value="0"><?php esc_html_e( 'Keep current / Manual Model...', 'ad-universe-core' ); ?></option>
										<?php foreach ( $inventory as $it ) : ?>
											<option value="<?php echo (int) $it['id']; ?>" data-cat="<?php echo esc_attr( (string) ( $it['category'] ?? 'RO Purifier' ) ); ?>" data-model="<?php echo esc_attr( (string) $it['name'] ); ?>"><?php echo esc_html( $it['name'] . ' [' . $it['category'] . ']' ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
								<div class="ad-cust-two-col">
									<label class="universe-form-field"><span><?php esc_html_e( 'Category', 'ad-universe-core' ); ?></span>
										<select name="category" class="clean-input">
											<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Brand *', 'ad-universe-core' ); ?></span>
										<select name="brand" class="clean-input" required>
											<?php foreach ( $brand_opts as $bo ) : ?><option value="<?php echo esc_attr( $bo ); ?>"><?php echo esc_html( $bo ); ?></option><?php endforeach; ?>
										</select>
									</label>
								</div>
								<label class="universe-form-field"><span><?php esc_html_e( 'Appliance Name / Model *', 'ad-universe-core' ); ?></span><input type="text" name="model_name" class="clean-input" placeholder="e.g. Brio Copper Alkaline RO" required></label>
								<div class="ad-cust-two-col">
									<label class="universe-form-field"><span><?php esc_html_e( 'Serial Number', 'ad-universe-core' ); ?></span><input type="text" name="serial_number" class="clean-input" placeholder="Optional S/N"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Purchase Date', 'ad-universe-core' ); ?></span><input type="date" name="purchase_date" class="clean-input"></label>
								</div>
								<label class="universe-form-field"><span><?php esc_html_e( 'Appliance Photo', 'ad-universe-core' ); ?></span>
									<input type="file" name="appliance_image" class="clean-input" accept="image/png,image/jpeg,image/webp,image/gif" onchange="window.ADERP && ADERP.previewImageFile && ADERP.previewImageFile(this, 'adCustAppImgPreview')">
									<img id="adCustAppImgPreview" class="ad-upload-preview" alt="" hidden>
								</label>
								<button type="submit" class="ad-cust-primary-btn">
									<span><?php esc_html_e( 'Register Appliance', 'ad-universe-core' ); ?></span>
									<i class="fa-solid fa-check" aria-hidden="true"></i>
								</button>
							</form>
						</div>
					</section>

					<!-- ── SCREEN 3A: DEDICATED COMPLAINTS LOG & FILTERS ────────────────── -->
					<section class="ad-cust-screen" id="adCustScreenComplaints" data-cust-screen="complaints" hidden>
						<div class="ad-cust-sec-head" style="margin-bottom:10px;">
							<h2 style="margin:0;font-size:18px;"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i> <?php esc_html_e( 'My Complaints', 'ad-universe-core' ); ?> (<?php echo (int) count( $complaints ); ?>)</h2>
							<button type="button" class="ad-cust-cta-pill" onclick="ADERP.openCustPwaTab('book', 'complaint')"><i class="fa-solid fa-plus" aria-hidden="true"></i> <?php esc_html_e( 'Book', 'ad-universe-core' ); ?></button>
						</div>
						<div class="ad-cust-seg-switch" id="adCustComplaintsFilterBar" role="tablist">
							<button type="button" class="active" data-comp-filter="all" onclick="ADERP.filterCustComplaints('all', this)"><?php esc_html_e( 'All', 'ad-universe-core' ); ?> (<?php echo (int) count( $complaints ); ?>)</button>
							<button type="button" data-comp-filter="open" onclick="ADERP.filterCustComplaints('open', this)"><?php esc_html_e( 'Open', 'ad-universe-core' ); ?> (<?php echo (int) $open_comp; ?>)</button>
							<button type="button" data-comp-filter="closed" onclick="ADERP.filterCustComplaints('closed', this)"><?php esc_html_e( 'Closed', 'ad-universe-core' ); ?> (<?php echo (int) max( 0, count( $complaints ) - $open_comp ); ?>)</button>
						</div>
						<div class="ad-cust-cards-list" id="adCustComplaintsCards">
							<?php if ( empty( $complaints ) ) : ?>
								<div class="ad-cust-card" style="text-align:center;">
									<p class="ad-cust-muted"><?php esc_html_e( 'No complaints logged yet.', 'ad-universe-core' ); ?></p>
									<button type="button" class="ad-cust-primary-btn" onclick="ADERP.openCustPwaTab('book', 'complaint')"><?php esc_html_e( 'Book First Service Request', 'ad-universe-core' ); ?></button>
								</div>
							<?php else : ?>
								<?php foreach ( $complaints as $cp ) : ?>
									<?php
									$st_raw    = (string) ( $cp['status'] ?? 'New' );
									$is_closed = in_array( $st_raw, array( 'Completed', 'Closed', 'Cancelled', 'OTP Verified' ), true );
									$tech_nm   = trim( (string) ( $cp['assigned_tech_name'] ?? '' ) );
									$area_nm   = trim( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? 'Vadodara' ) );
									$rev_data  = $cp['customer_review'] ?? null;
									$rev_req   = ! empty( $cp['review_required'] );
									?>
									<article class="ad-cust-card ad-cust-comp-card" data-cust-comp-id="<?php echo (int) $cp['id']; ?>" data-comp-bucket="<?php echo $is_closed ? 'closed' : 'open'; ?>">
										<div class="ad-cust-ticket-top">
											<div>
												<button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><strong><?php echo esc_html( AD_Universe_Portal_UI::format_short_ticket( (string) $cp['ticket_no'] ) ); ?></strong></button>
												<small style="display:block;color:var(--ad-muted);"><?php echo esc_html( substr( (string) ( $cp['created_at'] ?? '' ), 0, 10 ) . ' · ' . $area_nm ); ?></small>
											</div>
											<span class="ad-status-pill"><?php echo esc_html( $st_raw ); ?></span>
										</div>
										<h4 style="margin:8px 0 4px;font-size:14px;"><?php echo esc_html( AD_Universe_Portal_UI::clean_issue_text( (string) ( $cp['problem_category'] ?? '' ) ) ); ?></h4>
										<?php if ( ! empty( $cp['problem_description'] ) ) : ?>
											<p class="ad-cust-muted" style="font-size:12.5px;margin:2px 0 6px;"><?php echo esc_html( (string) $cp['problem_description'] ); ?></p>
										<?php endif; ?>
										<?php if ( '' !== $tech_nm ) : ?>
											<p class="ad-cust-tech-line"><i class="fa-solid fa-user-check" aria-hidden="true"></i> <?php esc_html_e( 'Technician:', 'ad-universe-core' ); ?> <strong><?php echo esc_html( $tech_nm ); ?></strong></p>
										<?php endif; ?>
										<div class="ad-cust-ticket-foot">
											<?php if ( $rev_req ) : ?>
												<span class="ad-cust-rate-pill"><i class="fa-solid fa-star" aria-hidden="true"></i> <?php esc_html_e( 'Rating Pending', 'ad-universe-core' ); ?></span>
											<?php elseif ( is_array( $rev_data ) && ! empty( $rev_data['rating'] ) ) : ?>
												<span class="ad-cust-rate-pill is-done"><i class="fa-solid fa-star" aria-hidden="true"></i> <?php echo (int) $rev_data['rating']; ?>/5</span>
											<?php else : ?>
												<span class="ad-cust-muted" style="font-size:12px;"><?php esc_html_e( 'Live complaint log', 'ad-universe-core' ); ?></span>
											<?php endif; ?>
											<button type="button" class="ad-cust-chip-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><?php esc_html_e( 'Details', 'ad-universe-core' ); ?></button>
										</div>
									</article>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>
					</section>

					<!-- ── SCREEN 3B: DEDICATED SERVICE TICKETS & LIVE OTP TRACKER ───────── -->
					<section class="ad-cust-screen" id="adCustScreenTickets" data-cust-screen="tickets" hidden>
						<div class="ad-cust-sec-head" style="margin-bottom:10px;">
							<h2 style="margin:0;font-size:18px;"><i class="fa-solid fa-ticket" aria-hidden="true"></i> <?php esc_html_e( 'Service Tickets & OTP Progress', 'ad-universe-core' ); ?> (<?php echo (int) count( $complaints ); ?>)</h2>
						</div>
						<div class="ad-cust-cards-list" id="adCustTicketsCards">
							<?php if ( empty( $complaints ) ) : ?>
								<div class="ad-cust-card" style="text-align:center;">
									<p class="ad-cust-muted"><?php esc_html_e( 'No active service tickets found.', 'ad-universe-core' ); ?></p>
									<button type="button" class="ad-cust-primary-btn" onclick="ADERP.openCustPwaTab('book', 'complaint')"><?php esc_html_e( 'Book First Service Request', 'ad-universe-core' ); ?></button>
								</div>
							<?php else : ?>
								<?php foreach ( $complaints as $cp ) : ?>
									<?php
									$st_raw   = (string) ( $cp['status'] ?? 'New' );
									$step_idx = match ( $st_raw ) {
										'Completed', 'Closed', 'OTP Verified' => 4,
										'Work Completed', 'In Repair', 'Arrived', 'On the Way', 'En Route' => 3,
										'Assigned', 'Accepted' => 2,
										default => 1,
									};
									$tech_nm  = trim( (string) ( $cp['assigned_tech_name'] ?? '' ) );
									$otp_code = trim( (string) ( $cp['completion_otp'] ?? '' ) );
									$area_nm  = trim( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? 'Vadodara' ) );
									$rev_req  = ! empty( $cp['review_required'] );
									?>
									<article class="ad-cust-card ad-cust-ticket-card" data-cust-ticket-id="<?php echo (int) $cp['id']; ?>">
										<div class="ad-cust-ticket-top">
											<div>
												<button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><strong><?php echo esc_html( AD_Universe_Portal_UI::format_short_ticket( (string) $cp['ticket_no'] ) ); ?></strong></button>
												<small style="display:block;color:var(--ad-muted);"><?php echo esc_html( substr( (string) ( $cp['created_at'] ?? '' ), 0, 10 ) . ' · ' . $area_nm ); ?></small>
											</div>
											<span class="ad-status-pill"><?php echo esc_html( $st_raw ); ?></span>
										</div>
										<h4 style="margin:8px 0 4px;font-size:14px;"><?php echo esc_html( AD_Universe_Portal_UI::clean_issue_text( (string) ( $cp['problem_category'] ?? '' ) ) ); ?></h4>
										<?php if ( '' !== $tech_nm ) : ?>
											<p class="ad-cust-tech-line"><i class="fa-solid fa-user-check" aria-hidden="true"></i> <?php esc_html_e( 'Assigned Specialist:', 'ad-universe-core' ); ?> <strong><?php echo esc_html( $tech_nm ); ?></strong></p>
										<?php endif; ?>

										<!-- Live 4-Step Progress Tracker -->
										<div class="ad-cust-live-steps" aria-label="<?php esc_attr_e( 'Service Status Progress', 'ad-universe-core' ); ?>">
											<span class="<?php echo $step_idx >= 1 ? 'done' : ''; ?>"><?php esc_html_e( 'Booked', 'ad-universe-core' ); ?></span>
											<span class="<?php echo $step_idx >= 2 ? 'done' : ''; ?>"><?php esc_html_e( 'Assigned', 'ad-universe-core' ); ?></span>
											<span class="<?php echo $step_idx >= 3 ? 'done' : ''; ?>"><?php esc_html_e( 'Visit / Repair', 'ad-universe-core' ); ?></span>
											<span class="<?php echo $step_idx >= 4 ? 'done' : ''; ?>"><?php esc_html_e( 'Done', 'ad-universe-core' ); ?></span>
										</div>

										<div class="ad-cust-ticket-foot">
											<?php if ( '' !== $otp_code ) : ?>
												<span class="ad-cust-otp-chip"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> <?php esc_html_e( 'Completion OTP:', 'ad-universe-core' ); ?> <strong><?php echo esc_html( $otp_code ); ?></strong></span>
											<?php elseif ( $rev_req ) : ?>
												<span class="ad-cust-rate-pill"><i class="fa-solid fa-star" aria-hidden="true"></i> <?php esc_html_e( 'Rate Tech', 'ad-universe-core' ); ?></span>
											<?php else : ?>
												<span class="ad-cust-muted" style="font-size:12px;"><?php esc_html_e( 'Live updates active', 'ad-universe-core' ); ?></span>
											<?php endif; ?>
											<button type="button" class="ad-cust-chip-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><?php esc_html_e( 'Details', 'ad-universe-core' ); ?></button>
										</div>
									</article>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>

						<!-- Compact Printable/Filterable Sync Table (Retains #adJobsQueueTable selector compatibility) -->
						<details class="ad-cust-card" style="margin-top:12px;">
							<summary style="cursor:pointer;font-weight:700;font-size:13px;"><?php esc_html_e( 'Compact Table View & OTP List', 'ad-universe-core' ); ?></summary>
							<div class="ad-table-scroll" style="margin-top:10px;">
								<table class="ad-erp-table is-compact" id="adJobsQueueTable">
									<thead><tr><th>Ticket</th><th>Area</th><th>Issue</th><th>Status</th><th>OTP</th></tr></thead>
									<tbody>
										<?php foreach ( $complaints as $cp ) : ?>
											<tr>
												<td><button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><strong><?php echo esc_html( AD_Universe_Portal_UI::format_short_ticket( (string) $cp['ticket_no'] ) ); ?></strong></button></td>
												<td><?php echo esc_html( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? '—' ) ); ?></td>
												<td><?php echo esc_html( AD_Universe_Portal_UI::clean_issue_text( (string) ( $cp['problem_category'] ?? '' ) ) ); ?></td>
												<td><span class="ad-status-pill"><?php echo esc_html( (string) $cp['status'] ); ?></span></td>
												<td><?php echo ! empty( $cp['completion_otp'] ) ? '<strong>' . esc_html( (string) $cp['completion_otp'] ) . '</strong>' : '—'; ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</details>
					</section>

					<!-- ── SCREEN 3C: DEDICATED PAY & BILLS SCREEN ───────────────────────── -->
					<section class="ad-cust-screen" id="adCustScreenBills" data-cust-screen="bills" hidden>
						<div class="ad-cust-sec-head" style="margin-bottom:10px;">
							<h2 style="margin:0;font-size:18px;"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> <?php esc_html_e( 'Pay & Bills', 'ad-universe-core' ); ?> (<?php echo (int) count( $invoices ); ?>)</h2>
							<?php if ( $total_due_amt > 0 ) : ?>
								<button type="button" class="ad-cust-chip-btn is-primary" onclick="ADERP.payLatestDueBill()"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> <?php esc_html_e( 'Pay Due Now', 'ad-universe-core' ); ?></button>
							<?php endif; ?>
						</div>
						<div class="ad-cust-card" style="margin-bottom:12px;">
							<div class="ad-cust-bill-summary">
								<div><span><?php esc_html_e( 'Outstanding Balance Due', 'ad-universe-core' ); ?></span><strong style="font-size:20px;color:var(--ad-cust-accent);">&#8377;<?php echo esc_html( number_format( $total_due_amt, 2 ) ); ?></strong></div>
								<span class="ad-status-pill <?php echo $total_due_amt > 0 ? '' : 'is-paid'; ?>"><?php echo $unpaid_n > 0 ? esc_html( $unpaid_n . ' Unpaid' ) : esc_html__( 'All Paid', 'ad-universe-core' ); ?></span>
							</div>
						</div>
						<div class="ad-cust-cards-list" id="adCustBillsCards">
							<?php if ( empty( $invoices ) ) : ?>
								<div class="ad-cust-card" style="text-align:center;">
									<p class="ad-cust-muted"><?php esc_html_e( 'No office-approved final invoices issued yet.', 'ad-universe-core' ); ?></p>
								</div>
							<?php else : ?>
								<?php foreach ( $invoices as $inv ) : ?>
									<?php
									$gt   = (float) ( $inv['grand_total'] ?? 0 );
									$pd   = (float) ( $inv['paid_amount'] ?? 0 );
									$due  = max( 0.0, round( $gt - $pd, 2 ) );
									$pst  = (string) ( $inv['payment_status'] ?? 'Unpaid' );
									$is_p = ( 'Paid' === $pst ) || $due <= 0.01;
									?>
									<article class="ad-cust-card ad-cust-bill-card" data-cust-invoice-id="<?php echo (int) $inv['id']; ?>">
										<div class="ad-cust-ticket-top">
											<div>
												<strong style="font-size:15px;"><?php echo esc_html( (string) $inv['invoice_no'] ); ?></strong>
												<small style="display:block;color:var(--ad-muted);"><?php echo esc_html( substr( (string) ( $inv['created_at'] ?? '' ), 0, 10 ) . ' · ' . strtoupper( (string) ( $inv['doc_type'] ?? 'GST INVOICE' ) ) ); ?></small>
											</div>
											<span class="ad-status-pill <?php echo $is_p ? 'is-paid' : ''; ?>" data-bill-status-pill="<?php echo (int) $inv['id']; ?>"><?php echo esc_html( $pst ); ?></span>
										</div>
										<div class="ad-cust-bill-nums">
											<div><span><?php esc_html_e( 'Total', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $gt, 2 ) ); ?></strong></div>
											<div><span><?php esc_html_e( 'Paid', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $pd, 2 ) ); ?></strong></div>
											<div><span><?php esc_html_e( 'Balance Due', 'ad-universe-core' ); ?></span><strong style="color:var(--ad-cust-accent);">&#8377;<?php echo esc_html( number_format( $due, 2 ) ); ?></strong></div>
										</div>
										<div class="ad-cust-ticket-foot">
											<button type="button" class="ad-cust-chip-btn" onclick="ADERP.printInvoice('<?php echo esc_js( (string) ( $inv['invoice_no'] ?? '' ) ); ?>','<?php echo esc_js( (string) ( $inv['grand_total'] ?? 0 ) ); ?>','<?php echo esc_js( (string) ( $inv['tax_amount'] ?? 0 ) ); ?>','<?php echo esc_js( $pst ); ?>','<?php echo esc_js( (string) ( $inv['print_format'] ?? 'standard' ) ); ?>',<?php echo ! empty( $inv['hide_header'] ) ? 'true' : 'false'; ?>)">
												<i class="fa-solid fa-print" aria-hidden="true"></i> <?php esc_html_e( 'Receipt / PDF', 'ad-universe-core' ); ?>
											</button>
											<?php if ( ! $is_p ) : ?>
												<button type="button" class="ad-cust-chip-btn is-primary" onclick="ADERP.openCustomerPaySheet(<?php echo (int) $inv['id']; ?>, '<?php echo esc_js( (string) $inv['invoice_no'] ); ?>', <?php echo esc_js( (string) $due ); ?>)">
													<i class="fa-solid fa-qrcode" aria-hidden="true"></i> <?php esc_html_e( 'Pay UPI QR / Razorpay', 'ad-universe-core' ); ?>
												</button>
											<?php endif; ?>
										</div>
									</article>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>
					</section>

					<!-- ── SCREEN 3D: DEDICATED NOTIFICATIONS & SERVICE REMINDERS ────────── -->
					<section class="ad-cust-screen" id="adCustScreenNotifications" data-cust-screen="notifications" hidden>
						<div class="ad-cust-sec-head" style="margin-bottom:10px;">
							<h2 style="margin:0;font-size:18px;"><i class="fa-solid fa-bell" aria-hidden="true"></i> <?php esc_html_e( 'Notifications & Reminders', 'ad-universe-core' ); ?></h2>
							<?php if ( ! empty( $cust_notifs ) ) : ?>
								<button type="button" class="ad-cust-chip-btn is-primary" onclick="ADERP.markCustomerNotifsRead()"><?php esc_html_e( 'Mark All Read', 'ad-universe-core' ); ?></button>
							<?php endif; ?>
						</div>
						<div class="ad-cust-card" id="adCustAppNotifBanner">
							<div class="ad-cust-sec-head" style="margin-bottom:8px;">
								<h3 style="margin:0;"><i class="fa-solid fa-bell" aria-hidden="true"></i> <?php esc_html_e( 'Upcoming Service Reminder & AMC Alerts', 'ad-universe-core' ); ?></h3>
								<span class="ad-status-pill"><?php echo esc_html( (string) count( $cust_notifs ) ); ?> <?php esc_html_e( 'Alerts', 'ad-universe-core' ); ?></span>
							</div>
							<?php if ( empty( $cust_notifs ) ) : ?>
								<p class="ad-cust-muted" style="margin:0;"><?php esc_html_e( 'You are all caught up. We will remind you before scheduled maintenance visits.', 'ad-universe-core' ); ?></p>
							<?php else : ?>
								<div class="ad-cust-notif-list" id="adCustNotifFeedList">
									<?php foreach ( $cust_notifs as $cn ) : ?>
										<div class="ad-cust-notif-item <?php echo empty( $cn['is_read'] ) ? 'is-unread' : ''; ?>">
											<strong><?php echo esc_html( (string) $cn['title'] ); ?></strong>
											<p><?php echo esc_html( (string) $cn['message'] ); ?></p>
											<small><?php echo esc_html( substr( (string) ( $cn['created_at'] ?? '' ), 0, 10 ) ); ?></small>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</section>

					<!-- ── SCREEN 3E: APPLIANCE SERVICE HISTORY VIEW ────────────────────── -->
					<section class="ad-cust-screen" id="adCustScreenApplianceHistory" data-cust-screen="appliance_history" hidden>
						<div class="ad-cust-sec-head" style="margin-bottom:10px;">
							<button type="button" class="ad-cust-chip-btn" onclick="ADERP.openCustPwaTab('home')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?php esc_html_e( 'Back', 'ad-universe-core' ); ?></button>
							<h2 style="margin:0;font-size:17px;"><?php esc_html_e( 'Appliance Service History', 'ad-universe-core' ); ?></h2>
						</div>
						<div id="adCustApplianceHistoryBody">
							<div class="ad-cust-card"><p class="ad-cust-muted"><?php esc_html_e( 'Select any appliance from Home to view service history and spare parts used.', 'ad-universe-core' ); ?></p></div>
						</div>
					</section>

					<!-- ── SCREEN 4: PROFILE, MULTIPLE ADDRESSES + PINS & SUPPORT TAB ──── -->
					<section class="ad-cust-screen" id="adCustScreenProfile" data-cust-screen="profile" hidden>
						<!-- Customer Details & Inline Edit -->
						<div class="ad-cust-card">
							<div class="ad-cust-profile-head">
								<span class="ad-cust-avatar"><?php echo esc_html( strtoupper( substr( $cust_name, 0, 2 ) ) ); ?></span>
								<div>
									<h3 style="margin:0;"><?php echo esc_html( $cust_name ); ?></h3>
									<small class="ad-cust-muted"><?php echo esc_html( $cust_mobile . ( $cust_code ? ' · ' . $cust_code : '' ) ); ?></small>
								</div>
							</div>
							<form class="ad-cust-form-stack" style="margin-top:12px;" onsubmit="return ADERP.submitCustomerProfileUpdate(event, this)">
								<label class="universe-form-field"><span><?php esc_html_e( 'Full Name *', 'ad-universe-core' ); ?></span><input type="text" name="full_name" class="clean-input" value="<?php echo esc_attr( $cust_name ); ?>" required></label>
								<label class="universe-form-field"><span><?php esc_html_e( 'Email Address', 'ad-universe-core' ); ?></span><input type="email" name="email" class="clean-input" value="<?php echo esc_attr( $cust_email ); ?>" placeholder="email@domain.com"></label>
								<button type="submit" class="ad-cust-primary-btn"><?php esc_html_e( 'Update Profile', 'ad-universe-core' ); ?></button>
							</form>
						</div>

						<!-- Saved Multiple Addresses + Map Pin Editor (Compatible ID: adCrmPaneCustAddresses) -->
						<div class="ad-cust-card" id="adCrmPaneCustAddresses" style="margin-top:12px;">
							<div class="ad-cust-card-head">
								<h3><?php esc_html_e( 'My Saved Addresses & Map Pins', 'ad-universe-core' ); ?></h3>
								<p><?php esc_html_e( 'Manage Home, Office & Branch locations with GPS map pins.', 'ad-universe-core' ); ?></p>
							</div>
							<div id="adCustPortalAddressesBox" style="margin-bottom:14px;"></div>
							<form class="ad-cust-form-stack" id="adCustAddressForm" data-ad-loc-group="cust_addr" onsubmit="return ADERP.submitCustomerAddress(event, this)">
								<input type="hidden" name="address_id" value="0">
								<label class="universe-form-field"><span><?php esc_html_e( 'Address Label *', 'ad-universe-core' ); ?></span>
									<select name="label" class="clean-input">
										<option value="Home">Home</option>
										<option value="Office">Office</option>
										<option value="Shop / Branch">Shop / Branch</option>
										<option value="Other">Other</option>
									</select>
								</label>
								<div class="ad-cust-two-col">
									<label class="universe-form-field"><span>Country *</span><select name="country" class="clean-input" data-ad-loc-role="country" data-ad-default="India"><option value="India">India</option></select></label>
									<label class="universe-form-field"><span>State *</span><select name="state_name" class="clean-input" data-ad-loc-role="state" data-ad-default="Gujarat"><option value="Gujarat">Gujarat</option></select></label>
								</div>
								<div class="ad-cust-two-col">
									<label class="universe-form-field"><span>City *</span><select name="city" class="clean-input" data-ad-loc-role="city" data-ad-default="Vadodara"><option value="Vadodara">Vadodara</option></select></label>
									<label class="universe-form-field"><span>Area / Zone *</span><select name="area" class="clean-input" data-ad-loc-role="area" data-ad-default="Alkapuri"><option value="Alkapuri">Alkapuri</option></select></label>
								</div>
								<label class="universe-form-field"><span><?php esc_html_e( 'Pincode', 'ad-universe-core' ); ?></span><input type="text" name="pincode" class="clean-input" data-ad-loc-role="pincode" value="390007"></label>
								<label class="universe-form-field"><span><?php esc_html_e( 'Complete Street / Flat / Society Address *', 'ad-universe-core' ); ?></span><input type="text" name="address_line" class="clean-input" placeholder="e.g. B-204 Serenity Complex, Gotri Road" required></label>
								<div class="ad-cust-two-col">
									<label class="universe-form-field"><span><?php esc_html_e( 'Map Pin Latitude', 'ad-universe-core' ); ?></span><input type="text" name="lat" id="adCustAddrLat" class="clean-input" placeholder="22.3119"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Map Pin Longitude', 'ad-universe-core' ); ?></span>
										<div style="display:flex;gap:6px;">
											<input type="text" name="lng" id="adCustAddrLng" class="clean-input" placeholder="73.1723">
											<button type="button" class="cat-chip active" onclick="ADERP.useGpsForAddressPin('adCustAddrLat','adCustAddrLng','adCustAddrMapPreview')"><i class="fa-solid fa-location-crosshairs"></i> Pin</button>
										</div>
									</label>
								</div>
								<div id="adCustAddrMapPreview"></div>
								<label style="display:flex;align-items:center;gap:8px;font-weight:700;font-size:13px;"><input type="checkbox" name="is_default" value="1"> <?php esc_html_e( 'Set as Default Address', 'ad-universe-core' ); ?></label>
								<button type="submit" class="ad-cust-primary-btn"><?php esc_html_e( 'Save Address & Pin', 'ad-universe-core' ); ?></button>
							</form>
						</div>

						<!-- Preferences, PWA Install & Contact Support -->
						<div class="ad-cust-card" style="margin-top:12px;">
							<h3 style="margin:0 0 10px;"><?php esc_html_e( 'Language, App & Support', 'ad-universe-core' ); ?></h3>
							<div class="ad-cust-pref-row">
								<span><?php esc_html_e( 'App Language', 'ad-universe-core' ); ?></span>
								<?php if ( function_exists( 'ad_universe_render_utility_controls' ) ) echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
							<div style="display:grid;gap:8px;margin-top:12px;">
								<button type="button" class="ad-cust-secondary-btn" id="adCustPwaInstallBtn" hidden onclick="ADERP.installCustomerPwa()">
									<i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i> <?php esc_html_e( 'Install AD Care Mobile App', 'ad-universe-core' ); ?>
								</button>
								<?php if ( '' !== $company_phone ) : ?>
									<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $company_phone ) ); ?>" class="ad-cust-secondary-btn">
										<i class="fa-solid fa-headset" aria-hidden="true"></i> <?php esc_html_e( 'Call Customer Support:', 'ad-universe-core' ); ?> <?php echo esc_html( $company_phone ); ?>
									</a>
								<?php endif; ?>
								<?php if ( '' !== $company_wa ) : ?>
									<a href="<?php echo esc_url( 'https://wa.me/' . $company_wa ); ?>" target="_blank" rel="noopener noreferrer" class="ad-cust-secondary-btn">
										<i class="fa-brands fa-whatsapp" aria-hidden="true"></i> <?php esc_html_e( 'WhatsApp Support Desk', 'ad-universe-core' ); ?>
									</a>
								<?php endif; ?>
								<a href="<?php echo esc_url( wp_logout_url( $app_exit_url ) ); ?>" class="ad-cust-secondary-btn is-danger">
									<i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> <?php esc_html_e( 'Sign Out of AD Care', 'ad-universe-core' ); ?>
								</a>
							</div>
						</div>
					</section>
				</main>

				<!-- Decoupled Customer App Bottom Navigation Bar (Home | Complaints | + | Tickets | Pay & Bills) -->
				<nav class="ad-cust-bottom-nav" aria-label="<?php esc_attr_e( 'Customer App Navigation', 'ad-universe-core' ); ?>">
					<button type="button" class="ad-cust-nav-item active" data-cust-nav="home" onclick="ADERP.openCustPwaTab('home', null, this)">
						<i class="fa-solid fa-house" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Home', 'ad-universe-core' ); ?></span>
					</button>
					<button type="button" class="ad-cust-nav-item" data-cust-nav="complaints" onclick="ADERP.openCustPwaTab('complaints', null, this)">
						<i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Complaints', 'ad-universe-core' ); ?></span>
					</button>
					<button type="button" class="ad-cust-nav-fab" data-cust-nav="book" onclick="ADERP.openCustPwaTab('book', 'complaint', this)" aria-label="<?php esc_attr_e( 'Book Service', 'ad-universe-core' ); ?>">
						<i class="fa-solid fa-plus" aria-hidden="true"></i>
					</button>
					<button type="button" class="ad-cust-nav-item" data-cust-nav="tickets" onclick="ADERP.openCustPwaTab('tickets', null, this)">
						<i class="fa-solid fa-ticket" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Tickets', 'ad-universe-core' ); ?></span>
					</button>
					<button type="button" class="ad-cust-nav-item" data-cust-nav="bills" onclick="ADERP.openCustPwaTab('bills', null, this)">
						<i class="fa-solid fa-qrcode" aria-hidden="true"></i>
						<span><?php esc_html_e( 'Pay & Bills', 'ad-universe-core' ); ?></span>
					</button>
				</nav>
			</div>

			<!-- Bottom-Sheet Payment Dialog (Dynamic UPI QR + Razorpay + Safe UTR Submission) -->
			<dialog class="ad-dispatch-dialog ad-cust-pay-dialog" id="adCustPayModal" aria-labelledby="adCustPayTitle">
				<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
					<h2 id="adCustPayTitle" style="margin:0;font-size:17px;"><?php esc_html_e( 'Pay Approved Bill Online', 'ad-universe-core' ); ?></h2>
					<button type="button" class="ad-erp-action" onclick="document.getElementById('adCustPayModal')?.close()">&times;</button>
				</header>
				<div id="adCustPayBody"></div>
			</dialog>

			<!-- Ticket Thread Dossier Dialog (Supports Mandatory Review Lock on Unrated Closed Jobs) -->
			<dialog class="ad-dispatch-dialog ad-wide-dialog" id="adCompDetailModal" aria-labelledby="adCompDetailModalTitle">
				<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
					<h2 id="adCompDetailModalTitle" style="margin:0;"><?php esc_html_e( 'Service Request Details', 'ad-universe-core' ); ?></h2>
					<button type="button" class="ad-erp-action" id="adCompDetailCloseBtn" onclick="ADERP.tryCloseComplaintDetail()">&times;</button>
				</header>
				<div id="adCompDetailBody"></div>
			</dialog>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
