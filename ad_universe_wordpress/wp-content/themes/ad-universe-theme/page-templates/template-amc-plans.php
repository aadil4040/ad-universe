<?php
/**
 * Template Name: AD Universe AMC Maintenance Plans
 * Template Post Type: page
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main class="app-viewport" role="main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<div class="catalog-header">
			<h1 class="catalog-title"><?php the_title(); ?></h1>
		</div>
		<?php
		$content = trim( (string) get_the_content() );
		if ( '' !== $content && false !== strpos( $content, '[ad_amc_plans' ) ) {
			the_content();
		} else {
			if ( '' !== $content ) {
				echo '<div class="ad-white-card" style="margin-bottom:24px;">';
				the_content();
				echo '</div>';
			}
			if ( shortcode_exists( 'ad_amc_plans' ) ) {
				echo do_shortcode( '[ad_amc_plans]' );
			}
		}
		if ( shortcode_exists( 'ad_service_booking' ) ) {
			echo do_shortcode( '[ad_service_booking]' );
		}
	endwhile;
	?>
</main>
<?php
get_footer();
