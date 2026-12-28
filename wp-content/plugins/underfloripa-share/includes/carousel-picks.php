<?php
/**
 * Instagram carousel of the Indispensáveis column: a guest and the albums they
 * can't do without. The shared parts are in includes/carousel.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Longest quote, in characters, that goes on a slide as it is. Claude cuts the others. */
const UF_CAROUSEL_PICKS_QUOTE = 210;

/**
 * The guest, from titles such as "Os cinco discos indispensáveis de Name (Band)".
 *
 * @param WP_Post $post Column.
 * @return string[] guest and group (their band, may be empty).
 */
function uf_carousel_picks_get_guest( $post ) {
	$title = uf_share_plain_text( get_the_title( $post ) );
	if ( ! preg_match( '/indispens[áa]ve(?:is|l)\s+d[eoa]s?\s+(.+?)\s*(?:\(([^()]+)\))?\s*$/iu', $title, $m ) ) {
		return array( 'guest' => '', 'group' => '' );
	}
	return array( 'guest' => $m[1], 'group' => trim( $m[2] ?? '' ) );
}

/**
 * The albums in a column. Honourable mentions, which have no player, are left out.
 *
 * @param string $content Post content.
 * @return array[] Each with artist, album, line (the title), body (the guest's words), source and intro.
 */
function uf_carousel_picks_parse( $content ) {
	$items = array();
	foreach ( uf_carousel_parse_items( $content ) as $item ) {
		$artist = (string) preg_replace( '/^\d+\s*[.)ºª-]\s+/u', '', $item['artist'] );
		$album  = $item['song'];
		// Some titles are "Artist — Album" and others "Album — Artist": the album is the one in italics.
		if ( preg_match( '#<(em|i)\b[^>]*>(.*?)</\1>#is', $item['line_html'], $m ) ) {
			$italic = uf_share_plain_text( $m[2] );
			if ( '' !== $italic && $italic === $artist && $italic !== $album ) {
				list( $artist, $album ) = array( $album, $artist );
			}
		}
		$items[] = array(
			'artist' => $artist,
			'album'  => $album,
			'line'   => $item['line'],
			'body'   => (string) preg_replace( '/^[\s"“”]+|[\s"“”]+$/u', '', $item['body'] ),
			'source' => $item['source'],
			'intro'  => $item['intro'],
		);
	}
	return $items;
}

/**
 * Text on the pink stroke of every album's slide.
 *
 * @param string $guest Guest, or how people call them.
 * @param string $group Band.
 * @return string
 */
function uf_carousel_picks_get_tag( $guest, $group ) {
	return '' === $guest ? 'Essenciais' : 'Essenciais: ' . $guest . ( '' !== $group ? ' (' . $group . ')' : '' );
}

/**
 * Whether a short quote only cuts words out of the original one, without adding or changing any.
 *
 * @param string $quote    Short quote.
 * @param string $original The guest's words.
 * @return bool
 */
function uf_carousel_picks_is_cut( $quote, $original ) {
	$words = static function ( $text ) {
		return preg_split( '/[^a-z0-9]+/', strtolower( remove_accents( $text ) ), -1, PREG_SPLIT_NO_EMPTY );
	};
	$left  = $words( $quote );
	foreach ( $words( $original ) as $word ) {
		if ( $left && $left[0] === $word ) {
			array_shift( $left );
		}
	}
	return ! $left;
}

/**
 * Cleans a column's carousel sent by the editor.
 *
 * @param array $data Raw carousel.
 * @return array
 */
function uf_carousel_picks_clean( array $data ) {
	$carousel = array( 'type' => 'picks' );
	foreach ( array( 'guest', 'group', 'tag', 'subtitle', 'caption' ) as $key ) {
		$carousel[ $key ] = sanitize_textarea_field( (string) ( $data[ $key ] ?? '' ) );
	}
	$carousel['photo'] = uf_carousel_clean_photo( $data['photo'] ?? array() );
	$carousel['items'] = array();
	foreach ( array_slice( array_values( (array) ( $data['items'] ?? array() ) ), 0, UF_CAROUSEL_MAX_ITEMS ) as $raw ) {
		$raw  = (array) $raw;
		$item = array();
		foreach ( array( 'artist', 'album', 'year', 'label', 'text' ) as $key ) {
			$item[ $key ] = sanitize_textarea_field( (string) ( $raw[ $key ] ?? '' ) );
		}
		$item['source']      = uf_carousel_get_player_url( $raw['source'] ?? '' );
		$item['cover']       = uf_carousel_clean_photo( $raw['cover'] ?? array() );
		$carousel['items'][] = $item;
	}
	return $carousel;
}

/**
 * A new carousel from the post, before Claude writes the texts.
 * The guest's photo is the post's featured image.
 *
 * @param WP_Post $post Column.
 * @return array
 */
function uf_carousel_picks_from_post( $post ) {
	$guest = uf_carousel_picks_get_guest( $post );
	return uf_carousel_picks_clean(
		array(
			'guest' => $guest['guest'],
			'group' => $guest['group'],
			'tag'   => uf_carousel_picks_get_tag( $guest['guest'], $guest['group'] ),
			'photo' => array( 'id' => get_post_thumbnail_id( $post ) ),
			'items' => array_map(
				static function ( $item ) {
					return array(
						'artist' => $item['artist'],
						'album'  => $item['album'],
						'source' => $item['source'],
					);
				},
				uf_carousel_picks_parse( $post->post_content )
			),
		)
	);
}
