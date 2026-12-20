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
