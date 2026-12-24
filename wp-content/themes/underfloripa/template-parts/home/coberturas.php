<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}
?>

<?php uf_the_ad('9564972160'); // AdSense: Under Floripa 2025 - Coberturas ?>

<section class="home-section coverages">
	<div class="title">
		<h2>Coberturas</h2>
		<a href="<?php echo get_category_link(get_category_by_slug('coberturas')->term_id); ?>" class="section-link">Todas as coberturas</a>
	</div>

	<?php
	// Skips posts shown higher up the page (inc/trending.php).
	$coberturas = uf_home_section_query([
		'post_type'      => 'post',
		'category_name'  => 'coberturas',
	], 2);

	if ($coberturas->have_posts()) : ?>
		<div class="coverage-grid">
			<?php while ($coberturas->have_posts()) : $coberturas->the_post(); ?>
				<article class="coverage-item">
					<?php if (has_post_thumbnail()) : ?>
						<a href="<?php the_permalink(); ?>">
							<div class="post-image">
								<?php
								the_post_thumbnail(
									[480, 250],
									['alt' => get_the_title(), 'loading' => 'lazy', 'decoding' => 'async']
								);?>
							</div>
						</a>
					<?php endif; ?>

					<div class="post-meta">
						<a href="<?php the_permalink(); ?>">
							<h3 class="post-title">
								<?php the_title(); ?>
							</h3>
						</a>
						<div class="post-info">
							<span class="post-date"><?php echo get_the_date(); ?></span> – <span class="post-author"><?php the_author(); ?></span>
						</div>
						<div class="post-excerpt">
							<a href="<?php the_permalink(); ?>">
								<?php the_excerpt(); ?>
							</a>
						</div>
					</div>
				</article>
			<?php endwhile;
			wp_reset_postdata(); ?>
		</div>
	<?php else : ?>
		<p>Nenhuma cobertura encontrada.</p>
	<?php endif; ?>
</section>