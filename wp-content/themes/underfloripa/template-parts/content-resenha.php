<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

$album_review_data = uf_get_album_review_data() ?? [];

$record_label   = $album_review_data['record_label'] ?? '';
$formatted_mark = uf_format_album_score($album_review_data['mark'] ?? '');
$cover_alt      = uf_get_album_cover_alt();

// Plain title (without an old "Resenha:" prefix) for the image fallback alt.
$title = preg_replace('/^Resenha:\s*/i', '', get_the_title());

// Always Resenhas, whatever the post's other categories: it tells reviews apart
// from the stories around them, which show theirs (content-news-item.php).
$reviews_category = get_category_by_slug('resenhas');

// Search shows the excerpt, like the other results: Relevanssi puts the words
// searched for in it, in bold.
$summary = empty($args['highlight'])
    ? esc_html(uf_get_album_review_summary())
    : wp_kses(get_the_excerpt(), ['strong' => []]);
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('archive-post resenha-card'); ?>>
    <div class="resenha-cover">
        <a href="<?php the_permalink(); ?>">
            <?php if (has_post_thumbnail()) {
                the_post_thumbnail('medium', [
                    'alt'     => $cover_alt ?: $title,
                    'loading' => 'lazy',
                    'sizes'   => '(max-width: 640px) 110px, (max-width: 1024px) 140px, 200px',
                ]);
            } else {
                echo '<div class="no-cover">(Sem capa)</div>';
            } ?>
        </a>
    </div>

    <div class="resenha-content">
        <div>
            <?php if ($reviews_category) : ?>
                <a class="news-category" href="<?php echo esc_url(get_category_link($reviews_category->term_id)); ?>">
                    <?php echo esc_html($reviews_category->name); ?>
                </a>
            <?php endif; ?>
            <h3 class="resenha-title">
                <a href="<?php the_permalink(); ?>"><?php echo uf_get_album_review_title_html(null, true); // Escaped. ?></a>
            </h3>
            <?php if ($record_label) : ?>
                <p class="resenha-label"><?php echo esc_html($record_label); ?></p>
            <?php endif; ?>
            <?php if ($summary !== '') : ?>
                <p class="news-item__excerpt"><?php echo $summary; // Escaped above. ?></p>
            <?php endif; ?>
        </div>
        <div class="resenha-block">
            <div class="news-meta">
                <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time>
                <span class="news-meta__author">
                    <a href="<?php echo esc_url(get_author_posts_url(get_the_author_meta('ID'))); ?>"><?php the_author(); ?></a>
                </span>
            </div>
            <?php if ($formatted_mark !== '') : ?>
                <div class="resenha-mark">
                    <div class="mark" role="img" aria-label="<?php echo esc_attr('Nota: ' . $formatted_mark . ' de 10'); ?>">
                        <span aria-hidden="true"><?php echo esc_html($formatted_mark); ?></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</article>
