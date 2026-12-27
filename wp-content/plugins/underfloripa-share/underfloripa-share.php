<?php
/**
 * Plugin Name:       Compartilhar Under Floripa
 * Description:       Mensagem pronta para o WhatsApp (título, resumo e link) quando um post é publicado, com botões "Enviar no WhatsApp" e "Copiar". Funciona no celular.
 * Version:           1.2.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Under Floripa
 * License:           GPL-2.0-or-later
 * Text Domain:       underfloripa-share
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'UF_SHARE_VERSION', '1.2.0' );
define( 'UF_SHARE_DIR', plugin_dir_path( __FILE__ ) );
define( 'UF_SHARE_URL', plugin_dir_url( __FILE__ ) );

require_once UF_SHARE_DIR . 'includes/i18n.php';
require_once UF_SHARE_DIR . 'includes/message.php';
require_once UF_SHARE_DIR . 'includes/admin.php';
require_once UF_SHARE_DIR . 'includes/preview-image.php';
