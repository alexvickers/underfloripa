<?php
/**
 * Deletes the photos uploaded in the carousel window once they are no longer needed.
 *
 * Only photos sent from that window are marked, so the rest of the media
 * library is never touched. A photo that something else on the site uses stays.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Days a photo stays after the last change to a carousel that has it. */
const UF_CAROUSEL_UPLOAD_DAYS = 7;

/** Attachment meta: when the photo was last needed, and the post whose carousel has it. */
const UF_CAROUSEL_UPLOAD_META      = '_uf_carousel_upload';
const UF_CAROUSEL_UPLOAD_POST_META = '_uf_carousel_upload_post';

const UF_CAROUSEL_CLEANUP_HOOK = 'uf_carousel_delete_old_uploads';

/**
 * Marks a photo as uploaded in the carousel window, or renews its mark.
 *
 * @param int $id      Attachment.
 * @param int $post_id Post with the carousel.
 */
function uf_carousel_mark_upload( $id, $post_id ) {
	update_post_meta( $id, UF_CAROUSEL_UPLOAD_META, time() );
	update_post_meta( $id, UF_CAROUSEL_UPLOAD_POST_META, $post_id );
}

/**
 * Marks the photo when the upload comes from the carousel window, which sends the post's ID
 * along with the file. WordPress has already checked the upload's nonce at this point.
 *
 * @param int $id Attachment.
 */
function uf_carousel_mark_new_upload( $id ) {
	$post_id = isset( $_POST['uf_carousel'] ) ? absint( $_POST['uf_carousel'] ) : 0; // phpcs:ignore -- see above.
	if ( $post_id && uf_carousel_user_can() ) {
		uf_carousel_mark_upload( $id, $post_id );
	}
}
add_action( 'add_attachment', 'uf_carousel_mark_new_upload' );

/**
 * Renews the mark of the uploaded photos in a carousel that was just saved.
 *
 * @param array $carousel Clean carousel.
 * @param int   $post_id  Post.
 */
function uf_carousel_renew_uploads( array $carousel, $post_id ) {
	$photos = array( $carousel['photo'] ?? array() );
	foreach ( $carousel['items'] as $item ) {
		foreach ( uf_carousel_get_photo_names( $carousel['type'] ) as $name ) {
			$photos[] = $item[ $name ];
		}
	}
	foreach ( array_unique( array_filter( array_column( $photos, 'id' ) ) ) as $id ) {
		if ( get_post_meta( $id, UF_CAROUSEL_UPLOAD_META, true ) ) {
			uf_carousel_mark_upload( $id, $post_id );
		}
	}
}

/**
 * Whether something other than a carousel uses a photo: a post's text or fields (such as the
 * featured image), a category, a user or a widget. When in doubt, it counts as used.
 *
 * @param int $id Attachment.
 * @return bool
 */
function uf_carousel_is_upload_used( $id ) {
	global $wpdb;
	$file = (string) get_post_meta( $id, '_wp_attached_file', true );
	$base = (string) preg_replace( '/(-scaled)?\.[^.\/]+$/', '', $file );
	if ( '' === $base ) {
		return true;
	}
	// The address with its folder, of the original or a resized copy: "2026/12/photo-300x200.jpg", not "photo-1.jpg".
	// Slashes can be escaped, and any other symbol matches anything, which only makes it keep more.
	$regex = preg_replace( '/[^A-Za-z0-9\/]/u', '.', $base );
	$regex = str_replace( '/', '.{1,2}', (string) $regex ) . '(-scaled|-e[0-9]+)?(-[0-9]+x[0-9]+)?[.]';
	// LIKE is the quick first check.
	$name  = '%' . $wpdb->esc_like( wp_basename( $base ) ) . '%';
	$plain = (string) $id;
	$found = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('attachment', 'revision')
			AND ( ( post_content LIKE %s AND post_content REGEXP %s ) OR post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s ) LIMIT 1",
			$name,
			$regex,
			'%"' . $plain . '"%',
			'%:' . $plain . ',%',
			'%:' . $plain . '}%'
		)
	);
	if ( $found ) {
		return true;
	}
	$tables = array(
		$wpdb->postmeta => 'post_id',
		$wpdb->termmeta => 'term_id',
		$wpdb->usermeta => 'user_id',
	);
	foreach ( $tables as $table => $owner ) {
		// The photo's own data and the carousels don't count.
		$own   = 'post_id' === $owner ? $wpdb->prepare( ' AND post_id <> %d', $id ) : '';
		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT $owner FROM $table WHERE meta_key NOT LIKE %s$own AND ( meta_value = %s OR meta_value LIKE %s OR ( meta_value LIKE %s AND meta_value REGEXP %s ) ) LIMIT 1", // phpcs:ignore -- fixed names.
				$wpdb->esc_like( '_uf_carousel' ) . '%',
				$plain,
				'%"' . $plain . '"%',
				$name,
				$regex
			)
		);
		if ( $found ) {
			return true;
		}
	}
	return (bool) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT option_id FROM {$wpdb->options} WHERE option_name NOT LIKE %s AND option_value LIKE %s AND option_value REGEXP %s LIMIT 1",
			'%' . $wpdb->esc_like( '_transient_' ) . '%',
			$name,
			$regex
		)
	);
}

/**
 * Deletes the old photos, some at a time. A post that isn't published yet keeps its photos.
 *
 * @return int[] IDs of the deleted photos.
 */
function uf_carousel_delete_old_uploads() {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'any',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'meta_query'     => array(
				array(
					'key'     => UF_CAROUSEL_UPLOAD_META,
					'value'   => time() - UF_CAROUSEL_UPLOAD_DAYS * DAY_IN_SECONDS,
					'compare' => '<',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	$deleted = array();
	foreach ( $ids as $id ) {
		$status = get_post_status( (int) get_post_meta( $id, UF_CAROUSEL_UPLOAD_POST_META, true ) );
		if ( in_array( $status, array( 'draft', 'pending', 'future', 'auto-draft' ), true ) || uf_carousel_is_upload_used( $id ) ) {
			continue;
		}
		if ( wp_delete_attachment( $id, true ) ) {
			$deleted[] = $id;
		}
	}
	return $deleted;
}
add_action( UF_CAROUSEL_CLEANUP_HOOK, 'uf_carousel_delete_old_uploads' );

/** Runs the cleanup once a day. */
function uf_carousel_schedule_cleanup() {
	if ( ! wp_next_scheduled( UF_CAROUSEL_CLEANUP_HOOK ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', UF_CAROUSEL_CLEANUP_HOOK );
	}
}
add_action( 'init', 'uf_carousel_schedule_cleanup' );

/** Stops the cleanup when the plugin is deactivated. */
function uf_carousel_unschedule_cleanup() {
	wp_clear_scheduled_hook( UF_CAROUSEL_CLEANUP_HOOK );
}
register_deactivation_hook( UF_SHARE_DIR . 'underfloripa-share.php', 'uf_carousel_unschedule_cleanup' );
