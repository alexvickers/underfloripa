<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
	exit;
}

/**
 * Author photos.
 *
 * Writers can upload a photo in their profile (ACF user field
 * "custom_author_avatar"); without one, WordPress's own avatar is used. The
 * byline at the top of a post and the author box at the end share the same
 * image file, so the photo is downloaded once per page.
 */

/**
 * URL of the author's uploaded photo (thumbnail size), or '' when there is none.
 */
function uf_get_author_photo_url($author_id)
{
	if (! function_exists('get_field')) {
		return '';
	}

	$photo = get_field('custom_author_avatar', 'user_' . absint($author_id));

	if (is_array($photo)) {
		return (string) ($photo['sizes']['thumbnail'] ?? $photo['url'] ?? '');
	}

	return is_string($photo) ? $photo : '';
}

/**
 * The author's photo as an <img>.
 *
 * @param int    $author_id User ID.
 * @param string $alt       Alt text. Pass '' when the name is shown next to it.
 * @param string $class     Extra class on the image.
 */
function uf_get_author_avatar_html($author_id, $alt = '', $class = '')
{
	// One source size (120px, 240px on retina for Gravatar) for every place the
	// photo appears, so the browser reuses it. CSS sets the shown size.
	$size = 120;
	$url  = uf_get_author_photo_url($author_id);

	if ($url) {
		return sprintf(
			'<img src="%s" alt="%s" class="%s" width="%d" height="%d" loading="lazy" decoding="async">',
			esc_url($url),
			esc_attr($alt),
			esc_attr(trim('custom-avatar ' . $class)),
			$size,
			$size
		);
	}

	return get_avatar($author_id, $size, '', $alt, [
		'class'   => $class,
		'loading' => 'lazy',
	]);
}

/**
 * The author's Instagram address, from the ACF user field "instagram" (a full
 * URL or a handle, with or without @), or '' when there is none.
 *
 * @param int $author_id User ID.
 * @return string
 */
function uf_get_author_instagram_url($author_id)
{
	$value = function_exists('get_field') ? trim((string) get_field('instagram', 'user_' . absint($author_id))) : '';

	if ($value === '') {
		return '';
	}

	if (preg_match('#^https?://#', $value)) {
		return $value;
	}

	return 'https://instagram.com/' . ltrim($value, '/@');
}
