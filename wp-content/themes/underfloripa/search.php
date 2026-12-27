<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

// Search results: the search box, then one compact list in order of relevance,
// where stories, reviews and shows share the same row (uf_search_result_template()).
// The list's styles are the ones of the other archives (sass/pages/_noticias.scss).
$uf_search      = trim(get_search_query(false));
$uf_has_results = $uf_search !== '' && have_posts();

get_header(); ?>

<main id="site-content" role="main" class="site-container archive search-results">
    <div class="content-with-sidebar">
        <div id="posts-column">
            <header class="archive-header search-results__header">
                <h1 class="archive-title">
                    <?php
                    if ($uf_search === '') {
                        echo 'Busca';
                    } else {
                        printf($uf_has_results ? 'Resultados para “%s”' : 'Nada encontrado para “%s”', esc_html($uf_search));
                    }
                    ?>
                </h1>

                <?php if ($uf_search !== '' && ! $uf_has_results) : ?>
                    <p class="archive-description">Confira a grafia ou tente só o nome do artista.</p>
                <?php endif; ?>

                <div class="page-search">
                    <?php get_search_form(); ?>
                </div>
            </header>

            <?php if ($uf_has_results) : ?>
                <div class="archive-posts news-list" id="posts-container">
                    <?php while (have_posts()) : the_post(); ?>
                        <?php get_template_part('template-parts/content', uf_search_result_template(), ['highlight' => true]); // Same as "load more". ?>
                    <?php endwhile; ?>
                </div><!-- #posts-container -->

                <?php get_template_part('template-parts/load-more-spinner'); ?>
            <?php else : ?>
                <?php get_template_part('template-parts/latest-stories'); ?>
            <?php endif; ?>
        </div>
    </div>

    <aside class="sidebar">
        <?php dynamic_sidebar('primary-sidebar'); ?>
    </aside>

</main>

<?php get_footer();
