<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// A story on Coberturas (category-coberturas.php and its "load more"): a large
// photo with the headline under it. On the page's dark band ('stage' in $args)
// and in the home page's section, the headline goes over the photo and the
// 'lead' is the large one ('main_image' when it is also the page's main image).
// Without a photo, the headline fills a dark box.
$uf_stage   = ! empty($args['stage']);
$uf_lead    = ! empty($args['lead']);
$uf_heading = ($args['heading'] ?? '') === 'h3' ? 'h3' : 'h2';

$uf_classes = ['cobertura'];
if ($uf_stage) {
	$uf_classes[] = 'cobertura--stage';
} else {
	$uf_classes[] = 'post-fade-in';
}
if ($uf_lead) {
	$uf_classes[] = 'cobertura--lead';
}
if (! has_post_thumbnail()) {
	$uf_classes[] = 'cobertura--no-photo';
}

$uf_image = [
	'itemprop' => 'image',
	'alt'      => get_the_title(),
	'loading'  => 'lazy',
	'decoding' => 'async',
	'sizes'    => $uf_stage ? '(max-width: 768px) 100vw, 460px' : '(max-width: 900px) 100vw, 1000px',
];
if ($uf_lead) {
	$uf_image['sizes'] = '(max-width: 768px) 170vw, 900px'; // Taller than wide on phones, so the photo is cropped at the sides.
}
if (! empty($args['main_image'])) {
	unset($uf_image['loading'], $uf_image['decoding']);
	$uf_image['class'] = 'lcp';
}
?>

<article
	<?php post_class($uf_classes); ?>
	id="post-<?php the_ID(); ?>"
	itemscope
	itemtype="https://schema.org/Article">

	<?php if (has_post_thumbnail()) : ?>
		<a href="<?php the_permalink(); ?>" class="cobertura__photo" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail('large', $uf_image); ?>
		</a>
	<?php endif; ?>

	<div class="cobertura__text">
		<<?php echo $uf_heading; ?> class="cobertura__title" itemprop="headline">
			<a href="<?php the_permalink(); ?>" itemprop="url"><?php the_title(); ?></a>
		</<?php echo $uf_heading; ?>>
		<div class="news-meta">
			<time datetime="<?php echo esc_attr(get_the_date('c')); ?>" itemprop="datePublished">
				<?php echo esc_html(get_the_date()); ?>
			</time>
			<span class="news-meta__author" itemprop="author" itemscope itemtype="https://schema.org/Person">
				<a href="<?php echo esc_url(get_author_posts_url(get_the_author_meta('ID'))); ?>" itemprop="name"><?php the_author(); ?></a>
			</span>
		</div>
	</div>
</article>
