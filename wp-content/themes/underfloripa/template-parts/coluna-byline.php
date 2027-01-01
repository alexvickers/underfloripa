<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Who wrote a column text, with their photos, and when.
?>

<div class="coluna-byline">
	<?php foreach (uf_get_post_author_ids() as $uf_author_id) : ?>
		<span class="coluna-byline__photo"><?php echo uf_get_author_avatar_html($uf_author_id); // Escaped in inc/authors.php. ?></span>
	<?php endforeach; ?>
	<span class="coluna-byline__text">
		<span class="coluna-byline__author"><?php echo uf_get_post_authors_links(); // Escaped in inc/coauthors.php. ?></span>
		<time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
	</span>
</div>
