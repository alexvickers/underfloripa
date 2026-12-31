<?php
/**
 * Instagram carousels. The album review's own parts are in
 * includes/carousel-review.php, the Indispensáveis column's in includes/carousel-picks.php,
 * the interview's in includes/carousel-interview.php, the news story's in includes/carousel-news.php
 * and the Você Precisa Conhecer column's in includes/carousel-discover.php.
 *
 * Reads the post (for the Singles Singulares column, its singles), keeps the
 * editor's changes and gets the singles' covers. The slides are
 * drawn in the browser (assets/carousel-render.js), so the host needs no image
 * library.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const UF_CAROUSEL_META = '_uf_carousel';

/** Instagram takes up to 20 images: the singles plus the first and last slides. */
const UF_CAROUSEL_MAX_ITEMS = 18;

/**
 * Whether the current user can use the carousel. Administrators only, because its texts use the paid Claude key.
 *
 * @return bool
 */
function uf_carousel_user_can() {
	return current_user_can( 'manage_options' );
}

/**
 * Category of the Singles Singulares column.
 *
 * @return WP_Term|null
 */
function uf_carousel_get_category() {
	$term = get_category_by_slug( 'singles-singulares' );
	return $term instanceof WP_Term ? $term : null;
}

/**
 * Categories whose posts get a carousel, and which one. The first one that a post
 * has decides, so the news categories come after the columns.
 *
 * @return string[] Carousel type (singles, review, picks, interview, news or discover) by category ID.
 */
function uf_carousel_get_types() {
	$types = array();
	$slugs = array(
		'singles-singulares'    => 'singles',
		'resenhas'              => 'review',
		'indispensaveis'        => 'picks',
		'entrevistas'           => 'interview',
		'voce-precisa-conhecer' => 'discover',
		'shows'                 => 'news',
		'musica'                => 'news',
		'cinema'                => 'news',
		'tv'                    => 'news',
		'literatura'            => 'news',
		'arte-exposicoes'       => 'news',
	);
	foreach ( $slugs as $slug => $type ) {
		$term = get_category_by_slug( $slug );
		if ( $term instanceof WP_Term ) {
			$types[ $term->term_id ] = $type;
		}
	}
	return $types;
}

/**
 * Which carousel a post gets.
 *
 * @param WP_Post $post Post.
 * @return string singles, review, picks, interview, news, discover or empty.
 */
function uf_carousel_get_type( $post ) {
	foreach ( uf_carousel_get_types() as $category => $type ) {
		if ( has_category( $category, $post ) ) {
			return $type;
		}
	}
	return '';
}

/**
 * Photos of each item, by carousel type.
 *
 * @param string $type singles, review, picks, interview, news or discover.
 * @return string[]
 */
function uf_carousel_get_photo_names( $type ) {
	$names = array(
		'review'    => array( 'cover', 'band', 'band2' ),
		'picks'     => array( 'cover' ),
		'interview' => array( 'photo' ),
		'news'      => array( 'photo' ),
		'discover'  => array( 'band', 'band2', 'cover', 'photo' ),
	);
	return $names[ $type ] ?? array( 'cover', 'band' );
}

/**
 * Edition number of a column: its position by date in the category.
 *
 * @param WP_Post $post Post.
 * @return int
 */
function uf_carousel_get_number( $post ) {
	$term = uf_carousel_get_category();
	if ( ! $term ) {
		return 1;
	}
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'category__in'        => array( $term->term_id ),
		'post__not_in'        => array( $post->ID ),
		'posts_per_page'      => 1,
		'fields'              => 'ids',
		'ignore_sticky_posts' => true,
	);
	if ( 'publish' === $post->post_status ) {
		$args['date_query'] = array( array( 'before' => $post->post_date ) );
	}
	$query = new WP_Query( $args );
	return $query->found_posts + 1;
}

/**
 * Address of the page a player shows, from the block's link or the iframe's.
 *
 * @param string $url Link or iframe address.
 * @return string Empty when it is not Spotify or YouTube.
 */
function uf_carousel_get_player_url( $url ) {
	$url = html_entity_decode( (string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	if ( preg_match( '#^https?://open\.spotify\.com/(?:intl-[a-z-]+/)?(?:embed/)?(track|album|episode|playlist)/([A-Za-z0-9]+)#', $url, $m ) ) {
		return 'https://open.spotify.com/' . $m[1] . '/' . $m[2];
	}
	if ( preg_match( '#^https?://(?:www\.|m\.|music\.)?(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:embed/|shorts/|watch\?(?:[^\#]*&)?v=))([A-Za-z0-9_-]{6,})#', $url, $m ) ) {
		return 'https://www.youtube.com/watch?v=' . $m[1];
	}
	return '';
}

/**
 * The post's blocks in reading order, with groups and columns opened up.
 *
 * @param array $blocks Parsed blocks.
 * @return array[] Each with 'type' (heading, text, image or player), its value and, for texts, its html.
 */
function uf_carousel_flatten_blocks( array $blocks ) {
	$out = array();
	foreach ( $blocks as $block ) {
		$html = (string) ( $block['innerHTML'] ?? '' );
		if ( 'core/embed' === $block['blockName'] ) {
			$out[] = array( 'type' => 'player', 'value' => uf_carousel_get_player_url( $block['attrs']['url'] ?? '' ) );
		} elseif ( 'core/image' === $block['blockName'] ) {
			$out[] = array( 'type' => 'image', 'value' => (int) ( $block['attrs']['id'] ?? 0 ) );
		} elseif ( preg_match( '#<iframe[^>]+src=["\']([^"\']+)#i', $html, $m ) ) {
			$out[] = array( 'type' => 'player', 'value' => uf_carousel_get_player_url( $m[1] ) );
		} elseif ( ! empty( $block['innerBlocks'] ) ) {
			$out = array_merge( $out, uf_carousel_flatten_blocks( $block['innerBlocks'] ) );
		} else {
			$text = uf_share_plain_text( $html );
			if ( '' !== $text ) {
				$out[] = array( 'type' => 'core/heading' === $block['blockName'] ? 'heading' : 'text', 'value' => $text, 'html' => $html );
			}
		}
	}
	return $out;
}

/**
 * Splits a single's title line, such as "Artist (SC) – “Song”". Some writers put
 * the song first; Claude sorts that out, and the editor can change it.
 *
 * @param string $line Title line.
 * @return string[]|null Artist and song, or null when the line is not a title.
 */
function uf_carousel_split_title( $line ) {
	if ( mb_strlen( $line ) > 130 || ! preg_match( '/^(.+?)(?:\s*[–—]\s*|\s+-\s*|-\s+)(.+)$/u', $line, $m ) ) {
		return null;
	}
	$clean = static function ( $text ) {
		// Place of origin: "(Florianópolis, SC)", "(EUA)", "(SC/ES)".
		$short = preg_replace( '/\s*\((?:[^()]*,\s*\p{Lu}{2}|[\p{Lu}\/]{2,}|[^()\d]*(?:Brasil|Paulo|Janeiro)[^()\d]*)\)\s*$/u', '', $text );
		// Not trim(): it works on bytes and would cut accented letters in half.
		return (string) preg_replace( '/^[\s"“”\'‘’]+|[\s"“”\'‘’–—]+$/u', '', (string) $short );
	};
	return array( $clean( $m[1] ), $clean( $m[2] ) );
}

/**
 * The singles in a column. Each one ends at its player.
 *
 * @param string $content Post content.
 * @return array[] Each with artist, song, line (the title), line_html, intro (text before it), body, source (player link) and image (attachment ID).
 */
function uf_carousel_parse_items( $content ) {
	$items = array();
	$texts = array();
	$image = 0;
	foreach ( uf_carousel_flatten_blocks( parse_blocks( (string) $content ) ) as $part ) {
		if ( 'text' === $part['type'] || 'heading' === $part['type'] ) {
			$texts[] = $part;
			continue;
		}
		if ( 'image' === $part['type'] ) {
			$image = $part['value'];
			continue;
		}
		// The title is the last heading that looks like one, after any introduction.
		// Some writers type it as a paragraph, so then a line that is not a sentence.
		$title = null;
		$start = 0;
		foreach ( array( 'heading', 'text' ) as $type ) {
			foreach ( $texts as $i => $text ) {
				$split = $type === $text['type'] && ( 'heading' === $type || ! preg_match( '/[.!:…]$/u', $text['value'] ) )
					? uf_carousel_split_title( $text['value'] )
					: null;
				if ( $split ) {
					$title = $split;
					$start = $i;
				}
			}
			if ( $title ) {
				break;
			}
		}
		$html  = $title ? $texts[ $start ]['html'] : '';
		$texts = array_column( $texts, 'value' );
		if ( $texts ) {
			$items[] = array(
				'artist'    => $title ? $title[0] : '',
				'song'      => $title ? $title[1] : '',
				'line'      => $title ? $texts[ $start ] : '',
				'line_html' => $html,
				'intro'     => implode( "\n", array_slice( $texts, 0, $start ) ),
				'body'      => implode( "\n", array_slice( $texts, $title ? $start + 1 : 0 ) ),
				'source'    => $part['value'],
				'image'     => $image,
			);
		}
		$texts = array();
		$image = 0;
		if ( count( $items ) >= UF_CAROUSEL_MAX_ITEMS ) {
			break;
		}
	}
	return $items;
}

/**
 * A photo's settings: attachment, zoom and position.
 *
 * @param mixed $photo Raw settings.
 * @return array
 */
function uf_carousel_clean_photo( $photo ) {
	$photo = is_array( $photo ) ? $photo : array();
	$id    = absint( $photo['id'] ?? 0 );
	return array(
		'id'   => $id && wp_attachment_is_image( $id ) ? $id : 0,
		'zoom' => min( 3, max( 1, (float) ( $photo['zoom'] ?? 1 ) ) ),
		'x'    => min( 1, max( -1, (float) ( $photo['x'] ?? 0 ) ) ),
		'y'    => min( 1, max( -1, (float) ( $photo['y'] ?? 0 ) ) ),
	);
}

/**
 * Cleans a carousel sent by the editor.
 *
 * @param array  $data Raw carousel.
 * @param string $type singles, review, picks, interview, news or discover.
 * @return array
 */
function uf_carousel_clean( array $data, $type = 'singles' ) {
	if ( 'review' === $type ) {
		return uf_carousel_review_clean( $data );
	}
	if ( 'picks' === $type ) {
		return uf_carousel_picks_clean( $data );
	}
	if ( 'interview' === $type ) {
		return uf_carousel_interview_clean( $data );
	}
	if ( 'news' === $type ) {
		return uf_carousel_news_clean( $data );
	}
	if ( 'discover' === $type ) {
		return uf_carousel_discover_clean( $data );
	}
	$items = array();
	foreach ( array_slice( array_values( (array) ( $data['items'] ?? array() ) ), 0, UF_CAROUSEL_MAX_ITEMS ) as $item ) {
		$item    = (array) $item;
		$items[] = array(
			'artist' => sanitize_textarea_field( (string) ( $item['artist'] ?? '' ) ),
			'song'   => sanitize_textarea_field( (string) ( $item['song'] ?? '' ) ),
			'text'   => sanitize_textarea_field( (string) ( $item['text'] ?? '' ) ),
			'source' => uf_carousel_get_player_url( $item['source'] ?? '' ),
			'cover'  => uf_carousel_clean_photo( $item['cover'] ?? array() ),
			'band'   => uf_carousel_clean_photo( $item['band'] ?? array() ),
		);
	}
	return array(
		'type'     => 'singles',
		'number'   => substr( preg_replace( '/\D/', '', (string) ( $data['number'] ?? '' ) ), 0, 4 ),
		'subtitle' => sanitize_textarea_field( (string) ( $data['subtitle'] ?? '' ) ),
		'caption'  => sanitize_textarea_field( (string) ( $data['caption'] ?? '' ) ),
		'items'    => $items,
	);
}

/**
 * A new carousel from the post, before Claude writes the texts.
 *
 * @param WP_Post $post Post.
 * @return array
 */
function uf_carousel_from_post( $post ) {
	$type = uf_carousel_get_type( $post );
	if ( 'review' === $type ) {
		return uf_carousel_review_from_post( $post );
	}
	if ( 'picks' === $type ) {
		return uf_carousel_picks_from_post( $post );
	}
	if ( 'interview' === $type ) {
		return uf_carousel_interview_from_post( $post );
	}
	if ( 'news' === $type ) {
		return uf_carousel_news_from_post( $post );
	}
	if ( 'discover' === $type ) {
		return uf_carousel_discover_from_post( $post );
	}
	$items = array();
	foreach ( uf_carousel_parse_items( $post->post_content ) as $item ) {
		$items[] = array(
			'artist' => $item['artist'],
			'song'   => $item['song'],
			'text'   => '',
			'source' => $item['source'],
			'band'   => array( 'id' => $item['image'] ),
		);
	}
	return uf_carousel_clean(
		array(
			'number' => uf_carousel_get_number( $post ),
			'items'  => $items,
		)
	);
}

/**
 * Adds the address of each chosen photo, for the browser.
 *
 * @param array $carousel Clean carousel.
 * @return array
 */
function uf_carousel_with_urls( array $carousel ) {
	if ( isset( $carousel['photo'] ) ) {
		$id                       = $carousel['photo']['id'];
		$carousel['photo']['url'] = $id ? (string) wp_get_attachment_image_url( $id, 'large' ) : '';
	}
	foreach ( $carousel['items'] as &$item ) {
		foreach ( uf_carousel_get_photo_names( $carousel['type'] ) as $name ) {
			$id                   = $item[ $name ]['id'];
			$item[ $name ]['url'] = $id ? (string) wp_get_attachment_image_url( $id, 'large' ) : '';
		}
	}
	return $carousel;
}

/**
 * Cover of a single or an album, from the player's public oEmbed data.
 *
 * It goes through the site because the browser can't export a canvas that has
 * an image from another address.
 *
 * @param string $source Player link.
 * @return string|WP_Error The image as a data: address.
 */
function uf_carousel_get_cover( $source ) {
	$error  = new WP_Error( 'uf_carousel_cover', __( 'Não consegui buscar a capa. Escolha uma imagem.', 'underfloripa-share' ), array( 'status' => 404 ) );
	$source = uf_carousel_get_player_url( $source );
	if ( '' === $source ) {
		return $error;
	}

	$key   = 'uf_carousel_cover_' . md5( $source );
	$thumb = get_transient( $key );
	if ( ! is_string( $thumb ) ) {
		$data  = _wp_oembed_get_object()->get_data( $source, array( 'discover' => false ) );
		$thumb = is_object( $data ) && ! empty( $data->thumbnail_url ) ? (string) $data->thumbnail_url : '';
		if ( '' === $thumb ) {
			return $error;
		}
		set_transient( $key, $thumb, DAY_IN_SECONDS );
	}

	$parts = wp_parse_url( $thumb );
	if ( 'https' !== ( $parts['scheme'] ?? '' ) || ! preg_match( '/(^|\.)(scdn\.co|spotifycdn\.com|ytimg\.com)$/', $parts['host'] ?? '' ) ) {
		return $error;
	}

	// Spotify gives a 300 px cover; the same cover in 640 px has another prefix.
	$urls = array_unique( array( str_replace( 'ab67616d00001e02', 'ab67616d0000b273', $thumb ), $thumb ) );
	foreach ( $urls as $url ) {
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 15,
				'limit_response_size' => 4 * MB_IN_BYTES,
			)
		);
		$body     = wp_remote_retrieve_body( $response );
		$info     = 200 === wp_remote_retrieve_response_code( $response ) && '' !== $body ? @getimagesizefromstring( $body ) : false; // phpcs:ignore -- not an image: false.
		if ( $info && in_array( $info['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			return 'data:' . $info['mime'] . ';base64,' . base64_encode( $body );
		}
	}
	return $error;
}

/**
 * REST routes, for administrators only.
 */
function uf_carousel_register_routes() {
	$can_edit = static function ( WP_REST_Request $request ) {
		return uf_carousel_user_can() && current_user_can( 'edit_post', (int) $request['id'] );
	};
	$get_post = static function ( WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );
		if ( ! $post || '' === uf_carousel_get_type( $post ) ) {
			return new WP_Error( 'uf_carousel_post', __( 'Este post não é uma notícia, uma resenha, uma entrevista nem das colunas Singles Singulares, Indispensáveis e Você Precisa Conhecer. Marque a categoria e salve.', 'underfloripa-share' ), array( 'status' => 400 ) );
		}
		return $post;
	};
	$base = '/carousel/(?P<id>\d+)';

	register_rest_route(
		'uf-share/v1',
		$base,
		array(
			array(
				'methods'             => 'GET',
				'permission_callback' => $can_edit,
				'args'                => array( 'fresh' => array( 'type' => 'boolean', 'default' => false ) ),
				'callback'            => static function ( WP_REST_Request $request ) use ( $get_post ) {
					$post = $get_post( $request );
					if ( is_wp_error( $post ) ) {
						return $post;
					}
					$saved = $request['fresh'] ? null : get_post_meta( $post->ID, UF_CAROUSEL_META, true );
					// Carousels saved before 1.4.0 have no type: they are all from the singles column.
					$type  = uf_carousel_get_type( $post );
					$saved = is_array( $saved ) && ! empty( $saved['items'] ) && ( $saved['type'] ?? 'singles' ) === $type ? uf_carousel_clean( $saved, $type ) : null;
					return uf_carousel_with_urls( $saved ? $saved : uf_carousel_from_post( $post ) );
				},
			),
			array(
				'methods'             => 'POST',
				'permission_callback' => $can_edit,
				'args'                => array( 'carousel' => array( 'type' => 'object', 'required' => true ) ),
				'callback'            => static function ( WP_REST_Request $request ) use ( $get_post ) {
					$post = $get_post( $request );
					if ( is_wp_error( $post ) ) {
						return $post;
					}
					$carousel = uf_carousel_clean( (array) $request['carousel'], uf_carousel_get_type( $post ) );
					update_post_meta( $post->ID, UF_CAROUSEL_META, wp_slash( $carousel ) );
					uf_carousel_renew_uploads( $carousel, $post->ID );
					return array( 'saved' => true );
				},
			),
		)
	);

	register_rest_route(
		'uf-share/v1',
		$base . '/texts',
		array(
			'methods'             => 'POST',
			'permission_callback' => $can_edit,
			// What changed since the post, for the news and Você Precisa Conhecer.
			'args'                => array( 'note' => array( 'type' => 'string', 'default' => '' ) ),
			'callback'            => static function ( WP_REST_Request $request ) use ( $get_post ) {
				$post = $get_post( $request );
				return is_wp_error( $post ) ? $post : UF_Carousel_Writer::write( $post, trim( sanitize_textarea_field( $request['note'] ) ) );
			},
		)
	);

	register_rest_route(
		'uf-share/v1',
		$base . '/cover',
		array(
			'methods'             => 'GET',
			'permission_callback' => $can_edit,
			'args'                => array( 'source' => array( 'type' => 'string', 'required' => true ) ),
			'callback'            => static function ( WP_REST_Request $request ) {
				$image = uf_carousel_get_cover( $request['source'] );
				return is_wp_error( $image ) ? $image : array( 'image' => $image );
			},
		)
	);
}
add_action( 'rest_api_init', 'uf_carousel_register_routes' );

/**
 * Address of a carousel file, versioned by its date because the host caches files for a year.
 *
 * @param string $file Path inside assets/carousel/.
 * @return string Empty when the file is missing.
 */
function uf_carousel_get_file_url( $file ) {
	$path = UF_SHARE_DIR . 'assets/carousel/' . $file;
	return is_file( $path ) ? add_query_arg( 'v', filemtime( $path ), UF_SHARE_URL . 'assets/carousel/' . $file ) : '';
}

/**
 * Loads the carousel in the post editor, for administrators only. Runs after the WhatsApp box's assets.
 */
function uf_carousel_enqueue_editor_assets() {
	if ( ! uf_carousel_user_can() ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$types  = uf_carousel_get_types();
	if ( ! $screen || 'post' !== $screen->base || 'post' !== $screen->post_type || ! $types ) {
		return;
	}

	$art = array();
	foreach ( array( 'cover', 'single', 'closing', 'polaroid', 'underline', 'review-cover', 'review-text', 'review-closing', 'picks-cover', 'picks-disc', 'picks-closing', 'interview-cover', 'interview-quote-a', 'interview-quote-b', 'interview-closing', 'frame', 'news-cover', 'news-text', 'news-details', 'discover-cover', 'discover-text', 'discover-more', 'discover-details' ) as $name ) {
		$art[ $name ] = uf_carousel_get_file_url( 'art/' . $name . '.webp' );
	}

	wp_enqueue_media();
	wp_enqueue_script( 'uf-carousel-render', UF_SHARE_URL . 'assets/carousel-render.js', array(), filemtime( UF_SHARE_DIR . 'assets/carousel-render.js' ), true );
	wp_enqueue_script(
		'uf-carousel-editor',
		UF_SHARE_URL . 'assets/carousel-editor.js',
		array( 'uf-carousel-render', 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-editor', 'wp-edit-post', 'wp-api-fetch', 'wp-url', 'wp-i18n' ),
		filemtime( UF_SHARE_DIR . 'assets/carousel-editor.js' ),
		true
	);
	uf_share_add_script_translations( 'uf-carousel-editor' );
	wp_enqueue_style( 'uf-carousel-editor', UF_SHARE_URL . 'assets/carousel-editor.css', array(), filemtime( UF_SHARE_DIR . 'assets/carousel-editor.css' ) );
	wp_localize_script(
		'uf-carousel-editor',
		'ufCarousel',
		array(
			'types'    => (object) $types,
			'hasArt'   => count( array_filter( $art ) ) === count( $art ),
			'art'      => $art,
			'fonts'    => array(
				'body'        => uf_carousel_get_file_url( 'fonts/special-elite-latin-400-normal.woff2' ),
				'headline'    => uf_carousel_get_file_url( 'fonts/anton-latin-400-normal.woff2' ),
				'headlineExt' => uf_carousel_get_file_url( 'fonts/anton-latin-ext-400-normal.woff2' ),
			),
			'aiProblem' => UF_Carousel_Writer::setup_problem(),
			'keepDays'  => UF_CAROUSEL_UPLOAD_DAYS,
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'uf_carousel_enqueue_editor_assets', 20 );
