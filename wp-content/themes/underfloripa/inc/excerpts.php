<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Tidier automatic excerpts.
 *
 * When a post has no hand-written excerpt, WordPress cuts the text after 55
 * words, often mid-sentence, and adds "[…]". These filters end the automatic
 * excerpt, and Rank Math's automatic meta description, at the end of a
 * sentence instead. Hand-written excerpts and descriptions are left alone.
 */

/**
 * Plain text of a post's content, cleaned the way WordPress cleans it for
 * excerpts.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function uf_get_post_plain_text($post)
{
	$text = get_the_content('', false, $post);
	$text = strip_shortcodes($text);
	$text = excerpt_remove_blocks($text);
	if (function_exists('excerpt_remove_footnotes')) {
		$text = excerpt_remove_footnotes($text);
	}

	// Same as core's wp_trim_excerpt(): avoid the excerpt filter running inside the_content.
	$filter_image_removed = remove_filter('the_content', 'wp_filter_content_tags', 12);
	$text = apply_filters('the_content', $text);
	if ($filter_image_removed) {
		add_filter('the_content', 'wp_filter_content_tags', 12);
	}

	$text = str_replace(']]>', ']]&gt;', $text);
	$text = wp_strip_all_tags($text);
	$text = html_entity_decode($text, ENT_QUOTES, get_bloginfo('charset'));

	return trim(preg_replace('/\s+/u', ' ', $text));
}

/**
 * Split plain text into sentences. A sentence ends with . ! ? or …, maybe
 * followed by a closing quote or bracket, then a space. Common abbreviations
 * ("Sr.", "feat.", "vol.") and single initials do not end a sentence.
 *
 * @param string $text Plain text.
 * @return string[]
 */
function uf_split_sentences($text)
{
	$parts = preg_split('/(?<=[.!?…])(["”’»)\]]*)\s+/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
	if (! $parts) {
		return [$text];
	}

	$abbreviations = ['sr', 'sra', 'srta', 'dr', 'dra', 'prof', 'profa', 'feat', 'ft', 'vol', 'vols', 'ed', 'nº', 'n', 'p', 'pág', 'etc', 'av', 'r', 'st', 'vs', 'jr', 'mr', 'mrs', 'ms'];

	$sentences = [];
	$current   = '';

	for ($i = 0; $i < count($parts); $i += 2) {
		$piece    = $parts[$i] . ($parts[$i + 1] ?? '');
		$current .= ($current === '' ? '' : ' ') . $piece;

		$is_last = ($i + 2) >= count($parts);
		$ends_on_abbreviation = preg_match('/(?:^|[\s(])([\p{L}º]{1,5})\.$/u', $parts[$i], $m)
			&& (in_array(mb_strtolower($m[1]), $abbreviations, true) || mb_strlen($m[1]) === 1);

		if ($is_last || ! $ends_on_abbreviation) {
			$sentences[] = $current;
			$current     = '';
		}
	}

	return $sentences;
}

/**
 * Whole sentences from the start of the text that fit a limit.
 *
 * @param string $text  Plain text.
 * @param int    $limit Maximum length.
 * @param string $unit  "words" or "chars".
 * @return string Empty when not even the first sentence fits.
 */
function uf_sentences_within($text, $limit, $unit = 'words')
{
	$out = '';

	foreach (uf_split_sentences($text) as $sentence) {
		$candidate = $out === '' ? $sentence : $out . ' ' . $sentence;
		$size      = $unit === 'chars' ? mb_strlen($candidate) : count(preg_split('/\s+/u', $candidate));

		if ($size > $limit) {
			break;
		}
		$out = $candidate;
	}

	return $out;
}

/**
 * Automatic excerpt ending at a sentence boundary.
 *
 * Runs on `get_the_excerpt` before core's wp_trim_excerpt() (priority 10):
 * for a post with no hand-written excerpt it returns whole sentences that fit
 * in the excerpt length (55 words by default), and core then leaves the text
 * as it is. If the first sentence alone is longer, it falls back to a word
 * cut with "…".
 *
 * @param string  $excerpt Hand-written excerpt, empty if none.
 * @param WP_Post $post    Post.
 * @return string
 */
function uf_sentence_excerpt($excerpt, $post = null)
{
	$post = get_post($post);

	if ($excerpt !== '' || ! $post || post_password_required($post)) {
		return $excerpt;
	}

	$plain = uf_get_post_plain_text($post);
	if ($plain === '') {
		return $excerpt;
	}

	$length = (int) apply_filters('excerpt_length', 55);
	$cut    = uf_sentences_within($plain, $length, 'words');

	if ($cut === '') {
		$cut = wp_trim_words($plain, $length, '…');
	}

	return esc_html($cut);
}
add_filter('get_the_excerpt', 'uf_sentence_excerpt', 9, 2);

/**
 * Rank Math's automatic meta description, for posts with no description set
 * in Rank Math and no hand-written excerpt: whole sentences up to 160
 * characters.
 *
 * @param string $description Description Rank Math made.
 * @return string
 */
function uf_sentence_meta_description($description)
{
	if (! is_singular('post')) {
		return $description;
	}

	$post = get_queried_object();
	if (
		! $post instanceof WP_Post
		|| $post->post_excerpt !== ''
		|| get_post_meta($post->ID, 'rank_math_description', true) !== ''
	) {
		return $description;
	}

	$plain = uf_get_post_plain_text($post);
	if ($plain === '') {
		return $description;
	}

	$cut = uf_sentences_within($plain, 160, 'chars');

	if ($cut === '') {
		$cut = mb_substr($plain, 0, 157);
		$cut = preg_replace('/\s+\S*$/u', '', $cut) . '…';
	}

	return $cut;
}
add_filter('rank_math/frontend/description', 'uf_sentence_meta_description');
