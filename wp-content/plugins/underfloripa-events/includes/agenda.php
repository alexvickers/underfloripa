<?php
// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit;
}

// Uses the shared helpers; load them here too so this file never runs without them.
require_once __DIR__ . '/helpers.php';

/**
 * Agenda page (/agenda): city filter through the "cidade" URL parameter, venue
 * filter within a city through "local", and per-city and per-venue title,
 * description, canonical URL and robots. Also the weekend page
 * (/agenda/fim-de-semana/), which takes the city filter too.
 */

add_filter('query_vars', 'uf_agenda_query_vars');
function uf_agenda_query_vars($vars) {
	$vars[] = 'cidade';
	$vars[] = 'local';
	$vars[] = 'uf_weekend';
	return $vars;
}

// /agenda/fim-de-semana/ is the agenda with only this weekend's events. The
// rule goes on top, or WordPress would look for an event with that slug.
const UF_WEEKEND_REWRITE = '^agenda/fim-de-semana/?$';

add_action('init', 'uf_add_weekend_rewrite');
function uf_add_weekend_rewrite() {
	add_rewrite_rule(UF_WEEKEND_REWRITE, 'index.php?post_type=event&uf_weekend=1', 'top');
}

// The plugin is updated by uploading files, which runs no activation hook, so
// the saved rules are rebuilt once when they don't have the weekend page yet.
add_action('wp_loaded', 'uf_flush_weekend_rewrite');
function uf_flush_weekend_rewrite() {
	$rules = get_option('rewrite_rules');
	if (is_array($rules) && $rules && !isset($rules[UF_WEEKEND_REWRITE])) {
		flush_rewrite_rules(false);
	}
}

/**
 * Keep one URL per agenda view: an empty or unknown city goes to the plain
 * agenda, an empty or unknown venue (or one with no upcoming events) goes to
 * its city, and a slug written differently goes to its canonical form. The
 * agenda is a single page, so /agenda/page/2/ and the like go to the first.
 */
add_action('template_redirect', 'uf_agenda_redirect_city');
function uf_agenda_redirect_city() {
	if (!is_post_type_archive('event') || is_feed()) {
		return;
	}

	// The weekend page filters by city only.
	if (uf_is_weekend_agenda()) {
		if (isset($_GET['cidade']) || isset($_GET['local'])) {
			$city = uf_get_agenda_city();
			if (!$city || isset($_GET['local']) || $_GET['cidade'] !== $city->slug) {
				wp_safe_redirect(uf_get_weekend_url($city ? $city->slug : ''), 301);
				exit;
			}
		}
		return;
	}

	$paged = (int) get_query_var('paged');
	if (!isset($_GET['cidade']) && !isset($_GET['local'])) {
		if ($paged > 1) {
			wp_safe_redirect(uf_get_agenda_url(), 301);
			exit;
		}
		return;
	}

	$raw_city   = isset($_GET['cidade']) && is_string($_GET['cidade']) ? wp_unslash($_GET['cidade']) : null;
	$raw_venue  = isset($_GET['local']) && is_string($_GET['local']) ? wp_unslash($_GET['local']) : null;
	$venue_slug = uf_get_agenda_venue_slug();
	$city       = uf_get_agenda_city();

	// A venue without a city: find the city it is in.
	if (!$city && $venue_slug !== '') {
		foreach (array_keys(uf_get_cities_with_upcoming_events()) as $city_slug) {
			if (isset(uf_get_venues_with_upcoming_events($city_slug)[$venue_slug])) {
				wp_safe_redirect(uf_get_agenda_url($city_slug, 1, $venue_slug), 301);
				exit;
			}
		}
	}

	if (!$city) {
		wp_safe_redirect(uf_get_agenda_url(), 301);
		exit;
	}

	$venue = uf_get_agenda_venue($city);
	$canonical_venue = $venue ? $venue['slug'] : '';

	if ($paged > 1 || $raw_city !== $city->slug || ($raw_venue !== null && ($raw_venue === '' || $raw_venue !== $canonical_venue))) {
		wp_safe_redirect(uf_get_agenda_url($city->slug, 1, $canonical_venue), 301);
		exit;
	}
}

/**
 * Place name for the current agenda view: "Venue, Cidade (UF)", "Cidade (UF)" or ''.
 *
 * @return string
 */
function uf_agenda_place_name() {
	$city = uf_get_agenda_city();
	if (!$city) {
		return '';
	}

	$place = uf_format_city_name(uf_get_city_name($city->slug, $city->name));
	$venue = uf_get_agenda_venue($city);

	return $venue ? $venue['name'] . ', ' . $place : $place;
}

add_filter('get_the_archive_title', 'uf_agenda_archive_title');
function uf_agenda_archive_title($title) {
	if (!is_post_type_archive('event')) {
		return $title;
	}

	$place = uf_agenda_place_name();
	if (uf_is_weekend_agenda()) {
		return esc_html('Shows neste fim de semana' . ($place !== '' ? ' em ' . $place : ''));
	}
	if ($place !== '') {
		return esc_html('Agenda de Shows e Eventos em ' . $place);
	}

	return esc_html('Agenda de Shows e Eventos Culturais em Florianópolis e no Brasil');
}

add_filter('get_the_archive_description', 'uf_agenda_archive_description');
function uf_agenda_archive_description($description) {
	if (!is_post_type_archive('event')) {
		return $description;
	}

	$place = uf_agenda_place_name();
	if (uf_is_weekend_agenda()) {
		$text = sprintf('Os shows e eventos de sexta a domingo, %s.', uf_format_weekend_range());
	} elseif ($place !== '') {
		$text = sprintf(
			'Os próximos shows e eventos em %s: datas, locais, horários e ingressos.',
			$place
		);
	} else {
		$text = 'Confira os melhores shows, festas e eventos culturais em Florianópolis. Atualizamos nossa agenda semanalmente com as principais atrações da cena local, da música independente e os grandes shows Brasil afora.';
	}

	return '<p>' . esc_html($text) . '</p>';
}

// Rank Math: title tag.
add_filter('rank_math/frontend/title', 'uf_agenda_seo_title');
function uf_agenda_seo_title($title) {
	if (!is_post_type_archive('event')) {
		return $title;
	}

	$place = uf_agenda_place_name();
	if (uf_is_weekend_agenda()) {
		return 'Shows neste fim de semana em ' . ($place !== '' ? $place : 'Florianópolis e no Brasil') . ' | Under Floripa';
	}
	if ($place !== '') {
		return 'Agenda de Shows e Eventos em ' . $place . ' | Under Floripa';
	}

	return 'Agenda de Shows e Eventos em Florianópolis | Under Floripa';
}

// Rank Math: meta description.
add_filter('rank_math/frontend/description', 'uf_agenda_seo_description');
function uf_agenda_seo_description($description) {
	if (!is_post_type_archive('event')) {
		return $description;
	}

	$place = uf_agenda_place_name();
	if (uf_is_weekend_agenda()) {
		return sprintf(
			'O que fazer neste fim de semana, %s: shows e eventos em %s, com locais, horários e ingressos.',
			uf_format_weekend_range(),
			$place !== '' ? $place : 'Florianópolis e em outras cidades'
		);
	}
	if ($place !== '') {
		return sprintf(
			'Agenda de shows e eventos em %s: datas, locais, horários e como garantir seu ingresso. Atualizada pelo Under Floripa.',
			$place
		);
	}

	return 'Confira a agenda atualizada de shows e eventos culturais em Florianópolis. Saiba datas, locais, horários e como garantir seu ingresso.';
}

// Rank Math: each city and venue page is its own canonical URL (Rank Math drops query strings).
add_filter('rank_math/frontend/canonical', 'uf_agenda_seo_canonical');
function uf_agenda_seo_canonical($canonical) {
	if (!is_post_type_archive('event')) {
		return $canonical;
	}

	$city = uf_get_agenda_city();
	if (uf_is_weekend_agenda()) {
		return uf_get_weekend_url($city ? $city->slug : '');
	}
	if ($city) {
		$venue = uf_get_agenda_venue($city);
		return uf_get_agenda_url($city->slug, (int) get_query_var('paged'), $venue ? $venue['slug'] : '');
	}

	return $canonical;
}

// Rank Math: keep a city with no upcoming events (or none this weekend) out of search results.
add_filter('rank_math/frontend/robots', 'uf_agenda_seo_robots');
function uf_agenda_seo_robots($robots) {
	if (!is_post_type_archive('event')) {
		return $robots;
	}

	$city   = uf_get_agenda_city();
	$cities = uf_is_weekend_agenda() ? uf_get_weekend_cities() : uf_get_cities_with_upcoming_events();
	if ($city && !array_key_exists($city->slug, $cities)) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}

	return $robots;
}
