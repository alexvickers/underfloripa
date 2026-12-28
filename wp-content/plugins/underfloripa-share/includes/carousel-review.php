<?php
/**
 * Instagram carousel of an album review: cover, text with two band photos and
 * "Para quem curte". Shares the routes, photos and editor of includes/carousel.php.
 *
 * The carousel has a single item, with the photos cover, band and band2.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Names that fit in "Para quem curte". */
const UF_CAROUSEL_REVIEW_NAMES = 5;

/**
 * The album a review is about, from the theme's album review block or, in old
 * reviews without it, from the title ("Artist – Album (Year)").
 *
 * @param WP_Post $post Review.
 * @return array Strings: artist, album, year, label and description.
 */
function uf_carousel_review_get_album( $post ) {
	$block = function_exists( 'uf_get_album_review_data' ) ? uf_get_album_review_data( $post ) : null;
	$album = array(
		'artist'      => uf_share_plain_text( $block['artist_name'] ?? '' ),
		'album'       => uf_share_plain_text( $block['album_name'] ?? '' ),
		'year'        => uf_share_plain_text( $block['release_year'] ?? '' ),
		'label'       => uf_share_plain_text( $block['record_label'] ?? '' ),
		'description' => uf_share_plain_text( $block['description'] ?? '' ),
	);

	$title = (string) preg_replace( '/^Resenha:\s*/iu', '', uf_share_plain_text( get_the_title( $post ) ) );
	if ( preg_match( '/^(.*?)\s*\((\d{4})\)\s*$/u', $title, $m ) ) {
		$title         = $m[1];
		$album['year'] = '' !== $album['year'] ? $album['year'] : $m[2];
	}
	$split = uf_carousel_split_title( $title );
	if ( $split ) {
		$album['artist'] = '' !== $album['artist'] ? $album['artist'] : $split[0];
		$album['album']  = '' !== $album['album'] ? $album['album'] : $split[1];
	}
	return $album;
}

/**
 * The review's text, one paragraph per line.
 *
 * @param WP_Post $post Review.
 * @return string
 */
function uf_carousel_review_get_text( $post ) {
	$texts = array();
	foreach ( uf_carousel_flatten_blocks( parse_blocks( $post->post_content ) ) as $part ) {
		if ( 'text' === $part['type'] || 'heading' === $part['type'] ) {
			$texts[] = $part['value'];
		}
	}
	return implode( "\n", $texts );
}

/**
 * Cleans the names of "Para quem curte": one per line, without empty lines.
 *
 * @param string $names Names.
 * @return string
 */
function uf_carousel_review_clean_names( $names ) {
	$lines = array_filter( array_map( 'trim', explode( "\n", sanitize_textarea_field( $names ) ) ), 'strlen' );
	return implode( "\n", array_slice( $lines, 0, UF_CAROUSEL_REVIEW_NAMES ) );
}

/**
 * Cleans a review's carousel sent by the editor.
 *
 * @param array $data Raw carousel.
 * @return array
 */
function uf_carousel_review_clean( array $data ) {
	$raw  = array_values( (array) ( $data['items'] ?? array() ) );
	$raw  = (array) ( $raw[0] ?? array() );
	$item = array();
	foreach ( array( 'artist', 'album', 'details', 'headline', 'text' ) as $key ) {
		$item[ $key ] = sanitize_textarea_field( (string) ( $raw[ $key ] ?? '' ) );
	}
	$item['names'] = uf_carousel_review_clean_names( (string) ( $raw['names'] ?? '' ) );
	foreach ( uf_carousel_get_photo_names( 'review' ) as $name ) {
		$item[ $name ] = uf_carousel_clean_photo( $raw[ $name ] ?? array() );
	}
	return array(
		'type'    => 'review',
		'caption' => sanitize_textarea_field( (string) ( $data['caption'] ?? '' ) ),
		'items'   => array( $item ),
	);
}

/**
 * A new carousel from the review, before Claude writes the texts.
 * The album cover is the post's featured image.
 *
 * @param WP_Post $post Review.
 * @return array
 */
function uf_carousel_review_from_post( $post ) {
	$album  = uf_carousel_review_get_album( $post );
	$images = array();
	foreach ( uf_carousel_flatten_blocks( parse_blocks( $post->post_content ) ) as $part ) {
		if ( 'image' === $part['type'] && $part['value'] ) {
			$images[] = $part['value'];
		}
	}
	return uf_carousel_review_clean(
		array(
			'items' => array(
				array(
					'artist'  => $album['artist'],
					'album'   => $album['album'],
					'details' => implode( ' • ', array_filter( array( $album['label'], $album['year'] ), 'strlen' ) ),
					'cover'   => array( 'id' => get_post_thumbnail_id( $post ) ),
					'band'    => array( 'id' => $images[0] ?? 0 ),
					'band2'   => array( 'id' => $images[1] ?? 0 ),
				),
			),
		)
	);
}

/**
 * Names suggested by Claude that the review doesn't mention, for the editor to check.
 *
 * @param string[] $names Names.
 * @param string   $text  Review.
 * @return string[]
 */
function uf_carousel_review_get_outside_names( array $names, $text ) {
	$plain = static function ( $value ) {
		return strtolower( remove_accents( $value ) );
	};
	$text = $plain( $text );
	return array_values(
		array_filter(
			$names,
			static function ( $name ) use ( $plain, $text ) {
				return false === strpos( $text, $plain( $name ) );
			}
		)
	);
}
