<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// The newest text on the Colunas page, on its column's colour.
$uf_column = uf_get_post_column();
?>

<article
	<?php post_class(['coluna-lead', uf_get_column_class($uf_column)]); ?>
	id="post-<?php the_ID(); ?>">

	<?php if (has_post_thumbnail()) : ?>
		<a href="<?php the_permalink(); ?>" class="coluna-lead__image" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail('large', [
				'alt'   => get_the_title(),
				'class' => 'lcp',
				'sizes' => '(max-width: 1024px) 100vw, 560px',
			]); ?>
		</a>
	<?php endif; ?>

	<div class="coluna-lead__text">
		<?php if ($uf_column) : ?>
			<a class="coluna-lead__column" href="<?php echo esc_url(get_category_link($uf_column->term_id)); ?>"><?php echo esc_html($uf_column->name); ?></a>
		<?php endif; ?>
		<h2 class="coluna-lead__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>
		<p class="coluna-lead__excerpt"><?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?></p>
		<?php get_template_part('template-parts/coluna-byline'); ?>
	</div>
</article>
