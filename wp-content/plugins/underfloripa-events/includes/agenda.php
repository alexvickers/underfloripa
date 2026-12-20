<?php
// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit;
}

// Uses the shared helpers; load them here too so this file never runs without them.
require_once __DIR__ . '/helpers.php';

/**
 * Agenda page (/agenda): city filter through the "cidade" URL parameter, and
 * per-city title, description, canonical URL and robots.
 */

add_filter('query_vars', 'uf_agenda_query_vars');
function uf_agenda_query_vars($vars) {
	$vars[] = 'cidade';
	return $vars;
}

/**
 * Keep one URL per agenda view: an empty or unknown city goes to the plain
 * agenda, and a slug written differently goes to its canonical form.
 */
add_action('template_redirect', 'uf_agenda_redirect_city');
function uf_agenda_redirect_city() {
	if (!is_post_type_archive('event') || !isset($_GET['cidade'])) {
		return;
	}

	$raw  = wp_unslash($_GET['cidade']);
	$raw  = is_string($raw) ? $raw : '';
	$city = uf_get_agenda_city();

	if (!$city) {
		wp_safe_redirect(uf_get_agenda_url('', get_query_var('paged')), 301);
		exit;
	}

	if ($raw !== $city->slug) {
		wp_safe_redirect(uf_get_agenda_url($city->slug, get_query_var('paged')), 301);
		exit;
	}
}

add_filter('get_the_archive_title', 'uf_agenda_archive_title');
function uf_agenda_archive_title($title) {
	if (!is_post_type_archive('event')) {
		return $title;
	}

	$city = uf_get_agenda_city();
	if ($city) {
		return esc_html('Agenda de Shows e Eventos em ' . uf_format_city_name($city->name));
	}

	return esc_html('Agenda de Shows e Eventos Culturais em Florianópolis e no Brasil');
}

add_filter('get_the_archive_description', 'uf_agenda_archive_description');
function uf_agenda_archive_description($description) {
	if (!is_post_type_archive('event')) {
		return $description;
	}

	$city = uf_get_agenda_city();
	if ($city) {
		$text = sprintf(
			'Os próximos shows e eventos em %s: datas, locais, horários e ingressos.',
			uf_format_city_name($city->name)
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

	$city = uf_get_agenda_city();
	if ($city) {
		return 'Agenda de Shows e Eventos em ' . uf_format_city_name($city->name) . ' | Under Floripa';
	}

	return 'Agenda de Shows e Eventos em Florianópolis | Under Floripa';
}

// Rank Math: meta description.
add_filter('rank_math/frontend/description', 'uf_agenda_seo_description');
function uf_agenda_seo_description($description) {
	if (!is_post_type_archive('event')) {
		return $description;
	}

	$city = uf_get_agenda_city();
	if ($city) {
		return sprintf(
			'Agenda de shows e eventos em %s: datas, locais, horários e como garantir seu ingresso. Atualizada pelo Under Floripa.',
			uf_format_city_name($city->name)
		);
	}

	return 'Confira a agenda atualizada de shows e eventos culturais em Florianópolis. Saiba datas, locais, horários e como garantir seu ingresso.';
}

// Rank Math: each city page is its own canonical URL (Rank Math drops query strings).
add_filter('rank_math/frontend/canonical', 'uf_agenda_seo_canonical');
function uf_agenda_seo_canonical($canonical) {
	if (!is_post_type_archive('event')) {
		return $canonical;
	}

	$city = uf_get_agenda_city();
	if ($city) {
		return uf_get_agenda_url($city->slug, (int) get_query_var('paged'));
	}

	return $canonical;
}

// Rank Math: keep a city with no upcoming events out of search results.
add_filter('rank_math/frontend/robots', 'uf_agenda_seo_robots');
function uf_agenda_seo_robots($robots) {
	if (!is_post_type_archive('event')) {
		return $robots;
	}

	$city = uf_get_agenda_city();
	if ($city && !array_key_exists($city->slug, uf_get_cities_with_upcoming_events())) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'follow';
	}

	return $robots;
}
