<?php
/**
 * Plugin Name:       Revisor Under Floripa
 * Description:       Revisão de gramática e estilo da casa com IA (Claude), direto no editor de blocos. Sugere correções para você aceitar ou ignorar.
 * Version:           1.5.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Under Floripa
 * License:           GPL-2.0-or-later
 * Text Domain:       under-floripa-revisor
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'UF_REVISOR_VERSION', '1.5.0' );
define( 'UF_REVISOR_FILE', __FILE__ );
define( 'UF_REVISOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'UF_REVISOR_URL', plugin_dir_url( __FILE__ ) );

require_once UF_REVISOR_DIR . 'includes/i18n.php';

if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html( sprintf( __( 'Revisor Under Floripa precisa de PHP 8.1 ou mais novo. Este servidor usa PHP %s. Peça à hospedagem para atualizar.', 'under-floripa-revisor' ), PHP_VERSION ) );
			echo '</p></div>';
		}
	);
	return;
}

if ( ! file_exists( UF_REVISOR_DIR . 'vendor/autoload.php' ) ) {
	// Installed from the git repository without running Composer (see README).
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html( __( 'Revisor Under Floripa: faltam as dependências (pasta vendor). Instale pelo arquivo .zip ou rode "composer install --no-dev" na pasta do plugin.', 'under-floripa-revisor' ) );
			echo '</p></div>';
		}
	);
	return;
}

// A broken or mismatched vendor folder must never take the whole site down:
// show an admin notice and stay inactive instead.
try {
	require_once UF_REVISOR_DIR . 'vendor/autoload.php';
} catch ( \Throwable $e ) {
	$uf_revisor_error = $e->getMessage();
	add_action(
		'admin_notices',
		static function () use ( $uf_revisor_error ) {
			echo '<div class="notice notice-error"><p>';
			echo esc_html( sprintf( __( 'Revisor Under Floripa ficou desativado porque as dependências (pasta vendor) não carregaram: %s', 'under-floripa-revisor' ), $uf_revisor_error ) );
			echo '</p></div>';
		}
	);
	return;
}

require_once UF_REVISOR_DIR . 'includes/class-uf-revisor-settings.php';
require_once UF_REVISOR_DIR . 'includes/class-uf-revisor-site-settings.php';
require_once UF_REVISOR_DIR . 'includes/class-uf-revisor-reviewer.php';
require_once UF_REVISOR_DIR . 'includes/class-uf-revisor-rest.php';

UF_Revisor_Settings::init();
UF_Revisor_Site_Settings::init();
UF_Revisor_Rest::init();

add_action(
	'enqueue_block_editor_assets',
	static function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		// Post and page editor only. This hook also fires in the site editor, the
		// block widgets screen and the Customizer (where there is no screen object),
		// and enqueueing wp-editor next to the widgets editor triggers a core notice.
		if ( ! $screen || 'post' !== $screen->base ) {
			return;
		}
		wp_enqueue_script(
			'uf-revisor-editor',
			UF_REVISOR_URL . 'assets/editor.js',
			array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-editor', 'wp-edit-post', 'wp-block-editor', 'wp-blocks', 'wp-i18n' ),
			UF_REVISOR_VERSION,
			true
		);
		uf_revisor_add_script_translations( 'uf-revisor-editor' );
		wp_enqueue_style( 'uf-revisor-editor', UF_REVISOR_URL . 'assets/editor.css', array(), UF_REVISOR_VERSION );
		wp_localize_script(
			'uf-revisor-editor',
			'ufRevisor',
			array(
				'hasKey'      => UF_Revisor_Settings::get_api_key() !== '',
				'excerpt'     => (bool) UF_Revisor_Settings::get( 'excerpt' ),
				'tags'        => (bool) UF_Revisor_Settings::get( 'tags' ),
				// Album reviews don't open with a linha fina.
				'reviewCategory' => ( $uf_review_cat = get_category_by_slug( 'resenhas' ) ) ? (int) $uf_review_cat->term_id : 0,
				'settingsUrl' => current_user_can( 'manage_options' ) ? UF_Revisor_Site_Settings::key_url() : '',
			)
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=uf-revisor-settings' ) ) . '">' . esc_html( __( 'Configurações', 'under-floripa-revisor' ) ) . '</a>' );
		return $links;
	}
);
