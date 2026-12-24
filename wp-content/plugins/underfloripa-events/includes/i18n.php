<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Admin texts in Portuguese and English.
 *
 * Texts are written in Portuguese, so that is the default. A user whose
 * WordPress profile language is English gets languages/underfloripa-events-en_US.l10n.php.
 * Texts visitors see stay out of that file: the public site is in Portuguese.
 */

load_plugin_textdomain('underfloripa-events', false, basename(dirname(__DIR__)) . '/languages');

/**
 * One English file for every English variant (en_GB, en_CA, ...).
 *
 * @param string $mofile Path of the translation file WordPress is about to load.
 * @param string $domain Text domain.
 * @return string
 */
function uf_events_english_variants($mofile, $domain) {
	if ('underfloripa-events' === $domain && 0 === strpos(basename($mofile), 'underfloripa-events-en_')) {
		return dirname(__DIR__) . '/languages/underfloripa-events-en_US.mo';
	}
	return $mofile;
}
add_filter('load_textdomain_mofile', 'uf_events_english_variants', 10, 2);

/**
 * Give an enqueued script the English texts for wp.i18n, when the user's
 * language is English. The script must depend on wp-i18n.
 *
 * @param string $handle Script handle.
 */
function uf_events_add_script_translations($handle) {
	if (0 !== strpos(determine_locale(), 'en_')) {
		return;
	}

	$translations = require dirname(__DIR__) . '/languages/underfloripa-events-en_US.l10n.php';
	$locale_data  = [];
	foreach ($translations['messages'] as $text => $translation) {
		// wp.i18n looks plurals up by their singular.
		$locale_data[explode("\0", $text)[0]] = explode("\0", $translation);
	}

	wp_add_inline_script(
		$handle,
		'wp.i18n.setLocaleData(' . wp_json_encode($locale_data) . ', "underfloripa-events");',
		'before'
	);
}

/**
 * Portuguese labels, help texts and choices for this plugin's ACF fields, by
 * the text saved in the field group. The groups were made in the WordPress
 * admin with labels in both languages; this shows them in Portuguese (or in
 * English, through the translation file) without changing the saved groups.
 * A label renamed in ACF to something else is shown as typed.
 *
 * @return array<string, string>
 */
function uf_events_acf_texts() {
	return [
		'Data do Evento'                         => __('Data do evento', 'underfloripa-events'),
		'Abertura das Portas'                    => __('Abertura das portas', 'underfloripa-events'),
		'Local'                                  => __('Local', 'underfloripa-events'),
		'Censura'                                => __('Censura', 'underfloripa-events'),
		'Festival?'                              => __('Festival?', 'underfloripa-events'),
		'Opening acts?'                          => __('Bandas de abertura?', 'underfloripa-events'),
		'Tour?'                                  => __('Turnê?', 'underfloripa-events'),
		'Lineup'                                 => __('Atrações', 'underfloripa-events'),
		'Opening Acts'                           => __('Bandas de abertura', 'underfloripa-events'),
		'Tour'                                   => __('Turnê', 'underfloripa-events'),
		'Link'                                   => __('Post relacionado', 'underfloripa-events'),
		'Link do post sobre o Evento'            => __('Link do post sobre o evento', 'underfloripa-events'),
		'Ingressos'                              => __('Ingressos', 'underfloripa-events'),
		'Link do site de venda de Ingressos'     => __('Link do site de venda de ingressos', 'underfloripa-events'),
		'Free Event?'                            => __('Evento gratuito?', 'underfloripa-events'),
		'Tickets avaliable only at ticket office?' => __('Ingressos só na bilheteria?', 'underfloripa-events'),
		'Yes'                                    => __('Sim', 'underfloripa-events'),
		'Endereço'                               => __('Endereço', 'underfloripa-events'),
		'Cidade/Estado'                          => __('Cidade/Estado', 'underfloripa-events'),
		'Eventos'                                => __('Eventos', 'underfloripa-events'),
	];
}

/**
 * Show a field's texts in the user's language. Runs only when the field is
 * shown; choices keep their saved values.
 *
 * @param array|false $field ACF field, or false when another filter hid it.
 * @return array|false
 */
function uf_events_translate_acf_field($field) {
	if (! is_array($field)) {
		return $field;
	}

	$texts = uf_events_acf_texts();
	foreach (['label', 'instructions'] as $key) {
		if (isset($field[$key], $texts[$field[$key]])) {
			$field[$key] = $texts[$field[$key]];
		}
	}
	if ('checkbox' === $field['type'] && is_array($field['choices'] ?? null)) {
		foreach ($field['choices'] as $value => $label) {
			$field['choices'][$value] = $texts[$label] ?? $label;
		}
	}
	return $field;
}
foreach (
	[
		'field_68047af8c9d04', // event_date.
		'field_68047b2fc9d05', // doors_time.
		'field_68047b49c9d06', // venue_post.
		'field_68056bbc85808', // min_age.
		'field_68295cefe955e', // is_festival.
		'field_68295c1dd4461', // show_opening.
		'field_6889457bae427', // show_tour.
		'field_68295d2ff395a', // lineup.
		'field_68296160b0db2', // opening_acts.
		'field_681e7873d5ac2', // tour.
		'field_68047b7dc9d08', // link.
		'field_68056c2385809', // ticket_link.
		'field_68880a65f6c28', // free_event.
		'field_68880b0ef6c29', // ticket_office.
		'field_68059ad9177c8', // venue_address.
		'field_68059af6177c9', // venue_city.
		'field_6805aab8381a2', // selected_event.
	] as $uf_field_key
) {
	add_filter('acf/prepare_field/key=' . $uf_field_key, 'uf_events_translate_acf_field');
}
unset($uf_field_key);

/**
 * Titles of the field boxes on the event and venue screens, by group key.
 *
 * @param string $title Group title, already escaped.
 * @param array  $group ACF field group.
 * @return string
 */
function uf_events_acf_group_title($title, $group) {
	$titles = [
		'group_68047af7cd7be' => __('Dados do evento', 'underfloripa-events'),
		'group_68059ad8988c9' => __('Dados do local', 'underfloripa-events'),
	];
	// The ACF admin itself keeps the saved title.
	$screen = function_exists('get_current_screen') ? get_current_screen() : null;
	if (! $screen || 'post' !== $screen->base || ! isset($titles[$group['key'] ?? ''])) {
		return $title;
	}
	return esc_html($titles[$group['key']]);
}
add_filter('acf/get_field_group_title', 'uf_events_acf_group_title', 10, 2);
