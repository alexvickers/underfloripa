<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

// Uses the shared helpers; load them here too so this file never runs without them.
require_once __DIR__ . '/helpers.php';

/**
 * Event URLs with the city: when an event is published (or scheduled) for the
 * first time, its slug becomes "title-city", for example /agenda/thrice-sao-paulo/.
 *
 * Only new events: an event that was already published keeps its URL, so
 * existing links and rankings stay. A slug typed by hand is kept too.
 */

// After the post and its fields are saved, so the venue is known.
add_action('wp_after_insert_post', 'uf_add_city_to_event_slug', 10, 4);
function uf_add_city_to_event_slug($post_id, $post, $update, $post_before) {
	if ($post->post_type !== 'event' || wp_is_post_revision($post_id)) {
		return;
	}

	// Only when the event goes live for the first time.
	$live = ['publish', 'future', 'past_event', 'private'];
	if (!in_array($post->post_status, ['publish', 'future'], true)) {
		return;
	}
	if ($post_before instanceof WP_Post && in_array($post_before->post_status, $live, true)) {
		return;
	}

	$title = sanitize_title($post->post_title);
	if ($title === '') {
		return;
	}

	// Keep a slug typed by hand: only replace the one WordPress made from the title.
	if ($post->post_name !== '' && !preg_match('/^' . preg_quote($title, '/') . '(-\d+)?$/', $post->post_name)) {
		return;
	}

	$city = uf_get_event_slug_city($post_id);
	if ($city === '') {
		return;
	}

	// A title that already ends with the city ("Festival X Florianópolis") stays as is.
	if (preg_match('/(^|-)' . preg_quote($city, '/') . '$/', $title)) {
		return;
	}

	$slug = wp_unique_post_slug($title . '-' . $city, $post_id, $post->post_status, $post->post_type, $post->post_parent);
	if ($slug === $post->post_name) {
		return;
	}

	// The update below is not a first publish, so it doesn't come back here.
	wp_update_post([
		'ID'        => $post_id,
		'post_name' => $slug,
	]);
}

/**
 * The event's city for its slug, without the state: "São Paulo - SP" gives "sao-paulo".
 *
 * @param int $event_id Event post ID.
 * @return string Sanitized slug part, or '' when the venue has no city.
 */
function uf_get_event_slug_city($event_id) {
	$venue = get_post_meta($event_id, 'venue_post', true);
	$name  = uf_get_venue_city_name((int) $venue);
	if ($name === '') {
		return '';
	}

	$parts = explode(' - ', $name);
	return sanitize_title(trim($parts[0]));
}
