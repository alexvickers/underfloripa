<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Coberturas: photos first. The latest three stories on a dark band, the rest
// below as large photos (template-parts/content-cobertura.php). Paged addresses
// (/page/2/) and "load more" go straight to the photo grid.
global $wp_query;
$uf_first_page = ! is_paged();

get_header(); ?>

<main id="site-content" role="main" class="has-masthead">
	<div class="masthead masthead--coberturas">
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

			<?php if ($uf_first_page && have_posts()) : ?>
				<div class="cobertura-stage">
					<?php
					while (have_posts() && $wp_query->current_post < 2) {
						the_post();
						$uf_is_lead = $wp_query->current_post === 0;
						get_template_part('template-parts/content', 'cobertura', ['stage' => true, 'lead' => $uf_is_lead, 'main_image' => $uf_is_lead]);
					}
					?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="site-container archive">
		<div class="content-with-sidebar">
			<div id="posts-column">
				<?php uf_the_ad('8848643347'); ?>

				<div class="cobertura-grid" id="posts-container">
					<?php if (have_posts()) : ?>
						<?php while (have_posts()) : the_post(); ?>
							<?php get_template_part('template-parts/content', 'cobertura'); // Same as "load more". ?>
							<?php uf_the_listing_ad($wp_query); ?>
						<?php endwhile; ?>
					<?php elseif (! $wp_query->post_count) : ?>
						<p>Nenhuma cobertura encontrada.</p>
					<?php endif; ?>
				</div><!-- #posts-container -->

				<?php get_template_part('template-parts/load-more-spinner'); ?>
			</div>
		</div>

		<aside class="sidebar">
			<?php dynamic_sidebar('primary-sidebar'); ?>
		</aside>
	</div>
</main>

<?php get_footer();
