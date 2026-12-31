<?php
/**
 * Styles printed inside the page.
 *
 * A stylesheet in its own file holds the first paint until the browser has
 * asked for it and received it ("render-blocking requests" in PageSpeed).
 * Loading it in the background instead paints the page or the cookie banner
 * unstyled first, and everything then jumps. Printing the CSS in the page
 * avoids both: no request to wait for, and the styles are there from the start.
 */

// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Whether a stylesheet is printed inside the page: the theme's own and the
 * ones of Complianz's cookie banner.
 *
 * @param string $handle Stylesheet handle.
 */
function uf_is_inline_style($handle)
{
	return 'underfloripa-main' === $handle || 0 === strpos($handle, 'cmplz-');
}

/**
 * The CSS of a stylesheet in wp-content, with its relative addresses made
 * absolute. Returns '' when the file can't be read, is too large to print in
 * every page, or lives outside wp-content.
 *
 * @param string $href Stylesheet address.
 */
function uf_get_inline_css($href)
{
	$url  = set_url_scheme(strtok($href, '?#'));
	$base = set_url_scheme(content_url('/'));
	if (0 !== strpos($url, $base) || '.css' !== substr($url, -4)) {
		return '';
	}

	$root = realpath(WP_CONTENT_DIR);
	$path = realpath(WP_CONTENT_DIR . '/' . rawurldecode(substr($url, strlen($base))));
	if (! $root || ! $path || 0 !== strpos($path, $root . DIRECTORY_SEPARATOR)) {
		return '';
	}

	if (! is_readable($path) || filesize($path) > 150 * KB_IN_BYTES) {
		return '';
	}

	$css = (string) file_get_contents($path);

	// The page already declares its encoding, so @charset (Sass adds it) can go.
	$css = (string) preg_replace('/^(?:\xEF\xBB\xBF)?\s*@charset\s+"[^"]*";/i', '', $css);

	// It can't be printed in a <style> tag it would close, nor with an @import,
	// whose address and place in the file matter.
	if (false !== stripos($css, '</style') || false !== stripos($css, '@import')) {
		return '';
	}

	$folder = trailingslashit(dirname($url));

	return trim((string) preg_replace_callback(
		'~url\(\s*+(["\']?+)(?![a-z][a-z0-9+.-]*:|/|#)~i',
		function ($matches) use ($folder) {
			return 'url(' . $matches[1] . $folder;
		},
		$css
	));
}

/**
 * Swap the <link> for a <style> in the same place, so the order of the styles
 * stays the same. When the CSS can't be printed, the <link> stays.
 *
 * @param string $html   The <link> tag.
 * @param string $handle Stylesheet handle.
 * @param string $href   Stylesheet address.
 * @param string $media  Media attribute.
 */
function uf_print_inline_style($html, $handle, $href, $media)
{
	if (is_admin() || ! uf_is_inline_style($handle)) {
		return $html;
	}

	$css = uf_get_inline_css($href);
	if ('' === $css) {
		return $html;
	}

	$style = sprintf(
		"<style id='%s-css' media='%s'>\n%s\n</style>\n",
		esc_attr($handle),
		esc_attr($media ?: 'all'),
		$css // The theme's and Complianz's own CSS files, checked for a closing tag above.
	);

	// Complianz's script looks its banner's stylesheet up by id and checks its
	// "rel". Without one it downloads the file again and shows the banner without
	// moving the keyboard focus to it.
	if (0 === strpos($handle, 'cmplz-banner-')) {
		$style .= "<script>document.currentScript.previousElementSibling.rel='stylesheet'</script>\n";
	}

	return $style;
}
add_filter('style_loader_tag', 'uf_print_inline_style', 10, 4);
