<?php
/**
 * Standard WordPress Page Template (supports WooCommerce Cart/Checkout/My Account & Gutenberg)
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
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'ad-white-card ad-page-shell' ); ?>>
			<header class="ad-page-header">
				<h1 class="ad-page-title"><?php the_title(); ?></h1>
			</header>
			<div class="ad-entry-content">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
