<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// A text on a column's own page (template-parts/archive-coluna.php and its
// "load more"): words first, with the writer's photo, and a small image beside.
?>

<article
	<?php post_class('coluna-item post-fade-in'); ?>
	id="post-<?php the_ID(); ?>"
	itemscope
	itemtype="https://schema.org/Article">

	<div class="coluna-item__text">
		<h2 class="coluna-item__title" itemprop="headline">
			<a href="<?php the_permalink(); ?>" itemprop="url"><?php the_title(); ?></a>
		</h2>
		<p class="coluna-item__excerpt" itemprop="description">
			<?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?>
		</p>
		<?php get_template_part('template-parts/coluna-byline'); ?>
	</div>

	<?php if (has_post_thumbnail()) : ?>
		<a href="<?php the_permalink(); ?>" class="coluna-item__image" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail('medium_large', [
				'itemprop' => 'image',
				'alt'      => get_the_title(),
				'loading'  => 'lazy',
				'decoding' => 'async',
				'sizes'    => '(max-width: 640px) 110px, 260px',
			]); ?>
		</a>
	<?php endif; ?>
</article>
