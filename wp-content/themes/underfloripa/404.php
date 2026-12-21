<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

// Missing page: search, quick links and the latest stories. Only shows when
// Rank Math's 404 fallback is "Default 404" instead of a redirect to the home page.
$uf_latest = new WP_Query([
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'posts_per_page'      => 6,
    'ignore_sticky_posts' => true,
    'no_found_rows'       => true,
]);

get_header(); ?>

<main id="site-content" role="main" class="site-container archive not-found">
    <div class="content-with-sidebar">
        <div id="posts-column">
            <header class="archive-header not-found__header">
                <h1 class="archive-title">Página não encontrada</h1>
                <p class="archive-description">
                    O endereço pode ter mudado ou a página saiu do ar. Tente uma busca ou siga por um dos caminhos abaixo.
                </p>

                <div class="not-found__search">
                    <?php get_search_form(); ?>
                </div>

                <nav class="not-found__links" aria-label="Seções do site">
                    <a class="button" href="<?php echo esc_url(home_url('/')); ?>">Página inicial</a>
                    <?php if (post_type_exists('event')) : ?>
                        <a class="button" href="<?php echo esc_url(get_post_type_archive_link('event')); ?>">Agenda de shows</a>
                    <?php endif; ?>
                    <?php
                    $uf_resenhas = get_category_by_slug('resenhas');
                    if ($uf_resenhas) : ?>
                        <a class="button" href="<?php echo esc_url(get_category_link($uf_resenhas->term_id)); ?>">Resenhas</a>
                    <?php endif; ?>
                </nav>
            </header>

            <?php if ($uf_latest->have_posts()) : ?>
                <h2 class="not-found__title">Últimas matérias</h2>
                <div class="archive-posts news-list" id="posts-container">
                    <?php
                    while ($uf_latest->have_posts()) :
                        $uf_latest->the_post();
                        get_template_part('template-parts/content', 'news-item');
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <aside class="sidebar">
        <?php dynamic_sidebar('primary-sidebar'); ?>
    </aside>

</main>

<?php get_footer();
