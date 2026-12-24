<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
} ?>

<article
    <?php post_class('archive-post post-fade-in'); ?>
    id="post-<?php the_ID(); ?>"
    itemscope
    itemtype="https://schema.org/Article">

    <div class="featured-img">
        <?php if (has_post_thumbnail()) : ?>
            <a href="<?php the_permalink(); ?>" class="archive-post-thumbnail" itemprop="url">
                <?php the_post_thumbnail('medium_large', ['itemprop' => 'image', 'alt' => get_the_title(), 'loading' => 'lazy', 'decoding' => 'async']); ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="archive-post-content">
        <div class="archive-categories">
            <?php foreach (get_the_category() as $cat) : ?>
                <a class="news-category" href="<?php echo esc_url(get_category_link($cat->term_id)); ?>"><?php echo esc_html($cat->name); ?></a>
            <?php endforeach; ?>
        </div>
        <h2 class="archive-post-title" itemprop="headline">
            <a href="<?php the_permalink(); ?>" itemprop="url"><?php the_title(); ?></a>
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