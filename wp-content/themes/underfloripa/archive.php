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

                <div class="lazy-google-ad responsive-ad"
                    data-ad-client="ca-pub-2855642712528671"
                    data-ad-slot="8848643347">
                    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-2855642712528671"
                        crossorigin="anonymous"></script>
                    <ins class="adsbygoogle"
                        style="display:block;"
                        data-ad-client="ca-pub-2855642712528671"
                        data-ad-slot="8848643347"
                        data-ad-format="auto"
                        data-full-width-responsive="true"></ins>
                    <script>
                        (adsbygoogle = window.adsbygoogle || []).push({});
                    </script>
                </div>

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
