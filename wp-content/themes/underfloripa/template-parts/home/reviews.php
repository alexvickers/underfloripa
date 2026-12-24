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
