<?php
/**
 * Search engine data for event pages: MusicEvent structured data, an automatic
 * meta description, and "Agenda" instead of "Events" in breadcrumbs.
 *
 * Everything goes through Rank Math's filters, so nothing runs without it.
 */

if (!defined('ABSPATH')) {
	exit;
}

// Uses the shared helpers; load them here too so this file never runs without them.
require_once __DIR__ . '/helpers.php';

/**
 * Venue post, city term and address parts for an event.
 *
 * @param int $event_id Event post ID.
 * @return array{venue: ?WP_Post, name: string, address: string, city: string, region: string, city_term: string}
 */
function uf_get_event_place($event_id) {
	$place = [
		'venue'     => null,
		'name'      => '',
		'address'   => '',
		'city'      => '',
		'region'    => '',
		'city_term' => '',
	];

	$venue = function_exists('get_field') ? get_field('venue_post', $event_id) : null;
	$venue = $venue ? get_post($venue) : null;
	if (!$venue instanceof WP_Post) {
		return $place;
	}

	$place['venue']     = $venue;
	$place['name']      = get_the_title($venue);
	$place['address']   = trim((string) get_post_meta($venue->ID, 'venue_address', true));
	$place['city_term'] = uf_get_venue_city_name($venue);

	// City terms are "Cidade - UF".
	$parts = array_map('trim', explode(' - ', $place['city_term']));
	$place['city']   = $parts[0];
	$place['region'] = isset($parts[1]) && preg_match('/^[A-Z]{2}$/', $parts[1]) ? $parts[1] : '';

	return $place;
}

/**
 * Performer names: the lineup and opening acts fields, or the acts in the
 * title ("Banda + Banda (RS)") when the lineup is empty. Names are split on
 * commas, semicolons, "+" and line breaks, never on "e" or "&", which are part
 * of many band names.
 *
 * @param int $event_id Event post ID.
 * @return string[]
 */
function uf_get_event_performers($event_id) {
	$split = function ($text) {
		$names = preg_split('/\s*(?:,|;|\+|\n)\s*/u', (string) $text);
		return array_filter(array_map(function ($name) {
			// Drop a trailing state or country tag: "Banda (RS)".
			return trim(preg_replace('/\s*\([A-Z]{2,3}\)$/u', '', trim($name)));
		}, $names), 'strlen');
	};

	$names = $split(get_post_meta($event_id, 'lineup', true));
	if (!$names) {
		$names = $split(wp_specialchars_decode(get_the_title($event_id), ENT_QUOTES));
	}
	$names = array_merge($names, $split(get_post_meta($event_id, 'opening_acts', true)));

	return array_values(array_unique($names));
}

/**
 * Plain-text description of an event for search results and share cards.
 *
 * "Chuck Ragan: 7 de janeiro de 2027, Desgosto Bar, Florianópolis (SC).
  * Portas às 19h. Censura 18 anos. Ingressos e serviço completo."
 *
 * @param int $event_id Event post ID.
 * @return string Empty string when the event has no date.
 */
function uf_get_event_description($event_id) {
	$date = uf_format_event_date_long(get_post_meta($event_id, 'event_date', true));
	if ($date === '') {
		return '';
	}

	$title = wp_specialchars_decode(get_the_title($event_id), ENT_QUOTES);
	$place = uf_get_event_place($event_id);
	$where = implode(', ', array_filter([
		$place['name'],
		$place['city_term'] !== '' ? uf_format_city_name($place['city_term']) : '',
	]));

	if (uf_is_past_event($event_id)) {
		return sprintf(
			'%s foi em %s%s. Veja os próximos shows na agenda do Under Floripa.',
			$title,
			$date,
			$where !== '' ? ', ' . $where : ''
		);
	}

	$sentences = [$title . ': ' . $date . ($where !== '' ? ', ' . $where : '') . '.'];

	$doors = uf_format_doors_time(get_post_meta($event_id, 'doors_time', true));
	if ($doors !== '') {
		$sentences[] = 'Portas às ' . $doors . '.';
	}

	$min_age = trim((string) get_post_meta($event_id, 'min_age', true));
	if ($min_age !== '') {
		$sentences[] = 'Censura ' . mb_strtolower($min_age) . '.';
	}

	$sentences[] = get_post_meta($event_id, 'free_event', true)
		? 'Entrada gratuita.'
		: 'Ingressos e serviço completo.';

	return implode(' ', $sentences);
}

/**
 * MusicEvent structured data for an event, following Google's Event
 * requirements: name, startDate and a location with an address.
 *
 * @param int $event_id Event post ID.
 * @return array Empty when the event has no date or venue, which Google requires.
 */
function uf_get_event_schema($event_id) {
	$ymd   = (string) get_post_meta($event_id, 'event_date', true);
	$date  = DateTime::createFromFormat('!Ymd', $ymd, wp_timezone());
	$place = uf_get_event_place($event_id);
	if (!$date || !$place['venue']) {
		return [];
	}

	// With a doors time: "2027-01-07T19:00:00-03:00"; without one, the date alone.
	$start = $date->format('Y-m-d');
	$time  = (string) get_post_meta($event_id, 'doors_time', true);
	if (preg_match('/^(\d{1,2}):(\d{2})/', $time, $m)) {
		$date->setTime((int) $m[1], (int) $m[2]);
		$start = $date->format('c');
	}

	$url = get_permalink($event_id);

	$address = array_filter([
		'@type'           => 'PostalAddress',
		'streetAddress'   => $place['address'],
		'addressLocality' => $place['city'],
		'addressRegion'   => $place['region'],
		'addressCountry'  => 'BR',
	]);

	$schema = [
		'@type'               => 'MusicEvent',
		'@id'                 => $url . '#event',
		'name'                => wp_specialchars_decode(get_the_title($event_id), ENT_QUOTES),
		'url'                 => $url,
		'startDate'           => $start,
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
		'location'            => [
			'@type'   => 'Place',
			'name'    => $place['name'],
			'address' => $address,
		],
	];

	$description = uf_get_event_description($event_id);
	if ($description !== '') {
		$schema['description'] = $description;
	}

	$image = get_the_post_thumbnail_url($event_id, 'full');
	if ($image) {
		$schema['image'] = [$image];
	}

	$performers = uf_get_event_performers($event_id);
	if ($performers) {
		$schema['performer'] = array_map(function ($name) {
			return ['@type' => 'MusicGroup', 'name' => $name];
		}, $performers);
	}

	$tour = trim((string) get_post_meta($event_id, 'tour', true));
	if ($tour !== '') {
		$schema['superEvent'] = ['@type' => 'EventSeries', 'name' => $tour];
	}

	// Offers only for shows still to come. The price is unknown unless it is free.
	if (!uf_is_past_event($event_id)) {
		$ticket_link = (string) get_post_meta($event_id, 'ticket_link', true);
		if (get_post_meta($event_id, 'free_event', true)) {
			$schema['isAccessibleForFree'] = true;
			$schema['offers'] = [
				'@type'         => 'Offer',
				'price'         => '0',
				'priceCurrency' => 'BRL',
				'url'           => $ticket_link !== '' ? $ticket_link : $url,
			];
		} elseif ($ticket_link !== '') {
			$schema['offers'] = [
				'@type' => 'Offer',
				'url'   => $ticket_link,
			];
		}
	}

	return $schema;
}

// Rank Math: add the event to the page's structured data. Runs before
// uf_remove_past_event_offers() (priority 99), which stays as a safety net.
add_filter('rank_math/json_ld', 'uf_add_event_schema', 20, 2);
function uf_add_event_schema($data, $jsonld = null) {
	if (!is_array($data) || !is_singular('event')) {
		return $data;
	}

	// Leave a schema someone set up in Rank Math for this event alone.
	foreach ($data as $entity) {
		$types = is_array($entity) && isset($entity['@type']) ? (array) $entity['@type'] : [];
		foreach ($types as $type) {
			if (is_string($type) && substr($type, -5) === 'Event') {
				return $data;
			}
		}
	}

	$schema = uf_get_event_schema(get_queried_object_id());
	if ($schema) {
		$data['MusicEvent'] = $schema;
	}

	return $data;
}

// Rank Math: meta description (and, through it, og:description) for events
// that have none written in the editor.
add_filter('rank_math/frontend/description', 'uf_event_seo_description');
function uf_event_seo_description($description) {
	if (!is_singular('event')) {
		return $description;
	}

	$event_id = get_queried_object_id();
	if (trim((string) get_post_meta($event_id, 'rank_math_description', true)) !== '') {
		return $description;
	}

	$generated = uf_get_event_description($event_id);
	return $generated !== '' ? $generated : $description;
}

// Rank Math: the agenda is "Agenda" in breadcrumbs (and their BreadcrumbList
// structured data), not the post type's English admin name.
add_filter('rank_math/frontend/breadcrumb/items', 'uf_agenda_breadcrumb_label');
function uf_agenda_breadcrumb_label($crumbs) {
	if (!is_array($crumbs)) {
		return $crumbs;
	}

	$archive = untrailingslashit((string) get_post_type_archive_link('event'));
	foreach ($crumbs as $index => $crumb) {
		if (is_array($crumb) && isset($crumb[1]) && untrailingslashit((string) $crumb[1]) === $archive) {
			$crumbs[$index][0] = 'Agenda';
		}
	}

	if (uf_is_weekend_agenda()) {
		$crumbs[] = ['Fim de semana', uf_get_weekend_url()];
	}

	return $crumbs;
}
