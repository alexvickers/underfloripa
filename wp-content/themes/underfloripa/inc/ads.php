<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Google AdSense boxes, loaded only when the reader gets near them.
 *
 * The box is printed without Google's code. assets/js/lazy-ads.js turns it into
 * a real ad unit when it comes close to the screen. Until then the <ins> has no
 * "adsbygoogle" class, because Google fills the first unfilled unit with that
 * class on the page, not the one that asked.
 */
if (! defined('UF_ADSENSE_CLIENT')) {
	define('UF_ADSENSE_CLIENT', 'ca-pub-2855642712528671');
}

/**
 * Print an ad box.
 *
 * @param string $slot AdSense ad unit id.
 * @param array  $args {
 *     Optional.
 *
 *     @type string $class Class of the box. Default 'responsive-ad'.
 *     @type string $style Inline style of the ad unit. Default 'display:block'.
 *     @type array  $data  AdSense data attributes, name without "data-" => value.
 *                         Default: the responsive "auto" format.
 * }
 */
function uf_the_ad($slot, $args = [])
{
	$args = wp_parse_args($args, [
		'class' => 'responsive-ad',
		'style' => 'display:block',
		'data'  => [
			'ad-format'             => 'auto',
			'full-width-responsive' => 'true',
		],
	]);

	$attributes = '';
	foreach ($args['data'] as $name => $value) {
		$attributes .= sprintf(' data-%s="%s"', esc_attr($name), esc_attr($value));
	}

	printf(
		'<div class="lazy-google-ad %s"><ins style="%s" data-ad-client="%s" data-ad-slot="%s"%s></ins></div>',
		esc_attr($args['class']),
		esc_attr($args['style']),
		esc_attr(UF_ADSENSE_CLIENT),
		esc_attr($slot),
		$attributes // Escaped above.
	);
}
