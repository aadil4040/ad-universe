<?php
/**
 * AD Universe public homepage and company pages.
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ( function_exists( 'ad_universe_is_owner_portal_request' ) && ad_universe_is_owner_portal_request() ) || isset( $_GET['ad_owner'] ) || isset( $_GET['ad_portal'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	get_template_part( 'template-parts/portal-login' );
	return;
}

$ad_page     = isset( $_GET['ad_page'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$is_landing  = '' === $ad_page;
$ad_settings = ad_universe_get_settings();
$home_url    = home_url( '/' );
$curr_crumb  = match ( $ad_page ) {
	'features' => __( 'Features', 'ad-universe' ),
	'pricing'  => __( 'Pricing & Plans', 'ad-universe' ),
	'service'  => __( 'Doorstep Service', 'ad-universe' ),
	'guide'    => __( 'Workspace guide', 'ad-universe' ),
	'contact'  => __( 'Contact', 'ad-universe' ),
	'register' => __( 'Free Trial & Reseller', 'ad-universe' ),
	default    => __( 'Overview', 'ad-universe' ),
};
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="theme-color" content="#fbfaf9">
	<script>(function(){var t;try{t=localStorage.getItem('ad_theme');}catch(e){}document.documentElement.setAttribute('data-theme',t==='dark'?'dark':'light');})();</script>
	<link rel="icon" href="<?php echo esc_url( ad_universe_asset_url( 'img/favicon.png' ) ); ?>" type="image/png">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'public-site public-index ad-left-rail-body ad-home-landing' ); ?>>
<?php wp_body_open(); ?>

<a class="pub-skip" href="#main"><?php esc_html_e( 'Skip to content', 'ad-universe' ); ?></a>
<div class="pub-shell">
	<?php get_template_part( 'template-parts/left-rail-shell' ); ?>

	<div class="pub-frame">
		<header class="pub-bar" role="banner">
			<div class="pub-bar-path">
				<button type="button" class="pub-menu" onclick="ADUniverseUI.toggleLeftRail()" aria-label="<?php esc_attr_e( 'Open navigation', 'ad-universe' ); ?>">
					<i class="fa-solid fa-bars" aria-hidden="true"></i>
				</button>
				<span class="pub-bar-product">
					<span class="ad-office-mark has-logo is-sm"><img class="ad-office-logo-img" src="<?php echo esc_url( ad_universe_asset_url( 'img/company-logo.png' ) ); ?>" width="24" height="17" alt=""></span>
					<span>AD Universe</span>
				</span>
				<span class="pub-path-slash" aria-hidden="true">/</span>
				<span class="pub-bar-current"><?php echo esc_html( $curr_crumb ); ?></span>
			</div>
			<?php if ( ! $is_landing ) : ?>
				<div class="ad-crm-topsearch">
					<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
					<input type="search" placeholder="<?php esc_attr_e( 'Search customers, tickets, modules...', 'ad-universe' ); ?>" oninput="window.adGlobalTopSearch && adGlobalTopSearch(this.value)">
				</div>
			<?php endif; ?>
			<div class="ad-topbar-controls" style="flex:none;">
				<?php echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<button type="button" class="pub-top-sign" onclick="ADUniverseUI.openLoginModal('customer')" aria-labelledby="adPublicSignLabel">
					<i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
					<span id="adPublicSignLabel"><?php esc_html_e( 'Sign in', 'ad-universe' ); ?></span>
				</button>
			</div>
		</header>

		<main class="pub-main" id="main" tabindex="-1">
			<?php if ( '' !== $ad_page ) : ?>
				<?php get_template_part( 'template-parts/public-pages' ); ?>
			<?php else : ?>
				<?php get_template_part( 'template-parts/home-landing' ); ?>

				<!-- 2. SPACE -->
				<div class="ad-wire-space" aria-hidden="true"></div>

				<!-- 3. ALL DETAILS: About Website Details (Zig-Zag Image + Text Rows) -->
				<section class="ad-wire-card" aria-labelledby="all-details-title">
					<div class="ad-wire-head">
						<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span><?php esc_html_e( 'All Details', 'ad-universe' ); ?></p>
						<h2 id="all-details-title"><?php esc_html_e( 'About Website & Platform Details', 'ad-universe' ); ?></h2>
					</div>

					<div class="ad-wire-zigzag">
						<div class="ad-wire-row">
							<div class="ad-wire-img">
								<img src="<?php echo esc_url( ad_universe_asset_url( 'img/service-kit.webp' ) ); ?>" alt="Customer 360 &amp; Field Service Kit" loading="lazy">
							</div>
							<div class="ad-wire-text">
								<h3><?php esc_html_e( 'Customer 360, Appliances & 6-Digit OTP Service', 'ad-universe' ); ?></h3>
								<p><?php esc_html_e( 'Maintain complete 5-tab Customer 360 profiles, serial-tracked appliances, doorstep service bookings, technician privacy isolation, and 6-digit OTP verification on completion.', 'ad-universe' ); ?></p>
							</div>
						</div>

						<div class="ad-wire-row is-reverse">
							<div class="ad-wire-img">
								<img src="<?php echo esc_url( ad_universe_asset_url( 'img/operations-team.webp' ) ); ?>" alt="Billing, Inventory &amp; Accounts" loading="lazy">
							</div>
							<div class="ad-wire-text">
								<h3><?php esc_html_e( 'GST Billing, Inventory, Part Approvals & Accounts', 'ad-universe' ); ?></h3>
								<p><?php esc_html_e( 'Technician spare parts deduct from stock ONLY after Office Approval before billing unlocks. Includes PO/GRN, BOM production, Split Payments, Thermal 58mm/80mm print, Trial Balance, P&L & GSTR.', 'ad-universe' ); ?></p>
							</div>
						</div>

						<div class="ad-wire-row">
							<div class="ad-wire-img">
								<img src="<?php echo esc_url( ad_universe_asset_url( 'img/ad_universe_hero.jpg' ) ); ?>" alt="CRM Webhooks &amp; Mobile App" loading="lazy">
							</div>
							<div class="ad-wire-text">
								<h3><?php esc_html_e( 'CRM Webhooks, Messaging, HR & Mobile App', 'ad-universe' ); ?></h3>
								<p><?php esc_html_e( 'Capture leads from Google Ads, Facebook & WhatsApp Cloud API, customize Lead/Ticket forms, run monthly HR Payroll & TA claims, and switch EN / हिंदी / ગુજરાતી and Dark/Light modes anywhere.', 'ad-universe' ); ?></p>
							</div>
						</div>
					</div>
				</section>

				<!-- 4. FAQ / WHY CHOOSE US -->
				<section class="ad-wire-card" aria-labelledby="faq-title">
					<div class="ad-wire-head">
						<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span><?php esc_html_e( 'F & Q', 'ad-universe' ); ?></p>
						<h2 id="faq-title"><?php esc_html_e( 'Why Choose Us & Frequently Asked Questions', 'ad-universe' ); ?></h2>
					</div>
					<div class="ad-wire-faq">
						<details open>
							<summary><?php esc_html_e( 'Why choose AD Universe over generic billing software?', 'ad-universe' ); ?></summary>
							<p><?php esc_html_e( 'AD Universe unifies Customer 360, appliance serial/warranty tracking, 6-digit OTP doorstep dispatch, spare-part approval gates, GST billing, accounting, and HR payroll inside one Left-Rail workspace.', 'ad-universe' ); ?></p>
						</details>
						<details>
							<summary><?php esc_html_e( 'How does technician privacy and part approval prevent stock leakage?', 'ad-universe' ); ?></summary>
							<p><?php esc_html_e( 'Technicians only see their own assigned jobs (commissions stay isolated on a separate tab). Parts logged in the field wait for Office Approval before stock deducts and customer billing unlocks.', 'ad-universe' ); ?></p>
						</details>
						<details>
							<summary><?php esc_html_e( 'Does it support multiple companies, resellers, and 3 languages?', 'ad-universe' ); ?></summary>
							<p><?php esc_html_e( 'Yes — Silver, Gold, Premier & Custom plans with 25 feature toggles, Reseller KYC partners, Dark/Light themes, and instant English, Hindi (हिंदी), and Gujarati (ગુજરાતી) switching.', 'ad-universe' ); ?></p>
						</details>
						<details>
							<summary><?php esc_html_e( 'Can customers book doorstep service and verify visits with OTP?', 'ad-universe' ); ?></summary>
							<p><?php esc_html_e( 'Yes — customers can register appliances, raise tickets, track status, view their 6-digit completion OTP, and download GST invoices anytime.', 'ad-universe' ); ?></p>
						</details>
					</div>
				</section>

				<!-- 5. FOUNDER IMAGE (CIRCULAR) + QUOTE -->
				<section class="ad-wire-card ad-wire-founder" aria-labelledby="founder-title">
					<div class="ad-wire-founder-ring">
						<img src="<?php echo esc_url( ad_universe_asset_url( 'img/operations-team.webp' ) ); ?>" alt="AD Universe Founder" width="120" height="120" loading="lazy">
					</div>
					<h2 id="founder-title"><?php esc_html_e( 'Founder & Leadership — AD Universe', 'ad-universe' ); ?></h2>
					<blockquote>
						<?php esc_html_e( '"We built AD Universe from real counter and field service experience—so every technician, billing desk, and business owner operates with complete honesty, speed, and zero leakage."', 'ad-universe' ); ?>
					</blockquote>
				</section>

				<!-- 6. GOOGLE REVIEWS (3 CARDS + DOTS) -->
				<section class="ad-wire-card" aria-labelledby="reviews-title">
					<div class="ad-wire-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;">
						<div>
							<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span><?php esc_html_e( 'Google Reviews', 'ad-universe' ); ?></p>
							<h2 id="reviews-title"><?php esc_html_e( 'Trusted by Service & Enterprise Teams', 'ad-universe' ); ?></h2>
						</div>
						<span class="ad-crm-chip" style="font-size:12px;padding:6px 12px;">4.9 &#9733; Google Verified</span>
					</div>

					<div class="ad-wire-reviews">
						<article class="ad-wire-review-card">
							<div class="ad-wire-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
							<p><?php esc_html_e( '"Customer 360 and the 6-digit OTP workflow completely stopped missed AMC renewals and technician spare-part mismatches."', 'ad-universe' ); ?></p>
							<strong>Rajesh Patel</strong>
							<small>Vadodara · Aqua Pure Enterprises</small>
						</article>
						<article class="ad-wire-review-card">
							<div class="ad-wire-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
							<p><?php esc_html_e( '"Having Purchase, BOM, GST split-payment invoices, and GSTR summaries in one Left-Rail workspace saves hours every week."', 'ad-universe' ); ?></p>
							<strong>Priya Shah</strong>
							<small>Ahmedabad · Metro Water Care</small>
						</article>
						<article class="ad-wire-review-card">
							<div class="ad-wire-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
							<p><?php esc_html_e( '"Our field team loves the Gujarati & Hindi toggle with Dark Mode on mobile. Approvals before billing work flawlessly."', 'ad-universe' ); ?></p>
							<strong>Vikram Desai</strong>
							<small>Surat · ClearFlow Systems</small>
						</article>
					</div>
					<div class="ad-wire-dots" aria-hidden="true"><span class="active"></span><span></span><span></span></div>
				</section>
			<?php endif; ?>
		</main>

		<!-- 7. FOOTER: Left Logo | Middle 2-Col Links | Right Map + Address -->
		<footer class="ad-wire-footer" role="contentinfo">
			<div class="ad-wire-foot-brand">
				<span class="ad-office-mark has-logo is-lg"><img class="ad-office-logo-img" src="<?php echo esc_url( ad_universe_asset_url( 'img/company-logo.png' ) ); ?>" width="44" height="32" alt="AD Universe"></span>
				<strong>AD Universe</strong>
				<span><?php echo esc_html( $ad_settings['helpline'] ); ?></span>
			</div>
			<div class="ad-wire-foot-links">
				<div>
					<a href="<?php echo esc_url( $home_url ); ?>"><?php esc_html_e( 'Overview', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'features', $home_url ) ); ?>"><?php esc_html_e( 'Features', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'pricing', $home_url ) ); ?>"><?php esc_html_e( 'Pricing & Plans', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'guide', $home_url ) ); ?>"><?php esc_html_e( 'Workspace guide', 'ad-universe' ); ?></a>
				</div>
				<div>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'register', $home_url ) ); ?>"><?php esc_html_e( 'Request a free trial', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( array( 'ad_page' => 'register', 'type' => 'reseller' ), $home_url ) ); ?>"><?php esc_html_e( 'Become a reseller', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'service', $home_url ) ); ?>"><?php esc_html_e( 'Doorstep Service', 'ad-universe' ); ?></a>
					<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'contact', $home_url ) ); ?>"><?php esc_html_e( 'Contact the team', 'ad-universe' ); ?></a>
				</div>
			</div>
			<div class="ad-wire-foot-map">
				<div class="ad-wire-map-box">
					<i class="fa-solid fa-location-dot" aria-hidden="true"></i>
					<div>
						<strong><?php esc_html_e( 'AD Sales & Service Hub', 'ad-universe' ); ?></strong>
						<span><?php esc_html_e( 'Alkapuri & Gotri Road, Vadodara, Gujarat 390021', 'ad-universe' ); ?></span>
					</div>
				</div>
				<a class="ad-wire-map-link" href="https://maps.google.com/?q=Vadodara,Gujarat" target="_blank" rel="noopener noreferrer">
					<i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> <?php esc_html_e( 'Open Map & Directions', 'ad-universe' ); ?>
				</a>
			</div>
		</footer>
	</div>
</div>

<?php get_template_part( 'template-parts/modals' ); ?>
<?php wp_footer(); ?>
</body>
</html>
