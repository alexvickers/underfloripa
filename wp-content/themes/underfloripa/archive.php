<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Archives without a template of their own: tags, dates, genres, and categories
// such as Entrevistas or Cinema. Layouts are explained in inc/listings.php.
global $wp_query;

$uf_object = get_queried_object();
$uf_layout = uf_get_listing_layout($uf_object instanceof WP_Term ? $uf_object : null);

get_header();

if ($uf_layout === 'column') {
	get_template_part('template-parts/archive', 'coluna');
	get_footer();
	return;
}

$uf_is_list = $uf_layout !== 'reviews';

// Under one category's title, its name on every story says nothing. The news
// categories keep it: their stories may belong to a sub-category.
$uf_list_class = $uf_is_list ? ' news-list' : ' review-cards';
if ($uf_layout === 'archive' && is_category() && ! is_category('colunas')) {
	$uf_list_class .= ' news-list--one-category';
}
?>

<main id="site-content" role="main" class="site-container archive">
	<div class="content-with-sidebar">
		<div id="posts-column"<?php echo $uf_is_list ? '' : ' class="review-wall"'; ?>>
			<header class="archive-header">
				<?php if (function_exists('rank_math_the_breadcrumbs')) : ?>
					<nav class="breadcrumbs">
						<?php rank_math_the_breadcrumbs(); ?>
					</nav>
				<?php endif; ?>

				<?php uf_the_ad('8848643347'); ?>

				<?php
				the_archive_title('<h1 class="archive-title">', '</h1>');
				the_archive_description('<div class="archive-description">', '</div>');

				// News categories have the Notícias filter (inc/noticias.php).
				if ($uf_layout === 'news') {
					get_template_part('template-parts/news-filter');
				}
				?>
			</header>

			<?php
			// The latest story leads, unless it is a review: a square cover
			// doesn't fit the lead's wide photo, so it stays in the list.
			if ($uf_is_list && have_posts() && ! ($uf_layout === 'archive' && has_category('resenhas', $wp_query->posts[0]))) {
				the_post();
				get_template_part('template-parts/content', 'news-lead', [
					'hide_category' => str_contains($uf_list_class, 'one-category'),
				]);
			}
			?>

			<div class="archive-posts<?php echo esc_attr($uf_list_class); ?>" id="posts-container">

				<?php if (have_posts()) : ?>
					<?php while (have_posts()) : the_post(); ?>
						<?php get_template_part('template-parts/content', uf_get_listing_template($uf_layout)); // Same as "load more". ?>
						<?php uf_the_listing_ad($wp_query); ?>
					<?php endwhile; ?>
				<?php elseif (! $wp_query->post_count) : ?>
					<p><?php esc_html_e('Nenhum post encontrado.', 'underfloripa'); ?></p>
				<?php endif; ?>

			</div><!-- #posts-container -->

			<?php get_template_part('template-parts/load-more-spinner'); ?>
		</div>
	</div>

	<aside class="sidebar">
		<?php dynamic_sidebar('primary-sidebar'); ?>
	</aside>
</main>

<?php get_footer();
