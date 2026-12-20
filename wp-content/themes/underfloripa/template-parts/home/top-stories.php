<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Trending posts (most read in the last days, plus editor pins). See inc/trending.php.
$destaques_ids = uf_get_destaques_ids();
uf_home_shown_ids($destaques_ids);

$top_stories = new WP_Query([
	'post_type'           => 'post',
	'post__in'            => $destaques_ids ?: [0],
	'orderby'             => 'post__in',
	'posts_per_page'      => count($destaques_ids),
	'ignore_sticky_posts' => true,
	'no_found_rows'       => true,
]);

if ($top_stories->have_posts()) : ?>
	<section class="top-stories">
		<div class="site-container">
			<h2>Destaques</h2>
			<div class="top-stories-grid">
				<?php while ($top_stories->have_posts()) : $top_stories->the_post(); ?>
					<article class="top-story">
						<div class="post-categories">
							<?php the_category(''); ?>
						</div>
						<a href="<?php the_permalink(); ?>">
							<div class="top-story-img">
								<?php
								the_post_thumbnail(
									[320, 180],
									[
										'class'         => 'lcp',
										'alt'           => get_the_title(),
										'fetchpriority' => 'high',
										'loading'       => 'eager',
										'decoding'      => 'async',
									]
								);
								?>
							</div>
							<span class="top-story-date"><?php echo get_the_date(); ?></span>
							<h3 class="top-story-title"><?php the_title(); ?></h3>
						</a>
					</article>
				<?php endwhile; ?>
			</div>
		</div>
	</section>
<?php endif;

wp_reset_postdata();
