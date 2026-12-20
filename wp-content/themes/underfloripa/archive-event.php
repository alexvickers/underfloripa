<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

get_header(); ?>

<div class="site-container events">

    <main>
        <div id="posts-container">

            <header class="page-header">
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

                <h1><?php the_archive_title(); ?></h1>
                <div class="archive-description"><?php the_archive_description(); ?></div>

                <?php
                // City selector: a plain GET form, so it works without JavaScript
                // and every city has its own shareable URL (/agenda/?cidade=slug).
                $agenda_city = function_exists('uf_get_agenda_city') ? uf_get_agenda_city() : null;
                $cities      = function_exists('uf_get_cities_with_upcoming_events') ? uf_get_cities_with_upcoming_events() : [];

                // Keep the current city in the list even when it has no upcoming events.
                if ($agenda_city && !isset($cities[$agenda_city->slug])) {
                    $cities[$agenda_city->slug] = $agenda_city->name;
                }

                if (count($cities) > 1 || $agenda_city) : ?>
                    <form class="agenda-city-filter" method="get" action="<?php echo esc_url(uf_get_agenda_url()); ?>">
                        <label for="agenda-city"><?php esc_html_e('Cidade', 'underfloripa'); ?></label>
                        <select id="agenda-city" name="cidade">
                            <option value=""><?php esc_html_e('Todas as cidades', 'underfloripa'); ?></option>
                            <?php foreach ($cities as $slug => $name) : ?>
                                <option value="<?php echo esc_attr($slug); ?>" data-url="<?php echo esc_url(uf_get_agenda_url($slug)); ?>" <?php selected($agenda_city ? $agenda_city->slug : '', $slug); ?>><?php echo esc_html($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="button"><?php esc_html_e('Filtrar', 'underfloripa'); ?></button></noscript>
                    </form>
                    <script>
                        document.getElementById('agenda-city').addEventListener('change', function () {
                            var option = this.options[this.selectedIndex];
                            window.location.href = option.dataset.url || this.form.action;
                        });
                    </script>
                <?php endif; ?>
            </header>

            <?php
            // Without the events plugin there are no events to list.
            $args = function_exists('uf_get_agenda_query_args')
                ? uf_get_agenda_query_args(get_query_var('paged') ?: 1, $agenda_city ? $agenda_city->slug : '')
                : ['post__in' => [0]];

            $events = new WP_Query($args);

            if ($events->have_posts()) :
                while ($events->have_posts()) :
                    $events->the_post();
                    get_template_part('template-parts/content', 'event');
                endwhile;
                wp_reset_postdata();
            elseif ($agenda_city) : ?>
                <p class="agenda-empty">
                    <?php
                    printf(
                        /* translators: %s: city name */
                        esc_html__('Nenhum evento marcado em %s por enquanto.', 'underfloripa'),
                        esc_html(function_exists('uf_format_city_name') ? uf_format_city_name($agenda_city->name) : $agenda_city->name)
                    );
                    ?>
                    <a href="<?php echo esc_url(uf_get_agenda_url()); ?>"><?php esc_html_e('Ver todas as cidades', 'underfloripa'); ?></a>
                </p>
            <?php else : ?>
                <p><?php esc_html_e('No upcoming events found.', 'underfloripa'); ?></p>
            <?php endif; ?>
        </div><!-- #posts-container -->

        <?php if ($events->max_num_pages > 1) : ?>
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
    </main>

    <aside class="sidebar">
        <?php dynamic_sidebar('primary-sidebar'); ?>
    </aside>
</div>

<?php get_footer();
