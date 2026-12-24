<?php
if (! defined('ABSPATH')) {
    exit;
}

$is_preview = ! empty($args['is_preview']);

$artist_name  = trim((string) get_field('artist_name'));
$album_name   = trim((string) get_field('album_name'));
$release_year = trim((string) get_field('release_year'));
$record_label = trim((string) get_field('record_label'));
$description  = trim((string) get_field('description'));

// Dot decimal (9.1); 0 and 10 without a decimal.
$formatted_mark = uf_format_album_score(get_field('mark'));

// Nothing to show on the front end if the block was left empty. In the editor
// it still renders, so the block stays visible and clickable.
if ($artist_name === '' && $album_name === '' && $formatted_mark === '') {
    if ($is_preview) {
        echo '<div class="album-review-block"><p>' . esc_html__('Preencha os detalhes do álbum na barra lateral.', 'underfloripa') . '</p></div>';
    }
    return;
}
?>

<div <?php echo get_block_wrapper_attributes(['class' => 'album-review-block']); ?>>
    <?php if ($formatted_mark !== '') : ?>
        <div class="mark" role="img" aria-label="<?php echo esc_attr('Nota: ' . $formatted_mark . ' de 10'); ?>">
            <span aria-hidden="true"><?php echo esc_html($formatted_mark); ?></span>
        </div>
    <?php endif; ?>
    <div>
        <?php if ($artist_name !== '' || $album_name !== '') : ?>
            <h3>
                <?php
                // Same order as the title, "Artist – Album", in house style:
                // artist in bold, album in italics.
                $parts = [];
                if ($artist_name !== '') {
                    $parts[] = '<strong>' . esc_html($artist_name) . '</strong>';
                }
                if ($album_name !== '') {
                    $parts[] = '<em>' . esc_html($album_name) . '</em>';
                }
                echo implode(' – ', $parts); // Escaped above.
                ?>
            </h3>
        <?php endif; ?>
        <?php if ($release_year !== '') : ?>
            <p><strong>Ano:</strong> <?php echo esc_html($release_year); ?></p>
        <?php endif; ?>
        <?php if ($record_label !== '') : ?>
            <p><strong>Gravadora:</strong> <?php echo esc_html($record_label); ?></p>
        <?php endif; ?>
        <?php if ($description !== '') : ?>
            <p class="description"><?php echo esc_html($description); ?></p>
        <?php endif; ?>
    </div>
</div>
