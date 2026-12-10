<?php
/**
 * Main Blog / News Loop Template
 *
 * @package AD_Universe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main class="app-viewport" role="main">
	<div class="catalog-header">
		<h1 class="catalog-title"><?php single_post_title(); ?></h1>
	</div>

	<?php if ( have_posts() ) : ?>
		<div class="ad-posts-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ad-white-card ad-post-card' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>" class="ad-post-thumb">
							<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?>
						</a>
					<?php endif; ?>
					<h2 class="ad-post-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="ad-post-meta"><?php echo esc_html( get_the_date() ); ?></div>
					<div class="ad-post-excerpt"><?php the_excerpt(); ?></div>
					<a href="<?php the_permalink(); ?>" class="detail-buy-button compact-pill"><?php esc_html_e( 'Read Guide', 'ad-universe' ); ?></a>
				</article>
			<?php endwhile; ?>
		</div>
		<div class="ad-pagination"><?php the_posts_pagination(); ?></div>
	<?php else : ?>
		<div class="ad-white-card">
			<p><?php esc_html_e( 'No articles or guides published yet.', 'ad-universe' ); ?></p>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
