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
                // City and venue selectors: a plain GET form, so it works without
                // JavaScript and every view has its own shareable URL
                // (/agenda/?cidade=slug, /agenda/?cidade=slug&local=slug).
                $agenda_city  = function_exists('uf_get_agenda_city') ? uf_get_agenda_city() : null;
                $agenda_venue = ($agenda_city && function_exists('uf_get_agenda_venue')) ? uf_get_agenda_venue($agenda_city) : null;
                $cities       = function_exists('uf_get_cities_with_upcoming_events') ? uf_get_cities_with_upcoming_events() : [];
                $venues       = ($agenda_city && function_exists('uf_get_venues_with_upcoming_events')) ? uf_get_venues_with_upcoming_events($agenda_city->slug) : [];

                // Keep the current city in the list even when it has no upcoming events.
                $agenda_city_name = $agenda_city
                    ? (function_exists('uf_get_city_name') ? uf_get_city_name($agenda_city->slug, $agenda_city->name) : $agenda_city->name)
                    : '';
                if ($agenda_city && !isset($cities[$agenda_city->slug])) {
                    $cities[$agenda_city->slug] = $agenda_city_name;
                }

                if (count($cities) > 1 || $agenda_city) : ?>
                    <form class="agenda-city-filter" method="get" action="<?php echo esc_url(uf_get_agenda_url()); ?>">
                        <div class="agenda-city-filter__field">
                            <label for="agenda-city"><?php esc_html_e('Cidade', 'underfloripa'); ?></label>
                            <select id="agenda-city" name="cidade">
                                <option value=""><?php esc_html_e('Todas as cidades', 'underfloripa'); ?></option>
                                <?php foreach ($cities as $slug => $name) : ?>
                                    <option value="<?php echo esc_attr($slug); ?>" data-url="<?php echo esc_url(uf_get_agenda_url($slug)); ?>" <?php selected($agenda_city ? $agenda_city->slug : '', $slug); ?>><?php echo esc_html($name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php // The venue selector appears once a city with more than one venue is picked. ?>
                        <?php if ($agenda_city && (count($venues) > 1 || $agenda_venue)) : ?>
                            <div class="agenda-city-filter__field">
                                <label for="agenda-venue"><?php esc_html_e('Local', 'underfloripa'); ?></label>
                                <select id="agenda-venue" name="local">
                                    <option value="" data-url="<?php echo esc_url(uf_get_agenda_url($agenda_city->slug)); ?>"><?php esc_html_e('Todos os locais', 'underfloripa'); ?></option>
                                    <?php foreach ($venues as $slug => $venue) : ?>
                                        <option value="<?php echo esc_attr($slug); ?>" data-url="<?php echo esc_url(uf_get_agenda_url($agenda_city->slug, 1, $slug)); ?>" <?php selected($agenda_venue ? $agenda_venue['slug'] : '', $slug); ?>><?php echo esc_html($venue['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <noscript><button type="submit" class="button"><?php esc_html_e('Filtrar', 'underfloripa'); ?></button></noscript>
                    </form>
                    <script>
                        document.querySelectorAll('.agenda-city-filter select').forEach(function (select) {
                            select.addEventListener('change', function () {
                                var option = this.options[this.selectedIndex];
                                window.location.href = option.dataset.url || this.form.action;
                            });
                        });
                    </script>
                <?php endif; ?>
            </header>

            <?php
            // Without the events plugin there are no events to list.
            $args = function_exists('uf_get_agenda_query_args')
                ? uf_get_agenda_query_args(
                    1,
                    $agenda_city ? $agenda_city->slug : '',
                    $agenda_venue ? $agenda_venue['id'] : 0
                )
                : ['post__in' => [0]];

            $events = new WP_Query($args);
            $days   = function_exists('uf_get_events_by_date') ? uf_get_events_by_date($events) : [];

            if ($days) : ?>
                <div class="agenda-list">
                    <?php
                    $current_month = '';
                    foreach ($days as $date => $day_events) :
                        $date  = (string) $date;
                        $month = uf_format_event_month($date);
                        if ($month !== $current_month) :
                            $current_month = $month; ?>
                            <h2 class="agenda-month"><?php echo esc_html($month); ?></h2>
                        <?php endif; ?>
                        <section class="agenda-day">
                            <h3 class="agenda-day__date">
                                <time datetime="<?php echo esc_attr(substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2)); ?>"><?php echo esc_html(uf_format_event_date_short($date)); ?></time>
                            </h3>
                            <div class="agenda-day__events">
                                <?php
                                foreach ($day_events as $post) :
                                    setup_postdata($post);
                                    get_template_part('template-parts/content', 'event');
                                endforeach;
                                ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
                <?php
                wp_reset_postdata();
            elseif ($agenda_city) : ?>
                <p class="agenda-empty">
                    <?php
                    printf(
                        /* translators: %s: city name */
                        esc_html__('Nenhum evento marcado em %s por enquanto.', 'underfloripa'),
                        esc_html(function_exists('uf_format_city_name') ? uf_format_city_name($agenda_city_name) : $agenda_city_name)
                    );
                    ?>
                    <a href="<?php echo esc_url(uf_get_agenda_url()); ?>"><?php esc_html_e('Ver todas as cidades', 'underfloripa'); ?></a>
                </p>
            <?php else : ?>
                <p><?php esc_html_e('Nenhum evento marcado por enquanto.', 'underfloripa'); ?></p>
            <?php endif; ?>
        </div><!-- #posts-container -->

    </main>

    <aside class="sidebar">
        <?php dynamic_sidebar('primary-sidebar'); ?>
    </aside>
</div>

<?php get_footer();
