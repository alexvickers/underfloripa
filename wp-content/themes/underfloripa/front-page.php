<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

get_header(); ?>

<?php get_template_part('template-parts/home/destaques'); ?>

<div class="content-area site-container">
    <main class="main-content" id="site-main">
        <?php uf_the_ad('8781032206'); // AdSense: Under Floripa 2025 - Homepage Top ?>

        <?php get_template_part('template-parts/home/latest-news'); ?>
        <?php get_template_part('template-parts/home/weekend'); ?>
        <?php get_template_part('template-parts/home/reviews'); ?>
        <?php get_template_part('template-parts/home/coberturas'); ?>
        <?php get_template_part('template-parts/home/colunas'); ?>

    </main>

    <?php if (is_active_sidebar('primary-sidebar')) : ?>
        <aside class="sidebar">
            <?php dynamic_sidebar('primary-sidebar'); ?>
        </aside>
    <?php endif; ?>
</div>

<?php get_footer();
