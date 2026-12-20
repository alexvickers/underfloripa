<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

$album_review_data = uf_get_album_review_data() ?? [];

$album_name     = $album_review_data['album_name'] ?? '';
$artist_name    = $album_review_data['artist_name'] ?? '';
$record_label   = $album_review_data['record_label'] ?? '';
$formatted_mark = uf_format_album_score($album_review_data['mark'] ?? '');
$cover_alt      = ($album_name !== '' && $artist_name !== '')
    ? sprintf('Capa do álbum %s, de %s', $album_name, $artist_name)
    : '';

// Strip "Resenha:" from title
$title = preg_replace('/^Resenha:\s*/i', '', get_the_title());
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('archive-post'); ?>>
    <div class="resenha-cover">
        <a href="<?php the_permalink(); ?>">
            <?php if (has_post_thumbnail()) {
                the_post_thumbnail('thumbnail', ['alt' => $cover_alt ?: $title]);
            } else {
                echo '<div class="no-cover">(Sem capa)</div>';
            } ?>
        </a>
    </div>

    <div class="resenha-content">
        <div>
            <h3 class="resenha-title">
                <a href="<?php the_permalink(); ?>"><?php echo esc_html($title); ?></a>
            </h3>
            <?php if ($record_label) : ?>
                <p class="resenha-label"><?php echo esc_html($record_label); ?></p>
            <?php endif; ?>
        </div>
        <div class="resenha-block">
            <p class="resenha-meta">
                <span class="resenha-author"><?php the_author(); ?></span><br />
                <time datetime="<?php echo get_the_date('c'); ?>"><?php echo get_the_date(); ?></time>
            </p>
            <?php if ($formatted_mark !== '') : ?>
                <div class="resenha-mark">
                    <div class="mark">
                        <span><?php echo esc_html($formatted_mark); ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</article>
