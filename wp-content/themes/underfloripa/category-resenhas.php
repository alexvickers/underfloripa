<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Resenhas: covers first. The genre filter and the newest review on a dark
// band, the rest below as a grid of covers. Sorted by score, and on paged
// addresses (/page/2/), everything goes in the grid. The query's filter and
// order are set in inc/reviews-archive.php.
global $wp_query;
$uf_has_lead = ! is_paged() && uf_get_reviews_view()['sort'] === '' && have_posts();

get_header(); ?>

<main id="site-content" role="main" class="has-masthead">
	<div class="masthead masthead--resenhas">
		<div class="site-container">
			<header class="masthead__header">
				<?php if (function_exists('rank_math_the_breadcrumbs')) : ?>
					<nav class="breadcrumbs">
						<?php rank_math_the_breadcrumbs(); ?>
					</nav>
				<?php endif; ?>
				<h1 class="masthead__title"><?php echo esc_html(single_cat_title('', false)); ?></h1>
				<?php the_archive_description('<div class="masthead__description">', '</div>'); ?>
			</header>

			<?php get_template_part('template-parts/review-filter'); ?>

			<?php
			if ($uf_has_lead) {
				the_post();
				get_template_part('template-parts/content', 'review-lead');
			}
			?>
		</div>
	</div>

	<div class="site-container archive">
		<div class="content-with-sidebar">
			<div id="posts-column" class="review-wall">
				<?php uf_the_ad('8848643347'); ?>

				<div class="review-cards" id="posts-container">
					<?php while (have_posts()) : the_post(); ?>
						<?php get_template_part('template-parts/content', 'review-cover'); // Same as "load more". ?>
						<?php uf_the_listing_ad($wp_query, $uf_has_lead ? 1 : 0); ?>
					<?php endwhile; ?>
				</div><!-- #posts-container -->

				<?php if (! $wp_query->post_count) : ?>
					<p>Nenhuma resenha encontrada.</p>
				<?php endif; ?>

				<?php get_template_part('template-parts/load-more-spinner'); ?>
			</div>
		</div>

		<aside class="sidebar">
			<?php dynamic_sidebar('primary-sidebar'); ?>
		</aside>
	</div>
</main>

<?php get_footer();
