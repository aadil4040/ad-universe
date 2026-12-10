<?php
/**
 * Public Left-Rail Subpages: Features (11-Video Modules), Pricing (Silver/Gold/Premier/Custom),
 * Workspace Guide, Contact, Free Trial Company Signup & Reseller KYC Signup.
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_key = isset( $_GET['ad_page'] ) ? sanitize_key( wp_unslash( (string) $_GET['ad_page'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$reg_type = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( (string) $_GET['type'] ) ) : 'company'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$home_url = home_url( '/' );
$shop_url = ad_universe_get_shop_url();
?>

<?php if ( 'features' === $page_key ) : ?>
	<section class="pub-intro">
		<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span>All Enterprise Modules</p>
		<h1>Everything from counter billing to doorstep OTP service.</h1>
		<p>Built on AD Universe's clean orange left-rail architecture, combining Customer 360, Appliance Registration &amp; 6-digit OTP with complete ERP, CRM, HRM, Accounts, GST &amp; Webshop operations.</p>
		<div class="pub-feature-tools" style="margin-top:8px;">
			<div class="pub-filters" role="group" aria-label="Filter feature categories">
				<button type="button" aria-pressed="true" onclick="ADUniverseUI.filterPublicFeatures('all', this)">All Modules</button>
				<button type="button" aria-pressed="false" onclick="ADUniverseUI.filterPublicFeatures('crm', this)">CRM &amp; Field</button>
				<button type="button" aria-pressed="false" onclick="ADUniverseUI.filterPublicFeatures('erp', this)">Billing &amp; Purchase</button>
				<button type="button" aria-pressed="false" onclick="ADUniverseUI.filterPublicFeatures('accounts', this)">Accounts &amp; GST</button>
				<button type="button" aria-pressed="false" onclick="ADUniverseUI.filterPublicFeatures('hr', this)">HR &amp; Payroll</button>
				<button type="button" aria-pressed="false" onclick="ADUniverseUI.filterPublicFeatures('commerce', this)">Webshop &amp; SaaS</button>
			</div>
			<label class="pub-search">
				<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
				<input type="search" id="pubFeatureSearch" placeholder="Search module..." oninput="ADUniverseUI.searchPublicFeatures(this.value)">
			</label>
		</div>
	</section>

	<section class="pub-section">
		<div class="pub-feature-grid" id="pubFeatureGrid">
			<?php
			$features = array(
				array( 'crm', 'fa-user-check', 'Customer 360 & Appliances', '5-tab Customer 360 profile (Addresses, Transport, Consignee, Contact, Site, Credit Limit) with inline Appliance Registration & Warranty tracking.' ),
				array( 'crm', 'fa-shield-halved', '6-Digit OTP Service Closure', 'Technicians only see their own assigned complaints (privacy-first). Customer shares 6-digit OTP to verify service completion.' ),
				array( 'crm', 'fa-sliders', 'Dynamic Lead & Ticket Form Builders', 'Build custom Lead & Ticket fields with sequence order, mandatory flags, IndiaMart/FB Lead sync, SLA escalation, and Projects.' ),
				array( 'crm', 'fa-location-crosshairs', 'Technician Party Allocation & GPS', 'Allocate parties/areas in the Technician tab. Live duty check-in, 15s location pings, and approval-gated spare part requests.' ),
				array( 'erp', 'fa-file-invoice-dollar', 'GST Billing, Split Pay & Hold Bill', 'Tax Incl./Excl., Retail/Wholesale prices, Cash+UPI/Card split payments, Hold/Resume bill, Standard/Thermal 58mm/80mm & Hide Header letterhead print.' ),
				array( 'erp', 'fa-cart-flatbed', 'Purchase, PO, GRN & Debit Notes', 'Direct Purchase, Purchase Orders -> Convert to Purchase, GRN Order, Purchase Return / Debit Notes, and Supplier Payment Due ledger.' ),
				array( 'erp', 'fa-boxes-stacked', 'BOM Production, Transfer & Barcodes', 'Stock Transfer between Item Centers, BOM Assemble/Disassemble vouchers, Stock Adjustment, and custom-size Barcode sheets (50mm x 50mm x 2).' ),
				array( 'erp', 'fa-calendar-check', 'AMC, PM & Rental Periodic Billing', 'Preventive Maintenance schedules plus Equipment Rental Attendance tracking that auto-calculates Periodic Invoices.' ),
				array( 'accounts', 'fa-scale-balanced', 'Trial Balance, P&L & Balance Sheet', 'Account Master, Journal Entries, Clickable Ledger vouchers, Day Book, Expenses + GST, Bank Reconciliation, and Financial Statements.' ),
				array( 'accounts', 'fa-receipt', 'GSTR-1, GSTR-2A, GSTR-3B & Import', 'GST Return summaries, Payment Mode reports, Birthday/Anniversary alerts, formula-safe CSV export & bulk Excel/CSV import templates.' ),
				array( 'hr', 'fa-users-gear', 'HR, Payroll, Leaves & Form 16', 'Monthly salary auto-calculation & printable slips, Manual Attendance, Paid/Unpaid Leave requests, Interview Schedule, Form 16 & Travel KM expense claims.' ),
				array( 'commerce', 'fa-store', 'Webshop, Loyalty, Resellers & Plans', 'Online store with Top Selling/Offer classifications, Coupons, Razorpay/COD, Order Tracking, Loyalty Points, Reseller KYC & Silver/Gold/Premier/Custom tenant plans.' ),
			);
			foreach ( $features as $f ) :
				?>
				<article class="pub-feature" data-cat="<?php echo esc_attr( $f[0] ); ?>" data-text="<?php echo esc_attr( strtolower( wp_strip_all_tags( $f[2] . ' ' . $f[3] ) ) ); ?>">
					<div class="pub-feature-head">
						<span class="pub-feature-icon"><i class="fa-solid <?php echo esc_attr( $f[1] ); ?>" aria-hidden="true"></i></span>
						<span><?php echo esc_html( strtoupper( $f[0] ) ); ?></span>
					</div>
					<h2><?php echo esc_html( $f[2] ); ?></h2>
					<p><?php echo esc_html( $f[3] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</section>

<?php elseif ( 'pricing' === $page_key ) : ?>
	<section class="pub-intro">
		<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span>Multi-Company Plans</p>
		<h1>Flexible SaaS packages for every service business.</h1>
		<p>Owner controls exact active features, user/branch limits, and validity dates per company — including Custom per-feature plans.</p>
	</section>

	<section class="pub-section">
		<div class="pub-plan-grid">
			<?php
			$plans = array(
				array( 'Silver', 'Core Operations', '₹1,499 / mo', array( 'Customer 360 & Appliances', 'Complaints & 6-Digit OTP', 'GST Billing & Inventory', 'Technician Portal (Privacy Locked)', 'Up to 15 Users · 2 Branches' ) ),
				array( 'Gold', 'Growth Suite', '₹2,999 / mo', array( 'Everything in Silver', 'AMC & Preventive Maintenance', 'Purchase, PO, GRN & Sales Orders', 'CRM Leads, HR & Payroll', 'GSTR & Financial Reports' ) ),
				array( 'Premier', 'Full Enterprise', '₹4,999 / mo', array( 'All 25 SaaS Modules Enabled', 'Dynamic Lead/Ticket Form Builders', 'BOM Production, Rental Periodic Billing', 'Online Webshop, Razorpay & Loyalty Points', 'Company Microsite & Reseller Ready' ) ),
				array( 'Custom', 'Owner Tailored', 'Custom', array( 'Toggle any of 25 modules on/off', 'Enable/disable Loyalty Points per client', 'Custom validity Start & Expiry dates', 'Custom User & Branch quotas', 'Managed privately by Platform Owner' ) ),
			);
			foreach ( $plans as $pl ) :
				?>
				<div class="pub-plan" style="padding:1.35rem;display:flex;flex-direction:column;gap:.85rem;">
					<div style="display:flex;justify-content:space-between;align-items:center;">
						<div>
							<span style="font-size:12px;font-weight:800;color:#9f4326;text-transform:uppercase;"><?php echo esc_html( $pl[1] ); ?></span>
							<h2 style="margin-top:2px;"><?php echo esc_html( $pl[0] ); ?></h2>
						</div>
						<strong style="font-size:1.15rem;color:var(--ad-text);white-space:nowrap;"><?php echo esc_html( $pl[2] ); ?></strong>
					</div>
					<ul style="list-style:none;display:grid;gap:6px;color:var(--ad-muted);font-size:14px;">
						<?php foreach ( $pl[3] as $pt ) : ?>
							<li><i class="fa-solid fa-circle-check" style="color:#10b981;margin-right:6px;" aria-hidden="true"></i><?php echo esc_html( $pt ); ?></li>
						<?php endforeach; ?>
					</ul>
					<a class="pub-button pub-primary" style="margin-top:auto;" href="<?php echo esc_url( add_query_arg( array( 'ad_page' => 'register', 'plan' => strtolower( $pl[0] ) ), $home_url ) ); ?>">
						<?php esc_html_e( 'Start Free Trial', 'ad-universe' ); ?>
					</a>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

<?php elseif ( 'guide' === $page_key ) : ?>
	<section class="pub-intro">
		<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span>Workspace Guide</p>
		<h1>How AD Universe connects every department cleanly.</h1>
		<p>Every portal uses the same clean Left-Side Menu architecture with strict role and tenant boundaries.</p>
	</section>
	<section class="pub-section" style="display:grid;gap:14px;">
		<div class="pub-guide-row" style="padding:1.1rem;">
			<span class="pub-feature-icon"><i class="fa-solid fa-1" aria-hidden="true"></i></span>
			<div><h3>Customer 360 &amp; Appliance Registration</h3><p>Capture customer contacts, multi-addresses, credit limits, and register each RO/appliance with serial number, photo, and warranty date.</p></div>
		</div>
		<div class="pub-guide-row" style="padding:1.1rem;">
			<span class="pub-feature-icon"><i class="fa-solid fa-2" aria-hidden="true"></i></span>
			<div><h3>Private Technician Dispatch &amp; 6-Digit OTP</h3><p>Technicians see only their own assigned tickets (commission stays hidden on its separate menu page). Completing work triggers a 6-digit OTP visible to the customer.</p></div>
		</div>
		<div class="pub-guide-row" style="padding:1.1rem;">
			<span class="pub-feature-icon"><i class="fa-solid fa-3" aria-hidden="true"></i></span>
			<div><h3>Approval-Gated Spare Parts -> Stock -> GST Bill</h3><p>Parts logged by technicians enter Pending Approval without changing stock. Only once Admin approves does stock deduct and customer billing unlock.</p></div>
		</div>
		<div class="pub-guide-row" style="padding:1.1rem;">
			<span class="pub-feature-icon"><i class="fa-solid fa-4" aria-hidden="true"></i></span>
			<div><h3>Accounting, GSTR &amp; Payroll Sync</h3><p>Invoices, Split Payments, Purchases, Rental Attendance, and Payroll flow cleanly into Ledgers, Trial Balance, P&amp;L, Balance Sheet, and GSTR summaries.</p></div>
		</div>
	</section>

<?php elseif ( 'register' === $page_key ) : ?>
	<section class="pub-intro">
		<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span>Onboarding</p>
		<h1><?php echo 'reseller' === $reg_type ? esc_html__( 'Become an AD Universe Reseller Partner', 'ad-universe' ) : esc_html__( 'Start Your 14-Day Free Company Trial', 'ad-universe' ); ?></h1>
		<p><?php echo 'reseller' === $reg_type ? esc_html__( 'Submit KYC and payout bank details to receive your approved Reseller Code and referral commission.', 'ad-universe' ) : esc_html__( 'Launch an isolated multi-portal company workspace with Customer 360, Billing, CRM, Technician Ops & Webshop.', 'ad-universe' ); ?></p>
		<div class="pub-actions">
			<a class="pub-button <?php echo 'reseller' !== $reg_type ? 'pub-primary' : 'pub-secondary'; ?>" href="<?php echo esc_url( add_query_arg( 'ad_page', 'register', $home_url ) ); ?>"><?php esc_html_e( 'Free Company Trial', 'ad-universe' ); ?></a>
			<a class="pub-button <?php echo 'reseller' === $reg_type ? 'pub-primary' : 'pub-secondary'; ?>" href="<?php echo esc_url( add_query_arg( array( 'ad_page' => 'register', 'type' => 'reseller' ), $home_url ) ); ?>"><?php esc_html_e( 'Reseller KYC Signup', 'ad-universe' ); ?></a>
		</div>
	</section>

	<section class="pub-section">
		<?php if ( 'reseller' === $reg_type ) : ?>
			<form class="ad-erp-form" style="max-width:720px;" onsubmit="return ADUniverseUI.submitPublicForm(event, 'ad_public_reseller_signup', 'pubRegFeedback')">
				<label class="universe-form-field"><span>Full Name *</span><input type="text" name="full_name" class="clean-input" placeholder="Your Full Name" required></label>
				<label class="universe-form-field"><span>Partner / Agency Name *</span><input type="text" name="company_name" class="clean-input" placeholder="Agency or Business Name" required></label>
				<label class="universe-form-field"><span>Business Email *</span><input type="email" name="email" class="clean-input" placeholder="partner@company.com" required></label>
				<label class="universe-form-field"><span>10-Digit Mobile *</span><input type="tel" name="mobile" class="clean-input" placeholder="Mobile Number" required></label>
				<label class="universe-form-field"><span>PAN or GSTIN (KYC)</span><input type="text" name="pan_gstin" class="clean-input" placeholder="Optional PAN/GSTIN"></label>
				<label class="universe-form-field"><span>Bank Name</span><input type="text" name="bank_name" class="clean-input" placeholder="Bank Name"></label>
				<label class="universe-form-field"><span>Bank Account Number</span><input type="text" name="account_no" class="clean-input" placeholder="Account No"></label>
				<label class="universe-form-field"><span>IFSC Code</span><input type="text" name="ifsc_code" class="clean-input" placeholder="IFSC"></label>
				<div class="ad-form-actions"><button type="submit" class="pub-button pub-primary"><?php esc_html_e( 'Submit Reseller KYC', 'ad-universe' ); ?></button></div>
			</form>
		<?php else : ?>
			<form class="ad-erp-form" style="max-width:720px;" onsubmit="return ADUniverseUI.submitPublicForm(event, 'ad_public_trial_signup', 'pubRegFeedback')">
				<label class="universe-form-field"><span>Company Name *</span><input type="text" name="company_name" class="clean-input" placeholder="e.g. PureWater Services" required></label>
				<label class="universe-form-field"><span>Owner / Admin Email *</span><input type="email" name="email" class="clean-input" placeholder="owner@company.com" required></label>
				<label class="universe-form-field"><span>10-Digit Contact No *</span><input type="tel" name="phone" class="clean-input" placeholder="Mobile Number" required></label>
				<label class="universe-form-field"><span>Country</span><input type="text" name="country" class="clean-input" value="India" placeholder="Country"></label>
				<label class="universe-form-field"><span>Select Trial Plan</span>
					<select name="package_tier" class="clean-input">
						<option value="silver">Silver Package (14-Day Free Trial)</option>
						<option value="gold">Gold Package (14-Day Free Trial)</option>
						<option value="premier">Premier Package (14-Day Free Trial)</option>
					</select>
				</label>
				<label class="universe-form-field"><span>Reseller Code (Optional)</span><input type="text" name="reseller_code" class="clean-input" placeholder="Optional Reseller Code"></label>
				<label class="universe-form-field" style="grid-column:1 / -1;"><span>Admin Password (Min 8 Chars) *</span><input type="password" name="password" class="clean-input" placeholder="Create strong password" required minlength="8"></label>
				<div class="ad-form-actions"><button type="submit" class="pub-button pub-primary"><?php esc_html_e( 'Create Free Trial Workspace', 'ad-universe' ); ?></button></div>
			</form>
		<?php endif; ?>
		<div id="pubRegFeedback" class="ad-booking-feedback" style="display:none;margin-top:14px;"></div>
	</section>

<?php elseif ( 'service' === $page_key ) : ?>
	<section class="pub-intro">
		<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span>Doorstep Service &amp; AMC</p>
		<h1>Book genuine RO purifier &amp; appliance care at your doorstep.</h1>
		<p>Schedule installation, filter replacement, membrane service, or AMC inspection across Vadodara with 6-digit OTP completion verification.</p>
		<div class="pub-actions">
			<button type="button" class="pub-button pub-primary" onclick="ADUniverseUI.openLoginModal('customer')"><?php esc_html_e( 'Customer Tracking Login', 'ad-universe' ); ?></button>
			<a class="pub-button pub-secondary" href="<?php echo esc_url( add_query_arg( 'ad_page', 'pricing', $home_url ) ); ?>"><?php esc_html_e( 'View SaaS Plans', 'ad-universe' ); ?></a>
		</div>
	</section>
	<section class="pub-section">
		<?php echo do_shortcode( '[ad_service_booking]' ); ?>
	</section>

<?php else : /* contact */ ?>
	<section class="pub-intro">
		<p class="pub-kicker"><span class="pub-kicker-rule" aria-hidden="true"></span>Contact &amp; Showroom</p>
		<h1>Talk with the AD Universe team in Vadodara.</h1>
		<p>Request a personalized CRM + ERP platform demo, reseller onboarding, or counter support at our Alkapuri &amp; Gotri Road service hub.</p>
		<div class="pub-actions">
			<a class="pub-button pub-primary" href="<?php echo esc_url( add_query_arg( 'ad_page', 'register', $home_url ) ); ?>"><?php esc_html_e( 'Request a free trial', 'ad-universe' ); ?></a>
			<a class="pub-button pub-secondary" href="<?php echo esc_url( add_query_arg( 'ad_page', 'service', $home_url ) ); ?>"><?php esc_html_e( 'Book Doorstep Service', 'ad-universe' ); ?></a>
		</div>
	</section>
	<section class="pub-section">
		<div class="pub-feature-grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr));">
			<article class="pub-feature">
				<div class="pub-feature-head"><span class="pub-feature-icon"><i class="fa-solid fa-phone" aria-hidden="true"></i></span><span>HELPLINE</span></div>
				<h2><?php echo esc_html( ad_universe_get_settings()['helpline'] ); ?></h2>
				<p>Mon–Sat, 9:30 AM – 7:30 PM IST for Sales, AMC &amp; Enterprise CRM onboarding.</p>
			</article>
			<article class="pub-feature">
				<div class="pub-feature-head"><span class="pub-feature-icon"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span><span>SHOWROOM &amp; HUB</span></div>
				<h2>Alkapuri &amp; Gotri Road</h2>
				<p>Vadodara, Gujarat 390021 · Genuine RO purifiers, filters &amp; doorstep dispatch hub.</p>
			</article>
			<article class="pub-feature">
				<div class="pub-feature-head"><span class="pub-feature-icon"><i class="fa-solid fa-rocket" aria-hidden="true"></i></span><span>LIVE DEMO</span></div>
				<h2>Launch Your Workspace</h2>
				<p>Start a 14-day free trial for your service &amp; billing team in under two minutes.</p>
			</article>
		</div>
	</section>
<?php endif; ?>
