<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Google AdSense boxes, loaded only when the reader gets near them.
 *
 * The box is printed without Google's code. assets/js/lazy-ads.js turns it into
 * a real ad unit when it comes close to the screen, once the reader has scrolled,
 * touched, moved the mouse or pressed a key. Until then the <ins> has no
 * "adsbygoogle" class, because Google fills the first unfilled unit with that
 * class on the page, not the one that asked.
 */
if (! defined('UF_ADSENSE_CLIENT')) {
	define('UF_ADSENSE_CLIENT', 'ca-pub-2855642712528671');
}

/**
 * Site Kit prints Google's ad library at the top of every page, where it loads
 * before the page's main image. Leave it out: lazy-ads.js loads the library
 * when the first ad needs it.
 */
add_filter('googlesitekit_adsense_tag_blocked', '__return_true');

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

/**
 * Print the ad between two stories of a listing, inside the loop: after the
 * sixth story (three full rows of cards), when at least two more follow. "Load
 * more" doesn't call this, so a listing never gets a second one.
 *
 * @param WP_Query $query The listing's query.
 * @param int      $above Stories of the query shown above the list, such as a lead.
 */
function uf_the_listing_ad($query, $above = 0)
{
	$shown = $query->current_post + 1 - $above;

	if ($shown === 6 && $query->post_count - $above - $shown >= 2) {
		uf_the_ad('8848643347', ['class' => 'responsive-ad list-ad']);
	}
}

/**
 * The agenda date to print an ad after: the first one that brings the list to
 * at least 10 shows, when at least 5 more follow.
 *
 * @param array $days Shows by date, from uf_get_events_by_date().
 * @return string Date (Ymd), or '' for no ad.
 */
function uf_get_agenda_ad_date($days)
{
	$left  = array_sum(array_map('count', $days));
	$shown = 0;

	foreach ($days as $date => $day_events) {
		$shown += count($day_events);
		$left  -= count($day_events);
		if ($shown >= 10) {
			return $left >= 5 ? (string) $date : '';
		}
	}

	return '';
}
