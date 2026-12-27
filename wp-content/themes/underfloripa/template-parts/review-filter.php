<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Genre filter and sort switch on the Resenhas page. Plain links, no script.
// See inc/reviews-archive.php.
$uf_view_links = uf_get_reviews_view_links();
$uf_navs       = [
	['class' => 'news-filter review-filter', 'label' => 'Filtrar resenhas por gênero', 'links' => $uf_view_links['genres']],
	['class' => 'review-sort', 'label' => 'Ordenar resenhas', 'links' => $uf_view_links['sorts']],
];

foreach ($uf_navs as $uf_nav) :
?>
	<nav class="<?php echo esc_attr($uf_nav['class']); ?>" aria-label="<?php echo esc_attr($uf_nav['label']); ?>">
		<ul>
			<?php foreach ($uf_nav['links'] as $uf_link) : ?>
				<li>
					<a href="<?php echo esc_url($uf_link['url']); ?>"<?php echo $uf_link['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html($uf_link['label']); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
<?php
endforeach;
