<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

get_header(); ?>

<div class="site-container uf-page">

	<main id="site-main">
		<?php
		while (have_posts()) :
			the_post(); ?>

			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<header class="entry-header">
					<?php if (function_exists('rank_math_the_breadcrumbs')) : ?>
						<nav class="breadcrumbs">
							<?php rank_math_the_breadcrumbs(); ?>
						</nav>
					<?php endif; ?>

					<h1 class="entry-title"><?php the_title(); ?></h1>
				</header>

				<div class="entry-content">
					<?php the_content(); ?>
				</div>
			</article>

		<?php endwhile; ?>
	</main>

	<?php if (is_active_sidebar('primary-sidebar')) : ?>
		<aside class="sidebar">
			<?php dynamic_sidebar('primary-sidebar'); ?>
		</aside>
	<?php endif; ?>

</div>

<?php get_footer();
