<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// The newest review, large, at the top of the Resenhas page
// (category-resenhas.php). Not every review has a score, a label or a summary.
$uf_review = uf_get_album_review_data() ?? [];
$uf_score  = uf_format_album_score($uf_review['mark'] ?? '');
$uf_facts  = array_filter([$uf_review['record_label'] ?? '', $uf_review['release_year'] ?? '']);

// The summary written for the album box, or the start of the review.
$uf_summary = ($uf_review['description'] ?? '') !== '' ? $uf_review['description'] : wp_strip_all_tags(get_the_excerpt());
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('review-lead'); ?>>
	<?php if (has_post_thumbnail()) : ?>
		<a href="<?php the_permalink(); ?>" class="review-lead__cover" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail('large', [
				'class' => 'lcp',
				'alt'   => '',
				'sizes' => '(max-width: 640px) 92vw, (max-width: 1024px) 44vw, 480px',
			]); ?>
		</a>
	<?php endif; ?>

	<div class="review-lead__text">
		<p class="review-lead__label">Resenha mais recente</p>
		<h2 class="review-lead__title">
			<a href="<?php the_permalink(); ?>"><?php echo uf_get_album_review_title_html(null, true); // Escaped. ?></a>
		</h2>
		<?php if ($uf_facts) : ?>
			<p class="review-lead__facts"><?php echo esc_html(implode(' · ', $uf_facts)); ?></p>
		<?php endif; ?>
		<?php if ($uf_summary !== '') : ?>
			<p class="review-lead__summary"><?php echo esc_html(html_entity_decode($uf_summary, ENT_QUOTES, 'UTF-8')); ?></p>
		<?php endif; ?>

		<div class="review-lead__footer">
			<?php if ($uf_score !== '') : ?>
				<span class="review-lead__score" role="img" aria-label="<?php echo esc_attr('Nota: ' . $uf_score . ' de 10'); ?>">
					<span aria-hidden="true"><?php echo esc_html($uf_score); ?></span>
				</span>
			<?php endif; ?>
			<div class="news-meta">
				<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
				<span class="news-meta__author">
					<a href="<?php echo esc_url(get_author_posts_url(get_the_author_meta('ID'))); ?>"><?php the_author(); ?></a>
				</span>
			</div>
		</div>
	</div>
</article>
