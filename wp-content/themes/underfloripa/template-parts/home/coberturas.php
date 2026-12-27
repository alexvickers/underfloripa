<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

$uf_category = get_category_by_slug('coberturas');
?>

<?php uf_the_ad('9564972160'); // AdSense: Under Floripa 2025 - Coberturas ?>

<section class="home-section home-coberturas">
	<div class="title">
		<h2>Coberturas</h2>
		<?php if ($uf_category) : ?>
			<a href="<?php echo esc_url(get_category_link($uf_category->term_id)); ?>" class="section-link">Todas as coberturas</a>
		<?php endif; ?>
	</div>

	<?php
	// Same dark stage as the Coberturas page (category-coberturas.php). Skips
	// posts shown higher up the page (inc/trending.php).
	$coberturas = uf_home_section_query([
		'post_type'     => 'post',
		'category_name' => 'coberturas',
	], 3);

	if ($coberturas->have_posts()) : ?>
		<div class="cobertura-stage">
			<?php
			while ($coberturas->have_posts()) {
				$coberturas->the_post();
				get_template_part('template-parts/content', 'cobertura', [
					'stage'   => true,
					'lead'    => $coberturas->current_post === 0,
					'heading' => 'h3',
				]);
			}
			wp_reset_postdata();
			?>
		</div>
	<?php else : ?>
		<p>Nenhuma cobertura encontrada.</p>
	<?php endif; ?>
</section>
