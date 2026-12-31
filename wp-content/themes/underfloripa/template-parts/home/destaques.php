<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Trending posts (most read in the last days, plus editor pins). See inc/trending.php.
$destaques_ids = uf_get_destaques_ids();
uf_home_shown_ids($destaques_ids);

$destaques = new WP_Query([
	'post_type'           => 'post',
	'post__in'            => $destaques_ids ?: [0],
	'orderby'             => 'post__in',
	'posts_per_page'      => count($destaques_ids),
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
]);

if ($destaques->have_posts()) : ?>
	<section class="destaques">
		<div class="site-container">
			<h2>Destaques</h2>
			<div class="destaques-grid">
				<?php while ($destaques->have_posts()) : $destaques->the_post(); ?>
					<?php
					// On phones the other Destaques sit in a row the reader swipes
					// (CSS scroll-snap, no script). On wider screens the wrapper
					// takes no space (display: contents) and the grid is unchanged.
					if (1 === $destaques->current_post) :
						?>
						<div class="destaques-row">
					<?php endif; ?>
					<article class="destaque<?php echo 0 === $destaques->current_post ? ' destaque--lead' : ''; ?>">
						<div class="post-categories">
							<?php the_category(''); ?>
						</div>
						<a href="<?php the_permalink(); ?>">
							<div class="destaque-img">
								<?php
								// All five are on screen at once on computers, so none is
								// lazy: any of them can be the page's main image there. The
								// first is the main image on phones and has priority everywhere.
								$destaque_image = [
									'alt'      => get_the_title(),
									'loading'  => 'eager',
									'decoding' => 'async',
									// Real card widths (sass/sections/_destaques.scss).
									'sizes'    => '(max-width: 640px) 72vw, (max-width: 768px) 50vw, (max-width: 1350px) 19vw, 250px',
								];
								if (0 === $destaques->current_post) {
									$destaque_image['fetchpriority'] = 'high';
									$destaque_image['sizes']         = str_replace('72vw', '100vw', $destaque_image['sizes']);
								} else {
									uf_the_wide_screen_preload(get_post_thumbnail_id(), [320, 180], $destaque_image['sizes']);
								}
								the_post_thumbnail([320, 180], $destaque_image);
								?>
							</div>
							<span class="destaque-date"><?php echo get_the_date(); ?></span>
							<h3 class="destaque-title"><?php the_title(); ?></h3>
						</a>
					</article>
				<?php endwhile; ?>
				<?php if ($destaques->post_count > 1) : ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif;

wp_reset_postdata();
