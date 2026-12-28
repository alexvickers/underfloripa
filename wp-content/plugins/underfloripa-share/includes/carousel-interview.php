<?php
/**
 * Instagram carousel of an interview: cover, two of the interviewee's lines
 * with a photo each, and the invitation to read it. The shared parts are in
 * includes/carousel.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Slides with a line from the interview. */
const UF_CAROUSEL_INTERVIEW_QUOTES = 2;

/**
 * The interviewee and the headline, from titles such as "Name: headline!" or
 * "Under Floripa entrevista: Name (SC)". Other titles give an empty name, and Claude fills it in.
 *
 * @param WP_Post $post Interview.
 * @return string[] artist and headline.
 */
function uf_carousel_interview_get_subject( $post ) {
	$title = uf_share_plain_text( get_the_title( $post ) );
	$clean = static function ( $text ) {
		// Place of origin, "(SC)", and the punctuation at the end.
		return (string) preg_replace( '/\s*(?:\(\p{Lu}{2}\))?[\s!.]*$/u', '', $text );
	};
	if ( preg_match( '/^(?:Under\s*Floripa\s+entrevista(?:\s+com\s+exclusividade[^:]*)?\s*:|Entrevista\s+com)\s*(.+)$/iu', $title, $m ) ) {
		return array( 'artist' => mb_strlen( $m[1] ) <= 40 ? $clean( $m[1] ) : '', 'headline' => '' );
	}
	if ( preg_match( '/^([^:]{2,40}):\s*(.+)$/u', $title, $m ) && ! preg_match( '/entrevista|under\s*floripa/iu', $m[1] ) ) {
		return array( 'artist' => $clean( $m[1] ), 'headline' => $clean( $m[2] ) );
	}
	return array( 'artist' => '', 'headline' => '' );
}

/**
 * The interview's photos: the cover's and one for each line. The cover gets the featured image.
 * Square images are usually album covers, so they come last.
 *
 * @param WP_Post $post Interview.
 * @return int[] Attachment IDs. Zero where there is no photo.
 */
function uf_carousel_interview_get_photos( $post ) {
	$photos  = array();
	$squares = array();
	foreach ( uf_carousel_flatten_blocks( parse_blocks( $post->post_content ) ) as $part ) {
		if ( 'image' !== $part['type'] || ! $part['value'] ) {
			continue;
		}
		$size = wp_get_attachment_metadata( $part['value'] );
		if ( ! empty( $size['width'] ) && ! empty( $size['height'] ) && abs( $size['width'] / $size['height'] - 1 ) < 0.05 ) {
			$squares[] = $part['value'];
		} else {
			$photos[] = $part['value'];
		}
	}
	$photos = array_merge( array( (int) get_post_thumbnail_id( $post ) ), $photos, $squares );
	return array_pad( array_values( array_unique( array_filter( $photos ) ) ), UF_CAROUSEL_INTERVIEW_QUOTES + 1, 0 );
}

/**
 * Whether a line is in the interview word for word. Punctuation, accents and capitals don't count.
 *
 * @param string $quote Line.
 * @param string $text  Interview.
 * @return bool
 */
function uf_carousel_interview_has_quote( $quote, $text ) {
	$words = static function ( $value ) {
		return ' ' . trim( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( remove_accents( $value ) ) ) ) . ' ';
	};
	return false !== strpos( $words( $text ), $words( $quote ) );
}

/**
 * Cleans an interview's carousel sent by the editor.
 *
 * @param array $data Raw carousel.
 * @return array
 */
function uf_carousel_interview_clean( array $data ) {
	$carousel = array( 'type' => 'interview' );
	foreach ( array( 'artist', 'headline', 'intro', 'closing', 'caption' ) as $key ) {
		$carousel[ $key ] = sanitize_textarea_field( (string) ( $data[ $key ] ?? '' ) );
	}
	$carousel['photo'] = uf_carousel_clean_photo( $data['photo'] ?? array() );
	$carousel['items'] = array();
	foreach ( array_slice( array_values( (array) ( $data['items'] ?? array() ) ), 0, UF_CAROUSEL_INTERVIEW_QUOTES ) as $raw ) {
		$raw                 = (array) $raw;
		$carousel['items'][] = array(
			'quote' => sanitize_textarea_field( (string) ( $raw['quote'] ?? '' ) ),
			'text'  => sanitize_textarea_field( (string) ( $raw['text'] ?? '' ) ),
			'photo' => uf_carousel_clean_photo( $raw['photo'] ?? array() ),
		);
	}
	return $carousel;
}

/**
 * A new carousel from the interview, before Claude writes the texts.
 *
 * @param WP_Post $post Interview.
 * @return array
 */
function uf_carousel_interview_from_post( $post ) {
	$photos = uf_carousel_interview_get_photos( $post );
	$items  = array();
	for ( $i = 1; $i <= UF_CAROUSEL_INTERVIEW_QUOTES; $i++ ) {
		$items[] = array( 'photo' => array( 'id' => $photos[ $i ] ) );
	}
	return uf_carousel_interview_clean(
		uf_carousel_interview_get_subject( $post ) + array(
			'photo' => array( 'id' => $photos[0] ),
			'items' => $items,
		)
	);
}
