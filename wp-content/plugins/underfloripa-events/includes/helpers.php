<?php
// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Query arguments for upcoming events (today or later, soonest first).
 *
 * Pass overrides as in WP_Query. A 'meta_query' given here is added to the
 * date condition, not swapped for it.
 *
 * @param array $args WP_Query arguments to merge in.
 * @return array
 */
function uf_get_upcoming_events_query_args($args = []) {
	$meta_query = [
		'relation' => 'AND',
		'uf_upcoming' => [
			'key'     => 'event_date',
			'value'   => current_time('Ymd'),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		],
	];

	if (!empty($args['meta_query'])) {
		$meta_query[] = $args['meta_query'];
	}
	unset($args['meta_query']);

	return array_merge([
		'post_type'      => 'event',
		'post_status'    => 'publish',
		'posts_per_page' => 5,
		'meta_key'       => 'event_date',
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => $meta_query,
	], $args);
}

/**
 * Meta query that limits events to venues in one city.
 *
 * @param string $city_slug A venue_city term slug.
 * @return array|false Meta query clause, or false when the city has no venues.
 */
function uf_get_city_meta_query($city_slug) {
	$venue_ids = get_posts([
		'post_type'      => 'venue',
		'fields'         => 'ids',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
		'tax_query'      => [[
			'taxonomy' => 'venue_city',
			'field'    => 'slug',
			'terms'    => $city_slug,
		]],
	]);

	if (empty($venue_ids)) {
		return false;
	}

	return [
		'key'     => 'venue_post',
		'value'   => $venue_ids,
		'compare' => 'IN',
	];
}

/**
 * Name of a venue's city, or an empty string.
 *
 * @param WP_Post|int|null $venue Venue post or ID.
 * @return string
 */
function uf_get_venue_city_name($venue) {
	$venue_id = $venue instanceof WP_Post ? $venue->ID : (int) $venue;
	if (!$venue_id) {
		return '';
	}

	$terms = get_the_terms($venue_id, 'venue_city');
	if (is_wp_error($terms) || empty($terms)) {
		return '';
	}

	return $terms[0]->name;
}

/**
 * IDs of the next events shown in the sidebar widget, cached for 15 minutes.
 *
 * The cache key includes today's date, so a new day never serves yesterday's
 * list. uf_clear_upcoming_event_cache() empties it when an event changes.
 *
 * @return int[]
 */
function uf_get_widget_event_ids() {
	$key = 'uf_widget_event_ids_' . current_time('Ymd');
	$ids = get_transient($key);

	if ($ids === false) {
		$query = new WP_Query(uf_get_upcoming_events_query_args([
			'fields'        => 'ids',
			'no_found_rows' => true,
		]));
		$ids = array_map('intval', $query->posts);
		set_transient($key, $ids, 15 * MINUTE_IN_SECONDS);
	}

	return $ids;
}

/**
 * HTML for one event in the sidebar widget list.
 *
 * Used for the first page load and for the city filter, so both look the same.
 *
 * @param int $event_id Event post ID.
 * @return string
 */
function uf_render_widget_event_item($event_id) {
	$title      = get_the_title($event_id);
	$event_date = get_field('event_date', $event_id);
	$doors_time = get_field('doors_time', $event_id);
	$venue      = get_field('venue_post', $event_id);

	$venue_name = $venue ? get_the_title($venue) : '';
	$venue_city = $venue ? uf_get_venue_city_name($venue) : '';

	$formatted_date = $event_date ? date_i18n('d/m', strtotime($event_date)) : '';
	if ($doors_time) {
		$formatted_date .= ' - ' . date_i18n('H:i', strtotime($doors_time));
	}

	$html  = '<li class="event">';
	$html .= '<a href="' . esc_url(get_permalink($event_id)) . '">';
	$html .= '<h4>' . esc_html($title) . ($venue_city ? ' - ' . esc_html($venue_city) : '') . '</h4>';
	$html .= '</a>';
	$html .= '<small>' . esc_html($formatted_date) . '</small><br>';
	if ($venue_name || $venue_city) {
		$html .= '<small>' . esc_html(implode(', ', array_filter([$venue_name, $venue_city]))) . '</small>';
	}
	$html .= '</li>';

	return $html;
}
