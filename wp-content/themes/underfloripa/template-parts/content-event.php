<?php
// Exit if accessed directly.
if (! defined('ABSPATH')) {
    exit;
}

$event_id = get_the_ID();
$event_date   = get_field('event_date', $event_id);
$doors_time   = function_exists('uf_format_doors_time') ? uf_format_doors_time(get_post_meta($event_id, 'doors_time', true)) : '';
$event_link   = get_permalink($event_id);
$tour         = get_field('tour', $event_id);
$lineup       = get_field('lineup', $event_id);
$opening_acts = get_field('opening_acts', $event_id);
$ticket_link  = get_field('ticket_link', $event_id);

$venue = get_field('venue_post', $event_id);
$venue_name = $venue_address = $venue_city = '';

if ($venue) {
    $venue_name    = get_the_title($venue->ID);
    $venue_address = get_field('venue_address', $venue->ID);
    $venue_city    = function_exists('uf_get_venue_city_name') ? uf_get_venue_city_name($venue) : '';
}

$formatted_date = $event_date ? date_i18n('d/m', strtotime($event_date)) : '';
?>

<?php
// Agenda card. Structured data for the event is on its own page (events
// plugin, includes/seo.php), so the card carries no microdata.
?>
<article id="post-<?php the_ID(); ?>" <?php post_class('archive-post'); ?>>
    <div class="event-thumbnail">
        <a href="<?php echo esc_url($event_link); ?>" tabindex="-1" aria-hidden="true">
            <?php if (has_post_thumbnail()) :
                the_post_thumbnail('large', [
                    'alt' => get_the_title(),
                ]);
            else : ?>
                <img src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/img/placeholder-poster.png'); ?>" alt="" width="533" height="800" loading="lazy">
            <?php endif; ?>
        </a>
    </div>

    <div class="event-details">
        <header class="entry-header">
            <h3>
                <a href="<?php echo esc_url($event_link); ?>"><?php the_title(); ?><?php if ($tour) echo ' - ' . esc_html($tour); ?></a>
            </h3>
            <?php if ($venue_city) : ?>
                <h4><?php echo esc_html($venue_city); ?></h4>
            <?php endif; ?>
        </header>

        <div class="entry-meta">
            <?php if ($lineup) : ?><span><strong>Com:</strong> <?php echo esc_html($lineup); ?></span><?php endif; ?>
            <?php if ($opening_acts) : ?><span><strong>Abertura:</strong> <?php echo esc_html($opening_acts); ?></span><?php endif; ?>
            <?php if ($formatted_date) : ?>
                <span>
                    <strong>Data:</strong>
                    <time datetime="<?php echo esc_attr(date_i18n('Y-m-d', strtotime($event_date))); ?>">
                        <?php echo esc_html($formatted_date); ?>
                    </time>
                </span>
            <?php endif; ?>
            <?php if ($doors_time) : ?><span><strong>Portas:</strong> <?php echo esc_html($doors_time); ?></span><?php endif; ?>
            <?php if ($venue_name || $venue_address || $venue_city) : ?>
                <span>
                    <span><strong>Local:</strong> <?php echo esc_html($venue_name); ?></span>
                    <span><?php echo esc_html($venue_address); ?></span>
                    <span><?php echo esc_html($venue_city); ?></span>
                </span>
            <?php endif; ?>
        </div>

        <div class="event-buttons">
            <?php if ($event_link) : ?>
                <a class="button" href="<?php echo esc_url($event_link); ?>"><?php esc_html_e('Ver detalhes', 'underfloripa'); ?></a>
            <?php endif; ?>
            <?php if ($ticket_link) : ?>
                <a class="button" href="<?php echo esc_url($ticket_link); ?>" target="_blank" rel="noopener"><?php esc_html_e('Ingressos', 'underfloripa'); ?></a>
            <?php endif; ?>
        </div>
    </div>
</article>
