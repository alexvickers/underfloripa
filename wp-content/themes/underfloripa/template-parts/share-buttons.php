<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Reader share buttons (inc/share-buttons.php). "Copiar link" and
// "Mais opções" stay hidden until assets/js/share.js finds the browser can
// do them; the network links work without JavaScript.
if (! function_exists('uf_get_share_links') || ! uf_show_share_buttons()) {
	return;
}

$links = uf_get_share_links();
if (empty($links)) {
	return;
}

$kses  = uf_share_icon_kses();
$title = html_entity_decode(wp_strip_all_tags(get_the_title()), ENT_QUOTES, 'UTF-8');
?>

<div class="share-buttons" data-share-url="<?php echo esc_url(get_permalink()); ?>" data-share-title="<?php echo esc_attr($title); ?>">
	<p class="share-buttons__label" id="share-buttons-label-<?php the_ID(); ?>">Compartilhe</p>

	<ul class="share-buttons__list" aria-labelledby="share-buttons-label-<?php the_ID(); ?>">
		<li class="share-buttons__item share-buttons__item--native" hidden>
			<button type="button" class="share-buttons__button share-buttons__native">
				<?php echo wp_kses(uf_get_share_icon('share'), $kses); ?>
				<span class="share-buttons__text">Compartilhar</span>
			</button>
		</li>

		<?php foreach ($links as $network => $link) : ?>
			<li class="share-buttons__item">
				<a class="share-buttons__button share-buttons__button--<?php echo esc_attr($network); ?>"
					href="<?php echo esc_url($link['url']); ?>"
					target="_blank"
					rel="noopener noreferrer nofollow">
					<?php echo wp_kses(uf_get_share_icon($network), $kses); ?>
					<span class="visually-hidden">
						<?php echo esc_html(sprintf('Compartilhar no %s (abre em nova aba)', $link['label'])); ?>
					</span>
				</a>
			</li>
		<?php endforeach; ?>

		<li class="share-buttons__item share-buttons__item--copy" hidden>
			<button type="button" class="share-buttons__button share-buttons__copy">
				<span class="share-buttons__icon-default"><?php echo wp_kses(uf_get_share_icon('link'), $kses); ?></span>
				<span class="share-buttons__icon-done" hidden><?php echo wp_kses(uf_get_share_icon('check'), $kses); ?></span>
				<span class="share-buttons__text">Copiar link</span>
			</button>
		</li>
	</ul>

	<p class="share-buttons__status visually-hidden" role="status" aria-live="polite"></p>
</div>
