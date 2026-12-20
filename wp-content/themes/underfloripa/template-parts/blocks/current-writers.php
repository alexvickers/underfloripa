<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

$is_preview = ! empty($args['is_preview']);
$writer_ids = function_exists('uf_get_current_writer_ids') ? uf_get_current_writer_ids() : [];

if (empty($writer_ids)) {
    if ($is_preview) {
        echo '<p class="uf-current-writers-empty">' . esc_html__('Nenhum autor publicou nos últimos 12 meses.', 'underfloripa') . '</p>';
    }
    return;
}
?>

<div class="uf-current-writers">
    <?php
    foreach ($writer_ids as $writer_id) {
        get_template_part('template-parts/author-bio', null, ['author_id' => $writer_id]);
    }
    ?>
</div>
