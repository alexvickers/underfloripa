<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Related posts at the end of a single post (inc/related-posts.php).
 *
 * $args['posts']:       WP_Post[] to show.
 * $args['heading']:     section title ("Outras matérias", "Outras Resenhas"...).
 * $args['is_resenhas']: reviews use the shared review cards.
 */
$related_posts = $args['posts'] ?? [];
$heading_text  = $args['heading'] ?? 'Outras matérias';
$is_resenhas   = ! empty($args['is_resenhas']);

if (empty($related_posts)) {
	return;
}
?>

<section class="related-posts<?php echo $is_resenhas ? ' related-reviews' : ''; ?>" aria-labelledby="related-posts-title">
	<h2 class="related-posts__title" id="related-posts-title"><?php echo esc_html($heading_text); ?></h2>

	<?php if ($is_resenhas) : ?>
		<div class="review-cards">
			<?php foreach ($related_posts as $related_post) {
				get_template_part('template-parts/review-card', null, ['post' => $related_post]);
			} ?>
		</div>
	<?php else : ?>
		<ul class="related-posts__list">
			<?php foreach ($related_posts as $related_post) :
				$permalink = get_permalink($related_post);
				$title     = get_the_title($related_post);
				$category  = function_exists('uf_get_news_primary_category') ? uf_get_news_primary_category($related_post->ID) : null;
				?>
				<li class="related-card">
					<a href="<?php echo esc_url($permalink); ?>" class="related-card__image" tabindex="-1" aria-hidden="true">
						<?php if (has_post_thumbnail($related_post)) {
							echo get_the_post_thumbnail($related_post, 'medium_large', [
								'alt'      => '',
								'loading'  => 'lazy',
								'decoding' => 'async',
								'sizes'    => '(max-width: 640px) 120px, (max-width: 1024px) 50vw, 400px',
							]);
						} ?>
					</a>

					<div class="related-card__content">
						<?php if ($category) : ?>
							<a class="related-card__category" href="<?php echo esc_url(get_category_link($category->term_id)); ?>">
								<?php echo esc_html($category->name); ?>
							</a>
						<?php endif; ?>

						<h3 class="related-card__title">
							<a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
						</h3>

						<time class="related-card__date" datetime="<?php echo esc_attr(get_the_date('c', $related_post)); ?>">
							<?php echo esc_html(get_the_date('', $related_post)); ?>
						</time>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
