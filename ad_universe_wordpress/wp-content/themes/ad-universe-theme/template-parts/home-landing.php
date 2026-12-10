<?php
/**
 * Homepage hero and feature overview.
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$trial_url  = add_query_arg( 'ad_page', 'register', home_url( '/' ) );
$appliances = array(
	'washing'  => __( 'Washing Machine', 'ad-universe' ),
	'purifier' => __( 'RO Water Purifier', 'ad-universe' ),
	'geyser'   => __( 'Geyser', 'ad-universe' ),
	'aircon'   => __( 'Split AC', 'ad-universe' ),
	'softener' => __( 'Water Softener', 'ad-universe' ),
);
$features = array(
	array(
		'key'   => 'customer',
		'title' => __( 'Customer 360', 'ad-universe' ),
		'copy'  => __( 'Keep customer details, appliances and service history in one profile.', 'ad-universe' ),
		'icon'  => 'fa-user-group',
		'rows'  => array(
			'fa-id-card'           => array( 'profile', __( 'Customer Profiles', 'ad-universe' ) ),
			'fa-clock-rotate-left' => array( 'history', __( 'Service History', 'ad-universe' ) ),
			'fa-file-shield'       => array( 'contracts', __( 'Contracts & AMC', 'ad-universe' ) ),
		),
	),
	array(
		'key'   => 'appliances',
		'title' => __( 'Appliances & OTP', 'ad-universe' ),
		'copy'  => __( 'Register appliances, track warranties and close service jobs with a 6-digit OTP.', 'ad-universe' ),
		'icon'  => 'fa-shield-halved',
		'rows'  => array(
			'fa-barcode'        => array( 'registration', __( 'Appliance Registration', 'ad-universe' ) ),
			'fa-calendar-check' => array( 'warranty', __( 'Warranty Tracking', 'ad-universe' ) ),
			'fa-lock'           => array( 'verification', __( 'OTP Verification', 'ad-universe' ) ),
		),
	),
	array(
		'key'   => 'billing',
		'title' => __( 'GST Billing', 'ad-universe' ),
		'copy'  => __( 'Create GST invoices and credit notes, and record customer payments.', 'ad-universe' ),
		'icon'  => 'fa-file-invoice',
		'rows'  => array(
			'fa-file-invoice' => array( 'invoice', __( 'GST Invoices', 'ad-universe' ) ),
			'fa-file-lines'   => array( 'credit', __( 'Credit Notes', 'ad-universe' ) ),
			'fa-receipt'      => array( 'receipts', __( 'Payment Receipts', 'ad-universe' ) ),
		),
	),
	array(
		'key'   => 'stock',
		'title' => __( 'AMC, EMIs & Stock', 'ad-universe' ),
		'copy'  => __( 'Manage renewal dates, installment collections and spare-parts stock.', 'ad-universe' ),
		'icon'  => 'fa-boxes-stacked',
		'rows'  => array(
			'fa-calendar-days'     => array( 'renewal', __( 'AMC Renewals', 'ad-universe' ) ),
			'fa-indian-rupee-sign' => array( 'installments', __( 'EMI Collections', 'ad-universe' ) ),
			'fa-box-open'          => array( 'inventory', __( 'Spare Parts Stock', 'ad-universe' ) ),
		),
	),
);
?>
<section class="ad-home-hero" aria-labelledby="home-title">
	<h1 id="home-title" class="ad-home-title">
		<span data-ad-home-label="headline-first"><?php esc_html_e( 'From the counter', 'ad-universe' ); ?></span>
		<span data-ad-home-label="headline-second"><?php esc_html_e( 'to the field.', 'ad-universe' ); ?></span>
	</h1>
	<div class="ad-home-intro">
		<p><span data-ad-home-label="headline-copy"><?php esc_html_e( 'Manage service, appliances and customers in one place.', 'ad-universe' ); ?></span></p>
		<a class="ad-home-cta" href="<?php echo esc_url( $trial_url ); ?>">
			<span data-ad-home-label="trial"><?php esc_html_e( 'Start Free Trial', 'ad-universe' ); ?></span>
			<span aria-hidden="true">&rarr;</span>
		</a>
	</div>
	<figure class="ad-home-appliances">
		<div class="ad-home-film">
			<video id="ad-home-appliance-film" class="ad-home-video" width="1440" height="444" muted playsinline loop preload="none" poster="<?php echo esc_url( ad_universe_asset_url( 'img/appliance-lineup.webp' ) ); ?>" aria-labelledby="ad-home-appliance-types">
				<source src="<?php echo esc_url( ad_universe_asset_url( 'video/appliance-lineup.mp4' ) ); ?>" type="video/mp4">
			</video>
			<button type="button" class="ad-home-motion" aria-controls="ad-home-appliance-film" data-play-label="<?php esc_attr_e( 'Play appliance animation', 'ad-universe' ); ?>" data-pause-label="<?php esc_attr_e( 'Pause appliance animation', 'ad-universe' ); ?>" hidden>
				<span class="ad-home-motion-icon" aria-hidden="true"></span>
			</button>
		</div>
		<figcaption id="ad-home-appliance-types">
			<ul class="ad-home-appliance-types">
				<?php foreach ( $appliances as $key => $label ) : ?>
					<li><span data-ad-home-label="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</figcaption>
	</figure>
	<aside class="ad-home-preview" aria-labelledby="ad-home-preview-title">
		<div class="ad-home-preview-bar">
			<h2 id="ad-home-preview-title"><span data-ad-home-label="preview"><?php esc_html_e( 'ERP Dashboard', 'ad-universe' ); ?></span></h2>
			<span class="ad-home-preview-leds" aria-hidden="true"><i></i><i></i><i></i></span>
		</div>
		<div class="ad-home-preview-grid">
			<ul class="ad-home-preview-nav" aria-hidden="true">
				<li><i class="fa-solid fa-house"></i></li>
				<li><i class="fa-solid fa-user-group"></i></li>
				<li><i class="fa-solid fa-screwdriver-wrench"></i></li>
				<li><i class="fa-solid fa-box"></i></li>
				<li><i class="fa-solid fa-file-invoice"></i></li>
			</ul>
			<div class="ad-home-preview-content">
				<div class="ad-home-preview-trend">
					<strong data-ad-home-label="trend"><?php esc_html_e( 'Service Trend', 'ad-universe' ); ?></strong>
					<div class="ad-home-preview-graph" aria-hidden="true"></div>
				</div>
				<strong data-ad-home-label="activity"><?php esc_html_e( 'Recent Activity', 'ad-universe' ); ?></strong>
				<ul class="ad-home-preview-activity">
					<li><span data-ad-home-label="appointment"><?php esc_html_e( 'Service job', 'ad-universe' ); ?></span><span data-ad-home-label="assigned"><?php esc_html_e( 'Assigned', 'ad-universe' ); ?></span></li>
					<li><span data-ad-home-label="appliance"><?php esc_html_e( 'Appliance', 'ad-universe' ); ?></span><span data-ad-home-label="registered"><?php esc_html_e( 'Registered', 'ad-universe' ); ?></span></li>
					<li><span data-ad-home-label="gst-invoice"><?php esc_html_e( 'GST invoice', 'ad-universe' ); ?></span><span data-ad-home-label="paid"><?php esc_html_e( 'Paid', 'ad-universe' ); ?></span></li>
				</ul>
			</div>
		</div>
	</aside>
</section>

<section class="ad-home-modules" aria-label="<?php esc_attr_e( 'Platform features', 'ad-universe' ); ?>">
	<?php foreach ( $features as $feature ) : ?>
		<article class="ad-home-module">
			<div class="ad-home-module-icon"><i class="fa-solid <?php echo esc_attr( $feature['icon'] ); ?>" aria-hidden="true"></i></div>
			<h2><span data-ad-home-label="<?php echo esc_attr( 'feature-' . $feature['key'] ); ?>"><?php echo esc_html( $feature['title'] ); ?></span></h2>
			<p><span data-ad-home-label="<?php echo esc_attr( 'copy-' . $feature['key'] ); ?>"><?php echo esc_html( $feature['copy'] ); ?></span></p>
			<ul>
				<?php foreach ( $feature['rows'] as $icon => $row ) : ?>
					<li><i class="fa-solid <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></i><span data-ad-home-label="<?php echo esc_attr( $row[0] ); ?>"><?php echo esc_html( $row[1] ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</article>
	<?php endforeach; ?>
</section>

<div class="ad-home-access" role="group" aria-label="<?php esc_attr_e( 'Primary Actions', 'ad-universe' ); ?>">
	<a class="ad-home-access-link" href="<?php echo esc_url( $trial_url ); ?>"><i class="fa-solid fa-rocket" aria-hidden="true"></i><span data-ad-home-label="trial"><?php esc_html_e( 'Start Free Trial', 'ad-universe' ); ?></span><span aria-hidden="true">&rarr;</span></a>
	<button type="button" class="ad-home-access-link" onclick="ADUniverseUI.openSoonModal('AD Pay &amp; FinTech')"><i class="fa-solid fa-wallet" aria-hidden="true"></i><span>AD Pay &amp; FinTech</span><small data-ad-home-label="soon"><?php esc_html_e( 'Coming Soon', 'ad-universe' ); ?></small></button>
	<button type="button" class="ad-home-access-link" onclick="ADUniverseUI.openSoonModal('AD Cloud IoT &amp; Smart RO')"><i class="fa-solid fa-microchip" aria-hidden="true"></i><span>AD Cloud IoT &amp; Smart RO</span><small data-ad-home-label="soon"><?php esc_html_e( 'Coming Soon', 'ad-universe' ); ?></small></button>
	<button type="button" class="ad-home-access-link" onclick="ADUniverseUI.openLoginModal('customer')"><i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i><span><span data-ad-home-label="portal"><?php esc_html_e( 'Sign In / Service Portal', 'ad-universe' ); ?></span></span><span aria-hidden="true">&rarr;</span></button>
</div>
