<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST endpoint called by the "Revisar texto" button.
 */
class UF_Revisor_Rest {

	const MAX_CHARS = 60000;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		register_rest_route(
			'under-floripa-revisor/v1',
			'/review',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle' ),
				'permission_callback' => static function ( WP_REST_Request $req ) {
					$post_id = (int) $req->get_param( 'post_id' );
					return $post_id > 0 ? current_user_can( 'edit_post', $post_id ) : current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'post_id'  => array( 'type' => 'integer', 'required' => false ),
					'segments'     => array( 'type' => 'array', 'required' => true ),
					'want_excerpt' => array( 'type' => 'boolean', 'default' => false ),
					'want_tags'    => array( 'type' => 'boolean', 'default' => false ),
				),
			)
		);
	}

	public static function handle( WP_REST_Request $req ) {
		$raw      = (array) $req->get_param( 'segments' );
		$segments = array();
		$total    = 0;
		foreach ( $raw as $s ) {
			if ( ! is_array( $s ) ) {
				continue;
			}
			$id   = isset( $s['id'] ) ? (string) $s['id'] : '';
			$html = isset( $s['html'] ) ? (string) $s['html'] : '';
			if ( ! preg_match( '/^(title|b\d{1,4})$/', $id ) || '' === trim( wp_strip_all_tags( $html ) ) ) {
				continue;
			}
			$total     += strlen( $html );
			$segments[] = array(
				'id'   => $id,
				'html' => $html,
				'kind' => 'title' === $id ? 'title' : ( isset( $s['kind'] ) && 'linha_fina' === $s['kind'] ? 'linha_fina' : 'block' ),
			);
		}
		if ( ! $segments ) {
			return new WP_Error( 'uf_revisor_empty', __( 'Não há texto para revisar.', 'under-floripa-revisor' ), array( 'status' => 400 ) );
		}
		if ( $total > self::MAX_CHARS ) {
			return new WP_Error( 'uf_revisor_too_long', __( 'O texto é longo demais para uma revisão só.', 'under-floripa-revisor' ), array( 'status' => 413 ) );
		}

		$extras = array(
			'excerpt' => $req->get_param( 'want_excerpt' ) && (int) UF_Revisor_Settings::get( 'excerpt' ),
			'tags'    => $req->get_param( 'want_tags' ) && (int) UF_Revisor_Settings::get( 'tags' ),
		);
		if ( $extras['tags'] ) {
			$extras['site_tags'] = self::site_tags();
		}

		$result = UF_Revisor_Reviewer::review( $segments, $extras );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( $result );
	}

	/** Names of the most used site tags, so the model can reuse them. */
	public static function site_tags() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'post_tag',
				'hide_empty' => false,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => 400,
				'fields'     => 'names',
			)
		);
		return is_array( $terms ) ? array_values( $terms ) : array();
	}
}
