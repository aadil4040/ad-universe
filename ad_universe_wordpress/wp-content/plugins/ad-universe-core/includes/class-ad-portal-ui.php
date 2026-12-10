<?php
/**
 * AD Universe Frontend Enterprise Portal Workspace UI (v1.2.0)
 * Left-Side Menu ONLY (.ad-suite-shell + .pub-rail), ZERO top horizontal menu bar,
 * Phase 7 white AD Universe KPI/panel cards with centered metric numbers, labeled field grids,
 * strict Technician privacy, Customer 360 + Appliances, 6-Digit OTP, and Approval -> Bill Gate.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Portal_UI {

	/**
	 * Normalize legacy TKT-2026- prefixes into compact TKT-26- format for table/card display.
	 */
	public static function format_short_ticket( string $ticket ): string {
		return (string) preg_replace( '/^TKT-20(\d{2})-/', 'TKT-$1-', $ticket );
	}

	/**
	 * Strip automated QA filler phrases from issue categories and descriptions.
	 */
	public static function clean_issue_text( string $text ): string {
		return trim(
			(string) preg_replace(
				array( '/\b(zero\s+reload\s+assign(?:ment)?\s+test|q\d+\s+reload\s+assign(?:ment)?\s+test|reload\s+assign(?:ment)?\s+test)\b/i', '/\s{2,}/' ),
				array( '', ' ' ),
				$text
			),
			" \t\n\r\0\x0B·-:"
		);
	}

	/**
	 * Format rich searchable customer <option> tags with code, mobile, area and GSTIN.
	 *
	 * @param array<int,array<string,mixed>> $customers Customer rows.
	 */
	public static function render_customer_options( array $customers, string $mode = 'full' ): string {
		$out = '';
		foreach ( $customers as $c ) {
			$name   = trim( (string) ( $c['full_name'] ?? '' ) );
			$code   = trim( (string) ( $c['customer_code'] ?? '' ) );
			$mobile = trim( (string) ( $c['mobile'] ?? '' ) );
			$area   = trim( (string) ( $c['area'] ?? '' ) );
			$city   = trim( (string) ( $c['city'] ?? '' ) );
			$state  = trim( (string) ( $c['state_name'] ?? '' ) );
			$pin    = trim( (string) ( $c['pincode'] ?? '' ) );
			$gstin  = trim( (string) ( $c['gstin'] ?? '' ) );
			$parts  = array_filter(
				array(
					$name,
					$code,
					$mobile,
					implode( ', ', array_filter( array( $area, $city ) ) ),
					'' !== $gstin ? 'GSTIN: ' . $gstin : '',
					'loyalty' === $mode ? ( (int) ( $c['loyalty_points'] ?? 0 ) . ' pts' ) : '',
				),
				static fn( $v ) => '' !== (string) $v
			);
			$label = implode( ' · ', $parts );
			$out  .= sprintf(
				'<option value="%s" data-name="%s" data-code="%s" data-mobile="%s" data-area="%s" data-city="%s" data-state="%s" data-pincode="%s" data-gstin="%s">%s</option>',
				esc_attr( (string) ( $c['id'] ?? '' ) ),
				esc_attr( $name ),
				esc_attr( $code ),
				esc_attr( $mobile ),
				esc_attr( $area ),
				esc_attr( $city ),
				esc_attr( $state ),
				esc_attr( $pin ),
				esc_attr( $gstin ),
				esc_html( $label )
			);
		}
		return $out;
	}

	/**
	 * Render a Company Admin Branch selector field or hidden locked branch_id input for Branch Staff.
	 */
	private static function render_branch_field( array $branches, array $branch_scope, string $label = 'Assign Branch *', string $field_id = '' ): string {
		$cur_bid = (int) ( $branch_scope['branch_id'] ?? 0 );
		if ( $cur_bid <= 0 ) {
			$cur_bid = (int) ( $branch_scope['hq_branch_id'] ?? 0 );
		}
		if ( empty( $branch_scope['can_switch'] ) || empty( $branches ) ) {
			return '<input type="hidden" name="branch_id" value="' . esc_attr( (string) $cur_bid ) . '">';
		}
		$id_attr = '' !== $field_id ? ' id="' . esc_attr( $field_id ) . '"' : '';
		$html    = '<label class="universe-form-field"><span>' . esc_html( $label ) . '</span><select name="branch_id"' . $id_attr . ' class="clean-input">';
		foreach ( $branches as $br ) {
			$bid  = (int) ( $br['id'] ?? 0 );
			$lbl  = (string) ( $br['branch_code'] ?? '' ) . ' · ' . (string) ( $br['branch_name'] ?? '' ) . ( ! empty( $br['is_hq'] ) ? ' (HQ)' : '' );
			$sel  = $bid === $cur_bid ? ' selected' : '';
			$html .= '<option value="' . esc_attr( (string) $bid ) . '"' . $sel . '>' . esc_html( $lbl ) . '</option>';
		}
		$html .= '</select></label>';
		return $html;
	}

	/**
	 * Render interactive Frontend Portal Workspace with Left-Side Navigation Rail.
	 */
	public static function render_workspace( string $portal_role ): string {
		$user     = wp_get_current_user();
		$cid      = AD_Universe_Security::get_company_id();
		$uid      = get_current_user_id();
		$data     = AD_Universe_ERP_API::get_dashboard_data( $portal_role, $cid, $uid );
		$crow_pre = $data['company_row'] ?? array();
		if ( 'platform' !== $portal_role && ! empty( $crow_pre ) && ! AD_Universe_Security::is_company_subscription_valid( $crow_pre ) ) {
			return '<div class="service-card-clean" style="max-width:480px;margin:40px auto;text-align:center;"><h2>' . esc_html__( 'Subscription Expired', 'ad-universe-core' ) . '</h2><p class="service-sub">' . esc_html__( 'Your company subscription or 14-day trial has expired or been suspended. Please contact the platform administrator to renew.', 'ad-universe-core' ) . '</p></div>';
		}
		$cslug_qs = ( 'platform' !== $portal_role && ! empty( $crow_pre['company_slug'] ) ) ? sanitize_title( (string) $crow_pre['company_slug'] ) : '';
		$ajax_url     = admin_url( 'admin-ajax.php' );
		$nonce        = wp_create_nonce( 'ad_portal_api_nonce' );
		$csv_raw      = admin_url( 'admin-post.php?action=ad_erp_export_csv' );
		$xlsx_tpl_raw = admin_url( 'admin-ajax.php?action=ad_erp_xlsx&mode=template' );
		$xlsx_exp_raw = admin_url( 'admin-ajax.php?action=ad_erp_xlsx&mode=export' );
		if ( '' !== $cslug_qs && function_exists( 'add_query_arg' ) ) {
			$csv_raw      = add_query_arg( 'company_slug', $cslug_qs, $csv_raw );
			$xlsx_tpl_raw = add_query_arg( 'company_slug', $cslug_qs, $xlsx_tpl_raw );
			$xlsx_exp_raw = add_query_arg( 'company_slug', $cslug_qs, $xlsx_exp_raw );
		}
		$csv_url      = wp_nonce_url( $csv_raw, 'ad_erp_csv_nonce' );
		$xlsx_tpl_url = wp_nonce_url( $xlsx_tpl_raw, 'ad_erp_csv_nonce' );
		$xlsx_exp_url = wp_nonce_url( $xlsx_exp_raw, 'ad_erp_csv_nonce' );

		$complaints   = $data['complaints'] ?? array();
		$customers    = $data['customers'] ?? array();
		$cust_addrs   = $data['customer_addresses'] ?? array();
		$my_cust_row  = $data['customer_row'] ?? array();
		$techs        = $data['technicians'] ?? array();
		$my_tech    = $data['my_technician'] ?? null;
		$my_comms   = $data['my_commissions'] ?? array();
		$my_apps    = $data['my_appliances'] ?? array();
		$inventory  = $data['inventory'] ?? array();
		$part_subs  = $data['part_submissions'] ?? array();
		$amcs       = $data['amc'] ?? array();
		$pms        = $data['pm'] ?? array();
		$invoices   = $data['invoices'] ?? array();
		$bookings   = $data['bookings'] ?? array();
		$payroll    = $data['payroll'] ?? array();
		$rentals    = $data['rental_allocations'] ?? array();
		$hr_reqs    = $data['hr_requests'] ?? array();
		$hr_exps    = $data['hr_expenses'] ?? array();
		$crow       = $data['company_row'] ?? array();
		$features   = $data['features'] ?? array();
		$crm_masters = $data['crm_masters'] ?? array();
		$appliances = $data['appliances'] ?? array();
		$sched_svcs = $data['scheduled_services'] ?? array();
		$mfg_orders = $data['manufacturing_orders'] ?? array();
		$cust_notifs = $data['notifications'] ?? array();
		$seat_usage   = $data['seat_usage'] ?? array(
			'limit'        => (int) ( $crow['max_users'] ?? 100 ),
			'used'         => 0,
			'available'    => (int) ( $crow['max_users'] ?? 100 ),
			'active_staff' => 0,
			'active_techs' => 0,
			'members'      => array(),
		);
		$custom_roles    = $data['custom_roles'] ?? array();
		$branches        = is_array( $data['branches'] ?? null ) ? $data['branches'] : array();
		$branch_scope    = is_array( $data['branch_scope'] ?? null ) ? $data['branch_scope'] : array(
			'branch_id'       => 0,
			'hq_branch_id'    => 0,
			'is_consolidated' => true,
			'can_switch'      => ( 'admin' === $portal_role ),
			'branch_code'     => 'MAIN',
			'branch_name'     => 'Main Branch (HQ)',
		);
		$stock_transfers = is_array( $data['stock_transfers'] ?? null ) ? $data['stock_transfers'] : array();
		$stock_movements = is_array( $data['stock_movements'] ?? null ) ? $data['stock_movements'] : array();
		$branch_by_id    = array();
		foreach ( $branches as $br_item ) {
			$branch_by_id[ (int) ( $br_item['id'] ?? 0 ) ] = $br_item;
		}
		$has_crole_ui = in_array( $portal_role, array( 'crm', 'billing' ), true ) && null !== AD_Universe_Security::get_user_custom_role( $uid, $cid );
		$ui_rbac      = static fn( string $mod, string $act = 'view' ): bool => AD_Universe_Security::user_has_rbac_perm( $uid, $cid, $portal_role, $mod, $act );
		$can_cust_wr  = $has_crole_ui ? ( $ui_rbac( 'customers', 'create' ) || $ui_rbac( 'customers', 'edit' ) ) : ( 'billing' !== $portal_role );
		$can_tech_ui  = in_array( $portal_role, array( 'admin', 'crm', 'platform' ), true ) || ( $has_crole_ui && $ui_rbac( 'technicians' ) );
		$can_inv_add  = in_array( $portal_role, array( 'admin', 'platform' ), true ) || ( $has_crole_ui && $ui_rbac( 'inventory', 'create' ) );
		$can_inv_edit = in_array( $portal_role, array( 'admin', 'billing', 'platform' ), true ) || ( $has_crole_ui && $ui_rbac( 'inventory', 'edit' ) );
		$can_mfg_edit = in_array( $portal_role, array( 'admin', 'billing', 'platform' ), true ) || ( $has_crole_ui && $ui_rbac( 'manufacturing', 'edit' ) );

		$cat_opts    = AD_Universe_Security::get_master_category_choices( $crm_masters );
		$brand_opts  = AD_Universe_Security::get_master_choices(
			$crm_masters,
			'brand',
			AD_Universe_Security::get_master_choices( $crm_masters, 'oem', array( 'AD Universe', 'Aquaguard', 'Kent', 'Pureit', 'Livpure', 'LG', 'Samsung' ) )
		);
		$issue_opts    = AD_Universe_Security::get_master_choices( $crm_masters, 'complaint_issue', array( 'RO Leakage', 'Low Water Flow', 'Bad Taste / High TDS', 'Pump / Motor Failure', 'Not Heating', 'Routine PM Service', 'New Installation' ) );
		$source_opts   = AD_Universe_Security::get_master_choices( $crm_masters, 'complaint_source', array( 'Phone Call', 'WhatsApp', 'Website', 'IndiaMart', 'Walk-In', 'Reference' ) );
		$pay_opts      = AD_Universe_Security::get_master_choices( $crm_masters, 'payment_mode', array( 'Cash', 'UPI', 'Card', 'Bank Transfer', 'Razorpay Link' ) );
		$exp_opts      = AD_Universe_Security::get_master_choices( $crm_masters, 'expense_type', array( 'Travel', 'Food', 'Spare Part', 'Medical', 'Other' ) );
		$hsn_opts      = AD_Universe_Security::get_master_choices( $crm_masters, 'hsn', array( '8421', '8516', '8415', '9987' ) );
		$amc_plan_opts = AD_Universe_Security::get_amc_plan_masters( $crm_masters );

		if ( 'customer' === $portal_role && class_exists( 'AD_Universe_Customer_PWA' ) ) {
			return AD_Universe_Customer_PWA::render_app(
				array(
					'user'           => $user,
					'ajax_url'       => $ajax_url,
					'nonce'          => $nonce,
					'complaints'     => $complaints,
					'cust_addrs'     => $cust_addrs,
					'my_cust_row'    => $my_cust_row,
					'my_apps'        => $my_apps,
					'amcs'           => $amcs,
					'invoices'       => $invoices,
					'inventory'      => $inventory,
					'cust_notifs'    => $cust_notifs,
					'issue_opts'     => $issue_opts,
					'cat_opts'       => $cat_opts,
					'brand_opts'     => $brand_opts,
					'promo_banners'  => $data['promo_banners'] ?? array(),
					'company_public' => $data['company_public'] ?? array(),
				)
			);
		}
		if ( 'technician' === $portal_role && class_exists( 'AD_Universe_Technician_PWA' ) ) {
			return AD_Universe_Technician_PWA::render_app(
				array(
					'user'             => $user,
					'ajax_url'         => $ajax_url,
					'nonce'            => $nonce,
					'complaints'       => $complaints,
					'my_technician'    => $my_tech,
					'my_commissions'   => $my_comms,
					'inventory'        => $inventory,
					'tech_stock'       => $data['tech_stock'] ?? array(),
					'part_submissions' => $part_subs,
					'mfg_orders'       => $mfg_orders,
					'company_public'   => $data['company_public'] ?? array(),
				)
			);
		}

		$open_comp = count( array_filter( $complaints, static fn( $c ) => ! in_array( (string) ( $c['status'] ?? '' ), array( 'Closed', 'Cancelled' ), true ) ) );
		$revenue   = array_reduce( $invoices, static fn( $sum, $i ) => $sum + (float) ( $i['paid_amount'] ?? 0 ), 0.0 );
		$groups    = self::get_grouped_nav( $portal_role, $features );
		$flat_tabs = array();
		foreach ( $groups as $grp ) {
			foreach ( $grp['items'] as $k => $meta ) {
				$tkey = $meta['target'] ?? $k;
				if ( ! isset( $flat_tabs[ $tkey ] ) ) {
					$flat_tabs[ $tkey ] = $meta;
				}
			}
		}
		$first_tab = ( 'platform' === $portal_role && isset( $flat_tabs['companies'] ) )
			? 'companies'
			: ( isset( $flat_tabs['dispatch'] ) ? 'dispatch' : ( array_key_first( $flat_tabs ) ?: 'crm' ) );
		$office_workspace = in_array( $portal_role, array( 'admin', 'crm', 'billing', 'platform' ), true );
		$can_dispatch = in_array( $portal_role, array( 'admin', 'crm' ), true ) || ( $has_crole_ui && $ui_rbac( 'complaints', 'assign' ) );
		$company_name = (string) ( $crow['name'] ?? 'AD Universe' );
		$company_slug = 'platform' === $portal_role ? '' : sanitize_title( (string) ( $crow['company_slug'] ?? '' ) );
		$shell_cid    = 'platform' === $portal_role ? 0 : $cid;
		$c_sett_brand = 'platform' !== $portal_role ? ( json_decode( (string) ( $crow['settings_json'] ?? '{}' ), true ) ?: array() ) : array();
		$brand_prim   = function_exists( 'sanitize_hex_color' ) ? ( sanitize_hex_color( (string) ( $c_sett_brand['brand_primary_color'] ?? '' ) ) ?: '' ) : '';
		$brand_acc    = function_exists( 'sanitize_hex_color' ) ? ( sanitize_hex_color( (string) ( $c_sett_brand['brand_accent_color'] ?? '' ) ) ?: '' ) : '';
		$brand_logo   = ! empty( $c_sett_brand['brand_logo_url'] ) ? esc_url( (string) $c_sett_brand['brand_logo_url'] ) : '';
		$brand_style  = '';
		if ( '' !== $brand_prim ) {
			$brand_style .= '--ad-primary:' . $brand_prim . ';--ad-accent:' . $brand_prim . ';--ad-kpi-num:' . $brand_prim . ';';
		}
		if ( '' !== $brand_acc ) {
			$brand_style .= '--ad-primary-hover:' . $brand_acc . ';--ad-accent-hover:' . $brand_acc . ';';
		}
		$days_left = ! empty( $crow['valid_until'] ) ? max( 0, (int) ceil( ( strtotime( (string) $crow['valid_until'] ) - time() ) / 86400 ) ) : 0;

		ob_start();
		?>
		<script>(function(){var stored;try{stored=localStorage.getItem('ad_theme');}catch(e){}document.documentElement.dataset.theme=stored==='dark'?'dark':'light';})();</script>
		<div class="ad-portal-shell ad-suite-shell<?php echo $office_workspace ? ' ad-reference-workspace' : ''; ?>" data-ajax="<?php echo esc_url( $ajax_url ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-portal-role="<?php echo esc_attr( $portal_role ); ?>" data-company-id="<?php echo esc_attr( (string) $shell_cid ); ?>" data-company-slug="<?php echo esc_attr( $company_slug ); ?>"<?php echo '' !== $brand_style ? ' style="' . esc_attr( $brand_style ) . '"' : ''; ?>>
			<!-- LEFT-SIDE NAVIGATION RAIL ONLY -->
			<aside class="pub-rail ad-portal-rail" id="adPublicRail" aria-label="<?php esc_attr_e( 'Workspace navigation', 'ad-universe-core' ); ?>">
				<div class="pub-rail-top">
					<a class="pub-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
						<span class="ad-office-mark has-logo"><img class="ad-office-logo-img" src="<?php echo esc_url( $brand_logo ?: ad_universe_asset_url( 'img/company-logo.png' ) ); ?>" width="28" height="20" alt="<?php echo esc_attr( $company_name ); ?> Logo"></span>
						<?php if ( $office_workspace ) : ?>
							<span class="ad-office-brand"><strong>AD Universe</strong><small><?php esc_html_e( 'Water Service & Enterprise ERP', 'ad-universe-core' ); ?></small></span>
						<?php else : ?>
							<span class="pub-nav-label"><?php echo esc_html( $company_name ); ?></span>
						<?php endif; ?>
					</a>
					<button type="button" class="pub-rail-close" onclick="ADUniverseUI.toggleLeftRail(false)" aria-label="<?php esc_attr_e( 'Close navigation', 'ad-universe-core' ); ?>">
						<i class="fa-solid fa-xmark" aria-hidden="true"></i>
					</button>
				</div>

				<input type="search" class="ad-portal-rail-search" aria-label="<?php esc_attr_e( 'Filter menu', 'ad-universe-core' ); ?>" placeholder="<?php esc_attr_e( 'Filter menu...', 'ad-universe-core' ); ?>" oninput="ADERP.filterPortalMenu(this.value)">

				<nav class="pub-nav" aria-label="<?php esc_attr_e( 'Portal Modules', 'ad-universe-core' ); ?>">
					<?php foreach ( $groups as $gidx => $grp ) : ?>
						<?php if ( ! empty( $grp['flat'] ) ) : ?>
							<?php foreach ( $grp['items'] as $tkey => $tmeta ) : ?>
								<?php
								$target   = $tmeta['target'] ?? $tkey;
								$subpane  = $tmeta['pane'] ?? '';
								$subarg   = $tmeta['subarg'] ?? '';
								$is_act   = $target === $first_tab && '' === $subpane;
								$onclick  = '' !== $subpane
									? sprintf( "ADERP.switchSubPane('%s','%s',this,'%s')", esc_js( $target ), esc_js( $subpane ), esc_js( $subarg ) )
									: sprintf( "ADERP.switchTab('%s',this)", esc_js( $target ) );
								?>
								<button type="button" class="pub-nav-btn ad-erp-tab-btn <?php echo $is_act ? 'active' : ''; ?>" data-erp-tab="<?php echo esc_attr( $target ); ?>" <?php if ( '' !== $subpane ) : ?>data-erp-pane="<?php echo esc_attr( $subpane ); ?>"<?php endif; ?> <?php if ( '' !== $subarg ) : ?>data-erp-subarg="<?php echo esc_attr( $subarg ); ?>"<?php endif; ?> <?php echo $is_act ? 'aria-current="page"' : ''; ?> onclick="<?php echo $onclick; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
									<span class="pub-icon"><i class="fa-solid <?php echo esc_attr( $tmeta['icon'] ); ?>" aria-hidden="true"></i></span>
									<span class="pub-nav-label"><?php echo esc_html( $tmeta['label'] ); ?></span>
								</button>
							<?php endforeach; ?>
						<?php else : ?>
							<?php
							$mod_open = ! empty( $grp['open'] ) || ( 'platform' === $portal_role && 0 === $gidx );
							?>
							<details class="ad-portal-details ad-nav-module" <?php echo $mod_open ? 'open' : ''; ?>>
								<summary>
									<span class="ad-nav-mod-title">
										<?php if ( ! empty( $grp['icon'] ) ) : ?><i class="fa-solid <?php echo esc_attr( $grp['icon'] ); ?>" aria-hidden="true"></i><?php endif; ?>
										<span class="pub-nav-label"><?php echo esc_html( $grp['label'] ); ?></span>
									</span>
									<i class="fa-solid fa-chevron-down ad-nav-caret" aria-hidden="true"></i>
								</summary>
								<div class="ad-nav-sub">
									<?php foreach ( $grp['items'] as $tkey => $tmeta ) : ?>
										<?php
										$target   = $tmeta['target'] ?? $tkey;
										$subpane  = $tmeta['pane'] ?? '';
										$subarg   = $tmeta['subarg'] ?? '';
										$is_first = $target === $first_tab && ! empty( $tmeta['default'] );
										$onclick  = '' !== $subpane
											? sprintf( "ADERP.switchSubPane('%s','%s',this,'%s')", esc_js( $target ), esc_js( $subpane ), esc_js( $subarg ) )
											: sprintf( "ADERP.switchTab('%s',this)", esc_js( $target ) );
										?>
										<button type="button" class="pub-nav-btn ad-erp-tab-btn ad-nav-sub-btn <?php echo $is_first ? 'active' : ''; ?>" data-erp-tab="<?php echo esc_attr( $target ); ?>" <?php if ( '' !== $subpane ) : ?>data-erp-pane="<?php echo esc_attr( $subpane ); ?>"<?php endif; ?> <?php if ( '' !== $subarg ) : ?>data-erp-subarg="<?php echo esc_attr( $subarg ); ?>"<?php endif; ?> <?php echo $is_first ? 'aria-current="page"' : ''; ?> onclick="<?php echo $onclick; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
											<span class="pub-icon"><i class="fa-solid <?php echo esc_attr( $tmeta['icon'] ); ?>" aria-hidden="true"></i></span>
											<span class="pub-nav-label"><?php echo esc_html( $tmeta['label'] ); ?></span>
										</button>
									<?php endforeach; ?>
								</div>
							</details>
						<?php endif; ?>
					<?php endforeach; ?>
				</nav>

				<div class="pub-rail-foot">
					<?php if ( ! $office_workspace && function_exists( 'ad_universe_render_utility_controls' ) ) : ?>
						<div style="display:flex;flex-wrap:wrap;gap:6px;padding:4px 6px 8px;">
							<?php echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
					<?php if ( $office_workspace ) : ?>
						<div class="ad-office-signature"><span class="ad-office-mark has-logo is-sm"><img class="ad-office-logo-img" src="<?php echo esc_url( ad_universe_asset_url( 'img/company-logo.png' ) ); ?>" width="24" height="17" alt=""></span><span><strong><?php echo esc_html( $company_name ); ?></strong><small><?php esc_html_e( 'Water Service & Enterprise ERP', 'ad-universe-core' ); ?></small></span></div>
					<?php endif; ?>
					<?php if ( $office_workspace ) : ?>
						<div class="adu-portal-plan">
							<strong><?php echo esc_html( strtoupper( (string) ( $crow['package_tier'] ?? 'PREMIER' ) ) ); ?> PLAN</strong>
							<span><?php echo esc_html( isset( $data['seat_usage'] ) ? ( $days_left . ' days · ' . (int) ( $seat_usage['used'] ?? 0 ) . '/' . (int) ( $crow['max_users'] ?? 100 ) . ' Seats' ) : ( $days_left . ' days · ' . (int) ( $crow['max_users'] ?? 100 ) . ' Seat Limit' ) ); ?></span>
						</div>
					<?php endif; ?>
					<?php
					$logout_role_arg = ( 'platform' === $portal_role ) ? 'owner' : $portal_role;
					$logout_slug     = ! empty( $crow['company_slug'] ) ? (string) $crow['company_slug'] : null;
					$logout_target   = ( 'owner' === $logout_role_arg )
						? add_query_arg( 'ad_portal', 'owner', home_url( '/' ) )
						: ( function_exists( 'ad_universe_resolve_portal_url' )
							? ad_universe_resolve_portal_url( $logout_role_arg, $logout_slug )
							: add_query_arg( 'ad_portal', $logout_role_arg, home_url( '/' ) ) );
					?>
					<a href="<?php echo esc_url( wp_logout_url( $logout_target ) ); ?>" style="color:#fecaca;">
						<span class="pub-icon"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
						<span class="pub-nav-label"><?php esc_html_e( 'Sign out', 'ad-universe-core' ); ?></span>
					</a>
				</div>
			</aside>
			<div class="pub-rail-backdrop" id="adRailBackdrop" onclick="ADUniverseUI.toggleLeftRail(false)"></div>

			<div class="ad-suite-main">
				<!-- Minimal Breadcrumb Header (Zero Horizontal Menu Bar!) -->
				<header class="pub-bar" role="banner">
					<div class="pub-bar-path">
						<button type="button" class="pub-menu" onclick="ADUniverseUI.toggleLeftRail()" aria-label="<?php esc_attr_e( 'Open navigation', 'ad-universe-core' ); ?>">
							<i class="fa-solid fa-bars" aria-hidden="true"></i>
						</button>
						<span class="pub-bar-product"><?php echo esc_html( strtoupper( $portal_role ) ); ?></span>
						<span class="pub-path-slash" aria-hidden="true">/</span>
						<span class="pub-bar-current" id="adPortalCrumb"><?php echo esc_html( $flat_tabs[ $first_tab ]['label'] ?? 'Workspace' ); ?></span>
					</div>
					<?php
					$search_placeholder = 'platform' === $portal_role
						? __( 'Search company name, code or owner email…', 'ad-universe-core' )
						: ( $office_workspace ? __( 'Search customer, mobile, ticket or appliance…', 'ad-universe-core' ) : __( 'Search tickets, parts...', 'ad-universe-core' ) );
					?>
					<div class="ad-crm-topsearch" style="position:relative;">
						<i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
						<input type="search" id="adTopGlobalSearchInput" aria-label="<?php esc_attr_e( 'Search the workspace', 'ad-universe-core' ); ?>" placeholder="<?php echo esc_attr( $search_placeholder ); ?>" oninput="window.adGlobalTopSearch && adGlobalTopSearch(this.value)" onfocus="window.adGlobalTopSearch && adGlobalTopSearch(this.value)">
						<?php if ( $office_workspace ) : ?><kbd class="ad-office-shortcut">Ctrl + K</kbd><?php endif; ?>
						<div id="adTopSearchDrop" class="ad-topsearch-drop"></div>
					</div>
					<?php if ( 'platform' !== $portal_role && $office_workspace ) : ?>
						<?php if ( ! empty( $branch_scope['can_switch'] ) ) : ?>
							<div class="ad-top-branch-wrap" style="display:flex;align-items:center;gap:6px;flex:none;">
								<select id="adTopBranchSwitcher" class="clean-input compact-sel" aria-label="<?php esc_attr_e( 'Filter Active Branch', 'ad-universe-core' ); ?>" onchange="ADERP.switchActiveBranch && ADERP.switchActiveBranch(this.value)" style="min-width:195px;max-width:255px;">
									<option value="0" <?php selected( (int) ( $branch_scope['branch_id'] ?? 0 ), 0 ); ?>><?php esc_html_e( 'All Branches (Consolidated HQ)', 'ad-universe-core' ); ?></option>
									<?php foreach ( $branches as $br_opt ) : ?>
										<option value="<?php echo (int) ( $br_opt['id'] ?? 0 ); ?>" <?php selected( (int) ( $branch_scope['branch_id'] ?? 0 ), (int) ( $br_opt['id'] ?? 0 ) ); ?>>
											<?php echo esc_html( (string) ( $br_opt['branch_code'] ?? '' ) . ' · ' . (string) ( $br_opt['branch_name'] ?? '' ) . ( ! empty( $br_opt['is_hq'] ) ? ' (HQ)' : '' ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
						<?php else : ?>
							<span class="ad-dispatch-pill" id="adBranchLockBadge" title="<?php esc_attr_e( 'Branch-Isolated Session', 'ad-universe-core' ); ?>" style="flex:none;">
								<i class="fa-solid fa-code-branch" aria-hidden="true"></i>
								<?php echo esc_html( (string) ( $branch_scope['branch_code'] ?? 'MAIN' ) . ' · ' . (string) ( $branch_scope['branch_name'] ?? 'Main Branch (HQ)' ) ); ?>
							</span>
						<?php endif; ?>
					<?php endif; ?>
					<?php if ( 'platform' === $portal_role ) : ?>
						<script>
						window.AD_CUSTOMER_INDEX = [];
						window.AD_CUSTOMER_ADDRESSES = [];
						window.AD_APPLIANCE_INDEX = [];
						window.AD_INVENTORY_INDEX = [];
						window.AD_TECHNICIANS_INDEX = [];
						window.AD_SCHEDULED_SERVICES = [];
						window.AD_MFG_ORDERS = [];
						window.AD_ANALYTICS_DATA = { complaints: [], invoices: [] };
						window.AD_COMPANY_FEATURES = <?php echo wp_json_encode( $features, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_PORTAL_COMPANY = { name: 'AD Universe Platform', upiId: '', gmapsKey: '' };
						</script>
					<?php elseif ( in_array( $portal_role, array( 'admin', 'crm', 'billing' ), true ) ) : ?>
						<?php
						$addr_label_map = array();
						foreach ( $cust_addrs as $ca_row ) {
							$addr_label_map[ (int) ( $ca_row['id'] ?? 0 ) ] = trim( (string) ( $ca_row['label'] ?? 'Home' ) . ( ! empty( $ca_row['area'] ) ? ' · ' . $ca_row['area'] : '' ) );
						}
						?>
						<script>
						window.AD_CUSTOMER_INDEX = <?php echo wp_json_encode( array_map( static fn( $c ) => array( 'id' => (int) $c['id'], 'code' => (string) $c['customer_code'], 'name' => (string) $c['full_name'], 'mobile' => (string) $c['mobile'], 'email' => (string) ( $c['email'] ?? '' ), 'contactPerson' => (string) ( $c['contact_person'] ?? '' ), 'country' => (string) ( $c['country'] ?? 'India' ), 'stateName' => (string) ( $c['state_name'] ?? 'Gujarat' ), 'city' => (string) ( $c['city'] ?? 'Vadodara' ), 'area' => (string) ( $c['area'] ?? '' ), 'pincode' => (string) ( $c['pincode'] ?? '' ), 'address' => (string) ( $c['address'] ?? '' ), 'siteDetails' => (string) ( $c['site_details'] ?? '' ), 'gstin' => (string) ( $c['gstin'] ?? '' ), 'creditLimit' => (float) ( $c['credit_limit'] ?? 0 ), 'creditDays' => (int) ( $c['credit_days'] ?? 0 ), 'transportInfo' => (string) ( $c['transport_info'] ?? '' ), 'isActive' => ! isset( $c['is_active'] ) || ! empty( $c['is_active'] ), 'portalLogin' => (string) ( $c['portal_login'] ?? '' ), 'wpUserId' => (int) ( $c['wp_user_id'] ?? 0 ) ), $customers ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_CUSTOMER_ADDRESSES = <?php echo wp_json_encode( array_map( static fn( $ad ) => array( 'id' => (int) $ad['id'], 'customerId' => (int) $ad['customer_id'], 'label' => (string) ( $ad['label'] ?? 'Home' ), 'addressLine' => (string) ( $ad['address_line'] ?? '' ), 'country' => (string) ( $ad['country'] ?? 'India' ), 'stateName' => (string) ( $ad['state_name'] ?? 'Gujarat' ), 'city' => (string) ( $ad['city'] ?? 'Vadodara' ), 'area' => (string) ( $ad['area'] ?? '' ), 'pincode' => (string) ( $ad['pincode'] ?? '' ), 'lat' => isset( $ad['lat'] ) && is_numeric( $ad['lat'] ) ? (float) $ad['lat'] : null, 'lng' => isset( $ad['lng'] ) && is_numeric( $ad['lng'] ) ? (float) $ad['lng'] : null, 'isDefault' => ! empty( $ad['is_default'] ) ), $cust_addrs ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_APPLIANCE_INDEX = <?php echo wp_json_encode( array_map( static fn( $a ) => array( 'id' => (int) $a['id'], 'customerId' => (int) $a['customer_id'], 'addressId' => (int) ( $a['address_id'] ?? 0 ), 'addressLabel' => $addr_label_map[ (int) ( $a['address_id'] ?? 0 ) ] ?? '', 'category' => (string) ( $a['category'] ?? 'RO Purifier' ), 'brand' => (string) ( $a['brand'] ?? '' ), 'modelName' => (string) ( $a['model_name'] ?? '' ), 'label' => trim( $a['brand'] . ' ' . $a['model_name'] ), 'serial' => (string) ( $a['serial_number'] ?? '' ), 'purchaseDate' => (string) ( $a['purchase_date'] ?? '' ), 'warrantyUntil' => (string) ( $a['warranty_until'] ?? '' ), 'photoUrl' => (string) ( $a['photo_url'] ?? '' ), 'inventoryId' => (int) ( $a['inventory_id'] ?? 0 ), 'isActive' => ! isset( $a['is_active'] ) || ! empty( $a['is_active'] ) ), $appliances ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_XLSX_URLS = <?php echo wp_json_encode( array( 'template' => $xlsx_tpl_url, 'export' => $xlsx_exp_url ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_INVENTORY_INDEX = <?php echo wp_json_encode( array_map( static fn( $it ) => array( 'id' => (int) $it['id'], 'branchId' => (int) ( $it['branch_id'] ?? 0 ), 'code' => (string) ( $it['part_code'] ?? '' ), 'name' => (string) $it['name'], 'category' => (string) ( $it['category'] ?? 'RO Purifier' ), 'brand' => (string) ( $it['brand'] ?? 'AD Universe' ), 'hsnCode' => (string) ( $it['hsn_code'] ?? '' ), 'description' => (string) ( $it['description'] ?? '' ), 'defaultWarrantyMonths' => (int) ( $it['default_warranty_months'] ?? 0 ), 'defaultWarrantyFrequency' => (string) ( $it['default_warranty_frequency'] ?? '' ), 'sellingPrice' => (float) ( $it['selling_price'] ?? 0 ), 'costPrice' => (float) ( $it['cost_price'] ?? $it['selling_price'] ?? 0 ), 'gstPct' => (float) ( $it['gst_pct'] ?? 18 ), 'stockQty' => (float) ( $it['stock_qty'] ?? 0 ), 'isActive' => ! isset( $it['is_active'] ) || ! empty( $it['is_active'] ) ), $inventory ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_BRANCH_SCOPE = <?php echo wp_json_encode( $branch_scope, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_BRANCHES_LIST = <?php echo wp_json_encode( $branches, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_AMC_PLANS_MASTER = <?php echo wp_json_encode( $amc_plan_opts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_TECHNICIANS_INDEX = <?php echo wp_json_encode( array_map( static fn( $t ) => array( 'id' => (int) $t['id'], 'name' => (string) $t['full_name'], 'mobile' => (string) ( $t['mobile'] ?? '' ), 'categories' => (string) ( $t['categories'] ?? $t['skills'] ?? 'RO Purifier' ), 'skills' => (string) ( $t['skills'] ?? '' ), 'areas' => (string) ( $t['service_areas'] ?? '' ), 'commissionPct' => (float) ( $t['commission_pct'] ?? 10 ), 'baseSalary' => (float) ( $t['base_salary'] ?? 0 ), 'isOnline' => ! empty( $t['is_online'] ), 'isActive' => ! isset( $t['is_active'] ) || ! empty( $t['is_active'] ) ), $techs ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_SCHEDULED_SERVICES = <?php echo wp_json_encode( $sched_svcs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_MFG_ORDERS = <?php echo wp_json_encode( $mfg_orders, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						<?php
						$analytics_cust_map = array();
						foreach ( $customers as $acu ) {
							$analytics_cust_map[ (int) $acu['id'] ] = array( 'name' => (string) ( $acu['full_name'] ?? '' ), 'area' => (string) ( $acu['area'] ?? '' ) );
						}
						$analytics_tech_map = array();
						foreach ( $techs as $at ) {
							$analytics_tech_map[ (int) $at['id'] ] = (string) ( $at['full_name'] ?? '' );
						}
						$analytics_complaints = array_map(
							static function ( array $cp ) use ( $analytics_cust_map, $analytics_tech_map ): array {
								$cid_k = (int) ( $cp['customer_id'] ?? 0 );
								$tid_k = (int) ( $cp['technician_id'] ?? 0 );
								$area  = trim( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? ( $analytics_cust_map[ $cid_k ]['area'] ?? '' ) ) ) ?: 'General';
								$cat   = trim( (string) ( $cp['dispatch_category'] ?? $cp['problem_category'] ?? 'Service' ) ) ?: 'Service';
								$cdate = substr( (string) ( $cp['created_at'] ?? gmdate( 'Y-m-d' ) ), 0, 10 );
								return array(
									'id'          => (int) ( $cp['id'] ?? 0 ),
									'ticket'      => self::format_short_ticket( (string) ( $cp['ticket_no'] ?? '' ) ),
									'customerId'  => $cid_k,
									'customer'    => (string) ( $cp['dispatch_customer'] ?? ( $analytics_cust_map[ $cid_k ]['name'] ?? 'Customer' ) ),
									'area'        => $area,
									'category'    => $cat,
									'issue'       => self::clean_issue_text( (string) ( $cp['problem_category'] ?? 'Service' ) ) ?: 'Service',
									'status'      => (string) ( $cp['status'] ?? 'New' ),
									'tech'        => $analytics_tech_map[ $tid_k ] ?? 'Unassigned',
									'date'        => $cdate,
									'month'       => substr( $cdate, 0, 7 ),
								);
							},
							$complaints
						);
						$analytics_invoices = array_map(
							static function ( array $iv ) use ( $analytics_cust_map ): array {
								$cid_k = (int) ( $iv['customer_id'] ?? 0 );
								$idate = substr( (string) ( $iv['created_at'] ?? gmdate( 'Y-m-d' ) ), 0, 10 );
								return array(
									'id'        => (int) ( $iv['id'] ?? 0 ),
									'invoiceNo' => (string) ( $iv['invoice_no'] ?? '' ),
									'customer'  => (string) ( $analytics_cust_map[ $cid_k ]['name'] ?? 'Customer' ),
									'total'     => round( (float) ( $iv['grand_total'] ?? 0 ), 2 ),
									'paid'      => round( (float) ( $iv['paid_amount'] ?? 0 ), 2 ),
									'status'    => (string) ( $iv['payment_status'] ?? 'Unpaid' ),
									'date'      => $idate,
									'month'     => substr( $idate, 0, 7 ),
								);
							},
							array_values( array_filter( $invoices, static fn( $iv ) => empty( $iv['is_held'] ) ) )
						);
						?>
						window.AD_ANALYTICS_DATA = <?php echo wp_json_encode( array( 'complaints' => $analytics_complaints, 'invoices' => $analytics_invoices ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_MASTER_CATEGORIES = <?php echo wp_json_encode( $cat_opts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_CUSTOMER_COMPLAINTS = <?php echo wp_json_encode( array_map( static fn( array $cp ): array => array( 'id' => (int) ( $cp['id'] ?? 0 ), 'customerId' => (int) ( $cp['customer_id'] ?? 0 ), 'applianceId' => (int) ( $cp['appliance_id'] ?? 0 ), 'ticket' => self::format_short_ticket( (string) ( $cp['ticket_no'] ?? '' ) ), 'category' => trim( (string) ( $cp['dispatch_category'] ?? $cp['problem_category'] ?? 'Service' ) ), 'issue' => self::clean_issue_text( (string) ( $cp['problem_category'] ?? 'Service' ) ), 'status' => (string) ( $cp['status'] ?? 'New' ), 'date' => substr( (string) ( $cp['created_at'] ?? '' ), 0, 10 ) ), $complaints ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_WORLD_LOCATIONS_URL = <?php echo wp_json_encode( AD_UNIVERSE_CORE_URL . 'assets/data/world-locations.json' ); ?>;
						window.AD_CUSTOM_LOCATIONS = <?php echo wp_json_encode( $data['locations'] ?? array(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_COMPANY_FEATURES = <?php echo wp_json_encode( $features, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						<?php $c_sett_arr = json_decode( (string) ( $crow['settings_json'] ?? '{}' ), true ) ?: array(); ?>
						window.AD_PORTAL_COMPANY = <?php echo wp_json_encode( array( 'name' => $company_name, 'upiId' => sanitize_text_field( (string) ( $c_sett_arr['upi_qr_id'] ?? $c_sett_arr['upi_id'] ?? 'aduniverse@icici' ) ), 'gmapsKey' => sanitize_text_field( (string) ( $c_sett_arr['google_maps_api_key'] ?? '' ) ), 'brandPrimary' => $brand_prim, 'brandAccent' => $brand_acc, 'brandLogo' => $brand_logo ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						</script>
					<?php elseif ( 'customer' === $portal_role ) : ?>
						<?php
						$my_addr_map = array();
						foreach ( $cust_addrs as $ca_row ) {
							$my_addr_map[ (int) ( $ca_row['id'] ?? 0 ) ] = trim( (string) ( $ca_row['label'] ?? 'Home' ) . ( ! empty( $ca_row['area'] ) ? ' · ' . $ca_row['area'] : '' ) );
						}
						?>
						<script>
						window.AD_CUSTOMER_ROW = <?php echo wp_json_encode( array( 'id' => (int) ( $my_cust_row['id'] ?? 0 ), 'name' => (string) ( $my_cust_row['full_name'] ?? '' ), 'mobile' => (string) ( $my_cust_row['mobile'] ?? '' ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_CUSTOMER_ADDRESSES = <?php echo wp_json_encode( array_map( static fn( $ad ) => array( 'id' => (int) $ad['id'], 'customerId' => (int) $ad['customer_id'], 'label' => (string) ( $ad['label'] ?? 'Home' ), 'addressLine' => (string) ( $ad['address_line'] ?? '' ), 'country' => (string) ( $ad['country'] ?? 'India' ), 'stateName' => (string) ( $ad['state_name'] ?? 'Gujarat' ), 'city' => (string) ( $ad['city'] ?? 'Vadodara' ), 'area' => (string) ( $ad['area'] ?? '' ), 'pincode' => (string) ( $ad['pincode'] ?? '' ), 'lat' => isset( $ad['lat'] ) && is_numeric( $ad['lat'] ) ? (float) $ad['lat'] : null, 'lng' => isset( $ad['lng'] ) && is_numeric( $ad['lng'] ) ? (float) $ad['lng'] : null, 'isDefault' => ! empty( $ad['is_default'] ) ), $cust_addrs ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_APPLIANCE_INDEX = <?php echo wp_json_encode( array_map( static fn( $a ) => array( 'id' => (int) $a['id'], 'customerId' => (int) $a['customer_id'], 'addressId' => (int) ( $a['address_id'] ?? 0 ), 'addressLabel' => $my_addr_map[ (int) ( $a['address_id'] ?? 0 ) ] ?? '', 'category' => (string) ( $a['category'] ?? 'RO Purifier' ), 'brand' => (string) ( $a['brand'] ?? '' ), 'modelName' => (string) ( $a['model_name'] ?? '' ), 'label' => trim( $a['brand'] . ' ' . $a['model_name'] ), 'serial' => (string) ( $a['serial_number'] ?? '' ), 'purchaseDate' => (string) ( $a['purchase_date'] ?? '' ), 'warrantyUntil' => (string) ( $a['warranty_until'] ?? '' ), 'photoUrl' => (string) ( $a['photo_url'] ?? '' ), 'inventoryId' => (int) ( $a['inventory_id'] ?? 0 ), 'isActive' => ! isset( $a['is_active'] ) || ! empty( $a['is_active'] ) ), $my_apps ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_WORLD_LOCATIONS_URL = <?php echo wp_json_encode( AD_UNIVERSE_CORE_URL . 'assets/data/world-locations.json' ); ?>;
						</script>
					<?php elseif ( 'technician' === $portal_role ) : ?>
						<script>
						window.AD_INVENTORY_INDEX = <?php echo wp_json_encode( array_map( static fn( $it ) => array( 'id' => (int) $it['id'], 'code' => (string) ( $it['part_code'] ?? '' ), 'name' => (string) $it['name'], 'category' => (string) ( $it['category'] ?? 'Spares' ), 'sellingPrice' => (float) ( $it['selling_price'] ?? 0 ), 'stockQty' => (float) ( $it['stock_qty'] ?? 0 ) ), $inventory ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						<?php $c_sett_arr = json_decode( (string) ( $crow['settings_json'] ?? '{}' ), true ) ?: array(); ?>
						window.AD_PORTAL_COMPANY = <?php echo wp_json_encode( array( 'name' => $company_name, 'upiId' => sanitize_text_field( (string) ( $c_sett_arr['upi_qr_id'] ?? $c_sett_arr['upi_id'] ?? 'aduniverse@icici' ) ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_TECH_COMPLAINTS = <?php echo wp_json_encode( $complaints, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_TECH_PARTS = <?php echo wp_json_encode( $part_subs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						window.AD_TECH_MFG = <?php echo wp_json_encode( $mfg_orders, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
						</script>
					<?php endif; ?>
					<div class="ad-topbar-controls" style="flex:none;">
						<?php if ( function_exists( 'ad_universe_render_utility_controls' ) ) echo ad_universe_render_utility_controls(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php if ( $office_workspace ) : ?>
							<span class="ad-office-user" title="<?php echo esc_attr( $user->display_name ?: $user->user_login ); ?>"><?php echo esc_html( strtoupper( substr( $user->display_name ?: $user->user_login, 0, 2 ) ) ); ?></span>
						<?php else : ?>
							<span class="ad-portal-user-label" style="font-size:12.5px;font-weight:700;"><?php echo esc_html( $user->display_name ?: $user->user_login ); ?></span>
						<?php endif; ?>
						<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="pub-top-sign is-logout" aria-label="<?php esc_attr_e( 'Logout', 'ad-universe-core' ); ?>">
							<i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
							<span><?php esc_html_e( 'Logout', 'ad-universe-core' ); ?></span>
						</a>
					</div>
				</header>

				<div class="ad-suite-content">
					<div id="adErpToast" class="ad-booking-feedback" role="status" style="display:none;margin-bottom:14px;"></div>
					<?php if ( isset( $flat_tabs['dispatch'] ) ) : ?>
						<?php require __DIR__ . '/views/dispatch.php'; ?>
					<?php endif; ?>
					<?php if ( 'technician' !== $portal_role && isset( $flat_tabs['overview'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'overview' === $first_tab ? 'active' : ''; ?>" id="erpTab_overview">
							<?php if ( 'customer' === $portal_role ) : ?>
								<div class="ad-kpi-grid">
									<div class="ad-kpi-card" onclick="ADERP.switchTab('crm')"><span><?php esc_html_e( 'Open Complaints', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $open_comp ); ?></strong></div>
									<div class="ad-kpi-card" onclick="ADERP.switchTab('crm')"><span><?php esc_html_e( 'My Appliances', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $my_apps ) ); ?></strong></div>
									<div class="ad-kpi-card" onclick="ADERP.switchTab('billing')"><span><?php esc_html_e( 'My Invoices', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $invoices ) ); ?></strong></div>
									<div class="ad-kpi-card"><span><?php esc_html_e( 'Unread Alerts', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $cust_notifs ) ); ?></strong></div>
								</div>
								<?php if ( ! empty( $cust_notifs ) ) : ?>
									<div class="ad-white-card ad-erp-card" style="margin-bottom:14px;">
										<h3><?php esc_html_e( 'Service & AMC Reminder Alerts', 'ad-universe-core' ); ?></h3>
										<div style="display:grid;gap:8px;margin-top:8px;">
											<?php foreach ( array_slice( $cust_notifs, 0, 4 ) as $cn ) : ?>
												<div class="ad-subbox" style="font-size:12.5px;"><strong><?php echo esc_html( (string) $cn['title'] ); ?></strong> — <?php echo esc_html( (string) $cn['message'] ); ?></div>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endif; ?>
								<div class="ad-white-card ad-erp-card">
									<h3><?php esc_html_e( 'Quick Actions', 'ad-universe-core' ); ?></h3>
									<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:10px;">
										<button type="button" class="detail-buy-button compact-pill" onclick="ADERP.switchTab('crm')"><?php esc_html_e( 'Book Service / Register Appliance', 'ad-universe-core' ); ?></button>
										<button type="button" class="detail-buy-button compact-pill" onclick="ADERP.switchTab('billing')"><?php esc_html_e( 'My Invoices', 'ad-universe-core' ); ?></button>
									</div>
								</div>
							<?php else : ?>
								<?php
								$area_breakdown = array();
								$cat_breakdown  = array();
								foreach ( $complaints as $cp_d ) {
									$ak = trim( (string) ( $cp_d['area'] ?? $cp_d['dispatch_area'] ?? 'General' ) ) ?: 'General';
									$ck = trim( (string) ( $cp_d['dispatch_category'] ?? $cp_d['problem_category'] ?? 'Service' ) ) ?: 'Service';
									$area_breakdown[ $ak ] = ( $area_breakdown[ $ak ] ?? 0 ) + 1;
									$cat_breakdown[ $ck ]  = ( $cat_breakdown[ $ck ] ?? 0 ) + 1;
								}
								arsort( $area_breakdown );
								arsort( $cat_breakdown );

								// Compute 6-month Service & Revenue real buckets (plus month-wise clickable nodes/bars)
								$cur_y = (int) gmdate( 'Y' );
								$cur_m = (int) gmdate( 'n' );
								$monthly_buckets = array();
								for ( $m_off = 5; $m_off >= 0; $m_off-- ) {
									$tot_m = ( $cur_y * 12 + ( $cur_m - 1 ) ) - $m_off;
									$by    = intdiv( $tot_m, 12 );
									$bm    = ( $tot_m % 12 ) + 1;
									$ym_k  = sprintf( '%04d-%02d', $by, $bm );
									$ts_k  = gmmktime( 0, 0, 0, $bm, 1, $by );
									$monthly_buckets[ $ym_k ] = array(
										'ym'      => $ym_k,
										'short'   => gmdate( 'M', $ts_k ),
										'label'   => gmdate( 'M Y', $ts_k ),
										'calls'   => 0,
										'revenue' => 0.0,
									);
								}
								foreach ( $complaints as $cp_m ) {
									$c_ym = substr( (string) ( $cp_m['created_at'] ?? '' ), 0, 7 );
									if ( isset( $monthly_buckets[ $c_ym ] ) ) {
										++$monthly_buckets[ $c_ym ]['calls'];
									}
								}
								foreach ( $invoices as $iv_m ) {
									if ( ! empty( $iv_m['is_held'] ) ) {
										continue;
									}
									$i_ym = substr( (string) ( $iv_m['created_at'] ?? '' ), 0, 7 );
									if ( isset( $monthly_buckets[ $i_ym ] ) ) {
										$monthly_buckets[ $i_ym ]['revenue'] += (float) ( $iv_m['grand_total'] ?? 0 );
									}
								}
								$call_vals   = array_values( array_map( static fn( $b ) => (int) $b['calls'], $monthly_buckets ) );
								$rev_vals    = array_values( array_map( static fn( $b ) => (float) $b['revenue'], $monthly_buckets ) );
								$max_calls_m = ! empty( $call_vals ) ? max( 1, max( $call_vals ) ) : 1;
								$max_rev_m   = ! empty( $rev_vals ) ? max( 1.0, max( $rev_vals ) ) : 1.0;

								$total_comp  = max( 1, count( $complaints ) );
								$done_comp   = count( array_filter( $complaints, static fn( $c ) => in_array( (string) ( $c['status'] ?? '' ), array( 'Work Completed', 'OTP Verified', 'Completed', 'Closed' ), true ) ) );
								$done_pct    = (int) round( ( $done_comp / $total_comp ) * 100 );
								$now_ts      = time();
								$unres_3 = 0; $unres_6 = 0; $unres_12 = 0; $unres_12p = 0;
								$pending_c = 0; $assigned_c = 0; $break_c = 0; $pm_c = 0;
								foreach ( $complaints as $cp_row ) {
									$st_c  = (string) ( $cp_row['status'] ?? '' );
									$cf_c  = json_decode( (string) ( $cp_row['custom_fields_json'] ?? '{}' ), true ) ?: array();
									$ctype = strtolower( (string) ( $cf_c['call_type'] ?? $cp_row['problem_category'] ?? '' ) );
									$is_open = ! in_array( $st_c, array( 'Work Completed', 'OTP Verified', 'Completed', 'Closed', 'Cancelled' ), true );
									if ( $is_open ) {
										$days_old = (int) floor( max( 0, $now_ts - strtotime( (string) ( $cp_row['created_at'] ?? 'now' ) ) ) / 86400 );
										if ( $days_old <= 3 ) ++$unres_3;
										elseif ( $days_old <= 6 ) ++$unres_6;
										elseif ( $days_old <= 12 ) ++$unres_12;
										else ++$unres_12p;
									}
									if ( in_array( $st_c, array( 'New', 'Open', 'Pending' ), true ) ) ++$pending_c;
									if ( in_array( $st_c, array( 'Assigned', 'Accepted', 'En Route', 'On the Way', 'Arrived', 'In Repair' ), true ) ) ++$assigned_c;
									if ( str_contains( $ctype, 'break' ) || str_contains( $ctype, 'leak' ) || str_contains( $ctype, 'flow' ) ) ++$break_c;
									if ( str_contains( $ctype, 'pm' ) || str_contains( $ctype, 'routine' ) || str_contains( strtolower( (string) ( $cp_row['service_type'] ?? '' ) ), 'amc' ) ) ++$pm_c;
								}
								$pending_svcs_ov = count( array_filter( $sched_svcs, static fn( $sv ) => ! in_array( (string) ( $sv['status'] ?? '' ), array( 'Completed', 'Cancelled', 'Closed' ), true ) ) );
								$stock_val_total = 0.0;
								foreach ( $inventory as $iv_item ) {
									$stock_val_total += (float) ( $iv_item['stock_qty'] ?? 0 ) * (float) ( $iv_item['selling_price'] ?? 0 );
								}
								$segs_on   = count( $complaints ) > 0 ? max( 1, (int) round( ( $done_pct / 100 ) * 5 ) ) : 0;
								$r_outer   = 52;
								$c_outer   = round( 2 * M_PI * $r_outer, 1 );
								$dash_out  = round( ( $done_pct / 100 ) * $c_outer, 1 );
								$r_inner   = 37;
								$c_inner   = round( 2 * M_PI * $r_inner, 1 );
								$cust_pct  = min( 100, count( $customers ) > 0 ? 78 : 0 );
								$dash_in   = round( ( $cust_pct / 100 ) * $c_inner, 1 );
								?>
								<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
									<div>
										<h2 style="font-size:1.15rem;font-weight:800;margin:0;"><?php esc_html_e( 'Executive Analytics & SLA Overview', 'ad-universe-core' ); ?></h2>
									</div>
									<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
										<button type="button" class="ad-erp-action" onclick="ADERP.openAnalyticsModal && ADERP.openAnalyticsModal({})"><i class="fa-solid fa-table-list" aria-hidden="true"></i><span><?php esc_html_e( 'Open Drill-Down Report', 'ad-universe-core' ); ?></span></button>
										<div class="ad-mode-switch" role="group" aria-label="Dashboard Mode">
											<button type="button" class="ad-mode-btn active" onclick="window.adSwitchOverviewMode && adSwitchOverviewMode('analytical', this)"><?php esc_html_e( 'Analytical', 'ad-universe-core' ); ?></button>
											<button type="button" class="ad-mode-btn" onclick="window.adSwitchOverviewMode && adSwitchOverviewMode('detailed', this)"><?php esc_html_e( 'Detailed', 'ad-universe-core' ); ?></button>
										</div>
									</div>
								</div>

								<div id="adOverviewDetailed" style="display:none;margin-bottom:18px;">
									<div class="ad-kpi-grid" style="margin-bottom:16px;">
										<div class="ad-kpi-card" onclick="ADERP.openComplaints('all')"><span><?php esc_html_e( 'Total Calls', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $complaints ) ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.openComplaints('open')"><span><?php esc_html_e( 'Open / Active', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $open_comp ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.switchTab('crm')"><span><?php esc_html_e( 'Customers (360)', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $customers ) ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.switchSubPane('services','adSvcPaneCalendar')"><span><?php esc_html_e( 'Pending Services', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $pending_svcs_ov ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.switchTab('technicians')"><span><?php esc_html_e( 'Technicians', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $techs ) ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.switchTab('inventory')"><span><?php esc_html_e( 'Part Requests', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $part_subs ) ); ?></strong></div>
									</div>
								</div>

								<div id="adOverviewAnalytical">
									<!-- Aging Alert Strips -->
									<div class="ad-aging-grid">
										<div class="ad-aging-card" onclick="ADERP.openComplaints({status:'open',query:''})"><span><?php esc_html_e( 'Un-Resolved Calls · Last 3 Days', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $unres_3 ); ?></strong></div>
										<div class="ad-aging-card" onclick="ADERP.openComplaints({status:'Assigned',query:''})"><span><?php esc_html_e( 'Un-Resolved Calls · Last 6 Days', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $unres_6 ); ?></strong></div>
										<div class="ad-aging-card" onclick="ADERP.openComplaints({status:'In Repair',query:''})"><span><?php esc_html_e( 'Un-Resolved Calls · Last 12 Days', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $unres_12 ); ?></strong></div>
										<div class="ad-aging-card is-alert" onclick="ADERP.openComplaints({status:'New',query:''})"><span><?php esc_html_e( 'Un-Resolved Calls · 12+ Days', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $unres_12p ); ?></strong></div>
									</div>

									<!-- Interactive KPI Strip (Each card navigates to exact filtered list!) -->
									<div class="ad-kpi-grid">
										<div class="ad-kpi-card" onclick="ADERP.openComplaints('New')"><span><?php esc_html_e( 'New Complaints', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $pending_c ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.openComplaints('Assigned')"><span><?php esc_html_e( 'Assigned', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $assigned_c ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.openComplaints('Completed')"><span><?php esc_html_e( 'Completed', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $done_comp ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.switchSubPane('services','adSvcPaneCalendar')"><span><?php esc_html_e( 'Pending Services', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $pending_svcs_ov ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.openComplaints({query:'Breakdown'})"><span><?php esc_html_e( 'Breakdown Calls', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $break_c ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.openComplaints({query:'PM Service'})"><span><?php esc_html_e( 'PM Service Calls', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $pm_c ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.switchTab('crm'); window.ADERP && ADERP.openCrmMode && ADERP.openCrmMode('directory')"><span><?php esc_html_e( 'Customers (360)', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $customers ) ); ?></strong></div>
										<div class="ad-kpi-card" onclick="ADERP.switchTab('billing')"><span><?php esc_html_e( 'Collected Revenue', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $revenue, 2 ) ); ?></strong></div>
									</div>

									<!-- Month-Wise Clickable Charts + Real SLA Operational Health (Zero Customer Spotlight / Credentials Placeholder) -->
									<div class="ad-env-bento">
										<div class="ad-env-main">
											<div class="ad-crm-widget" id="adMonthlyTrendChartCard">
												<div class="ad-crm-widget-head">
													<h3><?php esc_html_e( 'Month-Wise Service & Revenue Trend', 'ad-universe-core' ); ?></h3>
													<div style="display:flex;gap:10px;align-items:center;">
														<span class="ad-crm-dot" style="background:#b55132;"></span><small><?php esc_html_e( 'Service Calls', 'ad-universe-core' ); ?></small>
														<span class="ad-crm-dot" style="background:#1b6e39;"></span><small><?php esc_html_e( 'Revenue (₹)', 'ad-universe-core' ); ?></small>
													</div>
												</div>
												<div class="ad-chart-month-grid">
													<?php foreach ( $monthly_buckets as $mb ) : ?>
														<?php
														$c_h = max( 14, (int) round( ( (int) $mb['calls'] / $max_calls_m ) * 92 ) );
														$r_h = max( 14, (int) round( ( (float) $mb['revenue'] / $max_rev_m ) * 92 ) );
														?>
														<button type="button" class="ad-chart-month-col" data-month-ym="<?php echo esc_attr( $mb['ym'] ); ?>" onclick="ADERP.inspectAnalyticsMonth('<?php echo esc_js( $mb['ym'] ); ?>', '<?php echo esc_js( $mb['label'] ); ?>', <?php echo (int) $mb['calls']; ?>, <?php echo (float) round( $mb['revenue'], 2 ); ?>, this)">
															<span class="ad-chart-vals"><small><?php echo (int) $mb['calls']; ?></small> · <small>&#8377;<?php echo esc_html( $mb['revenue'] >= 1000 ? number_format( $mb['revenue'] / 1000, 1 ) . 'k' : number_format( $mb['revenue'], 0 ) ); ?></small></span>
															<span class="ad-chart-bars-pair">
																<span class="ad-chart-bar is-calls" style="height:<?php echo (int) $c_h; ?>px;"></span>
																<span class="ad-chart-bar is-rev" style="height:<?php echo (int) $r_h; ?>px;"></span>
															</span>
															<strong class="ad-chart-mlabel"><?php echo esc_html( $mb['short'] ); ?></strong>
														</button>
													<?php endforeach; ?>
												</div>
												<div id="adTrendReadout" style="font-size:12px;color:var(--ad-muted);margin-top:6px;"><?php esc_html_e( 'Tip: Click any month bar above to open its live Service & Revenue breakdown.', 'ad-universe-core' ); ?></div>
											</div>

											<div class="ad-overview-widgets" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-bottom:0 !important;">
												<div class="ad-crm-widget">
													<div class="ad-crm-widget-head">
														<h3><?php esc_html_e( 'Customer & SLA Rings', 'ad-universe-core' ); ?></h3>
														<span class="ad-crm-chip"><?php echo esc_html( $done_pct . '%' ); ?></span>
													</div>
													<div class="ad-crm-donut-wrap">
														<svg viewBox="0 0 130 130" width="114" height="114" style="flex:none;cursor:pointer;" onclick="ADERP.openComplaints('Completed')">
															<circle cx="65" cy="65" r="<?php echo (int) $r_outer; ?>" fill="none" stroke="currentColor" stroke-opacity="0.12" stroke-width="10"/>
															<circle cx="65" cy="65" r="<?php echo (int) $r_outer; ?>" fill="none" stroke="#1b6e39" stroke-width="10" stroke-linecap="round" stroke-dasharray="<?php echo esc_attr( $dash_out . ' ' . $c_outer ); ?>" transform="rotate(-90 65 65)"/>
															<circle cx="65" cy="65" r="<?php echo (int) $r_inner; ?>" fill="none" stroke="currentColor" stroke-opacity="0.1" stroke-width="9"/>
															<circle cx="65" cy="65" r="<?php echo (int) $r_inner; ?>" fill="none" stroke="#b55132" stroke-width="9" stroke-linecap="round" stroke-dasharray="<?php echo esc_attr( $dash_in . ' ' . $c_inner ); ?>" transform="rotate(-90 65 65)"/>
															<text x="65" y="63" text-anchor="middle" font-size="18" font-weight="800" fill="currentColor"><?php echo esc_html( $done_pct . '%' ); ?></text>
															<text x="65" y="79" text-anchor="middle" font-size="10" fill="currentColor" opacity="0.65"><?php esc_html_e( 'Total SLA', 'ad-universe-core' ); ?></text>
														</svg>
														<div class="ad-crm-legend">
															<button type="button" class="ad-crm-legend-row" onclick="ADERP.openComplaints('Completed')"><span class="ad-crm-dot" style="background:#1b6e39;"></span><span><strong><?php echo esc_html( (string) $done_comp ); ?></strong> Completed Jobs</span></button>
															<button type="button" class="ad-crm-legend-row" onclick="ADERP.switchTab('crm')"><span class="ad-crm-dot" style="background:#b55132;"></span><span><strong><?php echo esc_html( (string) count( $customers ) ); ?></strong> Active Customers</span></button>
															<button type="button" class="ad-crm-legend-row" onclick="ADERP.switchTab('inventory')"><span class="ad-crm-dot" style="background:#f59e0b;"></span><span><strong><?php echo esc_html( (string) count( $part_subs ) ); ?></strong> Part Requests</span></button>
														</div>
													</div>
												</div>

												<div class="ad-crm-widget">
													<div class="ad-crm-widget-head">
														<h3><?php esc_html_e( 'Upcoming Schedules', 'ad-universe-core' ); ?></h3>
														<span class="ad-crm-chip"><?php echo esc_html( (string) count( $complaints ) ); ?> Active</span>
													</div>
													<div class="ad-crm-sched-list">
														<?php foreach ( array_slice( $complaints, 0, 3 ) as $scp ) : ?>
															<button type="button" class="ad-crm-sched-item" onclick="ADERP.openComplaintDetail(<?php echo (int) $scp['id']; ?>)">
																<span><strong><?php echo esc_html( self::format_short_ticket( (string) $scp['ticket_no'] ) ); ?></strong> · <?php echo esc_html( self::clean_issue_text( (string) $scp['problem_category'] ) ); ?></span>
																<span class="ad-status-pill"><?php echo esc_html( (string) $scp['status'] ); ?></span>
															</button>
														<?php endforeach; ?>
														<?php if ( empty( $complaints ) ) : ?>
															<div class="ad-subbox" style="font-size:12px;">No scheduled visits queued.</div>
														<?php endif; ?>
													</div>
												</div>
											</div>
										</div>

										<!-- Right Live SLA & Operations Pulse (Zero Customer Spotlight / Zero Placeholder Text) -->
										<aside class="ad-env-profile" id="adAnalyticsSlaHealthCard">
											<div class="ad-env-profile-head">
												<h3 style="margin:0;"><?php esc_html_e( 'Live SLA & Operations Health', 'ad-universe-core' ); ?></h3>
												<span class="ad-status-pill"><span class="ad-online-dot"></span> <?php esc_html_e( 'Live', 'ad-universe-core' ); ?></span>
											</div>
											<div>
												<div style="display:flex;justify-content:space-between;font-size:11.5px;font-weight:700;margin-bottom:6px;">
													<span><?php esc_html_e( 'Resolution Completion Rate', 'ad-universe-core' ); ?></span>
													<span><?php echo esc_html( $segs_on . '/5 (' . $done_pct . '%)' ); ?></span>
												</div>
												<div class="ad-seg-bar">
													<?php for ( $si = 1; $si <= 5; $si++ ) : ?>
														<span class="<?php echo $si <= $segs_on ? 'on' : ''; ?>"></span>
													<?php endfor; ?>
												</div>
											</div>
											<div class="ad-mini-tiles">
												<button type="button" class="ad-mini-tile" onclick="ADERP.openComplaints('New')"><span class="ad-mini-ico"><i class="fa-solid fa-file-lines"></i></span><strong><?php echo esc_html( (string) $pending_c ); ?></strong><small><?php esc_html_e( 'New', 'ad-universe-core' ); ?></small></button>
												<button type="button" class="ad-mini-tile" onclick="ADERP.openComplaints('Assigned')"><span class="ad-mini-ico"><i class="fa-solid fa-user-check"></i></span><strong><?php echo esc_html( (string) $assigned_c ); ?></strong><small><?php esc_html_e( 'Assigned', 'ad-universe-core' ); ?></small></button>
												<button type="button" class="ad-mini-tile" onclick="ADERP.switchSubPane('services','adSvcPaneCalendar')"><span class="ad-mini-ico"><i class="fa-solid fa-calendar-check"></i></span><strong><?php echo esc_html( (string) $pending_svcs_ov ); ?></strong><small><?php esc_html_e( 'Due Svc', 'ad-universe-core' ); ?></small></button>
											</div>
											<div class="ad-subbox" style="font-size:12px;">
												<div style="display:flex;justify-content:space-between;margin-bottom:4px;"><span><?php esc_html_e( 'Active Technicians', 'ad-universe-core' ); ?></span><strong><?php echo (int) count( $techs ); ?></strong></div>
												<div style="display:flex;justify-content:space-between;"><span><?php esc_html_e( 'Stock Inventory Value', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $stock_val_total, 0 ) ); ?></strong></div>
											</div>
											<button type="button" class="detail-buy-button compact-pill" style="width:100%;" onclick="ADERP.openAnalyticsModal && ADERP.openAnalyticsModal({})">
												<i class="fa-solid fa-chart-column" aria-hidden="true"></i> <?php esc_html_e( 'Inspect Detailed Filter Report', 'ad-universe-core' ); ?>
											</button>
										</aside>
									</div>

									<!-- Fixed 3-4 Row Scrollable 'Calls by Service Area' & 'Calls by Product / Category' (Clickable -> Filterable Popup) -->
									<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;margin-bottom:18px;">
										<div class="ad-white-card ad-erp-card" id="adAnalyticsAreaBox" style="margin-bottom:0 !important;">
											<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
												<h3 style="margin:0;"><?php esc_html_e( 'Calls by Service Area', 'ad-universe-core' ); ?></h3>
												<button type="button" class="cat-chip active" onclick="ADERP.openAnalyticsModal && ADERP.openAnalyticsModal({})"><?php esc_html_e( 'All Details', 'ad-universe-core' ); ?></button>
											</div>
											<div class="ad-analytics-scrollbox">
												<table class="ad-erp-table is-compact">
													<thead><tr><th>Area / Zone</th><th>Tickets</th><th>Action</th></tr></thead>
													<tbody>
														<?php if ( empty( $area_breakdown ) ) : ?>
															<tr><td colspan="3"><?php esc_html_e( 'No area data yet.', 'ad-universe-core' ); ?></td></tr>
														<?php else : ?>
															<?php foreach ( $area_breakdown as $ak => $ac ) : ?>
																<tr data-analytics-area="<?php echo esc_attr( $ak ); ?>" style="cursor:pointer;" onclick="ADERP.openAnalyticsModal && ADERP.openAnalyticsModal({area:'<?php echo esc_js( $ak ); ?>'})">
																	<td><strong><?php echo esc_html( $ak ); ?></strong></td>
																	<td><?php echo (int) $ac; ?></td>
																	<td><button type="button" class="cat-chip active" onclick="event.stopPropagation(); ADERP.openAnalyticsModal && ADERP.openAnalyticsModal({area:'<?php echo esc_js( $ak ); ?>'})">Filter List</button></td>
																</tr>
															<?php endforeach; ?>
														<?php endif; ?>
													</tbody>
												</table>
											</div>
										</div>
										<div class="ad-white-card ad-erp-card" id="adAnalyticsCategoryBox" style="margin-bottom:0 !important;">
											<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
												<h3 style="margin:0;"><?php esc_html_e( 'Calls by Product / Category', 'ad-universe-core' ); ?></h3>
												<button type="button" class="cat-chip active" onclick="ADERP.openAnalyticsModal && ADERP.openAnalyticsModal({})"><?php esc_html_e( 'All Details', 'ad-universe-core' ); ?></button>
											</div>
											<div class="ad-analytics-scrollbox">
												<table class="ad-erp-table is-compact">
													<thead><tr><th>Product / Category</th><th>Tickets</th><th>Action</th></tr></thead>
													<tbody>
														<?php if ( empty( $cat_breakdown ) ) : ?>
															<tr><td colspan="3"><?php esc_html_e( 'No category data yet.', 'ad-universe-core' ); ?></td></tr>
														<?php else : ?>
															<?php foreach ( $cat_breakdown as $ck => $cc ) : ?>
																<tr data-analytics-cat="<?php echo esc_attr( $ck ); ?>" style="cursor:pointer;" onclick="ADERP.openAnalyticsModal && ADERP.openAnalyticsModal({category:'<?php echo esc_js( $ck ); ?>'})">
																	<td><strong><?php echo esc_html( $ck ); ?></strong></td>
																	<td><?php echo (int) $cc; ?></td>
																	<td><button type="button" class="cat-chip active" onclick="event.stopPropagation(); ADERP.openAnalyticsModal && ADERP.openAnalyticsModal({category:'<?php echo esc_js( $ck ); ?>'})">Filter List</button></td>
																</tr>
															<?php endforeach; ?>
														<?php endif; ?>
													</tbody>
												</table>
											</div>
										</div>
									</div>

								<div class="ad-white-card ad-erp-card">
									<h3><?php esc_html_e( 'Quick Workspace Launch', 'ad-universe-core' ); ?></h3>
									<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:10px;">
										<?php if ( isset( $flat_tabs['dispatch'] ) ) : ?><button type="button" class="detail-buy-button compact-pill" onclick="ADERP.switchTab('dispatch')"><?php esc_html_e( 'Live Dispatch Board', 'ad-universe-core' ); ?></button><?php endif; ?>
										<?php if ( isset( $flat_tabs['crm'] ) ) : ?><button type="button" class="detail-buy-button compact-pill" onclick="ADERP.switchTab('crm')"><?php esc_html_e( 'Customer 360 Directory', 'ad-universe-core' ); ?></button><?php endif; ?>
										<?php if ( isset( $flat_tabs['jobs'] ) ) : ?><button type="button" class="detail-buy-button compact-pill" onclick="ADERP.switchTab('jobs')"><?php esc_html_e( 'Jobs & Tickets', 'ad-universe-core' ); ?></button><?php endif; ?>
										<?php if ( isset( $flat_tabs['inventory'] ) ) : ?><button type="button" class="detail-buy-button compact-pill" onclick="ADERP.switchTab('inventory')"><?php esc_html_e( 'Inventory & Employee Stock', 'ad-universe-core' ); ?></button><?php endif; ?>
										<?php if ( isset( $flat_tabs['services'] ) ) : ?><button type="button" class="detail-buy-button compact-pill" onclick="ADERP.switchTab('services')"><?php esc_html_e( 'Services Calendar & AMC', 'ad-universe-core' ); ?></button><?php endif; ?>
										<?php if ( isset( $flat_tabs['masters'] ) ) : ?><button type="button" class="detail-buy-button compact-pill" onclick="ADERP.switchTab('masters')"><?php esc_html_e( 'Masters & CSV Import', 'ad-universe-core' ); ?></button><?php endif; ?>
									</div>
								</div>
								</div>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<!-- CORE PANEL: CRM, CUSTOMER 360, APPLIANCES & 6-DIGIT OTP COMPLAINTS (1 VIEW AT A TIME) -->
					<?php if ( isset( $flat_tabs['crm'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'crm' === $first_tab ? 'active' : ''; ?>" id="erpTab_crm">
							<?php if ( $office_workspace ) : ?>
								<?php
								$active_cust_cnt = count( array_filter( $customers, static fn( $cu ) => ! isset( $cu['is_active'] ) || ! empty( $cu['is_active'] ) ) );
								$crm_new_cnt     = count( array_filter( $complaints, static fn( $cp ) => in_array( (string) ( $cp['status'] ?? '' ), array( 'New', 'Open', 'Pending' ), true ) ) );
								$crm_ass_cnt     = count( array_filter( $complaints, static fn( $cp ) => in_array( (string) ( $cp['status'] ?? '' ), array( 'Assigned', 'Accepted' ), true ) ) );
								$crm_done_cnt    = count( array_filter( $complaints, static fn( $cp ) => in_array( (string) ( $cp['status'] ?? '' ), array( 'Work Completed', 'OTP Verified', 'Completed', 'Closed' ), true ) ) );
								$crm_pend_svc    = count( array_filter( $sched_svcs, static fn( $sv ) => ! in_array( (string) ( $sv['status'] ?? '' ), array( 'Completed', 'Cancelled', 'Closed' ), true ) ) );
								?>
								<div class="ad-kpi-grid" style="margin-bottom:14px;">
									<div class="ad-kpi-card" data-crm-kpi="all" onclick="ADERP.openCrmMode('directory'); ADERP.filterCustomerDirStatus('all');"><span><?php esc_html_e( 'Total Customers', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $customers ) ); ?></strong></div>
									<div class="ad-kpi-card" data-crm-kpi="active" onclick="ADERP.openCrmMode('directory'); ADERP.filterCustomerDirStatus('active');"><span><?php esc_html_e( 'Active Accounts', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $active_cust_cnt ); ?></strong></div>
									<div class="ad-kpi-card" data-crm-kpi="New" onclick="ADERP.openComplaints('New')"><span><?php esc_html_e( 'New Complaints', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $crm_new_cnt ); ?></strong></div>
									<div class="ad-kpi-card" data-crm-kpi="Assigned" onclick="ADERP.openComplaints('Assigned')"><span><?php esc_html_e( 'Assigned', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $crm_ass_cnt ); ?></strong></div>
									<div class="ad-kpi-card" data-crm-kpi="Completed" onclick="ADERP.openComplaints('Completed')"><span><?php esc_html_e( 'Completed', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $crm_done_cnt ); ?></strong></div>
									<div class="ad-kpi-card" data-crm-kpi="pending_services" onclick="ADERP.switchSubPane('services','adSvcPaneCalendar')"><span><?php esc_html_e( 'Pending Services', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $crm_pend_svc ); ?></strong></div>
									<div class="ad-kpi-card" data-crm-kpi="appliances" onclick="ADERP.openCrmMode('appliance_list')"><span><?php esc_html_e( 'Registered Appliances', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $appliances ) ); ?></strong></div>
									<div class="ad-kpi-card" data-crm-kpi="amcs" onclick="ADERP.switchSubPane('services','adSvcPaneAmc')"><span><?php esc_html_e( 'Active AMCs', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $amcs ) ); ?></strong></div>
								</div>
								<div class="ad-submode-bar" id="adCrmModeBar" role="tablist" aria-label="<?php esc_attr_e( 'CRM Views', 'ad-universe-core' ); ?>">
									<button type="button" class="ad-submode-btn active" data-crm-mode="directory" onclick="ADERP.openCrmMode('directory', this)"><i class="fa-solid fa-users" aria-hidden="true"></i><span><?php esc_html_e( 'Customer List', 'ad-universe-core' ); ?></span></button>
									<?php if ( $can_cust_wr ) : ?>
										<button type="button" class="ad-submode-btn" data-crm-mode="customer" onclick="ADERP.openCrmMode('customer', this)"><i class="fa-solid fa-user-plus" aria-hidden="true"></i><span><?php esc_html_e( 'Add Customer', 'ad-universe-core' ); ?></span></button>
										<button type="button" class="ad-submode-btn" data-crm-mode="edit_customer" onclick="ADERP.openCrmMode('edit_customer', this)"><i class="fa-solid fa-user-pen" aria-hidden="true"></i><span><?php esc_html_e( 'Edit Customer', 'ad-universe-core' ); ?></span></button>
										<button type="button" class="ad-submode-btn" data-crm-mode="credentials" onclick="ADERP.openCrmMode('credentials', this)"><i class="fa-solid fa-key" aria-hidden="true"></i><span><?php esc_html_e( 'ID / Password', 'ad-universe-core' ); ?></span></button>
										<button type="button" class="ad-submode-btn" data-crm-mode="appliance" onclick="ADERP.openCrmMode('appliance', this)"><i class="fa-solid fa-box" aria-hidden="true"></i><span><?php esc_html_e( 'Register Appliance', 'ad-universe-core' ); ?></span></button>
										<button type="button" class="ad-submode-btn" data-crm-mode="appliance_list" onclick="ADERP.openCrmMode('appliance_list', this)"><i class="fa-solid fa-list-check" aria-hidden="true"></i><span><?php esc_html_e( 'Appliances List', 'ad-universe-core' ); ?></span></button>
										<button type="button" class="ad-submode-btn" data-crm-mode="bulk_csv" onclick="ADERP.openCrmMode('bulk_csv', this)"><i class="fa-solid fa-file-csv" aria-hidden="true"></i><span><?php esc_html_e( 'Bulk Import / Export', 'ad-universe-core' ); ?></span></button>
										<?php if ( isset( $flat_tabs['jobs'] ) ) : ?>
											<button type="button" class="ad-submode-btn" onclick="ADERP.openJobsMode('create')"><i class="fa-solid fa-ticket" aria-hidden="true"></i><span><?php esc_html_e( '+ New Service Ticket', 'ad-universe-core' ); ?></span></button>
										<?php endif; ?>
									<?php endif; ?>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane active" id="adCrmPaneDirectory">
									<header class="adu-crm-directory-bar">
										<h2><?php esc_html_e( 'Customer List (Customer 360 Directory)', 'ad-universe-core' ); ?></h2>
										<?php if ( $can_cust_wr ) : ?>
											<div style="display:flex;flex-wrap:wrap;gap:8px;">
												<button type="button" class="ad-erp-action" onclick="ADERP.downloadCustomerExcelTemplate()"><i class="fa-solid fa-file-excel" aria-hidden="true"></i><span><?php esc_html_e( 'Sample Excel (.xlsx)', 'ad-universe-core' ); ?></span></button>
												<button type="button" class="ad-erp-action" onclick="ADERP.downloadCustomerCsvTemplate()"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i><span><?php esc_html_e( 'CSV Template', 'ad-universe-core' ); ?></span></button>
												<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('bulk_csv')"><i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i><span><?php esc_html_e( 'Bulk Upload', 'ad-universe-core' ); ?></span></button>
												<button type="button" class="ad-erp-action" onclick="ADERP.exportCustomersExcel()"><i class="fa-solid fa-download" aria-hidden="true"></i><span><?php esc_html_e( 'Export Excel', 'ad-universe-core' ); ?></span></button>
												<button type="button" class="ad-erp-action" onclick="ADERP.exportCustomersCsv()"><i class="fa-solid fa-file-csv" aria-hidden="true"></i><span><?php esc_html_e( 'Export CSV', 'ad-universe-core' ); ?></span></button>
												<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('appliance')"><i class="fa-solid fa-plus" aria-hidden="true"></i><span><?php esc_html_e( 'Register Appliance', 'ad-universe-core' ); ?></span></button>
												<button type="button" class="ad-erp-action is-primary" onclick="ADERP.openCrmMode('customer')"><i class="fa-solid fa-plus" aria-hidden="true"></i><span><?php esc_html_e( 'Add Customer', 'ad-universe-core' ); ?></span></button>
											</div>
										<?php endif; ?>
									</header>
									<?php if ( empty( $customers ) ) : ?>
										<p class="service-sub" data-ad-i18n><?php esc_html_e( 'No customers yet. Add your first customer to open their Customer 360 profile.', 'ad-universe-core' ); ?></p>
									<?php else : ?>
										<div class="adu-crm-directory-search">
											<input type="search" class="clean-input" aria-label="<?php esc_attr_e( 'Search customers', 'ad-universe-core' ); ?>" placeholder="<?php esc_attr_e( 'Search customers by Name, Mobile, Code, City or Area...', 'ad-universe-core' ); ?>" oninput="window.adFilterCustomerDir && adFilterCustomerDir(this.value)">
										</div>
										<div class="ad-table-scroll">
											<table class="ad-erp-table" id="adCustomer360Table">
												<thead><tr><th>Code</th><th>Customer &amp; Portal ID</th><th>Area &amp; City</th><th>State / Country &amp; Pincode</th><th>Status</th><th>Actions</th></tr></thead>
												<tbody>
													<?php foreach ( $customers as $c ) : ?>
														<?php $c_act = ! isset( $c['is_active'] ) || ! empty( $c['is_active'] ); ?>
														<tr class="<?php echo $c_act ? '' : 'is-deactivated-row'; ?>">
															<td><strong><?php echo esc_html( (string) $c['customer_code'] ); ?></strong></td>
															<td>
																<?php echo esc_html( (string) $c['full_name'] ); ?><br>
																<small><?php echo esc_html( (string) $c['mobile'] ); ?></small>
																<?php if ( ! empty( $c['portal_login'] ) ) : ?>
																	<br><span class="ad-status-pill">ID: <?php echo esc_html( (string) $c['portal_login'] ); ?></span>
																<?php endif; ?>
															</td>
															<td><strong><?php echo esc_html( (string) ( $c['area'] ?? '' ) ); ?></strong><br><small><?php echo esc_html( (string) ( $c['city'] ?? 'Vadodara' ) ); ?></small></td>
															<td><?php echo esc_html( implode( ', ', array_filter( array( (string) ( $c['state_name'] ?? 'Gujarat' ), (string) ( $c['country'] ?? 'India' ) ) ) ) ); ?><br><small><?php echo esc_html( (string) ( $c['pincode'] ?? '' ) ); ?></small></td>
															<td><span class="ad-status-pill"><?php echo $c_act ? 'Active' : 'Inactive'; ?></span></td>
															<td style="display:flex;gap:6px;flex-wrap:wrap;">
																<button type="button" class="cat-chip active" onclick="ADERP.openCustomer360(<?php echo (int) $c['id']; ?>)"><?php esc_html_e( '360 View', 'ad-universe-core' ); ?></button>
																<?php if ( $can_cust_wr ) : ?>
																	<button type="button" class="cat-chip" onclick="ADERP.openEditCustomer(<?php echo (int) $c['id']; ?>)"><?php esc_html_e( 'Edit', 'ad-universe-core' ); ?></button>
																	<button type="button" class="cat-chip" onclick="ADERP.openCustomerCredentials(<?php echo (int) $c['id']; ?>)"><?php esc_html_e( 'ID / Pass', 'ad-universe-core' ); ?></button>
																<?php endif; ?>
															</td>
														</tr>
													<?php endforeach; ?>
												</tbody>
											</table>
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( 'customer' === $portal_role ) : ?>
								<div class="ad-submode-bar" id="adCustSelfModeBar" role="tablist">
									<button type="button" class="ad-submode-btn active" data-crm-mode="directory" onclick="ADERP.openCrmMode('directory', this)"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i><span><?php esc_html_e( 'My Complaints & 6-Digit OTP', 'ad-universe-core' ); ?></span></button>
									<button type="button" class="ad-submode-btn" data-crm-mode="ticket" onclick="ADERP.openCrmMode('ticket', this)"><i class="fa-solid fa-plus" aria-hidden="true"></i><span><?php esc_html_e( 'Book Service Request', 'ad-universe-core' ); ?></span></button>
									<button type="button" class="ad-submode-btn" data-crm-mode="appliance" onclick="ADERP.openCrmMode('appliance', this)"><i class="fa-solid fa-box" aria-hidden="true"></i><span><?php esc_html_e( 'Register My Appliance', 'ad-universe-core' ); ?></span></button>
									<button type="button" class="ad-submode-btn" data-crm-mode="cust_addresses" onclick="ADERP.openCrmMode('cust_addresses', this)"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span><?php esc_html_e( 'My Saved Addresses & Pins', 'ad-universe-core' ); ?></span></button>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneTicket" hidden>
									<header class="adu-crm-directory-bar">
										<div>
											<h3 style="margin:0;"><?php esc_html_e( 'Book Complaint / Service Request', 'ad-universe-core' ); ?></h3>
											<p class="service-sub" style="margin:3px 0 0;"><?php esc_html_e( 'Choose your Saved Address, select the Appliance at that address, pick an Issue, and attach a Photo if helpful.', 'ad-universe-core' ); ?></p>
										</div>
										<div style="display:flex;gap:8px;flex-wrap:wrap;">
											<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('cust_addresses')"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span><?php esc_html_e( '+ Add Address', 'ad-universe-core' ); ?></span></button>
											<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('directory')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back to Complaints', 'ad-universe-core' ); ?></span></button>
										</div>
									</header>
									<form class="ad-erp-form" id="adCustBookComplaintForm" enctype="multipart/form-data" onsubmit="return ADERP.submitBookComplaintWithFiles(event, this)">
										<label class="universe-form-field"><span>1. Saved Service Address *</span>
											<select name="address_id" id="adCustBookAddrSelect" class="clean-input" onchange="ADERP.onCustBookAddressChange(this.value)" required>
												<?php if ( empty( $cust_addrs ) ) : ?>
													<option value="0"><?php esc_html_e( 'Primary Address', 'ad-universe-core' ); ?></option>
												<?php else : ?>
													<?php foreach ( $cust_addrs as $cad ) : ?>
														<option value="<?php echo (int) $cad['id']; ?>" data-area="<?php echo esc_attr( (string) ( $cad['area'] ?? '' ) ); ?>" <?php selected( ! empty( $cad['is_default'] ), true ); ?>>
															<?php echo esc_html( trim( (string) ( $cad['label'] ?? 'Home' ) ) . ' — ' . trim( (string) ( $cad['address_line'] ?? '' ) . ', ' . (string) ( $cad['area'] ?? '' ) ) ); ?>
														</option>
													<?php endforeach; ?>
												<?php endif; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>2. Registered Appliance (at Selected Address)</span>
											<select name="appliance_id" id="adCustBookAppSelect" class="clean-input">
												<option value="0"><?php esc_html_e( 'General Service / Select Appliance...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $my_apps as $ap ) : ?>
													<?php if ( isset( $ap['is_active'] ) && empty( $ap['is_active'] ) ) continue; ?>
													<option value="<?php echo esc_attr( (string) $ap['id'] ); ?>" data-addr-id="<?php echo (int) ( $ap['address_id'] ?? 0 ); ?>"><?php echo esc_html( trim( $ap['brand'] . ' ' . $ap['model_name'] ) ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>3. Issue / Service Category *</span>
											<select name="problem_category" id="adCustBookIssueSelect" class="clean-input" required>
												<?php foreach ( $issue_opts as $is ) : ?><option value="<?php echo esc_attr( $is ); ?>"><?php echo esc_html( $is ); ?></option><?php endforeach; ?>
												<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Preferred Date</span><input type="date" name="schedule_date" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>"></label>
										<label class="universe-form-field"><span>Preferred Time</span><input type="time" name="schedule_slot" class="clean-input"></label>
										<label class="universe-form-field"><span>4. Optional Problem Photo</span>
											<input type="file" name="problem_photo" class="clean-input" accept="image/png,image/jpeg,image/webp,image/gif" onchange="window.ADERP && ADERP.previewImageFile && ADERP.previewImageFile(this, 'adCustProbPhotoPreview')">
											<img id="adCustProbPhotoPreview" class="ad-upload-preview" alt="" hidden>
										</label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Additional Notes (Optional)</span><input type="text" name="problem_description" class="clean-input" placeholder="Optional note (selected Issue dropdown is saved automatically)"></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Submit Service Ticket', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneAppliance" hidden>
									<header class="adu-crm-directory-bar">
										<h3><?php esc_html_e( 'Register My Appliance (Address, Warranty & Photo)', 'ad-universe-core' ); ?></h3>
										<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('directory')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back to Complaints', 'ad-universe-core' ); ?></span></button>
									</header>
									<form class="ad-erp-form" enctype="multipart/form-data" onsubmit="return ADERP.submitRegisterAppliance(event, this)">
										<label class="universe-form-field"><span>Installed at Saved Address *</span>
											<select name="address_id" id="adCustAppAddrSelect" class="clean-input">
												<option value="0"><?php esc_html_e( 'Default Primary Address', 'ad-universe-core' ); ?></option>
												<?php foreach ( $cust_addrs as $cad ) : ?>
													<option value="<?php echo (int) $cad['id']; ?>" <?php selected( ! empty( $cad['is_default'] ), true ); ?>><?php echo esc_html( trim( (string) ( $cad['label'] ?? 'Home' ) ) . ' — ' . trim( (string) ( $cad['area'] ?? '' ) . ', ' . (string) ( $cad['city'] ?? '' ) ) ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Pick Stock Product (Optional)</span>
											<select name="inventory_id" class="clean-input" onchange="ADERP.applyInventoryProductToForm(this)">
												<option value="0"><?php esc_html_e( 'Keep current / Manual Model...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $inventory as $it ) : ?>
													<option value="<?php echo (int) $it['id']; ?>" data-cat="<?php echo esc_attr( (string) ( $it['category'] ?? 'RO Purifier' ) ); ?>" data-model="<?php echo esc_attr( (string) $it['name'] ); ?>"><?php echo esc_html( $it['name'] . ' [' . $it['category'] . ']' ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Category</span>
											<select name="category" class="clean-input">
												<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Brand Name *</span>
											<select name="brand" class="clean-input" required>
												<?php foreach ( $brand_opts as $bo ) : ?><option value="<?php echo esc_attr( $bo ); ?>"><?php echo esc_html( $bo ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Appliance Name / Model *</span><input type="text" name="model_name" class="clean-input" placeholder="e.g. Brio Copper Alkaline" required></label>
										<label class="universe-form-field"><span>Serial Number</span><input type="text" name="serial_number" class="clean-input" placeholder="Optional S/N"></label>
										<label class="universe-form-field"><span>Purchase Date</span><input type="date" name="purchase_date" class="clean-input"></label>
										<label class="universe-form-field"><span>Appliance Photo (JPG / PNG / WebP)</span>
											<input type="file" name="appliance_image" class="clean-input" accept="image/png,image/jpeg,image/webp,image/gif" onchange="window.ADERP && ADERP.previewImageFile && ADERP.previewImageFile(this, 'adCustAppImgPreview')">
											<img id="adCustAppImgPreview" class="ad-upload-preview" alt="" hidden>
										</label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Register Appliance', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneCustAddresses" hidden>
									<header class="adu-crm-directory-bar">
										<div>
											<h3 style="margin:0;"><?php esc_html_e( 'My Saved Addresses & Map Location Pins', 'ad-universe-core' ); ?></h3>
											<p class="service-sub" style="margin:3px 0 0;"><?php esc_html_e( 'Save Home, Office, or multiple site addresses with exact Google Map pins for faster booking.', 'ad-universe-core' ); ?></p>
										</div>
										<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('directory')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back', 'ad-universe-core' ); ?></span></button>
									</header>
									<div id="adCustPortalAddressesBox" style="margin-bottom:18px;"></div>
									<form class="ad-erp-form" id="adCustAddressForm" data-ad-loc-group="cust_addr" onsubmit="return ADERP.submitCustomerAddress(event, this)">
										<input type="hidden" name="address_id" value="0">
										<label class="universe-form-field"><span>Address Label *</span>
											<select name="label" class="clean-input">
												<option value="Home">Home</option>
												<option value="Office">Office</option>
												<option value="Shop / Branch">Shop / Branch</option>
												<option value="Other">Other</option>
											</select>
										</label>
										<label class="universe-form-field"><span>Country *</span><select name="country" class="clean-input" data-ad-loc-role="country" data-ad-default="India"><option value="India">India</option></select></label>
										<label class="universe-form-field"><span>State *</span><select name="state_name" class="clean-input" data-ad-loc-role="state" data-ad-default="Gujarat"><option value="Gujarat">Gujarat</option></select></label>
										<label class="universe-form-field"><span>City *</span><select name="city" class="clean-input" data-ad-loc-role="city" data-ad-default="Vadodara"><option value="Vadodara">Vadodara</option></select></label>
										<label class="universe-form-field"><span>Area / Zone *</span><select name="area" class="clean-input" data-ad-loc-role="area" data-ad-default="Alkapuri"><option value="Alkapuri">Alkapuri</option></select></label>
										<label class="universe-form-field"><span>Pincode</span><input type="text" name="pincode" class="clean-input" data-ad-loc-role="pincode" value="390007"></label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Complete Street / House / Flat Address *</span><input type="text" name="address_line" class="clean-input" placeholder="e.g. B-204 Serenity Complex, Gotri Road" required></label>
										<label class="universe-form-field"><span>Map Pin Latitude</span><input type="text" name="lat" id="adCustAddrLat" class="clean-input" placeholder="e.g. 22.3119"></label>
										<label class="universe-form-field"><span>Map Pin Longitude</span>
											<div style="display:flex;gap:6px;">
												<input type="text" name="lng" id="adCustAddrLng" class="clean-input" placeholder="e.g. 73.1723">
												<button type="button" class="cat-chip active" onclick="ADERP.useGpsForAddressPin('adCustAddrLat','adCustAddrLng','adCustAddrMapPreview')"><i class="fa-solid fa-location-crosshairs"></i> GPS Pin</button>
											</div>
										</label>
										<div style="grid-column:1 / -1;" id="adCustAddrMapPreview"></div>
										<label style="display:flex;align-items:center;gap:8px;font-weight:700;"><input type="checkbox" name="is_default" value="1"> <?php esc_html_e( 'Set as Default Address', 'ad-universe-core' ); ?></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Address & Pin', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>
							<?php elseif ( $can_cust_wr ) : ?>
								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneCustomer" hidden>
									<header class="adu-crm-directory-bar">
										<div>
											<h2 style="margin:0;"><?php esc_html_e( 'Add Customer 360 Profile', 'ad-universe-core' ); ?></h2>
											<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Select Country, State, City & Area cleanly from Worldwide Locations Master with separate address lines.', 'ad-universe-core' ); ?></p>
										</div>
										<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('directory')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back to Customer Directory', 'ad-universe-core' ); ?></span></button>
									</header>
									<form class="ad-erp-form" data-ad-loc-group="customer" onsubmit="return ADERP.submit(event, 'save_customer')">
										<label class="universe-form-field"><span>Full Name *</span><input type="text" name="full_name" id="aduCustomerName" class="clean-input" placeholder="Customer Full Name" required></label>
										<label class="universe-form-field"><span>10-Digit Mobile *</span><input type="tel" name="mobile" class="clean-input" placeholder="Mobile Number" required></label>
										<?php echo self::render_branch_field( $branches, $branch_scope, __( 'Assigned Branch *', 'ad-universe-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<label class="universe-form-field"><span>Email</span><input type="email" name="email" class="clean-input" placeholder="Optional email"></label>
										<label class="universe-form-field"><span>Contact Person</span><input type="text" name="contact_person" class="clean-input" placeholder="Primary contact"></label>

										<label class="universe-form-field"><span>Country *</span>
											<select name="country" class="clean-input" data-ad-loc-role="country" data-ad-default="India" required>
												<option value="India">India</option>
											</select>
										</label>
										<label class="universe-form-field"><span>State / Province *</span>
											<select name="state_name" class="clean-input" data-ad-loc-role="state" data-ad-default="Gujarat" required>
												<option value="Gujarat">Gujarat</option>
											</select>
										</label>
										<label class="universe-form-field"><span>City / District *</span>
											<select name="city" class="clean-input" data-ad-loc-role="city" data-ad-default="Vadodara" required>
												<option value="Vadodara">Vadodara</option>
											</select>
										</label>
										<label class="universe-form-field"><span>Area / Zone *</span>
											<select name="area" class="clean-input" data-ad-loc-role="area" data-ad-default="Alkapuri" required>
												<option value="Alkapuri" data-pincode="390007">Alkapuri</option>
												<option value="Gotri" data-pincode="390021">Gotri</option>
												<option value="Manjalpur" data-pincode="390011">Manjalpur</option>
												<option value="Panigat" data-pincode="390019">Panigat</option>
											</select>
										</label>

										<label class="universe-form-field"><span>Pincode / ZIP Code *</span><input type="text" name="pincode" class="clean-input" data-ad-loc-role="pincode" value="390007" placeholder="e.g. 390007" required></label>
										<label class="universe-form-field"><span>Customer GSTIN</span><input type="text" name="gstin" class="clean-input" placeholder="Optional 15-char GSTIN"></label>
										<label class="universe-form-field"><span>Credit Limit (&#8377;)</span><input type="number" step="100" name="credit_limit" class="clean-input" value="0"></label>
										<label class="universe-form-field"><span>Credit Days</span><input type="number" name="credit_days" class="clean-input" value="0"></label>

										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Address Line 1 (House / Flat / Shop / Street) *</span><input type="text" name="address" class="clean-input" placeholder="e.g. 42 Alkapuri Society, Opp. Laxmi Park" required></label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Landmark / Installation Site Notes</span><input type="text" name="site_details" class="clean-input" placeholder="Floor, landmark, gate timings or installation access notes"></label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Transport / Consignee</span><input type="text" name="transport_info" class="clean-input" placeholder="Transport details"></label>

										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Customer 360', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneAppliance" hidden>
									<header class="adu-crm-directory-bar">
										<div>
											<h2 style="margin:0;"><?php esc_html_e( 'Register Customer Appliance (Serial, Warranty & Photo)', 'ad-universe-core' ); ?></h2>
											<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Link RO, Geyser, Softener or AC unit with Customer 360, upload appliance photo & track warranty.', 'ad-universe-core' ); ?></p>
										</div>
										<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('directory')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back to Customer List', 'ad-universe-core' ); ?></span></button>
									</header>
									<form class="ad-erp-form" enctype="multipart/form-data" onsubmit="return ADERP.submitRegisterAppliance(event, this)">
										<label class="universe-form-field"><span>Customer *</span>
											<select name="customer_id" id="adAddAppCustSelect" class="clean-input" onchange="ADERP.populateCustomerAddressesSelect(this.value, 'adAddAppAddrSelect')" required>
												<option value=""><?php esc_html_e( 'Select Customer...', 'ad-universe-core' ); ?></option>
												<?php echo self::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Saved Address / Site</span>
											<select name="address_id" id="adAddAppAddrSelect" class="clean-input">
												<option value="0"><?php esc_html_e( 'Primary / Default Address', 'ad-universe-core' ); ?></option>
											</select>
										</label>
										<label class="universe-form-field"><span>Pick Product from Stock (Optional)</span>
											<select name="inventory_id" class="clean-input" onchange="ADERP.applyInventoryProductToForm(this)">
												<option value="0"><?php esc_html_e( 'Custom / Enter Manually below...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $inventory as $it ) : ?>
													<option value="<?php echo (int) $it['id']; ?>" data-cat="<?php echo esc_attr( (string) ( $it['category'] ?? 'RO Purifier' ) ); ?>" data-model="<?php echo esc_attr( (string) $it['name'] ); ?>"><?php echo esc_html( $it['name'] . ' [' . $it['category'] . ']' ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Appliance Category *</span>
											<select name="category" class="clean-input">
												<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Brand / OEM *</span>
											<select name="brand" class="clean-input" required>
												<?php foreach ( $brand_opts as $bo ) : ?><option value="<?php echo esc_attr( $bo ); ?>"><?php echo esc_html( $bo ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Model Name *</span><input type="text" name="model_name" class="clean-input" placeholder="Model Name" required></label>
										<label class="universe-form-field"><span>Serial No</span><input type="text" name="serial_number" class="clean-input" placeholder="Serial No"></label>
										<label class="universe-form-field"><span>Install / Purchase Date</span><input type="date" name="purchase_date" class="clean-input"></label>
										<label class="universe-form-field"><span>Warranty Expiry Date</span><input type="date" name="warranty_until" class="clean-input"></label>
										<label class="universe-form-field"><span>Upload Appliance Photo (JPG / PNG / WebP)</span>
											<input type="file" name="appliance_image" class="clean-input" accept="image/png,image/jpeg,image/webp,image/gif" onchange="window.ADERP && ADERP.previewImageFile && ADERP.previewImageFile(this, 'adAdminAppImgPreview')">
											<img id="adAdminAppImgPreview" class="ad-upload-preview" alt="" hidden>
										</label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Register Appliance', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneEditCustomer" hidden>
									<header class="adu-crm-directory-bar">
										<div>
											<h2 style="margin:0;"><?php esc_html_e( 'Edit Customer Profile & Manage Appliances', 'ad-universe-core' ); ?></h2>
											<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Update address, location, GSTIN, credit, customer portal ID/password, or activate/deactivate appliances.', 'ad-universe-core' ); ?></p>
										</div>
										<div style="display:flex;gap:8px;flex-wrap:wrap;">
											<button type="button" class="ad-erp-action" onclick="ADERP.openCustomerCredentials(document.getElementById('adEditCustSelect')?.value)"><i class="fa-solid fa-key" aria-hidden="true"></i><span><?php esc_html_e( 'ID & Password', 'ad-universe-core' ); ?></span></button>
											<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('directory')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back to List', 'ad-universe-core' ); ?></span></button>
										</div>
									</header>
									<form class="ad-erp-form" id="adEditCustomerForm" data-ad-loc-group="edit_customer" onsubmit="return ADERP.submit(event, 'update_customer')">
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Select Customer to Edit *</span>
											<select name="customer_id" id="adEditCustSelect" class="clean-input" required onchange="ADERP.populateEditCustomer(this.value)">
												<option value=""><?php esc_html_e( 'Choose Customer...', 'ad-universe-core' ); ?></option>
												<?php echo self::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Full Name *</span><input type="text" name="full_name" class="clean-input" required></label>
										<label class="universe-form-field"><span>10-Digit Mobile *</span><input type="tel" name="mobile" class="clean-input" required></label>
										<label class="universe-form-field"><span>Email</span><input type="email" name="email" class="clean-input"></label>
										<label class="universe-form-field"><span>Contact Person</span><input type="text" name="contact_person" class="clean-input"></label>
										<label class="universe-form-field"><span>Country *</span><select name="country" class="clean-input" data-ad-loc-role="country" data-ad-default="India"><option value="India">India</option></select></label>
										<label class="universe-form-field"><span>State / Province *</span><select name="state_name" class="clean-input" data-ad-loc-role="state" data-ad-default="Gujarat"><option value="Gujarat">Gujarat</option></select></label>
										<label class="universe-form-field"><span>City / District *</span><select name="city" class="clean-input" data-ad-loc-role="city" data-ad-default="Vadodara"><option value="Vadodara">Vadodara</option></select></label>
										<label class="universe-form-field"><span>Area / Zone *</span><select name="area" class="clean-input" data-ad-loc-role="area" data-ad-default="Alkapuri"><option value="Alkapuri">Alkapuri</option></select></label>
										<label class="universe-form-field"><span>Pincode</span><input type="text" name="pincode" class="clean-input" data-ad-loc-role="pincode"></label>
										<label class="universe-form-field"><span>Customer GSTIN</span><input type="text" name="gstin" class="clean-input"></label>
										<label class="universe-form-field"><span>Credit Limit (&#8377;)</span><input type="number" step="100" name="credit_limit" class="clean-input" value="0"></label>
										<label class="universe-form-field"><span>Credit Days</span><input type="number" name="credit_days" class="clean-input" value="0"></label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Address Line 1 *</span><input type="text" name="address" class="clean-input"></label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Landmark / Site Notes</span><input type="text" name="site_details" class="clean-input"></label>
										<label class="universe-form-field"><span>Transport / Consignee</span><input type="text" name="transport_info" class="clean-input"></label>
										<label style="display:flex;align-items:center;gap:8px;font-weight:700;"><input type="checkbox" name="is_active" value="1" checked> <?php esc_html_e( 'Active Customer', 'ad-universe-core' ); ?></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Update Customer Profile', 'ad-universe-core' ); ?></button></div>
									</form>

									<div id="adEditCustAddressesBox" style="margin-top:22px;"></div>
									<div id="adEditCustAppsBox" style="margin-top:22px;"></div>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneCredentials" hidden>
									<header class="adu-crm-directory-bar">
										<div>
											<h2 style="margin:0;"><?php esc_html_e( 'Customer Portal ID & Password Generator / Sender', 'ad-universe-core' ); ?></h2>
											<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Create or reset a customer portal login ID and password, copy credentials, or send directly on WhatsApp.', 'ad-universe-core' ); ?></p>
										</div>
										<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('directory')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back to List', 'ad-universe-core' ); ?></span></button>
									</header>
									<form class="ad-erp-form" id="adCustomerCredForm" onsubmit="return ADERP.submitCustomerCredentials(event, this)">
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Customer *</span>
											<select name="customer_id" id="adCredCustSelect" class="clean-input" required onchange="ADERP.populateCustomerCredInfo(this.value)">
												<option value=""><?php esc_html_e( 'Select Customer...', 'ad-universe-core' ); ?></option>
												<?php echo self::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Portal Username / ID (Mobile No. by default)</span><input type="text" name="username" id="adCredUsernameInput" class="clean-input" placeholder="e.g. 9876543210"></label>
										<label class="universe-form-field"><span>Email</span><input type="email" name="email" id="adCredEmailInput" class="clean-input" placeholder="customer@email.com"></label>
										<label class="universe-form-field"><span>New Password (Blank = Auto Strong Password)</span>
											<div style="display:flex;gap:6px;">
												<input type="text" name="password" id="adCredPassInput" class="clean-input" placeholder="Enter 6+ chars or click Generate">
												<button type="button" class="cat-chip active" onclick="ADERP.generateRandomPassword('adCredPassInput')"><?php esc_html_e( 'Generate', 'ad-universe-core' ); ?></button>
											</div>
										</label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Create / Reset Customer Login', 'ad-universe-core' ); ?></button></div>
									</form>
									<div id="adCredResultBox" class="ad-subbox" hidden style="margin-top:16px;"></div>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneEditAppliance" hidden>
									<header class="adu-crm-directory-bar">
										<h2 style="margin:0;"><?php esc_html_e( 'Edit Customer Appliance & Photo', 'ad-universe-core' ); ?></h2>
										<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('appliance_list')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'All Appliances', 'ad-universe-core' ); ?></span></button>
									</header>
									<form class="ad-erp-form" id="adEditApplianceForm" enctype="multipart/form-data" onsubmit="return ADERP.submitEditAppliance(event, this)">
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Select Appliance *</span>
											<select name="appliance_id" id="adEditAppSelect" class="clean-input" required onchange="ADERP.populateEditAppliance(this.value)">
												<option value=""><?php esc_html_e( 'Select Appliance...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $appliances as $ap ) : ?>
													<option value="<?php echo (int) $ap['id']; ?>"><?php echo esc_html( trim( $ap['brand'] . ' ' . $ap['model_name'] ) . ' (S/N: ' . ( $ap['serial_number'] ?: '—' ) . ')' ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Linked Saved Address</span>
											<select name="address_id" id="adEditAppAddrSelect" class="clean-input">
												<option value="0"><?php esc_html_e( 'Default Primary Address', 'ad-universe-core' ); ?></option>
											</select>
										</label>
										<label class="universe-form-field"><span>Pick Stock Product (Optional)</span>
											<select name="inventory_id" class="clean-input" onchange="ADERP.applyInventoryProductToForm(this)">
												<option value="0"><?php esc_html_e( 'Keep current / Manual Model...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $inventory as $it ) : ?>
													<option value="<?php echo (int) $it['id']; ?>" data-cat="<?php echo esc_attr( (string) ( $it['category'] ?? 'RO Purifier' ) ); ?>" data-model="<?php echo esc_attr( (string) $it['name'] ); ?>"><?php echo esc_html( $it['name'] . ' [' . $it['category'] . ']' ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Category</span>
											<select name="category" class="clean-input">
												<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Brand / OEM *</span>
											<select name="brand" class="clean-input" required>
												<?php foreach ( $brand_opts as $bo ) : ?><option value="<?php echo esc_attr( $bo ); ?>"><?php echo esc_html( $bo ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Appliance Name / Model *</span><input type="text" name="model_name" class="clean-input" required></label>
										<label class="universe-form-field"><span>Serial No</span><input type="text" name="serial_number" class="clean-input"></label>
										<label class="universe-form-field"><span>Purchase Date</span><input type="date" name="purchase_date" class="clean-input"></label>
										<label class="universe-form-field"><span>Warranty Until</span><input type="date" name="warranty_until" class="clean-input"></label>
										<label class="universe-form-field"><span>Replace Appliance Photo</span>
											<input type="file" name="appliance_image" class="clean-input" accept="image/png,image/jpeg,image/webp,image/gif" onchange="window.ADERP && ADERP.previewImageFile && ADERP.previewImageFile(this, 'adEditAppImgPreview')">
											<img id="adEditAppImgPreview" class="ad-upload-preview" alt="" hidden>
										</label>
										<label style="display:flex;align-items:center;gap:8px;font-weight:700;"><input type="checkbox" name="is_active" value="1" checked> <?php esc_html_e( 'Active Appliance (appears first)', 'ad-universe-core' ); ?></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Update Appliance', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneApplianceList" hidden>
									<header class="adu-crm-directory-bar">
										<div>
											<h2 style="margin:0;"><?php esc_html_e( 'Registered Appliances Directory (Active First)', 'ad-universe-core' ); ?></h2>
											<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Active units appear at the top; deactivated units move to the bottom automatically.', 'ad-universe-core' ); ?></p>
										</div>
										<button type="button" class="ad-erp-action is-primary" onclick="ADERP.openCrmMode('appliance')"><i class="fa-solid fa-plus" aria-hidden="true"></i><span><?php esc_html_e( 'Register Appliance', 'ad-universe-core' ); ?></span></button>
									</header>
									<div class="ad-table-scroll">
										<table class="ad-erp-table" id="adAppliancesDirTable">
											<thead><tr><th>Appliance</th><th>Customer</th><th>Category &amp; Serial</th><th>Warranty</th><th>Status</th><th>Actions</th></tr></thead>
											<tbody>
												<?php if ( empty( $appliances ) ) : ?>
													<tr><td colspan="6"><?php esc_html_e( 'No appliances registered yet.', 'ad-universe-core' ); ?></td></tr>
												<?php else : ?>
													<?php
													$cust_name_map = array();
													foreach ( $customers as $cu ) {
														$cust_name_map[ (int) $cu['id'] ] = (string) $cu['full_name'];
													}
													foreach ( $appliances as $ap ) :
														$ap_act  = ! isset( $ap['is_active'] ) || ! empty( $ap['is_active'] );
														$ap_albl = $addr_label_map[ (int) ( $ap['address_id'] ?? 0 ) ] ?? '';
														?>
														<tr data-appliance-id="<?php echo (int) $ap['id']; ?>" data-active="<?php echo $ap_act ? '1' : '0'; ?>" class="<?php echo $ap_act ? '' : 'is-deactivated-row'; ?>">
															<td><strong><?php echo esc_html( trim( $ap['brand'] . ' ' . $ap['model_name'] ) ); ?></strong><?php if ( '' !== $ap_albl ) : ?><br><small><?php echo esc_html( $ap_albl ); ?></small><?php endif; ?></td>
															<td><?php echo esc_html( $cust_name_map[ (int) $ap['customer_id'] ] ?? ( 'CUS #' . $ap['customer_id'] ) ); ?></td>
															<td><?php echo esc_html( (string) $ap['category'] ); ?><br><small>S/N: <?php echo esc_html( (string) ( $ap['serial_number'] ?: '—' ) ); ?></small></td>
															<td><?php echo esc_html( (string) ( $ap['warranty_until'] ?: '—' ) ); ?></td>
															<td class="ad-app-status-cell"><span class="ad-status-pill"><?php echo $ap_act ? 'Active' : 'Deactivated'; ?></span></td>
															<td style="display:flex;gap:6px;flex-wrap:wrap;">
																<button type="button" class="cat-chip active" onclick="ADERP.openEditAppliance(<?php echo (int) $ap['id']; ?>)"><?php esc_html_e( 'Edit', 'ad-universe-core' ); ?></button>
																<button type="button" class="cat-chip ad-app-toggle-btn" onclick="ADERP.toggleApplianceStatus(<?php echo (int) $ap['id']; ?>, this)"><?php echo $ap_act ? esc_html__( 'Deactivate', 'ad-universe-core' ) : esc_html__( 'Activate', 'ad-universe-core' ); ?></button>
															</td>
														</tr>
													<?php endforeach; ?>
												<?php endif; ?>
											</tbody>
										</table>
									</div>
								</div>

								<div class="ad-white-card ad-erp-card ad-crm-pane" id="adCrmPaneBulkCsv" hidden>
									<header class="adu-crm-directory-bar">
										<div>
											<h2 style="margin:0;"><?php esc_html_e( 'Bulk Upload & Export Customers (Excel .xlsx / CSV Template)', 'ad-universe-core' ); ?></h2>
											<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Download Sample Excel (.xlsx) or CSV template first to prevent column mismatch, then upload or export all customers cleanly.', 'ad-universe-core' ); ?></p>
										</div>
										<div style="display:flex;gap:8px;flex-wrap:wrap;">
											<button type="button" class="ad-erp-action is-primary" onclick="ADERP.downloadCustomerExcelTemplate()"><i class="fa-solid fa-file-excel" aria-hidden="true"></i><span><?php esc_html_e( 'Download Sample Excel (.xlsx)', 'ad-universe-core' ); ?></span></button>
											<button type="button" class="ad-erp-action" onclick="ADERP.downloadCustomerCsvTemplate()"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i><span><?php esc_html_e( 'CSV Template', 'ad-universe-core' ); ?></span></button>
											<button type="button" class="ad-erp-action" onclick="ADERP.exportCustomersExcel()"><i class="fa-solid fa-download" aria-hidden="true"></i><span><?php esc_html_e( 'Export Excel (.xlsx)', 'ad-universe-core' ); ?></span></button>
											<button type="button" class="ad-erp-action" onclick="ADERP.exportCustomersCsv()"><i class="fa-solid fa-file-csv" aria-hidden="true"></i><span><?php esc_html_e( 'Export CSV', 'ad-universe-core' ); ?></span></button>
											<button type="button" class="ad-erp-action" onclick="ADERP.openCrmMode('directory')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Customer List', 'ad-universe-core' ); ?></span></button>
										</div>
									</header>
									<div class="ad-subbox" style="margin-bottom:14px;font-size:12.5px;">
										<strong><?php esc_html_e( 'Sample Excel / CSV Columns (Auto-Generates Mobile Login ID & Easy Password):', 'ad-universe-core' ); ?></strong><br>
										<code>Full Name,Mobile,Email,Country,State,City,Area,Pincode,Address,Label,GSTIN,Credit Limit,Credit Days</code>
									</div>
									<form class="ad-erp-form" id="adBulkCustImportForm" enctype="multipart/form-data" onsubmit="return ADERP.submitCustomerBulkImport(event, this)">
										<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Select Excel (.xlsx) or CSV File *', 'ad-universe-core' ); ?></span>
											<input type="file" name="import_file" id="adBulkCustImportFile" class="clean-input" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" onchange="ADERP.loadCustomerCsvFile(this, 'adBulkCustomerCsvText')">
										</label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Or Paste CSV Rows Directly', 'ad-universe-core' ); ?></span>
											<textarea name="csv_rows" id="adBulkCustomerCsvText" class="clean-input" rows="5" placeholder="Full Name,Mobile,Email,Country,State,City,Area,Pincode,Address,Label,GSTIN,Credit Limit,Credit Days&#10;Mahesh Sharma,9825099881,mahesh@example.com,India,Gujarat,Vadodara,Gotri,390021,15 Gotri Road Vadodara,Home,,5000,15"></textarea>
										</label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Upload & Import Customers (.xlsx / .csv)', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>
							<?php endif; ?>

							<?php if ( ! isset( $flat_tabs['jobs'] ) ) : ?>
								<div class="ad-crm-pane active" id="adCrmPaneQueue">

							<?php if ( 'technician' === $portal_role ) : ?>
								<!-- STEALTH DUTY CARD (START DUTY / PUNCH IN + SIDE PUNCH OUT) + STEP-BY-STEP MOBILE QUEUE + COMPLETED TODAY -->
								<?php
								$today_ymd              = substr( (string) current_time( 'mysql' ), 0, 10 ) ?: gmdate( 'Y-m-d' );
								$tech_active_jobs       = array();
								$tech_done_today_jobs   = array();
								$tech_pending_accept    = 0;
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
								$is_on_duty       = ! empty( $my_tech['is_online'] );
								?>
								<div class="ad-white-card ad-erp-card ad-tech-duty-card" id="adTechDutyCard" style="margin-bottom:14px;">
									<div class="ad-tech-duty-flex">
										<div>
											<h3 style="margin:0;"><?php esc_html_e( 'Field Duty', 'ad-universe-core' ); ?></h3>
											<p class="service-sub" id="adTechDutySub" style="margin:3px 0 0;">
												<?php echo $is_on_duty ? esc_html__( 'Punched In · Duty Active', 'ad-universe-core' ) : esc_html__( 'Tap Start Duty / Punch In to begin your shift.', 'ad-universe-core' ); ?>
											</p>
										</div>
										<div class="ad-tech-duty-actions">
											<button type="button" id="adTechStartDutyBtn" class="detail-buy-button compact-pill ad-tech-punch-btn" data-duty-active="<?php echo $is_on_duty ? '1' : '0'; ?>" onclick="ADERP.techStartDuty(this)">
												<i class="fa-solid <?php echo $is_on_duty ? 'fa-circle-check' : 'fa-play'; ?>" aria-hidden="true"></i>
												<span><?php echo $is_on_duty ? esc_html__( 'Punched In · Active', 'ad-universe-core' ) : esc_html__( 'Start Duty / Punch In', 'ad-universe-core' ); ?></span>
											</button>
											<button type="button" id="adTechPunchOutBtn" class="detail-buy-button secondary-pill compact-pill ad-tech-punchout-btn" <?php echo $is_on_duty ? '' : 'hidden'; ?> onclick="ADERP.techEndDuty()">
												<i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> <span><?php esc_html_e( 'Punch Out', 'ad-universe-core' ); ?></span>
											</button>
										</div>
									</div>
								</div>

								<div class="ad-kpi-grid is-tech-compact" style="margin-bottom:14px;">
									<div class="ad-kpi-card"><span><?php esc_html_e( 'Pending Accept', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $tech_pending_accept ); ?></strong></div>
									<div class="ad-kpi-card"><span><?php esc_html_e( 'Active Jobs', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $tech_in_progress ); ?></strong></div>
									<div class="ad-kpi-card"><span><?php esc_html_e( 'Completed Today', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) count( $tech_done_today_jobs ) ); ?></strong></div>
								</div>

								<div class="ad-white-card ad-erp-card ad-tech-feed-card" id="adTechAssignedQueueCard" style="margin-bottom:14px;">
									<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
										<div>
											<h3 id="adJobQueueHeading" tabindex="-1" style="margin:0;"><?php esc_html_e( 'Assigned Complaints', 'ad-universe-core' ); ?></h3>
											<p class="service-sub" style="margin:2px 0 0;"><?php esc_html_e( 'Step 1: Accept a job to unlock Customer Address, Mobile, Map, Spare Parts, QR & OTP.', 'ad-universe-core' ); ?></p>
										</div>
										<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
											<label style="display:flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;cursor:pointer;"><input type="checkbox" id="adTechSelectAllChk" onchange="ADERP.toggleAllTechAccept(this.checked)"> <?php esc_html_e( 'Select All', 'ad-universe-core' ); ?></label>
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
																<input type="checkbox" class="ad-tech-accept-chk" value="<?php echo (int) $cp['id']; ?>" aria-label="Select <?php echo esc_attr( self::format_short_ticket( (string) $cp['ticket_no'] ) ); ?>">
															<?php endif; ?>
															<strong><?php echo esc_html( self::format_short_ticket( (string) $cp['ticket_no'] ) ); ?></strong>
														</div>
														<span class="ad-status-pill"><?php echo esc_html( $st ); ?></span>
													</div>
													<div class="ad-tech-job-body">
														<div class="ad-tech-job-title"><?php echo esc_html( $cname ); ?> · <span><?php echo esc_html( $cp_area ?: 'Zone' ); ?></span></div>
														<div class="ad-tech-job-meta">
															<span><i class="fa-solid fa-box" aria-hidden="true"></i> <?php echo esc_html( $app_lbl ); ?></span>
															<span><i class="fa-solid fa-wrench" aria-hidden="true"></i> <?php echo esc_html( self::clean_issue_text( (string) $cp['problem_category'] ) ); ?></span>
														</div>
														<p class="ad-tech-job-desc"><?php echo esc_html( self::clean_issue_text( (string) ( $cp['problem_description'] ?? '' ) ) ); ?></p>
														<?php if ( ! $locked ) : ?>
															<div class="ad-tech-unlocked-info">
																<?php if ( '' !== $c_mob ) : ?>
																	<div><i class="fa-solid fa-phone" aria-hidden="true"></i> <strong><?php echo esc_html( $c_mob ); ?></strong></div>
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
															<button type="button" class="detail-buy-button compact-pill" style="width:100%;" onclick="ADERP.acceptAndOpenTechJob(<?php echo (int) $cp['id']; ?>)">
																<i class="fa-solid fa-check" aria-hidden="true"></i> <?php esc_html_e( 'Accept Complaint', 'ad-universe-core' ); ?>
															</button>
														<?php else : ?>
															<div class="ad-tech-card-btn-row">
																<?php if ( '' !== $map_q ) : ?>
																	<a class="cat-chip" href="<?php echo esc_url( 'https://maps.google.com/?q=' . $map_q ); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> <?php esc_html_e( 'Navigate', 'ad-universe-core' ); ?></a>
																<?php endif; ?>
																<button type="button" class="detail-buy-button compact-pill" style="flex:1;" onclick="ADERP.openTechJobDossier(<?php echo (int) $cp['id']; ?>)">
																	<i class="fa-solid fa-list-check" aria-hidden="true"></i> <?php esc_html_e( 'Open Customer View & Steps', 'ad-universe-core' ); ?>
																</button>
															</div>
														<?php endif; ?>
													</div>
												</article>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>

								<!-- DAILY RESET VIEW: COMPLETED TODAY ONLY (YESTERDAY COMPLETED JOBS AUTOMATICALLY HIDDEN NEXT DAY) -->
								<div class="ad-white-card ad-erp-card ad-tech-completed-card" id="adTechCompletedTodayCard">
									<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
										<div>
											<h3 style="margin:0;"><?php esc_html_e( 'Completed Today', 'ad-universe-core' ); ?> <span class="ad-status-pill is-paid"><?php echo (int) count( $tech_done_today_jobs ); ?></span></h3>
											<p class="service-sub" style="margin:2px 0 0;"><?php esc_html_e( 'Verified & closed today — automatically clears from this list tomorrow.', 'ad-universe-core' ); ?></p>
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
														<strong><?php echo esc_html( self::format_short_ticket( (string) $dcp['ticket_no'] ) ); ?></strong>
														<span class="ad-status-pill is-paid"><?php esc_html_e( 'Completed Today', 'ad-universe-core' ); ?></span>
													</div>
													<div class="ad-tech-job-title"><?php echo esc_html( $d_name ); ?> · <span><?php echo esc_html( $d_area ?: 'Zone' ); ?></span></div>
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
									<div class="ad-white-card ad-erp-card" style="margin-top:14px;">
										<h3 style="margin-top:0;"><?php esc_html_e( 'My Custom Assembly / Manufacturing Tasks', 'ad-universe-core' ); ?></h3>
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
							<?php else : ?>
								<?php if ( ! empty( $cust_notifs ) ) : ?>
									<div class="ad-white-card ad-erp-card" id="adCustAppNotifBanner" style="margin-bottom:14px;border-left:4px solid var(--ad-office-accent,#b55132);">
										<header class="adu-crm-directory-bar" style="margin-bottom:8px;">
											<h3 style="margin:0;"><i class="fa-solid fa-bell" aria-hidden="true"></i> <?php esc_html_e( 'Upcoming Service & AMC Mobile Alerts', 'ad-universe-core' ); ?></h3>
											<span class="ad-status-pill"><?php echo esc_html( (string) count( $cust_notifs ) ); ?> Alerts</span>
										</header>
										<div style="display:grid;gap:8px;">
											<?php foreach ( array_slice( $cust_notifs, 0, 5 ) as $cn ) : ?>
												<div class="ad-subbox" style="font-size:12.5px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
													<div><strong><?php echo esc_html( (string) $cn['title'] ); ?></strong> — <?php echo esc_html( (string) $cn['message'] ); ?></div>
													<small style="color:var(--ad-muted);white-space:nowrap;"><?php echo esc_html( substr( (string) ( $cn['created_at'] ?? '' ), 0, 10 ) ); ?></small>
												</div>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endif; ?>
								<div class="ad-white-card ad-erp-card">
									<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
										<h3 id="adJobQueueHeading" tabindex="-1" style="margin:0;"><?php esc_html_e( 'Complaints, Queues & 6-Digit OTP Lifecycle', 'ad-universe-core' ); ?></h3>
									</div>
									<div class="ad-table-scroll">
										<table class="ad-erp-table is-compact" id="adJobsQueueTable">
											<thead><tr><th>Ticket</th><th>Customer</th><th>Area</th><th>Issue</th><th>Status</th><th>OTP</th></tr></thead>
											<tbody>
												<?php foreach ( $complaints as $cp ) : ?>
													<tr>
														<td><button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><strong><?php echo esc_html( self::format_short_ticket( (string) $cp['ticket_no'] ) ); ?></strong></button></td>
														<td><?php echo esc_html( (string) ( $cp['dispatch_customer'] ?? 'My Account' ) ); ?></td>
														<td><?php echo esc_html( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? '—' ) ); ?></td>
														<td><?php echo esc_html( self::clean_issue_text( (string) $cp['problem_category'] ) ); ?><br><small><?php echo esc_html( self::clean_issue_text( (string) ( $cp['problem_description'] ?? '' ) ) ); ?></small></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) $cp['status'] ); ?></span></td>
														<td><?php echo isset( $cp['completion_otp'] ) && '' !== (string) $cp['completion_otp'] ? '<strong>' . esc_html( (string) $cp['completion_otp'] ) . '</strong>' : '—'; ?></td>
													</tr>
												<?php endforeach; ?>
											</tbody>
										</table>
									</div>
								</div>
								<div class="ad-white-card ad-erp-card" style="margin-top:14px;" id="adCustSelfAppsCard">
									<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
										<h3 style="margin:0;"><?php esc_html_e( 'My Registered Appliances', 'ad-universe-core' ); ?></h3>
										<div style="display:flex;gap:8px;">
											<button type="button" class="cat-chip active" onclick="ADERP.openCrmMode('appliance')"><?php esc_html_e( '+ Register Appliance', 'ad-universe-core' ); ?></button>
											<button type="button" class="cat-chip" onclick="ADERP.openCrmMode('cust_addresses')"><?php esc_html_e( 'Saved Addresses', 'ad-universe-core' ); ?></button>
										</div>
									</div>
									<div class="ad-table-scroll">
										<table class="ad-erp-table is-compact" id="adCustSelfAppsTable">
											<thead><tr><th>Appliance</th><th>Category &amp; Serial</th><th>Saved Address</th><th>Warranty</th><th>Status</th></tr></thead>
											<tbody>
												<?php if ( empty( $my_apps ) ) : ?>
													<tr><td colspan="5"><?php esc_html_e( 'No appliances registered yet.', 'ad-universe-core' ); ?></td></tr>
												<?php else : ?>
													<?php foreach ( $my_apps as $ap ) : ?>
														<?php
														$ap_act   = ! isset( $ap['is_active'] ) || ! empty( $ap['is_active'] );
														$ap_aid   = (int) ( $ap['address_id'] ?? 0 );
														$ap_albl  = '';
														foreach ( $cust_addrs as $cad ) {
															if ( (int) $cad['id'] === $ap_aid ) {
																$ap_albl = trim( (string) ( $cad['label'] ?? 'Home' ) . ( ! empty( $cad['area'] ) ? ' · ' . $cad['area'] : '' ) );
																break;
															}
														}
														?>
														<tr data-appliance-id="<?php echo (int) $ap['id']; ?>">
															<td><strong><?php echo esc_html( trim( $ap['brand'] . ' ' . $ap['model_name'] ) ); ?></strong></td>
															<td><?php echo esc_html( (string) $ap['category'] ); ?><br><small>S/N: <?php echo esc_html( (string) ( $ap['serial_number'] ?: '—' ) ); ?></small></td>
															<td><span class="ad-status-pill"><?php echo esc_html( $ap_albl ?: 'Primary' ); ?></span></td>
															<td><?php echo esc_html( (string) ( $ap['warranty_until'] ?: '—' ) ); ?></td>
															<td><span class="ad-status-pill"><?php echo $ap_act ? 'Active' : 'Inactive'; ?></span></td>
														</tr>
													<?php endforeach; ?>
												<?php endif; ?>
											</tbody>
										</table>
									</div>
								</div>
							<?php endif; ?>
							</div>
							<?php endif; ?>

						</section>
					<?php endif; ?>

					<!-- DEDICATED PANEL: JOBS, NEW SERVICE TICKET, BOOKING INBOX & COMPLAINTS OTP (1 VIEW AT A TIME) -->
					<?php if ( isset( $flat_tabs['jobs'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'jobs' === $first_tab ? 'active' : ''; ?>" id="erpTab_jobs">
							<div class="ad-submode-bar" id="adJobsModeBar" role="tablist" aria-label="<?php esc_attr_e( 'Jobs Views', 'ad-universe-core' ); ?>">
								<button type="button" class="ad-submode-btn active" data-jobs-mode="list" onclick="ADERP.openJobsMode('list', this)"><i class="fa-solid fa-ticket" aria-hidden="true"></i><span><?php esc_html_e( 'All Complaints & OTP Queue', 'ad-universe-core' ); ?></span></button>
								<button type="button" class="ad-submode-btn" data-jobs-mode="create" onclick="ADERP.openJobsMode('create', this)"><i class="fa-solid fa-plus" aria-hidden="true"></i><span><?php esc_html_e( '+ Create New Service Ticket', 'ad-universe-core' ); ?></span></button>
								<?php if ( ! empty( $bookings ) ) : ?>
									<button type="button" class="ad-submode-btn" data-jobs-mode="inbox" onclick="ADERP.openJobsMode('inbox', this)"><i class="fa-solid fa-inbox" aria-hidden="true"></i><span><?php echo esc_html( sprintf( __( 'Website Booking Inbox (%d)', 'ad-universe-core' ), count( $bookings ) ) ); ?></span></button>
								<?php endif; ?>
							</div>

							<div class="ad-white-card ad-erp-card ad-jobs-pane" id="adJobsPaneCreate" hidden>
								<header class="adu-crm-directory-bar">
									<h3 id="adNewServiceTicket" tabindex="-1" style="margin:0;"><?php esc_html_e( 'Create New Service Ticket / Complaint', 'ad-universe-core' ); ?></h3>
									<button type="button" class="ad-erp-action" onclick="ADERP.openJobsMode('list')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back to Complaints Queue', 'ad-universe-core' ); ?></span></button>
								</header>
								<form class="ad-erp-form" id="adAdminNewTicketForm" enctype="multipart/form-data" onsubmit="return ADERP.submitBookComplaintWithFiles(event, this)">
									<label class="universe-form-field"><span>Customer *</span>
										<select name="customer_id" id="adJobCustomerSelect" class="clean-input" required onchange="ADERP.onJobCustomerChange(this)">
											<option value=""><?php esc_html_e( 'Select Customer...', 'ad-universe-core' ); ?></option>
											<?php echo self::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Saved Service Address</span>
										<select name="address_id" id="adJobAddressSelect" class="clean-input" onchange="ADERP.onJobAddressChange(this)">
											<option value="0"><?php esc_html_e( 'Primary Address', 'ad-universe-core' ); ?></option>
										</select>
									</label>
									<label class="universe-form-field"><span>Customer Appliance (Active &amp; Filtered)</span>
										<select name="appliance_id" id="adJobApplianceSelect" class="clean-input" onchange="ADERP.onJobApplianceChange && ADERP.onJobApplianceChange(this)">
											<option value="0"><?php esc_html_e( 'Select Customer First (or General Service)...', 'ad-universe-core' ); ?></option>
										</select>
									</label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Link Previous / Original Complaint (Repeat Call)', 'ad-universe-core' ); ?></span>
										<select name="parent_complaint_id" id="adJobParentCompSelect" class="clean-input">
											<option value="0"><?php esc_html_e( 'None (New Standalone Ticket)', 'ad-universe-core' ); ?></option>
										</select>
									</label>
									<label class="universe-form-field"><span>Service Area / Zone *</span>
										<input type="text" name="area" id="adJobAreaInput" class="clean-input" placeholder="e.g. Alkapuri / Gotri / Panigat" required>
									</label>
									<label class="universe-form-field"><span>Call Type *</span>
										<select name="call_type" class="clean-input">
											<option value="PM Service">PM Service</option>
											<option value="Breakdown">Breakdown</option>
											<option value="Installation">Installation</option>
											<option value="Paid Service">Paid Service</option>
											<option value="General Service">General Service</option>
											<option value="Repeat Call">Repeat Call</option>
											<option value="Courtesy Call">Courtesy Call</option>
										</select>
									</label>
									<label class="universe-form-field"><span>Problem Issue *</span>
										<select name="problem_category" id="adJobIssueCatSelect" class="clean-input" onchange="ADERP.filterNewTicketTechs()" required>
											<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>" data-category="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
											<?php foreach ( $issue_opts as $is ) : ?><option value="<?php echo esc_attr( $is ); ?>"><?php echo esc_html( $is ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Call Source</span>
										<select name="source" class="clean-input">
											<?php foreach ( $source_opts as $so ) : ?><option value="<?php echo esc_attr( $so ); ?>"><?php echo esc_html( $so ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>OEM / Brand</span>
										<select name="oem" class="clean-input">
											<?php foreach ( $brand_opts as $bo ) : ?><option value="<?php echo esc_attr( $bo ); ?>"><?php echo esc_html( $bo ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Additional Notes (Optional)</span><input type="text" name="problem_description" class="clean-input" placeholder="Optional note (selected Issue is auto-used)"></label>
									<label class="universe-form-field"><span>Priority</span>
										<select name="priority" class="clean-input"><option value="Medium">Medium</option><option value="High">High</option><option value="Critical">Critical</option><option value="Low">Low</option></select>
									</label>
									<label class="universe-form-field"><span>Schedule Date</span><input type="date" name="schedule_date" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Schedule Time', 'ad-universe-core' ); ?></span><input type="time" name="schedule_slot" class="clean-input"></label>
									<label class="universe-form-field"><span>Optional Problem Photo</span>
										<input type="file" name="problem_photo" class="clean-input" accept="image/png,image/jpeg,image/webp,image/gif" onchange="window.ADERP && ADERP.previewImageFile && ADERP.previewImageFile(this, 'adJobProbPhotoPreview')">
										<img id="adJobProbPhotoPreview" class="ad-upload-preview" alt="" hidden>
									</label>
									<label class="universe-form-field"><span>Approx Cost (&#8377;)</span><input type="number" step="50" name="approx_cost" class="clean-input" value="0"></label>
									<label class="universe-form-field" style="grid-column:1 / -1;"><span>Admin / Engineer Internal Remarks (Optional)</span><input type="text" name="engineer_remark" class="clean-input" placeholder="Special instructions visible only to Admin & Technician"></label>
									<label class="universe-form-field"><span>Assign Technician (Category Filtered)</span>
										<select name="technician_id" id="adJobTechSelect" class="clean-input">
											<option value="0"><?php esc_html_e( 'Unassigned (Queue)', 'ad-universe-core' ); ?></option>
											<?php foreach ( $techs as $t ) : ?><option value="<?php echo esc_attr( (string) $t['id'] ); ?>" data-categories="<?php echo esc_attr( strtolower( (string) ( $t['categories'] ?? $t['skills'] ?? 'RO Purifier' ) ) ); ?>"><?php echo esc_html( $t['full_name'] . ' (' . ( $t['categories'] ?? $t['skills'] ?? 'RO' ) . ' · [' . $t['service_areas'] . '])' ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Create Ticket', 'ad-universe-core' ); ?></button></div>
								</form>
							</div>

							<?php if ( ! empty( $bookings ) ) : ?>
								<div class="ad-white-card ad-erp-card ad-jobs-pane" id="adJobsPaneInbox" hidden>
									<header class="adu-crm-directory-bar">
										<h3><?php esc_html_e( 'Website Doorstep Booking Inbox', 'ad-universe-core' ); ?></h3>
										<button type="button" class="ad-erp-action" onclick="ADERP.openJobsMode('list')"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span><?php esc_html_e( 'Back to Complaints Queue', 'ad-universe-core' ); ?></span></button>
									</header>
									<div class="ad-table-scroll">
										<table class="ad-erp-table">
											<thead><tr><th>Web Ticket</th><th>Customer</th><th>Area</th><th>Mobile</th><th>Service Requested</th><th>Status</th></tr></thead>
											<tbody>
												<?php foreach ( $bookings as $bk ) : ?>
													<tr>
														<td><strong><?php echo esc_html( self::format_short_ticket( (string) $bk['ticket_no'] ) ); ?></strong></td>
														<td><?php echo esc_html( (string) $bk['customer_name'] ); ?></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) $bk['area'] ); ?></span></td>
														<td><?php echo esc_html( (string) $bk['mobile'] ); ?></td>
														<td><?php echo esc_html( (string) $bk['service_type'] ); ?></td>
														<td><?php echo esc_html( (string) $bk['status'] ); ?></td>
													</tr>
												<?php endforeach; ?>
											</tbody>
										</table>
									</div>
								</div>
							<?php endif; ?>

							<div class="ad-white-card ad-erp-card ad-jobs-pane active" id="adJobsPaneList">
								<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
									<h3 id="adJobQueueHeading" tabindex="-1" style="margin:0;"><?php esc_html_e( 'Complaints, Queues & 6-Digit OTP Lifecycle', 'ad-universe-core' ); ?></h3>
									<div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
										<button type="button" class="cat-chip active" data-job-filter="all" onclick="window.adFilterJobsTable && adFilterJobsTable('all', this)">All</button>
										<button type="button" class="cat-chip" data-job-filter="New" onclick="window.adFilterJobsTable && adFilterJobsTable('New', this)">New</button>
										<button type="button" class="cat-chip" data-job-filter="Assigned" onclick="window.adFilterJobsTable && adFilterJobsTable('Assigned', this)">Assigned</button>
										<button type="button" class="cat-chip" data-job-filter="In Repair" onclick="window.adFilterJobsTable && adFilterJobsTable('In Repair', this)">In Progress</button>
										<button type="button" class="cat-chip" data-job-filter="Work Completed" onclick="window.adFilterJobsTable && adFilterJobsTable('Work Completed', this)">Completed</button>
										<button type="button" class="cat-chip" data-job-filter="Closed" onclick="window.adFilterJobsTable && adFilterJobsTable('Closed', this)">Closed</button>
									</div>
								</div>
								<?php
								$j_areas = array();
								$j_cats  = array();
								foreach ( $complaints as $jc_opt ) {
									$ja = trim( (string) ( $jc_opt['area'] ?? $jc_opt['dispatch_area'] ?? '' ) );
									$jc = trim( (string) ( $jc_opt['dispatch_category'] ?? $jc_opt['problem_category'] ?? '' ) );
									if ( '' !== $ja ) $j_areas[ $ja ] = true;
									if ( '' !== $jc ) $j_cats[ $jc ]  = true;
								}
								ksort( $j_areas ); ksort( $j_cats );
								?>
								<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
									<input type="search" id="adJobsQueueSearchInput" class="clean-input" style="max-width:210px;min-height:34px !important;padding:6px 10px !important;" placeholder="Search ticket / customer / mobile..." oninput="window.adFilterJobsMulti && adFilterJobsMulti()">
									<select id="adJobsAreaFilter" class="clean-input compact-sel" onchange="window.adFilterJobsMulti && adFilterJobsMulti()">
										<option value=""><?php esc_html_e( 'All Areas', 'ad-universe-core' ); ?></option>
										<?php foreach ( array_keys( $j_areas ) as $ja ) : ?><option value="<?php echo esc_attr( strtolower( $ja ) ); ?>"><?php echo esc_html( $ja ); ?></option><?php endforeach; ?>
									</select>
									<select id="adJobsCatFilter" class="clean-input compact-sel" onchange="window.adFilterJobsMulti && adFilterJobsMulti()">
										<option value=""><?php esc_html_e( 'All Appliances / Issues', 'ad-universe-core' ); ?></option>
										<?php foreach ( array_keys( $j_cats ) as $jc ) : ?><option value="<?php echo esc_attr( strtolower( $jc ) ); ?>"><?php echo esc_html( $jc ); ?></option><?php endforeach; ?>
									</select>
									<input type="date" id="adJobsFromDate" class="clean-input compact-sel" onchange="window.adFilterJobsMulti && adFilterJobsMulti()">
									<input type="date" id="adJobsToDate" class="clean-input compact-sel" onchange="window.adFilterJobsMulti && adFilterJobsMulti()">
								</div>
								<div class="ad-table-scroll">
									<table class="ad-erp-table is-compact" id="adJobsQueueTable">
										<thead><tr><th>Ticket</th><th>Customer (Click 360)</th><th>Area / Zone</th><th>Issue / Source</th><th>Priority</th><th>Status</th><th>6-Digit OTP</th><th>Action</th></tr></thead>
										<tbody>
											<?php if ( empty( $complaints ) ) : ?>
												<tr><td colspan="8"><?php esc_html_e( 'No complaints logged yet.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $complaints as $cp ) : ?>
													<?php
													$cp_cf = json_decode( (string) ( $cp['custom_fields_json'] ?? '{}' ), true ) ?: array();
													$cp_cu = null;
													foreach ( $customers as $cu ) {
														if ( (int) $cu['id'] === (int) ( $cp['customer_id'] ?? 0 ) ) {
															$cp_cu = $cu;
															break;
														}
													}
													$cp_area  = trim( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? $cp_cf['area'] ?? ( $cp_cu['area'] ?? '' ) ) );
													$cp_cat   = trim( (string) ( $cp['dispatch_category'] ?? $cp['problem_category'] ?? '' ) );
													$cp_cdate = substr( (string) ( $cp['created_at'] ?? '' ), 0, 10 );
													?>
													<tr data-job-status="<?php echo esc_attr( (string) $cp['status'] ); ?>" data-job-area="<?php echo esc_attr( strtolower( $cp_area ) ); ?>" data-job-cat="<?php echo esc_attr( strtolower( $cp_cat ) ); ?>" data-job-date="<?php echo esc_attr( $cp_cdate ); ?>">
														<td>
															<button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><strong><?php echo esc_html( self::format_short_ticket( (string) $cp['ticket_no'] ) ); ?></strong></button>
															<br><small><?php echo esc_html( (string) ( $cp['service_type'] ?? $cp_cf['call_type'] ?? 'Complaint' ) . ' · ' . ( $cp['source'] ?? 'CRM' ) ); ?></small>
														</td>
														<td>
															<?php if ( $cp_cu ) : ?>
																<button type="button" class="cat-chip active" style="padding:3px 8px;font-size:11.5px;" onclick="ADERP.openCustomer360(<?php echo (int) $cp_cu['id']; ?>)"><?php echo esc_html( (string) $cp_cu['full_name'] ); ?> &#8599;</button>
																<br><small><?php echo esc_html( (string) ( $cp_cu['mobile'] ?? '' ) ); ?></small>
															<?php else : ?>
																—
															<?php endif; ?>
														</td>
														<td><span class="ad-status-pill"><?php echo esc_html( $cp_area ?: '—' ); ?></span></td>
														<td><?php echo esc_html( self::clean_issue_text( (string) $cp['problem_category'] ) ); ?><br><small><?php echo esc_html( self::clean_issue_text( (string) ( $cp['problem_description'] ?? '' ) ) ); ?></small></td>
														<td><?php echo esc_html( (string) $cp['priority'] ); ?></td>
														<?php $is_jobs_otp_locked = ( 'Closed' === (string) ( $cp['status'] ?? '' ) && ! empty( $cp['otp_verified_at'] ) ); ?>
														<td>
															<span class="ad-status-pill"><?php echo esc_html( (string) $cp['status'] ); ?></span>
															<?php if ( $is_jobs_otp_locked ) : ?>
																<br><small class="ad-lock-pill"><i class="fa-solid fa-lock" aria-hidden="true"></i> <span><?php esc_html_e( 'Verified & Locked', 'ad-universe-core' ); ?></span></small>
															<?php endif; ?>
														</td>
														<td><?php echo isset( $cp['completion_otp'] ) && '' !== (string) $cp['completion_otp'] ? '<strong>' . esc_html( (string) $cp['completion_otp'] ) . '</strong>' : '—'; ?></td>
														<td>
															<?php $is_jobs_strict_admin = in_array( $portal_role, array( 'admin', 'platform' ), true ) || AD_Universe_Security::is_verified_owner_user( get_current_user_id() ) || ( function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( get_current_user_id(), '_ad_is_company_admin', true ) ); ?>
															<form class="ad-inline-form <?php echo $is_jobs_otp_locked ? 'is-otp-locked' : ''; ?>" data-dispatch-job-id="<?php echo (int) $cp['id']; ?>" data-locked="<?php echo $is_jobs_otp_locked ? '1' : '0'; ?>" onsubmit="return ADERP.submitComplaintStatus(event, this)">
																<input type="hidden" name="complaint_id" value="<?php echo esc_attr( (string) $cp['id'] ); ?>">
																<select name="status" class="clean-input compact-sel" <?php disabled( $is_jobs_otp_locked, true ); ?>>
																	<?php foreach ( array( 'New', 'Assigned', 'Accepted', 'On the Way', 'En Route', 'Arrived', 'In Repair', 'Work Completed', 'OTP Verified', 'Completed', 'Closed' ) as $st ) : ?>
																		<option value="<?php echo esc_attr( $st ); ?>" <?php selected( (string) $cp['status'], $st ); ?>><?php echo esc_html( $st ); ?></option>
																	<?php endforeach; ?>
																</select>
																<input type="text" name="otp" class="clean-input ad-otp-wide-input" placeholder="Enter OTP" maxlength="6" <?php disabled( $is_jobs_otp_locked, true ); ?>>
																<button type="submit" class="cat-chip active" <?php disabled( $is_jobs_otp_locked, true ); ?>><?php esc_html_e( 'Update', 'ad-universe-core' ); ?></button>
																<?php if ( $is_jobs_strict_admin ) : ?>
																	<button type="button" class="cat-chip ad-reopen-btn" <?php echo $is_jobs_otp_locked ? '' : 'hidden'; ?> onclick="ADERP.reopenComplaint(<?php echo (int) $cp['id']; ?>, this)">
																		<i class="fa-solid fa-unlock" aria-hidden="true"></i> <span><?php esc_html_e( 'Reopen Ticket', 'ad-universe-core' ); ?></span>
																	</button>
																<?php endif; ?>
																<button type="button" class="cat-chip" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><?php esc_html_e( 'Msgs', 'ad-universe-core' ); ?></button>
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

					<!-- CLEAN COMMISSION TAB (STRICTLY TODAY / THIS WEEK / THIS MONTH TOTALS + CUSTOMER NAME & COMMISSION AMOUNT ONLY — ZERO COUNTS OR PROFILE LINKS) -->
					<?php if ( isset( $flat_tabs['tech_commission'] ) ) : ?>
						<?php
						$now_ymd     = substr( (string) current_time( 'mysql' ), 0, 10 ) ?: gmdate( 'Y-m-d' );
						$week_cutoff = gmdate( 'Y-m-d', strtotime( $now_ymd . ' -7 days' ) );
						$mon_prefix  = substr( $now_ymd, 0, 7 );
						$comm_today  = 0.0;
						$comm_week   = 0.0;
						$comm_month  = 0.0;
						foreach ( $my_comms as $mc ) {
							$ca   = (float) ( $mc['commission_amount'] ?? 0 );
							$cdat = substr( (string) ( $mc['created_at'] ?? '' ), 0, 10 );
							if ( $cdat === $now_ymd ) $comm_today += $ca;
							if ( $cdat >= $week_cutoff ) $comm_week += $ca;
							if ( str_starts_with( $cdat, $mon_prefix ) ) $comm_month += $ca;
						}
						?>
						<section class="ad-erp-panel <?php echo 'tech_commission' === $first_tab ? 'active' : ''; ?>" id="erpTab_tech_commission">
							<div class="ad-white-card ad-erp-card">
								<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
									<div>
										<h3 style="margin:0;"><?php esc_html_e( 'Commission Earnings', 'ad-universe-core' ); ?></h3>
										<p class="service-sub" style="margin:3px 0 0;"><?php esc_html_e( 'Today, This Week & This Month total commission breakdown.', 'ad-universe-core' ); ?></p>
									</div>
									<div class="ad-tech-comm-tabs" role="group" aria-label="<?php esc_attr_e( 'Filter Commission List', 'ad-universe-core' ); ?>">
										<button type="button" class="cat-chip active" data-comm-period="month" onclick="ADERP.filterTechCommission('month', this)"><?php esc_html_e( 'This Month', 'ad-universe-core' ); ?></button>
										<button type="button" class="cat-chip" data-comm-period="week" onclick="ADERP.filterTechCommission('week', this)"><?php esc_html_e( 'This Week', 'ad-universe-core' ); ?></button>
										<button type="button" class="cat-chip" data-comm-period="today" onclick="ADERP.filterTechCommission('today', this)"><?php esc_html_e( 'Today', 'ad-universe-core' ); ?></button>
									</div>
								</div>
								<div class="ad-kpi-grid ad-tech-comm-kpis" style="margin-bottom:14px;">
									<div class="ad-kpi-card"><span><?php esc_html_e( 'Today', 'ad-universe-core' ); ?></span><strong id="adTechCommTodayVal">&#8377;<?php echo esc_html( number_format( $comm_today, 2 ) ); ?></strong></div>
									<div class="ad-kpi-card"><span><?php esc_html_e( 'This Week', 'ad-universe-core' ); ?></span><strong id="adTechCommWeekVal">&#8377;<?php echo esc_html( number_format( $comm_week, 2 ) ); ?></strong></div>
									<div class="ad-kpi-card"><span><?php esc_html_e( 'This Month', 'ad-universe-core' ); ?></span><strong id="adTechCommMonthVal">&#8377;<?php echo esc_html( number_format( $comm_month, 2 ) ); ?></strong></div>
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
					<?php endif; ?>

					<!-- TECHNICIANS, MULTI-CATEGORY SPECIALIZATION, PARTY ALLOCATION & DUTY CLAIMS (1 FEATURE PER PANE) -->
					<?php if ( isset( $flat_tabs['technicians'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'technicians' === $first_tab ? 'active' : ''; ?>" id="erpTab_technicians">
							<?php if ( $can_tech_ui ) : ?>
								<div class="ad-white-card ad-erp-card ad-subpane active" id="adTechPaneAdd">
									<h3><?php esc_html_e( 'Add Field Technician (Multi-Category Specialization & Areas)', 'ad-universe-core' ); ?></h3>
									<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_technician')">
										<label class="universe-form-field"><span>Technician Full Name *</span><input type="text" name="full_name" class="clean-input" placeholder="Full Name" required></label>
										<label class="universe-form-field"><span>Mobile Number *</span><input type="tel" name="mobile" class="clean-input" placeholder="10-Digit Mobile" required></label>
										<?php echo self::render_branch_field( $branches, $branch_scope, __( 'Assigned Branch *', 'ad-universe-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<div class="universe-form-field" style="grid-column:1 / -1;">
											<span><?php esc_html_e( 'Product Categories Qualified For (Multi-Select — Matched When Assigning Tickets) *', 'ad-universe-core' ); ?></span>
											<div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:6px;">
												<?php foreach ( $cat_opts as $co ) : ?>
													<label style="display:flex;align-items:center;gap:6px;padding:5px 10px;border:1px solid var(--ad-border);border-radius:999px;font-size:12px;font-weight:700;cursor:pointer;">
														<input type="checkbox" name="categories[]" value="<?php echo esc_attr( $co ); ?>" <?php checked( 'RO Purifier' === $co ); ?>>
														<span><?php echo esc_html( $co ); ?></span>
													</label>
												<?php endforeach; ?>
											</div>
										</div>
										<label class="universe-form-field"><span>Skills Notes</span><input type="text" name="skills" class="clean-input" value="RO, UV, Alkaline"></label>
										<label class="universe-form-field"><span>Allocated Zones / Pincodes</span><input type="text" name="service_areas" class="clean-input" placeholder="e.g. Gotri, Alkapuri"></label>
										<label class="universe-form-field"><span>Allocated Customer / Party IDs</span><input type="text" name="allocated_party_ids" class="clean-input" placeholder="e.g. CUS-101, CUS-104"></label>
										<label class="universe-form-field"><span>Commission %</span><input type="number" step="0.5" name="commission_pct" class="clean-input" value="10"></label>
										<label class="universe-form-field"><span>Monthly Base Salary (₹)</span><input type="number" step="100" name="base_salary" class="clean-input" value="12000"></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Technician', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>
								<div class="ad-white-card ad-erp-card ad-subpane" id="adTechPaneAllocate" hidden>
									<h3><?php esc_html_e( 'Edit Technician Specializations, Zones & Party Allocation', 'ad-universe-core' ); ?></h3>
									<form class="ad-erp-form" id="adTechUpdateForm" onsubmit="return ADERP.submit(event, 'update_technician')">
										<label class="universe-form-field"><span>Select Technician *</span>
											<select name="technician_id" id="adTechEditSelect" class="clean-input" onchange="ADERP.populateEditTech(this.value)" required>
												<option value=""><?php esc_html_e( 'Select Technician...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $techs as $t ) : ?><option value="<?php echo esc_attr( (string) $t['id'] ); ?>"><?php echo esc_html( $t['full_name'] . ' (' . $t['emp_code'] . ')' ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Technician Name *</span><input type="text" name="full_name" class="clean-input" required></label>
										<label class="universe-form-field"><span>Mobile</span><input type="tel" name="mobile" class="clean-input"></label>
										<label class="universe-form-field"><span>Service Zones / Areas *</span><input type="text" name="service_areas" class="clean-input" placeholder="Zones / Pincodes" required></label>
										<div class="universe-form-field" style="grid-column:1 / -1;">
											<span><?php esc_html_e( 'Category Specializations (Multi-Select)', 'ad-universe-core' ); ?></span>
											<div id="adEditTechCatsWrap" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:6px;">
												<?php foreach ( $cat_opts as $co ) : ?>
													<label style="display:flex;align-items:center;gap:6px;padding:5px 10px;border:1px solid var(--ad-border);border-radius:999px;font-size:12px;font-weight:700;cursor:pointer;">
														<input type="checkbox" name="categories[]" value="<?php echo esc_attr( $co ); ?>">
														<span><?php echo esc_html( $co ); ?></span>
													</label>
												<?php endforeach; ?>
											</div>
										</div>
										<label class="universe-form-field"><span>Commission %</span><input type="number" step="0.5" name="commission_pct" class="clean-input" value="10"></label>
										<label class="universe-form-field"><span>Monthly Salary (₹)</span><input type="number" step="100" name="base_salary" class="clean-input" value="12000"></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Update Technician & Categories', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>
								<div class="ad-white-card ad-erp-card ad-subpane" id="adTechPaneFleet" hidden>
									<header class="adu-crm-directory-bar">
										<h3 style="margin:0;"><?php esc_html_e( 'Technician Fleet, Categories & Attendance', 'ad-universe-core' ); ?></h3>
										<div style="display:flex;gap:6px;">
											<button type="button" class="cat-chip active" onclick="ADERP.filterAdminFleet('all', this)">All</button>
											<button type="button" class="cat-chip" onclick="ADERP.filterAdminFleet('online', this)">Online</button>
											<button type="button" class="cat-chip" onclick="ADERP.filterAdminFleet('offline', this)">Offline</button>
										</div>
									</header>
									<div class="ad-table-scroll">
										<table class="ad-erp-table is-compact" id="adAdminFleetTable">
											<thead><tr><th>Code</th><th>Name</th><th>Categories &amp; Zones</th><th>Seat / Duty Status</th><th>Last Map Ping</th><th>Actions</th></tr></thead>
											<tbody>
												<?php foreach ( $techs as $t ) : ?>
													<?php
													$ton   = ! empty( $t['is_online'] );
													$t_act = ! isset( $t['is_active'] ) || ! empty( $t['is_active'] );
													?>
													<tr data-fleet-online="<?php echo $ton ? 'online' : 'offline'; ?>">
														<td><strong><?php echo esc_html( (string) $t['emp_code'] ); ?></strong></td>
														<td><?php echo esc_html( (string) $t['full_name'] ); ?><br><small><?php echo esc_html( (string) $t['mobile'] ); ?></small></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) ( $t['categories'] ?? $t['skills'] ?? 'RO Purifier' ) ); ?></span><br><small><?php echo esc_html( (string) $t['service_areas'] ); ?></small></td>
														<td>
															<span class="ad-dispatch-pill <?php echo $t_act ? 'good' : 'danger'; ?>"><?php echo $t_act ? esc_html__( 'Active Seat', 'ad-universe-core' ) : esc_html__( 'Inactive (Seat Free)', 'ad-universe-core' ); ?></span>
															<span class="ad-status-pill"><?php echo $ton ? 'Online' : 'Offline'; ?></span>
														</td>
														<td>
															<?php if ( ! empty( $t['last_lat'] ) && ! empty( $t['last_lng'] ) ) : ?>
																<a class="cat-chip active" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://maps.google.com/?q=' . $t['last_lat'] . ',' . $t['last_lng'] ); ?>">Map Pin</a>
															<?php else : ?>
																<small>No Ping</small>
															<?php endif; ?>
														</td>
														<td style="display:flex;gap:6px;flex-wrap:wrap;">
															<button type="button" class="cat-chip" onclick="ADERP.openEditTech(<?php echo (int) $t['id']; ?>)"><?php esc_html_e( 'Edit Categories', 'ad-universe-core' ); ?></button>
															<button type="button" class="cat-chip active" onclick="ADERP.call('tech_attendance',{technician_id:<?php echo (int) $t['id']; ?>,mode:'check_in'})"><?php esc_html_e( 'Mark Present', 'ad-universe-core' ); ?></button>
															<button type="button" class="cat-chip" onclick="ADERP.call('toggle_technician_status',{technician_id:<?php echo (int) $t['id']; ?>,is_active:<?php echo $t_act ? 0 : 1; ?>})"><?php echo $t_act ? esc_html__( 'Deactivate Seat', 'ad-universe-core' ) : esc_html__( 'Activate Seat', 'ad-universe-core' ); ?></button>
														</td>
													</tr>
												<?php endforeach; ?>
											</tbody>
										</table>
									</div>
								</div>
							<?php else : ?>
								<?php $is_tech_duty = ! empty( $my_tech['is_online'] ); ?>
								<div class="ad-white-card ad-erp-card">
									<h3><?php esc_html_e( 'Duty Punch & Travel Expense Claims', 'ad-universe-core' ); ?></h3>
									<div class="ad-tech-duty-actions" style="margin-bottom:18px;">
										<button type="button" class="detail-buy-button compact-pill ad-tech-punch-btn" data-duty-active="<?php echo $is_tech_duty ? '1' : '0'; ?>" onclick="ADERP.techStartDuty(this)"><?php echo $is_tech_duty ? esc_html__( 'Punched In · Active', 'ad-universe-core' ) : esc_html__( 'Start Duty / Punch In', 'ad-universe-core' ); ?></button>
										<button type="button" class="detail-buy-button secondary-pill compact-pill ad-tech-punchout-btn" <?php echo $is_tech_duty ? '' : 'hidden'; ?> onclick="ADERP.techEndDuty()"><?php esc_html_e( 'Punch Out', 'ad-universe-core' ); ?></button>
									</div>
									<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'submit_expense_claim')">
										<label class="universe-form-field"><span>Expense Type</span>
											<select name="expense_type" class="clean-input">
												<?php foreach ( $exp_opts as $eo ) : ?><option value="<?php echo esc_attr( $eo ); ?>"><?php echo esc_html( $eo ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Description *</span><input type="text" name="title" class="clean-input" placeholder="Trip / Expense Note" required></label>
										<label class="universe-form-field"><span>Distance (KM)</span><input type="number" step="0.5" name="travel_km" class="clean-input" placeholder="e.g. 14"></label>
										<label class="universe-form-field"><span>Amount (₹) *</span><input type="number" step="1" name="amount" class="clean-input" placeholder="e.g. 120" required></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Submit Expense Claim', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<!-- SERVICES, AMC, PM SCHEDULES & RENTAL BILLING (1 FEATURE PER PANE) -->
					<?php if ( isset( $flat_tabs['services'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'services' === $first_tab ? 'active' : ''; ?>" id="erpTab_services">
							<div class="ad-submode-bar" id="adServicesModeBar" role="tablist">
								<button type="button" class="ad-submode-btn active" data-svc-mode="adSvcPaneCalendar" onclick="ADERP.switchSubPane('services','adSvcPaneCalendar')"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i><span><?php esc_html_e( 'Service Calendar & Bulk Assign', 'ad-universe-core' ); ?></span></button>
								<button type="button" class="ad-submode-btn" data-svc-mode="adSvcPaneAmc" onclick="ADERP.switchSubPane('services','adSvcPaneAmc')"><i class="fa-solid fa-file-contract" aria-hidden="true"></i><span><?php esc_html_e( 'Create AMC Contract', 'ad-universe-core' ); ?></span></button>
								<button type="button" class="ad-submode-btn" data-svc-mode="adSvcPanePm" onclick="ADERP.switchSubPane('services','adSvcPanePm')"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i><span><?php esc_html_e( 'PM Service Schedules', 'ad-universe-core' ); ?></span></button>
								<button type="button" class="ad-submode-btn" data-svc-mode="adSvcPaneInstallments" onclick="ADERP.switchSubPane('services','adSvcPaneInstallments')"><i class="fa-solid fa-coins" aria-hidden="true"></i><span><?php esc_html_e( 'AMC Installments', 'ad-universe-core' ); ?></span></button>
								<button type="button" class="ad-submode-btn" data-svc-mode="adSvcPaneRental" onclick="ADERP.switchSubPane('services','adSvcPaneRental')"><i class="fa-solid fa-industry" aria-hidden="true"></i><span><?php esc_html_e( 'Rental Plant Billing', 'ad-universe-core' ); ?></span></button>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adSvcPaneAmc" hidden>
								<h3><?php esc_html_e( 'Create AMC Contract & Auto-Schedule Preventive Visits', 'ad-universe-core' ); ?></h3>
								<p class="service-sub"><?php esc_html_e( 'Select Customer, Master AMC Plan (with custom features & description), and Product/Appliance. Visit #1 starts on Start Date and future 3-month / 6-month / monthly visits auto-generate into the Service Calendar.', 'ad-universe-core' ); ?></p>
								<form class="ad-erp-form" id="adCreateAmcForm" onsubmit="return ADERP.submit(event, 'create_amc')">
									<label class="universe-form-field"><span>Customer *</span>
										<select name="customer_id" id="adAmcCustomerSelect" class="clean-input" onchange="ADERP.onAmcCustomerChange && ADERP.onAmcCustomerChange(this.value)" required>
											<option value=""><?php esc_html_e( 'Select Customer...', 'ad-universe-core' ); ?></option>
											<?php echo self::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Saved Service Address</span>
										<select name="address_id" id="adAmcAddrSelect" class="clean-input">
											<option value="0"><?php esc_html_e( 'Primary / Default Address', 'ad-universe-core' ); ?></option>
										</select>
									</label>
									<label class="universe-form-field"><span>Customer Registered Appliance</span>
										<select name="appliance_id" id="adAmcApplianceSelect" class="clean-input" onchange="ADERP.onAmcApplianceChange && ADERP.onAmcApplianceChange(this)">
											<option value="0"><?php esc_html_e( 'Select Customer Appliance (Optional)...', 'ad-universe-core' ); ?></option>
										</select>
									</label>
									<label class="universe-form-field"><span>Master AMC Plan *</span>
										<select name="amc_plan_id" id="adAmcPlanSelect" class="clean-input" onchange="ADERP.onAmcPlanChange && ADERP.onAmcPlanChange(this)">
											<option value="0"><?php esc_html_e( 'Select Master AMC Plan...', 'ad-universe-core' ); ?></option>
											<?php foreach ( $amc_plan_opts as $apl ) : ?>
												<option value="<?php echo (int) $apl['id']; ?>" data-name="<?php echo esc_attr( (string) $apl['name'] ); ?>" data-amount="<?php echo esc_attr( (string) $apl['amount'] ); ?>" data-duration="<?php echo esc_attr( (string) $apl['duration_months'] ); ?>" data-freq="<?php echo esc_attr( (string) $apl['frequency'] ); ?>" data-features="<?php echo esc_attr( (string) $apl['features'] ); ?>" data-desc="<?php echo esc_attr( (string) $apl['description'] ); ?>"><?php echo esc_html( $apl['name'] . ' — ₹' . $apl['amount'] . ' (' . $apl['duration_months'] . 'm · ' . $apl['frequency'] . ')' ); ?></option>
											<?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Product Category *</span>
										<select name="category" id="adAmcCatSelect" class="clean-input">
											<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Catalog Product / Model *</span>
										<select name="model_name" id="adAmcProductSelect" class="clean-input">
											<option value=""><?php esc_html_e( 'Select Product / Model...', 'ad-universe-core' ); ?></option>
											<?php foreach ( $inventory as $it ) : ?><option value="<?php echo esc_attr( (string) $it['name'] ); ?>" data-cat="<?php echo esc_attr( (string) ( $it['category'] ?? '' ) ); ?>"><?php echo esc_html( $it['name'] . ( ! empty( $it['brand'] ) ? ' (' . $it['brand'] . ')' : '' ) ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>AMC Plan Name *</span><input type="text" name="plan_name" id="adAmcPlanNameInp" class="clean-input" value="<?php echo esc_attr( (string) ( $amc_plan_opts[0]['name'] ?? 'Gold Complete RO AMC' ) ); ?>" required></label>
									<label class="universe-form-field"><span>Contract Amount (&#8377;) *</span><input type="number" name="amount" id="adAmcAmountInp" class="clean-input" value="<?php echo esc_attr( (string) ( $amc_plan_opts[0]['amount'] ?? 3499 ) ); ?>" required></label>
									<label class="universe-form-field"><span>Contract Duration *</span>
										<select name="duration_months" id="adAmcDurationSel" class="clean-input">
											<option value="6">6 Months</option>
											<option value="12" selected>1 Year (12 Months)</option>
											<option value="24">2 Years (24 Months)</option>
											<option value="36">3 Years (36 Months)</option>
										</select>
									</label>
									<label class="universe-form-field"><span>Service Frequency *</span>
										<select name="frequency" id="adAmcFreqSel" class="clean-input">
											<option value="Quarterly" selected>Quarterly (Every 3 Months · Visit #1 Today)</option>
											<option value="Half Yearly">6-Monthly (Every 6 Months)</option>
											<option value="Monthly">Monthly (Every Month)</option>
											<option value="Yearly">Yearly</option>
										</select>
									</label>
									<label class="universe-form-field"><span>Contract / Visit #1 Start Date</span><input type="date" name="start_date" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" required></label>
									<label class="universe-form-field"><span>Payment Plan</span>
										<select name="payment_plan" class="clean-input"><option value="full">Full Payment</option><option value="installment">Installment Plan</option></select>
									</label>
									<label class="universe-form-field"><span>Installments (#)</span><input type="number" min="2" max="12" name="installments_count" class="clean-input" value="3"></label>
									<label class="universe-form-field" style="grid-column:1 / -1;"><span>AMC Custom Features (Auto-filled from Master Plan)</span><textarea name="plan_features" id="adAmcPlanFeaturesInp" class="clean-input" rows="2" placeholder="4 Quarterly PM Visits, Filters covered..."><?php echo esc_textarea( (string) ( $amc_plan_opts[0]['features'] ?? '' ) ); ?></textarea></label>
									<label class="universe-form-field" style="grid-column:1 / -1;"><span>AMC Plan Description</span><textarea name="plan_description" id="adAmcPlanDescInp" class="clean-input" rows="2" placeholder="Plan terms & coverage summary..."><?php echo esc_textarea( (string) ( $amc_plan_opts[0]['description'] ?? '' ) ); ?></textarea></label>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Activate AMC & Auto-Schedule Visits', 'ad-universe-core' ); ?></button></div>
								</form>

								<?php if ( ! empty( $amcs ) ) : ?>
									<h4 style="margin:20px 0 8px;"><?php esc_html_e( 'Active AMC Contracts & Auto-Scheduled Visits', 'ad-universe-core' ); ?></h4>
									<div class="ad-table-scroll">
										<table class="ad-erp-table is-compact" id="adAmcContractsTable">
											<thead><tr><th>Contract</th><th>Plan &amp; Features</th><th>Product / Category</th><th>Schedule</th><th>Visits</th><th>Period</th></tr></thead>
											<tbody>
												<?php foreach ( array_slice( $amcs, 0, 25 ) as $am_row ) : ?>
													<tr>
														<td><strong><?php echo esc_html( (string) $am_row['contract_no'] ); ?></strong><br><small>&#8377;<?php echo esc_html( (string) $am_row['amount'] ); ?></small></td>
														<td><strong><?php echo esc_html( (string) $am_row['plan_name'] ); ?></strong><?php if ( ! empty( $am_row['plan_features'] ) ) : ?><br><small><?php echo esc_html( (string) $am_row['plan_features'] ); ?></small><?php endif; ?></td>
														<td><?php echo esc_html( (string) ( $am_row['category'] ?? 'RO Purifier' ) ); ?><br><small><?php echo esc_html( (string) ( $am_row['model_name'] ?? '' ) ); ?></small></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) $am_row['frequency'] ); ?></span> (<?php echo (int) $am_row['duration_months']; ?>m)</td>
														<td><?php echo (int) ( $am_row['completed_visits'] ?? 0 ); ?> / <?php echo (int) ( $am_row['total_visits'] ?? 4 ); ?></td>
														<td><small><?php echo esc_html( $am_row['start_date'] . ' → ' . $am_row['end_date'] ); ?></small></td>
													</tr>
												<?php endforeach; ?>
											</tbody>
										</table>
									</div>
								<?php endif; ?>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adSvcPanePm" hidden>
								<h3><?php esc_html_e( 'Preventive Maintenance (PM) Schedules', 'ad-universe-core' ); ?></h3>
								<div class="ad-table-scroll">
									<table class="ad-erp-table">
										<thead><tr><th>PM ID</th><th>Contract</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead>
										<tbody>
											<?php if ( empty( $pms ) ) : ?>
												<tr><td colspan="5"><?php esc_html_e( 'No PM schedules created yet.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $pms as $pm ) : ?>
													<tr>
														<td>#<?php echo esc_html( (string) $pm['id'] ); ?></td>
														<td>AMC #<?php echo esc_html( (string) $pm['contract_id'] ); ?></td>
														<td><?php echo esc_html( (string) $pm['due_date'] ); ?></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) $pm['status'] ); ?></span></td>
														<td>
															<?php if ( 'completed' !== $pm['status'] ) : ?>
																<button type="button" class="cat-chip active" onclick="ADERP.call('complete_pm_visit',{pm_id:<?php echo (int) $pm['id']; ?>})">Complete PM Visit</button>
															<?php else : ?>
																<span>Counted</span>
															<?php endif; ?>
														</td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<?php $insts = $data['installments'] ?? array(); ?>
							<div class="ad-white-card ad-erp-card ad-subpane" id="adSvcPaneInstallments" hidden>
								<h3><?php esc_html_e( 'Due Installments & Receive Balance Amount', 'ad-universe-core' ); ?></h3>
								<div class="ad-table-scroll">
									<table class="ad-erp-table">
										<thead><tr><th>AMC #</th><th>Inst #</th><th>Due Date</th><th>Amount</th><th>Status</th><th>Receive</th></tr></thead>
										<tbody>
											<?php if ( empty( $insts ) ) : ?>
												<tr><td colspan="6"><?php esc_html_e( 'No AMC installment schedules created yet.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $insts as $ins ) : ?>
													<tr>
														<td>#<?php echo esc_html( (string) $ins['contract_id'] ); ?></td>
														<td><?php echo esc_html( (string) $ins['installment_no'] ); ?></td>
														<td><?php echo esc_html( (string) $ins['due_date'] ); ?></td>
														<td>&#8377;<?php echo esc_html( (string) $ins['amount'] ); ?></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) $ins['status'] ); ?></span></td>
														<td>
															<?php if ( 'Paid' !== $ins['status'] ) : ?>
																<button type="button" class="cat-chip active" onclick="ADERP.call('receive_installment_payment',{installment_id:<?php echo (int) $ins['id']; ?>,payment_mode:'UPI'})">Receive UPI</button>
															<?php else : ?>
																<span>Paid</span>
															<?php endif; ?>
														</td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<?php
							$days_in_m = (int) gmdate( 't' );
							$ym_prefix = gmdate( 'Y-m-' );
							$ym_now    = gmdate( 'Y-m' );
							$ss_counts = array();
							$ss_areas  = array( 'Alkapuri' => true, 'Gotri' => true, 'Akota' => true, 'Manjalpur' => true, 'Karelibaug' => true );
							$ss_cats   = array();
							foreach ( $cat_opts as $co_s ) {
								$ss_cats[ $co_s ] = true;
							}
							foreach ( $sched_svcs as $sr ) {
								$d  = (string) ( $sr['scheduled_date'] ?? '' );
								$sa = trim( (string) ( $sr['area_name'] ?? $sr['area'] ?? '' ) );
								$sc = trim( (string) ( $sr['category'] ?? '' ) );
								if ( '' !== $sa ) $ss_areas[ $sa ] = true;
								if ( '' !== $sc ) $ss_cats[ $sc ]  = true;
								if ( str_starts_with( $d, $ym_prefix ) ) {
									$dn = (int) substr( $d, 8, 2 );
									$ss_counts[ $dn ] = ( $ss_counts[ $dn ] ?? 0 ) + 1;
								}
							}
							ksort( $ss_areas );
							ksort( $ss_cats );
							?>
							<div class="ad-white-card ad-erp-card ad-subpane active" id="adSvcPaneCalendar">
								<header class="adu-crm-directory-bar" style="margin-bottom:12px;">
									<div>
										<h3 style="margin:0;"><?php esc_html_e( 'Service Calendar & Bulk Technician / Customer Dispatch', 'ad-universe-core' ); ?></h3>
										<p class="service-sub" style="margin:3px 0 0;"><?php esc_html_e( 'Browse any month to inspect due AMC Services & Warranty Routine Services, click a date to view customers due, filter by Category/Area, Select All, Bulk Allocate Technician, or Send App + Email Reminders.', 'ad-universe-core' ); ?></p>
									</div>
									<div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
										<button type="button" class="cat-chip" id="adSvcCalPrevBtn" onclick="ADERP.shiftServicesCalendarMonth && ADERP.shiftServicesCalendarMonth(-1)">&larr; Prev Month</button>
										<strong id="adSvcCalMonthLabel" data-ym="<?php echo esc_attr( $ym_now ); ?>" style="min-width:130px;text-align:center;font-size:13.5px;"><?php echo esc_html( gmdate( 'F Y' ) ); ?></strong>
										<button type="button" class="cat-chip" id="adSvcCalNextBtn" onclick="ADERP.shiftServicesCalendarMonth && ADERP.shiftServicesCalendarMonth(1)">Next Month &rarr;</button>
										<button type="button" class="cat-chip active" onclick="ADERP.filterScheduledServices('all')"><?php esc_html_e( 'Show All Dates', 'ad-universe-core' ); ?></button>
									</div>
								</header>
								<div class="ad-cal-weekdays" aria-hidden="true"><span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span></div>
								<div class="ad-cal-grid" id="adSvcCalGrid" style="margin-bottom:14px;">
									<?php for ( $d = 1; $d <= $days_in_m; $d++ ) : ?>
										<?php
										$ymd_d = $ym_prefix . str_pad( (string) $d, 2, '0', STR_PAD_LEFT );
										$scnt  = $ss_counts[ $d ] ?? 0;
										?>
										<button type="button" class="ad-cal-cell <?php echo $scnt > 0 ? 'has-items' : ''; ?>" data-cal-date="<?php echo esc_attr( $ymd_d ); ?>" onclick="ADERP.filterScheduledServices('<?php echo esc_js( $ymd_d ); ?>', this)">
											<strong><?php echo (int) $d; ?></strong>
											<?php if ( $scnt > 0 ) : ?><span class="ad-cal-badge pm"><?php echo (int) $scnt; ?> Due</span><?php endif; ?>
										</button>
									<?php endfor; ?>
								</div>
								<div id="adSvcSelectedDateBanner" class="ad-subbox" style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;" hidden>
									<span id="adSvcSelectedDateText"></span>
									<button type="button" class="cat-chip" onclick="ADERP.filterScheduledServices('all')">Clear Date Filter</button>
								</div>

								<!-- Multi-Filter + Bulk Allocate & Customer Notify Toolbar -->
								<div class="ad-subbox" style="margin-bottom:12px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
									<select id="adSvcTypeFilter" class="clean-input compact-sel" onchange="ADERP.applyServicesFilters()">
										<option value=""><?php esc_html_e( 'All Service Plans (AMC + Warranty)', 'ad-universe-core' ); ?></option>
										<option value="amc"><?php esc_html_e( 'AMC Service Only', 'ad-universe-core' ); ?></option>
										<option value="warranty"><?php esc_html_e( 'Warranty Routine Service Only', 'ad-universe-core' ); ?></option>
									</select>
									<select id="adSvcCatFilter" class="clean-input compact-sel" onchange="ADERP.applyServicesFilters()">
										<option value=""><?php esc_html_e( 'All Appliance Categories', 'ad-universe-core' ); ?></option>
										<?php foreach ( array_keys( $ss_cats ) as $sc ) : ?><option value="<?php echo esc_attr( strtolower( $sc ) ); ?>"><?php echo esc_html( $sc ); ?></option><?php endforeach; ?>
									</select>
									<select id="adSvcAreaFilter" class="clean-input compact-sel" onchange="ADERP.applyServicesFilters()">
										<option value=""><?php esc_html_e( 'All Areas', 'ad-universe-core' ); ?></option>
										<?php foreach ( array_keys( $ss_areas ) as $sa ) : ?><option value="<?php echo esc_attr( strtolower( $sa ) ); ?>"><?php echo esc_html( $sa ); ?></option><?php endforeach; ?>
									</select>
									<input type="date" id="adSvcDateFilter" class="clean-input compact-sel" onchange="ADERP.applyServicesFilters()">
								</div>

								<div class="ad-subbox" style="margin-bottom:14px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;">
									<label style="display:flex;align-items:center;gap:6px;font-weight:700;cursor:pointer;">
										<input type="checkbox" id="adSvcSelectAllChk" onchange="ADERP.toggleAllScheduledServices(this.checked)"> <?php esc_html_e( 'Select All Visible', 'ad-universe-core' ); ?>
									</label>
									<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
										<select id="adSvcBulkTechSel" class="clean-input compact-sel" style="min-width:190px;">
											<option value="0"><?php esc_html_e( 'Select Technician to Bulk Allocate...', 'ad-universe-core' ); ?></option>
											<?php foreach ( $techs as $t ) : ?>
												<option value="<?php echo (int) $t['id']; ?>"><?php echo esc_html( $t['full_name'] . ' (' . ( $t['categories'] ?? 'RO' ) . ')' ); ?></option>
											<?php endforeach; ?>
										</select>
										<button type="button" class="ad-erp-action is-primary" id="adSvcBulkAllocBtn" onclick="ADERP.bulkAllocateScheduledServices()"><?php esc_html_e( 'Bulk Allocate Technician', 'ad-universe-core' ); ?></button>
										<select id="adSvcNotifyChannel" class="clean-input compact-sel">
											<option value="app_email" selected>Mobile App + Email</option>
											<option value="all">App + Email + WhatsApp</option>
											<option value="email">Email + Mobile App</option>
											<option value="whatsapp">WhatsApp + Mobile App</option>
											<option value="sms">SMS + Mobile App</option>
										</select>
										<button type="button" class="ad-erp-action" id="adSvcNotifyBtn" onclick="ADERP.notifySelectedScheduledServices()"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <span><?php esc_html_e( 'Send Notification to Customer', 'ad-universe-core' ); ?></span></button>
									</div>
								</div>

								<div class="ad-table-scroll">
									<table class="ad-erp-table is-compact" id="adScheduledServicesTable">
										<thead><tr><th></th><th>Date &amp; Visit</th><th>Service Badge</th><th>Customer, Email &amp; Mobile</th><th>Area</th><th>Category &amp; Product</th><th>Status / Tech</th></tr></thead>
										<tbody>
											<?php if ( empty( $sched_svcs ) ) : ?>
												<tr><td colspan="7"><?php esc_html_e( 'Create an AMC contract or Sales Invoice with Warranty to auto-schedule visits here.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $sched_svcs as $sr ) : ?>
													<?php
													$stype  = (string) ( $sr['source_type'] ?? 'amc' );
													$sbadge = 'warranty' === $stype ? 'Warranty Routine Service' : 'AMC Service';
													$sa_val = trim( (string) ( $sr['area_name'] ?? $sr['area'] ?? '' ) );
													?>
													<tr data-ss-id="<?php echo (int) $sr['id']; ?>" data-ss-type="<?php echo esc_attr( $stype ); ?>" data-ss-cat="<?php echo esc_attr( strtolower( (string) ( $sr['category'] ?? '' ) ) ); ?>" data-ss-area="<?php echo esc_attr( strtolower( $sa_val ) ); ?>" data-ss-date="<?php echo esc_attr( (string) $sr['scheduled_date'] ); ?>">
														<td><input type="checkbox" class="ad-ss-chk" value="<?php echo (int) $sr['id']; ?>"></td>
														<td><strong><?php echo esc_html( (string) $sr['scheduled_date'] ); ?></strong><br><small>Visit #<?php echo (int) $sr['visit_number']; ?> / <?php echo (int) $sr['total_visits']; ?></small></td>
														<td><span class="ad-svc-badge <?php echo 'warranty' === $stype ? 'is-warranty' : 'is-amc'; ?>"><?php echo esc_html( $sbadge ); ?></span><br><small><?php echo esc_html( (string) ( $sr['source_ref'] ?? '' ) ); ?></small></td>
														<td><strong><?php echo esc_html( (string) ( $sr['customer_name'] ?? 'Customer' ) ); ?></strong><br><small><?php echo esc_html( trim( (string) ( $sr['customer_mobile'] ?? '' ) . ( ! empty( $sr['customer_email'] ) ? ' · ' . $sr['customer_email'] : '' ) ) ); ?></small></td>
														<td><?php echo esc_html( $sa_val ?: '—' ); ?></td>
														<td><?php echo esc_html( (string) ( $sr['category'] ?? '' ) ); ?><br><small><?php echo esc_html( (string) ( $sr['model_name'] ?? '' ) ); ?></small></td>
														<td class="ad-ss-status-cell">
															<span class="ad-status-pill"><?php echo esc_html( (string) $sr['status'] ); ?></span>
															<?php if ( ! empty( $sr['technician_name'] ) ) : ?><br><small class="ad-ss-tech-lbl">Tech: <?php echo esc_html( (string) $sr['technician_name'] ); ?></small><?php endif; ?>
															<?php if ( ! empty( $sr['notified_at'] ) ) : ?><br><small class="ad-ss-notif-lbl">App/Email Notified</small><?php endif; ?>
														</td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adSvcPaneRental" hidden>
								<h3><?php esc_html_e( 'Rental Machine Attendance -> Periodic Invoice', 'ad-universe-core' ); ?></h3>
								<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'create_rental_allocation')">
									<label class="universe-form-field"><span>Customer *</span>
										<select name="customer_id" class="clean-input" required>
											<option value=""><?php esc_html_e( 'Select Customer...', 'ad-universe-core' ); ?></option>
											<?php echo self::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Site / Factory Name *</span><input type="text" name="site_name" class="clean-input" placeholder="Site location" required></label>
									<label class="universe-form-field"><span>Rented Equipment *</span><input type="text" name="item_name" class="clean-input" value="Commercial 50 LPH RO Plant" required></label>
									<label class="universe-form-field"><span>Daily Rent Rate (₹) *</span><input type="number" step="10" name="daily_rate" class="clean-input" value="150" required></label>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Allocate Rental Plant', 'ad-universe-core' ); ?></button></div>
								</form>
								<?php if ( ! empty( $rentals ) ) : ?>
									<div style="margin-top:14px;display:grid;gap:8px;">
										<?php foreach ( $rentals as $rn ) : ?>
											<div class="ad-subbox" style="display:flex;justify-content:space-between;align-items:center;font-size:13px;">
												<span><strong><?php echo esc_html( (string) $rn['item_name'] ); ?></strong> (<?php echo esc_html( $rn['days_billed'] . 'd @ ₹' . $rn['daily_rate'] ); ?>)</span>
												<button type="button" class="cat-chip active" onclick="ADERP.call('mark_rental_bill',{rental_id:<?php echo (int) $rn['id']; ?>,days:30})">Bill 30 Days</button>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>
						</section>
					<?php endif; ?>

					<!-- INVENTORY, STOCK (ACTIVE TOP / INACTIVE BOTTOM), BOM & APPROVALS (1 FEATURE PER PANE) -->
					<?php if ( isset( $flat_tabs['inventory'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'inventory' === $first_tab ? 'active' : ''; ?>" id="erpTab_inventory">
							<?php if ( $can_inv_add ) : ?>
								<div class="ad-white-card ad-erp-card ad-subpane active" id="adInvPaneAddSku">
									<h3><?php esc_html_e( 'Add Inventory SKU / Product Item (Brand, Category & Default Warranty)', 'ad-universe-core' ); ?></h3>
									<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_inventory')">
										<label class="universe-form-field"><span>SKU / Part Code *</span><input type="text" name="part_code" class="clean-input" placeholder="e.g. RO-MEM-80" required></label>
										<label class="universe-form-field"><span>Item / Part Name *</span><input type="text" name="name" class="clean-input" placeholder="Item Name" required></label>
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
										<label class="universe-form-field"><span>Default Warranty Period</span>
											<select name="default_warranty_months" class="clean-input">
												<option value="0">No Warranty</option>
												<option value="6">6 Months Warranty</option>
												<option value="12" selected>1 Year (12 Months)</option>
												<option value="24">2 Years (24 Months)</option>
												<option value="36">3 Years (36 Months)</option>
											</select>
										</label>
										<label class="universe-form-field"><span>Default Warranty Interval</span>
											<select name="default_warranty_frequency" class="clean-input">
												<option value="Quarterly" selected>Quarterly (Every 3 Months)</option>
												<option value="Half Yearly">6-Monthly (Every 6 Months)</option>
												<option value="Monthly">Monthly</option>
												<option value="">None</option>
											</select>
										</label>
										<label class="universe-form-field"><span>Item Center / Warehouse</span><input type="text" name="item_center" class="clean-input" value="Main Store"></label>
										<?php echo self::render_branch_field( $branches, $branch_scope, __( 'Stock Branch / Store *', 'ad-universe-core' ), 'adInvAddBranchSel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<label class="universe-form-field"><span>Wholesale Cost (₹) *</span><input type="number" step="0.01" name="cost_price" class="clean-input" placeholder="Cost Price" required></label>
										<label class="universe-form-field"><span>Wholesale Sale Price (₹)</span><input type="number" step="0.01" name="wholesale_price" class="clean-input" placeholder="Wholesale Price"></label>
										<label class="universe-form-field"><span>Retail MRP (₹) *</span><input type="number" step="0.01" name="selling_price" class="clean-input" placeholder="Retail MRP" required></label>
										<label class="universe-form-field"><span>Opening Stock Qty *</span><input type="number" step="0.01" name="stock_qty" class="clean-input" placeholder="Opening Qty" required></label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span>Product / Warranty Description</span><textarea name="description" class="clean-input" rows="2" placeholder="Optional product & warranty description..."></textarea></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save SKU', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>

								<div class="ad-white-card ad-erp-card ad-subpane" id="adInvPaneBom" hidden>
									<h3><?php esc_html_e( 'BOM Production Voucher & Assembly', 'ad-universe-core' ); ?></h3>
									<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'create_bom_voucher')">
										<label class="universe-form-field"><span>Voucher Mode</span><select name="voucher_mode" class="clean-input"><option value="assemble">Assemble BOM</option><option value="disassemble">Disassemble BOM</option></select></label>
										<label class="universe-form-field"><span>Finished Item *</span>
											<select name="finished_item_id" class="clean-input" required>
												<option value=""><?php esc_html_e( 'Select Finished Item...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $inventory as $it ) : ?><option value="<?php echo esc_attr( (string) $it['id'] ); ?>"><?php echo esc_html( $it['name'] ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Raw Material SKU *</span>
											<select name="raw_item_id" class="clean-input" required>
												<option value=""><?php esc_html_e( 'Select Raw Component...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $inventory as $it ) : ?><option value="<?php echo esc_attr( (string) $it['id'] ); ?>"><?php echo esc_html( $it['name'] ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Finished Qty</span><input type="number" step="1" name="finished_qty" class="clean-input" value="1"></label>
										<label class="universe-form-field"><span>Raw Consumed Qty</span><input type="number" step="1" name="raw_qty" class="clean-input" value="1"></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Post BOM Voucher', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>
							<?php endif; ?>

							<div class="ad-white-card ad-erp-card ad-subpane <?php echo ! $can_inv_add ? 'active' : ''; ?>" id="adInvPaneStock" <?php echo $can_inv_add ? 'hidden' : ''; ?>>
								<h3><?php esc_html_e( 'Stock Master & Barcodes (Active Products Top, Deactivated Bottom)', 'ad-universe-core' ); ?></h3>
								<div class="ad-table-scroll">
									<table class="ad-erp-table" id="adStockMasterTable">
										<thead><tr><th>SKU</th><th>Name</th><th>Branch</th><th>Center</th><th>MRP</th><?php if ( in_array( $portal_role, array( 'admin', 'platform' ), true ) ) echo '<th>Cost</th>'; ?><th>Qty</th><th>Status</th><th>Actions</th></tr></thead>
										<tbody>
											<?php foreach ( $inventory as $it ) : ?>
												<?php
												$inv_act = ! isset( $it['is_active'] ) || ! empty( $it['is_active'] );
												$inv_bid = (int) ( $it['branch_id'] ?? 0 );
												$inv_br  = $branch_by_id[ $inv_bid ] ?? $branch_by_id[ (int) ( $branch_scope['hq_branch_id'] ?? 0 ) ] ?? null;
												$inv_bc  = $inv_br ? (string) ( $inv_br['branch_code'] ?? 'MAIN' ) : 'MAIN';
												?>
												<tr data-inv-id="<?php echo (int) $it['id']; ?>" data-active="<?php echo $inv_act ? '1' : '0'; ?>" class="<?php echo $inv_act ? '' : 'is-deactivated-row'; ?>">
													<td><strong><?php echo esc_html( (string) $it['part_code'] ); ?></strong></td>
													<td><?php echo esc_html( (string) $it['name'] ); ?></td>
													<td><span class="ad-status-pill"><?php echo esc_html( $inv_bc ); ?></span></td>
													<td><?php echo esc_html( (string) ( $it['item_center'] ?? 'Main Store' ) ); ?></td>
													<td>&#8377;<?php echo esc_html( number_format( (float) $it['selling_price'], 2 ) ); ?></td>
													<?php if ( in_array( $portal_role, array( 'admin', 'platform' ), true ) ) : ?>
														<td>&#8377;<?php echo esc_html( number_format( (float) ( $it['cost_price'] ?? 0 ), 2 ) ); ?></td>
													<?php endif; ?>
													<td><?php echo esc_html( (string) $it['stock_qty'] ); ?></td>
													<td class="ad-inv-status-cell"><span class="ad-status-pill"><?php echo $inv_act ? 'Active' : 'Deactivated'; ?></span></td>
													<td style="display:flex;gap:6px;flex-wrap:wrap;">
														<button type="button" class="cat-chip active" onclick="ADERP.printBarcodes('<?php echo esc_js( (string) $it['part_code'] ); ?>','<?php echo esc_js( (string) $it['name'] ); ?>','<?php echo esc_js( (string) $it['selling_price'] ); ?>',6)">Barcode</button>
														<?php if ( $can_inv_edit ) : ?>
															<button type="button" class="cat-chip ad-inv-toggle-btn" onclick="ADERP.toggleInventoryStatus(<?php echo (int) $it['id']; ?>, this)"><?php echo $inv_act ? esc_html__( 'Deactivate', 'ad-universe-core' ) : esc_html__( 'Activate', 'ad-universe-core' ); ?></button>
														<?php endif; ?>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							</div>

							<?php $emp_stock = $data['employee_stock'] ?? array(); ?>
							<?php if ( in_array( $portal_role, array( 'admin', 'billing', 'crm', 'platform' ), true ) ) : ?>
								<div class="ad-white-card ad-erp-card ad-subpane" id="adInvPaneEmpIssue" hidden>
									<h3><?php esc_html_e( 'Issue / Return Stock to Technician Employee', 'ad-universe-core' ); ?></h3>
									<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'employee_stock_tx')">
										<label class="universe-form-field"><span>Transaction *</span><select name="direction" class="clean-input"><option value="issue">Issue Stock to Employee</option><option value="return">Return Stock from Employee</option></select></label>
										<label class="universe-form-field"><span>Employee / Technician *</span>
											<select name="technician_id" class="clean-input" required>
												<option value=""><?php esc_html_e( 'Select Technician...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $techs as $t ) : ?><option value="<?php echo esc_attr( (string) $t['id'] ); ?>"><?php echo esc_html( $t['full_name'] ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Spare Part / Item *</span>
											<select name="item_id" class="clean-input" required>
												<option value=""><?php esc_html_e( 'Select Spare Item...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $inventory as $it ) : ?><option value="<?php echo esc_attr( (string) $it['id'] ); ?>"><?php echo esc_html( $it['name'] . ' (Avail: ' . $it['stock_qty'] . ')' ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Challan No</span><input type="text" name="challan_no" class="clean-input" placeholder="Auto if blank"></label>
										<label class="universe-form-field"><span>Quantity *</span><input type="number" min="1" step="1" name="qty" class="clean-input" value="1" required></label>
										<label class="universe-form-field"><span>Remark</span><input type="text" name="notes" class="clean-input" placeholder="Challan / job note"></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Employee Stock Entry', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>
								<div class="ad-white-card ad-erp-card ad-subpane" id="adInvPaneEmpList" hidden>
									<h3><?php esc_html_e( 'Employee Stock Issue / Return Challans', 'ad-universe-core' ); ?></h3>
									<div class="ad-table-scroll">
										<table class="ad-erp-table">
											<thead><tr><th>Challan</th><th>Type</th><th>Tech #</th><th>Item #</th><th>Qty</th><th>Date</th></tr></thead>
											<tbody>
												<?php if ( empty( $emp_stock ) ) : ?>
													<tr><td colspan="6"><?php esc_html_e( 'No employee stock challans yet.', 'ad-universe-core' ); ?></td></tr>
												<?php else : ?>
													<?php foreach ( $emp_stock as $es ) : ?>
														<tr>
															<td><strong><?php echo esc_html( (string) $es['challan_no'] ); ?></strong></td>
															<td><span class="ad-status-pill"><?php echo esc_html( strtoupper( (string) $es['direction'] ) ); ?></span></td>
															<td>#<?php echo esc_html( (string) $es['technician_id'] ); ?></td>
															<td>#<?php echo esc_html( (string) $es['item_id'] ); ?></td>
															<td><?php echo esc_html( (string) $es['qty'] ); ?></td>
															<td><?php echo esc_html( (string) $es['issue_date'] ); ?></td>
														</tr>
													<?php endforeach; ?>
												<?php endif; ?>
											</tbody>
										</table>
									</div>
								</div>
							<?php endif; ?>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adInvPaneTransfer" hidden>
								<h3><?php esc_html_e( 'Inter-Branch Stock Transfer (Main HQ ⇄ Sub-Branches)', 'ad-universe-core' ); ?></h3>
								<p class="service-sub"><?php esc_html_e( 'Dispatch spare parts or appliances between branches (auto-deducts from Source Branch as In-Transit, then destination Branch or HQ Admin accepts receipt to add into Destination Branch stock).', 'ad-universe-core' ); ?></p>
								<?php if ( $can_inv_edit && count( $branches ) >= 2 ) : ?>
									<?php
									$trf_def_from = (int) ( $branch_scope['can_switch'] ? ( $branch_scope['hq_branch_id'] ?: ( $branches[0]['id'] ?? 0 ) ) : ( $branch_scope['branch_id'] ?? 0 ) );
									$trf_def_to   = 0;
									foreach ( $branches as $br_t ) {
										if ( (int) ( $br_t['id'] ?? 0 ) !== $trf_def_from ) {
											$trf_def_to = (int) $br_t['id'];
											break;
										}
									}
									?>
									<form class="ad-erp-form" id="adStockTransferForm" onsubmit="return ADERP.submit(event, 'create_stock_transfer')">
										<div data-ad-form-msg class="ad-booking-feedback" role="status" style="display:none;grid-column:1 / -1;"></div>
										<label class="universe-form-field"><span><?php esc_html_e( 'Source Branch *', 'ad-universe-core' ); ?></span>
											<select name="from_branch_id" id="adTransferFromBranch" class="clean-input" onchange="ADERP.filterTransferItemsByBranch && ADERP.filterTransferItemsByBranch(this.value)" required <?php echo empty( $branch_scope['can_switch'] ) ? 'data-locked="1"' : ''; ?>>
												<?php foreach ( $branches as $br_f ) : ?>
													<?php
													$fbid = (int) ( $br_f['id'] ?? 0 );
													if ( empty( $branch_scope['can_switch'] ) && $fbid !== $trf_def_from ) {
														continue;
													}
													?>
													<option value="<?php echo $fbid; ?>" <?php selected( $fbid, $trf_def_from ); ?>><?php echo esc_html( (string) $br_f['branch_code'] . ' · ' . (string) $br_f['branch_name'] ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span><?php esc_html_e( 'Destination Branch *', 'ad-universe-core' ); ?></span>
											<select name="to_branch_id" id="adTransferToBranch" class="clean-input" required>
												<?php foreach ( $branches as $br_to ) : ?>
													<option value="<?php echo (int) $br_to['id']; ?>" <?php selected( (int) $br_to['id'], $trf_def_to ); ?>><?php echo esc_html( (string) $br_to['branch_code'] . ' · ' . (string) $br_to['branch_name'] ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span><?php esc_html_e( 'Source SKU / Product *', 'ad-universe-core' ); ?></span>
											<select name="source_item_id" id="adTransferItemSelect" class="clean-input" required>
												<option value=""><?php esc_html_e( 'Select Source Branch SKU...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $inventory as $it ) : ?>
													<?php
													$it_bid = (int) ( $it['branch_id'] ?? 0 );
													$it_bc  = $branch_by_id[ $it_bid ]['branch_code'] ?? ( $branch_by_id[ (int) ( $branch_scope['hq_branch_id'] ?? 0 ) ]['branch_code'] ?? 'MAIN' );
													?>
													<option value="<?php echo (int) $it['id']; ?>" data-branch-id="<?php echo $it_bid ?: $trf_def_from; ?>" data-stock="<?php echo esc_attr( (string) $it['stock_qty'] ); ?>">
														<?php echo esc_html( '[' . $it_bc . '] ' . $it['part_code'] . ' · ' . $it['name'] . ' (Avail: ' . $it['stock_qty'] . ')' ); ?>
													</option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span><?php esc_html_e( 'Transfer Qty *', 'ad-universe-core' ); ?></span><input type="number" step="0.01" min="0.01" name="qty" class="clean-input" value="1" required></label>
										<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Transfer Note / Challan Remark', 'ad-universe-core' ); ?></span><input type="text" name="notes" class="clean-input" placeholder="e.g. Monthly branch stock replenishment"></label>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Dispatch Stock Transfer (In-Transit)', 'ad-universe-core' ); ?></button></div>
									</form>
								<?php else : ?>
									<p class="ad-subbox"><?php esc_html_e( 'Create at least one Sub-Branch under Store & Admin → Branches & HQ Hierarchy to dispatch inter-branch stock transfers.', 'ad-universe-core' ); ?></p>
								<?php endif; ?>

								<hr class="universe-section-divider" style="margin:20px 0;">
								<h4><?php esc_html_e( 'Inter-Branch Stock Transfer Challans & Receiving Queue', 'ad-universe-core' ); ?></h4>
								<div class="ad-table-scroll">
									<table class="ad-erp-table is-compact" id="adStockTransferTable">
										<thead><tr><th>Transfer #</th><th>Route (From → To)</th><th>SKU &amp; Item</th><th>Qty</th><th>Status</th><th>Timestamps</th><th>Actions</th></tr></thead>
										<tbody>
											<?php if ( empty( $stock_transfers ) ) : ?>
												<tr><td colspan="7"><?php esc_html_e( 'No inter-branch stock transfers dispatched yet.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $stock_transfers as $trf ) : ?>
													<?php
													$tf_id    = (int) ( $trf['id'] ?? 0 );
													$tf_from  = (int) ( $trf['from_branch_id'] ?? 0 );
													$tf_to    = (int) ( $trf['to_branch_id'] ?? 0 );
													$tf_stat  = (string) ( $trf['status'] ?? 'In-Transit' );
													$from_bc  = $branch_by_id[ $tf_from ]['branch_code'] ?? ( 'BR-' . $tf_from );
													$to_bc    = $branch_by_id[ $tf_to ]['branch_code'] ?? ( 'BR-' . $tf_to );
													$my_cur_b = (int) ( $branch_scope['branch_id'] ?? 0 );
													$can_recv = $can_inv_edit && 'In-Transit' === $tf_stat && ( ! empty( $branch_scope['can_switch'] ) || $my_cur_b === $tf_to );
													$can_canc = $can_inv_edit && 'In-Transit' === $tf_stat && ( ! empty( $branch_scope['can_switch'] ) || $my_cur_b === $tf_from );
													$st_cls   = 'Received' === $tf_stat ? 'good' : ( 'Cancelled' === $tf_stat ? 'danger' : '' );
													?>
													<tr data-transfer-id="<?php echo $tf_id; ?>">
														<td><strong><?php echo esc_html( (string) ( $trf['transfer_no'] ?? '' ) ); ?></strong><?php if ( ! empty( $trf['notes'] ) ) : ?><br><small><?php echo esc_html( (string) $trf['notes'] ); ?></small><?php endif; ?></td>
														<td><span class="ad-status-pill"><?php echo esc_html( $from_bc . ' → ' . $to_bc ); ?></span></td>
														<td><strong><?php echo esc_html( (string) ( $trf['part_code'] ?? '' ) ); ?></strong><br><small><?php echo esc_html( (string) ( $trf['item_name'] ?? '' ) ); ?></small></td>
														<td><strong><?php echo esc_html( (string) ( $trf['qty'] ?? '0' ) ); ?></strong></td>
														<td><span class="ad-dispatch-pill <?php echo esc_attr( $st_cls ); ?>"><?php echo esc_html( $tf_stat ); ?></span></td>
														<td><small>Sent: <?php echo esc_html( (string) ( $trf['dispatched_at'] ?? '' ) ); ?><?php if ( ! empty( $trf['received_at'] ) ) : ?><br>Done: <?php echo esc_html( (string) $trf['received_at'] ); ?><?php endif; ?></small></td>
														<td style="display:flex;gap:6px;flex-wrap:wrap;">
															<?php if ( $can_recv ) : ?>
																<button type="button" class="cat-chip active" onclick="ADERP.call('receive_stock_transfer',{transfer_id:<?php echo $tf_id; ?>})"><?php esc_html_e( 'Accept / Receive', 'ad-universe-core' ); ?></button>
															<?php endif; ?>
															<?php if ( $can_canc ) : ?>
																<button type="button" class="cat-chip" onclick="ADERP.call('cancel_stock_transfer',{transfer_id:<?php echo $tf_id; ?>})"><?php esc_html_e( 'Cancel', 'ad-universe-core' ); ?></button>
															<?php endif; ?>
															<?php if ( ! $can_recv && ! $can_canc ) : ?>
																<small><?php echo esc_html( $tf_stat ); ?></small>
															<?php endif; ?>
														</td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adInvPaneLedger" hidden>
								<h3><?php esc_html_e( 'Immutable Stock Movement Audit Ledger', 'ad-universe-core' ); ?></h3>
								<p class="service-sub"><?php esc_html_e( 'Append-only ledger tracking every opening balance, purchase, inter-branch dispatch/receipt, employee issue, and technician part usage.', 'ad-universe-core' ); ?></p>
								<div class="ad-table-scroll">
									<table class="ad-erp-table is-compact" id="adStockLedgerTable">
										<thead><tr><th>Date</th><th>Branch / Route</th><th>SKU / Item #</th><th>Movement</th><th>Before</th><th>Delta</th><th>After</th><th>Reference / Notes</th></tr></thead>
										<tbody>
											<?php if ( empty( $stock_movements ) ) : ?>
												<tr><td colspan="8"><?php esc_html_e( 'No stock movements recorded yet.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $stock_movements as $mv ) : ?>
													<?php
													$m_bid   = (int) ( $mv['branch_id'] ?? 0 );
													$m_bc    = $branch_by_id[ $m_bid ]['branch_code'] ?? ( $branch_by_id[ (int) ( $branch_scope['hq_branch_id'] ?? 0 ) ]['branch_code'] ?? 'MAIN' );
													$m_from  = (int) ( $mv['from_branch_id'] ?? 0 );
													$m_to    = (int) ( $mv['to_branch_id'] ?? 0 );
													$m_route = ( $m_from > 0 && $m_to > 0 )
														? ( ( $branch_by_id[ $m_from ]['branch_code'] ?? 'BR-' . $m_from ) . ' → ' . ( $branch_by_id[ $m_to ]['branch_code'] ?? 'BR-' . $m_to ) )
														: '';
													$m_delta = (float) ( $mv['delta_qty'] ?? 0 );
													?>
													<tr>
														<td><small><?php echo esc_html( (string) ( $mv['created_at'] ?? '' ) ); ?></small></td>
														<td><span class="ad-status-pill"><?php echo esc_html( $m_bc ); ?></span><?php if ( '' !== $m_route ) : ?><br><small><?php echo esc_html( $m_route ); ?></small><?php endif; ?></td>
														<td><strong><?php echo esc_html( (string) ( $mv['sku_code'] ?: ( '#' . (int) ( $mv['item_id'] ?? 0 ) ) ) ); ?></strong></td>
														<td><span class="ad-status-pill"><?php echo esc_html( strtoupper( str_replace( '_', ' ', (string) ( $mv['movement_type'] ?? '' ) ) ) ); ?></span></td>
														<td><?php echo esc_html( (string) ( $mv['before_qty'] ?? '0' ) ); ?></td>
														<td><strong style="color:<?php echo $m_delta >= 0 ? '#16a34a' : '#dc2626'; ?>;"><?php echo esc_html( ( $m_delta >= 0 ? '+' : '' ) . $m_delta ); ?></strong></td>
														<td><strong><?php echo esc_html( (string) ( $mv['after_qty'] ?? '0' ) ); ?></strong></td>
														<td><small><?php echo esc_html( (string) ( $mv['notes'] ?? $mv['reference_type'] ?? '' ) ); ?></small></td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adInvPaneApprovals" hidden>
								<h3><?php esc_html_e( 'Technician Part Approval Queue (Stock Deducts from Tech Stock on Office Approval)', 'ad-universe-core' ); ?></h3>
								<?php
								$inv_lbl_map  = array();
								$comp_lbl_map = array();
								$tech_lbl_map = array();
								foreach ( $inventory as $ivm ) {
									$inv_lbl_map[ (int) ( $ivm['id'] ?? 0 ) ] = (string) ( $ivm['name'] ?? '' );
								}
								foreach ( $complaints as $cpm ) {
									$comp_lbl_map[ (int) ( $cpm['id'] ?? 0 ) ] = self::format_short_ticket( (string) ( $cpm['ticket_no'] ?? '' ) );
								}
								foreach ( $techs as $tm ) {
									$tech_lbl_map[ (int) ( $tm['id'] ?? 0 ) ] = (string) ( $tm['full_name'] ?? '' );
								}
								?>
								<div class="ad-table-scroll">
									<table class="ad-erp-table">
										<thead><tr><th>ID</th><th>Ticket</th><th>Part &amp; Technician</th><th>Qty</th><th>Rate</th><th>Status</th><th>Decision / Generate Bill</th></tr></thead>
										<tbody>
											<?php if ( empty( $part_subs ) ) : ?>
												<tr><td colspan="7"><?php esc_html_e( 'No pending technician part requests.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $part_subs as $ps ) : ?>
													<?php
													$ps_iname = $inv_lbl_map[ (int) ( $ps['item_id'] ?? 0 ) ] ?? ( 'Part #' . (int) ( $ps['item_id'] ?? 0 ) );
													$ps_tkt   = $comp_lbl_map[ (int) ( $ps['complaint_id'] ?? 0 ) ] ?? ( '#' . (int) ( $ps['complaint_id'] ?? 0 ) );
													$ps_tech  = $tech_lbl_map[ (int) ( $ps['technician_id'] ?? 0 ) ] ?? ( 'Tech #' . (int) ( $ps['technician_id'] ?? 0 ) );
													?>
													<tr>
														<td>#<?php echo esc_html( (string) $ps['id'] ); ?></td>
														<td><button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $ps['complaint_id']; ?>)"><strong><?php echo esc_html( $ps_tkt ); ?></strong></button></td>
														<td><strong><?php echo esc_html( $ps_iname ); ?></strong><br><small><?php echo esc_html( $ps_tech ); ?></small></td>
														<td><?php echo esc_html( (string) $ps['qty'] ); ?></td>
														<td>&#8377;<?php echo esc_html( (string) $ps['unit_price'] ); ?></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) $ps['status'] ); ?></span></td>
														<td>
															<?php if ( 'Pending' === $ps['status'] && $can_inv_edit ) : ?>
																<button type="button" class="cat-chip active" onclick="ADERP.call('decide_part',{submission_id:<?php echo (int) $ps['id']; ?>,decision:'approve'})"><?php esc_html_e( 'Approve', 'ad-universe-core' ); ?></button>
																<button type="button" class="cat-chip" onclick="ADERP.call('decide_part',{submission_id:<?php echo (int) $ps['id']; ?>,decision:'reject'})"><?php esc_html_e( 'Reject', 'ad-universe-core' ); ?></button>
															<?php elseif ( 'Approved' === $ps['status'] && $can_inv_edit ) : ?>
																<button type="button" class="cat-chip active" onclick="ADERP.call('generate_bill_from_complaint',{complaint_id:<?php echo (int) $ps['complaint_id']; ?>,is_gst:1})"><?php esc_html_e( 'Generate Customer Bill', 'ad-universe-core' ); ?></button>
															<?php else : ?>
																<span><?php echo esc_html( (string) $ps['status'] ); ?></span>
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

					<!-- VYAPAR-STYLE MANUFACTURING & CUSTOM MACHINE BOM WORKFLOW -->
					<?php if ( isset( $flat_tabs['manufacturing'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'manufacturing' === $first_tab ? 'active' : ''; ?>" id="erpTab_manufacturing">
							<div class="ad-submode-bar" id="adMfgModeBar" role="tablist">
								<button type="button" class="ad-submode-btn active" data-mfg-mode="adMfgPaneBuilder" onclick="ADERP.switchSubPane('manufacturing','adMfgPaneBuilder',this)"><i class="fa-solid fa-gears" aria-hidden="true"></i><span><?php esc_html_e( 'Manufacturing BOM & Custom Order', 'ad-universe-core' ); ?></span></button>
								<button type="button" class="ad-submode-btn" data-mfg-mode="adMfgPaneList" onclick="ADERP.switchSubPane('manufacturing','adMfgPaneList',this)"><i class="fa-solid fa-industry" aria-hidden="true"></i><span><?php esc_html_e( 'Production Orders & Visual Guide', 'ad-universe-core' ); ?></span></button>
							</div>
							<div class="ad-white-card ad-erp-card ad-subpane active" id="adMfgPaneBuilder">
								<header class="adu-crm-directory-bar">
									<div>
										<h3 style="margin:0;"><?php esc_html_e( 'Manufacturing BOM & Custom Customer Machine Order', 'ad-universe-core' ); ?></h3>
										<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Select or name Finished Product, add Raw Parts/Components, Labour + Additional Charges, allocate to Staff/Technician with Visual Parts Guide, and post stock upon completion.', 'ad-universe-core' ); ?></p>
									</div>
								</header>
								<form class="ad-erp-form" id="adMfgOrderForm" onsubmit="return ADERP.submitManufacturingOrder(event, this)">
									<label class="universe-form-field"><span>Select Finished Product (Inventory SKU or New Custom)</span>
										<select name="finished_item_id" id="adMfgFinishedSelect" class="clean-input" onchange="ADERP.onMfgFinishedSelect && ADERP.onMfgFinishedSelect(this)">
											<option value="0"><?php esc_html_e( '+ Assemble New Custom Product SKU', 'ad-universe-core' ); ?></option>
											<?php foreach ( $inventory as $fit ) : ?>
												<option value="<?php echo (int) $fit['id']; ?>" data-name="<?php echo esc_attr( (string) $fit['name'] ); ?>" data-cat="<?php echo esc_attr( (string) ( $fit['category'] ?? 'RO Purifier' ) ); ?>" data-sell="<?php echo esc_attr( (string) ( $fit['selling_price'] ?? 0 ) ); ?>"><?php echo esc_html( (string) $fit['name'] . ' (Current Stock: ' . ( $fit['stock_qty'] ?? 0 ) . ')' ); ?></option>
											<?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Finished / Custom Product Name *</span><input type="text" name="product_name" id="adMfgProductNameInp" class="clean-input" placeholder="e.g. Custom 25 LPH Commercial Alkaline RO" required></label>
									<label class="universe-form-field"><span>Category</span>
										<select name="category" id="adMfgCatSelect" class="clean-input">
											<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>For Customer (Optional)</span>
										<select name="customer_id" class="clean-input">
											<option value="0"><?php esc_html_e( 'In-House Stock Assembly (No Customer)', 'ad-universe-core' ); ?></option>
											<?php echo self::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Production Qty *</span><input type="number" step="1" min="1" name="qty" id="adMfgQty" class="clean-input" value="1" oninput="ADERP.recalcMfgTotals()" required></label>
									<div class="universe-form-field" style="grid-column:1 / -1;">
										<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
											<span><?php esc_html_e( 'Raw Materials / Spare Parts BOM (Auto Stock Cost & Visual Assembly Guide)', 'ad-universe-core' ); ?></span>
											<button type="button" class="cat-chip active" id="adMfgAddRawRowBtn" onclick="ADERP.addMfgRawRow()">+ <?php esc_html_e( 'Add Component Row', 'ad-universe-core' ); ?></button>
										</div>
										<div id="adMfgRawRows" style="display:grid;gap:8px;">
											<div class="ad-mfg-raw-row" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
												<select class="clean-input ad-mfg-raw-item" style="flex:2;min-width:210px;" onchange="ADERP.onMfgRawItemChange(this)">
													<option value=""><?php esc_html_e( 'Select Spare Part from Stock...', 'ad-universe-core' ); ?></option>
													<?php foreach ( $inventory as $it ) : ?>
														<option value="<?php echo (int) $it['id']; ?>" data-cost="<?php echo esc_attr( (string) ( $it['cost_price'] ?: $it['selling_price'] ) ); ?>" data-stock="<?php echo esc_attr( (string) ( $it['stock_qty'] ?? 0 ) ); ?>" data-sku="<?php echo esc_attr( (string) ( $it['part_code'] ?? '' ) ); ?>"><?php echo esc_html( $it['name'] . ' (Cost ₹' . ( $it['cost_price'] ?: $it['selling_price'] ) . ' · Stock ' . $it['stock_qty'] . ')' ); ?></option>
													<?php endforeach; ?>
												</select>
												<input type="number" step="0.5" min="0.5" class="clean-input ad-mfg-raw-qty" style="max-width:90px;" value="1" oninput="ADERP.recalcMfgTotals()" placeholder="Qty/Unit">
												<input type="number" step="1" min="0" class="clean-input ad-mfg-raw-cost" style="max-width:115px;" value="0" oninput="ADERP.recalcMfgTotals()" placeholder="Unit ₹">
												<span class="ad-status-pill ad-mfg-raw-line-total" style="min-width:85px;justify-content:center;">&#8377;0.00</span>
												<button type="button" class="cat-chip ad-mfg-remove-row" title="Remove row" onclick="ADERP.removeMfgRawRow && ADERP.removeMfgRawRow(this)">&times;</button>
											</div>
										</div>
									</div>
									<label class="universe-form-field"><span>Labour Charges (&#8377;)</span><input type="number" step="10" name="labor_cost" id="adMfgLabor" class="clean-input" value="350" oninput="ADERP.recalcMfgTotals()"></label>
									<label class="universe-form-field"><span>Additional Charges / Packaging (&#8377;)</span><input type="number" step="10" name="extra_charges" id="adMfgExtra" class="clean-input" value="150" oninput="ADERP.recalcMfgTotals()"></label>
									<label class="universe-form-field"><span>Finished Selling Price / Unit (&#8377;)</span><input type="number" step="10" name="selling_price" id="adMfgSellPrice" class="clean-input" value="0" placeholder="Auto (+25%) or custom"></label>
									<label class="universe-form-field"><span>Allocate Assembly to Staff / Technician</span>
										<select name="assigned_tech_id" class="clean-input">
											<option value="0"><?php esc_html_e( 'Assign Later / Workshop', 'ad-universe-core' ); ?></option>
											<?php foreach ( $techs as $t ) : ?><option value="<?php echo (int) $t['id']; ?>"><?php echo esc_html( $t['full_name'] . ' (' . ( $t['categories'] ?? 'Tech' ) . ')' ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<div class="ad-subbox" style="grid-column:1 / -1;display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
										<span>Raw Components: <strong id="adMfgRawSumEl">&#8377;0.00</strong></span>
										<span>Labour + Extra: <strong id="adMfgExtraSumEl">&#8377;500.00</strong></span>
										<span>Total Manufacturing Cost: <strong id="adMfgTotalCostEl">&#8377;500.00</strong></span>
										<span>Per-Unit Cost: <strong id="adMfgUnitCostEl">&#8377;500.00</strong></span>
									</div>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Create Manufacturing Order', 'ad-universe-core' ); ?></button></div>
								</form>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adMfgPaneList" hidden>
								<h3><?php esc_html_e( 'Manufacturing Orders, Visual Assembly Guide & Stock Posting', 'ad-universe-core' ); ?></h3>
								<div class="ad-table-scroll">
									<table class="ad-erp-table is-compact" id="adMfgOrdersTable">
										<thead><tr><th>Order #</th><th>Product &amp; Customer</th><th>Allocated Staff / Tech</th><th>BOM &amp; Cost Breakdown</th><th>Selling ₹</th><th>Status</th><th>Action</th></tr></thead>
										<tbody>
											<?php if ( empty( $mfg_orders ) ) : ?>
												<tr><td colspan="7"><?php esc_html_e( 'No manufacturing orders created yet.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $mfg_orders as $mo ) : ?>
													<?php $raw_bom = json_decode( (string) ( $mo['raw_materials_json'] ?? '[]' ), true ) ?: array(); ?>
													<tr data-mfg-order-id="<?php echo (int) $mo['id']; ?>">
														<td><strong><?php echo esc_html( (string) $mo['order_no'] ); ?></strong><br><small>Qty: <?php echo esc_html( (string) $mo['qty'] ); ?></small></td>
														<td><strong><?php echo esc_html( (string) $mo['product_name'] ); ?></strong><br><small><?php echo esc_html( (string) ( $mo['customer_name'] ?? 'Stock' ) ); ?></small></td>
														<td><?php echo esc_html( (string) ( $mo['assigned_tech_name'] ?: 'Workshop' ) ); ?></td>
														<td><small><?php echo (int) count( $raw_bom ); ?> parts · Raw: &#8377;<?php echo esc_html( (string) $mo['raw_cost_total'] ); ?> + Lab/Ext: &#8377;<?php echo esc_html( (string) ( (float) $mo['labor_cost'] + (float) ( $mo['extra_charges'] ?? 0 ) ) ); ?><br>Total Cost: <strong>&#8377;<?php echo esc_html( (string) $mo['total_cost'] ); ?></strong></small></td>
														<td>&#8377;<?php echo esc_html( (string) $mo['selling_price'] ); ?></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) $mo['status'] ); ?></span></td>
														<td style="display:flex;gap:6px;flex-wrap:wrap;">
															<button type="button" class="cat-chip" onclick="ADERP.openMfgVisualModal && ADERP.openMfgVisualModal(<?php echo (int) $mo['id']; ?>)"><?php esc_html_e( 'Visual Parts', 'ad-universe-core' ); ?></button>
															<?php if ( 'Completed' !== (string) $mo['status'] && $can_mfg_edit ) : ?>
																<button type="button" class="cat-chip active" onclick="ADERP.call('complete_manufacturing_order',{order_id:<?php echo (int) $mo['id']; ?>})"><?php esc_html_e( 'Complete & Stock', 'ad-universe-core' ); ?></button>
															<?php else : ?>
																<span class="ad-dispatch-pill good"><?php esc_html_e( 'Stock Posted', 'ad-universe-core' ); ?></span>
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

					<!-- BILLING, SPLIT PAYMENTS, HOLD BILL, QUOTATIONS & PRINT (1 FEATURE PER PANE) -->
					<?php if ( isset( $flat_tabs['billing'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'billing' === $first_tab ? 'active' : ''; ?>" id="erpTab_billing">
							<?php if ( 'customer' !== $portal_role ) : ?>
								<?php
								$bill_total = 0.0;
								$bill_paid  = 0.0;
								$bill_tax   = 0.0;
								$bill_held  = 0;
								foreach ( $invoices as $bi ) {
									if ( ! empty( $bi['is_held'] ) ) {
										++$bill_held;
										continue;
									}
									$bill_total += (float) ( $bi['grand_total'] ?? 0 );
									$bill_paid  += (float) ( $bi['paid_amount'] ?? 0 );
									$bill_tax   += (float) ( $bi['tax_amount'] ?? 0 );
								}
								$bill_due = max( 0.0, $bill_total - $bill_paid );
								?>
								<div class="ad-kpi-grid" style="margin-bottom:14px;">
									<div class="ad-kpi-card" onclick="ADERP.switchSubPane('billing','adBillPaneList')"><span><?php esc_html_e( 'Total Billed Sales', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $bill_total, 0 ) ); ?></strong></div>
									<div class="ad-kpi-card" onclick="ADERP.switchSubPane('billing','adBillPaneList')"><span><?php esc_html_e( 'Collected Revenue', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $bill_paid, 0 ) ); ?></strong></div>
									<div class="ad-kpi-card" onclick="ADERP.switchSubPane('billing','adBillPaneList')"><span><?php esc_html_e( 'Outstanding Due', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $bill_due, 0 ) ); ?></strong></div>
									<div class="ad-kpi-card" onclick="ADERP.switchSubPane('billing','adBillPaneList')"><span><?php esc_html_e( 'GST Tax Collected', 'ad-universe-core' ); ?></span><strong>&#8377;<?php echo esc_html( number_format( $bill_tax, 0 ) ); ?></strong></div>
									<div class="ad-kpi-card" onclick="ADERP.switchSubPane('billing','adBillPaneList')"><span><?php esc_html_e( 'Held Bills', 'ad-universe-core' ); ?></span><strong><?php echo esc_html( (string) $bill_held ); ?></strong></div>
								</div>
								<div class="ad-white-card ad-erp-card ad-subpane active" id="adBillPaneCreate">
									<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
										<h3 style="margin-bottom:0;"><?php esc_html_e( 'Sales Invoice, Quotation, Split Payment & Warranty Auto-Scheduler', 'ad-universe-core' ); ?></h3>
										<a href="<?php echo esc_url( $csv_url ); ?>" class="cat-chip active"><?php esc_html_e( 'Formula-Safe CSV', 'ad-universe-core' ); ?></a>
									</div>
									<form class="ad-erp-form" id="adCreateInvoiceForm" onsubmit="return ADERP.submit(event, 'create_invoice')">
										<label class="universe-form-field"><span>Document Type</span>
											<select name="doc_type" class="clean-input"><option value="invoice">Sales Invoice</option><option value="quotation">Quotation / Proforma</option><option value="sales_order">Sales Order</option><option value="credit_note">Sales Return / Credit Note</option></select>
										</label>
										<label class="universe-form-field"><span>Customer *</span>
											<select name="customer_id" id="adBillCustomerSelect" class="clean-input" onchange="ADERP.onBillCustomerChange && ADERP.onBillCustomerChange(this.value)" required>
												<option value=""><?php esc_html_e( 'Select Customer...', 'ad-universe-core' ); ?></option>
												<?php echo self::render_customer_options( $customers ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Master Product / Spare Part (Auto-Fills Price &amp; Warranty)</span>
											<select name="item_id" id="adBillItemSelect" class="clean-input" onchange="ADERP.onBillProductSelect && ADERP.onBillProductSelect(this)">
												<option value="0"><?php esc_html_e( 'Select Product / Spare from Master...', 'ad-universe-core' ); ?></option>
												<?php foreach ( $inventory as $it ) : ?>
													<?php if ( isset( $it['is_active'] ) && empty( $it['is_active'] ) ) continue; ?>
													<option value="<?php echo (int) $it['id']; ?>" data-name="<?php echo esc_attr( (string) $it['name'] ); ?>" data-cat="<?php echo esc_attr( (string) ( $it['category'] ?? 'RO Purifier' ) ); ?>" data-brand="<?php echo esc_attr( (string) ( $it['brand'] ?? 'AD Universe' ) ); ?>" data-price="<?php echo esc_attr( (string) ( $it['selling_price'] ?? 0 ) ); ?>" data-gst="<?php echo esc_attr( (string) ( $it['gst_pct'] ?? 18 ) ); ?>" data-wmonths="<?php echo (int) ( $it['default_warranty_months'] ?? 0 ); ?>" data-wfreq="<?php echo esc_attr( (string) ( $it['default_warranty_frequency'] ?? '' ) ); ?>"><?php echo esc_html( $it['name'] . ' — ₹' . $it['selling_price'] . ( ! empty( $it['default_warranty_months'] ) ? ' (' . (int) $it['default_warranty_months'] . 'm Warranty)' : '' ) ); ?></option>
												<?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Product Category *</span>
											<select name="product_category" id="adBillCatSelect" class="clean-input">
												<?php foreach ( $cat_opts as $co ) : ?><option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Item / Service Description *</span><input type="text" name="item_name" id="adBillItemNameInp" list="adInvModelsList" class="clean-input" value="RO Complete Servicing & Filter Kit" required></label>
										<label class="universe-form-field"><span>Quantity *</span><input type="number" step="0.01" name="qty" class="clean-input" value="1" required></label>
										<label class="universe-form-field"><span>Unit Rate (₹) *</span><input type="number" step="0.01" name="unit_price" id="adBillPriceInp" class="clean-input" value="1200" required></label>
										<label class="universe-form-field"><span>Discount %</span><input type="number" step="0.1" name="discount_pct" class="clean-input" value="0"></label>
										<label class="universe-form-field"><span>Warranty Period (Auto-Schedule Services)</span>
											<select name="warranty_months" id="adBillWarrantyMonths" class="clean-input">
												<option value="0">No Warranty Service Schedule</option>
												<option value="6">6 Months Warranty (Auto-Schedule)</option>
												<option value="12">1 Year (12 Months Warranty)</option>
												<option value="24">2 Years (24 Months Warranty)</option>
												<option value="36">3 Years (36 Months Warranty)</option>
											</select>
										</label>
										<label class="universe-form-field"><span>Warranty Service Interval</span>
											<select name="warranty_frequency" id="adBillWarrantyFreq" class="clean-input">
												<option value="">None</option>
												<option value="Quarterly">Quarterly (Every 3 Months · Visit #1 Today)</option>
												<option value="Half Yearly">6-Monthly (Every 6 Months)</option>
												<option value="Monthly">Monthly</option>
												<option value="Yearly">Yearly</option>
											</select>
										</label>
										<label class="universe-form-field"><span>Warranty / Visit #1 Date</span><input type="date" name="warranty_start_date" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>"></label>
										<label class="universe-form-field"><span>Link Customer Appliance (Optional)</span>
											<select name="appliance_id" id="adBillAppSelect" class="clean-input">
												<option value="0"><?php esc_html_e( 'Select Customer Appliance (or auto-register below)', 'ad-universe-core' ); ?></option>
											</select>
										</label>
										<label class="universe-form-field"><span>Cash Paid (Split Pay ₹)</span><input type="number" step="0.01" name="split_cash" class="clean-input" value="0"></label>
										<label class="universe-form-field"><span>UPI / Card Paid (Split Pay ₹)</span><input type="number" step="0.01" name="split_online" class="clean-input" value="0"></label>
										<label class="universe-form-field"><span>Online Payment Mode</span>
											<select name="online_mode" class="clean-input">
												<?php foreach ( $pay_opts as $pm ) : ?><option value="<?php echo esc_attr( $pm ); ?>"><?php echo esc_html( $pm ); ?></option><?php endforeach; ?>
											</select>
										</label>
										<label class="universe-form-field"><span>Print Paper Format</span>
											<select name="print_format" class="clean-input"><option value="standard">Standard A4</option><option value="thermal_58">Thermal 58mm</option><option value="thermal_80">Thermal 80mm</option></select>
										</label>
										<div style="grid-column:1 / -1;display:flex;flex-wrap:wrap;gap:18px;font-weight:700;font-size:13px;">
											<label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="warranty_service_enabled" id="adBillWarrantyEnableChk" value="1"> Include Routine Warranty Service Schedule</label>
											<label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="register_appliance" value="1" checked> Auto-Register Purchased Appliance in Customer 360</label>
											<label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="is_gst" value="1" checked> Apply 18% GST</label>
											<label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="hide_header" value="1"> Hide Header (Letterhead)</label>
											<label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" name="is_held" value="1"> Save as Held Bill</label>
										</div>
										<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save & Print Document', 'ad-universe-core' ); ?></button></div>
									</form>
								</div>
							<?php endif; ?>

							<div class="ad-white-card ad-erp-card ad-subpane <?php echo 'customer' === $portal_role ? 'active' : ''; ?>" id="adBillPaneList" <?php echo 'customer' !== $portal_role ? 'hidden' : ''; ?>>
								<h3><?php esc_html_e( 'Invoices, Held Bills & Receipts', 'ad-universe-core' ); ?></h3>
								<div class="ad-table-scroll">
									<table class="ad-erp-table">
										<thead><tr><th>Doc / Invoice</th><th>Tax</th><th>Total</th><th>Paid</th><th>Status</th><th>Print / Collect</th></tr></thead>
										<tbody>
											<?php foreach ( $invoices as $inv ) : ?>
												<tr>
													<td><strong><?php echo esc_html( (string) $inv['invoice_no'] ); ?></strong><br><small><?php echo esc_html( strtoupper( (string) ( $inv['doc_type'] ?? 'invoice' ) ) ); ?></small></td>
													<td>&#8377;<?php echo esc_html( (string) $inv['tax_amount'] ); ?></td>
													<td>&#8377;<?php echo esc_html( (string) $inv['grand_total'] ); ?></td>
													<td>&#8377;<?php echo esc_html( (string) $inv['paid_amount'] ); ?></td>
													<td><span class="ad-status-pill"><?php echo esc_html( (string) $inv['payment_status'] ); ?></span></td>
													<td style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
														<button type="button" class="cat-chip" onclick="ADERP.printInvoice('<?php echo esc_js( (string) $inv['invoice_no'] ); ?>','<?php echo esc_js( (string) $inv['grand_total'] ); ?>','<?php echo esc_js( (string) $inv['tax_amount'] ); ?>','<?php echo esc_js( (string) $inv['payment_status'] ); ?>','<?php echo esc_js( (string) ( $inv['print_format'] ?? 'standard' ) ); ?>',<?php echo ! empty( $inv['hide_header'] ) ? 'true' : 'false'; ?>)">Print</button>
														<?php if ( 'Paid' !== $inv['payment_status'] && 'customer' !== $portal_role ) : ?>
															<form class="ad-inline-form" onsubmit="return ADERP.submit(event, 'record_payment')">
																<input type="hidden" name="invoice_id" value="<?php echo esc_attr( (string) $inv['id'] ); ?>">
																<input type="number" step="0.01" name="amount" class="clean-input compact-otp" value="<?php echo esc_attr( (string) round( (float) $inv['grand_total'] - (float) $inv['paid_amount'], 2 ) ); ?>">
																<button type="submit" class="cat-chip active">Collect</button>
															</form>
														<?php endif; ?>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							</div>
						</section>
					<?php endif; ?>

					<!-- HR, PAYROLL, LEAVES, INTERVIEWS & APPROVALS (1 FEATURE PER PANE) -->
					<?php if ( isset( $flat_tabs['hr'] ) ) : ?>
						<section class="ad-erp-panel <?php echo 'hr' === $first_tab ? 'active' : ''; ?>" id="erpTab_hr">
							<div class="ad-white-card ad-erp-card ad-subpane active" id="adHrPanePayroll">
								<h3><?php esc_html_e( 'Monthly Payroll Calculator (0 Days = ₹0 Base)', 'ad-universe-core' ); ?></h3>
								<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'generate_payroll')">
									<label class="universe-form-field"><span>Staff / Technician *</span>
										<select name="technician_id" class="clean-input" required>
											<option value=""><?php esc_html_e( 'Select Staff...', 'ad-universe-core' ); ?></option>
											<?php foreach ( $techs as $t ) : ?><option value="<?php echo esc_attr( (string) $t['id'] ); ?>"><?php echo esc_html( $t['full_name'] ); ?></option><?php endforeach; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Pay Month (YYYY-MM) *</span><input type="text" name="pay_month" class="clean-input" value="<?php echo esc_attr( gmdate( 'Y-m' ) ); ?>" required></label>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Calculate Payroll', 'ad-universe-core' ); ?></button></div>
								</form>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adHrPaneRequests" hidden>
								<h3><?php esc_html_e( 'Leave, Interview Schedule, Form 16 & Holidays', 'ad-universe-core' ); ?></h3>
								<form class="ad-erp-form" onsubmit="return ADERP.submit(event, 'save_hr_request')">
									<label class="universe-form-field"><span>Request Type</span><select name="request_type" class="clean-input"><option value="leave">Leave Request</option><option value="interview">Interview Schedule</option><option value="form16">Form 16 Request</option><option value="holiday">Public Holiday</option><option value="extra_pay">Extra Payment</option></select></label>
									<label class="universe-form-field"><span>Candidate / Reason / Holiday *</span><input type="text" name="title" class="clean-input" placeholder="Title or reason" required></label>
									<label class="universe-form-field"><span>Date</span><input type="date" name="from_date" class="clean-input"></label>
									<label class="universe-form-field"><span>Extra Pay / CTC Amount (₹)</span><input type="number" step="100" name="amount" class="clean-input" value="0"></label>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save HR Entry', 'ad-universe-core' ); ?></button></div>
								</form>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adHrPaneRegister" hidden>
								<h3><?php esc_html_e( 'Payroll Register, Leaves & Expense Approvals', 'ad-universe-core' ); ?></h3>
								<div class="ad-table-scroll">
									<table class="ad-erp-table">
										<thead><tr><th>Month</th><th>Tech ID</th><th>Present Days</th><th>Base</th><th>Commission</th><th>Net Payable</th></tr></thead>
										<tbody>
											<?php foreach ( $payroll as $pr ) : ?>
												<tr>
													<td><?php echo esc_html( (string) $pr['pay_month'] ); ?></td>
													<td>#<?php echo esc_html( (string) $pr['technician_id'] ); ?></td>
													<td><?php echo esc_html( (string) $pr['present_days'] ); ?></td>
													<td>&#8377;<?php echo esc_html( (string) $pr['base_earned'] ); ?></td>
													<td>&#8377;<?php echo esc_html( (string) $pr['commission_earned'] ); ?></td>
													<td><strong>&#8377;<?php echo esc_html( (string) $pr['net_payable'] ); ?></strong></td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
								<?php if ( ! empty( $hr_reqs ) || ! empty( $hr_exps ) ) : ?>
									<div style="margin-top:14px;display:grid;gap:8px;">
										<?php foreach ( $hr_reqs as $rq ) : ?>
											<div class="ad-subbox" style="display:flex;justify-content:space-between;align-items:center;font-size:13px;">
												<span><strong><?php echo esc_html( strtoupper( (string) $rq['request_type'] ) ); ?>:</strong> <?php echo esc_html( (string) $rq['title'] . ' (' . $rq['status'] . ')' ); ?></span>
												<?php if ( 'Pending' === $rq['status'] && 'admin' === $portal_role ) : ?>
													<span><button type="button" class="cat-chip active" onclick="ADERP.call('decide_hr_request',{request_id:<?php echo (int) $rq['id']; ?>,status:'Approved'})">Approve</button></span>
												<?php endif; ?>
											</div>
										<?php endforeach; ?>
										<?php foreach ( $hr_exps as $ex ) : ?>
											<div class="ad-subbox" style="display:flex;justify-content:space-between;align-items:center;font-size:13px;">
												<span><strong>EXPENSE:</strong> <?php echo esc_html( $ex['title'] . ' · ₹' . $ex['amount'] . ' (' . $ex['status'] . ')' ); ?></span>
												<?php if ( 'Pending' === $ex['status'] && 'admin' === $portal_role ) : ?>
													<span><button type="button" class="cat-chip active" onclick="ADERP.call('decide_expense_claim',{expense_id:<?php echo (int) $ex['id']; ?>,status:'Approved'})">Approve</button></span>
												<?php endif; ?>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>
						</section>
					<?php endif; ?>

					<!-- SYSTEM USERS & INTEGRITY SNAPSHOT (1 FEATURE PER PANE) -->
					<?php if ( isset( $flat_tabs['system'] ) ) : ?>
						<?php
						$seat_lim   = max( 1, (int) ( $seat_usage['limit'] ?? ( $crow['max_users'] ?? 100 ) ) );
						$seat_used  = (int) ( $seat_usage['used'] ?? 0 );
						$seat_avail = max( 0, $seat_lim - $seat_used );
						$seat_pct   = min( 100, (int) round( ( $seat_used / $seat_lim ) * 100 ) );
						$members    = is_array( $seat_usage['members'] ?? null ) ? $seat_usage['members'] : array();
						?>
						<section class="ad-erp-panel <?php echo 'system' === $first_tab ? 'active' : ''; ?>" id="erpTab_system">
							<div class="ad-white-card ad-erp-card ad-subpane active" id="adSysPaneCreateUser">
								<div class="ad-subbox" style="margin-bottom:16px;border-left:4px solid <?php echo $seat_avail > 0 ? '#800020' : '#dc2626'; ?>;">
									<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
										<div>
											<strong><?php echo esc_html( sprintf( 'Centralized User License Pool: %d / %d Users Active across all branches (%d Available)', $seat_used, $seat_lim, $seat_avail ) ); ?></strong>
											<p class="service-sub" style="margin:3px 0 0;">
												<?php echo esc_html( sprintf( 'Office/CRM/Billing/Admin Staff: %d · Field Technicians: %d (shared %d-seat pool across all branches, zero per-branch cap; customer logins cost 0 seats).', (int) ( $seat_usage['active_staff'] ?? 0 ), (int) ( $seat_usage['active_techs'] ?? 0 ), $seat_lim ) ); ?>
											</p>
											<?php if ( ! empty( $seat_usage['branch_counts'] ) && is_array( $seat_usage['branch_counts'] ) ) : ?>
												<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;">
													<?php foreach ( $seat_usage['branch_counts'] as $bc_row ) : ?>
														<span class="ad-status-pill"><?php echo esc_html( (string) $bc_row['branch_code'] . ': ' . (int) $bc_row['active_count'] . ' active' ); ?></span>
													<?php endforeach; ?>
												</div>
											<?php endif; ?>
										</div>
										<span class="ad-dispatch-pill <?php echo $seat_avail > 0 ? 'good' : 'danger'; ?>"><?php echo $seat_avail > 0 ? esc_html( $seat_avail . ' Seats Free' ) : esc_html__( 'Seat Limit Full', 'ad-universe-core' ); ?></span>
									</div>
									<div style="height:8px;border-radius:999px;background:#e2e8f0;margin-top:10px;overflow:hidden;">
										<div style="height:100%;width:<?php echo (int) $seat_pct; ?>%;background:<?php echo $seat_avail > 0 ? '#800020' : '#dc2626'; ?>;"></div>
									</div>
								</div>

								<h3><?php esc_html_e( 'Create Role-Isolated Portal Login', 'ad-universe-core' ); ?></h3>
								<form class="ad-erp-form" id="adCreatePortalUserForm" onsubmit="return ADERP.submit(event, 'create_portal_user')">
									<div data-ad-form-msg class="ad-booking-feedback" role="status" style="display:none;grid-column:1 / -1;"></div>
									<label class="universe-form-field"><span>Username *</span><input type="text" name="username" class="clean-input" placeholder="Login username" required></label>
									<label class="universe-form-field"><span>Display Name *</span><input type="text" name="display_name" class="clean-input" placeholder="Full Name" required></label>
									<label class="universe-form-field"><span>Email Address *</span><input type="email" name="email" class="clean-input" placeholder="user@company.com" required></label>
									<label class="universe-form-field"><span>Password (8+ Chars) *</span><input type="password" name="password" class="clean-input" placeholder="Strong password" required minlength="8"></label>
									<label class="universe-form-field"><span>Portal Role *</span>
										<select name="wp_role" class="clean-input">
											<option value="ad_staff">Office Staff (1 Seat)</option>
											<option value="ad_crm">CRM Desk Portal (1 Seat)</option>
											<option value="ad_billing">Billing / POS Portal (1 Seat)</option>
											<option value="ad_technician">Technician Field Portal (1 Seat + Tech Profile)</option>
											<option value="ad_company_admin">Company Admin (Same Company, 1 Seat)</option>
											<option value="ad_customer">Customer Portal (0 Seat Cost)</option>
										</select>
									</label>
									<label class="universe-form-field"><span>Assign Custom RBAC Role (Optional)</span>
										<select name="custom_role_id" class="clean-input">
											<option value="0"><?php esc_html_e( 'Default Role Access', 'ad-universe-core' ); ?></option>
											<?php foreach ( $custom_roles as $cr ) : ?>
												<option value="<?php echo (int) $cr['id']; ?>"><?php echo esc_html( (string) $cr['role_name'] ); ?></option>
											<?php endforeach; ?>
										</select>
									</label>
									<?php echo self::render_branch_field( $branches, $branch_scope, __( 'Assign Branch *', 'ad-universe-core' ), 'adSysUserBranchSel' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<label class="universe-form-field"><span>Mobile Number (Recommended for Tech)</span><input type="tel" name="mobile" class="clean-input" placeholder="10-digit mobile"></label>
									<div class="universe-form-field" style="grid-column:1 / -1;" id="adStaffTechCatsWrap">
										<span><?php esc_html_e( 'Tech Categories (Linked to Master Appliance Categories)', 'ad-universe-core' ); ?></span>
										<div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:6px;">
											<?php foreach ( $cat_opts as $co ) : ?>
												<label style="display:flex;align-items:center;gap:6px;padding:5px 10px;border:1px solid var(--ad-border);border-radius:999px;font-size:12px;font-weight:700;cursor:pointer;">
													<input type="checkbox" name="categories[]" value="<?php echo esc_attr( $co ); ?>" <?php checked( 'RO Purifier' === $co ); ?>>
													<span><?php echo esc_html( $co ); ?></span>
												</label>
											<?php endforeach; ?>
										</div>
									</div>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Create Account', 'ad-universe-core' ); ?></button></div>
								</form>

								<hr class="universe-section-divider" style="margin:20px 0;">
								<h3><?php esc_html_e( 'Company Staff, Seat Status & Custom Role Assignment', 'ad-universe-core' ); ?></h3>
								<div class="ad-table-scroll">
									<table class="ad-erp-table is-compact" id="adCompanyStaffSeatTable">
										<thead><tr><th>User #</th><th>Member Name / Login</th><th>Branch</th><th>Base Role</th><th>Seat Status</th><th>Assigned Custom Role</th><th>Actions</th></tr></thead>
										<tbody>
											<?php if ( empty( $members ) ) : ?>
												<tr><td colspan="7"><?php esc_html_e( 'No company staff accounts found yet.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $members as $mb ) : ?>
													<?php
													$muid  = (int) ( $mb['wp_user_id'] ?? 0 );
													$mact  = ! empty( $mb['is_active'] );
													$mcrid = (int) ( $mb['custom_role_id'] ?? 0 );
													?>
													<tr data-staff-uid="<?php echo $muid; ?>">
														<td><strong>#<?php echo $muid; ?></strong></td>
														<td><strong><?php echo esc_html( (string) ( $mb['display_name'] ?: $mb['username'] ) ); ?></strong><br><small><?php echo esc_html( (string) ( $mb['username'] . ' · ' . $mb['email'] ) ); ?></small></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) ( $mb['branch_code'] ?? 'MAIN' ) ); ?></span><br><small><?php echo esc_html( (string) ( $mb['branch_name'] ?? 'HQ' ) ); ?></small></td>
														<td><span class="ad-status-pill"><?php echo esc_html( (string) ( $mb['role_label'] ?? 'Staff' ) ); ?></span></td>
														<td><span class="ad-dispatch-pill <?php echo $mact ? 'good' : 'danger'; ?>"><?php echo $mact ? esc_html__( 'Active (Using Seat)', 'ad-universe-core' ) : esc_html__( 'Inactive (Seat Free)', 'ad-universe-core' ); ?></span></td>
														<td>
															<div style="display:flex;gap:6px;align-items:center;">
																<select id="adStaffRoleSel_<?php echo $muid; ?>" class="clean-input" style="min-width:155px;padding:6px 8px;">
																	<option value="0"><?php esc_html_e( 'Default Role', 'ad-universe-core' ); ?></option>
																	<?php foreach ( $custom_roles as $cr ) : ?>
																		<option value="<?php echo (int) $cr['id']; ?>" <?php selected( $mcrid, (int) $cr['id'] ); ?>><?php echo esc_html( (string) $cr['role_name'] ); ?></option>
																	<?php endforeach; ?>
																</select>
																<button type="button" class="cat-chip active" onclick="ADERP.call('assign_staff_custom_role',{target_user_id:<?php echo $muid; ?>,role_id:Number(document.getElementById('adStaffRoleSel_<?php echo $muid; ?>').value)})"><?php esc_html_e( 'Assign', 'ad-universe-core' ); ?></button>
															</div>
														</td>
														<td>
															<?php if ( $muid !== $uid || 'platform' === $portal_role ) : ?>
																<button type="button" class="cat-chip" onclick="ADERP.call('toggle_staff_status',{target_user_id:<?php echo $muid; ?>,is_active:<?php echo $mact ? 0 : 1; ?>})"><?php echo $mact ? esc_html__( 'Deactivate (Free Seat)', 'ad-universe-core' ) : esc_html__( 'Activate Member', 'ad-universe-core' ); ?></button>
															<?php else : ?>
																<small><?php esc_html_e( 'Current Session', 'ad-universe-core' ); ?></small>
															<?php endif; ?>
														</td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adSysPaneBranches" hidden>
								<?php
								$max_branches_lim = max( 1, (int) ( $crow['max_branches'] ?? 5 ) );
								$cur_branches_cnt = count( $branches );
								?>
								<div class="ad-subbox" style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-left:4px solid #800020;">
									<div>
										<strong><?php echo esc_html( sprintf( 'Two-Tier Branch Hierarchy: %d / %d Branches Active', $cur_branches_cnt, $max_branches_lim ) ); ?></strong>
										<p class="service-sub" style="margin:3px 0 0;"><?php esc_html_e( 'Each company includes a MAIN / HQ branch plus isolated Sub-Branches (e.g. BR-01). Users log in via Company Code + Branch Code + User ID & Password.', 'ad-universe-core' ); ?></p>
									</div>
									<button type="button" class="cat-chip" onclick="ADERP.resetBranchForm && ADERP.resetBranchForm()"><?php esc_html_e( '+ New Sub-Branch', 'ad-universe-core' ); ?></button>
								</div>

								<h3><?php esc_html_e( 'Create / Update Company Branch', 'ad-universe-core' ); ?></h3>
								<form class="ad-erp-form" id="adBranchMgmtForm" onsubmit="return ADERP.submit(event, 'save_branch')">
									<div data-ad-form-msg class="ad-booking-feedback" role="status" style="display:none;grid-column:1 / -1;"></div>
									<input type="hidden" name="branch_id" id="adBrEditId" value="0">
									<label class="universe-form-field"><span><?php esc_html_e( 'Branch Code *', 'ad-universe-core' ); ?></span><input type="text" name="branch_code" id="adBrCodeInp" class="clean-input" placeholder="e.g. BR-01" required></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Branch Name *', 'ad-universe-core' ); ?></span><input type="text" name="branch_name" id="adBrNameInp" class="clean-input" placeholder="e.g. Surat Adajan Sub-Branch" required></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Branch Manager Name', 'ad-universe-core' ); ?></span><input type="text" name="manager_name" id="adBrMgrInp" class="clean-input" placeholder="Manager Name"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Branch Phone / Contact', 'ad-universe-core' ); ?></span><input type="tel" name="phone" id="adBrPhoneInp" class="clean-input" placeholder="10-digit phone"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Branch Email', 'ad-universe-core' ); ?></span><input type="email" name="email" id="adBrEmailInp" class="clean-input" placeholder="branch@company.com"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'City', 'ad-universe-core' ); ?></span><input type="text" name="city" id="adBrCityInp" class="clean-input" placeholder="Vadodara"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'State', 'ad-universe-core' ); ?></span><input type="text" name="state_name" id="adBrStateInp" class="clean-input" value="Gujarat"></label>
									<label class="universe-form-field"><span><?php esc_html_e( 'Pincode', 'ad-universe-core' ); ?></span><input type="text" name="pincode" id="adBrPinInp" class="clean-input" placeholder="390007"></label>
									<label class="universe-form-field" style="grid-column:1 / -1;"><span><?php esc_html_e( 'Branch Street Address', 'ad-universe-core' ); ?></span><input type="text" name="address" id="adBrAddrInp" class="clean-input" placeholder="Full branch address"></label>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Branch Details', 'ad-universe-core' ); ?></button></div>
								</form>

								<hr class="universe-section-divider" style="margin:20px 0;">
								<h4><?php esc_html_e( 'Company Branch Directory', 'ad-universe-core' ); ?></h4>
								<div class="ad-table-scroll">
									<table class="ad-erp-table is-compact" id="adCompanyBranchesTable">
										<thead><tr><th>Code</th><th>Branch Name</th><th>Tier</th><th>Manager &amp; Contact</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead>
										<tbody>
											<?php if ( empty( $branches ) ) : ?>
												<tr><td colspan="7"><?php esc_html_e( 'Default MAIN / HQ branch active.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $branches as $br ) : ?>
													<?php
													$bid    = (int) ( $br['id'] ?? 0 );
													$b_hq   = ! empty( $br['is_hq'] );
													$b_act  = ! isset( $br['is_active'] ) || ! empty( $br['is_active'] );
													?>
													<tr data-branch-id="<?php echo $bid; ?>">
														<td><strong><?php echo esc_html( (string) ( $br['branch_code'] ?? '' ) ); ?></strong></td>
														<td><?php echo esc_html( (string) ( $br['branch_name'] ?? '' ) ); ?></td>
														<td><span class="ad-dispatch-pill <?php echo $b_hq ? 'good' : ''; ?>"><?php echo $b_hq ? esc_html__( 'MAIN / HQ', 'ad-universe-core' ) : esc_html__( 'Sub-Branch', 'ad-universe-core' ); ?></span></td>
														<td><?php echo esc_html( (string) ( $br['manager_name'] ?? '—' ) ); ?><br><small><?php echo esc_html( trim( (string) ( $br['phone'] ?? '' ) . ' ' . (string) ( $br['email'] ?? '' ) ) ); ?></small></td>
														<td><small><?php echo esc_html( trim( (string) ( $br['address'] ?? '' ) . ' ' . (string) ( $br['city'] ?? '' ) . ' ' . (string) ( $br['pincode'] ?? '' ) ) ); ?></small></td>
														<td><span class="ad-status-pill"><?php echo $b_act ? esc_html__( 'Active', 'ad-universe-core' ) : esc_html__( 'Inactive', 'ad-universe-core' ); ?></span></td>
														<td style="display:flex;gap:6px;flex-wrap:wrap;">
															<button type="button" class="cat-chip" onclick="ADERP.populateEditBranch && ADERP.populateEditBranch(<?php echo $bid; ?>)"><?php esc_html_e( 'Edit', 'ad-universe-core' ); ?></button>
															<?php if ( ! $b_hq ) : ?>
																<button type="button" class="cat-chip" onclick="ADERP.call('toggle_branch_status',{branch_id:<?php echo $bid; ?>,is_active:<?php echo $b_act ? 0 : 1; ?>})"><?php echo $b_act ? esc_html__( 'Deactivate', 'ad-universe-core' ) : esc_html__( 'Activate', 'ad-universe-core' ); ?></button>
															<?php endif; ?>
														</td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adSysPaneRoles" hidden>
								<header style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
									<div>
										<h3 style="margin:0;"><?php esc_html_e( 'Company Admin Custom Roles & Granular RBAC Builder', 'ad-universe-core' ); ?></h3>
										<p class="service-sub" style="margin:4px 0 0;"><?php esc_html_e( 'Enter Role Name and Description at top, freely toggle checkboxes across all 12 modules below, and assign roles to staff.', 'ad-universe-core' ); ?></p>
									</div>
									<button type="button" class="cat-chip active" onclick="ADERP.resetCustomRoleForm()"><?php esc_html_e( '+ New Custom Role', 'ad-universe-core' ); ?></button>
								</header>
								<script>window.AD_CUSTOM_ROLES = <?php echo wp_json_encode( $custom_roles, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;</script>
								<form class="ad-erp-form" id="adCustomRoleForm" onsubmit="return ADERP.submit(event, 'save_custom_role')">
									<div data-ad-form-msg class="ad-booking-feedback" role="status" style="display:none;grid-column:1 / -1;"></div>
									<div id="adCustomRoleEditBanner" class="ad-subbox" hidden style="grid-column:1 / -1;display:flex;justify-content:space-between;align-items:center;gap:10px;border-left:4px solid #800020;">
										<strong>Editing Custom Role</strong>
										<button type="button" class="cat-chip" onclick="ADERP.resetCustomRoleForm()"><?php esc_html_e( 'Cancel Edit', 'ad-universe-core' ); ?></button>
									</div>
									<input type="hidden" name="role_id" id="adCustomRoleIdInput" value="">
									<div class="ad-subbox" style="grid-column:1 / -1;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;">
										<label class="universe-form-field"><span><?php esc_html_e( 'Role Name *', 'ad-universe-core' ); ?></span><input type="text" name="role_name" id="adCustomRoleNameInput" class="clean-input" placeholder="e.g. Service Desk Coordinator" required></label>
										<label class="universe-form-field"><span><?php esc_html_e( 'Role Description', 'ad-universe-core' ); ?></span><input type="text" name="description" id="adCustomRoleDescInput" class="clean-input" placeholder="Scope of staff responsibilities & permitted modules"></label>
									</div>
									<div class="ad-subbox" style="grid-column:1 / -1;">
										<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
											<strong style="font-size:13px;"><?php esc_html_e( '12-Module Granular Permissions Matrix:', 'ad-universe-core' ); ?></strong>
											<div style="display:flex;gap:6px;flex-wrap:wrap;">
												<button type="button" class="cat-chip" onclick="document.querySelectorAll('#adCustomRoleForm [data-rbac-mod]').forEach(c=>c.checked=true)"><?php esc_html_e( 'Check All', 'ad-universe-core' ); ?></button>
												<button type="button" class="cat-chip" onclick="document.querySelectorAll('#adCustomRoleForm [data-rbac-mod]').forEach(c=>c.checked=c.getAttribute('data-rbac-act')==='view')"><?php esc_html_e( 'View Only All', 'ad-universe-core' ); ?></button>
												<button type="button" class="cat-chip" onclick="document.querySelectorAll('#adCustomRoleForm [data-rbac-mod]').forEach(c=>c.checked=false)"><?php esc_html_e( 'Uncheck All', 'ad-universe-core' ); ?></button>
											</div>
										</div>
										<div class="ad-table-scroll">
											<table class="ad-erp-table is-compact">
												<thead><tr><th>Module</th><th>Granular Permissions</th></tr></thead>
												<tbody>
													<?php foreach ( AD_Universe_Security::get_rbac_modules_schema() as $mkey => $mcfg ) : ?>
														<tr>
															<td><strong><?php echo esc_html( (string) $mcfg['label'] ); ?></strong></td>
															<td>
																<div style="display:flex;gap:12px;flex-wrap:wrap;">
																	<?php foreach ( $mcfg['actions'] as $act => $albl ) : ?>
																		<label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
																			<input type="checkbox" name="perms[<?php echo esc_attr( $mkey ); ?>][<?php echo esc_attr( $act ); ?>]" value="1" data-rbac-mod="<?php echo esc_attr( $mkey ); ?>" data-rbac-act="<?php echo esc_attr( $act ); ?>" checked>
																			<span><?php echo esc_html( (string) $albl ); ?></span>
																		</label>
																	<?php endforeach; ?>
																</div>
															</td>
														</tr>
													<?php endforeach; ?>
												</tbody>
											</table>
										</div>
									</div>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save Custom Role Permissions', 'ad-universe-core' ); ?></button></div>
								</form>

								<div class="ad-table-scroll" style="margin-top:18px;">
									<table class="ad-erp-table is-compact" id="adCustomRolesTable">
										<thead><tr><th>Role Name</th><th>Description</th><th>Allowed Permissions Summary</th><th>Actions</th></tr></thead>
										<tbody>
											<?php if ( empty( $custom_roles ) ) : ?>
												<tr><td colspan="4"><?php esc_html_e( 'No custom roles defined yet for this company.', 'ad-universe-core' ); ?></td></tr>
											<?php else : ?>
												<?php foreach ( $custom_roles as $cr ) : ?>
													<?php
													$cperms = json_decode( (string) ( $cr['permissions_json'] ?? '{}' ), true ) ?: array();
													$granted = array();
													foreach ( $cperms as $mk => $acts ) {
														$on = is_array( $acts ) ? array_keys( array_filter( $acts ) ) : array();
														if ( ! empty( $on ) ) {
															$granted[] = strtoupper( (string) $mk ) . ': ' . implode( '/', $on );
														}
													}
													?>
													<tr>
														<td><strong><?php echo esc_html( (string) $cr['role_name'] ); ?></strong></td>
														<td><small><?php echo esc_html( (string) ( $cr['description'] ?: '—' ) ); ?></small></td>
														<td><small><?php echo esc_html( ! empty( $granted ) ? implode( ' · ', array_slice( $granted, 0, 5 ) ) . ( count( $granted ) > 5 ? ' …' : '' ) : 'View Restricted' ); ?></small></td>
														<td style="display:flex;gap:6px;flex-wrap:wrap;">
															<button type="button" class="cat-chip active" onclick="ADERP.loadCustomRoleToEdit(<?php echo (int) $cr['id']; ?>)"><?php esc_html_e( 'Edit', 'ad-universe-core' ); ?></button>
															<button type="button" class="cat-chip" style="color:#b91c1c;" onclick="ADERP.deleteCustomRole(<?php echo (int) $cr['id']; ?>,'<?php echo esc_js( (string) $cr['role_name'] ); ?>')"><?php esc_html_e( 'Delete', 'ad-universe-core' ); ?></button>
														</td>
													</tr>
												<?php endforeach; ?>
											<?php endif; ?>
										</tbody>
									</table>
								</div>
							</div>

							<div class="ad-white-card ad-erp-card ad-subpane" id="adSysPanePerms" hidden>
								<h3><?php esc_html_e( 'Integrity Snapshot & Legacy User Override', 'ad-universe-core' ); ?></h3>
								<p class="service-sub"><?php esc_html_e( 'Set per-user module override or run database table integrity snapshot.', 'ad-universe-core' ); ?></p>
								<form class="ad-erp-form" style="margin-bottom:16px;" onsubmit="return ADERP.submit(event, 'save_user_permissions')">
									<label class="universe-form-field"><span><?php esc_html_e( 'Company Staff Member *', 'ad-universe-core' ); ?></span>
										<select name="target_user_id" class="clean-input" required>
											<?php if ( empty( $members ) ) : ?>
												<option value="<?php echo (int) $uid; ?>"><?php echo esc_html( '#' . $uid . ' · Current User' ); ?></option>
											<?php else : ?>
												<?php foreach ( $members as $mb ) : ?>
													<option value="<?php echo (int) ( $mb['wp_user_id'] ?? 0 ); ?>"><?php echo esc_html( '#' . ( $mb['wp_user_id'] ?? 0 ) . ' · ' . ( $mb['display_name'] ?: $mb['username'] ) . ' (' . ( $mb['role_label'] ?? 'Staff' ) . ')' ); ?></option>
												<?php endforeach; ?>
											<?php endif; ?>
										</select>
									</label>
									<label class="universe-form-field"><span>Module *</span>
										<select name="module_key" class="clean-input">
											<option value="crm">Customers &amp; Jobs (CRM)</option>
											<option value="masters">CRM Masters &amp; CSV</option>
											<option value="services">AMC, PM &amp; Installments</option>
											<option value="inventory">Inventory &amp; Emp Stock</option>
											<option value="billing">Billing &amp; Invoices</option>
											<option value="accounts">Accounts &amp; GSTR</option>
										</select>
									</label>
									<label style="display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;"><input type="checkbox" name="can_view" value="1" checked> Allow View</label>
									<label style="display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:700;"><input type="checkbox" name="can_export" value="1"> Allow CSV Export</label>
									<div class="ad-form-actions"><button type="submit" class="detail-buy-button compact-pill"><?php esc_html_e( 'Save User Permission', 'ad-universe-core' ); ?></button></div>
								</form>
								<hr class="universe-section-divider">
								<button type="button" class="detail-buy-button compact-pill" onclick="ADERP.snapshot()"><?php esc_html_e( 'Run Integrity Snapshot', 'ad-universe-core' ); ?></button>
								<pre id="adSnapshotPre" class="ad-pre-box" style="display:none;margin-top:12px;"></pre>
							</div>
						</section>
					<?php endif; ?>

					<?php echo AD_Universe_Suite_UI::render_panels( $portal_role, $data, $flat_tabs, $first_tab ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

					<?php if ( in_array( $portal_role, array( 'admin', 'crm', 'billing', 'platform' ), true ) ) : ?>
						<section class="ad-erp-panel ad-customer-view" id="erpTab_customer_profile" aria-labelledby="adCust360Title" data-portal-role="<?php echo esc_attr( $portal_role ); ?>" data-brio-photo="<?php echo esc_url( ad_universe_asset_url( 'img/products/product-brio-ro.png' ) ); ?>">
							<header class="ad-customer-page-head">
								<button type="button" class="ad-customer-back" aria-label="<?php esc_attr_e( 'Back to previous workspace view', 'ad-universe-core' ); ?>" onclick="ADERP.closeCustomer360()"><svg class="ad-customer-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m10 5-7 7 7 7m-7-7h17"/></svg></button>
								<h2 id="adCust360Title" tabindex="-1"><span class="ad-customer-path" data-ad-i18n><?php esc_html_e( 'Customers & CRM', 'ad-universe-core' ); ?></span><svg class="ad-customer-icon" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg><span data-ad-i18n><?php esc_html_e( 'Customer 360', 'ad-universe-core' ); ?></span><span id="adCust360Name"></span></h2>
								<div class="ad-customer-page-actions" id="adCust360Actions"></div>
							</header>
							<div id="adCust360Body"></div>
						</section>
					<?php endif; ?>

					<!-- INTERACTIVE PORTAL DIALOGS: TICKET DETAIL + TECH JOB DOSSIER + FULLSCREEN DISPATCH MAP -->
					<dialog class="ad-dispatch-dialog ad-wide-dialog" id="adComplaintDetailModal" aria-labelledby="adCompModalTitle">
						<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
							<h2 id="adCompModalTitle" style="margin:0;"><?php esc_html_e( 'Complaint Dossier & Remarks', 'ad-universe-core' ); ?></h2>
							<button type="button" class="ad-erp-action" onclick="document.getElementById('adComplaintDetailModal')?.close()">×</button>
						</header>
						<div id="adCompModalBody"></div>
					</dialog>

					<dialog class="ad-dispatch-dialog ad-wide-dialog ad-tech-job-dialog" id="adTechJobModal" aria-labelledby="adTechJobModalTitle">
						<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
							<h2 id="adTechJobModalTitle" style="margin:0;"><?php esc_html_e( 'Customer View & Step-by-Step Job Flow', 'ad-universe-core' ); ?></h2>
							<button type="button" class="ad-erp-action" onclick="document.getElementById('adTechJobModal')?.close()">×</button>
						</header>
						<div id="adTechJobModalBody"></div>
					</dialog>

					<dialog class="ad-dispatch-dialog ad-map-dialog" id="adMapFullscreenDialog" aria-labelledby="adMapModalTitle">
						<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
							<h2 id="adMapModalTitle" style="margin:0;"><?php esc_html_e( 'Live Complaints & Nearest Technician Dispatch Map', 'ad-universe-core' ); ?></h2>
							<button type="button" class="ad-erp-action" onclick="document.getElementById('adMapFullscreenDialog')?.close()">×</button>
						</header>
						<div id="adMapModalBody"></div>
					</dialog>

					<dialog class="ad-dispatch-dialog ad-wide-dialog" id="adAnalyticsDetailModal" aria-labelledby="adAnalyticsModalTitle">
						<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
							<h2 id="adAnalyticsModalTitle" style="margin:0;"><?php esc_html_e( 'Analytics & Service Detail Breakdown', 'ad-universe-core' ); ?></h2>
							<button type="button" class="ad-erp-action" onclick="document.getElementById('adAnalyticsDetailModal')?.close()">×</button>
						</header>
						<div id="adAnalyticsModalBody"></div>
					</dialog>

					<dialog class="ad-dispatch-dialog ad-wide-dialog" id="adMfgVisualModal" aria-labelledby="adMfgVisualModalTitle">
						<header style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
							<h2 id="adMfgVisualModalTitle" style="margin:0;"><?php esc_html_e( 'Visual Assembly Guide & Raw Parts Checklist', 'ad-universe-core' ); ?></h2>
							<button type="button" class="ad-erp-action" onclick="document.getElementById('adMfgVisualModal')?.close()">×</button>
						</header>
						<div id="adMfgVisualModalBody"></div>
					</dialog>
				</div>
			</div>

			<?php if ( 'technician' === $portal_role ) : ?>
				<!-- Mobile App Bottom Bar for Technicians (Complaints | Duty | Commission — Zero GPS text) -->
				<nav class="ad-tech-bottom-bar" aria-label="<?php esc_attr_e( 'Technician Quick Navigation', 'ad-universe-core' ); ?>">
					<button type="button" class="active" data-erp-tab="crm" onclick="ADERP.switchTab('crm', this)"><i class="fa-solid fa-clipboard-list"></i><span>Complaints</span></button>
					<button type="button" data-erp-tab="technicians" onclick="ADERP.switchTab('technicians', this)"><i class="fa-solid fa-user-check"></i><span>Duty</span></button>
					<button type="button" data-erp-tab="tech_commission" onclick="ADERP.switchTab('tech_commission', this)"><i class="fa-solid fa-wallet"></i><span>Commission</span></button>
				</nav>
			<?php elseif ( 'customer' === $portal_role ) : ?>
				<!-- Mobile App Bottom Bar for Customers (Home | Complaints | Tickets | Bills) -->
				<nav class="ad-tech-bottom-bar" aria-label="<?php esc_attr_e( 'Customer Quick Navigation', 'ad-universe-core' ); ?>">
					<button type="button" class="active" data-erp-tab="home" onclick="ADERP.switchTab('home', this)"><i class="fa-solid fa-house"></i><span>Home</span></button>
					<button type="button" data-erp-tab="complaints" onclick="ADERP.switchTab('complaints', this)"><i class="fa-solid fa-clipboard-list"></i><span>Complaints</span></button>
					<button type="button" data-erp-tab="tickets" onclick="ADERP.switchTab('tickets', this)"><i class="fa-solid fa-ticket"></i><span>Tickets</span></button>
					<button type="button" data-erp-tab="bills" onclick="ADERP.switchTab('bills', this)"><i class="fa-solid fa-file-invoice"></i><span>Pay &amp; Bills</span></button>
					<button type="button" onclick="ADUniverseUI.toggleLeftRail(true)"><i class="fa-solid fa-bars"></i><span>Menu</span></button>
				</nav>
			<?php else : ?>
				<!-- Mobile App Bottom Bar for Office / CRM / Billing / Owner -->
				<nav class="ad-tech-bottom-bar" aria-label="<?php esc_attr_e( 'Workspace Quick Navigation', 'ad-universe-core' ); ?>">
					<button type="button" class="active" data-erp-tab="<?php echo esc_attr( $first_tab ); ?>" onclick="ADERP.switchTab('<?php echo esc_js( $first_tab ); ?>', this)"><i class="fa-solid fa-house"></i><span><?php echo 'dispatch' === $first_tab ? esc_html__( 'Dashboard', 'ad-universe-core' ) : esc_html__( 'Overview', 'ad-universe-core' ); ?></span></button>
					<?php if ( isset( $flat_tabs['inventory'] ) ) : ?>
						<button type="button" data-erp-tab="inventory" onclick="ADERP.switchTab('inventory', this)"><i class="fa-solid fa-boxes-stacked"></i><span>Inventory</span></button>
					<?php endif; ?>
					<?php if ( isset( $flat_tabs['billing'] ) ) : ?>
						<button type="button" data-erp-tab="billing" onclick="ADERP.switchTab('billing', this)"><i class="fa-solid fa-file-invoice-dollar"></i><span>Billing</span></button>
					<?php endif; ?>
					<button type="button" onclick="ADUniverseUI.toggleLeftRail(true)"><i class="fa-solid fa-bars"></i><span>Menu</span></button>
				</nav>
			<?php endif; ?>
		</div>

		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Role & Plan Feature-Gated Left-Rail Menu Structure.
	 *
	 * @param array<string,bool> $features Company feature flags.
	 * @return array<int,array<string,mixed>>
	 */
	private static function get_grouped_nav( string $role, array $features ): array {
		$has = static fn( string $k ) => 'platform' === $role || ! empty( $features[ $k ] );

		if ( 'customer' === $role ) {
			return array(
				array(
					'label' => __( 'Customer Self-Service', 'ad-universe-core' ),
					'icon'  => 'fa-user-shield',
					'open'  => true,
					'items' => array(
						'home'          => array( 'label' => __( 'Home Dashboard', 'ad-universe-core' ), 'icon' => 'fa-house', 'default' => true ),
						'complaints'    => array( 'label' => __( 'Complaints & Book Service', 'ad-universe-core' ), 'icon' => 'fa-clipboard-list' ),
						'tickets'       => array( 'label' => __( 'Service Tickets & OTP', 'ad-universe-core' ), 'icon' => 'fa-ticket' ),
						'bills'         => array( 'label' => __( 'Pay & Bills (UPI QR)', 'ad-universe-core' ), 'icon' => 'fa-file-invoice' ),
						'notifications' => array( 'label' => __( 'Notifications & Alerts', 'ad-universe-core' ), 'icon' => 'fa-bell' ),
						'profile'       => array( 'label' => __( 'My Profile & Addresses', 'ad-universe-core' ), 'icon' => 'fa-user' ),
					),
				),
			);
		}
		if ( 'technician' === $role ) {
			return array(
				array(
					'label' => __( 'Field Operations', 'ad-universe-core' ),
					'icon'  => 'fa-screwdriver-wrench',
					'open'  => true,
					'items' => array(
						'crm'         => array( 'label' => __( 'Assigned Complaints & Parts', 'ad-universe-core' ), 'icon' => 'fa-clipboard-list', 'default' => true ),
						'technicians' => array( 'label' => __( 'Duty & Travel Claims', 'ad-universe-core' ), 'icon' => 'fa-clipboard-check' ),
					),
				),
				array(
					'label' => __( 'Private Earnings', 'ad-universe-core' ),
					'icon'  => 'fa-wallet',
					'open'  => true,
					'items' => array(
						'tech_commission' => array( 'label' => __( 'My Commission & History', 'ad-universe-core' ), 'icon' => 'fa-wallet' ),
					),
				),
			);
		}

		$groups = array();
		if ( 'platform' === $role && ( AD_Universe_Security::has_verified_owner_gate() || AD_Universe_Security::is_verified_owner_user( get_current_user_id() ) ) ) {
			$groups[] = array(
				'label' => __( 'Platform Owner (Private)', 'ad-universe-core' ),
				'icon'  => 'fa-crown',
				'open'  => true,
				'items' => array(
					'owner_usage'     => array( 'target' => 'companies', 'pane' => 'adOwnPaneUsage', 'label' => __( 'SaaS Usage & Trial Pipeline', 'ad-universe-core' ), 'icon' => 'fa-chart-pie' ),
					'owner_plans'     => array( 'target' => 'companies', 'pane' => 'adOwnPanePlans', 'label' => __( 'Custom Plan Builder', 'ad-universe-core' ), 'icon' => 'fa-layer-group' ),
					'owner_features'  => array( 'target' => 'companies', 'pane' => 'adOwnPaneFeatures', 'label' => __( 'Feature Permissions Control', 'ad-universe-core' ), 'icon' => 'fa-toggle-on', 'default' => true ),
					'owner_save'      => array( 'target' => 'companies', 'pane' => 'adOwnPaneSave', 'label' => __( 'Create / Edit / Reset Company', 'ad-universe-core' ), 'icon' => 'fa-building' ),
					'owner_list'      => array( 'target' => 'companies', 'pane' => 'adOwnPaneList', 'label' => __( 'Registered Companies', 'ad-universe-core' ), 'icon' => 'fa-list' ),
					'owner_leads'     => array( 'target' => 'companies', 'pane' => 'adOwnPaneOwnerLeads', 'label' => __( 'Owner Inquiry Lead CRM', 'ad-universe-core' ), 'icon' => 'fa-address-book' ),
					'owner_logs'      => array( 'target' => 'companies', 'pane' => 'adOwnPaneLogs', 'label' => __( 'Audit & Error Logs', 'ad-universe-core' ), 'icon' => 'fa-terminal' ),
					'owner_resellers' => array( 'target' => 'companies', 'pane' => 'adOwnPaneResellers', 'label' => __( 'Reseller KYC Approvals', 'ad-universe-core' ), 'icon' => 'fa-handshake' ),
					'owner_profile'   => array( 'target' => 'companies', 'pane' => 'adOwnPaneProfile', 'label' => __( 'Owner Profile & Password', 'ad-universe-core' ), 'icon' => 'fa-user-lock' ),
				),
			);
		}
		if ( 'platform' === $role ) {
			return $groups;
		}

		$rbac_uid        = get_current_user_id();
		$rbac_cid        = AD_Universe_Security::get_company_id();
		$has_custom_role = in_array( $role, array( 'crm', 'billing' ), true ) && null !== AD_Universe_Security::get_user_custom_role( $rbac_uid, $rbac_cid );
		$can_grp         = static fn( array $base_roles ): bool => $has_custom_role ? true : in_array( $role, $base_roles, true );
		$rbac            = static fn( string $mod, string $act = 'view' ): bool => AD_Universe_Security::user_has_rbac_perm( $rbac_uid, $rbac_cid, $role, $mod, $act );

		// Top quick links (when Custom Role active, Dashboard/Reports strictly obey Complaints/Reports checkboxes)
		$top_flat = array();
		if ( ( $has_custom_role ? $rbac( 'complaints' ) : in_array( $role, array( 'admin', 'crm', 'platform' ), true ) ) && ( $has( 'dashboard' ) || $has( 'complaint_map' ) ) ) {
			$top_flat['dispatch'] = array( 'label' => __( 'Dashboard', 'ad-universe-core' ), 'icon' => 'fa-house', 'default' => true );
		}
		if ( ( $has_custom_role ? $rbac( 'reports' ) : in_array( $role, array( 'admin', 'crm', 'billing', 'platform' ), true ) ) && $has( 'dashboard' ) ) {
			$top_flat['overview'] = array( 'label' => 'billing' === $role && ! $has_custom_role ? __( 'Dashboard Overview', 'ad-universe-core' ) : __( 'Analytics & SLA', 'ad-universe-core' ), 'icon' => 'fa-chart-line' );
		}
		if ( ! empty( $top_flat ) ) {
			$groups[] = array( 'flat' => true, 'items' => $top_flat );
		}

		// Clean Customers Navigation (all Add/Edit/Credentials/Import/Export/Appliance actions live in Customer List top bar)
		if ( $can_grp( array( 'admin', 'crm', 'billing', 'platform' ) ) && $has( 'customers' ) && $rbac( 'customers' ) ) {
			$c_items = array(
				'crm' => array( 'target' => 'crm', 'pane' => 'adCrmPaneDirectory', 'label' => __( 'Customer List', 'ad-universe-core' ), 'icon' => 'fa-users' ),
			);
			$groups[] = array( 'label' => __( 'Customers', 'ad-universe-core' ), 'icon' => 'fa-users', 'items' => $c_items );
		}

		// Jobs & Complaints Accordion Module (strictly gated by 'complaints' + RBAC)
		if ( $can_grp( array( 'admin', 'crm', 'platform' ) ) && $has( 'complaints' ) && $rbac( 'complaints' ) ) {
			$j_items = array(
				'jobs' => array( 'target' => 'jobs', 'pane' => 'adJobsPaneList', 'label' => __( 'All Complaints & OTP', 'ad-universe-core' ), 'icon' => 'fa-ticket' ),
			);
			if ( $rbac( 'complaints', 'create' ) ) {
				$j_items['jobs_create'] = array( 'target' => 'jobs', 'pane' => 'adJobsPaneCreate', 'label' => __( 'New Service Ticket', 'ad-universe-core' ), 'icon' => 'fa-plus' );
			}
			$j_items['jobs_inbox'] = array( 'target' => 'jobs', 'pane' => 'adJobsPaneInbox', 'label' => __( 'Website Booking Inbox', 'ad-universe-core' ), 'icon' => 'fa-inbox' );
			$groups[]              = array( 'label' => __( 'Jobs & Complaints', 'ad-universe-core' ), 'icon' => 'fa-wrench', 'items' => $j_items );
		}

		// Service Calendar, AMC & Messaging Accordion Module
		if ( $can_grp( array( 'admin', 'crm', 'platform' ) ) && ( ( $has( 'services' ) && $rbac( 'amc' ) ) || ( $has( 'service_messages' ) && $rbac( 'crm' ) ) ) ) {
			$svc_items = array();
			if ( $has( 'services' ) && $rbac( 'amc' ) ) {
				$svc_items['services']   = array( 'target' => 'services', 'pane' => 'adSvcPaneCalendar', 'label' => __( 'Service Calendar & Bulk Assign', 'ad-universe-core' ), 'icon' => 'fa-calendar-days' );
				if ( $rbac( 'amc', 'create' ) ) {
					$svc_items['svc_amc'] = array( 'target' => 'services', 'pane' => 'adSvcPaneAmc', 'label' => __( 'Create AMC Contract', 'ad-universe-core' ), 'icon' => 'fa-file-contract' );
				}
				$svc_items['svc_pm']     = array( 'target' => 'services', 'pane' => 'adSvcPanePm', 'label' => __( 'PM Service Schedules', 'ad-universe-core' ), 'icon' => 'fa-calendar-check' );
				$svc_items['svc_inst']   = array( 'target' => 'services', 'pane' => 'adSvcPaneInstallments', 'label' => __( 'AMC Installments', 'ad-universe-core' ), 'icon' => 'fa-coins' );
				$svc_items['svc_rental'] = array( 'target' => 'services', 'pane' => 'adSvcPaneRental', 'label' => __( 'Rental Plant Billing', 'ad-universe-core' ), 'icon' => 'fa-industry' );
			}
			if ( $has( 'service_messages' ) && $rbac( 'crm' ) ) {
				$svc_items['service_messages'] = array( 'target' => 'service_messages', 'pane' => 'adMsgPaneReminders', 'label' => __( 'Service & AMC Reminders', 'ad-universe-core' ), 'icon' => 'fa-bell' );
				$svc_items['msg_templates']    = array( 'target' => 'service_messages', 'pane' => 'adMsgPaneTemplates', 'label' => __( 'SMS / WhatsApp Templates', 'ad-universe-core' ), 'icon' => 'fa-comment-dots' );
				$svc_items['msg_bulk_email']   = array( 'target' => 'service_messages', 'pane' => 'adMsgPaneBulkEmail', 'label' => __( 'Bulk Offer / Promo Email', 'ad-universe-core' ), 'icon' => 'fa-bullhorn' );
				$svc_items['msg_log']          = array( 'target' => 'service_messages', 'pane' => 'adMsgPaneLog', 'label' => __( 'Sent Messages Log', 'ad-universe-core' ), 'icon' => 'fa-clock-rotate-left' );
			}
			if ( ! empty( $svc_items ) ) {
				$groups[] = array( 'label' => __( 'Service & AMC', 'ad-universe-core' ), 'icon' => 'fa-calendar-check', 'items' => $svc_items );
			}
		}

		// Dedicated MASTER Accordion Hub (strictly gated by 'masters' + 'settings' RBAC)
		if ( $can_grp( array( 'admin', 'crm', 'platform' ) ) && $has( 'masters' ) && $rbac( 'settings' ) ) {
			$groups[] = array(
				'label' => __( 'Master', 'ad-universe-core' ),
				'icon'  => 'fa-database',
				'items' => array(
					'm_country'  => array( 'target' => 'masters', 'pane' => 'adMastersPaneLocations', 'label' => __( 'Countries & States (World)', 'ad-universe-core' ), 'icon' => 'fa-earth-asia' ),
					'm_cityarea' => array( 'target' => 'masters', 'pane' => 'adMastersPaneCityArea', 'label' => __( 'Cities, Areas & Pincodes', 'ad-universe-core' ), 'icon' => 'fa-location-dot' ),
					'masters'    => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'brand', 'label' => __( 'Brands & Categories', 'ad-universe-core' ), 'icon' => 'fa-tags' ),
					'm_amcplan'  => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'amc_plan', 'label' => __( 'AMC Plans (Features & Desc)', 'ad-universe-core' ), 'icon' => 'fa-file-contract' ),
					'm_products' => array( 'target' => 'masters', 'pane' => 'adMastersPaneProducts', 'label' => __( 'Products & Spares Warranty', 'ad-universe-core' ), 'icon' => 'fa-boxes-stacked' ),
					'm_oem'      => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'oem', 'label' => __( 'OEM / Manufacturers', 'ad-universe-core' ), 'icon' => 'fa-industry' ),
					'm_hsn'      => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'hsn', 'label' => __( 'HSN & Tax Codes', 'ad-universe-core' ), 'icon' => 'fa-percent' ),
					'm_issues'   => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'complaint_issue', 'label' => __( 'Complaint Issues', 'ad-universe-core' ), 'icon' => 'fa-triangle-exclamation' ),
					'm_sources'  => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'complaint_source', 'label' => __( 'Complaint / Lead Sources', 'ad-universe-core' ), 'icon' => 'fa-share-nodes' ),
					'm_paymode'  => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'payment_mode', 'label' => __( 'Payment Modes', 'ad-universe-core' ), 'icon' => 'fa-wallet' ),
					'm_expense'  => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'expense_type', 'label' => __( 'Expense Types', 'ad-universe-core' ), 'icon' => 'fa-receipt' ),
					'm_terms'    => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'terms_condition', 'label' => __( 'Terms & Job Policies', 'ad-universe-core' ), 'icon' => 'fa-file-signature' ),
					'm_banners'  => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'promo_banner', 'label' => __( 'App Promo Banners & Offers', 'ad-universe-core' ), 'icon' => 'fa-bullhorn' ),
					'm_all'      => array( 'target' => 'masters', 'pane' => 'adMastersPaneCrm', 'subarg' => 'all', 'label' => __( 'All CRM Masters Table', 'ad-universe-core' ), 'icon' => 'fa-table-list' ),
					'm_csv'      => array( 'target' => 'masters', 'pane' => 'adMastersPaneCsv', 'label' => __( 'Bulk CSV Import', 'ad-universe-core' ), 'icon' => 'fa-file-csv' ),
				),
			);
		}

		// Leads & Form Builder (strictly gated by 'crm' + RBAC)
		if ( $can_grp( array( 'admin', 'crm', 'platform' ) ) && $has( 'crm' ) && $rbac( 'crm' ) ) {
			$groups[] = array(
				'label' => __( 'Leads & Form Builder', 'ad-universe-core' ),
				'icon'  => 'fa-sliders',
				'items' => array(
					'leads'          => array( 'target' => 'leads', 'pane' => 'adLeadPaneAdd', 'label' => __( 'Add CRM Lead', 'ad-universe-core' ), 'icon' => 'fa-user-tag' ),
					'leads_list'     => array( 'target' => 'leads', 'pane' => 'adLeadPaneList', 'label' => __( 'Leads Pipeline', 'ad-universe-core' ), 'icon' => 'fa-list' ),
					'leads_forms'    => array( 'target' => 'leads', 'pane' => 'adLeadPaneForms', 'label' => __( 'Dynamic Form Builder', 'ad-universe-core' ), 'icon' => 'fa-wpforms' ),
					'leads_projects' => array( 'target' => 'leads', 'pane' => 'adLeadPaneProjects', 'label' => __( 'Team Tasks & Projects', 'ad-universe-core' ), 'icon' => 'fa-diagram-project' ),
				),
			);
		}

		// Technicians & HR (strictly gated by 'field' and 'hr' + 'technicians' RBAC)
		if ( $can_grp( array( 'admin', 'crm', 'platform' ) ) && $rbac( 'technicians' ) && ( $has( 'field' ) || ( ( in_array( $role, array( 'admin', 'platform' ), true ) || $has_custom_role ) && $has( 'hr' ) ) ) ) {
			$t_items = array();
			if ( $has( 'field' ) && $rbac( 'technicians' ) ) {
				if ( $rbac( 'technicians', 'create' ) ) {
					$t_items['technicians'] = array( 'target' => 'technicians', 'pane' => 'adTechPaneAdd', 'label' => __( 'Add Technician', 'ad-universe-core' ), 'icon' => 'fa-user-plus' );
				}
				$t_items['tech_alloc']  = array( 'target' => 'technicians', 'pane' => 'adTechPaneAllocate', 'label' => __( 'Technicians & Party Allocation', 'ad-universe-core' ), 'icon' => 'fa-map-pin' );
				$t_items['tech_fleet']  = array( 'target' => 'technicians', 'pane' => 'adTechPaneFleet', 'label' => __( 'Live GPS & Attendance', 'ad-universe-core' ), 'icon' => 'fa-location-crosshairs' );
			}
			if ( ( in_array( $role, array( 'admin', 'platform' ), true ) || ( $has_custom_role && $rbac( 'technicians', 'edit' ) ) ) && $has( 'hr' ) ) {
				$t_items['hr']         = array( 'target' => 'hr', 'pane' => 'adHrPanePayroll', 'label' => __( 'Monthly Payroll Calculator', 'ad-universe-core' ), 'icon' => 'fa-calculator' );
				$t_items['hr_leaves']  = array( 'target' => 'hr', 'pane' => 'adHrPaneRequests', 'label' => __( 'HR, Payroll, Leaves & Form 16', 'ad-universe-core' ), 'icon' => 'fa-calendar-minus' );
				$t_items['hr_reg']     = array( 'target' => 'hr', 'pane' => 'adHrPaneRegister', 'label' => __( 'Payroll & Approvals Register', 'ad-universe-core' ), 'icon' => 'fa-list-check' );
			}
			if ( ! empty( $t_items ) ) {
				$groups[] = array( 'label' => __( 'Technicians & HR', 'ad-universe-core' ), 'icon' => 'fa-users-gear', 'items' => $t_items );
			}
		}

		// Purchase, Inventory & Manufacturing (strictly gated by 'orders', 'inventory', and 'manufacturing' + RBAC)
		if ( $can_grp( array( 'admin', 'billing', 'platform' ) ) && ( ( $has( 'orders' ) && $rbac( 'purchase' ) ) || ( $has( 'inventory' ) && $rbac( 'inventory' ) ) || ( $has( 'manufacturing' ) && $rbac( 'manufacturing' ) ) ) ) {
			$pi_items = array();
			if ( $has( 'orders' ) && $rbac( 'purchase' ) ) {
				if ( $rbac( 'purchase', 'create' ) ) {
					$pi_items['purchase']     = array( 'target' => 'purchase', 'pane' => 'adPurPaneDoc', 'label' => __( 'Create Purchase / PO / GRN', 'ad-universe-core' ), 'icon' => 'fa-cart-flatbed' );
					$pi_items['pur_supplier'] = array( 'target' => 'purchase', 'pane' => 'adPurPaneSupplier', 'label' => __( 'Add Supplier', 'ad-universe-core' ), 'icon' => 'fa-truck' );
				}
				$pi_items['pur_list'] = array( 'target' => 'purchase', 'pane' => 'adPurPaneList', 'label' => __( 'Purchase Register', 'ad-universe-core' ), 'icon' => 'fa-table' );
			}
			if ( $has( 'inventory' ) && $rbac( 'inventory' ) ) {
				if ( ( in_array( $role, array( 'admin', 'platform' ), true ) || $has_custom_role ) && $rbac( 'inventory', 'create' ) ) {
					$pi_items['inventory']   = array( 'target' => 'inventory', 'pane' => 'adInvPaneAddSku', 'label' => __( 'Add Inventory SKU', 'ad-universe-core' ), 'icon' => 'fa-plus-square' );
					$pi_items['inv_bom']     = array( 'target' => 'inventory', 'pane' => 'adInvPaneBom', 'label' => __( 'BOM Assembly Voucher', 'ad-universe-core' ), 'icon' => 'fa-cubes' );
				}
				$pi_items['inv_stock']     = array( 'target' => 'inventory', 'pane' => 'adInvPaneStock', 'label' => __( 'Stock Master & Barcodes', 'ad-universe-core' ), 'icon' => 'fa-boxes-stacked' );
				$pi_items['inv_transfer']  = array( 'target' => 'inventory', 'pane' => 'adInvPaneTransfer', 'label' => __( 'Inter-Branch Stock Transfer', 'ad-universe-core' ), 'icon' => 'fa-truck-arrow-right' );
				$pi_items['inv_ledger']    = array( 'target' => 'inventory', 'pane' => 'adInvPaneLedger', 'label' => __( 'Stock Movement Ledger', 'ad-universe-core' ), 'icon' => 'fa-book-journal-whills' );
				$pi_items['inv_emp_issue'] = array( 'target' => 'inventory', 'pane' => 'adInvPaneEmpIssue', 'label' => __( 'Issue / Return Emp Stock', 'ad-universe-core' ), 'icon' => 'fa-dolly' );
				$pi_items['inv_emp_list']  = array( 'target' => 'inventory', 'pane' => 'adInvPaneEmpList', 'label' => __( 'Employee Stock Challans', 'ad-universe-core' ), 'icon' => 'fa-clipboard-list' );
				$pi_items['inv_approve']   = array( 'target' => 'inventory', 'pane' => 'adInvPaneApprovals', 'label' => __( 'Technician Part Approvals', 'ad-universe-core' ), 'icon' => 'fa-check-double' );
			}
			if ( $has( 'manufacturing' ) && $rbac( 'manufacturing' ) ) {
				if ( $rbac( 'manufacturing', 'create' ) ) {
					$pi_items['manufacturing'] = array( 'target' => 'manufacturing', 'pane' => 'adMfgPaneBuilder', 'label' => __( 'Manufacturing & Custom BOM', 'ad-universe-core' ), 'icon' => 'fa-gears' );
				}
				$pi_items['mfg_list'] = array( 'target' => 'manufacturing', 'pane' => 'adMfgPaneList', 'label' => __( 'Production Orders & Checklist', 'ad-universe-core' ), 'icon' => 'fa-industry' );
			}
			if ( ! empty( $pi_items ) ) {
				$groups[] = array( 'label' => __( 'Purchase, Inventory & Mfg', 'ad-universe-core' ), 'icon' => 'fa-boxes-stacked', 'items' => $pi_items );
			}
		}

		// Billing & Accounts (strictly gated by 'billing' and 'accounts' + RBAC)
		if ( $can_grp( array( 'admin', 'billing', 'platform' ) ) && ( ( $has( 'billing' ) && $rbac( 'billing' ) ) || ( $has( 'reports' ) && $rbac( 'accounts' ) ) ) ) {
			$ba_items = array();
			if ( $has( 'billing' ) && $rbac( 'billing' ) ) {
				if ( $rbac( 'billing', 'create' ) ) {
					$ba_items['billing'] = array( 'target' => 'billing', 'pane' => 'adBillPaneCreate', 'label' => __( 'Create GST Invoice / Quote', 'ad-universe-core' ), 'icon' => 'fa-file-invoice-dollar' );
				}
				$ba_items['bill_list'] = array( 'target' => 'billing', 'pane' => 'adBillPaneList', 'label' => __( 'Invoices, Held Bills & Print', 'ad-universe-core' ), 'icon' => 'fa-receipt' );
			}
			if ( $has( 'reports' ) && $rbac( 'accounts' ) ) {
				$ba_items['accounts']   = array( 'target' => 'accounts', 'pane' => 'adAccPaneKpi', 'label' => __( 'GSTR & P&L Summary', 'ad-universe-core' ), 'icon' => 'fa-scale-balanced' );
				$ba_items['acc_post']   = array( 'target' => 'accounts', 'pane' => 'adAccPanePost', 'label' => __( 'Post Journal / Expense', 'ad-universe-core' ), 'icon' => 'fa-pen-nib' );
				$ba_items['acc_ledger'] = array( 'target' => 'accounts', 'pane' => 'adAccPaneLedger', 'label' => __( 'Day Book & Bank Reconcile', 'ad-universe-core' ), 'icon' => 'fa-book' );
			}
			if ( ! empty( $ba_items ) ) {
				$groups[] = array( 'label' => __( 'Billing & Accounts', 'ad-universe-core' ), 'icon' => 'fa-file-invoice-dollar', 'items' => $ba_items );
			}
		}

		// Settings, Store & Admin (strictly gated by individual feature flags & 'settings' RBAC)
		if ( in_array( $role, array( 'admin', 'platform' ), true ) || ( $has_custom_role && $rbac( 'settings' ) ) ) {
			$adm_items = array();
			if ( $has( 'notifications' ) ) {
				$adm_items['integrations']  = array( 'target' => 'integrations', 'pane' => 'adIntPaneMessaging', 'label' => __( 'Email SMTP, SMS & WhatsApp API', 'ad-universe-core' ), 'icon' => 'fa-plug' );
				$adm_items['int_webhooks']  = array( 'target' => 'integrations', 'pane' => 'adIntPaneWebhooks', 'label' => __( 'Google & FB Lead Webhooks', 'ad-universe-core' ), 'icon' => 'fa-bolt' );
			}
			if ( $has( 'website' ) || $has( 'billing' ) ) {
				$adm_items['settings_ecom'] = array( 'target' => 'settings_ecom', 'pane' => 'adSetPaneCompany', 'label' => __( 'Print, Razorpay, SEO & QR', 'ad-universe-core' ), 'icon' => 'fa-gear' );
			}
			if ( $has( 'loyalty' ) ) {
				$adm_items['set_loyalty']   = array( 'target' => 'settings_ecom', 'pane' => 'adSetPaneLoyalty', 'label' => __( 'Loyalty Points Wallet', 'ad-universe-core' ), 'icon' => 'fa-award' );
			}
			if ( $has( 'webshop' ) ) {
				$adm_items['set_webshop']   = array( 'target' => 'settings_ecom', 'pane' => 'adSetPaneWebOrders', 'label' => __( 'Online Webshop Orders', 'ad-universe-core' ), 'icon' => 'fa-store' );
			}
			$adm_items['support_sub']  = array( 'target' => 'support_sub', 'pane' => 'adSupPanePlan', 'label' => __( 'My Plan & Quotas', 'ad-universe-core' ), 'icon' => 'fa-life-ring' );
			$adm_items['sup_new']      = array( 'target' => 'support_sub', 'pane' => 'adSupPaneNew', 'label' => __( 'Submit Support / Custom Req', 'ad-universe-core' ), 'icon' => 'fa-headset' );
			$adm_items['sup_list']     = array( 'target' => 'support_sub', 'pane' => 'adSupPaneList', 'label' => __( 'Support Tickets List', 'ad-universe-core' ), 'icon' => 'fa-comments' );
			if ( in_array( $role, array( 'admin', 'platform' ), true ) ) {
				$adm_items['system']       = array( 'target' => 'system', 'pane' => 'adSysPaneCreateUser', 'label' => __( 'Staff & Seat Quotas', 'ad-universe-core' ), 'icon' => 'fa-user-lock' );
				if ( AD_Universe_Security::is_company_hq_or_admin_scope( $role ) ) {
					$adm_items['sys_branches'] = array( 'target' => 'system', 'pane' => 'adSysPaneBranches', 'label' => __( 'Branches & HQ Hierarchy', 'ad-universe-core' ), 'icon' => 'fa-code-branch' );
				}
				$adm_items['sys_roles']    = array( 'target' => 'system', 'pane' => 'adSysPaneRoles', 'label' => __( 'Custom Roles & RBAC', 'ad-universe-core' ), 'icon' => 'fa-user-shield' );
				$adm_items['sys_perms']    = array( 'target' => 'system', 'pane' => 'adSysPanePerms', 'label' => __( 'User Matrix & Snapshot', 'ad-universe-core' ), 'icon' => 'fa-shield-halved' );
			}

			if ( ! empty( $adm_items ) ) {
				$groups[] = array( 'label' => __( 'Store, Settings & Admin', 'ad-universe-core' ), 'icon' => 'fa-store', 'items' => $adm_items );
			}
		}

		return $groups;
	}
}
