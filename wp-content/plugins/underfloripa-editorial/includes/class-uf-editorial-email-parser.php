<?php
/**
 * Turns a raw email into a title, a sender, clean HTML and a list of attachment names.
 *
 * Anyone can write to the newsroom, so everything here is untrusted: only
 * simple text tags and links are kept. Images are dropped, which also drops
 * the tracking pixels in press releases.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UF_Editorial_Email_Parser {

	const MAX_DEPTH = 10;

	private $attachments = [];

	/** @return array{subject:string,from_name:string,from_email:string,timestamp:int,id:string,is_reply:bool,html:string,attachments:string[]} */
	public static function parse( $raw ) {
		$parser                = new self();
		list( $headers, $body ) = self::split( $raw );

		$from = self::header( $headers, 'from' );
		preg_match( '/<([^<>\s]+@[^<>\s]+)>\s*$/', $from, $m );
		$email = $m ? $m[1] : $from;
		$name  = $m ? trim( substr( $from, 0, -strlen( $m[0] ) ), " \t\"'" ) : '';
		$id    = trim( isset( $headers['message-id'] ) ? $headers['message-id'] : '' );

		return [
			'subject'     => self::clean_subject( self::header( $headers, 'subject' ) ),
			'from_name'   => sanitize_text_field( $name ),
			'from_email'  => sanitize_email( $email ),
			'timestamp'   => (int) strtotime( isset( $headers['date'] ) ? $headers['date'] : '' ),
			'id'          => md5( '' !== $id ? $id : $raw ),
			'is_reply'    => isset( $headers['in-reply-to'] ),
			'html'        => $parser->part_html( $headers, $body, 0 ),
			'attachments' => array_values( array_unique( $parser->attachments ) ),
		];
	}

	/** Headers (lowercase name => first value, unfolded) and body. */
	private static function split( $raw ) {
		$parts   = preg_split( '/\r?\n\r?\n/', ltrim( $raw, "\r\n" ), 2 );
		$headers = [];
		foreach ( explode( "\n", preg_replace( '/\r?\n[ \t]+/', ' ', $parts[0] ) ) as $line ) {
			$pair = explode( ':', $line, 2 );
			$key  = strtolower( trim( $pair[0] ) );
			if ( isset( $pair[1] ) && ! isset( $headers[ $key ] ) ) {
				$headers[ $key ] = trim( $pair[1] );
			}
		}
		return [ $headers, isset( $parts[1] ) ? $parts[1] : '' ];
	}

	private static function header( $headers, $key ) {
		if ( ! isset( $headers[ $key ] ) ) {
			return '';
		}
		// Spaces between two encoded words are not part of the text (RFC 2047),
		// and a character can be split between two words of the same charset.
		$value = preg_replace( '/(=\?[^?]+\?[bq]\?[^?]*\?=)\s+(?==\?)/i', '$1', $headers[ $key ] );
		$value = preg_replace_callback( '/(?:=\?[^?]+\?[bq]\?[^?]*\?=)+/i', static function ( $run ) {
			preg_match_all( '/=\?([^?*]+)(?:\*[^?]*)?\?([bq])\?([^?]*)\?=/i', $run[0], $words, PREG_SET_ORDER );
			$out     = '';
			$bytes   = '';
			$charset = null;
			foreach ( $words as $word ) {
				if ( null !== $charset && 0 !== strcasecmp( $charset, $word[1] ) ) {
					$out  .= self::to_utf8( $bytes, $charset );
					$bytes = '';
				}
				$charset = $word[1];
				$bytes  .= 'b' === strtolower( $word[2] ) ? base64_decode( $word[3] ) : quoted_printable_decode( str_replace( '_', ' ', $word[3] ) );
			}
			return $out . self::to_utf8( $bytes, $charset );
		}, $value );
		return trim( self::to_utf8( $value, 'utf-8' ) );
	}

	/** "Fwd: ENC: Re: Novo single" becomes "Novo single". */
	private static function clean_subject( $subject ) {
		return sanitize_text_field( preg_replace( '/^(?:\s*(?:fwd?|enc|re|res)\s*:)+\s*/iu', '', $subject ) );
	}

	/** Value and parameters of a header such as Content-Type. */
	private static function params( $header ) {
		$params = [];
		preg_match_all( '/;\s*([^\s=;]+)\s*=\s*("(?:\\\\.|[^"\\\\])*"|[^;]*)/', $header, $matches, PREG_SET_ORDER );
		foreach ( $matches as $match ) {
			$value = trim( $match[2] );
			if ( '' !== $value && '"' === $value[0] ) {
				$value = stripslashes( substr( $value, 1, -1 ) );
			}
			$params[ strtolower( $match[1] ) ] = $value;
		}
		return [ strtolower( trim( strtok( $header . ';', ';' ) ) ), $params ];
	}

	/** File name of a part, or '' when it is not an attachment. */
	private static function file_name( $disposition, $type ) {
		foreach ( [ [ $disposition, 'filename' ], [ $type, 'name' ] ] as $source ) {
			list( $params, $key ) = $source;
			if ( isset( $params[ $key ] ) ) {
				return self::header( [ 'n' => $params[ $key ] ], 'n' );
			}
			// RFC 2231: filename*=UTF-8''foto%20ao%20vivo.jpg, possibly in pieces.
			$value = '';
			foreach ( $params as $name => $piece ) {
				if ( 0 === strpos( $name, $key . '*' ) ) {
					$value .= $piece;
				}
			}
			if ( '' !== $value ) {
				$bits = explode( "'", $value, 3 );
				return 3 === count( $bits ) ? self::to_utf8( rawurldecode( $bits[2] ), $bits[0] ) : self::to_utf8( rawurldecode( $value ), 'utf-8' );
			}
		}
		return '';
	}

	/** The readable content of a part as clean HTML. Notes attachment names on the way. */
	private function part_html( $headers, $body, $depth ) {
		list( $type, $type_params ) = self::params( isset( $headers['content-type'] ) ? $headers['content-type'] : 'text/plain' );
		list( $disposition, $disposition_params ) = self::params( isset( $headers['content-disposition'] ) ? $headers['content-disposition'] : '' );

		if ( $depth > self::MAX_DEPTH ) {
			return '';
		}

		if ( 0 === strpos( $type, 'multipart/' ) && ! empty( $type_params['boundary'] ) ) {
			$pieces = preg_split( '/^--' . preg_quote( $type_params['boundary'], '/' ) . '(?:--)?[ \t]*\r?$\n?/m', $body );
			array_shift( $pieces ); // Text before the first boundary.
			$found = [];
			foreach ( $pieces as $piece ) {
				if ( '' === trim( $piece ) ) {
					continue;
				}
				list( $part_headers, $part_body ) = self::split( $piece );
				$html = $this->part_html( $part_headers, $part_body, $depth + 1 );
				if ( '' !== $html ) {
					$found[] = $html;
				}
			}
			// Alternatives are the same text in rising quality: keep the last.
			return 'multipart/alternative' === $type ? (string) end( $found ) : implode( "\n", $found );
		}

		$encoding = strtolower( isset( $headers['content-transfer-encoding'] ) ? trim( $headers['content-transfer-encoding'] ) : '' );
		if ( 'base64' === $encoding ) {
			$body = (string) base64_decode( $body );
		} elseif ( 'quoted-printable' === $encoding ) {
			$body = quoted_printable_decode( $body );
		}

		// An email forwarded as an attachment.
		if ( 'message/rfc822' === $type ) {
			list( $inner_headers, $inner_body ) = self::split( $body );
			$intro = array_filter( [ self::header( $inner_headers, 'from' ), self::header( $inner_headers, 'subject' ) ] );
			return '<p>' . esc_html( implode( ' – ', $intro ) ) . "</p>\n" . $this->part_html( $inner_headers, $inner_body, $depth + 1 );
		}

		$file = self::file_name( $disposition_params, $type_params );
		if ( 'attachment' === $disposition || '' !== $file || ! in_array( $type, [ 'text/plain', 'text/html' ], true ) ) {
			// Pictures inside the text (logos, signatures) are not worth listing.
			if ( '' !== $file && ! ( isset( $headers['content-id'] ) && 'attachment' !== $disposition ) ) {
				$this->attachments[] = sanitize_text_field( $file );
			}
			return '';
		}

		$text = self::to_utf8( $body, isset( $type_params['charset'] ) ? $type_params['charset'] : 'utf-8' );
		return 'text/html' === $type ? self::clean_html( $text ) : self::text_to_html( $text );
	}

	private static function text_to_html( $text ) {
		$text = trim( self::strip_invisible( $text ) );
		return '' === $text ? '' : trim( wpautop( make_clickable( esc_html( $text ) ) ) );
	}

	/** Newsletters are built with nested tables; keep only their text, basic formatting and links. */
	private static function clean_html( $html ) {
		$html = preg_replace( '/<!--.*?(?:-->|$)/s', '', $html );
		$html = preg_replace( '#<(style|script|title|head|noscript|svg)\b[^>]*>.*?(?:</\1\s*>|$)#is', '', $html );
		$html = preg_replace( '/\s+/u', ' ', self::strip_invisible( $html ) );
		$html = preg_replace( '#<br\b[^>]*>#i', "\n", $html );
		$html = preg_replace( '#</?(?:p|div|tr|table|section|article|header|footer|center|hr)\b[^>]*>#i', "\n\n", $html );
		$html = preg_replace( '#</t[dh]\s*>#i', ' ', $html );
		$html = wp_kses( $html, [
			'a'          => [ 'href' => true ],
			'b'          => [],
			'strong'     => [],
			'i'          => [],
			'em'         => [],
			'ul'         => [],
			'ol'         => [],
			'li'         => [],
			'h1'         => [],
			'h2'         => [],
			'h3'         => [],
			'h4'         => [],
			'blockquote' => [],
		], [ 'http', 'https', 'mailto', 'tel' ] );

		// Left empty by pictures and spacer cells.
		$html = str_replace( [ '&nbsp;', "\u{00A0}" ], ' ', $html );
		do {
			$html = preg_replace( '#<(a|b|strong|i|em|li|ul|ol|h[1-4]|blockquote)\b[^>]*>\s*</\1>#i', '', $html, -1, $count );
		} while ( $count );
		$html = preg_replace( [ '/[ \t]+/', '/ ?\n ?/', '/\n{3,}/' ], [ ' ', "\n", "\n\n" ], $html );
		$html = trim( $html );
		return '' === trim( wp_strip_all_tags( $html ) ) ? '' : trim( wpautop( force_balance_tags( $html ) ) );
	}

	/** Zero-width characters that newsletters use to pad the inbox preview. */
	private static function strip_invisible( $text ) {
		return preg_replace( '/&(?:zwnj|zwj|shy|#8203|#8204|#847|#173|#65279);|[\x{200B}-\x{200D}\x{034F}\x{00AD}\x{2060}\x{FEFF}]/iu', '', $text );
	}

	private static function to_utf8( $text, $charset ) {
		$charset = strtolower( trim( (string) $charset, " \t\"'" ) );
		if ( in_array( $charset, [ '', 'utf8', 'us-ascii', 'ascii' ], true ) ) {
			$charset = 'utf-8';
		}
		// Many programs say iso-8859-1 and send Windows quotes and dashes.
		if ( 'iso-8859-1' === $charset || ( 'utf-8' === $charset && ! mb_check_encoding( $text, 'UTF-8' ) && mb_check_encoding( $text, 'Windows-1252' ) && ! preg_match( '/[\xC3][\x80-\xBF]/', $text ) ) ) {
			$charset = 'windows-1252';
		}
		if ( 'utf-8' !== $charset ) {
			try {
				$converted = @mb_convert_encoding( $text, 'UTF-8', $charset );
			} catch ( \Throwable $e ) { // Unknown charset (ValueError since PHP 8).
				$converted = false;
			}
			if ( false === $converted || '' === $converted ) {
				$converted = @iconv( $charset, 'UTF-8//IGNORE', $text );
			}
			$text = false === $converted ? $text : $converted;
		}
		return mb_convert_encoding( $text, 'UTF-8', 'UTF-8' ); // Replaces anything still invalid.
	}
}
