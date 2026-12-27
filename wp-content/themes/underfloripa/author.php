<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// A writer's page: photo, bio and Instagram, then everything they published.
global $wp_query;

$uf_author_id = (int) get_queried_object_id();
$uf_name      = get_the_author_meta('display_name', $uf_author_id);
$uf_bio       = get_the_author_meta('description', $uf_author_id);
$uf_instagram = uf_get_author_instagram_url($uf_author_id);
$uf_total     = (int) $wp_query->found_posts;

get_header(); ?>

<main id="site-content" role="main" class="site-container archive">
	<div class="content-with-sidebar">
		<div id="posts-column">
			<header class="archive-header">
				<?php if (function_exists('rank_math_the_breadcrumbs')) : ?>
					<nav class="breadcrumbs">
						<?php rank_math_the_breadcrumbs(); ?>
					</nav>
				<?php endif; ?>

				<div class="author-profile">
					<div class="author-profile__photo">
						<?php echo uf_get_author_avatar_html($uf_author_id); // Escaped in inc/authors.php. ?>
					</div>
					<div class="author-profile__text">
						<h1 class="archive-title"><?php echo esc_html($uf_name); ?></h1>
						<?php if ($uf_bio) : ?>
							<div class="author-profile__bio"><?php echo wp_kses_post(wpautop($uf_bio)); ?></div>
						<?php endif; ?>
						<p class="author-profile__facts">
							<?php if ($uf_total) : ?>
								<span><?php echo esc_html(number_format_i18n($uf_total) . ($uf_total === 1 ? ' texto publicado' : ' textos publicados')); ?></span>
							<?php endif; ?>
							<?php if ($uf_instagram) : ?>
								<a href="<?php echo esc_url($uf_instagram); ?>" target="_blank" rel="noopener noreferrer">Instagram<span class="visually-hidden"> de <?php echo esc_html($uf_name); ?> (abre em nova aba)</span></a>
							<?php endif; ?>
						</p>
					</div>
				</div>
			</header>

			<?php uf_the_ad('8848643347'); ?>

			<div class="archive-posts news-list news-list--one-author" id="posts-container">
				<?php if (have_posts()) : ?>
					<?php while (have_posts()) : the_post(); ?>
						<?php get_template_part('template-parts/content', uf_get_listing_template('archive')); // Same as "load more". ?>
						<?php uf_the_listing_ad($wp_query); ?>
					<?php endwhile; ?>
				<?php else : ?>
					<p>Nenhum texto publicado ainda.</p>
				<?php endif; ?>
			</div><!-- #posts-container -->

			<?php get_template_part('template-parts/load-more-spinner'); ?>
		</div>
	</div>

	<aside class="sidebar">
		<?php dynamic_sidebar('primary-sidebar'); ?>
	</aside>
</main>

<?php get_footer();
