<?php
/**
 * Single Blog Post Template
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
				<p class="ad-post-meta"><?php echo esc_html( get_the_date() ); ?> · <?php the_category( ', ' ); ?></p>
				<h1 class="ad-page-title"><?php the_title(); ?></h1>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ad-single-thumb"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>
			<div class="ad-entry-content">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
