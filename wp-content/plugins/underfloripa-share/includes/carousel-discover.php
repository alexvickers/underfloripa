<?php
/**
 * Instagram carousel of the Você Precisa Conhecer column: cover with two photos,
 * the artist with an album cover, a second text with a tall photo, and the show's
 * details. The shared parts are in includes/carousel.php, and the shows are read
 * as in the news (includes/carousel-news.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Title of the last slide when there is no show coming. */
const UF_CAROUSEL_DISCOVER_NO_SHOW = 'Quer saber mais?';

/**
 * The artist and where they are from, from titles such as "Chapterhouse (Reading, UK)".
 *
 * @param WP_Post $post Column.
 * @return string[] artist and place. The artist is empty in other titles, and Claude fills it in.
 */
function uf_carousel_discover_get_subject( $post ) {
	// Titles pasted from elsewhere can have invisible spaces.
	$title = trim( (string) preg_replace( '/[\x{200B}\x{FEFF}]/u', '', uf_share_plain_text( get_the_title( $post ) ) ) );
	if ( ! preg_match( '/^(.+?)\s*\(([^()]+)\)$/u', $title, $m ) ) {
		return array( 'artist' => mb_strlen( $title ) <= 40 ? $title : '', 'place' => '' );
	}
	return array( 'artist' => $m[1], 'place' => (string) preg_replace( '/,(?=\S)/u', ', ', $m[2] ) );
}

/**
 * The column's shows that haven't happened yet. The column stays online for years, so many are over.
 *
 * @param array[] $events Shows, see uf_carousel_news_get_events().
 * @return array[]
 */
function uf_carousel_discover_get_upcoming( array $events ) {
	return array_values(
		array_filter(
			$events,
			static function ( $event ) {
				return 'já passou' !== uf_carousel_news_get_distance( $event['date'] );
			}
		)
	);
}

/**
 * Text of the last slide: date, venue and city, who else plays, and the tickets.
 *
 * @param array[] $dates Dates with data, local, cidade, com and ingressos.
 * @return string Groups of lines, with an empty line between them.
 */
function uf_carousel_discover_format_details( array $dates ) {
	if ( 1 !== count( $dates ) ) {
		return uf_carousel_news_format_details( $dates );
	}
	$show   = $dates[0];
	$groups = array(
		implode( "\n", array_filter( array( $show['data'], $show['local'], $show['cidade'] ), 'strlen' ) ),
		'' !== $show['com'] ? 'Com ' . $show['com'] : '',
		$show['ingressos'],
	);
	return implode( "\n\n", array_filter( $groups, 'strlen' ) );
}

/**
 * The first album or song that the column plays, whose cover goes on the second slide.
 *
 * @param array[] $parts Parts of the column, see uf_carousel_flatten_blocks().
 * @return string Player link, Spotify's before YouTube's. Empty when there is none.
 */
function uf_carousel_discover_get_source( array $parts ) {
	$video = '';
	foreach ( $parts as $part ) {
		if ( 'player' !== $part['type'] ) {
			continue;
		}
		if ( preg_match( '#spotify\.com/(?:album|track)/#', $part['value'] ) ) {
			return $part['value'];
		}
		if ( '' === $video && false !== strpos( $part['value'], 'youtube.com' ) ) {
			$video = $part['value'];
		}
	}
	return $video;
}

/**
 * Cleans a Você Precisa Conhecer carousel sent by the editor.
 *
 * @param array $data Raw carousel.
 * @return array
 */
function uf_carousel_discover_clean( array $data ) {
	$carousel = array( 'type' => 'discover' );
	foreach ( array( 'artist', 'place', 'event', 'details', 'note', 'caption' ) as $key ) {
		$carousel[ $key ] = sanitize_textarea_field( (string) ( $data[ $key ] ?? '' ) );
	}
	$raw  = (array) ( array_values( (array) ( $data['items'] ?? array() ) )[0] ?? array() );
	$item = array( 'source' => uf_carousel_get_player_url( $raw['source'] ?? '' ) );
	foreach ( array( 'text', 'headline', 'more' ) as $key ) {
		$item[ $key ] = sanitize_textarea_field( (string) ( $raw[ $key ] ?? '' ) );
	}
	foreach ( uf_carousel_get_photo_names( 'discover' ) as $name ) {
		$item[ $name ] = uf_carousel_clean_photo( $raw[ $name ] ?? array() );
	}
	$carousel['items'] = array( $item );
	return $carousel;
}

/**
 * A new carousel from the column, before Claude writes the texts.
 *
 * @param WP_Post $post Column.
 * @return array
 */
function uf_carousel_discover_from_post( $post ) {
	$subject = uf_carousel_discover_get_subject( $post );
	$shows   = uf_carousel_discover_get_upcoming( uf_carousel_news_get_events( $post ) );
	$parts   = uf_carousel_flatten_blocks( parse_blocks( $post->post_content ) );
	$photos  = array( (int) get_post_thumbnail_id( $post ) );
	foreach ( $parts as $part ) {
		if ( 'image' === $part['type'] ) {
			$photos[] = $part['value'];
		}
	}
	$photos = array_pad( array_values( array_unique( array_filter( $photos ) ) ), 3, 0 );
	return uf_carousel_discover_clean(
		$subject + array(
			'event'   => $shows ? $subject['artist'] : UF_CAROUSEL_DISCOVER_NO_SHOW,
			'details' => uf_carousel_discover_format_details( $shows ),
			'items'   => array(
				array(
					'source' => uf_carousel_discover_get_source( $parts ),
					'band'   => array( 'id' => $photos[0] ),
					'band2'  => array( 'id' => $photos[1] ),
					'photo'  => array( 'id' => $photos[2] ),
				),
			),
		)
	);
}
