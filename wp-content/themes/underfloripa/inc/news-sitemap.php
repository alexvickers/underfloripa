<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Google News sitemap at /news-sitemap.xml.
 *
 * Replaces Rank Math PRO's News Sitemap module, so the site only needs the
 * free Rank Math. Lists posts published in the last two days (Google's
 * limit), with the news: tags Google News reads. Added to Rank Math's sitemap
 * index and to robots.txt.
 *
 * The request is answered on `parse_request`, before Rank Math's own sitemap
 * router (which would treat "news-sitemap.xml" as an unknown sitemap type),
 * so no rewrite rule is added and nothing needs flushing.
 *
 * Steps aside when Rank Math PRO's News Sitemap module is active, so the two
 * never answer at the same address.
 */

const UF_NEWS_SITEMAP_SLUG      = 'news-sitemap.xml';
const UF_NEWS_SITEMAP_TRANSIENT = 'uf_news_sitemap';
const UF_NEWS_SITEMAP_VERSION   = '1';

/**
 * Whether our news sitemap should run (Rank Math PRO's module is not on).
 *
 * @return bool
 */
function uf_news_sitemap_enabled() {
	$pro_module = defined('RANK_MATH_PRO_FILE')
		&& class_exists('\RankMath\Helper')
		&& \RankMath\Helper::is_module_active('news-sitemap');

	return (bool) apply_filters('uf_news_sitemap_enabled', ! $pro_module);
}

/**
 * Public URL of the news sitemap.
 *
 * @return string
 */
function uf_news_sitemap_url() {
	return home_url('/' . UF_NEWS_SITEMAP_SLUG);
}

/**
 * Whether Rank Math (or a post's own settings) marks the post noindex.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function uf_news_sitemap_is_noindex($post_id) {
	$robots = get_post_meta($post_id, 'rank_math_robots', true);

	return is_array($robots) && in_array('noindex', $robots, true);
}

/**
 * Build the sitemap XML and the date of its newest post, cached.
 *
 * @return array{xml: string, lastmod: string}
 */
function uf_news_sitemap_data() {
	$cached = get_transient(UF_NEWS_SITEMAP_TRANSIENT);
	if (is_array($cached) && isset($cached['xml'], $cached['lastmod'])) {
		return $cached;
	}

	// Google News only reads articles from the last two days.
	$cutoff = gmdate('Y-m-d H:i:s', current_time('timestamp', true) - 2 * DAY_IN_SECONDS);

	$args = apply_filters('uf_news_sitemap_query_args', [
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'posts_per_page'         => 1000, // Google's maximum per news sitemap.
		'orderby'                => 'date',
		'order'                  => 'DESC',
		'has_password'           => false,
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
		'date_query'             => [
			[
				'column'    => 'post_date_gmt',
				'after'     => $cutoff,
				'inclusive' => true,
			],
		],
	]);

	$query    = new WP_Query($args);
	$name     = apply_filters('uf_news_sitemap_publication_name', 'Under Floripa');
	// Google wants an ISO 639 code here ("pt"), not a locale like "pt-BR".
	$language = apply_filters('uf_news_sitemap_language', 'pt');
	$lastmod  = '';
	$entries  = '';

	foreach ($query->posts as $post) {
		if (uf_news_sitemap_is_noindex($post->ID)) {
			continue;
		}

		$title = html_entity_decode(wp_strip_all_tags(get_the_title($post)), ENT_QUOTES, 'UTF-8');
		$date  = get_post_time(DATE_W3C, true, $post);

		if ($lastmod === '') {
			$lastmod = $date;
		}

		$entries .= "\t<url>\n";
		$entries .= "\t\t<loc>" . esc_url(get_permalink($post)) . "</loc>\n";
		$entries .= "\t\t<news:news>\n";
		$entries .= "\t\t\t<news:publication>\n";
		$entries .= "\t\t\t\t<news:name>" . esc_xml($name) . "</news:name>\n";
		$entries .= "\t\t\t\t<news:language>" . esc_xml($language) . "</news:language>\n";
		$entries .= "\t\t\t</news:publication>\n";
		$entries .= "\t\t\t<news:publication_date>" . esc_xml($date) . "</news:publication_date>\n";
		$entries .= "\t\t\t<news:title>" . esc_xml($title) . "</news:title>\n";
		$entries .= "\t\t</news:news>\n";
		$entries .= "\t</url>\n";
	}

	$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
	$xml .= $entries;
	$xml .= '</urlset>' . "\n";

	$data = [
		'xml'     => $xml,
		'lastmod' => $lastmod,
	];

	// Short lifetime as well as clearing on publish, so posts drop off after two days.
	set_transient(UF_NEWS_SITEMAP_TRANSIENT, $data, 15 * MINUTE_IN_SECONDS);

	return $data;
}

/**
 * Answer /news-sitemap.xml before WordPress or Rank Math route the request.
 *
 * @param WP $wp Current WordPress environment.
 */
function uf_news_sitemap_serve($wp) {
	if ($wp->request !== UF_NEWS_SITEMAP_SLUG || ! uf_news_sitemap_enabled()) {
		return;
	}

	$data = uf_news_sitemap_data();

	status_header(200);
	header('Content-Type: application/xml; charset=UTF-8');
	header('X-Robots-Tag: noindex, follow', true);
	echo $data['xml']; // phpcs:ignore WordPress.Security.EscapeOutput -- every value is escaped with esc_url()/esc_xml() when built.
	exit;
}
add_action('parse_request', 'uf_news_sitemap_serve', 0);

/**
 * Add the news sitemap to Rank Math's sitemap index (free plugin filter).
 *
 * @param string $xml Extra index entries.
 * @return string
 */
function uf_news_sitemap_index_entry($xml) {
	if (! uf_news_sitemap_enabled()) {
		return $xml;
	}

	$data   = uf_news_sitemap_data();
	$entry  = "\t<sitemap>\n";
	$entry .= "\t\t<loc>" . esc_url(uf_news_sitemap_url()) . "</loc>\n";
	if ($data['lastmod'] !== '') {
		$entry .= "\t\t<lastmod>" . esc_xml($data['lastmod']) . "</lastmod>\n";
	}
	$entry .= "\t</sitemap>\n";

	return $xml . $entry;
}
add_filter('rank_math/sitemap/index', 'uf_news_sitemap_index_entry');

/**
 * List the news sitemap in robots.txt. Runs after Rank Math's robots.txt
 * editor (priority 10), which replaces the whole file.
 *
 * @param string $output Robots.txt content.
 * @param string $public Whether the site is public ("0" or "1").
 * @return string
 */
function uf_news_sitemap_robots_txt($output, $public) {
	if ('0' === (string) $public || ! uf_news_sitemap_enabled()) {
		return $output;
	}

	$line = 'Sitemap: ' . uf_news_sitemap_url();
	if (strpos($output, $line) !== false) {
		return $output;
	}

	return rtrim($output) . "\n" . $line . "\n";
}
add_filter('robots_txt', 'uf_news_sitemap_robots_txt', 99, 2);

/**
 * Clear our cache, and Rank Math's sitemap cache so its index lists the
 * news sitemap (or stops listing it).
 *
 * @param bool $rank_math Also clear Rank Math's cached sitemaps.
 */
function uf_news_sitemap_clear_cache($rank_math = false) {
	delete_transient(UF_NEWS_SITEMAP_TRANSIENT);

	if ($rank_math && class_exists('\RankMath\Sitemap\Cache')) {
		\RankMath\Sitemap\Cache::invalidate_storage();
	}
}

/**
 * Refresh the sitemap when a post is published, unpublished or edited.
 *
 * @param string  $new_status New status.
 * @param string  $old_status Old status.
 * @param WP_Post $post       Post.
 */
function uf_news_sitemap_on_status_change($new_status, $old_status, $post) {
	if ($post->post_type === 'post' && ($new_status === 'publish' || $old_status === 'publish')) {
		uf_news_sitemap_clear_cache();
	}
}
add_action('transition_post_status', 'uf_news_sitemap_on_status_change', 10, 3);

/**
 * Refresh the sitemap when a published post's Rank Math robots setting
 * (noindex) changes.
 *
 * @param int    $meta_id  Meta ID.
 * @param int    $post_id  Post ID.
 * @param string $meta_key Meta key.
 */
function uf_news_sitemap_on_meta_change($meta_id, $post_id, $meta_key) {
	if ($meta_key === 'rank_math_robots' && get_post_type($post_id) === 'post') {
		uf_news_sitemap_clear_cache();
	}
}
add_action('updated_post_meta', 'uf_news_sitemap_on_meta_change', 10, 3);
add_action('added_post_meta', 'uf_news_sitemap_on_meta_change', 10, 3);
add_action('deleted_post_meta', 'uf_news_sitemap_on_meta_change', 10, 3);

/**
 * Rebuild Rank Math's cached sitemap index once after the theme is switched
 * on or a new version of this file is uploaded (deploys are by hand, so
 * there is no activation hook to rely on).
 */
function uf_news_sitemap_maybe_refresh_index() {
	if (get_option('uf_news_sitemap_version') === UF_NEWS_SITEMAP_VERSION) {
		return;
	}

	update_option('uf_news_sitemap_version', UF_NEWS_SITEMAP_VERSION, false);
	uf_news_sitemap_clear_cache(true);
}
add_action('init', 'uf_news_sitemap_maybe_refresh_index', 20);

/**
 * Same on theme switch: rebuild now, and again on the next load if the
 * theme comes back.
 */
function uf_news_sitemap_on_theme_switch() {
	delete_option('uf_news_sitemap_version');
	uf_news_sitemap_clear_cache(true);
}
add_action('after_switch_theme', 'uf_news_sitemap_on_theme_switch');
add_action('switch_theme', 'uf_news_sitemap_on_theme_switch');
