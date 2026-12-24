<?php
/**
 * Admin side: the box in the block editor, the REST field it reads and the
 * "WhatsApp" link in the posts list.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds uf_whatsapp_share (message and link) to share post types in the REST
 * API, for editors only. The editor reads it from the saved post, so the
 * message always matches what is published.
 */
function uf_share_register_rest_field() {
	register_rest_field(
		uf_share_get_post_types(),
		'uf_whatsapp_share',
		array(
			'get_callback' => static function ( $data ) {
				$post = get_post( $data['id'] );
				if ( ! $post || ! current_user_can( 'edit_post', $post->ID ) ) {
					return null;
				}
				$message = uf_share_get_whatsapp_message( $post );
				if ( '' === $message ) {
					return null;
				}
				return array(
					'message' => $message,
					'url'     => uf_share_get_whatsapp_url( $message ),
				);
			},
			'schema'       => array(
				'description' => 'Mensagem pronta para o WhatsApp.',
				'type'        => array( 'object', 'null' ),
				'context'     => array( 'edit' ),
				'readonly'    => true,
			),
		)
	);
}
add_action( 'rest_api_init', 'uf_share_register_rest_field' );

/**
 * Loads the editor box on the post editor of share post types.
 */
function uf_share_enqueue_editor_assets() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'post' !== $screen->base || ! in_array( $screen->post_type, uf_share_get_post_types(), true ) ) {
		return;
	}
	wp_enqueue_script(
		'uf-share-editor',
		UF_SHARE_URL . 'assets/editor.js',
		array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-editor', 'wp-edit-post', 'wp-i18n' ),
		UF_SHARE_VERSION,
		true
	);
	uf_share_add_script_translations( 'uf-share-editor' );
	wp_enqueue_style( 'uf-share-editor', UF_SHARE_URL . 'assets/editor.css', array(), UF_SHARE_VERSION );
}
add_action( 'enqueue_block_editor_assets', 'uf_share_enqueue_editor_assets' );

/**
 * "WhatsApp" link under published posts in the posts list.
 *
 * @param string[] $actions Row actions.
 * @param WP_Post  $post    Post.
 * @return string[]
 */
function uf_share_row_action( $actions, $post ) {
	if ( ! current_user_can( 'edit_post', $post->ID ) ) {
		return $actions;
	}
	$message = uf_share_get_whatsapp_message( $post );
	if ( '' === $message ) {
		return $actions;
	}
	// Not esc_url(): it deletes encoded line breaks (%0A), which glued the
	// title, summary and link together and stopped WhatsApp's link preview.
	// The URL is a fixed https://wa.me/ prefix plus rawurlencode()d text, so
	// esc_attr() is enough.
	$actions['uf_whatsapp'] = sprintf(
		'<a href="%s" target="_blank" rel="noopener noreferrer" aria-label="%s">WhatsApp</a>',
		esc_attr( uf_share_get_whatsapp_url( $message ) ),
		/* translators: %s: post title. */
		esc_attr( sprintf( __( 'Enviar “%s” no WhatsApp', 'underfloripa-share' ), uf_share_plain_text( get_the_title( $post ) ) ) )
	);
	return $actions;
}
add_filter( 'post_row_actions', 'uf_share_row_action', 10, 2 );
