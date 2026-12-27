<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

// Compact item in the Notícias listing (page-noticias.php and its "load more"),
// the other archives and search. With 'highlight' in $args (search), the excerpt
// keeps the bold that Relevanssi puts on the words searched for.
$uf_excerpt_tags = empty($args['highlight']) ? [] : ['strong' => []];
$uf_category = function_exists('uf_get_news_primary_category') ? uf_get_news_primary_category() : null;
?>

<article
    <?php post_class('news-item post-fade-in'); ?>
    id="post-<?php the_ID(); ?>"
    itemscope
    itemtype="https://schema.org/Article">

    <a href="<?php the_permalink(); ?>" class="news-item__image" tabindex="-1" aria-hidden="true">
        <?php if (has_post_thumbnail()) : ?>
            <?php the_post_thumbnail('medium', [
                'itemprop' => 'image',
                'alt'      => get_the_title(),
                'loading'  => 'lazy',
            ]); ?>
        <?php endif; ?>
    </a>

    <div class="news-item__content">
        <?php if ($uf_category) : ?>
            <a class="news-category" href="<?php echo esc_url(get_category_link($uf_category->term_id)); ?>">
                <?php echo esc_html($uf_category->name); ?>
            </a>
        <?php endif; ?>

        <h2 class="news-item__title" itemprop="headline">
            <a href="<?php the_permalink(); ?>" itemprop="url"><?php the_title(); ?></a>
        </h2>

        <p class="news-item__excerpt" itemprop="description">
            <?php echo wp_kses(get_the_excerpt(), $uf_excerpt_tags); ?>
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
