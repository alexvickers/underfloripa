<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Repair the `ya:ovs:upload_date` meta tag that Rank Math PRO prints for posts
 * with a video. Its date format has an unescaped "T", which PHP turns into the
 * timezone name, so the tag reads "2026-12-19GMT-030000:20:00-03:00" instead of
 * "2026-12-19T00:20:00-03:00". Rebuilds the ISO 8601 date from the date and
 * time parts; any value it cannot parse is left as it is.
 *
 * Only runs when Rank Math applies the filter, so nothing breaks without it.
 */
function uf_fix_rank_math_video_upload_date($content)
{
	if (! is_string($content) || '' === $content) {
		return $content;
	}

	if (preg_match('/^(\d{4}-\d{2}-\d{2}).*?(\d{2}:\d{2}:\d{2}(?:[+-]\d{2}:\d{2}|Z))$/', $content, $matches)) {
		return $matches[1] . 'T' . $matches[2];
	}

	return $content;
}
add_filter('rank_math/opengraph/facebook/ya_ovs_upload_date', 'uf_fix_rank_math_video_upload_date');

/**
 * The home page is a static page, so Rank Math describes it like an article:
 * published and modified dates, "Escrito por" and "Tempo para leitura" labels,
 * and Article structured data. None of that fits a front page, so drop it there.
 */
function uf_rank_math_front_page_no_date($content)
{
	return is_front_page() ? '' : $content;
}
add_filter('rank_math/opengraph/facebook/article_published_time', 'uf_rank_math_front_page_no_date');
add_filter('rank_math/opengraph/facebook/article_modified_time', 'uf_rank_math_front_page_no_date');

function uf_rank_math_front_page_no_labels($data)
{
	return is_front_page() ? [] : $data;
}
add_filter('rank_math/opengraph/slack_enhanced_data', 'uf_rank_math_front_page_no_labels');

function uf_rank_math_front_page_no_article_schema($data)
{
	if (! is_front_page() || ! is_array($data)) {
		return $data;
	}

	foreach ($data as $key => $entity) {
		if (! is_array($entity) || empty($entity['@type'])) {
			continue;
		}

		$types = (array) $entity['@type'];
		if (array_intersect($types, ['Article', 'BlogPosting', 'NewsArticle'])) {
			unset($data[$key]);
		}
	}

	return $data;
}
add_filter('rank_math/json_ld', 'uf_rank_math_front_page_no_article_schema', 99);
