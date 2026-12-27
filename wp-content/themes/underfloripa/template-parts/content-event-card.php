<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

/**
 * Event in search results (first page and "load more"): a row of the compact
 * list (content-news-item.php) with the poster, "Agenda" label, title, date,
 * venue and city. A past event gets a grey poster and "Este show já aconteceu"
 * instead of the ticket link. The agenda page has its own row,
 * template-parts/content-event.php.
 */

$event_id   = get_the_ID();
$event_date = get_post_meta($event_id, 'event_date', true);
$tour       = get_post_meta($event_id, 'tour', true);
$venue_id   = (int) get_post_meta($event_id, 'venue_post', true);
$is_past    = function_exists('uf_is_past_event') ? uf_is_past_event($event_id) : get_post_status($event_id) === 'past_event';
$ticket_url = function_exists('uf_get_event_ticket_url') ? uf_get_event_ticket_url($event_id) : '';

$venue_city = ($venue_id && function_exists('uf_get_venue_city_name')) ? uf_format_city_name(uf_get_venue_city_name($venue_id)) : '';
$place      = $venue_id ? implode(' · ', array_filter([get_the_title($venue_id), $venue_city])) : '';

// "Sáb, 18/07/2027": the year matters here, since search mixes old and new events.
$date_obj  = (is_string($event_date) && preg_match('/^\d{8}$/', $event_date))
    ? DateTime::createFromFormat('!Ymd', $event_date, wp_timezone())
    : false;
$date_text = $date_obj ? ucfirst(wp_date('D, d/m/Y', $date_obj->getTimestamp())) : '';
?>

<?php // No post_class(): it adds "event", whose margins (sass/pages/_agenda.scss) are for full pages. ?>
<article id="post-<?php the_ID(); ?>" class="news-item event-card post-fade-in<?php echo $is_past ? ' event-card--past' : ''; ?>">
    <a href="<?php the_permalink(); ?>" class="news-item__image" tabindex="-1" aria-hidden="true">
        <?php if (has_post_thumbnail()) : ?>
            <?php the_post_thumbnail('medium', ['alt' => '', 'loading' => 'lazy']); ?>
        <?php endif; ?>
    </a>

    <div class="news-item__content">
        <a class="news-category" href="<?php echo esc_url(get_post_type_archive_link('event')); ?>">Agenda</a>

        <h2 class="news-item__title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?><?php if ($tour) echo ' – ' . esc_html($tour); ?></a>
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
            <p class="event-card__status">Este show já aconteceu</p>
        <?php elseif (get_post_meta($event_id, 'free_event', true)) : ?>
            <p class="event-card__status">Gratuito</p>
        <?php elseif ($ticket_url) : ?>
            <a class="event-card__tickets" href="<?php echo esc_url($ticket_url); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr('Ingressos para ' . get_the_title()); ?>">Ingressos</a>
        <?php endif; ?>
    </div>
</article>
