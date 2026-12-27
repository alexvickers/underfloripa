<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Who wrote a column text, with their photo, and when.
$uf_author_id = (int) get_the_author_meta('ID');
?>

<div class="coluna-byline">
	<span class="coluna-byline__photo"><?php echo uf_get_author_avatar_html($uf_author_id); // Escaped in inc/authors.php. ?></span>
	<span class="coluna-byline__text">
		<a class="coluna-byline__author" href="<?php echo esc_url(get_author_posts_url($uf_author_id)); ?>"><?php the_author(); ?></a>
		<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
	</span>
</div>
