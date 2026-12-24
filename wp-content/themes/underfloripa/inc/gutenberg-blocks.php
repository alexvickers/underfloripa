<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

add_action('acf/init', function() {
    if (function_exists('acf_register_block_type')) {
        acf_register_block_type([
            'name'            => 'album_review',
            'title'           => __('Resenha de álbum', 'underfloripa'),
            'description'     => __('Ficha do álbum com a nota, para resenhas.', 'underfloripa'),
            'render_callback' => 'render_acf_album_review_block',
            'category'        => 'formatting',
            'icon'            => 'star-filled',
            'keywords'        => ['álbum', 'resenha', 'nota', 'album', 'review', 'music'],
        ]);

        // Authors with a post in the last 12 months, for the Sobre page.
        acf_register_block_type([
            'name'            => 'current_writers',
            'title'           => __('Autores atuais', 'underfloripa'),
            'description'     => __('Caixas de autor de quem publicou nos últimos 12 meses.', 'underfloripa'),
            'render_callback' => 'uf_render_current_writers_block',
            'category'        => 'widgets',
            'icon'            => 'groups',
            'keywords'        => ['autores', 'equipe', 'sobre', 'authors', 'writers'],
            'supports'        => [
                'mode'     => false,
                'align'    => false,
                'multiple' => false,
            ],
        ]);
    }
});

function render_acf_album_review_block($block, $content = '', $is_preview = false, $post_id = 0) {
    get_template_part('template-parts/blocks/album-review', null, ['is_preview' => $is_preview]);
}


function uf_render_current_writers_block($block, $content = '', $is_preview = false, $post_id = 0) {
    get_template_part('template-parts/blocks/current-writers', null, ['is_preview' => $is_preview]);
}
