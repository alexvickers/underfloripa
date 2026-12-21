<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Album review card: square cover with the score, title in house style,
 * author and date. Used by the home page "Resenhas" section and by
 * "Outras Resenhas" at the end of a review.
 *
 * $args['post']: the review (WP_Post or ID). Defaults to the current post.
 */
$review_post = get_post($args['post'] ?? null);
if (! $review_post) {
	return;
}

$album_review = uf_get_album_review_data($review_post);
$review_score = $album_review ? uf_format_album_score($album_review['mark']) : '';
?>

<a href="<?php echo esc_url(get_permalink($review_post)); ?>" class="review-card">
	<?php if (has_post_thumbnail($review_post)) : ?>
		<div class="review-image">
			<?php echo get_the_post_thumbnail(
				$review_post,
				[220, 220],
				[
					'style' => 'width: 100%; height: auto; object-fit: cover;',
					'alt'      => uf_get_album_cover_alt($review_post) ?: get_the_title($review_post),
					'loading'  => 'lazy',
					'decoding' => 'async',
				]
			); ?>
			<?php if ($review_score !== '') : ?>
				<span class="review-score" role="img" aria-label="<?php echo esc_attr('Nota: ' . $review_score . ' de 10'); ?>">
					<span aria-hidden="true"><?php echo esc_html($review_score); ?></span>
				</span>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="review-meta">
		<h3 class="review-title">
			<?php echo uf_get_album_review_title_html($review_post, true); // Escaped. ?>
		</h3>
		<div class="review-info">
			<?php echo esc_html(get_the_author_meta('display_name', $review_post->post_author)); ?><br />
			<?php echo esc_html(get_the_date('', $review_post)); ?>
		</div>
	</div>
</a>
