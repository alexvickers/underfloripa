<?php
/**
 * Plugin Name:       Compartilhar Under Floripa
 * Description:       Mensagem pronta para o WhatsApp (título, resumo e link) quando um post é publicado, com botões "Enviar no WhatsApp" e "Copiar". Também monta os carrosséis de Instagram da Singles Singulares, da Indispensáveis, da Você Precisa Conhecer, das resenhas, das entrevistas e das notícias.
 * Version:           1.9.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Under Floripa
 * License:           GPL-2.0-or-later
 * Text Domain:       underfloripa-share
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'UF_SHARE_VERSION', '1.9.0' );
define( 'UF_SHARE_DIR', plugin_dir_path( __FILE__ ) );
define( 'UF_SHARE_URL', plugin_dir_url( __FILE__ ) );

require_once UF_SHARE_DIR . 'includes/i18n.php';
require_once UF_SHARE_DIR . 'includes/message.php';
require_once UF_SHARE_DIR . 'includes/admin.php';
require_once UF_SHARE_DIR . 'includes/preview-image.php';
require_once UF_SHARE_DIR . 'includes/class-uf-carousel-writer.php';
require_once UF_SHARE_DIR . 'includes/carousel.php';
require_once UF_SHARE_DIR . 'includes/carousel-review.php';
require_once UF_SHARE_DIR . 'includes/carousel-picks.php';
require_once UF_SHARE_DIR . 'includes/carousel-interview.php';
require_once UF_SHARE_DIR . 'includes/carousel-news.php';
require_once UF_SHARE_DIR . 'includes/carousel-discover.php';
require_once UF_SHARE_DIR . 'includes/carousel-cleanup.php';
