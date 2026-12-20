<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}
?>

<div class="lazy-google-ad responsive-ad"
	data-ad-client="ca-pub-2855642712528671"
	data-ad-slot="1234567890">
	<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2855642712528671"
		crossorigin="anonymous"></script>
	<!-- Under Floripa 2025 - Resenhas -->
	<ins class="adsbygoogle"
		style="display:block"
		data-ad-client="ca-pub-2855642712528671"
		data-ad-slot="6034777744"
		data-ad-format="auto"
		data-full-width-responsive="true"></ins>
	<script>
		(adsbygoogle = window.adsbygoogle || []).push({});
	</script>
</div>

<section class="home-section review-grid">
	<div class="title">
		<h2>Resenhas</h2>
		<a href="<?php echo get_category_link(get_category_by_slug('resenhas')->term_id); ?>" class="button">Todas as resenhas</a>
	</div>

	<?php
	$reviews = new WP_Query([
		'post_type'      => 'post',
		'posts_per_page' => 8,
		'category_name'  => 'resenhas',
	]);

	if ($reviews->have_posts()) : ?>
		<div class="review-cards">
			<?php while ($reviews->have_posts()) : $reviews->the_post(); ?>
				<?php
				$album_review = uf_get_album_review_data();
				$review_score = $album_review ? uf_format_album_score($album_review['mark']) : '';
				?>
				<a href="<?php the_permalink(); ?>" class="review-card">
					<?php if (has_post_thumbnail()) : ?>
						<div class="review-image">
							<?php the_post_thumbnail(
								[220, 220],
								[
									'style' => 'width: 100%; height: auto; object-fit: cover;',
									'alt'   => uf_get_album_cover_alt() ?: get_the_title(),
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
							<?php echo uf_get_album_review_title_html(); // Escaped. ?>
						</h3>
						<div class="review-info">
							<?php echo esc_html(get_the_author()); ?><br />
							<?php echo esc_html(get_the_date()); ?>
						</div>
					</div>
				</a>
			<?php endwhile;
			wp_reset_postdata(); ?>
		</div>
	<?php else : ?>
		<p>Nenhuma resenha encontrada.</p>
	<?php endif; ?>
</section>
