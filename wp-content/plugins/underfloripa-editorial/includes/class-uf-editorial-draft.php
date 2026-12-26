<?php
/**
 * Draft reviews started from an album on the desk ("Take this album").
 *
 * The draft is a normal post by the writer who took the album, with the parts
 * every review has. The desk's link, notes and attachments are shown in a box
 * beside it and never go in the text, so they can't be published by accident.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class UF_Editorial_Draft {

	const ITEM     = '_uf_editorial_item'; // On the draft: the album it came from.
	const CATEGORY = 'resenhas';

	// Once the review has one of these, the writer's part is over.
	const FINISHED = [ 'pending', 'future', 'publish', 'private' ];

	public static function init() {
		add_action( 'add_meta_boxes_post', [ __CLASS__, 'add_box' ] );
		add_action( 'transition_post_status', [ __CLASS__, 'review_finished' ], 10, 3 );
	}

	/**
	 * The person's draft for an album, created if there is none yet.
	 *
	 * @return int Post ID, or 0 if it could not be created.
	 */
	public static function get_or_create( $item_id, $user_id ) {
		$existing = get_posts( [
			'post_type'      => 'post',
			'post_status'    => 'any', // Not the trash.
			'author'         => $user_id,
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => self::ITEM,
			'meta_value'     => $item_id,
		] );
		if ( $existing ) {
			return $existing[0];
		}

		$category = get_category_by_slug( self::CATEGORY );
		return (int) wp_insert_post( wp_slash( [
			'post_type'     => 'post',
			'post_status'   => 'draft',
			'post_author'   => $user_id,
			'post_title'    => get_post_field( 'post_title', $item_id, 'raw' ),
			'post_content'  => self::content( $item_id ),
			'post_category' => $category ? [ $category->term_id ] : [],
			'meta_input'    => [ self::ITEM => $item_id ],
		] ) );
	}

	// Room for the text, the Spotify player and the theme's album review block.
	private static function content( $item_id ) {
		$blocks = [ "<!-- wp:paragraph -->\n<p></p>\n<!-- /wp:paragraph -->" ];

		// Only Spotify: other links may be private previews sent to the newsroom.
		$link = (string) get_post_meta( $item_id, 'ed_link', true );
		if ( preg_match( '~^https://open\.spotify\.com/(intl-\w+/)?(album|track)/~i', $link ) ) {
			$blocks[] = sprintf(
				"<!-- wp:embed %s -->\n<figure class=\"wp-block-embed is-type-rich is-provider-spotify wp-block-embed-spotify\"><div class=\"wp-block-embed__wrapper\">\n%s\n</div></figure>\n<!-- /wp:embed -->",
				serialize_block_attributes( [ 'url' => $link, 'type' => 'rich', 'providerNameSlug' => 'spotify', 'responsive' => true ] ),
				esc_html( $link )
			);
		}

		// Field keys from the theme's acf-json/group_67ddda74ba926.json. The writer
		// fills in the rest, and the theme then makes the title from the block.
		$blocks[] = sprintf( '<!-- wp:acf/album-review %s /-->', serialize_block_attributes( [
			'name' => 'acf/album-review',
			'data' => [
				'artist_name'  => (string) get_post_meta( $item_id, 'ed_artist', true ),
				'_artist_name' => 'field_67ddda99cb96d',
				'album_name'   => (string) get_post_meta( $item_id, 'ed_album', true ),
				'_album_name'  => 'field_67ddda75cb96c',
			],
			'mode' => 'preview',
		] ) );

		return implode( "\n\n", $blocks );
	}

	/* ---------------------------------------------------------------
	 * What came with the album, beside the draft
	 * ------------------------------------------------------------- */

	public static function add_box( $post ) {
		$item = get_post( (int) get_post_meta( $post->ID, self::ITEM, true ) ?: -1 );
		if ( $item && in_array( $item->post_type, UF_Editorial_Desk::TYPES, true ) ) {
			add_meta_box( 'uf_editorial_item', __( 'From the Editorial Desk', 'underfloripa-editorial' ), [ __CLASS__, 'box' ], 'post', 'side', 'high', [ 'item' => $item ] );
		}
	}

	public static function box( $post, $box ) {
		$item  = $box['args']['item'];
		$link  = (string) get_post_meta( $item->ID, 'ed_link', true );
		$notes = (string) get_post_meta( $item->ID, 'ed_notes', true );
		$files = [];
		for ( $i = 0, $n = (int) get_post_meta( $item->ID, 'ed_materials', true ); $i < $n; $i++ ) {
			$file  = (int) get_post_meta( $item->ID, "ed_materials_{$i}_file", true );
			$url   = $file ? wp_get_attachment_url( $file ) : get_post_meta( $item->ID, "ed_materials_{$i}_link", true );
			$label = get_post_meta( $item->ID, "ed_materials_{$i}_label", true );
			if ( $url ) {
				$files[ $url ] = $label ?: wp_basename( $url );
			}
		}

		echo '<p>' . esc_html__( 'Only you and the editors see this. It is not part of the post.', 'underfloripa-editorial' ) . '</p>';
		if ( '' !== $link ) {
			printf( '<p><strong>%s</strong><br><a href="%s" target="_blank" rel="noopener" style="word-break:break-all">%s</a></p>', esc_html__( 'Link', 'underfloripa-editorial' ), esc_url( $link ), esc_html( $link ) );
		}
		if ( $files ) {
			echo '<p><strong>' . esc_html__( 'Attachments', 'underfloripa-editorial' ) . '</strong>';
			foreach ( $files as $url => $label ) {
				printf( '<br><a href="%s" target="_blank" rel="noopener" style="word-break:break-all">%s</a>', esc_url( $url ), esc_html( $label ) );
			}
			echo '</p>';
		}
		if ( '' !== trim( wp_strip_all_tags( $notes ) ) ) {
			printf(
				'<p style="margin-bottom:4px"><strong>%s</strong></p><div style="max-height:320px;overflow:auto;overflow-wrap:anywhere;border:1px solid #dcdcde;padding:0 8px">%s</div>',
				esc_html__( 'Release notes', 'underfloripa-editorial' ),
				links_add_target( wp_kses_post( wpautop( $notes ) ) ) // phpcs:ignore WordPress.Security.EscapeOutput
			);
		}
	}

	/* ---------------------------------------------------------------
	 * Finishing
	 * ------------------------------------------------------------- */

	// The album is done when its review is sent for review, scheduled or published,
	// unless someone else has taken it in the meantime.
	public static function review_finished( $new, $old, $post ) {
		if ( $new === $old || 'post' !== $post->post_type || ! in_array( $new, self::FINISHED, true ) ) {
			return;
		}
		$item_id = (int) get_post_meta( $post->ID, self::ITEM, true );
		if ( $item_id && in_array( get_post_type( $item_id ), UF_Editorial_Desk::TYPES, true ) ) {
			$assignee = (int) get_post_meta( $item_id, 'ed_assignee', true );
			if ( ! $assignee || (int) $post->post_author === $assignee ) {
				update_post_meta( $item_id, 'ed_done', '1' );
				UF_Editorial_Desk::update_rank( $item_id );
			}
		}
	}
}
