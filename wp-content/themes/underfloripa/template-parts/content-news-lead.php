<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

// Lead story at the top of Notícias (page-noticias.php) and of the archives
// (archive.php, which hides the category under that category's own title).
$uf_category = empty($args['hide_category']) && function_exists('uf_get_news_primary_category') ? uf_get_news_primary_category() : null;
?>

<article
    <?php post_class('news-lead'); ?>
    id="post-<?php the_ID(); ?>"
    itemscope
    itemtype="https://schema.org/Article">

    <?php if (has_post_thumbnail()) : ?>
        <a href="<?php the_permalink(); ?>" class="news-lead__image" tabindex="-1" aria-hidden="true">
            <?php the_post_thumbnail('large', [
                'itemprop' => 'image',
                'alt'      => get_the_title(),
                'class'    => 'lcp',
            ]); ?>
        </a>
    <?php endif; ?>

    <div class="news-lead__content">
        <?php if ($uf_category) : ?>
            <a class="news-category" href="<?php echo esc_url(get_category_link($uf_category->term_id)); ?>">
                <?php echo esc_html($uf_category->name); ?>
            </a>
        <?php endif; ?>

        <h2 class="news-lead__title" itemprop="headline">
            <a href="<?php the_permalink(); ?>" itemprop="url"><?php the_title(); ?></a>
        </h2>

        <p class="news-lead__excerpt" itemprop="description">
            <?php echo esc_html(wp_strip_all_tags(get_the_excerpt())); ?>
        </p>

        <div class="news-meta">
            <time datetime="<?php echo esc_attr(get_the_date('c')); ?>" itemprop="datePublished">
                <?php echo esc_html(get_the_date()); ?>
            </time>
            <span class="news-meta__author" itemprop="author" itemscope itemtype="https://schema.org/Person">
                <a href="<?php echo esc_url(get_author_posts_url(get_the_author_meta('ID'))); ?>" itemprop="name"><?php the_author(); ?></a>
            </span>
        </div>
    </div>
</article>
