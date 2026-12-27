<?php
/**
 * "Salvar na agenda": a Google Calendar link and an .ics file (Apple
 * Calendar, Outlook and others) for each upcoming event. Plain links, no script.
 */

if (!defined('ABSPATH')) {
	exit;
}

// Uses the shared helpers; load them here too so this file never runs without them.
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/seo.php';

// Events have no end time, and Google asks for one: doors time plus this many hours.
const UF_CALENDAR_HOURS = 4;

/**
 * What goes in the visitor's calendar for an event.
 *
 * With a doors time, "start" and "end" are UTC times ("20270107T220000Z");
 * without one the event takes the whole day ("20270107" and the day after).
 *
 * @param int $event_id Event post ID.
 * @return array{title: string, start: string, end: string, location: string, details: string}|array{} Empty for a past event or one without a date.
 */
function uf_get_event_calendar_data($event_id) {
	$date = DateTimeImmutable::createFromFormat('!Ymd', (string) get_post_meta($event_id, 'event_date', true), wp_timezone());
	if (!$date || uf_is_past_event($event_id)) {
		return [];
	}

	$doors = (string) get_post_meta($event_id, 'doors_time', true);
	if (preg_match('/^(\d{1,2}):(\d{2})/', $doors, $m)) {
		$from  = $date->setTime((int) $m[1], (int) $m[2])->setTimezone(new DateTimeZone('UTC'));
		$start = $from->format('Ymd\THis\Z');
		$end   = $from->modify('+' . UF_CALENDAR_HOURS . ' hours')->format('Ymd\THis\Z');
	} else {
		$start = $date->format('Ymd');
		$end   = $date->modify('+1 day')->format('Ymd');
	}

	// WordPress titles carry entities such as &#8220; for curly quotes.
	$plain = function ($text) {
		return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	};

	$place   = uf_get_event_place($event_id);
	$lineup  = trim((string) get_post_meta($event_id, 'lineup', true));
	$opening = trim((string) get_post_meta($event_id, 'opening_acts', true));
	$tickets = uf_get_event_ticket_url($event_id);
	$time    = uf_format_doors_time($doors);

	return [
		'title'    => $plain(get_the_title($event_id)),
		'start'    => $start,
		'end'      => $end,
		'location' => implode(', ', array_filter([
			$plain($place['name']),
			$place['address'],
			$place['city_term'],
		])),
		'details'  => implode("\n", array_filter([
			$lineup !== '' ? 'Com: ' . $lineup : '',
			$opening !== '' ? 'Abertura: ' . $opening : '',
			$time !== '' ? 'Abertura das portas: ' . $time : 'Horário a confirmar',
			$tickets !== '' ? 'Ingressos: ' . $tickets : '',
			'Mais informações: ' . get_permalink($event_id),
		])),
	];
}

/**
 * Google Calendar link that opens a new event already filled in.
 *
 * Print it with esc_attr(): esc_url() deletes the line breaks in the details.
 *
 * @param int $event_id Event post ID.
 * @return string Empty string when there is nothing to add.
 */
function uf_get_event_google_calendar_url($event_id) {
	$data = uf_get_event_calendar_data($event_id);
	if (!$data) {
		return '';
	}

	return 'https://calendar.google.com/calendar/render?' . http_build_query([
		'action'   => 'TEMPLATE',
		'text'     => $data['title'],
		'dates'    => $data['start'] . '/' . $data['end'],
		'location' => $data['location'],
		'details'  => $data['details'],
	], '', '&', PHP_QUERY_RFC3986);
}

/**
 * Address of an event's .ics file: the event page with ?calendario=ics.
 *
 * @param int $event_id Event post ID.
 * @return string
 */
function uf_get_event_ics_url($event_id) {
	return add_query_arg('calendario', 'ics', get_permalink($event_id));
}

/**
 * An event as an iCalendar file (RFC 5545).
 *
 * @param int $event_id Event post ID.
 * @return string Empty string when there is nothing to add.
 */
function uf_get_event_ics($event_id) {
	$data = uf_get_event_calendar_data($event_id);
	if (!$data) {
		return '';
	}

	$escape = function ($text) {
		return str_replace(["\r\n", "\r", "\n"], '\n', addcslashes($text, '\\;,'));
	};
	$type = strlen($data['start']) === 8 ? ';VALUE=DATE:' : ':';

	$lines = [
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//Under Floripa//Agenda//PT-BR',
		'CALSCALE:GREGORIAN',
		'METHOD:PUBLISH',
		'BEGIN:VEVENT',
		'UID:evento-' . (int) $event_id . '@' . wp_parse_url(home_url(), PHP_URL_HOST),
		'DTSTAMP:' . get_post_modified_time('Ymd\THis\Z', true, $event_id),
		'DTSTART' . $type . $data['start'],
		'DTEND' . $type . $data['end'],
		'SUMMARY:' . $escape($data['title']),
		'LOCATION:' . $escape($data['location']),
		'DESCRIPTION:' . $escape($data['details']),
		'URL:' . get_permalink($event_id),
		'END:VEVENT',
		'END:VCALENDAR',
	];

	// Lines longer than 75 bytes continue on the next one, after a space.
	$ics = '';
	foreach ($lines as $line) {
		$limit = 75;
		while (strlen($line) > $limit) {
			$part = mb_strcut($line, 0, $limit, 'UTF-8');
			$ics .= $part . "\r\n ";
			$line  = substr($line, strlen($part));
			$limit = 74;
		}
		$ics .= $line . "\r\n";
	}

	return $ics;
}

// Serves the .ics file. An address with nothing to add (a past event) goes to the event page.
add_action('template_redirect', 'uf_serve_event_ics', 5);
function uf_serve_event_ics() {
	if (!is_singular('event') || !isset($_GET['calendario'])) {
		return;
	}

	$event_id = get_queried_object_id();
	$ics      = $_GET['calendario'] === 'ics' && !post_password_required($event_id) ? uf_get_event_ics($event_id) : '';
	if ($ics === '') {
		wp_safe_redirect(get_permalink($event_id));
		exit;
	}

	// "inline" so phones open their calendar right away; computers download the file.
	header('Content-Type: text/calendar; charset=utf-8');
	header('Content-Disposition: inline; filename="' . sanitize_file_name(get_post_field('post_name', $event_id)) . '.ics"');
	header('X-Robots-Tag: noindex');
	echo $ics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}
