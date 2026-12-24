<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

/**
 * Event card for search results (first page and "load more"), shaped like the
 * other cards in the search grid: poster, "Agenda" label, title, date, venue
 * and city. A past event gets a grey poster and "Este show já aconteceu"
 * instead of the ticket button. The agenda page keeps template-parts/content-event.php.
 */

$event_id    = get_the_ID();
$event_link  = get_permalink($event_id);
$event_date  = get_post_meta($event_id, 'event_date', true);
$tour        = function_exists('get_field') ? get_field('tour', $event_id) : '';
$ticket_link = function_exists('get_field') ? get_field('ticket_link', $event_id) : '';
$venue       = function_exists('get_field') ? get_field('venue_post', $event_id) : null;

$is_past = function_exists('uf_is_past_event')
    ? uf_is_past_event($event_id)
    : get_post_status($event_id) === 'past_event';

$venue_name = $venue ? get_the_title($venue) : '';
$venue_city = ($venue && function_exists('uf_get_venue_city_name')) ? uf_get_venue_city_name($venue) : '';

// "Sáb, 18/07/2027": the year matters here, since search mixes old and new events.
$date_obj  = (is_string($event_date) && preg_match('/^\d{8}$/', $event_date))
    ? DateTime::createFromFormat('!Ymd', $event_date, wp_timezone())
    : false;
$date_text = $date_obj ? ucfirst(wp_date('D, d/m/Y', $date_obj->getTimestamp())) : '';

$place = implode(' · ', array_filter([$venue_name, $venue_city]));
?>

<article id="post-<?php the_ID(); ?>" <?php post_class(['archive-post', 'post-fade-in', 'event-card', $is_past ? 'event-card--past' : '']); ?>>
    <div class="featured-img">
        <a href="<?php echo esc_url($event_link); ?>" class="archive-post-thumbnail event-card__poster">
            <?php if (has_post_thumbnail()) :
                the_post_thumbnail('medium_large', ['alt' => get_the_title()]);
            else : ?>
                <img src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/img/placeholder-poster.png'); ?>" alt="" width="533" height="800" loading="lazy">
            <?php endif; ?>
        </a>
    </div>

    <div class="archive-post-content">
        <div class="archive-categories">
            <a class="news-category" href="<?php echo esc_url(get_post_type_archive_link('event')); ?>">Agenda</a>
        </div>
        <h2 class="archive-post-title">
            <a href="<?php echo esc_url($event_link); ?>"><?php the_title(); ?><?php if ($tour) echo ' – ' . esc_html($tour); ?></a>
        </h2>

        <p class="event-card__meta">
            <?php if ($date_text) : ?>
                <time class="event-card__date" datetime="<?php echo esc_attr($date_obj->format('Y-m-d')); ?>"><?php echo esc_html($date_text); ?></time>
            <?php endif; ?>
            <?php if ($place) : ?>
                <span class="event-card__place"><?php echo esc_html($place); ?></span>
            <?php endif; ?>
        </p>

        <?php if ($is_past) : ?>
            <p class="event-card__past">Este show já aconteceu</p>
        <?php elseif ($ticket_link) : ?>
            <p class="event-card__buttons">
                <a class="button" href="<?php echo esc_url($ticket_link); ?>" target="_blank" rel="noopener">Ingressos</a>
            </p>
        <?php endif; ?>
    </div>
</article>
