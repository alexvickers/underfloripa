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
	<!-- Under Floripa 2025 - Colunas -->
	<ins class="adsbygoogle"
		style="display:block"
		data-ad-client="ca-pub-2855642712528671"
		data-ad-slot="8767918142"
		data-ad-format="auto"
		data-full-width-responsive="true"></ins>
	<script>
		(adsbygoogle = window.adsbygoogle || []).push({});
	</script>
</div>

<section class="home-section colunas-grid">
	<div class="title">
		<h2>Colunas</h2>
		<a href="<?php echo get_category_link(get_category_by_slug('colunas')->term_id); ?>" class="section-link">Todas as colunas</a>
	</div>

	<?php
	// Skips posts shown higher up the page (inc/trending.php).
	$colunas = uf_home_section_query([
		'post_type'      => 'post',
		'category_name'  => 'colunas',
	], 3);

	if ($colunas->have_posts()) : ?>
		<div class="colunas-cards">
			<?php while ($colunas->have_posts()) : $colunas->the_post();
				$categories = get_the_category();
				$category_classes = '';
				if (! empty($categories)) {
					foreach ($categories as $cat) {
						$category_classes .= ' category-' . esc_attr($cat->slug);
					}
				}
			?>
				<div class="coluna-card<?php echo $category_classes; ?>">
					<div class="post-categories">
						<?php the_category(' '); ?>
					</div>
					<a href="<?php the_permalink(); ?>">
						<div class="coluna-bg">
							<?php
							// A real image (not a CSS background) so the browser can
							// lazy-load it; the title is the text over it, so no alt.
							if (has_post_thumbnail()) {
								the_post_thumbnail('medium', [
									'class'    => 'coluna-img',
									'alt'      => '',
									'loading'  => 'lazy',
									'decoding' => 'async',
								]);
							}
							?>
							<div class="coluna-content">
								<h3 class="post-title"><?php the_title(); ?></h3>
								<div class="post-info">
									<?php the_author(); ?> – <?php the_date(); ?>
								</div>
							</div>
						</div>
					</a>
				</div>
			<?php endwhile;

			wp_reset_postdata(); ?>
		</div>
	<?php else : ?>
		<p>Nenhuma coluna encontrada.</p>
	<?php endif; ?>
</section>