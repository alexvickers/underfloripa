<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Current writers: authors (and co-authors) with at least one published
 * post in the last 12 months, shown by the "Autores atuais" block on the Sobre page.
 */

/**
 * IDs of authors with a published post in the last 12 months, in
 * alphabetical order of display name.
 *
 * The list is cached for a day (so an author drops off once their last post
 * turns a year old) and cleared whenever a post is published, unpublished or
 * edited while published, and when a user is deleted.
 *
 * @return int[]
 */
function uf_get_current_writer_ids() {
	$ids = get_transient('uf_current_writer_ids');

	if (false === $ids) {
		global $wpdb;

		$since = date_create_immutable(current_time('mysql'))->modify('-12 months')->format('Y-m-d H:i:s');

		$author_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_author FROM {$wpdb->posts}
				WHERE post_type = 'post' AND post_status = 'publish' AND post_date >= %s",
				$since
			)
		);

		// Co-authors (inc/coauthors.php): one serialized list of IDs per post.
		$coauthor_lists = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT m.meta_value FROM {$wpdb->postmeta} m
				INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
				WHERE m.meta_key = %s AND m.meta_value <> ''
				AND p.post_type = 'post' AND p.post_status = 'publish' AND p.post_date >= %s",
				UF_COAUTHORS_META,
				$since
			)
		);
		foreach ($coauthor_lists as $list) {
			$author_ids = array_merge($author_ids, (array) maybe_unserialize($list));
		}

		$ids = [];
		if (! empty($author_ids)) {
			// Sorted by name, and drops IDs of users that no longer exist.
			$ids = get_users([
				'include' => array_unique(array_map('absint', $author_ids)),
				'orderby' => 'display_name',
				'order'   => 'ASC',
				'fields'  => 'ID',
			]);
		}

		$ids = array_map('intval', $ids);
		set_transient('uf_current_writer_ids', $ids, DAY_IN_SECONDS);
	}

	/**
	 * Filters the current writers shown on the Sobre page, for example to
	 * leave out a shared editorial account.
	 *
	 * @param int[] $ids Author user IDs.
	 */
	return (array) apply_filters('uf_current_writer_ids', $ids);
}

/**
 * Clears the current writers cache when a post enters, leaves or is updated
 * in the published state (covers author changes and trashing).
 */
function uf_clear_current_writers_cache_on_status($new_status, $old_status, $post) {
	if ('post' !== $post->post_type) {
		return;
	}
	if ('publish' === $new_status || 'publish' === $old_status) {
		delete_transient('uf_current_writer_ids');
	}
}
add_action('transition_post_status', 'uf_clear_current_writers_cache_on_status', 10, 3);

function uf_clear_current_writers_cache() {
	delete_transient('uf_current_writer_ids');
}
add_action('deleted_user', 'uf_clear_current_writers_cache');
