<?php
/**
 * Search Results Template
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
		<h1 class="catalog-title">
			<?php
			/* translators: %s: search query */
			printf( esc_html__( 'Search: %s', 'ad-universe' ), '<span>' . esc_html( get_search_query() ) . '</span>' );
			?>
		</h1>
	</div>

	<div class="search-pill-box">
		<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<i class="fa-solid fa-magnifying-glass search-icon-left" aria-hidden="true"></i>
			<input type="search" class="search-pill-input" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search RO purifiers, filters, spares...', 'ad-universe' ); ?>">
		</form>
	</div>

	<?php if ( have_posts() ) : ?>
		<div class="ad-posts-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'ad-white-card ad-post-card' ); ?>>
					<h2 class="ad-post-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<div class="ad-post-excerpt"><?php the_excerpt(); ?></div>
					<a href="<?php the_permalink(); ?>" class="detail-buy-button compact-pill"><?php esc_html_e( 'Open Page', 'ad-universe' ); ?></a>
				</article>
			<?php endwhile; ?>
		</div>
		<div class="ad-pagination"><?php the_posts_pagination(); ?></div>
	<?php else : ?>
		<div class="ad-white-card">
			<p><?php esc_html_e( 'No matching products or pages found. Try searching "RO", "Membrane", or "Pump".', 'ad-universe' ); ?></p>
		</div>
	<?php endif; ?>
</main>
<?php
get_footer();
