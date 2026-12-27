<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// One column's page, such as Singles Singulares: its name on the column's
// colour, links to the other columns, and its texts. Loaded by archive.php for
// every category under Colunas.
global $wp_query;

$uf_column  = uf_get_category_column(get_queried_object_id());
$uf_columns = uf_get_columns();
$uf_parent  = get_category_by_slug('colunas');
?>

<main id="site-content" role="main" class="has-masthead <?php echo esc_attr(uf_get_column_class($uf_column)); ?>">
	<div class="masthead masthead--coluna">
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
		</div>
	</div>

	<div class="site-container archive">
		<div class="content-with-sidebar">
			<div id="posts-column">
				<?php if (count($uf_columns) > 1) : ?>
					<nav class="news-filter" aria-label="Outras colunas">
						<ul>
							<li><a href="<?php echo esc_url(get_category_link($uf_parent->term_id)); ?>">Todas</a></li>
							<?php foreach ($uf_columns as $uf_link) : ?>
								<li>
									<a href="<?php echo esc_url(get_category_link($uf_link->term_id)); ?>"<?php echo is_category($uf_link->term_id) ? ' aria-current="page"' : ''; ?>><?php echo esc_html($uf_link->name); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					</nav>
				<?php endif; ?>

				<div class="coluna-list" id="posts-container">
					<?php if (have_posts()) : ?>
						<?php while (have_posts()) : the_post(); ?>
							<?php get_template_part('template-parts/content', 'coluna'); // Same as "load more". ?>
							<?php uf_the_listing_ad($wp_query); ?>
						<?php endwhile; ?>
					<?php else : ?>
						<p>Nenhum texto encontrado.</p>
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
