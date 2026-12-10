<?php
/**
 * Shared Modals: Slide-Up Shopping Bag, 5-Role AD Universe Access Login, Coming Soon Modal & Toast Container
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ad_settings = ad_universe_get_settings();
$wc_active   = function_exists( 'WC' ) && WC()->cart;
$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : ad_universe_get_shop_url();
$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : ad_universe_get_shop_url();
$myaccount_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : $ad_settings['customer_portal'];
?>

<!-- Slide-up Shopping Bag Drawer -->
<div class="cart-drawer-overlay" id="cartOverlay" onclick="ADUniverseUI.toggleCartDrawer()"></div>
<aside class="cart-modal-card" id="cartModalCard" aria-label="<?php esc_attr_e( 'Shopping Bag', 'ad-universe' ); ?>" aria-hidden="true">
	<div class="cart-head-row">
		<h3 class="cart-head-title"><?php esc_html_e( 'Shopping Bag', 'ad-universe' ); ?></h3>
		<button type="button" class="icon-circle-btn dark-close" onclick="ADUniverseUI.toggleCartDrawer()" aria-label="<?php esc_attr_e( 'Close Bag', 'ad-universe' ); ?>">
			<i class="fa-solid fa-xmark" aria-hidden="true"></i>
		</button>
	</div>
	<div class="ad-mini-cart-container" id="adMiniCartBody">
		<?php if ( $wc_active && function_exists( 'woocommerce_mini_cart' ) ) : ?>
			<?php woocommerce_mini_cart(); ?>
		<?php else : ?>
			<div class="cart-items-scroll" id="adJsCartList"></div>
			<div class="ad-mini-cart-footer">
				<div class="ad-mini-cart-row muted">
					<span><?php esc_html_e( 'Vadodara Delivery', 'ad-universe' ); ?></span>
					<strong style="color:#16a34a;"><?php esc_html_e( 'FREE', 'ad-universe' ); ?></strong>
				</div>
				<div class="ad-mini-cart-row total">
					<span><?php esc_html_e( 'Total Payable', 'ad-universe' ); ?></span>
					<strong id="adJsCartGrandTotal">&#8377;0</strong>
				</div>
				<form id="adWebOrderCheckoutForm" class="ad-erp-form" style="margin:10px 0;gap:8px;" onsubmit="return ADUniverseUI.submitWebshopOrder(event)">
					<input type="text" name="customer_name" class="clean-input" placeholder="<?php esc_attr_e( 'Your Full Name', 'ad-universe' ); ?>" required>
					<input type="tel" name="mobile" class="clean-input" placeholder="<?php esc_attr_e( '10-Digit Mobile', 'ad-universe' ); ?>" required>
					<input type="text" name="address" class="clean-input" placeholder="<?php esc_attr_e( 'Delivery Address', 'ad-universe' ); ?>">
					<input type="text" name="coupon_code" class="clean-input" placeholder="<?php esc_attr_e( 'Coupon (try AD10)', 'ad-universe' ); ?>">
					<select name="payment_mode" class="clean-input">
						<option value="COD"><?php esc_html_e( 'Cash on Delivery (COD)', 'ad-universe' ); ?></option>
						<option value="Razorpay"><?php esc_html_e( 'Razorpay / UPI / Card', 'ad-universe' ); ?></option>
					</select>
					<button type="submit" class="detail-buy-button" style="grid-column:1 / -1;">
						<?php esc_html_e( 'Place Online Order', 'ad-universe' ); ?> <i class="fa-solid fa-check" aria-hidden="true"></i>
					</button>
				</form>
				<div class="ad-mini-cart-buttons">
					<button type="button" class="detail-buy-button whatsapp-btn" onclick="ADUniverseUI.checkoutViaWhatsApp()">
						<i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
						<?php esc_html_e( 'Order via WhatsApp', 'ad-universe' ); ?>
					</button>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
						<a href="<?php echo esc_url( $checkout_url ); ?>" class="detail-buy-button">
							<?php esc_html_e( 'Proceed to Checkout', 'ad-universe' ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
						</a>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</aside>

<!-- 5-Role Multi-Portal Login Popup (Customer | CRM | ERP | Admin | Tech) -->
<div class="cart-drawer-overlay" id="loginModalOverlay" onclick="ADUniverseUI.closeLoginModal()"></div>
<section class="cart-modal-card ad-login-modal" id="loginModalCard" role="dialog" aria-modal="true" aria-labelledby="adLoginModalTitle" aria-hidden="true">
	<div class="cart-head-row">
		<div class="ad-login-head-left">
			<span style="display:inline-flex;align-items:center;justify-content:center;background:#332e2a;padding:6px 9px;border-radius:10px;">
				<img src="<?php echo esc_url( ad_universe_asset_url( 'img/company-logo.png' ) ); ?>" width="28" height="20" alt="AD Universe" style="display:block;object-fit:contain;">
			</span>
			<div>
				<h3 id="adLoginModalTitle" class="cart-head-title" style="font-size:18px;"><?php esc_html_e( 'AD Universe Access', 'ad-universe' ); ?></h3>
				<p style="font-size:11.5px;color:var(--text-muted);"><?php esc_html_e( 'Select your division portal to continue', 'ad-universe' ); ?></p>
			</div>
		</div>
		<button type="button" class="icon-circle-btn dark-close" onclick="ADUniverseUI.closeLoginModal()" aria-label="<?php esc_attr_e( 'Close Login Modal', 'ad-universe' ); ?>">
			<i class="fa-solid fa-xmark" aria-hidden="true"></i>
		</button>
	</div>

	<div class="ad-role-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Portal Roles', 'ad-universe' ); ?>">
		<button type="button" class="ad-role-chip active" id="btnRoleCustomer" onclick="ADUniverseUI.switchLoginRole('customer')">
			<i class="fa-solid fa-user-check" aria-hidden="true"></i> Customer
		</button>
		<button type="button" class="ad-role-chip" id="btnRoleCrm" onclick="ADUniverseUI.switchLoginRole('crm')">
			<i class="fa-solid fa-mobile-screen" aria-hidden="true"></i> CRM
		</button>
		<button type="button" class="ad-role-chip" id="btnRoleSoftware" onclick="ADUniverseUI.switchLoginRole('software')">
			<i class="fa-solid fa-cash-register" aria-hidden="true"></i> ERP
		</button>
		<button type="button" class="ad-role-chip" id="btnRoleAdmin" onclick="ADUniverseUI.switchLoginRole('admin')">
			<i class="fa-solid fa-crown" aria-hidden="true"></i> Admin
		</button>
		<button type="button" class="ad-role-chip" id="btnRoleTech" onclick="ADUniverseUI.switchLoginRole('technician')">
			<i class="fa-solid fa-wrench" aria-hidden="true"></i> Tech
		</button>
	</div>

	<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:10px;margin-bottom:10px;">
		<div class="clean-form-row" style="margin-bottom:0;">
			<label class="clean-form-label" for="adLoginCompanyCode"><?php esc_html_e( 'Company Code (Optional — Multi-Company)', 'ad-universe' ); ?></label>
			<input type="text" class="clean-input" id="adLoginCompanyCode" placeholder="<?php esc_attr_e( 'e.g. ADU-001 or CO-XXXXXX', 'ad-universe' ); ?>">
		</div>
		<div class="clean-form-row" style="margin-bottom:0;">
			<label class="clean-form-label" for="adLoginBranchCode"><?php esc_html_e( 'Branch Code (Auto-resolved if blank)', 'ad-universe' ); ?></label>
			<input type="text" class="clean-input" id="adLoginBranchCode" placeholder="<?php esc_attr_e( 'e.g. MAIN or BR-01', 'ad-universe' ); ?>">
		</div>
	</div>

	<!-- Customer Login -->
	<div class="login-role-panel" id="panelCustomer">
		<div class="ad-role-info blue">
			<div class="ad-role-info-top">
				<span><i class="fa-solid fa-user-check" aria-hidden="true"></i> <?php esc_html_e( 'Customer Self-Service & Warranty', 'ad-universe' ); ?></span>
				<code>URL: /customer/</code>
			</div>
			<p><?php esc_html_e( 'View orders, download invoices, track live complaint tickets, and manage AMC coverage.', 'ad-universe' ); ?></p>
		</div>
		<form onsubmit="return ADUniverseUI.handleAuthSubmit(event, 'customer')">
			<div class="clean-form-row">
				<label class="clean-form-label" for="custPhone"><?php esc_html_e( 'Registered Mobile Number / Customer ID', 'ad-universe' ); ?></label>
				<input type="text" class="clean-input" id="custPhone" placeholder="<?php esc_attr_e( 'Enter registered mobile or customer ID', 'ad-universe' ); ?>" required>
			</div>
			<div class="clean-form-row">
				<label class="clean-form-label" for="custOtp"><?php esc_html_e( 'Password', 'ad-universe' ); ?></label>
				<input type="password" class="clean-input" id="custOtp" placeholder="<?php esc_attr_e( 'Enter password', 'ad-universe' ); ?>" required>
			</div>
			<button type="submit" class="detail-buy-button">
				<?php esc_html_e( 'Login to Customer Portal', 'ad-universe' ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
			</button>
		</form>
	</div>

	<!-- CRM Login -->
	<div class="login-role-panel" id="panelCrm" style="display:none;">
		<div class="ad-role-info slate">
			<div class="ad-role-info-top">
				<span><i class="fa-solid fa-mobile-screen" aria-hidden="true"></i> <?php esc_html_e( 'CRM Helpdesk & Complaints Kanban', 'ad-universe' ); ?></span>
				<code>URL: /crm/</code>
			</div>
			<p><?php esc_html_e( 'Manage customer calls, complaint follow-ups, dispatch queue, and AMC schedules.', 'ad-universe' ); ?></p>
		</div>
		<form onsubmit="return ADUniverseUI.handleAuthSubmit(event, 'crm')">
			<div class="clean-form-row">
				<label class="clean-form-label" for="crmPhone"><?php esc_html_e( 'Username / Registered Mobile', 'ad-universe' ); ?></label>
				<input type="text" class="clean-input" id="crmPhone" placeholder="<?php esc_attr_e( 'Enter username or mobile', 'ad-universe' ); ?>" required>
			</div>
			<div class="clean-form-row">
				<label class="clean-form-label" for="crmOtp"><?php esc_html_e( 'Password', 'ad-universe' ); ?></label>
				<input type="password" class="clean-input" id="crmOtp" placeholder="<?php esc_attr_e( 'Enter password', 'ad-universe' ); ?>" required>
			</div>
			<button type="submit" class="detail-buy-button">
				<?php esc_html_e( 'Open Customer CRM Portal', 'ad-universe' ); ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
			</button>
		</form>
	</div>

	<!-- ERP / Billing Login -->
	<div class="login-role-panel" id="panelSoftware" style="display:none;">
		<div class="ad-role-info slate">
			<div class="ad-role-info-top">
				<span><i class="fa-solid fa-cash-register" aria-hidden="true"></i> <?php esc_html_e( 'Vyapar POS Counter & GST Billing', 'ad-universe' ); ?></span>
				<code>URL: /billing/</code>
			</div>
			<p><?php esc_html_e( 'Create GST sale bills, counter POS invoices, track stock & ledger accounts.', 'ad-universe' ); ?></p>
		</div>
		<form onsubmit="return ADUniverseUI.handleAuthSubmit(event, 'software')">
			<div class="clean-form-row">
				<label class="clean-form-label" for="erpUser"><?php esc_html_e( 'Username / Billing ID', 'ad-universe' ); ?></label>
				<input type="text" class="clean-input" id="erpUser" placeholder="<?php esc_attr_e( 'Enter billing username or mobile', 'ad-universe' ); ?>" required>
			</div>
			<div class="clean-form-row">
				<label class="clean-form-label" for="erpPass"><?php esc_html_e( 'Password', 'ad-universe' ); ?></label>
				<input type="password" class="clean-input" id="erpPass" placeholder="<?php esc_attr_e( 'Enter password', 'ad-universe' ); ?>" required>
			</div>
			<button type="submit" class="detail-buy-button">
				<?php esc_html_e( 'Access ERP & Billing Suite', 'ad-universe' ); ?> <i class="fa-solid fa-cash-register" aria-hidden="true"></i>
			</button>
		</form>
	</div>

	<!-- Admin Login -->
	<div class="login-role-panel" id="panelAdmin" style="display:none;">
		<div class="ad-role-info amber">
			<div class="ad-role-info-top">
				<span><i class="fa-solid fa-crown" aria-hidden="true"></i> <?php esc_html_e( 'Super Admin Enterprise Suite', 'ad-universe' ); ?></span>
				<code>URL: /admin/</code>
			</div>
			<p><?php esc_html_e( 'Real-time business control: financial ledger, inventory approvals & technician fleet.', 'ad-universe' ); ?></p>
		</div>
		<form onsubmit="return ADUniverseUI.handleAuthSubmit(event, 'admin')">
			<div class="clean-form-row">
				<label class="clean-form-label" for="adminUser"><?php esc_html_e( 'Admin Username / Email / Mobile', 'ad-universe' ); ?></label>
				<input type="text" class="clean-input" id="adminUser" placeholder="<?php esc_attr_e( 'Enter admin username or email', 'ad-universe' ); ?>" required>
			</div>
			<div class="clean-form-row">
				<label class="clean-form-label" for="adminPass"><?php esc_html_e( 'Admin Password', 'ad-universe' ); ?></label>
				<input type="password" class="clean-input" id="adminPass" placeholder="<?php esc_attr_e( 'Enter password', 'ad-universe' ); ?>" required>
			</div>
			<button type="submit" class="detail-buy-button">
				<?php esc_html_e( 'Enter Admin Dashboard', 'ad-universe' ); ?> <i class="fa-solid fa-crown" aria-hidden="true"></i>
			</button>
		</form>
	</div>

	<!-- Technician Login -->
	<div class="login-role-panel" id="panelTechnician" style="display:none;">
		<div class="ad-role-info green">
			<div class="ad-role-info-top">
				<span><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> <?php esc_html_e( 'Field Technician Mobile Job Sheet', 'ad-universe' ); ?></span>
				<code>URL: /technician/</code>
			</div>
			<p><?php esc_html_e( 'Check assigned doorstep jobs, verify customer OTP, log parts & check commissions.', 'ad-universe' ); ?></p>
		</div>
		<form onsubmit="return ADUniverseUI.handleAuthSubmit(event, 'technician')">
			<div class="clean-form-row">
				<label class="clean-form-label" for="techId"><?php esc_html_e( 'Technician Username / Mobile', 'ad-universe' ); ?></label>
				<input type="text" class="clean-input" id="techId" placeholder="<?php esc_attr_e( 'Enter technician username or mobile', 'ad-universe' ); ?>" required>
			</div>
			<div class="clean-form-row">
				<label class="clean-form-label" for="techPin"><?php esc_html_e( 'Password', 'ad-universe' ); ?></label>
				<input type="password" class="clean-input" id="techPin" placeholder="<?php esc_attr_e( 'Enter password', 'ad-universe' ); ?>" required>
			</div>
			<button type="submit" class="detail-buy-button">
				<?php esc_html_e( 'Open Field Job Tasks', 'ad-universe' ); ?> <i class="fa-solid fa-list-check" aria-hidden="true"></i>
			</button>
		</form>
	</div>

	<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;justify-content:space-between;">
		<button type="button" class="cat-chip" onclick="ADUniverseUI.toggleGenericOtpPanel('adModalOtpPanel','login')"><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i> <?php esc_html_e( 'Email Login OTP', 'ad-universe' ); ?></button>
		<button type="button" class="cat-chip" onclick="ADUniverseUI.toggleGenericOtpPanel('adModalOtpPanel','forgot')"><i class="fa-solid fa-key" aria-hidden="true"></i> <?php esc_html_e( 'Forgot Password OTP?', 'ad-universe' ); ?></button>
	</div>

	<div id="adModalOtpPanel" data-otp-role="customer" hidden style="margin-top:10px;padding:12px;border:1px solid var(--border-subtle,#e2ddd6);border-radius:12px;background:var(--surface-soft,#f8f5f1);">
		<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
			<strong id="adModalOtpTitle" style="font-size:13px;"><?php esc_html_e( '6-Digit Email OTP', 'ad-universe' ); ?></strong>
			<button type="button" class="cat-chip" onclick="document.getElementById('adModalOtpPanel').hidden=true;">&times;</button>
		</div>
		<form onsubmit="return ADUniverseUI.requestPortalOtp(event, this, 'adModalOtpPanel')">
			<div style="display:flex;gap:6px;flex-wrap:wrap;">
				<input type="text" class="clean-input" name="identifier" placeholder="<?php esc_attr_e( 'Username, Email or Mobile', 'ad-universe' ); ?>" style="flex:1;min-width:170px;" required>
				<button type="submit" class="cat-chip active"><?php esc_html_e( 'Send OTP', 'ad-universe' ); ?></button>
			</div>
		</form>
		<form style="margin-top:8px;" onsubmit="return ADUniverseUI.submitPortalOtp(event, this, 'adModalOtpPanel')">
			<div class="clean-form-row" style="margin-bottom:8px;">
				<input type="text" class="clean-input" name="otp" maxlength="6" inputmode="numeric" placeholder="<?php esc_attr_e( 'Enter 6-Digit Email OTP', 'ad-universe' ); ?>" required>
			</div>
			<div class="clean-form-row" data-otp-pass-row style="margin-bottom:8px;">
				<input type="password" class="clean-input" name="new_password" minlength="6" placeholder="<?php esc_attr_e( 'New Password', 'ad-universe' ); ?>">
			</div>
			<div class="clean-form-row" data-otp-pass-row style="margin-bottom:8px;">
				<input type="password" class="clean-input" name="confirm_password" minlength="6" placeholder="<?php esc_attr_e( 'Confirm New Password', 'ad-universe' ); ?>">
			</div>
			<button type="submit" class="detail-buy-button" data-otp-submit-btn style="width:100%;"><?php esc_html_e( 'Verify OTP & Continue', 'ad-universe' ); ?></button>
		</form>
	</div>

	<div class="ad-login-footer-links">
		<a href="<?php echo esc_url( $ad_settings['staff_portal'] ); ?>"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> <?php esc_html_e( 'Staff Portal Page', 'ad-universe' ); ?></a>
		<a href="<?php echo esc_url( add_query_arg( 'ad_page', 'register', home_url( '/' ) ) ); ?>"><i class="fa-solid fa-rocket" aria-hidden="true"></i> <?php esc_html_e( 'Start Free Trial', 'ad-universe' ); ?></a>
		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<a href="<?php echo esc_url( $myaccount_url ); ?>"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> <?php esc_html_e( 'Shop Orders', 'ad-universe' ); ?></a>
		<?php endif; ?>
	</div>
</section>

<!-- Coming Soon Division Modal -->
<div class="ad-soon-overlay" id="adSoonModal" onclick="if(event.target===this)ADUniverseUI.closeSoonModal()" aria-hidden="true">
	<div class="ad-soon-card" role="dialog" aria-modal="true" aria-labelledby="adSoonTitle">
		<button type="button" class="ad-soon-close" onclick="ADUniverseUI.closeSoonModal()" aria-label="<?php esc_attr_e( 'Close', 'ad-universe' ); ?>">
			<i class="fa-solid fa-xmark" aria-hidden="true"></i>
		</button>
		<div class="ad-soon-icon" id="adSoonIcon">🚀</div>
		<h3 id="adSoonTitle"><?php esc_html_e( 'Coming Soon', 'ad-universe' ); ?></h3>
		<p id="adSoonDesc"><?php esc_html_e( 'This division is currently under development. Explore AD Sales & Service!', 'ad-universe' ); ?></p>
		<div class="ad-soon-actions">
			<a href="<?php echo esc_url( ad_universe_get_shop_url() ); ?>" class="detail-buy-button"><?php esc_html_e( 'Visit AD Sales & Service', 'ad-universe' ); ?></a>
		</div>
	</div>
</div>

<!-- Toast Notification Container -->
<div class="clean-toast-box" id="toastContainer" aria-live="polite"></div>
