<?php
/**
 * Service dispatch dashboard, rendered with the office workspace's scoped records.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$timezone = function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'UTC' );
$now = new DateTimeImmutable( 'now', $timezone );
$today = $now->format( 'Y-m-d' );
$tomorrow = $now->modify( '+1 day' )->format( 'Y-m-d' );
$yesterday = $now->modify( '-1 day' )->format( 'Y-m-d' );
$format_ticket = static fn( string $t ): string => AD_Universe_Portal_UI::format_short_ticket( $t );
$clean_issue_desc = static fn( string $s ): string => AD_Universe_Portal_UI::clean_issue_text( $s );
$infer_appliance_cat = static function ( array $row ): string {
	$cat = trim( (string) ( $row['dispatch_category'] ?? '' ) );
	if ( '' !== $cat ) {
		return $cat;
	}
	$txt = strtolower( (string) ( $row['problem_category'] ?? '' ) . ' ' . (string) ( $row['problem_description'] ?? '' ) );
	if ( str_contains( $txt, 'geyser' ) ) return 'Gas / Electric Geyser';
	if ( str_contains( $txt, 'washing' ) ) return 'Washing Machine';
	if ( preg_match( '/\b(ac|split\s*ac|air\s*cond)/i', $txt ) ) return 'Split AC';
	if ( str_contains( $txt, 'softener' ) ) return 'Water Softener';
	return trim( (string) ( $row['problem_category'] ?? 'RO Purifier' ) ) ?: 'RO Purifier';
};
$to_stamp = static function ( $date, DateTimeZone $zone ): ?int {
	if ( empty( $date ) || 0 === strpos( (string) $date, '0000-00-00' ) ) {
		return null;
	}
	try {
		return ( new DateTimeImmutable( (string) $date, $zone ) )->getTimestamp();
	} catch ( Exception $error ) {
		return null;
	}
};
$utc = new DateTimeZone( 'UTC' );
$stages = array(
	'new'      => array( 'New', 'fa-file-lines', array( 'New', 'Open', 'Pending' ) ),
	'assigned' => array( 'Assigned', 'fa-user-check', array( 'Assigned', 'Accepted' ) ),
	'working'  => array( 'In Progress', 'fa-gear', array( 'On the Way', 'En Route', 'Arrived', 'In Repair', 'In Progress', 'On Hold' ) ),
	'otp'      => array( 'OTP Pending', 'fa-shield-halved', array( 'Work Completed', 'OTP Pending' ) ),
	'done'     => array( 'Completed', 'fa-circle-check', array( 'OTP Verified', 'Closed', 'Completed' ) ),
);
$lanes = array_fill_keys( array_keys( $stages ), array() );
$counts_today = array_fill_keys( array_keys( $stages ), 0 );
$parts_by_ticket = array_fill_keys( array_column( $part_subs, 'complaint_id' ), true );
$today_total = 0;
$yesterday_total = 0;
$sla_total = 0;
$sla_ok = 0;
$areas = array();
$assigned = array();
$queue = array();
$schedule = array();

foreach ( $complaints as $job ) {
	$job_id = (int) $job['id'];
	$status = (string) $job['status'];
	$created = substr( (string) $job['created_at'], 0, 10 );
	$today_total += (int) ( $created === $today );
	$yesterday_total += (int) ( $created === $yesterday );
	if ( 'Cancelled' === $status ) {
		continue;
	}

	$stage = 'working';
	foreach ( $stages as $key => $definition ) {
		if ( in_array( $status, $definition[2], true ) ) {
			$stage = $key;
			break;
		}
	}
	$fields = json_decode( (string) ( $job['custom_fields_json'] ?? '{}' ), true );
	$fields = is_array( $fields ) ? $fields : array();
	$job['stage'] = $stage;
	$job['area'] = trim( (string) ( $job['dispatch_area'] ?? '' ) );
	$job['customer'] = (string) ( $job['dispatch_customer'] ?? '' );
	$job['created_date'] = $created;
	$job['scheduled_date'] = (string) ( $fields['schedule_date'] ?? '' );
	$job['scheduled_time'] = (string) ( $fields['schedule_slot'] ?? '' );
	$job['estimate'] = is_numeric( $fields['approx_cost'] ?? null ) ? (float) $fields['approx_cost'] : null;
	$job['has_parts'] = isset( $parts_by_ticket[ $job_id ] );
	$job['due'] = $to_stamp( $job['sla_due_at'] ?? '', $utc );
	$completed = $to_stamp( $job['work_completed_at'] ?? $job['closed_at'] ?? '', $timezone );
	if ( null !== $completed && $today === $now->setTimestamp( $completed )->format( 'Y-m-d' ) && null !== $job['due'] ) {
		++$sla_total;
		$sla_ok += (int) ( $completed <= $job['due'] );
	}

	$lanes[ $stage ][] = $job;
	if ( $created === $today ) {
		++$counts_today[ $stage ];
	}
	if ( $job['area'] !== '' ) {
		$areas[ $job['area'] ] = ( $areas[ $job['area'] ] ?? 0 ) + 1;
	}
	if ( ! empty( $job['technician_id'] ) ) {
		$assigned[ (int) $job['technician_id'] ][] = $job;
	} elseif ( in_array( $status, array( 'New', 'Open', 'Pending', 'Assigned' ), true ) ) {
		$queue[] = $job;
	}
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $job['scheduled_date'] ) ) {
		$schedule[] = $job;
	}
}

ksort( $areas, SORT_NATURAL | SORT_FLAG_CASE );
$priority = array( 'Critical' => 0, 'High' => 1, 'Medium' => 2, 'Low' => 3 );
usort( $queue, static fn( $a, $b ) => array( $priority[ $a['priority'] ] ?? 4, $a['due'] ?? PHP_INT_MAX ) <=> array( $priority[ $b['priority'] ] ?? 4, $b['due'] ?? PHP_INT_MAX ) );
usort( $schedule, static fn( $a, $b ) => array( $a['scheduled_date'], $a['scheduled_time'] ?: '99:99' ) <=> array( $b['scheduled_date'], $b['scheduled_time'] ?: '99:99' ) );
$queue_count = count( $queue );
$active_techs = array_values( array_filter( $techs, static fn( $tech ) => 'active' === ( $tech['status'] ?? '' ) && ( ! isset( $tech['is_active'] ) || ! empty( $tech['is_active'] ) ) ) );
$online = count( array_filter( $active_techs, static fn( $tech ) => ! empty( $tech['is_online'] ) ) );
$gps = array_values( array_filter( $active_techs, static fn( $tech ) => is_numeric( $tech['last_lat'] ?? null ) && is_numeric( $tech['last_lng'] ?? null ) && abs( (float) $tech['last_lat'] ) <= 90 && abs( (float) $tech['last_lng'] ) <= 180 ) );

$comp_pins = array();
$cat_counts = array();
foreach ( $complaints as $cp ) {
	$cp_fields = json_decode( (string) ( $cp['custom_fields_json'] ?? '{}' ), true );
	$cp_fields = is_array( $cp_fields ) ? $cp_fields : array();
	$cat_k     = $infer_appliance_cat( $cp );
	if ( '' !== $cat_k ) {
		$cat_counts[ $cat_k ] = ( $cat_counts[ $cat_k ] ?? 0 ) + 1;
	}
	$c_lat = $cp['lat'] ?? $cp['cust_lat'] ?? null;
	$c_lng = $cp['lng'] ?? $cp['cust_lng'] ?? null;
	if ( ! is_numeric( $c_lat ) || ! is_numeric( $c_lng ) ) {
		$coords = AD_Universe_Security::get_area_coordinates( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? 'Vadodara' ) );
		$c_lat  = $coords[0];
		$c_lng  = $coords[1];
	}
	$sched_d = (string) ( $cp_fields['schedule_date'] ?? ( $cp['scheduled_date'] ?? '' ) );
	$comp_pins[] = array(
		'id'          => (int) $cp['id'],
		'ticket'      => $format_ticket( (string) $cp['ticket_no'] ),
		'customer'    => (string) ( $cp['dispatch_customer'] ?? 'Customer' ),
		'mobile'      => (string) ( $cp['cust_mobile'] ?? '' ),
		'address'     => (string) ( $cp['cust_address'] ?? ( $cp['area'] ?? $cp['dispatch_area'] ?? '' ) ),
		'area'        => (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? '' ),
		'category'    => $cat_k,
		'issue'       => $clean_issue_desc( (string) ( $cp['problem_category'] ?? '' ) ),
		'appliance'   => trim( (string) ( $cp['dispatch_brand'] ?? '' ) . ' ' . (string) ( $cp['dispatch_model'] ?? '' ) ) ?: $cat_k,
		'status'      => (string) ( $cp['status'] ?? 'New' ),
		'date'        => substr( (string) ( $cp['created_at'] ?? '' ), 0, 10 ),
		'schedDate'   => $sched_d,
		'techId'      => (int) ( $cp['technician_id'] ?? 0 ),
		'lat'         => (float) $c_lat,
		'lng'         => (float) $c_lng,
	);
}
ksort( $cat_counts, SORT_NATURAL | SORT_FLAG_CASE );

$all_lats = array_merge( array_map( 'floatval', array_column( $gps, 'last_lat' ) ), array_map( 'floatval', array_column( $comp_pins, 'lat' ) ) );
$all_lngs = array_merge( array_map( 'floatval', array_column( $gps, 'last_lng' ) ), array_map( 'floatval', array_column( $comp_pins, 'lng' ) ) );
$latitudes  = ! empty( $all_lats ) ? $all_lats : array( 22.3072 );
$longitudes = ! empty( $all_lngs ) ? $all_lngs : array( 73.1812 );
$plot_position = static function ( float $value, array $coordinates ): float {
	$min = min( $coordinates );
	$max = max( $coordinates );
	return $max === $min ? 50.0 : 12.0 + 76.0 * ( $value - $min ) / ( $max - $min );
};
$pending_svc_cnt = 0;
foreach ( ( $sched_svcs ?? array() ) as $sv_row ) {
	if ( ! in_array( (string) ( $sv_row['status'] ?? '' ), array( 'Completed', 'Cancelled', 'Closed' ), true ) ) {
		++$pending_svc_cnt;
	}
}
$stats = array( array( 'Total Tickets (Today)', 'fa-ticket', (string) $today_total, '', 'today' ) );
foreach ( $stages as $key => $definition ) {
	$stats[] = array( $definition[0], $definition[1], (string) $counts_today[ $key ], $key, $key );
}
$stats[] = array( 'Pending Services', 'fa-calendar-check', (string) $pending_svc_cnt, 'pending-svc', 'services' );
$stats[] = array( 'SLA On-Time', 'fa-clock', $sla_total ? number_format( 100 * $sla_ok / $sla_total, 1 ) . '%' : '—', 'sla', 'sla' );
$empty_text = __( 'No matching tickets', 'ad-universe-core' );
$is_strict_admin = in_array( $portal_role, array( 'admin', 'platform' ), true ) || AD_Universe_Security::is_verified_owner_user( get_current_user_id() ) || ( function_exists( 'get_user_meta' ) && '1' === (string) get_user_meta( get_current_user_id(), '_ad_is_company_admin', true ) );
?>
<section class="ad-erp-panel ad-dispatch<?php echo 'dispatch' === $first_tab ? ' active' : ''; ?>" id="erpTab_dispatch" data-today="<?php echo esc_attr( $today ); ?>" data-tomorrow="<?php echo esc_attr( $tomorrow ); ?>" data-is-strict-admin="<?php echo $is_strict_admin ? '1' : '0'; ?>">
	<div class="ad-dispatch-path"><i class="fa-solid fa-house" aria-hidden="true"></i><span aria-hidden="true">›</span><span><?php esc_html_e( 'Jobs & Tickets', 'ad-universe-core' ); ?></span><span aria-hidden="true">›</span><strong><?php esc_html_e( 'Service Operations & Live Dispatch', 'ad-universe-core' ); ?></strong><?php if ( ! empty( $branch_scope['branch_code'] ) ) : ?><span aria-hidden="true">·</span><span class="ad-status-pill"><?php echo esc_html( (string) $branch_scope['branch_code'] . ' · ' . (string) ( $branch_scope['branch_name'] ?? '' ) ); ?></span><?php endif; ?></div>
	<div class="ad-dispatch-head">
		<div class="ad-dispatch-title">
			<span class="ad-dispatch-title-icon" aria-hidden="true"><i class="fa-solid fa-wrench"></i></span>
			<div><h1><?php esc_html_e( 'Service Operations & Live Dispatch', 'ad-universe-core' ); ?></h1><p data-ad-i18n><?php esc_html_e( 'Manage service requests, technician assignments and field visits.', 'ad-universe-core' ); ?></p></div>
		</div>
		<div class="ad-dispatch-actions">
			<?php if ( $can_dispatch ) : ?>
				<button type="button" class="ad-erp-action" data-dispatch-assign="auto" <?php echo ! $queue || ! $active_techs ? 'disabled' : ''; ?>><i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i><span><?php esc_html_e( 'Auto Dispatch', 'ad-universe-core' ); ?></span></button>
				<button type="button" class="ad-erp-action" data-dispatch-jump="adNewServiceTicket"><i class="fa-solid fa-plus" aria-hidden="true"></i><span><?php esc_html_e( 'New Service Ticket', 'ad-universe-core' ); ?></span></button>
				<button type="button" class="ad-erp-action is-primary" data-dispatch-assign="manual" <?php echo ! $queue || ! $active_techs ? 'disabled' : ''; ?>><i class="fa-solid fa-user-plus" aria-hidden="true"></i><span><?php esc_html_e( 'Assign Technician', 'ad-universe-core' ); ?></span></button>
			<?php endif; ?>
		</div>
	</div>

	<div class="ad-dispatch-kpis">
		<?php foreach ( $stats as $index => $stat ) : ?>
			<button type="button" class="ad-dispatch-kpi <?php echo esc_attr( 'is-' . $stat[3] ); ?>" data-kpi-target="<?php echo esc_attr( $stat[4] ); ?>" onclick="ADERP.clickDispatchKpi && ADERP.clickDispatchKpi('<?php echo esc_js( $stat[4] ); ?>', this)">
				<i class="fa-solid <?php echo esc_attr( $stat[1] ); ?>" aria-hidden="true"></i>
				<div><span data-ad-i18n><?php echo esc_html( __( $stat[0], 'ad-universe-core' ) ); ?></span><strong><?php echo esc_html( $stat[2] ); ?></strong>
				<?php if ( 0 === $index && $yesterday_total ) : ?>
					<small><?php echo esc_html( sprintf( __( '%+d%% vs yesterday', 'ad-universe-core' ), (int) round( 100 * ( $today_total - $yesterday_total ) / $yesterday_total ) ) ); ?></small>
				<?php endif; ?></div>
			</button>
		<?php endforeach; ?>
	</div>

	<div class="ad-dispatch-grid" id="adKanbanBoard" tabindex="-1">
		<form class="ad-dispatch-box ad-dispatch-filters" id="adDispatchFilters">
			<h2><i class="fa-solid fa-filter" aria-hidden="true"></i> <span data-ad-i18n><?php esc_html_e( 'Filter Jobs & Tickets', 'ad-universe-core' ); ?></span></h2>
			<label><span><?php esc_html_e( 'Search tickets', 'ad-universe-core' ); ?></span><input type="search" name="query" placeholder="<?php esc_attr_e( 'Ticket, customer, area…', 'ad-universe-core' ); ?>"></label>
			<fieldset>
				<legend><?php esc_html_e( 'Status', 'ad-universe-core' ); ?></legend>
				<?php foreach ( $stages as $key => $definition ) : ?>
					<label class="ad-dispatch-check"><input type="checkbox" name="status" value="<?php echo esc_attr( $key ); ?>"><span><span data-ad-i18n><?php echo esc_html( __( $definition[0], 'ad-universe-core' ) ); ?></span> (<?php echo (int) count( $lanes[ $key ] ); ?>)</span></label>
				<?php endforeach; ?>
			</fieldset>
			<label><span><?php esc_html_e( 'Date Range', 'ad-universe-core' ); ?></span>
				<select name="period">
					<option value="all"><?php esc_html_e( 'All dates', 'ad-universe-core' ); ?></option>
					<option value="today"><?php esc_html_e( 'Today', 'ad-universe-core' ); ?></option>
					<option value="week"><?php esc_html_e( 'Last 7 days', 'ad-universe-core' ); ?></option>
					<option value="custom"><?php esc_html_e( 'Custom range', 'ad-universe-core' ); ?></option>
				</select>
			</label>
			<div id="adDispatchRange" hidden>
				<label><span><?php esc_html_e( 'From', 'ad-universe-core' ); ?></span><input type="date" name="from"></label>
				<label><span><?php esc_html_e( 'To', 'ad-universe-core' ); ?></span><input type="date" name="to"></label>
			</div>
			<label><span><?php esc_html_e( 'Area / City', 'ad-universe-core' ); ?></span>
				<select name="area">
					<option value=""><?php esc_html_e( 'All areas', 'ad-universe-core' ); ?></option>
					<?php foreach ( $areas as $area => $count ) : ?><option value="<?php echo esc_attr( (string) $area ); ?>"><?php echo esc_html( $area . ' (' . $count . ')' ); ?></option><?php endforeach; ?>
				</select>
			</label>
			<div class="ad-dispatch-filter-actions">
				<button type="submit" class="ad-erp-action is-primary"><i class="fa-solid fa-filter" aria-hidden="true"></i><span><?php esc_html_e( 'Apply Filters', 'ad-universe-core' ); ?></span></button>
				<button type="reset" class="ad-erp-action"><i class="fa-solid fa-arrow-rotate-left" aria-hidden="true"></i><span><?php esc_html_e( 'Reset', 'ad-universe-core' ); ?></span></button>
			</div>
		</form>

		<div class="ad-dispatch-box ad-dispatch-board" aria-label="<?php esc_attr_e( 'Tickets by status', 'ad-universe-core' ); ?>">
			<?php foreach ( $stages as $key => $definition ) : ?>
				<div class="ad-dispatch-lane is-<?php echo esc_attr( $key ); ?>">
					<h2><span data-ad-i18n><?php echo esc_html( __( $definition[0], 'ad-universe-core' ) ); ?></span><span class="ad-dispatch-count"><?php echo (int) count( $lanes[ $key ] ); ?></span></h2>
					<div class="ad-dispatch-lane-body">
						<p class="ad-dispatch-empty" data-ad-i18n <?php echo $lanes[ $key ] ? 'hidden' : ''; ?>><?php echo esc_html( $empty_text ); ?></p>
						<?php foreach ( $lanes[ $key ] as $job ) : ?>
							<?php
							$due_mins = null === $job['due'] ? null : (int) ceil( ( $job['due'] - $now->getTimestamp() ) / 60 );
							$urgency = null === $due_mins ? '' : ( $due_mins <= 0 ? 'danger' : ( $due_mins <= 120 ? 'warn' : 'good' ) );
							$app_name = trim( (string) ( $job['dispatch_brand'] ?? '' ) . ' ' . (string) ( $job['dispatch_model'] ?? '' ) );
							$app_name = $app_name ?: (string) ( $job['dispatch_category'] ?? '' );
							$job_cat  = trim( $infer_appliance_cat( $job ) . ' ' . (string) ( $job['problem_category'] ?? '' ) );
							?>
							<article class="ad-dispatch-ticket" data-job="<?php echo (int) $job['id']; ?>" data-stage="<?php echo esc_attr( $key ); ?>" data-date="<?php echo esc_attr( $job['created_date'] ); ?>" data-area="<?php echo esc_attr( $job['area'] ); ?>" data-category="<?php echo esc_attr( $job_cat ); ?>">
								<div class="ad-dispatch-ticket-top">
									<button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $job['id']; ?>)"><strong><?php echo esc_html( $format_ticket( (string) $job['ticket_no'] ) ); ?></strong></button>
									<?php if ( 'done' === $key ) : ?>
										<span class="ad-dispatch-pill good"><?php esc_html_e( 'Completed', 'ad-universe-core' ); ?></span>
									<?php elseif ( null !== $due_mins ) : ?>
										<span class="ad-dispatch-pill <?php echo esc_attr( $urgency ); ?>"><i class="fa-regular fa-clock" aria-hidden="true"></i> <?php echo esc_html( $due_mins <= 0 ? __( 'SLA overdue', 'ad-universe-core' ) : sprintf( __( 'SLA: %1$dh %2$02dm', 'ad-universe-core' ), intdiv( $due_mins, 60 ), $due_mins % 60 ) ); ?></span>
									<?php endif; ?>
								</div>
								<?php if ( $job['customer'] && ! empty( $job['customer_id'] ) ) : ?>
									<button type="button" class="ad-dispatch-customer" onclick="ADERP.openCustomer360(<?php echo (int) $job['customer_id']; ?>)"><i class="fa-regular fa-user" aria-hidden="true"></i><span><?php echo esc_html( $job['customer'] ); ?></span></button>
								<?php endif; ?>
								<?php if ( $job['area'] ) : ?><div class="ad-dispatch-ticket-line"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span><?php echo esc_html( $job['area'] ); ?></span></div><?php endif; ?>
								<?php if ( $app_name ) : ?><div class="ad-dispatch-ticket-line"><i class="fa-solid fa-box" aria-hidden="true"></i><span><?php echo esc_html( $app_name ); ?></span></div><?php endif; ?>
								<p><?php echo esc_html( $job['problem_category'] ); ?></p>
								<div class="ad-dispatch-ticket-meta">
									<?php if ( $job['has_parts'] ) : ?><span class="ad-dispatch-pill warn"><?php esc_html_e( 'Parts logged', 'ad-universe-core' ); ?></span><?php endif; ?>
									<?php if ( null !== $job['estimate'] ) : ?><span class="ad-dispatch-pill"><?php echo esc_html( sprintf( __( 'Est. ₹%s', 'ad-universe-core' ), number_format( $job['estimate'], 0 ) ) ); ?></span><?php endif; ?>
									<?php if ( ! empty( $job['otp_verified_at'] ) ) : ?><span class="ad-dispatch-pill good"><?php esc_html_e( 'OTP: Verified', 'ad-universe-core' ); ?></span>
									<?php elseif ( 'otp' === $key ) : ?><span class="ad-dispatch-pill warn"><?php esc_html_e( 'OTP: Awaiting', 'ad-universe-core' ); ?></span><?php endif; ?>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<aside class="ad-dispatch-box ad-dispatch-team">
			<header class="ad-dispatch-team-head">
				<div style="min-width:0;">
					<h2><i class="fa-solid fa-people-group" aria-hidden="true"></i> <span data-ad-i18n><?php esc_html_e( 'Live Technicians', 'ad-universe-core' ); ?></span></h2>
					<span class="ad-dispatch-team-online"><?php echo esc_html( sprintf( __( '%1$d online / %2$d total', 'ad-universe-core' ), $online, count( $active_techs ) ) ); ?></span>
				</div>
				<div class="ad-tech-status-switch" id="adDispatchTechStatusSwitch" role="group" aria-label="<?php esc_attr_e( 'Filter technicians', 'ad-universe-core' ); ?>">
					<button type="button" class="cat-chip active" data-tech-online="all" onclick="ADERP.filterDispatchTechs('all', this)"><?php esc_html_e( 'All', 'ad-universe-core' ); ?></button>
					<button type="button" class="cat-chip" data-tech-online="online" onclick="ADERP.filterDispatchTechs('online', this)"><?php esc_html_e( 'Online', 'ad-universe-core' ); ?></button>
					<button type="button" class="cat-chip" data-tech-online="offline" onclick="ADERP.filterDispatchTechs('offline', this)"><?php esc_html_e( 'Offline', 'ad-universe-core' ); ?></button>
				</div>
			</header>
			<?php if ( ! $active_techs ) : ?><p class="ad-dispatch-empty" data-ad-i18n><?php esc_html_e( 'No active technicians', 'ad-universe-core' ); ?></p><?php endif; ?>
			<div class="ad-dispatch-team-list">
				<?php foreach ( $active_techs as $tech ) : ?>
					<?php
					$tech_jobs = $assigned[ (int) $tech['id'] ] ?? array();
					$route = array_values( array_filter( $tech_jobs, static fn( $ticket ) => $ticket['scheduled_date'] === $today ) );
					$closed = count( array_filter( $route, static fn( $ticket ) => 'done' === $ticket['stage'] ) );
					$mobile = preg_replace( '/\D/', '', (string) ( $tech['mobile'] ?? '' ) );
					$whatsapp = 10 === strlen( $mobile ) ? '91' . $mobile : $mobile;
					$words = preg_split( '/\s+/', trim( (string) ( $tech['full_name'] ?? '' ) ), 3 );
					$initials = strtoupper( substr( $words[0] ?? '', 0, 1 ) . substr( $words[1] ?? '', 0, 1 ) );
					$tcats = (string) ( $tech['categories'] ?? $tech['skills'] ?? 'RO Purifier' );
					$is_on = ! empty( $tech['is_online'] );
					?>
					<article class="ad-dispatch-tech" data-tech-id="<?php echo (int) $tech['id']; ?>" data-tech-online="<?php echo $is_on ? 'online' : 'offline'; ?>" data-tech-cats="<?php echo esc_attr( strtolower( $tcats ) ); ?>">
						<div class="ad-dispatch-tech-top">
							<span class="ad-office-mark"><?php echo esc_html( $initials ); ?></span>
							<div><strong><?php echo esc_html( $tech['full_name'] ); ?></strong><small><?php echo esc_html( $tcats ); ?></small></div>
							<span class="ad-dispatch-pill <?php echo $is_on ? 'good' : ''; ?>"><?php echo esc_html( $is_on ? __( 'Online', 'ad-universe-core' ) : __( 'Offline', 'ad-universe-core' ) ); ?></span>
						</div>
						<div class="ad-dispatch-tech-tools">
							<?php if ( $mobile ) : ?>
								<a class="ad-erp-action" href="tel:+<?php echo esc_attr( $whatsapp ); ?>" aria-label="<?php esc_attr_e( 'Call technician', 'ad-universe-core' ); ?>"><i class="fa-solid fa-phone" aria-hidden="true"></i></a>
								<a class="ad-erp-action" href="https://wa.me/<?php echo esc_attr( $whatsapp ); ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></a>
							<?php endif; ?>
							<?php if ( $route ) : ?><div class="ad-dispatch-completion"><small><?php esc_html_e( 'Completion', 'ad-universe-core' ); ?></small><progress value="<?php echo (int) $closed; ?>" max="<?php echo (int) count( $route ); ?>" aria-label="<?php esc_attr_e( 'Scheduled jobs completed', 'ad-universe-core' ); ?>"></progress></div><?php endif; ?>
						</div>
						<div class="ad-dispatch-tech-route"><strong><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?php echo esc_html( sprintf( __( 'Today’s routes (%d)', 'ad-universe-core' ), count( $route ) ) ); ?></strong>
							<?php foreach ( $route as $ticket ) : ?><div><span><?php echo esc_html( $format_ticket( (string) $ticket['ticket_no'] ) ); ?></span><span><?php echo esc_html( $ticket['status'] ); ?></span></div><?php endforeach; ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</aside>

		<div class="ad-dispatch-bottom">
			<section class="ad-dispatch-box ad-dispatch-route" id="adDispatchMapCard">
				<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">
					<h2 style="margin:0;"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <span data-ad-i18n><?php esc_html_e( 'Live Dispatch Map — Tech GPS & Complaints', 'ad-universe-core' ); ?></span></h2>
					<button type="button" class="cat-chip active" onclick="ADERP.openDispatchMapModal()"><?php esc_html_e( 'Expand Map ↗', 'ad-universe-core' ); ?></button>
				</div>
				<div class="ad-dispatch-map" id="adDispatchMiniMapWrap" role="button" tabindex="0" onclick="if(!event.target.closest('button,a,.leaflet-control,.leaflet-popup'))ADERP.openDispatchMapModal()" aria-label="<?php esc_attr_e( 'Open full-screen interactive dispatch map', 'ad-universe-core' ); ?>">
					<div id="adDispatchMiniGoogleMap" class="ad-gmaps-mini-host"></div>
					<div class="ad-gmaps-pin-overlay ad-mini-pin-fallback" id="adDispatchMiniPinFallback">
						<?php foreach ( array_slice( $comp_pins, 0, 14 ) as $cpin ) : ?>
							<button type="button" class="ad-dispatch-pin is-complaint" style="<?php echo esc_attr( sprintf( 'left:%.2F%%;top:%.2F%%', $plot_position( (float) $cpin['lng'], $longitudes ), 100 - $plot_position( (float) $cpin['lat'], $latitudes ) ) ); ?>" title="<?php echo esc_attr( $cpin['ticket'] . ' · ' . $cpin['customer'] . ' (' . $cpin['area'] . ')' ); ?>" onclick="event.stopPropagation();ADERP.openDispatchMapModal(<?php echo (int) $cpin['id']; ?>)"><i class="fa-solid fa-house" aria-hidden="true"></i></button>
						<?php endforeach; ?>
						<?php foreach ( $gps as $tech ) : ?>
							<button type="button" class="ad-dispatch-pin is-tech" style="<?php echo esc_attr( sprintf( 'left:%.2F%%;top:%.2F%%', $plot_position( (float) $tech['last_lng'], $longitudes ), 100 - $plot_position( (float) $tech['last_lat'], $latitudes ) ) ); ?>" title="<?php echo esc_attr( 'Live Tech: ' . $tech['full_name'] ); ?>" onclick="event.stopPropagation();ADERP.openDispatchMapModal(0, <?php echo (int) $tech['id']; ?>)"><i class="fa-solid fa-motorcycle" aria-hidden="true"></i></button>
						<?php endforeach; ?>
					</div>
					<small><?php echo esc_html( count( $comp_pins ) . ' complaints + ' . count( $gps ) . ' live bike pins • Pan/Zoom/Click' ); ?></small>
				</div>
			</section>

			<section class="ad-dispatch-box ad-dispatch-schedule">
				<h2><i class="fa-regular fa-calendar" aria-hidden="true"></i> <span data-ad-i18n><?php esc_html_e( 'Service Schedule', 'ad-universe-core' ); ?></span></h2>
				<label class="ad-dispatch-date"><span><?php esc_html_e( 'Schedule date', 'ad-universe-core' ); ?></span><input type="date" id="adDispatchScheduleDate" value="<?php echo esc_attr( $today ); ?>"></label>
				<ul class="ad-dispatch-schedule-list">
					<?php foreach ( $schedule as $job ) : ?>
						<li data-visit-date="<?php echo esc_attr( $job['scheduled_date'] ); ?>" <?php echo $job['scheduled_date'] !== $today ? 'hidden' : ''; ?>>
							<time><?php echo esc_html( $job['scheduled_time'] ?: '—' ); ?></time>
							<div><strong><?php echo esc_html( $format_ticket( (string) $job['ticket_no'] ) ); ?></strong><?php if ( $job['customer'] ) : ?><br><small><?php echo esc_html( $job['customer'] ); ?></small><?php endif; ?></div>
							<i class="fa-regular fa-circle-check is-<?php echo esc_attr( $job['stage'] ); ?>" aria-label="<?php echo esc_attr( $job['status'] ); ?>"></i>
						</li>
					<?php endforeach; ?>
				</ul>
				<p class="ad-dispatch-empty" data-ad-i18n id="adDispatchNoSchedule" <?php echo in_array( $today, array_column( $schedule, 'scheduled_date' ), true ) ? 'hidden' : ''; ?>><?php esc_html_e( 'No visits scheduled for this date.', 'ad-universe-core' ); ?></p>
			</section>

			<section class="ad-dispatch-box ad-dispatch-queue">
				<h2><i class="fa-solid fa-layer-group" aria-hidden="true"></i> <span data-ad-i18n><?php esc_html_e( 'Dispatch Queue', 'ad-universe-core' ); ?></span> <small id="adDispatchQueueCount">(<?php echo (int) $queue_count; ?>)</small></h2>
				<?php if ( $queue ) : ?>
					<div class="ad-dispatch-queue-table">
						<table>
							<thead><tr><th scope="col"><?php esc_html_e( 'Ticket No.', 'ad-universe-core' ); ?></th><th scope="col"><?php esc_html_e( 'Customer', 'ad-universe-core' ); ?></th><th scope="col"><?php esc_html_e( 'Area', 'ad-universe-core' ); ?></th><th scope="col"><?php esc_html_e( 'Priority', 'ad-universe-core' ); ?></th><?php if ( $can_dispatch && $active_techs ) : ?><th scope="col"><?php esc_html_e( 'Action', 'ad-universe-core' ); ?></th><?php endif; ?></tr></thead>
							<tbody>
								<?php foreach ( $queue as $job ) : ?><tr data-queue-job-id="<?php echo (int) $job['id']; ?>">
									<td><?php echo esc_html( $format_ticket( (string) $job['ticket_no'] ) ); ?></td>
									<td><?php if ( $job['customer'] && ! empty( $job['customer_id'] ) ) : ?><button type="button" class="ad-dispatch-customer" onclick="ADERP.openCustomer360(<?php echo (int) $job['customer_id']; ?>)"><?php echo esc_html( $job['customer'] ); ?></button><?php else : ?>—<?php endif; ?></td>
									<td><?php echo esc_html( $job['area'] ?: '—' ); ?></td>
									<td><?php $j_prio = (string) ( $job['priority'] ?? 'Medium' ); ?><span class="ad-dispatch-pill <?php echo esc_attr( ( $priority[ $j_prio ] ?? 4 ) < 2 ? 'danger' : 'warn' ); ?>"><?php echo esc_html( $j_prio ); ?></span></td>
									<?php if ( $can_dispatch && $active_techs ) : ?><td><button type="button" class="ad-erp-action is-primary" data-dispatch-assign="<?php echo (int) $job['id']; ?>" data-job-category="<?php echo esc_attr( trim( $infer_appliance_cat( $job ) . ' ' . (string) ( $job['problem_category'] ?? '' ) ) ); ?>"><?php esc_html_e( 'Assign', 'ad-universe-core' ); ?></button></td><?php endif; ?>
								</tr><?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php else : ?><p class="ad-dispatch-empty" data-ad-i18n><?php esc_html_e( 'No unassigned tickets.', 'ad-universe-core' ); ?></p><?php endif; ?>
			</section>
		</div>
	</div>

	<section class="ad-dispatch-box ad-dispatch-complaints" id="adDispatchComplaints" aria-labelledby="adDispatchComplaintsHeading">
		<div class="ad-dispatch-complaints-head">
			<div>
				<h2 id="adDispatchComplaintsHeading" tabindex="-1"><i class="fa-solid fa-ticket" aria-hidden="true"></i> <span data-ad-i18n><?php esc_html_e( 'All Complaints, Search & 6-Digit OTP Verification', 'ad-universe-core' ); ?></span></h2>
				<p data-ad-i18n><?php esc_html_e( 'Search any complaint below by ticket no., customer, mobile, area or issue, open Customer 360, or verify 6-digit OTP directly.', 'ad-universe-core' ); ?></p>
			</div>
			<div class="ad-dispatch-complaints-tools ad-dispatch-compact-filters">
				<input type="search" id="adDispatchComplaintSearch" class="ad-filter-compact-search" aria-label="<?php esc_attr_e( 'Search complaints', 'ad-universe-core' ); ?>" placeholder="<?php esc_attr_e( 'Search ticket, customer, mobile…', 'ad-universe-core' ); ?>">
				<select id="adDispatchCmpAreaFilter" class="clean-input compact-sel ad-filter-area-box" onchange="ADERP.applyDispatchBottomMultiFilter()" aria-label="<?php esc_attr_e( 'Filter by Area', 'ad-universe-core' ); ?>">
					<option value=""><?php esc_html_e( 'All Areas', 'ad-universe-core' ); ?></option>
					<?php foreach ( $areas as $area => $cnt ) : ?><option value="<?php echo esc_attr( strtolower( (string) $area ) ); ?>"><?php echo esc_html( $area . ' (' . $cnt . ')' ); ?></option><?php endforeach; ?>
				</select>
				<select id="adDispatchCmpCatFilter" class="clean-input compact-sel ad-filter-cat-box" onchange="ADERP.applyDispatchBottomMultiFilter()" aria-label="<?php esc_attr_e( 'Filter by Appliance or Category', 'ad-universe-core' ); ?>">
					<option value=""><?php esc_html_e( 'All Appliances', 'ad-universe-core' ); ?></option>
					<?php foreach ( $cat_counts as $ck => $cc ) : ?><option value="<?php echo esc_attr( strtolower( (string) $ck ) ); ?>"><?php echo esc_html( $ck . ' (' . $cc . ')' ); ?></option><?php endforeach; ?>
				</select>
				<div class="ad-date-pair" aria-label="<?php esc_attr_e( 'Date range filters', 'ad-universe-core' ); ?>">
					<input type="date" id="adDispatchCmpFromFilter" class="clean-input compact-sel ad-date-mini" title="<?php esc_attr_e( 'From Date', 'ad-universe-core' ); ?>" onchange="ADERP.applyDispatchBottomMultiFilter()" aria-label="<?php esc_attr_e( 'From Date', 'ad-universe-core' ); ?>">
					<span aria-hidden="true">–</span>
					<input type="date" id="adDispatchCmpToFilter" class="clean-input compact-sel ad-date-mini" title="<?php esc_attr_e( 'To Date', 'ad-universe-core' ); ?>" onchange="ADERP.applyDispatchBottomMultiFilter()" aria-label="<?php esc_attr_e( 'To Date', 'ad-universe-core' ); ?>">
				</div>
				<div class="ad-dispatch-complaints-chips" role="group" aria-label="<?php esc_attr_e( 'Filter complaints by status', 'ad-universe-core' ); ?>">
					<button type="button" class="cat-chip active" data-dispatch-cmp-status="all"><?php esc_html_e( 'All', 'ad-universe-core' ); ?></button>
					<button type="button" class="cat-chip" data-dispatch-cmp-status="New"><?php esc_html_e( 'New', 'ad-universe-core' ); ?></button>
					<button type="button" class="cat-chip" data-dispatch-cmp-status="Assigned"><?php esc_html_e( 'Assigned', 'ad-universe-core' ); ?></button>
					<button type="button" class="cat-chip" data-dispatch-cmp-status="In Repair"><?php esc_html_e( 'In Progress', 'ad-universe-core' ); ?></button>
					<button type="button" class="cat-chip" data-dispatch-cmp-status="Work Completed"><?php esc_html_e( 'OTP Pending', 'ad-universe-core' ); ?></button>
					<button type="button" class="cat-chip" data-dispatch-cmp-status="Completed"><?php esc_html_e( 'Completed', 'ad-universe-core' ); ?></button>
				</div>
			</div>
		</div>
		<div class="ad-table-scroll">
			<table class="ad-erp-table is-compact" id="adDispatchComplaintsTable">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Ticket No.', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Customer (360)', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Area / Zone', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Appliance & Issue', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Technician', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Priority', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Status & 6-Digit OTP', 'ad-universe-core' ); ?></th>
						<th><?php esc_html_e( 'Update / Verify OTP', 'ad-universe-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $complaints ) ) : ?>
						<tr><td colspan="8"><?php esc_html_e( 'No complaints recorded yet.', 'ad-universe-core' ); ?></td></tr>
					<?php else : ?>
						<?php
						$tech_by_id = array();
						foreach ( $techs as $tr ) {
							$tech_by_id[ (int) $tr['id'] ] = (string) $tr['full_name'];
						}
						foreach ( $complaints as $cp ) :
							$cp_cf   = json_decode( (string) ( $cp['custom_fields_json'] ?? '{}' ), true ) ?: array();
							$cp_cust = null;
							foreach ( $customers as $cu ) {
								if ( (int) $cu['id'] === (int) ( $cp['customer_id'] ?? 0 ) ) {
									$cp_cust = $cu;
									break;
								}
							}
							$cp_app_label = '';
							foreach ( $data['appliances'] ?? array() as $ap_row ) {
								if ( (int) $ap_row['id'] === (int) ( $cp['appliance_id'] ?? 0 ) ) {
									$cp_app_label = trim( (string) $ap_row['brand'] . ' ' . (string) $ap_row['model_name'] );
									break;
								}
							}
							$cp_area      = trim( (string) ( $cp['area'] ?? $cp['dispatch_area'] ?? $cp_cf['area'] ?? ( $cp_cust['area'] ?? '' ) ) );
							$cp_tech_name = $tech_by_id[ (int) ( $cp['technician_id'] ?? 0 ) ] ?? '';
							$cp_status    = (string) ( $cp['status'] ?? 'New' );
							$cp_cat_val   = $infer_appliance_cat( $cp );
							$cp_tkt_short = $format_ticket( (string) $cp['ticket_no'] );
							$cp_issue_cat = $clean_issue_desc( (string) ( $cp['problem_category'] ?? 'Service' ) ) ?: 'Service';
							$cp_issue_txt = $clean_issue_desc( (string) ( $cp['problem_description'] ?? '' ) );
							$cp_cdate     = substr( (string) ( $cp['created_at'] ?? '' ), 0, 10 );
							$cp_search    = strtolower(
								implode(
									' ',
									array(
										$cp_tkt_short,
										(string) ( $cp_cust['full_name'] ?? '' ),
										(string) ( $cp_cust['customer_code'] ?? '' ),
										(string) ( $cp_cust['mobile'] ?? '' ),
										$cp_area,
										(string) ( $cp_cust['city'] ?? '' ),
										$cp_app_label,
										$cp_cat_val,
										(string) ( $cp['source'] ?? 'CRM' ),
										(string) ( $cp['service_type'] ?? '' ),
										$cp_issue_cat,
										$cp_issue_txt,
										$cp_tech_name,
										$cp_status,
									)
								)
							);
							?>
							<tr data-dispatch-job-id="<?php echo (int) $cp['id']; ?>" data-dispatch-cmp-status="<?php echo esc_attr( $cp_status ); ?>" data-area="<?php echo esc_attr( strtolower( $cp_area ) ); ?>" data-category="<?php echo esc_attr( strtolower( trim( $cp_cat_val . ' ' . $cp_issue_cat ) ) ); ?>" data-date="<?php echo esc_attr( $cp_cdate ); ?>" data-search="<?php echo esc_attr( $cp_search ); ?>">
								<td>
									<div class="ad-ticket-inline">
										<button type="button" class="ad-ticket-link-btn" onclick="ADERP.openComplaintDetail(<?php echo (int) $cp['id']; ?>)"><strong><?php echo esc_html( $cp_tkt_short ); ?></strong></button>
										<span class="ad-dispatch-pill"><?php echo esc_html( (string) ( $cp['source'] ?? 'CRM' ) ); ?></span>
									</div>
								</td>
								<td>
									<?php if ( $cp_cust ) : ?>
										<button type="button" class="ad-dispatch-customer" onclick="ADERP.openCustomer360(<?php echo (int) $cp_cust['id']; ?>)">
											<i class="fa-regular fa-user" aria-hidden="true"></i>
											<span><?php echo esc_html( (string) $cp_cust['full_name'] ); ?></span>
										</button>
										<small class="ad-compact-sub"><?php echo esc_html( (string) ( $cp_cust['mobile'] ?? '' ) ); ?></small>
									<?php else : ?>
										—
									<?php endif; ?>
								</td>
								<td>
									<span class="ad-dispatch-pill"><?php echo esc_html( $cp_area ?: '—' ); ?></span>
								</td>
								<td>
									<div class="ad-issue-cell">
										<strong><?php echo esc_html( $cp_app_label ?: $cp_cat_val ); ?></strong> · <span><?php echo esc_html( $cp_issue_cat ); ?></span>
										<?php if ( '' !== $cp_issue_txt && strtolower( $cp_issue_txt ) !== strtolower( $cp_issue_cat ) ) : ?>
											<small class="ad-compact-sub" title="<?php echo esc_attr( $cp_issue_txt ); ?>"><?php echo esc_html( mb_strimwidth( $cp_issue_txt, 0, 48, '…' ) ); ?></small>
										<?php endif; ?>
									</div>
								</td>
								<td class="ad-dispatch-cmp-tech">
									<?php if ( $cp_tech_name ) : ?>
										<span><?php echo esc_html( $cp_tech_name ); ?></span>
									<?php else : ?>
										<span class="ad-dispatch-pill warn"><?php esc_html_e( 'Unassigned', 'ad-universe-core' ); ?></span>
									<?php endif; ?>
								</td>
								<td><span class="ad-dispatch-pill <?php echo esc_attr( ( $priority[ $cp['priority'] ?? 'Medium' ] ?? 2 ) < 2 ? 'danger' : 'warn' ); ?>"><?php echo esc_html( (string) ( $cp['priority'] ?? 'Medium' ) ); ?></span></td>
								<td class="ad-dispatch-cmp-status">
									<?php $is_otp_closed_locked = ( 'Closed' === $cp_status && ! empty( $cp['otp_verified_at'] ) ); ?>
									<span class="ad-status-pill"><?php echo esc_html( $cp_status ); ?></span>
									<?php if ( ! empty( $cp['completion_otp'] ) ) : ?>
										<small class="ad-compact-otp">OTP: <strong><?php echo esc_html( (string) $cp['completion_otp'] ); ?></strong></small>
									<?php endif; ?>
									<?php if ( $is_otp_closed_locked ) : ?>
										<small class="ad-lock-pill"><i class="fa-solid fa-lock" aria-hidden="true"></i> <span><?php esc_html_e( 'Verified & Locked', 'ad-universe-core' ); ?></span></small>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( $can_dispatch ) : ?>
										<form class="ad-inline-form <?php echo $is_otp_closed_locked ? 'is-otp-locked' : ''; ?>" onsubmit="return ADERP.submitComplaintStatus(event, this)">
											<input type="hidden" name="complaint_id" value="<?php echo esc_attr( (string) $cp['id'] ); ?>">
											<select name="status" class="clean-input compact-sel" <?php disabled( $is_otp_closed_locked, true ); ?>>
												<?php foreach ( array( 'New', 'Assigned', 'Accepted', 'On the Way', 'En Route', 'Arrived', 'In Repair', 'Work Completed', 'OTP Verified', 'Completed', 'Closed' ) as $st ) : ?>
													<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $cp_status, $st ); ?>><?php echo esc_html( $st ); ?></option>
												<?php endforeach; ?>
											</select>
											<input type="text" name="otp" class="clean-input ad-otp-wide-input" placeholder="<?php esc_attr_e( '6-Digit OTP', 'ad-universe-core' ); ?>" maxlength="6" <?php disabled( $is_otp_closed_locked, true ); ?>>
											<button type="submit" class="cat-chip active" <?php disabled( $is_otp_closed_locked, true ); ?>><?php esc_html_e( 'Update', 'ad-universe-core' ); ?></button>
											<?php if ( $is_strict_admin ) : ?>
												<button type="button" class="cat-chip ad-reopen-btn" <?php echo $is_otp_closed_locked ? '' : 'hidden'; ?> onclick="ADERP.reopenComplaint(<?php echo (int) $cp['id']; ?>, this)">
													<i class="fa-solid fa-unlock" aria-hidden="true"></i> <span><?php esc_html_e( 'Reopen Ticket', 'ad-universe-core' ); ?></span>
												</button>
											<?php endif; ?>
										</form>
									<?php else : ?>
										<small><?php echo esc_html( (string) ( $cp['sla_due_at'] ?? '—' ) ); ?></small>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>

	<div class="ad-dispatch-footer">
		<button type="button" class="ad-erp-action" data-dispatch-jump="adNewServiceTicket"><i class="fa-solid fa-plus" aria-hidden="true"></i><span><?php esc_html_e( 'Create New Service Ticket', 'ad-universe-core' ); ?></span></button>
		<button type="button" class="ad-erp-action is-primary" data-dispatch-jump="adJobQueueHeading"><span><?php esc_html_e( 'Manage ticket status & OTP', 'ad-universe-core' ); ?></span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
	</div>
	<?php if ( $can_dispatch && $active_techs ) : ?>
		<dialog class="ad-dispatch-dialog" id="adDispatchAssign" aria-labelledby="adDispatchAssignTitle">
			<form onsubmit="return ADERP.submitDispatchAssign(event, this)">
				<header><h2 id="adDispatchAssignTitle"><?php esc_html_e( 'Assign Technician', 'ad-universe-core' ); ?></h2><button type="button" class="ad-erp-action" data-dispatch-close aria-label="<?php esc_attr_e( 'Close', 'ad-universe-core' ); ?>">×</button></header>
				<p id="adDispatchAutoHelp" data-ad-i18n hidden><?php esc_html_e( 'Suggested by service area, online status and active workload. Confirm to save the assignment.', 'ad-universe-core' ); ?></p>
				<label><span><?php esc_html_e( 'Ticket', 'ad-universe-core' ); ?></span><select name="complaint_id" id="adDispatchAssignTicketSel" onchange="ADERP.filterAssignTechOptions(this)" required><?php foreach ( $queue as $job ) : ?><option value="<?php echo (int) $job['id']; ?>" data-area="<?php echo esc_attr( $job['area'] ); ?>" data-category="<?php echo esc_attr( trim( $infer_appliance_cat( $job ) . ' ' . (string) ( $job['problem_category'] ?? '' ) ) ); ?>"><?php echo esc_html( $format_ticket( (string) $job['ticket_no'] ) . ' – ' . ( $job['customer'] ?: $job['problem_category'] ) ); ?></option><?php endforeach; ?></select></label>
				<label><span><?php esc_html_e( 'Technician (Filtered by Category Specialization)', 'ad-universe-core' ); ?></span><select name="technician_id" id="adDispatchAssignTechSel" required><option value=""><?php esc_html_e( 'Select a technician', 'ad-universe-core' ); ?></option><?php foreach ( $active_techs as $tech ) : ?><option value="<?php echo (int) $tech['id']; ?>" data-areas="<?php echo esc_attr( (string) ( $tech['service_areas'] ?? '' ) ); ?>" data-categories="<?php echo esc_attr( strtolower( (string) ( $tech['categories'] ?? $tech['skills'] ?? 'RO Purifier' ) ) ); ?>" data-online="<?php echo (int) ( $tech['is_online'] ?? 0 ); ?>" data-workload="<?php echo (int) count( array_filter( $assigned[ (int) $tech['id'] ] ?? array(), static fn( $job ) => 'done' !== $job['stage'] ) ); ?>"><?php echo esc_html( (string) ( $tech['full_name'] ?? '' ) . ' (' . ( $tech['categories'] ?? $tech['skills'] ?? 'RO' ) . ')' ); ?></option><?php endforeach; ?></select></label>
				<button type="submit" class="ad-erp-action is-primary"><?php esc_html_e( 'Assign Technician', 'ad-universe-core' ); ?></button>
			</form>
		</dialog>
	<?php endif; ?>
	<script>window.AD_DISPATCH_MAP_DATA = <?php echo wp_json_encode( array( 'complaints' => $comp_pins, 'technicians' => array_map( static fn( $t ) => array( 'id' => (int) $t['id'], 'branchId' => (int) ( $t['branch_id'] ?? 0 ), 'name' => (string) $t['full_name'], 'mobile' => (string) ( $t['mobile'] ?? '' ), 'categories' => (string) ( $t['categories'] ?? $t['skills'] ?? '' ), 'areas' => (string) ( $t['service_areas'] ?? '' ), 'isOnline' => ! empty( $t['is_online'] ), 'lastPingAt' => (string) ( $t['last_ping_at'] ?? '' ), 'lat' => is_numeric( $t['last_lat'] ?? null ) ? (float) $t['last_lat'] : null, 'lng' => is_numeric( $t['last_lng'] ?? null ) ? (float) $t['last_lng'] : null ), $active_techs ) ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;</script>
</section>
