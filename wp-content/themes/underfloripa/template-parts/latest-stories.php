<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

// "Últimas matérias": the six latest stories, for pages with nothing else to
// show (404.php and a search without results).
$uf_latest = new WP_Query([
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'posts_per_page'      => 6,
    'ignore_sticky_posts' => true,
    'no_found_rows'       => true,
]);

if (! $uf_latest->have_posts()) {
    return;
}
?>

<h2 class="latest-stories__title">Últimas matérias</h2>
<div class="archive-posts news-list" id="posts-container">
    <?php
    while ($uf_latest->have_posts()) :
        $uf_latest->the_post();
        get_template_part('template-parts/content', 'news-item');
    endwhile;
    wp_reset_postdata();
    ?>
</div>
