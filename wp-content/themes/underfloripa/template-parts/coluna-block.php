<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// One column on the Colunas page (category-colunas.php): its name and
// description on the column's colour, and its latest texts.
// $args: 'term' (WP_Term) and 'posts' (WP_Post[]).
global $post;

$uf_column = $args['term'];
$uf_link   = get_category_link($uf_column->term_id);
$uf_about  = wp_strip_all_tags($uf_column->description);
?>

<section class="coluna-block <?php echo esc_attr(uf_get_column_class($uf_column)); ?>">
	<div class="coluna-block__about">
		<h2 class="coluna-block__name">
			<a href="<?php echo esc_url($uf_link); ?>"><?php echo esc_html($uf_column->name); ?></a>
		</h2>
		<?php if ($uf_about !== '') : ?>
			<p class="coluna-block__description"><?php echo esc_html($uf_about); ?></p>
		<?php endif; ?>
		<a class="coluna-block__link" href="<?php echo esc_url($uf_link); ?>">Ler a coluna<span class="visually-hidden"> <?php echo esc_html($uf_column->name); ?></span></a>
	</div>

	<div class="coluna-block__posts">
		<?php foreach ($args['posts'] as $post) : setup_postdata($post); ?>
			<article class="coluna-row">
				<h3 class="coluna-row__title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h3>
				<?php get_template_part('template-parts/coluna-byline'); ?>
			</article>
		<?php endforeach; ?>
		<?php wp_reset_postdata(); ?>
	</div>
</section>
