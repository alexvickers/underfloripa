<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Reader share buttons on single posts.
 *
 * Plain links to each network's own share page (no third-party scripts, no
 * tracking, nothing loaded from another site), a "Copiar link" button and,
 * on phones and other browsers that support it, the system share sheet
 * ("Mais opções"). Rendered by template-parts/share-buttons.php; the two
 * buttons are run by assets/js/share.js, enqueued on single posts only.
 *
 * Icons: Simple Icons (CC0) for the networks, Lucide (ISC, © Lucide
 * Contributors) for "link", "share" and "check".
 */

/**
 * Whether the current page gets share buttons.
 *
 * @return bool
 */
function uf_show_share_buttons() {
	$show = is_singular('post') && ! post_password_required();

	/**
	 * Filters whether the share buttons show on the current page.
	 *
	 * @param bool $show
	 */
	return (bool) apply_filters('uf_show_share_buttons', $show);
}

/**
 * Share links for a post, in display order.
 *
 * @param int|WP_Post|null $post Defaults to the current post.
 * @return array<string, array{label: string, url: string}> Keyed by network.
 */
function uf_get_share_links($post = null) {
	$post = get_post($post);
	if (! $post) {
		return [];
	}

	$url   = get_permalink($post);
	$title = html_entity_decode(wp_strip_all_tags(get_the_title($post)), ENT_QUOTES, 'UTF-8');
	$text  = $title . ' ' . $url;

	$links = [
		'whatsapp' => [
			'label' => 'WhatsApp',
			'url'   => 'https://wa.me/?text=' . rawurlencode($text),
		],
		'facebook' => [
			'label' => 'Facebook',
			'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url),
		],
		'x' => [
			'label' => 'X',
			'url'   => 'https://x.com/intent/tweet?text=' . rawurlencode($title) . '&url=' . rawurlencode($url),
		],
		'threads' => [
			'label' => 'Threads',
			'url'   => 'https://www.threads.com/intent/post?text=' . rawurlencode($text),
		],
		'bluesky' => [
			'label' => 'Bluesky',
			'url'   => 'https://bsky.app/intent/compose?text=' . rawurlencode($text),
		],
	];

	/**
	 * Filters the share links (add, remove or reorder networks).
	 *
	 * @param array   $links Keyed by network: label and url.
	 * @param WP_Post $post
	 */
	return apply_filters('uf_share_links', $links, $post);
}

/**
 * Inline SVG icon for a share button.
 *
 * @param string $name Network key, or "link", "share" or "check".
 * @return string SVG markup (hidden from screen readers), or '' if unknown.
 */
function uf_get_share_icon($name) {
	$filled = [
		'whatsapp' => 'M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z',
		'facebook' => 'M9.101 23.691v-7.98H6.627v-3.667h2.474v-1.58c0-4.085 1.848-5.978 5.858-5.978.401 0 .955.042 1.468.103a8.68 8.68 0 0 1 1.141.195v3.325a8.623 8.623 0 0 0-.653-.036 26.805 26.805 0 0 0-.733-.009c-.707 0-1.259.096-1.675.309a1.686 1.686 0 0 0-.679.622c-.258.42-.374.995-.374 1.752v1.297h3.919l-.386 2.103-.287 1.564h-3.246v8.245C19.396 23.238 24 18.179 24 12.044c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.628 3.874 10.35 9.101 11.647Z',
		'x'        => 'M14.234 10.162 22.977 0h-2.072l-7.591 8.824L7.251 0H.258l9.168 13.343L.258 24H2.33l8.016-9.318L16.749 24h6.993zm-2.837 3.299-.929-1.329L3.076 1.56h3.182l5.965 8.532.929 1.329 7.754 11.09h-3.182z',
		'threads'  => 'M18.263 11.097c-.03-3.486-1.92-5.586-5.111-5.586-2.13 0-3.922.963-4.863 2.499l2.062 1.438c.535-.843 1.272-1.543 2.628-1.543 1.528 0 2.318.85 2.544 2.431a15 15 0 0 0-2.236-.173c-4.125 0-6.068 1.867-6.068 4.336s1.943 3.99 4.804 3.99c3.139 0 5.013-2.115 5.781-4.735.798.361 1.348 1.204 1.348 2.47 0 3.387-3.907 5.232-7.22 5.232-4.885 0-8.077-3.207-8.077-8.424 0-6.392 4.223-10.487 9.9-10.487 3.808 0 5.69 1.671 6.97 3.914l2.108-1.475C21.44 2.078 18.331 0 13.663 0 6.227 0 1.168 5.277 1.168 12.934c0 7 4.953 11.066 10.856 11.066 4.878 0 9.809-2.846 9.809-7.716 0-2.545-1.46-4.231-3.569-5.187m-6.33 4.855c-1.077 0-2.026-.512-2.026-1.453 0-1.483 1.822-1.934 3.606-1.934.678 0 1.34.045 1.927.173-.422 1.927-1.671 3.215-3.508 3.214Z',
		'bluesky'  => 'M5.202 2.857C7.954 4.922 10.913 9.11 12 11.358c1.087-2.247 4.046-6.436 6.798-8.501C20.783 1.366 24 .213 24 3.883c0 .732-.42 6.156-.667 7.037-.856 3.061-3.978 3.842-6.755 3.37 4.854.826 6.089 3.562 3.422 6.299-5.065 5.196-7.28-1.304-7.847-2.97-.104-.305-.152-.448-.153-.327 0-.121-.05.022-.153.327-.568 1.666-2.782 8.166-7.847 2.97-2.667-2.737-1.432-5.473 3.422-6.3-2.777.473-5.899-.308-6.755-3.369C.42 10.04 0 4.615 0 3.883c0-3.67 3.217-2.517 5.202-1.026',
	];

	$stroked = [
		'link'  => '<path d="m11 6 1.5-1.5a5 5 0 0 1 8.415 3.51A5 5 0 0 1 19.5 11.5L18 13"/><path d="m13 18-1.5 1.5a5 5 0 0 1-8.415-3.51A5 5 0 0 1 4.5 12.5L6 11"/><path d="m9 15 6-6"/>',
		'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98"/><path d="m15.41 6.51-6.82 3.98"/>',
		'check' => '<path d="M20 6 9 17l-5-5"/>',
	];

	if (isset($filled[$name])) {
		return '<svg class="share-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="' . $filled[$name] . '"/></svg>';
	}

	if (isset($stroked[$name])) {
		return '<svg class="share-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $stroked[$name] . '</svg>';
	}

	return '';
}

/**
 * Allowed markup for the share icons, for wp_kses().
 *
 * @return array
 */
function uf_share_icon_kses() {
	$shape = [
		'd'    => true,
		'fill' => true,
		'cx'   => true,
		'cy'   => true,
		'r'    => true,
	];

	return [
		'svg'    => [
			'class'           => true,
			'viewbox'         => true,
			'width'           => true,
			'height'          => true,
			'aria-hidden'     => true,
			'focusable'       => true,
			'xmlns'           => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		],
		'path'   => $shape,
		'circle' => $shape,
	];
}

/**
 * Script for "Copiar link" and "Mais opções", on single posts only.
 */
function uf_enqueue_share_buttons_script() {
	if (! uf_show_share_buttons()) {
		return;
	}

	$file = get_template_directory() . '/assets/js/share.js';

	wp_enqueue_script(
		'underfloripa-share',
		get_template_directory_uri() . '/assets/js/share.js',
		[],
		file_exists($file) ? filemtime($file) : null,
		true
	);
}
add_action('wp_enqueue_scripts', 'uf_enqueue_share_buttons_script');
