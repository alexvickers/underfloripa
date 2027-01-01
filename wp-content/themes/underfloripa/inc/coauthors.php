<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Co-authors: stories signed by more than one writer.
 *
 * The first name is always the post's own author, picked in the editor as
 * usual. The others are users picked in the "Coautores" box (ACF user field
 * "uf_coauthors", acf-json/group_6b47e1c0a2d31.json), in the order they should
 * appear. Every byline goes through the functions below, and a story is listed
 * on the page of each of its authors.
 *
 * The field only credits people: who may edit a post is unchanged.
 */

const UF_COAUTHORS_META = 'uf_coauthors';

/**
 * IDs of everyone who signs a post: its author, then the co-authors. Repeats
 * and users that no longer exist are dropped.
 *
 * @param WP_Post|int|null $post Defaults to the current post.
 * @return int[]
 */
function uf_get_post_author_ids($post = null)
{
	$post = get_post($post);
	if (! $post) {
		return [];
	}

	$coauthors = $post->post_type === 'post' ? get_post_meta($post->ID, UF_COAUTHORS_META, true) : [];
	$coauthors = is_array($coauthors) ? array_map('absint', $coauthors) : [];
	$coauthors = array_filter($coauthors, 'get_userdata');

	return array_values(array_unique(array_merge([(int) $post->post_author], $coauthors)));
}

/**
 * Join names or links: "A", "A e B", "A, B e C".
 *
 * @param string[] $items
 * @return string
 */
function uf_join_authors($items)
{
	$last = array_pop($items);

	return $items ? implode(', ', $items) . ' e ' . $last : (string) $last;
}

/**
 * Names of everyone who signs a post, as plain text (not escaped).
 *
 * @param WP_Post|int|null $post Defaults to the current post.
 * @return string
 */
function uf_get_post_authors_names($post = null)
{
	return uf_join_authors(array_map(function ($author_id) {
		return get_the_author_meta('display_name', $author_id);
	}, uf_get_post_author_ids($post)));
}

/**
 * Names of everyone who signs a post, each linking to their page. Escaped.
 *
 * @param WP_Post|int|null $post Defaults to the current post.
 * @param array            $args 'rel': the links' rel attribute.
 *                               'microdata': mark each name as a schema.org
 *                               author of the surrounding item.
 * @return string
 */
function uf_get_post_authors_links($post = null, $args = [])
{
	$microdata = ! empty($args['microdata']);
	$attrs     = empty($args['rel']) ? '' : sprintf(' rel="%s"', esc_attr($args['rel']));
	$attrs    .= $microdata ? ' itemprop="name"' : '';

	return uf_join_authors(array_map(function ($author_id) use ($attrs, $microdata) {
		$link = sprintf(
			'<a href="%s"%s>%s</a>',
			esc_url(get_author_posts_url($author_id)),
			$attrs,
			esc_html(get_the_author_meta('display_name', $author_id))
		);

		return $microdata
			? '<span itemprop="author" itemscope itemtype="https://schema.org/Person">' . $link . '</span>'
			: $link;
	}, uf_get_post_author_ids($post)));
}

/**
 * The author part of a card's date and author line (.news-meta). Escaped.
 *
 * @param bool $microdata See uf_get_post_authors_links().
 * @return string
 */
function uf_get_news_meta_authors($microdata = false)
{
	// On an author's page the name is hidden, except when others sign too.
	$shared = count(uf_get_post_author_ids()) > 1 ? ' news-meta__author--shared' : '';

	return '<span class="news-meta__author' . $shared . '">'
		. uf_get_post_authors_links(null, ['microdata' => $microdata])
		. '</span>';
}

/**
 * Everyone who signs a post as schema.org Person data: one person, or a list
 * when there are several.
 *
 * @param WP_Post|int|null $post Defaults to the current post.
 * @return array
 */
function uf_get_post_authors_json_ld($post = null)
{
	$people = array_map(function ($author_id) {
		$url = get_author_posts_url($author_id);

		return [
			'@type' => 'Person',
			'@id'   => $url,
			'name'  => get_the_author_meta('display_name', $author_id),
			'url'   => $url,
		];
	}, uf_get_post_author_ids($post));

	return count($people) === 1 ? $people[0] : $people;
}

/**
 * Name the co-authors in Rank Math's Article data too. Posts with one author
 * keep Rank Math's own output.
 */
function uf_coauthors_json_ld($data)
{
	if (! is_array($data) || ! is_singular('post')) {
		return $data;
	}

	$post = get_queried_object();
	if (count(uf_get_post_author_ids($post)) < 2) {
		return $data;
	}

	foreach ($data as $key => $entity) {
		if (is_array($entity) && array_intersect((array) ($entity['@type'] ?? []), ['Article', 'NewsArticle', 'BlogPosting'])) {
			$data[$key]['author'] = uf_get_post_authors_json_ld($post);
		}
	}

	return $data;
}
add_filter('rank_math/json_ld', 'uf_coauthors_json_ld', 99);

/**
 * Every name in the "Written by" line of link previews (Slack and others),
 * where Rank Math puts the post's author.
 */
function uf_coauthors_link_preview($data)
{
	if (is_array($data) && is_singular('post')) {
		$post = get_queried_object();
		$key  = array_search(get_the_author_meta('display_name', $post->post_author), $data, true);
		if ($key !== false) {
			$data[$key] = uf_get_post_authors_names($post);
		}
	}

	return $data;
}
add_filter('rank_math/opengraph/slack_enhanced_data', 'uf_coauthors_link_preview');

/**
 * Every name in the RSS feed.
 */
function uf_coauthors_feed_name($name)
{
	return is_feed() && in_the_loop() ? uf_get_post_authors_names() : $name;
}
add_filter('the_author', 'uf_coauthors_feed_name');

/**
 * An author's page (and its feed) also lists the stories they co-signed. Its
 * "load more" sets the same flag in inc/listings.php.
 */
function uf_coauthors_author_archive($query)
{
	if (! is_admin() && $query->is_main_query() && $query->is_author()) {
		$query->set('uf_with_coauthored', true);
	}
}
add_action('pre_get_posts', 'uf_coauthors_author_archive');

/**
 * Widen the author condition of queries with 'uf_with_coauthored' set.
 *
 * WordPress writes it as "post_author IN (5)" or "(post_author = 5)". The
 * field is saved as a serialized list of ID strings, so "5" is matched with
 * its quotes.
 */
function uf_coauthors_posts_where($where, $query)
{
	if (! $query->get('uf_with_coauthored')) {
		return $where;
	}

	global $wpdb;
	$column = preg_quote($wpdb->posts . '.post_author', '/');

	return preg_replace_callback(
		"/$column IN \((\d+)\)|\($column = (\d+)\)/",
		function ($match) use ($wpdb) {
			$author_id = (int) ($match[2] ?? $match[1]);

			return $wpdb->prepare(
				"({$wpdb->posts}.post_author = %d OR {$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s))",
				$author_id,
				UF_COAUTHORS_META,
				'%' . $wpdb->esc_like('"' . $author_id . '"') . '%'
			);
		},
		$where
	);
}
add_filter('posts_where', 'uf_coauthors_posts_where', 10, 2);

/**
 * The co-authors are saved after the post itself, so the caches that show
 * names are cleared again when the field changes.
 */
function uf_coauthors_clear_caches($meta_id, $post_id, $meta_key)
{
	$post = $meta_key === UF_COAUTHORS_META ? get_post($post_id) : null;
	if ($post) {
		uf_clear_current_writers_cache();
		uf_bump_related_posts_cache($post->post_status, $post->post_status, $post);
	}
}
add_action('added_post_meta', 'uf_coauthors_clear_caches', 10, 3);
add_action('updated_post_meta', 'uf_coauthors_clear_caches', 10, 3);
add_action('deleted_post_meta', 'uf_coauthors_clear_caches', 10, 3);

/**
 * Title of the box in the editor, in the user's language. The ACF admin
 * itself keeps the saved title.
 */
function uf_coauthors_group_title($title, $group)
{
	$screen = function_exists('get_current_screen') ? get_current_screen() : null;

	return $screen && $screen->base === 'post' && ($group['key'] ?? '') === 'group_6b47e1c0a2d31'
		? esc_html__('Coautores', 'underfloripa')
		: $title;
}
add_filter('acf/get_field_group_title', 'uf_coauthors_group_title', 10, 2);

/**
 * People in the "Coautores" box by the name the site shows, not their login.
 */
function uf_coauthors_field_result($text, $user)
{
	return $user instanceof WP_User && $user->display_name !== '' ? esc_html($user->display_name) : $text;
}
add_filter('acf/fields/user/result/key=field_6b47e1c0a2d32', 'uf_coauthors_field_result', 10, 2);
