<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

/**
 * One show in the agenda's dated list (archive-event.php): doors time, title,
 * line-up, venue and city, and a small poster. The date is the heading above
 * the row. The title's link covers the whole row (CSS), with the ticket link
 * on top of it. Structured data is on the event's own page (events plugin,
 * includes/seo.php).
 */

$event_id     = get_the_ID();
$doors_time   = uf_format_doors_time(get_post_meta($event_id, 'doors_time', true));
$tour         = get_post_meta($event_id, 'tour', true);
$lineup       = get_post_meta($event_id, 'lineup', true);
$opening_acts = get_post_meta($event_id, 'opening_acts', true);
$ticket_url   = uf_get_event_ticket_url($event_id);
$venue_id     = (int) get_post_meta($event_id, 'venue_post', true);

$place = $venue_id
    ? implode(' · ', array_filter([get_the_title($venue_id), uf_format_city_name(uf_get_venue_city_name($venue_id))]))
    : '';
?>

<?php // No post_class(): it adds "event", whose margins (sass/pages/_agenda.scss) are for full pages. ?>
<article id="post-<?php the_ID(); ?>" class="agenda-event">
    <p class="agenda-event__time"><?php echo esc_html($doors_time); ?></p>

    <div class="agenda-event__content">
        <h4 class="agenda-event__title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?><?php if ($tour) echo ' – ' . esc_html($tour); ?></a>
        </h4>
        <?php if ($lineup) : ?>
            <p class="agenda-event__acts">Com <?php echo esc_html($lineup); ?></p>
        <?php endif; ?>
        <?php if ($opening_acts) : ?>
            <p class="agenda-event__acts">Abertura: <?php echo esc_html($opening_acts); ?></p>
        <?php endif; ?>
        <?php if ($place) : ?>
            <p class="agenda-event__place"><?php echo esc_html($place); ?></p>
        <?php endif; ?>
    </div>

    <?php if (get_post_meta($event_id, 'free_event', true)) : ?>
        <span class="agenda-event__tickets">Gratuito</span>
    <?php elseif ($ticket_url) : ?>
        <a class="agenda-event__tickets" href="<?php echo esc_url($ticket_url); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr('Ingressos para ' . get_the_title()); ?>">Ingressos</a>
    <?php endif; ?>

    <?php if (has_post_thumbnail()) : ?>
        <div class="agenda-event__poster">
            <?php the_post_thumbnail('thumbnail', ['alt' => '', 'loading' => 'lazy', 'sizes' => '64px']); ?>
        </div>
    <?php endif; ?>
</article>
