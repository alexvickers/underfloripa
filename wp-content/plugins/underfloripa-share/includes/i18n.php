<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Admin texts in Portuguese and English.
 *
 * Texts are written in Portuguese, so that is the default. A user whose
 * WordPress profile language is English gets languages/underfloripa-share-en_US.l10n.php.
 * Texts visitors see stay out of that file: the public site is in Portuguese.
 */

load_plugin_textdomain('underfloripa-share', false, basename(dirname(__DIR__)) . '/languages');

/**
 * One English file for every English variant (en_GB, en_CA, ...).
 *
 * @param string $mofile Path of the translation file WordPress is about to load.
 * @param string $domain Text domain.
 * @return string
 */
function uf_share_english_variants($mofile, $domain) {
	if ('underfloripa-share' === $domain && 0 === strpos(basename($mofile), 'underfloripa-share-en_')) {
		return dirname(__DIR__) . '/languages/underfloripa-share-en_US.mo';
	}
	return $mofile;
}
add_filter('load_textdomain_mofile', 'uf_share_english_variants', 10, 2);

/**
 * Give an enqueued script the English texts for wp.i18n, when the user's
 * language is English. The script must depend on wp-i18n.
 *
 * @param string $handle Script handle.
 */
function uf_share_add_script_translations($handle) {
	if (0 !== strpos(determine_locale(), 'en_')) {
		return;
	}

	$translations = require dirname(__DIR__) . '/languages/underfloripa-share-en_US.l10n.php';
	$locale_data  = [];
	foreach ($translations['messages'] as $text => $translation) {
		// wp.i18n looks plurals up by their singular.
		$locale_data[explode("\0", $text)[0]] = explode("\0", $translation);
	}

	wp_add_inline_script(
		$handle,
		'wp.i18n.setLocaleData(' . wp_json_encode($locale_data) . ', "underfloripa-share");',
		'before'
	);
}
