<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit;
}

// Uses the shared helpers; load them here too so this file never runs without them.
require_once __DIR__ . '/helpers.php';

add_action('wp_ajax_uf_filter_events_by_city', 'uf_filter_events_by_city');
add_action('wp_ajax_nopriv_uf_filter_events_by_city', 'uf_filter_events_by_city');

/**
 * Sidebar widget city filter: prints the widget's event list items for a city.
 */
function uf_filter_events_by_city() {
	check_ajax_referer('uf_events_filter_nonce', 'nonce');

	$city = sanitize_text_field(wp_unslash($_POST['city'] ?? ''));

	if ($city === '') {
		$event_ids = uf_get_widget_event_ids();
	} else {
		$city_meta_query = uf_get_city_meta_query($city);
		$event_ids = [];

		if ($city_meta_query) {
			$query = new WP_Query(uf_get_upcoming_events_query_args([
				'fields'        => 'ids',
				'no_found_rows' => true,
				'meta_query'    => $city_meta_query,
			]));
			$event_ids = $query->posts;
		}
	}

	if (empty($event_ids)) {
		echo '<li class="event">Nenhum evento encontrado.</li>';
		wp_die();
	}

	foreach ($event_ids as $event_id) {
		echo uf_render_widget_event_item($event_id); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the renderer.
	}

	wp_die();
}
