<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Paged addresses (/category/colunas/page/2/) keep the plain list.
if (is_paged()) {
	require __DIR__ . '/archive.php';
	return;
}

// Colunas: the newest text as the lead, then one block per column with its
// latest texts, the most recently updated column first (inc/listings.php). The
// lead's own column goes last, so its colour doesn't repeat right below.
$uf_lead_id     = 0;
$uf_lead_column = null;
$uf_columns     = [];

get_header(); ?>

<main id="site-content" role="main" class="site-container archive colunas-page">
	<div class="content-with-sidebar">
		<div id="posts-column">
			<header class="archive-header">
				<?php if (function_exists('rank_math_the_breadcrumbs')) : ?>
					<nav class="breadcrumbs">
						<?php rank_math_the_breadcrumbs(); ?>
					</nav>
				<?php endif; ?>
				<h1 class="archive-title"><?php echo esc_html(single_cat_title('', false)); ?></h1>
				<?php the_archive_description('<div class="archive-description">', '</div>'); ?>
			</header>

			<?php
			if (have_posts()) {
				the_post();
				$uf_lead_id     = get_the_ID();
				$uf_lead_column = uf_get_post_column();
				get_template_part('template-parts/content', 'coluna-lead');
			} else {
				echo '<p>Nenhuma coluna encontrada.</p>';
			}

			// Three texts per column, plus one in case the lead is among them.
			foreach (uf_get_columns() as $uf_column) {
				$uf_query = new WP_Query([
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'cat'                 => $uf_column->term_id,
					'posts_per_page'      => 4,
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				]);

				if ($uf_query->posts) {
					$uf_columns[] = [
						'term'   => $uf_column,
						// Empty sorts last.
						'latest' => $uf_lead_column && $uf_lead_column->term_id === $uf_column->term_id ? '' : $uf_query->posts[0]->post_date,
						'posts'  => array_slice(array_filter($uf_query->posts, function ($uf_post) use ($uf_lead_id) {
							return $uf_post->ID !== $uf_lead_id;
						}), 0, 3),
					];
				}
			}
			usort($uf_columns, function ($a, $b) {
				return strcmp($b['latest'], $a['latest']);
			});

			foreach ($uf_columns as $uf_index => $uf_column) {
				get_template_part('template-parts/coluna-block', null, $uf_column);

				// One ad between two columns, never after the last one.
				if ($uf_index === 0 && count($uf_columns) > 1) {
					uf_the_ad('8848643347', ['class' => 'responsive-ad list-ad']);
				}
			}
			?>
		</div>
	</div>

	<aside class="sidebar">
		<?php dynamic_sidebar('primary-sidebar'); ?>
	</aside>
</main>

<?php get_footer();
