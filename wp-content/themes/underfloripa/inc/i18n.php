<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Admin interface in Portuguese and English.
 *
 * The theme's texts are written in Portuguese, so that is what everyone sees
 * by default. A user who picks English in their WordPress profile (Usuários ›
 * Perfil › Idioma) gets the admin texts from languages/en_US.l10n.php.
 *
 * Texts visitors see stay out of that file on purpose: the public site is
 * always in Portuguese.
 */

function uf_theme_load_textdomain()
{
	load_theme_textdomain('underfloripa', get_template_directory() . '/languages');
}
add_action('after_setup_theme', 'uf_theme_load_textdomain', 1);

/**
 * One English file for every English variant (en_GB, en_CA, ...).
 *
 * @param string $mofile Path of the translation file WordPress is about to load.
 * @param string $domain Text domain.
 * @return string
 */
function uf_theme_english_variants($mofile, $domain)
{
	if ('underfloripa' === $domain && str_starts_with(basename($mofile), 'en_')) {
		return get_template_directory() . '/languages/en_US.mo';
	}
	return $mofile;
}
add_filter('load_textdomain_mofile', 'uf_theme_english_variants', 10, 2);

/**
 * Keep "load more" cards in the site's language. WordPress runs admin-ajax
 * requests in the logged-in user's language, which would mix English dates
 * into the Portuguese page.
 */
function uf_theme_use_site_language()
{
	switch_to_locale(get_locale());
}
add_action('wp_ajax_load_more_posts', 'uf_theme_use_site_language', 1);
add_action('wp_ajax_load_more_search', 'uf_theme_use_site_language', 1);

/**
 * Translate the labels and help texts of the album review and co-author
 * fields, which live in acf-json/ in Portuguese. Runs only when a field is shown, so the saved
 * field group is never changed.
 *
 * @param array|false $field ACF field, or false when another filter hid it.
 * @return array|false
 */
function uf_theme_translate_acf_field($field)
{
	if (! is_array($field)) {
		return $field;
	}

	foreach (['label', 'instructions'] as $key) {
		if (! empty($field[$key])) {
			$field[$key] = translate($field[$key], 'underfloripa');
		}
	}
	return $field;
}
foreach (
	[
		'field_67ddda99cb96d', // Artist.
		'field_67ddda75cb96c', // Album.
		'field_6912a7c4e8b35', // Release year.
		'field_67dddaa8cb970', // Record label.
		'field_67e848a3ea7a3', // Score.
		'field_67e848ccea7a4', // Summary.
		'field_6b47e1c0a2d32', // Co-authors.
	] as $uf_field_key
) {
	add_filter('acf/prepare_field/key=' . $uf_field_key, 'uf_theme_translate_acf_field');
}
unset($uf_field_key);
