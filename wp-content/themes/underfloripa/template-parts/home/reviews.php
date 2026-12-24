<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}
?>

<?php uf_the_ad('6034777744'); // AdSense: Under Floripa 2025 - Resenhas ?>

<section class="home-section review-grid">
	<div class="title">
		<h2>Resenhas</h2>
		<a href="<?php echo get_category_link(get_category_by_slug('resenhas')->term_id); ?>" class="section-link">Todas as resenhas</a>
	</div>

	<?php
	// Skips posts shown higher up the page (inc/trending.php).
	$reviews = uf_home_section_query([
		'post_type'      => 'post',
		'category_name'  => 'resenhas',
	], 8);

	if ($reviews->have_posts()) : ?>
		<div class="review-cards">
			<?php while ($reviews->have_posts()) : $reviews->the_post(); ?>
				<?php get_template_part('template-parts/review-card', null, ['post' => get_post()]); ?>
			<?php endwhile;
			wp_reset_postdata(); ?>
		</div>
	<?php else : ?>
		<p>Nenhuma resenha encontrada.</p>
	<?php endif; ?>
</section>
