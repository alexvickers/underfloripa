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
 * Cities that the agenda treats as one place: the main city's slug, the slugs
 * of the cities merged into it, and the name shown for the group.
 *
 * São José is next to Florianópolis and readers don't tell them apart, so its
 * events are listed under Florianópolis.
 *
 * @return array<string, array{members: string[], name: string}>
 */
function uf_get_city_groups() {
	return apply_filters('uf_city_groups', [
		'florianopolis-sc' => [
			'members' => ['sao-jose-sc'],
			'name'    => 'Florianópolis e São José - SC',
		],
	]);
}

/**
 * The slug the agenda uses for a city: the main city's slug for a merged city,
 * otherwise the slug itself.
 *
 * @param string $city_slug A venue_city term slug.
 * @return string
 */
function uf_get_main_city_slug($city_slug) {
	foreach (uf_get_city_groups() as $main_slug => $group) {
		if (in_array($city_slug, $group['members'], true)) {
			return $main_slug;
		}
	}
	return $city_slug;
}

/**
 * Every venue_city slug that a city's agenda covers (the city and any cities merged into it).
 *
 * @param string $city_slug A venue_city term slug.
 * @return string[]
 */
function uf_get_city_group_slugs($city_slug) {
	$main_slug = uf_get_main_city_slug($city_slug);
	$groups    = uf_get_city_groups();
	return isset($groups[$main_slug])
		? array_values(array_unique(array_merge([$main_slug], $groups[$main_slug]['members'])))
		: [$main_slug];
}

/**
 * Name the agenda shows for a city ("Cidade - UF"), the group's name for a grouped city.
 *
 * @param string $city_slug A venue_city term slug.
 * @param string $fallback  The term name, used when the city is not grouped.
 * @return string
 */
function uf_get_city_name($city_slug, $fallback = '') {
	$groups = uf_get_city_groups();
	$main   = uf_get_main_city_slug($city_slug);
	return isset($groups[$main]['name']) ? $groups[$main]['name'] : $fallback;
}

/**
 * Approximate centre of each city the widget's "Perto de mim" button can pick,
 * keyed by the main city's venue_city slug.
 *
 * The visitor's position is compared with these in the browser only; it is
 * never sent to the site or anyone else. A city missing here is never picked
 * by the button but still works in the dropdown.
 *
 * @return array<string, array{0: float, 1: float}> [latitude, longitude] keyed by slug.
 */
function uf_get_city_coordinates() {
	return apply_filters('uf_city_coordinates', [
		'florianopolis-sc'      => [-27.5954, -48.5480],
		'blumenau-sc'           => [-26.9194, -49.0661],
		'balneario-camboriu-sc' => [-26.9906, -48.6348],
		'joinville-sc'          => [-26.3045, -48.8487],
		'curitiba-pr'           => [-25.4284, -49.2733],
		'porto-alegre-rs'       => [-30.0346, -51.2177],
		'sao-paulo-sp'          => [-23.5505, -46.6333],
		'rio-de-janeiro-rj'     => [-22.9068, -43.1729],
	]);
}

/**
 * Meta query that limits events to venues in one city, including the cities
 * merged into it (uf_get_city_groups()).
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
			'terms'    => uf_get_city_group_slugs($city_slug),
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
	$doors_time = uf_format_doors_time(get_post_meta($event_id, 'doors_time', true));
	$venue      = get_field('venue_post', $event_id);

	$venue_name = $venue ? get_the_title($venue) : '';
	$venue_city = $venue ? uf_get_venue_city_name($venue) : '';

	$formatted_date = $event_date ? date_i18n('d/m', strtotime($event_date)) : '';
	if ($doors_time) {
		$formatted_date .= ' - ' . $doors_time;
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

/**
 * Build and cache the cities and venues that have upcoming events (15 minutes).
 *
 * Stores the transients uf_cities_with_upcoming_events and
 * uf_venues_with_upcoming_events; uf_clear_upcoming_event_cache() empties both
 * when an event changes.
 *
 * @return array{cities: array<string, string>, venues: array<string, array<string, array{id: int, name: string}>>}
 */
function uf_build_upcoming_event_locations() {
	$event_query = new WP_Query(uf_get_upcoming_events_query_args([
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	]));

	$cities = [];
	$venues = [];
	foreach ($event_query->posts as $event_id) {
		$venue = get_field('venue_post', $event_id);
		$venue = $venue ? get_post($venue) : null;
		if (!$venue instanceof WP_Post) {
			continue;
		}
		$terms = get_the_terms($venue, 'venue_city');
		if (is_wp_error($terms) || empty($terms)) {
			continue;
		}

		$venue_name = get_the_title($venue);
		$venue_slug = $venue->post_name !== '' ? $venue->post_name : sanitize_title($venue_name);

		foreach ($terms as $term) {
			// A merged city (São José) is listed under its main city.
			$city_slug          = uf_get_main_city_slug($term->slug);
			$cities[$city_slug] = uf_get_city_name($city_slug, $term->name);
			if ($venue_slug !== '') {
				$venues[$city_slug][$venue_slug] = [
					'id'   => (int) $venue->ID,
					'name' => $venue_name,
				];
			}
		}
	}

	$by_name = function ($a, $b) {
		return strcasecmp(remove_accents($a), remove_accents($b));
	};
	uasort($cities, $by_name);
	foreach ($venues as $city_slug => $city_venues) {
		uasort($city_venues, function ($a, $b) use ($by_name) {
			return $by_name($a['name'], $b['name']);
		});
		$venues[$city_slug] = $city_venues;
	}

	set_transient('uf_cities_with_upcoming_events', $cities, 15 * MINUTE_IN_SECONDS);
	set_transient('uf_venues_with_upcoming_events', $venues, 15 * MINUTE_IN_SECONDS);

	return ['cities' => $cities, 'venues' => $venues];
}

/**
 * Cities (venue_city terms) that have upcoming events, cached for 15 minutes.
 * A merged city's events count for its main city, which carries the group's name.
 *
 * Shared by the sidebar widget and the agenda's city selector.
 *
 * @return array<string, string> Term names keyed by slug, sorted by name.
 */
function uf_get_cities_with_upcoming_events() {
	$cities = get_transient('uf_cities_with_upcoming_events');
	if ($cities === false) {
		$cities = uf_build_upcoming_event_locations()['cities'];
	}
	return $cities;
}

/**
 * Venues with upcoming events in one city, cached for 15 minutes.
 *
 * @param string $city_slug A venue_city term slug.
 * @return array<string, array{id: int, name: string}> Keyed by venue slug, sorted by name.
 */
function uf_get_venues_with_upcoming_events($city_slug) {
	$venues = get_transient('uf_venues_with_upcoming_events');
	if ($venues === false) {
		$venues = uf_build_upcoming_event_locations()['venues'];
	}
	return $venues[$city_slug] ?? [];
}

/**
 * Venue picked on the agenda page (the "local" URL parameter), within a city.
 *
 * Only venues with upcoming events count, so a venue page never lists nothing.
 *
 * @param WP_Term|null $city The agenda city (uf_get_agenda_city()).
 * @return array{id: int, name: string, slug: string}|null
 */
function uf_get_agenda_venue($city) {
	if (!$city instanceof WP_Term) {
		return null;
	}

	$slug = uf_get_agenda_venue_slug();
	if ($slug === '') {
		return null;
	}

	$venues = uf_get_venues_with_upcoming_events($city->slug);
	return isset($venues[$slug]) ? $venues[$slug] + ['slug' => $slug] : null;
}

/**
 * The "local" URL parameter, sanitized.
 *
 * @return string
 */
function uf_get_agenda_venue_slug() {
	$value = get_query_var('local');
	return is_string($value) ? sanitize_title($value) : '';
}

/**
 * City picked on the agenda page (the "cidade" URL parameter).
 *
 * A merged city's slug gives its main city, so /agenda/?cidade=sao-jose-sc
 * redirects to the Florianópolis agenda.
 *
 * @return WP_Term|null The venue_city term, or null for all cities or an unknown slug.
 */
function uf_get_agenda_city() {
	$value = get_query_var('cidade');
	$slug  = is_string($value) ? sanitize_title($value) : '';
	if ($slug === '') {
		return null;
	}

	$slug = uf_get_main_city_slug($slug);

	$term = get_term_by('slug', $slug, 'venue_city');
	return $term instanceof WP_Term ? $term : null;
}

/**
 * Agenda URL, optionally for one city, one venue in it, and a page.
 *
 * @param string $city_slug  A venue_city term slug, or '' for all cities.
 * @param int    $paged      Page number.
 * @param string $venue_slug A venue slug (needs a city), or '' for all venues.
 * @return string
 */
function uf_get_agenda_url($city_slug = '', $paged = 1, $venue_slug = '') {
	$url = get_post_type_archive_link('event');
	if (!$url) {
		$url = home_url('/agenda/');
	}

	if ($paged > 1) {
		$url = trailingslashit($url) . user_trailingslashit('page/' . (int) $paged, 'paged');
	}

	if ($city_slug === '') {
		return $url;
	}

	$url = add_query_arg('cidade', $city_slug, $url);
	return $venue_slug !== '' ? add_query_arg('local', $venue_slug, $url) : $url;
}

/**
 * City name for headings and titles: "Florianópolis - SC" becomes "Florianópolis (SC)".
 *
 * @param string $name venue_city term name ("Cidade - UF").
 * @return string
 */
function uf_format_city_name($name) {
	$parts = array_map('trim', explode(' - ', $name));
	if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
		return $parts[0] . ' (' . $parts[1] . ')';
	}
	return $name;
}

/**
 * Query arguments for the agenda page, optionally for one city or one venue.
 *
 * The agenda lists every upcoming event on one page, so a date is never split
 * between two pages.
 *
 * @param int    $paged     Unused; kept so themes that still pass a page number work.
 * @param string $city_slug A venue_city term slug, or '' for all cities.
 * @param int    $venue_id  A venue post ID, or 0 for every venue in the city.
 * @return array
 */
function uf_get_agenda_query_args($paged = 1, $city_slug = '', $venue_id = 0) {
	$args = [
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	];

	if ($venue_id > 0) {
		$args['meta_query'] = [
			'key'     => 'venue_post',
			'value'   => (int) $venue_id,
			'compare' => '=',
		];
	} elseif ($city_slug !== '') {
		$city_meta_query = uf_get_city_meta_query($city_slug);
		if (!$city_meta_query) {
			// A city with no venues has no events.
			return ['post_type' => 'event', 'post__in' => [0]];
		}
		$args['meta_query'] = $city_meta_query;
	}

	return uf_get_upcoming_events_query_args($args);
}

/**
 * The weekend the "Neste fim de semana" page covers, Friday to Sunday: the
 * coming one from Monday to Thursday, the current one from Friday to Sunday.
 *
 * @param DateTimeInterface|null $now The moment to count from; defaults to now, in the site's timezone.
 * @return array{0: string, 1: string} Friday and Sunday (Ymd).
 */
function uf_get_weekend_range($now = null) {
	$now    = DateTimeImmutable::createFromFormat('!Ymd', $now ? $now->format('Ymd') : current_time('Ymd'));
	$offset = 5 - (int) $now->format('N'); // Friday is 5; Saturday and Sunday count back to it.
	$friday = $now->modify(sprintf('%+d days', $offset));

	return [$friday->format('Ymd'), $friday->modify('+2 days')->format('Ymd')];
}

/**
 * Query arguments for this weekend's events that are still to come (days
 * already gone are left out), optionally for one city.
 *
 * @param string $city_slug A venue_city term slug, or '' for all cities.
 * @return array
 */
function uf_get_weekend_query_args($city_slug = '') {
	$args = uf_get_agenda_query_args(1, $city_slug);
	if (isset($args['meta_query'])) {
		// On top of "today or later" and the city.
		$args['meta_query'][] = [
			'key'     => 'event_date',
			'value'   => uf_get_weekend_range(),
			'compare' => 'BETWEEN',
			'type'    => 'NUMERIC',
		];
	}
	return $args;
}

/**
 * Cities with events this weekend, for the weekend page's city selector.
 * A merged city's events count for its main city.
 *
 * @return array<string, string> City names keyed by slug, sorted by name.
 */
function uf_get_weekend_cities() {
	static $cities = null;
	if ($cities !== null) {
		return $cities;
	}

	$cities = [];
	$query  = new WP_Query(uf_get_weekend_query_args());
	foreach ($query->posts as $event) {
		$terms = get_the_terms((int) get_post_meta($event->ID, 'venue_post', true), 'venue_city');
		if (is_wp_error($terms) || empty($terms)) {
			continue;
		}
		$slug          = uf_get_main_city_slug($terms[0]->slug);
		$cities[$slug] = uf_get_city_name($slug, $terms[0]->name);
	}
	uasort($cities, function ($a, $b) {
		return strcasecmp(remove_accents($a), remove_accents($b));
	});

	return $cities;
}

/**
 * Whether the current page is the weekend page (/agenda/fim-de-semana/).
 *
 * @return bool
 */
function uf_is_weekend_agenda() {
	return is_post_type_archive('event') && (bool) get_query_var('uf_weekend');
}

/**
 * URL of the weekend page, optionally for one city.
 *
 * @param string $city_slug A venue_city term slug, or '' for all cities.
 * @return string
 */
function uf_get_weekend_url($city_slug = '') {
	$url = trailingslashit(uf_get_agenda_url()) . user_trailingslashit('fim-de-semana');
	return $city_slug !== '' ? add_query_arg('cidade', $city_slug, $url) : $url;
}

/**
 * The weekend's dates in Portuguese: "1 a 3 de janeiro", or "30 de janeiro a
 * 1 de fevereiro" across two months.
 *
 * @return string
 */
function uf_format_weekend_range() {
	list($from, $to) = array_map(function ($ymd) {
		// "3 de janeiro de 2027" without the year.
		return implode(' de ', array_slice(explode(' de ', uf_format_event_date_long($ymd)), 0, 2));
	}, uf_get_weekend_range());

	list($from_day, $from_month) = explode(' de ', $from);
	return ($from_month === explode(' de ', $to)[1] ? $from_day : $from) . ' a ' . $to;
}

/**
 * Events grouped by date for the agenda list, earliest doors first within a
 * date and events without a doors time last.
 *
 * Also loads the events' venues and posters into the cache in one go, so the
 * list doesn't query them row by row.
 *
 * @param WP_Query $query An events query in date order (uf_get_agenda_query_args()).
 * @return array<string, WP_Post[]> Events keyed by date (Ymd).
 */
function uf_get_events_by_date($query) {
	$venue_ids = [];
	$days      = [];
	foreach ($query->posts as $event) {
		$venue_ids[] = (int) get_post_meta($event->ID, 'venue_post', true);
		$days[(string) get_post_meta($event->ID, 'event_date', true)][] = $event;
	}

	$venue_ids = array_unique(array_filter($venue_ids));
	if ($venue_ids) {
		get_posts([
			'post_type'      => 'venue',
			'post__in'       => $venue_ids,
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		]);
	}
	update_post_thumbnail_cache($query);

	foreach ($days as $date => $events) {
		usort($events, function ($a, $b) {
			$time_a = (string) get_post_meta($a->ID, 'doors_time', true);
			$time_b = (string) get_post_meta($b->ID, 'doors_time', true);
			return [$time_a === '', $time_a] <=> [$time_b === '', $time_b];
		});
		$days[$date] = $events;
	}

	return $days;
}

/**
 * Where to buy tickets for an event, or an empty string when there is nothing
 * to buy online: past events, free events and shows sold only at the door.
 *
 * @param int $event_id Event post ID.
 * @return string
 */
function uf_get_event_ticket_url($event_id) {
	if (
		uf_is_past_event($event_id)
		|| get_post_meta($event_id, 'free_event', true)
		|| get_post_meta($event_id, 'ticket_office', true)
	) {
		return '';
	}

	return (string) get_post_meta($event_id, 'ticket_link', true);
}

/**
 * Whether an event has already happened.
 *
 * True for the past_event status, and also for a published event whose date
 * is before today, so the page is right before the daily cron moves it.
 *
 * @param int|WP_Post|null $event Event post or ID; defaults to the current post.
 * @return bool
 */
function uf_is_past_event($event = null) {
	$event = get_post($event);
	if (!$event instanceof WP_Post || $event->post_type !== 'event') {
		return false;
	}

	if ($event->post_status === 'past_event') {
		return true;
	}

	$date = get_post_meta($event->ID, 'event_date', true);
	return is_string($date) && preg_match('/^\d{8}$/', $date) && $date < current_time('Ymd');
}

/**
 * An event date (ACF Ymd) in Portuguese: "24 de abril de 2025".
 *
 * @param string $ymd Date as stored by ACF.
 * @return string Empty string for a missing or invalid date.
 */
function uf_format_event_date_long($ymd) {
	$date = is_string($ymd) ? DateTime::createFromFormat('!Ymd', $ymd) : false;
	if (!$date) {
		return '';
	}

	$months = [
		1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
		'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
	];

	return $date->format('j') . ' de ' . $months[(int) $date->format('n')] . ' de ' . $date->format('Y');
}

/**
 * An event date for lists: "Sáb, 9 jan". The year is left out.
 *
 * @param string $ymd Date as stored by ACF.
 * @return string Empty string for a missing or invalid date.
 */
function uf_format_event_date_short($ymd) {
	$date = is_string($ymd) ? DateTime::createFromFormat('!Ymd', $ymd) : false;
	if (!$date) {
		return '';
	}

	$days   = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
	$months = [1 => 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];

	return $days[(int) $date->format('w')] . ', ' . $date->format('j') . ' ' . $months[(int) $date->format('n')];
}

/**
 * The month of an event date, for the agenda's headings: "Janeiro de 2027".
 *
 * @param string $ymd Date as stored by ACF.
 * @return string Empty string for a missing or invalid date.
 */
function uf_format_event_month($ymd) {
	// "9 de janeiro de 2027" without the day.
	$parts = explode(' de ', uf_format_event_date_long($ymd), 2);
	return isset($parts[1]) ? ucfirst($parts[1]) : '';
}

/**
 * A doors time in Brazilian style: "19h", or "19h30" when there are minutes.
 *
 * Takes the stored value ("19:00:00" or "19:00") or ACF's display value
 * ("7:00 pm").
 *
 * @param string $time Time as stored or displayed.
 * @return string Empty string for a missing or unreadable time.
 */
function uf_format_doors_time($time) {
	$time = is_string($time) ? trim($time) : '';
	if ($time === '') {
		return '';
	}

	$date = DateTime::createFromFormat('!H:i:s', $time)
		?: DateTime::createFromFormat('!H:i', $time)
		?: DateTime::createFromFormat('!g:i a', strtolower($time));
	if (!$date) {
		return '';
	}

	return $date->format('i') === '00' ? $date->format('G') . 'h' : $date->format('G\hi');
}

/**
 * Notice for a past event's page: when it happened, and where to find
 * upcoming shows at the same venue, in the same city, or on the agenda.
 *
 * Venue and city links only appear when they have upcoming events, so a
 * visitor never lands on an empty agenda.
 *
 * @param int|WP_Post|null $event Event post or ID; defaults to the current post.
 * @return string HTML, or an empty string when the event has not happened yet.
 */
function uf_render_past_event_notice($event = null) {
	$event = get_post($event);
	if (!uf_is_past_event($event)) {
		return '';
	}

	$venue = function_exists('get_field') ? get_field('venue_post', $event->ID) : null;
	$venue = $venue ? get_post($venue) : null;
	if (!$venue instanceof WP_Post) {
		$venue = null;
	}

	$city = null;
	if ($venue) {
		$terms = get_the_terms($venue->ID, 'venue_city');
		if (!is_wp_error($terms) && !empty($terms)) {
			$city = $terms[0];
		}
	}

	// The venue and city are in the page title, so the notice gives the date.
	// Labels avoid "no"/"na" before venue names, whose gender varies.
	$date = uf_format_event_date_long(get_post_meta($event->ID, 'event_date', true));
	$when = $date !== '' ? 'Foi em ' . $date . '.' : '';

	$links    = [];
	$upcoming = [];
	if ($city) {
		$city_slug   = uf_get_main_city_slug($city->slug);
		$city_venues = uf_get_venues_with_upcoming_events($city_slug);
		foreach ($city_venues as $venue_slug => $city_venue) {
			if ($city_venue['id'] === (int) $venue->ID) {
				$links[] = [
					'url'   => uf_get_agenda_url($city_slug, 1, $venue_slug),
					'label' => 'Agenda: ' . $city_venue['name'],
				];
				break;
			}
		}

		if (!empty($city_venues)) {
			$city_name = uf_format_city_name(uf_get_city_name($city_slug, $city->name));
			$links[]   = [
				'url'   => uf_get_agenda_url($city_slug),
				'label' => 'Agenda: ' . $city_name,
			];

			$meta_query = uf_get_city_meta_query($city_slug);
			if ($meta_query) {
				$query = new WP_Query(uf_get_upcoming_events_query_args([
					'posts_per_page' => 3,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_query'     => $meta_query,
				]));
				$upcoming = $query->posts;
			}
		}
	}

	$links[] = [
		'url'   => uf_get_agenda_url(),
		'label' => 'Agenda completa',
	];

	$html  = '<aside class="uf-past-event" role="note">';
	$html .= '<p class="uf-past-event__title">Este show já aconteceu</p>';
	if ($when !== '') {
		$html .= '<p class="uf-past-event__when">' . esc_html($when) . '</p>';
	}

	if ($upcoming) {
		$html .= '<p class="uf-past-event__next">Próximos shows em ' . esc_html($city_name) . ':</p>';
		$html .= '<ul class="uf-past-event__upcoming">';
		foreach ($upcoming as $event_id) {
			$html .= uf_render_widget_event_item($event_id);
		}
		$html .= '</ul>';
	}

	$html .= '<p class="uf-past-event__links">';
	foreach ($links as $link) {
		$html .= '<a class="button" href="' . esc_url($link['url']) . '">' . esc_html($link['label']) . '</a> ';
	}
	$html .= '</p>';
	$html .= '</aside>';

	return $html;
}
