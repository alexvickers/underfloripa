<?php
/**
 * Instagram carousel of a news story: cover, text with the poster, and the
 * show's details. The shared parts are in includes/carousel.php.
 *
 * Reads the shows from the events plugin's "Detalhes do evento" block. Without
 * the block, Claude takes the details from the story's text.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Dates that fit on the last slide. */
const UF_CAROUSEL_NEWS_DATES = 8;

const UF_CAROUSEL_NEWS_MONTHS = array( 1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro' );

/**
 * IDs of the events in the story's "Detalhes do evento" blocks.
 *
 * @param array $blocks Parsed blocks.
 * @return int[]
 */
function uf_carousel_news_find_event_ids( array $blocks ) {
	$ids = array();
	foreach ( $blocks as $block ) {
		if ( 'acf/event-details' === $block['blockName'] ) {
			$ids = array_merge( $ids, array_map( 'absint', (array) ( $block['attrs']['data']['selected_event'] ?? array() ) ) );
		}
		$ids = array_merge( $ids, uf_carousel_news_find_event_ids( $block['innerBlocks'] ?? array() ) );
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * A date in Portuguese: "18 de dezembro". The year is added when it helps:
 * another year, more than three months away.
 *
 * @param string $ymd Date as stored by ACF (Ymd).
 * @return string Empty for an invalid date.
 */
function uf_carousel_news_format_date( $ymd ) {
	$date = preg_match( '/^\d{8}$/', (string) $ymd ) ? DateTimeImmutable::createFromFormat( '!Ymd', $ymd ) : false;
	if ( ! $date ) {
		return '';
	}
	$text = $date->format( 'j' ) . ' de ' . UF_CAROUSEL_NEWS_MONTHS[ (int) $date->format( 'n' ) ];
	$days = (int) DateTimeImmutable::createFromFormat( '!Ymd', current_time( 'Ymd' ) )->diff( $date )->format( '%r%a' );
	return $date->format( 'Y' ) !== current_time( 'Y' ) && abs( $days ) > 90 ? $text . ' de ' . $date->format( 'Y' ) : $text;
}

/**
 * How far away a date is, for Claude: "hoje", "amanhã", "já passou" or "em 12 dias".
 *
 * @param string $ymd Date as stored by ACF (Ymd).
 * @return string Empty for an invalid date.
 */
function uf_carousel_news_get_distance( $ymd ) {
	$date = preg_match( '/^\d{8}$/', (string) $ymd ) ? DateTimeImmutable::createFromFormat( '!Ymd', $ymd ) : false;
	if ( ! $date ) {
		return '';
	}
	$days = (int) DateTimeImmutable::createFromFormat( '!Ymd', current_time( 'Ymd' ) )->diff( $date )->format( '%r%a' );
	if ( $days < 0 ) {
		return 'já passou';
	}
	return array( 'hoje', 'amanhã' )[ $days ] ?? 'em ' . $days . ' dias';
}

/**
 * Today with the day of the week: "sexta-feira, 18 de dezembro de 2026".
 *
 * @return string
 */
function uf_carousel_news_get_today() {
	$days = array( 'domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado' );
	return $days[ (int) current_time( 'w' ) ] . ', ' . uf_carousel_news_format_date( current_time( 'Ymd' ) ) . ' de ' . current_time( 'Y' );
}

/**
 * How to get in: "Ingressos via Meaple", from the ticket link's address.
 *
 * @param int $event_id Event.
 * @return string Empty for a past event or one without a link.
 */
function uf_carousel_news_get_tickets( $event_id ) {
	if ( function_exists( 'uf_is_past_event' ) && uf_is_past_event( $event_id ) ) {
		return '';
	}
	if ( get_post_meta( $event_id, 'free_event', true ) ) {
		return 'Entrada gratuita';
	}
	if ( get_post_meta( $event_id, 'ticket_office', true ) ) {
		return 'Ingressos só na hora';
	}
	$host = strtolower( (string) wp_parse_url( (string) get_post_meta( $event_id, 'ticket_link', true ), PHP_URL_HOST ) );
	if ( '' === $host ) {
		return '';
	}
	$sites = array(
		'101tickets.com.br'        => '101 Tickets',
		'bilheteriadigital.com'    => 'Bilheteria Digital',
		'bilheteriadigital.com.br' => 'Bilheteria Digital',
		'blueticket.com.br'        => 'Blueticket',
		'blumie.com.br'            => 'Blumie',
		'cheers.com.br'            => 'Cheers',
		'clubedoingresso.com'      => 'Clube do Ingresso',
		'eventim.com.br'           => 'Eventim',
		'fastix.com.br'            => 'Fastix',
		'ingresse.com'             => 'Ingresse',
		'livepass.com.br'          => 'Livepass',
		'meaple.com.br'            => 'Meaple',
		'minhaentrada.com.br'      => 'Minha Entrada',
		'pensanoevento.com.br'     => 'Pensa no Evento',
		'pixelticket.com.br'       => 'Pixel Ticket',
		'q2ingressos.com.br'       => 'Q2 Ingressos',
		'shotgun.live'             => 'Shotgun',
		'sympla.com.br'            => 'Sympla',
		'ticket360.com.br'         => 'Ticket360',
		'ticketmaster.com.br'      => 'Ticketmaster',
		'uhuu.com'                 => 'Uhuu',
	);
	foreach ( $sites as $domain => $name ) {
		if ( $host === $domain || str_ends_with( $host, '.' . $domain ) ) {
			return 'Ingressos via ' . $name;
		}
	}
	return 'Ingressos no site';
}

/**
 * The dates that go on the carousel: with several, only the ones in Florianópolis
 * or, without any there, in São Paulo (Alexandre, 2026-12-29). With neither, all of them.
 *
 * @param array[] $dates Dates, each with cidade ("Florianópolis – SC").
 * @return array[]
 */
function uf_carousel_news_pick_city( array $dates ) {
	foreach ( array( 'florianopolis', 'sao-paulo' ) as $city ) {
		$found = array_filter(
			$dates,
			static function ( $show ) use ( $city ) {
				$slug = sanitize_title( $show['cidade'] );
				// São José counts as Florianópolis, as on the agenda.
				$slug = function_exists( 'uf_get_main_city_slug' ) ? uf_get_main_city_slug( $slug ) : $slug;
				return 1 === preg_match( '/^' . $city . '(-[a-z]{2})?$/', $slug );
			}
		);
		if ( $found ) {
			return array_values( $found );
		}
	}
	return $dates;
}

/**
 * The story's shows that go on the carousel, by date. See uf_carousel_news_pick_city().
 *
 * @param WP_Post $post Story.
 * @return array[] Each with name, facts (tour and line-up, for Claude), date (Ymd), poster (attachment ID) and
 *                 the texts data, local, endereco, cidade, portas, ingressos and com (who else plays).
 */
function uf_carousel_news_get_events( $post ) {
	$events = array();
	foreach ( uf_carousel_news_find_event_ids( parse_blocks( $post->post_content ) ) as $id ) {
		if ( 'event' !== get_post_type( $id ) ) {
			continue;
		}
		$date  = (string) get_post_meta( $id, 'event_date', true );
		$venue = (int) get_post_meta( $id, 'venue_post', true );
		$facts = array();
		foreach ( array( 'tour' => 'Turnê', 'lineup' => 'Com', 'opening_acts' => 'Abertura' ) as $key => $label ) {
			$value = uf_share_plain_text( (string) get_post_meta( $id, $key, true ) );
			if ( '' !== $value ) {
				$facts[] = $label . ': ' . $value;
			}
		}
		$events[] = array(
			'name'      => uf_share_plain_text( get_the_title( $id ) ),
			'facts'     => implode( '. ', $facts ),
			'date'      => $date,
			'poster'    => (int) get_post_thumbnail_id( $id ),
			'data'      => uf_carousel_news_format_date( $date ),
			'local'     => $venue ? uf_share_plain_text( get_the_title( $venue ) ) : '',
			'endereco'  => $venue ? uf_share_plain_text( (string) get_post_meta( $venue, 'venue_address', true ) ) : '',
			'cidade'    => $venue && function_exists( 'uf_get_venue_city_name' ) ? uf_share_plain_text( uf_get_venue_city_name( $venue ) ) : '',
			'portas'    => function_exists( 'uf_format_doors_time' ) ? uf_format_doors_time( get_post_meta( $id, 'doors_time', true ) ) : '',
			'ingressos' => uf_carousel_news_get_tickets( $id ),
			'com'       => uf_share_plain_text( (string) get_post_meta( $id, 'opening_acts', true ) ),
		);
	}
	usort(
		$events,
		static function ( $a, $b ) {
			return strcmp( $a['date'], $b['date'] );
		}
	);
	return array_slice( uf_carousel_news_pick_city( $events ), 0, UF_CAROUSEL_NEWS_DATES );
}

/**
 * What all dates have in common in a field, or an empty string.
 *
 * @param array[] $dates Dates.
 * @param string  $key   Field.
 * @return string
 */
function uf_carousel_news_get_shared( array $dates, $key ) {
	$values = array_unique( array_column( $dates, $key ) );
	return 1 === count( $values ) ? (string) reset( $values ) : '';
}

/**
 * Text of the last slide. One show gets its full details, and several get a line each.
 *
 * @param array[] $dates Dates with data, local, endereco, cidade, portas and ingressos.
 * @return string Groups of lines, with an empty line between them.
 */
function uf_carousel_news_format_details( array $dates ) {
	if ( ! $dates ) {
		return '';
	}
	if ( 1 === count( $dates ) ) {
		$show   = $dates[0];
		$groups = array(
			array( $show['local'], $show['endereco'], $show['cidade'] ),
			array( $show['data'], '' !== $show['portas'] ? 'Portas às ' . $show['portas'] : '' ),
			array( $show['ingressos'] ),
		);
	} else {
		$lines = array();
		foreach ( $dates as $show ) {
			// "16 de janeiro": "16/01" leaves space for the place.
			$lines[] = implode( ' – ', array_filter( array( uf_carousel_news_shorten_date( $show['data'] ), (string) preg_replace( '/\s*[–-]\s*\p{Lu}{2}$/u', '', $show['cidade'] ), $show['local'] ), 'strlen' ) );
		}
		$tickets = array_filter( array_column( $dates, 'ingressos' ), 'strlen' );
		$groups  = array( $lines, array( uf_carousel_news_get_shared( $dates, 'ingressos' ) ?: ( $tickets ? 'Ingressos no site' : '' ) ) );
	}
	$groups = array_map(
		static function ( $group ) {
			return implode( "\n", array_filter( $group, 'strlen' ) );
		},
		$groups
	);
	return implode( "\n\n", array_filter( $groups, 'strlen' ) );
}

/**
 * "16 de janeiro" or "16 de janeiro de 2027" as "16/01". Other texts stay as they are.
 *
 * @param string $date Date.
 * @return string
 */
function uf_carousel_news_shorten_date( $date ) {
	if ( ! preg_match( '/^(\d{1,2})º? de (\p{L}+)(?: de \d{4})?$/u', $date, $m ) ) {
		return $date;
	}
	$month = array_search( mb_strtolower( $m[2] ), UF_CAROUSEL_NEWS_MONTHS, true );
	return $month ? sprintf( '%02d/%02d', $m[1], $month ) : $date;
}

/**
 * The show's details for the caption, one per line, in the format of Alexandre's posts.
 *
 * @param array[] $dates Dates with data, local, cidade, portas and ingressos.
 * @return string
 */
function uf_carousel_news_format_caption_details( array $dates ) {
	$today = uf_carousel_news_format_date( current_time( 'Ymd' ) );
	$lines = array();
	foreach ( $dates as $show ) {
		$date = $show['data'] . ( '' !== $show['data'] && $show['data'] === $today ? ' (HOJE)' : '' );
		if ( 1 === count( $dates ) ) {
			$lines[] = '' !== $date ? '📅 ' . $date : '';
			$lines[] = '' !== $show['local'] ? '📌 ' . $show['local'] : '';
			$lines[] = '' !== $show['portas'] ? uf_carousel_news_get_clock( $show['portas'] ) . ' Portas às ' . $show['portas'] : '';
		} else {
			$lines[] = '📅 ' . implode( ': ', array_filter( array( $date, implode( ', ', array_filter( array( $show['local'], $show['cidade'] ), 'strlen' ) ) ), 'strlen' ) );
		}
	}
	$tickets = array_filter( array_column( $dates, 'ingressos' ), 'strlen' );
	if ( $tickets ) {
		// The link in the bio leads to the story, which has the links to buy.
		$shared  = uf_carousel_news_get_shared( $dates, 'ingressos' );
		$lines[] = '🎟️ ' . ( in_array( $shared, array( 'Entrada gratuita', 'Ingressos só na hora' ), true ) ? $shared : 'Ingressos no link na bio' );
	}
	return implode( "\n", array_filter( $lines, 'strlen' ) );
}

/**
 * Clock emoji for a time such as "20h" or "20h30".
 *
 * @param string $time Time.
 * @return string
 */
function uf_carousel_news_get_clock( $time ) {
	if ( ! preg_match( '/^(\d{1,2})h(\d{2})?/', $time, $m ) ) {
		return '🕗';
	}
	$hour = ( (int) $m[1] + 11 ) % 12;
	return mb_chr( ( (int) ( $m[2] ?? 0 ) >= 30 ? 0x1F55C : 0x1F550 ) + $hour, 'UTF-8' );
}

/**
 * The story's photos: the featured image for the cover and, for the text, the show's
 * poster, another image of the story or the featured image again.
 *
 * @param WP_Post $post   Story.
 * @param array[] $events The story's shows.
 * @return int[] Two attachment IDs. Zero where there is no photo.
 */
function uf_carousel_news_get_photos( $post, array $events ) {
	$cover = (int) get_post_thumbnail_id( $post );
	$other = array_column( $events, 'poster' );
	foreach ( uf_carousel_flatten_blocks( parse_blocks( $post->post_content ) ) as $part ) {
		if ( 'image' === $part['type'] ) {
			$other[] = $part['value'];
		}
	}
	$other = array_values( array_diff( array_filter( $other ), array( $cover ) ) );
	return array( $cover ? $cover : ( $other[0] ?? 0 ), $other[0] ?? $cover );
}

/**
 * Cleans a news carousel sent by the editor.
 *
 * @param array $data Raw carousel.
 * @return array
 */
function uf_carousel_news_clean( array $data ) {
	$carousel = array( 'type' => 'news' );
	foreach ( array( 'headline', 'intro', 'event', 'details', 'note', 'caption' ) as $key ) {
		$carousel[ $key ] = sanitize_textarea_field( (string) ( $data[ $key ] ?? '' ) );
	}
	$raw               = (array) ( array_values( (array) ( $data['items'] ?? array() ) )[0] ?? array() );
	$carousel['photo'] = uf_carousel_clean_photo( $data['photo'] ?? array() );
	$carousel['items'] = array(
		array(
			'headline' => sanitize_textarea_field( (string) ( $raw['headline'] ?? '' ) ),
			'text'     => sanitize_textarea_field( (string) ( $raw['text'] ?? '' ) ),
			'photo'    => uf_carousel_clean_photo( $raw['photo'] ?? array() ),
		),
	);
	return $carousel;
}

/**
 * A new carousel from the story, before Claude writes the texts.
 *
 * @param WP_Post $post Story.
 * @return array
 */
function uf_carousel_news_from_post( $post ) {
	$events = uf_carousel_news_get_events( $post );
	$photos = uf_carousel_news_get_photos( $post, $events );
	$size   = $photos[1] ? wp_get_attachment_metadata( $photos[1] ) : array();
	return uf_carousel_news_clean(
		array(
			// Several shows have a name in common, or Claude gives them one.
			'event'   => uf_carousel_news_get_shared( $events, 'name' ),
			'details' => uf_carousel_news_format_details( $events ),
			'photo'   => array( 'id' => $photos[0] ),
			'items'   => array(
				array(
					// A poster's name is at the top.
					'photo' => array( 'id' => $photos[1], 'y' => ( $size['height'] ?? 0 ) > ( $size['width'] ?? 0 ) ? 1 : 0 ),
				),
			),
		)
	);
}
