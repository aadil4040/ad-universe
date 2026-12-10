<?php
/**
 * Template Name: AD Universe Elementor Full-Width
 * Template Post Type: page
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main class="ad-elementor-fullwidth" role="main">
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</main>
<?php
get_footer();
