<?php
/**
 * Keeps the link preview image a real JPEG or PNG.
 *
 * Converter for Media serves a WebP file from the same .jpg URL to any client
 * that sends "Accept: image/webp" (the response has "Vary: Accept"), while
 * Rank Math's og:image:type still says image/jpeg. Link preview fetchers that
 * get the WebP can drop the image. "?original" is Converter for Media's own
 * switch for the original file, so the preview tags point there.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds "?original" to a JPEG or PNG in the uploads folder.
 *
 * @param mixed $url Image URL from Rank Math.
 * @return mixed
 */
function uf_share_original_preview_image( $url ) {
	if ( ! is_string( $url ) || '' === $url || false !== strpos( $url, '?' ) ) {
		return $url;
	}

	/**
	 * Filters whether preview images point to the original file.
	 *
	 * @param bool   $enabled Default true.
	 * @param string $url     Image URL.
	 */
	if ( ! apply_filters( 'uf_share_original_preview_image', true, $url ) ) {
		return $url;
	}

	$uploads = wp_get_upload_dir();
	$base    = set_url_scheme( $uploads['baseurl'], 'https' );
	if ( 0 !== strpos( set_url_scheme( $url, 'https' ), trailingslashit( $base ) ) ) {
		return $url;
	}
	if ( ! preg_match( '/\.(jpe?g|png)$/i', $url ) ) {
		return $url;
	}

	return $url . '?original';
}
add_filter( 'rank_math/opengraph/facebook/og_image', 'uf_share_original_preview_image' );
add_filter( 'rank_math/opengraph/facebook/og_image_secure_url', 'uf_share_original_preview_image' );
add_filter( 'rank_math/opengraph/twitter/twitter_image', 'uf_share_original_preview_image' );
