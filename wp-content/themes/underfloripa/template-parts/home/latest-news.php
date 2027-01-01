<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}
?>

<section class="home-section latest-news">
	<div class="title">
		<h2>Últimas Notícias</h2>
		<a href="<?php echo get_permalink( get_page_by_path('noticias') ); ?>" class="section-link">Todas as notícias</a>
	</div>

	<?php
	// Skips posts shown higher up the page (inc/trending.php).
	$latest_news = uf_home_section_query([
		'post_type'      => 'post',
		'tax_query'      => [
			[
				'taxonomy' => 'category',
				'field'    => 'slug',
				'terms'    => ['resenhas', 'colunas', 'coberturas'],
				'operator' => 'NOT IN',
			],
		],
	], 7);

	if ($latest_news->have_posts()) :
		$post_count = 0;
		while ($latest_news->have_posts()) : $latest_news->the_post();
			if ($post_count === 0) :
	?>

		<article class="latest-news-featured">
			<div class="post-meta">
				<div class="post-categories ">
					<?php the_category(' '); ?>
				</div>
				<a href="<?php the_permalink(); ?>" class="post-title">
					<h3><?php the_title(); ?></h3>
				</a>
				<div class="post-info">
					<span class="post-date"><?php echo get_the_date(); ?></span> –
					<span class="post-author"><?php echo esc_html(uf_get_post_authors_names()); ?></span>
				</div>
				<div class="post-excerpt">
					<a href="<?php the_permalink(); ?>">
						<?php the_excerpt(); ?>
					</a>
				</div>
			</div>

			<?php if (has_post_thumbnail()) : ?>
				<div class="post-image">
					<?php
					// Often the largest image on screen on computers, so it is not lazy.
					$lead_sizes = '(max-width: 1024px) 100vw, 1024px';
					uf_the_wide_screen_preload(get_post_thumbnail_id(), 'large', $lead_sizes);
					the_post_thumbnail('large', ['alt' => get_the_title(), 'loading' => 'eager', 'decoding' => 'async', 'sizes' => $lead_sizes]);
					?>
				</div>
			<?php endif; ?>
		</article>

		<div class="latest-news-grid">
			<?php else: ?>
				<article class="latest-news-item">
					<?php if (has_post_thumbnail()) : ?>
						<a href="<?php the_permalink(); ?>">
							<div class="post-image">
								<?php the_post_thumbnail(
									[310, 200],
									['alt' => get_the_title(), 'loading' => 'lazy', 'decoding' => 'async']
								); ?>
							</div>
						</a>
					<?php endif; ?>

					<div class="post-categories">
						<?php the_category(' '); ?>
					</div>

					<div class="post-meta">
						<h3 class="post-title">
							<a href="<?php the_permalink(); ?>">
								<?php the_title(); ?>
							</a>
						</h3>
						<div class="post-info">
							<span class="post-date"><?php echo get_the_date(); ?></span>
							<span class="post-author"><?php echo esc_html(uf_get_post_authors_names()); ?></span>
						</div>
					</div>
				</article>
			<?php endif;
			$post_count++;
		endwhile;
		wp_reset_postdata(); ?>
	</div><!-- .latest-news-grid -->

	<?php else: ?>
		<p>Nenhuma notícia encontrada.</p>
	<?php endif; ?>
</section>
