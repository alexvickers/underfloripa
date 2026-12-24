<?php get_header(); ?>

<main id="site-content" role="main" class="site-container archive">
    <div class="content-with-sidebar">
        <div id="posts-column">
            <header class="archive-header">
                <?php if (function_exists('rank_math_the_breadcrumbs')) : ?>
                    <nav class="breadcrumbs">
                        <?php rank_math_the_breadcrumbs(); ?>
                    </nav>
                <?php endif; ?>

                <?php uf_the_ad('8848643347'); ?>

                <?php
                the_archive_title('<h1 class="archive-title">', '</h1>');
                the_archive_description('<div class="archive-description">', '</div>');

                // News categories look like Notícias: filter, lead story and
                // compact list (inc/noticias.php).
                $uf_is_news = is_category() && uf_is_noticias_filter_category(get_queried_object_id());
                if ($uf_is_news) {
                    get_template_part('template-parts/news-filter');
                }
                ?>
            </header>

            <?php
            if ($uf_is_news && have_posts()) {
                the_post();
                get_template_part('template-parts/content', 'news-lead');
            }
            ?>

            <div class="archive-posts<?php echo $uf_is_news ? ' news-list' : ''; ?>" id="posts-container">

                <?php if (have_posts()) : ?>
                    <?php while (have_posts()) : the_post(); ?>
                        <?php get_template_part('template-parts/content', $uf_is_news ? 'news-item' : (has_category('resenhas') ? 'resenha' : 'ajax')); // Same as "load more". ?>
                        <?php uf_the_listing_ad($wp_query); ?>
                    <?php endwhile; ?>
                <?php elseif (! $wp_query->post_count) : ?>
                    <p><?php esc_html_e('Nenhum post encontrado.', 'underfloripa'); ?></p>
                <?php endif; ?>

            </div><!-- #posts-container -->

            <?php if ($wp_query->max_num_pages > 1) : ?>
                <div id="load-more-spinner">
                    <div class="lds-spinner">
                        <div></div>
                        <div></div>
                        <div></div>
                        <div></div>
                        <div></div>
                        <div></div>
                        <div></div>
                        <div></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <aside class="sidebar">
        <?php dynamic_sidebar('primary-sidebar'); ?>
    </aside>
    </div><!-- .content-with-sidebar -->

</main>

<?php get_footer();
