<?php
/**
 * AD Universe Extended Workspace Panels (1-Feature-Per-Page Architecture):
 * Strict single-feature panes across CRM Leads, Purchase, Accounts, Store Settings,
 * Service & AMC Messaging, Master Hub (Country/State/City/Area & All Dropdown Masters),
 * Integrations, Subscriptions & Multi-Company Owner Feature-Lockout Console.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Suite_UI {

	/**
	 * Render extended Left-Rail panels (strictly 1 sub-pane active per panel).
	 *
	 * @param array<string,mixed> $data Full dashboard dataset.
	 * @param array<string,bool>  $tabs Visible panel map.
	 */
	public static function render_panels( string $portal_role, array $data, array $tabs, string $first_tab ): string {
		$companies    = $data['companies'] ?? array();
		$resellers    = $data['resellers'] ?? array();
		$leads        = $data['leads'] ?? array();
		$forms        = $data['custom_forms'] ?? array();
		$projects     = $data['projects'] ?? array();
		$suppliers    = $data['suppliers'] ?? array();
		$purchases    = $data['purchases'] ?? array();
		$ledgers      = $data['ledger_entries'] ?? array();
		$web_orders   = $data['web_orders'] ?? array();
		$customers    = $data['customers'] ?? array();
		$inventory    = $data['inventory'] ?? array();
		$invoices     = $data['invoices'] ?? array();
		$crm_masters  = $data['crm_masters'] ?? array();
		$amcs         = $data['amc'] ?? array();
		$pms          = $data['pm'] ?? array();
		$insts        = $data['installments'] ?? array();
		$service_msgs = $data['service_messages'] ?? array();
		$crow         = $data['company_row'] ?? array();
		$csettings    = json_decode( (string) ( $crow['settings_json'] ?? '{}' ), true ) ?: array();
		$msg_tpls     = is_array( $csettings['message_templates'] ?? null ) ? $csettings['message_templates'] : array();
		$features_now = $data['features'] ?? AD_Universe_Security::get_company_features( (int) ( $crow['id'] ?? 1 ) );

		$lead_sources  = AD_Universe_Security::get_master_choices( $crm_masters, 'complaint_source', array( 'Website', 'IndiaMart', 'Facebook Lead', 'WhatsApp', 'Phone Call', 'Referral' ) );
		$pay_modes     = AD_Universe_Security::get_master_choices( $crm_masters, 'payment_mode', array( 'Cash', 'UPI', 'Card', 'Bank Transfer', 'Razorpay Link' ) );
		$expense_types = AD_Universe_Security::get_master_choices( $crm_masters, 'expense_type', array( 'Operating Account', 'Travel / Fuel', 'Spare Purchase', 'Office Rent', 'Salary / Advance' ) );
		$cat_opts      = AD_Universe_Security::get_master_category_choices( $crm_masters );
		$brand_opts    = AD_Universe_Security::get_master_choices(
			$crm_masters,
			'brand',
			AD_Universe_Security::get_master_choices( $crm_masters, 'oem', array( 'AD Universe', 'Aquaguard', 'Kent', 'Pureit', 'Livpure', 'LG', 'Samsung' ) )
		);
		$hsn_opts      = AD_Universe_Security::get_master_choices( $crm_masters, 'hsn', array( '8421', '8516', '8415', '9987' ) );

		$cust_map = array();
		foreach ( $customers as $cu ) {
			$cust_map[ (int) $cu['id'] ] = $cu;
		}
		$amc_map = array();
		foreach ( $amcs as $am ) {
			$amc_map[ (int) $am['id'] ] = $am;
		}

		ob_start();
		?>
		<?php if ( isset( $tabs['companies'] ) ) : ?>
			<?php
			$owner_url    = AD_Universe_Security::get_hidden_owner_url();
			$active_co    = $companies[0] ?? $crow;
			$active_co_id = (int) ( $active_co['id'] ?? 1 );
			$active_co_f  = AD_Universe_Security::get_company_features( $active_co_id );
			?>
			<?php
			$usage_map   = $data['company_usage'] ?? array();
			$owner_plans = $data['subscription_plans'] ?? array();
			$owner_leads = $data['owner_leads'] ?? array();
			$trial_cnt   = count( array_filter( $companies, static fn( $c ) => ! empty( $c['is_trial'] ) || 'trial_14d' === (string) ( $c['billing_cycle'] ?? '' ) ) );
			$plat_rev    = array_sum( array_map( static fn( $u ) => (float) ( $u['revenue'] ?? 0 ), $usage_map ) );
			?>
			<section class="ad-erp-panel <?php echo 'companies' === $first_tab ? 'active' : ''; ?>" id="erpTab_companies">
				<div class="ad-white-card ad-erp-card ad-subpane" id="adOwnPaneUsage" hidden>
					<header class="adu-crm-directory-bar">
						<div>
							<h3 style="margin:0;"><?php esc_html_e( 'SaaS Platform Overview, Trial Pipeline & Tenant Usage', 'ad-universe-core' ); ?></h3>
							<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Monitor active workspaces, 14-day all-feature free trials, member quotas, revenue, convert trials & wipe/delete trial data.', 'ad-universe-core' ); ?></p>
						</div>
					</header>
					<div class="ad-kpi-grid" style="margin-bottom:16px;">
						<div class="ad-kpi-card"><span><?php esc_html_e( 'Total Companies', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $companies ) ); ?></strong></div>
						<div class="ad-kpi-card"><span><?php esc_html_e( 'Active Free Trials', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $trial_cnt ); ?></strong></div>
						<div class="ad-kpi-card"><span><?php esc_html_e( 'Custom Plans', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $owner_plans ) ); ?></strong></div>
						<div class="ad-kpi-card"><span><?php esc_html_e( 'SaaS Inquiries', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $owner_leads ) ); ?></strong></div>
						<div class="ad-kpi-card"><span><?php esc_html_e( 'Total SaaS Volume', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $plat_rev, 0 ) ); ?></strong></div>
					</div>
					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>Company &amp; Slug URL</th><th>Tier / Cycle</th><th>Usage (Cust · Jobs · Active Seats · Errors)</th><th>Expires</th><th>Trial Conversion &amp; Actions</th></tr></thead>
							<tbody>
								<?php foreach ( $companies as $co ) : ?>
									<?php
									$tcid   = (int) $co['id'];
									$uinfo  = $usage_map[ $tcid ] ?? array();
									$cslug  = (string) ( $co['company_slug'] ?? 'company-' . $tcid );
									$is_trl = ! empty( $co['is_trial'] ) || 'trial_14d' === (string) ( $co['billing_cycle'] ?? '' );
									$used_s = (int) ( $uinfo['active_seats'] ?? $uinfo['technicians'] ?? 0 );
									$lim_s  = (int) ( $uinfo['seat_limit'] ?? $co['max_users'] ?? 100 );
									$err_n  = (int) ( $uinfo['error_logs'] ?? 0 );
									?>
									<tr>
										<td>
											<strong><?php echo esc_html( (string) $co['name'] ); ?></strong> (<code><?php echo esc_html( (string) $co['company_code'] ); ?></code>)
											<br><small>URL: <a href="<?php echo esc_url( home_url( '/' . $cslug . '/crm' ) ); ?>" target="_blank" rel="noopener">/<?php echo esc_html( $cslug ); ?>/crm</a></small>
										</td>
										<td>
											<span class="ad-dispatch-pill <?php echo $is_trl ? 'warn' : 'good'; ?>"><?php echo $is_trl ? esc_html__( '14-Day Trial', 'ad-universe-core' ) : esc_html__( 'Active Paid', 'ad-universe-core' ); ?></span>
											<br><small><?php echo esc_html( strtoupper( (string) $co['package_tier'] ) ); ?></small>
										</td>
										<td>
											<small>
												Cust: <strong><?php echo (int) ( $uinfo['customers'] ?? 0 ); ?></strong> ·
												Jobs: <strong><?php echo (int) ( $uinfo['complaints'] ?? 0 ); ?></strong> ·
												Seats: <strong><?php echo $used_s; ?>/<?php echo $lim_s; ?></strong> ·
												Errors: <strong style="color:<?php echo $err_n > 0 ? '#b91c1c' : 'inherit'; ?>;"><?php echo $err_n; ?></strong>
											</small>
										</td>
										<td><small><?php echo esc_html( substr( (string) ( $co['valid_until'] ?? '' ), 0, 10 ) ); ?></small></td>
										<td style="display:flex;gap:6px;flex-wrap:wrap;">
											<button type="button" class="cat-chip active" onclick="ADERP.openConvertTrialModal(<?php echo (int) $tcid; ?>)"><?php echo $is_trl ? esc_html__( 'Convert to Paid / Activate Plan', 'ad-universe-core' ) : esc_html__( 'Upgrade / Change Plan', 'ad-universe-core' ); ?></button>
											<button type="button" class="cat-chip" onclick="ADERP.editCompanyFeatures(<?php echo (int) $tcid; ?>)"><?php esc_html_e( 'Features', 'ad-universe-core' ); ?></button>
											<button type="button" class="cat-chip" onclick="ADERP.loadCompanyToEdit(<?php echo (int) $tcid; ?>)"><?php esc_html_e( 'Edit Limits', 'ad-universe-core' ); ?></button>
											<button type="button" class="cat-chip" style="color:#b91c1c;" onclick="ADERP.openResetCompanyModal(<?php echo (int) $tcid; ?>)"><?php esc_html_e( 'Reset Company Data', 'ad-universe-core' ); ?></button>
											<?php if ( $is_trl && $tcid > 1 ) : ?>
												<button type="button" class="cat-chip" style="color:#b91c1c;" onclick="if(confirm('Delete trial workspace and all its data?'))ADERP.call('delete_trial_company',{company_id:<?php echo (int) $tcid; ?>,confirm_phrase:'DELETE-TRIAL'})"><?php esc_html_e( 'Delete Trial', 'ad-universe-core' ); ?></button>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adOwnPanePlans" hidden>
					<header class="adu-crm-directory-bar">
						<div>
							<h3 style="margin:0;"><?php esc_html_e( 'Custom Subscription Plan Builder (Master)', 'ad-universe-core' ); ?></h3>
							<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Create custom SaaS packages with active member limits, validity days, pricing & allowed module checkboxes.', 'ad-universe-core' ); ?></p>
						</div>
					</header>
					<form class="ad-erp-form" id="adOwnerPlanForm" onsubmit="return ADERP.submit(event, 'save_subscription_plan')">
						<input type="hidden" name="plan_id" id="adOwnerPlanIdInput" value="">
						<label class="universe-form-field"><span><?php esc_html_e( 'Plan Name *', 'ad-universe-core' ); ?></span><input type="text" name="plan_name" id="adOwnerPlanNameInput" class="clean-input" placeholder="e.g. Growth 10 Seats" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Plan Code', 'ad-universe-core' ); ?></span><input type="text" name="plan_code" id="adOwnerPlanCodeInput" class="clean-input" placeholder="Auto or PLAN-CUSTOM"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Active Member Limit (CRM+Billing+Tech) *', 'ad-universe-core' ); ?></span><input type="number" min="1" name="max_users" id="adOwnerPlanUsersInput" class="clean-input" value="5" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Max Branches', 'ad-universe-core' ); ?></span><input type="number" min="1" name="max_branches" id="adOwnerPlanBranchesInput" class="clean-input" value="2"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Duration (Days)', 'ad-universe-core' ); ?></span><input type="number" min="1" name="duration_days" id="adOwnerPlanDaysInput" class="clean-input" value="365"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Annual Price (₹)', 'ad-universe-core' ); ?></span><input type="number" min="0" step="1" name="price_annual" id="adOwnerPlanPriceInput" class="clean-input" value="9999"></label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Description', 'ad-universe-core' ); ?></span><input type="text" name="description" id="adOwnerPlanDescInput" class="clean-input" placeholder="Short summary shown to clients"></label>
						<div class="ad-subbox" style="grid-column:1 / -1;">
							<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
								<strong style="font-size:12.5px;"><?php esc_html_e( 'Allowed Modules in This Plan:', 'ad-universe-core' ); ?></strong>
								<div style="display:flex;gap:6px;">
									<button type="button" class="cat-chip" onclick="document.querySelectorAll('#adOwnerPlanFeatureBoxes input[type=checkbox]').forEach(c=>c.checked=true)">Select All</button>
									<button type="button" class="cat-chip" onclick="document.querySelectorAll('#adOwnerPlanFeatureBoxes input[type=checkbox]').forEach(c=>c.checked=false)">Clear All</button>
								</div>
							</div>
							<div id="adOwnerPlanFeatureBoxes" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px;font-size:12.5px;">
								<?php foreach ( AD_Universe_Security::get_all_feature_keys() as $fk => $flbl ) : ?>
									<label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:6px 8px;border:1px solid var(--ad-border);border-radius:8px;background:var(--ad-surface);">
										<input type="checkbox" name="features[<?php echo esc_attr( $fk ); ?>]" value="1" data-plan-feat="<?php echo esc_attr( $fk ); ?>" checked>
										<span><?php echo esc_html( $flbl ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
						<div class="ad-form-actions">
							<button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Custom Plan', 'ad-universe-core' ); ?></button>
							<button type="button" class="cat-chip" onclick="document.getElementById('adOwnerPlanForm').reset();document.getElementById('adOwnerPlanIdInput').value='';"><?php esc_html_e( 'New Plan', 'ad-universe-core' ); ?></button>
						</div>
					</form>
					<div class="ad-table-scroll" style="margin-top:16px;">
						<table class="ad-erp-table is-compact">
							<thead><tr><th>Code</th><th>Plan Name</th><th>Member Limit</th><th>Validity</th><th>Price (₹)</th><th>Enabled Modules</th><th>Actions</th></tr></thead>
							<tbody>
								<?php if ( empty( $owner_plans ) ) : ?>
									<tr><td colspan="7"><?php esc_html_e( 'No custom plans created yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $owner_plans as $pl ) : ?>
										<?php
										$p_feats = json_decode( (string) ( $pl['features_json'] ?? '{}' ), true ) ?: array();
										$on_cnt  = count( array_filter( $p_feats ) );
										?>
										<tr>
											<td><strong><?php echo esc_html( (string) $pl['plan_code'] ); ?></strong></td>
											<td><strong><?php echo esc_html( (string) $pl['plan_name'] ); ?></strong><br><small><?php echo esc_html( (string) ( $pl['description'] ?? '' ) ); ?></small></td>
											<td><span class="ad-status-pill"><?php echo (int) $pl['max_users']; ?> Seats</span></td>
											<td><small><?php echo (int) $pl['duration_days']; ?> days</small></td>
											<td><strong>&#8377;<?php echo esc_html( number_format( (float) $pl['price_annual'], 0 ) ); ?></strong></td>
											<td><small><?php echo (int) $on_cnt; ?> modules enabled</small></td>
											<td style="display:flex;gap:6px;">
												<button type="button" class="cat-chip active" onclick="ADERP.loadPlanToEdit(<?php echo esc_attr( wp_json_encode( $pl ) ); ?>)">Edit</button>
												<button type="button" class="cat-chip" onclick="ADERP.call('delete_subscription_plan',{plan_id:<?php echo (int) $pl['id']; ?>})">Delete</button>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adOwnPaneOwnerLeads" hidden>
					<header class="adu-crm-directory-bar">
						<div>
							<h3 style="margin:0;"><?php esc_html_e( 'Owner Separate SaaS Lead & Inquiry CRM', 'ad-universe-core' ); ?></h3>
							<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Private software sales & onboarding inquiries — strictly isolated from client company CRM leads.', 'ad-universe-core' ); ?></p>
						</div>
					</header>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_owner_lead')">
						<label class="universe-form-field"><span><?php esc_html_e( 'Business / Company Name *', 'ad-universe-core' ); ?></span><input type="text" name="company_name" class="clean-input" placeholder="e.g. PureDrop RO Surat" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Contact Person *', 'ad-universe-core' ); ?></span><input type="text" name="contact_name" class="clean-input" placeholder="Owner / Director Name" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Mobile Number *', 'ad-universe-core' ); ?></span><input type="tel" name="mobile" class="clean-input" placeholder="10-Digit Mobile" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Email', 'ad-universe-core' ); ?></span><input type="email" name="email" class="clean-input" placeholder="lead@company.com"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'City', 'ad-universe-core' ); ?></span><input type="text" name="city" class="clean-input" placeholder="City / Region"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Lead Source', 'ad-universe-core' ); ?></span><select name="source" class="clean-input"><option value="Website">Website</option><option value="WhatsApp">WhatsApp</option><option value="Reseller">Reseller Partner</option><option value="Referral">Referral</option></select></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Interested Plan', 'ad-universe-core' ); ?></span><input type="text" name="interested_plan" class="clean-input" value="Premier"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Follow-Up Date', 'ad-universe-core' ); ?></span><input type="date" name="next_followup" class="clean-input"></label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Inquiry Notes', 'ad-universe-core' ); ?></span><input type="text" name="notes" class="clean-input" placeholder="Requirement summary, team size, branch count"></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Add Owner SaaS Inquiry', 'ad-universe-core' ); ?></button></div>
					</form>
					<div class="ad-table-scroll" style="margin-top:16px;">
						<table class="ad-erp-table is-compact">
							<thead><tr><th>Code</th><th>Company &amp; Contact</th><th>Source &amp; Plan</th><th>Stage</th><th>Actions</th></tr></thead>
							<tbody>
								<?php if ( empty( $owner_leads ) ) : ?>
									<tr><td colspan="5"><?php esc_html_e( 'No SaaS buyer leads yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $owner_leads as $ol ) : ?>
										<tr>
											<td><strong><?php echo esc_html( (string) $ol['lead_code'] ); ?></strong></td>
											<td><strong><?php echo esc_html( (string) $ol['company_name'] ); ?></strong><br><small><?php echo esc_html( (string) $ol['contact_name'] . ' · ' . $ol['mobile'] ); ?></small></td>
											<td><small><?php echo esc_html( (string) $ol['source'] . ' · ' . $ol['interested_plan'] ); ?></small></td>
											<td><span class="ad-status-pill"><?php echo esc_html( (string) $ol['stage'] ); ?></span></td>
											<td style="display:flex;gap:6px;flex-wrap:wrap;">
												<?php if ( empty( $ol['trial_company_id'] ) ) : ?>
													<button type="button" class="cat-chip active" onclick="ADERP.call('convert_owner_lead_to_trial',{lead_id:<?php echo (int) $ol['id']; ?>})"><?php esc_html_e( 'Activate 14-Day Trial', 'ad-universe-core' ); ?></button>
												<?php else : ?>
													<span class="ad-dispatch-pill good">Trial Co #<?php echo (int) $ol['trial_company_id']; ?></span>
												<?php endif; ?>
												<button type="button" class="cat-chip" onclick="ADERP.call('update_owner_lead',{lead_id:<?php echo (int) $ol['id']; ?>,stage:'Demo Scheduled'})">Demo</button>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane active" id="adOwnPaneFeatures">
					<header class="adu-crm-directory-bar">
						<div>
							<h3 style="margin:0;"><?php esc_html_e( 'Owner Feature Control & Company Permissions Matrix', 'ad-universe-core' ); ?></h3>
							<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Uncheck any feature below and Save — that feature immediately disappears from the company menu and is blocked on API requests.', 'ad-universe-core' ); ?></p>
						</div>
					</header>
					<div class="ad-subbox" style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;">
						<div>
							<strong style="font-size:12.5px;display:block;"><?php esc_html_e( 'Direct Private Owner Portal Login Link:', 'ad-universe-core' ); ?></strong>
							<code style="font-size:12px;word-break:break-all;"><?php echo esc_html( $owner_url ); ?></code>
						</div>
						<button type="button" class="cat-chip active" onclick="ADUniverseUI.copyText('<?php echo esc_js( $owner_url ); ?>')"><?php esc_html_e( 'Copy Owner Link', 'ad-universe-core' ); ?></button>
					</div>
					<form class="ad-erp-form" id="adOwnerFeaturesForm" onsubmit="return ADERP.submit(event, 'update_company_features')">
						<label class="universe-form-field" style="grid-column:1 / -1;">
							<span><?php esc_html_e( 'Select Company to Control Features *', 'ad-universe-core' ); ?></span>
							<select name="company_id" id="adOwnerFeatureCompanySel" class="clean-input" onchange="ADERP.loadOwnerCompanyMatrix(this)">
								<?php foreach ( $companies as $co ) : ?>
									<?php $co_feats = AD_Universe_Security::get_company_features( (int) $co['id'] ); ?>
									<option value="<?php echo (int) $co['id']; ?>" data-tier="<?php echo esc_attr( (string) $co['package_tier'] ); ?>" data-features="<?php echo esc_attr( wp_json_encode( $co_feats ) ); ?>" <?php selected( $active_co_id, (int) $co['id'] ); ?>>
										<?php echo esc_html( '#' . $co['id'] . ' · ' . $co['name'] . ' (' . strtoupper( (string) $co['package_tier'] ) . ')' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</label>
						<div class="ad-subbox" style="grid-column:1 / -1;">
							<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
								<strong style="font-size:12.5px;"><?php esc_html_e( 'Allowed Features (Unchecked = Hidden & Blocked for Tenant Users & Admin):', 'ad-universe-core' ); ?></strong>
								<div style="display:flex;gap:6px;flex-wrap:wrap;">
									<button type="button" class="cat-chip" onclick="ADERP.toggleAllOwnerFeatures(true)"><?php esc_html_e( 'Allow All', 'ad-universe-core' ); ?></button>
									<button type="button" class="cat-chip" onclick="ADERP.toggleAllOwnerFeatures(false)"><?php esc_html_e( 'Clear All', 'ad-universe-core' ); ?></button>
								</div>
							</div>
							<div id="adOwnerFeatureCheckboxes" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;font-size:12.5px;">
								<?php foreach ( AD_Universe_Security::get_all_feature_keys() as $fk => $flbl ) : ?>
									<label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:6px 8px;border:1px solid var(--ad-border);border-radius:8px;background:var(--ad-surface);">
										<input type="checkbox" name="features[<?php echo esc_attr( $fk ); ?>]" value="1" data-owner-feat="<?php echo esc_attr( $fk ); ?>" <?php checked( ! empty( $active_co_f[ $fk ] ) ); ?>>
										<span><?php echo esc_html( $flbl ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
						<div class="ad-form-actions">
							<button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Company Feature Permissions', 'ad-universe-core' ); ?></button>
						</div>
					</form>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adOwnPaneSave" hidden>
					<h3><?php esc_html_e( 'Create or Edit Client Company & Member Limits', 'ad-universe-core' ); ?></h3>
					<p class="service-sub"><?php esc_html_e( 'Provision new tenant companies, select an existing company to edit member seat limits, apply Custom Plans & reset/delete trial workspaces.', 'ad-universe-core' ); ?></p>
					<div class="ad-subbox" style="margin-bottom:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
						<strong style="font-size:12.5px;"><?php esc_html_e( 'Load Existing Company to Edit:', 'ad-universe-core' ); ?></strong>
						<select id="adOwnerEditCompanyPicker" class="clean-input" style="max-width:340px;" onchange="if(this.value){ADERP.loadCompanyToEdit(Number(this.value));}else{ADERP.resetCompanyForm();}">
							<option value=""><?php esc_html_e( '+ Create New Company (Blank Form)', 'ad-universe-core' ); ?></option>
							<?php foreach ( $companies as $co ) : ?>
								<option value="<?php echo (int) $co['id']; ?>"><?php echo esc_html( '#' . $co['id'] . ' · ' . $co['name'] . ' (' . $co['company_code'] . ' · ' . ( $co['max_users'] ?? 100 ) . ' seats)' ); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="button" class="cat-chip active" onclick="ADERP.resetCompanyForm()"><?php esc_html_e( '+ New Company', 'ad-universe-core' ); ?></button>
					</div>
					<script>window.AD_OWNER_COMPANIES = <?php echo wp_json_encode( $companies, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;</script>
					<form class="ad-erp-form" id="adOwnerSaveCompanyForm" onsubmit="return ADERP.submit(event, 'save_company')">
						<div data-ad-form-msg class="ad-booking-feedback" role="status" style="display:none;grid-column:1 / -1;"></div>
						<div id="adOwnerCompanyModeBanner" class="ad-subbox" style="grid-column:1 / -1;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;border-left:4px solid #800020;">
							<div>
								<strong id="adOwnerCompanyModeTitle"><?php esc_html_e( 'Mode: Create New Company (Fresh Auto-Increment ID)', 'ad-universe-core' ); ?></strong>
								<div class="service-sub" id="adOwnerCompanyModeSub" style="margin:2px 0 0;font-size:12px;"><?php esc_html_e( 'Submitting this form creates a brand-new isolated tenant workspace without modifying any existing company.', 'ad-universe-core' ); ?></div>
							</div>
							<button type="button" class="cat-chip" id="adOwnerCancelEditBtn" hidden onclick="ADERP.resetCompanyForm()"><?php esc_html_e( 'Cancel Edit / Create New', 'ad-universe-core' ); ?></button>
						</div>
						<input type="hidden" name="company_id" id="adOwnerEditCompanyId" value="">
						<input type="hidden" name="save_mode" id="adOwnerCompanySaveMode" value="create">
						<label class="universe-form-field"><span><?php esc_html_e( 'Company Name *', 'ad-universe-core' ); ?></span><input type="text" name="name" class="clean-input" placeholder="e.g. AquaCare Solutions" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Company Code (Auto if Blank)', 'ad-universe-core' ); ?></span><input type="text" name="company_code" class="clean-input" placeholder="e.g. CO-AQUA01 (optional)"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Workspace URL Slug (/slug/)', 'ad-universe-core' ); ?></span><input type="text" name="company_slug" class="clean-input" placeholder="e.g. aquacare-vadodara"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Admin Email *', 'ad-universe-core' ); ?></span><input type="email" name="owner_email" class="clean-input" placeholder="admin@company.com" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Contact Mobile', 'ad-universe-core' ); ?></span><input type="tel" name="phone" class="clean-input" placeholder="10-digit mobile"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Package Plan Tier', 'ad-universe-core' ); ?></span>
							<select name="package_tier" class="clean-input">
								<option value="silver">Silver Package</option>
								<option value="gold">Gold Package</option>
								<option value="premier">Premier Package</option>
								<option value="custom">Custom Feature Plan</option>
							</select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Apply Custom Plan Builder Template', 'ad-universe-core' ); ?></span>
							<select name="plan_id" class="clean-input">
								<option value="0"><?php esc_html_e( 'None (Use Tier / Manual)', 'ad-universe-core' ); ?></option>
								<?php foreach ( $owner_plans as $pl ) : ?>
									<option value="<?php echo (int) $pl['id']; ?>"><?php echo esc_html( $pl['plan_name'] . ' (' . $pl['max_users'] . ' seats)' ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Billing Cycle / Trial', 'ad-universe-core' ); ?></span>
							<select name="billing_cycle" class="clean-input">
								<option value="monthly">Monthly Subscription</option>
								<option value="annual">Annual Subscription</option>
								<option value="trial_14d">14-Day Free Trial</option>
							</select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Max Active Members (Unified Pool) *', 'ad-universe-core' ); ?></span><input type="number" min="1" name="max_users" class="clean-input" value="100" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Max Branches', 'ad-universe-core' ); ?></span><input type="number" min="1" name="max_branches" class="clean-input" value="5" required></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Company Status', 'ad-universe-core' ); ?></span>
							<select name="status" class="clean-input"><option value="active">Active</option><option value="suspended">Suspended</option></select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Valid From', 'ad-universe-core' ); ?></span><input type="datetime-local" name="valid_from" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m-d\TH:i' ) ); ?>"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Valid Until', 'ad-universe-core' ); ?></span><input type="datetime-local" name="valid_until" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m-d\TH:i', strtotime( '+1 year' ) ) ); ?>"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'New Admin Username (Optional)', 'ad-universe-core' ); ?></span><input type="text" name="admin_username" class="clean-input" placeholder="Create login username"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'New Admin Password (8+ Chars)', 'ad-universe-core' ); ?></span><input type="password" name="admin_password" class="clean-input" placeholder="Minimum 8 characters"></label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Owner CRM Notes', 'ad-universe-core' ); ?></span><input type="text" name="notes" class="clean-input" placeholder="Account notes, custom SLA or billing contact"></label>
						<label style="display:flex;align-items:center;gap:8px;font-weight:700;"><input type="checkbox" name="is_trial" value="1"> <?php esc_html_e( 'Mark as 14-Day Free Trial', 'ad-universe-core' ); ?></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save / Update Company & Limits', 'ad-universe-core' ); ?></button></div>
					</form>

					<hr class="universe-divider" style="margin:22px 0;border:0;border-top:1px solid var(--ad-border);">
					<h3 style="color:#b91c1c;margin-top:0;"><?php esc_html_e( 'Safe Company Data Reset (Keep Company Code, Plan & Primary Admin Login)', 'ad-universe-core' ); ?></h3>
					<p class="service-sub"><?php esc_html_e( 'Clears ALL operational records (technicians, staff, customers, appliances, complaints, bills, spare stock, commissions & logs) for fresh client handover while preserving only the Company record, Plan Settings & primary Company Admin login.', 'ad-universe-core' ); ?></p>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'reset_company_data')">
						<label class="universe-form-field"><span><?php esc_html_e( 'Company to Reset *', 'ad-universe-core' ); ?></span>
							<select name="company_id" class="clean-input" required>
								<?php foreach ( $companies as $co ) : ?>
									<option value="<?php echo (int) $co['id']; ?>"><?php echo esc_html( '#' . $co['id'] . ' · ' . $co['name'] . ' (Code: ' . $co['company_code'] . ')' ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Type Exact Company Code to Confirm *', 'ad-universe-core' ); ?></span><input type="text" name="confirm_code" class="clean-input" placeholder="e.g. ADU-001 or CO-XXXXXX" required autocomplete="off"></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill" style="background:#b91c1c;"><?php esc_html_e( 'Reset Company Data', 'ad-universe-core' ); ?></button></div>
					</form>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adOwnPaneList" hidden>
					<h3><?php esc_html_e( 'Registered Tenant Companies & Active Seat Usage', 'ad-universe-core' ); ?></h3>
					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>ID / Code</th><th>Company &amp; Slug</th><th>Plan &amp; Billing</th><th>Active Seats / Branches</th><th>Validity Window</th><th>Status</th><th>Actions</th></tr></thead>
							<tbody>
								<?php foreach ( $companies as $co ) : ?>
									<?php
									$tcid   = (int) $co['id'];
									$uinfo  = $usage_map[ $tcid ] ?? array();
									$cslug  = (string) ( $co['company_slug'] ?? 'company-' . $tcid );
									$is_trl = ! empty( $co['is_trial'] ) || 'trial_14d' === (string) ( $co['billing_cycle'] ?? '' );
									$used_s = (int) ( $uinfo['active_seats'] ?? 0 );
									$lim_s  = (int) ( $co['max_users'] ?? 100 );
									?>
									<tr>
										<td><strong>#<?php echo esc_html( (string) $co['id'] ); ?> · <?php echo esc_html( (string) $co['company_code'] ); ?></strong></td>
										<td>
											<?php echo esc_html( (string) $co['name'] ); ?><br>
											<small>
												<a href="<?php echo esc_url( home_url( '/' . $cslug . '/admin' ) ); ?>" target="_blank" rel="noopener noreferrer" style="color:var(--ad-accent,#b55132);font-weight:700;">/<?php echo esc_html( $cslug ); ?>/admin &#8599;</a>
												· <a href="<?php echo esc_url( home_url( '/' . $cslug . '/' ) ); ?>" target="_blank" rel="noopener noreferrer">/<?php echo esc_html( $cslug ); ?>/ &#8599;</a>
												· <?php echo esc_html( (string) $co['owner_email'] ); ?>
											</small>
										</td>
										<td><span class="ad-status-pill"><?php echo esc_html( strtoupper( (string) $co['package_tier'] ) ); ?></span></td>
										<td><strong><?php echo $used_s; ?> / <?php echo $lim_s; ?> Seats</strong><br><small><?php echo (int) ( $co['max_branches'] ?? 5 ); ?> Branches</small></td>
										<td><small><?php echo esc_html( substr( (string) $co['valid_from'], 0, 10 ) ); ?> to <?php echo esc_html( substr( (string) $co['valid_until'], 0, 10 ) ); ?></small></td>
										<td><span class="ad-dispatch-pill <?php echo $is_trl ? 'warn' : 'good'; ?>"><?php echo $is_trl ? esc_html__( '14-Day Trial', 'ad-universe-core' ) : esc_html__( 'Active Paid', 'ad-universe-core' ); ?></span></td>
										<td style="display:flex;gap:6px;flex-wrap:wrap;">
											<button type="button" class="cat-chip active" onclick="ADERP.openConvertTrialModal(<?php echo $tcid; ?>)"><?php echo $is_trl ? esc_html__( 'Convert to Paid / Activate Plan', 'ad-universe-core' ) : esc_html__( 'Change Plan', 'ad-universe-core' ); ?></button>
											<button type="button" class="cat-chip" onclick="ADERP.loadCompanyToEdit(<?php echo $tcid; ?>)"><?php esc_html_e( 'Edit Limits', 'ad-universe-core' ); ?></button>
											<button type="button" class="cat-chip" onclick="ADERP.editCompanyFeatures(<?php echo $tcid; ?>)"><?php esc_html_e( 'Permissions', 'ad-universe-core' ); ?></button>
											<button type="button" class="cat-chip" style="color:#b91c1c;" onclick="ADERP.openResetCompanyModal(<?php echo $tcid; ?>)"><?php esc_html_e( 'Reset Company Data', 'ad-universe-core' ); ?></button>
											<button type="button" class="cat-chip" onclick="ADERP.call('switch_inspect_company',{target_company_id:<?php echo $tcid; ?>})"><?php esc_html_e( 'Switch Scope', 'ad-universe-core' ); ?></button>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adOwnPaneResellers" hidden>
					<h3><?php esc_html_e( 'Reseller Partners & KYC Approvals', 'ad-universe-core' ); ?></h3>
					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>Code</th><th>Partner</th><th>PAN / GSTIN</th><th>Bank</th><th>Status</th><th>Decision</th></tr></thead>
							<tbody>
								<?php if ( empty( $resellers ) ) : ?>
									<tr><td colspan="6"><?php esc_html_e( 'No reseller KYC applications yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $resellers as $rs ) : ?>
										<tr>
											<td><strong><?php echo esc_html( (string) $rs['reseller_code'] ); ?></strong></td>
											<td><?php echo esc_html( (string) $rs['full_name'] . ' · ' . $rs['company_name'] ); ?><br><small><?php echo esc_html( (string) $rs['mobile'] ); ?></small></td>
											<td><?php echo esc_html( (string) ( $rs['pan_gstin'] ?: '—' ) ); ?></td>
											<td><small><?php echo esc_html( (string) ( $rs['bank_name'] . ' / ' . $rs['ifsc_code'] ) ); ?></small></td>
											<td><span class="ad-status-pill"><?php echo esc_html( (string) $rs['status'] ); ?></span></td>
											<td>
												<button type="button" class="cat-chip active" onclick="ADERP.call('decide_reseller',{reseller_id:<?php echo (int) $rs['id']; ?>,status:'Approved',commission_pct:15})">Approve 15%</button>
												<button type="button" class="cat-chip" onclick="ADERP.call('decide_reseller',{reseller_id:<?php echo (int) $rs['id']; ?>,status:'Rejected'})">Reject</button>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<?php $owner_logs = $data['audit_logs'] ?? array(); ?>
				<div class="ad-white-card ad-erp-card ad-subpane" id="adOwnPaneLogs" hidden>
					<header class="adu-crm-directory-bar">
						<div>
							<h3 style="margin:0;"><?php esc_html_e( 'Platform & Company Audit / Error Logs', 'ad-universe-core' ); ?></h3>
							<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Per-company actions, seat limit blocks, RBAC/login security errors & tenant audit trail.', 'ad-universe-core' ); ?></p>
						</div>
						<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
							<select id="adOwnerLogCompSel" class="clean-input" style="max-width:220px;" onchange="ADERP.filterOwnerLogs()">
								<option value="all"><?php esc_html_e( 'All Companies', 'ad-universe-core' ); ?></option>
								<?php foreach ( $companies as $co ) : ?>
									<option value="<?php echo (int) $co['id']; ?>"><?php echo esc_html( '#' . $co['id'] . ' · ' . $co['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<select id="adOwnerLogSevSel" class="clean-input" style="max-width:190px;" onchange="ADERP.filterOwnerLogs()">
								<option value="all"><?php esc_html_e( 'All Events & Errors', 'ad-universe-core' ); ?></option>
								<option value="errors"><?php esc_html_e( 'Warnings & Errors Only', 'ad-universe-core' ); ?></option>
							</select>
						</div>
					</header>
					<div class="ad-table-scroll">
						<table class="ad-erp-table is-compact" id="adOwnerLogsTable">
							<thead><tr><th>Company #</th><th>Timestamp</th><th>Severity / Role</th><th>Action Event</th><th>Details</th></tr></thead>
							<tbody>
								<?php if ( empty( $owner_logs ) ) : ?>
									<tr><td colspan="5"><?php esc_html_e( 'No audit events recorded yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $owner_logs as $lg ) : ?>
										<?php $sev = (string) ( $lg['severity'] ?? 'info' ); ?>
										<tr data-log-cid="<?php echo (int) ( $lg['company_id'] ?? 1 ); ?>" data-log-sev="<?php echo esc_attr( $sev ); ?>">
											<td><strong>#<?php echo (int) ( $lg['company_id'] ?? 1 ); ?></strong></td>
											<td><small><?php echo esc_html( (string) ( $lg['created_at'] ?? '' ) ); ?></small></td>
											<td>
												<span class="ad-dispatch-pill <?php echo 'error' === $sev ? 'danger' : ( 'warn' === $sev ? 'warn' : 'good' ); ?>"><?php echo esc_html( strtoupper( $sev ) ); ?></span>
												<br><small><?php echo esc_html( (string) ( $lg['portal_role'] ?? 'system' ) ); ?></small>
											</td>
											<td>
												<span class="ad-status-pill"><?php echo esc_html( 'COMPANY_DATA_RESET' === (string) ( $lg['action'] ?? '' ) ? 'Company Data Reset by Owner' : (string) ( $lg['action'] ?? '' ) ); ?></span>
											</td>
											<td><small><?php echo esc_html( (string) ( $lg['details'] ?? $lg['details_json'] ?? '' ) ); ?></small></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adOwnPaneProfile" hidden>
					<?php $cur_owner = function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null; ?>
					<header class="adu-crm-directory-bar">
						<div>
							<h3 style="margin:0;"><?php esc_html_e( 'Platform Owner Profile, Security & Password Settings', 'ad-universe-core' ); ?></h3>
							<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Change your master Platform Owner password, rotate single-use recovery key, or copy dedicated Owner Portal URLs.', 'ad-universe-core' ); ?></p>
						</div>
					</header>
					<div class="ad-subbox" style="margin-bottom:18px;">
						<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
							<div><small style="color:var(--ad-muted);display:block;"><?php esc_html_e( 'Owner Name', 'ad-universe-core' ); ?></small><strong><?php echo esc_html( (string) ( $cur_owner->display_name ?? 'Platform Owner' ) ); ?></strong></div>
							<div><small style="color:var(--ad-muted);display:block;"><?php esc_html_e( 'Owner User ID', 'ad-universe-core' ); ?></small><code><?php echo esc_html( (string) ( $cur_owner->user_login ?? 'owner' ) ); ?></code></div>
							<div><small style="color:var(--ad-muted);display:block;"><?php esc_html_e( 'Registered Email', 'ad-universe-core' ); ?></small><strong><?php echo esc_html( (string) ( $cur_owner->user_email ?? '' ) ); ?></strong></div>
						</div>
						<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:12px;padding-top:12px;border-top:1px solid var(--ad-border);">
							<small style="font-weight:700;"><?php esc_html_e( 'Dedicated Owner URLs:', 'ad-universe-core' ); ?></small>
							<code id="adOwnerDedicatedUrlPath"><?php echo esc_html( home_url( '/owner-portal' ) ); ?></code>
							<button type="button" class="cat-chip" onclick="ADUniverseUI.copyText(document.getElementById('adOwnerDedicatedUrlPath').textContent)"><?php esc_html_e( 'Copy /owner-portal', 'ad-universe-core' ); ?></button>
							<code id="adOwnerDedicatedUrlQuery"><?php echo esc_html( add_query_arg( 'ad_portal', 'owner', home_url( '/' ) ) ); ?></code>
							<button type="button" class="cat-chip" onclick="ADUniverseUI.copyText(document.getElementById('adOwnerDedicatedUrlQuery').textContent)"><?php esc_html_e( 'Copy ?ad_portal=owner', 'ad-universe-core' ); ?></button>
						</div>
					</div>

					<h4 style="margin:0 0 10px;"><?php esc_html_e( 'Change Platform Owner Password', 'ad-universe-core' ); ?></h4>
					<form class="ad-erp-form" id="adOwnerChangePassForm" onsubmit="return ADERP.submit(event, 'owner_change_password')">
						<label class="universe-form-field"><span><?php esc_html_e( 'Current Password *', 'ad-universe-core' ); ?></span><input type="password" name="current_password" class="clean-input" placeholder="Enter current password" required autocomplete="current-password"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'New Password (Min 8 Chars) *', 'ad-universe-core' ); ?></span><input type="password" name="new_password" class="clean-input" placeholder="Enter strong new password" required minlength="8" autocomplete="new-password"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Confirm New Password *', 'ad-universe-core' ); ?></span><input type="password" name="confirm_password" class="clean-input" placeholder="Re-enter new password" required minlength="8" autocomplete="new-password"></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Update Owner Password', 'ad-universe-core' ); ?></button></div>
					</form>

					<hr class="universe-divider" style="margin:22px 0;border:0;border-top:1px solid var(--ad-border);">
					<h4 style="margin:0 0 6px;"><?php esc_html_e( 'Offline / Admin Password Recovery Key', 'ad-universe-core' ); ?></h4>
					<p class="service-sub" style="margin:0 0 12px;"><?php esc_html_e( 'Generate a fresh one-time Recovery Key (ADRK-...) for offline password resets on /owner-portal if SMTP email is unavailable.', 'ad-universe-core' ); ?></p>
					<button type="button" class="cat-chip active" onclick="ADERP.rotateOwnerRecoveryKey()"><?php esc_html_e( 'Generate New One-Time Recovery Key', 'ad-universe-core' ); ?></button>
					<div id="adOwnerNewRecoveryKeyBox" hidden style="margin-top:12px;padding:12px;border:1px solid #16a34a;border-radius:10px;background:rgba(22,163,74,0.08);">
						<strong style="color:#15803d;display:block;margin-bottom:6px;"><?php esc_html_e( 'Copy and store this one-time key now — it is hashed immediately and will not be shown again:', 'ad-universe-core' ); ?></strong>
						<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
							<code id="adOwnerNewRecoveryKeyVal" style="padding:6px 10px;background:#fff;border:1px solid #cbd5e1;border-radius:8px;font-weight:800;"></code>
							<button type="button" class="cat-chip" onclick="ADUniverseUI.copyText(document.getElementById('adOwnerNewRecoveryKeyVal').textContent)"><?php esc_html_e( 'Copy Key', 'ad-universe-core' ); ?></button>
						</div>
					</div>
				</div>

				<!-- Convert Trial to Paid / Activate Custom Plan Modal -->
				<dialog class="ad-dispatch-dialog" id="adConvertTrialModal" aria-labelledby="adConvertTrialTitle" style="max-width:560px;width:94vw;">
					<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
						<h3 id="adConvertTrialTitle" style="margin:0;"><?php esc_html_e( 'Convert Trial to Paid / Activate Custom Plan', 'ad-universe-core' ); ?></h3>
						<button type="button" class="ad-erp-action" onclick="document.getElementById('adConvertTrialModal')?.close()">×</button>
					</header>
					<p class="service-sub" id="adConvCoLabel" style="margin:0 0 12px;font-weight:700;"></p>
					<form class="ad-erp-form" id="adConvertTrialForm" onsubmit="return ADERP.submitConvertTrial(event, this)">
						<input type="hidden" name="company_id" id="adConvCompId" value="">
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Select Owner Master Custom Plan *', 'ad-universe-core' ); ?></span>
							<select name="plan_id" id="adConvPlanSel" class="clean-input" onchange="ADERP.onConvertPlanChange(this)">
								<?php foreach ( $owner_plans as $pl ) : ?>
									<?php $p_on = count( array_filter( json_decode( (string) ( $pl['features_json'] ?? '{}' ), true ) ?: array() ) ); ?>
									<option value="<?php echo (int) $pl['id']; ?>" data-users="<?php echo (int) $pl['max_users']; ?>" data-days="<?php echo (int) ( $pl['duration_days'] ?? 365 ); ?>" data-mods="<?php echo (int) $p_on; ?>">
										<?php echo esc_html( $pl['plan_name'] . ' (' . $pl['max_users'] . ' seats · ' . $p_on . ' modules · ₹' . number_format( (float) $pl['price_annual'], 0 ) . ')' ); ?>
									</option>
								<?php endforeach; ?>
								<option value="0" data-users="25" data-days="365" data-mods="28"><?php esc_html_e( 'Preset Tier / Keep Custom Matrix', 'ad-universe-core' ); ?></option>
							</select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Package Tier', 'ad-universe-core' ); ?></span>
							<select name="package_tier" id="adConvTierSel" class="clean-input">
								<option value="custom">Custom Plan Features</option>
								<option value="silver">Silver Package</option>
								<option value="gold">Gold Package</option>
								<option value="premier">Premier Package</option>
							</select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Active Member Limit *', 'ad-universe-core' ); ?></span>
							<input type="number" min="1" name="max_users" id="adConvMaxUsers" class="clean-input" value="15" required>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Subscription Valid Until (Expiry Date) *', 'ad-universe-core' ); ?></span>
							<input type="date" name="valid_until" id="adConvValidUntil" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '+365 days' ) ) ); ?>" required>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Billing Cycle', 'ad-universe-core' ); ?></span>
							<select name="billing_cycle" class="clean-input">
								<option value="annual">Annual Paid Subscription</option>
								<option value="monthly">Monthly Paid Subscription</option>
								<option value="custom">Custom Paid Contract</option>
							</select>
						</label>
						<div id="adConvPlanMeta" class="ad-subbox" style="grid-column:1 / -1;font-size:12.5px;"></div>
						<div class="ad-form-actions" style="grid-column:1 / -1;display:flex;gap:8px;justify-content:flex-end;">
							<button type="button" class="cat-chip" onclick="document.getElementById('adConvertTrialModal')?.close()"><?php esc_html_e( 'Cancel', 'ad-universe-core' ); ?></button>
							<button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Activate Paid Subscription', 'ad-universe-core' ); ?></button>
						</div>
					</form>
				</dialog>

				<!-- 1-Click Safe Company Data Reset Confirmation Modal -->
				<dialog class="ad-dispatch-dialog" id="adResetCompanyModal" aria-labelledby="adResetCompanyTitle" style="max-width:520px;width:94vw;">
					<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
						<h3 id="adResetCompanyTitle" style="margin:0;color:#b91c1c;"><?php esc_html_e( 'Reset Company Operational & Trial Data', 'ad-universe-core' ); ?></h3>
						<button type="button" class="ad-erp-action" onclick="document.getElementById('adResetCompanyModal')?.close()">×</button>
					</header>
					<div class="ad-subbox" style="border-left:4px solid #b91c1c;margin-bottom:14px;font-size:12.5px;">
						<strong id="adResetCoLabel" style="display:block;margin-bottom:4px;"></strong>
						<p style="margin:4px 0;"><?php esc_html_e( 'Deletes ONLY dummy/trial entries for this company_id: Customers, Appliances, Complaints, Bills/Invoices, Spare Parts Stock, AMC Contracts & Activity Logs.', 'ad-universe-core' ); ?></p>
						<p style="margin:4px 0;color:#15803d;font-weight:700;"><?php esc_html_e( 'Preserved Safe: Company Code, Company Profile, Plan Settings & Main Company Admin Login ID / Password.', 'ad-universe-core' ); ?></p>
					</div>
					<form class="ad-erp-form" id="adResetCompanyForm" onsubmit="return ADERP.submitResetCompany(event, this)">
						<input type="hidden" name="company_id" id="adResetCompId" value="">
						<input type="hidden" id="adResetExpectedCodeRaw" value="">
						<label class="universe-form-field" style="grid-column:1 / -1;">
							<span><?php esc_html_e( 'Type Company Code', 'ad-universe-core' ); ?> (<code id="adResetExpectedCode" style="font-weight:800;"></code>) <?php esc_html_e( 'to Confirm *', 'ad-universe-core' ); ?></span>
							<input type="text" name="confirm_code" id="adResetConfirmCode" class="clean-input" placeholder="Enter exact Company Code" required autocomplete="off">
						</label>
						<div class="ad-form-actions" style="grid-column:1 / -1;display:flex;gap:8px;justify-content:flex-end;">
							<button type="button" class="cat-chip" onclick="document.getElementById('adResetCompanyModal')?.close()"><?php esc_html_e( 'Cancel', 'ad-universe-core' ); ?></button>
							<button type="submit" class="detail-buy-button compact-pill" style="background:#b91c1c;"><?php esc_html_e( 'Confirm & Reset Company Data', 'ad-universe-core' ); ?></button>
						</div>
					</form>
				</dialog>
			</section>
		<?php endif; ?>

		<?php if ( isset( $tabs['service_messages'] ) ) : ?>
			<section class="ad-erp-panel <?php echo 'service_messages' === $first_tab ? 'active' : ''; ?>" id="erpTab_service_messages">
				<div class="ad-white-card ad-erp-card ad-subpane active" id="adMsgPaneReminders">
					<h3><?php esc_html_e( 'Service & AMC Due Reminders (WhatsApp / SMS / Email)', 'ad-universe-core' ); ?></h3>
					<p class="service-sub"><?php esc_html_e( 'Send upcoming Preventive Maintenance (PM), AMC renewal, or custom service reminders directly to customers in one click.', 'ad-universe-core' ); ?></p>

					<form class="ad-erp-form" style="margin-bottom:18px;" onsubmit="return ADERP.submitServiceReminder(event, this)">
						<label class="universe-form-field"><span><?php esc_html_e( 'Customer *', 'ad-universe-core' ); ?></span>
							<select name="customer_id" class="clean-input" required>
								<option value=""><?php esc_html_e( 'Select Customer...', 'ad-universe-core' ); ?></option>
								<?php echo AD_Universe_Portal_UI::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Channel', 'ad-universe-core' ); ?></span>
							<select name="channel" class="clean-input"><option value="whatsapp">WhatsApp</option><option value="sms">SMS Gateway</option><option value="email">Email</option></select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Message Type', 'ad-universe-core' ); ?></span>
							<select name="message_type" class="clean-input">
								<option value="service_reminder">Service Due Reminder</option>
								<option value="amc_renewal">AMC Renewal Reminder</option>
								<option value="pm_visit">PM Visit Notification</option>
								<option value="installment_due">Installment Due Notice</option>
							</select>
						</label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Reminder Message *', 'ad-universe-core' ); ?></span>
							<input type="text" name="message_text" class="clean-input" value="Dear Customer, your periodic RO service / AMC checkup is due. Reply to schedule your technician visit." required>
						</label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Send & Log Service Message', 'ad-universe-core' ); ?></button></div>
					</form>

					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>Customer</th><th>Type / Plan</th><th>Due Date</th><th>Reminder Action</th></tr></thead>
							<tbody>
								<?php
								$due_rows = 0;
								foreach ( $pms as $pm ) :
									if ( 'completed' === (string) ( $pm['status'] ?? '' ) ) {
										continue;
									}
									$cu = $cust_map[ (int) ( $pm['customer_id'] ?? 0 ) ] ?? null;
									if ( ! $cu ) {
										continue;
									}
									++$due_rows;
									$amc_row = $amc_map[ (int) ( $pm['contract_id'] ?? 0 ) ] ?? null;
									$txt     = sprintf( 'Hello %s, your scheduled PM Service for %s is due on %s. Reply YES to confirm slot.', $cu['full_name'], $amc_row['plan_name'] ?? 'AMC Plan', $pm['due_date'] );
									?>
									<tr>
										<td><strong><?php echo esc_html( (string) $cu['full_name'] ); ?></strong><br><small><?php echo esc_html( (string) $cu['mobile'] ); ?></small></td>
										<td><span class="ad-status-pill">PM Visit</span><br><small><?php echo esc_html( (string) ( $amc_row['plan_name'] ?? 'AMC #' . $pm['contract_id'] ) ); ?></small></td>
										<td><?php echo esc_html( (string) $pm['due_date'] ); ?></td>
										<td style="display:flex;gap:6px;flex-wrap:wrap;">
											<button type="button" class="cat-chip active" onclick="ADERP.sendQuickReminder({customer_id:<?php echo (int) $cu['id']; ?>,pm_id:<?php echo (int) $pm['id']; ?>,contract_id:<?php echo (int) $pm['contract_id']; ?>,channel:'whatsapp',message_type:'pm_visit',message_text:'<?php echo esc_js( $txt ); ?>'})"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</button>
											<button type="button" class="cat-chip" onclick="ADERP.sendQuickReminder({customer_id:<?php echo (int) $cu['id']; ?>,pm_id:<?php echo (int) $pm['id']; ?>,contract_id:<?php echo (int) $pm['contract_id']; ?>,channel:'sms',message_type:'pm_visit',message_text:'<?php echo esc_js( $txt ); ?>'})">Log SMS</button>
										</td>
									</tr>
								<?php endforeach; ?>
								<?php foreach ( $amcs as $am ) : ?>
									<?php
									$cu = $cust_map[ (int) ( $am['customer_id'] ?? 0 ) ] ?? null;
									if ( ! $cu ) {
										continue;
									}
									++$due_rows;
									$txt = sprintf( 'Hello %s, your AMC Contract %s (%s) is valid until %s. Contact us for smooth renewal.', $cu['full_name'], $am['contract_no'], $am['plan_name'], $am['end_date'] );
									?>
									<tr>
										<td><strong><?php echo esc_html( (string) $cu['full_name'] ); ?></strong><br><small><?php echo esc_html( (string) $cu['mobile'] ); ?></small></td>
										<td><span class="ad-status-pill">AMC Renewal</span><br><small><?php echo esc_html( $am['contract_no'] . ' · ' . $am['plan_name'] ); ?></small></td>
										<td><?php echo esc_html( (string) $am['end_date'] ); ?></td>
										<td style="display:flex;gap:6px;flex-wrap:wrap;">
											<button type="button" class="cat-chip active" onclick="ADERP.sendQuickReminder({customer_id:<?php echo (int) $cu['id']; ?>,contract_id:<?php echo (int) $am['id']; ?>,channel:'whatsapp',message_type:'amc_renewal',message_text:'<?php echo esc_js( $txt ); ?>'})"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</button>
											<button type="button" class="cat-chip" onclick="ADERP.sendQuickReminder({customer_id:<?php echo (int) $cu['id']; ?>,contract_id:<?php echo (int) $am['id']; ?>,channel:'sms',message_type:'amc_renewal',message_text:'<?php echo esc_js( $txt ); ?>'})">Log SMS</button>
										</td>
									</tr>
								<?php endforeach; ?>
								<?php if ( 0 === $due_rows ) : ?>
									<tr><td colspan="4"><?php esc_html_e( 'No upcoming PM visits or AMC renewals found yet. Use the quick form above to send a reminder to any customer.', 'ad-universe-core' ); ?></td></tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adMsgPaneTemplates" hidden>
					<h3><?php esc_html_e( 'Service, OTP & AMC Reminder Message Templates', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_message_templates')">
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Technician Assigned SMS / WhatsApp Template', 'ad-universe-core' ); ?></span>
							<input type="text" name="tpl_service_assigned" class="clean-input" value="<?php echo esc_attr( (string) ( $msg_tpls['service_assigned'] ?? 'Hello {customer}, Ticket {ticket_no} is assigned to {technician}. Call {tech_mobile} for support.' ) ); ?>">
						</label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( '6-Digit OTP Verification Template', 'ad-universe-core' ); ?></span>
							<input type="text" name="tpl_otp_share" class="clean-input" value="<?php echo esc_attr( (string) ( $msg_tpls['otp_share'] ?? 'Your AD Universe service completion OTP for {ticket_no} is {otp}. Share after service completion.' ) ); ?>">
						</label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'PM Service Due Reminder Template', 'ad-universe-core' ); ?></span>
							<input type="text" name="tpl_pm_due_reminder" class="clean-input" value="<?php echo esc_attr( (string) ( $msg_tpls['pm_due_reminder'] ?? 'Dear {customer}, your periodic RO PM service visit is due on {due_date}. Call us to confirm.' ) ); ?>">
						</label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'AMC Expiry & Renewal Reminder Template', 'ad-universe-core' ); ?></span>
							<input type="text" name="tpl_amc_expiry_reminder" class="clean-input" value="<?php echo esc_attr( (string) ( $msg_tpls['amc_expiry_reminder'] ?? 'Dear {customer}, your AMC {contract_no} expires on {end_date}. Renew early for uninterrupted protection.' ) ); ?>">
						</label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'AMC Installment Due Reminder Template', 'ad-universe-core' ); ?></span>
							<input type="text" name="tpl_installment_due" class="clean-input" value="<?php echo esc_attr( (string) ( $msg_tpls['installment_due'] ?? 'Dear {customer}, installment ₹{amount} for AMC {contract_no} is due on {due_date}.' ) ); ?>">
						</label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Google Review Invite Template', 'ad-universe-core' ); ?></span>
							<input type="text" name="tpl_review_request" class="clean-input" value="<?php echo esc_attr( (string) ( $msg_tpls['review_request'] ?? 'Thank you for choosing AD Universe! Share your feedback on Google Reviews.' ) ); ?>">
						</label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Message Templates', 'ad-universe-core' ); ?></button></div>
					</form>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adMsgPaneLog" hidden>
					<h3><?php esc_html_e( 'Sent Service & AMC Messages History', 'ad-universe-core' ); ?></h3>
					<div class="ad-table-scroll">
						<table class="ad-erp-table" id="adServiceMsgLogTable">
							<thead><tr><th>Date</th><th>Recipient</th><th>Channel</th><th>Type</th><th>Message</th><th>Status</th></tr></thead>
							<tbody>
								<?php if ( empty( $service_msgs ) ) : ?>
									<tr><td colspan="6"><?php esc_html_e( 'No service/AMC reminders sent yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $service_msgs as $sm ) : ?>
										<tr>
											<td><small><?php echo esc_html( (string) $sm['created_at'] ); ?></small></td>
											<td><strong><?php echo esc_html( (string) $sm['recipient_name'] ); ?></strong><br><small><?php echo esc_html( (string) $sm['mobile'] ); ?></small></td>
											<td><span class="ad-status-pill"><?php echo esc_html( strtoupper( (string) $sm['channel'] ) ); ?></span></td>
											<td><?php echo esc_html( strtoupper( (string) $sm['message_type'] ) ); ?></td>
											<td><?php echo esc_html( (string) $sm['message_text'] ); ?></td>
											<td><?php echo esc_html( (string) $sm['status'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adMsgPaneBulkEmail" hidden>
					<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
						<div>
							<h3 style="margin:0;"><?php esc_html_e( 'Bulk Offer & Promotional Email Sender (Company SMTP)', 'ad-universe-core' ); ?></h3>
							<p class="service-sub" style="margin:3px 0 0;"><?php esc_html_e( 'Send festival offers, AMC discount campaigns, or product announcements to selected customers or all customers in your company via your saved SMTP.', 'ad-universe-core' ); ?></p>
						</div>
						<button type="button" class="cat-chip" onclick="ADERP.switchSubPane('integrations','adIntPaneMessaging')"><i class="fa-solid fa-envelope-circle-check" aria-hidden="true"></i> <?php esc_html_e( 'SMTP Settings', 'ad-universe-core' ); ?></button>
					</div>
					<form class="ad-erp-form" id="adBulkPromoEmailForm" onsubmit="return ADERP.submitBulkPromoEmail(event, this)">
						<label class="universe-form-field"><span><?php esc_html_e( 'Target Audience *', 'ad-universe-core' ); ?></span>
							<select name="target_mode" id="adPromoTargetMode" class="clean-input" onchange="ADERP.onPromoTargetModeChange(this.value)">
								<option value="all"><?php esc_html_e( 'All Active Customers (With Email)', 'ad-universe-core' ); ?></option>
								<option value="selected"><?php esc_html_e( 'Only Selected Customers (Check Below)', 'ad-universe-core' ); ?></option>
							</select>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Filter by Area (Optional)', 'ad-universe-core' ); ?></span>
							<input type="text" name="area" id="adPromoAreaFilter" class="clean-input" placeholder="<?php esc_attr_e( 'Leave blank for all areas', 'ad-universe-core' ); ?>" oninput="ADERP.filterPromoCustomers()">
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Offer / Campaign Headline', 'ad-universe-core' ); ?></span>
							<input type="text" name="headline" class="clean-input" placeholder="<?php esc_attr_e( 'e.g. Monsoon RO AMC Care — Flat 20% Off!', 'ad-universe-core' ); ?>">
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Email Subject *', 'ad-universe-core' ); ?></span>
							<input type="text" name="subject" class="clean-input" placeholder="<?php esc_attr_e( 'e.g. Exclusive Offer from AD Universe', 'ad-universe-core' ); ?>" required>
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Promo / Coupon Code (Optional)', 'ad-universe-core' ); ?></span>
							<input type="text" name="coupon_code" class="clean-input" placeholder="e.g. RO20OFF">
						</label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Offer CTA URL (Optional)', 'ad-universe-core' ); ?></span>
							<input type="url" name="cta_url" class="clean-input" placeholder="<?php echo esc_attr( home_url( '/amc-plans/' ) ); ?>">
						</label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Promotional Email Content *', 'ad-universe-core' ); ?></span>
							<textarea name="message_body" class="clean-input" rows="4" required placeholder="<?php esc_attr_e( 'Namaste {customer_name}, enjoy special savings on RO servicing & AMC renewal with code {coupon_code}. Call {care_no} to book!', 'ad-universe-core' ); ?>"></textarea>
							<small class="ad-muted-note"><?php esc_html_e( 'Available tokens: {customer_name}, {area}, {company_name}, {care_no}, {coupon_code}', 'ad-universe-core' ); ?></small>
						</label>

						<div id="adPromoCustomerPickerWrap" style="grid-column:1 / -1;" hidden>
							<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
								<strong style="font-size:13px;"><?php esc_html_e( 'Select Recipients', 'ad-universe-core' ); ?> (<span id="adPromoSelectedCount">0</span>)</strong>
								<div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
									<input type="search" id="adPromoSearchInp" class="clean-input" style="max-width:210px;padding:6px 10px;" placeholder="<?php esc_attr_e( 'Search name / email / area...', 'ad-universe-core' ); ?>" oninput="ADERP.filterPromoCustomers()">
									<button type="button" class="cat-chip active" onclick="ADERP.toggleAllPromoCustomers(true)"><?php esc_html_e( 'Select All Visible', 'ad-universe-core' ); ?></button>
									<button type="button" class="cat-chip" onclick="ADERP.toggleAllPromoCustomers(false)"><?php esc_html_e( 'Clear All', 'ad-universe-core' ); ?></button>
								</div>
							</div>
							<div class="ad-promo-picker-list" id="adPromoCustomerPicker">
								<?php foreach ( $customers as $cu ) : ?>
									<?php
									$c_email = sanitize_email( (string) ( $cu['email'] ?? '' ) );
									$has_em  = '' !== $c_email && is_email( $c_email );
									?>
									<label class="ad-promo-cust-row" data-cust-name="<?php echo esc_attr( strtolower( (string) ( $cu['full_name'] ?? '' ) ) ); ?>" data-cust-email="<?php echo esc_attr( strtolower( $c_email ) ); ?>" data-cust-area="<?php echo esc_attr( strtolower( (string) ( $cu['area'] ?? '' ) ) ); ?>">
										<input type="checkbox" name="customer_ids[]" value="<?php echo (int) $cu['id']; ?>" <?php echo $has_em ? '' : 'disabled'; ?> onchange="ADERP.updatePromoSelectedCount()">
										<span>
											<strong><?php echo esc_html( (string) $cu['full_name'] ); ?></strong>
											<small> · <?php echo esc_html( (string) ( $cu['area'] ?: 'General' ) ); ?> · <?php echo esc_html( $has_em ? $c_email : __( 'No Email Saved', 'ad-universe-core' ) ); ?></small>
										</span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>

						<div data-ad-form-msg style="grid-column:1 / -1;" hidden></div>
						<div class="ad-form-actions" style="grid-column:1 / -1;">
							<button type="submit" class="detail-buy-button compact-pill"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?php esc_html_e( 'Send Promotional Offer Emails via SMTP', 'ad-universe-core' ); ?></button>
						</div>
					</form>
					<div class="ad-test-result-box" id="adBulkPromoResult" hidden></div>
				</div>

			</section>
		<?php endif; ?>

		<?php if ( isset( $tabs['leads'] ) ) : ?>
			<section class="ad-erp-panel <?php echo 'leads' === $first_tab ? 'active' : ''; ?>" id="erpTab_leads">
				<div class="ad-white-card ad-erp-card ad-subpane active" id="adLeadPaneAdd">
					<h3><?php esc_html_e( 'Add CRM Lead (IndiaMart / FB / Web)', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_lead')">
						<label class="universe-form-field"><span>Prospect Name *</span><input type="text" name="full_name" class="clean-input" placeholder="Customer / Prospect Name" required></label>
						<label class="universe-form-field"><span>10-Digit Mobile *</span><input type="tel" name="mobile" class="clean-input" placeholder="10-digit mobile" required></label>
						<label class="universe-form-field"><span>Lead Source</span>
							<select name="source" class="clean-input">
								<?php foreach ( $lead_sources as $src ) : ?><option value="<?php echo esc_attr( $src ); ?>"><?php echo esc_html( $src ); ?></option><?php endforeach; ?>
							</select>
						</label>
						<label class="universe-form-field"><span>Lead Stage</span>
							<select name="status" class="clean-input"><option value="New">New Lead</option><option value="Follow Up">Follow Up</option><option value="Prospect">Prospect</option><option value="Closed">Closed</option></select>
						</label>
						<label class="universe-form-field"><span>Next Follow-Up Date</span><input type="date" name="next_followup" class="clean-input"></label>
						<label class="universe-form-field"><span>Follow-Up Remark</span><input type="text" name="notes" class="clean-input" placeholder="Notes / requirements"></label>
						<label style="display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;grid-column:1 / -1;"><input type="checkbox" name="mark_customer" value="1"> <?php esc_html_e( 'Also Mark & Convert as Customer', 'ad-universe-core' ); ?></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Lead', 'ad-universe-core' ); ?></button></div>
					</form>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adLeadPaneList" hidden>
					<h3><?php esc_html_e( 'Leads Pipeline & Follow-Ups', 'ad-universe-core' ); ?></h3>
					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>Code</th><th>Lead</th><th>Source</th><th>Follow-Up</th><th>Status</th><th>Update</th></tr></thead>
							<tbody>
								<?php if ( empty( $leads ) ) : ?>
									<tr><td colspan="6"><?php esc_html_e( 'No leads recorded yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $leads as $ld ) : ?>
										<tr>
											<td><strong><?php echo esc_html( (string) $ld['lead_code'] ); ?></strong></td>
											<td><?php echo esc_html( (string) $ld['full_name'] ); ?><br><small><?php echo esc_html( (string) $ld['mobile'] ); ?></small></td>
											<td><?php echo esc_html( (string) $ld['source'] ); ?></td>
											<td><?php echo esc_html( (string) ( $ld['next_followup'] ?: '—' ) ); ?></td>
											<td><span class="ad-status-pill"><?php echo esc_html( (string) $ld['status'] ); ?></span></td>
											<td><button type="button" class="cat-chip active" onclick="ADERP.call('update_lead_status',{lead_id:<?php echo (int) $ld['id']; ?>,status:'Closed'})">Mark Closed</button></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adLeadPaneForms" hidden>
					<h3><?php esc_html_e( 'Dynamic Lead & Ticket Form Builder', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_custom_form_field')">
						<label class="universe-form-field"><span>Target Form</span><select name="form_type" class="clean-input"><option value="lead">Lead Form Field</option><option value="ticket">Ticket Form Field</option></select></label>
						<label class="universe-form-field"><span>Field Label *</span><input type="text" name="field_label" class="clean-input" placeholder="e.g. Water TDS / Model" required></label>
						<label class="universe-form-field"><span>Field Type</span><select name="field_type" class="clean-input"><option value="text">Text</option><option value="number">Number</option><option value="select">Dropdown</option><option value="date">Date</option></select></label>
						<label class="universe-form-field"><span>Display Sequence #</span><input type="number" name="sort_order" class="clean-input" value="10"></label>
						<label style="display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;grid-column:1 / -1;"><input type="checkbox" name="is_required" value="1"> Mandatory Field</label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Add Custom Field', 'ad-universe-core' ); ?></button></div>
					</form>
					<?php if ( ! empty( $forms ) ) : ?>
						<div class="ad-muted-note" style="margin-top:12px;font-size:12px;">
							<strong><?php esc_html_e( 'Active Custom Fields:', 'ad-universe-core' ); ?></strong>
							<?php foreach ( $forms as $cf ) : ?><span class="ad-status-pill" style="margin:2px;"><?php echo esc_html( strtoupper( (string) $cf['form_type'] ) . ': ' . $cf['field_label'] . ' (#' . $cf['sort_order'] . ')' ); ?></span><?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adLeadPaneProjects" hidden>
					<h3><?php esc_html_e( 'Team Tasks & Work Assignment', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_project')">
						<label class="universe-form-field"><span>Project / Work Title *</span><input type="text" name="title" class="clean-input" placeholder="Task or Project name" required></label>
						<label class="universe-form-field"><span>Module</span><input type="text" name="module_name" class="clean-input" value="Operations"></label>
						<label class="universe-form-field"><span>Assigned Staff Member</span><input type="text" name="assigned_user" class="clean-input" placeholder="Staff name"></label>
						<label class="universe-form-field"><span>Target Due Date</span><input type="date" name="due_date" class="clean-input"></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Assign Work / Remark', 'ad-universe-core' ); ?></button></div>
					</form>
					<?php if ( ! empty( $projects ) ) : ?>
						<div class="ad-table-scroll" style="margin-top:14px;">
							<table class="ad-erp-table">
								<thead><tr><th>Code</th><th>Task Title</th><th>Module</th><th>Assigned To</th><th>Due Date</th><th>Status</th></tr></thead>
								<tbody>
									<?php foreach ( $projects as $pr ) : ?>
										<tr>
											<td><strong><?php echo esc_html( (string) $pr['project_code'] ); ?></strong></td>
											<td><?php echo esc_html( (string) $pr['title'] ); ?></td>
											<td><?php echo esc_html( (string) $pr['module_name'] ); ?></td>
											<td><?php echo esc_html( (string) $pr['assigned_user'] ); ?></td>
											<td><?php echo esc_html( (string) ( $pr['due_date'] ?: '—' ) ); ?></td>
											<td><span class="ad-status-pill"><?php echo esc_html( (string) $pr['status'] ); ?></span></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( isset( $tabs['purchase'] ) ) : ?>
			<section class="ad-erp-panel <?php echo 'purchase' === $first_tab ? 'active' : ''; ?>" id="erpTab_purchase">
				<div class="ad-white-card ad-erp-card ad-subpane active" id="adPurPaneDoc">
					<h3><?php esc_html_e( 'Purchase / PO / GRN / Debit Note', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'create_purchase')">
						<label class="universe-form-field"><span>Document Type</span>
							<select name="doc_type" class="clean-input"><option value="purchase">Direct Purchase (+Stock)</option><option value="po">Purchase Order (PO)</option><option value="grn">GRN Order (+Stock)</option><option value="debit_note">Purchase Return / Debit Note</option></select>
						</label>
						<label class="universe-form-field"><span>Supplier *</span>
							<select name="supplier_id" class="clean-input" required>
								<option value=""><?php esc_html_e( 'Select Supplier...', 'ad-universe-core' ); ?></option>
								<?php foreach ( $suppliers as $sp ) : ?><option value="<?php echo esc_attr( (string) $sp['id'] ); ?>"><?php echo esc_html( $sp['name'] . ' (' . $sp['supplier_code'] . ')' ); ?></option><?php endforeach; ?>
							</select>
						</label>
						<label class="universe-form-field"><span>Inventory SKU *</span>
							<select name="item_id" class="clean-input" required>
								<option value=""><?php esc_html_e( 'Select Inventory SKU...', 'ad-universe-core' ); ?></option>
								<?php foreach ( $inventory as $it ) : ?><option value="<?php echo esc_attr( (string) $it['id'] ); ?>"><?php echo esc_html( $it['name'] . ' [' . $it['part_code'] . ']' ); ?></option><?php endforeach; ?>
							</select>
						</label>
						<label class="universe-form-field"><span>Payment Mode</span>
							<select name="payment_mode" class="clean-input">
								<?php foreach ( $pay_modes as $pmode ) : ?><option value="<?php echo esc_attr( $pmode ); ?>"><?php echo esc_html( $pmode ); ?></option><?php endforeach; ?>
							</select>
						</label>
						<label class="universe-form-field"><span>Quantity *</span><input type="number" step="0.01" name="qty" class="clean-input" value="10" required></label>
						<label class="universe-form-field"><span>Unit Rate (₹) *</span><input type="number" step="0.01" name="rate" class="clean-input" value="450" required></label>
						<label class="universe-form-field"><span>Paid Amount Now (₹)</span><input type="number" step="0.01" name="paid_amount" class="clean-input" value="0"></label>
						<label style="display:flex;align-items:center;gap:7px;font-weight:700;grid-column:1 / -1;"><input type="checkbox" name="is_gst" value="1" checked> Apply 18% GST</label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Post Purchase Doc', 'ad-universe-core' ); ?></button></div>
					</form>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adPurPaneSupplier" hidden>
					<h3><?php esc_html_e( 'Add Supplier (with Contact Person & GSTIN)', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_supplier')">
						<label class="universe-form-field"><span>Supplier Company Name *</span><input type="text" name="name" class="clean-input" placeholder="Supplier Company" required></label>
						<label class="universe-form-field"><span>10-Digit Mobile *</span><input type="tel" name="mobile" class="clean-input" placeholder="10-digit mobile" required></label>
						<label class="universe-form-field"><span>Contact Person</span><input type="text" name="contact_person" class="clean-input" placeholder="Representative name"></label>
						<label class="universe-form-field"><span>Supplier GSTIN (Optional)</span><input type="text" name="gstin" class="clean-input" placeholder="15-char GSTIN"></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Supplier', 'ad-universe-core' ); ?></button></div>
					</form>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adPurPaneList" hidden>
					<h3><?php esc_html_e( 'Purchase, PO, GRN & Supplier Dues Register', 'ad-universe-core' ); ?></h3>
					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>Doc No</th><th>Type</th><th>Center</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead>
							<tbody>
								<?php if ( empty( $purchases ) ) : ?>
									<tr><td colspan="6"><?php esc_html_e( 'No purchase documents yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $purchases as $pc ) : ?>
										<tr>
											<td><strong><?php echo esc_html( (string) $pc['doc_no'] ); ?></strong></td>
											<td><?php echo esc_html( strtoupper( (string) $pc['doc_type'] ) ); ?></td>
											<td><?php echo esc_html( (string) $pc['item_center'] ); ?></td>
											<td>&#8377;<?php echo esc_html( (string) $pc['grand_total'] ); ?></td>
											<td>&#8377;<?php echo esc_html( (string) $pc['paid_amount'] ); ?></td>
											<td><span class="ad-status-pill"><?php echo esc_html( (string) $pc['status'] ); ?></span></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

			</section>
		<?php endif; ?>

		<?php if ( isset( $tabs['accounts'] ) ) : ?>
			<?php
			$sales_tot = array_reduce( $invoices, static fn( $s, $i ) => $s + (float) ( $i['grand_total'] ?? 0 ), 0.0 );
			$gst_out   = array_reduce( $invoices, static fn( $s, $i ) => $s + (float) ( $i['tax_amount'] ?? 0 ), 0.0 );
			$pur_tot   = array_reduce( $purchases, static fn( $s, $p ) => $s + (float) ( $p['grand_total'] ?? 0 ), 0.0 );
			$gst_in    = array_reduce( $purchases, static fn( $s, $p ) => $s + (float) ( $p['tax_amount'] ?? 0 ), 0.0 );
			$stock_val = array_reduce( $inventory, static fn( $s, $it ) => $s + ( (float) ( $it['cost_price'] ?? $it['selling_price'] ?? 0 ) * (float) ( $it['stock_qty'] ?? 0 ) ), 0.0 );
			$exp_tot   = array_reduce( $ledgers, static fn( $s, $l ) => $s + ( ( 'expense' === $l['entry_type'] ) ? (float) $l['debit_amount'] : 0.0 ), 0.0 );
			$net_pl    = $sales_tot - $pur_tot - $exp_tot;
			?>
			<section class="ad-erp-panel <?php echo 'accounts' === $first_tab ? 'active' : ''; ?>" id="erpTab_accounts">
				<div class="ad-subpane active" id="adAccPaneKpi">
					<div class="ad-kpi-grid">
						<div class="ad-kpi-card"><span>GSTR-1 Output GST</span><strong>&#8377;<?php echo esc_html( number_format( $gst_out, 2 ) ); ?></strong></div>
						<div class="ad-kpi-card"><span>GSTR-2A Input ITC</span><strong>&#8377;<?php echo esc_html( number_format( $gst_in, 2 ) ); ?></strong></div>
						<div class="ad-kpi-card"><span>GSTR-3B Net Tax</span><strong>&#8377;<?php echo esc_html( number_format( max( 0.0, $gst_out - $gst_in ), 2 ) ); ?></strong></div>
						<div class="ad-kpi-card"><span>Stock Valuation</span><strong>&#8377;<?php echo esc_html( number_format( $stock_val, 2 ) ); ?></strong></div>
						<div class="ad-kpi-card"><span>Net P&amp;L</span><strong>&#8377;<?php echo esc_html( number_format( $net_pl, 2 ) ); ?></strong></div>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adAccPanePost" hidden>
					<h3><?php esc_html_e( 'Post Journal, Expense (+GST), Advance Payment / Receipt', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_ledger_entry')">
						<label class="universe-form-field"><span>Entry Type</span>
							<select name="entry_type" class="clean-input"><option value="journal">Journal Entry</option><option value="expense">Expense (+GST)</option><option value="advance_paid">Advance Payment (Supplier)</option><option value="advance_received">Advance Receipt (Customer)</option></select>
						</label>
						<label class="universe-form-field"><span>Account Group / Expense Category</span>
							<select name="account_group" class="clean-input">
								<?php foreach ( $expense_types as $et ) : ?><option value="<?php echo esc_attr( $et ); ?>"><?php echo esc_html( $et ); ?></option><?php endforeach; ?>
							</select>
						</label>
						<label class="universe-form-field"><span>Account Name *</span><input type="text" name="account_name" class="clean-input" placeholder="e.g. HDFC Bank / Office Rent" required></label>
						<label class="universe-form-field"><span>Debit Amount (₹)</span><input type="number" step="0.01" name="debit_amount" class="clean-input" value="0"></label>
						<label class="universe-form-field"><span>Credit Amount (₹)</span><input type="number" step="0.01" name="credit_amount" class="clean-input" value="0"></label>
						<label class="universe-form-field"><span>Reference Voucher</span><input type="text" name="ref_voucher" class="clean-input" placeholder="Voucher / Invoice #"></label>
						<label class="universe-form-field"><span>Entry Date</span><input type="date" name="entry_date" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>"></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Post Ledger Entry', 'ad-universe-core' ); ?></button></div>
					</form>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adAccPaneLedger" hidden>
					<h3><?php esc_html_e( 'Day Book, Ledger & Bank Reconciliation', 'ad-universe-core' ); ?></h3>
					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>Entry</th><th>Type</th><th>Account</th><th>Debit</th><th>Credit</th><th>Reconcile</th></tr></thead>
							<tbody>
								<?php if ( empty( $ledgers ) ) : ?>
									<tr><td colspan="6"><?php esc_html_e( 'No ledger entries posted yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $ledgers as $lg ) : ?>
										<tr>
											<td><strong><?php echo esc_html( (string) $lg['entry_no'] ); ?></strong><br><small><?php echo esc_html( (string) $lg['entry_date'] ); ?></small></td>
											<td><?php echo esc_html( strtoupper( (string) $lg['entry_type'] ) ); ?></td>
											<td><?php echo esc_html( (string) $lg['account_name'] ); ?></td>
											<td>&#8377;<?php echo esc_html( (string) $lg['debit_amount'] ); ?></td>
											<td>&#8377;<?php echo esc_html( (string) $lg['credit_amount'] ); ?></td>
											<td>
												<?php if ( empty( $lg['reconciled'] ) ) : ?>
													<button type="button" class="cat-chip active" onclick="ADERP.call('reconcile_bank_entry',{entry_id:<?php echo (int) $lg['id']; ?>})"><?php esc_html_e( 'Reconcile', 'ad-universe-core' ); ?></button>
												<?php else : ?>
													<span class="ad-status-pill"><?php esc_html_e( 'Reconciled', 'ad-universe-core' ); ?></span>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

			</section>
		<?php endif; ?>

		<?php if ( isset( $tabs['settings_ecom'] ) ) : ?>
			<section class="ad-erp-panel <?php echo 'settings_ecom' === $first_tab ? 'active' : ''; ?>" id="erpTab_settings_ecom">
				<div class="ad-white-card ad-erp-card ad-subpane active" id="adSetPaneCompany">
					<h3><?php esc_html_e( 'Invoice Print, Text Edit, E-Invoice & Razorpay Setup', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_company_settings')">
						<label class="universe-form-field"><span>Invoice Voucher Prefix</span><input type="text" name="inv_prefix" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['inv_prefix'] ?? 'INV-' ) ); ?>"></label>
						<label class="universe-form-field"><span>Default Print Template</span>
							<select name="print_template" class="clean-input">
								<option value="standard" <?php selected( $csettings['print_template'] ?? 'standard', 'standard' ); ?>>Standard A4</option>
								<option value="thermal_58" <?php selected( $csettings['print_template'] ?? '', 'thermal_58' ); ?>>Thermal 58mm</option>
								<option value="thermal_80" <?php selected( $csettings['print_template'] ?? '', 'thermal_80' ); ?>>Thermal 80mm</option>
							</select>
						</label>
						<label class="universe-form-field"><span>Custom "Category" Label</span><input type="text" name="label_category" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['label_category'] ?? 'Category' ) ); ?>"></label>
						<label class="universe-form-field"><span>E-Invoice / Suvidha GSTIN</span><input type="text" name="suvidha_gstin" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['suvidha_gstin'] ?? '' ) ); ?>" placeholder="GSTIN"></label>
						<label class="universe-form-field"><span>Razorpay Key ID</span><input type="text" name="razorpay_key_id" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['razorpay_key_id'] ?? '' ) ); ?>" placeholder="rzp_test_..."></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Google Maps JS API Key (Live Dispatch Map)', 'ad-universe-core' ); ?></span><input type="text" name="google_maps_api_key" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['google_maps_api_key'] ?? '' ) ); ?>" placeholder="AIzaSy... (optional)"></label>
						<label class="universe-form-field"><span>SEO Meta Title</span><input type="text" name="seo_title" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['seo_title'] ?? '' ) ); ?>" placeholder="AD Sales & Service — Vadodara"></label>
						<label class="universe-form-field"><span>SEO Meta Description</span><input type="text" name="seo_desc" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['seo_desc'] ?? '' ) ); ?>" placeholder="RO Service, AMC & ERP"></label>
						<label class="universe-form-field"><span>Customer Care No</span><input type="text" name="care_no" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['care_no'] ?? '+917383576240' ) ); ?>"></label>
						<label class="universe-form-field"><span>Payment UPI QR ID</span><input type="text" name="upi_qr_id" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['upi_qr_id'] ?? '' ) ); ?>" placeholder="merchant@upi"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Primary Brand Color', 'ad-universe-core' ); ?></span><input type="color" name="brand_primary_color" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['brand_primary_color'] ?? '#800020' ) ); ?>"></label>
						<label class="universe-form-field"><span><?php esc_html_e( 'Accent Brand Color', 'ad-universe-core' ); ?></span><input type="color" name="brand_accent_color" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['brand_accent_color'] ?? '#A52A2A' ) ); ?>"></label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Company White-Label Logo URL', 'ad-universe-core' ); ?></span><input type="url" name="brand_logo_url" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['brand_logo_url'] ?? '' ) ); ?>" placeholder="https://.../logo.png"></label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span>Job Sheet Terms &amp; Conditions</span><input type="text" name="job_terms" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['job_terms'] ?? 'Spares carry 30 days warranty. Standard service terms apply.' ) ); ?>"></label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span>Google Review Invite Message</span><input type="text" name="review_msg" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['review_msg'] ?? 'Thank you for choosing AD Universe! Share your feedback on Google Reviews.' ) ); ?>"></label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span>Google Review Redirect URL (4–5 Star Customer Rating)</span><input type="url" name="google_review_url" class="clean-input" value="<?php echo esc_attr( (string) ( $csettings['google_review_url'] ?? '' ) ); ?>" placeholder="https://g.page/r/your-business/review"></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Company Master Settings', 'ad-universe-core' ); ?></button></div>
					</form>
				</div>

				<?php if ( ! empty( $features_now['loyalty'] ) || 'platform' === $portal_role ) : ?>
					<div class="ad-white-card ad-erp-card ad-subpane" id="adSetPaneLoyalty" hidden>
						<h3><?php esc_html_e( 'Loyalty Points Wallet (Earn / Redeem)', 'ad-universe-core' ); ?></h3>
						<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'adjust_loyalty_points')">
							<label class="universe-form-field"><span>Customer *</span>
								<select name="customer_id" class="clean-input" required>
									<option value=""><?php esc_html_e( 'Select Customer...', 'ad-universe-core' ); ?></option>
									<?php echo AD_Universe_Portal_UI::render_customer_options( $customers, 'loyalty' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</select>
							</label>
							<label class="universe-form-field"><span>Points (+Earn / -Redeem) *</span><input type="number" name="points_delta" class="clean-input" placeholder="e.g. 50 or -20" required></label>
							<label class="universe-form-field"><span>Notes / Reason</span><input type="text" name="notes" class="clean-input" placeholder="Reason"></label>
							<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Update Points', 'ad-universe-core' ); ?></button></div>
						</form>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $features_now['webshop'] ) || 'platform' === $portal_role ) : ?>
					<div class="ad-white-card ad-erp-card ad-subpane" id="adSetPaneWebOrders" hidden>
						<h3><?php esc_html_e( 'Online Webshop Orders & Invoice Conversion', 'ad-universe-core' ); ?></h3>
						<div class="ad-table-scroll">
							<table class="ad-erp-table">
								<thead><tr><th>Order No</th><th>Customer</th><th>Payment</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
								<tbody>
									<?php if ( empty( $web_orders ) ) : ?>
										<tr><td colspan="6"><?php esc_html_e( 'No webshop orders yet.', 'ad-universe-core' ); ?></td></tr>
									<?php else : ?>
										<?php foreach ( $web_orders as $wo ) : ?>
											<tr>
												<td><strong><?php echo esc_html( (string) $wo['order_no'] ); ?></strong></td>
												<td><?php echo esc_html( (string) $wo['customer_name'] ); ?><br><small><?php echo esc_html( (string) $wo['mobile'] ); ?></small></td>
												<td><?php echo esc_html( (string) $wo['payment_mode'] ); ?></td>
												<td>&#8377;<?php echo esc_html( (string) $wo['grand_total'] ); ?></td>
												<td><span class="ad-status-pill"><?php echo esc_html( (string) $wo['order_status'] ); ?></span></td>
												<td><button type="button" class="cat-chip active" onclick="ADERP.call('update_web_order',{order_id:<?php echo (int) $wo['id']; ?>,order_status:'Shipped',convert_to_invoice:1})"><?php esc_html_e( 'Ship & Create Invoice', 'ad-universe-core' ); ?></button></td>
											</tr>
										<?php endforeach; ?>
									<?php endif; ?>
								</tbody>
							</table>
						</div>
					</div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( isset( $tabs['masters'] ) ) : ?>
			<?php
			$locs_master = $data['locations'] ?? array();
			?>
			<section class="ad-erp-panel <?php echo 'masters' === $first_tab ? 'active' : ''; ?>" id="erpTab_masters">
				<div class="ad-submode-bar" id="adMastersModeBar" role="tablist">
					<button type="button" class="ad-submode-btn active" data-masters-mode="crm" onclick="ADERP.openMastersMode('crm', this)"><i class="fa-solid fa-database" aria-hidden="true"></i><span><?php esc_html_e( 'CRM & AMC Plan Masters', 'ad-universe-core' ); ?></span></button>
					<button type="button" class="ad-submode-btn" data-masters-mode="products" onclick="ADERP.openMastersMode('products', this)"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i><span><?php esc_html_e( 'Products, Spares & Warranty', 'ad-universe-core' ); ?></span></button>
					<button type="button" class="ad-submode-btn" data-masters-mode="locations" onclick="ADERP.openMastersMode('locations', this)"><i class="fa-solid fa-earth-asia" aria-hidden="true"></i><span><?php esc_html_e( 'Countries & States (World)', 'ad-universe-core' ); ?></span></button>
					<button type="button" class="ad-submode-btn" data-masters-mode="cityarea" onclick="ADERP.openMastersMode('cityarea', this)"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span><?php esc_html_e( 'Cities, Areas & Pincodes', 'ad-universe-core' ); ?></span></button>
					<button type="button" class="ad-submode-btn" data-masters-mode="csv" onclick="ADERP.openMastersMode('csv', this)"><i class="fa-solid fa-file-lines" aria-hidden="true"></i><span><?php esc_html_e( 'Bulk CSV Import', 'ad-universe-core' ); ?></span></button>
				</div>

				<div class="ad-masters-pane active" id="adMastersPaneCrm">
					<div class="ad-white-card ad-erp-card" style="margin-bottom:16px;">
						<header class="adu-crm-directory-bar">
							<div>
								<h3 id="adMasterCrmHeading" style="margin:0;"><?php esc_html_e( 'CRM, Brands, Categories & AMC Plan Masters Editor', 'ad-universe-core' ); ?></h3>
								<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Configure Brands, Product Categories, AMC Plans (with custom features & description), HSN codes, Issues, Sources & Payment Modes for dropdown selection across all forms.', 'ad-universe-core' ); ?></p>
							</div>
						</header>
						<form class="ad-erp-form" id="adMasterCrmForm" onsubmit="return ADERP.submit(event, 'save_crm_master')">
							<label class="universe-form-field"><span>Master Category *</span>
								<select name="master_type" id="adMasterTypeSelect" class="clean-input" onchange="ADERP.onMasterTypeChange ? ADERP.onMasterTypeChange(this.value) : ADERP.filterMasterRows(this.value)">
									<option value="brand">Product Brand (Dropdown)</option>
									<option value="category_brand">Product Category (Dropdown)</option>
									<option value="amc_plan">AMC Plan (Features &amp; Description)</option>
									<option value="oem">OEM / Manufacturer</option>
									<option value="hsn">HSN Tax Code</option>
									<option value="complaint_issue">Complaint Issue</option>
									<option value="complaint_source">Complaint / Lead Source</option>
									<option value="payment_mode">Payment Mode</option>
									<option value="expense_type">Expense Type</option>
									<option value="hold_sub_status">Job Hold Sub-Status</option>
									<option value="actual_issue">Actual Fault Found</option>
									<option value="corrective_action">Corrective Action Taken</option>
									<option value="terms_condition">Terms &amp; Conditions</option>
									<option value="promo_banner">Promotional Offer Banner (Customer App)</option>
								</select>
							</label>
							<label class="universe-form-field"><span>Short Code / HSN</span><input type="text" name="code" class="clean-input" placeholder="Optional e.g. AMC-PRO / 8421"></label>
							<label class="universe-form-field" style="grid-column:1 / -1;"><span>Master Entry Name *</span><input type="text" name="name" class="clean-input" placeholder="e.g. Aquaguard / RO Purifier / Diamond 1-Yr AMC" required></label>
							<div id="adMasterAmcMetaFields" style="grid-column:1 / -1;display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;padding:12px;border:1px dashed var(--ad-border);border-radius:12px;background:var(--ad-surface-2);" hidden>
								<label class="universe-form-field"><span>AMC Plan Price (&#8377;)</span><input type="number" step="1" name="meta_amount" class="clean-input" value="3499"></label>
								<label class="universe-form-field"><span>Duration (Months)</span>
									<select name="meta_duration_months" class="clean-input">
										<option value="6">6 Months</option>
										<option value="12" selected>1 Year (12 Months)</option>
										<option value="24">2 Years (24 Months)</option>
										<option value="36">3 Years (36 Months)</option>
									</select>
								</label>
								<label class="universe-form-field"><span>Default Service Interval</span>
									<select name="meta_frequency" class="clean-input">
										<option value="Quarterly" selected>Quarterly (Every 3 Months)</option>
										<option value="Half Yearly">6-Monthly (Every 6 Months)</option>
										<option value="Monthly">Monthly (Every Month)</option>
										<option value="Yearly">Yearly</option>
									</select>
								</label>
								<label class="universe-form-field" style="grid-column:1 / -1;"><span>Custom AMC Features (Comma / Line Separated)</span><textarea name="meta_features" class="clean-input" rows="2" placeholder="e.g. 4 Quarterly PM Visits, Sediment + Carbon Filter Kit, Unlimited Breakdown Calls"></textarea></label>
								<label class="universe-form-field" style="grid-column:1 / -1;"><span>AMC Plan Description</span><textarea name="meta_description" class="clean-input" rows="2" placeholder="Describe warranty coverage, spare inclusions, and SLA terms..."></textarea></label>
							</div>
							<div id="adMasterPromoMetaFields" style="grid-column:1 / -1;display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;padding:12px;border:1px dashed var(--ad-border);border-radius:12px;background:var(--ad-surface-2);" hidden>
								<label class="universe-form-field"><span>Target Audience Customer</span>
									<select name="meta_customer_id" class="clean-input">
										<option value="0">All Customers (Company-Wide)</option>
										<?php echo AD_Universe_Portal_UI::render_customer_options( $customers, 'promo_banner' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</select>
								</label>
								<label class="universe-form-field"><span>CTA Button Label</span><input type="text" name="meta_cta_label" class="clean-input" value="Book Offer" placeholder="e.g. Claim 20% Off / Upgrade Now"></label>
								<label class="universe-form-field"><span>CTA Screen Action</span>
									<select name="meta_cta_target" class="clean-input">
										<option value="book">Open Book Service / Claim</option>
										<option value="bills">Open Pay &amp; Bills</option>
										<option value="complaints">Open Complaints</option>
										<option value="tickets">Open Service Tickets</option>
									</select>
								</label>
								<label class="universe-form-field"><span>Banner Accent Theme</span>
									<select name="meta_accent" class="clean-input">
										<option value="warm">Terracotta Warm</option>
										<option value="teal">Aqua Teal</option>
										<option value="indigo">Royal Indigo</option>
										<option value="emerald">Emerald Care</option>
									</select>
								</label>
								<label class="universe-form-field" style="grid-column:1 / -1;"><span>Optional Product / Offer Image URL</span><input type="url" name="meta_image_url" class="clean-input" placeholder="https://.../ro-offer.jpg"></label>
								<label class="universe-form-field" style="grid-column:1 / -1;"><span>Promotional Offer Subtitle / Description</span><textarea name="meta_banner_subtitle" class="clean-input" rows="2" placeholder="Describe the RO upgrade, spare parts discount, or customer-specific offer..."></textarea></label>
							</div>
							<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Add Master Entry', 'ad-universe-core' ); ?></button></div>
						</form>
					</div>

					<div class="ad-white-card ad-erp-card">
						<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
							<h3 style="margin:0;"><?php esc_html_e( 'Saved Master Entries (Edit / Features / Activate / Deactivate)', 'ad-universe-core' ); ?></h3>
							<button type="button" class="cat-chip" onclick="ADERP.filterMasterRows('all')"><?php esc_html_e( 'Show All Types', 'ad-universe-core' ); ?></button>
						</div>
						<div class="ad-table-scroll">
							<table class="ad-erp-table" id="adMastersTable">
								<thead><tr><th>Master Type</th><th>Code</th><th>Entry Name, Features &amp; Description</th><th>Status</th><th>Actions</th></tr></thead>
								<tbody>
									<?php if ( empty( $crm_masters ) ) : ?>
										<tr><td colspan="5"><?php esc_html_e( 'Built-in defaults are active. Add custom Brands, Categories, or AMC Plans above — edit or deactivate anytime.', 'ad-universe-core' ); ?></td></tr>
									<?php else : ?>
										<?php foreach ( $crm_masters as $cm ) : ?>
											<?php
											$m_act  = ! isset( $cm['is_active'] ) || ! empty( $cm['is_active'] );
											$m_meta = json_decode( (string) ( $cm['meta_json'] ?? '{}' ), true );
											$m_meta = is_array( $m_meta ) ? $m_meta : array();
											?>
											<tr data-master-type="<?php echo esc_attr( (string) $cm['master_type'] ); ?>" class="<?php echo $m_act ? '' : 'is-deactivated-row'; ?>">
												<td><span class="ad-status-pill"><?php echo esc_html( strtoupper( (string) $cm['master_type'] ) ); ?></span></td>
												<td><?php echo esc_html( (string) ( $cm['code'] ?: '—' ) ); ?></td>
												<td>
													<form class="ad-inline-form" style="flex-wrap:wrap;" onsubmit="return ADERP.submit(event, 'update_crm_master')">
														<input type="hidden" name="master_id" value="<?php echo (int) $cm['id']; ?>">
														<input type="text" name="name" class="clean-input" value="<?php echo esc_attr( (string) $cm['name'] ); ?>" style="min-width:150px;" required>
														<?php if ( 'amc_plan' === (string) $cm['master_type'] ) : ?>
															<input type="number" step="1" name="meta_amount" class="clean-input" value="<?php echo esc_attr( (string) ( $m_meta['amount'] ?? 2999 ) ); ?>" style="width:90px;" title="Price ₹">
															<input type="text" name="meta_features" class="clean-input" value="<?php echo esc_attr( (string) ( $m_meta['features'] ?? '' ) ); ?>" placeholder="Features..." style="min-width:160px;">
															<input type="text" name="meta_description" class="clean-input" value="<?php echo esc_attr( (string) ( $m_meta['description'] ?? '' ) ); ?>" placeholder="Description..." style="min-width:160px;">
														<?php elseif ( 'promo_banner' === (string) $cm['master_type'] ) : ?>
															<?php
															$m_tgt = (string) ( $m_meta['cta_target'] ?? 'book' );
															$m_acc = (string) ( $m_meta['accent'] ?? 'warm' );
															?>
															<input type="text" name="meta_cta_label" class="clean-input" value="<?php echo esc_attr( (string) ( $m_meta['cta_label'] ?? 'Book Offer' ) ); ?>" placeholder="Button label" style="width:120px;">
															<select name="meta_cta_target" class="clean-input" aria-label="CTA Screen" style="width:140px;">
																<option value="book" <?php selected( $m_tgt, 'book' ); ?>>Book Screen</option>
																<option value="bills" <?php selected( $m_tgt, 'bills' ); ?>>Pay &amp; Bills</option>
																<option value="complaints" <?php selected( $m_tgt, 'complaints' ); ?>>Complaints</option>
																<option value="tickets" <?php selected( $m_tgt, 'tickets' ); ?>>Tickets</option>
															</select>
															<select name="meta_accent" class="clean-input" aria-label="Banner Style" style="width:125px;">
																<option value="warm" <?php selected( $m_acc, 'warm' ); ?>>Warm Terracotta</option>
																<option value="teal" <?php selected( $m_acc, 'teal' ); ?>>Ocean Teal</option>
																<option value="indigo" <?php selected( $m_acc, 'indigo' ); ?>>Royal Indigo</option>
																<option value="emerald" <?php selected( $m_acc, 'emerald' ); ?>>Fresh Emerald</option>
															</select>
															<input type="url" name="meta_image_url" class="clean-input" value="<?php echo esc_attr( (string) ( $m_meta['image_url'] ?? '' ) ); ?>" placeholder="Image URL (optional)" style="width:165px;">
															<input type="text" name="meta_description" class="clean-input" value="<?php echo esc_attr( (string) ( $m_meta['description'] ?? '' ) ); ?>" placeholder="Offer subtitle..." style="min-width:180px;">
															<span class="ad-erp-note" style="align-self:center;"><?php echo ! empty( $m_meta['customer_id'] ) ? esc_html( 'Customer #' . (int) $m_meta['customer_id'] ) : esc_html__( 'All Customers', 'ad-universe-core' ); ?></span>
														<?php endif; ?>
														<button type="submit" class="cat-chip active"><?php esc_html_e( 'Save', 'ad-universe-core' ); ?></button>
													</form>
												</td>
												<td><span class="ad-status-pill"><?php echo $m_act ? 'Active' : 'Inactive'; ?></span></td>
												<td style="display:flex;gap:6px;flex-wrap:wrap;">
													<button type="button" class="cat-chip" onclick="ADERP.call('toggle_crm_master',{master_id:<?php echo (int) $cm['id']; ?>})"><?php echo $m_act ? esc_html__( 'Deactivate', 'ad-universe-core' ) : esc_html__( 'Activate', 'ad-universe-core' ); ?></button>
													<button type="button" class="cat-chip" onclick="ADERP.call('delete_crm_master',{master_id:<?php echo (int) $cm['id']; ?>})"><?php esc_html_e( 'Delete', 'ad-universe-core' ); ?></button>
												</td>
											</tr>
										<?php endforeach; ?>
									<?php endif; ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>

				<div class="ad-masters-pane" id="adMastersPaneProducts" hidden>
					<div class="ad-white-card ad-erp-card" style="margin-bottom:16px;">
						<header class="adu-crm-directory-bar">
							<div>
								<h3 style="margin:0;"><?php esc_html_e( 'Products & Spare Parts Master (Brand, Category, Default Warranty & Description)', 'ad-universe-core' ); ?></h3>
								<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Define catalog products with Brand, Category, Default Warranty Months, and Routine Service Interval so Sales Invoices, AMCs, and Appliances auto-fill from dropdowns.', 'ad-universe-core' ); ?></p>
							</div>
						</header>
						<form class="ad-erp-form" id="adMasterProductForm" onsubmit="return ADERP.submit(event, 'save_inventory')">
							<label class="universe-form-field"><span>SKU / Product Code *</span><input type="text" name="part_code" class="clean-input" placeholder="e.g. AD-PRO-RO12" required></label>
							<label class="universe-form-field"><span>Product / Spare Name *</span><input type="text" name="name" class="clean-input" placeholder="e.g. Aqua Pro Copper RO" required></label>
							<label class="universe-form-field"><span>Product Category *</span>
								<select name="category" class="clean-input" required>
									<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
								</select>
							</label>
							<label class="universe-form-field"><span>Brand *</span>
								<select name="brand" class="clean-input">
									<?php foreach ( $brand_opts as $bo ) : ?><option value="<?php echo esc_attr( $bo ); ?>"><?php echo esc_html( $bo ); ?></option><?php endforeach; ?>
								</select>
							</label>
							<label class="universe-form-field"><span>HSN Tax Code</span>
								<select name="hsn_code" class="clean-input">
									<option value="">Select HSN...</option>
									<?php foreach ( $hsn_opts as $ho ) : ?><option value="<?php echo esc_attr( $ho ); ?>"><?php echo esc_html( $ho ); ?></option><?php endforeach; ?>
								</select>
							</label>
							<label class="universe-form-field"><span>Default Warranty Period *</span>
								<select name="default_warranty_months" class="clean-input">
									<option value="0">No Warranty</option>
									<option value="6">6 Months Warranty</option>
									<option value="12" selected>1 Year (12 Months Warranty)</option>
									<option value="24">2 Years (24 Months Warranty)</option>
									<option value="36">3 Years (36 Months Warranty)</option>
									<option value="60">5 Years (60 Months Warranty)</option>
								</select>
							</label>
							<label class="universe-form-field"><span>Default Warranty Service Interval</span>
								<select name="default_warranty_frequency" class="clean-input">
									<option value="Quarterly" selected>Quarterly (Every 3 Months)</option>
									<option value="Half Yearly">6-Monthly (Every 6 Months)</option>
									<option value="Monthly">Monthly (Every Month)</option>
									<option value="Yearly">Yearly</option>
									<option value="">No Routine Service</option>
								</select>
							</label>
							<label class="universe-form-field"><span>Wholesale Cost (&#8377;) *</span><input type="number" step="0.01" name="cost_price" class="clean-input" value="6500" required></label>
							<label class="universe-form-field"><span>Retail Selling Price / MRP (&#8377;) *</span><input type="number" step="0.01" name="selling_price" class="clean-input" value="12999" required></label>
							<label class="universe-form-field"><span>Opening Stock Qty *</span><input type="number" step="1" name="stock_qty" class="clean-input" value="10" required></label>
							<label class="universe-form-field" style="grid-column:1 / -1;"><span>Product &amp; Warranty Description</span><textarea name="description" class="clean-input" rows="2" placeholder="Specifications, covered warranty parts, and recommended service schedule..."></textarea></label>
							<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Product / Spare to Master', 'ad-universe-core' ); ?></button></div>
						</form>
					</div>

					<div class="ad-white-card ad-erp-card">
						<h3 style="margin-top:0;"><?php esc_html_e( 'Master Products & Default Warranty Matrix', 'ad-universe-core' ); ?></h3>
						<div class="ad-table-scroll">
							<table class="ad-erp-table is-compact" id="adMastersProductsTable">
								<thead><tr><th>SKU</th><th>Product Name &amp; Description</th><th>Category &amp; Brand</th><th>Default Warranty &amp; Interval</th><th>MRP</th><th>Action</th></tr></thead>
								<tbody>
									<?php foreach ( $inventory as $mit ) : ?>
										<?php
										$dw_m = (int) ( $mit['default_warranty_months'] ?? 0 );
										$dw_f = (string) ( $mit['default_warranty_frequency'] ?? '' );
										?>
										<tr data-master-inv-id="<?php echo (int) $mit['id']; ?>">
											<td><strong><?php echo esc_html( (string) $mit['part_code'] ); ?></strong></td>
											<td>
												<strong><?php echo esc_html( (string) $mit['name'] ); ?></strong>
												<input type="text" class="clean-input ad-mi-desc" value="<?php echo esc_attr( (string) ( $mit['description'] ?? '' ) ); ?>" placeholder="Description..." style="margin-top:4px;font-size:11.5px;">
											</td>
											<td>
												<select class="clean-input ad-mi-cat" style="min-width:130px;margin-bottom:4px;">
													<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>" <?php selected( (string) ( $mit['category'] ?? '' ), $co ); ?>><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
													<?php if ( ! in_array( (string) ( $mit['category'] ?? '' ), $cat_opts, true ) && ! empty( $mit['category'] ) ) : ?>
														<option value="<?php echo esc_attr( (string) $mit['category'] ); ?>" selected><?php echo esc_html( (string) $mit['category'] ); ?></option>
													<?php endif; ?>
												</select>
												<select class="clean-input ad-mi-brand" style="min-width:130px;">
													<?php foreach ( $brand_opts as $bo ) : ?><option value="<?php echo esc_attr( $bo ); ?>" <?php selected( (string) ( $mit['brand'] ?? '' ), $bo ); ?>><?php echo esc_html( $bo ); ?></option><?php endforeach; ?>
													<?php if ( ! in_array( (string) ( $mit['brand'] ?? '' ), $brand_opts, true ) && ! empty( $mit['brand'] ) ) : ?>
														<option value="<?php echo esc_attr( (string) $mit['brand'] ); ?>" selected><?php echo esc_html( (string) $mit['brand'] ); ?></option>
													<?php endif; ?>
												</select>
											</td>
											<td>
												<select class="clean-input ad-mi-wm" style="min-width:120px;margin-bottom:4px;">
													<option value="0" <?php selected( $dw_m, 0 ); ?>>No Warranty</option>
													<option value="6" <?php selected( $dw_m, 6 ); ?>>6 Months</option>
													<option value="12" <?php selected( $dw_m, 12 ); ?>>12 Months</option>
													<option value="24" <?php selected( $dw_m, 24 ); ?>>24 Months</option>
													<option value="36" <?php selected( $dw_m, 36 ); ?>>36 Months</option>
													<option value="60" <?php selected( $dw_m, 60 ); ?>>60 Months</option>
												</select>
												<select class="clean-input ad-mi-wf" style="min-width:120px;">
													<option value="" <?php selected( $dw_f, '' ); ?>>None</option>
													<option value="Quarterly" <?php selected( $dw_f, 'Quarterly' ); ?>>Quarterly (3m)</option>
													<option value="Half Yearly" <?php selected( $dw_f, 'Half Yearly' ); ?>>6-Monthly (6m)</option>
													<option value="Monthly" <?php selected( $dw_f, 'Monthly' ); ?>>Monthly</option>
													<option value="Yearly" <?php selected( $dw_f, 'Yearly' ); ?>>Yearly</option>
												</select>
											</td>
											<td><input type="number" step="0.01" class="clean-input ad-mi-price" value="<?php echo esc_attr( (string) ( $mit['selling_price'] ?? 0 ) ); ?>" style="width:95px;"></td>
											<td><button type="button" class="cat-chip active" onclick="ADERP.saveMasterProductRow(<?php echo (int) $mit['id']; ?>, this)"><?php esc_html_e( 'Save', 'ad-universe-core' ); ?></button></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>

				<div class="ad-masters-pane" id="adMastersPaneLocations" hidden>
					<?php echo self::render_locations_master_card( $locs_master ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>

				<div class="ad-masters-pane" id="adMastersPaneCityArea" hidden>
					<?php echo self::render_city_area_master_card( $locs_master ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>

				<div class="ad-masters-pane" id="adMastersPaneCsv" hidden>
					<div class="ad-white-card ad-erp-card">
						<h3><?php esc_html_e( 'Bulk Import Masters (Customers or Inventory Items CSV)', 'ad-universe-core' ); ?></h3>
						<p class="service-sub"><?php esc_html_e( 'Customers format: Name, Mobile, Area, City | Items format: SKU, Name, SellingPrice, Qty', 'ad-universe-core' ); ?></p>
						<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'import_master_csv')">
							<label class="universe-form-field"><span>Import Target *</span>
								<select name="import_target" class="clean-input"><option value="customers">Import Customers</option><option value="items">Import Inventory Items</option></select>
							</label>
							<label class="universe-form-field" style="grid-column:1 / -1;"><span>CSV Rows *</span><textarea name="csv_rows" class="clean-input" rows="4" placeholder="Suresh Desai,9825012345,Manjalpur,Vadodara" required></textarea></label>
							<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Verify & Import CSV', 'ad-universe-core' ); ?></button></div>
						</form>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( isset( $tabs['integrations'] ) ) : ?>
			<?php
			$cid_now   = (int) ( $crow['id'] ?? 1 );
			$comm_chs  = $data['comm_channels'] ?? array();
			$email_cfg = is_array( $comm_chs['email'] ?? null ) ? $comm_chs['email'] : AD_Universe_Comm_Gateway::get_channel_config( $cid_now, 'email', false );
			$sms_cfg   = is_array( $comm_chs['sms'] ?? null ) ? $comm_chs['sms'] : AD_Universe_Comm_Gateway::get_channel_config( $cid_now, 'sms', false );
			$wa_cfg    = is_array( $comm_chs['whatsapp'] ?? null ) ? $comm_chs['whatsapp'] : AD_Universe_Comm_Gateway::get_channel_config( $cid_now, 'whatsapp', false );
			$hooks     = $data['lead_webhooks'] ?? array();
			$wa_url    = (string) ( $wa_cfg['webhook_url'] ?? home_url( '/wp-json/ad-universe/v1/whatsapp-webhook/' . $cid_now ) );
			$wa_tok    = (string) ( $wa_cfg['verify_token'] ?? 'ad_wa_' . substr( md5( 'wa_' . $cid_now ), 0, 16 ) );
			$gads_url  = home_url( '/wp-json/ad-universe/v1/lead-webhook/' . $cid_now . '/google_ads' );
			$gads_key  = 'adwh_' . substr( md5( 'gads_' . $cid_now ), 0, 16 );
			$cur_u_obj = function_exists( 'wp_get_current_user' ) ? wp_get_current_user() : null;
			$def_to_em = sanitize_email( (string) ( $crow['owner_email'] ?? ( $cur_u_obj->user_email ?? '' ) ) );
			$gads_url  = esc_url_raw( $gads_url );
			?>
			<section class="ad-erp-panel <?php echo 'integrations' === $first_tab ? 'active' : ''; ?>" id="erpTab_integrations">
				<div class="ad-white-card ad-erp-card ad-subpane active" id="adIntPaneMessaging">
					<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
						<div>
							<h3 style="margin:0;"><?php esc_html_e( 'Email SMTP, SMS & WhatsApp Cloud API Gateway', 'ad-universe-core' ); ?></h3>
							<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Company-isolated communication channels. Connect Hostinger/Custom SMTP for Portal OTPs, Auto Service/AMC emails & Bulk Offers, plus dedicated SMS & WhatsApp Cloud APIs.', 'ad-universe-core' ); ?></p>
						</div>
						<div style="display:flex;gap:6px;flex-wrap:wrap;">
							<span class="ad-comm-status-pill <?php echo ! empty( $email_cfg['is_active'] ) && '' !== (string) ( $email_cfg['smtp_host'] ?? '' ) ? 'is-on' : ''; ?>">SMTP: <?php echo ! empty( $email_cfg['is_active'] ) && '' !== (string) ( $email_cfg['smtp_host'] ?? '' ) ? esc_html__( 'Active', 'ad-universe-core' ) : esc_html__( 'Pending', 'ad-universe-core' ); ?></span>
							<span class="ad-comm-status-pill <?php echo ! empty( $sms_cfg['is_active'] ) ? 'is-on' : ''; ?>">SMS: <?php echo ! empty( $sms_cfg['is_active'] ) ? esc_html__( 'Active', 'ad-universe-core' ) : esc_html__( 'Off', 'ad-universe-core' ); ?></span>
							<span class="ad-comm-status-pill <?php echo ! empty( $wa_cfg['is_active'] ) ? 'is-on' : ''; ?>">WhatsApp: <?php echo ! empty( $wa_cfg['is_active'] ) ? esc_html__( 'Active', 'ad-universe-core' ) : esc_html__( 'Off', 'ad-universe-core' ); ?></span>
						</div>
					</div>

					<div class="ad-submode-bar" id="adMessagingTabBar" role="tablist" aria-label="<?php esc_attr_e( 'Messaging API Tabs', 'ad-universe-core' ); ?>">
						<button type="button" class="ad-submode-btn active" role="tab" aria-selected="true" data-msg-tab="email" onclick="ADERP.switchMessagingTab('email', this)"><i class="fa-solid fa-envelope" aria-hidden="true"></i> <?php esc_html_e( '1. Email SMTP Setup', 'ad-universe-core' ); ?></button>
						<button type="button" class="ad-submode-btn" role="tab" aria-selected="false" data-msg-tab="sms" onclick="ADERP.switchMessagingTab('sms', this)"><i class="fa-solid fa-comment-sms" aria-hidden="true"></i> <?php esc_html_e( '2. SMS Gateway API', 'ad-universe-core' ); ?></button>
						<button type="button" class="ad-submode-btn" role="tab" aria-selected="false" data-msg-tab="whatsapp" onclick="ADERP.switchMessagingTab('whatsapp', this)"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> <?php esc_html_e( '3. WhatsApp Cloud API', 'ad-universe-core' ); ?></button>
					</div>

					<!-- TAB 1: HOSTINGER / CUSTOM EMAIL SMTP SETUP -->
					<div class="ad-msg-tab-card active" id="adMsgTabEmail" data-msg-pane="email">
						<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
							<div>
								<h4 style="margin:0;"><?php esc_html_e( 'Hostinger & Custom SMTP Mailer (WordPress phpmailer_init)', 'ad-universe-core' ); ?></h4>
								<small class="ad-muted-note"><?php esc_html_e( 'Recommended for Hostinger: Host smtp.hostinger.com · Port 465 (SSL) or 587 (TLS). Delivers Forgot/Login OTPs, Auto Service/AMC emails & Bulk Promo Campaigns.', 'ad-universe-core' ); ?></small>
							</div>
							<button type="button" class="cat-chip active" onclick="ADERP.switchSubPane('service_messages','adMsgPaneBulkEmail')"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i> <?php esc_html_e( 'Open Bulk Offer Emailer', 'ad-universe-core' ); ?></button>
						</div>
						<form class="ad-erp-form" id="adEmailSmtpForm" onsubmit="return ADERP.saveCommChannel(event, this, 'email')">
							<input type="hidden" name="channel" value="email">
							<label class="universe-form-field"><span><?php esc_html_e( 'Branch Name *', 'ad-universe-core' ); ?></span>
								<input type="text" name="branch_name" class="clean-input" value="<?php echo esc_attr( (string) ( $email_cfg['branch_name'] ?? 'Main Branch' ) ); ?>" placeholder="Main Branch" required>
							</label>
							<label class="universe-form-field"><span><?php esc_html_e( 'SMTP Host *', 'ad-universe-core' ); ?></span>
								<input type="text" name="smtp_host" id="adSmtpHostInp" class="clean-input" value="<?php echo esc_attr( (string) ( $email_cfg['smtp_host'] ?? '' ) ); ?>" placeholder="smtp.hostinger.com" oninput="if(this.value.toLowerCase().indexOf('hostinger')!==-1){var u=document.getElementById('adSmtpUserInp'),f=document.getElementById('adSmtpFromEmailInp');if(u&&f&&u.value.indexOf('@')!==-1){f.value=u.value.trim();}}" required>
							</label>
							<label class="universe-form-field"><span><?php esc_html_e( 'SMTP Port *', 'ad-universe-core' ); ?></span>
								<select name="port" id="adSmtpPortSel" class="clean-input" onchange="ADERP.syncSmtpPortEnc(this.value)">
									<option value="465" <?php selected( (int) ( $email_cfg['port'] ?? 465 ), 465 ); ?>>465 (SSL — Hostinger Recommended)</option>
									<option value="587" <?php selected( (int) ( $email_cfg['port'] ?? 465 ), 587 ); ?>>587 (TLS / STARTTLS)</option>
									<option value="25" <?php selected( (int) ( $email_cfg['port'] ?? 465 ), 25 ); ?>>25 (Standard Unencrypted)</option>
									<option value="2525" <?php selected( (int) ( $email_cfg['port'] ?? 465 ), 2525 ); ?>>2525 (Alternate TLS)</option>
								</select>
							</label>
							<label class="universe-form-field"><span><?php esc_html_e( 'Encryption *', 'ad-universe-core' ); ?></span>
								<select name="encryption" id="adSmtpEncSel" class="clean-input">
									<option value="ssl" <?php selected( (string) ( $email_cfg['encryption'] ?? 'ssl' ), 'ssl' ); ?>>SSL (Port 465)</option>
									<option value="tls" <?php selected( (string) ( $email_cfg['encryption'] ?? 'ssl' ), 'tls' ); ?>>TLS / STARTTLS (Port 587)</option>
									<option value="none" <?php selected( (string) ( $email_cfg['encryption'] ?? 'ssl' ), 'none' ); ?>>None</option>
								</select>
							</label>
							<label class="universe-form-field"><span><?php esc_html_e( 'SMTP Username *', 'ad-universe-core' ); ?></span>
								<input type="text" name="username" id="adSmtpUserInp" class="clean-input" value="<?php echo esc_attr( (string) ( $email_cfg['username'] ?? '' ) ); ?>" placeholder="support@yourdomain.com" autocomplete="username" oninput="var h=document.getElementById('adSmtpHostInp'),f=document.getElementById('adSmtpFromEmailInp');if(f&&(!f.value.trim()||(h&&h.value.toLowerCase().indexOf('hostinger')!==-1))){f.value=this.value.trim();}">
							</label>
							<div class="universe-form-field">
								<span><?php esc_html_e( 'SMTP Password *', 'ad-universe-core' ); ?> <?php if ( ! empty( $email_cfg['has_smtp_password'] ) ) : ?><small style="color:#15803d;font-weight:700;">(<?php echo esc_html__( 'Saved', 'ad-universe-core' ) . ' ' . esc_html( (string) $email_cfg['smtp_password_mask'] ); ?>)</small><?php endif; ?></span>
								<div class="ad-pwd-wrap">
									<input type="password" name="smtp_password" id="adSmtpPassInput" class="clean-input" value="" placeholder="<?php echo esc_attr( ! empty( $email_cfg['has_smtp_password'] ) ? 'Leave blank to keep saved password' : 'Enter SMTP mailbox password' ); ?>" autocomplete="new-password">
									<button type="button" class="ad-eye-toggle" aria-label="<?php esc_attr_e( 'Show or hide SMTP password', 'ad-universe-core' ); ?>" onclick="ADUniverseUI.togglePwdVisibility('adSmtpPassInput', this)">
										<i class="fa-solid fa-eye" aria-hidden="true"></i>
									</button>
								</div>
							</div>
							<label class="universe-form-field"><span><?php esc_html_e( 'From Email *', 'ad-universe-core' ); ?></span>
								<input type="email" name="from_email" id="adSmtpFromEmailInp" class="clean-input" value="<?php echo esc_attr( (string) ( $email_cfg['from_email'] ?? '' ) ); ?>" placeholder="support@yourdomain.com">
							</label>
							<label class="universe-form-field"><span><?php esc_html_e( 'From Name *', 'ad-universe-core' ); ?></span>
								<input type="text" name="from_name" id="adSmtpFromNameInp" class="clean-input" value="<?php echo esc_attr( (string) ( $email_cfg['display_name'] ?? 'AD Universe' ) ); ?>" placeholder="AD Universe Service">
							</label>
							<label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;grid-column:1 / -1;">
								<input type="checkbox" name="is_active" value="1" <?php checked( ! empty( $email_cfg['is_active'] ), true ); ?>>
								<?php esc_html_e( 'Activate Company Custom SMTP via WordPress phpmailer_init', 'ad-universe-core' ); ?>
							</label>
							<div data-ad-form-msg style="grid-column:1 / -1;" hidden></div>
							<div class="ad-form-actions" style="grid-column:1 / -1;">
								<button type="submit" class="detail-buy-button compact-pill"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?php esc_html_e( 'Save Email SMTP Settings', 'ad-universe-core' ); ?></button>
							</div>
						</form>

						<div class="ad-subbox" id="adSmtpTestBox" style="margin-top:16px;">
							<strong style="display:block;margin-bottom:8px;"><?php esc_html_e( 'Live SMTP Verification — Send Test Email', 'ad-universe-core' ); ?></strong>
							<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
								<input type="email" id="adTestEmailTo" class="clean-input" style="flex:1;min-width:220px;" value="<?php echo esc_attr( $def_to_em ); ?>" placeholder="recipient@example.com">
								<button type="button" class="detail-buy-button compact-pill" id="adSendTestEmailBtn" onclick="ADERP.sendCommTest('email')"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?php esc_html_e( 'Send Test Email', 'ad-universe-core' ); ?></button>
							</div>
							<?php if ( ! empty( $email_cfg['last_test_status'] ) ) : ?>
								<small class="ad-muted-note" style="display:block;margin-top:6px;">Last test (<?php echo esc_html( (string) ( $email_cfg['last_test_at'] ?? '' ) ); ?>): <?php echo esc_html( (string) $email_cfg['last_test_status'] ); ?></small>
							<?php endif; ?>
							<div class="ad-test-result-box" id="adTestEmailResult" hidden></div>
						</div>
					</div>

					<!-- TAB 2: DEDICATED SMS GATEWAY API SETUP -->
					<div class="ad-msg-tab-card" id="adMsgTabSms" data-msg-pane="sms" hidden>
						<h4 style="margin:0 0 4px;"><?php esc_html_e( 'SMS Gateway API Setup (Fast2SMS / MSG91 / Twilio / Custom HTTP)', 'ad-universe-core' ); ?></h4>
						<p class="service-sub" style="margin:0 0 12px;"><?php esc_html_e( 'Configure DLT & transactional SMS credentials separately from Email and WhatsApp.', 'ad-universe-core' ); ?></p>
						<form class="ad-erp-form" id="adSmsGatewayForm" onsubmit="return ADERP.saveCommChannel(event, this, 'sms')">
							<input type="hidden" name="channel" value="sms">
							<label class="universe-form-field"><span><?php esc_html_e( 'SMS Provider *', 'ad-universe-core' ); ?></span>
								<select name="sms_provider" id="adSmsProviderSel" class="clean-input" onchange="ADERP.onSmsProviderChange(this.value)">
									<option value="fast2sms" <?php selected( (string) ( $sms_cfg['sms_provider'] ?? 'fast2sms' ), 'fast2sms' ); ?>>Fast2SMS (India DLT / Quick)</option>
									<option value="msg91" <?php selected( (string) ( $sms_cfg['sms_provider'] ?? '' ), 'msg91' ); ?>>MSG91 (Flow / DLT API)</option>
									<option value="twilio" <?php selected( (string) ( $sms_cfg['sms_provider'] ?? '' ), 'twilio' ); ?>>Twilio Programmable SMS</option>
									<option value="custom" <?php selected( (string) ( $sms_cfg['sms_provider'] ?? '' ), 'custom' ); ?>>Custom HTTP GET / POST API</option>
								</select>
							</label>
							<div class="universe-form-field">
								<span><?php esc_html_e( 'API Key / Auth Token *', 'ad-universe-core' ); ?> <?php if ( ! empty( $sms_cfg['has_api_key'] ) ) : ?><small style="color:#15803d;font-weight:700;">(<?php echo esc_html__( 'Saved', 'ad-universe-core' ) . ' ' . esc_html( (string) $sms_cfg['api_key_mask'] ); ?>)</small><?php endif; ?></span>
								<div class="ad-pwd-wrap">
									<input type="password" name="api_key" id="adSmsApiKeyInput" class="clean-input" value="" placeholder="<?php echo esc_attr( ! empty( $sms_cfg['has_api_key'] ) ? 'Leave blank to keep saved API Key' : 'Enter SMS API Key or Twilio SID:Token' ); ?>" autocomplete="new-password">
									<button type="button" class="ad-eye-toggle" aria-label="<?php esc_attr_e( 'Show or hide SMS API Key', 'ad-universe-core' ); ?>" onclick="ADUniverseUI.togglePwdVisibility('adSmsApiKeyInput', this)">
										<i class="fa-solid fa-eye" aria-hidden="true"></i>
									</button>
								</div>
							</div>
							<label class="universe-form-field"><span><?php esc_html_e( 'Sender ID *', 'ad-universe-core' ); ?></span>
								<input type="text" name="sender_id" id="adSmsSenderInp" class="clean-input" value="<?php echo esc_attr( (string) ( $sms_cfg['sender_id'] ?? 'ADUNIV' ) ); ?>" placeholder="ADUNIV">
							</label>
							<label class="universe-form-field"><span><?php esc_html_e( 'DLT Template ID', 'ad-universe-core' ); ?></span>
								<input type="text" name="dlt_template_id" id="adSmsDltInp" class="clean-input" value="<?php echo esc_attr( (string) ( $sms_cfg['dlt_template_id'] ?? '' ) ); ?>" placeholder="120716XXXXXXXXXXXXX">
							</label>
							<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Endpoint URL *', 'ad-universe-core' ); ?></span>
								<input type="url" name="endpoint_url" id="adSmsEndpointInp" class="clean-input" value="<?php echo esc_attr( (string) ( $sms_cfg['endpoint_url'] ?? 'https://www.fast2sms.com/dev/bulkV2' ) ); ?>" placeholder="https://www.fast2sms.com/dev/bulkV2">
							</label>
							<label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;grid-column:1 / -1;">
								<input type="checkbox" name="is_active" value="1" <?php checked( ! empty( $sms_cfg['is_active'] ), true ); ?>>
								<?php esc_html_e( 'Enable SMS Gateway API for Live Dispatch', 'ad-universe-core' ); ?>
							</label>
							<div data-ad-form-msg style="grid-column:1 / -1;" hidden></div>
							<div class="ad-form-actions" style="grid-column:1 / -1;">
								<button type="submit" class="detail-buy-button compact-pill"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?php esc_html_e( 'Save SMS Gateway Settings', 'ad-universe-core' ); ?></button>
							</div>
						</form>

						<div class="ad-subbox" id="adSmsTestBox" style="margin-top:16px;">
							<strong style="display:block;margin-bottom:8px;"><?php esc_html_e( 'Send Test SMS via Gateway API', 'ad-universe-core' ); ?></strong>
							<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
								<input type="tel" id="adTestSmsMobile" class="clean-input" style="max-width:190px;" placeholder="10-digit mobile">
								<input type="text" id="adTestSmsText" class="clean-input" style="flex:1;min-width:200px;" value="AD Universe SMS Gateway test message." placeholder="Test SMS content">
								<button type="button" class="detail-buy-button compact-pill" id="adSendTestSmsBtn" onclick="ADERP.sendCommTest('sms')"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?php esc_html_e( 'Send Test SMS', 'ad-universe-core' ); ?></button>
							</div>
							<?php if ( ! empty( $sms_cfg['last_test_status'] ) ) : ?>
								<small class="ad-muted-note" style="display:block;margin-top:6px;">Last test (<?php echo esc_html( (string) ( $sms_cfg['last_test_at'] ?? '' ) ); ?>): <?php echo esc_html( (string) $sms_cfg['last_test_status'] ); ?></small>
							<?php endif; ?>
							<div class="ad-test-result-box" id="adTestSmsResult" hidden></div>
						</div>
					</div>

					<!-- TAB 3: DEDICATED WHATSAPP CLOUD API SETUP -->
					<div class="ad-msg-tab-card" id="adMsgTabWhatsapp" data-msg-pane="whatsapp" hidden>
						<h4 style="margin:0 0 4px;"><?php esc_html_e( 'WhatsApp Cloud API Setup (Meta Graph API)', 'ad-universe-core' ); ?></h4>
						<p class="service-sub" style="margin:0 0 12px;"><?php esc_html_e( 'Configure Meta Cloud Phone Number ID, WABA ID, Permanent Token, and Webhook Verify Token independently.', 'ad-universe-core' ); ?></p>
						<form class="ad-erp-form" id="adWhatsappCloudForm" onsubmit="return ADERP.saveCommChannel(event, this, 'whatsapp')">
							<input type="hidden" name="channel" value="whatsapp">
							<label class="universe-form-field"><span><?php esc_html_e( 'WhatsApp Phone Number ID *', 'ad-universe-core' ); ?></span>
								<input type="text" name="phone_number_id" id="adWaPhoneIdInp" class="clean-input" value="<?php echo esc_attr( (string) ( $wa_cfg['phone_number_id'] ?? '' ) ); ?>" placeholder="e.g. 104293847123456">
							</label>
							<label class="universe-form-field"><span><?php esc_html_e( 'WABA ID (WhatsApp Business Account ID) *', 'ad-universe-core' ); ?></span>
								<input type="text" name="waba_id" id="adWaWabaIdInp" class="clean-input" value="<?php echo esc_attr( (string) ( $wa_cfg['waba_id'] ?? '' ) ); ?>" placeholder="e.g. 109283746512345">
							</label>
							<div class="universe-form-field" style="grid-column:1 / -1;">
								<span><?php esc_html_e( 'Permanent Access Token *', 'ad-universe-core' ); ?> <?php if ( ! empty( $wa_cfg['has_access_token'] ) ) : ?><small style="color:#15803d;font-weight:700;">(<?php echo esc_html__( 'Saved', 'ad-universe-core' ) . ' ' . esc_html( (string) $wa_cfg['access_token_mask'] ); ?>)</small><?php endif; ?></span>
								<div class="ad-pwd-wrap">
									<input type="password" name="access_token" id="adWaTokenInput" class="clean-input" value="" placeholder="<?php echo esc_attr( ! empty( $wa_cfg['has_access_token'] ) ? 'Leave blank to keep saved Permanent Token' : 'EAAG... (Meta Permanent System User Token)' ); ?>" autocomplete="new-password">
									<button type="button" class="ad-eye-toggle" aria-label="<?php esc_attr_e( 'Show or hide WhatsApp Access Token', 'ad-universe-core' ); ?>" onclick="ADUniverseUI.togglePwdVisibility('adWaTokenInput', this)">
										<i class="fa-solid fa-eye" aria-hidden="true"></i>
									</button>
								</div>
							</div>
							<label class="universe-form-field"><span><?php esc_html_e( 'Default Template Name', 'ad-universe-core' ); ?></span>
								<input type="text" name="template_name" id="adWaTplInp" class="clean-input" value="<?php echo esc_attr( (string) ( $wa_cfg['template_name'] ?? 'hello_world' ) ); ?>" placeholder="hello_world">
							</label>
							<label class="universe-form-field"><span><?php esc_html_e( 'Template Language', 'ad-universe-core' ); ?></span>
								<input type="text" name="language_code" id="adWaLangInp" class="clean-input" value="<?php echo esc_attr( (string) ( $wa_cfg['language_code'] ?? 'en_US' ) ); ?>" placeholder="en_US">
							</label>

							<div class="ad-subbox" style="grid-column:1 / -1;display:grid;gap:8px;font-size:12px;">
								<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
									<span style="flex:1;min-width:220px;"><strong><?php esc_html_e( 'Webhook URL:', 'ad-universe-core' ); ?></strong> <code id="adWaWebhookCode"><?php echo esc_html( $wa_url ); ?></code></span>
									<button type="button" class="cat-chip active" onclick="ADUniverseUI.copyText(document.getElementById('adWaWebhookCode').textContent)">Copy Webhook URL</button>
								</div>
								<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
									<label style="flex:1;min-width:220px;display:flex;align-items:center;gap:8px;">
										<strong><?php esc_html_e( 'Verify Token:', 'ad-universe-core' ); ?></strong>
										<input type="text" name="verify_token" id="adWaVerifyTokenInp" class="clean-input" style="max-width:260px;padding:5px 9px;" value="<?php echo esc_attr( $wa_tok ); ?>">
									</label>
									<button type="button" class="cat-chip active" onclick="ADUniverseUI.copyText(document.getElementById('adWaVerifyTokenInp').value)">Copy Verify Token</button>
								</div>
							</div>

							<label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;grid-column:1 / -1;">
								<input type="checkbox" name="is_active" value="1" <?php checked( ! empty( $wa_cfg['is_active'] ), true ); ?>>
								<?php esc_html_e( 'Enable WhatsApp Cloud API for Customer Alerts', 'ad-universe-core' ); ?>
							</label>
							<div data-ad-form-msg style="grid-column:1 / -1;" hidden></div>
							<div class="ad-form-actions" style="grid-column:1 / -1;">
								<button type="submit" class="detail-buy-button compact-pill"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?php esc_html_e( 'Save WhatsApp Cloud Settings', 'ad-universe-core' ); ?></button>
							</div>
						</form>

						<div class="ad-subbox" id="adWhatsappTestBox" style="margin-top:16px;">
							<strong style="display:block;margin-bottom:8px;"><?php esc_html_e( 'Send Test WhatsApp via Meta Cloud API', 'ad-universe-core' ); ?></strong>
							<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
								<input type="tel" id="adTestWaMobile" class="clean-input" style="max-width:190px;" placeholder="e.g. 919825012345">
								<select id="adTestWaMode" class="clean-input" style="max-width:165px;">
									<option value="text">Text Message</option>
									<option value="template">Approved Template</option>
								</select>
								<input type="text" id="adTestWaText" class="clean-input" style="flex:1;min-width:180px;" value="AD Universe WhatsApp Cloud API test message." placeholder="Test WhatsApp text">
								<button type="button" class="detail-buy-button compact-pill" id="adSendTestWaBtn" onclick="ADERP.sendCommTest('whatsapp')"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> <?php esc_html_e( 'Send Test WhatsApp', 'ad-universe-core' ); ?></button>
							</div>
							<?php if ( ! empty( $wa_cfg['last_test_status'] ) ) : ?>
								<small class="ad-muted-note" style="display:block;margin-top:6px;">Last test (<?php echo esc_html( (string) ( $wa_cfg['last_test_at'] ?? '' ) ); ?>): <?php echo esc_html( (string) $wa_cfg['last_test_status'] ); ?></small>
							<?php endif; ?>
							<div class="ad-test-result-box" id="adTestWaResult" hidden></div>
						</div>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adIntPaneWebhooks" hidden>
					<h3><?php esc_html_e( 'Connect CRM Leads (Google Ads & Facebook Lead Webhooks)', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'connect_lead_webhook')">
						<label class="universe-form-field"><span>Lead Provider *</span>
							<select name="provider" class="clean-input"><option value="google_ads">Google Ads Lead Form Webhook</option><option value="facebook_leads">Facebook / Meta Instant Leads</option></select>
						</label>
						<label class="universe-form-field"><span>Branch Name</span><input type="text" name="branch_name" class="clean-input" value="Main Branch"></label>
						<div class="ad-form-actions" style="display:flex;flex-wrap:wrap;gap:10px;">
							<button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Connect Webhook', 'ad-universe-core' ); ?></button>
							<button type="button" class="cat-chip active" onclick="ADERP.call('test_lead_webhook',{provider:'google_ads'})"><?php esc_html_e( 'Test Google Lead Capture', 'ad-universe-core' ); ?></button>
							<button type="button" class="cat-chip active" onclick="ADERP.call('test_lead_webhook',{provider:'facebook_leads'})"><?php esc_html_e( 'Test Facebook Lead Capture', 'ad-universe-core' ); ?></button>
						</div>
					</form>
					<div class="ad-subbox" style="margin-top:14px;display:grid;gap:8px;font-size:12px;">
						<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
							<span><strong>Google Webhook URL:</strong> <?php echo esc_html( $gads_url ); ?></span>
							<button type="button" class="cat-chip active" onclick="ADUniverseUI.copyText('<?php echo esc_js( $gads_url ); ?>')">Copy</button>
						</div>
						<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
							<span><strong>Webhook Key:</strong> <?php echo esc_html( $gads_key ); ?></span>
							<button type="button" class="cat-chip active" onclick="ADUniverseUI.copyText('<?php echo esc_js( $gads_key ); ?>')">Copy</button>
						</div>
						<div class="ad-muted-note">Connected Webhooks: <?php echo esc_html( (string) count( $hooks ) ); ?></div>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( isset( $tabs['support_sub'] ) ) : ?>
			<?php
			$sup_tix = $data['support_tickets'] ?? array();
			?>
			<section class="ad-erp-panel <?php echo 'support_sub' === $first_tab ? 'active' : ''; ?>" id="erpTab_support_sub">
				<div class="ad-white-card ad-erp-card ad-subpane active" id="adSupPanePlan">
					<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
						<h3 style="margin:0;"><?php esc_html_e( 'My Subscriptions & Plan Quotas', 'ad-universe-core' ); ?></h3>
						<button type="button" class="cat-chip active" onclick="window.print()"><?php esc_html_e( 'Print Subscription', 'ad-universe-core' ); ?></button>
					</div>
					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>Package ID</th><th>Tier</th><th>Start Date</th><th>End Date</th><th>Max Users</th><th>Max Branches</th><th>Status</th></tr></thead>
							<tbody>
								<tr>
									<td><strong><?php echo esc_html( (string) ( $crow['company_code'] ?? 'ADU-001' ) ); ?></strong></td>
									<td><span class="ad-status-pill"><?php echo esc_html( strtoupper( (string) ( $crow['package_tier'] ?? 'PREMIER' ) ) ); ?></span></td>
									<td><?php echo esc_html( (string) ( $crow['valid_from'] ?? '—' ) ); ?></td>
									<td><?php echo esc_html( (string) ( $crow['valid_until'] ?? '—' ) ); ?></td>
									<td><?php echo esc_html( (string) ( $crow['max_users'] ?? 25 ) ); ?></td>
									<td><?php echo esc_html( (string) ( $crow['max_branches'] ?? 5 ) ); ?></td>
									<td><?php echo esc_html( (string) ( $crow['status'] ?? 'active' ) ); ?></td>
								</tr>
							</tbody>
						</table>
					</div>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adSupPaneNew" hidden>
					<h3><?php esc_html_e( 'Add Support Ticket or Customization Request', 'ad-universe-core' ); ?></h3>
					<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_support_ticket')">
						<label class="universe-form-field"><span>Request Type *</span><select name="ticket_kind" class="clean-input"><option value="support">Support Ticket</option><option value="customization">Customization Request</option></select></label>
						<label class="universe-form-field"><span>Product / Module</span><select name="product_type" class="clean-input"><option value="Entire Software">Entire Software</option><option value="Billing & GST">Billing & GST</option><option value="CRM & Service">CRM & Service</option><option value="Mobile App">Mobile App</option></select></label>
						<label class="universe-form-field"><span>Urgency</span><select name="urgency" class="clean-input"><option value="Normal">Normal</option><option value="High">High</option><option value="Very Urgent">Very Urgent</option></select></label>
						<label class="universe-form-field"><span>Subject *</span><input type="text" name="subject" class="clean-input" placeholder="Short summary" required></label>
						<label class="universe-form-field" style="grid-column:1 / -1;"><span>Description / Message *</span><input type="text" name="message" class="clean-input" placeholder="Explain issue or custom feature needed" required></label>
						<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Submit Ticket / Request', 'ad-universe-core' ); ?></button></div>
					</form>
				</div>

				<div class="ad-white-card ad-erp-card ad-subpane" id="adSupPaneList" hidden>
					<h3><?php esc_html_e( 'Support & Customization Tickets', 'ad-universe-core' ); ?></h3>
					<div class="ad-table-scroll">
						<table class="ad-erp-table">
							<thead><tr><th>Ticket No</th><th>Type</th><th>Subject</th><th>Status</th><th>Quick Reply</th></tr></thead>
							<tbody>
								<?php if ( empty( $sup_tix ) ) : ?>
									<tr><td colspan="5"><?php esc_html_e( 'No support or customization tickets yet.', 'ad-universe-core' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $sup_tix as $st ) : ?>
										<tr>
											<td><strong><?php echo esc_html( (string) $st['ticket_no'] ); ?></strong></td>
											<td><?php echo esc_html( strtoupper( (string) $st['ticket_kind'] ) ); ?></td>
											<td><?php echo esc_html( (string) $st['subject'] ); ?><br><small><?php echo esc_html( (string) $st['message'] ); ?></small></td>
											<td><span class="ad-status-pill"><?php echo esc_html( (string) $st['status'] ); ?></span></td>
											<td>
												<form class="ad-inline-form" onsubmit="return ADERP.submit(event, 'reply_support_ticket')">
													<input type="hidden" name="ticket_id" value="<?php echo (int) $st['id']; ?>">
													<input type="text" name="reply" class="clean-input" placeholder="Reply..." required style="min-width:120px;">
													<button type="submit" class="cat-chip active">Send</button>
												</form>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

			</section>
		<?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render World Countries & States Master Explorer + Add/List Card.
	 *
	 * @param array<int,array<string,mixed>> $locs Saved custom locations.
	 */
	public static function render_locations_master_card( array $locs ): string {
		ob_start();
		?>
		<div class="ad-white-card ad-erp-card">
			<header class="adu-crm-directory-bar">
				<div>
					<h3 style="margin:0;"><?php esc_html_e( 'Worldwide Country & State Master (Pre-Filled 250 Countries)', 'ad-universe-core' ); ?></h3>
					<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Browse pre-filled countries & states globally, or add custom Country / State entries below.', 'ad-universe-core' ); ?></p>
				</div>
			</header>
			<div class="ad-erp-form" data-ad-loc-group="explorer_world" style="margin-bottom:16px;">
				<label class="universe-form-field"><span>Browse Pre-Filled Country</span>
					<select class="clean-input" data-ad-loc-role="country" data-ad-default="India"><option value="India">India</option></select>
				</label>
				<label class="universe-form-field"><span>Filtered States / Provinces</span>
					<select class="clean-input" data-ad-loc-role="state" data-ad-default="Gujarat"><option value="Gujarat">Gujarat</option></select>
				</label>
			</div>
			<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_location')">
				<label class="universe-form-field"><span>Country *</span><input type="text" name="country" class="clean-input" value="India" placeholder="e.g. India / United Arab Emirates" required></label>
				<label class="universe-form-field"><span>State / Province *</span><input type="text" name="state_name" class="clean-input" placeholder="e.g. Gujarat" required></label>
				<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Add Country / State to Master', 'ad-universe-core' ); ?></button></div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render City, Area & Pincode Master Card (Cascading from Country & State).
	 *
	 * @param array<int,array<string,mixed>> $locs Saved custom locations.
	 */
	public static function render_city_area_master_card( array $locs ): string {
		ob_start();
		?>
		<div class="ad-white-card ad-erp-card">
			<header class="adu-crm-directory-bar">
				<div>
					<h3 style="margin:0;"><?php esc_html_e( 'City, Area / Zone & Pincode Master', 'ad-universe-core' ); ?></h3>
					<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Select Country -> State -> City -> Area from pre-filled data or add custom service Areas & Pincodes for ticket allocation.', 'ad-universe-core' ); ?></p>
				</div>
			</header>
			<div class="ad-erp-form" data-ad-loc-group="explorer_area" style="margin-bottom:16px;">
				<label class="universe-form-field"><span>Country</span><select class="clean-input" data-ad-loc-role="country" data-ad-default="India"><option value="India">India</option></select></label>
				<label class="universe-form-field"><span>State</span><select class="clean-input" data-ad-loc-role="state" data-ad-default="Gujarat"><option value="Gujarat">Gujarat</option></select></label>
				<label class="universe-form-field"><span>City</span><select class="clean-input" data-ad-loc-role="city" data-ad-default="Vadodara"><option value="Vadodara">Vadodara</option></select></label>
				<label class="universe-form-field"><span>Area / Zone</span><select class="clean-input" data-ad-loc-role="area" data-ad-default="Alkapuri"><option value="Alkapuri">Alkapuri</option></select></label>
			</div>
			<form class="ad-erp-form" data-ad-loc-group="master_add" onsubmit="return ADERP.submit(event, 'save_location')">
				<label class="universe-form-field"><span>Country *</span><select name="country" class="clean-input" data-ad-loc-role="country" data-ad-default="India" required><option value="India">India</option></select></label>
				<label class="universe-form-field"><span>State / Province *</span><select name="state_name" class="clean-input" data-ad-loc-role="state" data-ad-default="Gujarat" required><option value="Gujarat">Gujarat</option></select></label>
				<label class="universe-form-field"><span>City / District *</span><input type="text" name="city_name" class="clean-input" value="Vadodara" placeholder="e.g. Vadodara" required></label>
				<label class="universe-form-field"><span>Area / Zone Name *</span><input type="text" name="area_name" class="clean-input" placeholder="e.g. Vasna Road" required></label>
				<label class="universe-form-field"><span>Pincode / ZIP</span><input type="text" name="pincode" class="clean-input" placeholder="e.g. 390015"></label>
				<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save City / Area to Master', 'ad-universe-core' ); ?></button></div>
			</form>
			<div class="ad-table-scroll" style="margin-top:16px;">
				<table class="ad-erp-table">
					<thead><tr><th>Country</th><th>State</th><th>City</th><th>Area / Zone</th><th>Pincode</th><th>Action</th></tr></thead>
					<tbody>
						<?php if ( empty( $locs ) ) : ?>
							<tr><td colspan="6"><?php esc_html_e( '250 Countries, States, Cities & seed Areas active. Add custom areas/cities above.', 'ad-universe-core' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $locs as $lc ) : ?>
								<tr>
									<td><?php echo esc_html( (string) $lc['country'] ); ?></td>
									<td><?php echo esc_html( (string) $lc['state_name'] ); ?></td>
									<td><?php echo esc_html( (string) ( $lc['city_name'] ?: 'All Cities' ) ); ?></td>
									<td><strong><?php echo esc_html( (string) ( $lc['area_name'] ?? '—' ) ); ?></strong></td>
									<td><?php echo esc_html( (string) ( $lc['pincode'] ?? '—' ) ); ?></td>
									<td><button type="button" class="cat-chip" onclick="ADERP.call('delete_location',{location_id:<?php echo (int) $lc['id']; ?>})"><?php esc_html_e( 'Remove', 'ad-universe-core' ); ?></button></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
