<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

// Album reviews (search results, genre pages) show the whole cover, the score
// and the title in house style.
$album_review = uf_get_album_review_data();
$review_score = $album_review ? uf_format_album_score($album_review['mark']) : '';
$cover_alt    = uf_get_album_cover_alt() ?: get_the_title();
?>

<article
    <?php post_class($album_review ? 'archive-post post-fade-in is-album-review' : 'archive-post post-fade-in'); ?>
    id="post-<?php the_ID(); ?>"
    itemscope
    itemtype="https://schema.org/Article">

    <div class="featured-img">
        <span class="archive-categories">
            <?php
            $categories = get_the_category();
            if ($categories) {
                foreach ($categories as $cat) {
                    echo '<a class="button" href="' . esc_url(get_category_link($cat->term_id)) . '">' . esc_html($cat->name) . '</a> ';
                }
            }
            ?>
        </span>
        <?php if (has_post_thumbnail()) : ?>
            <a href="<?php the_permalink(); ?>" class="archive-post-thumbnail" itemprop="url">
                <?php the_post_thumbnail('medium_large', ['itemprop' => 'image', 'alt' => $cover_alt]); ?>
            </a>
        <?php endif; ?>
        <?php if ($review_score !== '') : ?>
            <span class="archive-score mark" role="img" aria-label="<?php echo esc_attr('Nota: ' . $review_score . ' de 10'); ?>">
                <span aria-hidden="true"><?php echo esc_html($review_score); ?></span>
            </span>
        <?php endif; ?>
    </div>

    <div class="archive-post-content">
        <h2 class="archive-post-title" itemprop="headline">
            <a href="<?php the_permalink(); ?>" itemprop="url"><?php echo $album_review ? uf_get_album_review_title_html() : esc_html(get_the_title()); // Escaped. ?></a>
        </h2>

        <div class="archive-meta">
            <time class="archive-date" datetime="<?php echo get_the_date('c'); ?>" itemprop="datePublished">
                <?php echo get_the_date(); ?>
            </time>
            <span class="archive-author" itemprop="author" itemscope itemtype="https://schema.org/Person">
                <a href="<?php echo get_author_posts_url(get_the_author_meta('ID')); ?>" itemprop="name"><?php the_author(); ?></a>
            </span>
        </div>

        <div class="archive-excerpt" itemprop="description">
            <?php the_excerpt(); ?>
        </div>
    </div>

</article>