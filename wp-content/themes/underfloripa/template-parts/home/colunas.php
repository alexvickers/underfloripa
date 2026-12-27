<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

$uf_category = get_category_by_slug('colunas');
$uf_posts    = uf_get_home_column_posts(3);
global $post;
?>

<?php uf_the_ad('8767918142'); // AdSense: Under Floripa 2025 - Colunas ?>

<section class="home-section home-colunas">
	<div class="title">
		<h2>Colunas</h2>
		<?php if ($uf_category) : ?>
			<a href="<?php echo esc_url(get_category_link($uf_category->term_id)); ?>" class="section-link">Todas as colunas</a>
		<?php endif; ?>
	</div>

	<?php if ($uf_posts) : ?>
		<div class="home-colunas__cards">
			<?php foreach ($uf_posts as $post) : setup_postdata($post); ?>
				<?php $uf_column = uf_get_post_column(); ?>
				<article class="coluna-card <?php echo esc_attr(uf_get_column_class($uf_column)); ?>">
					<?php if (has_post_thumbnail()) : ?>
						<a href="<?php the_permalink(); ?>" class="coluna-card__image" tabindex="-1" aria-hidden="true">
							<?php the_post_thumbnail('medium_large', [
								'alt'      => get_the_title(),
								'loading'  => 'lazy',
								'decoding' => 'async',
								'sizes'    => '(max-width: 768px) 78vw, 320px',
							]); ?>
						</a>
					<?php endif; ?>
					<div class="coluna-card__text">
						<?php if ($uf_column) : ?>
							<a class="coluna-card__column" href="<?php echo esc_url(get_category_link($uf_column->term_id)); ?>"><?php echo esc_html($uf_column->name); ?></a>
						<?php endif; ?>
						<h3 class="coluna-card__title">
							<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						</h3>
						<?php get_template_part('template-parts/coluna-byline'); ?>
					</div>
				</article>
			<?php endforeach; ?>
			<?php wp_reset_postdata(); ?>
		</div>
	<?php else : ?>
		<p>Nenhuma coluna encontrada.</p>
	<?php endif; ?>
</section>
