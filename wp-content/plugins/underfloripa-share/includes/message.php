<?php
/**
 * Builds the WhatsApp message and share link for a post.
 *
 * WhatsApp formats *bold* and _italics_, so the house style carries over to
 * plain text: the title in bold (album reviews as *Artist* – _Album_ (Year)),
 * bold and italic text kept from the post body, and **Under Floripa** in bold.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post types that get the share box and the list row action.
 *
 * @return string[]
 */
function uf_share_get_post_types() {
	return (array) apply_filters( 'uf_share_post_types', array( 'post' ) );
}

/**
 * Whether a post can be shared: a published post of a share post type.
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function uf_share_is_shareable( $post ) {
	return $post instanceof WP_Post
		&& 'publish' === $post->post_status
		&& in_array( $post->post_type, uf_share_get_post_types(), true )
		&& '' === $post->post_password;
}

/**
 * Turns HTML into one line of plain text.
 *
 * @param string $html HTML.
 * @return string
 */
function uf_share_plain_text( $html ) {
	// Keep words in separate paragraphs, list items and lines apart.
	$text = preg_replace( '#<(?:/?(?:p|li|h[1-6]|div|blockquote|figcaption)|br)\b[^>]*>#i', ' ', (string) $html );
	$text = wp_strip_all_tags( (string) $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = preg_replace( '/\s+/u', ' ', $text );
	return trim( (string) $text );
}

/**
 * Replaces <strong>/<b> with *…* and <em>/<i> with _…_, keeping spaces outside
 * the markers (WhatsApp ignores a marker next to a space on the inside).
 *
 * @param string $html HTML.
 * @return string HTML with WhatsApp markers.
 */
function uf_share_html_to_markers( $html ) {
	$wrap = static function ( $marker ) {
		return static function ( $m ) use ( $marker ) {
			$inner = uf_share_plain_text( $m[2] );
			if ( '' === $inner ) {
				return ' ';
			}
			$inner = str_replace( $marker, '', $inner );
			$before = preg_match( '/^\s/u', $m[2] ) ? ' ' : '';
			$after  = preg_match( '/\s$/u', $m[2] ) ? ' ' : '';
			return $before . $marker . $inner . $marker . $after;
		};
	};

	$html = preg_replace_callback( '#<(em|i)\b[^>]*>(.*?)</\1>#isu', $wrap( '_' ), (string) $html );
	$html = preg_replace_callback( '#<(strong|b)\b[^>]*>(.*?)</\1>#isu', $wrap( '*' ), (string) $html );
	return (string) $html;
}

/**
 * Removes the last marker of a kind when a cut left it without its pair.
 *
 * @param string $text Text.
 * @return string
 */
function uf_share_balance_markers( $text ) {
	foreach ( array( '*', '_' ) as $marker ) {
		if ( substr_count( $text, $marker ) % 2 ) {
			$pos  = strrpos( $text, $marker );
			$text = substr( $text, 0, $pos ) . substr( $text, $pos + 1 );
		}
	}
	return $text;
}

/**
 * Puts **Under Floripa** in bold, unless it already is.
 *
 * @param string $text Text.
 * @return string
 */
function uf_share_bold_brand( $text ) {
	return (string) preg_replace( '/(?<![\*\w])Under Floripa(?![\*\w])/u', '*Under Floripa*', $text );
}

/**
 * The title line, in bold. Album reviews whose title is still the generated
 * "Artist – Album (Year)" become *Artist* – _Album_ (Year).
 *
 * @param WP_Post $post Post.
 * @return string
 */
function uf_share_get_title_line( $post ) {
	$title = uf_share_plain_text( get_the_title( $post ) );

	if ( function_exists( 'uf_get_album_review_data' ) && function_exists( 'uf_build_album_review_title' ) ) {
		$fields = uf_get_album_review_data( $post );
		if ( $fields && '' !== $fields['artist_name'] && '' !== $fields['album_name'] ) {
			$generated = uf_build_album_review_title( $fields );
			if ( '' !== $generated && uf_share_plain_text( $generated ) === uf_share_plain_text( $post->post_title ) ) {
				return sprintf( '*%s* – _%s_ (%s)', $fields['artist_name'], $fields['album_name'], $fields['release_year'] );
			}
		}
	}

	if ( '' === $title ) {
		return '';
	}
	if ( 'Under Floripa' === $title ) {
		return '*Under Floripa*';
	}
	// The whole title is bold, so the brand needs no markers of its own.
	return '*' . str_replace( '*', '', $title ) . '*';
}

/**
 * Short summary: the hand-written excerpt, the album review summary, the Rank
 * Math description, or the start of the text, in that order.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function uf_share_get_summary( $post ) {
	$excerpt = uf_share_plain_text( $post->post_excerpt );
	if ( '' !== $excerpt ) {
		return uf_share_bold_brand( $excerpt );
	}

	if ( function_exists( 'uf_get_album_review_data' ) ) {
		$fields = uf_get_album_review_data( $post );
		if ( $fields && '' !== $fields['description'] ) {
			return uf_share_bold_brand( uf_share_plain_text( $fields['description'] ) );
		}
	}

	$rank_math = uf_share_plain_text( get_post_meta( $post->ID, 'rank_math_description', true ) );
	// Skip descriptions made of Rank Math variables such as %excerpt%.
	if ( '' !== $rank_math && false === strpos( $rank_math, '%' ) ) {
		return uf_share_bold_brand( $rank_math );
	}

	$content = excerpt_remove_blocks( $post->post_content );
	$content = strip_shortcodes( $content );
	$content = uf_share_html_to_markers( $content );
	$words   = (int) apply_filters( 'uf_share_summary_words', 35 );
	$text    = wp_trim_words( uf_share_plain_text( $content ), $words, '…' );
	return uf_share_bold_brand( uf_share_balance_markers( $text ) );
}

/**
 * The WhatsApp message for a post: title, summary and link.
 *
 * @param int|WP_Post $post Post or post ID.
 * @return string Empty when the post cannot be shared.
 */
function uf_share_get_whatsapp_message( $post ) {
	$post = get_post( $post );
	if ( ! uf_share_is_shareable( $post ) ) {
		return '';
	}

	$parts = array_filter(
		array(
			uf_share_get_title_line( $post ),
			uf_share_get_summary( $post ),
			get_permalink( $post ),
		),
		'strlen'
	);

	/**
	 * Filters the WhatsApp message.
	 *
	 * @param string  $message Message.
	 * @param WP_Post $post    Post.
	 */
	return (string) apply_filters( 'uf_share_whatsapp_message', implode( "\n\n", $parts ), $post );
}

/**
 * wa.me link that opens WhatsApp with the text filled in. On a phone it opens
 * the app to pick a chat or group; on a computer, WhatsApp Web or Desktop.
 *
 * @param string $message Message.
 * @return string
 */
function uf_share_get_whatsapp_url( $message ) {
	return 'https://wa.me/?text=' . rawurlencode( $message );
}
