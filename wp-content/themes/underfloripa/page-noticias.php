<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

/* Template Name: Notícias */
get_header(); ?>

<main id="site-content" role="main" class="site-container archive">
    <div class="content-with-sidebar">
        <div id="posts-column">
            <header class="archive-header">
                <?php if (function_exists('rank_math_the_breadcrumbs')) : ?>
                    <nav class="breadcrumbs">
                        <?php rank_math_the_breadcrumbs(); ?>
                    </nav>
                <?php endif; ?>
                <h1 class="archive-title">Notícias</h1>
                <?php
                // Intro under the title, like a category description: the
                // text typed in the Notícias page's own editor.
                $noticias_intro = trim((string) get_post_field('post_content', get_queried_object_id()));
                if ($noticias_intro !== '') :
                ?>
                    <div class="archive-description"><?php echo wp_kses_post(wpautop($noticias_intro)); ?></div>
                <?php endif; ?>
                <?php get_template_part('template-parts/news-filter'); ?>
            </header>

            <?php
            // One query for the lead and the list; "load more" asks for page 2
            // onwards with the same arguments (inc/noticias.php).
            $noticias_query = new WP_Query(uf_get_noticias_query_args(1));

            if ($noticias_query->have_posts()) :
                $noticias_query->the_post();
                get_template_part('template-parts/content', 'news-lead');
            ?>
                <div class="archive-posts news-list" id="posts-container">
                    <?php
                    while ($noticias_query->have_posts()) : $noticias_query->the_post();
                        get_template_part('template-parts/content', 'news-item'); // Same as "load more".
                        uf_the_listing_ad($noticias_query);
                    endwhile;
                    ?>
                </div><!-- #posts-container -->
            <?php
            else :
                echo '<p>' . esc_html__('Nenhuma notícia encontrada.', 'underfloripa') . '</p>';
            endif;

            wp_reset_postdata();
            ?>

            <?php if ($noticias_query->max_num_pages > 1) : ?>
                <div id="load-more-spinner">
                    <div class="lds-spinner">
                        <div></div><div></div><div></div><div></div>
                        <div></div><div></div><div></div><div></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <aside class="sidebar">
        <?php dynamic_sidebar('primary-sidebar'); ?>
    </aside>
</main>

<?php get_footer();
