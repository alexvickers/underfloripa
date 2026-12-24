<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Category filter on Notícias (page-noticias.php) and on the category pages it
// links to (archive.php). Plain links, no script. See inc/noticias.php.
$uf_filter_links = uf_get_noticias_filter_links();

if (count($uf_filter_links) < 2) {
	return;
}
?>

<nav class="news-filter" aria-label="Filtrar notícias por categoria">
	<ul>
		<?php foreach ($uf_filter_links as $uf_link) : ?>
			<li>
				<a href="<?php echo esc_url($uf_link['url']); ?>"<?php echo $uf_link['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html($uf_link['label']); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
