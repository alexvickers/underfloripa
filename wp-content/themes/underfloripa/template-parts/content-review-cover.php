<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// A review in the grid of the Resenhas and genre pages, and in their "load
// more": the shared review card with a large cover.
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('review-cover'); ?>>
	<?php
	get_template_part('template-parts/review-card', null, [
		'post'  => get_post(),
		'size'  => 'medium_large',
		'sizes' => '(max-width: 640px) 46vw, (max-width: 1024px) 31vw, 330px',
	]);
	?>
</article>
